-- MariaDB dump 10.19  Distrib 10.4.27-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: eighteen
-- ------------------------------------------------------
-- Server version	10.4.27-MariaDB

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
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `module` varchar(255) NOT NULL,
  `action` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,1,'Orders','Order Created','Pesanan ORD-202608-0001 dibuat untuk PT Bank Central Mandiri.','127.0.0.1','2026-12-15 03:33:44'),(2,1,'Orders','Order Created','Pesanan ORD-202609-0001 dibuat untuk Akademi Sepakbola Priangan.','127.0.0.1','2026-12-15 03:33:44'),(3,1,'Orders','Order Created','Pesanan ORD-202610-0001 dibuat untuk PT Sinergi Logistik Prima.','127.0.0.1','2026-12-15 03:33:44'),(4,1,'Orders','Order Created','Pesanan ORD-202611-0001 dibuat untuk Komunitas Gowes Citarum.','127.0.0.1','2026-12-15 03:33:44'),(5,1,'Orders','Order Created','Pesanan ORD-202612-0001 dibuat untuk FC Garuda Nusantara.','127.0.0.1','2026-12-15 03:33:44'),(6,1,'Orders','Order Created','Pesanan ORD-202612-0002 dibuat untuk Nusantara Five Esports.','127.0.0.1','2026-12-15 03:33:44'),(7,1,'Orders','Order Created','Pesanan ORD-202612-0003 dibuat untuk Futsal Club Bintang Timur.','127.0.0.1','2026-12-15 03:33:44'),(8,1,'Orders','Order Created','Pesanan ORD-202612-0004 dibuat untuk SMA Negeri 8 Bandung.','127.0.0.1','2026-12-15 03:33:44'),(9,1,'Orders','Order Created','Pesanan ORD-202612-0005 dibuat untuk PT Bank Central Mandiri.','127.0.0.1','2026-12-15 03:33:44'),(10,1,'Orders','Order Created','Pesanan ORD-202612-0006 dibuat untuk Akademi Sepakbola Priangan.','127.0.0.1','2026-12-15 03:33:44'),(11,1,'Orders','Order Created','Pesanan ORD-202612-0007 dibuat untuk Komunitas Gowes Citarum.','127.0.0.1','2026-12-15 03:33:44'),(12,1,'Orders','Order Created','Pesanan ORD-202612-0008 dibuat untuk PT Sinergi Logistik Prima.','127.0.0.1','2026-12-15 03:33:44'),(13,1,'Orders','Order Created','Pesanan ORD-202601-0001 dibuat untuk FC Garuda Nusantara.','127.0.0.1','2026-12-15 03:47:39'),(14,1,'Orders','Order Created','Pesanan ORD-202601-0002 dibuat untuk SMA Negeri 8 Bandung.','127.0.0.1','2026-12-15 03:47:39'),(15,1,'Orders','Order Created','Pesanan ORD-202602-0001 dibuat untuk Nusantara Five Esports.','127.0.0.1','2026-12-15 03:47:39'),(16,1,'Orders','Order Created','Pesanan ORD-202602-0002 dibuat untuk Komunitas Gowes Citarum.','127.0.0.1','2026-12-15 03:47:39'),(17,1,'Orders','Order Created','Pesanan ORD-202603-0001 dibuat untuk PT Bank Central Mandiri.','127.0.0.1','2026-12-15 03:47:39'),(18,1,'Orders','Order Created','Pesanan ORD-202603-0002 dibuat untuk Futsal Club Bintang Timur.','127.0.0.1','2026-12-15 03:47:39'),(19,1,'Orders','Order Created','Pesanan ORD-202604-0001 dibuat untuk Akademi Sepakbola Priangan.','127.0.0.1','2026-12-15 03:47:39'),(20,1,'Orders','Order Created','Pesanan ORD-202604-0002 dibuat untuk PT Sinergi Logistik Prima.','127.0.0.1','2026-12-15 03:47:39'),(21,1,'Orders','Order Created','Pesanan ORD-202605-0001 dibuat untuk FC Garuda Nusantara.','127.0.0.1','2026-12-15 03:47:39'),(22,1,'Orders','Order Created','Pesanan ORD-202605-0002 dibuat untuk SMA Negeri 8 Bandung.','127.0.0.1','2026-12-15 03:47:39'),(23,1,'Orders','Order Created','Pesanan ORD-202606-0001 dibuat untuk PT Sinergi Logistik Prima.','127.0.0.1','2026-12-15 03:47:39'),(24,1,'Orders','Order Created','Pesanan ORD-202606-0002 dibuat untuk Futsal Club Bintang Timur.','127.0.0.1','2026-12-15 03:47:39'),(25,1,'Orders','Order Created','Pesanan ORD-202607-0001 dibuat untuk Nusantara Five Esports.','127.0.0.1','2026-12-15 03:47:39'),(26,1,'Orders','Order Created','Pesanan ORD-202607-0002 dibuat untuk Komunitas Gowes Citarum.','127.0.0.1','2026-12-15 03:47:39'),(31,1,'Finance','Invoice Created','Invoice INV-202612-00009 created for order ORD-202612-0009.','127.0.0.1','2026-12-18 09:32:04');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendances`
--

DROP TABLE IF EXISTS `attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `office_id` bigint(20) unsigned DEFAULT NULL,
  `work_shift_id` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `check_in_time` datetime DEFAULT NULL,
  `check_in_latitude` decimal(10,8) DEFAULT NULL,
  `check_in_longitude` decimal(11,8) DEFAULT NULL,
  `check_in_distance` int(11) DEFAULT NULL,
  `check_in_photo` varchar(255) DEFAULT NULL,
  `check_out_time` datetime DEFAULT NULL,
  `check_out_latitude` decimal(10,8) DEFAULT NULL,
  `check_out_longitude` decimal(11,8) DEFAULT NULL,
  `check_out_distance` int(11) DEFAULT NULL,
  `check_out_photo` varchar(255) DEFAULT NULL,
  `attendance_status` varchar(255) NOT NULL DEFAULT 'Hadir',
  `location_validation_status` varchar(32) NOT NULL DEFAULT 'valid',
  `ip_address` varchar(255) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `device_info` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attendances_office_id_foreign` (`office_id`),
  KEY `attendances_work_shift_id_foreign` (`work_shift_id`),
  KEY `idx_att_emp_checkin` (`employee_id`,`check_in_time`),
  CONSTRAINT `attendances_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendances_office_id_foreign` FOREIGN KEY (`office_id`) REFERENCES `offices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `attendances_work_shift_id_foreign` FOREIGN KEY (`work_shift_id`) REFERENCES `work_shifts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=74 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendances`
--

