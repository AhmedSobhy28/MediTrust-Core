-- MediTrust database schema
-- MySQL 8 / MariaDB, utf8mb4. Import this once before the first run:
--   mysql -u root -p your_database_name < schema.sql
-- or phpMyAdmin -> Import -> choose this file.
--
-- The columns here are the ones the PHP code reads and writes. If you add a
-- column to the code, add it here too, so the next person can still install it.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(100)  NOT NULL,
  email         VARCHAR(190)  NOT NULL,
  password      VARCHAR(255)  NOT NULL,           -- bcrypt hash from password_hash()
  role          VARCHAR(20)   NOT NULL DEFAULT 'user',  -- 'user' = patient, 'vip' = doctor/admin
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS medicines (
  id                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_name           VARCHAR(150) NOT NULL,
  generic_name           VARCHAR(150) NOT NULL DEFAULT '',
  brand_name             VARCHAR(150) NULL,
  trade_name             VARCHAR(150) NULL,
  dosage_form            VARCHAR(60)  NOT NULL DEFAULT '',
  strength               VARCHAR(60)  NOT NULL DEFAULT '',
  storage_temp           VARCHAR(100) NOT NULL DEFAULT '',
  storage_conditions     VARCHAR(255) NULL,
  max_daily_dose         VARCHAR(100) NOT NULL DEFAULT '',
  leaflet_text           TEXT         NULL,        -- the leaflet in the default language
  leaflet_text_en        TEXT         NULL,
  leaflet_text_ar        TEXT         NULL,
  leaflet_text_ar_engine VARCHAR(40)  NULL,        -- which translator produced the Arabic text
  media_type             VARCHAR(20)  NOT NULL DEFAULT 'none',  -- none | video | audio | link
  media_url              VARCHAR(255) NULL,
  created_at             TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_medicines_product_name (product_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS qr_codes (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  medicine_id  INT UNSIGNED NOT NULL,
  qr_hash      VARCHAR(64)  NOT NULL,             -- the value printed inside the QR code
  batch_number VARCHAR(60)  NOT NULL DEFAULT '',
  expiry_date  DATE         NULL,
  is_active    TINYINT(1)   NOT NULL DEFAULT 1,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_qr_codes_hash (qr_hash),
  KEY idx_qr_codes_medicine (medicine_id),
  CONSTRAINT fk_qr_codes_medicine FOREIGN KEY (medicine_id) REFERENCES medicines (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scan_history (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  qr_code_id     INT UNSIGNED NOT NULL,
  user_id        INT UNSIGNED NULL,               -- null when a visitor scanned without an account
  ip_address     VARCHAR(45)  NULL,               -- IPv4 or IPv6, used for the repeat-scan warning
  status_result  VARCHAR(40)  NOT NULL DEFAULT '',-- Genuine | Expired | Counterfeit ...
  scan_location  VARCHAR(190) NULL,
  scan_timestamp TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_scan_history_qr (qr_code_id, scan_timestamp),
  KEY idx_scan_history_user (user_id, scan_timestamp),
  CONSTRAINT fk_scan_history_qr FOREIGN KEY (qr_code_id) REFERENCES qr_codes (id) ON DELETE CASCADE,
  CONSTRAINT fk_scan_history_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS unknown_scans (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  qr_hash        VARCHAR(64)  NOT NULL,           -- a code that is not registered anywhere
  ip_address     VARCHAR(45)  NULL,
  status_result  VARCHAR(40)  NOT NULL DEFAULT 'Counterfeit',
  scan_timestamp TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_unknown_scans_hash (qr_hash, scan_timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reminders (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED NOT NULL,
  medicine_id   INT UNSIGNED NOT NULL,
  dose_amount   VARCHAR(60)  NOT NULL DEFAULT '',  -- free text, e.g. "1 tablet"
  reminder_time TIME         NOT NULL,
  days_of_week  VARCHAR(60)  NOT NULL DEFAULT '',  -- comma separated day numbers, e.g. "0,1,2"
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reminders_user (user_id),
  KEY idx_reminders_medicine (medicine_id),
  CONSTRAINT fk_reminders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_reminders_medicine FOREIGN KEY (medicine_id) REFERENCES medicines (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reminder_sends (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reminder_id INT UNSIGNED NOT NULL,
  due_date    DATE         NOT NULL,
  due_time    TIME         NOT NULL,
  status      VARCHAR(20)  NOT NULL DEFAULT 'sending',  -- sending | sent
  sent_at     DATETIME     NULL,
  PRIMARY KEY (id),
  -- the unique key is what stops the cron job from mailing the same dose twice
  UNIQUE KEY uq_reminder_sends_dose (reminder_id, due_date, due_time),
  CONSTRAINT fk_reminder_sends_reminder FOREIGN KEY (reminder_id) REFERENCES reminders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
