-- DCSS feedback identity cleanup — 2026-12-28
--
-- Removes the duplicated author fields `name`, `email` and `subject` from
-- `feedback`. Display names now come from the linked user account through
-- feedback.customerID; unlinked messages are shown as Guest.
--
-- Before dropping the old email column, link legacy feedback rows whose
-- email belongs to a Customer account. Rows without a matching account
-- remain anonymous (customerID NULL).
--
-- Apply after 2026-12-28-booking-feedback.sql:
--   mysql -u root -p dcss < database/upgrades/2026-12-28-feedback-identity-cleanup.sql
--
-- Rollback: restore the backup made before this file. The dropped text
-- columns cannot be reconstructed by SQL.

UPDATE `feedback` f
INNER JOIN `user` u ON u.email = f.email AND u.userType = 'Customer'
INNER JOIN `customer` c ON c.userID = u.userID
SET f.customerID = u.userID
WHERE f.customerID IS NULL;

ALTER TABLE `feedback`
  DROP COLUMN `name`,
  DROP COLUMN `email`,
  DROP COLUMN `subject`;
