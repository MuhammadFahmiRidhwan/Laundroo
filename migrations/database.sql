CREATE DATABASE IF NOT EXISTS laundro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE laundro;

-- Hanya admin yang punya akun. Pelanggan tidak login: mereka memesan lewat order.php dan melacak lewat track.php.
CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  address TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cust_phone (phone)
) ENGINE=InnoDB;

CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL,
  price DECIMAL(12,2) NOT NULL,
  unit ENUM('kg','pcs') NOT NULL DEFAULT 'kg',
  estimated_hours SMALLINT UNSIGNED NOT NULL DEFAULT 24,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE transactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_code VARCHAR(30) NOT NULL UNIQUE,
  customer_id INT UNSIGNED NOT NULL,
  created_by INT UNSIGNED NULL,             -- admin pembuat; NULL = pesanan online dari pelanggan
  source ENUM('admin','online') NOT NULL DEFAULT 'admin',
  is_confirmed TINYINT(1) NOT NULL DEFAULT 1, -- 0 = order online, berat belum diisi admin
  entry_date DATE NOT NULL,
  estimated_done DATETIME NULL,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  current_status ENUM('diterima','dicuci','dikeringkan','disetrika','siap_diambil','selesai') NOT NULL DEFAULT 'diterima',
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tr_date (entry_date),
  INDEX idx_tr_status (current_status),
  CONSTRAINT fk_tr_cust FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
  CONSTRAINT fk_tr_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE transaction_details (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  transaction_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
  price_at_order DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_td_tr FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
  CONSTRAINT fk_td_sv FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  transaction_id INT UNSIGNED NOT NULL UNIQUE,
  method ENUM('tunai','transfer','qris') NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('belum_dibayar','lunas') NOT NULL DEFAULT 'belum_dibayar',
  paid_at DATETIME NULL,
  recorded_by INT UNSIGNED NULL,
  CONSTRAINT fk_pay_tr FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
  CONSTRAINT fk_pay_admin FOREIGN KEY (recorded_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE status_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  transaction_id INT UNSIGNED NOT NULL,
  status ENUM('diterima','dicuci','dikeringkan','disetrika','siap_diambil','selesai') NOT NULL,
  note VARCHAR(255) NULL,
  changed_by INT UNSIGNED NULL,
  changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sh_tr FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
  CONSTRAINT fk_sh_admin FOREIGN KEY (changed_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO services (name, description, price, unit, estimated_hours) VALUES
('Cuci Kering', 'Cuci dan keringkan, tanpa setrika', 6000, 'kg', 24),
('Cuci Setrika', 'Cuci, kering, dan setrika rapi', 8000, 'kg', 48),
('Setrika Saja', 'Setrika pakaian bersih', 5000, 'kg', 24),
('Cuci Satuan: Jaket', 'Jaket / hoodie', 20000, 'pcs', 48),
('Cuci Bedcover', 'Bedcover / selimut besar', 35000, 'pcs', 72);
-- Akun admin dibuat lewat: php seed_admin.php
