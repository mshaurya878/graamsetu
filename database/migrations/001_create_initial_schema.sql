-- =============================================================================
-- GraamSetu – Migration 001
-- Description : Create the initial database schema (all tables).
-- Version     : 001
-- Depends on  : (none – this is the first migration)
-- Author      : GraamSetu Engineering
-- Created     : 2026-10-22
--
-- Run order   : Apply in ascending numeric order.
--               Never modify a committed migration; create a new one instead.
--
-- Usage:
--   mysql -u root graamsetu < 001_create_initial_schema.sql
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- ---------------------------------------------------------------------------
-- DROP ORDER  (reverse dependency order to avoid FK violations)
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `password_reset_tokens`;
DROP TABLE IF EXISTS `email_verification_tokens`;
DROP TABLE IF EXISTS `complaint_updates`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `businesses`;
DROP TABLE IF EXISTS `announcements`;
DROP TABLE IF EXISTS `services`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `login_security_events`;
DROP TABLE IF EXISTS `user_roles`;
DROP TABLE IF EXISTS `roles`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `site_settings`;

-- ===========================================================================
-- TABLE: users
-- ===========================================================================
CREATE TABLE `users` (
    `id`                  BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `public_id`           CHAR(36)         NOT NULL COMMENT 'UUID v4 – safe to expose in URLs/APIs',
    `username`            VARCHAR(60)      NOT NULL,
    `email`               VARCHAR(255)     NOT NULL,
    `password_hash`       VARCHAR(255)     NOT NULL COMMENT 'bcrypt via password_hash()',
    `full_name`           VARCHAR(120)     NOT NULL,
    `phone`               VARCHAR(20)      NULL      DEFAULT NULL,
    `status`              ENUM('active','pending','suspended','disabled')
                                           NOT NULL  DEFAULT 'pending',
    `email_verified_at`   DATETIME         NULL      DEFAULT NULL,
    `last_login_at`       DATETIME         NULL      DEFAULT NULL,
    `password_changed_at` DATETIME         NULL      DEFAULT NULL,
    `created_at`          DATETIME         NOT NULL  DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          DATETIME         NOT NULL  DEFAULT CURRENT_TIMESTAMP
                                                     ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_public_id`  (`public_id`),
    UNIQUE KEY `uq_users_username`   (`username`),
    UNIQUE KEY `uq_users_email`      (`email`),
    KEY `idx_users_status`           (`status`),
    KEY `idx_users_email`            (`email`),
    KEY `idx_users_username`         (`username`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Core user accounts for GraamSetu';

-- ===========================================================================
-- TABLE: roles
-- ===========================================================================
CREATE TABLE `roles` (
    `id`          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        ENUM('citizen','business_owner','admin')
                                   NOT NULL UNIQUE,
    `description` VARCHAR(255)     NULL DEFAULT NULL,
    `created_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Application roles – citizen, business_owner, admin';

-- ===========================================================================
-- TABLE: user_roles
-- ===========================================================================
CREATE TABLE `user_roles` (
    `user_id`     BIGINT UNSIGNED  NOT NULL,
    `role_id`     TINYINT UNSIGNED NOT NULL,
    `assigned_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `assigned_by` BIGINT UNSIGNED  NULL     DEFAULT NULL COMMENT 'NULL = self-assigned on registration',

    PRIMARY KEY (`user_id`, `role_id`),
    KEY `idx_user_roles_role_id`     (`role_id`),
    KEY `idx_user_roles_assigned_by` (`assigned_by`),

    CONSTRAINT `fk_user_roles_user_id`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT `fk_user_roles_role_id`
        FOREIGN KEY (`role_id`)
        REFERENCES `roles` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT `fk_user_roles_assigned_by`
        FOREIGN KEY (`assigned_by`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='User-role assignments; supports multi-role users';

-- ===========================================================================
-- TABLE: categories
-- ===========================================================================
CREATE TABLE `categories` (
    `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(100)  NOT NULL,
    `slug`          VARCHAR(110)  NOT NULL COMMENT 'URL-safe identifier',
    `description`   TEXT          NULL DEFAULT NULL,
    `icon_key`      VARCHAR(50)   NOT NULL DEFAULT 'folder'
                                           COMMENT 'Frontend icon identifier (e.g. heroicon name)',
    `display_order` SMALLINT      NOT NULL DEFAULT 0
                                           COMMENT 'Ascending order for UI rendering',
    `status`        ENUM('active','inactive')
                                  NOT NULL DEFAULT 'active',
    `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME      NULL     DEFAULT NULL
                                           ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_slug`    (`slug`),
    KEY `idx_categories_status`        (`status`),
    KEY `idx_categories_display_order` (`display_order`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Service and business category taxonomy';

-- ===========================================================================
-- TABLE: services
-- ===========================================================================
CREATE TABLE `services` (
    `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `category_id`  INT UNSIGNED  NOT NULL,
    `title`        VARCHAR(150)  NOT NULL,
    `slug`         VARCHAR(160)  NOT NULL COMMENT 'URL-safe identifier',
    `description`  TEXT          NULL DEFAULT NULL,
    `contact_info` VARCHAR(255)  NULL DEFAULT NULL,
    `status`       ENUM('active','inactive')
                                 NOT NULL DEFAULT 'active',
    `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME      NULL     DEFAULT NULL
                                          ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_services_slug`  (`slug`),
    KEY `idx_services_category_id` (`category_id`),
    KEY `idx_services_status`      (`status`),

    CONSTRAINT `fk_services_category_id`
        FOREIGN KEY (`category_id`)
        REFERENCES `categories` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Community and government services available via GraamSetu';

-- ===========================================================================
-- TABLE: businesses
-- ===========================================================================
CREATE TABLE `businesses` (
    `id`                 INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `owner_user_id`      BIGINT UNSIGNED NOT NULL,
    `category_id`        INT UNSIGNED    NOT NULL,
    `business_name`      VARCHAR(150)    NOT NULL,
    `slug`               VARCHAR(160)    NOT NULL COMMENT 'URL-safe, unique identifier',
    `description`        TEXT            NULL DEFAULT NULL,
    `address`            TEXT            NULL DEFAULT NULL,
    `locality`           VARCHAR(100)    NULL DEFAULT NULL
                                              COMMENT 'Village / ward / neighbourhood name',
    `contact_phone`      VARCHAR(20)     NULL DEFAULT NULL,
    `contact_email`      VARCHAR(255)    NULL DEFAULT NULL,
    `website`            VARCHAR(255)    NULL DEFAULT NULL,
    `image_path`         VARCHAR(500)    NULL DEFAULT NULL
                                              COMMENT 'Relative path from storage root',
    `moderation_status`  ENUM('pending','approved','rejected','suspended')
                                         NOT NULL DEFAULT 'pending',
    `reviewed_by`        BIGINT UNSIGNED NULL DEFAULT NULL
                                              COMMENT 'Admin user who reviewed the listing',
    `reviewed_at`        DATETIME        NULL DEFAULT NULL,
    `rejection_reason`   TEXT            NULL DEFAULT NULL,
    `created_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         DATETIME        NULL     DEFAULT NULL
                                                  ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_businesses_slug`         (`slug`),
    KEY `idx_businesses_owner_user_id`      (`owner_user_id`),
    KEY `idx_businesses_category_id`        (`category_id`),
    KEY `idx_businesses_moderation_status`  (`moderation_status`),
    KEY `idx_businesses_locality`           (`locality`),

    CONSTRAINT `fk_businesses_owner_user_id`
        FOREIGN KEY (`owner_user_id`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT `fk_businesses_category_id`
        FOREIGN KEY (`category_id`)
        REFERENCES `categories` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT `fk_businesses_reviewed_by`
        FOREIGN KEY (`reviewed_by`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Business directory listings pending admin moderation';

-- ===========================================================================
-- TABLE: announcements
-- ===========================================================================
CREATE TABLE `announcements` (
    `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `title`        VARCHAR(200)    NOT NULL,
    `slug`         VARCHAR(210)    NOT NULL COMMENT 'URL-safe identifier',
    `summary`      VARCHAR(500)    NULL DEFAULT NULL
                                        COMMENT 'Short excerpt shown in listing pages',
    `content`      LONGTEXT        NOT NULL,
    `pub_status`   ENUM('draft','published','archived')
                                   NOT NULL DEFAULT 'draft',
    `published_at` DATETIME        NULL DEFAULT NULL,
    `expires_at`   DATETIME        NULL DEFAULT NULL
                                        COMMENT 'NULL = never expires',
    `created_by`   BIGINT UNSIGNED NOT NULL,
    `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME        NULL     DEFAULT NULL
                                            ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_announcements_slug`   (`slug`),
    KEY `idx_announcements_pub_status`   (`pub_status`),
    KEY `idx_announcements_published_at` (`published_at`),
    KEY `idx_announcements_created_by`   (`created_by`),

    CONSTRAINT `fk_announcements_created_by`
        FOREIGN KEY (`created_by`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Public announcements and notices posted by administrators';

-- ===========================================================================
-- TABLE: complaints
-- ===========================================================================
CREATE TABLE `complaints` (
    `id`               INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `reference_number` VARCHAR(20)      NOT NULL
                                             COMMENT 'Human-readable ref e.g. GS-2026-000001',
    `submitted_by`     BIGINT UNSIGNED  NOT NULL,
    `complaint_type`   VARCHAR(60)      NOT NULL
                                             COMMENT 'E.g. road, water, electricity, sanitation',
    `subject`          VARCHAR(200)     NOT NULL,
    `description`      LONGTEXT         NOT NULL,
    `location`         VARCHAR(200)     NULL DEFAULT NULL,
    `priority`         ENUM('low','medium','high','urgent')
                                        NOT NULL DEFAULT 'medium',
    `status`           ENUM('submitted','under_review','in_progress','resolved','rejected')
                                        NOT NULL DEFAULT 'submitted',
    `assigned_to`      BIGINT UNSIGNED  NULL DEFAULT NULL
                                             COMMENT 'Admin/officer handling this complaint',
    `created_at`       DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP
                                                 ON UPDATE CURRENT_TIMESTAMP,
    `resolved_at`      DATETIME         NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_complaints_reference_number` (`reference_number`),
    KEY `idx_complaints_submitted_by`           (`submitted_by`),
    KEY `idx_complaints_status`                 (`status`),
    KEY `idx_complaints_priority`               (`priority`),
    KEY `idx_complaints_assigned_to`            (`assigned_to`),

    CONSTRAINT `fk_complaints_submitted_by`
        FOREIGN KEY (`submitted_by`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT `fk_complaints_assigned_to`
        FOREIGN KEY (`assigned_to`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Citizen grievance submissions with workflow lifecycle';

-- ===========================================================================
-- TABLE: complaint_updates
-- ===========================================================================
CREATE TABLE `complaint_updates` (
    `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `complaint_id`    INT UNSIGNED    NOT NULL,
    `updated_by`      BIGINT UNSIGNED NOT NULL,
    `previous_status` ENUM('submitted','under_review','in_progress','resolved','rejected')
                                     NULL DEFAULT NULL
                                          COMMENT 'NULL on first status note',
    `new_status`      ENUM('submitted','under_review','in_progress','resolved','rejected')
                                     NOT NULL,
    `public_message`  TEXT           NULL DEFAULT NULL
                                          COMMENT 'Visible to the citizen who filed the complaint',
    `internal_note`   TEXT           NULL DEFAULT NULL
                                          COMMENT 'Visible to admins only; never shown to citizens',
    `created_at`      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_complaint_updates_complaint_id` (`complaint_id`),
    KEY `idx_complaint_updates_updated_by`   (`updated_by`),

    CONSTRAINT `fk_complaint_updates_complaint_id`
        FOREIGN KEY (`complaint_id`)
        REFERENCES `complaints` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT `fk_complaint_updates_updated_by`
        FOREIGN KEY (`updated_by`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Immutable audit trail of complaint status transitions and messages';

-- ===========================================================================
-- TABLE: login_security_events
-- ===========================================================================
CREATE TABLE `login_security_events` (
    `id`                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username`           VARCHAR(60)     NULL DEFAULT NULL
                                              COMMENT 'Username string entered at login form',
    `user_id`            BIGINT UNSIGNED NULL DEFAULT NULL
                                              COMMENT 'NULL when username does not resolve to any user',
    `event_type`         VARCHAR(50)     NOT NULL,
    `ip_address`         VARCHAR(45)     NULL DEFAULT NULL,
    `user_agent`         VARCHAR(255)    NULL DEFAULT NULL,
    `lock_until`         DATETIME        NULL DEFAULT NULL,
    `lock_level`         INT UNSIGNED    NULL DEFAULT 0,
    `success`            TINYINT(1)      NOT NULL DEFAULT 0,
    `ip_hash`            VARCHAR(64)     NULL DEFAULT NULL,
    `created_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_lse_username`           (`username`),
    KEY `idx_lse_user_id`            (`user_id`),
    KEY `idx_lse_event_type`         (`event_type`),
    KEY `idx_lse_created_at`         (`created_at`),
    KEY `idx_lse_user_event`         (`username`, `event_type`),

    CONSTRAINT `fk_lse_user_id`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Security event log for login attempts and account lockouts';

-- ===========================================================================
-- TABLE: audit_logs
-- ===========================================================================
CREATE TABLE `audit_logs` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `actor_user_id` BIGINT UNSIGNED NULL DEFAULT NULL
                                         COMMENT 'NULL for system/cron initiated actions',
    `action`        VARCHAR(100)    NOT NULL
                                         COMMENT 'Verb describing what happened, e.g. user.created',
    `resource_type` VARCHAR(60)     NULL DEFAULT NULL
                                         COMMENT 'Entity type affected, e.g. complaint',
    `resource_id`   VARCHAR(60)     NULL DEFAULT NULL
                                         COMMENT 'PK or public_id of the affected resource',
    `metadata`      JSON            NULL DEFAULT NULL
                                         COMMENT 'Extra context – sanitised, no secrets',
    `request_id`    VARCHAR(36)     NULL DEFAULT NULL
                                         COMMENT 'Correlates log row to an HTTP request UUID',
    `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_audit_actor_user_id` (`actor_user_id`),
    KEY `idx_audit_action`        (`action`),
    KEY `idx_audit_resource_type` (`resource_type`),
    KEY `idx_audit_created_at`    (`created_at`)
    -- No FK on actor_user_id: audit rows must survive user deletion
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Application-level audit trail; actor FK intentionally omitted to preserve history';

-- ===========================================================================
-- TABLE: password_reset_tokens
-- ===========================================================================
CREATE TABLE `password_reset_tokens` (
    `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `user_id`    BIGINT UNSIGNED NOT NULL,
    `token_hash` VARCHAR(255)    NOT NULL COMMENT 'SHA-256 or bcrypt of the raw token',
    `expires_at` DATETIME        NOT NULL,
    `used_at`    DATETIME        NULL DEFAULT NULL
                                      COMMENT 'Set when token is consumed; prevents reuse',
    `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_prt_token_hash` (`token_hash`),
    KEY `idx_prt_user_id`    (`user_id`),

    CONSTRAINT `fk_prt_user_id`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Single-use password reset tokens; cascades delete on user removal';

-- ===========================================================================
-- TABLE: email_verification_tokens
-- ===========================================================================
CREATE TABLE `email_verification_tokens` (
    `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `user_id`    BIGINT UNSIGNED NOT NULL,
    `token_hash` VARCHAR(255)    NOT NULL COMMENT 'SHA-256 or bcrypt of the raw token',
    `expires_at` DATETIME        NOT NULL,
    `used_at`    DATETIME        NULL DEFAULT NULL
                                      COMMENT 'Set when token is consumed; prevents reuse',
    `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_evt_token_hash` (`token_hash`),
    KEY `idx_evt_user_id`    (`user_id`),

    CONSTRAINT `fk_evt_user_id`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Single-use email-verification tokens; cascades delete on user removal';

-- ===========================================================================
-- TABLE: site_settings
-- ===========================================================================
CREATE TABLE `site_settings` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key`   VARCHAR(100) NOT NULL,
    `setting_value` TEXT         NULL DEFAULT NULL,
    `is_public`     TINYINT(1)   NOT NULL DEFAULT 0
                                          COMMENT '1 = readable without authentication',
    `updated_at`    DATETIME     NULL     DEFAULT NULL
                                          ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_site_settings_key` (`setting_key`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Runtime key-value configuration store';

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- END OF MIGRATION 001
-- =============================================================================
