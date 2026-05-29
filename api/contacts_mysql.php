<?php
require_once __DIR__ . '/db.php';

function getContactsForTenant($tenantId) {
    $pdo = db();

    $stmt = $pdo->prepare("
        SELECT id, tenant_id, email, created_at, updated_at
        FROM contacts
        WHERE tenant_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$tenantId]);

    return $stmt->fetchAll();
}