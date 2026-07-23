-- BitMine Database Schema
-- Created: 2026

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `bitmine` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bitmine`;

-- --------------------------------------------------------
-- Table: admins
-- --------------------------------------------------------
CREATE TABLE `admins` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(200) NOT NULL,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('superadmin','admin') DEFAULT 'admin',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default superadmin (password: Admin@123)
INSERT INTO `admins` (`full_name`, `username`, `password`, `role`) VALUES
('Super Admin', 'admin', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin');

-- --------------------------------------------------------
-- Table: moderators
-- --------------------------------------------------------
CREATE TABLE `moderators` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(200) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `referral_code` VARCHAR(10) NOT NULL,
  `whatsapp` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone` (`phone`),
  UNIQUE KEY `referral_code` (`referral_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` VARCHAR(20) NOT NULL,
  `moderator_id` INT DEFAULT NULL,
  `referred_by` INT DEFAULT NULL,
  `full_name` VARCHAR(200) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `vip_level` INT DEFAULT 0,
  `balance` DECIMAL(15,2) DEFAULT 0.00,
  `referral_earnings` DECIMAL(15,2) DEFAULT 0.00,
  `total_earnings` DECIMAL(15,2) DEFAULT 0.00,
  `momo_number` VARCHAR(20) DEFAULT NULL,
  `momo_name` VARCHAR(200) DEFAULT NULL,
  `momo_network` ENUM('MTN','TELECEL','AIRTELTIGO') DEFAULT NULL,
  `usdt_address` VARCHAR(255) DEFAULT NULL,
  `withdrawal_pin` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active','suspended','banned') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `phone` (`phone`),
  KEY `moderator_id` (`moderator_id`),
  KEY `referred_by` (`referred_by`),
  CONSTRAINT `fk_user_moderator` FOREIGN KEY (`moderator_id`) REFERENCES `moderators` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_user_referred` FOREIGN KEY (`referred_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: miner_plans
-- --------------------------------------------------------
CREATE TABLE `miner_plans` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(200) NOT NULL,
  `vip_badge` INT DEFAULT 0,
  `daily_profit_usd` DECIMAL(10,2) NOT NULL,
  `duration_days` INT NOT NULL,
  `cost_usd` DECIMAL(10,2) NOT NULL,
  `total_profit_usd` DECIMAL(10,2) NOT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default VIP 0 miner
INSERT INTO `miner_plans` (`name`, `vip_badge`, `daily_profit_usd`, `duration_days`, `cost_usd`, `total_profit_usd`, `status`, `sort_order`) VALUES
('Starter Miner', 0, 0.50, 3, 0.00, 1.50, 'active', 0);

-- --------------------------------------------------------
-- Table: user_miners
-- --------------------------------------------------------
CREATE TABLE `user_miners` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `plan_id` INT NOT NULL,
  `activated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `last_earning_at` TIMESTAMP NULL DEFAULT NULL,
  `next_earning_at` TIMESTAMP NULL DEFAULT NULL,
  `days_completed` INT DEFAULT 0,
  `status` ENUM('active','completed','expired') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `plan_id` (`plan_id`),
  CONSTRAINT `fk_um_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_um_plan` FOREIGN KEY (`plan_id`) REFERENCES `miner_plans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: transactions
-- --------------------------------------------------------
CREATE TABLE `transactions` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `type` ENUM('deposit','withdrawal','mining_profit','referral_bonus','referral_earning') NOT NULL,
  `amount_ghs` DECIMAL(15,2) DEFAULT 0.00,
  `amount_usd` DECIMAL(15,2) DEFAULT 0.00,
  `currency` ENUM('GHS','USDT') DEFAULT 'GHS',
  `status` ENUM('pending','completed','rejected','failed') DEFAULT 'pending',
  `method` ENUM('usdt','momo') DEFAULT NULL,
  `txid` VARCHAR(255) DEFAULT NULL,
  `screenshot` VARCHAR(255) DEFAULT NULL,
  `momo_number` VARCHAR(20) DEFAULT NULL,
  `network` VARCHAR(50) DEFAULT NULL,
  `note` TEXT DEFAULT NULL,
  `processed_by_type` ENUM('admin','moderator') DEFAULT NULL,
  `processed_by` INT DEFAULT NULL,
  `processed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_tx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: referral_earnings
-- --------------------------------------------------------
CREATE TABLE `referral_earnings` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `referrer_id` INT NOT NULL,
  `referred_user_id` INT NOT NULL,
  `user_miner_id` INT DEFAULT NULL,
  `type` ENUM('activation_bonus','daily_l1','daily_l2') NOT NULL,
  `amount_ghs` DECIMAL(10,2) DEFAULT 0.00,
  `amount_usd` DECIMAL(10,2) DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `referrer_id` (`referrer_id`),
  KEY `referred_user_id` (`referred_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: settings
-- --------------------------------------------------------
CREATE TABLE `settings` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('usdt_wallet_address', ''),
('usdt_network', 'TRC20'),
('momo_number', ''),
('momo_name', ''),
('momo_provider', 'MTN Mobile Money'),
('usd_to_ghs_rate', '15.00'),
('withdrawal_fee_percent', '5'),
('min_deposit_usdt', '10'),
('min_withdrawal_ghs', '100'),
('max_withdrawal_ghs', '10000'),
('site_name', 'BitMine'),
('site_url', 'http://localhost/bitmine'),
('announcement', ''),
('maintenance_mode', '0');

-- --------------------------------------------------------
-- Table: support_tickets
-- --------------------------------------------------------
CREATE TABLE `support_tickets` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `ticket_id` VARCHAR(20) NOT NULL,
  `user_id` INT NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('open','in_progress','closed') DEFAULT 'open',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ticket_id` (`ticket_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_ticket_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: ticket_replies
-- --------------------------------------------------------
CREATE TABLE `ticket_replies` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `ticket_id` INT NOT NULL,
  `sender_type` ENUM('user','admin','moderator') NOT NULL,
  `sender_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  CONSTRAINT `fk_reply_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: login_history
-- --------------------------------------------------------
CREATE TABLE `login_history` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_type` ENUM('user','admin','moderator') NOT NULL,
  `user_id` INT NOT NULL,
  `ip_address` VARCHAR(50) DEFAULT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `status` ENUM('success','failed') DEFAULT 'success',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: announcements
-- --------------------------------------------------------
CREATE TABLE `announcements` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `content` TEXT NOT NULL,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

COMMIT;
