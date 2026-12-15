-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: dbtrading
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sku` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku` (`sku`)
) ENGINE=InnoDB AUTO_INCREMENT=105 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (101,'RF-COR-01','Corrugated Steel Sheet 0.5mm','Roofing',450.00,120,'2026-10-26 15:28:23'),(102,'GL-TMP-08','Tempered Glass Panel 8mm','Glass',1250.00,45,'2026-10-26 15:28:23'),(103,'AL-SEC-03','Aluminum Hollow Section 2x1','Aluminum',380.00,200,'2026-10-26 15:28:23'),(104,'RF-RIB-02','Rib-Type Metal Roofing','Roofing',520.00,85,'2026-10-26 15:28:23');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_admininfo`
--

DROP TABLE IF EXISTS `tbl_admininfo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_admininfo` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `access` varchar(50) DEFAULT NULL,
  `date` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_admininfo`
--

LOCK TABLES `tbl_admininfo` WRITE;
/*!40000 ALTER TABLE `tbl_admininfo` DISABLE KEYS */;
/*!40000 ALTER TABLE `tbl_admininfo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_contact_messages`
--

DROP TABLE IF EXISTS `tbl_contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `channel` enum('email','sms') NOT NULL DEFAULT 'email',
  `sender_name` varchar(120) NOT NULL,
  `contact_value` varchar(255) NOT NULL,
  `topic` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `inquiry_status` varchar(32) NOT NULL DEFAULT 'Received',
  `ip_address` varchar(45) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status_updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ip_created` (`ip_address`,`created_at`),
  KEY `idx_contact_created` (`contact_value`,`created_at`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_contact_messages`
--

LOCK TABLES `tbl_contact_messages` WRITE;
/*!40000 ALTER TABLE `tbl_contact_messages` DISABLE KEYS */;
INSERT INTO `tbl_contact_messages` VALUES (1,5,'sms','Hatdog cheese dog','09683214027','General Inquiry','I want to know about the roofing service?','Received','::1','2026-12-14 14:30:13','2026-12-15 06:00:52'),(2,5,'sms','Hatdog cheese dog','09683214027','Product Quotation','jhgdkasgdjkasdwadasfewfdsafasfsafsafsafasdfasdfasfdafaffw','Received','::1','2026-12-14 15:57:38','2026-12-15 06:00:52'),(3,4,'email','Melchor Jr Palacol','mjrpalacol@gmail.com','Delivery & Stock Availability','i want to order','Received','::1','2026-12-15 05:58:24','2026-12-15 06:00:52'),(4,4,'email','Melchor Jr Palacol','mjrpalacol@gmail.com','Product Quotation','hidsadassdadsad','Received','::1','2026-12-15 06:06:35','2026-12-15 06:06:35');
/*!40000 ALTER TABLE `tbl_contact_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_historyinfo`
--

DROP TABLE IF EXISTS `tbl_historyinfo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_historyinfo` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transacID` varchar(100) NOT NULL,
  `transacName` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `transacOrder` varchar(255) NOT NULL,
  `transacDate` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_historyinfo`
--

LOCK TABLES `tbl_historyinfo` WRITE;
/*!40000 ALTER TABLE `tbl_historyinfo` DISABLE KEYS */;
/*!40000 ALTER TABLE `tbl_historyinfo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_inventoryinfo`
--

DROP TABLE IF EXISTS `tbl_inventoryinfo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_inventoryinfo` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `itemNumber` varchar(100) NOT NULL,
  `itemName` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `itemDesc` text DEFAULT NULL,
  `itemCateg` varchar(100) DEFAULT NULL,
  `itemQuant` int(11) DEFAULT 0,
  `itemStats` varchar(50) DEFAULT NULL,
  `itemPrice` decimal(10,2) NOT NULL DEFAULT 0.00,
  `itemUnit` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=70 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_inventoryinfo`
--

LOCK TABLES `tbl_inventoryinfo` WRITE;
/*!40000 ALTER TABLE `tbl_inventoryinfo` DISABLE KEYS */;
INSERT INTO `tbl_inventoryinfo` VALUES (4,'RF-RIB-040','Rib-Type Long Span 0.40mm',NULL,'Per linear meter. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',320.00,'per meter'),(5,'RF-RIB-050','Rib-Type Long Span 0.50mm',NULL,'Per linear meter. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',49,'In Stock',380.00,'per meter'),(6,'RF-RIB-060','Rib-Type Long Span 0.60mm',NULL,'Per linear meter. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',480.00,'per meter'),(7,'RF-TIL-040','Tile-Span 0.40mm',NULL,'Per linear meter. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',370.00,'per meter'),(8,'RF-TIL-050','Tile-Span 0.50mm',NULL,'Per linear meter. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',442.00,'per meter'),(9,'RF-BND-08-040','Bended Flashing 8\" - 0.40mm',NULL,'Bended sheet, 8-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',200.00,'per lm'),(10,'RF-BND-08-050','Bended Flashing 8\" - 0.50mm',NULL,'Bended sheet, 8-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',250.00,'per lm'),(11,'RF-BND-08-060','Bended Flashing 8\" - 0.60mm',NULL,'Bended sheet, 8-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',300.00,'per lm'),(12,'RF-BND-12-040','Bended Flashing 12\" - 0.40mm',NULL,'Bended sheet, 12-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',250.00,'per lm'),(13,'RF-BND-12-050','Bended Flashing 12\" - 0.50mm',NULL,'Bended sheet, 12-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',300.00,'per lm'),(14,'RF-BND-12-060','Bended Flashing 12\" - 0.60mm',NULL,'Bended sheet, 12-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',400.00,'per lm'),(15,'RF-BND-16-040','Bended Flashing 16\" - 0.40mm',NULL,'Bended sheet, 16-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',350.00,'per lm'),(16,'RF-BND-16-050','Bended Flashing 16\" - 0.50mm',NULL,'Bended sheet, 16-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',400.00,'per lm'),(17,'RF-BND-16-060','Bended Flashing 16\" - 0.60mm',NULL,'Bended sheet, 16-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',500.00,'per lm'),(18,'RF-BND-18-040','Bended Flashing 18\" - 0.40mm',NULL,'Bended sheet, 18-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',425.00,'per lm'),(19,'RF-BND-18-050','Bended Flashing 18\" - 0.50mm',NULL,'Bended sheet, 18-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',500.00,'per lm'),(20,'RF-BND-18-060','Bended Flashing 18\" - 0.60mm',NULL,'Bended sheet, 18-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',600.00,'per lm'),(21,'RF-BND-24-040','Bended Flashing 24\" - 0.40mm',NULL,'Bended sheet, 24-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',450.00,'per lm'),(22,'RF-BND-24-050','Bended Flashing 24\" - 0.50mm',NULL,'Bended sheet, 24-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',600.00,'per lm'),(23,'RF-BND-24-060','Bended Flashing 24\" - 0.60mm',NULL,'Bended sheet, 24-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',750.00,'per lm'),(24,'RF-BND-36-040','Bended Flashing 36\" - 0.40mm',NULL,'Bended sheet, 36-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',900.00,'per lm'),(25,'RF-BND-36-050','Bended Flashing 36\" - 0.50mm',NULL,'Bended sheet, 36-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',1200.00,'per lm'),(26,'RF-BND-36-060','Bended Flashing 36\" - 0.60mm',NULL,'Bended sheet, 36-inch width. Colors: Red, Brown, Beige, Terracotta, Green, Blue.','Roofing',50,'In Stock',1500.00,'per lm'),(27,'RF-COR-3M','Corrugated Sheet 0.95mm - 3 meters',NULL,'0.95mm thick, 3 meter length.','Roofing',50,'In Stock',1500.00,'per sheet'),(28,'RF-COR-6M','Corrugated Sheet 0.95mm - 6 meters',NULL,'0.95mm thick, 6 meter length.','Roofing',50,'In Stock',3000.00,'per sheet'),(29,'RF-TEK-35','Tekscrew 12 x 35',NULL,'Roofing screw.','Roofing',49,'In Stock',2.00,'per pc'),(30,'RF-TEK-55','Tekscrew 12 x 55',NULL,'Roofing screw.','Roofing',50,'In Stock',2.50,'per pc'),(31,'RF-RIV','Blind Rivets',NULL,'Blind rivets.','Roofing',50,'In Stock',350.00,'per box'),(32,'RF-SEA','Sealant',NULL,'R88 sealant.','Roofing',50,'In Stock',150.00,'per pc'),(33,'RF-INS-05','P.E. Foam Insulation 5mm',NULL,'Insulation roll.','Roofing',38,'In Stock',1800.00,'per roll'),(34,'RF-INS-10S','P.E. Foam Insulation 10mm Single',NULL,'Insulation roll, single foil.','Roofing',49,'In Stock',2800.00,'per roll'),(35,'RF-INS-10D','P.E. Foam Insulation 10mm Double',NULL,'Insulation roll, double foil.','Roofing',39,'In Stock',3500.00,'per roll'),(36,'RF-WPC-09','WPC Panel 9mm',NULL,'WPC panel, 9mm thick.','Roofing',50,'In Stock',350.00,'per pc'),(37,'RF-WPC-14','WPC Panel 14mm',NULL,'WPC panel, 14mm thick.','Roofing',50,'In Stock',480.00,'per pc'),(38,'RF-WPC-24','WPC Panel 24mm',NULL,'WPC panel, 24mm thick.','Roofing',50,'In Stock',550.00,'per pc'),(39,'RF-WPC-27','WPC Panel 27mm',NULL,'WPC panel, 27mm thick.','Roofing',50,'In Stock',650.00,'per pc'),(40,'RF-PVC-10','PVC Ceiling 10\" x 10ft',NULL,'PVC ceiling board.','Roofing',50,'In Stock',250.00,'per pc'),(41,'RF-PVC-08','PVC Ceiling 8\" x 10ft',NULL,'PVC ceiling board.','Roofing',50,'In Stock',200.00,'per pc'),(42,'GL-TWN-4X8','Twin Wall Polycarbonate 6mm - 4ft x 8ft',NULL,'6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.','Glass',50,'In Stock',1500.00,'per sheet'),(43,'GL-TWN-4X10','Twin Wall Polycarbonate 6mm - 4ft x 10ft',NULL,'6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.','Glass',45,'In Stock',1750.00,'per sheet'),(44,'GL-TWN-4X12','Twin Wall Polycarbonate 6mm - 4ft x 12ft',NULL,'6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.','Glass',50,'In Stock',2250.00,'per sheet'),(45,'GL-TWN-4X16','Twin Wall Polycarbonate 6mm - 4ft x 16ft',NULL,'6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.','Glass',50,'In Stock',3000.00,'per sheet'),(46,'GL-TWN-4X19','Twin Wall Polycarbonate 6mm - 4ft x 19ft',NULL,'6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.','Glass',50,'In Stock',3562.50,'per sheet'),(47,'GL-TWN-4X20','Twin Wall Polycarbonate 6mm - 4ft x 20ft',NULL,'6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.','Glass',50,'In Stock',3750.00,'per sheet'),(48,'GL-TWN-7X16','Twin Wall Polycarbonate 6mm - 7ft x 16ft',NULL,'6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.','Glass',50,'In Stock',5800.00,'per sheet'),(49,'GL-TWN-7X19','Twin Wall Polycarbonate 6mm - 7ft x 19ft',NULL,'6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.','Glass',50,'In Stock',6888.00,'per sheet'),(50,'GL-TWN-7X1968','Twin Wall Polycarbonate 6mm - 7ft x 19.68ft',NULL,'6mm twin wall. Colors: Blue Green, Bronze, Clear, Gray.','Glass',50,'In Stock',7000.00,'per sheet'),(51,'GL-SOL-15','Solid Polycarbonate Sheet 1.5mm',NULL,'4ft width. Colors: Bronze, Clear, Gray.','Glass',50,'In Stock',390.00,'per ft'),(52,'GL-SOL-20','Solid Polycarbonate Sheet 2mm',NULL,'4ft width. Colors: Bronze, Clear, Gray.','Glass',50,'In Stock',550.00,'per ft'),(53,'GL-SOL-30','Solid Polycarbonate Sheet 3mm',NULL,'4ft width. Colors: Bronze, Clear, Gray.','Glass',50,'In Stock',750.00,'per ft'),(54,'GL-SOL-45','Solid Polycarbonate Sheet 4.5mm',NULL,'4ft width. Colors: Bronze, Clear, Gray.','Glass',50,'In Stock',1100.00,'per ft'),(55,'GL-SOL-EMB','Solid Polycarbonate Sheet - Embossed',NULL,'4ft width. Colors: Bronze, Clear, Gray.','Glass',50,'In Stock',1100.00,'per meter'),(56,'GL-MIN-120','Mini Corrugated Polycarbonate 1.20mm',NULL,'Colors: Bronze, Clear.','Glass',45,'In Stock',1100.00,'per meter'),(57,'GL-HPR-19','H-Profile 19ft',NULL,'Connector for polycarbonate sheets.','Glass',3,'Low Stock',700.00,'per pc'),(58,'GL-UCP-12','Polycarbonate U Clip 12ft',NULL,'Edge cap for polycarbonate sheets.','Glass',50,'In Stock',350.00,'per pc'),(59,'AL-FLT-15','Aluminum Flat Bar 1 1/2\"',NULL,'Aluminum flat bar.','Aluminum',11316,'In Stock',800.00,'per pc'),(60,'AL-UCP-12','Aluminum U Clip 12ft',NULL,'Aluminum U clip.','Aluminum',50,'In Stock',250.00,'per pc'),(61,'ST-304-4X8-040','Stainless 304 - 4ft x 8ft sheet - 0.40mm',NULL,'Stainless steel 304, 0.40mm.','Stainless',50,'In Stock',3000.00,'per sheet'),(62,'ST-304-4X8-050','Stainless 304 - 4ft x 8ft sheet - 0.50mm',NULL,'Stainless steel 304, 0.50mm.','Stainless',50,'In Stock',3500.00,'per sheet'),(63,'ST-304-24-040','Stainless 304 - 24-inch width - 0.40mm',NULL,'Stainless steel 304, 0.40mm.','Stainless',50,'In Stock',1500.00,'per pc'),(64,'ST-304-24-050','Stainless 304 - 24-inch width - 0.50mm',NULL,'Stainless steel 304, 0.50mm.','Stainless',50,'In Stock',1750.00,'per pc'),(65,'ST-304-18-040','Stainless 304 - 18-inch width - 0.40mm',NULL,'Stainless steel 304, 0.40mm.','Stainless',50,'In Stock',1200.00,'per pc'),(66,'ST-304-18-050','Stainless 304 - 18-inch width - 0.50mm',NULL,'Stainless steel 304, 0.50mm.','Stainless',50,'In Stock',1500.00,'per pc'),(67,'ST-202-4X8-040','Stainless 202 - 4ft x 8ft sheet - 0.40mm',NULL,'Stainless steel 202, 0.40mm.','Stainless',49,'In Stock',2500.00,'per sheet'),(68,'ST-202-24-040','Stainless 202 - 24-inch width - 0.40mm',NULL,'Stainless steel 202, 0.40mm.','Stainless',50,'In Stock',1250.00,'per pc'),(69,'ST-202-18-040','Stainless 202 - 18-inch width - 0.40mm',NULL,'Stainless steel 202, 0.40mm.','Stainless',50,'In Stock',1000.00,'per pc');
/*!40000 ALTER TABLE `tbl_inventoryinfo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_notification_dispatch`
--

DROP TABLE IF EXISTS `tbl_notification_dispatch`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_notification_dispatch` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) DEFAULT NULL,
  `channel` enum('email','sms') NOT NULL DEFAULT 'email',
  `recipient` varchar(255) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `body` text NOT NULL,
  `tracker_url` varchar(255) DEFAULT NULL,
  `provider_status` varchar(60) NOT NULL DEFAULT 'queued',
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_disp_order` (`order_id`,`sent_at`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_notification_dispatch`
--

LOCK TABLES `tbl_notification_dispatch` WRITE;
/*!40000 ALTER TABLE `tbl_notification_dispatch` DISABLE KEYS */;
INSERT INTO `tbl_notification_dispatch` VALUES (1,NULL,'email','mjrpalacol@gmail.com','R88 Trading Verification Code: 405770','Hi mjrpalacol, your R88 Trading verification code is 405770. It expires in 10 minutes. Requested at Dec 15, 2026 · 12:46 PM PHT.',NULL,'local_logged','2026-12-15 04:46:22'),(2,NULL,'email','mjrpalacol@gmail.com','R88 Trading Verification Code: 109363','Hi mjrpalacol, your R88 Trading verification code is 109363. It expires in 10 minutes. Requested at Dec 15, 2026 · 12:56 PM PHT.',NULL,'railway_sent','2026-12-15 04:56:19'),(3,NULL,'email','mjrpalacol@gmail.com','R88 Trading Verification Code: 735545','Hi mjrpalacol, your R88 Trading verification code is 735545. It expires in 10 minutes. Requested at Dec 15, 2026 · 1:00 PM PHT.',NULL,'railway_unconfigured','2026-12-15 05:00:18'),(4,NULL,'email','mjrpalacol@gmail.com','R88 Trading Verification Code: 244861','Hi mjrpalacol, your R88 Trading verification code is 244861. It expires in 10 minutes. Requested at Dec 15, 2026 · 1:00 PM PHT.',NULL,'railway_unconfigured','2026-12-15 05:00:32'),(5,NULL,'email','mjrpalacol@gmail.com','R88 Trading Verification Code: 690242','Hi mjrpalacol, your R88 Trading verification code is 690242. It expires in 10 minutes. Requested at Dec 15, 2026 · 1:06 PM PHT.',NULL,'railway_unconfigured','2026-12-15 05:06:25'),(6,15,'email','mjrpalacol@gmail.com','[R88 Trading] Order Confirmation — ORD-0015','Hi Melchor Jr Palacol,\n\nThank you for ordering from R88 Trading!\nOrder ID: ORD-0015 (To Confirm)\nItems: 1x H-Profile 19ft\nTotal: PHP 700.00 (Cash on Delivery)\nDelivery Address: 40 P. Oliveros St. Brgy, Dela Paz, Antipolo City\nPlaced: Dec 15, 2026 | 1:42 PM PHT\nTrack live: http://localhost/SIAA_WEBSITE/r88_track.php?order=ORD-0015&token=d773478d4f106129','http://localhost/SIAA_WEBSITE/r88_track.php?order=ORD-0015&token=d773478d4f106129','railway_sent','2026-12-15 05:42:47'),(7,NULL,'email','mjrpalacol@gmail.com','[R88 Trading] Inquiry Received — INQ-0004','Hi Melchor Jr Palacol, we received your R88 Trading inquiry (INQ-0004).\nTopic: Product Quotation\nMessage: hidsadassdadsad\nStatus: Received\nReceived: Dec 15, 2026 | 2:06 PM PHT',NULL,'railway_resend','2026-12-15 06:06:35');
/*!40000 ALTER TABLE `tbl_notification_dispatch` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_order_ratings`
--

DROP TABLE IF EXISTS `tbl_order_ratings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_order_ratings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `order_code` varchar(100) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_email` varchar(255) NOT NULL,
  `customer_name` varchar(255) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `review` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_id` (`order_id`),
  KEY `idx_email` (`customer_email`),
  KEY `idx_rating` (`rating`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_order_ratings`
--

LOCK TABLES `tbl_order_ratings` WRITE;
/*!40000 ALTER TABLE `tbl_order_ratings` DISABLE KEYS */;
INSERT INTO `tbl_order_ratings` VALUES (1,10,'ORD-0010',5,'haha@gmail.com','haha',5,'wow','2026-12-14 16:42:45','2026-12-14 16:42:45');
/*!40000 ALTER TABLE `tbl_order_ratings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_orderinfo`
--

DROP TABLE IF EXISTS `tbl_orderinfo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_orderinfo` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orderID` varchar(100) NOT NULL,
  `orderName` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `orderDetails` text DEFAULT NULL,
  `date` datetime DEFAULT current_timestamp(),
  `orderStatus` varchar(40) NOT NULL DEFAULT 'Order Received',
  `paymentMethod` varchar(40) NOT NULL DEFAULT 'Cash on Delivery',
  `paymentStatus` varchar(32) NOT NULL DEFAULT 'Pending',
  `paymongo_session_id` varchar(120) DEFAULT NULL,
  `notifyChannel` varchar(16) NOT NULL DEFAULT 'email',
  `contactPhone` varchar(30) DEFAULT NULL,
  `trackToken` varchar(32) DEFAULT NULL,
  `orderTotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `statusUpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_orderinfo`
--

LOCK TABLES `tbl_orderinfo` WRITE;
/*!40000 ALTER TABLE `tbl_orderinfo` DISABLE KEYS */;
INSERT INTO `tbl_orderinfo` VALUES (1,'ORD-0001','kit','ayoko@gmail.com','gusto ko yero, salamin','2026-11-05 00:00:00','Order Received','Cash on Delivery','Pending',NULL,'email',NULL,'5d3dbed8c536fc81',0.00,'2026-12-15 04:39:26'),(2,'ORD-0002','kit ulit haha','you@gmail.com','50 x BAKAL AKO (SKU 1)','2026-11-05 00:00:00','Order Received','Cash on Delivery','Pending',NULL,'email',NULL,'51fac4b84eff6572',0.00,'2026-12-15 04:39:26'),(3,'ORD-0003','stipen','raul@gmail.com','10 x basag basag na salamin (SKU 2)\n500 x YERO (SKU 3)','2026-11-05 00:00:00','Order Received','Cash on Delivery','Pending',NULL,'email',NULL,'55ce61110b625ab9',0.00,'2026-12-15 04:39:26'),(4,'ORD-0004','melchor','melchor@gmail.com','5 x Twin Wall Polycarbonate 6mm - 4ft x 10ft (SKU GL-TWN-4X10)\n5 x Mini Corrugated Polycarbonate 1.20mm (SKU GL-MIN-120)','2026-11-05 00:00:00','Order Received','Cash on Delivery','Pending',NULL,'email',NULL,'fd50848691828e14',14250.00,'2026-12-15 04:39:26'),(5,'ORD-0005','stephen','stephen@gmail.com','1 x Bended Flashing 18\" - 0.60mm (SKU RF-BND-18-060)','2026-11-06 00:00:00','Order Received','Cash on Delivery','Pending',NULL,'email',NULL,'f1ae709bad22f130',600.00,'2026-12-15 04:39:26'),(6,'ORD-0006','kit','stephen@gmail.com','49 x Bended Flashing 18\" - 0.60mm (SKU RF-BND-18-060)','2026-11-06 00:00:00','Order Received','Cash on Delivery','Pending',NULL,'email',NULL,'a5c393157f57a7b0',29400.00,'2026-12-15 04:39:26'),(7,'ORD-0007','nelchor','stephen@gmail.com','50 x Aluminum Flat Bar 1 1/2\" (SKU AL-FLT-15)','2026-11-06 00:00:00','Order Received','Cash on Delivery','Pending',NULL,'email',NULL,'c7bae37dfe1aa160',40000.00,'2026-12-15 04:39:26'),(8,'ORD-0008','kit','normaluser@gmail.com','2 x H-Profile 19ft (SKU GL-HPR-19)','2026-11-09 00:00:00','Order Received','Cash on Delivery','Pending',NULL,'email',NULL,'29771a5b5a4a7c46',1400.00,'2026-12-15 04:39:26'),(9,'ORD-0009','haha','haha@gmail.com','1 x Rib-Type Long Span 0.50mm (SKU RF-RIB-050)\n1 x Tekscrew 12 x 35 (SKU RF-TEK-35)\n12 x P.E. Foam Insulation 5mm (SKU RF-INS-05)\n1 x P.E. Foam Insulation 10mm Single (SKU RF-INS-10S)\n11 x P.E. Foam Insulation 10mm Double (SKU RF-INS-10D)\n\nNotes: need it immediately...','2026-12-14 00:00:00','Processing','Cash on Delivery','Pending',NULL,'email',NULL,'b243d3ab0cfe89b7',63282.00,'2026-12-15 04:39:26'),(10,'ORD-0010','haha','haha@gmail.com','1 x H-Profile 19ft (SKU GL-HPR-19) @ PHP 700.00\n\nNotes: Estimated Total: PHP 700.00 | Contact: 09683214027 | Address: dito sa tabi tabi ng antipolooo | Remarks: pakibilisan po','2026-12-14 23:46:50','Completed','Cash on Delivery','Pending',NULL,'email',NULL,'a66f1972e63e413d',700.00,'2026-12-15 04:39:26'),(11,'ORD-0011','haha','haha@gmail.com','1 x Stainless 202 - 4ft x 8ft sheet - 0.40mm (SKU ST-202-4X8-040) @ PHP 2,500.00\n\nNotes: Estimated Total: PHP 2,500.00 | Payment: GCash / E-Wallet | Contact: 09683214027 | Address: sa tabi tabi lang ng antipolo','2026-12-14 23:56:02','To Receive','GCash / E-Wallet','Pending',NULL,'email',NULL,'0bb005357d0d2a98',2500.00,'2026-12-15 04:39:26'),(12,'ORD-0012','haha','haha@gmail.com','47 x H-Profile 19ft (SKU GL-HPR-19) @ PHP 700.00\n\nNotes: Estimated Total: PHP 32,900.00 | Payment: Cash on Delivery | Contact: 09683214027 | Address: dasdadadadasdad','2026-12-15 00:21:05','Processing','Cash on Delivery','Pending',NULL,'email',NULL,'088b6f6ce1b5471e',32900.00,'2026-12-15 04:39:26'),(13,'ORD-0013','haha','haha@gmail.com','1 x H-Profile 19ft (SKU GL-HPR-19) @ PHP 700.00\n\nNotes: Estimated Total: PHP 700.00 | Payment: Cash on Delivery | Contact: 09683214027 | Address: dasdadadadas','2026-12-15 00:26:33','Processing','Cash on Delivery','Pending',NULL,'email',NULL,'bd64e01d28d11cac',700.00,'2026-12-15 04:39:26'),(14,'ORD-0014','haha','haha@gmail.com','45 x H-Profile 19ft (SKU GL-HPR-19) @ PHP 700.00\n\nNotes: Estimated Total: PHP 31,500.00 | Payment: Cash on Delivery | Contact: 09683214027 | Address: dasdadadadas','2026-12-15 00:40:11','Order Received','Cash on Delivery','Pending',NULL,'email',NULL,'3070bb62225a7ed4',31500.00,'2026-12-15 04:39:26'),(15,'ORD-0015','Melchor Jr Palacol','mjrpalacol@gmail.com','1 x H-Profile 19ft (SKU GL-HPR-19) @ PHP 700.00\n\nNotes: Estimated Total: PHP 700.00 | Payment: Cash on Delivery | Contact: 09683214027 | Address: 40 P. Oliveros St. Brgy, Dela Paz, Antipolo City','2026-12-15 13:42:46','Order Received','Cash on Delivery','Pending',NULL,'email','09683214027','d773478d4f106129',700.00,'2026-12-15 05:42:46');
/*!40000 ALTER TABLE `tbl_orderinfo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_staffinfo`
--

DROP TABLE IF EXISTS `tbl_staffinfo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_staffinfo` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `access` varchar(50) DEFAULT NULL,
  `date` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_staffinfo`
--

LOCK TABLES `tbl_staffinfo` WRITE;
/*!40000 ALTER TABLE `tbl_staffinfo` DISABLE KEYS */;
/*!40000 ALTER TABLE `tbl_staffinfo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_transacinfo`
--

DROP TABLE IF EXISTS `tbl_transacinfo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_transacinfo` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `order` varchar(255) NOT NULL,
  `extra_details` text DEFAULT NULL,
  `number` varchar(50) DEFAULT NULL,
  `date` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_transacinfo`
--

LOCK TABLES `tbl_transacinfo` WRITE;
/*!40000 ALTER TABLE `tbl_transacinfo` DISABLE KEYS */;
/*!40000 ALTER TABLE `tbl_transacinfo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_user_wallets`
--

DROP TABLE IF EXISTS `tbl_user_wallets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_user_wallets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `provider` varchar(32) NOT NULL,
  `account_number` varchar(30) NOT NULL,
  `linked_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_provider` (`user_id`,`provider`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_user_wallets`
--

LOCK TABLES `tbl_user_wallets` WRITE;
/*!40000 ALTER TABLE `tbl_user_wallets` DISABLE KEYS */;
/*!40000 ALTER TABLE `tbl_user_wallets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_verification_codes`
--

DROP TABLE IF EXISTS `tbl_verification_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_verification_codes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `channel` enum('email','sms') NOT NULL DEFAULT 'email',
  `destination` varchar(255) NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `purpose` varchar(40) NOT NULL DEFAULT 'profile_update',
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_verif_user` (`user_id`,`purpose`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_verification_codes`
--

LOCK TABLES `tbl_verification_codes` WRITE;
/*!40000 ALTER TABLE `tbl_verification_codes` DISABLE KEYS */;
INSERT INTO `tbl_verification_codes` VALUES (1,4,'email','mjrpalacol@gmail.com','$2y$10$1UJgsCiESRLjKKdFxBq7S.VG9v7BmRrnSlHVN1R2VpUR.2ra8gyx.','profile_update','2026-12-15 12:56:20','2026-12-15 12:46:37','2026-12-15 04:46:20'),(2,4,'email','mjrpalacol@gmail.com','$2y$10$AbwEQihPfN5bYQHq.nqIWOpeTbUEg3ncxPC8U8/z/henpT6rv5vAu','profile_update','2026-12-15 13:06:19',NULL,'2026-12-15 04:56:19'),(3,4,'email','mjrpalacol@gmail.com','$2y$10$LomE1eO0GObGWWluMrtAm.PRTRm5Am5tRk9OIiUtO70BrjjlgGKKm','profile_update','2026-12-15 13:10:16','2026-12-15 13:00:27','2026-12-15 05:00:16'),(4,4,'email','mjrpalacol@gmail.com','$2y$10$IE7YhmBzWdZ.uH7CHlRqwueSLgAYK/Hjt1RuUAun622AkkOTkl2YG','profile_update','2026-12-15 13:10:30',NULL,'2026-12-15 05:00:30'),(5,4,'email','mjrpalacol@gmail.com','$2y$10$2i2eWLWvxJN5tETZB67WxuFc6RgXXxwkJVrX6DvsXyYWGV2jDaVNu','profile_update','2026-12-15 13:16:23',NULL,'2026-12-15 05:06:23');
/*!40000 ALTER TABLE `tbl_verification_codes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(60) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` datetime DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `uniq_users_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'reighvenkieth18','reighvenkieth18@gmail.com',NULL,NULL,'$2y$10$IBXNiKlWBYRAazHGovyvOuxeMRVEiJJICcK21qkPKD//tx9l.V7E2','admin','2026-10-26 15:11:22'),(2,'normaluser','normaluser@gmail.com',NULL,NULL,'$2y$10$US1EOe3pUgqBz27IseWYZOSgH1O64rmwPTfvfDOl0KIRblh3BZLIK','user','2026-10-26 15:19:24'),(4,'mjrpalacol','mjrpalacol@gmail.com',NULL,NULL,'$2y$10$8YeXx.IGpE5yayJMNcTD0eeHrvS11Q9ux/qxG3nQc8oP5HlerVSTO','admin','2026-12-13 10:18:54'),(5,'haha','haha@gmail.com',NULL,NULL,'$2y$10$YgM9ijZSXcDHMW7B8WbQlOOPVM/EI8ZXU6q.kxDvkVxJOo0eagGBm','user','2026-12-14 13:57:11');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'dbtrading'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-15 17:44:48
