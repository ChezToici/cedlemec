<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (!defined('ADMIN_DIR')) {
    define('ADMIN_DIR', dirname(__DIR__));
}

if (!defined('DATA_DIR')) {
    define('DATA_DIR', ADMIN_DIR . '/data');
}

if (!defined('ADMIN_FILE')) define('ADMIN_FILE', DATA_DIR . '/admin.json');
if (!defined('USERS_FILE')) define('USERS_FILE', DATA_DIR . '/users.json');
if (!defined('EMAIL_CONFIG_FILE')) define('EMAIL_CONFIG_FILE', DATA_DIR . '/email_config.json');
if (!defined('PUBLICATIONS_FILE')) define('PUBLICATIONS_FILE', DATA_DIR . '/publications.json');
if (!defined('EMAIL_STATS_FILE')) define('EMAIL_STATS_FILE', DATA_DIR . '/email_stats.json');
if (!defined('EMAIL_EVENTS_FILE')) define('EMAIL_EVENTS_FILE', DATA_DIR . '/email_events.json');
if (!defined('QUEUE_FILE')) define('QUEUE_FILE', DATA_DIR . '/queue.json');
if (!defined('RATE_LIMIT_FILE')) define('RATE_LIMIT_FILE', DATA_DIR . '/rate_limit.json');
if (!defined('SUPPRESSION_LIST_FILE')) define('SUPPRESSION_LIST_FILE', DATA_DIR . '/suppression_list.json');

if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0775, true);
}

function now() {
    return date('Y-m-d H:i:s');
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

function getJsonInput() {
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }

    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function jsonResponse(array $data, int $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function loadJsonFile($file, $default = []) {
    if (!file_exists($file)) {
        return $default;
    }

    $raw = file_get_contents($file);
    if ($raw === false || trim($raw) === '') {
        return $default;
    }

    $data = json_decode($raw, true);
    return is_array($data) ? $data : $default;
}

function saveJsonFile($file, $data) {
    $dir = dirname($file);

    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    file_put_contents(
        $file,
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );
}

function currentTenantId() {
    return $_SESSION['current_tenant_id'] ?? null;
}

function requireAdmin() {
    $headerToken = $_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '';
    $sessionToken = $_SESSION['admin_token'] ?? '';

    if (!$headerToken || !$sessionToken || !hash_equals($sessionToken, $headerToken)) {
        jsonResponse([
            'success' => false,
            'error' => 'Accès non autorisé'
        ], 401);
    }
}

function defaultEmailConfig() {
    return [
        'provider' => 'brevo',
        'reply_mode' => 'noreply',
        'reply_to_email' => '',
        'reply_to_name' => '',
        'limits' => [
            'per_hour' => 100,
            'per_day' => 1000,
            'warmup_mode' => '0'
        ],
        'admin' => [
            'batch_size' => 50,
            'batch_delay' => 1,
            'max_retries' => 5,
            'auto_refresh' => 1
        ],
        'cron' => [
            'enabled' => 1,
            'token' => '',
            'expires_at' => 0,
            'auto_trigger_on_publish' => 1,
            'auto_trigger_on_dashboard' => 0,
            'max_runs' => 20
        ],
        'providers' => [
            'brevo' => [
                'sender_email' => '',
                'sender_name' => '',
                'api_key' => ''
            ],
            'mailjet' => [
                'sender_email' => '',
                'sender_name' => '',
                'api_key' => '',
                'api_secret' => ''
            ],
            'aws_ses' => [
                'sender_email' => '',
                'sender_name' => '',
                'access_key' => '',
                'secret_key' => '',
                'region' => ''
            ],
            'smtp' => [
                'sender_email' => '',
                'sender_name' => '',
                'host' => '',
                'port' => '',
                'username' => '',
                'password' => '',
                'encryption' => 'tls'
            ],
            'mailgun' => [
                'sender_email' => '',
                'sender_name' => '',
                'api_key' => '',
                'domain' => '',
                'region' => 'api.eu.mailgun.net'
            ],
            'sendpulse' => [
                'sender_email' => '',
                'sender_name' => '',
                'user_id' => '',
                'secret' => ''
            ],
            'mailrelay' => [
                'sender_email' => '',
                'sender_name' => '',
                'api_key' => '',
                'api_url' => ''
            ],
            'rapidmail' => [
                'sender_email' => '',
                'sender_name' => '',
                'username' => '',
                'password' => ''
            ],
            'benchmarkmail' => [
                'sender_email' => '',
                'sender_name' => '',
                'api_key' => '',
                'api_url' => ''
            ]
        ]
    ];
}