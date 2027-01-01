-- ==========================================================================
-- gastonkrabansky.fr — complete database (site, inbox, analytics)
--
-- Import:   mysql -u DB_USER -p DB_NAME < database.sql
-- (or with phpMyAdmin: Import → choose this file)
--
-- The file can be replayed safely: existing tables are kept.
-- No IP address is stored in the analytics tables.
-- ==========================================================================

SET NAMES utf8mb4;

-- --------------------------------------------------------------------------
-- Administration, inbox, notifications
-- --------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(254) NOT NULL,
    `subject` VARCHAR(190) NOT NULL,
    `message_type` VARCHAR(32) NOT NULL,
    `message` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `read_at` DATETIME NULL,
    INDEX `idx_contact_messages_read_created` (`read_at`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- `user_id` identifies the recipient without a foreign key (compatible with the `users` table).
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `type` VARCHAR(64) NOT NULL,
    `title` VARCHAR(190) NOT NULL,
    `message` TEXT NOT NULL,
    `link` VARCHAR(512) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `read_at` DATETIME NULL,
    INDEX `idx_notifications_user_read_created` (`user_id`, `read_at`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Analytics: internal state and campaigns
-- --------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `analytics_meta` (
    `meta_key` VARCHAR(48) NOT NULL PRIMARY KEY,
    `meta_value` VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analytics_campaigns` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(80) NOT NULL,
    `target_url` VARCHAR(512) NOT NULL,
    `utm_source` VARCHAR(80) NOT NULL,
    `utm_medium` VARCHAR(80) NOT NULL,
    `utm_campaign` VARCHAR(120) NOT NULL,
    `utm_term` VARCHAR(120) NULL,
    `utm_content` VARCHAR(120) NULL,
    `status` VARCHAR(16) NOT NULL DEFAULT 'draft',
    `starts_on` DATE NULL,
    `ends_on` DATE NULL,
    `goal_metric` VARCHAR(24) NULL,
    `goal_target` INT UNSIGNED NULL,
    `notes` VARCHAR(500) NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    UNIQUE KEY `uq_analytics_campaigns_slug` (`slug`),
    UNIQUE KEY `uq_analytics_campaigns_utm` (`utm_campaign`),
    KEY `idx_analytics_campaigns_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Analytics: raw data
-- --------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `analytics_sessions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `client_hash` CHAR(32) NOT NULL,
    `epoch` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `visitor_hash` CHAR(16) NOT NULL,
    `visitor_key` CHAR(16) NULL,
    `returning_visitor` TINYINT(1) NOT NULL DEFAULT 0,
    `started_at` DATETIME NOT NULL,
    `last_seen_at` DATETIME NOT NULL,
    `started_on` DATE NOT NULL,
    `entry_path` VARCHAR(190) NOT NULL,
    `exit_path` VARCHAR(190) NOT NULL,
    `referrer_host` VARCHAR(120) NULL,
    `source` VARCHAR(80) NOT NULL DEFAULT 'direct',
    `medium` VARCHAR(40) NOT NULL DEFAULT 'direct',
    `campaign_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `utm_source` VARCHAR(80) NULL,
    `utm_medium` VARCHAR(80) NULL,
    `utm_campaign` VARCHAR(120) NULL,
    `utm_term` VARCHAR(120) NULL,
    `utm_content` VARCHAR(120) NULL,
    `device_type` VARCHAR(12) NOT NULL DEFAULT 'desktop',
    `os` VARCHAR(32) NOT NULL DEFAULT 'Autre',
    `browser` VARCHAR(32) NOT NULL DEFAULT 'Autre',
    `language` VARCHAR(8) NULL,
    `country` CHAR(2) NOT NULL DEFAULT 'ZZ',
    `region` VARCHAR(80) NULL,
    `city` VARCHAR(80) NULL,
    `pageviews` INT UNSIGNED NOT NULL DEFAULT 0,
    `events` INT UNSIGNED NOT NULL DEFAULT 0,
    `duration_s` INT UNSIGNED NOT NULL DEFAULT 0,
    `f_content` TINYINT(1) NOT NULL DEFAULT 0,
    `f_bts` TINYINT(1) NOT NULL DEFAULT 0,
    `f_bts_detail` TINYINT(1) NOT NULL DEFAULT 0,
    `f_cv` TINYINT(1) NOT NULL DEFAULT 0,
    `f_cv_dl` TINYINT(1) NOT NULL DEFAULT 0,
    `f_contact` TINYINT(1) NOT NULL DEFAULT 0,
    `f_contact_start` TINYINT(1) NOT NULL DEFAULT 0,
    `f_contact_sent` TINYINT(1) NOT NULL DEFAULT 0,
    `f_easter` TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY `uq_analytics_sessions_client` (`client_hash`, `epoch`),
    KEY `idx_analytics_sessions_started` (`started_on`),
    KEY `idx_analytics_sessions_campaign` (`campaign_id`, `started_on`),
    KEY `idx_analytics_sessions_visitor` (`visitor_hash`, `started_on`),
    KEY `idx_analytics_sessions_vkey` (`visitor_key`, `started_on`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analytics_events` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `session_id` BIGINT UNSIGNED NOT NULL,
    `event_type` VARCHAR(16) NOT NULL,
    `event_name` VARCHAR(120) NOT NULL DEFAULT '',
    `path` VARCHAR(190) NOT NULL,
    `prev_path` VARCHAR(190) NULL,
    `target` VARCHAR(190) NULL,
    `pv_id` CHAR(12) NULL,
    `page_seq` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `value` INT UNSIGNED NOT NULL DEFAULT 0,
    `duration_s` INT UNSIGNED NOT NULL DEFAULT 0,
    `max_scroll` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `dedupe` CHAR(32) NULL,
    `created_at` DATETIME NOT NULL,
    `event_date` DATE NOT NULL,
    UNIQUE KEY `uq_analytics_events_dedupe` (`dedupe`),
    KEY `idx_analytics_events_date_type` (`event_date`, `event_type`),
    KEY `idx_analytics_events_session` (`session_id`, `id`),
    KEY `idx_analytics_events_pv` (`pv_id`),
    KEY `idx_analytics_events_path` (`event_date`, `path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analytics_campaign_clicks` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` INT UNSIGNED NOT NULL,
    `clicked_at` DATETIME NOT NULL,
    `click_date` DATE NOT NULL,
    `channel` VARCHAR(8) NOT NULL DEFAULT 'link',
    `device_type` VARCHAR(12) NOT NULL DEFAULT 'desktop',
    `country` CHAR(2) NOT NULL DEFAULT 'ZZ',
    `referrer_host` VARCHAR(120) NULL,
    `visitor_hash` CHAR(16) NOT NULL,
    KEY `idx_analytics_clicks_campaign` (`campaign_id`, `click_date`),
    KEY `idx_analytics_clicks_date` (`click_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Analytics: daily aggregates (kept after the raw data is purged)
-- --------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `analytics_daily_sessions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `day` DATE NOT NULL,
    `source` VARCHAR(80) NOT NULL,
    `medium` VARCHAR(40) NOT NULL,
    `campaign_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `device_type` VARCHAR(12) NOT NULL,
    `country` CHAR(2) NOT NULL,
    `entry_path` VARCHAR(190) NOT NULL,
    `sessions` INT UNSIGNED NOT NULL DEFAULT 0,
    `visitors` INT UNSIGNED NOT NULL DEFAULT 0,
    `bounces` INT UNSIGNED NOT NULL DEFAULT 0,
    `pageviews` INT UNSIGNED NOT NULL DEFAULT 0,
    `duration_s` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `f_content` INT UNSIGNED NOT NULL DEFAULT 0,
    `f_bts` INT UNSIGNED NOT NULL DEFAULT 0,
    `f_bts_detail` INT UNSIGNED NOT NULL DEFAULT 0,
    `f_cv` INT UNSIGNED NOT NULL DEFAULT 0,
    `f_cv_dl` INT UNSIGNED NOT NULL DEFAULT 0,
    `f_contact` INT UNSIGNED NOT NULL DEFAULT 0,
    `f_contact_start` INT UNSIGNED NOT NULL DEFAULT 0,
    `f_contact_sent` INT UNSIGNED NOT NULL DEFAULT 0,
    `f_easter` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `idx_analytics_ds_day` (`day`),
    KEY `idx_analytics_ds_campaign` (`campaign_id`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analytics_daily_pages` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `day` DATE NOT NULL,
    `path` VARCHAR(190) NOT NULL,
    `source` VARCHAR(80) NOT NULL,
    `campaign_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `device_type` VARCHAR(12) NOT NULL,
    `country` CHAR(2) NOT NULL,
    `pageviews` INT UNSIGNED NOT NULL DEFAULT 0,
    `sessions` INT UNSIGNED NOT NULL DEFAULT 0,
    `duration_s` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `duration_n` INT UNSIGNED NOT NULL DEFAULT 0,
    `scroll75` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `idx_analytics_dp_day` (`day`),
    KEY `idx_analytics_dp_campaign` (`campaign_id`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analytics_daily_events` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `day` DATE NOT NULL,
    `event_type` VARCHAR(16) NOT NULL,
    `event_name` VARCHAR(120) NOT NULL,
    `path` VARCHAR(190) NOT NULL,
    `source` VARCHAR(80) NOT NULL,
    `campaign_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `device_type` VARCHAR(12) NOT NULL,
    `country` CHAR(2) NOT NULL,
    `hits` INT UNSIGNED NOT NULL DEFAULT 0,
    `sessions` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `idx_analytics_de_day_type` (`day`, `event_type`),
    KEY `idx_analytics_de_campaign` (`campaign_id`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Analytics: anonymous counts (visitors without consent) and cookie choices
-- --------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `analytics_anon_daily` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `day` DATE NOT NULL,
    `dim_hash` CHAR(32) NOT NULL,
    `path` VARCHAR(190) NOT NULL,
    `device_type` VARCHAR(12) NOT NULL,
    `country` CHAR(2) NOT NULL,
    `hits` INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY `uq_analytics_anon` (`day`, `dim_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analytics_consent_daily` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `day` DATE NOT NULL,
    `dim_hash` CHAR(32) NOT NULL,
    `decision` VARCHAR(8) NOT NULL,
    `device_type` VARCHAR(12) NOT NULL,
    `hits` INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY `uq_analytics_consent` (`day`, `dim_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rate limiting: the bucket is a hash, never an IP address.
CREATE TABLE IF NOT EXISTS `analytics_rate_limit` (
    `bucket` CHAR(32) NOT NULL PRIMARY KEY,
    `window_id` INT UNSIGNED NOT NULL,
    `hits` SMALLINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Admin account (adjust, then uncomment)
-- Hash: php -r "echo password_hash('your_password', PASSWORD_ARGON2ID);"
-- --------------------------------------------------------------------------
-- INSERT INTO `users` (`username`, `password`) VALUES ('admin', 'PASTE_THE_HASH_HERE');
