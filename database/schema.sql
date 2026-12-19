-- ============================================================
-- Rachaita E-Commerce — Database Schema
-- Version: 1.0
-- Engine: MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ──────────────────────────────────────────────────────────────
-- 1. Admin Users (with brute-force protection fields)
-- ──────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `admin_users`;
CREATE TABLE `admin_users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) DEFAULT NULL,
    `login_attempts` TINYINT UNSIGNED DEFAULT 0,
    `locked_until` DATETIME DEFAULT NULL,
    `last_login` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_username` (`username`),
    UNIQUE KEY `uk_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- 2. Categories (hierarchical with parent_id)
-- ──────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `image` VARCHAR(255) DEFAULT NULL,
    `parent_id` INT UNSIGNED DEFAULT NULL,
    `sort_order` INT UNSIGNED DEFAULT 0,
    `is_active` TINYINT(1) UNSIGNED DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_slug` (`slug`),
    KEY `idx_parent` (`parent_id`),
    KEY `idx_active_sort` (`is_active`, `sort_order`),
    CONSTRAINT `fk_category_parent` FOREIGN KEY (`parent_id`)
        REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- 3. Products (indexed for performance + full-text search)
-- ──────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(191) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `short_description` VARCHAR(500) DEFAULT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `sale_price` DECIMAL(10,2) DEFAULT NULL,
    `category_id` INT UNSIGNED DEFAULT NULL,
    `sku` VARCHAR(50) DEFAULT NULL,
    `stock_quantity` INT UNSIGNED DEFAULT 0,
    `sizes` VARCHAR(255) DEFAULT NULL,
    `colors` VARCHAR(255) DEFAULT NULL,
    `fabric` VARCHAR(100) DEFAULT NULL,
    `occasion` VARCHAR(100) DEFAULT NULL,
    `care_instructions` TEXT DEFAULT NULL,
    `is_featured` TINYINT(1) UNSIGNED DEFAULT 0,
    `is_new` TINYINT(1) UNSIGNED DEFAULT 0,
    `is_active` TINYINT(1) UNSIGNED DEFAULT 1,
    `views` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT NULL,
    UNIQUE KEY `uk_slug` (`slug`),
    UNIQUE KEY `uk_sku` (`sku`),
    KEY `idx_category_active` (`category_id`, `is_active`),
    KEY `idx_featured` (`is_featured`, `is_active`),
    KEY `idx_new` (`is_new`, `is_active`),
    KEY `idx_price` (`price`),
    KEY `idx_created` (`created_at`),
    CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`)
        REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- 4. Product Images
-- ──────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `product_images`;
CREATE TABLE `product_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `alt_text` VARCHAR(255) DEFAULT NULL,
    `sort_order` TINYINT UNSIGNED DEFAULT 0,
    `is_primary` TINYINT(1) UNSIGNED DEFAULT 0,
    KEY `idx_product_sort` (`product_id`, `sort_order`),
    CONSTRAINT `fk_image_product` FOREIGN KEY (`product_id`)
        REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- 5. Contact Messages
-- ──────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `contact_messages`;
CREATE TABLE `contact_messages` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) UNSIGNED DEFAULT 0,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_read_date` (`is_read`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────
-- 6. Site Settings (key-value store)
-- ──────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `site_settings`;
CREATE TABLE `site_settings` (
    `setting_key` VARCHAR(50) NOT NULL,
    `setting_value` TEXT DEFAULT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Default admin (password MUST be changed on first setup)
-- Default password: generate a bcrypt hash with password_hash() and replace REPLACE_WITH_BCRYPT_HASH below
INSERT INTO `admin_users` (`username`, `email`, `password_hash`, `full_name`) VALUES
('admin', 'admin@rachaita.com', 'REPLACE_WITH_BCRYPT_HASH', 'Rachaita Admin');

-- Top-level categories (Men, Women, Kids)
INSERT INTO `categories` (`name`, `slug`, `description`, `parent_id`, `sort_order`) VALUES
('Men',   'men',   'Premium clothing for men',       NULL, 1),
('Women', 'women', 'Elegant styles for women',       NULL, 2),
('Kids',  'kids',  'Adorable outfits for children',  NULL, 3);

-- Sub-categories for Men (parent_id = 1)
INSERT INTO `categories` (`name`, `slug`, `description`, `parent_id`, `sort_order`) VALUES
('Shirts',      'shirts',       'Formal & casual shirts',     1, 1),
('T-Shirts',    't-shirts',     'Trendy t-shirts',            1, 2),
('Trousers',    'trousers',     'Formal & casual trousers',   1, 3),
('Ethnic Wear', 'mens-ethnic',  'Kurtas, sherwanis & more',   1, 4),
('Jackets',     'jackets',      'Blazers, bombers & jackets', 1, 5);

-- Sub-categories for Women (parent_id = 2)
INSERT INTO `categories` (`name`, `slug`, `description`, `parent_id`, `sort_order`) VALUES
('Sarees',       'sarees',       'Traditional & designer sarees',  2, 1),
('Kurtis',       'kurtis',       'Casual & festive kurtis',        2, 2),
('Lehengas',     'lehengas',     'Bridal & party lehengas',        2, 3),
('Salwar Suits', 'salwar-suits', 'Elegant salwar suit sets',       2, 4),
('Tops',         'tops',         'Western & indo-western tops',    2, 5),
('Dresses',      'dresses',      'Casual & party dresses',         2, 6);

-- Sub-categories for Kids (parent_id = 3)
INSERT INTO `categories` (`name`, `slug`, `description`, `parent_id`, `sort_order`) VALUES
('Boys',    'boys',    'Clothing for boys',    3, 1),
('Girls',   'girls',   'Clothing for girls',   3, 2),
('Infants', 'infants', 'Clothing for infants', 3, 3);

-- Site settings
INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('whatsapp_number',  '91XXXXXXXXXX'),
('site_name',        'Rachaita'),
('site_tagline',     'Style for Every Generation'),
('shipping_info',    'Free delivery across India on all orders'),
('contact_email',    'hello@rachaita.com'),
('contact_phone',    '+91 XXXXX XXXXX'),
('instagram_url',    'https://instagram.com/rachaita'),
('address',          'Your business address here'),
('currency_symbol',  '₹'),
('currency_code',    'INR');
