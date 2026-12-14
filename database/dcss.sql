-- DCSS — database schema only (no rows, no credentials).
--
-- Fresh install: the one-time installer (install.php) imports this file and
-- seed.sql for you. Manually:
--   mysql -u root -p -e "CREATE DATABASE dcss CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
--   mysql -u root -p dcss < database/dcss.sql
--   mysql -u root -p dcss < database/seed.sql
--
-- All upgrades released up to 2026-12-14 are already included; the files in
-- database/upgrades/ are only for databases created before those changes.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Table structure for `admin`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `admin`;
CREATE TABLE `admin` (
  `adminID` int(255) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) DEFAULT NULL,
  `pass` varchar(255) DEFAULT NULL,
  `passkey` varchar(255) DEFAULT NULL,
  `otp` varchar(255) DEFAULT NULL,
  `otp_expires_at` datetime DEFAULT NULL,
  `otp_attempts` int(11) NOT NULL DEFAULT 0,
  `otp_purpose` varchar(16) DEFAULT NULL,
  `fname` varchar(255) DEFAULT NULL,
  `lname` varchar(255) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`adminID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for `customer`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `customer`;
CREATE TABLE `customer` (
  `customerID` int(255) NOT NULL AUTO_INCREMENT,
  `fname` varchar(255) DEFAULT NULL,
  `lname` varchar(255) DEFAULT NULL,
  `pass` varchar(255) DEFAULT NULL,
  `otp` varchar(255) DEFAULT NULL,
  `otp_expires_at` datetime DEFAULT NULL,
  `otp_attempts` int(11) NOT NULL DEFAULT 0,
  `otp_purpose` varchar(16) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`customerID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for `car`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `car`;
CREATE TABLE `car` (
  `carID` int(255) NOT NULL AUTO_INCREMENT,
  `plate_number` varchar(100) DEFAULT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `mac_year` varchar(100) DEFAULT NULL,
  `colour` varchar(100) DEFAULT NULL,
  `mileage` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `customerID` int(255) DEFAULT NULL,
  PRIMARY KEY (`carID`),
  KEY `fk_customerID` (`customerID`),
  CONSTRAINT `fk_customerID` FOREIGN KEY (`customerID`) REFERENCES `customer` (`customerID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for `services`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `services`;
CREATE TABLE `services` (
  `servicesID` int(255) NOT NULL AUTO_INCREMENT,
  `service_name` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `description` mediumtext DEFAULT NULL,
  `price_range` varchar(255) DEFAULT NULL,
  `deposit` varchar(255) DEFAULT NULL,
  `adminID` int(255) DEFAULT NULL,
  PRIMARY KEY (`servicesID`),
  KEY `adminID` (`adminID`),
  CONSTRAINT `services_ibfk_1` FOREIGN KEY (`adminID`) REFERENCES `admin` (`adminID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for `booking`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `booking`;
CREATE TABLE `booking` (
  `bookingID` int(255) NOT NULL AUTO_INCREMENT,
  `carID` int(255) DEFAULT NULL,
  `servicesID` int(255) DEFAULT NULL,
  `bill_num` varchar(255) DEFAULT NULL,
  `pay_amount` varchar(255) DEFAULT NULL,
  `booking_date` varchar(255) DEFAULT NULL,
  `booking_time` varchar(255) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `notes` longtext DEFAULT NULL,
  `customerID` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`bookingID`),
  UNIQUE KEY `uniq_booking_slot` (`booking_date`,`booking_time`),
  UNIQUE KEY `uniq_booking_bill` (`bill_num`),
  KEY `carID` (`carID`),
  KEY `servicesID` (`servicesID`),
  KEY `customerID` (`customerID`),
  KEY `idx_booking_status` (`status`),
  CONSTRAINT `booking_ibfk_1` FOREIGN KEY (`carID`) REFERENCES `car` (`carID`),
  CONSTRAINT `booking_ibfk_2` FOREIGN KEY (`servicesID`) REFERENCES `services` (`servicesID`),
  CONSTRAINT `booking_ibfk_3` FOREIGN KEY (`customerID`) REFERENCES `customer` (`customerID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for `customize`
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

-- --------------------------------------------------------
-- Table structure for `feedback`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `feedback`;
CREATE TABLE `feedback` (
  `feedbackID` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `comment` longtext DEFAULT NULL,
  `comment_date` date DEFAULT NULL,
  `comment_time` time DEFAULT NULL,
  PRIMARY KEY (`feedbackID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for `otp_throttle`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `otp_throttle`;
CREATE TABLE `otp_throttle` (
  `bucket` varchar(190) NOT NULL,
  `hits` int(10) unsigned NOT NULL DEFAULT 0,
  `window_start` datetime NOT NULL,
  `locked_until` datetime DEFAULT NULL,
  PRIMARY KEY (`bucket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for `mail_settings`
-- --------------------------------------------------------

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
