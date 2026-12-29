-- DCSS booking_service + booking.totalAmount — 2026-12-28
--
-- Only for a database already upgraded through
-- database/upgrades/2026-12-27-rename-carid-to-vehicleid.sql.
-- A fresh install from database/dcss.sql already contains this.
--
--   mysql -u root -p dcss < database/upgrades/2026-12-28-booking-service.sql
--
-- Why:
--   booking_service  one booking can now select several services. The table
--                    records each selected service and a display-only snapshot
--                    of its price-range label (servicePrice).
--   booking.totalAmount  the exact sum of the selected services' deposits
--                        (the amount charged as payment.depositAmount).
--
-- The current single booking.servicesID values are copied into booking_service
-- before that column and its foreign key are removed.

ALTER TABLE `booking`
  ADD COLUMN `totalAmount` decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `status`,
  ADD CONSTRAINT `chk_booking_total` CHECK (`totalAmount` >= 0);

CREATE TABLE `booking_service` (
  `bookingID` int(11) NOT NULL,
  `servicesID` int(11) NOT NULL,
  `servicePrice` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`bookingID`,`servicesID`),
  KEY `idx_booking_service_service` (`servicesID`),
  CONSTRAINT `fk_booking_service_booking` FOREIGN KEY (`bookingID`) REFERENCES `booking` (`bookingID`) ON DELETE CASCADE,
  CONSTRAINT `fk_booking_service_service` FOREIGN KEY (`servicesID`) REFERENCES `services` (`servicesID`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `booking_service` (`bookingID`, `servicesID`, `servicePrice`)
SELECT b.`bookingID`, b.`servicesID`, s.`price_range`
FROM `booking` b
INNER JOIN `services` s ON s.`servicesID` = b.`servicesID`;

UPDATE `booking` b
INNER JOIN (
  SELECT bs.`bookingID`, SUM(s.`deposit`) AS `totalAmount`
  FROM `booking_service` bs
  INNER JOIN `services` s ON s.`servicesID` = bs.`servicesID`
  GROUP BY bs.`bookingID`
) t ON t.`bookingID` = b.`bookingID`
SET b.`totalAmount` = COALESCE(t.`totalAmount`, 0);

ALTER TABLE `booking`
  DROP FOREIGN KEY `fk_booking_service`,
  DROP KEY `servicesID`,
  DROP COLUMN `servicesID`;

-- Rollback (works while every booking still maps to one service):
-- ALTER TABLE `booking` ADD COLUMN `servicesID` int(11) DEFAULT NULL AFTER `vehicleID`;
-- UPDATE `booking` b
--   JOIN `booking_service` bs ON bs.`bookingID` = b.`bookingID`
--   SET b.`servicesID` = bs.`servicesID`;
-- ALTER TABLE `booking`
--   ADD KEY `servicesID` (`servicesID`),
--   ADD CONSTRAINT `fk_booking_service` FOREIGN KEY (`servicesID`) REFERENCES `services` (`servicesID`) ON DELETE RESTRICT,
--   DROP CHECK `chk_booking_total`,
--   DROP COLUMN `totalAmount`;
-- DROP TABLE `booking_service`;
