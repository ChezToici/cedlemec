<?php

require_once __DIR__ . '/config.php';

/*
|--------------------------------------------------------------------------
| RATE LIMIT
|--------------------------------------------------------------------------
*/

function getRateLimitFile()
{
    return ADMIN_DIR . '/rate_limit.json';
}

function loadRateLimit()
{
    return loadJsonFile(getRateLimitFile(), [
        'next_allowed_time' => 0,
        'provider' => '',
        'reason' => ''
    ]);
}

function saveRateLimit($data)
{
    saveJsonFile(getRateLimitFile(), $data);
}

function clearRateLimit()
{
    $file = getRateLimitFile();

    if (file_exists($file)) {
        unlink($file);
    }
}

function isRateLimited()
{
    $rateLimit = loadRateLimit();

    return time() < (int)($rateLimit['next_allowed_time'] ?? 0);
}

function getRateLimitRemainingTime()
{
    $rateLimit = loadRateLimit();

    return max(
        0,
        (int)($rateLimit['next_allowed_time'] ?? 0) - time()
    );
}

function setRateLimited(
    $provider,
    $reason,
    $retryAfterSeconds = 3600
) {
    saveRateLimit([
        'next_allowed_time' => time() + (int)$retryAfterSeconds,
        'provider' => (string)$provider,
        'reason' => (string)$reason,
        'set_at' => now()
    ]);
}

/*
|--------------------------------------------------------------------------
| SUPPRESSION LIST
|--------------------------------------------------------------------------
*/

function isSuppressed($email)
{
    $email = strtolower(trim((string)$email));

    if ($email === '') {
        return false;
    }

    if (!file_exists(SUPPRESSION_LIST_FILE)) {
        return false;
    }

    $suppressed = json_decode(
        file_get_contents(SUPPRESSION_LIST_FILE),
        true
    ) ?: [];

    foreach ($suppressed as $item) {
        if (strtolower(trim((string)($item['email'] ?? ''))) === $email) {
            return true;
        }
    }

    return false;
}

/*
|--------------------------------------------------------------------------
| CONFIG
|--------------------------------------------------------------------------
*/

function loadEmailConfigSafe()
{
    $defaults = defaultEmailConfig();

    if (function_exists('currentTenantId') && function_exists('loadEmailSettingsFromDb')) {
        $tenantId = currentTenantId();

        if (!empty($tenantId)) {
            $dbConfig = loadEmailSettingsFromDb($tenantId);

            if (is_array($dbConfig) && !empty($dbConfig)) {
                return array_replace_recursive($defaults, $dbConfig);
            }
        }
    }

    return loadJsonFile(EMAIL_CONFIG_FILE, $defaults);
}

function currentProviderConfig(array $config)
{
    $provider = trim((string)($config['provider'] ?? 'brevo'));
    $providers = $config['providers'] ?? [];

    if (!is_array($providers)) {
        $providers = [];
    }

    return [
        $provider,
        is_array($providers[$provider] ?? null) ? $providers[$provider] : []
    ];
}

function resolveSender(array $config): array
{
    [$provider, $providerConfig] = currentProviderConfig($config);

    return [
        'provider' => $provider,
        'from_email' => trim((string)($providerConfig['sender_email'] ?? '')),
        'from_name' => trim((string)($providerConfig['sender_name'] ?? '')),
        'reply_mode' => trim((string)($config['reply_mode'] ?? 'noreply')),
        'reply_to_email' => trim((string)($config['reply_to_email'] ?? '')),
        'reply_to_name' => trim((string)($config['reply_to_name'] ?? '')),
        'limits' => is_array($config['limits'] ?? null)
            ? $config['limits']
            : [
                'per_hour' => 100,
                'per_day' => 1000,
                'warmup_mode' => '0'
            ]
    ];
}

/*
|--------------------------------------------------------------------------
| LIMITS
|--------------------------------------------------------------------------
*/

