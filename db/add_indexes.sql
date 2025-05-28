-- Add Indexes to Frequently Queried Fields
--
-- This script adds indexes to frequently queried fields to improve performance
-- Run this script after the database has been created and populated

-- Use the CVRS database
USE `cvrs_db`;

-- Indexes for persons table
ALTER TABLE `persons` ADD INDEX IF NOT EXISTS `idx_person_name` (`first_name`, `last_name`);
ALTER TABLE `persons` ADD INDEX IF NOT EXISTS `idx_person_id_number` (`id_number`);
ALTER TABLE `persons` ADD INDEX IF NOT EXISTS `idx_person_kebele` (`kebele_id`);
ALTER TABLE `persons` ADD INDEX IF NOT EXISTS `idx_person_town` (`town_id`);
ALTER TABLE `persons` ADD INDEX IF NOT EXISTS `idx_person_created_by` (`created_by`);

-- Indexes for birth_records table
ALTER TABLE `birth_records` ADD INDEX IF NOT EXISTS `idx_birth_child` (`child_id`);
ALTER TABLE `birth_records` ADD INDEX IF NOT EXISTS `idx_birth_parents` (`father_id`, `mother_id`);
ALTER TABLE `birth_records` ADD INDEX IF NOT EXISTS `idx_birth_registration` (`registration_number`);
ALTER TABLE `birth_records` ADD INDEX IF NOT EXISTS `idx_birth_date` (`date_of_birth`);
ALTER TABLE `birth_records` ADD INDEX IF NOT EXISTS `idx_birth_status_kebele` (`status`, `kebele_id`);
ALTER TABLE `birth_records` ADD INDEX IF NOT EXISTS `idx_birth_status_town` (`status`, `town_id`);
ALTER TABLE `birth_records` ADD INDEX IF NOT EXISTS `idx_birth_registered_by` (`registered_by`);

-- Indexes for death_records table
ALTER TABLE `death_records` ADD INDEX IF NOT EXISTS `idx_death_person` (`person_id`);
ALTER TABLE `death_records` ADD INDEX IF NOT EXISTS `idx_death_registration` (`registration_number`);
ALTER TABLE `death_records` ADD INDEX IF NOT EXISTS `idx_death_date` (`date_of_death`);
ALTER TABLE `death_records` ADD INDEX IF NOT EXISTS `idx_death_status_kebele` (`status`, `kebele_id`);
ALTER TABLE `death_records` ADD INDEX IF NOT EXISTS `idx_death_status_town` (`status`, `town_id`);
ALTER TABLE `death_records` ADD INDEX IF NOT EXISTS `idx_death_registered_by` (`registered_by`);

-- Indexes for marriage_records table
ALTER TABLE `marriage_records` ADD INDEX IF NOT EXISTS `idx_marriage_spouses` (`husband_id`, `wife_id`);
ALTER TABLE `marriage_records` ADD INDEX IF NOT EXISTS `idx_marriage_registration` (`registration_number`);
ALTER TABLE `marriage_records` ADD INDEX IF NOT EXISTS `idx_marriage_date` (`date_of_marriage`);
ALTER TABLE `marriage_records` ADD INDEX IF NOT EXISTS `idx_marriage_status_kebele` (`status`, `kebele_id`);
ALTER TABLE `marriage_records` ADD INDEX IF NOT EXISTS `idx_marriage_status_town` (`status`, `town_id`);
ALTER TABLE `marriage_records` ADD INDEX IF NOT EXISTS `idx_marriage_registered_by` (`registered_by`);

-- Indexes for divorce_records table
ALTER TABLE `divorce_records` ADD INDEX IF NOT EXISTS `idx_divorce_spouses` (`husband_id`, `wife_id`);
ALTER TABLE `divorce_records` ADD INDEX IF NOT EXISTS `idx_divorce_registration` (`registration_number`);
ALTER TABLE `divorce_records` ADD INDEX IF NOT EXISTS `idx_divorce_date` (`date_of_divorce`);
ALTER TABLE `divorce_records` ADD INDEX IF NOT EXISTS `idx_divorce_status_kebele` (`status`, `kebele_id`);
ALTER TABLE `divorce_records` ADD INDEX IF NOT EXISTS `idx_divorce_status_town` (`status`, `town_id`);
ALTER TABLE `divorce_records` ADD INDEX IF NOT EXISTS `idx_divorce_registered_by` (`registered_by`);

