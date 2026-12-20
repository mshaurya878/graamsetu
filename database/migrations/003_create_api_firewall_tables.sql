-- ============================================================================
-- GraamSetu Migration 003: Hybrid API Firewall Tables
-- Author: GraamSetu Security Engineering
-- Date: 2026-11-02
-- Purpose:
--   Establishes dedicated database infrastructure for the Hybrid API Firewall:
--   1. api_clients       - Public and private client registrations
--   2. api_keys          - API keys with HMAC-SHA256 hashed secrets and scopes
--   3. api_rate_limits   - Sliding-window minute rate limiter tracking
--   4. api_nonces        - Cryptographic replay prevention cache
--   5. api_security_events - Dedicated audit trail for API firewall events
-- ============================================================================

-- 1. API Clients (Consumers of the API)
CREATE TABLE IF NOT EXISTS `api_clients` (
    `id`                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `client_uuid`           VARCHAR(36) NOT NULL,
    `name`                  VARCHAR(100) NOT NULL,
    `type`                  ENUM('public', 'private') NOT NULL DEFAULT 'public',
    `owner_user_id`         BIGINT UNSIGNED NULL,
    `status`                ENUM('active', 'suspended', 'revoked') NOT NULL DEFAULT 'active',
    `ip_allowlist`          TEXT NULL COMMENT 'JSON array of allowed CIDRs or IP addresses',
    `rate_limit_per_minute` INT UNSIGNED NOT NULL DEFAULT 60,
    `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_api_clients_uuid` (`client_uuid`),
    INDEX `idx_api_clients_type_status` (`type`, `status`),
    INDEX `idx_api_clients_owner` (`owner_user_id`),
    CONSTRAINT `fk_api_clients_owner` FOREIGN KEY (`owner_user_id`)
        REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. API Keys
CREATE TABLE IF NOT EXISTS `api_keys` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `client_id`     BIGINT UNSIGNED NOT NULL,
    `key_id`            VARCHAR(48) NOT NULL COMMENT 'Public key identifier: gs_pub_... or gs_live_...',
    `secret_hash`       VARCHAR(64) NOT NULL COMMENT 'HMAC-SHA256 of raw secret using master secret',
    `secret_ciphertext` TEXT NULL COMMENT 'AES-256-GCM encrypted raw secret using master secret for HMAC verification',
    `secret_prefix`     VARCHAR(12) NOT NULL COMMENT 'Visual hint for administrator display',
    `name`          VARCHAR(100) NOT NULL,
    `scopes`        TEXT NOT NULL COMMENT 'JSON array of allowed permissions',
    `status`        ENUM('active', 'suspended', 'revoked') NOT NULL DEFAULT 'active',
    `expires_at`    DATETIME NULL,
    `last_used_at`  DATETIME NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_api_keys_key_id` (`key_id`),
    INDEX `idx_api_keys_lookup` (`key_id`, `status`),
    INDEX `idx_api_keys_client` (`client_id`),
    CONSTRAINT `fk_api_keys_client` FOREIGN KEY (`client_id`)
        REFERENCES `api_clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Sliding Window Rate Limiting Cache
CREATE TABLE IF NOT EXISTS `api_rate_limits` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `identifier`    VARCHAR(64) NOT NULL COMMENT 'Key ID or hashed IP',
    `window_time`   INT UNSIGNED NOT NULL COMMENT 'Unix epoch minute bucket',
    `request_count` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rate_window` (`identifier`, `window_time`),
    INDEX `idx_rate_window_cleanup` (`window_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Replay Attack Nonce Cache
CREATE TABLE IF NOT EXISTS `api_nonces` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `client_key_id` VARCHAR(48) NOT NULL,
    `nonce`         VARCHAR(64) NOT NULL,
    `request_time`  INT UNSIGNED NOT NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_client_nonce` (`client_key_id`, `nonce`),
    INDEX `idx_nonces_request_time` (`request_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Dedicated API Security Event Log
CREATE TABLE IF NOT EXISTS `api_security_events` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `client_id`   BIGINT UNSIGNED NULL,
    `key_id`      VARCHAR(48) NULL,
    `event_type`  VARCHAR(50) NOT NULL,
    `endpoint`    VARCHAR(255) NOT NULL,
    `http_method` VARCHAR(10) NOT NULL,
    `ip_address`  VARCHAR(45) NOT NULL,
    `user_agent`  VARCHAR(255) NULL,
    `details`     TEXT NULL,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_api_events_type` (`event_type`),
    INDEX `idx_api_events_time` (`created_at`),
    INDEX `idx_api_events_key` (`key_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