function canSendNow(array $config): array
{
    if (isRateLimited()) {
        $remaining = getRateLimitRemainingTime();
        $rateLimit = loadRateLimit();

        return [
            false,
            'Provider bloqué: ' .
            ($rateLimit['reason'] ?? 'rate limit') .
            ' (pause dans ' .
            $remaining .
            's)'
        ];
    }

    $limits = is_array($config['limits'] ?? null) ? $config['limits'] : [];
    $warmup = (string)($limits['warmup_mode'] ?? '0');

    $stats = loadJsonFile(EMAIL_STATS_FILE, []);
    $stats['sent_today'] = (int)($stats['sent_today'] ?? 0);
    $stats['sent_hour'] = (int)($stats['sent_hour'] ?? 0);

    $perHour = (int)($limits['per_hour'] ?? 100);
    $perDay = (int)($limits['per_day'] ?? 1000);

    if ($perHour <= 0) {
        $perHour = 999999;
    }

    if ($perDay <= 0) {
        $perDay = 999999;
    }

    if ($warmup === '1') {
        $warmupCapHour = max(10, (int)floor($perHour * 0.25));
        $warmupCapDay = max(50, (int)floor($perDay * 0.25));

        if (
            $stats['sent_hour'] >= $warmupCapHour ||
            $stats['sent_today'] >= $warmupCapDay
        ) {
            return [
                false,
                'Warmup actif: limite atteinte'
            ];
        }
    }

    if ($stats['sent_hour'] >= $perHour) {
        return [
            false,
            'Limite horaire atteinte'
        ];
    }

    if ($stats['sent_today'] >= $perDay) {
        return [
            false,
            'Limite journalière atteinte'
        ];
    }

    return [true, 'OK'];
}

/*
|--------------------------------------------------------------------------
| STATS
|--------------------------------------------------------------------------
*/

function incrementSuccessCounters(string $provider)
{
    $rateLimit = loadRateLimit();

    if (time() >= (int)($rateLimit['next_allowed_time'] ?? 0)) {
        clearRateLimit();
    }

    $stats = loadJsonFile(EMAIL_STATS_FILE, []);
    $stats['sent'] = (int)($stats['sent'] ?? 0) + 1;
    $stats['sent_today'] = (int)($stats['sent_today'] ?? 0) + 1;
    $stats['sent_hour'] = (int)($stats['sent_hour'] ?? 0) + 1;
    $stats['last_provider'] = $provider;
    $stats['updated_at'] = now();

    saveJsonFile(EMAIL_STATS_FILE, $stats);
}

function incrementFailureCounters(
    string $provider,
    string $error = '',
    $type = 'failed'
) {
    $stats = loadJsonFile(EMAIL_STATS_FILE, []);

    if (!isset($stats[$type])) {
        $stats[$type] = 0;
    }

    $stats[$type] = (int)$stats[$type] + 1;
    $stats['last_provider'] = $provider;

    if ($error !== '') {
        $stats['last_error'] = $error;
    }

    $stats['updated_at'] = now();

    saveJsonFile(EMAIL_STATS_FILE, $stats);
}

/*
|--------------------------------------------------------------------------
| EVENTS
|--------------------------------------------------------------------------
*/

function logEvent(
    $email,
    $status,
    $provider = '',
    $error = '',
    $publicationId = ''
) {
    $events = loadJsonFile(EMAIL_EVENTS_FILE, []);

    $events[] = [
        'created_at' => now(),
        'email' => (string)$email,
        'status' => (string)$status,
        'provider' => (string)$provider,
        'error' => (string)$error,
        'publication_id' => (string)$publicationId
    ];

    saveJsonFile(
        EMAIL_EVENTS_FILE,
        array_slice($events, -500)
    );
}

/*
|--------------------------------------------------------------------------
| CURL
|--------------------------------------------------------------------------
*/

