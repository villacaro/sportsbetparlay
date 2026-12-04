-- ============================================================================
-- Sportsbet Parlay (sportbetparley.com) — Esquema de Base de Datos (MySQL 8.0+)
-- Tablas financieras y de tickets de lotería (Fase 1B y compatibilidad Fase 2)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `sportsbet_parlay`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sportsbet_parlay`;

-- 1. Billetera Única (Loterías Fase 1 + Casino Online Fase 2)
CREATE TABLE IF NOT EXISTS `wp_sbp_wallets` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT(20) UNSIGNED NOT NULL,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'USD',
  `balance_available` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `balance_locked` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Libro Contable / Ledger de Transacciones
CREATE TABLE IF NOT EXISTS `wp_sbp_transactions` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT(20) UNSIGNED NOT NULL,
  `type` VARCHAR(30) NOT NULL COMMENT 'deposit, withdrawal, lottery_bet, lottery_win, casino_bet, casino_win, adjustment',
  `amount` DECIMAL(14,2) NOT NULL,
  `balance_after` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `reference_id` VARCHAR(120) DEFAULT '',
  `notes` TEXT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'completed' COMMENT 'pending, completed, rejected',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_created` (`user_id`, `created_at`),
  KEY `status_type` (`status`, `type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Boletos / Tickets de Lotería
CREATE TABLE IF NOT EXISTS `wp_sbp_lottery_tickets` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_code` VARCHAR(40) NOT NULL,
  `user_id` BIGINT(20) UNSIGNED NOT NULL,
  `draw_id` BIGINT(20) UNSIGNED NOT NULL,
  `bet_type` VARCHAR(40) NOT NULL DEFAULT 'triple_exacto',
  `selection` VARCHAR(120) NOT NULL,
  `stake` DECIMAL(12,2) NOT NULL,
  `potential_payout` DECIMAL(12,2) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'open' COMMENT 'open, won, lost, cancelled',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ticket_code` (`ticket_code`),
  KEY `draw_status` (`draw_id`, `status`),
  KEY `user_created` (`user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
