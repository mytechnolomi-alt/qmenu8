-- ═══════════════════════════════════════════════════════
--  QMenu — Migration: Core Tables (Phase 1)
--  Run: mysql -u root -p qmenu < database/migrations/001_core.sql
-- ═══════════════════════════════════════════════════════

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ───── مالکان (صاحبان رستوران) ─────
CREATE TABLE IF NOT EXISTS `owners` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(191) NOT NULL UNIQUE,
    `phone` VARCHAR(15) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('owner', 'superadmin') DEFAULT 'owner',
    `status` ENUM('active', 'suspended', 'trial') DEFAULT 'active',
    `email_verified_at` TIMESTAMP NULL,
    `last_login_at` TIMESTAMP NULL,
    `last_login_ip` VARCHAR(45) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX `idx_owners_email` (`email`),
    INDEX `idx_owners_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───── بازیابی رمز عبور ─────
CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(191) NOT NULL,
    `token` VARCHAR(255) NOT NULL,
    `used` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX `idx_reset_email` (`email`),
    INDEX `idx_reset_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───── رستوران‌ها / کافه‌ها ─────
CREATE TABLE IF NOT EXISTS `restaurants` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `owner_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `phone` VARCHAR(15) NULL,
    `address` TEXT NULL,
    `city` VARCHAR(100) NULL,
    `province` VARCHAR(100) NULL,
    `latitude` DECIMAL(10, 8) NULL,
    `longitude` DECIMAL(11, 8) NULL,
    `logo_id` INT UNSIGNED NULL,
    `cover_id` INT UNSIGNED NULL,
    `currency` VARCHAR(20) DEFAULT 'تومان',
    `tax_percent` DECIMAL(5, 2) DEFAULT 0,
    `service_charge_percent` DECIMAL(5, 2) DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `settings` JSON NULL COMMENT 'رنگ، فونت، تم، ...',
    `social_links` JSON NULL COMMENT 'اینستاگرام، تلگرام، ...',
    `working_hours` JSON NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX `idx_restaurants_owner` (`owner_id`),
    INDEX `idx_restaurants_slug` (`slug`),
    INDEX `idx_restaurants_active` (`is_active`),
    CONSTRAINT `fk_restaurants_owner` FOREIGN KEY (`owner_id`) REFERENCES `owners`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───── پلن‌ها (SaaS) ─────
CREATE TABLE IF NOT EXISTS `plans` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL,
    `slug` VARCHAR(50) NOT NULL UNIQUE,
    `price_monthly` INT UNSIGNED DEFAULT 0,
    `price_yearly` INT UNSIGNED DEFAULT 0,
    `max_categories` INT UNSIGNED DEFAULT 10,
    `max_items` INT UNSIGNED DEFAULT 50,
    `max_branches` INT UNSIGNED DEFAULT 1,
    `max_images_per_item` INT UNSIGNED DEFAULT 3,
    `has_ordering` TINYINT(1) DEFAULT 0,
    `has_analytics` TINYINT(1) DEFAULT 0,
    `has_custom_domain` TINYINT(1) DEFAULT 0,
    `has_multi_language` TINYINT(1) DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───── اشتراک‌ها ─────
CREATE TABLE IF NOT EXISTS `subscriptions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `owner_id` INT UNSIGNED NOT NULL,
    `plan_id` INT UNSIGNED NOT NULL,
    `started_at` TIMESTAMP NOT NULL,
    `expires_at` TIMESTAMP NOT NULL,
    `status` ENUM('active', 'expired', 'cancelled') DEFAULT 'active',
    `payment_reference` VARCHAR(100) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX `idx_subs_owner` (`owner_id`),
    INDEX `idx_subs_status` (`status`),
    CONSTRAINT `fk_subs_owner` FOREIGN KEY (`owner_id`) REFERENCES `owners`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_subs_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───── جدول media_files → از components/upload/install.php ساخته می‌شود ─────

-- ───── داده‌های اولیه: پلن‌ها ─────
INSERT INTO `plans` (`name`, `slug`, `price_monthly`, `price_yearly`, `max_categories`, `max_items`, `max_branches`, `max_images_per_item`, `has_ordering`, `has_analytics`, `has_custom_domain`, `has_multi_language`, `sort_order`)
VALUES
    ('رایگان', 'free', 0, 0, 5, 20, 1, 2, 0, 0, 0, 0, 1),
    ('برنزی', 'bronze', 99000, 990000, 15, 100, 1, 5, 1, 0, 0, 0, 2),
    ('نقره‌ای', 'silver', 199000, 1990000, 30, 300, 3, 8, 1, 1, 0, 1, 3),
    ('طلایی', 'gold', 349000, 3490000, 999, 999, 10, 15, 1, 1, 1, 1, 4)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

