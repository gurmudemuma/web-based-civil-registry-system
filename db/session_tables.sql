-- Session Management Tables for Civil Vital Registration System
--
-- This script creates tables for managing sessions in the database

-- Create sessions table if it doesn't exist
CREATE TABLE IF NOT EXISTS `sessions` (
  `session_id` VARCHAR(128) NOT NULL,
  `session_data` BLOB NOT NULL,
  `last_activity` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`session_id`),
  INDEX idx_last_activity (`last_activity`)
);

-- Create user_sessions table to track active user sessions
CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `session_id` VARCHAR(128) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` TEXT,
  `login_time` DATETIME NOT NULL,
  `last_activity` DATETIME NOT NULL,
  `is_active` BOOLEAN DEFAULT TRUE,
  FOREIGN KEY (user_id) REFERENCES account(account_id) ON DELETE CASCADE,
  INDEX idx_user_sessions (user_id, is_active)
);

-- Create session_settings table for configuration
CREATE TABLE IF NOT EXISTS `session_settings` (
  `setting_id` INT PRIMARY KEY AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT,
  `description` TEXT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default session settings
INSERT IGNORE INTO `session_settings` (`setting_key`, `setting_value`, `description`) VALUES
('session_lifetime', '3600', 'Session lifetime in seconds'),
('session_regenerate_id', 'true', 'Whether to regenerate session ID on login'),
('session_use_cookies', 'true', 'Whether to use cookies for session'),
('session_cookie_secure', 'false', 'Whether to use secure cookies'),
('session_cookie_httponly', 'true', 'Whether to use httponly cookies'),
('session_use_only_cookies', 'true', 'Whether to use only cookies for session'),
('session_cookie_samesite', 'Lax', 'SameSite attribute for cookies');
