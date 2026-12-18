-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: astrava_db
-- ------------------------------------------------------
-- Server version	8.0.30

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `astrava_db`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `astrava_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `astrava_db`;

--
-- Table structure for table `admin_audit_logs`
--

DROP TABLE IF EXISTS `admin_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin_audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `admin_user_id` int DEFAULT NULL,
  `target_user_id` int DEFAULT NULL,
  `action_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin_audit_created_at` (`created_at`),
  KEY `idx_admin_audit_target` (`target_user_id`),
  KEY `admin_user_id` (`admin_user_id`),
  CONSTRAINT `admin_audit_logs_ibfk_1` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `admin_audit_logs_ibfk_2` FOREIGN KEY (`target_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_audit_logs`
--

LOCK TABLES `admin_audit_logs` WRITE;
/*!40000 ALTER TABLE `admin_audit_logs` DISABLE KEYS */;
INSERT INTO `admin_audit_logs` VALUES (6,NULL,5,'bootstrap_admin','Initial admin promoted via CLI','2026-12-02 14:35:54'),(7,5,1,'user_status_changed','Status: active -> suspended','2026-12-03 03:02:32'),(8,5,1,'user_status_changed','Status: suspended -> deleted','2026-12-03 03:02:41'),(11,5,1,'user_status_changed','Status: deleted -> suspended','2026-12-03 03:48:52'),(14,5,9,'user_created','Akun dibuat: valen@gmail.com','2026-12-10 03:54:16');
/*!40000 ALTER TABLE `admin_audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `habits`
--

DROP TABLE IF EXISTS `habits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `habits` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `category` enum('Aktivitas Fisik','Tidur','Nutrisi') COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `log_time` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value_num` decimal(8,1) NOT NULL,
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `log_date` date NOT NULL DEFAULT (curdate()),
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `habits_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `habits`
--

LOCK TABLES `habits` WRITE;
/*!40000 ALTER TABLE `habits` DISABLE KEYS */;
INSERT INTO `habits` VALUES (1,1,'Aktivitas Fisik','Yoga Pagi & Peregangan','06:30',25.0,'mnt','2026-12-02','2026-12-02 07:08:52'),(2,1,'Nutrisi','Sarapan: Oatmeal, Pisang & Telur','08:00',420.0,'kkal','2026-12-02','2026-12-02 07:08:52'),(3,1,'Nutrisi','Makan Siang: Nasi Merah & Ayam','12:30',640.0,'kkal','2026-12-02','2026-12-02 07:08:52'),(4,1,'Aktivitas Fisik','Jalan Cepat Sore di Taman','17:15',20.0,'mnt','2026-12-02','2026-12-02 07:08:52'),(5,1,'Tidur','Tidur Malam Berkualitas','22:30',7.5,'jam','2026-12-02','2026-12-02 07:08:52'),(10,2,'Aktivitas Fisik','soni','17:00',50.0,'mnt','2026-12-02','2026-12-02 08:21:54'),(12,2,'Aktivitas Fisik','joging','17:00',30.0,'mnt','2026-12-02','2026-12-02 08:58:07'),(13,2,'Nutrisi','makan malam','17:00',300.0,'kkal','2026-12-02','2026-12-02 08:58:18'),(15,2,'Nutrisi','makan sehat','17:00',100.0,'kkal','2026-12-02','2026-12-02 11:48:25'),(16,2,'Tidur','tidur malam','10:00',8.0,'jam','2026-12-02','2026-12-02 11:49:05'),(17,2,'Nutrisi','12000','17:00',1200.0,'kkal','2026-12-02','2026-12-02 11:49:37'),(18,5,'Nutrisi','makan bakso','17:00',200.0,'kkal','2026-12-03','2026-12-03 02:32:29'),(19,2,'Tidur','hhhh','17:00',2.0,'jam','2026-12-08','2026-12-08 01:37:28'),(20,5,'Aktivitas Fisik','joging','17:00',30.0,'mnt','2026-12-09','2026-12-09 16:34:10'),(21,5,'Aktivitas Fisik','jogging sore','17:00',60.0,'mnt','2026-12-10','2026-12-10 02:57:04'),(22,2,'Aktivitas Fisik','jogging','17:00',30.0,'mnt','2026-12-10','2026-12-10 03:10:18'),(24,5,'Aktivitas Fisik','jogginf','17:00',30.0,'mnt','2026-12-17','2026-12-17 16:08:07'),(25,5,'Nutrisi','makan','17:00',300.0,'kkal','2026-12-17','2026-12-17 16:09:29');
/*!40000 ALTER TABLE `habits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `health_profiles`
--

DROP TABLE IF EXISTS `health_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `health_profiles` (
  `user_id` int NOT NULL,
  `blood_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'O+',
  `blood_pressure` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '120/80 mmHg',
  `allergy` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Tidak ada alergi tercatat',
  `height_cm` decimal(5,1) NOT NULL DEFAULT '165.0',
  `weight_kg` decimal(5,1) NOT NULL DEFAULT '60.0',
  `waist_cm` decimal(5,1) NOT NULL DEFAULT '72.0',
  PRIMARY KEY (`user_id`),
  CONSTRAINT `health_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `health_profiles`
--

LOCK TABLES `health_profiles` WRITE;
/*!40000 ALTER TABLE `health_profiles` DISABLE KEYS */;
INSERT INTO `health_profiles` VALUES (1,'O+','118/76 mmHg','Tidak ada alergi tercatat',165.0,59.4,72.0),(2,'O+','120/80 mmHg','Tidak ada alergi tercatat',150.0,48.0,70.0),(5,'O+','120/80 mmHg','Tidak ada alergi tercatat',190.0,80.0,90.0),(9,'O+','120/80 mmHg','Tidak ada alergi tercatat',165.0,60.0,72.0);
/*!40000 ALTER TABLE `health_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medication_history`
--

DROP TABLE IF EXISTS `medication_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `medication_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `medication_id` int DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dosage` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `med_time` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `taken_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `medication_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medication_history`
--

LOCK TABLES `medication_history` WRITE;
/*!40000 ALTER TABLE `medication_history` DISABLE KEYS */;
INSERT INTO `medication_history` VALUES (1,1,1,'Vitamin D3 1000 IU','1 kapsul ├óÔé¼┬ó Sesudah sarapan','08:00','2026-12-02 07:08:52'),(2,1,2,'Vitamin C 500 mg','1 tablet ├óÔé¼┬ó Sesudah makan siang','12:30','2026-12-02 07:08:52'),(3,1,3,'Omega-3 Fish Oil','1 softgel ├óÔé¼┬ó Sesudah makan malam','20:00','2026-12-02 07:18:18'),(4,1,4,'Magnesium Glycinate','1 kapsul ├óÔé¼┬ó Sebelum tidur','21:30','2026-12-02 07:18:34'),(5,2,6,'momok2','2','13:00','2026-12-02 07:37:44'),(14,2,8,'wow','2','13:00','2026-12-02 11:47:04'),(15,2,5,'paracetamol','2 tablet sesudah makan','13:00','2026-12-02 11:47:06'),(16,2,9,'zinc','1','13:00','2026-12-02 11:47:08'),(17,2,7,'anjay1','1','13:00','2026-12-02 11:47:10'),(19,2,9,'zinc','1','13:00','2026-12-03 00:48:20'),(20,2,5,'paracetamol','2 tablet sesudah makan','13:00','2026-12-03 03:17:43'),(22,5,12,'Zinc 30mg','2 tablet sesudah makan','19:00','2026-12-09 12:44:21'),(23,5,12,'Zinc 30mg','2 tablet sesudah makan','19:00','2026-12-10 02:57:13'),(24,2,9,'zinc','1','13:00','2026-12-10 03:10:27'),(27,5,14,'suplemen','2 tablet sesudah makan','13:00','2026-12-17 16:12:07');
/*!40000 ALTER TABLE `medication_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medication_logs`
--

DROP TABLE IF EXISTS `medication_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `medication_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `medication_id` int NOT NULL,
  `dose_date` date NOT NULL,
  `taken` tinyint(1) NOT NULL DEFAULT '1',
  `taken_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_medication_daily` (`medication_id`,`dose_date`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `medication_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `medication_logs_ibfk_2` FOREIGN KEY (`medication_id`) REFERENCES `medications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=90 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medication_logs`
--

LOCK TABLES `medication_logs` WRITE;
/*!40000 ALTER TABLE `medication_logs` DISABLE KEYS */;
INSERT INTO `medication_logs` VALUES (1,1,1,'2026-12-02',1,'2026-12-02 07:08:52'),(2,1,2,'2026-12-02',1,'2026-12-02 07:08:52'),(3,1,3,'2026-12-02',1,'2026-12-02 07:18:18'),(4,1,4,'2026-12-02',1,'2026-12-02 07:18:34'),(77,2,5,'2026-12-02',1,'2026-12-02 11:47:06'),(78,2,9,'2026-12-02',1,'2026-12-02 11:47:08'),(81,2,9,'2026-12-03',1,'2026-12-03 00:48:20'),(82,2,5,'2026-12-03',1,'2026-12-03 03:17:43'),(84,5,12,'2026-12-09',1,'2026-12-09 12:44:21'),(85,5,12,'2026-12-10',1,'2026-12-10 02:57:13'),(86,2,9,'2026-12-10',1,'2026-12-10 03:10:27'),(89,5,14,'2026-12-17',1,'2026-12-17 16:12:07');
/*!40000 ALTER TABLE `medication_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medications`
--

DROP TABLE IF EXISTS `medications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `medications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `med_time` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dosage` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `taken` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `medications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medications`
--

LOCK TABLES `medications` WRITE;
/*!40000 ALTER TABLE `medications` DISABLE KEYS */;
INSERT INTO `medications` VALUES (1,1,'Vitamin D3 1000 IU','08:00','1 kapsul ├óÔé¼┬ó Sesudah sarapan',0,'2026-12-02 07:08:52'),(2,1,'Vitamin C 500 mg','12:30','1 tablet ├óÔé¼┬ó Sesudah makan siang',0,'2026-12-02 07:08:52'),(3,1,'Omega-3 Fish Oil','20:00','1 softgel ├óÔé¼┬ó Sesudah makan malam',0,'2026-12-02 07:08:52'),(4,1,'Magnesium Glycinate','21:30','1 kapsul ├óÔé¼┬ó Sebelum tidur',0,'2026-12-02 07:08:52'),(5,2,'paracetamol','13:00','2 tablet sesudah makan',0,'2026-12-02 07:35:33'),(9,2,'zinc','13:00','1',0,'2026-12-02 11:33:36'),(12,5,'Zinc 30mg','19:00','2 tablet sesudah makan',0,'2026-12-03 01:24:36'),(13,2,'Vitamin C','07:30','1 Tablet & Sesudah Makan',0,'2026-12-03 03:19:24'),(14,5,'suplemen','13:00','2 tablet sesudah makan',0,'2026-12-09 12:44:34'),(16,5,'zinc 20','13:00','1',0,'2026-12-17 16:10:33'),(17,5,'paracetamol','14:00','2 tablet sesudah makan',0,'2026-12-17 16:11:56');
/*!40000 ALTER TABLE `medications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_profiles`
--

DROP TABLE IF EXISTS `user_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_profiles` (
  `user_id` int NOT NULL,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `age` int NOT NULL DEFAULT '25',
  PRIMARY KEY (`user_id`),
  CONSTRAINT `user_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_profiles`
--

LOCK TABLES `user_profiles` WRITE;
/*!40000 ALTER TABLE `user_profiles` DISABLE KEYS */;
INSERT INTO `user_profiles` VALUES (1,'Nadia Rahma',27),(2,'nur akbar',25),(5,'Administrator ASTRAVA',25),(9,'valen',25);
/*!40000 ALTER TABLE `user_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `account_status` enum('active','suspended','deleted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `deleted_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `last_activity_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'nadia@astrava.id','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user','suspended',NULL,'2026-12-03 09:40:50','2026-12-03 09:40:50','2026-12-02 07:08:52'),(2,'test@gmail.com','$2y$12$Jn8MULySdqw57ScaeiGUGeeNfPKhyEUa.gooBRo5Q4I0wJt44g3A6','user','active',NULL,'2026-12-13 16:18:01','2026-12-13 16:18:01','2026-12-02 07:25:16'),(5,'admin@astrava.id','$2y$12$v2/PLTAzT/fGve/fHPUsFO9b8iHf5FA4gsIZ5QA1n0PdeHXJN1HCK','admin','active',NULL,'2026-12-17 22:52:46','2026-12-17 23:08:39','2026-12-02 14:35:40'),(9,'valen@gmail.com','$2y$12$/Hji1kiCcCPkfB0s244vUe16/ZhPnPyocEh2VyHHg5i10ocuYlLfa','user','active',NULL,'2026-12-10 10:54:33','2026-12-10 10:54:33','2026-12-10 03:54:16');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `water_logs`
--

DROP TABLE IF EXISTS `water_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `water_logs` (
  `user_id` int NOT NULL,
  `log_date` date NOT NULL,
  `glasses` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`user_id`,`log_date`),
  CONSTRAINT `water_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `water_logs`
--

LOCK TABLES `water_logs` WRITE;
/*!40000 ALTER TABLE `water_logs` DISABLE KEYS */;
INSERT INTO `water_logs` VALUES (1,'2026-12-02',6),(1,'2026-12-05',6),(2,'2026-12-02',4),(2,'2026-12-05',5),(2,'2026-12-08',8),(5,'2026-12-03',1),(5,'2026-12-05',0),(5,'2026-12-10',3),(5,'2026-12-17',1);
/*!40000 ALTER TABLE `water_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'astrava_db'
--

--
-- Dumping routines for database 'astrava_db'
--
/*!50003 DROP FUNCTION IF EXISTS `fn_bmi` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_bmi`(p_height_cm DECIMAL(5,1), p_weight_kg DECIMAL(5,1)) RETURNS decimal(5,1)
    NO SQL
    DETERMINISTIC
RETURN ROUND(
  p_weight_kg / POW(GREATEST(0.5, p_height_cm / 100), 2),
  1
) ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-17 23:13:27
