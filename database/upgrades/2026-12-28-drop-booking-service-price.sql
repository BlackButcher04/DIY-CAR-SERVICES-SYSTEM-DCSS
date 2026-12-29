-- DCSS drop booking_service.servicePrice — 2026-12-28
--
-- Only for a database already upgraded through
-- database/upgrades/2026-12-28-booking-service.sql.
-- A fresh install from database/dcss.sql no longer has this column.
--
--   mysql -u root -p dcss < database/upgrades/2026-12-28-drop-booking-service-price.sql
--
-- Why: servicePrice only copied services.price_range as a display label and
-- was never read. A booking's selected services live in booking_service
-- (bookingID, servicesID); services.price_range remains in the catalogue.
--
-- Rollback: restore the pre-change database dump. The dropped display labels
-- cannot be reconstructed from the migration alone.

ALTER TABLE `booking_service` DROP COLUMN `servicePrice`;
