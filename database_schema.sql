-- Database Schema for SSL Certificate Management
-- Tables used by Controller class

-- Table: ssl_orders
-- Stores all certificate orders from DigiCert and Sectigo
CREATE TABLE IF NOT EXISTS `ssl_orders` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `ca_provider` VARCHAR(50) NOT NULL COMMENT 'DigiCert or Sectigo',
  `order_id` VARCHAR(100) NOT NULL COMMENT 'Order ID from CA provider',
  `product_code` VARCHAR(100) NOT NULL COMMENT 'Certificate product code',
  `status` VARCHAR(50) NOT NULL DEFAULT 'pending' COMMENT 'pending, issued, reissued, revoked, downloaded',
  `common_name` VARCHAR(255) NOT NULL COMMENT 'Primary domain name',
  `order_data` TEXT COMMENT 'JSON encoded order request data',
  `response_data` TEXT COMMENT 'JSON encoded API response data',
  `certificate_data` TEXT COMMENT 'JSON encoded certificate files',
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ca_provider` (`ca_provider`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_status` (`status`),
  KEY `idx_common_name` (`common_name`),
  KEY `idx_created_at` (`created_at`),
  UNIQUE KEY `unique_order` (`ca_provider`, `order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: ssl_reissues
-- Stores certificate reissue history
CREATE TABLE IF NOT EXISTS `ssl_reissues` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `ca_provider` VARCHAR(50) NOT NULL COMMENT 'DigiCert or Sectigo',
  `original_order_id` VARCHAR(100) NOT NULL COMMENT 'Original order ID',
  `reissue_data` TEXT COMMENT 'JSON encoded reissue request data',
  `response_data` TEXT COMMENT 'JSON encoded API response data',
  `reason` VARCHAR(255) DEFAULT NULL COMMENT 'Reason for reissue',
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ca_provider` (`ca_provider`),
  KEY `idx_original_order_id` (`original_order_id`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: ssl_validation_logs
-- Stores DCV validation attempts and status
CREATE TABLE IF NOT EXISTS `ssl_validation_logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `order_id` VARCHAR(100) NOT NULL,
  `ca_provider` VARCHAR(50) NOT NULL,
  `domain` VARCHAR(255) NOT NULL,
  `dcv_method` VARCHAR(50) NOT NULL COMMENT 'http-token, dns-txt-token, etc',
  `validation_status` VARCHAR(50) NOT NULL COMMENT 'pending, validated, failed',
  `validation_token` TEXT COMMENT 'Token or hash for validation',
  `checked_at` DATETIME NOT NULL,
  `validated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_domain` (`domain`),
  KEY `idx_validation_status` (`validation_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: ssl_webhooks
-- Stores webhook callbacks from CA providers
CREATE TABLE IF NOT EXISTS `ssl_webhooks` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `ca_provider` VARCHAR(50) NOT NULL,
  `order_id` VARCHAR(100) NOT NULL,
  `event_type` VARCHAR(100) NOT NULL COMMENT 'order.issued, order.revoked, etc',
  `payload` TEXT NOT NULL COMMENT 'JSON encoded webhook payload',
  `processed` TINYINT(1) NOT NULL DEFAULT 0,
  `received_at` DATETIME NOT NULL,
  `processed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ca_provider` (`ca_provider`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_processed` (`processed`),
  KEY `idx_received_at` (`received_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample data for testing (optional)
-- INSERT INTO `ssl_orders` (`ca_provider`, `order_id`, `product_code`, `status`, `common_name`, `created_at`) 
-- VALUES 
--   ('DigiCert', 'TEST123456', 'ssl_plus', 'pending', 'example.com', NOW()),
--   ('Sectigo', 'TEST789012', 'PositiveSSL', 'issued', 'test.com', NOW());
