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

-- Add last_login column to account table (will fail silently if column already exists)
ALTER TABLE `account` ADD COLUMN `last_login` DATETIME NULL;

-- Add is_active column to account table (will fail silently if column already exists)
ALTER TABLE `account` ADD COLUMN `is_active` BOOLEAN DEFAULT TRUE;
