-- ============================================================
-- ChupapiProtein – Category module (Lab 3 & 4)
-- Author : Syed Muhammad Haidar
-- Purpose: Adds the `categories` table, links every product to
--          one category and seeds the six store categories.
--
-- Run this ONCE on a database that was created from an older
-- protein_shop.sql (phpMyAdmin > protein_shop > Import, or
--   mysql -u root protein_shop < sql/add_categories.sql ).
-- A fresh install from protein_shop.sql already includes it.
-- ============================================================

USE `protein_shop`;

START TRANSACTION;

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
