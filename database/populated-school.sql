-- School demonstration snapshot. Import once into a new empty database; then visit setup.php to create your own administrator.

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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `api_tokens` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `user_id` (`user_id`),
  KEY `expires_at` (`expires_at`),
  CONSTRAINT `api_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `api_tokens` DISABLE KEYS */;
INSERT INTO `api_tokens` VALUES (1,2,'42238b9f043fc2f14e747727b6c35941d094906e7afdfd4a7e039d83682b8274','2001-01-02 00:00:00','2000-12-31 18:00:00');
/*!40000 ALTER TABLE `api_tokens` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `applications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(40) NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `program_id` int(10) unsigned NOT NULL,
  `student_name` varchar(150) NOT NULL,
  `dob` date NOT NULL,
  `gender` varchar(30) DEFAULT NULL,
  `guardian_name` varchar(150) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(190) NOT NULL,
  `address` varchar(1000) NOT NULL,
  `status` enum('pending','accepted','rejected','withdrawn') NOT NULL DEFAULT 'pending',
  `admin_note` varchar(1000) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  UNIQUE KEY `user_id` (`user_id`,`program_id`),
  KEY `program_id` (`program_id`),
  CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `applications` DISABLE KEYS */;
INSERT INTO `applications` VALUES (1,'SAMPLE-ADMISSION-01',2,1,'Sample Applicant','2014-05-14',NULL,'Sample Guardian','00000000000','sample.applicant@example.invalid','Sample address','pending',NULL,'2026-11-19 06:57:50','2026-11-19 06:57:50');
/*!40000 ALTER TABLE `applications` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendance` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `date` date NOT NULL,
  `status` enum('present','absent','late','excused') NOT NULL,
  `note` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_id` (`student_id`,`date`),
  CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `attendance` DISABLE KEYS */;
INSERT INTO `attendance` VALUES (1,1,'2026-11-19','present','Sample attendance'),(2,1,'2026-11-18','late','Sample attendance'),(3,1,'2026-11-17','absent','Sample attendance'),(4,2,'2026-11-19','late','Sample attendance'),(5,2,'2026-11-18','absent','Sample attendance'),(6,2,'2026-11-17','present','Sample attendance'),(7,3,'2026-11-19','absent','Sample attendance'),(8,3,'2026-11-18','present','Sample attendance'),(9,3,'2026-11-17','late','Sample attendance');
/*!40000 ALTER TABLE `attendance` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `entity` varchar(80) NOT NULL,
  `entity_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `audit_events_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `audit_events` DISABLE KEYS */;
INSERT INTO `audit_events` VALUES (1,1,'sample_seed_v1','sample_dataset',NULL,'2026-11-19 06:57:51');
/*!40000 ALTER TABLE `audit_events` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `classes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `classes` DISABLE KEYS */;
INSERT INTO `classes` VALUES (12,'Eight'),(15,'Ex-Ten'),(8,'Five'),(7,'Four'),(3,'KG'),(13,'Nine'),(2,'Nursery'),(4,'One'),(1,'Play'),(11,'Seven'),(9,'Six'),(10,'Six (Cadet)'),(16,'STD-01'),(17,'STD-02'),(18,'STD-03'),(14,'Ten'),(6,'Three'),(5,'Two');
/*!40000 ALTER TABLE `classes` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exams` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `session_year` smallint(5) unsigned NOT NULL,
  `class_id` int(10) unsigned NOT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `class_id` (`class_id`),
  CONSTRAINT `exams_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `exams` DISABLE KEYS */;
INSERT INTO `exams` VALUES (1,'Sample mathematics assessment',2026,9,1);
/*!40000 ALTER TABLE `exams` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gallery` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `image_url` varchar(500) NOT NULL,
  `caption` varchar(500) DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `gallery` DISABLE KEYS */;
