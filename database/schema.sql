CREATE DATABASE IF NOT EXISTS loyalty_rewards CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE loyalty_rewards;

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  points_balance INT NOT NULL DEFAULT 0,
  blocked TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  points_value INT NOT NULL DEFAULT 10,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS batches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  label VARCHAR(150) NOT NULL,
  quantity INT NOT NULL,
  expires_at DATE NULL,
  status ENUM('active','void') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS codes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  batch_id INT NOT NULL,
  code_hash CHAR(64) NOT NULL UNIQUE,
  code_hint CHAR(4) NOT NULL,
  status ENUM('unused','redeemed','void') NOT NULL DEFAULT 'unused',
  redeemed_by INT NULL,
  redeemed_at DATETIME NULL,
  FOREIGN KEY (batch_id) REFERENCES batches(id),
  FOREIGN KEY (redeemed_by) REFERENCES customers(id),
  INDEX idx_batch_status (batch_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS points_ledger (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  delta INT NOT NULL,
  reason ENUM('purchase','reward_claim','refund','adjustment') NOT NULL,
  ref_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rewards (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description VARCHAR(300) NOT NULL DEFAULT '',
  points_cost INT NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reward_claims (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  reward_id INT NOT NULL,
  points_spent INT NOT NULL,
  status ENUM('pending','fulfilled','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id),
  FOREIGN KEY (reward_id) REFERENCES rewards(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NULL,
  ip VARCHAR(45) NOT NULL,
  code_hint VARCHAR(8) NULL,
  result ENUM('success','invalid','reused_self','reused_other','voided','expired','blocked') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cust_time (customer_id, created_at),
  INDEX idx_ip_time (ip, created_at)
) ENGINE=InnoDB;
