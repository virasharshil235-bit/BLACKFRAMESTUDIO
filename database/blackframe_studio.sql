-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: blackframe_studio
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
-- Table structure for table `admin_client_records`
--

DROP TABLE IF EXISTS `admin_client_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_client_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `client_name` varchar(255) NOT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `project_name` varchar(255) DEFAULT NULL,
  `service` varchar(100) DEFAULT NULL,
  `budget` decimal(10,2) DEFAULT 0.00,
  `status` varchar(50) DEFAULT 'Active',
  `payment_status` varchar(50) DEFAULT 'Pending',
  `client_photo` varchar(255) DEFAULT 'assets/images/avatar/avatar.jpg',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_client_records`
--

LOCK TABLES `admin_client_records` WRITE;
/*!40000 ALTER TABLE `admin_client_records` DISABLE KEYS */;
INSERT INTO `admin_client_records` VALUES (4,'Kishu Bhandari','creator','bhandarikishu82@gmail.com','9913155102','Pending Project Selection','General Inquiry',0.00,'Active','Pending','assets/images/avatar/avatar.jpg','Registered via Client Portal','2026-11-24 07:02:52'),(5,'dddddddddd',NULL,'bhandarikishu81@gmail.com','2222222222','ddddddddddd','dev service',150.00,'Active','Pending','assets/images/avatar/avatar.jpg',NULL,'2026-11-28 11:58:17'),(6,'lllll','Direct Order','admin@blackframestudio.com','8780889972','CINEMATIC EDIT','CINEMATIC EDIT',1200.00,'Active','Pending','assets/images/avatar/avatar.jpg','Package: CINEMATIC EDIT\nAspect Ratio: 9:16\nPayment Method: UPI\nRaw Footage Link: C:\\Users\\KISHU\\OneDrive\\Pictures\\Screenshots\n\nInstructions:\nlkkkkkk','2026-11-28 14:50:29');
/*!40000 ALTER TABLE `admin_client_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `client_projects`
--

DROP TABLE IF EXISTS `client_projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `client_projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `client_id` int(11) DEFAULT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `project_title` varchar(255) NOT NULL,
  `service` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `progress` int(11) DEFAULT 0,
  `deadline` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_client_projects_user` (`user_id`),
  CONSTRAINT `fk_client_projects_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `client_projects`
--

LOCK TABLES `client_projects` WRITE;
/*!40000 ALTER TABLE `client_projects` DISABLE KEYS */;
INSERT INTO `client_projects` VALUES (1,3,5,NULL,'ddddddddddd','dev service','dddddddd','Pending',10,'2026-12-03','2026-11-28 11:58:17','2026-11-28 11:58:17');
/*!40000 ALTER TABLE `client_projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clients`
--

DROP TABLE IF EXISTS `clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Active',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clients`
--

LOCK TABLES `clients` WRITE;
/*!40000 ALTER TABLE `clients` DISABLE KEYS */;
/*!40000 ALTER TABLE `clients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `service` varchar(100) NOT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `message` text NOT NULL,
  `reference_link` varchar(255) DEFAULT NULL,
  `budget` varchar(100) DEFAULT NULL,
  `deadline` varchar(100) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'New',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_messages`
--

LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
INSERT INTO `contact_messages` VALUES (1,'lllll','admin@blackframestudio.com','8780889972','CINEMATIC EDIT','Package Order: CINEMATIC EDIT','Package: CINEMATIC EDIT\nAspect Ratio: 9:16\nPayment Method: UPI\nRaw Footage Link: C:\\Users\\KISHU\\OneDrive\\Pictures\\Screenshots\n\nInstructions:\nlkkkkkk','C:\\Users\\KISHU\\OneDrive\\Pictures\\Screenshots','₹1,200.00',NULL,'New','2026-11-28 20:20:29');
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,'New Portfolio Project Added','Nike Commercial VFX Rendered',0,'2026-09-18 13:36:44'),(2,'Cinematic Package Booked','Client Rahul Patel paid deposit',0,'2026-09-18 13:36:44'),(3,'Senior Colorist Onboarded','Added to Editing Team Pipeline',0,'2026-09-18 13:36:44'),(4,'New Client Registered','Kishu Bhandari (bhandarikishu82@gmail.com) created a client account.',0,'2026-11-24 07:02:52'),(5,'New Project Order','dddddddddd booked \'ddddddddddd\' (dev service) - Budget: ₹150.00',0,'2026-11-28 11:58:17'),(6,'New Package Order','lllll ordered \'CINEMATIC EDIT\' (₹1,200) via UPI.',0,'2026-11-28 14:50:29');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `portfolio`
--

DROP TABLE IF EXISTS `portfolio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portfolio` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_title` varchar(255) NOT NULL,
  `client_name` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL,
  `editing_type` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `software_used` varchar(255) NOT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `video_file` varchar(255) DEFAULT NULL,
  `demo_video` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Completed',
  `featured` varchar(20) DEFAULT 'Not Featured',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `portfolio`
--

LOCK TABLES `portfolio` WRITE;
/*!40000 ALTER TABLE `portfolio` DISABLE KEYS */;
INSERT INTO `portfolio` VALUES (1,'Midnight Track Mode on the Duke 250 Black Edition','Night_Fury','MOTOVLOG','Cinematic Night Ride & Color Grading','Midnight Track Mode on the Duke 250 Black Edition 🦇 | Cinematic Night Ride by Night_Fury.','DaVinci Resolve / Premiere Pro','uploads/portfolio/yt_6N1Uu7px8NI.jpg',NULL,'https://www.youtube.com/watch?v=6N1Uu7px8NI','Completed','1','2026-11-28 07:23:44',1),(2,'First Vlog Mein Hi Kaand?! Police Ne Pakad Liya','Night_Fury','VLOG','Fast-Paced Storytelling & Sound Design','FIRST VLOG MEIN HI KAAND?! 😱 Police Ne Pakad Liya 🚨 | New Bike First Ride by Night_Fury.','Premiere Pro / After Effects','uploads/portfolio/yt_8YstPOkPieM.jpg',NULL,'https://www.youtube.com/watch?v=8YstPOkPieM','Completed','1','2026-11-28 07:23:44',2),(3,'Public Relations On My Pet | Cute Dog Ride','Night_Fury','VLOG','Lifestyle & Pet Motorcycle Cinematic','Public Relations On My Pet 😍 | Pet Ride 🐶 | Cute dog motorcycle Ride 🥰 by Night_Fury.','Premiere Pro','uploads/portfolio/yt_AwOZbmBGjvk.jpg',NULL,'https://www.youtube.com/watch?v=AwOZbmBGjvk','Completed','1','2026-11-28 07:23:44',3),(4,'Evening Ride with Friends','Night_Fury','MOTOVLOG','Sunset Ambience & Multi-Cam Ingestion','Evening Ride with friends 😎 by Night_Fury.','Premiere Pro','uploads/portfolio/yt_laAdFHD3q80.jpg',NULL,'https://www.youtube.com/watch?v=laAdFHD3q80','Completed','0','2026-11-28 07:23:44',4),(5,'Cute Little Boy Reaction Clip','Night_Fury','SHORTS','Viral Short-Form & Vertical Color Grade','cute little boy reaction clip #yamaha #mt15 #shorts by Night_Fury.','CapCut Pro / Premiere Pro','uploads/portfolio/yt_i1q4ZbBbPRc.jpg',NULL,'https://www.youtube.com/shorts/i1q4ZbBbPRc','Completed','0','2026-11-28 07:23:44',5),(6,'Not Always Bro vs Bro','Night_Fury','SHORTS','High-Energy Velocity Cut & Audio Sync','Not always Bro vs Bro #mt15 #bullet #automobile #shorts by Night_Fury.','After Effects / Premiere Pro','uploads/portfolio/yt_dRzG5xnhjZk.jpg',NULL,'https://www.youtube.com/shorts/dRzG5xnhjZk','Completed','0','2026-11-28 07:23:44',6);
/*!40000 ALTER TABLE `portfolio` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pricing`
--

DROP TABLE IF EXISTS `pricing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pricing` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `package_name` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT 'SOCIAL',
  `description` text DEFAULT NULL,
  `price` decimal(10,2) DEFAULT 0.00,
  `price_unit` varchar(50) DEFAULT '/ REEL',
  `features` text DEFAULT NULL,
  `demo_video` varchar(255) DEFAULT NULL,
  `popular` tinyint(1) DEFAULT 0,
  `featured` tinyint(1) DEFAULT 0,
  `status` varchar(50) DEFAULT 'Active',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pricing`
--

LOCK TABLES `pricing` WRITE;
/*!40000 ALTER TABLE `pricing` DISABLE KEYS */;
INSERT INTO `pricing` VALUES (1,'CINEMATIC EDIT','CINEMATIC','A cinematic treatment designed to make your footage feel more immersive and visually polished.',1200.00,'/ REEL','Smooth slow motion\nCinematic color grading\nSound design\nBlack bars\nDramatic pacing','https://www.youtube.com/watch?v=6N1Uu7px8NI',0,0,'Active',0,'2026-11-28 11:53:10'),(2,'VELOCITY EDIT','SOCIAL','Fast, energetic editing built around music, rhythm and movement.',1200.00,'/ REEL','Speed ramp\nBeat sync\nFlash effects\nShake effects\nInstagram Reels style','',0,0,'Active',0,'2026-11-28 11:53:10'),(3,'STORYTELLING EDIT','STORYTELLING','Story-focused editing designed to keep viewers engaged from the first frame to the final moment.',1500.00,'/ REEL','Hook → Problem → Solution\nVoice-over sync\nCurated B-roll\nEmotional flow','',0,0,'Active',0,'2026-11-28 11:53:10'),(4,'COMMERCIAL / AD EDIT','COMMERCIAL','Professional promotional editing for brands, products and advertisements.',1500.00,'/ REEL','Product highlights\nText animations\nCall to Action\nBrand colors matching','',0,0,'Active',0,'2026-11-28 11:53:10'),(5,'VLOG EDIT','CONTENT','Engaging vlog editing with rhythm, personality and narrative pacing.',800.00,'/ MINUTE','Travel cuts\nMap animations\nBackground soundtrack\nDaily life storytelling','https://www.youtube.com/watch?v=8YstPOkPieM',0,0,'Active',0,'2026-11-28 11:53:10'),(6,'DOCUMENTARY EDIT','STORYTELLING','Structured editing designed for informative, documentary and long-form storytelling.',2500.00,'/ REEL','Multi-interviews\nHistorical B-roll\nVoice-over restoration\nInformative style','',0,0,'Active',0,'2026-11-28 11:53:10'),(7,'PODCAST EDIT','CONTENT','Clean, engaging podcast editing optimized for modern video platforms.',1200.00,'/ REEL','Multi-camera switching\nAuto-captions\nDynamic zoom cuts\nAudio noise removal','',0,0,'Active',0,'2026-11-28 11:53:10'),(8,'SOCIAL MEDIA EDIT','SOCIAL','High-retention social content designed for Instagram, YouTube Shorts and TikTok.',1000.00,'/ REEL','Fast-paced editing\nViral kinetic captions\nTrending effects\n9:16 vertical format','https://www.youtube.com/shorts/i1q4ZbBbPRc',0,0,'Active',0,'2026-11-28 11:53:10'),(9,'LUXURY / PREMIUM EDIT','PREMIUM','Premium post-production for creators and brands that want a refined visual identity.',2500.00,'/ REEL','Seamless transitions\nRich color grading\nElegant typography\nHigh-end soundscape','',0,0,'Active',0,'2026-11-28 11:53:10'),(10,'MOTION GRAPHICS EDIT','MOTION','Motion-driven visual content with animated graphics and professional visual communication.',3000.00,'/ REEL','Animated text\nCustom icon design\nInfographics\n3D logo animation','',0,0,'Active',0,'2026-11-28 11:53:10'),(11,'AMV / MONTAGE EDIT','MOTION','High-energy edits built around music, effects, transitions and visual intensity.',4000.00,'/ REEL','Beat synchronization\nHeavy VFX & Shaders\nRotoscoping / Masking\nGlow & Whip pans','https://www.youtube.com/watch?v=laAdFHD3q80',0,0,'Active',0,'2026-11-28 11:53:10'),(12,'CUSTOM THUMBNAIL','THUMBNAIL','Eye-catching custom thumbnails designed for maximum click-through rate.',400.00,'/ THUMBNAIL','CTR composition\nHigh-contrast glow\nCustom typography\nPlatform-ready PSD/PNG','',0,0,'Active',0,'2026-11-28 11:53:10'),(13,'dev edit','SOCIAL','ddddd',27500.00,'/ REEL','dddddd','',0,0,'Active',0,'2026-11-28 12:03:57'),(14,'kishu','SOCIAL','cccc',150.00,'/ REEL','v','',0,0,'Active',0,'2026-11-28 14:46:39');
/*!40000 ALTER TABLE `pricing` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_feedback`
--

DROP TABLE IF EXISTS `project_feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `project_feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `video_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `feedback` text NOT NULL,
  `timestamp` varchar(20) DEFAULT '00:00',
  `rating` int(11) DEFAULT 5,
  `status` varchar(50) DEFAULT 'Open',
  `admin_reply` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_feedback_project` (`project_id`),
  KEY `idx_feedback_video` (`video_id`),
  KEY `idx_feedback_user` (`user_id`),
  CONSTRAINT `fk_feedback_project` FOREIGN KEY (`project_id`) REFERENCES `client_projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_feedback_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_feedback_video` FOREIGN KEY (`video_id`) REFERENCES `project_videos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_feedback`
--

LOCK TABLES `project_feedback` WRITE;
/*!40000 ALTER TABLE `project_feedback` DISABLE KEYS */;
/*!40000 ALTER TABLE `project_feedback` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_likes`
--

DROP TABLE IF EXISTS `project_likes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `project_likes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `video_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(50) DEFAULT 'Like',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_likes_project` (`project_id`),
  KEY `idx_likes_video` (`video_id`),
  KEY `idx_likes_user` (`user_id`),
  CONSTRAINT `fk_likes_project` FOREIGN KEY (`project_id`) REFERENCES `client_projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_likes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_likes_video` FOREIGN KEY (`video_id`) REFERENCES `project_videos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_likes`
--

LOCK TABLES `project_likes` WRITE;
/*!40000 ALTER TABLE `project_likes` DISABLE KEYS */;
/*!40000 ALTER TABLE `project_likes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_messages`
--

DROP TABLE IF EXISTS `project_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `project_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `sender_type` enum('client','admin') NOT NULL,
  `message` text NOT NULL,
  `attachment` varchar(500) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_messages_project` (`project_id`),
  CONSTRAINT `fk_messages_project` FOREIGN KEY (`project_id`) REFERENCES `client_projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_messages`
--

LOCK TABLES `project_messages` WRITE;
/*!40000 ALTER TABLE `project_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `project_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_notifications`
--

DROP TABLE IF EXISTS `project_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `project_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `project_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_proj_notif_user` (`user_id`),
  CONSTRAINT `fk_proj_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_notifications`
--

LOCK TABLES `project_notifications` WRITE;
/*!40000 ALTER TABLE `project_notifications` DISABLE KEYS */;
INSERT INTO `project_notifications` VALUES (1,3,1,'Project Submitted','Your project \'ddddddddddd\' has been received by our post-production team.','upload',0,'2026-11-28 11:58:17');
/*!40000 ALTER TABLE `project_notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_revisions`
--

DROP TABLE IF EXISTS `project_revisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `project_revisions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `video_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `revision_request` text NOT NULL,
  `revision_status` varchar(50) DEFAULT 'Requested',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_revisions_project` (`project_id`),
  KEY `idx_revisions_video` (`video_id`),
  KEY `idx_revisions_user` (`user_id`),
  CONSTRAINT `fk_revisions_project` FOREIGN KEY (`project_id`) REFERENCES `client_projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_revisions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_revisions_video` FOREIGN KEY (`video_id`) REFERENCES `project_videos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_revisions`
--

LOCK TABLES `project_revisions` WRITE;
/*!40000 ALTER TABLE `project_revisions` DISABLE KEYS */;
/*!40000 ALTER TABLE `project_revisions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_videos`
--

DROP TABLE IF EXISTS `project_videos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `project_videos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `video_title` varchar(255) NOT NULL,
  `video_type` varchar(50) DEFAULT 'Draft',
  `video_file` varchar(500) DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL,
  `version` varchar(50) DEFAULT 'V1',
  `is_final` tinyint(1) DEFAULT 0,
  `is_preview` tinyint(1) DEFAULT 0,
  `uploaded_by` varchar(50) DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_project_videos_project` (`project_id`),
  CONSTRAINT `fk_project_videos_project` FOREIGN KEY (`project_id`) REFERENCES `client_projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_videos`
--

LOCK TABLES `project_videos` WRITE;
/*!40000 ALTER TABLE `project_videos` DISABLE KEYS */;
/*!40000 ALTER TABLE `project_videos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `services` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `price_unit` varchar(50) DEFAULT 'per video',
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `featured` varchar(20) DEFAULT 'No',
  `status` varchar(50) DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,'CINEMATIC EDIT','CINEMATIC',1200.00,'/ REEL','Smooth slow motion, cinematic color grading, immersive sound design and dramatic finishing.','uploads/services/service_cinematic.jpg','1','Active','2026-11-28 09:00:43',1),(2,'VELOCITY EDIT','SOCIAL',800.00,'/ REEL','Fast-paced, high-retention cuts engineered specifically for social media virality.','uploads/services/service_studio.jpg','1','Active','2026-11-28 09:00:43',2),(3,'COMMERCIAL PROMO','COMMERCIAL',3500.00,'/ PROJECT','High-end advertisements crafted for brands wanting a luxury digital presence.','uploads/services/service_commercial.jpg','1','Active','2026-11-28 09:00:43',3),(4,'DOCUMENTARY CUT','STORYTELLING',5000.00,'/ PROJECT','Long-form narrative building, multicam synchronization, and professional audio restoration.','uploads/services/service_cinematic.jpg','0','Active','2026-11-28 09:00:43',4),(5,'MOTION GRAPHICS','MOTION',0.00,'','Custom visual animations, kinetic typography, and seamless VFX integration.','uploads/services/service_studio.jpg','0','Active','2026-11-28 09:00:43',5),(6,'dev service','electrical',150.00,'project','dev production','uploads/services/1795867014_pic2.jpeg','No','active','2026-11-28 11:56:54',0),(7,'virat','electrical',400.00,'reel','cccccc','uploads/services/1795877035_pic1.png','No','active','2026-11-28 14:43:55',0);
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('auto_backup','1','2026-11-27 09:26:04'),('client_inquiries','1','2026-11-27 09:26:04'),('currency','INR','2026-11-27 09:26:04'),('email','hello@blackframestudio.com','2026-11-27 09:26:04'),('instagram','https://instagram.com','2026-11-27 09:26:04'),('linkedin','https://linkedin.com','2026-11-27 09:26:04'),('location','Surat, Gujarat, India ù Working Globally','2026-11-27 09:26:04'),('maintenance_mode','0','2026-11-27 09:26:04'),('phone','+91 98765 43210','2026-11-27 09:26:04'),('studio_name','BlackFrame Studio','2026-11-27 09:26:04'),('working_hours','MON - SAT: 10:00 AM - 08:00 PM IST','2026-11-27 09:26:04'),('youtube','https://youtube.com','2026-11-27 09:26:04');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team`
--

DROP TABLE IF EXISTS `team`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `team` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL DEFAULT '',
  `bio` text DEFAULT NULL,
  `role` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Active',
  `is_core` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `experience` varchar(100) DEFAULT '5+ Years',
  `skills` varchar(255) DEFAULT 'Creative Direction, Post-Production',
  `instagram` varchar(255) DEFAULT '',
  `linkedin` varchar(255) DEFAULT '',
  `youtube` varchar(255) DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team`
--

LOCK TABLES `team` WRITE;
/*!40000 ALTER TABLE `team` DISABLE KEYS */;
INSERT INTO `team` VALUES (1,'Harshil Viras','Founder and Studio Head at BlackFrame Studio. Pioneer in cinematic video editing, visual storytelling, color grading, and executive studio direction for premier global brands and creators.','Founder & Studio Head','harshil@blackframestudio.com','+91 98765 43211','uploads/team/harshil_viras.jpg','Active',1,'2026-11-27 11:18:04',1,'8+ Years','Studio Leadership, Cinematic Direction, High-End Video Editing, Color Grading','https://instagram.com/blackframestudio','https://linkedin.com/company/blackframestudio','https://youtube.com/@blackframestudio'),(2,'Krishu Bhandari','Chief Executive Officer at BlackFrame Studio. Directing corporate strategy, international client partnerships, talent acquisition, and driving scalable growth across creative media markets.','Chief Executive Officer (CEO)','krishu@blackframestudio.com','+91 98765 43212','uploads/team/devashish_asthana.jpg','Active',1,'2026-11-27 11:18:04',2,'6+ Years','Executive Leadership, Business Strategy, Global Client Relations, Media Management','https://instagram.com/blackframestudio','https://linkedin.com/company/blackframestudio','https://youtube.com/@blackframestudio');
/*!40000 ALTER TABLE `team` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `testimonials`
--

DROP TABLE IF EXISTS `testimonials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `testimonials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `client_name` varchar(150) NOT NULL,
  `company` varchar(150) DEFAULT NULL,
  `quote` text NOT NULL,
  `status` varchar(50) DEFAULT 'Active',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `testimonials`
--

LOCK TABLES `testimonials` WRITE;
/*!40000 ALTER TABLE `testimonials` DISABLE KEYS */;
/*!40000 ALTER TABLE `testimonials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `designation` varchar(150) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` varchar(50) DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Harshil Krishu','harshilkrishu123','harshilkrishu123@blackframestudio.com',NULL,NULL,NULL,'$2y$10$Snau.pgT8PcVYke7ihY3ouw070kBHZP8go2YqMeDhinNxjNOzrXg.','admin','2026-11-27 09:26:04'),(2,'Kishu Bhandari',NULL,'bhandarikishu82@gmail.com',NULL,NULL,NULL,'$2y$10$xPNdf8azWOWAq8Ivt7Sk5.mmNNr1QFwMfgeRbxyNZ1Agme.Pphoa.','client','2026-11-27 09:26:04'),(3,'dddddddddd',NULL,'bhandarikishu81@gmail.com','2222222222',NULL,NULL,'$2y$10$iOfmZr9EI.EYqCOvIO1Le.TMKcj2MFGz20XlU9tv6/gk71UO8YlO6','client','2026-11-28 11:58:17');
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

-- Dump completed on 2026-11-28 20:33:02
