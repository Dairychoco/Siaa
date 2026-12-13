-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 13, 2026 at 11:03 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `dbtrading`
--

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `sku` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `sku`, `name`, `category`, `price`, `stock`, `created_at`) VALUES
(101, 'RF-COR-01', 'Corrugated Steel Sheet 0.5mm', 'Roofing', 450.00, 120, '2026-10-26 15:28:23'),
(102, 'GL-TMP-08', 'Tempered Glass Panel 8mm', 'Glass', 1250.00, 45, '2026-10-26 15:28:23'),
(103, 'AL-SEC-03', 'Aluminum Hollow Section 2x1', 'Aluminum', 380.00, 200, '2026-10-26 15:28:23'),
(104, 'RF-RIB-02', 'Rib-Type Metal Roofing', 'Roofing', 520.00, 85, '2026-10-26 15:28:23');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_admininfo`
--

CREATE TABLE `tbl_admininfo` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `access` varchar(50) DEFAULT NULL,
  `date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_historyinfo`
--

CREATE TABLE `tbl_historyinfo` (
  `id` int(11) NOT NULL,
  `transacID` varchar(100) NOT NULL,
  `transacName` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `transacOrder` varchar(255) NOT NULL,
  `transacDate` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_inventoryinfo`
--

CREATE TABLE `tbl_inventoryinfo` (
  `id` int(11) NOT NULL,
  `itemNumber` varchar(100) NOT NULL,
  `itemName` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `itemDesc` text DEFAULT NULL,
  `itemCateg` varchar(100) DEFAULT NULL,
  `itemQuant` int(11) DEFAULT 0,
  `itemStats` varchar(50) DEFAULT NULL,
  `itemPrice` decimal(10,2) NOT NULL DEFAULT 0.00,
  `itemUnit` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_inventoryinfo`
--

INSERT INTO `tbl_inventoryinfo` (`id`, `itemNumber`, `itemName`, `email`, `itemDesc`, `itemCateg`, `itemQuant`, `itemStats`, `itemPrice`, `itemUnit`) VALUES
(2, '2', 'basag basag na salamin', NULL, NULL, 'Glass', 89, 'In Stock', 0.00, NULL),
(3, '3', 'YERO', NULL, NULL, 'Roofing', 9500, 'In Stock', 0.00, NULL),
(4, 'RF-RIB-040', 'Rib-Type Long Span 0.40mm', NULL, 'Per linear meter. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 340.00, 'per lm'),
(5, 'RF-RIB-050', 'Rib-Type Long Span 0.50mm', NULL, 'Per linear meter. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 425.00, 'per lm'),
(6, 'RF-RIB-060', 'Rib-Type Long Span 0.60mm', NULL, 'Per linear meter. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 500.00, 'per lm'),
(7, 'RF-TIL-040', 'Tile-Span 0.40mm', NULL, 'Per linear meter. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 405.00, 'per lm'),
(8, 'RF-TIL-050', 'Tile-Span 0.50mm', NULL, 'Per linear meter. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 470.00, 'per lm'),
(9, 'RF-BND-08-040', 'Bended Flashing 8\" - 0.40mm', NULL, 'Bended sheet, 8-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 200.00, 'per lm'),
(10, 'RF-BND-08-050', 'Bended Flashing 8\" - 0.50mm', NULL, 'Bended sheet, 8-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 250.00, 'per lm'),
(11, 'RF-BND-08-060', 'Bended Flashing 8\" - 0.60mm', NULL, 'Bended sheet, 8-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 300.00, 'per lm'),
(12, 'RF-BND-12-040', 'Bended Flashing 12\" - 0.40mm', NULL, 'Bended sheet, 12-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 250.00, 'per lm'),
(13, 'RF-BND-12-050', 'Bended Flashing 12\" - 0.50mm', NULL, 'Bended sheet, 12-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 300.00, 'per lm'),
(14, 'RF-BND-12-060', 'Bended Flashing 12\" - 0.60mm', NULL, 'Bended sheet, 12-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 400.00, 'per lm'),
(15, 'RF-BND-16-040', 'Bended Flashing 16\" - 0.40mm', NULL, 'Bended sheet, 16-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 350.00, 'per lm'),
(16, 'RF-BND-16-050', 'Bended Flashing 16\" - 0.50mm', NULL, 'Bended sheet, 16-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 400.00, 'per lm'),
(17, 'RF-BND-16-060', 'Bended Flashing 16\" - 0.60mm', NULL, 'Bended sheet, 16-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 500.00, 'per lm'),
(18, 'RF-BND-18-040', 'Bended Flashing 18\" - 0.40mm', NULL, 'Bended sheet, 18-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 425.00, 'per lm'),
(19, 'RF-BND-18-050', 'Bended Flashing 18\" - 0.50mm', NULL, 'Bended sheet, 18-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 500.00, 'per lm'),
(20, 'RF-BND-18-060', 'Bended Flashing 18\" - 0.60mm', NULL, 'Bended sheet, 18-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 600.00, 'per lm'),
(21, 'RF-BND-24-040', 'Bended Flashing 24\" - 0.40mm', NULL, 'Bended sheet, 24-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 450.00, 'per lm'),
(22, 'RF-BND-24-050', 'Bended Flashing 24\" - 0.50mm', NULL, 'Bended sheet, 24-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 600.00, 'per lm'),
(23, 'RF-BND-24-060', 'Bended Flashing 24\" - 0.60mm', NULL, 'Bended sheet, 24-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 750.00, 'per lm'),
(24, 'RF-BND-36-040', 'Bended Flashing 36\" - 0.40mm', NULL, 'Bended sheet, 36-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 900.00, 'per lm'),
(25, 'RF-BND-36-050', 'Bended Flashing 36\" - 0.50mm', NULL, 'Bended sheet, 36-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 1200.00, 'per lm'),
(26, 'RF-BND-36-060', 'Bended Flashing 36\" - 0.60mm', NULL, 'Bended sheet, 36-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.', 'Roofing', 50, 'In Stock', 1500.00, 'per lm'),
(27, 'RF-COR-3M', 'Corrugated Sheet 0.95mm - 3 meters', NULL, '0.95mm thick, 3 meter length.', 'Roofing', 50, 'In Stock', 1500.00, 'per sheet'),
(28, 'RF-COR-6M', 'Corrugated Sheet 0.95mm - 6 meters', NULL, '0.95mm thick, 6 meter length.', 'Roofing', 50, 'In Stock', 3000.00, 'per sheet'),
(29, 'RF-TEK-35', 'Tekscrew 12 x 35', NULL, 'Roofing screw.', 'Roofing', 50, 'In Stock', 2.00, 'per pc'),
(30, 'RF-TEK-55', 'Tekscrew 12 x 55', NULL, 'Roofing screw.', 'Roofing', 50, 'In Stock', 3.00, 'per pc'),
(31, 'RF-RIV', 'Blind Rivets', NULL, 'Blind rivets.', 'Roofing', 50, 'In Stock', 350.00, NULL),
(32, 'RF-SEA', 'Sealant', NULL, 'R88 sealant.', 'Roofing', 50, 'In Stock', 180.00, 'per pc'),
(33, 'RF-INS-05', 'P.E. Foam Insulation 5mm', NULL, 'Insulation roll.', 'Roofing', 50, 'In Stock', 1800.00, 'per roll'),
(34, 'RF-INS-10S', 'P.E. Foam Insulation 10mm Single', NULL, 'Insulation roll, single foil.', 'Roofing', 50, 'In Stock', 2800.00, 'per roll'),
(35, 'RF-INS-10D', 'P.E. Foam Insulation 10mm Double', NULL, 'Insulation roll, double foil.', 'Roofing', 50, 'In Stock', 3500.00, 'per roll'),
(36, 'RF-WPC-09', 'WPC Panel 9mm', NULL, 'WPC panel, 9mm thick.', 'Roofing', 50, 'In Stock', 350.00, 'per pc'),
(37, 'RF-WPC-14', 'WPC Panel 14mm', NULL, 'WPC panel, 14mm thick.', 'Roofing', 50, 'In Stock', 480.00, 'per pc'),
(38, 'RF-WPC-24', 'WPC Panel 24mm', NULL, 'WPC panel, 24mm thick.', 'Roofing', 50, 'In Stock', 550.00, 'per pc'),
(39, 'RF-WPC-27', 'WPC Panel 27mm', NULL, 'WPC panel, 27mm thick.', 'Roofing', 50, 'In Stock', 650.00, 'per pc'),
(40, 'RF-PVC-10', 'PVC Ceiling 10\" x 10ft', NULL, 'PVC ceiling board.', 'Roofing', 50, 'In Stock', 250.00, 'per pc'),
(41, 'RF-PVC-08', 'PVC Ceiling 8\" x 10ft', NULL, 'PVC ceiling board.', 'Roofing', 50, 'In Stock', 200.00, 'per pc'),
(42, 'GL-TWN-4X8', 'Twin Wall Polycarbonate 6mm - 4ft x 8ft', NULL, '6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.', 'Glass', 50, 'In Stock', 1500.00, 'per sheet'),
(43, 'GL-TWN-4X10', 'Twin Wall Polycarbonate 6mm - 4ft x 10ft', NULL, '6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.', 'Glass', 45, 'In Stock', 1800.00, 'per sheet'),
(44, 'GL-TWN-4X12', 'Twin Wall Polycarbonate 6mm - 4ft x 12ft', NULL, '6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.', 'Glass', 50, 'In Stock', 2250.00, 'per sheet'),
(45, 'GL-TWN-4X16', 'Twin Wall Polycarbonate 6mm - 4ft x 16ft', NULL, '6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.', 'Glass', 50, 'In Stock', 3000.00, 'per sheet'),
(46, 'GL-TWN-4X19', 'Twin Wall Polycarbonate 6mm - 4ft x 19ft', NULL, '6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.', 'Glass', 50, 'In Stock', 3562.00, 'per sheet'),
(47, 'GL-TWN-4X20', 'Twin Wall Polycarbonate 6mm - 4ft x 20ft', NULL, '6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.', 'Glass', 50, 'In Stock', 3750.00, 'per sheet'),
(48, 'GL-TWN-7X16', 'Twin Wall Polycarbonate 6mm - 7ft x 16ft', NULL, '6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.', 'Glass', 50, 'In Stock', 5800.00, 'per sheet'),
(49, 'GL-TWN-7X19', 'Twin Wall Polycarbonate 6mm - 7ft x 19ft', NULL, '6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.', 'Glass', 50, 'In Stock', 6888.00, 'per sheet'),
(50, 'GL-TWN-7X1968', 'Twin Wall Polycarbonate 6mm - 7ft x 19.68ft', NULL, '6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.', 'Glass', 50, 'In Stock', 7000.00, 'per sheet'),
(51, 'GL-SOL-15', 'Solid Polycarbonate Sheet 1.5mm', NULL, '4ft width. Colors: Bronze, Clear, Gray.', 'Glass', 50, 'In Stock', 390.00, 'per ft'),
(52, 'GL-SOL-20', 'Solid Polycarbonate Sheet 2mm', NULL, '4ft width. Colors: Bronze, Clear, Gray.', 'Glass', 50, 'In Stock', 550.00, 'per ft'),
(53, 'GL-SOL-30', 'Solid Polycarbonate Sheet 3mm', NULL, '4ft width. Colors: Bronze, Clear, Gray.', 'Glass', 50, 'In Stock', 750.00, 'per ft'),
(54, 'GL-SOL-45', 'Solid Polycarbonate Sheet 4.5mm', NULL, '4ft width. Colors: Bronze, Clear, Gray.', 'Glass', 50, 'In Stock', 1100.00, 'per ft'),
(55, 'GL-SOL-EMB', 'Solid Polycarbonate Sheet - Embossed', NULL, '4ft width. Colors: Bronze, Clear, Gray.', 'Glass', 50, 'In Stock', 1100.00, 'per meter'),
(56, 'GL-MIN-120', 'Mini Corrugated Polycarbonate 1.20mm', NULL, 'Colors: Bronze, Clear.', 'Glass', 45, 'In Stock', 1100.00, 'per meter'),
(57, 'GL-HPR-19', 'H-Profile 19ft', NULL, 'Connector for polycarbonate sheets.', 'Glass', 48, 'In Stock', 700.00, 'per pc'),
(58, 'GL-UCP-12', 'Polycarbonate U Clip 12ft', NULL, 'Edge cap for polycarbonate sheets.', 'Glass', 50, 'In Stock', 350.00, 'per pc'),
(59, 'AL-FLT-15', 'Aluminum Flat Bar 1 1/2\"', NULL, 'Aluminum flat bar.', 'Aluminum', 110, 'In Stock', 800.00, 'per pc'),
(60, 'AL-UCP-12', 'Aluminum U Clip 12ft', NULL, 'Aluminum U clip.', 'Aluminum', 50, 'In Stock', 250.00, 'per pc'),
(61, 'ST-304-4X8-040', 'Stainless 304 - 4ft x 8ft sheet - 0.40mm', NULL, 'Stainless steel 304, 0.40mm.', 'Stainless', 50, 'In Stock', 3000.00, 'per sheet'),
(62, 'ST-304-4X8-050', 'Stainless 304 - 4ft x 8ft sheet - 0.50mm', NULL, 'Stainless steel 304, 0.50mm.', 'Stainless', 50, 'In Stock', 3500.00, 'per sheet'),
(63, 'ST-304-24-040', 'Stainless 304 - 24-inch width - 0.40mm', NULL, 'Stainless steel 304, 0.40mm.', 'Stainless', 50, 'In Stock', 1500.00, NULL),
(64, 'ST-304-24-050', 'Stainless 304 - 24-inch width - 0.50mm', NULL, 'Stainless steel 304, 0.50mm.', 'Stainless', 50, 'In Stock', 1750.00, NULL),
(65, 'ST-304-18-040', 'Stainless 304 - 18-inch width - 0.40mm', NULL, 'Stainless steel 304, 0.40mm.', 'Stainless', 50, 'In Stock', 1200.00, NULL),
(66, 'ST-304-18-050', 'Stainless 304 - 18-inch width - 0.50mm', NULL, 'Stainless steel 304, 0.50mm.', 'Stainless', 50, 'In Stock', 1650.00, NULL),
(67, 'ST-202-4X8-040', 'Stainless 202 - 4ft x 8ft sheet - 0.40mm', NULL, 'Stainless steel 202, 0.40mm.', 'Stainless', 50, 'In Stock', 2500.00, 'per sheet'),
(68, 'ST-202-24-040', 'Stainless 202 - 24-inch width - 0.40mm', NULL, 'Stainless steel 202, 0.40mm.', 'Stainless', 50, 'In Stock', 1250.00, NULL),
(69, 'ST-202-18-040', 'Stainless 202 - 18-inch width - 0.40mm', NULL, 'Stainless steel 202, 0.40mm.', 'Stainless', 50, 'In Stock', 1000.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_orderinfo`
--

CREATE TABLE `tbl_orderinfo` (
  `id` int(11) NOT NULL,
  `orderID` varchar(100) NOT NULL,
  `orderName` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `orderDetails` text DEFAULT NULL,
  `date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_orderinfo`
--

INSERT INTO `tbl_orderinfo` (`id`, `orderID`, `orderName`, `email`, `orderDetails`, `date`) VALUES
(1, 'ORD-0001', 'kit', 'ayoko@gmail.com', 'gusto ko yero, salamin', '2026-11-05 00:00:00'),
(2, 'ORD-0002', 'kit ulit haha', 'you@gmail.com', '50 x BAKAL AKO (SKU 1)', '2026-11-05 00:00:00'),
(3, 'ORD-0003', 'stipen', 'raul@gmail.com', '10 x basag basag na salamin (SKU 2)\n500 x YERO (SKU 3)', '2026-11-05 00:00:00'),
(4, 'ORD-0004', 'melchor', 'melchor@gmail.com', '5 x Twin Wall Polycarbonate 6mm - 4ft x 10ft (SKU GL-TWN-4X10)\n5 x Mini Corrugated Polycarbonate 1.20mm (SKU GL-MIN-120)', '2026-11-05 00:00:00'),
(5, 'ORD-0005', 'stephen', 'stephen@gmail.com', '1 x Bended Flashing 18\" - 0.60mm (SKU RF-BND-18-060)', '2026-11-06 00:00:00'),
(6, 'ORD-0006', 'kit', 'stephen@gmail.com', '49 x Bended Flashing 18\" - 0.60mm (SKU RF-BND-18-060)', '2026-11-06 00:00:00'),
(7, 'ORD-0007', 'nelchor', 'stephen@gmail.com', '50 x Aluminum Flat Bar 1 1/2\" (SKU AL-FLT-15)', '2026-11-06 00:00:00'),
(8, 'ORD-0008', 'kit', 'normaluser@gmail.com', '2 x H-Profile 19ft (SKU GL-HPR-19)', '2026-11-09 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_staffinfo`
--

CREATE TABLE `tbl_staffinfo` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `access` varchar(50) DEFAULT NULL,
  `date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_transacinfo`
--

CREATE TABLE `tbl_transacinfo` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `order` varchar(255) NOT NULL,
  `extra_details` text DEFAULT NULL,
  `number` varchar(50) DEFAULT NULL,
  `date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'reighvenkieth18@gmail.com', '$2y$10$IBXNiKlWBYRAazHGovyvOuxeMRVEiJJICcK21qkPKD//tx9l.V7E2', 'admin', '2026-10-26 15:11:22'),
(2, 'normaluser@gmail.com', '$2y$10$US1EOe3pUgqBz27IseWYZOSgH1O64rmwPTfvfDOl0KIRblh3BZLIK', 'user', '2026-10-26 15:19:24');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`);

--
-- Indexes for table `tbl_admininfo`
--
ALTER TABLE `tbl_admininfo`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tbl_historyinfo`
--
ALTER TABLE `tbl_historyinfo`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tbl_inventoryinfo`
--
ALTER TABLE `tbl_inventoryinfo`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tbl_orderinfo`
--
ALTER TABLE `tbl_orderinfo`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tbl_staffinfo`
--
ALTER TABLE `tbl_staffinfo`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tbl_transacinfo`
--
ALTER TABLE `tbl_transacinfo`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=105;

--
-- AUTO_INCREMENT for table `tbl_admininfo`
--
ALTER TABLE `tbl_admininfo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tbl_historyinfo`
--
ALTER TABLE `tbl_historyinfo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tbl_inventoryinfo`
--
ALTER TABLE `tbl_inventoryinfo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `tbl_orderinfo`
--
ALTER TABLE `tbl_orderinfo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `tbl_staffinfo`
--
ALTER TABLE `tbl_staffinfo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tbl_transacinfo`
--
ALTER TABLE `tbl_transacinfo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
