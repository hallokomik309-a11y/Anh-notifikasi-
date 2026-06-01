CREATE TABLE IF NOT EXISTS settings (
  name VARCHAR(100) PRIMARY KEY,
  value LONGTEXT NOT NULL,
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS clients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(80) NOT NULL,
  name VARCHAR(150) NOT NULL,
  api_key VARCHAR(191) NOT NULL UNIQUE,
  secret_key VARCHAR(191) NULL,
  callback_url TEXT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  raw_json LONGTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  KEY idx_active (active),
  KEY idx_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payment_methods (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(60) NOT NULL UNIQUE,
  type VARCHAR(30) NOT NULL DEFAULT 'BANK',
  name VARCHAR(150) NOT NULL,
  account_no VARCHAR(120) NULL,
  account_name VARCHAR(150) NULL,
  qris_text TEXT NULL,
  qris_image_url TEXT NULL,
  fee_enabled TINYINT(1) NOT NULL DEFAULT 0,
  fee_amount INT NOT NULL DEFAULT 0,
  unique_enabled TINYINT(1) NOT NULL DEFAULT 1,
  unique_min INT NOT NULL DEFAULT 1,
  unique_max INT NOT NULL DEFAULT 999,
  active TINYINT(1) NOT NULL DEFAULT 1,
  raw_json LONGTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  KEY idx_active (active),
  KEY idx_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  trx_id VARCHAR(80) NOT NULL UNIQUE,
  client_code VARCHAR(80) NOT NULL,
  client_ref VARCHAR(120) NULL,
  method_code VARCHAR(60) NOT NULL,
  amount INT NOT NULL,
  fee_amount INT NOT NULL DEFAULT 0,
  unique_code INT NOT NULL DEFAULT 0,
  pay_amount INT NOT NULL,
  status ENUM('pending','success','failed','expired') NOT NULL DEFAULT 'pending',
  callback_url TEXT NULL,
  callback_status VARCHAR(30) NULL,
  callback_response TEXT NULL,
  raw_request LONGTEXT NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  KEY idx_status_amount (status,pay_amount),
  KEY idx_client_ref (client_code,client_ref),
  KEY idx_method (method_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  device_key VARCHAR(191) NULL,
  app_name VARCHAR(160) NULL,
  package_name VARCHAR(200) NULL,
  title TEXT NULL,
  text LONGTEXT NULL,
  amount INT NOT NULL DEFAULT 0,
  channel VARCHAR(150) NULL,
  regex_source VARCHAR(50) NULL,
  regex_name VARCHAR(150) NULL,
  trx_type VARCHAR(50) NULL,
  matched_order_id INT NULL,
  raw_json LONGTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_amount (amount),
  KEY idx_matched (matched_order_id),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS callback_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NULL,
  url TEXT NULL,
  payload LONGTEXT NULL,
  http_code INT NOT NULL DEFAULT 0,
  response LONGTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  action VARCHAR(100) NOT NULL,
  note TEXT NULL,
  raw_json LONGTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_action (action),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
