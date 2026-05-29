<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/queue.php';

function loginAction($input) {
    require_once __DIR__ . '/db.php';

    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';

    if ($username === '' || $password === '') {
        jsonResponse(['success' => false, 'error' => 'Identifiants invalides'], 401);
    }

    $pdo = db();

    $stmt = $pdo->prepare("
        SELECT id, username, password_hash
        FROM platform_admins
        WHERE username = ?
        LIMIT 1
    ");
    $stmt->execute([$username]);

    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        jsonResponse(['success' => false, 'error' => 'Identifiants invalides'], 401);
    }

    session_regenerate_id(true);
    $_SESSION['admin_token'] = generateToken();
    $_SESSION['platform_admin_id'] = $admin['id'];
    $_SESSION['current_tenant_id'] = 'tenant_ba70eb4dd4d0a7d0';
    session_write_close();

    jsonResponse([
        'success' => true,
        'token' => $_SESSION['admin_token']
    ]);
}

function getUsersAction() {
    requireAdmin();
    require_once __DIR__ . '/db.php';

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $pdo = db();

    $stmt = $pdo->prepare("
        SELECT id, email, created_at, updated_at
        FROM contacts
        WHERE tenant_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$tenantId]);

    $rows = $stmt->fetchAll();

    $users = array_map(function ($row) {
        return [
            'id' => (string)$row['id'],
            'email' => (string)$row['email'],
            'created_at' => (string)$row['created_at'],
            'updated_at' => (string)$row['updated_at'],
        ];
    }, $rows);

    jsonResponse([
        'success' => true,
        'users' => $users,
        'count' => count($users)
    ]);
}

function importContactsAction($input) {
    requireAdmin();
    require_once __DIR__ . '/db.php';

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $contacts = $input['contacts'] ?? [];

    if (!is_array($contacts) || !$contacts) {
        jsonResponse(['success' => false, 'error' => 'Aucun contact reçu'], 400);
    }

    $pdo = db();

    $added = 0;
    $existing = 0;
    $invalid = 0;
    $now = now();

    $stmt = $pdo->prepare("
        INSERT INTO contacts (id, tenant_id, email, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?)
    ");

    $pdo->beginTransaction();

    try {
        foreach ($contacts as $email) {
            $email = strtolower(trim((string)$email));

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $invalid++;
                continue;
            }

            try {
                $stmt->execute([
                    'contact_' . bin2hex(random_bytes(8)),
                    $tenantId,
                    $email,
                    $now,
                    $now
                ]);

                $added++;
            } catch (PDOException $e) {
                if ((int)$e->getCode() === 23000) {
                    $existing++;
                    continue;
                }

                throw $e;
            }
        }

        $pdo->commit();

        jsonResponse([
            'success' => true,
            'added' => $added,
            'existing' => $existing,
            'invalid' => $invalid
        ]);
    } catch (Throwable $e) {
        $pdo->rollBack();

        jsonResponse([
            'success' => false,
            'error' => 'Erreur import contacts',
            'details' => $e->getMessage()
        ], 500);
    }
}

