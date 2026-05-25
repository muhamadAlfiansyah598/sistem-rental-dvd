-- Rental DVD database schema and demo data
-- USAGE:
-- 1) CLI import (recommended):
--    mysql -u root -p < c:\xampp\htdocs\sistem_rental_dvd\users.sql
-- 2) phpMyAdmin: Use "Import" and upload this file (the file disables foreign key checks during import).
-- NOTES:
-- - This file will DROP existing tables and temporarily disable foreign key checks to allow clean re-imports.
-- - For secure demo users, prefer running: php scripts/seed_users.php (it will create users with PHP password_hash()).
-- - Demo users added in this file use pre-hashed passwords (bcrypt).

-- Create database and switch to it
CREATE DATABASE IF NOT EXISTS `rental_dvd` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `rental_dvd`;

-- Safe import helpers: disable foreign key checks and drop existing tables for clean re-import
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS;
SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `rentals`;
DROP TABLE IF EXISTS `dvds`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

-- After this file finishes, foreign key checks are restored at the end.

-- Users table (used by login/register)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `role` ENUM('admin','karyawan','user') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`),
  UNIQUE KEY `uniq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categories
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DVDs
CREATE TABLE IF NOT EXISTS `dvds` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `director` VARCHAR(100) DEFAULT NULL,
  `release_year` YEAR DEFAULT NULL,
  `duration` INT DEFAULT NULL,
  `synopsis` TEXT DEFAULT NULL,
  `category_id` INT DEFAULT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `available_quantity` INT NOT NULL DEFAULT 1,
  `rental_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `cover_image` VARCHAR(255) DEFAULT 'default.jpg',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category_id`),
  CONSTRAINT `fk_dvds_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rentals
CREATE TABLE IF NOT EXISTS `rentals` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `dvd_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `employee_id` INT DEFAULT NULL,
  `rental_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `return_date` DATE DEFAULT NULL,
  `status` ENUM('dipinjam','dikembalikan','terlambat') NOT NULL DEFAULT 'dipinjam',
  `late_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_dvd` (`dvd_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_employee` (`employee_id`),
  CONSTRAINT `fk_rentals_dvd` FOREIGN KEY (`dvd_id`) REFERENCES `dvds`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rentals_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rentals_employee` FOREIGN KEY (`employee_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `rental_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('cash','transfer','debit') NOT NULL DEFAULT 'cash',
  `payment_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('pending','paid') NOT NULL DEFAULT 'pending',
  `notes` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rental` (`rental_id`),
  CONSTRAINT `fk_payments_rental` FOREIGN KEY (`rental_id`) REFERENCES `rentals`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default data for categories and DVDs (demo)
INSERT INTO `categories` (`name`, `description`) VALUES
('Action', 'Film aksi penuh dengan pertarungan dan petualangan'),
('Comedy', 'Film komedi untuk menghibur'),
('Drama', 'Film drama dengan cerita yang mendalam'),
('Horror', 'Film horor yang menegangkan'),
('Romance', 'Film romantis tentang cinta'),
('Sci-Fi', 'Film fiksi ilmiah'),
('Animation', 'Film animasi untuk segala usia');

INSERT INTO `dvds` (`title`, `director`, `release_year`, `duration`, `category_id`, `quantity`, `available_quantity`, `rental_price`) VALUES
('The Matrix', 'Lana Wachowski', 1999, 136, 6, 5, 5, 10000.00),
('Avengers: Endgame', 'Russo Brothers', 2019, 181, 1, 8, 8, 15000.00),
('Parasite', 'Bong Joon Ho', 2019, 132, 3, 6, 6, 12000.00),
('IT Chapter Two', 'Andy Muschietti', 2019, 169, 4, 4, 4, 11000.00);

-- DEMO USERS: safe demo accounts
-- You can (and should) use the PHP seed script to create demo users with secure hashed passwords:
-- php scripts/seed_users.php
-- For convenience, the following INSERTs include pre-hashed passwords generated by PHP's password_hash().
-- Run this SQL after creating the database; duplicates will be ignored.
INSERT IGNORE INTO `users` (`username`,`password`,`email`,`full_name`,`role`) VALUES
('admin', '$2y$10$mEOFgRYly78x5Vf9KWhXwuzl2zMOPVR86LxuK7ROSSNDjAYNuroy.', 'admin@example.local', 'Administrator', 'admin'),
('karyawan1', '$2y$10$mj1RKF0CDV9yWGvtMaWON.EZH75uBLFl50BAYyuKWrARcP8lxpcje', 'karyawan1@example.local', 'Karyawan Satu', 'karyawan'),
('user1', '$2y$10$kXUKAThSnfavtPbg78RGLOu1SH4mKelr0hE47xpToMMsrqdziXs/y', 'user1@example.local', 'User Satu', 'user');

-- Notes:
-- - To (re)create or update demo users securely prefer: php scripts/seed_users.php
-- - If you import this SQL file directly, the INSERT IGNORE will skip existing users to avoid duplicate-key errors.

-- Restore foreign key checks
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;