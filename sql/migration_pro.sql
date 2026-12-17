-- =====================================================================
-- রক্ত — "Professional" feature migration
--
-- Adds everything needed for:
--   • Profile photo upload
--   • Blood request "I can help" response workflow
--   • Admin replies to contact queries
--   • Admin activity audit log
--   • Default site settings
--
-- Safe to run on an existing database (idempotent).
--
-- Import:
--   mysql -u root -p blood_donation < sql/migration_pro.sql
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- users — profile photo
-- ---------------------------------------------------------------------
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) NULL AFTER address;

-- ---------------------------------------------------------------------
-- contact_queries — admin reply thread
-- ---------------------------------------------------------------------
ALTER TABLE contact_queries
    ADD COLUMN IF NOT EXISTS admin_reply TEXT     NULL AFTER message,
    ADD COLUMN IF NOT EXISTS replied_at  DATETIME NULL AFTER admin_reply;

-- ---------------------------------------------------------------------
-- request_responses — donors offering to help with a blood request
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS request_responses (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id INT UNSIGNED NOT NULL,
    donor_id   INT UNSIGNED NOT NULL,
    message    VARCHAR(500) NULL,
    status     ENUM('offered','accepted','declined','donated') NOT NULL DEFAULT 'offered',
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                            ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_response (request_id, donor_id),
    KEY idx_response_donor (donor_id),
    KEY idx_response_status (request_id, status),
    CONSTRAINT fk_resp_request FOREIGN KEY (request_id)
        REFERENCES blood_requests (id) ON DELETE CASCADE,
    CONSTRAINT fk_resp_donor FOREIGN KEY (donor_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- admin_activity_log — audit trail of admin actions
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_activity_log (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id    INT UNSIGNED NULL,
    action      VARCHAR(64)  NOT NULL,
    target_type VARCHAR(32)  NULL,
    target_id   INT UNSIGNED NULL,
    detail      VARCHAR(500) NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_admin_log_time (created_at),
    KEY idx_admin_log_admin (admin_id),
    CONSTRAINT fk_adminlog_admin FOREIGN KEY (admin_id)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Default settings (only inserted when missing — never overwrites)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO settings (`key`, `value`) VALUES
    ('site_name',            'রক্ত'),
    ('contact_phone',        ''),
    ('contact_email',        ''),
    ('emergency_phone',      ''),
    ('contact_address',      ''),
    ('facebook_url',         ''),
    ('twitter_url',          ''),
    ('instagram_url',        ''),
    ('linkedin_url',         ''),
    ('cooldown_days_male',   '90'),
    ('cooldown_days_female', '120'),
    ('cooldown_days_other',  '120'),
    ('notify_donors_email',  '1');

-- =====================================================================
-- Done.
-- =====================================================================