function curlJson(
    $url,
    $headers = [],
    $payload = null,
    $method = 'POST',
    $auth = null
) {
    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);

    if ($auth && isset($auth['user'])) {
        curl_setopt(
            $ch,
            CURLOPT_USERPWD,
            $auth['user'] . ':' . ($auth['pass'] ?? '')
        );
    }

    if ($payload !== null) {
        curl_setopt(
            $ch,
            CURLOPT_POSTFIELDS,
            is_string($payload)
                ? $payload
                : json_encode($payload, JSON_UNESCAPED_UNICODE)
        );
    }

    if ($headers) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);

    if ($response === false) {
        curl_close($ch);

        return [
            0,
            '',
            $error ?: 'Erreur cURL',
            0
        ];
    }

    $headersRaw = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);

    $retryAfter = 0;

    if (preg_match('/Retry-After:\s*(\d+)/i', $headersRaw, $matches)) {
        $retryAfter = (int)$matches[1];
    }

    curl_close($ch);

    return [
        $status,
        $body,
        $error,
        $retryAfter
    ];
}

function isRateLimitError(
    $status,
    $response,
    $retryAfter = 0
) {
    if ((int)$status === 429) {
        return true;
    }

    if ((int)$retryAfter > 0) {
        return true;
    }

    if ((int)$status === 503 && stripos((string)$response, 'rate') !== false) {
        return true;
    }

    foreach ([
        'rate limit',
        'too many',
        'quota exceeded',
        'limit exceeded',
        'throttl'
    ] as $keyword) {
        if (stripos((string)$response, $keyword) !== false) {
            return true;
        }
    }

    return false;
}

function buildProviderResult(
    $provider,
    $status,
    $response,
    $error = '',
    $retryAfter = 0,
    $providerMessageId = null
) {
    $success = (int)$status >= 200 && (int)$status < 300;
    $providerResponse = is_string($response)
        ? $response
        : json_encode($response, JSON_UNESCAPED_UNICODE);

    return [
        'success' => $success,
        'provider' => (string)$provider,
        'status_code' => (int)$status,
        'retry_after' => (int)$retryAfter,
        'rate_limited' => isRateLimitError((int)$status, (string)$providerResponse, (int)$retryAfter),
        'provider_message_id' => $providerMessageId,
        'provider_response' => $providerResponse,
        'error' => $error !== ''
            ? $error
            : ($success ? null : $providerResponse)
    ];
}

/*
|--------------------------------------------------------------------------
| MAIN SEND
|--------------------------------------------------------------------------
*/