SET FOREIGN_KEY_CHECKS = 1;

-- ═══════════════════════════════════════════════════════
--  Phase 2: Menu Management
-- ═══════════════════════════════════════════════════════

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `restaurant_id` INT UNSIGNED NOT NULL,
    `parent_id` INT UNSIGNED DEFAULT NULL,
    `name` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(150) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `icon` VARCHAR(50) DEFAULT NULL,
    `image_id` INT UNSIGNED DEFAULT NULL,
    `sort_order` INT DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE,
    INDEX(`restaurant_id`, `is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `menu_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `restaurant_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(200) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `product_type` ENUM('simple','variable') NOT NULL DEFAULT 'simple',
    `price` INT UNSIGNED NOT NULL DEFAULT 0,
    `discount_type` ENUM('percent','amount') DEFAULT 'percent',
    `discount_value` INT UNSIGNED DEFAULT 0,
    `cover_image_id` INT UNSIGNED DEFAULT NULL,
    `archive_image_id` INT UNSIGNED DEFAULT NULL,
    `video_id` INT UNSIGNED DEFAULT NULL,
    `calories` INT UNSIGNED DEFAULT NULL,
    `prep_time` INT UNSIGNED DEFAULT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `is_featured` TINYINT(1) DEFAULT 0,
    `sort_order` INT DEFAULT 0,
    `badges` JSON DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE,
    INDEX(`restaurant_id`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_categories` (
    `item_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`item_id`, `category_id`),
    FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_attributes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `item_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `sort_order` INT DEFAULT 0,
    FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_attribute_options` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `attribute_id` INT UNSIGNED NOT NULL,
    `value` VARCHAR(100) NOT NULL,
    `sort_order` INT DEFAULT 0,
    FOREIGN KEY (`attribute_id`) REFERENCES `item_attributes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_variations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `item_id` INT UNSIGNED NOT NULL,
    `sku` VARCHAR(50) DEFAULT NULL,
    `price` INT UNSIGNED NOT NULL DEFAULT 0,
    `discount_type` ENUM('percent','amount') DEFAULT 'percent',
    `discount_value` INT UNSIGNED DEFAULT 0,
    `stock` INT DEFAULT NULL,
    `image_id` INT UNSIGNED DEFAULT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `sort_order` INT DEFAULT 0,
    FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_variation_options` (
    `variation_id` INT UNSIGNED NOT NULL,
    `option_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`variation_id`, `option_id`),
    FOREIGN KEY (`variation_id`) REFERENCES `item_variations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`option_id`) REFERENCES `item_attribute_options`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_extras` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `item_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `price` INT UNSIGNED NOT NULL DEFAULT 0,
    `sort_order` INT DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tags` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `restaurant_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(50) NOT NULL,
    `color` VARCHAR(7) DEFAULT '#6366f1',
    FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_tags` (
    `item_id` INT UNSIGNED NOT NULL,
    `tag_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`item_id`, `tag_id`),
    FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`tag_id`) REFERENCES `tags`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `allergens` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL,
    `icon` VARCHAR(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `allergens` (`name`, `icon`) VALUES
    ('گلوتن','wheat'),('لبنیات','milk'),('تخم‌مرغ','egg'),
    ('آجیل','nut'),('سویا','soy'),('ماهی','fish'),('میگو','shrimp')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

CREATE TABLE IF NOT EXISTS `item_allergens` (
    `item_id` INT UNSIGNED NOT NULL,
    `allergen_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`item_id`, `allergen_id`),
    FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`allergen_id`) REFERENCES `allergens`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ingredients` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `icon` VARCHAR(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_ingredients` (
    `item_id` INT UNSIGNED NOT NULL,
    `ingredient_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`item_id`, `ingredient_id`),
    FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `item_id` INT UNSIGNED NOT NULL,
    `media_id` INT UNSIGNED NOT NULL,
    `sort_order` INT DEFAULT 0,
    FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