LOCK TABLES `attendances` WRITE;
/*!40000 ALTER TABLE `attendances` DISABLE KEYS */;
INSERT INTO `attendances` VALUES (1,2,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-01 07:49:11',-6.93514000,107.62137000,19,NULL,'2026-12-01 17:04:13',-6.93514000,107.62137000,23,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(2,3,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-01 07:50:22',-6.94280000,107.62847000,26,NULL,'2026-12-01 17:05:26',-6.94280000,107.62847000,30,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(3,4,1,2,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-01 13:05:33',-6.94276000,107.62847000,33,NULL,'2026-12-01 21:05:39',-6.94276000,107.62847000,37,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(4,5,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-01 07:52:44',-6.93502000,107.62137000,40,NULL,'2026-12-01 17:07:52',-6.93502000,107.62137000,44,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(5,6,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-01 07:53:55',-6.93498000,107.62137000,47,NULL,'2026-12-01 17:08:05',-6.93498000,107.62137000,51,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(6,1,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-02 07:49:07',-6.94288000,107.62850000,21,NULL,'2026-12-02 17:04:05',-6.94288000,107.62850000,25,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(7,2,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-02 07:50:18',-6.93514000,107.62140000,28,NULL,'2026-12-02 17:05:18',-6.93514000,107.62140000,32,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(8,3,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-02 07:51:29',-6.94280000,107.62850000,35,NULL,'2026-12-02 17:06:31',-6.94280000,107.62850000,39,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(9,4,1,2,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-02 13:06:40',-6.94276000,107.62850000,42,NULL,'2026-12-02 21:06:44',-6.94276000,107.62850000,46,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(10,5,2,1,'Kendala lalu lintas pagi','2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-02 08:23:51',-6.93502000,107.62140000,49,NULL,'2026-12-02 17:08:57',-6.93502000,107.62140000,53,NULL,'Terlambat','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(11,6,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-02 07:54:02',-6.93498000,107.62140000,56,NULL,'2026-12-02 17:09:10',-6.93498000,107.62140000,60,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(12,1,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-03 07:50:14',-6.94288000,107.62853000,30,NULL,'2026-12-03 17:05:10',-6.94288000,107.62853000,34,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(13,2,2,1,'Kendala lalu lintas pagi','2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-03 08:21:25',-6.93514000,107.62143000,37,NULL,'2026-12-03 17:06:23',-6.93514000,107.62143000,41,NULL,'Terlambat','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(14,3,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-03 07:52:36',-6.94280000,107.62853000,44,NULL,'2026-12-03 17:07:36',-6.94280000,107.62853000,48,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(15,4,1,2,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-03 13:07:47',-6.94276000,107.62853000,51,NULL,'2026-12-03 21:07:49',-6.94276000,107.62853000,55,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(16,5,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-03 07:54:58',-6.93502000,107.62143000,13,NULL,'2026-12-03 17:09:02',-6.93502000,107.62143000,17,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(17,6,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-03 07:55:09',-6.93498000,107.62143000,20,NULL,'2026-12-03 17:10:15',-6.93498000,107.62143000,24,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(18,1,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-04 07:51:21',-6.94288000,107.62847000,39,NULL,'2026-12-04 17:06:15',-6.94288000,107.62847000,43,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(19,2,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-04 07:52:32',-6.93514000,107.62137000,46,NULL,'2026-12-04 17:07:28',-6.93514000,107.62137000,50,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(20,3,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-04 07:53:43',-6.94280000,107.62847000,53,NULL,'2026-12-04 17:08:41',-6.94280000,107.62847000,57,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(21,4,1,2,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-04 13:08:54',-6.94276000,107.62847000,15,NULL,'2026-12-04 21:08:54',-6.94276000,107.62847000,19,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(22,5,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-04 07:55:05',-6.93502000,107.62137000,22,NULL,'2026-12-04 17:10:07',-6.93502000,107.62137000,26,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(23,6,2,1,'Kendala lalu lintas pagi','2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-04 08:26:16',-6.93498000,107.62137000,29,NULL,'2026-12-04 17:11:20',-6.93498000,107.62137000,33,NULL,'Terlambat','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(24,1,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-05 07:52:28',-6.94288000,107.62850000,48,NULL,'2026-12-05 17:07:20',-6.94288000,107.62850000,52,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(25,2,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-05 07:53:39',-6.93514000,107.62140000,55,NULL,'2026-12-05 17:08:33',-6.93514000,107.62140000,59,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(26,3,1,1,'Kendala lalu lintas pagi','2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-05 08:24:50',-6.94280000,107.62850000,17,NULL,'2026-12-05 17:09:46',-6.94280000,107.62850000,21,NULL,'Terlambat','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(27,4,1,2,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-05 13:09:01',-6.94276000,107.62850000,24,NULL,'2026-12-05 21:09:59',-6.94276000,107.62850000,28,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(28,5,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-05 07:56:12',-6.93502000,107.62140000,31,NULL,'2026-12-05 17:11:12',-6.93502000,107.62140000,35,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(29,6,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-05 07:57:23',-6.93498000,107.62140000,38,NULL,'2026-12-05 17:12:25',-6.93498000,107.62140000,42,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(30,1,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-07 07:53:35',-6.94288000,107.62853000,12,NULL,'2026-12-07 17:08:25',-6.94288000,107.62853000,16,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(31,2,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-07 07:54:46',-6.93514000,107.62143000,19,NULL,'2026-12-07 17:09:38',-6.93514000,107.62143000,23,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(32,3,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-07 07:55:57',-6.94280000,107.62853000,26,NULL,'2026-12-07 17:10:51',-6.94280000,107.62853000,30,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(33,4,1,2,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-07 13:10:08',-6.94276000,107.62853000,33,NULL,'2026-12-07 21:10:04',-6.94276000,107.62853000,37,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(34,5,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-07 07:57:19',-6.93502000,107.62143000,40,NULL,'2026-12-07 17:12:17',-6.93502000,107.62143000,44,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(35,6,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-07 07:58:30',-6.93498000,107.62143000,47,NULL,'2026-12-07 17:13:30',-6.93498000,107.62143000,51,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(36,1,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-08 07:54:42',-6.94288000,107.62847000,21,NULL,'2026-12-08 17:09:30',-6.94288000,107.62847000,25,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(37,2,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-08 07:55:53',-6.93514000,107.62137000,28,NULL,'2026-12-08 17:10:43',-6.93514000,107.62137000,32,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(38,3,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-08 07:56:04',-6.94280000,107.62847000,35,NULL,'2026-12-08 17:11:56',-6.94280000,107.62847000,39,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(39,4,1,2,'Kendala lalu lintas pagi','2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-08 13:27:15',-6.94276000,107.62847000,42,NULL,'2026-12-08 21:11:09',-6.94276000,107.62847000,46,NULL,'Terlambat','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(40,5,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-08 07:58:26',-6.93502000,107.62137000,49,NULL,'2026-12-08 17:13:22',-6.93502000,107.62137000,53,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(41,1,1,1,'Kendala lalu lintas pagi','2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-09 08:25:49',-6.94288000,107.62850000,30,NULL,'2026-12-09 17:10:35',-6.94288000,107.62850000,34,NULL,'Terlambat','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(42,2,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-09 07:56:00',-6.93514000,107.62140000,37,NULL,'2026-12-09 17:11:48',-6.93514000,107.62140000,41,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(43,3,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-09 07:57:11',-6.94280000,107.62850000,44,NULL,'2026-12-09 17:12:01',-6.94280000,107.62850000,48,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(44,4,1,2,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-09 13:02:22',-6.94276000,107.62850000,51,NULL,'2026-12-09 21:12:14',-6.94276000,107.62850000,55,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(45,6,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-09 07:49:44',-6.93498000,107.62140000,20,NULL,'2026-12-09 17:15:40',-6.93498000,107.62140000,24,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(46,1,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-10 07:56:56',-6.94288000,107.62853000,39,NULL,'2026-12-10 17:11:40',-6.94288000,107.62853000,43,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(47,2,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-10 07:57:07',-6.93514000,107.62143000,46,NULL,'2026-12-10 17:12:53',-6.93514000,107.62143000,50,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(48,3,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-10 07:58:18',-6.94280000,107.62853000,53,NULL,'2026-12-10 17:13:06',-6.94280000,107.62853000,57,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(49,5,2,1,'Kendala lalu lintas pagi','2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-10 08:30:40',-6.93502000,107.62143000,22,NULL,'2026-12-10 17:15:32',-6.93502000,107.62143000,26,NULL,'Terlambat','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(50,6,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-10 07:50:51',-6.93498000,107.62143000,29,NULL,'2026-12-10 17:16:45',-6.93498000,107.62143000,33,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(51,1,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-11 07:57:03',-6.94288000,107.62847000,48,NULL,'2026-12-11 17:12:45',-6.94288000,107.62847000,52,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(52,2,2,1,'Kendala lalu lintas pagi','2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-11 08:28:14',-6.93514000,107.62137000,55,NULL,'2026-12-11 17:13:58',-6.93514000,107.62137000,59,NULL,'Terlambat','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(53,4,1,2,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-11 13:04:36',-6.94276000,107.62847000,24,NULL,'2026-12-11 21:02:24',-6.94276000,107.62847000,28,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(54,5,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-11 07:50:47',-6.93502000,107.62137000,31,NULL,'2026-12-11 17:16:37',-6.93502000,107.62137000,35,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(55,6,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-11 07:51:58',-6.93498000,107.62137000,38,NULL,'2026-12-11 17:17:50',-6.93498000,107.62137000,42,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(56,1,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-12 07:58:10',-6.94288000,107.62850000,12,NULL,'2026-12-12 17:13:50',-6.94288000,107.62850000,16,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(57,3,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-12 07:49:32',-6.94280000,107.62850000,26,NULL,'2026-12-12 17:15:16',-6.94280000,107.62850000,30,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(58,4,1,2,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-12 13:05:43',-6.94276000,107.62850000,33,NULL,'2026-12-12 21:03:29',-6.94276000,107.62850000,37,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(59,5,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-12 07:51:54',-6.93502000,107.62140000,40,NULL,'2026-12-12 17:17:42',-6.93502000,107.62140000,44,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(60,6,2,1,'Kendala lalu lintas pagi','2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-12 08:33:05',-6.93498000,107.62140000,47,NULL,'2026-12-12 17:03:55',-6.93498000,107.62140000,51,NULL,'Terlambat','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(61,2,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-14 07:49:28',-6.93514000,107.62143000,28,NULL,'2026-12-14 17:15:08',-6.93514000,107.62143000,32,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(62,3,1,1,'Kendala lalu lintas pagi','2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-14 08:31:39',-6.94280000,107.62853000,35,NULL,'2026-12-14 17:16:21',-6.94280000,107.62853000,39,NULL,'Terlambat','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(63,4,1,2,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-14 13:06:50',-6.94276000,107.62853000,42,NULL,'2026-12-14 21:04:34',-6.94276000,107.62853000,46,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(64,5,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-14 07:52:01',-6.93502000,107.62143000,49,NULL,'2026-12-14 17:03:47',-6.93502000,107.62143000,53,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(65,6,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-14 07:53:12',-6.93498000,107.62143000,56,NULL,'2026-12-14 17:04:00',-6.93498000,107.62143000,60,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(66,1,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-15 07:49:24',-6.94288000,107.62847000,30,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(67,2,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-15 07:50:35',-6.93514000,107.62137000,37,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(68,3,1,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-15 07:51:46',-6.94280000,107.62847000,44,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(69,5,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-15 07:53:08',-6.93502000,107.62137000,13,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL),(70,6,2,1,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39','2026-12-15 07:54:19',-6.93498000,107.62137000,20,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','valid','127.0.0.1','Mozilla/5.0 (Mobile)',NULL);
/*!40000 ALTER TABLE `attendances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `resource_type` varchar(100) NOT NULL,
  `resource_id` varchar(64) DEFAULT NULL,
  `before_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`before_values`)),
  `after_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`after_values`)),
  `reason` text DEFAULT NULL,
  `request_id` varchar(64) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_actor` (`actor_user_id`),
  KEY `idx_audit_resource` (`resource_type`,`resource_id`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_histories`
--

DROP TABLE IF EXISTS `customer_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `activity` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `customer_histories_customer_id_foreign` (`customer_id`),
  KEY `customer_histories_user_id_foreign` (`user_id`),
  CONSTRAINT `customer_histories_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_histories`
--

LOCK TABLES `customer_histories` WRITE;
/*!40000 ALTER TABLE `customer_histories` DISABLE KEYS */;
INSERT INTO `customer_histories` VALUES (1,3,1,'Order Created','Pesanan ORD-202608-0001 (BCM Fun Run 2026) — 120 pcs.','2026-12-15 03:33:44'),(2,6,1,'Order Created','Pesanan ORD-202609-0001 (Priangan U-17 Home Kit) — 36 pcs.','2026-12-15 03:33:44'),(3,7,1,'Order Created','Pesanan ORD-202610-0001 (Sinergi Gathering 2026) — 100 pcs.','2026-12-15 03:33:44'),(4,5,1,'Order Created','Pesanan ORD-202611-0001 (Gowes Citarum Jersey Pro) — 40 pcs.','2026-12-15 03:33:44'),(5,1,1,'Order Created','Pesanan ORD-202612-0001 (FC Garuda Liga Nusantara) — 30 pcs.','2026-12-15 03:33:44'),(6,2,1,'Order Created','Pesanan ORD-202612-0002 (Nusantara Five Pro Roster) — 25 pcs.','2026-12-15 03:33:44'),(7,8,1,'Order Created','Pesanan ORD-202612-0003 (Bintang Timur Futsal Away) — 24 pcs.','2026-12-15 03:33:44'),(8,4,1,'Order Created','Pesanan ORD-202612-0004 (Basket SMAN 8 Putra) — 18 pcs.','2026-12-15 03:33:44'),(9,3,1,'Order Created','Pesanan ORD-202612-0005 (BCM Badminton Club) — 100 pcs.','2026-12-15 03:33:44'),(10,6,1,'Order Created','Pesanan ORD-202612-0006 (Priangan Away Kit 2027) — 32 pcs.','2026-12-15 03:33:44'),(11,5,1,'Order Created','Pesanan ORD-202612-0007 (Gowes Citarum New Year) — 16 pcs.','2026-12-15 03:33:44'),(12,7,1,'Order Created','Pesanan ORD-202612-0008 (Sinergi Futsal Divisi IT) — 15 pcs.','2026-12-15 03:33:44'),(13,1,1,'Order Created','Pesanan ORD-202601-0001 (FC Garuda Pra-Musim 2026) — 28 pcs.','2026-12-15 03:47:39'),(14,4,1,'Order Created','Pesanan ORD-202601-0002 (Futsal SMAN 8 Angkatan 26) — 20 pcs.','2026-12-15 03:47:39'),(15,2,1,'Order Created','Pesanan ORD-202602-0001 (Nusantara Five Spring Split) — 30 pcs.','2026-12-15 03:47:39'),(16,5,1,'Order Created','Pesanan ORD-202602-0002 (Gowes Citarum Touring Series) — 26 pcs.','2026-12-15 03:47:39'),(17,3,1,'Order Created','Pesanan ORD-202603-0001 (BCM Sport Week 2026) — 110 pcs.','2026-12-15 03:47:39'),(18,8,1,'Order Created','Pesanan ORD-202603-0002 (Bintang Timur Junior Cup) — 18 pcs.','2026-12-15 03:47:39'),(19,6,1,'Order Created','Pesanan ORD-202604-0001 (Priangan U-15 Training Kit) — 42 pcs.','2026-12-15 03:47:39'),(20,7,1,'Order Created','Pesanan ORD-202604-0002 (Sinergi Badminton Team) — 22 pcs.','2026-12-15 03:47:39'),(21,1,1,'Order Created','Pesanan ORD-202605-0001 (FC Garuda Away Edition) — 34 pcs.','2026-12-15 03:47:39'),(22,4,1,'Order Created','Pesanan ORD-202605-0002 (Voli SMAN 8 Putri) — 24 pcs.','2026-12-15 03:47:39'),(23,7,1,'Order Created','Pesanan ORD-202606-0001 (Sinergi Annual Run 2026) — 105 pcs.','2026-12-15 03:47:39'),(24,8,1,'Order Created','Pesanan ORD-202606-0002 (Bintang Timur Home Kit) — 26 pcs.','2026-12-15 03:47:39'),(25,2,1,'Order Created','Pesanan ORD-202607-0001 (Nusantara Five Summer Cup) — 32 pcs.','2026-12-15 03:47:39'),(26,5,1,'Order Created','Pesanan ORD-202607-0002 (Gowes Citarum Weekend Jersey) — 20 pcs.','2026-12-15 03:47:39');
/*!40000 ALTER TABLE `customer_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_name` varchar(255) NOT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `phone` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customers_email_unique` (`email`),
  KEY `customers_company_name_index` (`company_name`),
  KEY `customers_phone_index` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,'FC Garuda Nusantara','Andi Permana','081223456701','andi@fcgaruda.id','Jl. Asia Afrika No. 45, Bandung','Bandung',NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(2,'Nusantara Five Esports','Rian Dewantara','081345678902','rian@nusantarafive.gg','Jl. Kemang Raya No. 18, Jakarta Selatan','Jakarta Selatan',NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(3,'PT Bank Central Mandiri','Siti Halimah','081198765403','siti.halimah@bcm.co.id','Jl. Jenderal Sudirman Kav. 21, Jakarta','Jakarta Pusat',NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(4,'SMA Negeri 8 Bandung','Budi Hartono','081567890104','budi.h@sman8bdg.sch.id','Jl. Solontongan No. 3, Bandung','Bandung',NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(5,'Komunitas Gowes Citarum','Dedi Kurniawan','081789012305','dedi@gowescitarum.org','Jl. Amir Machmud No. 88, Cimahi','Cimahi',NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(6,'Akademi Sepakbola Priangan','Hendra Wijaya','081901234506','hendra@prianganfc.id','Jl. Soekarno Hatta No. 512, Bandung','Bandung',NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(7,'PT Sinergi Logistik Prima','Rina Kusuma','081234509807','rina@sinergilogistik.co.id','Jl. Ahmad Yani No. 12, Bekasi','Bekasi',NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(8,'Futsal Club Bintang Timur','Fajar Pratama','082145678008','fajar@bintangtimurfc.id','Jl. Raya Darmo No. 74, Surabaya','Surabaya',NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `delivery_records`
--

DROP TABLE IF EXISTS `delivery_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `delivery_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `fulfillment_type` varchar(16) NOT NULL,
  `recipient_name` varchar(255) DEFAULT NULL,
  `recipient_phone` varchar(64) DEFAULT NULL,
  `shipping_address` text DEFAULT NULL,
  `courier_name` varchar(120) DEFAULT NULL,
  `shipped_at` datetime DEFAULT NULL,
  `tracking_number` varchar(120) DEFAULT NULL,
  `delivery_status` varchar(32) NOT NULL DEFAULT 'diproses',
  `pickup_person_name` varchar(255) DEFAULT NULL,
  `picked_up_at` datetime DEFAULT NULL,
  `handed_over_by` bigint(20) unsigned DEFAULT NULL,
  `handover_proof_file` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_delivery_order` (`order_id`),
  CONSTRAINT `fk_delivery_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `delivery_records`
--

LOCK TABLES `delivery_records` WRITE;
/*!40000 ALTER TABLE `delivery_records` DISABLE KEYS */;
/*!40000 ALTER TABLE `delivery_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `departments_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,'Manajemen','Direksi dan manajemen operasional',1,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(2,'Produksi & Konveksi','Print, press, pola, jahit, dan QC',1,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(3,'Penjualan & Layanan','Layanan pelanggan dan pemesanan custom',1,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(4,'Keuangan & Administrasi','Penagihan, kas, dan laporan keuangan',1,'2026-12-15 03:47:39','2026-12-15 03:47:39');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `design_approvals`
--

DROP TABLE IF EXISTS `design_approvals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `design_approvals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `design_file_id` bigint(20) unsigned NOT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `design_approvals_order_id_foreign` (`order_id`),
  KEY `design_approvals_design_file_id_foreign` (`design_file_id`),
  KEY `design_approvals_approved_by_foreign` (`approved_by`),
  CONSTRAINT `design_approvals_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `design_approvals_design_file_id_foreign` FOREIGN KEY (`design_file_id`) REFERENCES `design_files` (`id`) ON DELETE CASCADE,
  CONSTRAINT `design_approvals_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `design_approvals`
--

LOCK TABLES `design_approvals` WRITE;
/*!40000 ALTER TABLE `design_approvals` DISABLE KEYS */;
/*!40000 ALTER TABLE `design_approvals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `design_files`
--

DROP TABLE IF EXISTS `design_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `design_files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `version` varchar(255) NOT NULL DEFAULT 'v1',
  `notes` text DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `design_files_order_id_foreign` (`order_id`),
  KEY `design_files_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `design_files_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `design_files_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `design_files`
--

LOCK TABLES `design_files` WRITE;
/*!40000 ALTER TABLE `design_files` DISABLE KEYS */;
/*!40000 ALTER TABLE `design_files` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned DEFAULT NULL,
  `position_id` bigint(20) unsigned DEFAULT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `office_id` bigint(20) unsigned DEFAULT NULL,
  `work_shift_id` bigint(20) unsigned DEFAULT NULL,
  `employee_code` varchar(255) NOT NULL,
  `join_date` date DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employees_employee_code_unique` (`employee_code`),
  UNIQUE KEY `employees_user_id_unique` (`user_id`),
  KEY `employees_office_id_foreign` (`office_id`),
  KEY `employees_work_shift_id_foreign` (`work_shift_id`),
  KEY `employees_role_id_foreign` (`role_id`),
  KEY `employees_position_id_foreign` (`position_id`),
  KEY `employees_department_id_foreign` (`department_id`),
  CONSTRAINT `employees_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_office_id_foreign` FOREIGN KEY (`office_id`) REFERENCES `offices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_position_id_foreign` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `employees_work_shift_id_foreign` FOREIGN KEY (`work_shift_id`) REFERENCES `work_shifts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employees`
--

LOCK TABLES `employees` WRITE;
/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
INSERT INTO `employees` VALUES (1,1,1,2,1,1,1,'EMP-00001','2024-01-10','active',NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(2,2,2,1,1,2,1,'EMP-00002','2023-06-01','active',NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(3,9,11,3,2,1,1,'EMP-00003','2024-05-15','active',NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(4,10,11,4,2,1,2,'EMP-00004','2024-08-01','active',NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(5,19,13,5,4,2,1,'EMP-00005','2025-02-03','active',NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(6,20,8,6,3,2,1,'EMP-00006','2025-04-14','active',NULL,'2026-12-15 03:47:39','2026-12-16 01:55:48'),(7,18,11,7,2,1,1,'EMP-00007','2025-06-02','active',NULL,'2026-12-15 19:49:24','2026-12-15 19:49:24'),(8,21,11,8,2,1,2,'EMP-00008','2025-09-15','active',NULL,'2026-12-15 19:49:24','2026-12-15 19:49:24');
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `invoice_number` varchar(255) NOT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` varchar(255) NOT NULL DEFAULT 'unpaid',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_invoice_number_unique` (`invoice_number`),
  UNIQUE KEY `invoices_order_id_unique` (`order_id`),
  CONSTRAINT `invoices_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,1,'INV-202608-00001','2026-08-05','2026-08-20',16800000.00,'paid','2026-12-15 03:33:44','2026-12-15 03:33:44'),(2,2,'INV-202609-00001','2026-09-10','2026-09-24',6660000.00,'paid','2026-12-15 03:33:44','2026-12-15 03:33:44'),(3,3,'INV-202610-00001','2026-10-08','2026-10-22',14000000.00,'paid','2026-12-15 03:33:44','2026-12-15 03:33:44'),(4,4,'INV-202611-00001','2026-11-12','2026-11-26',7400000.00,'paid','2026-12-15 03:33:44','2026-12-15 03:33:44'),(5,5,'INV-202612-00001','2026-12-01','2026-12-14',5550000.00,'paid','2026-12-15 03:33:44','2026-12-15 03:33:44'),(6,6,'INV-202612-00002','2026-12-03','2026-12-16',4625000.00,'partially_paid','2026-12-15 03:33:44','2026-12-15 03:33:44'),(7,7,'INV-202612-00003','2026-12-05','2026-12-17',4440000.00,'partially_paid','2026-12-15 03:33:44','2026-12-15 03:33:44'),(8,8,'INV-202612-00004','2026-12-07','2026-12-19',2700000.00,'partially_paid','2026-12-15 03:33:44','2026-12-15 03:33:44'),(9,9,'INV-202612-00005','2026-12-09','2026-12-23',14000000.00,'partially_paid','2026-12-15 03:33:44','2026-12-15 03:33:44'),(10,10,'INV-202612-00006','2026-12-11','2026-12-25',5920000.00,'partially_paid','2026-12-15 03:33:44','2026-12-15 03:33:44'),(11,11,'INV-202612-00007','2026-12-13','2026-12-28',2400000.00,'partially_paid','2026-12-15 03:33:44','2026-12-15 03:33:44'),(12,12,'INV-202612-00008','2026-12-15','2026-12-30',2250000.00,'unpaid','2026-12-15 03:33:44','2026-12-15 03:33:44'),(13,13,'INV-202601-00001','2026-01-06','2026-01-20',5180000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39'),(14,14,'INV-202601-00002','2026-01-15','2026-01-29',3000000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39'),(15,15,'INV-202602-00001','2026-02-04','2026-02-18',5550000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39'),(16,16,'INV-202602-00002','2026-02-14','2026-02-27',4810000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39'),(17,17,'INV-202603-00001','2026-03-03','2026-03-19',15400000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39'),(18,18,'INV-202603-00002','2026-03-17','2026-03-30',2700000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39'),(19,19,'INV-202604-00001','2026-04-06','2026-04-20',7770000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39'),(20,20,'INV-202604-00002','2026-04-16','2026-04-29',3300000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39'),(21,21,'INV-202605-00001','2026-05-05','2026-05-19',6290000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39'),(22,22,'INV-202605-00002','2026-05-15','2026-05-29',4440000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39'),(23,23,'INV-202606-00001','2026-06-04','2026-06-20',14700000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39'),(24,24,'INV-202606-00002','2026-06-15','2026-06-29',4810000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39'),(25,25,'INV-202607-00001','2026-07-07','2026-07-21',5920000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39'),(26,26,'INV-202607-00002','2026-07-16','2026-07-30',3000000.00,'paid','2026-12-15 03:47:39','2026-12-15 03:47:39');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `materials`
--

DROP TABLE IF EXISTS `materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `materials` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `materials`
--

LOCK TABLES `materials` WRITE;
/*!40000 ALTER TABLE `materials` DISABLE KEYS */;
/*!40000 ALTER TABLE `materials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_roles_table',1),(2,'0001_01_01_000000_create_users_table',1),(3,'0001_01_01_000001_create_cache_table',1),(4,'0001_01_01_000002_create_jobs_table',1),(5,'2026_06_17_000002_create_employees_table',1),(6,'2026_06_17_000003_create_attendances_table',1),(7,'2026_06_17_000004_create_customers_table',1),(8,'2026_06_17_000005_create_customer_histories_table',1),(9,'2026_06_17_000006_create_product_categories_table',1),(10,'2026_06_17_000007_create_products_table',1),(11,'2026_06_17_000008_create_quotations_table',1),(12,'2026_06_17_000009_create_quotation_items_table',1),(13,'2026_06_17_000010_create_orders_table',1),(14,'2026_06_17_000011_create_order_items_table',1),(15,'2026_06_17_000012_create_order_players_table',1),(16,'2026_06_17_000013_create_design_files_table',1),(17,'2026_06_17_000014_create_design_approvals_table',1),(18,'2026_06_17_000015_create_production_stages_table',1),(19,'2026_06_17_000016_create_production_logs_table',1),(20,'2026_06_17_000017_create_invoices_table',1),(21,'2026_06_17_000018_create_payments_table',1),(22,'2026_06_17_000019_create_notifications_table',1),(23,'2026_06_17_000020_create_activity_logs_table',1),(24,'2026_06_21_123005_create_offices_table',2),(25,'2026_06_21_123005_create_work_shifts_table',2),(26,'2026_06_21_123006_add_office_and_shift_to_employees_table',2),(27,'2026_06_21_123006_refactor_attendances_table',2),(28,'2026_06_23_000001_create_materials_table',3),(29,'2026_06_23_000002_add_production_fields_to_orders_table',3),(30,'2026_06_23_000003_create_production_progress_table',3),(31,'2026_06_23_000004_create_production_progress_histories_table',3),(32,'2026_06_23_100000_create_packages_table',4),(33,'2026_06_23_200000_refactor_custom_orders_table',5),(34,'2026_06_24_055215_add_custom_order_fields_to_orders_table',6),(35,'2026_06_24_061051_create_settings_table',7),(36,'2026_06_24_070001_add_is_active_to_roles_table',8),(37,'2026_06_24_070002_create_positions_table',8),(38,'2026_06_24_070003_create_departments_table',8),(39,'2026_06_24_070004_refactor_employees_table',8);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `notifications_user_id_foreign` (`user_id`),
  CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `offices`
--

DROP TABLE IF EXISTS `offices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `offices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `radius_meter` int(11) NOT NULL DEFAULT 100,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `offices`
--

LOCK TABLES `offices` WRITE;
/*!40000 ALTER TABLE `offices` DISABLE KEYS */;
INSERT INTO `offices` VALUES (1,'Workshop Pusat','Jalan Kalitanjung, Harjamukti, Cirebon, Jawa Barat, 45143, Indonesia',-6.74614000,108.53420100,150,1,'2026-12-15 03:47:39','2026-12-17 01:27:53'),(2,'Kantor Pemasaran','Jalan Kalitanjung, Harjamukti, Cirebon, Jawa Barat, 45143, Indonesia',-6.74614000,108.53420100,100,1,'2026-12-15 03:47:39','2026-12-17 01:28:06');
/*!40000 ALTER TABLE `offices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_attachments`
--

DROP TABLE IF EXISTS `order_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(255) NOT NULL,
  `file_size` bigint(20) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_attachments_order_id_foreign` (`order_id`),
  CONSTRAINT `order_attachments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_attachments`
--

LOCK TABLES `order_attachments` WRITE;
/*!40000 ALTER TABLE `order_attachments` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_item_sizes`
--

DROP TABLE IF EXISTS `order_item_sizes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_item_sizes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_item_id` bigint(20) unsigned NOT NULL,
  `size_label` varchar(32) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_order_item_size` (`order_item_id`,`size_label`),
  CONSTRAINT `fk_order_item_sizes_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_item_sizes`
--

LOCK TABLES `order_item_sizes` WRITE;
/*!40000 ALTER TABLE `order_item_sizes` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_item_sizes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `product_package_id` bigint(20) unsigned DEFAULT NULL,
  `package_code` varchar(64) NOT NULL,
  `package_name` varchar(120) NOT NULL,
  `print_type` varchar(32) NOT NULL,
  `material_type` varchar(16) NOT NULL,
  `material_name` varchar(120) NOT NULL,
  `logo_type` varchar(32) NOT NULL DEFAULT 'none',
  `collar_type` varchar(32) DEFAULT 'none',
  `has_button` tinyint(1) NOT NULL DEFAULT 0,
  `pattern_process` varchar(32) DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `base_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `material_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `logo_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `collar_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `button_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `unit_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `spec_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_players`
--

DROP TABLE IF EXISTS `order_players`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_players` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `player_name` varchar(255) NOT NULL,
  `player_number` varchar(255) DEFAULT NULL,
  `size` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_players_order_id_foreign` (`order_id`),
  CONSTRAINT `order_players_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_players`
--

LOCK TABLES `order_players` WRITE;
/*!40000 ALTER TABLE `order_players` DISABLE KEYS */;
INSERT INTO `order_players` VALUES (1,5,'Andi Permana','10','L','Kapten','2026-12-15 03:33:44','2026-12-15 03:33:44'),(2,5,'Dimas Saputra','7','M','Winger','2026-12-15 03:33:44','2026-12-15 03:33:44'),(3,5,'Reza Mahendra','9','XL','Striker','2026-12-15 03:33:44','2026-12-15 03:33:44'),(4,5,'Bagus Pratama','1','L','Kiper — lengan panjang','2026-12-15 03:33:45','2026-12-15 03:33:45'),(5,5,'Ilham Fauzi','4','M','Bek Tengah','2026-12-15 03:33:45','2026-12-15 03:33:45'),(6,6,'Rian \"KAZE\"','01','L','IGL','2026-12-15 03:33:45','2026-12-15 03:33:45'),(7,6,'Daffa \"VEX\"','07','M','Duelist','2026-12-15 03:33:45','2026-12-15 03:33:45'),(8,6,'Kevin \"SORA\"','11','XL','Controller','2026-12-15 03:33:45','2026-12-15 03:33:45'),(9,6,'Alif \"RAVEN\"','23','L','Initiator','2026-12-15 03:33:45','2026-12-15 03:33:45'),(10,6,'Bima \"NICO\"','99','M','Sentinel','2026-12-15 03:33:45','2026-12-15 03:33:45'),(11,7,'Fajar Pratama','8','L','Anchor','2026-12-15 03:33:45','2026-12-15 03:33:45'),(12,7,'Yoga Wibowo','12','M','Flank','2026-12-15 03:33:45','2026-12-15 03:33:45'),(13,7,'Rizky Aditya','10','L','Pivot','2026-12-15 03:33:45','2026-12-15 03:33:45'),(14,7,'Hafiz Nugroho','20','XL','Kiper','2026-12-15 03:33:45','2026-12-15 03:33:45');
/*!40000 ALTER TABLE `order_players` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_production_stages`
--

DROP TABLE IF EXISTS `order_production_stages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_production_stages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `stage_id` bigint(20) unsigned NOT NULL,
  `stage_code` varchar(64) NOT NULL,
  `stage_name` varchar(120) NOT NULL,
  `sequence` int(11) NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'menunggu',
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `executed_by` bigint(20) unsigned DEFAULT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `pattern_process` varchar(32) DEFAULT NULL,
  `work_notes` text DEFAULT NULL,
  `revision_notes` text DEFAULT NULL,
  `evidence_file` varchar(255) DEFAULT NULL,
  `override_reason` text DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_order_prod_stage` (`order_id`,`stage_id`),
  KEY `idx_ops_status` (`status`),
  KEY `idx_ops_assigned` (`assigned_to`),
  KEY `fk_ops_stage` (`stage_id`),
  CONSTRAINT `fk_ops_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ops_stage` FOREIGN KEY (`stage_id`) REFERENCES `production_stages` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=262 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_production_stages`
--

LOCK TABLES `order_production_stages` WRITE;
/*!40000 ALTER TABLE `order_production_stages` DISABLE KEYS */;
INSERT INTO `order_production_stages` VALUES (1,1,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(2,1,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(3,1,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(4,1,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(5,1,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(6,1,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(7,1,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(8,1,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(9,1,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(10,2,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(11,2,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(12,2,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(13,2,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(14,2,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(15,2,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(16,2,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(17,2,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(18,2,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(19,3,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(20,3,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(21,3,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(22,3,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(23,3,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(24,3,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(25,3,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(26,3,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(27,3,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(28,4,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(29,4,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(30,4,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(31,4,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(32,4,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(33,4,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(34,4,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(35,4,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(36,4,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(37,5,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(38,5,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(39,5,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(40,5,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(41,5,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(42,5,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(43,5,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(44,5,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(45,5,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'diproses',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(46,6,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(47,6,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(48,6,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(49,6,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(50,6,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(51,6,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(52,6,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(53,6,6,'finishing_qc','Finishing dan QC',8,'diproses',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(54,6,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(55,7,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(56,7,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(57,7,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(58,7,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(59,7,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(60,7,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(61,7,5,'jahit','Jahit',7,'diproses',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(62,7,6,'finishing_qc','Finishing dan QC',8,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(63,7,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(64,8,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(65,8,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(66,8,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(67,8,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(68,8,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(69,8,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(70,8,5,'jahit','Jahit',7,'diproses',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(71,8,6,'finishing_qc','Finishing dan QC',8,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(72,8,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(73,9,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(74,9,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(75,9,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(76,9,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(77,9,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(78,9,4,'pola','Pola',6,'diproses',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(79,9,5,'jahit','Jahit',7,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(80,9,6,'finishing_qc','Finishing dan QC',8,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(81,9,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(82,10,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(83,10,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(84,10,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(85,10,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(86,10,3,'press','Press',5,'diproses',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(87,10,4,'pola','Pola',6,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(88,10,5,'jahit','Jahit',7,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(89,10,6,'finishing_qc','Finishing dan QC',8,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(90,10,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(91,11,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(92,11,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(93,11,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(94,11,2,'print_sublime','Print Sublime',4,'diproses',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(95,11,3,'press','Press',5,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(96,11,4,'pola','Pola',6,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(97,11,5,'jahit','Jahit',7,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(98,11,6,'finishing_qc','Finishing dan QC',8,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(99,11,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(100,12,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:33:44',NULL,'2026-12-15 10:33:44',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(101,12,10,'desain','Desain',2,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(102,12,11,'layouting','Layouting dan Verifikasi Data',3,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(103,12,2,'print_sublime','Print Sublime',4,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(104,12,3,'press','Press',5,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(105,12,4,'pola','Pola',6,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(106,12,5,'jahit','Jahit',7,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(107,12,6,'finishing_qc','Finishing dan QC',8,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(108,12,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'menunggu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(109,13,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(110,13,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(111,13,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(112,13,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(113,13,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(114,13,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(115,13,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(116,13,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(117,13,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(118,14,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(119,14,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(120,14,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(121,14,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(122,14,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(123,14,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(124,14,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(125,14,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(126,14,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(127,15,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(128,15,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(129,15,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(130,15,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(131,15,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(132,15,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(133,15,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(134,15,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(135,15,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(136,16,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(137,16,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(138,16,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(139,16,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(140,16,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(141,16,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(142,16,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(143,16,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(144,16,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(145,17,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(146,17,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(147,17,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(148,17,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(149,17,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(150,17,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(151,17,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(152,17,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(153,17,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(154,18,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(155,18,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(156,18,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(157,18,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(158,18,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(159,18,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(160,18,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(161,18,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(162,18,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(163,19,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(164,19,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(165,19,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(166,19,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(167,19,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(168,19,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(169,19,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(170,19,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(171,19,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(172,20,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(173,20,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(174,20,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(175,20,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(176,20,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(177,20,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(178,20,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(179,20,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(180,20,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(181,21,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(182,21,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(183,21,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(184,21,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(185,21,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(186,21,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(187,21,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(188,21,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(189,21,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(190,22,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(191,22,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(192,22,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(193,22,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(194,22,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(195,22,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(196,22,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(197,22,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(198,22,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(199,23,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(200,23,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(201,23,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(202,23,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(203,23,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(204,23,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(205,23,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(206,23,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(207,23,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(208,24,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(209,24,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(210,24,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(211,24,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(212,24,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(213,24,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(214,24,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(215,24,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(216,24,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(217,25,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(218,25,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(219,25,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(220,25,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(221,25,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(222,25,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(223,25,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(224,25,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(225,25,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(226,26,9,'input_pesanan','Input Pesanan',1,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(227,26,10,'desain','Desain',2,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(228,26,11,'layouting','Layouting dan Verifikasi Data',3,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(229,26,2,'print_sublime','Print Sublime',4,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(230,26,3,'press','Press',5,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(231,26,4,'pola','Pola',6,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(232,26,5,'jahit','Jahit',7,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(233,26,6,'finishing_qc','Finishing dan QC',8,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(234,26,12,'pengiriman_pickup','Pengiriman atau Pickup',9,'disetujui',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 10:47:39',NULL,'2026-12-15 10:47:39',1,'2026-12-18 09:18:26','2026-12-18 09:18:26');
/*!40000 ALTER TABLE `order_production_stages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `kode_order` varchar(255) NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `customer_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`customer_snapshot`)),
  `nama_team` varchar(255) DEFAULT NULL,
  `bahan` varchar(255) DEFAULT NULL,
  `qty_esti` int(11) NOT NULL DEFAULT 0,
  `qty_tink` int(11) NOT NULL DEFAULT 0,
  `package_id` bigint(20) unsigned DEFAULT NULL,
  `subtotal_items` decimal(15,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `additional_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_tagihan` decimal(15,2) NOT NULL DEFAULT 0.00,
  `dp` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sisa_tagihan` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status_pembayaran` enum('Belum DP','DP','Lunas') NOT NULL DEFAULT 'Belum DP',
  `status_produksi` varchar(255) NOT NULL DEFAULT 'Antrian',
  `source` varchar(255) NOT NULL DEFAULT 'Backoffice',
  `jenis_apparel` varchar(255) DEFAULT NULL,
  `target_penggunaan` date DEFAULT NULL,
  `budget_perkiraan` decimal(15,2) DEFAULT NULL,
  `tanggal_masuk` date NOT NULL,
  `deadline` date NOT NULL,
  `catatan` text DEFAULT NULL,
  `lokasi_produksi` varchar(255) DEFAULT 'Kantor Produksi',
  `designer_id` bigint(20) unsigned DEFAULT NULL,
  `operator_print_id` bigint(20) unsigned DEFAULT NULL,
  `penjahit_id` bigint(20) unsigned DEFAULT NULL,
  `qc_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_order_number_unique` (`kode_order`),
  KEY `orders_customer_id_foreign` (`customer_id`),
  KEY `orders_package_id_foreign` (`package_id`),
  KEY `idx_orders_prod_deadline` (`status_produksi`,`deadline`,`tanggal_masuk`),
  KEY `orders_designer_id_foreign` (`designer_id`),
  KEY `orders_operator_print_id_foreign` (`operator_print_id`),
  KEY `orders_penjahit_id_foreign` (`penjahit_id`),
  KEY `orders_qc_id_foreign` (`qc_id`),
  CONSTRAINT `orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `orders_designer_id_foreign` FOREIGN KEY (`designer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_operator_print_id_foreign` FOREIGN KEY (`operator_print_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_package_id_foreign` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_penjahit_id_foreign` FOREIGN KEY (`penjahit_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_qc_id_foreign` FOREIGN KEY (`qc_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,'ORD-202608-0001',3,'{\"company_name\": \"PT Bank Central Mandiri\", \"contact_person\": \"Siti Halimah\", \"phone\": \"081198765403\", \"email\": \"siti.halimah@bcm.co.id\", \"address\": \"Jl. Jenderal Sudirman Kav. 21, Jakarta\", \"city\": \"Jakarta Pusat\"}','BCM Fun Run 2026','Dryfit Brazil Premium',120,0,3,0.00,0.00,0.00,16800000.00,8400000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Running',NULL,NULL,'2026-08-05','2026-08-20','Kaos lari acara HUT perusahaan, full sublimasi biru dongker.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(2,'ORD-202609-0001',6,'{\"company_name\": \"Akademi Sepakbola Priangan\", \"contact_person\": \"Hendra Wijaya\", \"phone\": \"081901234506\", \"email\": \"hendra@prianganfc.id\", \"address\": \"Jl. Soekarno Hatta No. 512, Bandung\", \"city\": \"Bandung\"}','Priangan U-17 Home Kit','Dryfit Anti-UV',36,0,2,0.00,0.00,0.00,6660000.00,3330000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Sepakbola',NULL,NULL,'2026-09-10','2026-09-24','Setelan home jersey + celana, nomor punggung & nama pemain.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(3,'ORD-202610-0001',7,'{\"company_name\": \"PT Sinergi Logistik Prima\", \"contact_person\": \"Rina Kusuma\", \"phone\": \"081234509807\", \"email\": \"rina@sinergilogistik.co.id\", \"address\": \"Jl. Ahmad Yani No. 12, Bekasi\", \"city\": \"Bekasi\"}','Sinergi Gathering 2026','Dryfit Milano',100,0,3,0.00,0.00,0.00,14000000.00,7000000.00,0.00,'Lunas','Selesai','Admin Panel','Polo & Jersey Team',NULL,NULL,'2026-10-08','2026-10-22','Seragam gathering divisi operasional Bekasi.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(4,'ORD-202611-0001',5,'{\"company_name\": \"Komunitas Gowes Citarum\", \"contact_person\": \"Dedi Kurniawan\", \"phone\": \"081789012305\", \"email\": \"dedi@gowescitarum.org\", \"address\": \"Jl. Amir Machmud No. 88, Cimahi\", \"city\": \"Cimahi\"}','Gowes Citarum Jersey Pro','Dryfit Aero Mesh',40,0,2,0.00,0.00,0.00,7400000.00,3700000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Sepeda',NULL,NULL,'2026-11-12','2026-11-26','Kantong belakang 3 slot + resleting full YKK.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(5,'ORD-202612-0001',1,'{\"company_name\": \"FC Garuda Nusantara\", \"contact_person\": \"Andi Permana\", \"phone\": \"081223456701\", \"email\": \"andi@fcgaruda.id\", \"address\": \"Jl. Asia Afrika No. 45, Bandung\", \"city\": \"Bandung\"}','FC Garuda Liga Nusantara','Dryfit Anti-UV Emboss',30,0,2,0.00,0.00,0.00,5550000.00,3000000.00,0.00,'Lunas','Siap Kirim','Admin Panel','Jersey Sepakbola',NULL,NULL,'2026-12-01','2026-12-14','Prioritas turnamen akhir pekan, paket sudah QC.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(6,'ORD-202612-0002',2,'{\"company_name\": \"Nusantara Five Esports\", \"contact_person\": \"Rian Dewantara\", \"phone\": \"081345678902\", \"email\": \"rian@nusantarafive.gg\", \"address\": \"Jl. Kemang Raya No. 18, Jakarta Selatan\", \"city\": \"Jakarta Selatan\"}','Nusantara Five Pro Roster','Dryfit Milano Premium',25,0,2,0.00,0.00,0.00,4625000.00,2500000.00,2125000.00,'DP','Finish','Admin Panel','Jersey Esports',NULL,NULL,'2026-12-03','2026-12-16','Kerah V-neck custom, logo sponsor depan & lengan.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(7,'ORD-202612-0003',8,'{\"company_name\": \"Futsal Club Bintang Timur\", \"contact_person\": \"Fajar Pratama\", \"phone\": \"082145678008\", \"email\": \"fajar@bintangtimurfc.id\", \"address\": \"Jl. Raya Darmo No. 74, Surabaya\", \"city\": \"Surabaya\"}','Bintang Timur Futsal Away','Dryfit Benzema',24,0,2,0.00,0.00,0.00,4440000.00,2220000.00,2220000.00,'DP','Jahit','Admin Panel','Jersey Futsal',NULL,NULL,'2026-12-05','2026-12-17','Warna putih aksen biru navy, include 2 jersey kiper.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(8,'ORD-202612-0004',4,'{\"company_name\": \"SMA Negeri 8 Bandung\", \"contact_person\": \"Budi Hartono\", \"phone\": \"081567890104\", \"email\": \"budi.h@sman8bdg.sch.id\", \"address\": \"Jl. Solontongan No. 3, Bandung\", \"city\": \"Bandung\"}','Basket SMAN 8 Putra','Dryfit Waffle',18,0,1,0.00,0.00,0.00,2700000.00,1500000.00,1200000.00,'DP','Jahit','Admin Panel','Jersey Basket',NULL,NULL,'2026-12-07','2026-12-19','Singlet basket reversible biru & putih.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(9,'ORD-202612-0005',3,'{\"company_name\": \"PT Bank Central Mandiri\", \"contact_person\": \"Siti Halimah\", \"phone\": \"081198765403\", \"email\": \"siti.halimah@bcm.co.id\", \"address\": \"Jl. Jenderal Sudirman Kav. 21, Jakarta\", \"city\": \"Jakarta Pusat\"}','BCM Badminton Club','Dryfit Anti-UV',100,0,3,0.00,0.00,0.00,14000000.00,7000000.00,7000000.00,'DP','Pola','Admin Panel','Jersey Badminton',NULL,NULL,'2026-12-09','2026-12-23','Ukuran S sampai XXXL sesuai rekap HRD.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(10,'ORD-202612-0006',6,'{\"company_name\": \"Akademi Sepakbola Priangan\", \"contact_person\": \"Hendra Wijaya\", \"phone\": \"081901234506\", \"email\": \"hendra@prianganfc.id\", \"address\": \"Jl. Soekarno Hatta No. 512, Bandung\", \"city\": \"Bandung\"}','Priangan Away Kit 2027','Dryfit Milano',32,0,2,0.00,0.00,0.00,5920000.00,3000000.00,2920000.00,'DP','Press','Admin Panel','Jersey Sepakbola',NULL,NULL,'2026-12-11','2026-12-25','Motif geometris hijau tosca.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(11,'ORD-202612-0007',5,'{\"company_name\": \"Komunitas Gowes Citarum\", \"contact_person\": \"Dedi Kurniawan\", \"phone\": \"081789012305\", \"email\": \"dedi@gowescitarum.org\", \"address\": \"Jl. Amir Machmud No. 88, Cimahi\", \"city\": \"Cimahi\"}','Gowes Citarum New Year','Dryfit Aero Mesh',16,0,1,0.00,0.00,0.00,2400000.00,1200000.00,1200000.00,'DP','Print','Admin Panel','Jersey Sepeda',NULL,NULL,'2026-12-13','2026-12-28','Reflektor belakang untuk gowes malam.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(12,'ORD-202612-0008',7,'{\"company_name\": \"PT Sinergi Logistik Prima\", \"contact_person\": \"Rina Kusuma\", \"phone\": \"081234509807\", \"email\": \"rina@sinergilogistik.co.id\", \"address\": \"Jl. Ahmad Yani No. 12, Bekasi\", \"city\": \"Bekasi\"}','Sinergi Futsal Divisi IT','Dryfit Milano',15,0,1,0.00,0.00,0.00,2250000.00,0.00,2250000.00,'Belum DP','Antrian','Admin Panel','Jersey Futsal',NULL,NULL,'2026-12-15','2026-12-30','Menunggu konfirmasi DP dari tim keuangan klien.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(13,'ORD-202601-0001',1,'{\"company_name\": \"FC Garuda Nusantara\", \"contact_person\": \"Andi Permana\", \"phone\": \"081223456701\", \"email\": \"andi@fcgaruda.id\", \"address\": \"Jl. Asia Afrika No. 45, Bandung\", \"city\": \"Bandung\"}','FC Garuda Pra-Musim 2026','Dryfit Anti-UV',28,0,2,0.00,0.00,0.00,5180000.00,2600000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Sepakbola',NULL,NULL,'2026-01-06','2026-01-20','Jersey latihan pra-musim warna biru putih.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(14,'ORD-202601-0002',4,'{\"company_name\": \"SMA Negeri 8 Bandung\", \"contact_person\": \"Budi Hartono\", \"phone\": \"081567890104\", \"email\": \"budi.h@sman8bdg.sch.id\", \"address\": \"Jl. Solontongan No. 3, Bandung\", \"city\": \"Bandung\"}','Futsal SMAN 8 Angkatan 26','Dryfit Milano',20,0,1,0.00,0.00,0.00,3000000.00,1500000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Futsal',NULL,NULL,'2026-01-15','2026-01-29','Setelan futsal turnamen antar SMA Bandung.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(15,'ORD-202602-0001',2,'{\"company_name\": \"Nusantara Five Esports\", \"contact_person\": \"Rian Dewantara\", \"phone\": \"081345678902\", \"email\": \"rian@nusantarafive.gg\", \"address\": \"Jl. Kemang Raya No. 18, Jakarta Selatan\", \"city\": \"Jakarta Selatan\"}','Nusantara Five Spring Split','Dryfit Milano Premium',30,0,2,0.00,0.00,0.00,5550000.00,2800000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Esports',NULL,NULL,'2026-02-04','2026-02-18','Jersey resmi turnamen Spring Split + nama nickname.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(16,'ORD-202602-0002',5,'{\"company_name\": \"Komunitas Gowes Citarum\", \"contact_person\": \"Dedi Kurniawan\", \"phone\": \"081789012305\", \"email\": \"dedi@gowescitarum.org\", \"address\": \"Jl. Amir Machmud No. 88, Cimahi\", \"city\": \"Cimahi\"}','Gowes Citarum Touring Series','Dryfit Aero Mesh',26,0,2,0.00,0.00,0.00,4810000.00,2400000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Sepeda',NULL,NULL,'2026-02-14','2026-02-27','Resleting full depan & kantong belakang.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(17,'ORD-202603-0001',3,'{\"company_name\": \"PT Bank Central Mandiri\", \"contact_person\": \"Siti Halimah\", \"phone\": \"081198765403\", \"email\": \"siti.halimah@bcm.co.id\", \"address\": \"Jl. Jenderal Sudirman Kav. 21, Jakarta\", \"city\": \"Jakarta Pusat\"}','BCM Sport Week 2026','Dryfit Brazil Premium',110,0,3,0.00,0.00,0.00,15400000.00,7700000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Olahraga',NULL,NULL,'2026-03-03','2026-03-19','Pengadaan seragam pekan olahraga kantor pusat.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(18,'ORD-202603-0002',8,'{\"company_name\": \"Futsal Club Bintang Timur\", \"contact_person\": \"Fajar Pratama\", \"phone\": \"082145678008\", \"email\": \"fajar@bintangtimurfc.id\", \"address\": \"Jl. Raya Darmo No. 74, Surabaya\", \"city\": \"Surabaya\"}','Bintang Timur Junior Cup','Dryfit Benzema',18,0,1,0.00,0.00,0.00,2700000.00,1350000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Futsal',NULL,NULL,'2026-03-17','2026-03-30','Jersey tim junior kategori U-15.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(19,'ORD-202604-0001',6,'{\"company_name\": \"Akademi Sepakbola Priangan\", \"contact_person\": \"Hendra Wijaya\", \"phone\": \"081901234506\", \"email\": \"hendra@prianganfc.id\", \"address\": \"Jl. Soekarno Hatta No. 512, Bandung\", \"city\": \"Bandung\"}','Priangan U-15 Training Kit','Dryfit Anti-UV',42,0,2,0.00,0.00,0.00,7770000.00,3900000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Sepakbola',NULL,NULL,'2026-04-06','2026-04-20','Seragam latihan rutin akademi.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(20,'ORD-202604-0002',7,'{\"company_name\": \"PT Sinergi Logistik Prima\", \"contact_person\": \"Rina Kusuma\", \"phone\": \"081234509807\", \"email\": \"rina@sinergilogistik.co.id\", \"address\": \"Jl. Ahmad Yani No. 12, Bekasi\", \"city\": \"Bekasi\"}','Sinergi Badminton Team','Dryfit Milano',22,0,1,0.00,0.00,0.00,3300000.00,1650000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Badminton',NULL,NULL,'2026-04-16','2026-04-29','Kerah shanghai dengan logo perusahaan di dada kiri.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(21,'ORD-202605-0001',1,'{\"company_name\": \"FC Garuda Nusantara\", \"contact_person\": \"Andi Permana\", \"phone\": \"081223456701\", \"email\": \"andi@fcgaruda.id\", \"address\": \"Jl. Asia Afrika No. 45, Bandung\", \"city\": \"Bandung\"}','FC Garuda Away Edition','Dryfit Anti-UV Emboss',34,0,2,0.00,0.00,0.00,6290000.00,3200000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Sepakbola',NULL,NULL,'2026-05-05','2026-05-19','Edisi tandang warna putih emas.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(22,'ORD-202605-0002',4,'{\"company_name\": \"SMA Negeri 8 Bandung\", \"contact_person\": \"Budi Hartono\", \"phone\": \"081567890104\", \"email\": \"budi.h@sman8bdg.sch.id\", \"address\": \"Jl. Solontongan No. 3, Bandung\", \"city\": \"Bandung\"}','Voli SMAN 8 Putri','Dryfit Milano',24,0,2,0.00,0.00,0.00,4440000.00,2220000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Voli',NULL,NULL,'2026-05-15','2026-05-29','Cutting slimfit putri, nomor dada & punggung.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(23,'ORD-202606-0001',7,'{\"company_name\": \"PT Sinergi Logistik Prima\", \"contact_person\": \"Rina Kusuma\", \"phone\": \"081234509807\", \"email\": \"rina@sinergilogistik.co.id\", \"address\": \"Jl. Ahmad Yani No. 12, Bekasi\", \"city\": \"Bekasi\"}','Sinergi Annual Run 2026','Dryfit Brazil Premium',105,0,3,0.00,0.00,0.00,14700000.00,7350000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Running',NULL,NULL,'2026-06-04','2026-06-20','Kaos lari 5K & 10K event tahunan Bekasi.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(24,'ORD-202606-0002',8,'{\"company_name\": \"Futsal Club Bintang Timur\", \"contact_person\": \"Fajar Pratama\", \"phone\": \"082145678008\", \"email\": \"fajar@bintangtimurfc.id\", \"address\": \"Jl. Raya Darmo No. 74, Surabaya\", \"city\": \"Surabaya\"}','Bintang Timur Home Kit','Dryfit Benzema',26,0,2,0.00,0.00,0.00,4810000.00,2400000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Futsal',NULL,NULL,'2026-06-15','2026-06-29','Warna merah marun motif garis diagonal.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(25,'ORD-202607-0001',2,'{\"company_name\": \"Nusantara Five Esports\", \"contact_person\": \"Rian Dewantara\", \"phone\": \"081345678902\", \"email\": \"rian@nusantarafive.gg\", \"address\": \"Jl. Kemang Raya No. 18, Jakarta Selatan\", \"city\": \"Jakarta Selatan\"}','Nusantara Five Summer Cup','Dryfit Anti-UV',32,0,2,0.00,0.00,0.00,5920000.00,3000000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Esports',NULL,NULL,'2026-07-07','2026-07-21','Edisi khusus turnamen pertengahan tahun.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(26,'ORD-202607-0002',5,'{\"company_name\": \"Komunitas Gowes Citarum\", \"contact_person\": \"Dedi Kurniawan\", \"phone\": \"081789012305\", \"email\": \"dedi@gowescitarum.org\", \"address\": \"Jl. Amir Machmud No. 88, Cimahi\", \"city\": \"Cimahi\"}','Gowes Citarum Weekend Jersey','Dryfit Aero Mesh',20,0,1,0.00,0.00,0.00,3000000.00,1500000.00,0.00,'Lunas','Selesai','Admin Panel','Jersey Sepeda',NULL,NULL,'2026-07-16','2026-07-30','Desain santai komunitas weekend ride.','Kantor Produksi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 03:47:39','2026-12-15 03:47:39');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `packages`
--

DROP TABLE IF EXISTS `packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `packages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `packages`
--

LOCK TABLES `packages` WRITE;
/*!40000 ALTER TABLE `packages` DISABLE KEYS */;
INSERT INTO `packages` VALUES (1,'Paket Starter (Dryfit Milano)','Minimal 12 pcs, bahan Dryfit Milano, desain template standar, estimasi Rp 150.000/pcs.',1,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(2,'Paket Pro (Anti-UV Full Custom)','Minimal 24 pcs, bahan Premium Anti-UV, gratis desain custom + nama & nomor punggung, estimasi Rp 185.000/pcs.',1,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(3,'Paket Business (Korporasi & Akademi)','Minimal 100 pcs, custom desain bebas revisi, prioritas produksi, estimasi Rp 140.000/pcs.',1,'2026-12-15 03:33:44','2026-12-15 03:33:44'),(4,'Paket Silver','Half Print Rp130.000 / Full Print Rp150.000. Bahan Tipe A (+Rp0) & Tipe B (+Rp10.000). Opsi Logo Bordir (+Rp10.000).',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(5,'Paket Gold','Half Print Rp175.000 / Full Print Rp200.000. Bahan Tipe A/B, Logo Rubber (+Rp25.000), Kerah Wangky & Kancing.',1,'2026-12-18 09:18:26','2026-12-18 09:18:26');
/*!40000 ALTER TABLE `packages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint(20) unsigned NOT NULL,
  `payment_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(255) NOT NULL,
  `reference_number` varchar(255) DEFAULT NULL,
  `proof_file` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payments_invoice_id_foreign` (`invoice_id`),
  CONSTRAINT `payments_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,1,'2026-08-05',8400000.00,'bank_transfer','DP-ORD-202608-0001',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:33:44','2026-12-15 03:33:44'),(2,1,'2026-08-18',8400000.00,'bank_transfer','LUNAS-ORD-202608-0001',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:33:44','2026-12-15 03:33:44'),(3,2,'2026-09-10',3330000.00,'bank_transfer','DP-ORD-202609-0001',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:33:44','2026-12-15 03:33:44'),(4,2,'2026-09-23',3330000.00,'bank_transfer','LUNAS-ORD-202609-0001',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:33:44','2026-12-15 03:33:44'),(5,3,'2026-10-08',7000000.00,'bank_transfer','DP-ORD-202610-0001',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:33:44','2026-12-15 03:33:44'),(6,3,'2026-10-21',7000000.00,'bank_transfer','LUNAS-ORD-202610-0001',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:33:44','2026-12-15 03:33:44'),(7,4,'2026-11-12',3700000.00,'ewallet','DP-ORD-202611-0001',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:33:44','2026-12-15 03:33:44'),(8,4,'2026-11-25',3700000.00,'ewallet','LUNAS-ORD-202611-0001',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:33:44','2026-12-15 03:33:44'),(9,5,'2026-12-01',3000000.00,'bank_transfer','DP-ORD-202612-0001',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:33:44','2026-12-15 03:33:44'),(10,5,'2026-12-13',2550000.00,'bank_transfer','LUNAS-ORD-202612-0001',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:33:44','2026-12-15 03:33:44'),(11,6,'2026-12-03',2500000.00,'bank_transfer','DP-ORD-202612-0002',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:33:44','2026-12-15 03:33:44'),(12,7,'2026-12-05',2220000.00,'bank_transfer','DP-ORD-202612-0003',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:33:44','2026-12-15 03:33:44'),(13,8,'2026-12-07',1500000.00,'cash','DP-ORD-202612-0004',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:33:44','2026-12-15 03:33:44'),(14,9,'2026-12-09',7000000.00,'bank_transfer','DP-ORD-202612-0005',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:33:44','2026-12-15 03:33:44'),(15,10,'2026-12-11',3000000.00,'bank_transfer','DP-ORD-202612-0006',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:33:44','2026-12-15 03:33:44'),(16,11,'2026-12-13',1200000.00,'ewallet','DP-ORD-202612-0007',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:33:44','2026-12-15 03:33:44'),(17,13,'2026-01-06',2600000.00,'bank_transfer','DP-ORD-202601-0001',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(18,13,'2026-01-19',2580000.00,'bank_transfer','LUNAS-ORD-202601-0001',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39'),(19,14,'2026-01-15',1500000.00,'cash','DP-ORD-202601-0002',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(20,14,'2026-01-28',1500000.00,'cash','LUNAS-ORD-202601-0002',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39'),(21,15,'2026-02-04',2800000.00,'bank_transfer','DP-ORD-202602-0001',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(22,15,'2026-02-17',2750000.00,'bank_transfer','LUNAS-ORD-202602-0001',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39'),(23,16,'2026-02-14',2400000.00,'ewallet','DP-ORD-202602-0002',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(24,16,'2026-02-26',2410000.00,'ewallet','LUNAS-ORD-202602-0002',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39'),(25,17,'2026-03-03',7700000.00,'bank_transfer','DP-ORD-202603-0001',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(26,17,'2026-03-18',7700000.00,'bank_transfer','LUNAS-ORD-202603-0001',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39'),(27,18,'2026-03-17',1350000.00,'bank_transfer','DP-ORD-202603-0002',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(28,18,'2026-03-29',1350000.00,'bank_transfer','LUNAS-ORD-202603-0002',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39'),(29,19,'2026-04-06',3900000.00,'bank_transfer','DP-ORD-202604-0001',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(30,19,'2026-04-19',3870000.00,'bank_transfer','LUNAS-ORD-202604-0001',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39'),(31,20,'2026-04-16',1650000.00,'cash','DP-ORD-202604-0002',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(32,20,'2026-04-28',1650000.00,'cash','LUNAS-ORD-202604-0002',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39'),(33,21,'2026-05-05',3200000.00,'bank_transfer','DP-ORD-202605-0001',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(34,21,'2026-05-18',3090000.00,'bank_transfer','LUNAS-ORD-202605-0001',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39'),(35,22,'2026-05-15',2220000.00,'ewallet','DP-ORD-202605-0002',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(36,22,'2026-05-28',2220000.00,'ewallet','LUNAS-ORD-202605-0002',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39'),(37,23,'2026-06-04',7350000.00,'bank_transfer','DP-ORD-202606-0001',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(38,23,'2026-06-19',7350000.00,'bank_transfer','LUNAS-ORD-202606-0001',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39'),(39,24,'2026-06-15',2400000.00,'bank_transfer','DP-ORD-202606-0002',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(40,24,'2026-06-28',2410000.00,'bank_transfer','LUNAS-ORD-202606-0002',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39'),(41,25,'2026-07-07',3000000.00,'bank_transfer','DP-ORD-202607-0001',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(42,25,'2026-07-20',2920000.00,'bank_transfer','LUNAS-ORD-202607-0001',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39'),(43,26,'2026-07-16',1500000.00,'ewallet','DP-ORD-202607-0002',NULL,'Pembayaran Uang Muka (DP)','2026-12-15 03:47:39','2026-12-15 03:47:39'),(44,26,'2026-07-29',1500000.00,'ewallet','LUNAS-ORD-202607-0002',NULL,'Pelunasan tagihan pesanan','2026-12-15 03:47:39','2026-12-15 03:47:39');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(100) NOT NULL,
  `module` varchar(64) NOT NULL,
  `action` varchar(64) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_security_critical` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permissions_code` (`code`),
  KEY `idx_permissions_module` (`module`)
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'attendance.view','attendance','view','Melihat riwayat absensi karyawan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(2,'attendance.create','attendance','create','Melakukan absensi masuk dan keluar',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(3,'attendance.manage','attendance','manage','Mengelola kantor, shift, dan log absensi',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(4,'customers.view','customers','view','Melihat daftar dan detail pelanggan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(5,'customers.create','customers','create','Menambah pelanggan baru',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(6,'customers.edit','customers','edit','Mengubah data pelanggan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(7,'customers.delete','customers','delete','Menghapus data pelanggan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(8,'orders.view','orders','view','Melihat daftar dan detail pesanan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(9,'orders.create','orders','create','Membuat pesanan manual admin',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(10,'orders.edit','orders','edit','Mengubah pesanan dan item',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(11,'orders.delete','orders','delete','Menghapus pesanan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(12,'orders.export','orders','export','Mengekspor data pesanan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(13,'order_items.edit','order_items','edit','Mengubah item & spesifikasi pesanan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(14,'pricing.view','pricing','view','Melihat konfigurasi paket & harga',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(15,'pricing.manage','pricing','manage','Mengubah master harga paket Silver/Gold & opsi',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(16,'payments.view','payments','view','Melihat faktur dan pembayaran',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(17,'payments.create','payments','create','Mencatat pembayaran dan DP',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(18,'payments.manage','payments','manage','Mengelola faktur dan status tagihan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(19,'production.view','production','view','Melihat monitoring workflow produksi',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(20,'production.assign','production','assign','Menugaskan pegawai pada tahap produksi',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(21,'production.override','production','override','Melakukan override urutan tahap produksi dengan alasan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(22,'production.self_approve','production','self_approve','Izin khusus memverifikasi pekerjaan sendiri (tercatat audit)',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(23,'production_design.submit','production_design','submit','Mengerjakan & submit tahap Desain',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(24,'production_design.verify','production_design','verify','Verifikasi / approve / revisi tahap Desain',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(25,'production_layout.submit','production_layout','submit','Mengerjakan & submit tahap Layouting & Verifikasi Data',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(26,'production_layout.verify','production_layout','verify','Verifikasi / approve / revisi tahap Layouting',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(27,'production_print.submit','production_print','submit','Mengerjakan & submit tahap Print Sublime',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(28,'production_print.verify','production_print','verify','Verifikasi / approve / revisi tahap Print Sublime',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(29,'production_press.submit','production_press','submit','Mengerjakan & submit tahap Press',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(30,'production_press.verify','production_press','verify','Verifikasi / approve / revisi tahap Press',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(31,'production_pattern.submit','production_pattern','submit','Mengerjakan & submit tahap Pola (Bordir/Sablon)',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(32,'production_pattern.verify','production_pattern','verify','Verifikasi / approve / revisi tahap Pola',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(33,'production_sewing.submit','production_sewing','submit','Mengerjakan & submit tahap Jahit',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(34,'production_sewing.verify','production_sewing','verify','Verifikasi / approve / revisi tahap Jahit',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(35,'production_qc.submit','production_qc','submit','Mengerjakan & submit tahap Finishing & QC',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(36,'production_qc.verify','production_qc','verify','Verifikasi / approve / revisi tahap Finishing & QC',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(37,'delivery.view','delivery','view','Melihat data pengiriman dan pickup',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(38,'delivery.submit','delivery','submit','Mencatat pengiriman / pickup & serah terima',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(39,'delivery.verify','delivery','verify','Memverifikasi penyelesaian pengiriman / pickup',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(40,'employees.view','employees','view','Melihat daftar karyawan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(41,'employees.create','employees','create','Menambah karyawan baru',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(42,'employees.edit','employees','edit','Mengubah data karyawan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(43,'employees.delete','employees','delete','Menghapus data karyawan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(44,'reports.view','reports','view','Melihat laporan dan analitik',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(45,'reports.export','reports','export','Mengekspor laporan',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(46,'audit_logs.view','audit_logs','view','Melihat catatan audit sistem',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(47,'roles.view','roles','view','Melihat daftar role',0,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(48,'roles.manage','roles','manage','Membuat, mengubah, menonaktifkan role',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(49,'permissions.manage','permissions','manage','Mengatur matriks permission per role',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(50,'users.full_access','users','full_access','Memberikan atau mencabut Full Access karyawan',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(51,'security.super_admin','security','super_admin','Mengelola akun Super Admin dan keamanan tertinggi',1,'2026-12-18 09:18:26','2026-12-18 09:18:26');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `positions`
--

DROP TABLE IF EXISTS `positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `positions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `positions_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `positions`
--

LOCK TABLES `positions` WRITE;
/*!40000 ALTER TABLE `positions` DISABLE KEYS */;
INSERT INTO `positions` VALUES (1,'Owner / Direktur','Pimpinan perusahaan',1,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(2,'Manajer Operasional','Pengelolaan operasional produksi dan ERP',1,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(3,'Operator Sublimasi & Print','Operasional mesin cetak sublimasi dan heat press',1,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(4,'Penjahit Senior','Pemotongan pola dan penjahitan jersey custom',1,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(5,'Staf Keuangan & Admin','Pengelolaan faktur, pembayaran, dan administrasi',1,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(6,'Staf Penjualan & CS','Pengelolaan pesanan pelanggan, konsultasi desain, dan layanan purna jual',1,'2026-12-15 19:49:24','2026-12-15 19:49:24'),(7,'Desainer Grafis Apparel','Pembuatan mockup, pola layout sublimasi, dan penyesuaian warna jersey',1,'2026-12-15 19:49:24','2026-12-15 19:49:24'),(8,'Quality Control & Finishing','Pemeriksaan kualitas jahitan, hasil cetak, dan pengemasan pesanan',1,'2026-12-15 19:49:24','2026-12-15 19:49:24');
/*!40000 ALTER TABLE `positions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_options`
--

DROP TABLE IF EXISTS `product_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_options` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `package_code` varchar(64) DEFAULT NULL,
  `option_group` varchar(50) NOT NULL,
  `code` varchar(64) NOT NULL,
  `name` varchar(120) NOT NULL,
  `parent_code` varchar(64) DEFAULT NULL,
  `price_delta` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_options_code` (`code`),
  KEY `idx_product_options_group` (`option_group`,`package_code`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_options`
--

LOCK TABLES `product_options` WRITE;
/*!40000 ALTER TABLE `product_options` DISABLE KEYS */;
INSERT INTO `product_options` VALUES (1,NULL,'material_type','type_a','Tipe A',NULL,0.00,1,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(2,NULL,'material_type','type_b','Tipe B',NULL,10000.00,2,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(3,NULL,'material_name','mat_milano','Milano','type_a',0.00,1,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(4,NULL,'material_name','mat_benzema','Benzema','type_a',0.00,2,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(5,NULL,'material_name','mat_pique','Pique','type_a',0.00,3,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(6,NULL,'material_name','mat_emboss_topo','Emboss Topo','type_b',0.00,4,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(7,NULL,'material_name','mat_emboss_straw','Emboss Straw','type_b',0.00,5,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(8,NULL,'material_name','mat_emboss_timnas','Emboss Timnas','type_b',0.00,6,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(9,NULL,'material_name','mat_airwalk','Airwalk','type_b',0.00,7,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(10,NULL,'material_name','mat_dron_nidle','Dron Nidle','type_b',0.00,8,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(11,NULL,'logo_type','logo_none','Tanpa Logo Tambahan',NULL,0.00,1,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(12,'silver','logo_type','logo_bordir','Logo Bordir',NULL,10000.00,2,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(13,'gold','logo_type','logo_rubber','Logo Rubber',NULL,25000.00,3,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(14,'gold','collar_type','collar_none','Kerah Standar',NULL,0.00,1,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(15,'gold','collar_type','collar_wangky_bahan','Wangky Bahan',NULL,10000.00,2,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(16,'gold','collar_type','collar_wangky_rib','Wangky Rib',NULL,15000.00,3,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(17,'gold','collar_type','collar_wangky_rajut','Wangky Rajut',NULL,20000.00,4,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(18,'gold','button_option','button_kancing','Tambahan Kancing',NULL,5000.00,1,1,'2026-12-18 09:18:26','2026-12-18 09:18:26');
/*!40000 ALTER TABLE `product_options` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_packages`
--

DROP TABLE IF EXISTS `product_packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_packages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(64) NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `half_print_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `full_print_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `allow_embroidery_logo` tinyint(1) NOT NULL DEFAULT 0,
  `allow_rubber_logo` tinyint(1) NOT NULL DEFAULT 0,
  `allow_collar_options` tinyint(1) NOT NULL DEFAULT 0,
  `allow_button_option` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_packages_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_packages`
--

LOCK TABLES `product_packages` WRITE;
/*!40000 ALTER TABLE `product_packages` DISABLE KEYS */;
INSERT INTO `product_packages` VALUES (1,'silver','Paket Silver','Paket produksi standar dengan opsi Half/Full Print, bahan Tipe A/B, dan logo bordir.',130000.00,150000.00,1,0,0,0,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(2,'gold','Paket Gold','Paket produksi premium dengan opsi Half/Full Print, bahan Tipe A/B, logo rubber, variasi kerah Wangky, dan kancing.',175000.00,200000.00,0,1,1,1,1,'2026-12-18 09:18:26','2026-12-18 09:32:04');
/*!40000 ALTER TABLE `product_packages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_logs`
--

DROP TABLE IF EXISTS `production_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `production_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `stage_id` bigint(20) unsigned NOT NULL,
  `updated_by` bigint(20) unsigned NOT NULL,
  `notes` text DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `production_logs_order_id_foreign` (`order_id`),
  KEY `production_logs_stage_id_foreign` (`stage_id`),
  KEY `production_logs_updated_by_foreign` (`updated_by`),
  CONSTRAINT `production_logs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `production_logs_stage_id_foreign` FOREIGN KEY (`stage_id`) REFERENCES `production_stages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `production_logs_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=180 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_logs`
--

LOCK TABLES `production_logs` WRITE;
/*!40000 ALTER TABLE `production_logs` DISABLE KEYS */;
INSERT INTO `production_logs` VALUES (1,1,1,1,'Pesanan masuk ke antrean produksi.','2026-08-05 02:30:00','2026-08-06 01:30:00','2026-12-15 03:33:44'),(2,1,2,1,'Tahap Print diproses oleh tim produksi.','2026-08-06 02:30:00','2026-08-07 01:30:00','2026-12-15 03:33:44'),(3,1,3,1,'Tahap Press diproses oleh tim produksi.','2026-08-07 02:30:00','2026-08-08 01:30:00','2026-12-15 03:33:44'),(4,1,4,1,'Tahap Pola diproses oleh tim produksi.','2026-08-08 02:30:00','2026-08-09 01:30:00','2026-12-15 03:33:44'),(5,1,5,1,'Tahap Jahit diproses oleh tim produksi.','2026-08-09 02:30:00','2026-08-10 01:30:00','2026-12-15 03:33:44'),(6,1,6,1,'Tahap Finish diproses oleh tim produksi.','2026-08-10 02:30:00','2026-08-11 01:30:00','2026-12-15 03:33:44'),(7,1,7,1,'Tahap Siap Kirim diproses oleh tim produksi.','2026-08-11 02:30:00','2026-08-12 01:30:00','2026-12-15 03:33:44'),(8,1,8,1,'Tahap Selesai diproses oleh tim produksi.','2026-08-12 02:30:00','2026-08-13 01:30:00','2026-12-15 03:33:44'),(9,2,1,1,'Pesanan masuk ke antrean produksi.','2026-09-10 02:30:00','2026-09-11 01:30:00','2026-12-15 03:33:44'),(10,2,2,1,'Tahap Print diproses oleh tim produksi.','2026-09-11 02:30:00','2026-09-12 01:30:00','2026-12-15 03:33:44'),(11,2,3,1,'Tahap Press diproses oleh tim produksi.','2026-09-12 02:30:00','2026-09-13 01:30:00','2026-12-15 03:33:44'),(12,2,4,1,'Tahap Pola diproses oleh tim produksi.','2026-09-13 02:30:00','2026-09-14 01:30:00','2026-12-15 03:33:44'),(13,2,5,1,'Tahap Jahit diproses oleh tim produksi.','2026-09-14 02:30:00','2026-09-15 01:30:00','2026-12-15 03:33:44'),(14,2,6,1,'Tahap Finish diproses oleh tim produksi.','2026-09-15 02:30:00','2026-09-16 01:30:00','2026-12-15 03:33:44'),(15,2,7,1,'Tahap Siap Kirim diproses oleh tim produksi.','2026-09-16 02:30:00','2026-09-17 01:30:00','2026-12-15 03:33:44'),(16,2,8,1,'Tahap Selesai diproses oleh tim produksi.','2026-09-17 02:30:00','2026-09-18 01:30:00','2026-12-15 03:33:44'),(17,3,1,1,'Pesanan masuk ke antrean produksi.','2026-10-08 02:30:00','2026-10-09 01:30:00','2026-12-15 03:33:44'),(18,3,2,1,'Tahap Print diproses oleh tim produksi.','2026-10-09 02:30:00','2026-10-10 01:30:00','2026-12-15 03:33:44'),(19,3,3,1,'Tahap Press diproses oleh tim produksi.','2026-10-10 02:30:00','2026-10-11 01:30:00','2026-12-15 03:33:44'),(20,3,4,1,'Tahap Pola diproses oleh tim produksi.','2026-10-11 02:30:00','2026-10-12 01:30:00','2026-12-15 03:33:44'),(21,3,5,1,'Tahap Jahit diproses oleh tim produksi.','2026-10-12 02:30:00','2026-10-13 01:30:00','2026-12-15 03:33:44'),(22,3,6,1,'Tahap Finish diproses oleh tim produksi.','2026-10-13 02:30:00','2026-10-14 01:30:00','2026-12-15 03:33:44'),(23,3,7,1,'Tahap Siap Kirim diproses oleh tim produksi.','2026-10-14 02:30:00','2026-10-15 01:30:00','2026-12-15 03:33:44'),(24,3,8,1,'Tahap Selesai diproses oleh tim produksi.','2026-10-15 02:30:00','2026-10-16 01:30:00','2026-12-15 03:33:44'),(25,4,1,1,'Pesanan masuk ke antrean produksi.','2026-11-12 02:30:00','2026-11-13 01:30:00','2026-12-15 03:33:44'),(26,4,2,1,'Tahap Print diproses oleh tim produksi.','2026-11-13 02:30:00','2026-11-14 01:30:00','2026-12-15 03:33:44'),(27,4,3,1,'Tahap Press diproses oleh tim produksi.','2026-11-14 02:30:00','2026-11-15 01:30:00','2026-12-15 03:33:44'),(28,4,4,1,'Tahap Pola diproses oleh tim produksi.','2026-11-15 02:30:00','2026-11-16 01:30:00','2026-12-15 03:33:44'),(29,4,5,1,'Tahap Jahit diproses oleh tim produksi.','2026-11-16 02:30:00','2026-11-17 01:30:00','2026-12-15 03:33:44'),(30,4,6,1,'Tahap Finish diproses oleh tim produksi.','2026-11-17 02:30:00','2026-11-18 01:30:00','2026-12-15 03:33:44'),(31,4,7,1,'Tahap Siap Kirim diproses oleh tim produksi.','2026-11-18 02:30:00','2026-11-19 01:30:00','2026-12-15 03:33:44'),(32,4,8,1,'Tahap Selesai diproses oleh tim produksi.','2026-11-19 02:30:00','2026-11-20 01:30:00','2026-12-15 03:33:44'),(33,5,1,1,'Pesanan masuk ke antrean produksi.','2026-12-01 02:30:00','2026-12-02 01:30:00','2026-12-15 03:33:44'),(34,5,2,1,'Tahap Print diproses oleh tim produksi.','2026-12-02 02:30:00','2026-12-03 01:30:00','2026-12-15 03:33:44'),(35,5,3,1,'Tahap Press diproses oleh tim produksi.','2026-12-03 02:30:00','2026-12-04 01:30:00','2026-12-15 03:33:44'),(36,5,4,1,'Tahap Pola diproses oleh tim produksi.','2026-12-04 02:30:00','2026-12-05 01:30:00','2026-12-15 03:33:44'),(37,5,5,1,'Tahap Jahit diproses oleh tim produksi.','2026-12-05 02:30:00','2026-12-06 01:30:00','2026-12-15 03:33:44'),(38,5,6,1,'Tahap Finish diproses oleh tim produksi.','2026-12-06 02:30:00','2026-12-07 01:30:00','2026-12-15 03:33:44'),(39,5,7,1,'Tahap Siap Kirim diproses oleh tim produksi.','2026-12-07 02:30:00',NULL,'2026-12-15 03:33:44'),(40,6,1,1,'Pesanan masuk ke antrean produksi.','2026-12-03 02:30:00','2026-12-04 01:30:00','2026-12-15 03:33:44'),(41,6,2,1,'Tahap Print diproses oleh tim produksi.','2026-12-04 02:30:00','2026-12-05 01:30:00','2026-12-15 03:33:44'),(42,6,3,1,'Tahap Press diproses oleh tim produksi.','2026-12-05 02:30:00','2026-12-06 01:30:00','2026-12-15 03:33:44'),(43,6,4,1,'Tahap Pola diproses oleh tim produksi.','2026-12-06 02:30:00','2026-12-07 01:30:00','2026-12-15 03:33:44'),(44,6,5,1,'Tahap Jahit diproses oleh tim produksi.','2026-12-07 02:30:00','2026-12-08 01:30:00','2026-12-15 03:33:44'),(45,6,6,1,'Tahap Finish diproses oleh tim produksi.','2026-12-08 02:30:00',NULL,'2026-12-15 03:33:44'),(46,7,1,1,'Pesanan masuk ke antrean produksi.','2026-12-05 02:30:00','2026-12-06 01:30:00','2026-12-15 03:33:44'),(47,7,2,1,'Tahap Print diproses oleh tim produksi.','2026-12-06 02:30:00','2026-12-07 01:30:00','2026-12-15 03:33:44'),(48,7,3,1,'Tahap Press diproses oleh tim produksi.','2026-12-07 02:30:00','2026-12-08 01:30:00','2026-12-15 03:33:44'),(49,7,4,1,'Tahap Pola diproses oleh tim produksi.','2026-12-08 02:30:00','2026-12-09 01:30:00','2026-12-15 03:33:44'),(50,7,5,1,'Tahap Jahit diproses oleh tim produksi.','2026-12-09 02:30:00',NULL,'2026-12-15 03:33:44'),(51,8,1,1,'Pesanan masuk ke antrean produksi.','2026-12-07 02:30:00','2026-12-08 01:30:00','2026-12-15 03:33:44'),(52,8,2,1,'Tahap Print diproses oleh tim produksi.','2026-12-08 02:30:00','2026-12-09 01:30:00','2026-12-15 03:33:44'),(53,8,3,1,'Tahap Press diproses oleh tim produksi.','2026-12-09 02:30:00','2026-12-10 01:30:00','2026-12-15 03:33:44'),(54,8,4,1,'Tahap Pola diproses oleh tim produksi.','2026-12-10 02:30:00','2026-12-11 01:30:00','2026-12-15 03:33:44'),(55,8,5,1,'Tahap Jahit diproses oleh tim produksi.','2026-12-11 02:30:00',NULL,'2026-12-15 03:33:44'),(56,9,1,1,'Pesanan masuk ke antrean produksi.','2026-12-09 02:30:00','2026-12-10 01:30:00','2026-12-15 03:33:44'),(57,9,2,1,'Tahap Print diproses oleh tim produksi.','2026-12-10 02:30:00','2026-12-11 01:30:00','2026-12-15 03:33:44'),(58,9,3,1,'Tahap Press diproses oleh tim produksi.','2026-12-11 02:30:00','2026-12-12 01:30:00','2026-12-15 03:33:44'),(59,9,4,1,'Tahap Pola diproses oleh tim produksi.','2026-12-12 02:30:00',NULL,'2026-12-15 03:33:44'),(60,10,1,1,'Pesanan masuk ke antrean produksi.','2026-12-11 02:30:00','2026-12-12 01:30:00','2026-12-15 03:33:44'),(61,10,2,1,'Tahap Print diproses oleh tim produksi.','2026-12-12 02:30:00','2026-12-13 01:30:00','2026-12-15 03:33:44'),(62,10,3,1,'Tahap Press diproses oleh tim produksi.','2026-12-13 02:30:00',NULL,'2026-12-15 03:33:44'),(63,11,1,1,'Pesanan masuk ke antrean produksi.','2026-12-13 02:30:00','2026-12-14 01:30:00','2026-12-15 03:33:44'),(64,11,2,1,'Tahap Print diproses oleh tim produksi.','2026-12-14 02:30:00',NULL,'2026-12-15 03:33:44'),(65,12,1,1,'Pesanan masuk ke antrean produksi.','2026-12-15 02:30:00',NULL,'2026-12-15 03:33:44'),(66,13,1,1,'Pesanan masuk ke antrean produksi.','2026-01-06 02:30:00','2026-01-07 01:30:00','2026-12-15 03:47:39'),(67,13,2,1,'Tahap Print selesai dikerjakan.','2026-01-07 02:30:00','2026-01-08 01:30:00','2026-12-15 03:47:39'),(68,13,3,1,'Tahap Press selesai dikerjakan.','2026-01-08 02:30:00','2026-01-09 01:30:00','2026-12-15 03:47:39'),(69,13,4,1,'Tahap Pola selesai dikerjakan.','2026-01-09 02:30:00','2026-01-10 01:30:00','2026-12-15 03:47:39'),(70,13,5,1,'Tahap Jahit selesai dikerjakan.','2026-01-10 02:30:00','2026-01-11 01:30:00','2026-12-15 03:47:39'),(71,13,6,1,'Tahap Finish selesai dikerjakan.','2026-01-11 02:30:00','2026-01-12 01:30:00','2026-12-15 03:47:39'),(72,13,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-01-12 02:30:00','2026-01-13 01:30:00','2026-12-15 03:47:39'),(73,13,8,1,'Tahap Selesai selesai dikerjakan.','2026-01-13 02:30:00','2026-01-14 01:30:00','2026-12-15 03:47:39'),(74,14,1,1,'Pesanan masuk ke antrean produksi.','2026-01-15 02:30:00','2026-01-16 01:30:00','2026-12-15 03:47:39'),(75,14,2,1,'Tahap Print selesai dikerjakan.','2026-01-16 02:30:00','2026-01-17 01:30:00','2026-12-15 03:47:39'),(76,14,3,1,'Tahap Press selesai dikerjakan.','2026-01-17 02:30:00','2026-01-18 01:30:00','2026-12-15 03:47:39'),(77,14,4,1,'Tahap Pola selesai dikerjakan.','2026-01-18 02:30:00','2026-01-19 01:30:00','2026-12-15 03:47:39'),(78,14,5,1,'Tahap Jahit selesai dikerjakan.','2026-01-19 02:30:00','2026-01-20 01:30:00','2026-12-15 03:47:39'),(79,14,6,1,'Tahap Finish selesai dikerjakan.','2026-01-20 02:30:00','2026-01-21 01:30:00','2026-12-15 03:47:39'),(80,14,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-01-21 02:30:00','2026-01-22 01:30:00','2026-12-15 03:47:39'),(81,14,8,1,'Tahap Selesai selesai dikerjakan.','2026-01-22 02:30:00','2026-01-23 01:30:00','2026-12-15 03:47:39'),(82,15,1,1,'Pesanan masuk ke antrean produksi.','2026-02-04 02:30:00','2026-02-05 01:30:00','2026-12-15 03:47:39'),(83,15,2,1,'Tahap Print selesai dikerjakan.','2026-02-05 02:30:00','2026-02-06 01:30:00','2026-12-15 03:47:39'),(84,15,3,1,'Tahap Press selesai dikerjakan.','2026-02-06 02:30:00','2026-02-07 01:30:00','2026-12-15 03:47:39'),(85,15,4,1,'Tahap Pola selesai dikerjakan.','2026-02-07 02:30:00','2026-02-08 01:30:00','2026-12-15 03:47:39'),(86,15,5,1,'Tahap Jahit selesai dikerjakan.','2026-02-08 02:30:00','2026-02-09 01:30:00','2026-12-15 03:47:39'),(87,15,6,1,'Tahap Finish selesai dikerjakan.','2026-02-09 02:30:00','2026-02-10 01:30:00','2026-12-15 03:47:39'),(88,15,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-02-10 02:30:00','2026-02-11 01:30:00','2026-12-15 03:47:39'),(89,15,8,1,'Tahap Selesai selesai dikerjakan.','2026-02-11 02:30:00','2026-02-12 01:30:00','2026-12-15 03:47:39'),(90,16,1,1,'Pesanan masuk ke antrean produksi.','2026-02-14 02:30:00','2026-02-15 01:30:00','2026-12-15 03:47:39'),(91,16,2,1,'Tahap Print selesai dikerjakan.','2026-02-15 02:30:00','2026-02-16 01:30:00','2026-12-15 03:47:39'),(92,16,3,1,'Tahap Press selesai dikerjakan.','2026-02-16 02:30:00','2026-02-17 01:30:00','2026-12-15 03:47:39'),(93,16,4,1,'Tahap Pola selesai dikerjakan.','2026-02-17 02:30:00','2026-02-18 01:30:00','2026-12-15 03:47:39'),(94,16,5,1,'Tahap Jahit selesai dikerjakan.','2026-02-18 02:30:00','2026-02-19 01:30:00','2026-12-15 03:47:39'),(95,16,6,1,'Tahap Finish selesai dikerjakan.','2026-02-19 02:30:00','2026-02-20 01:30:00','2026-12-15 03:47:39'),(96,16,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-02-20 02:30:00','2026-02-21 01:30:00','2026-12-15 03:47:39'),(97,16,8,1,'Tahap Selesai selesai dikerjakan.','2026-02-21 02:30:00','2026-02-22 01:30:00','2026-12-15 03:47:39'),(98,17,1,1,'Pesanan masuk ke antrean produksi.','2026-03-03 02:30:00','2026-03-04 01:30:00','2026-12-15 03:47:39'),(99,17,2,1,'Tahap Print selesai dikerjakan.','2026-03-04 02:30:00','2026-03-05 01:30:00','2026-12-15 03:47:39'),(100,17,3,1,'Tahap Press selesai dikerjakan.','2026-03-05 02:30:00','2026-03-06 01:30:00','2026-12-15 03:47:39'),(101,17,4,1,'Tahap Pola selesai dikerjakan.','2026-03-06 02:30:00','2026-03-07 01:30:00','2026-12-15 03:47:39'),(102,17,5,1,'Tahap Jahit selesai dikerjakan.','2026-03-07 02:30:00','2026-03-08 01:30:00','2026-12-15 03:47:39'),(103,17,6,1,'Tahap Finish selesai dikerjakan.','2026-03-08 02:30:00','2026-03-09 01:30:00','2026-12-15 03:47:39'),(104,17,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-03-09 02:30:00','2026-03-10 01:30:00','2026-12-15 03:47:39'),(105,17,8,1,'Tahap Selesai selesai dikerjakan.','2026-03-10 02:30:00','2026-03-11 01:30:00','2026-12-15 03:47:39'),(106,18,1,1,'Pesanan masuk ke antrean produksi.','2026-03-17 02:30:00','2026-03-18 01:30:00','2026-12-15 03:47:39'),(107,18,2,1,'Tahap Print selesai dikerjakan.','2026-03-18 02:30:00','2026-03-19 01:30:00','2026-12-15 03:47:39'),(108,18,3,1,'Tahap Press selesai dikerjakan.','2026-03-19 02:30:00','2026-03-20 01:30:00','2026-12-15 03:47:39'),(109,18,4,1,'Tahap Pola selesai dikerjakan.','2026-03-20 02:30:00','2026-03-21 01:30:00','2026-12-15 03:47:39'),(110,18,5,1,'Tahap Jahit selesai dikerjakan.','2026-03-21 02:30:00','2026-03-22 01:30:00','2026-12-15 03:47:39'),(111,18,6,1,'Tahap Finish selesai dikerjakan.','2026-03-22 02:30:00','2026-03-23 01:30:00','2026-12-15 03:47:39'),(112,18,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-03-23 02:30:00','2026-03-24 01:30:00','2026-12-15 03:47:39'),(113,18,8,1,'Tahap Selesai selesai dikerjakan.','2026-03-24 02:30:00','2026-03-25 01:30:00','2026-12-15 03:47:39'),(114,19,1,1,'Pesanan masuk ke antrean produksi.','2026-04-06 02:30:00','2026-04-07 01:30:00','2026-12-15 03:47:39'),(115,19,2,1,'Tahap Print selesai dikerjakan.','2026-04-07 02:30:00','2026-04-08 01:30:00','2026-12-15 03:47:39'),(116,19,3,1,'Tahap Press selesai dikerjakan.','2026-04-08 02:30:00','2026-04-09 01:30:00','2026-12-15 03:47:39'),(117,19,4,1,'Tahap Pola selesai dikerjakan.','2026-04-09 02:30:00','2026-04-10 01:30:00','2026-12-15 03:47:39'),(118,19,5,1,'Tahap Jahit selesai dikerjakan.','2026-04-10 02:30:00','2026-04-11 01:30:00','2026-12-15 03:47:39'),(119,19,6,1,'Tahap Finish selesai dikerjakan.','2026-04-11 02:30:00','2026-04-12 01:30:00','2026-12-15 03:47:39'),(120,19,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-04-12 02:30:00','2026-04-13 01:30:00','2026-12-15 03:47:39'),(121,19,8,1,'Tahap Selesai selesai dikerjakan.','2026-04-13 02:30:00','2026-04-14 01:30:00','2026-12-15 03:47:39'),(122,20,1,1,'Pesanan masuk ke antrean produksi.','2026-04-16 02:30:00','2026-04-17 01:30:00','2026-12-15 03:47:39'),(123,20,2,1,'Tahap Print selesai dikerjakan.','2026-04-17 02:30:00','2026-04-18 01:30:00','2026-12-15 03:47:39'),(124,20,3,1,'Tahap Press selesai dikerjakan.','2026-04-18 02:30:00','2026-04-19 01:30:00','2026-12-15 03:47:39'),(125,20,4,1,'Tahap Pola selesai dikerjakan.','2026-04-19 02:30:00','2026-04-20 01:30:00','2026-12-15 03:47:39'),(126,20,5,1,'Tahap Jahit selesai dikerjakan.','2026-04-20 02:30:00','2026-04-21 01:30:00','2026-12-15 03:47:39'),(127,20,6,1,'Tahap Finish selesai dikerjakan.','2026-04-21 02:30:00','2026-04-22 01:30:00','2026-12-15 03:47:39'),(128,20,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-04-22 02:30:00','2026-04-23 01:30:00','2026-12-15 03:47:39'),(129,20,8,1,'Tahap Selesai selesai dikerjakan.','2026-04-23 02:30:00','2026-04-24 01:30:00','2026-12-15 03:47:39'),(130,21,1,1,'Pesanan masuk ke antrean produksi.','2026-05-05 02:30:00','2026-05-06 01:30:00','2026-12-15 03:47:39'),(131,21,2,1,'Tahap Print selesai dikerjakan.','2026-05-06 02:30:00','2026-05-07 01:30:00','2026-12-15 03:47:39'),(132,21,3,1,'Tahap Press selesai dikerjakan.','2026-05-07 02:30:00','2026-05-08 01:30:00','2026-12-15 03:47:39'),(133,21,4,1,'Tahap Pola selesai dikerjakan.','2026-05-08 02:30:00','2026-05-09 01:30:00','2026-12-15 03:47:39'),(134,21,5,1,'Tahap Jahit selesai dikerjakan.','2026-05-09 02:30:00','2026-05-10 01:30:00','2026-12-15 03:47:39'),(135,21,6,1,'Tahap Finish selesai dikerjakan.','2026-05-10 02:30:00','2026-05-11 01:30:00','2026-12-15 03:47:39'),(136,21,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-05-11 02:30:00','2026-05-12 01:30:00','2026-12-15 03:47:39'),(137,21,8,1,'Tahap Selesai selesai dikerjakan.','2026-05-12 02:30:00','2026-05-13 01:30:00','2026-12-15 03:47:39'),(138,22,1,1,'Pesanan masuk ke antrean produksi.','2026-05-15 02:30:00','2026-05-16 01:30:00','2026-12-15 03:47:39'),(139,22,2,1,'Tahap Print selesai dikerjakan.','2026-05-16 02:30:00','2026-05-17 01:30:00','2026-12-15 03:47:39'),(140,22,3,1,'Tahap Press selesai dikerjakan.','2026-05-17 02:30:00','2026-05-18 01:30:00','2026-12-15 03:47:39'),(141,22,4,1,'Tahap Pola selesai dikerjakan.','2026-05-18 02:30:00','2026-05-19 01:30:00','2026-12-15 03:47:39'),(142,22,5,1,'Tahap Jahit selesai dikerjakan.','2026-05-19 02:30:00','2026-05-20 01:30:00','2026-12-15 03:47:39'),(143,22,6,1,'Tahap Finish selesai dikerjakan.','2026-05-20 02:30:00','2026-05-21 01:30:00','2026-12-15 03:47:39'),(144,22,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-05-21 02:30:00','2026-05-22 01:30:00','2026-12-15 03:47:39'),(145,22,8,1,'Tahap Selesai selesai dikerjakan.','2026-05-22 02:30:00','2026-05-23 01:30:00','2026-12-15 03:47:39'),(146,23,1,1,'Pesanan masuk ke antrean produksi.','2026-06-04 02:30:00','2026-06-05 01:30:00','2026-12-15 03:47:39'),(147,23,2,1,'Tahap Print selesai dikerjakan.','2026-06-05 02:30:00','2026-06-06 01:30:00','2026-12-15 03:47:39'),(148,23,3,1,'Tahap Press selesai dikerjakan.','2026-06-06 02:30:00','2026-06-07 01:30:00','2026-12-15 03:47:39'),(149,23,4,1,'Tahap Pola selesai dikerjakan.','2026-06-07 02:30:00','2026-06-08 01:30:00','2026-12-15 03:47:39'),(150,23,5,1,'Tahap Jahit selesai dikerjakan.','2026-06-08 02:30:00','2026-06-09 01:30:00','2026-12-15 03:47:39'),(151,23,6,1,'Tahap Finish selesai dikerjakan.','2026-06-09 02:30:00','2026-06-10 01:30:00','2026-12-15 03:47:39'),(152,23,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-06-10 02:30:00','2026-06-11 01:30:00','2026-12-15 03:47:39'),(153,23,8,1,'Tahap Selesai selesai dikerjakan.','2026-06-11 02:30:00','2026-06-12 01:30:00','2026-12-15 03:47:39'),(154,24,1,1,'Pesanan masuk ke antrean produksi.','2026-06-15 02:30:00','2026-06-16 01:30:00','2026-12-15 03:47:39'),(155,24,2,1,'Tahap Print selesai dikerjakan.','2026-06-16 02:30:00','2026-06-17 01:30:00','2026-12-15 03:47:39'),(156,24,3,1,'Tahap Press selesai dikerjakan.','2026-06-17 02:30:00','2026-06-18 01:30:00','2026-12-15 03:47:39'),(157,24,4,1,'Tahap Pola selesai dikerjakan.','2026-06-18 02:30:00','2026-06-19 01:30:00','2026-12-15 03:47:39'),(158,24,5,1,'Tahap Jahit selesai dikerjakan.','2026-06-19 02:30:00','2026-06-20 01:30:00','2026-12-15 03:47:39'),(159,24,6,1,'Tahap Finish selesai dikerjakan.','2026-06-20 02:30:00','2026-06-21 01:30:00','2026-12-15 03:47:39'),(160,24,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-06-21 02:30:00','2026-06-22 01:30:00','2026-12-15 03:47:39'),(161,24,8,1,'Tahap Selesai selesai dikerjakan.','2026-06-22 02:30:00','2026-06-23 01:30:00','2026-12-15 03:47:39'),(162,25,1,1,'Pesanan masuk ke antrean produksi.','2026-07-07 02:30:00','2026-07-08 01:30:00','2026-12-15 03:47:39'),(163,25,2,1,'Tahap Print selesai dikerjakan.','2026-07-08 02:30:00','2026-07-09 01:30:00','2026-12-15 03:47:39'),(164,25,3,1,'Tahap Press selesai dikerjakan.','2026-07-09 02:30:00','2026-07-10 01:30:00','2026-12-15 03:47:39'),(165,25,4,1,'Tahap Pola selesai dikerjakan.','2026-07-10 02:30:00','2026-07-11 01:30:00','2026-12-15 03:47:39'),(166,25,5,1,'Tahap Jahit selesai dikerjakan.','2026-07-11 02:30:00','2026-07-12 01:30:00','2026-12-15 03:47:39'),(167,25,6,1,'Tahap Finish selesai dikerjakan.','2026-07-12 02:30:00','2026-07-13 01:30:00','2026-12-15 03:47:39'),(168,25,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-07-13 02:30:00','2026-07-14 01:30:00','2026-12-15 03:47:39'),(169,25,8,1,'Tahap Selesai selesai dikerjakan.','2026-07-14 02:30:00','2026-07-15 01:30:00','2026-12-15 03:47:39'),(170,26,1,1,'Pesanan masuk ke antrean produksi.','2026-07-16 02:30:00','2026-07-17 01:30:00','2026-12-15 03:47:39'),(171,26,2,1,'Tahap Print selesai dikerjakan.','2026-07-17 02:30:00','2026-07-18 01:30:00','2026-12-15 03:47:39'),(172,26,3,1,'Tahap Press selesai dikerjakan.','2026-07-18 02:30:00','2026-07-19 01:30:00','2026-12-15 03:47:39'),(173,26,4,1,'Tahap Pola selesai dikerjakan.','2026-07-19 02:30:00','2026-07-20 01:30:00','2026-12-15 03:47:39'),(174,26,5,1,'Tahap Jahit selesai dikerjakan.','2026-07-20 02:30:00','2026-07-21 01:30:00','2026-12-15 03:47:39'),(175,26,6,1,'Tahap Finish selesai dikerjakan.','2026-07-21 02:30:00','2026-07-22 01:30:00','2026-12-15 03:47:39'),(176,26,7,1,'Tahap Siap Kirim selesai dikerjakan.','2026-07-22 02:30:00','2026-07-23 01:30:00','2026-12-15 03:47:39'),(177,26,8,1,'Tahap Selesai selesai dikerjakan.','2026-07-23 02:30:00','2026-07-24 01:30:00','2026-12-15 03:47:39');
/*!40000 ALTER TABLE `production_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_progress`
--

DROP TABLE IF EXISTS `production_progress`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `production_progress` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `print_status` tinyint(1) NOT NULL DEFAULT 0,
  `print_at` timestamp NULL DEFAULT NULL,
  `press_status` tinyint(1) NOT NULL DEFAULT 0,
  `press_at` timestamp NULL DEFAULT NULL,
  `pola_status` tinyint(1) NOT NULL DEFAULT 0,
  `pola_at` timestamp NULL DEFAULT NULL,
  `jahit_status` tinyint(1) NOT NULL DEFAULT 0,
  `jahit_at` timestamp NULL DEFAULT NULL,
  `finish_status` tinyint(1) NOT NULL DEFAULT 0,
  `finish_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `production_progress_order_id_unique` (`order_id`),
  KEY `production_progress_order_id_foreign` (`order_id`),
  CONSTRAINT `production_progress_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_progress`
--

LOCK TABLES `production_progress` WRITE;
/*!40000 ALTER TABLE `production_progress` DISABLE KEYS */;
/*!40000 ALTER TABLE `production_progress` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_progress_histories`
--

DROP TABLE IF EXISTS `production_progress_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `production_progress_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `stage` varchar(255) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `production_progress_histories_order_id_foreign` (`order_id`),
  KEY `production_progress_histories_user_id_foreign` (`user_id`),
  CONSTRAINT `production_progress_histories_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `production_progress_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_progress_histories`
--

LOCK TABLES `production_progress_histories` WRITE;
/*!40000 ALTER TABLE `production_progress_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `production_progress_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_stage_histories`
--

DROP TABLE IF EXISTS `production_stage_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `production_stage_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `order_production_stage_id` bigint(20) unsigned NOT NULL,
  `stage_id` bigint(20) unsigned NOT NULL,
  `actor_user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(64) NOT NULL,
  `from_status` varchar(32) DEFAULT NULL,
  `to_status` varchar(32) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `evidence_file` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_psh_order` (`order_id`),
  KEY `idx_psh_stage` (`order_production_stage_id`),
  CONSTRAINT `fk_psh_ops` FOREIGN KEY (`order_production_stage_id`) REFERENCES `order_production_stages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_psh_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_stage_histories`
--

LOCK TABLES `production_stage_histories` WRITE;
/*!40000 ALTER TABLE `production_stage_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `production_stage_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_stages`
--

DROP TABLE IF EXISTS `production_stages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `production_stages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(64) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `sequence` int(11) NOT NULL,
  `default_role_name` varchar(100) DEFAULT NULL,
  `permission_prefix` varchar(64) DEFAULT NULL,
  `requires_verification` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `production_stages_name_unique` (`name`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_stages`
--

LOCK TABLES `production_stages` WRITE;
/*!40000 ALTER TABLE `production_stages` DISABLE KEYS */;
INSERT INTO `production_stages` VALUES (1,NULL,'Antrian',1,NULL,NULL,1,0,'2026-06-23 23:44:05','2026-06-23 23:44:05'),(2,'print_sublime','Print Sublime',4,'Operator Print','production_print',1,1,'2026-06-23 23:44:05','2026-12-18 09:18:26'),(3,'press','Press',5,'Operator Press','production_press',1,1,'2026-06-23 23:44:05','2026-12-18 09:18:26'),(4,'pola','Pola',6,'Tim Pola','production_pattern',1,1,'2026-06-23 23:44:05','2026-12-18 09:18:26'),(5,'jahit','Jahit',7,'Tim Jahit','production_sewing',1,1,'2026-06-23 23:44:05','2026-12-18 09:18:26'),(6,'finishing_qc','Finishing dan QC',8,'QC/Finishing','production_qc',1,1,'2026-06-23 23:44:05','2026-12-18 09:18:26'),(7,NULL,'Siap Kirim',7,NULL,NULL,1,0,'2026-06-23 23:44:05','2026-06-23 23:44:05'),(8,NULL,'Selesai',8,NULL,NULL,1,0,'2026-06-23 23:44:05','2026-06-23 23:44:05'),(9,'input_pesanan','Input Pesanan',1,'Admin Pesanan','orders',0,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(10,'desain','Desain',2,'Desainer','production_design',1,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(11,'layouting','Layouting dan Verifikasi Data',3,'Layouting','production_layout',1,1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(12,'pengiriman_pickup','Pengiriman atau Pickup',9,'Admin Pengiriman','delivery',1,1,'2026-12-18 09:18:26','2026-12-18 09:18:26');
/*!40000 ALTER TABLE `production_stages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permissions` (
  `role_id` bigint(20) unsigned NOT NULL,
  `permission_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `fk_rp_perm` (`permission_id`),
  CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES (1,1,'2026-12-18 09:18:26'),(1,2,'2026-12-18 09:18:26'),(1,3,'2026-12-18 09:18:26'),(1,4,'2026-12-18 09:18:26'),(1,5,'2026-12-18 09:18:26'),(1,6,'2026-12-18 09:18:26'),(1,7,'2026-12-18 09:18:26'),(1,8,'2026-12-18 09:18:26'),(1,9,'2026-12-18 09:18:26'),(1,10,'2026-12-18 09:18:26'),(1,11,'2026-12-18 09:18:26'),(1,12,'2026-12-18 09:18:26'),(1,13,'2026-12-18 09:18:26'),(1,14,'2026-12-18 09:18:26'),(1,15,'2026-12-18 09:18:26'),(1,16,'2026-12-18 09:18:26'),(1,17,'2026-12-18 09:18:26'),(1,18,'2026-12-18 09:18:26'),(1,19,'2026-12-18 09:18:26'),(1,20,'2026-12-18 09:18:26'),(1,21,'2026-12-18 09:18:26'),(1,22,'2026-12-18 09:18:26'),(1,23,'2026-12-18 09:18:26'),(1,24,'2026-12-18 09:18:26'),(1,25,'2026-12-18 09:18:26'),(1,26,'2026-12-18 09:18:26'),(1,27,'2026-12-18 09:18:26'),(1,28,'2026-12-18 09:18:26'),(1,29,'2026-12-18 09:18:26'),(1,30,'2026-12-18 09:18:26'),(1,31,'2026-12-18 09:18:26'),(1,32,'2026-12-18 09:18:26'),(1,33,'2026-12-18 09:18:26'),(1,34,'2026-12-18 09:18:26'),(1,35,'2026-12-18 09:18:26'),(1,36,'2026-12-18 09:18:26'),(1,37,'2026-12-18 09:18:26'),(1,38,'2026-12-18 09:18:26'),(1,39,'2026-12-18 09:18:26'),(1,40,'2026-12-18 09:18:26'),(1,41,'2026-12-18 09:18:26'),(1,42,'2026-12-18 09:18:26'),(1,43,'2026-12-18 09:18:26'),(1,44,'2026-12-18 09:18:26'),(1,45,'2026-12-18 09:18:26'),(1,46,'2026-12-18 09:18:26'),(1,47,'2026-12-18 09:18:26'),(1,48,'2026-12-18 09:18:26'),(1,49,'2026-12-18 09:18:26'),(1,50,'2026-12-18 09:18:26'),(1,51,'2026-12-18 09:18:26'),(2,1,'2026-12-18 09:18:26'),(2,2,'2026-12-18 09:18:26'),(2,3,'2026-12-18 09:18:26'),(2,4,'2026-12-18 09:18:26'),(2,5,'2026-12-18 09:18:26'),(2,6,'2026-12-18 09:18:26'),(2,7,'2026-12-18 09:18:26'),(2,8,'2026-12-18 09:18:26'),(2,9,'2026-12-18 09:18:26'),(2,10,'2026-12-18 09:18:26'),(2,11,'2026-12-18 09:18:26'),(2,12,'2026-12-18 09:18:26'),(2,13,'2026-12-18 09:18:26'),(2,14,'2026-12-18 09:18:26'),(2,15,'2026-12-18 09:18:26'),(2,16,'2026-12-18 09:18:26'),(2,17,'2026-12-18 09:18:26'),(2,18,'2026-12-18 09:18:26'),(2,19,'2026-12-18 09:18:26'),(2,20,'2026-12-18 09:18:26'),(2,21,'2026-12-18 09:18:26'),(2,22,'2026-12-18 09:18:26'),(2,23,'2026-12-18 09:18:26'),(2,24,'2026-12-18 09:18:26'),(2,25,'2026-12-18 09:18:26'),(2,26,'2026-12-18 09:18:26'),(2,27,'2026-12-18 09:18:26'),(2,28,'2026-12-18 09:18:26'),(2,29,'2026-12-18 09:18:26'),(2,30,'2026-12-18 09:18:26'),(2,31,'2026-12-18 09:18:26'),(2,32,'2026-12-18 09:18:26'),(2,33,'2026-12-18 09:18:26'),(2,34,'2026-12-18 09:18:26'),(2,35,'2026-12-18 09:18:26'),(2,36,'2026-12-18 09:18:26'),(2,37,'2026-12-18 09:18:26'),(2,38,'2026-12-18 09:18:26'),(2,39,'2026-12-18 09:18:26'),(2,40,'2026-12-18 09:18:26'),(2,41,'2026-12-18 09:18:26'),(2,42,'2026-12-18 09:18:26'),(2,43,'2026-12-18 09:18:26'),(2,44,'2026-12-18 09:18:26'),(2,45,'2026-12-18 09:18:26'),(2,46,'2026-12-18 09:18:26'),(2,47,'2026-12-18 09:18:26'),(2,48,'2026-12-18 09:18:26'),(2,49,'2026-12-18 09:18:26'),(8,1,'2026-12-18 09:18:26'),(8,2,'2026-12-18 09:18:26'),(8,4,'2026-12-18 09:18:26'),(8,5,'2026-12-18 09:18:26'),(8,6,'2026-12-18 09:18:26'),(8,8,'2026-12-18 09:18:26'),(8,9,'2026-12-18 09:18:26'),(8,10,'2026-12-18 09:18:26'),(8,13,'2026-12-18 09:18:26'),(8,14,'2026-12-18 09:18:26'),(8,15,'2026-12-18 09:18:26'),(8,16,'2026-12-18 09:18:26'),(8,17,'2026-12-18 09:18:26'),(8,19,'2026-12-18 09:18:26'),(8,20,'2026-12-18 09:18:26'),(8,24,'2026-12-18 09:18:26'),(8,37,'2026-12-18 09:18:26'),(8,40,'2026-12-18 09:18:26'),(8,44,'2026-12-18 09:18:26'),(11,2,'2026-12-18 09:18:26'),(13,2,'2026-12-18 09:18:26'),(13,4,'2026-12-18 09:18:26'),(13,8,'2026-12-18 09:18:26'),(13,14,'2026-12-18 09:18:26'),(13,16,'2026-12-18 09:18:26'),(13,17,'2026-12-18 09:18:26'),(13,18,'2026-12-18 09:18:26'),(13,44,'2026-12-18 09:18:26'),(13,45,'2026-12-18 09:18:26'),(15,2,'2026-12-18 09:18:26'),(15,4,'2026-12-18 09:18:26'),(15,5,'2026-12-18 09:18:26'),(15,6,'2026-12-18 09:18:26'),(15,8,'2026-12-18 09:18:26'),(15,9,'2026-12-18 09:18:26'),(15,10,'2026-12-18 09:18:26'),(15,13,'2026-12-18 09:18:26'),(15,14,'2026-12-18 09:18:26'),(15,16,'2026-12-18 09:18:26'),(15,17,'2026-12-18 09:18:26'),(15,19,'2026-12-18 09:18:26'),(15,20,'2026-12-18 09:18:26'),(15,24,'2026-12-18 09:18:26'),(15,37,'2026-12-18 09:18:26'),(15,44,'2026-12-18 09:18:26'),(16,2,'2026-12-18 09:18:26'),(16,8,'2026-12-18 09:18:26'),(16,19,'2026-12-18 09:18:26'),(16,23,'2026-12-18 09:18:26'),(17,2,'2026-12-18 09:18:26'),(17,8,'2026-12-18 09:18:26'),(17,19,'2026-12-18 09:18:26'),(17,24,'2026-12-18 09:18:26'),(17,25,'2026-12-18 09:18:26'),(18,2,'2026-12-18 09:18:26'),(18,8,'2026-12-18 09:18:26'),(18,19,'2026-12-18 09:18:26'),(18,26,'2026-12-18 09:18:26'),(18,27,'2026-12-18 09:18:26'),(19,2,'2026-12-18 09:18:26'),(19,8,'2026-12-18 09:18:26'),(19,19,'2026-12-18 09:18:26'),(19,28,'2026-12-18 09:18:26'),(19,29,'2026-12-18 09:18:26'),(20,2,'2026-12-18 09:18:26'),(20,8,'2026-12-18 09:18:26'),(20,19,'2026-12-18 09:18:26'),(20,30,'2026-12-18 09:18:26'),(20,31,'2026-12-18 09:18:26'),(21,2,'2026-12-18 09:18:26'),(21,8,'2026-12-18 09:18:26'),(21,19,'2026-12-18 09:18:26'),(21,32,'2026-12-18 09:18:26'),(21,33,'2026-12-18 09:18:26'),(22,2,'2026-12-18 09:18:26'),(22,8,'2026-12-18 09:18:26'),(22,19,'2026-12-18 09:18:26'),(22,34,'2026-12-18 09:18:26'),(22,35,'2026-12-18 09:18:26'),(22,36,'2026-12-18 09:18:26'),(23,2,'2026-12-18 09:18:26'),(23,8,'2026-12-18 09:18:26'),(23,19,'2026-12-18 09:18:26'),(23,36,'2026-12-18 09:18:26'),(23,37,'2026-12-18 09:18:26'),(23,38,'2026-12-18 09:18:26'),(23,39,'2026-12-18 09:18:26'),(24,2,'2026-12-18 09:18:26');
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Super Admin','Super Administrator with full access',1,'2026-06-17 17:01:06','2026-06-17 17:01:06'),(2,'Owner','Business Owner with access to reports and monitoring',1,'2026-06-17 17:01:06','2026-06-17 17:01:06'),(8,'Admin','Administrator with partial access',1,'2026-06-23 23:44:04','2026-06-23 23:44:04'),(11,'Karyawan','role karyawan',1,'2026-06-24 05:38:55','2026-06-24 05:38:55'),(12,'Customer','Customer role',1,'2026-11-27 02:33:05','2026-11-27 02:33:05'),(13,'Finance','Finance staff',1,'2026-11-27 03:09:47','2026-11-27 03:09:47'),(15,'Admin Pesanan','Pengelolaan data pelanggan, pemesanan manual, dan input pesanan',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(16,'Desainer','Pembuatan dan revisi file desain jersey/apparel',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(17,'Layouting','Layouting pola cetak dan verifikasi data pesanan',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(18,'Operator Print','Pelaksanaan dan pelaporan tahap Print Sublime',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(19,'Operator Press','Pelaksanaan dan pelaporan tahap Press sublimasi',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(20,'Tim Pola','Pemotongan pola serta penentuan proses Bordir/Sablon',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(21,'Tim Jahit','Pelaksanaan penjahitan produk custom apparel',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(22,'QC/Finishing','Pemeriksaan kualitas (QC) dan finishing produk',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(23,'Admin Pengiriman','Pengelolaan pengiriman kurir dan pickup pelanggan',1,'2026-12-18 09:18:26','2026-12-18 09:18:26'),(24,'Pegawai','Akses dasar absensi karyawan berbasis GPS',1,'2026-12-18 09:18:26','2026-12-18 09:18:26');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'whatsapp_number','6281234567890','2026-06-23 23:11:05','2026-06-23 23:11:05');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_permissions`
--

DROP TABLE IF EXISTS `user_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_permissions` (
  `user_id` bigint(20) unsigned NOT NULL,
  `permission_id` bigint(20) unsigned NOT NULL,
  `granted` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`permission_id`),
  KEY `fk_up_perm` (`permission_id`),
  CONSTRAINT `fk_up_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_up_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_permissions`
--

LOCK TABLES `user_permissions` WRITE;
/*!40000 ALTER TABLE `user_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_roles`
--

DROP TABLE IF EXISTS `user_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_roles` (
  `user_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `fk_ur_role` (`role_id`),
  CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ur_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_roles`
--

LOCK TABLES `user_roles` WRITE;
/*!40000 ALTER TABLE `user_roles` DISABLE KEYS */;
INSERT INTO `user_roles` VALUES (1,1,'2026-12-18 09:18:27'),(2,2,'2026-12-18 09:18:27'),(9,11,'2026-12-18 09:18:27'),(10,11,'2026-12-18 09:18:27'),(18,11,'2026-12-18 09:18:27'),(19,13,'2026-12-18 09:18:27'),(20,8,'2026-12-18 09:18:27'),(21,11,'2026-12-18 09:18:27');
/*!40000 ALTER TABLE `user_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_full_access` tinyint(1) NOT NULL DEFAULT 0,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_id_foreign` (`role_id`),
  KEY `users_phone_index` (`phone`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,1,'Dian Muhdiana','admin@eighteen.com','081234567890',NULL,'$2y$12$cGScLXgHWa14MZlYZ1Bz8uYw0gJLl6aNIDyrMnZI0HYTgoHyZ2kde',1,0,'2026-12-17 01:27:27',NULL,NULL,'2026-06-17 17:01:07','2026-12-17 01:27:27'),(2,2,'Rendi Pratama','owner@eighteen.com','081234567891',NULL,'$2y$12$VvZD7ztSkOcjlM8Zp521h.l/BBBfB4CMAmKCkKNVjMIpxbhxnQGgG',1,0,'2026-06-20 01:42:58',NULL,NULL,'2026-06-17 17:01:07','2026-12-16 01:55:48'),(9,11,'Heru Gunawan','heru@gmail.com',NULL,NULL,'$2y$12$3Uw8uTmJYqn.0rnJHYsZNu/inQX3YP9w8XyoTgJhL9oGOdmIjJ4lm',1,0,'2026-11-27 07:10:03',NULL,NULL,'2026-06-24 05:41:53','2026-12-16 01:55:48'),(10,11,'Depa Saputra','depa@gmail.com',NULL,NULL,'$2y$12$H.Mrud8o9ROEeVdLUmXsz.QLGzmJZ/Xh8P79vlO3liuy/rtVh.1tC',1,0,NULL,NULL,NULL,'2026-06-24 06:01:12','2026-12-16 01:55:48'),(18,11,'Rizky Ramadhan','rizky.ramadhan@eighteen.com','080000000001',NULL,'$2b$10$mIe78oNo/NvvXe2Me.8XjOdDa4XIvyvyP5xC40x2UA6ROTgpEWSuy',0,0,'2026-11-27 06:06:18',NULL,NULL,'2026-11-27 05:52:07','2026-12-16 02:09:55'),(19,13,'Nadia Kartika','nadia.kartika@eighteen.com',NULL,NULL,'$2b$10$H.pm.rMkGOXrVuc/Ex99v.7SRWVa.ybkQwiIfZ.CjmpI2cYDwWNVS',1,0,'2026-11-27 06:20:00',NULL,NULL,'2026-11-27 06:04:33','2026-12-16 02:09:55'),(20,8,'Bagas Nugroho','bagas.nugroho@eighteen.com',NULL,NULL,'$2b$10$gNpVIOk5hrRn69jx14BQZ.HxZ48uzeYqUUs5FXSJ/.WUD7fbqmxMG',1,0,'2026-11-27 06:16:38',NULL,NULL,'2026-11-27 06:04:34','2026-12-16 02:09:55'),(21,11,'Siti Rahmawati','siti.rahmawati@eighteen.com','081299990099',NULL,'$2b$10$d4innbcQaHkq2vhdG44H/.5n2bSXilxEmR3yYTGJ0ndYnsCmfgspC',0,0,'2026-11-27 06:08:33',NULL,NULL,'2026-11-27 06:07:18','2026-12-16 02:09:55');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `work_shifts`
--

DROP TABLE IF EXISTS `work_shifts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `work_shifts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `late_tolerance_minutes` int(11) NOT NULL DEFAULT 15,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `work_shifts`
--

LOCK TABLES `work_shifts` WRITE;
/*!40000 ALTER TABLE `work_shifts` DISABLE KEYS */;
INSERT INTO `work_shifts` VALUES (1,'Shift Reguler Pagi','08:00:00','17:00:00',15,1,'2026-12-15 03:47:39','2026-12-15 03:47:39'),(2,'Shift Produksi Siang','13:00:00','21:00:00',15,1,'2026-12-15 03:47:39','2026-12-15 03:47:39');
/*!40000 ALTER TABLE `work_shifts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'eighteen'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-18 16:37:07
