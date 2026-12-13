-- School-level tables from web_table_structute.docx. Safe to run on an existing child database.
-- The document labels school_info as Master and provides an incomplete definition for it.

CREATE TABLE IF NOT EXISTS `_web_academic_calendar` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_title` varchar(100) DEFAULT NULL,
  `_file_path` varchar(250) DEFAULT NULL,
  `_file_thumbnail` varchar(250) DEFAULT NULL,
  `_file_type` varchar(50) DEFAULT NULL,
  `_caption` text,
  `_status` varchar(5) DEFAULT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `_web_alert_content_info` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_title` varchar(255) CHARACTER SET latin1 DEFAULT NULL,
  `_file_path` varchar(255) CHARACTER SET latin1 DEFAULT NULL,
  `_content` longblob,
  `_alert_type` varchar(5) CHARACTER SET latin1 DEFAULT NULL COMMENT 'PR=Private,PB=Public',
  `_from_date` date DEFAULT NULL,
  `_to_date` date DEFAULT NULL,
  `_status` varchar(5) CHARACTER SET latin1 DEFAULT NULL COMMENT 'Active=A,Inactive=I',
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `_web_banner_event` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_img_name` varchar(256) DEFAULT NULL,
  `_img_path` varchar(256) DEFAULT NULL,
  `_img_thumbnail` varchar(256) DEFAULT NULL,
  `_type` varchar(5) DEFAULT NULL COMMENT 'B=Banner, E=Event',
  `_status` varchar(256) DEFAULT NULL COMMENT 'Active/Inactive',
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `_web_class_routine` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_title` varchar(100) DEFAULT NULL,
  `_file_path` varchar(250) DEFAULT NULL,
  `_file_thumbnail` varchar(250) DEFAULT NULL,
  `_file_type` varchar(50) DEFAULT NULL,
  `_caption` text,
  `_status` varchar(5) DEFAULT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `_web_exam_routine` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_title` varchar(100) DEFAULT NULL,
  `_file_path` varchar(250) DEFAULT NULL,
  `_file_thumbnail` varchar(250) DEFAULT NULL,
  `_file_type` varchar(50) DEFAULT NULL,
  `_caption` text,
  `_status` varchar(5) DEFAULT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `_web_feedback_manager` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_name` varchar(255) DEFAULT NULL,
  `_subject` varchar(255) DEFAULT NULL,
  `_email` varchar(255) DEFAULT NULL,
  `_mobile` varchar(255) DEFAULT NULL,
  `_feedback` longtext,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `_web_footer_settings` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_about_title` varchar(250) DEFAULT NULL,
  `_about_content` longtext,
  `_fb_link` varchar(250) DEFAULT NULL,
  `_twit_link` varchar(250) DEFAULT NULL,
  `_google_link` varchar(250) DEFAULT NULL,
  `_youtube_link` varchar(250) DEFAULT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `_web_homework_info` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_class_id` int(11) DEFAULT NULL,
  `_dept_id` int(11) DEFAULT NULL,
  `_sec_id` int(11) DEFAULT NULL,
  `_sub_id` int(11) DEFAULT NULL,
  `_hw_file_path` varchar(300) DEFAULT NULL,
  `_hw_file_thumbnail` varchar(300) DEFAULT NULL,
  `_publish_date` date DEFAULT NULL,
  `_hw_desc` varchar(250) DEFAULT NULL,
  `_status` varchar(5) DEFAULT NULL COMMENT 'A-active,I=inactive,D=delete',
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `_web_image_gallery` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_img_name` varchar(100) DEFAULT NULL,
  `_img_path` varchar(250) DEFAULT NULL,
  `_img_thumbnail` varchar(250) DEFAULT NULL,
  `_img_type` varchar(50) DEFAULT NULL,
  `_caption` text,
  `_status` varchar(5) DEFAULT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `_web_latest_news` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_content` longblob,
  `_status` varchar(5) CHARACTER SET latin1 DEFAULT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM AUTO_INCREMENT=19 DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `_web_menu_info` (
  `menu_id` int(11) NOT NULL AUTO_INCREMENT,
  `menu_name` longblob NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `menu_link` varchar(765) CHARACTER SET latin1 DEFAULT NULL,
  `menu_color_code` varchar(765) CHARACTER SET latin1 DEFAULT NULL,
  `common_for_all` int(11) DEFAULT NULL,
  `menu_order` int(11) DEFAULT NULL,
  `menu_icon` varchar(250) DEFAULT NULL,
  `menu_icon_thumbnail` varchar(250) DEFAULT NULL,
  `type` int(5) DEFAULT '0' COMMENT '0=public;1=private',
  `valid` int(10) DEFAULT NULL,
  `sub_container` int(10) DEFAULT '0' COMMENT '0=No;1=Yes',
  `sub_container_order` int(11) DEFAULT NULL,
  `show_in_menu` varchar(5) DEFAULT NULL,
  `active_flag` varchar(30) CHARACTER SET latin1 DEFAULT NULL,
  `icon_name` varchar(180) CHARACTER SET latin1 DEFAULT NULL,
  `menu_level` int(5) DEFAULT NULL,
  `menu_order_no` int(11) DEFAULT '0',
  `content_id` int(11) NOT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`menu_id`)
) ENGINE=InnoDB AUTO_INCREMENT=144 DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `_web_notice_board` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_title` varchar(250) CHARACTER SET latin1 DEFAULT NULL,
  `_content` longtext CHARACTER SET utf8 COLLATE utf8_unicode_ci,
  `_file_path` varchar(250) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL,
  `_file_path_thumbnail` varchar(250) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL,
  `_status` varchar(5) CHARACTER SET latin1 DEFAULT NULL COMMENT 'Active/Inactive',
  `_start_date` datetime DEFAULT NULL,
  `_end_date` datetime DEFAULT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `_web_org_committee` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_job_title` int(11) DEFAULT NULL,
  `_title` varchar(100) DEFAULT NULL,
  `_file_path` varchar(250) DEFAULT NULL,
  `_file_path_thumbnail` varchar(250) DEFAULT NULL,
  `_job_type` longblob,
  `_emp_full_name` longblob,
  `_emp_id` int(11) DEFAULT NULL,
  `_file_type` varchar(50) DEFAULT NULL,
  `_caption` text,
  `_type` varchar(5) DEFAULT NULL COMMENT 'M=Management, E=Employee',
  `_status` varchar(5) DEFAULT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `_web_public_exam_result` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_title` varchar(100) DEFAULT NULL,
  `_file_path` varchar(250) DEFAULT NULL,
  `_file_path_thumbnail` varchar(250) DEFAULT NULL,
  `_type` varchar(10) DEFAULT NULL,
  `_caption` text,
  `_session` varchar(20) DEFAULT NULL,
  `_status` varchar(5) DEFAULT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `_web_single_page_content` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_title` varchar(255) CHARACTER SET latin1 DEFAULT NULL,
  `_banner` varchar(255) CHARACTER SET latin1 DEFAULT NULL,
  `_banner_thumbnail` varchar(255) DEFAULT NULL,
  `_content` longtext CHARACTER SET latin1,
  `_page_type` varchar(5) CHARACTER SET latin1 DEFAULT NULL COMMENT 'HTML=HT,PDF=PD',
  `_menu_id` int(10) DEFAULT '0',
  `_status` varchar(5) CHARACTER SET latin1 DEFAULT NULL COMMENT 'Active=A,Inactive=I',
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `_web_speech` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_title` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL,
  `_speech` longtext CHARACTER SET utf8 COLLATE utf8_unicode_ci,
  `_img_path` varchar(250) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL,
  `_img_thumbnail` varchar(250) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL,
  `_type` varchar(5) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL COMMENT 'HM=Headmaster, PR=President',
  `_name` longblob,
  `_order` int(10) DEFAULT '0',
  `_status` varchar(5) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `_web_speech_designation` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_name` varchar(150) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL,
  `_name_bn` varchar(300) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL,
  `_code` varchar(5) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL,
  `_status` varchar(2) CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL COMMENT 'A=Active,I=Inactive',
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `_web_syllebus_booklists` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_title` varchar(100) DEFAULT NULL,
  `_file_path` varchar(250) DEFAULT NULL,
  `_file_type` varchar(50) DEFAULT NULL,
  `_caption` text,
  `_status` varchar(5) DEFAULT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `_web_template_info` (
  `_id` int(10) NOT NULL AUTO_INCREMENT,
  `_template_name` varchar(30) DEFAULT NULL,
  `_theme_file` varchar(100) DEFAULT NULL,
  `status` varchar(5) DEFAULT NULL COMMENT 'A=active; I=inactive',
  `description` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `_web_video_gallery` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_video_title` varchar(300) DEFAULT NULL,
  `_video_link` varchar(250) DEFAULT NULL,
  `_video_link_thumbnail` varchar(250) DEFAULT NULL,
  `_caption` text,
  `_status` varchar(5) DEFAULT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` datetime DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `_web_video_tutorial_info` (
  `_id` int(11) NOT NULL AUTO_INCREMENT,
  `_class_id` int(11) DEFAULT NULL,
  `_dept_id` int(11) DEFAULT NULL,
  `_sub_id` int(11) DEFAULT NULL,
  `_chapter_name` varchar(200) DEFAULT NULL,
  `_lesson_name` varchar(200) DEFAULT NULL,
  `_vid_tut_topic` varchar(200) DEFAULT NULL,
  `_vid_tut_title` varchar(200) DEFAULT NULL,
  `_vid_tut_thumbnail_path` varchar(300) DEFAULT NULL,
  `_vid_tut_file_path` varchar(300) CHARACTER SET latin1 DEFAULT NULL,
  `_vid_tut_youtube_link` varchar(300) DEFAULT NULL,
  `_youtube_request_id` varchar(15) DEFAULT NULL,
  `_youtube_id` varchar(100) DEFAULT NULL,
  `_youtube_upload_status` varchar(50) DEFAULT NULL,
  `_youtube_response` varchar(50) DEFAULT NULL,
  `_publish_date` date DEFAULT NULL,
  `_vid_tut_desc` varchar(500) CHARACTER SET latin1 DEFAULT NULL,
  `_vid_tut_tags` varchar(500) DEFAULT NULL,
  `_status` varchar(5) CHARACTER SET latin1 DEFAULT NULL COMMENT 'A-active,I=inactive,D=delete',
  `_upload_source` varchar(10) DEFAULT NULL,
  `_entry_by` int(11) DEFAULT NULL,
  `_entry_date` datetime DEFAULT NULL,
  `_update_by` int(11) DEFAULT NULL,
  `_last_update` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
