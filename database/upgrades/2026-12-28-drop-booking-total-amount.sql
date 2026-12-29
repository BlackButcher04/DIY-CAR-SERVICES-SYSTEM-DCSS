-- DCSS drop booking.totalAmount — 2026-12-28
--
-- Only for a database already upgraded through
-- database/upgrades/2026-12-28-drop-booking-service-price.sql.
-- A fresh install from database/dcss.sql no longer has this column.
--
--   mysql -u root -p dcss < database/upgrades/2026-12-28-drop-booking-total-amount.sql
--
-- Why: payment.depositAmount already stores the booking amount, and the
-- booking summary calculates "Total today" from the selected services'
-- deposits. The booking.totalAmount copy was never read by the application.
--
-- Rollback: restore C:\laragon\backups\dcss-pre-drop-booking-total-20261228.sql.

ALTER TABLE `booking`
  DROP CONSTRAINT `chk_booking_total`,
  DROP COLUMN `totalAmount`;
