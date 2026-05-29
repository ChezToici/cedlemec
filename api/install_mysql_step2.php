<?php
require_once __DIR__ . '/db.php';

$pdo = db();

$sql = <<<SQL
CREATE TABLE IF NOT EXISTS contacts (
    id VARCHAR(64) PRIMARY KEY,
    tenant_id VARCHAR(64) NOT NULL,
    email VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uniq_contacts_tenant_email (tenant_id, email),
    KEY idx_contacts_tenant_created (tenant_id, created_at),
    CONSTRAINT fk_contacts_tenant
        FOREIGN KEY (tenant_id) REFERENCES tenants(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS publications (
    id VARCHAR(64) PRIMARY KEY,
    tenant_id VARCHAR(64) NOT NULL,
    internal_title VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    html_content MEDIUMTEXT NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    KEY idx_publications_tenant_created (tenant_id, created_at),
    CONSTRAINT fk_publications_tenant
        FOREIGN KEY (tenant_id) REFERENCES tenants(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS queue_jobs (
    id VARCHAR(64) PRIMARY KEY,
    tenant_id VARCHAR(64) NOT NULL,
    publication_id VARCHAR(64) NULL,
    dedupe_key CHAR(64) NOT NULL,
    recipient_email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    html MEDIUMTEXT NOT NULL,
    provider VARCHAR(100) NOT NULL DEFAULT '',
    status VARCHAR(50) NOT NULL DEFAULT 'queued',
    attempts INT NOT NULL DEFAULT 0,
    max_attempts INT NOT NULL DEFAULT 5,
    scheduled_at DATETIME NOT NULL,
    next_attempt_at DATETIME NOT NULL,
    locked_at DATETIME NULL,
    locked_by VARCHAR(255) NULL,
    sent_at DATETIME NULL,
    provider_message_id VARCHAR(255) NULL,
    last_error TEXT NULL,
    last_response_code VARCHAR(50) NULL,
    source VARCHAR(100) NOT NULL DEFAULT 'publication',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uniq_queue_jobs_tenant_dedupe (tenant_id, dedupe_key),
    KEY idx_queue_jobs_tenant_status_next (tenant_id, status, next_attempt_at),
    KEY idx_queue_jobs_tenant_publication (tenant_id, publication_id),
    KEY idx_queue_jobs_tenant_email (tenant_id, recipient_email),
    CONSTRAINT fk_queue_jobs_tenant
        FOREIGN KEY (tenant_id) REFERENCES tenants(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_queue_jobs_publication
        FOREIGN KEY (publication_id) REFERENCES publications(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_events (
    id VARCHAR(64) PRIMARY KEY,
    tenant_id VARCHAR(64) NOT NULL,
    queue_job_id VARCHAR(64) NULL,
    publication_id VARCHAR(64) NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL DEFAULT '',
    provider VARCHAR(100) NOT NULL DEFAULT '',
    status VARCHAR(50) NOT NULL,
    error TEXT NULL,
    status_code VARCHAR(50) NULL,
    created_at DATETIME NOT NULL,
    KEY idx_email_events_tenant_created (tenant_id, created_at),
    KEY idx_email_events_tenant_status (tenant_id, status),
    KEY idx_email_events_tenant_provider (tenant_id, provider),
    CONSTRAINT fk_email_events_tenant
        FOREIGN KEY (tenant_id) REFERENCES tenants(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_email_events_queue_job
        FOREIGN KEY (queue_job_id) REFERENCES queue_jobs(id)
        ON DELETE SET NULL,
    CONSTRAINT fk_email_events_publication
        FOREIGN KEY (publication_id) REFERENCES publications(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_configs (
    tenant_id VARCHAR(64) PRIMARY KEY,
    provider VARCHAR(100) NOT NULL DEFAULT 'brevo',
    reply_mode VARCHAR(50) NOT NULL DEFAULT 'noreply',
    reply_to_email VARCHAR(255) NOT NULL DEFAULT '',
    reply_to_name VARCHAR(255) NOT NULL DEFAULT '',
    per_hour INT NOT NULL DEFAULT 100,
    per_day INT NOT NULL DEFAULT 1000,
    warmup_mode VARCHAR(50) NOT NULL DEFAULT '0',
    batch_size INT NOT NULL DEFAULT 50,
    batch_delay DECIMAL(8,2) NOT NULL DEFAULT 1.00,
    max_retries INT NOT NULL DEFAULT 5,
    auto_refresh TINYINT(1) NOT NULL DEFAULT 1,
    cron_enabled TINYINT(1) NOT NULL DEFAULT 1,
    cron_token VARCHAR(255) NOT NULL DEFAULT '',
    cron_expires_at BIGINT NOT NULL DEFAULT 0,
    auto_trigger_on_publish TINYINT(1) NOT NULL DEFAULT 1,
    auto_trigger_on_dashboard TINYINT(1) NOT NULL DEFAULT 0,
    cron_max_runs INT NOT NULL DEFAULT 20,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_email_configs_tenant
        FOREIGN KEY (tenant_id) REFERENCES tenants(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS suppression_list (
    id VARCHAR(64) PRIMARY KEY,
    tenant_id VARCHAR(64) NOT NULL,
    email VARCHAR(255) NOT NULL,
    reason VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uniq_suppression_tenant_email (tenant_id, email),
    KEY idx_suppression_tenant_created (tenant_id, created_at),
    CONSTRAINT fk_suppression_list_tenant
        FOREIGN KEY (tenant_id) REFERENCES tenants(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
    tenant_id VARCHAR(64) PRIMARY KEY,
    blocked_until BIGINT NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_rate_limits_tenant
        FOREIGN KEY (tenant_id) REFERENCES tenants(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;

$pdo->exec($sql);

echo 'Étape 2 OK';