-- DCSS hardening upgrade — 2026-12-14
--
-- Only for a database created before 2026-12-14 — a fresh install from
-- database/dcss.sql already contains all of this.
--   mysql -u root -p dcss < database/upgrades/2026-12-14-hardening.sql
--
-- Why:
--   uniq_booking_slot  two customers can no longer book the same date + slot,
--                      even when both requests arrive at once (dcss_booking_reserve).
--   uniq_booking_bill  a gateway bill code maps to exactly one booking, so a
--                      replayed callback cannot settle or touch another row.
--   idx_booking_status capacity queries filter by status; the index also lets
--                      the reserve step take a range lock on the day.
--   created_at         lets capacity tell an active checkout (last 30 minutes)
--                      from an abandoned one, so a cancelled payment stops
--                      blocking the day without letting simultaneous checkouts
--                      overshoot the daily limit.

ALTER TABLE `booking`
  ADD COLUMN `created_at` timestamp NULL DEFAULT current_timestamp() AFTER `customerID`;

ALTER TABLE `booking`
  ADD UNIQUE KEY `uniq_booking_slot` (`booking_date`,`booking_time`),
  ADD UNIQUE KEY `uniq_booking_bill` (`bill_num`),
  ADD KEY `idx_booking_status` (`status`);

-- Rollback:
-- ALTER TABLE `booking`
--   DROP COLUMN `created_at`,
--   DROP INDEX `uniq_booking_slot`,
--   DROP INDEX `uniq_booking_bill`,
--   DROP INDEX `idx_booking_status`;
