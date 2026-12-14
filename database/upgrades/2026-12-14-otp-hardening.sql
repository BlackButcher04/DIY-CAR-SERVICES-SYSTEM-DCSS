-- DCSS OTP hardening upgrade — 2026-12-14
--
--   mysql -u root -p dcss < database/upgrades/2026-12-14-otp-hardening.sql
--
-- Why:
--   otp_purpose  splits the single admin code slot into sign-in and reset: a
--                reset code can no longer complete sign-in step 2 (or the
--                other way round). Consumers require the purpose to match.
--   codes hashed the application now stores password_hash(code), never the
--                six digits; the old plaintext rows are unreadable by the new
--                consumer, so they are cleared here. Every account simply
--                requests a fresh code.

ALTER TABLE `admin`
  ADD COLUMN `otp_purpose` varchar(16) DEFAULT NULL AFTER `otp_attempts`;
ALTER TABLE `customer`
  ADD COLUMN `otp_purpose` varchar(16) DEFAULT NULL AFTER `otp_attempts`;

UPDATE `admin` SET `otp` = NULL, `otp_expires_at` = NULL, `otp_attempts` = 0, `otp_purpose` = NULL;
UPDATE `customer` SET `otp` = NULL, `otp_expires_at` = NULL, `otp_attempts` = 0, `otp_purpose` = NULL;

-- Rollback:
-- ALTER TABLE `admin` DROP COLUMN `otp_purpose`;
-- ALTER TABLE `customer` DROP COLUMN `otp_purpose`;
