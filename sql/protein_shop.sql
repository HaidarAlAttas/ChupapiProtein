-- ============================================================
-- Yed n Yib Protein Store – Database Schema
-- Updated: Added role column and admin user support
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- ----------------------------
-- Database
-- ----------------------------
CREATE DATABASE IF NOT EXISTS `protein_shop`;
USE `protein_shop`;

-- ----------------------------
-- Table: users
-- ----------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`       int(11)      NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role`     varchar(20)  NOT NULL DEFAULT 'user',   -- 'user' or 'admin'
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Default admin account  (password: admin123)
-- Generated with: password_hash('admin123', PASSWORD_DEFAULT)
INSERT IGNORE INTO `users` (username, password, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
-- Note: The hash above is for 'password'. Change it after setup!
-- To generate a new hash, run: php -r "echo password_hash('YourPassword', PASSWORD_DEFAULT);"

-- ----------------------------
-- Table: products
-- ----------------------------
CREATE TABLE IF NOT EXISTS `products` (
  `id`          int(11)       NOT NULL AUTO_INCREMENT,
  `name`        varchar(100)  NOT NULL,
  `brand`       varchar(100)  DEFAULT NULL,
  `price`       decimal(10,2) DEFAULT NULL,
  `image`       varchar(255)  DEFAULT NULL,
  `description` text          DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------
-- Table: orders
-- ----------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `id`         int(11)       NOT NULL AUTO_INCREMENT,
  `user_id`    int(11)       NOT NULL,
  `total`      decimal(10,2) DEFAULT NULL,
  `items`      longtext      DEFAULT NULL,
  `status`     varchar(50)   DEFAULT 'Paid',
  `order_date` timestamp     NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `orders_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------
-- Seed: Products
-- ----------------------------
INSERT INTO `products` (name, brand, price, image, description) VALUES
('BCAA',                   'Xtend',    45.00, 'images/BCAA.jpg',                    'Branched-chain amino acids for recovery and endurance.'),
('Creatine',               'Unknown',  35.00, 'images/Creatin.jpg',                 'Pure creatine for strength and performance.'),
('Fit Creatine',           'Fit',      39.90, 'images/Fit Creatine.jpg',            'Creatine supplement for muscle energy.'),
('Fit Gainer',             'Fit',      55.00, 'images/Fit Gainer.jpg',              'Mass gainer for weight and muscle gain.'),
('FitFirst Protein',       'FitFirst', 60.00, 'images/FitFirst protein.jpg',        'High protein supplement for muscle building.'),
('MMX Creatine',           'MMX',      42.00, 'images/MMX creatine.jpg',            'Creatine supplement for strength training.'),
('MMX Mass',               'MMX',      58.00, 'images/MMX mass.jpg',                'Mass gainer for bulking.'),
('MMX Whey Protein',       'MMX',      65.00, 'images/MMX.jpg',                     'Whey protein for muscle recovery.'),
('Pre Workout',            'Unknown',  49.90, 'images/PreWorkout.jpg',              'Energy booster before workouts.'),
('Pharma Gain',            'Pharma',   70.00, 'images/Steroid PharmaGain.jpg',      'Advanced mass gaining supplement.'),
('USN Chocolate Wafer Whey','USN',     68.00, 'images/USN chocolate wafer.jpg',     'Chocolate wafer flavored whey protein.'),
('USN Chocolate Whey',     'USN',      68.00, 'images/USN chocolate.jpg',           'Chocolate flavored whey protein.'),
('USN Mass Chocolate',     'USN',      75.00, 'images/USN mass chocolate.jpg',      'Mass gainer chocolate flavor.'),
('USN Mass Strawberry',    'USN',      75.00, 'images/USN mass strawberry.jpg',     'Mass gainer strawberry flavor.'),
('USN Mass Vanilla',       'USN',      75.00, 'images/USN mass vanilla.jpg',        'Mass gainer vanilla flavor.'),
('USN Strawberry Whey',    'USN',      68.00, 'images/USN strawberry.jpg',          'Strawberry flavored whey protein.'),
('USN Vanilla Whey',       'USN',      68.00, 'images/USN Vanilla.jpg',             'Vanilla flavored whey protein.');

-- ============================================================
-- Category module (Lab 3 & 4) – Syed Muhammad Haidar
-- Same as sql/add_categories.sql, included here for fresh installs
-- ============================================================

-- ----------------------------
-- Table: categories
-- ----------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id`          int(11)      NOT NULL AUTO_INCREMENT,
  `name`        varchar(100) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `created_at`  timestamp    NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `category_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------
-- Link products -> categories
-- (RESTRICT: a category that still has products cannot be deleted)
-- ----------------------------
ALTER TABLE `products`
  ADD COLUMN `category_id` int(11) DEFAULT NULL AFTER `id`,
  ADD KEY `category_id` (`category_id`),
  ADD CONSTRAINT `products_category_fk`
      FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
      ON DELETE RESTRICT ON UPDATE CASCADE;

-- ----------------------------
-- Seed: Categories
-- ----------------------------
INSERT IGNORE INTO `categories` (name, description) VALUES
('Protein Powders',        'Whey, plant and casein protein for daily protein intake and muscle recovery.'),
('Protein Bars & Snacks',  'Protein bars, cookies and ready-to-drink shakes for protein on the go.'),
('Pre-Workout',            'Pre-workout powders and energy drinks for focus before training.'),
('Mass Gainers',           'High-calorie gainers for weight gain and bulking.'),
('Recovery & Health',      'Creatine, BCAA and vitamins for recovery and general health.'),
('Accessories',            'Shaker bottles and containers for preparing supplements.');

-- ----------------------------
-- Assign the existing products to their categories
-- ----------------------------
UPDATE `products` SET `category_id` = (SELECT id FROM `categories` WHERE name = 'Protein Powders')
 WHERE name IN ('FitFirst Protein', 'MMX Whey Protein', 'USN Chocolate Wafer Whey',
                'USN Chocolate Whey', 'USN Strawberry Whey', 'USN Vanilla Whey');

UPDATE `products` SET `category_id` = (SELECT id FROM `categories` WHERE name = 'Pre-Workout')
 WHERE name IN ('Pre Workout');

UPDATE `products` SET `category_id` = (SELECT id FROM `categories` WHERE name = 'Mass Gainers')
 WHERE name IN ('Fit Gainer', 'MMX Mass', 'Pharma Gain',
                'USN Mass Chocolate', 'USN Mass Strawberry', 'USN Mass Vanilla');

UPDATE `products` SET `category_id` = (SELECT id FROM `categories` WHERE name = 'Recovery & Health')
 WHERE name IN ('BCAA', 'Creatine', 'Fit Creatine', 'MMX Creatine');

COMMIT;
