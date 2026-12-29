-- DCSS booking feedback upgrade — 2026-12-28
--
-- Adds a 1-5 rating and a link to the completed booking. General contact
-- messages keep bookingID and rating NULL; a review must have both. One
-- booking can have at most one review.
--
-- Only for a database created before 2026-12-28. A fresh install from
-- database/dcss.sql already contains these columns and constraints.
--
--   mysql -u root -p dcss < database/upgrades/2026-12-28-booking-feedback.sql

ALTER TABLE `feedback`
  ADD COLUMN `bookingID` int(11) DEFAULT NULL AFTER `feedbackID`,
  ADD COLUMN `rating` tinyint(3) unsigned DEFAULT NULL AFTER `comment`,
  ADD UNIQUE KEY `uniq_feedback_booking` (`bookingID`),
  ADD KEY `idx_feedback_rating` (`rating`),
  ADD CONSTRAINT `fk_feedback_booking` FOREIGN KEY (`bookingID`) REFERENCES `booking` (`bookingID`) ON DELETE CASCADE,
  ADD CONSTRAINT `chk_feedback_rating` CHECK (`rating` IS NULL OR `rating` BETWEEN 1 AND 5),
  ADD CONSTRAINT `chk_feedback_booking_rating` CHECK ((`bookingID` IS NULL AND `rating` IS NULL) OR (`bookingID` IS NOT NULL AND `rating` IS NOT NULL));

-- Rollback:
-- ALTER TABLE `feedback` DROP CONSTRAINT `chk_feedback_booking_rating`;
-- ALTER TABLE `feedback` DROP CONSTRAINT `chk_feedback_rating`;
-- ALTER TABLE `feedback` DROP FOREIGN KEY `fk_feedback_booking`;
-- ALTER TABLE `feedback` DROP INDEX `uniq_feedback_booking`, DROP INDEX `idx_feedback_rating`;
-- ALTER TABLE `feedback` DROP COLUMN `rating`, DROP COLUMN `bookingID`;