INSERT INTO `gallery` VALUES (1,'অনুষ্ঠানের আর্কাইভ · 1','assets/school-event.jpg','মূল সাইটের প্রকাশিত অনুষ্ঠানের ছবি।',1),(2,'অনুষ্ঠানের আর্কাইভ · 2','assets/school-gallery.jpg','মূল সাইটের প্রকাশিত অনুষ্ঠানের ছবি।',1),(3,'অনুষ্ঠানের আর্কাইভ · 3','assets/school-banner.jpg','মূল সাইটের প্রকাশিত অনুষ্ঠানের ছবি।',1);
/*!40000 ALTER TABLE `gallery` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoices` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `title` varchar(190) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `due_date` date NOT NULL,
  `status` enum('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,1,'Sample learning materials',300.00,'2026-11-19','paid','2026-11-19 06:57:50'),(2,2,'Sample learning materials',300.00,'2026-11-19','partial','2026-11-19 06:57:50'),(3,3,'Sample learning materials',300.00,'2026-11-19','unpaid','2026-11-19 06:57:51');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `leaders` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `title` varchar(150) NOT NULL,
  `summary` varchar(500) DEFAULT NULL,
  `body` mediumtext DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `leaders` DISABLE KEYS */;
INSERT INTO `leaders` VALUES (52,'D. Dewan Mohammad Emdad Hossain','অধ্যক্ষ','আনন্দময় শিক্ষায় আলোকিত আগামী গড়ার আহ্বান।','মূল সাইটে অধ্যক্ষের বার্তায় যুগোপযোগী শিক্ষা এবং শিক্ষার্থীদের দক্ষ মানুষ হিসেবে গড়ে তোলার প্রত্যয় প্রকাশ করা হয়েছে। নামের বানান মূল সাইটের বিভিন্ন স্থানে ভিন্ন; প্রকাশের আগে নিশ্চিত করুন।','assets/principal.jpg',3,1),(53,'Dr. Rakib Rumy','ব্যবস্থাপনা পরিচালক','জ্ঞান, দক্ষতা ও মানবিক মূল্যবোধ নিয়ে এগিয়ে চলা।','মূল সাইটের পরিচালকের বার্তায় আধুনিক ও বাস্তবমুখী শিক্ষা, সৃজনশীলতা এবং পরিবার ও শিক্ষাপ্রতিষ্ঠানের সহযোগিতার বিষয় উঠে এসেছে। এটি মূল বার্তার সংক্ষিপ্তসার।','assets/director.png',2,1),(54,'শহীদুল আলম শহীদ','প্রতিষ্ঠাতা চেয়ারম্যান','সুশিক্ষার মাধ্যমে সম্ভাবনাকে বিকশিত করার প্রত্যয়।','মূল সাইটের প্রতিষ্ঠাতা চেয়ারম্যানের বার্তায় সবার জন্য মানসম্মত শিক্ষা এবং শিক্ষার্থীদের সম্ভাবনা বিকাশের ওপর গুরুত্ব দেওয়া হয়েছে। এটি মূল বার্তার সংক্ষিপ্তসার; সরাসরি উদ্ধৃতি নয়।','assets/chairman.png',1,1);
/*!40000 ALTER TABLE `leaders` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lessons` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL,
  `class_id` int(10) unsigned NOT NULL,
  `department` varchar(100) NOT NULL DEFAULT 'General',
  `subject` varchar(150) NOT NULL,
  `youtube_id` varchar(11) NOT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `class_id` (`class_id`),
  CONSTRAINT `lessons_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `lessons` DISABLE KEYS */;
