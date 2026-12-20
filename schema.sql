CREATE DATABASE IF NOT EXISTS store_price_ledger_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE store_price_ledger_db;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  session_version INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  product_name VARCHAR(255) NOT NULL,
  product_category VARCHAR(100) NOT NULL DEFAULT '',
  product_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  quantity INT NOT NULL DEFAULT 0,
  deleted_at DATETIME NULL DEFAULT NULL,
  KEY idx_products_name (product_name),
  KEY idx_products_category (product_category),
  KEY idx_products_deleted_name (deleted_at, product_name),
  CONSTRAINT chk_products_name_nonempty CHECK (CHAR_LENGTH(TRIM(product_name)) > 0),
  CONSTRAINT chk_products_price_nonnegative CHECK (product_price >= 0),
  CONSTRAINT chk_products_quantity_nonnegative CHECK (quantity >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_activity (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NULL,
  product_name VARCHAR(255) NOT NULL,
  action ENUM('created', 'updated', 'deleted', 'restored') NOT NULL,
  actor_user_id INT UNSIGNED NULL,
  old_price DECIMAL(10,2) NULL,
  new_price DECIMAL(10,2) NULL,
  old_quantity INT NULL,
  new_quantity INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_product_activity_created (created_at),
  KEY idx_product_activity_product (product_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ip_hash CHAR(64) NOT NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_attempts_ip_time (ip_hash, attempted_at),
  KEY idx_login_attempts_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