function sendTransactionalEmail(
    $to,
    $subject,
    $html,
    $override = []
) {
    $config = loadEmailConfigSafe();
    $resolved = resolveSender($config);

    $provider = $resolved['provider'];
    $fromEmail = trim((string)$resolved['from_email']);
    $fromName = trim((string)$resolved['from_name']);
    $publicationId = trim((string)($override['publication_id'] ?? ''));

    $to = trim((string)$to);
    $subject = trim((string)$subject);
    $html = (string)$html;

    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        incrementFailureCounters($provider, 'Email invalide');
        logEvent($to, 'failed', $provider, 'Email invalide', $publicationId);

        return [
            'success' => false,
            'provider' => $provider,
            'error' => 'Email invalide'
        ];
    }

    if ($fromEmail === '') {
        incrementFailureCounters($provider, 'Email expéditeur manquant');
        logEvent($to, 'failed', $provider, 'Email expéditeur manquant', $publicationId);

        return [
            'success' => false,
            'provider' => $provider,
            'error' => 'Email expéditeur manquant'
        ];
    }

    if (isSuppressed($to)) {
        incrementFailureCounters($provider, 'Adresse supprimée');
        logEvent($to, 'failed', $provider, 'Adresse supprimée', $publicationId);

        return [
            'success' => false,
            'provider' => $provider,
            'error' => 'Adresse supprimée'
        ];
    }

    [$canSend, $reason] = canSendNow($config);

    if (!$canSend) {
        incrementFailureCounters($provider, $reason, 'blocked');
        logEvent($to, 'blocked', $provider, $reason, $publicationId);

        return [
            'success' => false,
            'provider' => $provider,
            'error' => $reason
        ];
    }

    $replyMode = trim((string)($override['reply_mode'] ?? $resolved['reply_mode'] ?? 'noreply'));
    $replyToEmail = trim((string)($override['reply_to_email'] ?? $resolved['reply_to_email'] ?? ''));
    $replyToName = trim((string)($override['reply_to_name'] ?? $resolved['reply_to_name'] ?? ''));

    if ($replyMode !== 'reply_to') {
        $replyMode = 'noreply';
        $replyToEmail = '';
        $replyToName = '';
    }

    if ($replyMode === 'reply_to' && !filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
        $replyMode = 'noreply';
        $replyToEmail = '';
        $replyToName = '';
    }

    $common = [
        'provider' => $provider,
        'from_email' => $fromEmail,
        'from_name' => $fromName,
        'reply_mode' => $replyMode,
        'reply_to_email' => $replyToEmail,
        'reply_to_name' => $replyToName
    ];

    switch ($provider) {
        case 'brevo':
            $result = sendWithBrevo($config, $to, $subject, $html, $common);
            break;

        case 'mailjet':
            $result = sendWithMailjet($config, $to, $subject, $html, $common);
            break;

        case 'mailgun':
            $result = sendWithMailgun($config, $to, $subject, $html, $common);
            break;

        case 'mailrelay':
            $result = sendWithMailrelay($config, $to, $subject, $html, $common);
            break;

        case 'rapidmail':
            $result = sendWithRapidmail($config, $to, $subject, $html, $common);
            break;

        case 'smtp':
        default:
            $result = sendWithPhpMail($to, $subject, $html, $common);
            break;
    }

    if (!empty($result['rate_limited'])) {
        $retryAfter = (int)($result['retry_after'] ?? 3600);

        if ($retryAfter <= 0) {
            $retryAfter = 3600;
        }

        setRateLimited(
            $provider,
            (string)($result['error'] ?? 'Rate limit provider'),
            $retryAfter
        );
    }

    if (!empty($result['success'])) {
        incrementSuccessCounters($provider);
        logEvent($to, 'sent', $provider, '', $publicationId);
    } else {
        $err = (string)($result['error'] ?? 'Erreur envoi');
        incrementFailureCounters($provider, $err);
        logEvent($to, 'failed', $provider, $err, $publicationId);
    }

    return $result;
}

/*
|--------------------------------------------------------------------------
| SMTP
|--------------------------------------------------------------------------
*/

function sendWithPhpMail(
    $to,
    $subject,
    $html,
    $common
) {
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= 'From: ' .
        (
            !empty($common['from_name'])
                ? $common['from_name'] . ' <' . $common['from_email'] . '>'
                : $common['from_email']
        ) .
        "\r\n";

    if (
        ($common['reply_mode'] ?? '') === 'reply_to'
        && !empty($common['reply_to_email'])
    ) {
        $headers .= 'Reply-To: ' .
            (
                !empty($common['reply_to_name'])
                    ? $common['reply_to_name'] . ' <' . $common['reply_to_email'] . '>'
                    : $common['reply_to_email']
            ) .
            "\r\n";
    }

    $ok = mail($to, $subject, $html, $headers);

    return [
        'success' => $ok,
        'provider' => 'smtp',
        'status_code' => $ok ? 200 : 500,
        'retry_after' => 0,
        'rate_limited' => false,
        'provider_message_id' => null,
        'provider_response' => $ok ? 'mail() accepted' : 'Échec envoi mail()',
        'error' => $ok ? null : 'Échec envoi mail()'
    ];
}

/*
|--------------------------------------------------------------------------
| BREVO
|--------------------------------------------------------------------------
*/