INSERT INTO `lessons` VALUES (1,'Sample lesson · Numerators and denominators',9,'General','Mathematics','3XOt1fjWKi8',1);
/*!40000 ALTER TABLE `lessons` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `attempt_key` char(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `attempt_key` (`attempt_key`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
INSERT INTO `login_attempts` VALUES (1,'bc271734434b2cd9ffc4057e55867a393bc9a67a5b0c16863f9a434cd53a98a5','2000-12-31 18:00:00');
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `body` text NOT NULL,
  `status` enum('unread','read','archived') NOT NULL DEFAULT 'unread',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES (1,'Sample Guardian','sample.guardian@example.invalid','Sample timetable enquiry','Where can I find the weekly class timetable?','unread','2026-11-19 06:57:51');
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notices` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kind` enum('notice','news') NOT NULL DEFAULT 'notice',
  `title` varchar(250) NOT NULL,
  `body` mediumtext NOT NULL,
  `category` varchar(80) NOT NULL DEFAULT 'সাধারণ',
  `published_at` date NOT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `kind` (`kind`,`status`,`published_at`)
) ENGINE=InnoDB AUTO_INCREMENT=188 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `notices` DISABLE KEYS */;
INSERT INTO `notices` VALUES (175,'notice','প্লে থেকে দশম শ্রেণিতে ভর্তি বিজ্ঞপ্তি','মূল ওয়েবসাইটে ৭ ডিসেম্বর ২০২৩ তারিখে প্রকাশিত ভর্তি বিজ্ঞপ্তিতে আবাসিক ও অনাবাসিক শিক্ষার্থীদের আলাদা শিফটের উল্লেখ রয়েছে। এটি পুরোনো বিজ্ঞপ্তির সংক্ষিপ্তসার। বর্তমান ভর্তি, ফি ও সময়সীমা জানতে স্কুল অফিসে যোগাযোগ করুন।','আর্কাইভ','2023-12-07','published','2026-11-19 06:57:49','2026-11-19 06:57:49'),(185,'news','মূল ওয়েবসাইটের ভর্তি সংক্রান্ত আপডেট','মূল সাইটে প্রকাশিত পুরোনো ভর্তি আপডেট। বিদ্যালয়ের বর্তমান নীতিমালা ও আবেদনের তারিখ অফিস থেকে যাচাই করুন।','আর্কাইভ','2023-12-07','published','2026-11-19 06:57:49','2026-11-19 06:57:49'),(186,'notice','নমুনা · গণিত অনুশীলনের পাতা','এটি শিক্ষার্থীদের জন্য একটি নমুনা প্রকাশনা।','নমুনা','2026-11-19','published','2026-11-19 06:57:51','2026-11-19 06:57:51'),(187,'news','নমুনা · পাঠাগারে বই পড়ার অনুশীলন','এটি শিক্ষার্থীদের জন্য একটি নমুনা প্রকাশনা।','নমুনা','2026-11-19','published','2026-11-19 06:57:51','2026-11-19 06:57:51');
/*!40000 ALTER TABLE `notices` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) NOT NULL,
  `title` varchar(190) NOT NULL,
  `subtitle` varchar(190) DEFAULT NULL,
  `body` mediumtext DEFAULT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `pages` DISABLE KEYS */;
