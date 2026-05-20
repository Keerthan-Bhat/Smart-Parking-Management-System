-- Smart Parking Management System Schema & Seed Data

CREATE DATABASE IF NOT EXISTS `smart_parking`;
USE `smart_parking`;

-- 1. Users Table
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `vehicles`;
DROP TABLE IF EXISTS `slots`;
DROP TABLE IF EXISTS `rates`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `user_id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'operator') NOT NULL DEFAULT 'operator',
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Rates Table
CREATE TABLE `rates` (
  `rate_id` INT AUTO_INCREMENT PRIMARY KEY,
  `vehicle_type` VARCHAR(50) NOT NULL UNIQUE,
  `per_hour_fee` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Slots Table
CREATE TABLE `slots` (
  `slot_id` INT AUTO_INCREMENT PRIMARY KEY,
  `slot_number` VARCHAR(20) NOT NULL UNIQUE,
  `floor` VARCHAR(20) NOT NULL,
  `zone` VARCHAR(20) NOT NULL,
  `status` ENUM('free', 'occupied', 'reserved') NOT NULL DEFAULT 'free',
  `vehicle_type` VARCHAR(50) NOT NULL DEFAULT 'car',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Vehicles Table
CREATE TABLE `vehicles` (
  `vehicle_id` INT AUTO_INCREMENT PRIMARY KEY,
  `plate_number` VARCHAR(20) NOT NULL UNIQUE,
  `type` VARCHAR(50) NOT NULL DEFAULT 'car',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Bookings Table (Stores walk-ins, active stays, reservations, and history)
CREATE TABLE `bookings` (
  `booking_id` INT AUTO_INCREMENT PRIMARY KEY,
  `slot_id` INT NOT NULL,
  `vehicle_id` INT NOT NULL,
  `booking_type` ENUM('walk_in', 'reservation') NOT NULL DEFAULT 'walk_in',
  `reservation_from` DATETIME NULL,
  `reservation_to` DATETIME NULL,
  `entry_time` DATETIME NULL,
  `exit_time` DATETIME NULL,
  `status` ENUM('reserved', 'parked', 'completed', 'cancelled') NOT NULL DEFAULT 'reserved',
  `fee` DECIMAL(10, 2) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`slot_id`) REFERENCES `slots` (`slot_id`) ON DELETE CASCADE,
  FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE,
  INDEX `idx_status` (`status`),
  INDEX `idx_entry_time` (`entry_time`),
  INDEX `idx_exit_time` (`exit_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==========================================
-- SEED DATA
-- ==========================================

-- Default Users (Password hashes generated via password_hash() in PHP)
-- admin / admin123
-- operator / operator123
INSERT INTO `users` (`username`, `name`, `role`, `password_hash`) VALUES
('admin', 'System Administrator', 'admin', '$2y$10$IwTsqj3z.fMEqR3ZuBVawut9oD1giGQSMYXypQNieg1zkLK2thtFu'),
('operator', 'Jane Operator', 'operator', '$2y$10$FwlJwSJVOUJVRnVu0p8aVe75Sr51k7d.cYTCaoLvvoH5i.r8wZ5aK');

-- Default Hourly Rates
INSERT INTO `rates` (`vehicle_type`, `per_hour_fee`) VALUES
('car', 2.00),
('bike', 1.00),
('truck', 5.00);

-- Generate Parking Slots
-- Floor 1, Zone A (Cars & Trucks)
INSERT INTO `slots` (`slot_number`, `floor`, `zone`, `status`, `vehicle_type`) VALUES
('A-101', 'Floor 1', 'Zone A', 'free', 'car'),
('A-102', 'Floor 1', 'Zone A', 'free', 'car'),
('A-103', 'Floor 1', 'Zone A', 'free', 'car'),
('A-104', 'Floor 1', 'Zone A', 'free', 'car'),
('A-105', 'Floor 1', 'Zone A', 'free', 'car'),
('A-106', 'Floor 1', 'Zone A', 'free', 'car'),
('A-107', 'Floor 1', 'Zone A', 'free', 'car'),
('A-108', 'Floor 1', 'Zone A', 'free', 'car'),
('A-109', 'Floor 1', 'Zone A', 'free', 'truck'),
('A-110', 'Floor 1', 'Zone A', 'free', 'truck');

-- Floor 1, Zone B (Bikes)
INSERT INTO `slots` (`slot_number`, `floor`, `zone`, `status`, `vehicle_type`) VALUES
('B-101', 'Floor 1', 'Zone B', 'free', 'bike'),
('B-102', 'Floor 1', 'Zone B', 'free', 'bike'),
('B-103', 'Floor 1', 'Zone B', 'free', 'bike'),
('B-104', 'Floor 1', 'Zone B', 'free', 'bike'),
('B-105', 'Floor 1', 'Zone B', 'free', 'bike'),
('B-106', 'Floor 1', 'Zone B', 'free', 'bike'),
('B-107', 'Floor 1', 'Zone B', 'free', 'bike'),
('B-108', 'Floor 1', 'Zone B', 'free', 'bike'),
('B-109', 'Floor 1', 'Zone B', 'free', 'bike'),
('B-110', 'Floor 1', 'Zone B', 'free', 'bike');

