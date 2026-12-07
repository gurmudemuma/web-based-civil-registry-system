-- Database Rebuild Script for Civil Vital Registration System
--
-- CANONICAL SCHEMA (fixed 2026-12-07): this is the single schema for the
-- whole system. Import this file, then db/create_missing_tables.sql
-- (system_settings/sessions). Test seed accounts (bcrypt hashes below):
--   admin / admin1234, town_admin / town1234,
--   kebele_admin / kebele1234, resident / resident1234
-- Change these passwords before any real deployment.
--
-- This script rebuilds the entire database structure by:
-- 1. Dropping all existing tables
-- 2. Creating all necessary tables with the correct structure
-- 3. Inserting initial data including the admin account

-- Specify which database to use
USE `cvrs_db`;

-- Drop existing tables if they exist
DROP TABLE IF EXISTS `certificates`;
DROP TABLE IF EXISTS `divorce_records`;
DROP TABLE IF EXISTS `marriage_records`;
DROP TABLE IF EXISTS `death_records`;
DROP TABLE IF EXISTS `birth_records`;
DROP TABLE IF EXISTS `persons`;
DROP TABLE IF EXISTS `kebeles`;
DROP TABLE IF EXISTS `towns`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `password_reset_tokens`;
DROP TABLE IF EXISTS `audit_log`;
DROP TABLE IF EXISTS `user_activity_log`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `account`;

