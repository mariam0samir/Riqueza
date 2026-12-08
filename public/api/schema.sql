-- ═══════════ قاعدة بيانات موقع ركويزا (MySQL) ═══════════
-- استورديه مرة واحدة من cPanel → phpMyAdmin → اختاري قاعدة البيانات → Import
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `blocks` (
  `key` VARCHAR(100) NOT NULL,
  `data` LONGTEXT NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `services` (
  `id` CHAR(36) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `slug` VARCHAR(190) NOT NULL,
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `image_url` MEDIUMTEXT NULL,
  `title_ar` MEDIUMTEXT NULL,
  `title_en` MEDIUMTEXT NULL,
  `short_ar` MEDIUMTEXT NULL,
  `short_en` MEDIUMTEXT NULL,
  `intro_ar` MEDIUMTEXT NULL,
  `intro_en` MEDIUMTEXT NULL,
  `def_title_ar` MEDIUMTEXT NULL,
  `def_title_en` MEDIUMTEXT NULL,
  `def_lead_ar` MEDIUMTEXT NULL,
  `def_lead_en` MEDIUMTEXT NULL,
  `def_cards_ar` MEDIUMTEXT NULL,
  `def_cards_en` MEDIUMTEXT NULL,
  `framework_ar` MEDIUMTEXT NULL,
  `framework_en` MEDIUMTEXT NULL,
  `importance_ar` MEDIUMTEXT NULL,
  `importance_en` MEDIUMTEXT NULL,
  `pillars_ar` MEDIUMTEXT NULL,
  `pillars_en` MEDIUMTEXT NULL,
  `usecases_ar` MEDIUMTEXT NULL,
  `usecases_en` MEDIUMTEXT NULL,
  `steps_ar` MEDIUMTEXT NULL,
  `steps_en` MEDIUMTEXT NULL,
  `outputs_ar` MEDIUMTEXT NULL,
  `outputs_en` MEDIUMTEXT NULL,
  `why_ar` MEDIUMTEXT NULL,
  `why_en` MEDIUMTEXT NULL,
  `faq_ar` MEDIUMTEXT NULL,
  `faq_en` MEDIUMTEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `services_slug` (`slug`),
  KEY `services_sort` (`active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `board` (
  `id` CHAR(36) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `name_ar` MEDIUMTEXT NULL,
  `name_en` MEDIUMTEXT NULL,
  `role_ar` MEDIUMTEXT NULL,
  `role_en` MEDIUMTEXT NULL,
  `bio_ar` MEDIUMTEXT NULL,
  `bio_en` MEDIUMTEXT NULL,
  `photo_url` MEDIUMTEXT NULL,
  PRIMARY KEY (`id`),
  KEY `board_sort` (`active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clients` (
  `id` CHAR(36) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `name_ar` MEDIUMTEXT NULL,
  `name_en` MEDIUMTEXT NULL,
  `category` VARCHAR(60) NULL,
  `logo_url` MEDIUMTEXT NULL,
  PRIMARY KEY (`id`),
  KEY `clients_sort` (`active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `posts` (
  `id` CHAR(36) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `slug` VARCHAR(190) NOT NULL,
  `image_url` MEDIUMTEXT NULL,
  `published_at` DATE NULL,
  `category_ar` MEDIUMTEXT NULL,
  `category_en` MEDIUMTEXT NULL,
  `title_ar` MEDIUMTEXT NULL,
  `title_en` MEDIUMTEXT NULL,
  `excerpt_ar` MEDIUMTEXT NULL,
  `excerpt_en` MEDIUMTEXT NULL,
  `body_ar` MEDIUMTEXT NULL,
  `body_en` MEDIUMTEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `posts_slug` (`slug`),
  KEY `posts_sort` (`active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gallery` (
  `id` CHAR(36) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `image_url` MEDIUMTEXT NULL,
  `title_ar` MEDIUMTEXT NULL,
  `title_en` MEDIUMTEXT NULL,
  PRIMARY KEY (`id`),
  KEY `gallery_sort` (`active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `videos` (
  `id` CHAR(36) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `video_url` MEDIUMTEXT NULL,
  `thumb_url` MEDIUMTEXT NULL,
  `title_ar` MEDIUMTEXT NULL,
  `title_en` MEDIUMTEXT NULL,
  PRIMARY KEY (`id`),
  KEY `videos_sort` (`active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jobs` (
  `id` CHAR(36) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `title_ar` MEDIUMTEXT NULL,
  `title_en` MEDIUMTEXT NULL,
  `location_ar` MEDIUMTEXT NULL,
  `location_en` MEDIUMTEXT NULL,
  `type_ar` MEDIUMTEXT NULL,
  `type_en` MEDIUMTEXT NULL,
  `description_ar` MEDIUMTEXT NULL,
  `description_en` MEDIUMTEXT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_sort` (`active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `library` (
  `id` CHAR(36) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `title_ar` MEDIUMTEXT NULL,
  `title_en` MEDIUMTEXT NULL,
  `description_ar` MEDIUMTEXT NULL,
  `description_en` MEDIUMTEXT NULL,
  `highlights_ar` MEDIUMTEXT NULL,
  `highlights_en` MEDIUMTEXT NULL,
  `category` VARCHAR(60) NULL,
  `access` VARCHAR(20) NOT NULL DEFAULT 'free',
  `file_url` MEDIUMTEXT NULL,
  `cover_url` MEDIUMTEXT NULL,
  `pages` INT NULL,
  `published_at` DATE NULL,
  PRIMARY KEY (`id`),
  KEY `library_sort` (`active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `messages` (
  `id` CHAR(36) NOT NULL,
  `source` VARCHAR(60) NULL,
  `name` MEDIUMTEXT NULL,
  `email` MEDIUMTEXT NULL,
  `phone` MEDIUMTEXT NULL,
  `company` MEDIUMTEXT NULL,
  `subject` MEDIUMTEXT NULL,
  `body` MEDIUMTEXT NULL,
  `link` MEDIUMTEXT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `ip` VARCHAR(45) NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `messages_read` (`is_read`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- حسابات الأدمن (بتتعمل من صفحة /api/setup.php)
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
  `token_hash` CHAR(64) NOT NULL,
  `admin_id` INT NOT NULL,
  `created_at` DATETIME NULL,
  `expires_at` DATETIME NOT NULL,
  PRIMARY KEY (`token_hash`),
  KEY `sessions_admin` (`admin_id`),
  CONSTRAINT `sessions_admin_fk` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `throttle` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `ip` VARCHAR(45) NOT NULL,
  `kind` VARCHAR(20) NOT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `throttle_lookup` (`ip`, `kind`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
