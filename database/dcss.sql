-- DCSS â€” user-centred database schema v2 (no rows, no credentials).
--
-- Fresh install: the one-time installer (install.php) imports this file and
-- seed.sql for you. Manually:
--   mysql -u root -p -e "CREATE DATABASE dcss CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
--   mysql -u root -p dcss < database/dcss.sql
--   mysql -u root -p dcss < database/seed.sql
--
-- An older database is upgraded with the files under database/upgrades/ in
-- date order. Fresh installs already include every change up to 2026-12-28.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Shared identity: `user` is the supertype for both roles.
-- --------------------------------------------------------

DROP TABLE IF EXISTS `user`;
CREATE TABLE `user` (
  `userID` int(11) NOT NULL AUTO_INCREMENT,
  `firstName` varchar(100) NOT NULL DEFAULT '',
  `lastName` varchar(100) NOT NULL DEFAULT '',
  `email` varchar(190) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phoneNo` varchar(30) DEFAULT NULL,
  `userType` enum('Customer','Admin','Subadmin') NOT NULL,
  `otpCode` varchar(255) DEFAULT NULL,
  `otpExpiresAt` datetime DEFAULT NULL,
  `otpAttempts` int(10) unsigned NOT NULL DEFAULT 0,
  `otpPurpose` varchar(16) DEFAULT NULL,
  PRIMARY KEY (`userID`),
  UNIQUE KEY `uniq_user_email_role` (`email`,`userType`),
  KEY `idx_user_type` (`userType`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Each user is exactly one role. These tables add the role-specific data.

DROP TABLE IF EXISTS `customer`;
CREATE TABLE `customer` (
  `userID` int(11) NOT NULL,
  PRIMARY KEY (`userID`),
  CONSTRAINT `fk_customer_user` FOREIGN KEY (`userID`) REFERENCES `user` (`userID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `admin`;
CREATE TABLE `admin` (
  `userID` int(11) NOT NULL,
  `access_status` enum('Pending','Approved','Rejected','Revoked') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`userID`),
  CONSTRAINT `fk_admin_user` FOREIGN KEY (`userID`) REFERENCES `user` (`userID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Customer vehicles and service catalogue
-- Permission rows grant access only after a subadmin is Approved.
DROP TABLE IF EXISTS staff_permission;
CREATE TABLE staff_permission (
  userID int(11) NOT NULL,
  permission_key enum('dashboard','bookings','payment_records','service_pdf_report','services_crud','website_preferences','operations_settings','payment_gateway','email_settings') NOT NULL,
  PRIMARY KEY (userID,permission_key),
  CONSTRAINT fk_staff_permission_admin FOREIGN KEY (userID) REFERENCES admin (userID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Customer vehicles and service catalogue
-- --------------------------------------------------------

DROP TABLE IF EXISTS `Vehicle`;
CREATE TABLE `Vehicle` (
  `vehicleID` int(11) NOT NULL AUTO_INCREMENT,
  `plate_number` varchar(100) DEFAULT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `mac_year` varchar(100) DEFAULT NULL,
  `colour` varchar(100) DEFAULT NULL,
  `mileage` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `customerID` int(11) DEFAULT NULL,
  PRIMARY KEY (`vehicleID`),
  KEY `fk_customerID` (`customerID`),
  CONSTRAINT `fk_car_customer` FOREIGN KEY (`customerID`) REFERENCES `customer` (`userID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `services`;
CREATE TABLE `services` (
  `servicesID` int(11) NOT NULL AUTO_INCREMENT,
  `service_name` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `description` mediumtext DEFAULT NULL,
  `price_range` varchar(255) DEFAULT NULL,
  `deposit` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`servicesID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Booking: one vehicle, one reserved date + time slot, one or more services
-- through booking_service. Ownership is derived from
-- booking.vehicleID -> Vehicle.customerID.
-- Status flow: Pending Payment -> Book Successful -> Pending Service ->
-- In Progress Service -> Available for Pickup.
-- --------------------------------------------------------

DROP TABLE IF EXISTS `booking`;
CREATE TABLE `booking` (
  `bookingID` int(11) NOT NULL AUTO_INCREMENT,
  `vehicleID` int(11) DEFAULT NULL,
  `booking_date` varchar(255) DEFAULT NULL,
  `booking_time` varchar(255) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`bookingID`),
  UNIQUE KEY `uniq_booking_slot` (`booking_date`,`booking_time`),
  KEY `vehicleID` (`vehicleID`),
  KEY `idx_booking_status` (`status`),
  CONSTRAINT `fk_booking_car` FOREIGN KEY (`vehicleID`) REFERENCES `Vehicle` (`vehicleID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Booking services: the services chosen for one booking (many-to-many link).
-- --------------------------------------------------------

DROP TABLE IF EXISTS `booking_service`;
CREATE TABLE `booking_service` (
  `bookingID` int(11) NOT NULL,
  `servicesID` int(11) NOT NULL,
  PRIMARY KEY (`bookingID`,`servicesID`),
  KEY `idx_booking_service_service` (`servicesID`),
  CONSTRAINT `fk_booking_service_booking` FOREIGN KEY (`bookingID`) REFERENCES `booking` (`bookingID`) ON DELETE CASCADE,
  CONSTRAINT `fk_booking_service_service` FOREIGN KEY (`servicesID`) REFERENCES `services` (`servicesID`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Payment: one gateway attempt per booking. paymentStatus is Invalid until
-- the gateway confirms the deposit, then Valid; billNum is attached when the
-- customer starts payment and cleared when the booking is released.
-- --------------------------------------------------------

DROP TABLE IF EXISTS `payment`;
CREATE TABLE `payment` (
  `paymentID` int(11) NOT NULL AUTO_INCREMENT,
  `bookingID` int(11) NOT NULL,
  `billNum` varchar(100) DEFAULT NULL,
  `depositAmount` decimal(10,2) NOT NULL,
  `paymentMethod` varchar(50) DEFAULT NULL,
  `paymentStatus` varchar(30) NOT NULL DEFAULT 'Invalid',
  `paymentDate` datetime DEFAULT NULL,
  PRIMARY KEY (`paymentID`),
  UNIQUE KEY `uniq_payment_booking` (`bookingID`),
  UNIQUE KEY `uniq_payment_bill` (`billNum`),
  KEY `idx_payment_status` (`paymentStatus`),
  CONSTRAINT `fk_payment_booking` FOREIGN KEY (`bookingID`) REFERENCES `booking` (`bookingID`) ON DELETE CASCADE,
  CONSTRAINT `chk_payment_amount` CHECK (`depositAmount` >= 0),
  CONSTRAINT `chk_payment_status` CHECK (`paymentStatus` IN ('Valid','Invalid'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Feedback: general messages have no booking link. A service review also
-- links to the completed booking and carries a 1-5 rating.
-- --------------------------------------------------------

DROP TABLE IF EXISTS `feedback`;
CREATE TABLE `feedback` (
  `feedbackID` int(11) NOT NULL AUTO_INCREMENT,
  `bookingID` int(11) DEFAULT NULL,
  `customerID` int(11) DEFAULT NULL,
  `comment` longtext DEFAULT NULL,
  `rating` tinyint(3) unsigned DEFAULT NULL,
  `createdAt` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`feedbackID`),
  UNIQUE KEY `uniq_feedback_booking` (`bookingID`),
  KEY `idx_feedback_rating` (`rating`),
  KEY `idx_feedback_customer` (`customerID`),
  CONSTRAINT `fk_feedback_booking` FOREIGN KEY (`bookingID`) REFERENCES `booking` (`bookingID`) ON DELETE CASCADE,
  CONSTRAINT `fk_feedback_customer` FOREIGN KEY (`customerID`) REFERENCES `customer` (`userID`) ON DELETE SET NULL,
  CONSTRAINT `chk_feedback_rating` CHECK (`rating` IS NULL OR `rating` BETWEEN 1 AND 5),
  CONSTRAINT `chk_feedback_booking_rating` CHECK ((`bookingID` IS NULL AND `rating` IS NULL) OR (`bookingID` IS NOT NULL AND `rating` IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Site settings, OTP rate-limit buckets, mail delivery settings
-- --------------------------------------------------------

DROP TABLE IF EXISTS `customize`;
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

DROP TABLE IF EXISTS `otp_throttle`;
CREATE TABLE `otp_throttle` (
  `bucket` varchar(190) NOT NULL,
  `hits` int(10) unsigned NOT NULL DEFAULT 0,
  `window_start` datetime NOT NULL,
  `locked_until` datetime DEFAULT NULL,
  PRIMARY KEY (`bucket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `mail_settings`;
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

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE audit_event (
  event_id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  stream enum('Customer','Staff') NOT NULL,
  actor_id int DEFAULT NULL,
  actor_role enum('Guest','Customer','Admin','Subadmin') NOT NULL,
  action varchar(48) NOT NULL,
  resource varchar(48) NOT NULL,
  resource_id int DEFAULT NULL,
  outcome enum('Success','Denied','Failed') NOT NULL,
  occurred_at timestamp NOT NULL DEFAULT current_timestamp(),
  KEY idx_audit_stream_time (stream,occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
