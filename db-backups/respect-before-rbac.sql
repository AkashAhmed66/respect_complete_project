-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: respect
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
-- Table structure for table `brands`
--

DROP TABLE IF EXISTS `brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `brands` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `factories` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `brands`
--

LOCK TABLES `brands` WRITE;
/*!40000 ALTER TABLE `brands` DISABLE KEYS */;
INSERT INTO `brands` VALUES (1,'Demo Brand','brand@respect.test','1,2','2026-12-14 23:20:04','2026-12-14 23:20:04');
/*!40000 ALTER TABLE `brands` ENABLE KEYS */;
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
  PRIMARY KEY (`key`)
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
  PRIMARY KEY (`key`)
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
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(500) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `factoryId` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fi` (`factoryId`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,'Production','2026-12-14 23:20:04','2026-12-14 23:20:04',1),(2,'Quality','2026-12-14 23:20:04','2026-12-14 23:20:04',1),(3,'HR','2026-12-14 23:20:04','2026-12-14 23:20:04',1),(4,'Production','2026-12-14 23:20:04','2026-12-14 23:20:04',2);
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `factorys`
--

DROP TABLE IF EXISTS `factorys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `factorys` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(500) NOT NULL,
  `location` varchar(500) NOT NULL,
  `number_of_workers` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `suspand` int(11) DEFAULT 0,
  `time_zone` varchar(100) DEFAULT NULL,
  `ticketAccess` varchar(5) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `factorys`
--

LOCK TABLES `factorys` WRITE;
/*!40000 ALTER TABLE `factorys` DISABLE KEYS */;
INSERT INTO `factorys` VALUES (1,'Demo Garments Ltd','Gazipur, Dhaka',500,'2026-12-14 23:20:04','2026-12-14 23:20:04',0,'Asia/Dhaka','1'),(2,'Sample Textiles Ltd','Chittagong',300,'2026-12-14 23:20:04','2026-12-14 23:20:04',0,'Asia/Dhaka','1');
/*!40000 ALTER TABLE `factorys` ENABLE KEYS */;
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
-- Table structure for table `happiness`
--

DROP TABLE IF EXISTS `happiness`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `happiness` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `factory_id` int(11) DEFAULT NULL,
  `title` varchar(500) DEFAULT NULL,
  `date` datetime DEFAULT NULL,
  `endDate` datetime DEFAULT NULL,
  `departments` varchar(1000) DEFAULT NULL,
  `imageUrl` varchar(1000) DEFAULT 'happinesss.jpg',
  `category` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fi` (`factory_id`),
  KEY `happiness_feed_index` (`factory_id`,`date`,`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `happiness`
--

LOCK TABLES `happiness` WRITE;
/*!40000 ALTER TABLE `happiness` DISABLE KEYS */;
INSERT INTO `happiness` VALUES (1,'2026-12-15 05:20:05','2026-12-15 05:20:05',1,'How do you feel at work?','2026-12-14 05:20:05','2031-12-15 05:20:05','Production, Quality, HR','happinesss.jpg',NULL);
/*!40000 ALTER TABLE `happiness` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `happiness_responses`
--

DROP TABLE IF EXISTS `happiness_responses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `happiness_responses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `detail` mediumtext DEFAULT NULL,
  `factory_id` int(11) DEFAULT NULL,
  `survey_id` int(11) DEFAULT NULL,
  `answer` int(11) DEFAULT NULL,
  `question_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `happiness_responses_user_survey_index` (`user_id`,`survey_id`),
  KEY `fi` (`factory_id`),
  KEY `si` (`survey_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `happiness_responses`
--

LOCK TABLES `happiness_responses` WRITE;
/*!40000 ALTER TABLE `happiness_responses` DISABLE KEYS */;
/*!40000 ALTER TABLE `happiness_responses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `happy_questions`
--

DROP TABLE IF EXISTS `happy_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `happy_questions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `questions` varchar(1000) NOT NULL,
  `option1` varchar(255) NOT NULL,
  `option2` varchar(255) NOT NULL,
  `option3` varchar(255) DEFAULT NULL,
  `option4` varchar(255) DEFAULT NULL,
  `option5` varchar(255) DEFAULT NULL,
  `happy_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `category` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_parent_child` (`happy_id`),
  CONSTRAINT `fk_parent_child` FOREIGN KEY (`happy_id`) REFERENCES `happiness` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `happy_questions`
--

LOCK TABLES `happy_questions` WRITE;
/*!40000 ALTER TABLE `happy_questions` DISABLE KEYS */;
INSERT INTO `happy_questions` VALUES (1,'How satisfied are you with your working hours?','Very satisfied','Satisfied','Neutral','Dissatisfied','Very dissatisfied',1,'2026-12-14 23:20:05','2026-12-14 23:20:05',NULL),(2,'How safe do you feel in your workplace?','Very satisfied','Satisfied','Neutral','Dissatisfied','Very dissatisfied',1,'2026-12-14 23:20:05','2026-12-14 23:20:05',NULL);
/*!40000 ALTER TABLE `happy_questions` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2024_01_01_000000_create_framework_tables',1),(2,'2024_01_01_000100_create_organisation_tables',1),(3,'2024_01_01_000200_create_content_tables',1),(4,'2024_01_01_000300_create_worker_activity_tables',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notices`
--

DROP TABLE IF EXISTS `notices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(1000) NOT NULL,
  `description` varchar(4000) NOT NULL,
  `date` datetime NOT NULL,
  `imageUrl` varchar(500) NOT NULL DEFAULT 'notice.jpg',
  `author` varchar(255) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `factory_id` bigint(20) DEFAULT NULL,
  `departments` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fi` (`factory_id`),
  KEY `notices_feed_index` (`factory_id`,`date`,`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notices`
--

LOCK TABLES `notices` WRITE;
/*!40000 ALTER TABLE `notices` DISABLE KEYS */;
INSERT INTO `notices` VALUES (1,'Welcome to Respect','Use this app to read factory notices, learn safety tips, take quizzes and raise a grievance safely.','2026-12-14 05:20:05','notice.jpg','HR Department','2026-12-15 05:20:05','2026-12-15 05:20:05',1,'Production, Quality, HR'),(2,'Holiday notice','The factory will remain closed on the upcoming public holiday. Normal shifts resume the next working day.','2026-12-15 02:20:05','notice.jpg','HR Department','2026-12-15 05:20:05','2026-12-15 05:20:05',1,'Production, Quality, HR');
/*!40000 ALTER TABLE `notices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification_counts`
--

DROP TABLE IF EXISTS `notification_counts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification_counts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `factory_id` bigint(20) unsigned NOT NULL,
  `notice_count` int(11) NOT NULL DEFAULT 0,
  `tips_count` int(11) NOT NULL DEFAULT 0,
  `quiz_count` int(11) NOT NULL DEFAULT 0,
  `survey_count` int(11) NOT NULL DEFAULT 0,
  `ticket_count` int(11) NOT NULL DEFAULT 0,
  `training_count` int(11) NOT NULL DEFAULT 0,
  `more_count` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_counts_user_unique` (`user_id`),
  KEY `fi` (`factory_id`),
  CONSTRAINT `notification_counts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification_counts`
--

LOCK TABLES `notification_counts` WRITE;
/*!40000 ALTER TABLE `notification_counts` DISABLE KEYS */;
INSERT INTO `notification_counts` VALUES (1,4,1,2,2,1,1,1,1,0,'2026-12-14 23:20:05','2026-12-14 23:20:05'),(2,5,1,2,2,1,1,0,1,0,'2026-12-14 23:20:05','2026-12-14 23:20:05');
/*!40000 ALTER TABLE `notification_counts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification_queues`
--

DROP TABLE IF EXISTS `notification_queues`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification_queues` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) NOT NULL,
  `not_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_queues_unique` (`type`,`not_id`,`user_id`),
  KEY `ni` (`not_id`),
  KEY `ui` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification_queues`
--

LOCK TABLES `notification_queues` WRITE;
/*!40000 ALTER TABLE `notification_queues` DISABLE KEYS */;
/*!40000 ALTER TABLE `notification_queues` ENABLE KEYS */;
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
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `questions`
--

DROP TABLE IF EXISTS `questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `questions` varchar(1000) NOT NULL,
  `option1` varchar(255) NOT NULL,
  `option2` varchar(255) NOT NULL,
  `option3` varchar(255) DEFAULT NULL,
  `option4` varchar(255) DEFAULT NULL,
  `surveyId` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `answer` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `FK_8eee23e5ccebd4025ecaccda1b2` (`surveyId`),
  CONSTRAINT `FK_8eee23e5ccebd4025ecaccda1b2` FOREIGN KEY (`surveyId`) REFERENCES `surveys` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `questions`
--

LOCK TABLES `questions` WRITE;
/*!40000 ALTER TABLE `questions` DISABLE KEYS */;
INSERT INTO `questions` VALUES (1,'What should you do first when the fire alarm rings?','Keep working','Leave calmly by the nearest exit','Collect your belongings','Call a friend',1,'2026-12-15 05:20:05',NULL,2),(2,'Which item protects your hearing?','Gloves','Safety shoes','Ear plugs','Mask',1,'2026-12-15 05:20:05',NULL,3),(3,'A machine guard is missing. What do you do?','Report it to your supervisor','Use the machine carefully','Ignore it',NULL,1,'2026-12-15 05:20:05',NULL,1);
/*!40000 ALTER TABLE `questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `roleId` int(11) NOT NULL,
  `roleName` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`roleId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Super Admin'),(2,'Factory Admin'),(3,'Employee'),(4,'Visitor');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sections`
--

DROP TABLE IF EXISTS `sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `departmentId` bigint(20) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sections`
--

LOCK TABLES `sections` WRITE;
/*!40000 ALTER TABLE `sections` DISABLE KEYS */;
INSERT INTO `sections` VALUES (1,'Sewing','2026-12-14 23:20:04','2026-12-14 23:20:04',1),(2,'Cutting','2026-12-14 23:20:04','2026-12-14 23:20:04',1);
/*!40000 ALTER TABLE `sections` ENABLE KEYS */;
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
-- Table structure for table `survey_responses`
--

DROP TABLE IF EXISTS `survey_responses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `survey_responses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `factory_id` int(11) DEFAULT NULL,
  `question_id` int(11) DEFAULT NULL,
  `survey_id` int(11) DEFAULT NULL,
  `answer` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `survey_responses_user_survey_index` (`user_id`,`survey_id`),
  KEY `ui` (`user_id`),
  KEY `fi` (`factory_id`),
  KEY `qi` (`question_id`),
  KEY `si` (`survey_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `survey_responses`
--

LOCK TABLES `survey_responses` WRITE;
/*!40000 ALTER TABLE `survey_responses` DISABLE KEYS */;
/*!40000 ALTER TABLE `survey_responses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `surveys`
--

DROP TABLE IF EXISTS `surveys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `surveys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(1000) NOT NULL,
  `date` datetime NOT NULL,
  `imageUrl` varchar(255) NOT NULL DEFAULT 'survey.jpg',
  `author` varchar(255) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `factory_id` bigint(20) DEFAULT NULL,
  `endDate` datetime DEFAULT NULL,
  `departments` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fi` (`factory_id`),
  KEY `surveys_feed_index` (`factory_id`,`date`,`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `surveys`
--

LOCK TABLES `surveys` WRITE;
/*!40000 ALTER TABLE `surveys` DISABLE KEYS */;
INSERT INTO `surveys` VALUES (1,'Workplace safety quiz','2026-12-14 05:20:05','survey.jpg','Safety Team','2026-12-15 05:20:05','2026-12-15 05:20:05',1,'2031-12-15 05:20:05','Production, Quality, HR');
/*!40000 ALTER TABLE `surveys` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ticket_responses`
--

DROP TABLE IF EXISTS `ticket_responses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ticket_responses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `from` varchar(255) NOT NULL,
  `response` varchar(1000) NOT NULL,
  `time` datetime NOT NULL DEFAULT current_timestamp(),
  `ticket_id` int(11) NOT NULL,
  `reply_to_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `edited_at` timestamp NULL DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `ticket_responses_ticket_index` (`ticket_id`,`id`),
  KEY `ti` (`ticket_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ticket_responses`
--

LOCK TABLES `ticket_responses` WRITE;
/*!40000 ALTER TABLE `ticket_responses` DISABLE KEYS */;
INSERT INTO `ticket_responses` VALUES (1,'admin','We are in the process of addressing your grievance, thank you.','2026-12-15 03:20:05',1,NULL,'2026-12-14 23:20:05','2026-12-14 23:20:05',NULL,0),(2,'admin','HR is checking the attendance records and will update you soon.','2026-12-15 04:20:05',1,NULL,'2026-12-14 23:20:05','2026-12-14 23:20:05',NULL,0);
/*!40000 ALTER TABLE `ticket_responses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tickets`
--

DROP TABLE IF EXISTS `tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `topic` varchar(255) NOT NULL,
  `title` varchar(1000) NOT NULL,
  `details` varchar(4000) NOT NULL,
  `imageUrl` varchar(255) NOT NULL DEFAULT 'ticket.jpg',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `factory_id` bigint(20) DEFAULT NULL,
  `status` varchar(100) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `anonymus` int(11) DEFAULT NULL,
  `ticket_number` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tickets_user_index` (`user_id`,`id`),
  KEY `fi` (`factory_id`),
  KEY `ui` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tickets`
--

LOCK TABLES `tickets` WRITE;
/*!40000 ALTER TABLE `tickets` DISABLE KEYS */;
INSERT INTO `tickets` VALUES (1,'WorkingHours','Overtime not recorded','My overtime hours from last week are missing from the attendance sheet.','ticket.jpg','2026-12-15 05:20:05','2026-12-15 05:20:05',1,'open',4,0,'RES-000001');
/*!40000 ALTER TABLE `tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tips`
--

DROP TABLE IF EXISTS `tips`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tips` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(1000) NOT NULL,
  `description` varchar(4000) NOT NULL,
  `date` datetime NOT NULL,
  `imageUrl` varchar(255) NOT NULL DEFAULT 'tips.jpg',
  `author` varchar(255) NOT NULL,
  `categoryId` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `factory_id` bigint(20) DEFAULT NULL,
  `departments` varchar(1000) DEFAULT NULL,
  `link` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fi` (`factory_id`),
  KEY `tips_feed_index` (`factory_id`,`date`,`id`),
  KEY `FK_434a82ce8f516d4135d9f9fc554` (`categoryId`),
  CONSTRAINT `FK_434a82ce8f516d4135d9f9fc554` FOREIGN KEY (`categoryId`) REFERENCES `tipscategories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tips`
--

LOCK TABLES `tips` WRITE;
/*!40000 ALTER TABLE `tips` DISABLE KEYS */;
INSERT INTO `tips` VALUES (1,'Save a little every month','Set aside a small fixed amount each payday. Even a small habit builds a safety net over time.','2026-12-13 05:20:05','tips.jpg','CSR Team',1,'2026-12-15 05:20:05','2026-12-15 05:20:05',1,'Production, Quality, HR',NULL),(2,'Lifting safely','Bend your knees, keep your back straight and hold the load close to your body.','2026-12-14 05:20:05','tips.jpg','Safety Team',3,'2026-12-15 05:20:05','2026-12-15 05:20:05',1,'Production, Quality, HR','https://www.youtube.com/watch?v=dQw4w9WgXcQ');
/*!40000 ALTER TABLE `tips` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tipscategories`
--

DROP TABLE IF EXISTS `tipscategories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tipscategories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category` varchar(255) NOT NULL,
  `logoUrl` varchar(255) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tipscategories`
--

LOCK TABLES `tipscategories` WRITE;
/*!40000 ALTER TABLE `tipscategories` DISABLE KEYS */;
INSERT INTO `tipscategories` VALUES (1,'Financial Literacy','about.jpg','2026-12-15 05:20:05','2026-12-14 23:20:05'),(2,'Health And Well-Being','about.jpg','2026-12-15 05:20:05','2026-12-14 23:20:05'),(3,'Work Place Safety','about.jpg','2026-12-15 05:20:05','2026-12-14 23:20:05'),(4,'People Development','about.jpg','2026-12-15 05:20:05','2026-12-14 23:20:05'),(5,'Others','about.jpg','2026-12-15 05:20:05','2026-12-14 23:20:05');
/*!40000 ALTER TABLE `tipscategories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `trainings`
--

DROP TABLE IF EXISTS `trainings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trainings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(1000) NOT NULL,
  `description` varchar(4000) NOT NULL,
  `imageUrl` varchar(255) NOT NULL DEFAULT 'training.jpg',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `factory_id` int(11) DEFAULT NULL,
  `date` datetime DEFAULT NULL,
  `author` varchar(200) DEFAULT NULL,
  `departments` varchar(1000) DEFAULT NULL,
  `link` varchar(2000) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `trainings_feed_index` (`factory_id`,`date`,`id`),
  KEY `fi` (`factory_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `trainings`
--

LOCK TABLES `trainings` WRITE;
/*!40000 ALTER TABLE `trainings` DISABLE KEYS */;
INSERT INTO `trainings` VALUES (1,'Fire safety basics','A short video on what to do when the fire alarm sounds and how to use the nearest exit.','training.jpg','2026-12-14 23:20:05','2026-12-14 23:20:05',1,'2026-12-12 05:20:05','Safety Team','Production, Quality, HR','https://www.youtube.com/watch?v=dQw4w9WgXcQ');
/*!40000 ALTER TABLE `trainings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(1000) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `countryCode` varchar(4) DEFAULT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `factory_id` bigint(20) DEFAULT NULL,
  `imageUrl` varchar(200) DEFAULT 'user.jpg',
  `factory_name` varchar(1000) DEFAULT NULL,
  `roleId` int(11) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `companyId` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `section` varchar(100) DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `factories` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `fkroleId` (`roleId`),
  KEY `users_phone_index` (`phone`),
  KEY `fi` (`factory_id`),
  CONSTRAINT `fkroleId` FOREIGN KEY (`roleId`) REFERENCES `roles` (`roleId`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Super Admin','superadmin@respect.test','2026-12-14 23:20:04','$2y$12$NkIUKd.Qu6CGHAI1xJvtDOcpkrNuBZQiZgtSvDzL0tUbMuecvfcAe',NULL,'2026-12-14 23:20:04','2026-12-14 23:20:04','880','01700000001',0,'user.jpg',NULL,1,NULL,NULL,NULL,NULL,NULL,'1,2'),(2,'Factory Admin','admin@respect.test','2026-12-14 23:20:04','$2y$12$NkIUKd.Qu6CGHAI1xJvtDOcpkrNuBZQiZgtSvDzL0tUbMuecvfcAe',NULL,'2026-12-14 23:20:04','2026-12-14 23:20:04','880','01700000002',1,'user.jpg','Demo Garments Ltd',2,'HR Manager',NULL,'HR',NULL,NULL,NULL),(3,'Brand Visitor','brand@respect.test','2026-12-14 23:20:04','$2y$12$NkIUKd.Qu6CGHAI1xJvtDOcpkrNuBZQiZgtSvDzL0tUbMuecvfcAe',NULL,'2026-12-14 23:20:04','2026-12-14 23:20:04','880','01700000004',1,'user.jpg',NULL,4,NULL,NULL,NULL,NULL,NULL,'1,2'),(4,'Demo Worker','worker@respect.test','2026-12-14 23:20:04','$2y$12$n9aIZ63oHb1G3rsdHOvVq.yxripa4uTm974yjnBEXhHI2CH8gC8Zi',NULL,'2026-12-14 23:20:04','2026-12-14 23:20:04','880','01700000003',1,'user.jpg','Demo Garments Ltd',3,'Operator','DG-0001','Production','Sewing','female',NULL),(5,'Second Worker','worker2@respect.test','2026-12-14 23:20:04','$2y$12$n9aIZ63oHb1G3rsdHOvVq.yxripa4uTm974yjnBEXhHI2CH8gC8Zi',NULL,'2026-12-14 23:20:04','2026-12-14 23:20:04','880','01700000005',1,'user.jpg','Demo Garments Ltd',3,'Quality Inspector','DG-0002','Quality',NULL,'male',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-15 11:48:59
