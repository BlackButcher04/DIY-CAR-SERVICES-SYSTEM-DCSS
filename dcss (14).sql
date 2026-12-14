-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 10, 2024 at 09:59 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `dcss`
--

-- Seeds below are sanitised for a fresh install:
--   * demo passwords are bcrypt hashes, not plaintext;
--   * admin.passkey and admin.otp are cleared (unused columns);
--   * toyyibPay credentials are empty — enter them in Admin settings.
-- Apply database/upgrades/*.sql after a fresh import.

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `adminID` int(255) NOT NULL,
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
  `phone` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`adminID`, `email`, `pass`, `passkey`, `otp`, `fname`, `lname`, `status`, `phone`) VALUES
(1, 'admin1234@gmail.com', '$2y$10$8w39bR6e3zCMcF.eBDpfbehH3mIfQDtE.tp5us2m6Uw5gLpFH2QCy', NULL, NULL, 'Muhammad', 'Faris Hakimi', 'Admin', '01345678990');

-- --------------------------------------------------------

--
-- Table structure for table `booking`
--

CREATE TABLE `booking` (
  `bookingID` int(255) NOT NULL,
  `carID` int(255) DEFAULT NULL,
  `servicesID` int(255) DEFAULT NULL,
  `bill_num` varchar(255) DEFAULT NULL,
  `pay_amount` varchar(255) DEFAULT NULL,
  `booking_date` varchar(255) DEFAULT NULL,
  `booking_time` varchar(255) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `notes` longtext DEFAULT NULL,
  `customerID` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking`
--

INSERT INTO `booking` (`bookingID`, `carID`, `servicesID`, `bill_num`, `pay_amount`, `booking_date`, `booking_time`, `status`, `notes`, `customerID`) VALUES
(21, 9, 29, 'hhgtk1l9', '150', '2024-10-30', '10.00 a.m. - 11.00 a.m.', 'Available for Pickup', NULL, 8),
(25, 11, 15, 'ewal5g0y', '300', '2024-10-31', '10.00 a.m. - 11.00 a.m.', 'Available for Pickup', NULL, 7),
(26, 12, 15, 'f78xzmyf', '300', '2024-12-10', '2.00 p.m. - 3.00 p.m.', 'Book Unsuccessful (Unpaid)', NULL, 9),
(27, 12, 15, 'qcehuc2z', '300', '2024-12-24', '10.00 a.m. - 11.00 a.m.', 'Available for Pickup', NULL, 9),
(29, 10, 29, 'isl0ool9', '150', '2024-11-19', '10.00 a.m. - 11.00 a.m.', 'Available for Pickup', NULL, 8),
(30, 7, 15, 'f2l18rfa', '300', '2024-10-27', '9.00 a.m. - 10.00 a.m.', 'Available for Pickup', NULL, 8),
(31, 7, 20, '3h39m9qk', '780', '2024-10-29', '10.00 a.m. - 11.00 a.m.', 'Available for Pickup', NULL, 8),
(32, 9, 15, '7ubsle7q', '300', '2024-10-28', '11.00 a.m. - 12.00 p.m.', 'Available for Pickup', NULL, 8),
(33, 10, 28, 'ja4vhqs8', '500', '2024-11-12', '9.00 a.m. - 10.00 a.m.', 'Available for Pickup', NULL, 8),
(34, 13, 15, 'geis4td0', '300', '2024-11-05', '10.00 a.m. - 11.00 a.m.', 'In Progress Service', NULL, 8);

-- --------------------------------------------------------

--
-- Table structure for table `car`
--

CREATE TABLE `car` (
  `carID` int(255) NOT NULL,
  `plate_number` varchar(100) DEFAULT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `mac_year` varchar(100) DEFAULT NULL,
  `colour` varchar(100) DEFAULT NULL,
  `mileage` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `customerID` int(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `car`
--

INSERT INTO `car` (`carID`, `plate_number`, `brand`, `model`, `mac_year`, `colour`, `mileage`, `image`, `customerID`) VALUES
(3, 'ABC 7897', 'Perodua', 'Viva', '2006', 'White', '60,001 - 80,000', '../images/viva.jpg', 1),
(4, 'PBY1586', 'Toyota', 'AE92', '1986', 'Red', '80,001 - 100,000', '../images/ae92.jpg', 1),
(5, 'KEM 8923', 'Mazda', 'CX-5', '2023', 'Sliver', '20,001 - 40,000', '../images/ae92.jpg', 7),
(7, 'JMR 8368', 'Toyota', 'Altis', '2011', 'Grey', '60,001 - 80,000', '../images/6715e51957ac3.jpg', 8),
(8, 'JMR 8368', 'Toyota', 'Altis', '2011', 'Sliver', '100,001 - 120,000', '../images/6716508c9c59e.jpg', 7),
(9, 'KFF 35', 'Nissan', 'GTR R35', '2021', 'Metalic White', '80,001 - 100,000', '../images/671796cdc1a85.jpg', 8),
(10, 'JJJ6888', 'Perodua', 'kancil', '1980', 'Sliver', '160,001 - 180,000', '../images/671879e0b6d4d.jpg', 8),
(11, 'PMX 123', 'Toyota', 'Vios', '2024', 'Metalic White', '20,001 - 40,000', '../images/6718b7ddbc48e.jpg', 7),
(12, 'DJJ 1234', 'Audi', 'R8', '2021', 'White', '100,001 - 120,000', '../images/6718ba413744d.jpg', 9),
(13, 'KFF 178', 'Toyota', 'Camry', '2023', 'Metalic White', '80,001 - 100,000', '../images/671c705f778ed.jpg', 8);

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `customerID` int(255) NOT NULL,
  `fname` varchar(255) DEFAULT NULL,
  `lname` varchar(255) DEFAULT NULL,
  `pass` varchar(255) DEFAULT NULL,
  `otp` varchar(255) DEFAULT NULL,
  `otp_expires_at` datetime DEFAULT NULL,
  `otp_attempts` int(11) NOT NULL DEFAULT 0,
  `otp_purpose` varchar(16) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`customerID`, `fname`, `lname`, `pass`, `otp`, `phone`, `email`, `address`) VALUES
(1, 'Tan', 'Jun Beh', '$2y$12$eUbYlTwfB72QccXFsT6CwOQuCYSYONo9C3LeloGWyKniv77Je85De', NULL, '01123080723', 'user123@gmail.com', NULL),
(7, 'Muhammad Ismail', 'bin Ali Ghazali', '$2y$10$bRA/EdCbIyFippXY8dcKF.lAjkLfGiFAS7oJYxn5/XfKGCVN3c.yO', NULL, '011123456', 'ismail123@gmail.com', NULL),
(8, 'Jun Hwa', 'Lim', '$2y$10$pHsawrowX7axkO3ySgdvqONVQLCVaaHaFsY1G3xNF8Gtf0EQEGGjW', '', '01123080722', 'ljhwa2004@gmail.com', NULL),
(9, 'LIM', 'JUN YIK', '$2y$10$zOB/tnl3E2dP2ysh6rkBZO9g58ym/zGCN/n2wKCnPe0cZbJ6ePqP.', NULL, '0175698967', 'junyik0822@gmail.com', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `customize`
--

CREATE TABLE `customize` (
  `customizeID` int(11) NOT NULL,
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
  `category_code` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customize`
--

INSERT INTO `customize` (`customizeID`, `webtitle`, `logo`, `banner`, `ads_banner1`, `ads_banner2`, `ads_banner3`, `colour`, `description`, `car_limit`, `off_days`, `available_times`, `garage_location`, `garage_email`, `garage_phone`, `longitude`, `latitude`, `secret_key`, `category_code`) VALUES
(1, 'Wei Car Repair and Service', '../images/Wei Car Repair & Service.png', '../images/photo_2024-10-29_18-39-54.jpg', '../images/1.png', '../images/2.png', '../images/3.png', 'deep-purple', 'Wei Car Repair and Service is a professional auto workshop that offers a range of specialized services to keep vehicles running smoothly. Their key services include engine oil and gearbox oil changes to ensure proper lubrication and performance, brake replacements to maintain safe stopping power, suspension replacements for improved ride comfort and handling, and comprehensive engine repairs to address more complex mechanical issues. With a focus on quality and expertise, Wei Car Repair and Service ensures that vehicles are well-maintained and repaired to the highest standards.                                ', '1', '', '9.00 a.m. - 10.00 a.m.,10.00 a.m. - 11.00 a.m.,11.00 a.m. - 12.00 p.m.,2.00 p.m. - 3.00 p.m.,3.00 p.m. - 4.00 p.m.,4.00 p.m. - 5.00 p.m.', 'No. 19-A, Batu 6 1/4, 06650, Simpang Empat, Kedah, 06650 Simpang Empat', 'weicar88@gmail.com', '04 764 7899', 100.365463, 6.068213, '', '');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `feedbackID` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `comment` longtext DEFAULT NULL,
  `comment_date` date DEFAULT NULL,
  `comment_time` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`feedbackID`, `name`, `email`, `subject`, `comment`, `comment_date`, `comment_time`) VALUES
(7, 'LIM JUN HWA', 'ljhwa2004@gmail.com', 'Thank You', 'Now, my car is well condition.', NULL, NULL),
(8, 'LIM JUN HWA', 'ljhwa2004@gmail.com', 'Thank You', 'My Myvi now in well condition.', '2024-10-20', '03:53:42'),
(9, 'LIM JUN HWA', 'ljhwa2004@gmail.com', 'Thank You', 'I can\\\'t shift my Isuzu Dmax\\\'s gear.', '2024-10-20', '10:00:27'),
(10, 'Beh', 'haozhebeh11468@gmail.com', 'Thank You', 'qwertt', '2024-11-21', '08:29:54');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `servicesID` int(255) NOT NULL,
  `service_name` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `description` mediumtext DEFAULT NULL,
  `price_range` varchar(255) DEFAULT NULL,
  `deposit` varchar(255) DEFAULT NULL,
  `adminID` int(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`servicesID`, `service_name`, `image`, `description`, `price_range`, `deposit`, `adminID`) VALUES
(15, 'Basic Maintenance', '../images/oil_change.jpg', 'Checking or replacing parts like spark plugs, wires, fluids, and serpentine belts. Scheduling maintenance services through your dealer may be best. ', '400-500', '300', 1),
(20, 'Brake Inspection ', '../images/brake.jpg', 'A brake service, also known as brake repair, involves inspecting, repairing, or replacing components of the braking system, such as brake pads, rotors, calipers, and brake fluid.', '800-1200', '780', 1),
(21, 'Suspension Inspection', '../images/suspension.jpg', 'Inspect your front suspension by looking at the strut mounts or shock towers under your car\'s hood. Or, measure the distance from the top of the tire and the bottom of the fender well. To inspect your rear suspension, check the bushing, nuts, and bolts for damage.', '800-1200', '780', 1),
(28, 'Transmission Inspection', '../images/671324631c257.jpg', 'We will inspect and test the transmission fluid level and quality. We will look for any fluid leaks or damage to the housing, pan gasket or other components. This external inspection will generally reveal a lot and help us determine the next steps.', '800-1200', '500', 1),
(29, 'Ignition Coil Plug Change', '../images/6717525347485.jpg', 'If an ignition coil is not working properly, your engine will likely misfire. A misfiring engine results in a jerking or sputtering feel when you are moving at normal speeds. When you stop, a misfire from a bad ignition coil may cause your vehicle to run roughly, vibrate or shake.', '200-300', '150', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`adminID`);

--
-- Indexes for table `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`bookingID`),
  ADD UNIQUE KEY `uniq_booking_slot` (`booking_date`,`booking_time`),
  ADD UNIQUE KEY `uniq_booking_bill` (`bill_num`),
  ADD KEY `carID` (`carID`),
  ADD KEY `servicesID` (`servicesID`),
  ADD KEY `customerID` (`customerID`),
  ADD KEY `idx_booking_status` (`status`);

--
-- Indexes for table `car`
--
ALTER TABLE `car`
  ADD PRIMARY KEY (`carID`),
  ADD KEY `fk_customerID` (`customerID`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`customerID`);

--
-- Indexes for table `customize`
--
ALTER TABLE `customize`
  ADD PRIMARY KEY (`customizeID`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedbackID`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`servicesID`),
  ADD KEY `adminID` (`adminID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `adminID` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `booking`
--
ALTER TABLE `booking`
  MODIFY `bookingID` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `car`
--
ALTER TABLE `car`
  MODIFY `carID` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `customerID` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `customize`
--
ALTER TABLE `customize`
  MODIFY `customizeID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `feedbackID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `servicesID` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `booking`
--
ALTER TABLE `booking`
  ADD CONSTRAINT `booking_ibfk_1` FOREIGN KEY (`carID`) REFERENCES `car` (`carID`),
  ADD CONSTRAINT `booking_ibfk_2` FOREIGN KEY (`servicesID`) REFERENCES `services` (`servicesID`),
  ADD CONSTRAINT `booking_ibfk_3` FOREIGN KEY (`customerID`) REFERENCES `customer` (`customerID`);

--
-- Constraints for table `car`
--
ALTER TABLE `car`
  ADD CONSTRAINT `fk_customerID` FOREIGN KEY (`customerID`) REFERENCES `customer` (`customerID`);

--
-- Constraints for table `services`
--
ALTER TABLE `services`
  ADD CONSTRAINT `services_ibfk_1` FOREIGN KEY (`adminID`) REFERENCES `admin` (`adminID`);

-- --------------------------------------------------------

--
-- Table structure for table `otp_throttle`
--

DROP TABLE IF EXISTS `otp_throttle`;
CREATE TABLE IF NOT EXISTS `otp_throttle` (
  `bucket` varchar(190) NOT NULL,
  `hits` int(10) unsigned NOT NULL DEFAULT 0,
  `window_start` datetime NOT NULL,
  `locked_until` datetime DEFAULT NULL,
  PRIMARY KEY (`bucket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `mail_settings`
-- One row; empty table means "use DCSS_SMTP_* environment, else log the code".
--

DROP TABLE IF EXISTS `mail_settings`;
CREATE TABLE IF NOT EXISTS `mail_settings` (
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

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