function sendWithBrevo(
    $config,
    $to,
    $subject,
    $html,
    $common
) {
    $apiKey = trim((string)($config['providers']['brevo']['api_key'] ?? ''));

    if ($apiKey === '') {
        return [
            'success' => false,
            'provider' => 'brevo',
            'status_code' => 0,
            'retry_after' => 0,
            'rate_limited' => false,
            'provider_message_id' => null,
            'provider_response' => null,
            'error' => 'Clé API Brevo manquante'
        ];
    }

    $payload = [
        'sender' => [
            'name' => $common['from_name'] ?: $common['from_email'],
            'email' => $common['from_email']
        ],
        'to' => [
            ['email' => $to]
        ],
        'subject' => $subject,
        'htmlContent' => $html
    ];

    if (
        ($common['reply_mode'] ?? '') === 'reply_to'
        && !empty($common['reply_to_email'])
    ) {
        $payload['replyTo'] = [
            'email' => $common['reply_to_email'],
            'name' => $common['reply_to_name'] ?: $common['reply_to_email']
        ];
    }

    [$status, $response, $error, $retryAfter] = curlJson(
        'https://api.brevo.com/v3/smtp/email',
        [
            'accept: application/json',
            'api-key: ' . $apiKey,
            'content-type: application/json'
        ],
        $payload
    );

    $decoded = json_decode($response, true);
    $messageId = $decoded['messageId'] ?? null;

    return buildProviderResult(
        'brevo',
        $status,
        $response,
        $error,
        $retryAfter,
        $messageId
    );
}

/*
|--------------------------------------------------------------------------
| MAILJET
|--------------------------------------------------------------------------
*/

function sendWithMailjet(
    $config,
    $to,
    $subject,
    $html,
    $common
) {
    $key = trim((string)($config['providers']['mailjet']['api_key'] ?? ''));
    $secret = trim((string)($config['providers']['mailjet']['api_secret'] ?? ''));

    if ($key === '' || $secret === '') {
        return [
            'success' => false,
            'provider' => 'mailjet',
            'status_code' => 0,
            'retry_after' => 0,
            'rate_limited' => false,
            'provider_message_id' => null,
            'provider_response' => null,
            'error' => 'Configuration Mailjet incomplète'
        ];
    }

    $message = [
        'From' => [
            'Email' => $common['from_email'],
            'Name' => $common['from_name'] ?: $common['from_email']
        ],
        'To' => [
            [
                'Email' => $to
            ]
        ],
        'Subject' => $subject,
        'HTMLPart' => $html
    ];

    if (
        ($common['reply_mode'] ?? '') === 'reply_to'
        && !empty($common['reply_to_email'])
    ) {
        $message['ReplyTo'] = [
            'Email' => $common['reply_to_email'],
            'Name' => $common['reply_to_name'] ?: $common['reply_to_email']
        ];
    }

    [$status, $response, $error, $retryAfter] = curlJson(
        'https://api.mailjet.com/v3.1/send',
        [
            'Content-Type: application/json'
        ],
        [
            'Messages' => [$message]
        ],
        'POST',
        [
            'user' => $key,
            'pass' => $secret
        ]
    );

    $decoded = json_decode($response, true);
    $messageId = $decoded['Messages'][0]['To'][0]['MessageID'] ?? null;

    return buildProviderResult(
        'mailjet',
        $status,
        $response,
        $error,
        $retryAfter,
        $messageId
    );
}

/*
|--------------------------------------------------------------------------
| MAILGUN
|--------------------------------------------------------------------------
*/

