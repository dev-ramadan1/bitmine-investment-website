-- BitMine Spin-to-Win Migration
-- Run this against your `bitmine` database

USE `bitmine`;

CREATE TABLE IF NOT EXISTS `user_spins` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `spin_number` INT NOT NULL COMMENT 'Cumulative spin count for this user (1-indexed)',
  `prize_label` VARCHAR(50) NOT NULL COMMENT 'e.g. $0.50, Try Again',
  `prize_amount` DECIMAL(10,4) DEFAULT 0.0000,
  `spun_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_spin_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