INSERT INTO `pages` VALUES (1,'history','প্রতিষ্ঠানের ইতিহাস','Our story','','published','2026-11-19 06:57:49'),(2,'committee','ম্যানেজিং কমিটি','Managing committee','','published','2026-11-19 06:57:49'),(3,'about','আমাদের কথা','About our school','','published','2026-11-19 06:57:49'),(4,'meals','খাদ্য তালিকা','Residential meal plan','','published','2026-11-19 06:57:49'),(5,'labs','বিজ্ঞান ও কম্পিউটার ল্যাব','Learn through discovery','নমুনা পাঠ: অণুবীক্ষণ যন্ত্রের অংশ চিহ্নিত করুন এবং পর্যবেক্ষণ লিখুন।','published','2026-11-19 06:57:51'),(6,'library','লাইব্রেরি','A world of books','নমুনা পাঠাভ্যাস: একটি গল্প বেছে নিয়ে তার চরিত্র ও কাহিনি নিয়ে আলোচনা করুন।','published','2026-11-19 06:57:51'),(7,'students','শিক্ষার্থীদের তথ্য','Student information','','published','2026-11-19 06:57:49'),(8,'attendance','উপস্থিতি','Student attendance','','published','2026-11-19 06:57:49'),(9,'fees','ভর্তি ফি','Admission fee information','নমুনা হিসাব: শিক্ষাসামগ্রীর জন্য ৩০০ টাকার একটি উদাহরণ ইনভয়েস রয়েছে।','published','2026-11-19 06:57:51'),(10,'primary','প্রাথমিক শাখায় ভর্তি','Primary admission','','published','2026-11-19 06:57:49'),(11,'secondary','মাধ্যমিক শাখায় ভর্তি','Secondary admission','','published','2026-11-19 06:57:49'),(12,'careers','ক্যারিয়ার','Grow with our school','','published','2026-11-19 06:57:49'),(13,'assignments','অ্যাসাইনমেন্ট ফলাফল','Assignment archive','','published','2026-11-19 06:57:49'),(14,'jsc-results','JSC Test 2019','Historical result archive','','published','2026-11-19 06:57:49');
/*!40000 ALTER TABLE `pages` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` int(10) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` varchar(50) NOT NULL,
  `reference` varchar(100) NOT NULL,
  `received_at` date NOT NULL,
  `recorded_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_id` (`invoice_id`,`reference`),
  KEY `recorded_by` (`recorded_by`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
  CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,1,300.00,'Sample entry','SAMPLE-RECEIPT-1','2026-11-19',1,'2026-11-19 06:57:50'),(2,2,100.00,'Sample entry','SAMPLE-RECEIPT-2','2026-11-19',1,'2026-11-19 06:57:50');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `programs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `class_id` int(10) unsigned NOT NULL,
  `department` varchar(100) NOT NULL DEFAULT 'General',
  `session_year` smallint(5) unsigned NOT NULL,
  `shift` varchar(50) NOT NULL,
  `medium` varchar(50) NOT NULL,
  `residence` enum('Residential','Non-residential') NOT NULL DEFAULT 'Non-residential',
  `application_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `opens_on` date NOT NULL,
  `closes_on` date NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `class_id` (`class_id`),
  CONSTRAINT `programs_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `programs` DISABLE KEYS */;
INSERT INTO `programs` VALUES (1,9,'Sample academic program',2026,'Morning','Bangla','Non-residential',100.00,'2026-11-19','2026-12-19',0);
/*!40000 ALTER TABLE `programs` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `resources` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL,
  `type` enum('weekly-syllabus','question','answer','syllabus') NOT NULL,
  `class_id` int(10) unsigned NOT NULL,
  `department` varchar(100) NOT NULL DEFAULT 'General',
  `session_year` smallint(5) unsigned NOT NULL,
  `week_no` smallint(5) unsigned DEFAULT NULL,
  `file_id` int(10) unsigned NOT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `class_id` (`class_id`),
  KEY `file_id` (`file_id`),
  CONSTRAINT `resources_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`),
  CONSTRAINT `resources_ibfk_2` FOREIGN KEY (`file_id`) REFERENCES `uploads` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `resources` DISABLE KEYS */;
INSERT INTO `resources` VALUES (1,'Sample fractions weekly syllabus','weekly-syllabus',9,'General',2026,1,1,1,'2026-11-19 06:57:51'),(2,'Sample fractions question','question',9,'General',2026,1,2,1,'2026-11-19 06:57:51'),(3,'Sample fractions answer','answer',9,'General',2026,1,3,1,'2026-11-19 06:57:51'),(4,'Sample fractions syllabus','syllabus',9,'General',2026,1,4,1,'2026-11-19 06:57:51');
/*!40000 ALTER TABLE `resources` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `results` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `exam_id` int(10) unsigned NOT NULL,
  `subject` varchar(150) NOT NULL,
  `full_marks` decimal(7,2) NOT NULL,
  `marks` decimal(7,2) NOT NULL,
  `grade` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_id` (`student_id`,`exam_id`,`subject`),
  KEY `exam_id` (`exam_id`),
  CONSTRAINT `results_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  CONSTRAINT `results_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `results` DISABLE KEYS */;
