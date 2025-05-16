-- Create sessions table
CREATE TABLE IF NOT EXISTS `sessions` (
  `session_id` VARCHAR(128) NOT NULL PRIMARY KEY,
  `session_data` TEXT NOT NULL,
  `expires` INT(11) UNSIGNED NOT NULL,
  `user_id` INT(11) UNSIGNED NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` TEXT NOT NULL,
  `created_at` INT(11) UNSIGNED NOT NULL,
  `last_activity` INT(11) UNSIGNED NOT NULL,
  INDEX (`expires`),
  INDEX (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
