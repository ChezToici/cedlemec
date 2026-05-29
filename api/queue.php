<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/mailer.php';

function ensureQueueFile() {
    if (!file_exists(QUEUE_FILE)) {
        file_put_contents(QUEUE_FILE, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}

function loadQueue() {
    ensureQueueFile();
    $raw = @file_get_contents(QUEUE_FILE);
    $data = json_decode($raw ?: '[]', true);
    return is_array($data) ? $data : [];
}

function saveQueue(array $queue) {
    file_put_contents(
        QUEUE_FILE,
        json_encode(array_values($queue), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );
}

function nowTs() {
    return time();
}

function nowDate() {
    return date('Y-m-d H:i:s');
}

function generateJobId() {
    try {
        return bin2hex(random_bytes(16));
    } catch (Throwable $e) {
        return sha1(uniqid('job_', true) . mt_rand());
    }
}

function getWorkerId() {
    $host = gethostname() ?: 'localhost';
    return $host . ':' . getmypid();
}

function normalizeEmailStatus($status) {
    $allowed = ['queued', 'processing', 'sent', 'retry', 'failed', 'blocked', 'cancelled'];
    return in_array($status, $allowed, true) ? $status : 'queued';
}

function makeDedupeKey($recipientEmail, $subject, $html, $source = 'publication', $publicationId = null) {
    $base = mb_strtolower(trim((string)$recipientEmail)) . '|' .
            trim((string)$subject) . '|' .
            sha1((string)$html) . '|' .
            trim((string)$source) . '|' .
            trim((string)($publicationId ?? ''));
    return hash('sha256', $base);
}

function buildQueueJob(array $payload) {
    $recipientEmail = trim((string)($payload['recipient_email'] ?? ''));
    $subject = (string)($payload['subject'] ?? '');
    $html = (string)($payload['html'] ?? '');
    $source = (string)($payload['source'] ?? 'publication');
    $publicationId = $payload['publication_id'] ?? null;
    $provider = (string)($payload['provider'] ?? '');
    $scheduledAt = $payload['scheduled_at'] ?? nowDate();

    return [
        'job_id' => generateJobId(),
        'dedupe_key' => $payload['dedupe_key'] ?? makeDedupeKey($recipientEmail, $subject, $html, $source, $publicationId),
        'publication_id' => $publicationId,
        'recipient_email' => $recipientEmail,
        'subject' => $subject,
        'html' => $html,
        'provider' => $provider,
        'status' => normalizeEmailStatus($payload['status'] ?? 'queued'),
        'attempts' => max(0, (int)($payload['attempts'] ?? 0)),
        'max_attempts' => max(1, (int)($payload['max_attempts'] ?? 5)),
        'created_at' => $payload['created_at'] ?? nowDate(),
        'scheduled_at' => $scheduledAt,
        'next_attempt_at' => $payload['next_attempt_at'] ?? $scheduledAt,
        'locked_at' => $payload['locked_at'] ?? null,
        'locked_by' => $payload['locked_by'] ?? null,
        'sent_at' => $payload['sent_at'] ?? null,
        'provider_message_id' => $payload['provider_message_id'] ?? null,
        'last_error' => $payload['last_error'] ?? null,
        'last_response_code' => $payload['last_response_code'] ?? null,
        'source' => $source,
    ];
}

function queueJobExistsByDedupeKey($dedupeKey, array $queue = null) {
    $queue = $queue ?? loadQueue();
    foreach ($queue as $job) {
        if (($job['dedupe_key'] ?? '') !== $dedupeKey) {
            continue;
        }

        $status = $job['status'] ?? 'queued';
        if (in_array($status, ['queued', 'processing', 'retry', 'sent', 'blocked'], true)) {
            return true;
        }
    }
    return false;
}

function queueAddJob(array $payload) {
    $queue = loadQueue();
    $job = buildQueueJob($payload);

    if (queueJobExistsByDedupeKey($job['dedupe_key'], $queue)) {
        return [
            'success' => true,
            'duplicate' => true,
            'job_id' => null,
            'message' => 'Job déjà présent dans la queue'
        ];
    }

    $queue[] = $job;
    saveQueue($queue);

    return [
        'success' => true,
        'duplicate' => false,
        'job_id' => $job['job_id']
    ];
}

function queueAddBulkJobs(array $jobs) {
    $results = [
        'total' => 0,
        'added' => 0,
        'duplicates' => 0,
        'job_ids' => []
    ];

    foreach ($jobs as $payload) {
        $results['total']++;
        $res = queueAddJob($payload);
        if (!empty($res['duplicate'])) {
            $results['duplicates']++;
        } elseif (!empty($res['success'])) {
            $results['added']++;
            if (!empty($res['job_id'])) {
                $results['job_ids'][] = $res['job_id'];
            }
        }
    }

    return $results;
}

function releaseStaleLocks($lockTimeoutSeconds = 300) {
    $queue = loadQueue();
    $changed = false;
    $now = nowTs();

    foreach ($queue as &$job) {
        if (($job['status'] ?? '') !== 'processing') {
            continue;
        }

        $lockedAt = $job['locked_at'] ?? null;
        if (!$lockedAt) {
            continue;
        }

        $lockedTs = strtotime($lockedAt);
        if (!$lockedTs) {
            continue;
        }

        if (($now - $lockedTs) >= $lockTimeoutSeconds) {
            $job['status'] = 'retry';
            $job['locked_at'] = null;
            $job['locked_by'] = null;
            $job['next_attempt_at'] = nowDate();
            $job['last_error'] = 'Verrou expiré, job remis en retry';
            $changed = true;
        }
    }
    unset($job);

    if ($changed) {
        saveQueue($queue);
    }
}

function claimQueueJobs($limit = 10, $workerId = null) {
    $workerId = $workerId ?: getWorkerId();
    $limit = max(1, (int)$limit);

    releaseStaleLocks();

    $queue = loadQueue();
    $claimed = [];
    $now = nowTs();
    $changed = false;

    foreach ($queue as &$job) {
        if (count($claimed) >= $limit) {
            break;
        }

        $status = $job['status'] ?? 'queued';
        if (!in_array($status, ['queued', 'retry'], true)) {
            continue;
        }

        $nextAttemptAt = $job['next_attempt_at'] ?? $job['scheduled_at'] ?? null;
        $nextTs = $nextAttemptAt ? strtotime($nextAttemptAt) : $now;
        if ($nextTs && $nextTs > $now) {
            continue;
        }

        $job['status'] = 'processing';
        $job['locked_at'] = nowDate();
        $job['locked_by'] = $workerId;
        $claimed[] = $job;
        $changed = true;
    }
    unset($job);

    if ($changed) {
        saveQueue($queue);
    }

    return $claimed;
}

function queueMarkSent($jobId, array $sendResult = []) {
    $queue = loadQueue();
    $changed = false;

    foreach ($queue as &$job) {
        if (($job['job_id'] ?? '') !== $jobId) {
            continue;
        }

        $job['status'] = 'sent';
        $job['sent_at'] = nowDate();
        $job['locked_at'] = null;
        $job['locked_by'] = null;
        $job['attempts'] = (int)($job['attempts'] ?? 0) + 1;
        $job['last_error'] = null;
        $job['last_response_code'] = $sendResult['status_code'] ?? null;
        $job['provider_message_id'] = $sendResult['provider_message_id'] ?? ($sendResult['message_id'] ?? null);
        $changed = true;
        break;
    }
    unset($job);

    if ($changed) {
        saveQueue($queue);
    }

    return $changed;
}

function queueMarkRetry($jobId, $errorMessage = 'Retry demandé', $delaySeconds = 60, $statusCode = null) {
    $queue = loadQueue();
    $changed = false;

    foreach ($queue as &$job) {
        if (($job['job_id'] ?? '') !== $jobId) {
            continue;
        }

        $attempts = (int)($job['attempts'] ?? 0) + 1;
        $maxAttempts = (int)($job['max_attempts'] ?? 5);

        $job['attempts'] = $attempts;
        $job['locked_at'] = null;
        $job['locked_by'] = null;
        $job['last_error'] = $errorMessage;
        $job['last_response_code'] = $statusCode;
        $job['next_attempt_at'] = date('Y-m-d H:i:s', nowTs() + max(5, (int)$delaySeconds));

        if ($attempts >= $maxAttempts) {
            $job['status'] = 'failed';
        } else {
            $job['status'] = 'retry';
        }

        $changed = true;
        break;
    }
    unset($job);

    if ($changed) {
        saveQueue($queue);
    }

    return $changed;
}

function queueMarkFailed($jobId, $errorMessage = 'Échec', $statusCode = null) {
    $queue = loadQueue();
    $changed = false;

    foreach ($queue as &$job) {
        if (($job['job_id'] ?? '') !== $jobId) {
            continue;
        }

        $job['status'] = 'failed';
        $job['attempts'] = (int)($job['attempts'] ?? 0) + 1;
        $job['locked_at'] = null;
        $job['locked_by'] = null;
        $job['last_error'] = $errorMessage;
        $job['last_response_code'] = $statusCode;
        $changed = true;
        break;
    }
    unset($job);

    if ($changed) {
        saveQueue($queue);
    }

    return $changed;
}

function queueMarkBlocked($jobId, $errorMessage = 'Blocage provider', $retryAfterSeconds = 300, $statusCode = null) {
    $queue = loadQueue();
    $changed = false;

    foreach ($queue as &$job) {
        if (($job['job_id'] ?? '') !== $jobId) {
            continue;
        }

        $job['status'] = 'blocked';
        $job['attempts'] = (int)($job['attempts'] ?? 0) + 1;
        $job['locked_at'] = null;
        $job['locked_by'] = null;
        $job['last_error'] = $errorMessage;
        $job['last_response_code'] = $statusCode;
        $job['next_attempt_at'] = date('Y-m-d H:i:s', nowTs() + max(30, (int)$retryAfterSeconds));
        $changed = true;
        break;
    }
    unset($job);

    if ($changed) {
        saveQueue($queue);
    }

    return $changed;
}

function queueUnblockReadyJobs() {
    $queue = loadQueue();
    $changed = false;
    $now = nowTs();

    foreach ($queue as &$job) {
        if (($job['status'] ?? '') !== 'blocked') {
            continue;
        }

        $nextAttemptAt = $job['next_attempt_at'] ?? null;
        $nextTs = $nextAttemptAt ? strtotime($nextAttemptAt) : $now;

        if ($nextTs <= $now) {
            $job['status'] = 'retry';
            $changed = true;
        }
    }
    unset($job);

    if ($changed) {
        saveQueue($queue);
    }
}

function queueGetJobById($jobId) {
    $queue = loadQueue();
    foreach ($queue as $job) {
        if (($job['job_id'] ?? '') === $jobId) {
            return $job;
        }
    }
    return null;
}

function queueSummary() {
    $queue = loadQueue();

    $summary = [
        'queued' => 0,
        'processing' => 0,
        'sent' => 0,
        'retry' => 0,
        'failed' => 0,
        'blocked' => 0,
        'cancelled' => 0,
        'total' => count($queue),
    ];

    foreach ($queue as $job) {
        $status = $job['status'] ?? 'queued';
        if (!isset($summary[$status])) {
            $summary[$status] = 0;
        }
        $summary[$status]++;
    }

    return $summary;
}

function queueList($page = 1, $perPage = 50, array $filters = []) {
    $queue = loadQueue();

    $search = trim((string)($filters['search'] ?? ''));
    $statusFilter = trim((string)($filters['status'] ?? ''));
    $providerFilter = trim((string)($filters['provider'] ?? ''));

    $items = array_values(array_filter($queue, function ($job) use ($search, $statusFilter, $providerFilter) {
        if ($statusFilter !== '' && ($job['status'] ?? '') !== $statusFilter) {
            return false;
        }

        if ($providerFilter !== '' && ($job['provider'] ?? '') !== $providerFilter) {
            return false;
        }

        if ($search !== '') {
            $haystack = mb_strtolower(
                ($job['recipient_email'] ?? '') . ' ' .
                ($job['subject'] ?? '') . ' ' .
                ($job['job_id'] ?? '')
            );
            if (mb_stripos($haystack, mb_strtolower($search)) === false) {
                return false;
            }
        }

        return true;
    }));

    usort($items, function ($a, $b) {
        return strcmp(($b['created_at'] ?? ''), ($a['created_at'] ?? ''));
    });

    $total = count($items);
    $page = max(1, (int)$page);
    $perPage = max(1, min(200, (int)$perPage));
    $offset = ($page - 1) * $perPage;

    return [
        'items' => array_slice($items, $offset, $perPage),
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => max(1, (int)ceil($total / $perPage)),
        ],
        'summary' => queueSummary(),
    ];
}

function queueDeleteJobsByIds(array $jobIds) {
    $jobIds = array_values(array_filter(array_map('strval', $jobIds)));
    if (!$jobIds) {
        return 0;
    }

    $queue = loadQueue();
    $before = count($queue);

    $queue = array_values(array_filter($queue, function ($job) use ($jobIds) {
        return !in_array((string)($job['job_id'] ?? ''), $jobIds, true);
    }));

    saveQueue($queue);

    return $before - count($queue);
}

function queueCancelJobsByPublicationId($publicationId) {
    $publicationId = trim((string)$publicationId);
    if ($publicationId === '') {
        return 0;
    }

    $queue = loadQueue();
    $changed = false;
    $cancelled = 0;

    foreach ($queue as &$job) {
        if (($job['publication_id'] ?? '') !== $publicationId) {
            continue;
        }

        if (in_array(($job['status'] ?? 'queued'), ['sent', 'failed', 'cancelled'], true)) {
            continue;
        }

        $job['status'] = 'cancelled';
        $job['locked_at'] = null;
        $job['locked_by'] = null;
        $job['last_error'] = 'Publication supprimée';
        $cancelled++;
        $changed = true;
    }
    unset($job);

    if ($changed) {
        saveQueue($queue);
    }

    return $cancelled;
}

function queueGetPublicationStats($publicationId) {
    $publicationId = trim((string)$publicationId);
    if ($publicationId === '') {
        return [
            'queued_count' => 0,
            'sent_count' => 0,
            'failed_count' => 0,
            'cancelled_count' => 0,
            'total_count' => 0
        ];
    }

    $queue = loadQueue();

    $stats = [
        'queued_count' => 0,
        'sent_count' => 0,
        'failed_count' => 0,
        'cancelled_count' => 0,
        'total_count' => 0
    ];

    foreach ($queue as $job) {
        if (($job['publication_id'] ?? '') !== $publicationId) {
            continue;
        }

        $stats['total_count']++;

        switch (($job['status'] ?? 'queued')) {
            case 'sent':
                $stats['sent_count']++;
                break;
            case 'failed':
                $stats['failed_count']++;
                break;
            case 'cancelled':
                $stats['cancelled_count']++;
                break;
            case 'queued':
            case 'retry':
            case 'processing':
            case 'blocked':
                $stats['queued_count']++;
                break;
        }
    }

    return $stats;
}


function queueProcessBatch($limit = null) {
    $config = loadEmailConfigSafe();
    $limit = $limit !== null ? (int)$limit : (int)($config['batch_size'] ?? 20);
    $limit = max(1, $limit);

    queueUnblockReadyJobs();

    $workerId = getWorkerId();
    $jobs = claimQueueJobs($limit, $workerId);

    $result = [
        'worker_id' => $workerId,
        'claimed' => count($jobs),
        'processed' => 0,
        'sent' => 0,
        'retry' => 0,
        'failed' => 0,
        'blocked' => 0,
        'errors' => [],
    ];

    foreach ($jobs as $job) {
        $result['processed']++;

        $sendResult = sendTransactionalEmail(
            $job['recipient_email'] ?? '',
            $job['subject'] ?? '',
            $job['html'] ?? '',
            [
                'queue_job_id' => $job['job_id'] ?? null,
                'queue_source' => $job['source'] ?? null,
            ]
        );

        $success = !empty($sendResult['success']);
        $error = (string)($sendResult['error'] ?? '');
        $statusCode = $sendResult['status_code'] ?? null;
        $retryAfter = (int)($sendResult['retry_after'] ?? 60);

        if ($success) {
            queueMarkSent($job['job_id'], $sendResult);
            $result['sent']++;
            continue;
        }

        $lowerError = mb_strtolower($error);

        if (
            !empty($sendResult['rate_limited']) ||
            in_array((int)$statusCode, [429, 503], true) ||
            strpos($lowerError, 'rate limit') !== false ||
            strpos($lowerError, 'limite horaire') !== false ||
            strpos($lowerError, 'too many requests') !== false
        ) {
            queueMarkBlocked($job['job_id'], $error ?: 'Provider rate limited', $retryAfter, $statusCode);
            $result['blocked']++;
            $result['errors'][] = [
                'job_id' => $job['job_id'],
                'email' => $job['recipient_email'] ?? '',
                'error' => $error ?: 'Provider rate limited'
            ];
            continue;
        }

        $attempts = (int)($job['attempts'] ?? 0);
        $maxAttempts = (int)($job['max_attempts'] ?? 5);

        if (($attempts + 1) >= $maxAttempts) {
            queueMarkFailed($job['job_id'], $error ?: 'Échec définitif', $statusCode);
            $result['failed']++;
        } else {
            $delay = min(900, max(30, 30 * (($attempts + 1) * 2)));
            queueMarkRetry($job['job_id'], $error ?: 'Retry', $delay, $statusCode);
            $result['retry']++;
        }

        $result['errors'][] = [
            'job_id' => $job['job_id'],
            'email' => $job['recipient_email'] ?? '',
            'error' => $error ?: 'Erreur inconnue'
        ];
    }

    $result['summary'] = queueSummary();
    return $result;
}