-- ============================================================
-- MyFinance — Full Database Schema
-- Import in phpMyAdmin: Database > Import > choose this file
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

-- --------------------------------------------------------
-- Table: users (single admin, no management needed)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(50)  NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin user
-- Password: admin123
-- Hash generated with: php -r "echo password_hash('admin123', PASSWORD_DEFAULT);"
-- NOTE: Authentication is handled via config.php constants; this row is for reference.
INSERT INTO `users` (`username`, `password`) VALUES
('admin', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm');

-- --------------------------------------------------------
-- Table: expenses
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `expenses` (
  `id`          INT(11)     NOT NULL AUTO_INCREMENT,
  `category`    ENUM('rent','electricity','water','internet','gas','food','medical_insurance','extra') NOT NULL,
  `description` VARCHAR(255)         DEFAULT NULL,
  `amount`      DECIMAL(10,2)        NOT NULL,
  `currency`    VARCHAR(10)  NOT NULL DEFAULT 'Bs',
  `month`       TINYINT(4)   NOT NULL COMMENT '1-12',
  `year`        SMALLINT(6)  NOT NULL,
  `paid_at`     DATE                 DEFAULT NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_month_year` (`month`, `year`),
  KEY `idx_category`   (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: loans
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `loans` (
  `id`             INT(11)      NOT NULL AUTO_INCREMENT,
  `borrower_name`  VARCHAR(255) NOT NULL,
  `total_amount`   DECIMAL(10,2) NOT NULL,
  `currency`       ENUM('USD','Bs') NOT NULL DEFAULT 'USD',
  `start_date`     DATE         NOT NULL,
  `notes`          TEXT                  DEFAULT NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: loan_payments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `loan_payments` (
  `id`           INT(11)       NOT NULL AUTO_INCREMENT,
  `loan_id`      INT(11)       NOT NULL,
  `amount`       DECIMAL(10,2) NOT NULL,
  `payment_date` DATE          NOT NULL,
  `notes`        TEXT                   DEFAULT NULL,
  `created_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_loan_id` (`loan_id`),
  CONSTRAINT `fk_loan_payments_loan`
    FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: investments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `investments` (
  `id`              INT(11)       NOT NULL AUTO_INCREMENT,
  `name`            ENUM('stocks','delfi_stellar') NOT NULL,
  `type`            ENUM('entry','valuation')      NOT NULL,
  -- entry     = raw capital you put in
  -- valuation = total current portfolio value (capital + gains)
  `amount`          DECIMAL(10,2) NOT NULL,
  `investment_date` DATE          NOT NULL,
  `notes`           TEXT                  DEFAULT NULL,
  `created_at`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_name` (`name`),
  KEY `idx_date` (`investment_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET foreign_key_checks = 1;

-- --------------------------------------------------------
-- Migration: run this if you already imported an older version
-- --------------------------------------------------------
-- ALTER TABLE `investments`
--   MODIFY `type` ENUM('entry','valuation') NOT NULL
--   COMMENT 'entry=capital put in, valuation=total current value';