-- Create towns table
CREATE TABLE `towns` (
  `town_id` INT PRIMARY KEY AUTO_INCREMENT,
  `town_name` VARCHAR(100) NOT NULL,
  `region` VARCHAR(100),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create kebeles table
CREATE TABLE `kebeles` (
  `kebele_id` INT PRIMARY KEY AUTO_INCREMENT,
  `kebele_name` VARCHAR(100) NOT NULL,
  `town_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (town_id) REFERENCES towns(town_id) ON DELETE CASCADE
);

-- Create account table with kebele assignment
CREATE TABLE `account` (
  `account_id` INT PRIMARY KEY AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `user_type` VARCHAR(20) NOT NULL,
  `fname` VARCHAR(50),
  `lname` VARCHAR(50),
  `email` VARCHAR(100),
  `phone` VARCHAR(20),
  `kebele_id` INT,
  `town_id` INT,
  `last_login` DATETIME NULL,
  `is_active` BOOLEAN DEFAULT TRUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (kebele_id) REFERENCES kebeles(kebele_id) ON DELETE SET NULL,
  FOREIGN KEY (town_id) REFERENCES towns(town_id) ON DELETE SET NULL
);

-- Create notifications table
CREATE TABLE `notifications` (
  `notification_id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `title` VARCHAR(100) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES account(account_id) ON DELETE CASCADE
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

-- Create persons table
CREATE TABLE `persons` (
  `person_id` INT PRIMARY KEY AUTO_INCREMENT,
  `first_name` VARCHAR(50) NOT NULL,
  `middle_name` VARCHAR(50),
  `last_name` VARCHAR(50) NOT NULL,
  `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
  `date_of_birth` DATE,
  `place_of_birth` VARCHAR(100),
  `nationality` VARCHAR(50),
  `id_number` VARCHAR(50),
  `address` VARCHAR(100),
  `kebele_id` INT,
  `town_id` INT,
  `phone` VARCHAR(20),
  `email` VARCHAR(100),
  `created_by` INT,
  `status` VARCHAR(20) DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (kebele_id) REFERENCES kebeles(kebele_id) ON DELETE SET NULL,
  FOREIGN KEY (town_id) REFERENCES towns(town_id) ON DELETE SET NULL,
  FOREIGN KEY (created_by) REFERENCES account(account_id) ON DELETE SET NULL
);

-- Create birth_records table
CREATE TABLE `birth_records` (
  `birth_id` INT PRIMARY KEY AUTO_INCREMENT,
  `child_id` INT NOT NULL,
  `father_id` INT,
  `mother_id` INT,
  `date_of_birth` DATE NOT NULL,
  `place_of_birth` VARCHAR(100) NOT NULL,
  `birth_type` ENUM('Single', 'Twin', 'Triplet', 'Other') DEFAULT 'Single',
  `weight_at_birth` DECIMAL(5,2),
  `registration_date` DATE NOT NULL,
  `registration_number` VARCHAR(50) UNIQUE,
  `kebele_id` INT,
  `town_id` INT,
  `registered_by` INT NOT NULL,
  `approved_by` INT,
  `verified_by` INT,
  `verified_at` DATETIME NULL,
  `approved_at` DATETIME NULL,
  `rejected_by` INT,
  `rejected_at` DATETIME NULL,
  `status` ENUM('Pending', 'Verified', 'Approved', 'Rejected') DEFAULT 'Pending',
  `rejection_reason` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (child_id) REFERENCES persons(person_id) ON DELETE CASCADE,
  FOREIGN KEY (father_id) REFERENCES persons(person_id) ON DELETE SET NULL,
  FOREIGN KEY (mother_id) REFERENCES persons(person_id) ON DELETE SET NULL,
  FOREIGN KEY (kebele_id) REFERENCES kebeles(kebele_id) ON DELETE SET NULL,
  FOREIGN KEY (town_id) REFERENCES towns(town_id) ON DELETE SET NULL,
  FOREIGN KEY (registered_by) REFERENCES account(account_id) ON DELETE RESTRICT,
  FOREIGN KEY (approved_by) REFERENCES account(account_id) ON DELETE SET NULL,
  FOREIGN KEY (verified_by) REFERENCES account(account_id) ON DELETE SET NULL,
  FOREIGN KEY (rejected_by) REFERENCES account(account_id) ON DELETE SET NULL
);

-- Create death_records table
CREATE TABLE `death_records` (
  `death_id` INT PRIMARY KEY AUTO_INCREMENT,
  `person_id` INT NOT NULL,
  `date_of_death` DATE NOT NULL,
  `place_of_death` VARCHAR(100) NOT NULL,
  `cause_of_death` VARCHAR(200),
  `informant_name` VARCHAR(100),
  `informant_relationship` VARCHAR(50),
  `notes` TEXT,
  `registration_date` DATE NOT NULL,
  `registration_number` VARCHAR(50) UNIQUE,
  `kebele_id` INT,
  `town_id` INT,
  `registered_by` INT NOT NULL,
  `approved_by` INT,
  `verified_by` INT,
  `verified_at` DATETIME NULL,
  `approved_at` DATETIME NULL,
  `rejected_by` INT,
  `rejected_at` DATETIME NULL,
  `status` ENUM('Pending', 'Verified', 'Approved', 'Rejected') DEFAULT 'Pending',
  `rejection_reason` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (person_id) REFERENCES persons(person_id) ON DELETE CASCADE,
  FOREIGN KEY (kebele_id) REFERENCES kebeles(kebele_id) ON DELETE SET NULL,
  FOREIGN KEY (town_id) REFERENCES towns(town_id) ON DELETE SET NULL,
  FOREIGN KEY (registered_by) REFERENCES account(account_id) ON DELETE RESTRICT,
  FOREIGN KEY (approved_by) REFERENCES account(account_id) ON DELETE SET NULL,
  FOREIGN KEY (verified_by) REFERENCES account(account_id) ON DELETE SET NULL,
  FOREIGN KEY (rejected_by) REFERENCES account(account_id) ON DELETE SET NULL
);

-- Create marriage_records table
CREATE TABLE `marriage_records` (
  `marriage_id` INT PRIMARY KEY AUTO_INCREMENT,
  `husband_id` INT NOT NULL,
  `wife_id` INT NOT NULL,
  `date_of_marriage` DATE NOT NULL,
  `place_of_marriage` VARCHAR(100) NOT NULL,
  `marriage_type` VARCHAR(50),
  `witness1_name` VARCHAR(100),
  `witness1_address` VARCHAR(200),
  `witness2_name` VARCHAR(100),
  `witness2_address` VARCHAR(200),
  `notes` TEXT,
  `registration_date` DATE NOT NULL,
  `registration_number` VARCHAR(50) UNIQUE,
  `kebele_id` INT,
  `town_id` INT,
  `registered_by` INT NOT NULL,
  `approved_by` INT,
  `verified_by` INT,
  `verified_at` DATETIME NULL,
  `approved_at` DATETIME NULL,
  `rejected_by` INT,
  `rejected_at` DATETIME NULL,
  `status` ENUM('Pending', 'Verified', 'Approved', 'Rejected') DEFAULT 'Pending',
  `rejection_reason` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (husband_id) REFERENCES persons(person_id) ON DELETE CASCADE,
  FOREIGN KEY (wife_id) REFERENCES persons(person_id) ON DELETE CASCADE,
  FOREIGN KEY (kebele_id) REFERENCES kebeles(kebele_id) ON DELETE SET NULL,
  FOREIGN KEY (town_id) REFERENCES towns(town_id) ON DELETE SET NULL,
  FOREIGN KEY (registered_by) REFERENCES account(account_id) ON DELETE RESTRICT,
  FOREIGN KEY (approved_by) REFERENCES account(account_id) ON DELETE SET NULL,
  FOREIGN KEY (verified_by) REFERENCES account(account_id) ON DELETE SET NULL,
  FOREIGN KEY (rejected_by) REFERENCES account(account_id) ON DELETE SET NULL
);

-- Create divorce_records table
CREATE TABLE `divorce_records` (
  `divorce_id` INT PRIMARY KEY AUTO_INCREMENT,
  `marriage_id` INT,
  `husband_id` INT NOT NULL,
  `wife_id` INT NOT NULL,
  `date_of_divorce` DATE NOT NULL,
  `place_of_divorce` VARCHAR(100),
  `reason_for_divorce` TEXT,
  `court_name` VARCHAR(100),
  `court_case_number` VARCHAR(50),
  `notes` TEXT,
  `registration_date` DATE NOT NULL,
  `registration_number` VARCHAR(50) UNIQUE,
  `kebele_id` INT,
  `town_id` INT,
  `registered_by` INT NOT NULL,
  `approved_by` INT,
  `verified_by` INT,
  `verified_at` DATETIME NULL,
  `approved_at` DATETIME NULL,
  `rejected_by` INT,
  `rejected_at` DATETIME NULL,
  `status` ENUM('Pending', 'Verified', 'Approved', 'Rejected') DEFAULT 'Pending',
  `rejection_reason` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (marriage_id) REFERENCES marriage_records(marriage_id) ON DELETE SET NULL,
  FOREIGN KEY (husband_id) REFERENCES persons(person_id) ON DELETE CASCADE,
  FOREIGN KEY (wife_id) REFERENCES persons(person_id) ON DELETE CASCADE,
  FOREIGN KEY (kebele_id) REFERENCES kebeles(kebele_id) ON DELETE SET NULL,
  FOREIGN KEY (town_id) REFERENCES towns(town_id) ON DELETE SET NULL,
  FOREIGN KEY (registered_by) REFERENCES account(account_id) ON DELETE RESTRICT,
  FOREIGN KEY (approved_by) REFERENCES account(account_id) ON DELETE SET NULL,
  FOREIGN KEY (verified_by) REFERENCES account(account_id) ON DELETE SET NULL,
  FOREIGN KEY (rejected_by) REFERENCES account(account_id) ON DELETE SET NULL
);

-- Create certificates table
CREATE TABLE `certificates` (
  `certificate_id` INT PRIMARY KEY AUTO_INCREMENT,
  `certificate_type` ENUM('Birth', 'Death', 'Marriage', 'Divorce') NOT NULL,
  `record_id` INT NOT NULL,
  `certificate_number` VARCHAR(50) UNIQUE NOT NULL,
  `issue_date` DATE NOT NULL,
  `expiry_date` DATE,
  `issued_by` INT NOT NULL,
  `issued_to` INT NOT NULL,
  `status` ENUM('Issued', 'Revoked', 'Expired') DEFAULT 'Issued',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (issued_by) REFERENCES account(account_id) ON DELETE RESTRICT,
  FOREIGN KEY (issued_to) REFERENCES persons(person_id) ON DELETE CASCADE
);

-- Insert sample data
-- Insert towns
INSERT INTO `towns` (`town_name`, `region`) VALUES ('Addis Ababa', 'Addis Ababa');
INSERT INTO `towns` (`town_name`, `region`) VALUES ('Bahir Dar', 'Amhara');
INSERT INTO `towns` (`town_name`, `region`) VALUES ('Hawassa', 'SNNPR');

-- Insert kebeles
INSERT INTO `kebeles` (`kebele_name`, `town_id`) VALUES ('Kebele 01', 1);
INSERT INTO `kebeles` (`kebele_name`, `town_id`) VALUES ('Kebele 02', 1);
INSERT INTO `kebeles` (`kebele_name`, `town_id`) VALUES ('Kebele 03', 2);
INSERT INTO `kebeles` (`kebele_name`, `town_id`) VALUES ('Kebele 04', 3);

-- Insert admin account
INSERT INTO `account` (`username`, `password`, `user_type`, `fname`, `lname`, `email`, `is_active`)
VALUES ('admin', '$2y$12$9oL1dBdxekxspVCwQNRh1uaOOAoVdJR/Zz0oo2kySbUhd1atEjVma', 'admin', 'System', 'Administrator', 'admin@example.com', 1);

-- Insert town admin account
INSERT INTO `account` (`username`, `password`, `user_type`, `fname`, `lname`, `email`, `town_id`, `is_active`)
VALUES ('town_admin', '$2y$12$KedVHsgIIDpbq5g1rXFqReJ/smRWG3WWt1PWREBJnO/wG/6fMR.VW', 'town_admin', 'Town', 'Administrator', 'town@example.com', 1, 1);

-- Insert kebele admin account
INSERT INTO `account` (`username`, `password`, `user_type`, `fname`, `lname`, `email`, `kebele_id`, `town_id`, `is_active`)
VALUES ('kebele_admin', '$2y$12$Wb4lIpth.pBcsJthD0tQ5.cVGoRWlT1m.Z8rYkh9ioZOpIRKBb9n6', 'kebele_admin', 'Kebele', 'Administrator', 'kebele@example.com', 1, 1, 1);

-- Insert resident account
INSERT INTO `account` (`username`, `password`, `user_type`, `fname`, `lname`, `email`, `kebele_id`, `town_id`, `is_active`)
VALUES ('resident', '$2y$12$LOxhKrRBQPWpkblkpswOmebuYSYONDaCOUAXPQ6ftlK9Rtig8pIlK', 'resident', 'Sample', 'Resident', 'resident@example.com', 1, 1, 1);
