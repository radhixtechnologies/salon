-- ============================================================================
-- Lumière Luxe Salon & Spa — Normalized MySQL Database Schema & Seed Data
-- Core PHP 8+ | MySQL 8.0+ | utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `salon_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `salon_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `booking_slot_locks`, `booking_services`, `booking_items`, `payments`, `bookings`,
  `stylist_leaves`, `stylist_schedules`, `stylist_services`, `stylists`,
  `branch_holidays`, `branches`, `services`, `service_categories`,
  `packages`, `sliders`, `seo_meta`, `cms_pages`,
  `loyalty_transactions`, `customer_memberships`, `memberships`, `gift_cards`, `coupons`,
  `customer_addresses`, `wishlists`, `order_items`, `orders`, `product_images`, `products`, `product_categories`,
  `gallery_items`, `testimonials`, `blog_posts`, `blog_categories`, `faqs`,
  `quiz_options`, `quiz_results`, `quiz_questions`, `popup_offers`,
  `bridal_enquiries`, `enquiries`, `newsletter_subscribers`,
  `login_attempts`, `admin_users`, `customers`, `settings`;

-- 1. Settings
CREATE TABLE `settings` (
  `setting_key` VARCHAR(100) PRIMARY KEY,
  `setting_value` TEXT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Admin Users (4 Roles: Super Admin, Branch Manager, Receptionist, Stylist)
CREATE TABLE `admin_users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('super_admin','branch_manager','receptionist','stylist') NOT NULL DEFAULT 'super_admin',
  `branch_id` INT UNSIGNED NULL,
  `stylist_id` INT UNSIGNED NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `last_login` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Login Rate Limiting
CREATE TABLE `login_attempts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `ip_address` VARCHAR(45) NOT NULL,
  `scope` VARCHAR(30) NOT NULL DEFAULT 'admin',
  `attempted_at` DATETIME NOT NULL,
  INDEX `idx_ip_scope` (`ip_address`, `scope`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Home Hero Sliders
CREATE TABLE `sliders` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `badge_en` VARCHAR(120) NULL,
  `badge_hi` VARCHAR(120) NULL,
  `title_en` VARCHAR(220) NOT NULL,
  `title_hi` VARCHAR(220) NOT NULL,
  `subtitle_en` VARCHAR(400) NULL,
  `subtitle_hi` VARCHAR(400) NULL,
  `image` VARCHAR(255) NOT NULL,
  `alt_text` VARCHAR(255) NOT NULL,
  `button_text_en` VARCHAR(80) DEFAULT 'Book Now',
  `button_text_hi` VARCHAR(80) DEFAULT 'अभी बुक करें',
  `button_link` VARCHAR(255) DEFAULT 'book.php',
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. SEO Meta per Page
CREATE TABLE `seo_meta` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `page_key` VARCHAR(80) NOT NULL UNIQUE,
  `meta_title_en` VARCHAR(200) NOT NULL,
  `meta_title_hi` VARCHAR(200) NOT NULL,
  `meta_desc_en` VARCHAR(350) NOT NULL,
  `meta_desc_hi` VARCHAR(350) NOT NULL,
  `og_image` VARCHAR(255) NULL,
  `schema_type` VARCHAR(80) DEFAULT 'BeautySalon'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Branches (with separate SEO landing page slug)
CREATE TABLE `branches` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name_en` VARCHAR(150) NOT NULL,
  `name_hi` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL UNIQUE,
  `address_en` TEXT NOT NULL,
  `address_hi` TEXT NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `whatsapp` VARCHAR(30) NOT NULL,
  `email` VARCHAR(150) NULL,
  `open_time` TIME NOT NULL DEFAULT '10:00:00',
  `close_time` TIME NOT NULL DEFAULT '20:00:00',
  `timing_en` VARCHAR(150) NOT NULL DEFAULT 'Mon - Sun: 10:00 AM - 8:00 PM',
  `timing_hi` VARCHAR(150) NOT NULL DEFAULT 'सोम - रवि: सुबह 10:00 - रात 8:00',
  `map_embed` TEXT NULL,
  `map_link` VARCHAR(500) NULL,
  `image` VARCHAR(255) NULL,
  `alt_text` VARCHAR(255) NULL,
  `meta_title_en` VARCHAR(200) NULL,
  `meta_desc_en` VARCHAR(350) NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Branch Holidays
CREATE TABLE `branch_holidays` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `branch_id` INT UNSIGNED NULL,
  `holiday_date` DATE NOT NULL,
  `reason_en` VARCHAR(200) NOT NULL,
  `reason_hi` VARCHAR(200) NOT NULL,
  FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Service Categories
CREATE TABLE `service_categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name_en` VARCHAR(150) NOT NULL,
  `name_hi` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL UNIQUE,
  `description_en` TEXT NULL,
  `description_hi` TEXT NULL,
  `image` VARCHAR(255) NULL,
  `alt_text` VARCHAR(255) NULL,
  `icon` VARCHAR(80) DEFAULT 'bi-stars',
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Services
CREATE TABLE `services` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT UNSIGNED NOT NULL,
  `name_en` VARCHAR(200) NOT NULL,
  `name_hi` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(200) NOT NULL UNIQUE,
  `short_desc_en` VARCHAR(300) NULL,
  `short_desc_hi` VARCHAR(300) NULL,
  `description_en` LONGTEXT NULL,
  `description_hi` LONGTEXT NULL,
  `benefits_en` TEXT NULL,
  `benefits_hi` TEXT NULL,
  `faqs_json` JSON NULL,
  `duration_minutes` INT UNSIGNED NOT NULL DEFAULT 60,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discount_price` DECIMAL(10,2) NULL,
  `advance_type` ENUM('global','fixed','percent') DEFAULT 'global',
  `advance_value` DECIMAL(10,2) DEFAULT 0.00,
  `image` VARCHAR(255) NULL,
  `alt_text` VARCHAR(255) NULL,
  `is_popular` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `service_categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Stylists
CREATE TABLE `stylists` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `branch_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `role_en` VARCHAR(150) NOT NULL,
  `role_hi` VARCHAR(150) NOT NULL,
  `speciality_en` VARCHAR(255) NOT NULL,
  `speciality_hi` VARCHAR(255) NOT NULL,
  `experience_years` INT UNSIGNED DEFAULT 3,
  `bio_en` TEXT NULL,
  `bio_hi` TEXT NULL,
  `photo` VARCHAR(255) NULL,
  `alt_text` VARCHAR(255) NULL,
  `work_start` TIME NOT NULL DEFAULT '10:00:00',
  `work_end` TIME NOT NULL DEFAULT '19:30:00',
  `weekly_off` VARCHAR(30) DEFAULT 'Tuesday',
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Stylist <-> Services Mapping
CREATE TABLE `stylist_services` (
  `stylist_id` INT UNSIGNED NOT NULL,
  `service_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`stylist_id`, `service_id`),
  FOREIGN KEY (`stylist_id`) REFERENCES `stylists`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Stylist Weekly Schedules (0=Sun..6=Sat)
CREATE TABLE `stylist_schedules` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `stylist_id` INT UNSIGNED NOT NULL,
  `day_of_week` TINYINT UNSIGNED NOT NULL,
  `start_time` TIME NOT NULL DEFAULT '10:00:00',
  `end_time` TIME NOT NULL DEFAULT '19:30:00',
  `is_off` TINYINT(1) DEFAULT 0,
  UNIQUE KEY `uniq_stylist_day` (`stylist_id`, `day_of_week`),
  FOREIGN KEY (`stylist_id`) REFERENCES `stylists`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Stylist Leaves
CREATE TABLE `stylist_leaves` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `stylist_id` INT UNSIGNED NOT NULL,
  `leave_date` DATE NOT NULL,
  `reason` VARCHAR(200) NULL,
  FOREIGN KEY (`stylist_id`) REFERENCES `stylists`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Packages & Offers
CREATE TABLE `packages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title_en` VARCHAR(200) NOT NULL,
  `title_hi` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(200) NOT NULL UNIQUE,
  `package_type` ENUM('bridal','combo','festival','offer') DEFAULT 'combo',
  `description_en` LONGTEXT NULL,
  `description_hi` LONGTEXT NULL,
  `included_services_en` TEXT NULL,
  `included_services_hi` TEXT NULL,
  `original_price` DECIMAL(10,2) NOT NULL,
  `offer_price` DECIMAL(10,2) NOT NULL,
  `valid_from` DATE NULL,
  `valid_to` DATE NULL,
  `image` VARCHAR(255) NULL,
  `alt_text` VARCHAR(255) NULL,
  `is_featured` TINYINT(1) DEFAULT 1,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Customers
CREATE TABLE `customers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NULL UNIQUE,
  `phone` VARCHAR(20) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NULL,
  `otp_code` VARCHAR(10) NULL,
  `otp_expires_at` DATETIME NULL,
  `dob` DATE NULL,
  `gender` ENUM('female','male','other') DEFAULT 'female',
  `loyalty_points` INT NOT NULL DEFAULT 0,
  `wallet_balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `preferred_lang` ENUM('en','hi') DEFAULT 'en',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Customer Addresses
CREATE TABLE `customer_addresses` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT UNSIGNED NOT NULL,
  `label` VARCHAR(50) DEFAULT 'Home',
  `recipient_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `address_line` TEXT NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `state` VARCHAR(100) NOT NULL,
  `pincode` VARCHAR(20) NOT NULL,
  `is_default` TINYINT(1) DEFAULT 0,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Memberships
CREATE TABLE `memberships` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name_en` VARCHAR(150) NOT NULL,
  `name_hi` VARCHAR(150) NOT NULL,
  `duration_type` ENUM('monthly','yearly') DEFAULT 'yearly',
  `duration_days` INT UNSIGNED NOT NULL DEFAULT 365,
  `price` DECIMAL(10,2) NOT NULL,
  `discount_percent` DECIMAL(5,2) NOT NULL DEFAULT 15.00,
  `benefits_en` TEXT NULL,
  `benefits_hi` TEXT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `customer_memberships` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT UNSIGNED NOT NULL,
  `membership_id` INT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `amount_paid` DECIMAL(10,2) NOT NULL,
  `razorpay_payment_id` VARCHAR(120) NULL,
  `status` ENUM('active','expired','cancelled') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`membership_id`) REFERENCES `memberships`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Gift Cards & Coupons
CREATE TABLE `gift_cards` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(40) NOT NULL UNIQUE,
  `purchaser_customer_id` INT UNSIGNED NULL,
  `recipient_name` VARCHAR(150) NULL,
  `recipient_email` VARCHAR(150) NULL,
  `message` TEXT NULL,
  `initial_amount` DECIMAL(10,2) NOT NULL,
  `balance` DECIMAL(10,2) NOT NULL,
  `expires_at` DATE NULL,
  `payment_status` ENUM('pending','paid') DEFAULT 'paid',
  `razorpay_payment_id` VARCHAR(120) NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `coupons` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `discount_type` ENUM('percent','flat') NOT NULL DEFAULT 'percent',
  `discount_value` DECIMAL(10,2) NOT NULL,
  `min_amount` DECIMAL(10,2) DEFAULT 0.00,
  `max_discount` DECIMAL(10,2) NULL,
  `usage_limit` INT NULL,
  `used_count` INT DEFAULT 0,
  `valid_from` DATE NULL,
  `valid_to` DATE NULL,
  `applicable_service_ids` TEXT NULL,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Bookings & Normalized Booking Services + Slot Locks (prevents double booking)
CREATE TABLE `bookings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `booking_code` VARCHAR(30) NOT NULL UNIQUE,
  `customer_id` INT UNSIGNED NULL,
  `branch_id` INT UNSIGNED NOT NULL,
  `stylist_id` INT UNSIGNED NULL,
  `booking_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `total_duration` INT UNSIGNED NOT NULL DEFAULT 60,
  `customer_name` VARCHAR(150) NOT NULL,
  `customer_email` VARCHAR(150) NULL,
  `customer_phone` VARCHAR(20) NOT NULL,
  `notes` TEXT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `coupon_code` VARCHAR(50) NULL,
  `coupon_discount` DECIMAL(10,2) DEFAULT 0.00,
  `gift_card_code` VARCHAR(40) NULL,
  `gift_card_used` DECIMAL(10,2) DEFAULT 0.00,
  `loyalty_points_used` INT DEFAULT 0,
  `loyalty_discount` DECIMAL(10,2) DEFAULT 0.00,
  `membership_discount` DECIMAL(10,2) DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `advance_required` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `amount_paid` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('razorpay','pay_at_salon') DEFAULT 'pay_at_salon',
  `payment_status` ENUM('unpaid','partial','paid','refunded') DEFAULT 'unpaid',
  `razorpay_order_id` VARCHAR(120) NULL,
  `razorpay_payment_id` VARCHAR(120) NULL,
  `status` ENUM('pending','confirmed','completed','cancelled','no-show') DEFAULT 'pending',
  `reminder_24h_sent` TINYINT(1) DEFAULT 0,
  `reminder_2h_sent` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_booking_slot` (`branch_id`, `booking_date`, `stylist_id`, `status`),
  FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`stylist_id`) REFERENCES `stylists`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `booking_services` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT UNSIGNED NOT NULL,
  `service_id` INT UNSIGNED NULL,
  `service_name` VARCHAR(200) NOT NULL,
  `duration_minutes` INT UNSIGNED NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Unique slot lock table so two customers can NEVER double-book the same stylist slot
CREATE TABLE `booking_slot_locks` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT UNSIGNED NOT NULL,
  `stylist_id` INT UNSIGNED NOT NULL,
  `booking_date` DATE NOT NULL,
  `slot_time` TIME NOT NULL,
  UNIQUE KEY `uniq_stylist_date_slot` (`stylist_id`, `booking_date`, `slot_time`),
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`stylist_id`) REFERENCES `stylists`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Payments & Refunds
CREATE TABLE `payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT UNSIGNED NULL,
  `order_id` INT UNSIGNED NULL,
  `customer_id` INT UNSIGNED NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `refund_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('razorpay','pay_at_salon','cod','gift_card') DEFAULT 'razorpay',
  `razorpay_order_id` VARCHAR(120) NULL,
  `razorpay_payment_id` VARCHAR(120) NULL,
  `status` ENUM('pending','captured','refunded','partial_refund','failed') DEFAULT 'pending',
  `refund_reason` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. Loyalty Transactions
CREATE TABLE `loyalty_transactions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT UNSIGNED NOT NULL,
  `points` INT NOT NULL,
  `type` ENUM('earned','redeemed','adjusted') NOT NULL,
  `reference_type` VARCHAR(50) NULL,
  `reference_id` INT UNSIGNED NULL,
  `description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. Shop Tables
CREATE TABLE `product_categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name_en` VARCHAR(150) NOT NULL,
  `name_hi` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL UNIQUE,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT UNSIGNED NOT NULL,
  `name_en` VARCHAR(200) NOT NULL,
  `name_hi` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(200) NOT NULL UNIQUE,
  `sku` VARCHAR(60) NULL,
  `short_desc_en` VARCHAR(300) NULL,
  `short_desc_hi` VARCHAR(300) NULL,
  `description_en` LONGTEXT NULL,
  `description_hi` LONGTEXT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `sale_price` DECIMAL(10,2) NULL,
  `stock` INT NOT NULL DEFAULT 10,
  `low_stock_threshold` INT NOT NULL DEFAULT 5,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `product_categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_images` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `alt_text` VARCHAR(255) NULL,
  `is_primary` TINYINT(1) DEFAULT 0,
  `sort_order` INT DEFAULT 0,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `wishlists` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_wish` (`customer_id`, `product_id`),
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_number` VARCHAR(30) NOT NULL UNIQUE,
  `customer_id` INT UNSIGNED NULL,
  `customer_name` VARCHAR(150) NOT NULL,
  `customer_email` VARCHAR(150) NULL,
  `customer_phone` VARCHAR(20) NOT NULL,
  `shipping_address` TEXT NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `state` VARCHAR(100) NOT NULL,
  `pincode` VARCHAR(20) NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `coupon_code` VARCHAR(50) NULL,
  `coupon_discount` DECIMAL(10,2) DEFAULT 0.00,
  `gift_card_code` VARCHAR(40) NULL,
  `gift_card_used` DECIMAL(10,2) DEFAULT 0.00,
  `shipping_fee` DECIMAL(10,2) DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('razorpay','cod') DEFAULT 'cod',
  `payment_status` ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
  `razorpay_order_id` VARCHAR(120) NULL,
  `razorpay_payment_id` VARCHAR(120) NULL,
  `order_status` ENUM('placed','processing','shipped','delivered','cancelled') DEFAULT 'placed',
  `tracking_note` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NULL,
  `product_name` VARCHAR(200) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `total_price` DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. Content Tables
CREATE TABLE `gallery_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `media_type` ENUM('photo','video') DEFAULT 'photo',
  `category` ENUM('before_after','bridal','hair','skin','makeup','nails','reel','tutorial') DEFAULT 'bridal',
  `title_en` VARCHAR(200) NOT NULL,
  `title_hi` VARCHAR(200) NOT NULL,
  `image_path` VARCHAR(255) NULL,
  `alt_text` VARCHAR(255) NULL,
  `before_image` VARCHAR(255) NULL,
  `before_alt` VARCHAR(255) NULL,
  `video_source` ENUM('youtube','instagram','upload') NULL,
  `video_url` VARCHAR(500) NULL,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `testimonials` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `customer_name` VARCHAR(120) NOT NULL,
  `service_name` VARCHAR(150) NULL,
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `source` ENUM('website','google') DEFAULT 'google',
  `review_en` TEXT NOT NULL,
  `review_hi` TEXT NOT NULL,
  `avatar` VARCHAR(255) NULL,
  `avatar_alt` VARCHAR(255) NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name_en` VARCHAR(120) NOT NULL,
  `name_hi` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(120) NOT NULL UNIQUE,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_posts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT UNSIGNED NOT NULL,
  `title_en` VARCHAR(255) NOT NULL,
  `title_hi` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `excerpt_en` VARCHAR(400) NULL,
  `excerpt_hi` VARCHAR(400) NULL,
  `content_en` LONGTEXT NOT NULL,
  `content_hi` LONGTEXT NOT NULL,
  `image` VARCHAR(255) NULL,
  `alt_text` VARCHAR(255) NULL,
  `meta_title_en` VARCHAR(200) NULL,
  `meta_desc_en` VARCHAR(350) NULL,
  `author` VARCHAR(100) DEFAULT 'Lumière Editorial',
  `published_at` DATE NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `blog_categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `faqs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category` VARCHAR(80) DEFAULT 'General',
  `question_en` VARCHAR(300) NOT NULL,
  `question_hi` VARCHAR(300) NOT NULL,
  `answer_en` TEXT NOT NULL,
  `answer_hi` TEXT NOT NULL,
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `quiz_questions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `question_en` VARCHAR(300) NOT NULL,
  `question_hi` VARCHAR(300) NOT NULL,
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `quiz_options` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `question_id` INT UNSIGNED NOT NULL,
  `option_en` VARCHAR(200) NOT NULL,
  `option_hi` VARCHAR(200) NOT NULL,
  `profile_tag` VARCHAR(50) NOT NULL,
  FOREIGN KEY (`question_id`) REFERENCES `quiz_questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `quiz_results` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `profile_tag` VARCHAR(50) NOT NULL UNIQUE,
  `title_en` VARCHAR(200) NOT NULL,
  `title_hi` VARCHAR(200) NOT NULL,
  `description_en` TEXT NOT NULL,
  `description_hi` TEXT NOT NULL,
  `recommended_service_ids` VARCHAR(100) NULL,
  `recommended_product_ids` VARCHAR(100) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `popup_offers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title_en` VARCHAR(200) NOT NULL,
  `title_hi` VARCHAR(200) NOT NULL,
  `text_en` TEXT NOT NULL,
  `text_hi` TEXT NOT NULL,
  `image` VARCHAR(255) NULL,
  `alt_text` VARCHAR(255) NULL,
  `button_text_en` VARCHAR(80) DEFAULT 'Claim Offer',
  `button_text_hi` VARCHAR(80) DEFAULT 'ऑफर प्राप्त करें',
  `button_link` VARCHAR(255) DEFAULT 'book.php',
  `start_date` DATE NULL,
  `end_date` DATE NULL,
  `show_once_per_session` TINYINT(1) DEFAULT 1,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `bridal_enquiries` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NULL,
  `phone` VARCHAR(20) NOT NULL,
  `branch_id` INT UNSIGNED NULL,
  `event_date` DATE NOT NULL,
  `venue` VARCHAR(255) NOT NULL,
  `num_looks` INT UNSIGNED DEFAULT 1,
  `budget` VARCHAR(100) NOT NULL,
  `notes` TEXT NULL,
  `reference_images` JSON NULL,
  `status` ENUM('new','contacted','booked','closed') DEFAULT 'new',
  `admin_notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `enquiries` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `enquiry_type` ENUM('contact','callback') DEFAULT 'contact',
  `branch_id` INT UNSIGNED NULL,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NULL,
  `phone` VARCHAR(20) NOT NULL,
  `preferred_time` VARCHAR(100) NULL,
  `message` TEXT NULL,
  `status` ENUM('new','in_progress','resolved') DEFAULT 'new',
  `admin_notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `newsletter_subscribers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cms_pages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `page_key` VARCHAR(80) NOT NULL UNIQUE,
  `title_en` VARCHAR(200) NOT NULL,
  `title_hi` VARCHAR(200) NOT NULL,
  `content_en` LONGTEXT NOT NULL,
  `content_hi` LONGTEXT NOT NULL,
  `meta_title_en` VARCHAR(200) NULL,
  `meta_desc_en` VARCHAR(350) NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- SEED DATA
-- ============================================================================

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name_en', 'Lumière Luxe Salon & Spa'),
('site_name_hi', 'ल्यूमियर लक्स सैलून एंड स्पा'),
('tagline_en', 'Where Timeless Elegance Meets Modern Craft'),
('tagline_hi', 'जहाँ कालातीत सुंदरता आधुनिक कला से मिलती है'),
('site_logo', ''),
('site_favicon', ''),
('primary_color', '#C59B6D'),
('accent_color', '#B76E79'),
('dark_color', '#1F1B18'),
('contact_email', 'concierge@lumieresalon.in'),
('contact_phone', '+91 98100 12345'),
('currency_symbol', '₹'),
('tax_percent', '18'),
('gst_number', '07AABCL1234F1Z5'),
('invoice_footer', 'Thank you for choosing Lumière Luxe Salon & Spa.'),
('footer_about_en', 'Award-winning luxury hair, skin, bridal & spa sanctuaries in New Delhi and Mumbai.'),
('footer_about_hi', 'नई दिल्ली और मुंबई में पुरस्कार विजेता लक्ज़री हेयर, स्किन, ब्राइडल और स्पा स्टूडियो।'),
('social_instagram', 'https://instagram.com/lumiereluxe'),
('social_facebook', 'https://facebook.com/lumiereluxe'),
('social_youtube', 'https://youtube.com/@lumiereluxe'),
('instagram_handle', '@LumiereLuxe'),
('instagram_feed_images', 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=500&q=80|https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=500&q=80|https://images.unsplash.com/photo-1604654894610-df63bc536371?auto=format&fit=crop&w=500&q=80|https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?auto=format&fit=crop&w=500&q=80'),
('slot_interval_minutes', '30'),
('cancellation_window_hours', '6'),
('global_advance_type', 'percent'),
('global_advance_value', '25'),
('loyalty_earn_per_100', '5'),
('loyalty_point_value_inr', '1'),
('razorpay_key_id', 'rzp_test_YourKeyHere'),
('razorpay_key_secret', 'YourSecretHere'),
('razorpay_webhook_secret', ''),
('smtp_host', 'smtp.gmail.com'),
('smtp_port', '587'),
('smtp_user', ''),
('smtp_pass', ''),
('smtp_from_email', 'concierge@lumieresalon.in'),
('smtp_from_name', 'Lumière Luxe Salon'),
('sms_provider', 'msg91'),
('sms_api_key', ''),
('sms_sender_id', 'LUMIER'),
('whatsapp_provider', 'meta_cloud'),
('whatsapp_api_key', ''),
('whatsapp_phone_id', ''),
('shipping_fee', '99'),
('free_shipping_above', '1499');

-- Admin Users (Password for all seeded accounts: Admin@123)
INSERT INTO `admin_users` (`name`, `email`, `password_hash`, `role`, `branch_id`, `stylist_id`) VALUES
('Aarav Mehta (Super Admin)', 'admin@lumiere.salon', '$2y$12$qQW50CzY/ZyIqE4P.vGREe0nMf/GBN1b3EYw8vBdBSIHRCm0ekihi', 'super_admin', NULL, NULL),
('Simran Oberoi (Delhi Manager)', 'manager@lumiere.salon', '$2y$12$qQW50CzY/ZyIqE4P.vGREe0nMf/GBN1b3EYw8vBdBSIHRCm0ekihi', 'branch_manager', 1, NULL),
('Pooja Verma (Receptionist)', 'desk@lumiere.salon', '$2y$12$qQW50CzY/ZyIqE4P.vGREe0nMf/GBN1b3EYw8vBdBSIHRCm0ekihi', 'receptionist', 1, NULL),
('Rhea Kapoor (Stylist)', 'rhea@lumiere.salon', '$2y$12$qQW50CzY/ZyIqE4P.vGREe0nMf/GBN1b3EYw8vBdBSIHRCm0ekihi', 'stylist', 1, 1);

INSERT INTO `sliders` (`badge_en`, `badge_hi`, `title_en`, `title_hi`, `subtitle_en`, `subtitle_hi`, `image`, `alt_text`, `button_text_en`, `button_text_hi`, `button_link`, `sort_order`) VALUES
('Award-Winning Luxury Salon & Spa', 'पुरस्कार विजेता लक्ज़री सैलून और स्पा', 'Timeless Beauty, Effortlessly Crafted', 'कालातीत सुंदरता, सहज कलात्मकता', 'Bespoke hair artistry, clinical skin rituals & couture bridal transformations in serene sanctuaries.', 'शांत वातावरण में बेस्पोक हेयर आर्टिस्ट्री, क्लिनिकल स्किन केयर और रॉयल ब्राइडल मेकअप।', 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=1600&q=85', 'Luxury hair styling transformation at Lumière Luxe Salon', 'Book Now', 'अभी बुक करें', 'book.php', 1),
('Bridal Trousseau', 'ब्राइडल पैकेज', 'The Royal Bridal Trousseau', 'रॉयल ब्राइडल पैकेज', 'Airbrush perfection, pre-bridal glass skin & private suite pampering.', 'एयरब्रश परफेक्शन, प्री-ब्राइडल ग्लास स्किन और प्राइवेट सुइट सेवाएं।', 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=1600&q=85', 'Couture bridal makeup artistry by Lumière Luxe', 'Bridal Enquiry', 'ब्राइडल पूछताछ', 'bridal-enquiry.php', 2),
('Clinical Radiance', 'क्लिनिकल रेडिएंस', '24K Gold HydraFacial & Spa', '24K गोल्ड हाइड्राफेशियल और स्पा', 'Reveal luminous, camera-ready skin with zero downtime.', 'बिना किसी डाउनटाइम के तुरंत चमकदार त्वचा पाएं।', 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?auto=format&fit=crop&w=1600&q=85', 'Relaxing 24K Gold HydraFacial treatment in spa suite', 'Explore Services', 'सेवाएं देखें', 'services.php', 3);

INSERT INTO `seo_meta` (`page_key`, `meta_title_en`, `meta_title_hi`, `meta_desc_en`, `meta_desc_hi`, `schema_type`) VALUES
('home', 'Lumière Luxe Salon & Spa | Luxury Hair, Skin & Bridal Studio', 'ल्यूमियर लक्स सैलून एंड स्पा', 'Book luxury hair, 24K Gold HydraFacial, bridal makeup, nails & spa appointments online in Delhi & Mumbai.', 'दिल्ली और मुंबई में लक्ज़री हेयर, स्किन, ब्राइडल मेकअप और स्पा अपॉइंटमेंट बुक करें।', 'BeautySalon'),
('services', 'Salon Services & Price List | Lumière Luxe Salon', 'सैलून सेवाएं और प्राइस लिस्ट', 'Explore our complete menu of Hair, Skin, Makeup, Nails, Spa, Bridal and Men Grooming services.', 'हेयर, स्किन, मेकअप, नेल्स, स्पा और ब्राइडल सेवाओं की पूरी सूची देखें।', 'Service'),
('about', 'About Us | Lumière Luxe Salon & Spa', 'हमारे बारे में | ल्यूमियर लक्स', 'Discover the story, founder message, and mission behind Lumière Luxe Salon & Spa.', 'ल्यूमियर लक्स सैलून की कहानी और मिशन जानें।', 'BeautySalon'),
('contact', 'Locations & Contact | Lumière Luxe Salon', 'संपर्क और शाखाएं', 'Visit our luxury studios in South Extension New Delhi and Bandra West Mumbai.', 'नई दिल्ली और मुंबई में हमारे स्टूडियो पर पधारें।', 'LocalBusiness');

INSERT INTO `branches` (`name_en`, `name_hi`, `slug`, `address_en`, `address_hi`, `phone`, `whatsapp`, `email`, `open_time`, `close_time`, `timing_en`, `timing_hi`, `map_link`, `image`, `alt_text`, `sort_order`) VALUES
('South Extension Flagship, New Delhi', 'साउथ एक्सटेंशन फ्लैगशिप, नई दिल्ली', 'south-ex-delhi', 'M-24, South Extension Part II, New Delhi 110049', 'एम-24, साउथ एक्सटेंशन पार्ट II, नई दिल्ली 110049', '+91 98100 12345', '919810012345', 'southex@lumieresalon.in', '10:00:00', '20:30:00', 'Mon - Sun: 10:00 AM - 8:30 PM', 'सोम - रवि: सुबह 10:00 - रात 8:30', 'https://maps.google.com/?q=South+Extension+Part+2+New+Delhi', 'https://images.unsplash.com/photo-1560066984-138dadb4c035?auto=format&fit=crop&w=900&q=80', 'Lumière Luxe Flagship Salon Studio in South Extension New Delhi', 1),
('Bandra West Studio, Mumbai', 'बांद्रा वेस्ट स्टूडियो, मुंबई', 'bandra-mumbai', '14th Road, Khar - Bandra West, Mumbai 400050', '14वीं रोड, खार - बांद्रा वेस्ट, मुंबई 400050', '+91 98200 54321', '919820054321', 'bandra@lumieresalon.in', '10:00:00', '21:00:00', 'Mon - Sun: 10:00 AM - 9:00 PM', 'सोम - रवि: सुबह 10:00 - रात 9:00', 'https://maps.google.com/?q=Bandra+West+Mumbai', 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=900&q=80', 'Lumière Luxe Studio in Bandra West Mumbai', 2);

INSERT INTO `service_categories` (`name_en`, `name_hi`, `slug`, `description_en`, `description_hi`, `image`, `alt_text`, `icon`, `sort_order`) VALUES
('Hair', 'हेयर केयर', 'hair', 'Precision cuts, Balayage, Keratin & botanical scalp rituals.', 'प्रिसिजन कट्स, बालयाज, केराटिन और बॉटनिकल स्कैल्प रिचुअल्स।', 'https://images.unsplash.com/photo-1562322140-8baeececf3df?auto=format&fit=crop&w=700&q=80', 'Hair care and styling category', 'bi-scissors', 1),
('Skin', 'स्किन केयर', 'skin', 'HydraFacials, Korean glass skin & clinical radiance therapies.', 'हाइड्राफेशियल, कोरियन ग्लास स्किन और क्लिनिकल रेडिएंस थेरेपी।', 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?auto=format&fit=crop&w=700&q=80', 'Clinical skin care facial treatment', 'bi-droplet-half', 2),
('Makeup', 'मेकअप', 'makeup', 'Editorial, party & airbrush makeup tailored to your undertones.', 'एडिटोरियल, पार्टी और एयरब्रश मेकअप।', 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=700&q=80', 'Luxury makeup artistry', 'bi-brush', 3),
('Nails', 'नेल आर्ट', 'nails', 'Russian manicure, gel extensions & luxury spa pedicures.', 'रशियन मैनीक्योर, जेल एक्सटेंशन और लक्ज़री स्पा पेडीक्योर।', 'https://images.unsplash.com/photo-1604654894610-df63bc536371?auto=format&fit=crop&w=700&q=80', 'Russian manicure and nail art', 'bi-gem', 4),
('Spa', 'स्पा', 'spa', 'Aromatherapy, hot stone & Moroccan hammam relaxation.', 'अरोमाथेरेपी, हॉट स्टोन और मोरक्कन हम्माम।', 'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?auto=format&fit=crop&w=700&q=80', 'Luxury aromatherapy spa massage', 'bi-flower1', 5),
('Bridal', 'ब्राइडल', 'bridal', 'Bespoke couture bridal trousseaus, trials & pre-bridal glow.', 'बेस्पोक ब्राइडल मेकअप, ट्रायल्स और प्री-ब्राइडल ग्लो।', 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=700&q=80', 'Couture bridal makeup suite', 'bi-heart', 6),
('Men\'s Grooming', 'मेन्स ग्रूमिंग', 'mens-grooming', 'Executive haircuts, beard sculpting & detox facials.', 'एग्जीक्यूटिव हेयरकट, बियर्ड स्कल्प्टिंग और डिटॉक्स फेशियल।', 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&w=700&q=80', 'Executive mens grooming and beard care', 'bi-person-check', 7);

INSERT INTO `services` (`category_id`, `name_en`, `name_hi`, `slug`, `short_desc_en`, `short_desc_hi`, `description_en`, `description_hi`, `benefits_en`, `benefits_hi`, `duration_minutes`, `price`, `discount_price`, `image`, `alt_text`, `is_popular`, `sort_order`) VALUES
(1, 'Signature Balayage & Gloss', 'सिग्नेचर बालयाज और ग्लॉस', 'signature-balayage-gloss', 'Hand-painted dimension with Olaplex bond protection.', 'ओलाप्लेक्स बॉन्ड प्रोटेक्शन के साथ हैंड-पेंटेड हेयर कलर।', '<p>Our master colorists hand-paint bespoke sun-kissed ribbons tailored to your skin tone and hair movement, finished with a bond-rebuilding gloss.</p>', '<p>हमारे मास्टर कलरिस्ट आपकी त्वचा के रंग के अनुसार प्राकृतिक बालयाज और ग्लॉस फिनिश देते हैं।</p>', 'Ammonia-free gloss|Olaplex bond protection|Long-lasting seamless grow-out', 'अमोनिया-मुक्त ग्लॉस|ओलाप्लेक्स सुरक्षा|लंबे समय तक चमक', 150, 7500.00, 6499.00, 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=700&q=80', 'Signature Balayage and Gloss hair coloring', 1, 1),
(1, 'Couture Haircut & Blowout', 'कॉउचर हेयरकट और ब्लोआउट', 'couture-haircut-blowout', 'Face-framing precision cut with luxury volume blowout.', 'चेहरे के आकार के अनुसार प्रिसिजन कट और वॉल्यूम ब्लोआउट।', '<p>Includes consultation, relaxing scalp cleanse, precision cut by a Senior Stylist, and signature bouncy blowout.</p>', '<p>परामर्श, रिलैक्सिंग स्कैल्प क्लींजिंग, प्रिसिजन कट और सिग्नेचर ब्लोआउट शामिल है।</p>', 'Personalized face-framing|Nourishing hair mask|Frizz-free finish', 'पर्सनलाइज़्ड स्टाइलिंग|पौष्टिक हेयर मास्क|फ्रिज़-फ्री फिनिश', 60, 1800.00, NULL, 'https://images.unsplash.com/photo-1562322140-8baeececf3df?auto=format&fit=crop&w=700&q=80', 'Couture haircut and volume blowout', 1, 2),
(2, '24K Gold HydraFacial', '24K गोल्ड हाइड्राफेशियल', '24k-gold-hydrafacial', 'Deep vortex cleansing, peptide infusion & gold leaf radiance.', 'डीप क्लींजिंग, पेप्टाइड इन्फ्यूजन और गोल्ड लीफ ग्लो।', '<p>Multi-step medical-grade hydradermabrasion combined with 24K gold serum infusion for instant glass-skin luminosity.</p>', '<p>तुरंत ग्लास-स्किन चमक के लिए 24K गोल्ड सीरम और हाइड्राडर्माब्रेशन थेरेपी।</p>', 'Zero downtime|Instant pore refinement|Deep hydration', 'तुरंत निखार|रोमछिद्रों की सफाई|गहरी नमी', 75, 5500.00, 4800.00, 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?auto=format&fit=crop&w=700&q=80', '24K Gold HydraFacial skin treatment', 1, 3),
(3, 'HD Glam Party Makeup', 'एचडी ग्लैम पार्टी मेकअप', 'hd-glam-party-makeup', 'Sweat-proof, camera-ready soft glam with hairstyling.', 'हेयरस्टाइलिंग के साथ स्वेट-प्रूफ और कैमरा-रेडी मेकअप।', '<p>Luxury international cosmetics applied with airbrush precision for events and receptions.</p>', '<p>इवेंट्स और रिसेप्शन के लिए लक्ज़री कॉस्मेटिक्स के साथ एयरब्रश मेकअप।</p>', '16-hour wear|Includes lashes & draping|Custom undertone match', '16 घंटे तक टिकने वाला|लैशेज और ड्रेपिंग शामिल|कस्टम स्किन मैच', 90, 6500.00, NULL, 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=700&q=80', 'HD Glam party makeup session', 1, 4),
(4, 'Russian Gel Manicure', 'रशियन जेल मैनीक्योर', 'russian-gel-manicure', 'Precision cuticle work & chip-free builder gel polish.', 'प्रिसिजन क्यूटिकल केयर और लंबे समय तक चलने वाला जेल पॉलिश।', '<p>Dry e-file cuticle refinement followed by strengthening BIAB builder gel and minimalist or chrome nail art.</p>', '<p>मजबूत नेल बिल्डर जेल और कस्टम नेल आर्ट के साथ रशियन मैनीक्योर।</p>', 'Lasts 3-4 weeks|Strengthens natural nails|Ultra-clean finish', '3-4 सप्ताह तक टिकाऊ|प्राकृतिक नाखूनों की मजबूती|अल्ट्रा-क्लीन फिनिश', 60, 2200.00, 1899.00, 'https://images.unsplash.com/photo-1604654894610-df63bc536371?auto=format&fit=crop&w=700&q=80', 'Russian Gel Manicure nail service', 0, 5),
(5, 'Moroccan Rose Aromatherapy Spa', 'मोरक्कन रोज़ अरोमाथेरेपी स्पा', 'moroccan-rose-spa', '60-minute full body destress ritual with warm rose oils.', 'गर्म गुलाब के तेल के साथ 60 मिनट का फुल बॉडी रिलैक्सेशन।', '<p>Melt away tension with warm organic Damask rose oil, rhythmic Swedish strokes, and a heated herbal compress.</p>', '<p>ऑर्गेनिक गुलाब के तेल और हर्बल कंप्रेस के साथ तनाव दूर करने वाला स्पा रिचुअल।</p>', 'Deep muscle relaxation|Improves circulation|Aromatic calm', 'गहरा आराम|रक्त संचार में सुधार|मानसिक शांति', 60, 3800.00, NULL, 'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?auto=format&fit=crop&w=700&q=80', 'Moroccan Rose Aromatherapy Spa session', 1, 6),
(6, 'Royal Couture Bridal Makeup', 'रॉयल कॉउचर ब्राइडल मेकअप', 'royal-couture-bridal', 'Airbrush bridal look, luxury hairstyling, jewelry & dupatta setting.', 'एयरब्रश ब्राइडल लुक, हेयरस्टाइलिंग, ज्वेलरी और दुपट्टा सेटिंग।', '<p>Our flagship bridal experience with trial consultation, HD/Airbrush base, custom hair accessories, and full dressing assistance.</p>', '<p>ट्रायल परामर्श, एयरब्रश बेस और पूर्ण ड्रेसिंग सहायता के साथ हमारा फ्लैगशिप ब्राइडल पैकेज।</p>', 'Complimentary skin prep|Waterproof & tear-proof|Senior Artist team', 'निःशुल्क स्किन प्रेप|वाटरप्रूफ फिनिश|सीनियर आर्टिस्ट टीम', 180, 28000.00, 24999.00, 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=700&q=80', 'Royal Couture Bridal Makeup service', 1, 7),
(7, 'Executive Haircut & Beard Spa', 'एग्जीक्यूटिव हेयरकट और बियर्ड स्पा', 'executive-haircut-beard', 'Tailored cut, hot towel shave & charcoal detox mask.', 'टेलर्ड हेयरकट, हॉट टॉवल शेव और चारकोल डिटॉक्स मास्क।', '<p>Precision grooming for the modern gentleman, including scalp massage, beard shaping, and soothing eucalyptus hot towel ritual.</p>', '<p>आधुनिक जेंटलमैन के लिए स्कैल्प मसाज, बियर्ड शेपिंग और हॉट टॉवल रिचुअल।</p>', 'Precision fade or classic cut|Hot towel beard conditioning|Refreshing finish', 'प्रिसिजन फेड या क्लासिक कट|हॉट टॉवल बियर्ड केयर|ताज़गी भरा अनुभव', 60, 1600.00, NULL, 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&w=700&q=80', 'Executive mens haircut and beard spa', 0, 8);

INSERT INTO `stylists` (`branch_id`, `name`, `role_en`, `role_hi`, `speciality_en`, `speciality_hi`, `experience_years`, `bio_en`, `bio_hi`, `photo`, `alt_text`, `weekly_off`, `sort_order`) VALUES
(1, 'Rhea Kapoor', 'Creative Hair Director', 'क्रिएटिव हेयर डायरेक्टर', 'Balayage, Precision Cuts & Color Correction', 'बालयाज, प्रिसिजन कट्स और कलर करेक्शन', 11, 'Trained in London and Paris, Rhea specializes in effortless dimensional color.', 'लंदन और पेरिस में प्रशिक्षित रिया नैचुरल हेयर कलर में विशेषज्ञ हैं।', 'https://images.unsplash.com/photo-1580618672591-eb180b1a973f?auto=format&fit=crop&w=600&q=80', 'Rhea Kapoor - Creative Hair Director', 'Tuesday', 1),
(1, 'Meera Nair', 'Lead Bridal Makeup Artist', 'लीड ब्राइडल मेकअप आर्टिस्ट', 'Airbrush Bridal & Editorial Glam', 'एयरब्रश ब्राइडल और एडिटोरियल ग्लैम', 9, 'Featured in Vogue India, Meera crafts luminous, skin-like bridal looks.', 'वोग इंडिया में फीचर्ड मीरा नैचुरल और ग्लोइंग ब्राइडल लुक के लिए जानी जाती हैं।', 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=600&q=80', 'Meera Nair - Lead Bridal Makeup Artist', 'Wednesday', 2),
(2, 'Kabir Malhotra', 'Master Grooming & Hair Stylist', 'मास्टर ग्रूमिंग और हेयर स्टाइलिस्ट', 'Men\'s Tailored Cuts & Keratin', 'मेन्स हेयरकट और केराटिन', 8, 'Known for razor-sharp fades and textured modern styling in Mumbai.', 'मुंबई में आधुनिक हेयर स्टाइलिंग और प्रिसिजन ग्रूमिंग के लिए प्रसिद्ध।', 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?auto=format&fit=crop&w=600&q=80', 'Kabir Malhotra - Master Grooming Stylist', 'Monday', 3),
(2, 'Ananya Deshmukh', 'Senior Aesthetician', 'सीनियर एस्थेटिशियन', 'HydraFacial, Glass Skin & Spa', 'हाइड्राफेशियल, ग्लास स्किन और स्पा', 7, 'Certified dermal therapist focusing on barrier repair and radiant skin.', 'स्किन बैरियर रिपेयर और रेडिएंस थेरेपी की प्रमाणित विशेषज्ञ।', 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=600&q=80', 'Ananya Deshmukh - Senior Aesthetician', 'Tuesday', 4);

INSERT INTO `stylist_services` (`stylist_id`, `service_id`) VALUES
(1,1),(1,2),(2,4),(2,7),(3,2),(3,8),(4,3),(4,5),(4,6);

INSERT INTO `packages` (`title_en`, `title_hi`, `slug`, `package_type`, `description_en`, `description_hi`, `included_services_en`, `included_services_hi`, `original_price`, `offer_price`, `valid_from`, `valid_to`, `image`, `alt_text`, `sort_order`) VALUES
('The Royal Maharani Bridal Trousseau', 'रॉयल महारानी ब्राइडल पैकेज', 'royal-maharani-bridal', 'bridal', '<p>Complete pre-bridal & wedding day luxury ritual for the modern bride.</p>', '<p>आधुनिक दुल्हन के लिए संपूर्ण प्री-ब्राइडल और वेडिंग डे लक्ज़री पैकेज।</p>', '24K Gold HydraFacial|Full Body Moroccan Polish|Russian Gel Nails|Royal Couture Bridal Makeup + Trial', '24K गोल्ड हाइड्राफेशियल|फुल बॉडी पॉलिश|रशियन जेल नेल्स|रॉयल ब्राइडल मेकअप + ट्रायल', 42000.00, 32999.00, '2026-01-01', '2027-03-31', 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=800&q=80', 'Royal Maharani Bridal Trousseau Package', 1),
('Weekend Glow & Hair Spa Combo', 'वीकेंड ग्लो और हेयर स्पा कॉम्बो', 'weekend-glow-combo', 'combo', '<p>Rejuvenate your hair and skin in a single 2-hour luxury session.</p>', '<p>सिर्फ 2 घंटे के लक्ज़री सेशन में अपने बालों और त्वचा को तरोताज़ा करें।</p>', 'Couture Haircut & Blowout|Botanical Hair Spa|Express Radiance Facial', 'कॉउचर हेयरकट|बॉटनिकल हेयर स्पा|एक्सप्रेस रेडिएंस फेशियल', 6500.00, 4499.00, '2026-01-01', '2027-06-30', 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=800&q=80', 'Weekend Glow and Hair Spa Combo', 2),
('Festive Radiance Celebration Offer', 'फेस्टिव रेडिएंस सेलिब्रेशन ऑफर', 'festive-radiance-offer', 'festival', '<p>Limited-time festive pampering with complimentary nail art.</p>', '<p>मुफ्त नेल आर्ट के साथ सीमित समय का फेस्टिव पैम्परिंग ऑफर।</p>', '24K Gold HydraFacial|Moroccan Rose Spa|Gel Polish Manicure', '24K गोल्ड हाइड्राफेशियल|मोरक्कन रोज़ स्पा|जेल मैनीक्योर', 11500.00, 7999.00, '2026-10-01', '2027-02-28', 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?auto=format&fit=crop&w=800&q=80', 'Festive Radiance Celebration Offer', 3);

INSERT INTO `memberships` (`name_en`, `name_hi`, `duration_type`, `duration_days`, `price`, `discount_percent`, `benefits_en`, `benefits_hi`) VALUES
('Rose Gold Monthly Club', 'रोज़ गोल्ड मंथली क्लब', 'monthly', 30, 1999.00, 15.00, '15% off all services|1 complimentary blowout/month|Priority weekend slots', 'सभी सेवाओं पर 15% छूट|हर महीने 1 मुफ्त ब्लोआउट|प्राथमिकता बुकिंग'),
('Lumière Privé Annual', 'ल्यूमियर प्रिवे वार्षिक', 'yearly', 365, 14999.00, 25.00, '25% off all services|4 complimentary HydraFacials|2X Loyalty Points|Free birthday makeover', 'सभी सेवाओं पर 25% छूट|4 मुफ्त हाइड्राफेशियल|2X लॉयल्टी पॉइंट्स|जन्मदिन पर मुफ्त मेकओवर');

INSERT INTO `coupons` (`code`, `discount_type`, `discount_value`, `min_amount`, `max_discount`, `usage_limit`, `valid_from`, `valid_to`) VALUES
('WELCOME15', 'percent', 15.00, 1500.00, 1500.00, 500, '2026-01-01', '2027-12-31'),
('GLOW500', 'flat', 500.00, 2500.00, 500.00, 200, '2026-01-01', '2027-12-31');

INSERT INTO `gift_cards` (`code`, `recipient_name`, `initial_amount`, `balance`, `expires_at`, `payment_status`) VALUES
('LUM-GIFT-2026', 'Valued Guest', 5000.00, 5000.00, '2027-12-31', 'paid');

INSERT INTO `product_categories` (`name_en`, `name_hi`, `slug`) VALUES
('Hair Care', 'हेयर केयर', 'hair-care'),
('Skin Care', 'स्किन केयर', 'skin-care'),
('Elixirs & Serums', 'एलीक्सिर और सीरम', 'elixirs-serums');

INSERT INTO `products` (`category_id`, `name_en`, `name_hi`, `slug`, `sku`, `short_desc_en`, `short_desc_hi`, `description_en`, `description_hi`, `price`, `sale_price`, `stock`, `low_stock_threshold`, `is_featured`) VALUES
(1, 'Moroccan Argan & Rose Hair Elixir', 'मोरक्कन आर्गन और रोज़ हेयर एलीक्सिर', 'moroccan-argan-hair-elixir', 'LUM-HC-01', 'Weightless shine serum for frizz-free silkiness.', 'फ्रिज़-फ्री और चमकदार बालों के लिए हल्का सीरम।', '<p>Cold-pressed Moroccan argan oil infused with Damask rose to seal split ends and protect from heat up to 230°C.</p>', '<p>कोल्ड-प्रेस्ड मोरक्कन आर्गन ऑयल जो दोमुंहे बालों को ठीक करता है और हीट से बचाता है।</p>', 1450.00, 1199.00, 25, 5, 1),
(2, '24K Gold Peptide Radiance Cream', '24K गोल्ड पेप्टाइड रेडिएंस क्रीम', 'gold-peptide-radiance-cream', 'LUM-SC-02', 'Deeply hydrating anti-aging day & night moisturizer.', 'गहरी नमी और एंटी-एजिंग डे-नाइट मॉइस्चराइज़र।', '<p>Formulated with colloidal gold, hyaluronic acid, and bio-peptides for plump, luminous skin.</p>', '<p>हायल्यूरोनिक एसिड और पेप्टाइड्स के साथ चमकदार त्वचा के लिए।</p>', 2200.00, 1899.00, 18, 5, 1),
(1, 'Keratin Silk Repair Mask', 'केराटिन सिल्क रिपेयर मास्क', 'keratin-silk-repair-mask', 'LUM-HC-03', 'Intensive weekly protein treatment for colored hair.', 'रंगे हुए बालों के लिए गहन प्रोटीन ट्रीटमेंट।', '<p>Restores elasticity and softness to chemically treated or heat-damaged hair in 10 minutes.</p>', '<p>10 मिनट में बालों की कोमलता और मजबूती वापस लाता है।</p>', 1650.00, NULL, 4, 5, 1),
(3, 'Vitamin C + Niacinamide Glow Drops', 'विटामिन सी + नियासिनमाइड ग्लो ड्रॉप्स', 'vitamin-c-glow-drops', 'LUM-ES-04', 'Brightening daily serum for even-toned glass skin.', 'एक समान और चमकदार त्वचा के लिए डेली सीरम।', '<p>15% stabilized Ethyl Ascorbic Acid with 5% Niacinamide to fade dark spots and boost collagen.</p>', '<p>दाग-धब्बे कम करने और त्वचा में निखार लाने के लिए।</p>', 1850.00, 1599.00, 30, 5, 1);

INSERT INTO `product_images` (`product_id`, `image_path`, `alt_text`, `is_primary`, `sort_order`) VALUES
(1, 'https://images.unsplash.com/photo-1608248597279-f99d160bfcbc?auto=format&fit=crop&w=700&q=80', 'Moroccan Argan & Rose Hair Elixir bottle', 1, 1),
(1, 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?auto=format&fit=crop&w=700&q=80', 'Moroccan Argan Hair Elixir texture', 0, 2),
(2, 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?auto=format&fit=crop&w=700&q=80', '24K Gold Peptide Radiance Cream jar', 1, 1),
(3, 'https://images.unsplash.com/photo-1556228720-195a672e8a03?auto=format&fit=crop&w=700&q=80', 'Keratin Silk Repair Mask jar', 1, 1),
(4, 'https://images.unsplash.com/photo-1617897903246-719242758050?auto=format&fit=crop&w=700&q=80', 'Vitamin C + Niacinamide Glow Drops dropper', 1, 1);

INSERT INTO `gallery_items` (`media_type`, `category`, `title_en`, `title_hi`, `image_path`, `alt_text`, `before_image`, `before_alt`, `video_source`, `video_url`, `is_featured`) VALUES
('photo', 'before_after', 'Caramel Balayage Transformation', 'कैरामेल बालयाज ट्रांसफॉर्मेशन', 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=800&q=80', 'After Caramel Balayage hair color transformation', 'https://images.unsplash.com/photo-1519699047748-de8e457a634e?auto=format&fit=crop&w=800&q=80', 'Before hair coloring session', NULL, NULL, 1),
('photo', 'bridal', 'Royal Bridal Glam Look', 'रॉयल ब्राइडल लुक', 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=800&q=80', 'Royal Bridal Glam Makeup Look', NULL, NULL, NULL, NULL, 1),
('photo', 'hair', 'Silk Gloss Blowout', 'सिल्क ग्लॉस ब्लोआउट', 'https://images.unsplash.com/photo-1562322140-8baeececf3df?auto=format&fit=crop&w=800&q=80', 'Silk Gloss Blowout hair styling', NULL, NULL, NULL, NULL, 1),
('photo', 'nails', 'Rose Gold Chrome Nails', 'रोज़ गोल्ड क्रोम नेल्स', 'https://images.unsplash.com/photo-1604654894610-df63bc536371?auto=format&fit=crop&w=800&q=80', 'Rose Gold Chrome Manicure Nails', NULL, NULL, NULL, NULL, 1),
('video', 'tutorial', '5-Minute Glass Skin Prep Before Makeup', 'मेकअप से पहले 5-मिनट ग्लास स्किन प्रेप', 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?auto=format&fit=crop&w=800&q=80', 'Glass skin prep tutorial thumbnail', NULL, NULL, 'youtube', 'https://www.youtube.com/embed/dQw4w9WgXcQ', 1),
('video', 'reel', 'Bridal Hair & Floral Bun Reel', 'ब्राइडल हेयर और फ्लोरल बन रील', 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=800&q=80', 'Bridal hair reel thumbnail', NULL, NULL, 'youtube', 'https://www.youtube.com/embed/dQw4w9WgXcQ', 1);

INSERT INTO `testimonials` (`customer_name`, `service_name`, `rating`, `source`, `review_en`, `review_hi`, `avatar_alt`) VALUES
('Ishita Verma', 'Royal Couture Bridal Makeup', 5, 'google', 'Meera made me feel like royalty on my wedding day. My makeup stayed flawless for 14 hours through tears and dancing!', 'मेरी शादी के दिन मीरा ने मुझे रानी जैसा महसूस कराया। 14 घंटे तक मेरा मेकअप बिल्कुल फ्रेश रहा!', 'Ishita Verma'),
('Neha & Rohan', '24K Gold HydraFacial', 5, 'google', 'The South Ex flagship feels like a Parisian spa. The HydraFacial gave us instant wedding-ready glow.', 'साउथ एक्स सैलून किसी पेरिस स्पा जैसा लगता है। हाइड्राफेशियल से तुरंत निखार आ गया।', 'Neha & Rohan'),
('Priya Singhania', 'Signature Balayage & Gloss', 5, 'website', 'Rhea understood the exact warm caramel tone I wanted without damaging my curls. Worth every rupee.', 'रिया ने मेरे बालों को बिना नुकसान पहुंचाए बिल्कुल सही कैरामेल शेड दिया।', 'Priya Singhania');

INSERT INTO `blog_categories` (`name_en`, `name_hi`, `slug`) VALUES
('Hair Care', 'हेयर केयर', 'hair-care'),
('Skin Care', 'स्किन केयर', 'skin-care'),
('Bridal Diary', 'ब्राइडल डायरी', 'bridal-diary');

INSERT INTO `blog_posts` (`category_id`, `title_en`, `title_hi`, `slug`, `excerpt_en`, `excerpt_hi`, `content_en`, `content_hi`, `image`, `alt_text`, `published_at`) VALUES
(1, 'How to Make Your Balayage Last 6 Months Without Brassiness', 'अपने बालयाज को 6 महीने तक चमकदार कैसे रखें', 'make-balayage-last', 'Master colorist secrets on sulfate-free rituals, bond repair, and gloss toning.', 'सल्फेट-फ्री शैम्पू और बॉन्ड रिपेयर के साथ हेयर कलर को लंबे समय तक सुरक्षित रखने के टिप्स।', '<p>Investing in hand-painted balayage is only half the journey. Use lukewarm water, a weekly keratin mask, and UV heat protectant before styling to preserve cool or caramel tones.</p>', '<p>बालयाज कलर को लंबे समय तक खूबसूरत रखने के लिए गुनगुने पानी, केराटिन मास्क और हीट प्रोटेक्टेंट का उपयोग करें।</p>', 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=800&q=80', 'Balayage hair care maintenance tips', '2026-11-15'),
(2, 'The 30-Day Pre-Bridal Glass Skin Blueprint', '30-दिन का प्री-ब्राइडल ग्लास स्किन रूटीन', 'pre-bridal-glass-skin', 'A dermatologist-backed timeline of HydraFacials, barrier hydration, and lymphatic massage.', 'शादी से 30 दिन पहले हाइड्राफेशियल और स्किन हाइड्रेशन का सही प्लान।', '<p>Start 4 weeks prior with gentle enzyme exfoliation, schedule your 24K Gold HydraFacial 5 days before the wedding, and never experiment with new actives in the final week.</p>', '<p>शादी से 4 सप्ताह पहले हल्का एक्सफोलिएशन शुरू करें और शादी से 5 दिन पहले 24K गोल्ड हाइड्राफेशियल करवाएं।</p>', 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?auto=format&fit=crop&w=800&q=80', 'Pre-bridal glass skin facial routine', '2026-12-01');

INSERT INTO `faqs` (`category`, `question_en`, `question_hi`, `answer_en`, `answer_hi`, `sort_order`) VALUES
('Booking', 'How far in advance should I book my appointment?', 'मुझे अपॉइंटमेंट कितने दिन पहले बुक करना चाहिए?', 'We recommend booking 2–3 days ahead for regular services and 3–6 months ahead for bridal makeup.', 'नियमित सेवाओं के लिए 2-3 दिन पहले और ब्राइडल मेकअप के लिए 3-6 महीने पहले बुकिंग की सलाह दी जाती है।', 1),
('Booking', 'Can I reschedule or cancel my booking online?', 'क्या मैं अपनी बुकिंग ऑनलाइन रीशेड्यूल या रद्द कर सकती हूँ?', 'Yes, you can reschedule or cancel directly from your Customer Account up to 6 hours before your slot.', 'हाँ, आप अपने कस्टमर अकाउंट से स्लॉट से 6 घंटे पहले तक रीशेड्यूल या कैंसिल कर सकते हैं।', 2),
('Payments', 'Do you accept Razorpay, UPI, and Gift Cards?', 'क्या आप रेज़रपे, यूपीआई और गिफ्ट कार्ड स्वीकार करते हैं?', 'Yes! You can pay via UPI, Cards, NetBanking through Razorpay, redeem Gift Cards, or choose Pay at Salon.', 'हाँ! आप रेज़रपे द्वारा यूपीआई, कार्ड, नेटबैंकिंग, गिफ्ट कार्ड या सैलून पर भुगतान चुन सकते हैं।', 3);

INSERT INTO `quiz_questions` (`question_en`, `question_hi`, `sort_order`) VALUES
('What is your primary beauty goal right now?', 'अभी आपका मुख्य ब्यूटी लक्ष्य क्या है?', 1),
('How would you describe your hair or skin concern?', 'आप अपने बालों या त्वचा की समस्या को कैसे बताएंगे?', 2),
('Which experience sounds most appealing?', 'कौन सा अनुभव आपको सबसे अधिक पसंद है?', 3);

INSERT INTO `quiz_options` (`question_id`, `option_en`, `option_hi`, `profile_tag`) VALUES
(1, 'Deep skin glow & glass-like hydration', 'गहरी चमक और ग्लास-स्किन हाइड्रेशन', 'hydration'),
(1, 'Silky, frizz-free, luminous hair', 'रेशमी और फ्रिज़-फ्री चमकदार बाल', 'repair'),
(1, 'Wedding / big event red-carpet glam', 'शादी या खास इवेंट के लिए ग्लैमरस लुक', 'bridal_glow'),
(2, 'Dullness, dehydration & tired skin', 'रूखी और बेजान त्वचा', 'hydration'),
(2, 'Dryness, color damage or split ends', 'रूखे बाल या कलर डैमेज', 'repair'),
(2, 'Want long-wear luxury makeup & nails', 'लंबे समय तक टिकने वाला मेकअप और नेल्स', 'bridal_glow'),
(3, 'A soothing 75-min clinical facial & spa', 'रिलैक्सिंग फेशियल और स्पा', 'hydration'),
(3, 'A transformative cut, balayage & gloss', 'नया हेयरकट और बालयाज', 'repair'),
(3, 'Full couture bridal or party makeover', 'कम्प्लीट ब्राइडल या पार्टी मेकओवर', 'bridal_glow');

INSERT INTO `quiz_results` (`profile_tag`, `title_en`, `title_hi`, `description_en`, `description_hi`, `recommended_service_ids`, `recommended_product_ids`) VALUES
('hydration', 'The Luminous Hydration Ritual', 'ल्यूमिनस हाइड्रेशन रिचुअल', 'Your skin craves deep peptide moisture and gentle barrier renewal for an effortless lit-from-within glow.', 'आपकी त्वचा को गहरी नमी और ग्लो की आवश्यकता है।', '3,6', '2,4'),
('repair', 'The Silk & Bond Revival', 'सिल्क और बॉन्ड रिवाइवल', 'Restore elasticity, mirror shine, and dimensional color with our bond-building hair rituals.', 'हमारे बॉन्ड-रिपेयर हेयर ट्रीटमेंट से बालों में रेशमी चमक वापस लाएं।', '1,2', '1,3'),
('bridal_glow', 'The Couture Spotlight Edit', 'कॉउचर स्पॉटलाइट एडिट', 'You are ready for camera-proof luxury glam, precision nails, and head-turning radiance.', 'आप कैमरा-रेडी लक्ज़री ग्लैम और परफेक्ट नेल आर्ट के लिए तैयार हैं।', '4,5,7', '2,4');

INSERT INTO `popup_offers` (`title_en`, `title_hi`, `text_en`, `text_hi`, `image`, `alt_text`, `button_text_en`, `button_text_hi`, `button_link`, `start_date`, `end_date`, `show_once_per_session`, `is_active`) VALUES
('15% Off Your First Luxury Visit', 'आपकी पहली विज़िट पर 15% की छूट', 'Use code WELCOME15 at booking or shop checkout for 15% off services & elixirs.', 'बुकिंग या शॉपिंग चेकआउट पर कोड WELCOME15 का उपयोग करें और 15% की छूट पाएं।', 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=700&q=80', '15 percent off first luxury salon visit offer', 'Book Now', 'अभी बुक करें', 'book.php', '2026-01-01', '2027-12-31', 1, 1);

INSERT INTO `cms_pages` (`page_key`, `title_en`, `title_hi`, `content_en`, `content_hi`, `meta_title_en`, `meta_desc_en`) VALUES
('about_story', 'Our Story', 'हमारी कहानी', '<p>Founded in 2016, <strong>Lumière Luxe Salon &amp; Spa</strong> was born from a simple belief: beauty rituals should feel unhurried, restorative, and deeply personal.</p>', '<p>2016 में स्थापित <strong>ल्यूमियर लक्स सैलून एंड स्पा</strong> का उद्देश्य हर मेहमान को शांत, व्यक्तिगत और विश्व-स्तरीय ब्यूटी अनुभव प्रदान करना है।</p>', 'Our Story | Lumière Luxe Salon', 'Learn about the heritage and craft of Lumière Luxe Salon & Spa.'),
('about_owner', 'A Note From Our Founder', 'संस्थापक का संदेश', '<p>"Luxury is never loud—it lives in the quiet confidence you feel when you step out of our chair." — <em>Anika Singhania, Founder &amp; Creative Director</em></p>', '<p>"सच्ची सुंदरता वह आत्मविश्वास है जो आप हमारे सैलून से बाहर निकलते समय महसूस करते हैं।" — <em>अनिका सिंघानिया, संस्थापक</em></p>', 'Founder Message | Lumière Luxe Salon', 'A personal message from our founder Anika Singhania.'),
('about_mission', 'Mission & Vision', 'हमारा मिशन और विज़न', '<p><strong>Mission:</strong> To deliver clean, cruelty-free, and clinically proven hair, skin, and bridal artistry in serene sanctuaries.<br><strong>Vision:</strong> To be India’s most trusted luxury beauty destination for mindful self-care.</p>', '<p><strong>मिशन:</strong> सुरक्षित, क्रुएल्टी-फ्री और क्लिनिकल रूप से प्रमाणित ब्यूटी सेवाएं प्रदान करना।<br><strong>विज़न:</strong> भारत का सबसे विश्वसनीय लक्ज़री सैलून बनना।</p>', 'Mission & Vision | Lumière Luxe Salon', 'Our mission and vision for mindful luxury beauty.');
