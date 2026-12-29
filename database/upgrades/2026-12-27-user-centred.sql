-- DCSS user-centred schema upgrade — 2026-12-27
--
-- Run EXACTLY ONCE against a v1 database (the schema before 2026-12-27):
--   mysql -u root -p dcss < database/upgrades/2026-12-27-user-centred.sql
--
-- Back up the database first. The old tables are copied into prefixed
-- `_v1_*` tables while this runs, then dropped only after every row is copied.
-- Restore the backup to roll back; this migration is intentionally one-way.
--
-- What changes:
--   * admin + customer -> one `user` table plus thin role tables
--   * admin IDs are remapped to 100000 + adminID so they can never collide
--     with an existing customer ID
--   * booking loses customerID/notes/bill_num/pay_amount; a payment row is
--     created for every legacy booking (two legacy Unpaid bookings stay Unpaid)
--   * services loses adminID; admin loses passkey/status; customer loses address
--   * feedback gains customerID + createdAt; comment_date/comment_time merge
--   * customize, otp_throttle and mail_settings are copied unchanged
--
-- Check after running:
--   SELECT COUNT(*) FROM user;       -- v1 admin count + customer count
--   SELECT COUNT(*) FROM customer;   -- v1 customer count
--   SELECT COUNT(*) FROM admin;      -- v1 admin count
--   SELECT COUNT(*) FROM payment;    -- v1 booking count
--   SELECT COUNT(*) FROM feedback;   -- v1 feedback count

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

RENAME TABLE
  `admin` TO `_v1_admin`,
  `customer` TO `_v1_customer`,
  `car` TO `_v1_car`,
  `services` TO `_v1_services`,
  `booking` TO `_v1_booking`,
  `customize` TO `_v1_customize`,
  `feedback` TO `_v1_feedback`,
  `otp_throttle` TO `_v1_otp_throttle`,
  `mail_settings` TO `_v1_mail_settings`;

-- --------------------------------------------------------
-- New user-centred tables
-- --------------------------------------------------------

