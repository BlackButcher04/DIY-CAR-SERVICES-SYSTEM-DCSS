-- DCSS vehicle column rename — 2026-12-27
--
-- Run after 2026-12-27-rename-car-to-vehicle.sql on a database whose
-- Vehicle and booking tables still use carID:
--   mysql -u root -p dcss < database/upgrades/2026-12-27-rename-carid-to-vehicleid.sql
--
-- Why: the vehicle primary key and the booking foreign key now use the
-- vehicle name, matching the Vehicle table. The allowed column values,
-- primary-key seed and ON DELETE CASCADE behaviour do not change.
--
-- The booking foreign key has to be removed before the columns change and
-- recreated afterwards. CHANGE COLUMN is used instead of RENAME COLUMN so
-- the migration also works on MySQL 5.7. The booking key index is renamed
-- from carID to vehicleID; the constraint keeps the name fk_booking_car.
--
-- Run exactly once. Rollback (restores the pre-change columns):
--   ALTER TABLE `booking` DROP FOREIGN KEY `fk_booking_car`;
--   ALTER TABLE `booking` CHANGE COLUMN `vehicleID` `carID` int(11) DEFAULT NULL;
--   ALTER TABLE `booking` DROP INDEX `vehicleID`, ADD KEY `carID` (`carID`);
--   ALTER TABLE `Vehicle` CHANGE COLUMN `vehicleID` `carID` int(11) NOT NULL AUTO_INCREMENT;
--   ALTER TABLE `booking` ADD CONSTRAINT `fk_booking_car` FOREIGN KEY (`carID`) REFERENCES `Vehicle` (`carID`) ON DELETE CASCADE;

ALTER TABLE `booking` DROP FOREIGN KEY `fk_booking_car`;

ALTER TABLE `booking`
  CHANGE COLUMN `carID` `vehicleID` int(11) DEFAULT NULL;

ALTER TABLE `booking`
  DROP INDEX `carID`,
  ADD KEY `vehicleID` (`vehicleID`);

ALTER TABLE `Vehicle`
  CHANGE COLUMN `carID` `vehicleID` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `booking`
  ADD CONSTRAINT `fk_booking_car` FOREIGN KEY (`vehicleID`) REFERENCES `Vehicle` (`vehicleID`) ON DELETE CASCADE;