-- Indexes for certificates table
ALTER TABLE `certificates` ADD INDEX IF NOT EXISTS `idx_certificate_type_record` (`certificate_type`, `record_id`);
ALTER TABLE `certificates` ADD INDEX IF NOT EXISTS `idx_certificate_number` (`certificate_number`);
ALTER TABLE `certificates` ADD INDEX IF NOT EXISTS `idx_certificate_issued_to` (`issued_to`);
ALTER TABLE `certificates` ADD INDEX IF NOT EXISTS `idx_certificate_issued_by` (`issued_by`);
ALTER TABLE `certificates` ADD INDEX IF NOT EXISTS `idx_certificate_status` (`status`);
ALTER TABLE `certificates` ADD INDEX IF NOT EXISTS `idx_certificate_issue_date` (`issue_date`);

-- Indexes for account table
ALTER TABLE `account` ADD INDEX IF NOT EXISTS `idx_account_user_type` (`user_type`);
ALTER TABLE `account` ADD INDEX IF NOT EXISTS `idx_account_kebele` (`kebele_id`);
ALTER TABLE `account` ADD INDEX IF NOT EXISTS `idx_account_town` (`town_id`);
ALTER TABLE `account` ADD INDEX IF NOT EXISTS `idx_account_email` (`email`);
ALTER TABLE `account` ADD INDEX IF NOT EXISTS `idx_account_is_active` (`is_active`);

-- Indexes for login_attempts table
ALTER TABLE `login_attempts` ADD INDEX IF NOT EXISTS `idx_login_username` (`username`);
ALTER TABLE `login_attempts` ADD INDEX IF NOT EXISTS `idx_login_ip` (`ip_address`);
ALTER TABLE `login_attempts` ADD INDEX IF NOT EXISTS `idx_login_time` (`attempt_time`);

-- Indexes for user_activity_log table
ALTER TABLE `user_activity_log` ADD INDEX IF NOT EXISTS `idx_activity_user` (`user_id`);
ALTER TABLE `user_activity_log` ADD INDEX IF NOT EXISTS `idx_activity_type` (`activity_type`);
ALTER TABLE `user_activity_log` ADD INDEX IF NOT EXISTS `idx_activity_time` (`activity_time`);

-- Indexes for audit_log table
ALTER TABLE `audit_log` ADD INDEX IF NOT EXISTS `idx_audit_user` (`user_id`);
ALTER TABLE `audit_log` ADD INDEX IF NOT EXISTS `idx_audit_table` (`table_name`);
ALTER TABLE `audit_log` ADD INDEX IF NOT EXISTS `idx_audit_action` (`action`);
ALTER TABLE `audit_log` ADD INDEX IF NOT EXISTS `idx_audit_time` (`timestamp`);

-- Indexes for kebeles table
ALTER TABLE `kebeles` ADD INDEX IF NOT EXISTS `idx_kebele_town` (`town_id`);
ALTER TABLE `kebeles` ADD INDEX IF NOT EXISTS `idx_kebele_name` (`kebele_name`);

-- Indexes for towns table
ALTER TABLE `towns` ADD INDEX IF NOT EXISTS `idx_town_region` (`region`);
ALTER TABLE `towns` ADD INDEX IF NOT EXISTS `idx_town_name` (`town_name`);

-- Indexes for contact_messages table
ALTER TABLE `contact_messages` ADD INDEX IF NOT EXISTS `idx_contact_status` (`status`);
ALTER TABLE `contact_messages` ADD INDEX IF NOT EXISTS `idx_contact_date` (`submission_date`);

-- Indexes for system_images table
ALTER TABLE `system_images` ADD INDEX IF NOT EXISTS `idx_image_type` (`type`);
ALTER TABLE `system_images` ADD INDEX IF NOT EXISTS `idx_image_uploaded_by` (`uploaded_by`);
