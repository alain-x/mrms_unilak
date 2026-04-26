CREATE DATABASE IF NOT EXISTS mrms_unilak CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mrms_unilak;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  identifier VARCHAR(100) NOT NULL,
  email VARCHAR(190) NULL,
  full_name VARCHAR(190) NOT NULL,
  role ENUM('student','staff','admin') NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_identifier (identifier),
  UNIQUE KEY uniq_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  priority ENUM('urgent','high','medium','low') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_category_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tracking_no VARCHAR(30) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  issue_title VARCHAR(150) NOT NULL,
  issue_description TEXT NOT NULL,
  building VARCHAR(120) NOT NULL,
  floor VARCHAR(50) NOT NULL,
  room_no VARCHAR(50) NOT NULL,
  photo_path VARCHAR(255) NULL,
  priority ENUM('urgent','high','medium','low') NOT NULL,
  status ENUM('pending','approved','in_progress','resolved','rejected') NOT NULL DEFAULT 'pending',
  assigned_staff_id INT UNSIGNED NULL,
  admin_note TEXT NULL,
  staff_note TEXT NULL,
  proof_photo_path VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_tracking_no (tracking_no),
  KEY idx_user (user_id),
  KEY idx_status (status),
  CONSTRAINT fk_requests_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_requests_category FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT fk_requests_staff FOREIGN KEY (assigned_staff_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifications_user (user_id),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS logs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  action VARCHAR(120) NOT NULL,
  details TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_logs_user (user_id),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

INSERT INTO categories (name, priority) VALUES
('Electrical', 'urgent'),
('Plumbing', 'urgent'),
('Furniture', 'medium'),
('IT Equipment', 'high'),
('Building', 'medium'),
('Cleaning', 'low'),
('HVAC', 'high'),
('Other', 'low')
ON DUPLICATE KEY UPDATE priority = VALUES(priority);

INSERT INTO users (identifier, email, full_name, role, password_hash) VALUES
('admin', 'admin@unilak.ac.rw', 'System Administrator', 'admin', 'admin123'),
('john.tech', 'john.technician@unilak.ac.rw', 'John Mwangi', 'staff', 'staff123'),
('20210001', NULL, 'Student Demo', 'student', 'student123')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);
