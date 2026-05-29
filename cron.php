<?php
require_once __DIR__ . '/api/queue.php';

@set_time_limit(0);
@ini_set('max_execution_time', '0');

header('Content-Type: application/json; charset=utf-8');

$config = loadJsonFile(EMAIL_CONFIG_FILE, defaultEmailConfig());

$expectedToken = trim((string)($config['cron']['token'] ?? ''));
$expiresAt = (int)($config['cron']['expires_at'] ?? 0);
$providedToken = trim((string)($_GET['token'] ?? ''));

if ($expectedToken === '' || $providedToken === '' || !hash_equals($expectedToken, $providedToken)) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error' => 'Forbidden'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($expiresAt > 0 && time() > $expiresAt) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error' => 'Token expired'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$batchSize = (int)($config['admin']['batch_size'] ?? 50);
$batchDelay = (float)($config['admin']['batch_delay'] ?? 1);
$maxRuns = (int)($config['cron']['max_runs'] ?? 20);

$batchSize = max(1, min(500, $batchSize));
$batchDelay = max(0, $batchDelay);
$maxRuns = max(1, $maxRuns);

$runs = 0;
$total = [
    'claimed' => 0,
    'processed' => 0,
    'sent' => 0,
    'retry' => 0,
    'failed' => 0,
    'blocked' => 0,
    'errors' => []
];

$startedAt = date('Y-m-d H:i:s');

while ($runs < $maxRuns) {
    $summary = queueSummary();

    $processable = (int)($summary['queued'] ?? 0) + (int)($summary['retry'] ?? 0);

    if ($processable <= 0) {
        break;
    }

    $result = queueProcessBatch($batchSize);

    $claimed = (int)($result['claimed'] ?? 0);
    $total['claimed'] += $claimed;
    $total['processed'] += (int)($result['processed'] ?? 0);
    $total['sent'] += (int)($result['sent'] ?? 0);
    $total['retry'] += (int)($result['retry'] ?? 0);
    $total['failed'] += (int)($result['failed'] ?? 0);
    $total['blocked'] += (int)($result['blocked'] ?? 0);

    if (!empty($result['errors']) && is_array($result['errors'])) {
        $total['errors'] = array_merge($total['errors'], $result['errors']);
    }

    $runs++;

    if ($claimed <= 0) {
        break;
    }

    if ($batchDelay > 0 && $runs < $maxRuns) {
        usleep((int) round($batchDelay * 1000000));
    }
}

$finishedAt = date('Y-m-d H:i:s');
$finalSummary = queueSummary();

echo json_encode([
    'success' => true,
    'started_at' => $startedAt,
    'finished_at' => $finishedAt,
    'runs' => $runs,
    'batch_size' => $batchSize,
    'batch_delay' => $batchDelay,
    'max_runs' => $maxRuns,
    'result' => $total,
    'summary' => $finalSummary
], JSON_UNESCAPED_UNICODE);