CREATE TABLE `user` (
  `userID` int(11) NOT NULL AUTO_INCREMENT,
  `firstName` varchar(100) NOT NULL DEFAULT '',
  `lastName` varchar(100) NOT NULL DEFAULT '',
  `email` varchar(190) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phoneNo` varchar(30) DEFAULT NULL,
  `userType` enum('Customer','Admin') NOT NULL,
  `otpCode` varchar(255) DEFAULT NULL,
  `otpExpiresAt` datetime DEFAULT NULL,
  `otpAttempts` int(10) unsigned NOT NULL DEFAULT 0,
  `otpPurpose` varchar(16) DEFAULT NULL,
  PRIMARY KEY (`userID`),
  UNIQUE KEY `uniq_user_email_role` (`email`,`userType`),
  KEY `idx_user_type` (`userType`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `customer` (
  `userID` int(11) NOT NULL,
  PRIMARY KEY (`userID`),
  CONSTRAINT `fk_customer_user` FOREIGN KEY (`userID`) REFERENCES `user` (`userID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `admin` (
  `userID` int(11) NOT NULL,
  PRIMARY KEY (`userID`),
  CONSTRAINT `fk_admin_user` FOREIGN KEY (`userID`) REFERENCES `user` (`userID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `car` (
  `carID` int(11) NOT NULL AUTO_INCREMENT,
  `plate_number` varchar(100) DEFAULT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `mac_year` varchar(100) DEFAULT NULL,
  `colour` varchar(100) DEFAULT NULL,
  `mileage` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `customerID` int(11) DEFAULT NULL,
  PRIMARY KEY (`carID`),
  KEY `fk_customerID` (`customerID`),
  CONSTRAINT `fk_car_customer` FOREIGN KEY (`customerID`) REFERENCES `customer` (`userID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `services` (
  `servicesID` int(11) NOT NULL AUTO_INCREMENT,
  `service_name` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `description` mediumtext DEFAULT NULL,
  `price_range` varchar(255) DEFAULT NULL,
  `deposit` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`servicesID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `booking` (
  `bookingID` int(11) NOT NULL AUTO_INCREMENT,
  `carID` int(11) DEFAULT NULL,
  `servicesID` int(11) DEFAULT NULL,
  `booking_date` varchar(255) DEFAULT NULL,
  `booking_time` varchar(255) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`bookingID`),
  UNIQUE KEY `uniq_booking_slot` (`booking_date`,`booking_time`),
  KEY `carID` (`carID`),
  KEY `servicesID` (`servicesID`),
  KEY `idx_booking_status` (`status`),
  CONSTRAINT `fk_booking_car` FOREIGN KEY (`carID`) REFERENCES `car` (`carID`) ON DELETE CASCADE,
  CONSTRAINT `fk_booking_service` FOREIGN KEY (`servicesID`) REFERENCES `services` (`servicesID`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `payment` (
  `paymentID` int(11) NOT NULL AUTO_INCREMENT,
  `bookingID` int(11) NOT NULL,
  `billNum` varchar(100) DEFAULT NULL,
  `depositAmount` decimal(10,2) NOT NULL,
  `paymentMethod` varchar(50) DEFAULT NULL,
  `paymentStatus` varchar(30) NOT NULL DEFAULT 'Unpaid',
  `paymentDate` datetime DEFAULT NULL,
  PRIMARY KEY (`paymentID`),
  UNIQUE KEY `uniq_payment_booking` (`bookingID`),
  UNIQUE KEY `uniq_payment_bill` (`billNum`),
  KEY `idx_payment_status` (`paymentStatus`),
  CONSTRAINT `fk_payment_booking` FOREIGN KEY (`bookingID`) REFERENCES `booking` (`bookingID`) ON DELETE CASCADE,
  CONSTRAINT `chk_payment_amount` CHECK (`depositAmount` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `feedback` (
  `feedbackID` int(11) NOT NULL AUTO_INCREMENT,
  `customerID` int(11) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `comment` longtext DEFAULT NULL,
  `createdAt` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`feedbackID`),
  KEY `idx_feedback_customer` (`customerID`),
  CONSTRAINT `fk_feedback_customer` FOREIGN KEY (`customerID`) REFERENCES `customer` (`userID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `customize` (
  `customizeID` int(11) NOT NULL AUTO_INCREMENT,
  `webtitle` varchar(1000) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `banner` varchar(255) DEFAULT NULL,
  `ads_banner1` varchar(255) DEFAULT NULL,
  `ads_banner2` varchar(255) DEFAULT NULL,
  `ads_banner3` varchar(255) DEFAULT NULL,
  `colour` varchar(1000) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `car_limit` varchar(255) DEFAULT NULL,
  `off_days` varchar(255) DEFAULT NULL,
  `available_times` varchar(255) DEFAULT NULL,
  `garage_location` longtext DEFAULT NULL,
  `garage_email` varchar(255) DEFAULT NULL,
  `garage_phone` varchar(255) DEFAULT NULL,
  `longitude` float(10,6) DEFAULT NULL,
  `latitude` float(10,6) DEFAULT NULL,
  `secret_key` varchar(255) DEFAULT NULL,
  `category_code` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`customizeID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `otp_throttle` (
  `bucket` varchar(190) NOT NULL,
  `hits` int(10) unsigned NOT NULL DEFAULT 0,
  `window_start` datetime NOT NULL,
  `locked_until` datetime DEFAULT NULL,
  PRIMARY KEY (`bucket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `mail_settings` (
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

-- --------------------------------------------------------
-- Copy the v1 rows. Customer IDs keep their numbers; admin IDs move to
-- 100000 + adminID, leaving clear space for future self-service customers.
-- --------------------------------------------------------

INSERT INTO `user`
  (`userID`, `firstName`, `lastName`, `email`, `password`, `phoneNo`, `userType`,
   `otpCode`, `otpExpiresAt`, `otpAttempts`, `otpPurpose`)
SELECT `customerID`, COALESCE(`fname`,''), COALESCE(`lname`,''), `email`, `pass`, `phone`,
       'Customer', `otp`, `otp_expires_at`, `otp_attempts`, `otp_purpose`
FROM `_v1_customer`;

INSERT INTO `user`
  (`userID`, `firstName`, `lastName`, `email`, `password`, `phoneNo`, `userType`,
   `otpCode`, `otpExpiresAt`, `otpAttempts`, `otpPurpose`)
SELECT 100000 + `adminID`, COALESCE(`fname`,''), COALESCE(`lname`,''), `email`, `pass`, `phone`,
       'Admin', `otp`, `otp_expires_at`, `otp_attempts`, `otp_purpose`
FROM `_v1_admin`;

INSERT INTO `customer` (`userID`) SELECT `customerID` FROM `_v1_customer`;
INSERT INTO `admin` (`userID`) SELECT 100000 + `adminID` FROM `_v1_admin`;

INSERT INTO `car`
  (`carID`, `plate_number`, `brand`, `model`, `mac_year`, `colour`, `mileage`, `image`, `customerID`)
SELECT `carID`, `plate_number`, `brand`, `model`, `mac_year`, `colour`, `mileage`, `image`, `customerID`
FROM `_v1_car`;

INSERT INTO `services`
  (`servicesID`, `service_name`, `image`, `description`, `price_range`, `deposit`)
SELECT `servicesID`, `service_name`, `image`, `description`, `price_range`,
       CAST(NULLIF(`deposit`,'') AS DECIMAL(10,2))
FROM `_v1_services`;

INSERT INTO `booking`
  (`bookingID`, `carID`, `servicesID`, `booking_date`, `booking_time`, `status`, `created_at`)
SELECT `bookingID`, `carID`, `servicesID`, `booking_date`, `booking_time`, `status`, `created_at`
FROM `_v1_booking`;

INSERT INTO `payment`
  (`bookingID`, `billNum`, `depositAmount`, `paymentMethod`, `paymentStatus`, `paymentDate`)
SELECT `bookingID`, NULLIF(`bill_num`,''),
       COALESCE(CAST(NULLIF(`pay_amount`,'') AS DECIMAL(10,2)), 0),
       NULL,
       CASE WHEN `status` = 'Book Unsuccessful (Unpaid)' THEN 'Unpaid' ELSE 'Paid' END,
       NULL
FROM `_v1_booking`;

INSERT INTO `feedback`
  (`feedbackID`, `customerID`, `name`, `email`, `subject`, `comment`, `createdAt`)
SELECT `feedbackID`, NULL, `name`, `email`, `subject`, `comment`,
       TIMESTAMP(`comment_date`, `comment_time`)
FROM `_v1_feedback`;

INSERT INTO `customize` SELECT * FROM `_v1_customize`;
INSERT INTO `otp_throttle` SELECT * FROM `_v1_otp_throttle`;
INSERT INTO `mail_settings` SELECT * FROM `_v1_mail_settings`;

DROP TABLE `_v1_feedback`;
DROP TABLE `_v1_booking`;
DROP TABLE `_v1_car`;
DROP TABLE `_v1_services`;
DROP TABLE `_v1_admin`;
DROP TABLE `_v1_customer`;
DROP TABLE `_v1_customize`;
DROP TABLE `_v1_otp_throttle`;
DROP TABLE `_v1_mail_settings`;

SET FOREIGN_KEY_CHECKS = 1;

-- Rollback: restore the pre-upgrade backup, e.g.
--   C:\laragon\backups\dcss-pre-user-centred-20261227-1950.sql
-- Do not run this file twice: the second run will stop at RENAME TABLE because
-- the old tables no longer exist, and the new tables must not be renamed back.
