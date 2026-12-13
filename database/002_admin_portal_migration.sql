-- =====================================================================
-- AutoCareHub: migration 002, admin portal
-- Run this ONCE on a database that was created from the earlier schema
-- (phpMyAdmin -> select autocarehub_db -> SQL tab -> paste -> Go, or Import).
-- It is safe to run more than once. Needs MariaDB 10.2+ (XAMPP) or MySQL 8.0.29+ for IF NOT EXISTS.
-- Existing users keep their data and become ordinary users (role = 'user').
-- =====================================================================
USE autocarehub_db;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS role ENUM('user','admin') NOT NULL DEFAULT 'user' AFTER phone,
  ADD COLUMN IF NOT EXISTS status ENUM('active','suspended') NOT NULL DEFAULT 'active' AFTER role,
  ADD COLUMN IF NOT EXISTS must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
  ADD COLUMN IF NOT EXISTS last_login_at DATETIME NULL AFTER must_change_password;

-- index (ignored if it already exists)
SET @has_idx := (SELECT COUNT(*) FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'idx_users_role_status');
SET @sql := IF(@has_idx = 0, 'ALTER TABLE users ADD INDEX idx_users_role_status (role, status)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS admin_audit_log (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id       INT UNSIGNED NULL,
  action         VARCHAR(40)  NOT NULL,
  target_user_id INT UNSIGNED NULL,
  target_label   VARCHAR(150) NULL,
  details        VARCHAR(255) NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_audit_created (created_at),
  CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id) REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- First administrator: email admin@autocarehub.com, temporary password Admin@12345 (the system forces a change at first login)
INSERT INTO users (name, email, password_hash, role, must_change_password)
SELECT 'System Administrator', 'admin@autocarehub.com', '$2y$10$PpknVAUWYNhrBcayySTOR.0262oL77eelMjzfzS5CMm7zktZIOQde', 'admin', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@autocarehub.com');