INSERT INTO `results` VALUES (1,1,1,'Mathematics',100.00,84.00,NULL),(2,2,1,'Mathematics',100.00,76.00,NULL),(3,3,1,'Mathematics',100.00,92.00,NULL);
/*!40000 ALTER TABLE `results` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `routines` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type` enum('class','exam') NOT NULL,
  `class_id` int(10) unsigned NOT NULL,
  `department` varchar(100) NOT NULL DEFAULT 'General',
  `session_year` smallint(5) unsigned NOT NULL,
  `term` varchar(100) DEFAULT NULL,
  `shift` varchar(50) NOT NULL,
  `medium` varchar(50) NOT NULL,
  `day_of_week` varchar(30) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `subject` varchar(150) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `class_id` (`class_id`),
  CONSTRAINT `routines_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `routines` DISABLE KEYS */;
INSERT INTO `routines` VALUES (1,'class',9,'General',2026,'Sample term','Morning','Bangla','Sunday',NULL,'Sample mathematics','09:00:00','09:45:00',1),(2,'exam',9,'General',2026,'Sample term','Morning','Bangla',NULL,'2026-11-19','Sample mathematics','09:00:00','09:45:00',1);
/*!40000 ALTER TABLE `routines` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` tinyint(3) unsigned NOT NULL,
  `name_bn` varchar(190) NOT NULL,
  `name_en` varchar(190) NOT NULL,
  `address` varchar(500) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `phone_alt` varchar(30) DEFAULT NULL,
  `school_code` varchar(30) DEFAULT NULL,
  `facebook` varchar(500) DEFAULT NULL,
  `youtube` varchar(500) DEFAULT NULL,
  `payment_instructions` text DEFAULT NULL,
  `anthem_file_id` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'শহীদ মডেল স্কুল এন্ড কলেজ','Shahid Model School & College','কামারপাড়া, তুরাগ, উত্তরা, ঢাকা–১২৩০','01309-136253','01712-638307','136253','https://www.facebook.com/smsckamarpara?mibextid=ZbWKwL','https://www.youtube.com/channel/UCOOBL2KfnxqVcpmZB-DjWxw',NULL,NULL,'2026-11-19 06:57:49');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `students` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `student_id` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `class_id` int(10) unsigned NOT NULL,
  `section` varchar(50) DEFAULT NULL,
  `shift` varchar(50) NOT NULL,
  `medium` varchar(50) NOT NULL,
  `guardian_name` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(1000) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `student_id` (`student_id`),
  KEY `class_id` (`class_id`),
  CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `students_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `students` DISABLE KEYS */;
