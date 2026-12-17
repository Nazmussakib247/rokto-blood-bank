-- =====================================================================
-- রক্ত — authoritative schema (idempotent)
-- MySQL 8 / MariaDB 10.4+  •  InnoDB  •  utf8mb4_unicode_ci
-- Import: mysql -u user -p blood_donation < sql/schema.sql
-- Then:   mysql -u user -p blood_donation < sql/seed.sql
-- All timestamps are stored in UTC.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ---------------------------------------------------------------------
-- users — donors and admins
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    role               ENUM('donor','admin')                 NOT NULL DEFAULT 'donor',
    name               VARCHAR(120)                           NOT NULL,
    email              VARCHAR(190)                           NOT NULL,
    phone              VARCHAR(11)                            NOT NULL,
    password_hash      VARCHAR(255)                           NOT NULL,
    gender             ENUM('male','female','other')          NOT NULL DEFAULT 'other',
    date_of_birth      DATE                                   NULL,
    blood_group        ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NULL,
    district           VARCHAR(64)                            NULL,
    upazila            VARCHAR(64)                            NULL,
    union_name         VARCHAR(80)                            NULL,
    ward_no            TINYINT UNSIGNED                       NULL,
    address            VARCHAR(255)                           NULL,
    show_phone         TINYINT(1)   NOT NULL DEFAULT 1,
    show_address       TINYINT(1)   NOT NULL DEFAULT 1,
    is_available       TINYINT(1)   NOT NULL DEFAULT 1,
    last_donation_date DATE                                   NULL,
    email_verified_at  DATETIME                               NULL,
    is_blocked         TINYINT(1)   NOT NULL DEFAULT 0,
    created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_phone (phone),
    KEY idx_users_bg_district (blood_group, district)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- donations — donation register history
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS donations (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NOT NULL,
    donation_date DATE         NOT NULL,
    location      VARCHAR(160) NULL,
    note          VARCHAR(255) NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_donations_user (user_id, donation_date),
    CONSTRAINT fk_donations_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- blood_requests — request board (guest requests allowed)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS blood_requests (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    requester_id  INT UNSIGNED NULL,
    patient_name  VARCHAR(120) NOT NULL,
    blood_group   ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    units         TINYINT UNSIGNED NOT NULL DEFAULT 1,
    hospital      VARCHAR(160) NULL,
    district      VARCHAR(64)  NULL,
    upazila       VARCHAR(64)  NULL,
    needed_by     DATE         NULL,
    urgency       ENUM('normal','urgent','critical') NOT NULL DEFAULT 'normal',
    contact_name  VARCHAR(120) NULL,
    contact_phone VARCHAR(11)  NULL,
    details       TEXT         NULL,
    status        ENUM('open','fulfilled','expired','cancelled') NOT NULL DEFAULT 'open',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_requests_bg_district_status (blood_group, district, status),
    CONSTRAINT fk_requests_user FOREIGN KEY (requester_id)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- conversations — one row per unordered pair (store lower id first)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS conversations (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_one_id INT UNSIGNED NOT NULL,
    user_two_id INT UNSIGNED NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_conversation_pair (user_one_id, user_two_id),
    KEY idx_conversation_two (user_two_id),
    CONSTRAINT fk_conv_user_one FOREIGN KEY (user_one_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_conv_user_two FOREIGN KEY (user_two_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- messages
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS messages (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id INT UNSIGNED NOT NULL,
    sender_id       INT UNSIGNED NOT NULL,
    body            TEXT         NOT NULL,
    is_read         TINYINT(1)   NOT NULL DEFAULT 0,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_messages_conv (conversation_id, id),
    CONSTRAINT fk_messages_conv FOREIGN KEY (conversation_id)
        REFERENCES conversations (id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- user_blocks
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS user_blocks (
    blocker_id INT UNSIGNED NOT NULL,
    blocked_id INT UNSIGNED NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (blocker_id, blocked_id),
    KEY idx_blocks_blocked (blocked_id),
    CONSTRAINT fk_blocks_blocker FOREIGN KEY (blocker_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_blocks_blocked FOREIGN KEY (blocked_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- reports
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reports (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    reporter_id      INT UNSIGNED NULL,
    reported_user_id INT UNSIGNED NOT NULL,
    reason           VARCHAR(500) NOT NULL,
    status           ENUM('open','resolved') NOT NULL DEFAULT 'open',
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_reports_reported (reported_user_id),
    KEY idx_reports_status (status),
    CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_reports_reported FOREIGN KEY (reported_user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- email_otps
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS email_otps (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    code_hash  VARCHAR(255) NOT NULL,
    purpose    ENUM('verify','reset') NOT NULL,
    expires_at DATETIME     NOT NULL,
    attempts   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_otp_user_purpose (user_id, purpose),
    CONSTRAINT fk_otp_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- contact_queries — public contact form
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS contact_queries (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(120) NOT NULL,
    email      VARCHAR(190) NOT NULL,
    phone      VARCHAR(20)  NULL,
    subject    VARCHAR(200) NULL,
    message    TEXT         NOT NULL,
    status     ENUM('open','resolved') NOT NULL DEFAULT 'open',
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_contact_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- settings — key/value (admin-editable)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
    `key`   VARCHAR(64)  NOT NULL,
    `value` VARCHAR(255) NULL,
    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- rate_limits — DB-backed throttling (lazy cleanup, no cron)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rate_limits (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip         VARBINARY(16) NOT NULL,
    action     VARCHAR(32)   NOT NULL,
    created_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_rate_ip_action_time (ip, action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- notifications — in-app notifications (bell icon)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    type       VARCHAR(40)  NOT NULL,
    payload    JSON         NULL,
    is_read    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notif_user_read (user_id, is_read, id),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- districts — Bangladesh reference data (seeded in seed.sql)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS districts (
    id          SMALLINT UNSIGNED NOT NULL,
    division_id TINYINT UNSIGNED  NULL,
    name        VARCHAR(64)       NOT NULL,   -- English
    bn_name     VARCHAR(64)       NOT NULL,   -- Bangla
    PRIMARY KEY (id),
    KEY idx_districts_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- upazilas — Bangladesh reference data (seeded in seed.sql)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS upazilas (
    id          SMALLINT UNSIGNED NOT NULL,
    district_id SMALLINT UNSIGNED NOT NULL,
    name        VARCHAR(64)       NOT NULL,   -- English
    bn_name     VARCHAR(64)       NOT NULL,   -- Bangla
    PRIMARY KEY (id),
    KEY idx_upazilas_district (district_id),
    CONSTRAINT fk_upazilas_district FOREIGN KEY (district_id)
        REFERENCES districts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- unions — sub-division of upazila / urban thana (seeded in seed_khulna.sql etc.)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS unions (
    id          MEDIUMINT UNSIGNED NOT NULL,
    upazila_id  SMALLINT UNSIGNED  NOT NULL,
    name        VARCHAR(80)        NOT NULL,   -- English
    bn_name     VARCHAR(80)        NOT NULL,   -- Bangla
    PRIMARY KEY (id),
    KEY idx_unions_upazila (upazila_id),
    CONSTRAINT fk_unions_upazila FOREIGN KEY (upazila_id)
        REFERENCES upazilas (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- wards — sub-division of union / city thana
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wards (
    id       INT UNSIGNED       NOT NULL AUTO_INCREMENT,
    union_id MEDIUMINT UNSIGNED NOT NULL,
    ward_no  TINYINT UNSIGNED   NOT NULL,
    name     VARCHAR(80)        NOT NULL,
    bn_name  VARCHAR(80)        NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ward (union_id, ward_no),
    CONSTRAINT fk_wards_union FOREIGN KEY (union_id)
        REFERENCES unions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