function sendWithMailgun(
    $config,
    $to,
    $subject,
    $html,
    $common
) {
    $apiKey = trim((string)($config['providers']['mailgun']['api_key'] ?? ''));
    $domain = trim((string)($config['providers']['mailgun']['domain'] ?? ''));
    $region = trim((string)($config['providers']['mailgun']['region'] ?? 'api.eu.mailgun.net'));

    if ($apiKey === '' || $domain === '') {
        return [
            'success' => false,
            'provider' => 'mailgun',
            'status_code' => 0,
            'retry_after' => 0,
            'rate_limited' => false,
            'provider_message_id' => null,
            'provider_response' => null,
            'error' => 'Configuration Mailgun incomplète'
        ];
    }

    $url = 'https://' . $region . '/v3/' . $domain . '/messages';

    $payload = [
        'from' => (
            !empty($common['from_name'])
                ? $common['from_name'] . ' <' . $common['from_email'] . '>'
                : $common['from_email']
        ),
        'to' => $to,
        'subject' => $subject,
        'html' => $html
    ];

    if (
        ($common['reply_mode'] ?? '') === 'reply_to'
        && !empty($common['reply_to_email'])
    ) {
        $payload['h:Reply-To'] = !empty($common['reply_to_name'])
            ? $common['reply_to_name'] . ' <' . $common['reply_to_email'] . '>'
            : $common['reply_to_email'];
    }

    [$status, $response, $error, $retryAfter] = curlJson(
        $url,
        [
            'Content-Type: application/x-www-form-urlencoded'
        ],
        http_build_query($payload),
        'POST',
        [
            'user' => 'api',
            'pass' => $apiKey
        ]
    );

    $decoded = json_decode($response, true);
    $messageId = $decoded['id'] ?? null;

    return buildProviderResult(
        'mailgun',
        $status,
        $response,
        $error,
        $retryAfter,
        $messageId
    );
}

/*
|--------------------------------------------------------------------------
| MAILRELAY
|--------------------------------------------------------------------------
*/

function sendWithMailrelay(
    $config,
    $to,
    $subject,
    $html,
    $common
) {
    $apiKey = trim((string)($config['providers']['mailrelay']['api_key'] ?? ''));
    $apiUrl = trim((string)($config['providers']['mailrelay']['api_url'] ?? ''));

    if ($apiKey === '' || $apiUrl === '') {
        return [
            'success' => false,
            'provider' => 'mailrelay',
            'status_code' => 0,
            'retry_after' => 0,
            'rate_limited' => false,
            'provider_message_id' => null,
            'provider_response' => null,
            'error' => 'Configuration Mailrelay incomplète'
        ];
    }

    $payload = [
        'subject' => $subject,
        'html_part' => $html,
        'from' => [
            'email' => $common['from_email'],
            'name' => $common['from_name'] ?: $common['from_email']
        ],
        'to' => [
            [
                'email' => $to,
                'name' => $to
            ]
        ]
    ];

    if (
        ($common['reply_mode'] ?? '') === 'reply_to'
        && !empty($common['reply_to_email'])
    ) {
        $payload['reply_to'] = [
            'email' => $common['reply_to_email'],
            'name' => $common['reply_to_name'] ?: $common['reply_to_email']
        ];
    }

    [$status, $response, $error, $retryAfter] = curlJson(
        $apiUrl,
        [
            'Accept: application/json',
            'Content-Type: application/json',
            'X-Auth-Token: ' . $apiKey
        ],
        $payload,
        'POST'
    );

    return buildProviderResult(
        'mailrelay',
        $status,
        $response,
        $error,
        $retryAfter,
        null
    );
}

/*
|--------------------------------------------------------------------------
| RAPIDMAIL
|--------------------------------------------------------------------------
*/

function sendWithRapidmail(
    $config,
    $to,
    $subject,
    $html,
    $common
) {
    return [
        'success' => false,
        'provider' => 'rapidmail',
        'status_code' => 0,
        'retry_after' => 0,
        'rate_limited' => false,
        'provider_message_id' => null,
        'provider_response' => 'rapidmail non compatible avec les emails transactionnels directs',
        'error' => 'rapidmail non compatible avec les emails transactionnels directs'
    ];
}