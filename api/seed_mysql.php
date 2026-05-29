<?php
require_once __DIR__ . '/db.php';

function uid($prefix = 'id') {
    return $prefix . '_' . bin2hex(random_bytes(8));
}

$pdo = db();

$tenantId = uid('tenant');
$adminId = uid('admin');
$tenantUserId = uid('tu');

$tenantName = 'Mon SaaS';
$tenantSlug = 'mon-saas';
$adminUsername = 'admin';
$adminPassword = 'Raphael2020@'; // change-le après test
$adminPasswordHash = password_hash($adminPassword, PASSWORD_DEFAULT);
$adminEmail = 'cedlemecc@gmail.com';
$now = date('Y-m-d H:i:s');

$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare("
        INSERT INTO tenants (id, name, slug, status, plan, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $tenantId,
        $tenantName,
        $tenantSlug,
        'active',
        'starter',
        $now,
        $now
    ]);

    $stmt = $pdo->prepare("
        INSERT INTO platform_admins (id, username, password_hash, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $adminId,
        $adminUsername,
        $adminPasswordHash,
        $now,
        $now
    ]);

    $stmt = $pdo->prepare("
        INSERT INTO tenant_users (id, tenant_id, email, role, status, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $tenantUserId,
        $tenantId,
        $adminEmail,
        'owner',
        'active',
        $now,
        $now
    ]);

    $stmt = $pdo->prepare("
        INSERT INTO email_configs (
            tenant_id, provider, reply_mode, reply_to_email, reply_to_name,
            per_hour, per_day, warmup_mode, batch_size, batch_delay,
            max_retries, auto_refresh, cron_enabled, cron_token, cron_expires_at,
            auto_trigger_on_publish, auto_trigger_on_dashboard, cron_max_runs,
            created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $tenantId,
        'brevo',
        'noreply',
        '',
        '',
        100,
        1000,
        '0',
        50,
        1.00,
        5,
        1,
        1,
        bin2hex(random_bytes(16)),
        0,
        1,
        0,
        20,
        $now,
        $now
    ]);

    $stmt = $pdo->prepare("
        INSERT INTO rate_limits (tenant_id, blocked_until, updated_at)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([
        $tenantId,
        0,
        $now
    ]);

    $pdo->commit();

    echo '<pre>';
    echo "Seed OK\n";
    echo "tenant_id: $tenantId\n";
    echo "admin username: $adminUsername\n";
    echo "admin password: $adminPassword\n";
    echo "tenant email: $adminEmail\n";
    echo '</pre>';
} catch (Throwable $e) {
    $pdo->rollBack();
    echo 'Erreur seed : ' . $e->getMessage();
}