function deleteUserAction($input) {
    requireAdmin();
    require_once __DIR__ . '/db.php';

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $id = trim((string)($input['id'] ?? ''));
    if ($id === '') {
        jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
    }

    $pdo = db();

    $stmt = $pdo->prepare("
        DELETE FROM contacts
        WHERE tenant_id = ?
          AND id = ?
    ");
    $stmt->execute([$tenantId, $id]);

    jsonResponse([
        'success' => true,
        'deleted' => $stmt->rowCount()
    ]);
}

function deleteUsersAction($input) {
    requireAdmin();
    require_once __DIR__ . '/db.php';

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $ids = array_values(array_filter(array_map('strval', $input['ids'] ?? [])));
    if (!$ids) {
        jsonResponse(['success' => false, 'error' => 'Aucun ID reçu'], 400);
    }

    $pdo = db();

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $params = array_merge([$tenantId], $ids);

    $stmt = $pdo->prepare("
        DELETE FROM contacts
        WHERE tenant_id = ?
          AND id IN ($placeholders)
    ");
    $stmt->execute($params);

    jsonResponse([
        'success' => true,
        'deleted' => $stmt->rowCount()
    ]);
}

function deleteAllUsersAction() {
    requireAdmin();
    require_once __DIR__ . '/db.php';

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $pdo = db();

    $stmt = $pdo->prepare("
        DELETE FROM contacts
        WHERE tenant_id = ?
    ");
    $stmt->execute([$tenantId]);

    jsonResponse([
        'success' => true,
        'deleted' => $stmt->rowCount()
    ]);
}
function loadEmailSettingsFromDb(string $tenantId): array {
    require_once __DIR__ . '/db.php';

    $defaults = defaultEmailConfig();
    if ($tenantId === '') {
        return $defaults;
    }

    $pdo = db();
    $stmt = $pdo->prepare("
        SELECT settings_json
        FROM email_settings
        WHERE tenant_id = ?
        LIMIT 1
    ");
    $stmt->execute([$tenantId]);

    $row = $stmt->fetch();
    if (!$row || empty($row['settings_json'])) {
        return $defaults;
    }

    $decoded = json_decode((string)$row['settings_json'], true);
    if (!is_array($decoded)) {
        return $defaults;
    }

    return array_replace_recursive($defaults, $decoded);
}

function saveEmailSettingsToDb(string $tenantId, array $config): void {
    require_once __DIR__ . '/db.php';

    if ($tenantId === '') {
        throw new RuntimeException('Tenant manquant');
    }

    $pdo = db();
    $now = now();

    $stmt = $pdo->prepare("
        INSERT INTO email_settings (
            tenant_id,
            settings_json,
            created_at,
            updated_at
        ) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            settings_json = VALUES(settings_json),
            updated_at = VALUES(updated_at)
    ");

    $stmt->execute([
        $tenantId,
        json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $now,
        $now
    ]);
}

function getEmailConfigAction() {
    requireAdmin();

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    jsonResponse([
        'success' => true,
        'config' => loadEmailSettingsFromDb($tenantId)
    ]);
}

function saveEmailConfigAction($input) {
    requireAdmin();

    $tenantId = currentTenantId();
if (!$tenantId) {
    jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
}

$config = loadEmailSettingsFromDb($tenantId);
    $defaults = defaultEmailConfig();
    $providers = $defaults['providers'];

    $provider = trim($input['provider'] ?? 'brevo');
    if (!isset($providers[$provider])) {
        $provider = 'brevo';
    }

    $config['provider'] = $provider;
    $config['reply_mode'] = trim($input['reply_mode'] ?? ($config['reply_mode'] ?? 'noreply'));
    $config['reply_to_email'] = trim($input['reply_to_email'] ?? ($config['reply_to_email'] ?? ''));
    $config['reply_to_name'] = trim($input['reply_to_name'] ?? ($config['reply_to_name'] ?? ''));

    $config['limits'] = [
        'per_hour' => (int)($input['limits']['per_hour'] ?? ($config['limits']['per_hour'] ?? 100)),
        'per_day' => (int)($input['limits']['per_day'] ?? ($config['limits']['per_day'] ?? 1000)),
        'warmup_mode' => (string)($input['limits']['warmup_mode'] ?? ($config['limits']['warmup_mode'] ?? '0')),
    ];

    $config['admin'] = [
        'batch_size' => (int)($input['admin']['batch_size'] ?? ($config['admin']['batch_size'] ?? 50)),
        'batch_delay' => (float)($input['admin']['batch_delay'] ?? ($config['admin']['batch_delay'] ?? 1)),
        'max_retries' => (int)($input['admin']['max_retries'] ?? ($config['admin']['max_retries'] ?? 5)),
        'auto_refresh' => (int)($input['admin']['auto_refresh'] ?? ($config['admin']['auto_refresh'] ?? 1)),
    ];

    foreach ($providers as $key => $defaultsRow) {
        if (!isset($config['providers'][$key]) || !is_array($config['providers'][$key])) {
            $config['providers'][$key] = $defaultsRow;
        }

        foreach ($defaultsRow as $field => $defaultValue) {
            $config['providers'][$key][$field] = $config['providers'][$key][$field] ?? $defaultValue;
        }
    }

    $config['providers']['brevo']['sender_email'] = trim($input['brevo']['sender_email'] ?? ($config['providers']['brevo']['sender_email'] ?? ''));
    $config['providers']['brevo']['sender_name'] = trim($input['brevo']['sender_name'] ?? ($config['providers']['brevo']['sender_name'] ?? ''));
    $config['providers']['brevo']['api_key'] = trim($input['brevo']['api_key'] ?? ($config['providers']['brevo']['api_key'] ?? ''));

    $config['providers']['mailjet']['sender_email'] = trim($input['mailjet']['sender_email'] ?? ($config['providers']['mailjet']['sender_email'] ?? ''));
    $config['providers']['mailjet']['sender_name'] = trim($input['mailjet']['sender_name'] ?? ($config['providers']['mailjet']['sender_name'] ?? ''));
    $config['providers']['mailjet']['api_key'] = trim($input['mailjet']['api_key'] ?? ($config['providers']['mailjet']['api_key'] ?? ''));
    $config['providers']['mailjet']['api_secret'] = trim($input['mailjet']['api_secret'] ?? ($config['providers']['mailjet']['api_secret'] ?? ''));

    $config['providers']['aws_ses']['sender_email'] = trim($input['aws_ses']['sender_email'] ?? ($config['providers']['aws_ses']['sender_email'] ?? ''));
    $config['providers']['aws_ses']['sender_name'] = trim($input['aws_ses']['sender_name'] ?? ($config['providers']['aws_ses']['sender_name'] ?? ''));
    $config['providers']['aws_ses']['access_key'] = trim($input['aws_ses']['access_key'] ?? ($config['providers']['aws_ses']['access_key'] ?? ''));
    $config['providers']['aws_ses']['secret_key'] = trim($input['aws_ses']['secret_key'] ?? ($config['providers']['aws_ses']['secret_key'] ?? ''));
    $config['providers']['aws_ses']['region'] = trim($input['aws_ses']['region'] ?? ($config['providers']['aws_ses']['region'] ?? ''));

    $config['providers']['smtp']['sender_email'] = trim($input['smtp']['sender_email'] ?? ($config['providers']['smtp']['sender_email'] ?? ''));
    $config['providers']['smtp']['sender_name'] = trim($input['smtp']['sender_name'] ?? ($config['providers']['smtp']['sender_name'] ?? ''));
    $config['providers']['smtp']['host'] = trim($input['smtp']['host'] ?? ($config['providers']['smtp']['host'] ?? ''));
    $config['providers']['smtp']['port'] = trim($input['smtp']['port'] ?? ($config['providers']['smtp']['port'] ?? ''));
    $config['providers']['smtp']['username'] = trim($input['smtp']['username'] ?? ($config['providers']['smtp']['username'] ?? ''));
    $config['providers']['smtp']['password'] = trim($input['smtp']['password'] ?? ($config['providers']['smtp']['password'] ?? ''));
    $config['providers']['smtp']['encryption'] = trim($input['smtp']['encryption'] ?? ($config['providers']['smtp']['encryption'] ?? 'tls'));

    $config['providers']['mailgun']['sender_email'] = trim($input['mailgun']['sender_email'] ?? ($config['providers']['mailgun']['sender_email'] ?? ''));
    $config['providers']['mailgun']['sender_name'] = trim($input['mailgun']['sender_name'] ?? ($config['providers']['mailgun']['sender_name'] ?? ''));
    $config['providers']['mailgun']['api_key'] = trim($input['mailgun']['api_key'] ?? ($config['providers']['mailgun']['api_key'] ?? ''));
    $config['providers']['mailgun']['domain'] = trim($input['mailgun']['domain'] ?? ($config['providers']['mailgun']['domain'] ?? ''));
    $config['providers']['mailgun']['region'] = trim($input['mailgun']['region'] ?? ($config['providers']['mailgun']['region'] ?? 'api.eu.mailgun.net'));

    $config['providers']['sendpulse']['sender_email'] = trim($input['sendpulse']['sender_email'] ?? ($config['providers']['sendpulse']['sender_email'] ?? ''));
    $config['providers']['sendpulse']['sender_name'] = trim($input['sendpulse']['sender_name'] ?? ($config['providers']['sendpulse']['sender_name'] ?? ''));
    $config['providers']['sendpulse']['user_id'] = trim($input['sendpulse']['user_id'] ?? ($config['providers']['sendpulse']['user_id'] ?? ''));
    $config['providers']['sendpulse']['secret'] = trim($input['sendpulse']['secret'] ?? ($config['providers']['sendpulse']['secret'] ?? ''));

    $config['providers']['mailrelay']['sender_email'] = trim($input['mailrelay']['sender_email'] ?? ($config['providers']['mailrelay']['sender_email'] ?? ''));
    $config['providers']['mailrelay']['sender_name'] = trim($input['mailrelay']['sender_name'] ?? ($config['providers']['mailrelay']['sender_name'] ?? ''));
    $config['providers']['mailrelay']['api_key'] = trim($input['mailrelay']['api_key'] ?? ($config['providers']['mailrelay']['api_key'] ?? ''));
    $config['providers']['mailrelay']['api_url'] = trim($input['mailrelay']['api_url'] ?? ($config['providers']['mailrelay']['api_url'] ?? ''));

    $config['providers']['rapidmail']['sender_email'] = trim($input['rapidmail']['sender_email'] ?? ($config['providers']['rapidmail']['sender_email'] ?? ''));
    $config['providers']['rapidmail']['sender_name'] = trim($input['rapidmail']['sender_name'] ?? ($config['providers']['rapidmail']['sender_name'] ?? ''));
    $config['providers']['rapidmail']['username'] = trim($input['rapidmail']['username'] ?? ($config['providers']['rapidmail']['username'] ?? ''));
    $config['providers']['rapidmail']['password'] = trim($input['rapidmail']['password'] ?? ($config['providers']['rapidmail']['password'] ?? ''));

    $config['providers']['benchmarkmail']['sender_email'] = trim($input['benchmarkmail']['sender_email'] ?? ($config['providers']['benchmarkmail']['sender_email'] ?? ''));
    $config['providers']['benchmarkmail']['sender_name'] = trim($input['benchmarkmail']['sender_name'] ?? ($config['providers']['benchmarkmail']['sender_name'] ?? ''));
    $config['providers']['benchmarkmail']['api_key'] = trim($input['benchmarkmail']['api_key'] ?? ($config['providers']['benchmarkmail']['api_key'] ?? ''));
    $config['providers']['benchmarkmail']['api_url'] = trim($input['benchmarkmail']['api_url'] ?? ($config['providers']['benchmarkmail']['api_url'] ?? ''));

    $config['cron'] = [
        'enabled' => (int)($input['cron']['enabled'] ?? ($config['cron']['enabled'] ?? 1)),
        'token' => trim($input['cron']['token'] ?? ($config['cron']['token'] ?? '')),
        'expires_at' => (int)($input['cron']['expires_at'] ?? ($config['cron']['expires_at'] ?? 0)),
        'auto_trigger_on_publish' => (int)($input['cron']['auto_trigger_on_publish'] ?? ($config['cron']['auto_trigger_on_publish'] ?? 1)),
        'auto_trigger_on_dashboard' => (int)($input['cron']['auto_trigger_on_dashboard'] ?? ($config['cron']['auto_trigger_on_dashboard'] ?? 0)),
        'max_runs' => (int)($input['cron']['max_runs'] ?? ($config['cron']['max_runs'] ?? 20)),
    ];

    if (empty($config['cron']['token'])) {
        $config['cron']['token'] = bin2hex(random_bytes(16));
        $config['cron']['expires_at'] = time() + 86400;
    }

    saveEmailSettingsToDb($tenantId, $config);

    jsonResponse(['success' => true]);
}

function testEmailAction($input) {
    requireAdmin();

    $email = trim($input['email'] ?? '');

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'error' => 'Email de test invalide'], 400);
    }

    $html = '<html><body style="font-family:Arial,sans-serif"><h2>Email de test CEDLEMEC</h2><p>La configuration email fonctionne correctement.</p></body></html>';

    $override = [
        'reply_mode' => trim($input['reply_mode'] ?? 'noreply'),
        'reply_to_email' => trim($input['reply_to_email'] ?? ''),
        'reply_to_name' => trim($input['reply_to_name'] ?? '')
    ];

    $result = sendTransactionalEmail(
        $email,
        'CEDLEMEC - Email de test',
        $html,
        $override
    );

    if (empty($result['success'])) {
        jsonResponse([
            'success' => false,
            'error' => $result['error'] ?? 'Échec envoi',
            'details' => $result
        ], 500);
    }

    jsonResponse([
        'success' => true,
        'result' => $result
    ]);
}

function testPublicationAction($input) {
    requireAdmin();

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $config = loadEmailSettingsFromDb($tenantId);

    $email = trim((string)($input['email'] ?? ''));
    $subject = trim((string)($input['subject'] ?? 'Test publication'));
    $html = (string)($input['html'] ?? '');

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'error' => 'Email de test invalide'], 400);
    }

    if (trim($html) === '') {
        jsonResponse(['success' => false, 'error' => 'Contenu HTML manquant'], 400);
    }

    $override = [
        'reply_mode' => trim((string)($config['reply_mode'] ?? 'noreply')),
        'reply_to_email' => trim((string)($config['reply_to_email'] ?? '')),
        'reply_to_name' => trim((string)($config['reply_to_name'] ?? ''))
    ];

    if (($override['reply_mode'] ?? 'noreply') !== 'reply_to') {
        $override['reply_mode'] = 'noreply';
        $override['reply_to_email'] = '';
        $override['reply_to_name'] = '';
    }

    $result = sendTransactionalEmail($email, $subject, $html, $override);

    if (empty($result['success'])) {
        jsonResponse([
            'success' => false,
            'error' => $result['error'] ?? 'Échec envoi',
            'details' => $result
        ], 500);
    }

    jsonResponse([
        'success' => true,
        'result' => $result
    ]);
}

