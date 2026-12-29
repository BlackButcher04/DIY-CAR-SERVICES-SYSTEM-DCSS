-- DCSS vehicle table rename — 2026-12-27
--
-- Run after 2026-12-27-user-centred.sql on a v2 database that still has the
-- table named `car`:
--   mysql -u root -p dcss < database/upgrades/2026-12-27-rename-car-to-vehicle.sql
--
-- Why: the table is named `Vehicle` in the EERD and the application now uses
-- that name. Only the table name changes: the vehicle column names stay the
-- same (`carID`, `plate_number`, `brand`, `model`, `mac_year`, `colour`,
-- `mileage`, `image`, `customerID`).
--
-- On Windows with lower_case_table_names=1 MariaDB reports the name as
-- `vehicle`; table names are case-insensitive there. On Linux the name stays
-- exactly `Vehicle`.
--
-- Run exactly once. Rollback:
--   RENAME TABLE `Vehicle` TO `car`;

SET FOREIGN_KEY_CHECKS = 0;
RENAME TABLE `car` TO `Vehicle`;
SET FOREIGN_KEY_CHECKS = 1;