INSERT INTO `students` VALUES (1,3,'SAMPLE-01','Sample · Asha',9,'A','Morning','Bangla',NULL,NULL,NULL,NULL,0,'2026-11-19 06:57:50','2026-11-19 06:57:50'),(2,4,'SAMPLE-02','Sample · Rafi',9,'A','Morning','Bangla',NULL,NULL,NULL,NULL,0,'2026-11-19 06:57:50','2026-11-19 06:57:50'),(3,5,'SAMPLE-03','Sample · Nila',9,'A','Morning','Bangla',NULL,NULL,NULL,NULL,0,'2026-11-19 06:57:51','2026-11-19 06:57:51');
/*!40000 ALTER TABLE `students` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `teachers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `designation` varchar(100) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `teachers` DISABLE KEYS */;
INSERT INTO `teachers` VALUES (1,'Dewan Mohammad Emadad Hossain','Principal',NULL,NULL,NULL,NULL,1,'2026-11-19 06:57:49','2026-11-19 06:57:49'),(2,'Rezaul Karim','Asst. Teacher',NULL,NULL,NULL,NULL,1,'2026-11-19 06:57:49','2026-11-19 06:57:49'),(3,'Zasim Uddin','Asst. Teacher',NULL,NULL,NULL,NULL,1,'2026-11-19 06:57:49','2026-11-19 06:57:49'),(4,'Taslima Akter Bithy','Asst. Teacher',NULL,NULL,NULL,NULL,1,'2026-11-19 06:57:49','2026-11-19 06:57:49'),(5,'Nasima Akter','Asst. Teacher',NULL,NULL,NULL,NULL,1,'2026-11-19 06:57:49','2026-11-19 06:57:49'),(6,'Md. Rubel Miah','Asst. Teacher',NULL,NULL,NULL,NULL,1,'2026-11-19 06:57:49','2026-11-19 06:57:49'),(7,'Mst. Tania Khatun','Asst. Teacher',NULL,NULL,NULL,NULL,1,'2026-11-19 06:57:49','2026-11-19 06:57:49'),(8,'Md. Mahabub Sadik','Asst. Teacher',NULL,NULL,NULL,NULL,1,'2026-11-19 06:57:49','2026-11-19 06:57:49'),(9,'Md. Ibrahim Talukder','Asst. Teacher',NULL,NULL,NULL,NULL,1,'2026-11-19 06:57:49','2026-11-19 06:57:49'),(10,'Md. Bazlur Rahman','Asst. Teacher',NULL,NULL,NULL,NULL,1,'2026-11-19 06:57:49','2026-11-19 06:57:49');
/*!40000 ALTER TABLE `teachers` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uploads` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `original_name` varchar(190) NOT NULL,
  `stored_name` varchar(100) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `size_bytes` int(10) unsigned NOT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `uploaded_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `stored_name` (`stored_name`),
  KEY `uploaded_by` (`uploaded_by`),
  CONSTRAINT `uploads_ibfk_1` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `uploads` DISABLE KEYS */;
INSERT INTO `uploads` VALUES (1,'sample-fractions-weekly-syllabus.txt','sample-fractions-weekly-syllabus.txt','text/plain',67,1,1,'2026-11-19 06:57:51'),(2,'sample-fractions-question.txt','sample-fractions-question.txt','text/plain',64,1,1,'2026-11-19 06:57:51'),(3,'sample-fractions-answer.txt','sample-fractions-answer.txt','text/plain',56,1,1,'2026-11-19 06:57:51'),(4,'sample-fractions-syllabus.txt','sample-fractions-syllabus.txt','text/plain',80,1,1,'2026-11-19 06:57:51');
/*!40000 ALTER TABLE `uploads` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','student','applicant') NOT NULL DEFAULT 'applicant',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Sample dataset importer','sample.import@example.invalid','$2y$12$T/5HImbjyquX77J/29Sfle6swGjBGe2DPKC38qsMwkfmfrpHSSsGm','applicant',0,'2026-11-19 06:57:50','2026-11-19 06:57:52'),(2,'Sample Applicant','sample.applicant@example.invalid','$2y$12$bLjsBMB.0ZsXGGzo51bal.1zyZESjIR5T440yjB6n/e0ZBkZ/QyRC','applicant',0,'2026-11-19 06:57:50','2026-11-19 06:57:50'),(3,'Sample · Asha','sample.student.1@example.invalid','$2y$12$6STShY2IR1fAr3M3ORuuFeCRvgfS.kHehoFKjUinp1geYeXn0sCre','student',0,'2026-11-19 06:57:50','2026-11-19 06:57:50'),(4,'Sample · Rafi','sample.student.2@example.invalid','$2y$12$I6gpMX/PpJ36bKlZsVj0g.KTaXyvCb8q5MngY7yYnHO6MYtrVGQuC','student',0,'2026-11-19 06:57:50','2026-11-19 06:57:50'),(5,'Sample · Nila','sample.student.3@example.invalid','$2y$12$XVrFv43F9R6L38VXFGSja.tyLl14E8JYJxL3ehc8jkXxfHY9fZmg.','student',0,'2026-11-19 06:57:51','2026-11-19 06:57:51');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

