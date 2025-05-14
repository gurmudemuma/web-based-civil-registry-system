-- Database Rebuild Script
--
-- This script rebuilds the entire database structure by:
-- 1. Dropping all existing tables
-- 2. Creating all necessary tables with the correct structure
-- 3. Inserting initial data including the admin account

-- Specify which database to use
USE `cvrs_db`;

-- Drop existing tables if they exist
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `violations`;
DROP TABLE IF EXISTS `vehicles`;
DROP TABLE IF EXISTS `owners`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `password_reset_tokens`;
DROP TABLE IF EXISTS `audit_log`;
DROP TABLE IF EXISTS `user_activity_log`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `account`;

-- Create account table
CREATE TABLE `account` (
  `account_id` INT PRIMARY KEY AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `user_type` VARCHAR(20) NOT NULL,
  `fname` VARCHAR(50),
  `lname` VARCHAR(50),
  `email` VARCHAR(100),
  `last_login` DATETIME NULL,
  `is_active` BOOLEAN DEFAULT TRUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create login_attempts table
CREATE TABLE `login_attempts` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempt_time` DATETIME NOT NULL,
  `success` BOOLEAN NOT NULL DEFAULT FALSE,
  INDEX idx_username_ip (username, ip_address),
  INDEX idx_attempt_time (attempt_time)
);

-- Create user_activity_log table
CREATE TABLE `user_activity_log` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `activity_type` VARCHAR(50) NOT NULL,
  `activity_details` TEXT,
  `ip_address` VARCHAR(45),
  `user_agent` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user_activity (user_id, activity_type, created_at)
);

-- Create audit_log table
CREATE TABLE `audit_log` (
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

-- Create password_reset_tokens table
CREATE TABLE `password_reset_tokens` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `used` BOOLEAN DEFAULT FALSE,
  INDEX idx_token (token),
  INDEX idx_expires (expires_at)
);

-- Create contact_messages table
CREATE TABLE `contact_messages` (
  `message_id` INT PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `submission_date` DATETIME NOT NULL,
  `status` ENUM('new','read','replied') NOT NULL DEFAULT 'new',
  INDEX idx_status (status),
  INDEX idx_submission_date (submission_date)
);

-- Create owners table
CREATE TABLE `owners` (
  `owner_id` INT PRIMARY KEY AUTO_INCREMENT,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `address` VARCHAR(100),
  `city` VARCHAR(50),
  `state` VARCHAR(30),
  `zip` VARCHAR(10),
  `phone` VARCHAR(15),
  `email` VARCHAR(100),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create vehicles table
CREATE TABLE `vehicles` (
  `vehicle_id` INT PRIMARY KEY AUTO_INCREMENT,
  `make` VARCHAR(50) NOT NULL,
  `model` VARCHAR(50) NOT NULL,
  `year` INT NOT NULL,
  `color` VARCHAR(30),
  `license_plate` VARCHAR(20) NOT NULL,
  `vin` VARCHAR(17),
  `owner_id` INT,
  `status` VARCHAR(20) DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES owners(owner_id) ON DELETE SET NULL
);

-- Create violations table
CREATE TABLE `violations` (
  `violation_id` INT PRIMARY KEY AUTO_INCREMENT,
  `vehicle_id` INT NOT NULL,
  `violation_type` VARCHAR(50) NOT NULL,
  `violation_date` DATETIME NOT NULL,
  `location` VARCHAR(100),
  `description` TEXT,
  `fine_amount` DECIMAL(10,2),
  `status` VARCHAR(20) DEFAULT 'pending',
  `officer_id` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE CASCADE,
  FOREIGN KEY (officer_id) REFERENCES account(account_id) ON DELETE SET NULL
);

-- Create payments table
CREATE TABLE `payments` (
  `payment_id` INT PRIMARY KEY AUTO_INCREMENT,
  `violation_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_date` DATETIME NOT NULL,
  `payment_method` VARCHAR(30),
  `transaction_id` VARCHAR(50),
  `status` VARCHAR(20) DEFAULT 'completed',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (violation_id) REFERENCES violations(violation_id) ON DELETE CASCADE
);

-- Insert admin account
INSERT INTO `account` (`username`, `password`, `user_type`, `fname`, `lname`, `email`, `is_active`) 
VALUES ('admin', MD5('admin123'), 'admin', 'System', 'Administrator', 'admin@example.com', 1);

-- Insert sample owners
INSERT INTO `owners` (`first_name`, `last_name`, `address`, `city`, `state`, `zip`, `phone`, `email`) 
VALUES ('John', 'Doe', '123 Main St', 'Anytown', 'CA', '12345', '555-123-4567', 'john.doe@example.com');

INSERT INTO `owners` (`first_name`, `last_name`, `address`, `city`, `state`, `zip`, `phone`, `email`) 
VALUES ('Jane', 'Smith', '456 Oak Ave', 'Somewhere', 'NY', '67890', '555-987-6543', 'jane.smith@example.com');

-- Insert sample vehicles
INSERT INTO `vehicles` (`make`, `model`, `year`, `color`, `license_plate`, `vin`, `owner_id`) 
VALUES ('Toyota', 'Camry', 2018, 'Blue', 'ABC123', '1HGCM82633A123456', 1);

INSERT INTO `vehicles` (`make`, `model`, `year`, `color`, `license_plate`, `vin`, `owner_id`) 
VALUES ('Honda', 'Civic', 2020, 'Red', 'XYZ789', '2HGES16684H123456', 2);

-- Insert sample violations
INSERT INTO `violations` (`vehicle_id`, `violation_type`, `violation_date`, `location`, `description`, `fine_amount`, `status`, `officer_id`) 
VALUES (1, 'Speeding', NOW(), 'Main St & 5th Ave', 'Driving 45mph in a 30mph zone', 150.00, 'pending', 1);

INSERT INTO `violations` (`vehicle_id`, `violation_type`, `violation_date`, `location`, `description`, `fine_amount`, `status`, `officer_id`) 
VALUES (2, 'Parking', NOW(), '123 Oak St', 'Parked in no parking zone', 75.00, 'pending', 1);

-- Insert sample payments
INSERT INTO `payments` (`violation_id`, `amount`, `payment_date`, `payment_method`, `transaction_id`, `status`) 
VALUES (1, 150.00, NOW(), 'Credit Card', 'TXN123456', 'completed');
