-- Import in phpMyAdmin, or use setup.php. Non-destructive initial install.
CREATE DATABASE IF NOT EXISTS shahid_school CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shahid_school;
CREATE TABLE IF NOT EXISTS settings (
 id TINYINT UNSIGNED PRIMARY KEY,
 name_bn VARCHAR(190) NOT NULL, name_en VARCHAR(190) NOT NULL,
 address VARCHAR(500) NOT NULL, phone VARCHAR(30) NOT NULL, phone_alt VARCHAR(30) NULL,
 school_code VARCHAR(30) NULL, facebook VARCHAR(500) NULL, youtube VARCHAR(500) NULL,
 payment_instructions TEXT NULL, anthem_file_id INT UNSIGNED NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','student','applicant') NOT NULL DEFAULT 'applicant',
 active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_tokens (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE, expires_at DATETIME NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, attempt_key CHAR(64) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX (attempt_key,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS classes (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pages (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(80) NOT NULL UNIQUE,
 title VARCHAR(190) NOT NULL, subtitle VARCHAR(190) NULL, body MEDIUMTEXT NULL,
 status ENUM('draft','published') NOT NULL DEFAULT 'draft',
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notices (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 kind ENUM('notice','news') NOT NULL DEFAULT 'notice', title VARCHAR(250) NOT NULL,
 body MEDIUMTEXT NOT NULL, category VARCHAR(80) NOT NULL DEFAULT 'সাধারণ',
 published_at DATE NOT NULL, status ENUM('draft','published') NOT NULL DEFAULT 'draft',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX (kind,status,published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS teachers (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL,
 designation VARCHAR(100) NOT NULL, department VARCHAR(100) NULL,
 email VARCHAR(190) NULL, phone VARCHAR(30) NULL, image_url VARCHAR(500) NULL,
 published TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS leaders (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL,
 title VARCHAR(150) NOT NULL, summary VARCHAR(500) NULL, body MEDIUMTEXT NULL,
 image_url VARCHAR(500) NULL, sort_order INT NOT NULL DEFAULT 0,
 published TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS uploads (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, original_name VARCHAR(190) NOT NULL,
 stored_name VARCHAR(100) NOT NULL UNIQUE, mime_type VARCHAR(100) NOT NULL,
 size_bytes INT UNSIGNED NOT NULL, is_public TINYINT(1) NOT NULL DEFAULT 0,
 uploaded_by INT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (uploaded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS programs (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, class_id INT UNSIGNED NOT NULL,
 department VARCHAR(100) NOT NULL DEFAULT 'General', session_year SMALLINT UNSIGNED NOT NULL,
 shift VARCHAR(50) NOT NULL, medium VARCHAR(50) NOT NULL,
 residence ENUM('Residential','Non-residential') NOT NULL DEFAULT 'Non-residential',
 application_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
 opens_on DATE NOT NULL, closes_on DATE NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS applications (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, reference VARCHAR(40) NOT NULL UNIQUE,
 user_id INT UNSIGNED NOT NULL, program_id INT UNSIGNED NOT NULL,
 student_name VARCHAR(150) NOT NULL, dob DATE NOT NULL,
 gender VARCHAR(30) NULL, guardian_name VARCHAR(150) NOT NULL,
 phone VARCHAR(30) NOT NULL, email VARCHAR(190) NOT NULL, address VARCHAR(1000) NOT NULL,
 status ENUM('pending','accepted','rejected','withdrawn') NOT NULL DEFAULT 'pending',
 admin_note VARCHAR(1000) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (program_id) REFERENCES programs(id), UNIQUE (user_id,program_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS students (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL UNIQUE,
 student_id VARCHAR(50) NOT NULL UNIQUE, name VARCHAR(150) NOT NULL,
 class_id INT UNSIGNED NOT NULL, section VARCHAR(50) NULL,
 shift VARCHAR(50) NOT NULL, medium VARCHAR(50) NOT NULL,
 guardian_name VARCHAR(150) NULL, phone VARCHAR(30) NULL, address VARCHAR(1000) NULL,
 dob DATE NULL, active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attendance (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_id INT UNSIGNED NOT NULL,
 date DATE NOT NULL, status ENUM('present','absent','late','excused') NOT NULL,
 note VARCHAR(500) NULL, UNIQUE (student_id,date),
 FOREIGN KEY (student_id) REFERENCES students(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resources (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(250) NOT NULL,
 type ENUM('weekly-syllabus','question','answer','syllabus') NOT NULL,
 class_id INT UNSIGNED NOT NULL, department VARCHAR(100) NOT NULL DEFAULT 'General',
 session_year SMALLINT UNSIGNED NOT NULL, week_no SMALLINT UNSIGNED NULL,
 file_id INT UNSIGNED NOT NULL, published TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (class_id) REFERENCES classes(id), FOREIGN KEY (file_id) REFERENCES uploads(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS routines (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, type ENUM('class','exam') NOT NULL,
 class_id INT UNSIGNED NOT NULL, department VARCHAR(100) NOT NULL DEFAULT 'General',
 session_year SMALLINT UNSIGNED NOT NULL, term VARCHAR(100) NULL,
 shift VARCHAR(50) NOT NULL, medium VARCHAR(50) NOT NULL,
 day_of_week VARCHAR(30) NULL, date DATE NULL, subject VARCHAR(150) NOT NULL,
 start_time TIME NOT NULL, end_time TIME NOT NULL, published TINYINT(1) NOT NULL DEFAULT 0,
 FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lessons (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(250) NOT NULL,
 class_id INT UNSIGNED NOT NULL, department VARCHAR(100) NOT NULL DEFAULT 'General',
 subject VARCHAR(150) NOT NULL, youtube_id VARCHAR(11) NOT NULL,
 published TINYINT(1) NOT NULL DEFAULT 0,
 FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gallery (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(190) NOT NULL,
 image_url VARCHAR(500) NOT NULL, caption VARCHAR(500) NULL,
 published TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exams (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL,
 session_year SMALLINT UNSIGNED NOT NULL, class_id INT UNSIGNED NOT NULL,
 published TINYINT(1) NOT NULL DEFAULT 0,
 FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS results (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_id INT UNSIGNED NOT NULL,
 exam_id INT UNSIGNED NOT NULL, subject VARCHAR(150) NOT NULL,
 full_marks DECIMAL(7,2) NOT NULL, marks DECIMAL(7,2) NOT NULL,
 grade VARCHAR(20) NULL, UNIQUE (student_id,exam_id,subject),
 FOREIGN KEY (student_id) REFERENCES students(id), FOREIGN KEY (exam_id) REFERENCES exams(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL,
 email VARCHAR(190) NOT NULL, subject VARCHAR(200) NOT NULL, body TEXT NOT NULL,
 status ENUM('unread','read','archived') NOT NULL DEFAULT 'unread',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoices (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_id INT UNSIGNED NOT NULL,
 title VARCHAR(190) NOT NULL, amount DECIMAL(10,2) NOT NULL, due_date DATE NOT NULL,
 status ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (student_id) REFERENCES students(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, invoice_id INT UNSIGNED NOT NULL,
 amount DECIMAL(10,2) NOT NULL, method VARCHAR(50) NOT NULL,
 reference VARCHAR(100) NOT NULL, received_at DATE NOT NULL,
 recorded_by INT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE (invoice_id,reference), FOREIGN KEY (invoice_id) REFERENCES invoices(id),
 FOREIGN KEY (recorded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL,
 action VARCHAR(50) NOT NULL, entity VARCHAR(80) NOT NULL, entity_id INT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS branding (
 id TINYINT UNSIGNED PRIMARY KEY,
 logo_url VARCHAR(500) NOT NULL,
 motto VARCHAR(500) NULL, admission_copy VARCHAR(500) NULL,
 FOREIGN KEY (id) REFERENCES settings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS slides (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 label VARCHAR(190) NULL, title VARCHAR(190) NOT NULL, body VARCHAR(500) NULL,
 image_url VARCHAR(500) NOT NULL, alt_text VARCHAR(190) NULL,
 destination VARCHAR(80) NOT NULL, button_text VARCHAR(80) NOT NULL,
 sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0, published TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS template_updates (
 version INT UNSIGNED PRIMARY KEY,
 applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verified public identity and source archive content only. No fictional student, result, fee, admission cycle, or user is inserted.
INSERT IGNORE INTO settings (id,name_bn,name_en,address,phone,phone_alt,school_code,facebook,youtube) VALUES (1,'শহীদ মডেল স্কুল এন্ড কলেজ','Shahid Model School & College','কামারপাড়া, তুরাগ, উত্তরা, ঢাকা–১২৩০','01309-136253','01712-638307','136253','https://www.facebook.com/smsckamarpara?mibextid=ZbWKwL','https://www.youtube.com/channel/UCOOBL2KfnxqVcpmZB-DjWxw');
INSERT IGNORE INTO classes (id,name) VALUES (1,'Play');
INSERT IGNORE INTO classes (id,name) VALUES (2,'Nursery');
INSERT IGNORE INTO classes (id,name) VALUES (3,'KG');
INSERT IGNORE INTO classes (id,name) VALUES (4,'One');
INSERT IGNORE INTO classes (id,name) VALUES (5,'Two');
INSERT IGNORE INTO classes (id,name) VALUES (6,'Three');
INSERT IGNORE INTO classes (id,name) VALUES (7,'Four');
INSERT IGNORE INTO classes (id,name) VALUES (8,'Five');
INSERT IGNORE INTO classes (id,name) VALUES (9,'Six');
INSERT IGNORE INTO classes (id,name) VALUES (10,'Six (Cadet)');
INSERT IGNORE INTO classes (id,name) VALUES (11,'Seven');
INSERT IGNORE INTO classes (id,name) VALUES (12,'Eight');
INSERT IGNORE INTO classes (id,name) VALUES (13,'Nine');
INSERT IGNORE INTO classes (id,name) VALUES (14,'Ten');
INSERT IGNORE INTO classes (id,name) VALUES (15,'Ex-Ten');
INSERT IGNORE INTO classes (id,name) VALUES (16,'STD-01');
INSERT IGNORE INTO classes (id,name) VALUES (17,'STD-02');
INSERT IGNORE INTO classes (id,name) VALUES (18,'STD-03');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('history','প্রতিষ্ঠানের ইতিহাস','Our story','','published');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('committee','ম্যানেজিং কমিটি','Managing committee','','published');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('about','আমাদের কথা','About our school','','published');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('meals','খাদ্য তালিকা','Residential meal plan','','published');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('labs','বিজ্ঞান ও কম্পিউটার ল্যাব','Learn through discovery','','published');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('library','লাইব্রেরি','A world of books','','published');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('students','শিক্ষার্থীদের তথ্য','Student information','','published');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('attendance','উপস্থিতি','Student attendance','','published');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('fees','ভর্তি ফি','Admission fee information','','published');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('primary','প্রাথমিক শাখায় ভর্তি','Primary admission','','published');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('secondary','মাধ্যমিক শাখায় ভর্তি','Secondary admission','','published');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('careers','ক্যারিয়ার','Grow with our school','','published');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('assignments','অ্যাসাইনমেন্ট ফলাফল','Assignment archive','','published');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES ('jsc-results','JSC Test 2019','Historical result archive','','published');
INSERT IGNORE INTO notices (id,kind,title,body,category,published_at,status) VALUES (175,'notice','প্লে থেকে দশম শ্রেণিতে ভর্তি বিজ্ঞপ্তি','মূল ওয়েবসাইটে ৭ ডিসেম্বর ২০২৩ তারিখে প্রকাশিত ভর্তি বিজ্ঞপ্তিতে আবাসিক ও অনাবাসিক শিক্ষার্থীদের আলাদা শিফটের উল্লেখ রয়েছে। এটি পুরোনো বিজ্ঞপ্তির সংক্ষিপ্তসার। বর্তমান ভর্তি, ফি ও সময়সীমা জানতে স্কুল অফিসে যোগাযোগ করুন।','আর্কাইভ','2023-12-07','published');
INSERT IGNORE INTO notices (id,kind,title,body,category,published_at,status) VALUES (185,'news','মূল ওয়েবসাইটের ভর্তি সংক্রান্ত আপডেট','মূল সাইটে প্রকাশিত পুরোনো ভর্তি আপডেট। বিদ্যালয়ের বর্তমান নীতিমালা ও আবেদনের তারিখ অফিস থেকে যাচাই করুন।','আর্কাইভ','2023-12-07','published');
INSERT IGNORE INTO teachers (id,name,designation,published) VALUES (1,'Dewan Mohammad Emadad Hossain','Principal',1);
INSERT IGNORE INTO teachers (id,name,designation,published) VALUES (2,'Rezaul Karim','Asst. Teacher',1);
INSERT IGNORE INTO teachers (id,name,designation,published) VALUES (3,'Zasim Uddin','Asst. Teacher',1);
INSERT IGNORE INTO teachers (id,name,designation,published) VALUES (4,'Taslima Akter Bithy','Asst. Teacher',1);
INSERT IGNORE INTO teachers (id,name,designation,published) VALUES (5,'Nasima Akter','Asst. Teacher',1);
INSERT IGNORE INTO teachers (id,name,designation,published) VALUES (6,'Md. Rubel Miah','Asst. Teacher',1);
INSERT IGNORE INTO teachers (id,name,designation,published) VALUES (7,'Mst. Tania Khatun','Asst. Teacher',1);
INSERT IGNORE INTO teachers (id,name,designation,published) VALUES (8,'Md. Mahabub Sadik','Asst. Teacher',1);
INSERT IGNORE INTO teachers (id,name,designation,published) VALUES (9,'Md. Ibrahim Talukder','Asst. Teacher',1);
INSERT IGNORE INTO teachers (id,name,designation,published) VALUES (10,'Md. Bazlur Rahman','Asst. Teacher',1);
INSERT IGNORE INTO leaders (id,name,title,summary,body,image_url,sort_order,published) VALUES (54,'শহীদুল আলম শহীদ','প্রতিষ্ঠাতা চেয়ারম্যান','সুশিক্ষার মাধ্যমে সম্ভাবনাকে বিকশিত করার প্রত্যয়।','মূল সাইটের প্রতিষ্ঠাতা চেয়ারম্যানের বার্তায় সবার জন্য মানসম্মত শিক্ষা এবং শিক্ষার্থীদের সম্ভাবনা বিকাশের ওপর গুরুত্ব দেওয়া হয়েছে। এটি মূল বার্তার সংক্ষিপ্তসার; সরাসরি উদ্ধৃতি নয়।','assets/chairman.png',1,1);
INSERT IGNORE INTO leaders (id,name,title,summary,body,image_url,sort_order,published) VALUES (53,'Dr. Rakib Rumy','ব্যবস্থাপনা পরিচালক','জ্ঞান, দক্ষতা ও মানবিক মূল্যবোধ নিয়ে এগিয়ে চলা।','মূল সাইটের পরিচালকের বার্তায় আধুনিক ও বাস্তবমুখী শিক্ষা, সৃজনশীলতা এবং পরিবার ও শিক্ষাপ্রতিষ্ঠানের সহযোগিতার বিষয় উঠে এসেছে। এটি মূল বার্তার সংক্ষিপ্তসার।','assets/director.png',2,1);
INSERT IGNORE INTO leaders (id,name,title,summary,body,image_url,sort_order,published) VALUES (52,'D. Dewan Mohammad Emdad Hossain','অধ্যক্ষ','আনন্দময় শিক্ষায় আলোকিত আগামী গড়ার আহ্বান।','মূল সাইটে অধ্যক্ষের বার্তায় যুগোপযোগী শিক্ষা এবং শিক্ষার্থীদের দক্ষ মানুষ হিসেবে গড়ে তোলার প্রত্যয় প্রকাশ করা হয়েছে। নামের বানান মূল সাইটের বিভিন্ন স্থানে ভিন্ন; প্রকাশের আগে নিশ্চিত করুন।','assets/principal.jpg',3,1);
INSERT IGNORE INTO gallery (id,title,image_url,caption,published) VALUES (1,'অনুষ্ঠানের আর্কাইভ · 1','assets/school-event.jpg','মূল সাইটের প্রকাশিত অনুষ্ঠানের ছবি।',1);
INSERT IGNORE INTO gallery (id,title,image_url,caption,published) VALUES (2,'অনুষ্ঠানের আর্কাইভ · 2','assets/school-gallery.jpg','মূল সাইটের প্রকাশিত অনুষ্ঠানের ছবি।',1);
INSERT IGNORE INTO gallery (id,title,image_url,caption,published) VALUES (3,'অনুষ্ঠানের আর্কাইভ · 3','assets/school-banner.jpg','মূল সাইটের প্রকাশিত অনুষ্ঠানের ছবি।',1);

INSERT IGNORE INTO branding (id,logo_url,motto,admission_copy) VALUES
(1,'assets/school-logo.jpg','জ্ঞান, শৃঙ্খলা ও মানবিক মূল্যবোধে সম্ভাবনাময় আগামী গড়ার প্রত্যয়।','প্লে থেকে দশম শ্রেণি · আবাসিক ও অনাবাসিক শিক্ষার তথ্য');
INSERT IGNORE INTO slides (id,label,title,body,image_url,alt_text,destination,button_text,sort_order) VALUES
(1,NULL,'শিক্ষার আলোয় আগামীর পথচলা।','ভর্তি, পাঠ পরিকল্পনা ও বিদ্যালয়ের সর্বশেষ খবর একসাথে খুঁজে নিন।','assets/learning/classroom.webp','জানালার আলোয় খোলা বই ও কলম','admission','ভর্তির তথ্য',1),
(2,'Science & discovery','প্রশ্ন থেকে শুরু নতুন আবিষ্কার।','বিজ্ঞান ও কম্পিউটার ল্যাব সম্পর্কে জানুন এবং একাডেমিক তথ্য দেখুন।','assets/learning/science.webp','অণুবীক্ষণ যন্ত্র ও কাচের বিকার','labs','ল্যাবের তথ্য',2),
(3,'Books & reading','বইয়ের পাতায় নতুন জগৎ।','পাঠাগারের তথ্য ও শিক্ষার্থীদের জন্য প্রকাশিত পাঠ পরিকল্পনা দেখুন।','assets/learning/library.webp','আলোয় ভরা বইয়ের তাক','library','পাঠাগারের তথ্য',3);

UPDATE settings SET name_en='Shahid High School & College'
WHERE id=1 AND name_en='Shahid Model School & College';

INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES
('wing-primary','প্রাথমিক বিভাগ','Primary','প্রাথমিক শাখার ভর্তি ও শিক্ষাবিষয়ক তথ্য দেখুন।','published'),
('wing-junior','নিম্ন মাধ্যমিক বিভাগ','Junior Secondary','ষষ্ঠ থেকে অষ্টম শ্রেণির পাঠ্যক্রম ও সাপ্তাহিক পাঠ পরিকল্পনা দেখুন।','published'),
('wing-secondary','মাধ্যমিক বিভাগ','Secondary · SSC','মাধ্যমিক শাখার পাঠ্যক্রম, পরীক্ষার রুটিন ও ভর্তি সংক্রান্ত তথ্য দেখুন।','published'),
('wing-higher','উচ্চ মাধ্যমিক বিভাগ','Higher Secondary · HSC','বিজ্ঞান, ব্যবসায় শিক্ষা ও মানবিক শাখা। বর্তমান ভর্তি কার্যক্রম সম্পর্কে জানতে স্কুল অফিসে যোগাযোগ করুন।','published');

INSERT IGNORE INTO template_updates (version) VALUES (5);
