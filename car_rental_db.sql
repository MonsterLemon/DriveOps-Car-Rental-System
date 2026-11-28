-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 28, 2026 at 08:48 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `car_rental_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `CustID` int(11) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Address` varchar(255) NOT NULL,
  `Driving_Licence` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`CustID`, `Name`, `Address`, `Driving_Licence`) VALUES
(1, 'Sarah Jenkins', '12 Dhanmondi, Dhaka', 'DL-982341'),
(2, 'David Chen', '45 Gulshan Ave, Dhaka', 'DL-774120'),
(3, 'Marcus Vance', '88 Uttara Sector 7, Dhaka', 'DL-663219'),
(4, 'Olivia Martinez', '23 Banani, Dhaka', 'DL-551908'),
(5, 'az', 'dhaka', 'dh420'),
(6, 'TAJ', 'ANANDANAGAR', 'DHAKA-METRO-L');

-- --------------------------------------------------------

--
-- Table structure for table `customer_contactno`
--

CREATE TABLE `customer_contactno` (
  `ContactNo` varchar(20) NOT NULL,
  `CustID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_contactno`
--

INSERT INTO `customer_contactno` (`ContactNo`, `CustID`) VALUES
('01700000000', 5),
('01711000001', 1),
('01711000002', 2),
('01711000003', 3),
('01711000004', 4),
('01712345678', 6);

-- --------------------------------------------------------

--
-- Table structure for table `employee`
--

CREATE TABLE `employee` (
  `EmpID` int(11) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Address` varchar(255) NOT NULL,
  `Salary` decimal(10,2) NOT NULL,
  `JoinedDate` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee`
--

INSERT INTO `employee` (`EmpID`, `Name`, `Address`, `Salary`, `JoinedDate`) VALUES
(501, 'Alex Carter', 'Mirpur 10, Dhaka', 35000.00, '2025-01-15'),
(502, 'Nadia Rahman', 'Mohammadpur, Dhaka', 32000.00, '2025-03-10');

-- --------------------------------------------------------

--
-- Table structure for table `employee_contactno`
--

CREATE TABLE `employee_contactno` (
  `ContactNo` varchar(20) NOT NULL,
  `EmpID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_contactno`
--

INSERT INTO `employee_contactno` (`ContactNo`, `EmpID`) VALUES
('01811223344', 501),
('01911223344', 502);

-- --------------------------------------------------------

--
-- Table structure for table `rent`
--

CREATE TABLE `rent` (
  `RentID` int(11) NOT NULL,
  `DownPay` decimal(10,2) NOT NULL,
  `PayMethod` varchar(50) NOT NULL,
  `Refund` decimal(10,2) DEFAULT 0.00,
  `Damage_Compensation` decimal(10,2) DEFAULT 0.00,
  `ReserveID` int(11) NOT NULL,
  `EmpID` int(11) NOT NULL,
  `VehicleID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rent`
--

INSERT INTO `rent` (`RentID`, `DownPay`, `PayMethod`, `Refund`, `Damage_Compensation`, `ReserveID`, `EmpID`, `VehicleID`) VALUES
(9039, 330.00, 'Bank Transfer', 0.00, 0.00, 1095, 502, 104),
(9040, 250.00, 'Cash', 0.00, 0.00, 1094, 502, 103),
(9041, 185.00, 'bKash', 0.00, 0.00, 1093, 501, 102),
(9042, 340.00, 'Credit Card', 0.00, 0.00, 1092, 501, 101),
(9043, 100.00, 'Cash', 20.00, 3.00, 1092, 501, 101),
(9044, 100.00, 'Cash', 20.00, 3.00, 1092, 501, 101),
(9045, 50.00, 'Cash', 0.00, 0.00, 1096, 501, 1111),
(9046, 1.00, 'Cash', 150.00, 100.00, 1096, 501, 1111),
(9047, 805.00, 'bKash', 0.00, 0.00, 1097, 501, 102);

-- --------------------------------------------------------

--
-- Table structure for table `rent_paydate`
--

CREATE TABLE `rent_paydate` (
  `PayDate` date NOT NULL,
  `RentID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rent_paydate`
--

INSERT INTO `rent_paydate` (`PayDate`, `RentID`) VALUES
('2026-11-20', 9039),
('2026-11-25', 9042),
('2026-11-26', 9040),
('2026-11-27', 9041),
('2026-11-28', 9043),
('2026-11-28', 9044),
('2026-11-28', 9045),
('2026-11-28', 9046),
('2026-11-28', 9047);

-- --------------------------------------------------------

--
-- Table structure for table `reservation`
--

CREATE TABLE `reservation` (
  `ReserveID` int(11) NOT NULL,
  `ReserveDate` date NOT NULL,
  `PickupDate` date NOT NULL,
  `ReturnDate` date NOT NULL,
  `Pickup_Location` varchar(150) NOT NULL,
  `Cancelation_Details` varchar(255) DEFAULT NULL,
  `CustID` int(11) NOT NULL,
  `VehicleID` int(11) NOT NULL,
  `EmpID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reservation`
--

INSERT INTO `reservation` (`ReserveID`, `ReserveDate`, `PickupDate`, `ReturnDate`, `Pickup_Location`, `Cancelation_Details`, `CustID`, `VehicleID`, `EmpID`) VALUES
(1092, '2026-11-25', '2026-11-26', '2026-11-30', 'Dhaka Airport Terminal 1', NULL, 1, 101, 501),
(1093, '2026-11-27', '2026-11-28', '2026-12-01', 'Gulshan Branch', NULL, 2, 102, 501),
(1094, '2026-11-26', '2026-11-27', '2026-11-29', 'Dhanmondi Office', NULL, 3, 103, 502),
(1095, '2026-11-20', '2026-11-22', '2026-11-28', 'Uttara Hub', NULL, 4, 104, 502),
(1096, '2026-11-28', '2026-11-30', '2026-12-05', 'dhaka', NULL, 5, 1111, 501),
(1097, '2026-11-28', '2026-11-11', '2026-11-30', 'DHAKA', NULL, 6, 102, 501);

-- --------------------------------------------------------

--
-- Table structure for table `vehicle`
--

CREATE TABLE `vehicle` (
  `VehicleID` int(11) NOT NULL,
  `Model` varchar(100) NOT NULL,
  `PlateNo` varchar(50) NOT NULL,
  `Mileage` int(11) NOT NULL,
  `DailyPrice` decimal(10,2) NOT NULL,
  `VehicleCondition` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicle`
--

INSERT INTO `vehicle` (`VehicleID`, `Model`, `PlateNo`, `Mileage`, `DailyPrice`, `VehicleCondition`) VALUES
(101, '2024 Tesla Model 3', 'DHK-GA-11-2024', 12500, 110.00, 'On Road'),
(102, '2023 Ford Explorer', 'DHK-GHA-15-9988', 24000, 95.00, 'On Road'),
(103, '2024 Toyota RAV4', 'DHK-GA-21-5544', 18200, 85.00, 'On Road'),
(104, '2023 Honda Civic', 'DHK-KHA-12-3321', 31000, 55.00, 'Available'),
(105, '2024 Toyota Camry', 'DHK-GA-19-7766', 15000, 65.00, 'Available'),
(1111, '2026', '0123', 40, 99.00, 'On Road');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`CustID`);

--
-- Indexes for table `customer_contactno`
--
ALTER TABLE `customer_contactno`
  ADD PRIMARY KEY (`ContactNo`,`CustID`),
  ADD KEY `CustID` (`CustID`);

--
-- Indexes for table `employee`
--
ALTER TABLE `employee`
  ADD PRIMARY KEY (`EmpID`);

--
-- Indexes for table `employee_contactno`
--
ALTER TABLE `employee_contactno`
  ADD PRIMARY KEY (`ContactNo`,`EmpID`),
  ADD KEY `EmpID` (`EmpID`);

--
-- Indexes for table `rent`
--
ALTER TABLE `rent`
  ADD PRIMARY KEY (`RentID`),
  ADD KEY `ReserveID` (`ReserveID`),
  ADD KEY `EmpID` (`EmpID`),
  ADD KEY `VehicleID` (`VehicleID`);

--
-- Indexes for table `rent_paydate`
--
ALTER TABLE `rent_paydate`
  ADD PRIMARY KEY (`PayDate`,`RentID`),
  ADD KEY `RentID` (`RentID`);

--
-- Indexes for table `reservation`
--
ALTER TABLE `reservation`
  ADD PRIMARY KEY (`ReserveID`),
  ADD KEY `CustID` (`CustID`),
  ADD KEY `VehicleID` (`VehicleID`),
  ADD KEY `EmpID` (`EmpID`);

--
-- Indexes for table `vehicle`
--
ALTER TABLE `vehicle`
  ADD PRIMARY KEY (`VehicleID`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `customer_contactno`
--
ALTER TABLE `customer_contactno`
  ADD CONSTRAINT `customer_contactno_ibfk_1` FOREIGN KEY (`CustID`) REFERENCES `customer` (`CustID`);

--
-- Constraints for table `employee_contactno`
--
ALTER TABLE `employee_contactno`
  ADD CONSTRAINT `employee_contactno_ibfk_1` FOREIGN KEY (`EmpID`) REFERENCES `employee` (`EmpID`);

--
-- Constraints for table `rent`
--
ALTER TABLE `rent`
  ADD CONSTRAINT `rent_ibfk_1` FOREIGN KEY (`ReserveID`) REFERENCES `reservation` (`ReserveID`),
  ADD CONSTRAINT `rent_ibfk_2` FOREIGN KEY (`EmpID`) REFERENCES `employee` (`EmpID`),
  ADD CONSTRAINT `rent_ibfk_3` FOREIGN KEY (`VehicleID`) REFERENCES `vehicle` (`VehicleID`);

--
-- Constraints for table `rent_paydate`
--
ALTER TABLE `rent_paydate`
  ADD CONSTRAINT `rent_paydate_ibfk_1` FOREIGN KEY (`RentID`) REFERENCES `rent` (`RentID`);

--
-- Constraints for table `reservation`
--
ALTER TABLE `reservation`
  ADD CONSTRAINT `reservation_ibfk_1` FOREIGN KEY (`CustID`) REFERENCES `customer` (`CustID`),
  ADD CONSTRAINT `reservation_ibfk_2` FOREIGN KEY (`VehicleID`) REFERENCES `vehicle` (`VehicleID`),
  ADD CONSTRAINT `reservation_ibfk_3` FOREIGN KEY (`EmpID`) REFERENCES `employee` (`EmpID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