-- Floor 2, Zone C (Cars)
INSERT INTO `slots` (`slot_number`, `floor`, `zone`, `status`, `vehicle_type`) VALUES
('C-201', 'Floor 2', 'Zone C', 'free', 'car'),
('C-202', 'Floor 2', 'Zone C', 'free', 'car'),
('C-203', 'Floor 2', 'Zone C', 'free', 'car'),
('C-204', 'Floor 2', 'Zone C', 'free', 'car'),
('C-205', 'Floor 2', 'Zone C', 'free', 'car'),
('C-206', 'Floor 2', 'Zone C', 'free', 'car'),
('C-207', 'Floor 2', 'Zone C', 'free', 'car'),
('C-208', 'Floor 2', 'Zone C', 'free', 'car'),
('C-209', 'Floor 2', 'Zone C', 'free', 'car'),
('C-210', 'Floor 2', 'Zone C', 'free', 'car');


-- Seed Vehicles
INSERT INTO `vehicles` (`vehicle_id`, `plate_number`, `type`) VALUES
(1, 'TX-9988-C', 'car'),
(2, 'BK-4422-M', 'bike'),
(3, 'TR-5500-T', 'truck'),
(4, 'CA-1029-A', 'car'),
(5, 'CA-2038-B', 'car'),
(6, 'BK-1102-Y', 'bike'),
(7, 'NY-8839-X', 'car'),
(8, 'LA-4482-D', 'car'),
(9, 'TX-1092-F', 'car'),
(10, 'FL-3094-H', 'car'),
(11, 'WA-5582-K', 'car');


-- Seed Bookings (Historical data for revenue charts & reports over the past 3 days)
-- We will simulate historical entries and exits with calculated fees
INSERT INTO `bookings` (`slot_id`, `vehicle_id`, `booking_type`, `entry_time`, `exit_time`, `status`, `fee`) VALUES
-- 3 Days Ago (May 18, 2026)
(1, 1, 'walk_in', '2026-05-18 08:30:00', '2026-05-18 12:45:00', 'completed', 10.00), -- 5 hours * $2 = $10.00
(11, 2, 'walk_in', '2026-05-18 09:15:00', '2026-05-18 11:30:00', 'completed', 3.00),  -- 3 hours * $1 = $3.00
(9, 3, 'reservation', '2026-05-18 10:00:00', '2026-05-18 16:30:00', 'completed', 35.00), -- 7 hours * $5 = $35.00
(2, 4, 'walk_in', '2026-05-18 14:00:00', '2026-05-18 19:30:00', 'completed', 12.00), -- 6 hours * $2 = $12.00
(12, 6, 'walk_in', '2026-05-18 17:00:00', '2026-05-18 18:30:00', 'completed', 2.00),  -- 2 hours * $1 = $2.00

-- 2 Days Ago (May 19, 2026)
(1, 5, 'walk_in', '2026-05-19 08:00:00', '2026-05-19 17:00:00', 'completed', 18.00), -- 9 hours * $2 = $18.00
(21, 7, 'reservation', '2026-05-19 09:30:00', '2026-05-19 11:30:00', 'completed', 4.00), -- 2 hours * $2 = $4.00
(10, 3, 'walk_in', '2026-05-19 11:00:00', '2026-05-19 14:00:00', 'completed', 15.00), -- 3 hours * $5 = $15.00
(2, 8, 'walk_in', '2026-05-19 13:00:00', '2026-05-19 15:45:00', 'completed', 6.00),  -- 3 hours * $2 = $6.00
(13, 6, 'walk_in', '2026-05-19 18:00:00', '2026-05-19 21:00:00', 'completed', 3.00),  -- 3 hours * $1 = $3.00

-- Yesterday (May 20, 2026)
(3, 9, 'walk_in', '2026-05-20 07:15:00', '2026-05-20 18:15:00', 'completed', 22.00), -- 11 hours * $2 = $22.00
(11, 2, 'walk_in', '2026-05-20 08:00:00', '2026-05-20 10:00:00', 'completed', 2.00),  -- 2 hours * $1 = $2.00
(4, 10, 'reservation', '2026-05-20 12:00:00', '2026-05-20 16:30:00', 'completed', 10.00), -- 5 hours * $2 = $10.00
(9, 3, 'walk_in', '2026-05-20 13:30:00', '2026-05-20 19:30:00', 'completed', 30.00), -- 6 hours * $5 = $30.00
(22, 11, 'walk_in', '2026-05-20 15:00:00', '2026-05-20 17:30:00', 'completed', 6.00); -- 3 hours * $2 = $6.00


-- Seed Current Active Stays (Updates Slot Statuses to 'occupied' or 'reserved')
-- We will insert active bookings and then update the slots status in schema
-- Active Parked: Slot 1 (A-101) vehicle TX-9988-C, Slot 11 (B-101) vehicle BK-4422-M
-- Active Reserved: Slot 21 (C-201) vehicle CA-1029-A
INSERT INTO `bookings` (`slot_id`, `vehicle_id`, `booking_type`, `reservation_from`, `reservation_to`, `entry_time`, `exit_time`, `status`, `fee`) VALUES
(1, 1, 'walk_in', NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL, 'parked', NULL),
(11, 2, 'walk_in', NULL, NULL, DATE_SUB(NOW(), INTERVAL 45 MINUTE), NULL, 'parked', NULL),
(21, 4, 'reservation', DATE_ADD(NOW(), INTERVAL 30 MINUTE), DATE_ADD(NOW(), INTERVAL 150 MINUTE), NULL, NULL, 'reserved', NULL);

-- Update status in slots table corresponding to the active sessions
UPDATE `slots` SET `status` = 'occupied' WHERE `slot_id` IN (1, 11);
UPDATE `slots` SET `status` = 'reserved' WHERE `slot_id` = 21;
