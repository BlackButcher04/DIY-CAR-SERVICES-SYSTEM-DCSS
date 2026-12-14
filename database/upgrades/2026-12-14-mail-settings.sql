-- DCSS mail settings upgrade — 2026-12-14
--
-- Adds the single row that Admin → Email settings writes. No seed row: an empty
-- table means "fall back to DCSS_SMTP_* environment, then to the error log".
--
--   mysql -u root -p dcss < database/upgrades/2026-12-14-mail-settings.sql
--
-- Why a separate table: `customize` is SELECT *'d into every page, and an SMTP
-- password should not travel in that row. The password column stores
-- `enc:v1:<base64>` when DCSS_MAIL_KEY is set, otherwise `raw:<plain>`.

CREATE TABLE IF NOT EXISTS `mail_settings` (
  `id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `host` varchar(190) NOT NULL DEFAULT '',
  `port` smallint(5) unsigned NOT NULL DEFAULT 587,
  `secure` varchar(8) NOT NULL DEFAULT 'tls',
  `username` varchar(190) NOT NULL DEFAULT '',
  `password_enc` text DEFAULT NULL,
  `from_email` varchar(190) NOT NULL DEFAULT '',
  `from_name` varchar(190) NOT NULL DEFAULT '',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Rollback:
-- DROP TABLE `mail_settings`;
