-- Specify which database to use
USE `cvrs_db`;

-- Create login_attempts table if it doesn't exist
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempt_time` DATETIME NOT NULL,
  `success` BOOLEAN NOT NULL DEFAULT FALSE,
  INDEX idx_username_ip (username, ip_address),
  INDEX idx_attempt_time (attempt_time)
);

-- Create user_activity_log table if it doesn't exist
CREATE TABLE IF NOT EXISTS `user_activity_log` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `activity_type` VARCHAR(50) NOT NULL,
  `activity_details` TEXT,
  `ip_address` VARCHAR(45),
  `user_agent` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user_activity (user_id, activity_type, created_at)
);

-- Create audit_log table if it doesn't exist
CREATE TABLE IF NOT EXISTS `audit_log` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT,
  `action` VARCHAR(50) NOT NULL,
  `table_name` VARCHAR(50) NOT NULL,
  `record_id` INT,
  `old_values` TEXT,
  `new_values` TEXT,
  `ip_address` VARCHAR(45),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit (user_id, action, table_name, created_at)
);

-- Create password_reset_tokens table if it doesn't exist
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `used` BOOLEAN DEFAULT FALSE,
  INDEX idx_token (token),
  INDEX idx_expires (expires_at)
);

-- Create contact_messages table if it doesn't exist
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `message_id` INT PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `submission_date` DATETIME NOT NULL,
  `status` ENUM('new','read','replied') NOT NULL DEFAULT 'new',
  `account` VARCHAR(100) NOT NULL,
  INDEX idx_status (status),
  INDEX idx_submission_date (submission_date)
);

-- Create account table if it doesn't exist
CREATE TABLE IF NOT EXISTS `account` (
  `account_id` INT PRIMARY KEY AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `user_type` VARCHAR(20) NOT NULL,
  `fname` VARCHAR(50),
  `lname` VARCHAR(50),
  `email` VARCHAR(100),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Add last_login column to account table if it doesn't exist
ALTER TABLE `account` ADD COLUMN IF NOT EXISTS `last_login` DATETIME NULL;

-- Add is_active column to account table if it doesn't exist
ALTER TABLE `account` ADD COLUMN IF NOT EXISTS `is_active` BOOLEAN DEFAULT TRUE;

-- Create notifications table if it doesn't exist
CREATE TABLE IF NOT EXISTS `notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `related_id` int(11) DEFAULT NULL,
  `related_type` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`notification_id`),
  KEY `user_id` (`user_id`),
  KEY `is_read` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create system_settings table if it doesn't exist
CREATE TABLE IF NOT EXISTS `system_settings` (
  `setting_id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text,
  `setting_description` varchar(255) DEFAULT NULL,
  `setting_type` varchar(50) DEFAULT 'text',
  `is_public` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default system settings if the table is empty
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_description`, `setting_type`, `is_public`)
SELECT 'system_name', 'Civil Vital Registration System', 'System name displayed in the header', 'text', 1
WHERE NOT EXISTS (SELECT 1 FROM `system_settings` WHERE `setting_key` = 'system_name');

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_description`, `setting_type`, `is_public`)
SELECT 'system_description', 'Civil and vital event registration', 'System description displayed in the header', 'text', 1
WHERE NOT EXISTS (SELECT 1 FROM `system_settings` WHERE `setting_key` = 'system_description');

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_description`, `setting_type`, `is_public`)
SELECT 'system_logo', 'logo.png', 'System logo file name', 'file', 1
WHERE NOT EXISTS (SELECT 1 FROM `system_settings` WHERE `setting_key` = 'system_logo');

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_description`, `setting_type`, `is_public`)
SELECT 'admin_email', 'admin@example.com', 'Administrator email address', 'email', 0
WHERE NOT EXISTS (SELECT 1 FROM `system_settings` WHERE `setting_key` = 'admin_email');

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_description`, `setting_type`, `is_public`)
SELECT 'session_lifetime', '3600', 'Session lifetime in seconds', 'number', 0
WHERE NOT EXISTS (SELECT 1 FROM `system_settings` WHERE `setting_key` = 'session_lifetime');

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_description`, `setting_type`, `is_public`)
SELECT 'maintenance_mode', '0', 'Enable maintenance mode (0=off, 1=on)', 'boolean', 0
WHERE NOT EXISTS (SELECT 1 FROM `system_settings` WHERE `setting_key` = 'maintenance_mode');

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_description`, `setting_type`, `is_public`)
SELECT 'maintenance_message', 'The system is currently undergoing maintenance. Please check back later.', 'Message displayed during maintenance', 'textarea', 0
WHERE NOT EXISTS (SELECT 1 FROM `system_settings` WHERE `setting_key` = 'maintenance_message');

-- Create sessions table if it doesn't exist
CREATE TABLE IF NOT EXISTS `sessions` (
  `session_id` varchar(128) NOT NULL,
  `session_data` text NOT NULL,
  `expires` int(11) UNSIGNED NOT NULL,
  `user_id` int(11) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text NOT NULL,
  `created_at` int(11) UNSIGNED NOT NULL,
  `last_activity` int(11) UNSIGNED NOT NULL,
  PRIMARY KEY (`session_id`),
  KEY `expires` (`expires`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
