-- Database Structure Fix Script
-- This script adds missing columns and tables identified by the database validation

-- Start transaction
START TRANSACTION;

-- Fix account table
ALTER TABLE account
ADD COLUMN IF NOT EXISTS created_by INT NULL,
ADD COLUMN IF NOT EXISTS created_date DATETIME NULL,
ADD COLUMN IF NOT EXISTS updated_by INT NULL,
ADD COLUMN IF NOT EXISTS updated_date DATETIME NULL,
ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'Active';

-- Fix towns table
ALTER TABLE towns
ADD COLUMN IF NOT EXISTS town_code VARCHAR(20) NULL,
ADD COLUMN IF NOT EXISTS created_by INT NULL,
ADD COLUMN IF NOT EXISTS created_date DATETIME NULL,
ADD COLUMN IF NOT EXISTS updated_by INT NULL,
ADD COLUMN IF NOT EXISTS updated_date DATETIME NULL,
ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'Active';

-- Fix kebeles table
ALTER TABLE kebeles
ADD COLUMN IF NOT EXISTS kebele_code VARCHAR(20) NULL,
ADD COLUMN IF NOT EXISTS created_by INT NULL,
ADD COLUMN IF NOT EXISTS created_date DATETIME NULL,
ADD COLUMN IF NOT EXISTS updated_by INT NULL,
ADD COLUMN IF NOT EXISTS updated_date DATETIME NULL,
ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'Active';

-- Fix persons table
ALTER TABLE persons
ADD COLUMN IF NOT EXISTS fname VARCHAR(100) NULL,
ADD COLUMN IF NOT EXISTS mname VARCHAR(100) NULL,
ADD COLUMN IF NOT EXISTS lname VARCHAR(100) NULL,
ADD COLUMN IF NOT EXISTS created_date DATETIME NULL,
ADD COLUMN IF NOT EXISTS updated_by INT NULL,
ADD COLUMN IF NOT EXISTS updated_date DATETIME NULL,
ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'Active';

-- Fix birth_records table
ALTER TABLE birth_records
ADD COLUMN IF NOT EXISTS person_id INT NULL,
ADD COLUMN IF NOT EXISTS verified_by INT NULL,
ADD COLUMN IF NOT EXISTS verified_date DATETIME NULL;

-- Fix death_records table
ALTER TABLE death_records
ADD COLUMN IF NOT EXISTS verified_by INT NULL,
ADD COLUMN IF NOT EXISTS verified_date DATETIME NULL;

-- Fix marriage_records table
ALTER TABLE marriage_records
ADD COLUMN IF NOT EXISTS verified_by INT NULL,
ADD COLUMN IF NOT EXISTS verified_date DATETIME NULL;

-- Fix divorce_records table
ALTER TABLE divorce_records
ADD COLUMN IF NOT EXISTS verified_by INT NULL,
ADD COLUMN IF NOT EXISTS verified_date DATETIME NULL;

-- Fix certificates table
ALTER TABLE certificates
ADD COLUMN IF NOT EXISTS issued_date DATETIME NULL;

-- Create certificate_requests table if it doesn't exist
CREATE TABLE IF NOT EXISTS certificate_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    certificate_type VARCHAR(20) NOT NULL,
    record_id INT NOT NULL,
    requested_by INT NOT NULL,
    request_date DATETIME NOT NULL,
    status VARCHAR(20) DEFAULT 'Pending',
    processed_by INT NULL,
    processed_date DATETIME NULL,
    notes TEXT NULL,
    created_by INT NULL,
    created_date DATETIME NULL,
    updated_by INT NULL,
    updated_date DATETIME NULL
);

-- Fix user_activity_log table
-- If the table doesn't exist, create it
CREATE TABLE IF NOT EXISTS user_activity_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    log_date DATETIME NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    module VARCHAR(50) NULL,
    record_id INT NULL
);

-- If the table exists but is missing columns, add them
ALTER TABLE user_activity_log
ADD COLUMN IF NOT EXISTS log_id INT AUTO_INCREMENT PRIMARY KEY,
ADD COLUMN IF NOT EXISTS message TEXT NULL,
ADD COLUMN IF NOT EXISTS log_date DATETIME NULL,
ADD COLUMN IF NOT EXISTS module VARCHAR(50) NULL,
ADD COLUMN IF NOT EXISTS record_id INT NULL;

-- Create security_log table if it doesn't exist
CREATE TABLE IF NOT EXISTS security_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    message TEXT NOT NULL,
    log_date DATETIME NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    severity VARCHAR(20) DEFAULT 'info',
    details TEXT NULL
);

-- Create error_log table if it doesn't exist
CREATE TABLE IF NOT EXISTS error_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    message TEXT NOT NULL,
    log_date DATETIME NOT NULL,
    file VARCHAR(255) NULL,
    line INT NULL,
    trace TEXT NULL,
    severity VARCHAR(20) DEFAULT 'error'
);

-- Fix audit_log table
ALTER TABLE audit_log
ADD COLUMN IF NOT EXISTS log_id INT AUTO_INCREMENT PRIMARY KEY,
ADD COLUMN IF NOT EXISTS log_date DATETIME NULL;

-- Fix login_attempts table
ALTER TABLE login_attempts
ADD COLUMN IF NOT EXISTS attempt_id INT AUTO_INCREMENT PRIMARY KEY,
ADD COLUMN IF NOT EXISTS user_agent TEXT NULL,
ADD COLUMN IF NOT EXISTS attempt_date DATETIME NULL;

-- Fix password_reset_tokens table
ALTER TABLE password_reset_tokens
ADD COLUMN IF NOT EXISTS token_id INT AUTO_INCREMENT PRIMARY KEY,
ADD COLUMN IF NOT EXISTS created_date DATETIME NULL,
ADD COLUMN IF NOT EXISTS expires_date DATETIME NULL;

-- Fix contact_messages table
ALTER TABLE contact_messages
ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) NULL,
ADD COLUMN IF NOT EXISTS response TEXT NULL,
ADD COLUMN IF NOT EXISTS responded_by INT NULL,
ADD COLUMN IF NOT EXISTS response_date DATETIME NULL;

-- Fix system_images table
ALTER TABLE system_images
ADD COLUMN IF NOT EXISTS uploaded_by INT NULL,
ADD COLUMN IF NOT EXISTS upload_date DATETIME NULL,
ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'Active';

-- We'll skip the UPDATE statements for now as they might cause errors
-- if the tables don't exist or have other constraints.
-- These updates can be performed manually after verifying the structure.

-- Commit transaction
COMMIT;

-- Display success message
SELECT 'Database structure has been updated successfully.' AS Message;
