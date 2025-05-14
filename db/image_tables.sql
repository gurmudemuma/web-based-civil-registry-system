-- Image Management Tables for Civil Vital Registration System
--
-- This script creates tables for managing system images

-- Create system_images table if it doesn't exist
CREATE TABLE IF NOT EXISTS `system_images` (
  `image_id` INT PRIMARY KEY AUTO_INCREMENT,
  `filename` VARCHAR(255) NOT NULL,
  `path` VARCHAR(255) NOT NULL,
  `type` VARCHAR(50) NOT NULL,
  `description` TEXT,
  `uploaded_by` INT NOT NULL,
  `upload_date` DATETIME NOT NULL,
  `is_active` BOOLEAN DEFAULT TRUE,
  FOREIGN KEY (uploaded_by) REFERENCES account(account_id) ON DELETE RESTRICT,
  INDEX idx_image_type (type),
  INDEX idx_image_upload_date (upload_date)
);

-- Create image_categories table if it doesn't exist
CREATE TABLE IF NOT EXISTS `image_categories` (
  `category_id` INT PRIMARY KEY AUTO_INCREMENT,
  `category_name` VARCHAR(50) NOT NULL UNIQUE,
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default image categories if they don't exist
INSERT IGNORE INTO `image_categories` (`category_name`, `description`) VALUES
('logo', 'System logos'),
('banner', 'System banners'),
('certificate_background', 'Certificate backgrounds'),
('user_avatar', 'User profile pictures'),
('other', 'Other images');

-- Create image_usage table to track where images are used
CREATE TABLE IF NOT EXISTS `image_usage` (
  `usage_id` INT PRIMARY KEY AUTO_INCREMENT,
  `image_id` INT NOT NULL,
  `entity_type` VARCHAR(50) NOT NULL,
  `entity_id` INT NOT NULL,
  `usage_type` VARCHAR(50) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (image_id) REFERENCES system_images(image_id) ON DELETE CASCADE,
  INDEX idx_image_usage (entity_type, entity_id)
);

-- Create system_settings table for image configuration if it doesn't exist
CREATE TABLE IF NOT EXISTS `system_settings` (
  `setting_id` INT PRIMARY KEY AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT,
  `setting_type` VARCHAR(50) NOT NULL,
  `description` TEXT,
  `updated_by` INT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (updated_by) REFERENCES account(account_id) ON DELETE SET NULL
);

-- Insert default image settings if they don't exist
INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`, `setting_type`, `description`) VALUES
('system_logo', 'logo/default_logo.png', 'image', 'Main system logo'),
('system_banner', 'banner/default_banner.png', 'image', 'Main system banner'),
('birth_certificate_background', 'certificate_background/birth_certificate.png', 'image', 'Background for birth certificates'),
('death_certificate_background', 'certificate_background/death_certificate.png', 'image', 'Background for death certificates'),
('marriage_certificate_background', 'certificate_background/marriage_certificate.png', 'image', 'Background for marriage certificates'),
('divorce_certificate_background', 'certificate_background/divorce_certificate.png', 'image', 'Background for divorce certificates'),
('default_user_avatar', 'user_avatar/default_avatar.png', 'image', 'Default user avatar');