function getPublicationsAction() {
    requireAdmin();
    require_once __DIR__ . '/db.php';

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $pdo = db();

    $sql = "
        SELECT
            p.id,
            p.internal_title,
            p.subject,
            p.html_content,
            p.created_at,
            COALESCE(SUM(CASE WHEN q.status IN ('queued', 'retry', 'processing', 'blocked') THEN 1 ELSE 0 END), 0) AS queued_count,
            COALESCE(SUM(CASE WHEN q.status = 'sent' THEN 1 ELSE 0 END), 0) AS sent_count,
            COALESCE(SUM(CASE WHEN q.status = 'failed' THEN 1 ELSE 0 END), 0) AS failed_count,
            COALESCE(SUM(CASE WHEN q.status = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled_count
        FROM publications p
        LEFT JOIN queue_jobs q
            ON q.publication_id = p.id
           AND q.tenant_id = p.tenant_id
        WHERE p.tenant_id = ?
        GROUP BY p.id, p.internal_title, p.subject, p.html_content, p.created_at
        ORDER BY p.created_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$tenantId]);

    $items = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'publications' => $items
    ]);
}

function publishAction($input) {
    requireAdmin();
    require_once __DIR__ . '/db.php';

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $config = loadEmailSettingsFromDb($tenantId);

    $internalTitle = trim((string)($input['internal_title'] ?? ''));
    $subject = trim((string)($input['subject'] ?? ''));
    $html = (string)($input['html_content'] ?? '');

    $replyMode = trim((string)($config['reply_mode'] ?? 'noreply'));
    $replyToEmail = trim((string)($config['reply_to_email'] ?? ''));
    $replyToName = trim((string)($config['reply_to_name'] ?? ''));

    if ($replyMode !== 'reply_to') {
        $replyMode = 'noreply';
        $replyToEmail = '';
        $replyToName = '';
    }

    if ($internalTitle === '' || $subject === '' || trim($html) === '') {
        jsonResponse(['success' => false, 'error' => 'Champs publication manquants'], 400);
    }

    $pdo = db();

    $stmt = $pdo->prepare("
        SELECT id, email
        FROM contacts
        WHERE tenant_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$tenantId]);
    $contacts = $stmt->fetchAll();

    if (!$contacts) {
        jsonResponse(['success' => false, 'error' => 'Aucun utilisateur à notifier'], 400);
    }

    $pubId = 'pub_' . bin2hex(random_bytes(8));
    $now = now();

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare("
            INSERT INTO publications (
                id, tenant_id, internal_title, subject, html_content, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $pubId,
            $tenantId,
            $internalTitle,
            $subject,
            $html,
            $now,
            $now
        ]);

        $insertJob = $pdo->prepare("
            INSERT INTO queue_jobs (
                id,
                tenant_id,
                publication_id,
                dedupe_key,
                recipient_email,
                subject,
                html,
                reply_mode,
                reply_to_email,
                reply_to_name,
                provider,
                status,
                attempts,
                max_attempts,
                scheduled_at,
                next_attempt_at,
                locked_at,
                locked_by,
                sent_at,
                provider_message_id,
                last_error,
                last_response_code,
                source,
                created_at,
                updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $queuedCount = 0;
        $duplicateCount = 0;

        foreach ($contacts as $contact) {
            $email = strtolower(trim((string)($contact['email'] ?? '')));

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $dedupeKey = hash(
                'sha256',
                $tenantId . '|' . $email . '|' . $subject . '|' . sha1($html) . '|publication|' . $pubId
            );

            try {
                $insertJob->execute([
                    'job_' . bin2hex(random_bytes(8)),
                    $tenantId,
                    $pubId,
                    $dedupeKey,
                    $email,
                    $subject,
                    $html,
                    $replyMode,
                    $replyToEmail,
                    $replyToName,
                    '',
                    'queued',
                    0,
                    5,
                    $now,
                    $now,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    'publication',
                    $now,
                    $now
                ]);

                $queuedCount++;
            } catch (PDOException $e) {
                if ((int)$e->getCode() === 23000) {
                    $duplicateCount++;
                    continue;
                }

                throw $e;
            }
        }

        $pdo->commit();

        $cronTriggered = false;
        $queueResult = null;

        $cronEnabled = (int)($config['cron']['enabled'] ?? 1);
        $autoTrigger = (int)($config['cron']['auto_trigger_on_publish'] ?? 0);

        if ($cronEnabled === 1 && $autoTrigger === 1) {
            $queueResult = processQueueNowInternal($tenantId, 100);
            $cronTriggered = true;
        }

        jsonResponse([
            'success' => true,
            'publication_id' => $pubId,
            'queued_count' => $queuedCount,
            'duplicate_count' => $duplicateCount,
            'total_contacts' => count($contacts),
            'cron_triggered' => $cronTriggered,
            'queue_result' => $queueResult
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        jsonResponse([
            'success' => false,
            'error' => 'Erreur lors de la publication',
            'details' => $e->getMessage()
        ], 500);
    }
}

function triggerCronInBackground(string $token): bool {
    if ($token === '') {
        return false;

    }
    if (!function_exists('curl_init')) {
        return false;
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    $cronPath = preg_replace('#/api$#', '', $scriptDir) . '/cron.php';
    $cronUrl = $scheme . '://' . $host . $cronPath . '?token=' . urlencode($token);

    $ch = curl_init($cronUrl);
    if (!$ch) {
        return false;
    }

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    return $response !== false && $httpCode >= 200 && $httpCode < 300 && $error === '';
}

function deletePublicationAction($input) {
    requireAdmin();
    require_once __DIR__ . '/db.php';

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $id = trim($input['id'] ?? '');
    if ($id === '') {
        jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
    }

    $pdo = db();

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare("
            UPDATE queue_jobs
            SET status = 'cancelled',
                locked_at = NULL,
                locked_by = NULL,
                last_error = 'Publication supprimée',
                updated_at = ?
            WHERE tenant_id = ?
              AND publication_id = ?
              AND status NOT IN ('sent', 'failed', 'cancelled')
        ");
        $stmt->execute([now(), $tenantId, $id]);
        $cancelled = $stmt->rowCount();

        $stmt = $pdo->prepare("
            DELETE FROM publications
            WHERE tenant_id = ?
              AND id = ?
        ");
        $stmt->execute([$tenantId, $id]);

        $pdo->commit();

        jsonResponse([
            'success' => true,
            'cancelled_jobs' => $cancelled
        ]);
    } catch (Throwable $e) {
        $pdo->rollBack();

        jsonResponse([
            'success' => false,
            'error' => 'Erreur suppression publication',
            'details' => $e->getMessage()
        ], 500);
    }
}

function deletePublicationsAction($input) {
    requireAdmin();
    require_once __DIR__ . '/db.php';

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $ids = array_values(array_filter(array_map('strval', $input['ids'] ?? [])));
    if (!$ids) {
        jsonResponse(['success' => false, 'error' => 'Aucun ID reçu'], 400);
    }

    $pdo = db();

    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $pdo->beginTransaction();

    try {
        $params1 = array_merge([now(), $tenantId], $ids);
        $stmt = $pdo->prepare("
            UPDATE queue_jobs
            SET status = 'cancelled',
                locked_at = NULL,
                locked_by = NULL,
                last_error = 'Publication supprimée',
                updated_at = ?
            WHERE tenant_id = ?
              AND publication_id IN ($placeholders)
              AND status NOT IN ('sent', 'failed', 'cancelled')
        ");
        $stmt->execute($params1);
        $cancelled = $stmt->rowCount();

        $params2 = array_merge([$tenantId], $ids);
        $stmt = $pdo->prepare("
            DELETE FROM publications
            WHERE tenant_id = ?
              AND id IN ($placeholders)
        ");
        $stmt->execute($params2);

        $pdo->commit();

        jsonResponse([
            'success' => true,
            'cancelled_jobs' => $cancelled
        ]);
    } catch (Throwable $e) {
        $pdo->rollBack();

        jsonResponse([
            'success' => false,
            'error' => 'Erreur suppression publications',
            'details' => $e->getMessage()
        ], 500);
    }
}

function getEmailStatsAction() {
    requireAdmin();
    require_once __DIR__ . '/db.php';

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $config = loadEmailSettingsFromDb($tenantId);
    $stats = loadJsonFile(EMAIL_STATS_FILE, []);
    $events = loadJsonFile(EMAIL_EVENTS_FILE, []);
    $rateLimit = loadRateLimit();

    if (!is_array($stats)) {
        $stats = [];
    }

    if (!is_array($events)) {
        $events = [];
    }

    if (!is_array($rateLimit)) {
        $rateLimit = [];
    }

    $todayEvents = filterEventsToday($events);
    $hourEvents = filterEventsCurrentHour($events);

    $provider = (string)($config['provider'] ?? '');
    $limits = is_array($config['limits'] ?? null) ? $config['limits'] : [];
    $configuredProviders = getConfiguredProviders($config);

    $sentToday = safeCountByStatus($todayEvents, 'sent');
    $sentHour = safeCountByStatus($hourEvents, 'sent');
    $failedToday = safeCountByStatus($todayEvents, 'failed');
    $retryToday = safeCountByStatus($todayEvents, 'retry');
    $blockedToday = safeCountByStatus($todayEvents, 'blocked');
    $bounceCount = safeCountByStatus($todayEvents, 'bounced')
        + safeCountByStatus($todayEvents, 'soft_bounced')
        + safeCountByStatus($todayEvents, 'hard_bounced');

    $pdo = db();

    $stmt = $pdo->prepare("
        SELECT
            status,
            COUNT(*) AS total
        FROM queue_jobs
        WHERE tenant_id = ?
        GROUP BY status
    ");
    $stmt->execute([$tenantId]);
    $queueRows = $stmt->fetchAll();

    $queueCounts = [
        'queued' => 0,
        'retry' => 0,
        'processing' => 0,
        'blocked' => 0,
        'sent' => 0,
        'failed' => 0,
        'cancelled' => 0,
    ];

    foreach ($queueRows as $row) {
        $status = strtolower(trim((string)($row['status'] ?? '')));
        $total = (int)($row['total'] ?? 0);

        if ($status !== '') {
            $queueCounts[$status] = $total;
        }
    }

    $queuedCount = $queueCounts['queued'] + $queueCounts['retry'] + $queueCounts['blocked'];
    $processingCount = $queueCounts['processing'];

    $eventsPreview = array_slice(array_reverse(array_values($events)), 0, 12);

    $remainingSeconds = max(0, (int)($rateLimit['next_allowed_time'] ?? 0) - time());
    $rateLimitActive = $remainingSeconds > 0;

    jsonResponse([
        'success' => true,
        'stats' => [
            'provider' => $provider,
            'providers_configured_count' => count($configuredProviders),

            'sent' => $sentToday,
            'sent_today' => $sentToday,
            'sent_hour' => $sentHour,
            'failed' => $failedToday,
            'retry' => $retryToday,
            'processing' => $processingCount,
            'queued' => $queuedCount,
            'blocked' => $blockedToday,
            'bounce' => $bounceCount,

            'queue_totals' => $queueCounts,

            'limits' => [
                'per_hour' => (int)($limits['per_hour'] ?? 0),
                'per_day' => (int)($limits['per_day'] ?? 0),
                'warmup_mode' => (string)($limits['warmup_mode'] ?? '0')
            ],

            'queue_status' => [
                'active' => ($queuedCount > 0 || $processingCount > 0),
                'message' => ($queuedCount > 0 || $processingCount > 0) ? 'Active' : 'Idle'
            ],

            'rate_limit' => [
                'active' => $rateLimitActive,
                'remaining_seconds' => $remainingSeconds,
                'next_allowed_time' => (int)($rateLimit['next_allowed_time'] ?? 0),
                'provider' => (string)($rateLimit['provider'] ?? ''),
                'reason' => (string)($rateLimit['reason'] ?? '')
            ],

            'events_preview' => $eventsPreview,

            'system' => [
                'cpu_usage' => null,
                'ram_usage' => null,
                'disk_usage' => (function () {
                    $total = @disk_total_space(DATA_DIR);
                    $free = @disk_free_space(DATA_DIR);

                    if (!$total || $total <= 0 || $free === false) {
                        return null;
                    }

                    return round((1 - ($free / $total)) * 100, 1);
                })(),
                'php_memory_mb' => formatBytesToMb(memory_get_usage(true)),
                'php_memory_peak_mb' => formatBytesToMb(memory_get_peak_usage(true)),
                'cron_last_run' => $stats['updated_at'] ?? null,
                'queue_workers' => $processingCount
            ],

            'updated_at' => now()
        ]
    ]);
}

function getQueueAction($input = []) {
    requireAdmin();
    require_once __DIR__ . '/db.php';

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $page = max(1, (int)($input['page'] ?? $_GET['page'] ?? 1));
    $perPage = max(1, min(200, (int)($input['per_page'] ?? $_GET['per_page'] ?? 50)));
    $search = trim((string)($input['search'] ?? $_GET['search'] ?? ''));

    $pdo = db();

    $where = " WHERE tenant_id = ? ";
    $params = [$tenantId];

    if ($search !== '') {
        $where .= " AND (
            recipient_email LIKE ?
            OR provider LIKE ?
            OR status LIKE ?
            OR subject LIKE ?
        ) ";
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $countSql = "SELECT COUNT(*) FROM queue_jobs" . $where;
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $sql = "
        SELECT
            id,
            tenant_id,
            publication_id,
            recipient_email,
            subject,
            provider,
            status,
            attempts,
            max_attempts,
            scheduled_at,
            next_attempt_at,
            locked_at,
            locked_by,
            sent_at,
            provider_message_id,
            last_error,
            last_response_code,
            source,
            created_at,
            updated_at
        FROM queue_jobs
        {$where}
        ORDER BY created_at DESC
        LIMIT {$perPage} OFFSET {$offset}
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'queue' => $items,
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages
        ]
    ]);
}

function formatBytesToMb($bytes) {
    return round(((int)$bytes) / 1024 / 1024, 2);
}

function safeCountByStatus(array $events, string $status): int {
    $status = strtolower(trim($status));
    $count = 0;

    foreach ($events as $event) {
        if (!is_array($event)) continue;
        if (strtolower((string)($event['status'] ?? '')) === $status) {
            $count++;
        }
    }

    return $count;
}

function filterEventsToday(array $events): array {
    $today = date('Y-m-d');

    return array_values(array_filter($events, function ($event) use ($today) {
        if (!is_array($event)) return false;
        $createdAt = (string)($event['created_at'] ?? '');
        return str_starts_with($createdAt, $today);
    }));
}

function filterEventsCurrentHour(array $events): array {
    $hour = date('Y-m-d H');

    return array_values(array_filter($events, function ($event) use ($hour) {
        if (!is_array($event)) return false;
        $createdAt = (string)($event['created_at'] ?? '');
        return str_starts_with($createdAt, $hour);
    }));
}

function getProviderKeys(array $config): array {
    $providers = $config['providers'] ?? [];
    if (!is_array($providers)) return [];
    return array_keys($providers);
}

function getConfiguredProviders(array $config): array {
    $providers = $config['providers'] ?? [];
    if (!is_array($providers)) return [];

    $active = [];

    foreach ($providers as $name => $providerConfig) {
        if (!is_array($providerConfig)) continue;

        $hasAnyCredential = false;
        foreach ($providerConfig as $value) {
            if (is_string($value) && trim($value) !== '') {
                $hasAnyCredential = true;
                break;
            }
        }

        if ($hasAnyCredential) {
            $active[] = $name;
        }
    }

    return $active;
}

function getEmailLogsAction($input = []) {
    requireAdmin();

    $page = max(1, (int)($input['page'] ?? $_GET['page'] ?? 1));
    $perPage = max(1, min(200, (int)($input['per_page'] ?? $_GET['per_page'] ?? 50)));
    $search = trim((string)($input['search'] ?? $_GET['search'] ?? ''));
    $status = trim((string)($input['status'] ?? $_GET['status'] ?? ''));
    $provider = trim((string)($input['provider'] ?? $_GET['provider'] ?? ''));

    $events = loadJsonFile(EMAIL_EVENTS_FILE, []);
    if (!is_array($events)) {
        $events = [];
    }

    $indexed = [];
    foreach ($events as $index => $event) {
        if (!is_array($event)) {
            continue;
        }

        $event['_index'] = (int)$index;
        $indexed[] = $event;
    }

    $indexed = array_reverse($indexed);

    $items = array_values(array_filter($indexed, function ($event) use ($search, $status, $provider) {
        if ($status !== '' && ($event['status'] ?? '') !== $status) {
            return false;
        }

        if ($provider !== '' && ($event['provider'] ?? '') !== $provider) {
            return false;
        }

        if ($search !== '') {
            $haystack = mb_strtolower(
                ($event['email'] ?? '') . ' ' .
                ($event['status'] ?? '') . ' ' .
                ($event['provider'] ?? '') . ' ' .
                ($event['error'] ?? '') . ' ' .
                ($event['subject'] ?? '')
            );

            if (mb_stripos($haystack, mb_strtolower($search)) === false) {
                return false;
            }
        }

        return true;
    }));

    $total = count($items);
    $offset = ($page - 1) * $perPage;

    $pageItems = array_slice($items, $offset, $perPage);
    $pageItems = array_map(function ($event) {
        $event['id'] = (string)($event['_index'] ?? '');
        unset($event['_index']);
        return $event;
    }, $pageItems);

    jsonResponse([
        'success' => true,
        'logs' => $pageItems,
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => max(1, (int)ceil($total / $perPage))
        ],
        'filters' => [
            'search' => $search,
            'status' => $status,
            'provider' => $provider
        ]
    ]);
}

function deleteEmailLogsAction($input = []) {
    requireAdmin();

    $ids = array_values(array_unique(array_filter(array_map('strval', $input['ids'] ?? []))));
    if (!$ids) {
        jsonResponse(['success' => false, 'error' => 'Aucun log sélectionné'], 400);
    }

    $events = loadJsonFile(EMAIL_EVENTS_FILE, []);
    if (!is_array($events)) {
        $events = [];
    }

    $before = count($events);

    $events = array_values(array_filter($events, function ($event, $index) use ($ids) {
        return !in_array((string)$index, $ids, true);
    }, ARRAY_FILTER_USE_BOTH));

    saveJsonFile(EMAIL_EVENTS_FILE, $events);

    jsonResponse([
        'success' => true,
        'deleted' => $before - count($events)
    ]);
}

function resetLimitsAction($input = []) {
    requireAdmin();

    saveJsonFile(RATE_LIMIT_FILE, [
        'blocked_until' => 0,
        'updated_at' => now()
    ]);

    jsonResponse([
        'success' => true,
        'message' => 'Limites réinitialisées'
    ]);
}
function processQueueNowInternal(string $tenantId, int $limit = 100): array {
    require_once __DIR__ . '/db.php';

    $pdo = db();
    $limit = max(1, $limit);

    $stmt = $pdo->prepare("
        SELECT *
        FROM queue_jobs
        WHERE tenant_id = ?
          AND status IN ('queued', 'retry')
        ORDER BY created_at ASC
        LIMIT {$limit}
    ");
    $stmt->execute([$tenantId]);
    $jobs = $stmt->fetchAll();

    $processed = 0;
    $sent = 0;
    $failed = 0;

    $config = loadEmailSettingsFromDb($tenantId);

    $defaultReplyMode = trim((string)($config['reply_mode'] ?? 'noreply'));
    $defaultReplyToEmail = trim((string)($config['reply_to_email'] ?? ''));
    $defaultReplyToName = trim((string)($config['reply_to_name'] ?? ''));

    foreach ($jobs as $job) {
        $processed++;

        $jobId = (string)($job['id'] ?? '');
        $attempts = (int)($job['attempts'] ?? 0);
        $maxAttempts = (int)($job['max_attempts'] ?? 5);
        $now = now();

        $pdo->prepare("
            UPDATE queue_jobs
            SET status = 'processing',
                locked_at = ?,
                locked_by = ?,
                updated_at = ?
            WHERE tenant_id = ?
              AND id = ?
        ")->execute([
            $now,
            'processQueueNowInternal',
            $now,
            $tenantId,
            $jobId
        ]);

        $jobReplyMode = trim((string)($job['reply_mode'] ?? ''));
        $jobReplyToEmail = trim((string)($job['reply_to_email'] ?? ''));
        $jobReplyToName = trim((string)($job['reply_to_name'] ?? ''));

        $override = [
            'reply_mode' => $jobReplyMode !== '' ? $jobReplyMode : $defaultReplyMode,
            'reply_to_email' => $jobReplyToEmail !== '' ? $jobReplyToEmail : $defaultReplyToEmail,
            'reply_to_name' => $jobReplyToName !== '' ? $jobReplyToName : $defaultReplyToName,
            'publication_id' => trim((string)($job['publication_id'] ?? ''))
        ];

        $result = sendTransactionalEmail(
            trim((string)($job['recipient_email'] ?? '')),
            trim((string)($job['subject'] ?? '')),
            (string)($job['html'] ?? ''),
            $override
        );

        $attempts++;
        $now = now();

        if (!empty($result['success'])) {
            $pdo->prepare("
                UPDATE queue_jobs
                SET status = 'sent',
                    attempts = ?,
                    sent_at = ?,
                    provider = ?,
                    provider_message_id = ?,
                    last_response_code = ?,
                    next_attempt_at = NULL,
                    locked_at = NULL,
                    locked_by = NULL,
                    last_error = NULL,
                    updated_at = ?
                WHERE tenant_id = ?
                  AND id = ?
            ")->execute([
                $attempts,
                $now,
                (string)($result['provider'] ?? ($job['provider'] ?? '')),
                (string)($result['provider_message_id'] ?? ''),
                (string)($result['status_code'] ?? ''),
                $now,
                $tenantId,
                $jobId
            ]);

            $sent++;
            continue;
        }

        $newStatus = ($attempts >= $maxAttempts) ? 'failed' : 'retry';
        $retryAfter = (int)($result['retry_after'] ?? 60);
        if ($retryAfter <= 0) {
            $retryAfter = 60;
        }

        $nextAttemptAt = $newStatus === 'retry'
            ? date('Y-m-d H:i:s', time() + $retryAfter)
            : null;

        $pdo->prepare("
            UPDATE queue_jobs
            SET status = ?,
                attempts = ?,
                provider = ?,
                provider_message_id = ?,
                last_response_code = ?,
                last_error = ?,
                next_attempt_at = ?,
                locked_at = NULL,
                locked_by = NULL,
                updated_at = ?
            WHERE tenant_id = ?
              AND id = ?
        ")->execute([
            $newStatus,
            $attempts,
            (string)($result['provider'] ?? ($job['provider'] ?? '')),
            (string)($result['provider_message_id'] ?? ''),
            (string)($result['status_code'] ?? ''),
            (string)($result['error'] ?? 'Échec envoi'),
            $nextAttemptAt,
            $now,
            $tenantId,
            $jobId
        ]);

        if ($newStatus === 'failed') {
            $failed++;
        }
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM queue_jobs
        WHERE tenant_id = ?
          AND status IN ('queued', 'retry', 'processing')
    ");
    $stmt->execute([$tenantId]);
    $remaining = (int)$stmt->fetchColumn();

    return [
        'processed' => $processed,
        'sent' => $sent,
        'failed' => $failed,
        'remaining' => $remaining
    ];
}

function processQueueNowAction($input = []) {
    requireAdmin();

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $result = processQueueNowInternal($tenantId, 100);

    jsonResponse([
        'success' => true,
        'message' => 'Traitement de la queue terminé',
        'processed' => $result['processed'],
        'sent' => $result['sent'],
        'failed' => $result['failed'],
        'remaining' => $result['remaining']
    ]);
}

function retryFailedQueueAction($input = []) {
    requireAdmin();
    require_once __DIR__ . '/db.php';

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $pdo = db();

    $stmt = $pdo->prepare("
        UPDATE queue_jobs
        SET status = 'queued',
            updated_at = ?,
            last_error = NULL,
            locked_at = NULL,
            locked_by = NULL
        WHERE tenant_id = ?
          AND status IN ('failed', 'retry', 'blocked')
    ");
    $stmt->execute([now(), $tenantId]);

    jsonResponse([
        'success' => true,
        'message' => 'Jobs relancés',
        'retried' => $stmt->rowCount()
    ]);
}

function clearQueueAction($input = []) {
    requireAdmin();
    require_once __DIR__ . '/db.php';

    $tenantId = currentTenantId();
    if (!$tenantId) {
        jsonResponse(['success' => false, 'error' => 'Tenant manquant'], 400);
    }

    $pdo = db();

    $stmt = $pdo->prepare("
        DELETE FROM queue_jobs
        WHERE tenant_id = ?
          AND status NOT IN ('sent', 'cancelled')
    ");
    $stmt->execute([$tenantId]);
    $deleted = $stmt->rowCount();

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM queue_jobs
        WHERE tenant_id = ?
    ");
    $stmt->execute([$tenantId]);
    $remaining = (int)$stmt->fetchColumn();

    jsonResponse([
        'success' => true,
        'message' => 'Queue vidée',
        'deleted' => $deleted,
        'remaining' => $remaining
    ]);
}