<?php
/**
 * Check and Fix Sessions Table
 * 
 * This script checks if the sessions table exists and creates it if needed.
 */

// Include system initialization
require_once 'includes/init.php';

// Check if sessions table exists
try {
    $sql = "SHOW TABLES LIKE 'sessions'";
    $result = $db->query($sql);
    
    if (!$result || $result->rowCount() == 0) {
        echo "Sessions table does not exist. Creating...\n";
        
        // Create sessions table
        $sql = "CREATE TABLE `sessions` (
            `session_id` VARCHAR(128) NOT NULL PRIMARY KEY,
            `session_data` TEXT NOT NULL,
            `expires` INT(11) UNSIGNED NOT NULL,
            `user_id` INT(11) UNSIGNED NULL,
            `ip_address` VARCHAR(45) NOT NULL,
            `user_agent` TEXT NOT NULL,
            `created_at` INT(11) UNSIGNED NOT NULL,
            `last_activity` INT(11) UNSIGNED NOT NULL,
            INDEX (expires),
            INDEX (user_id)
        )";
        $db->query($sql);
        
        echo "Sessions table created successfully.\n";
    } else {
        echo "Sessions table already exists.\n";
        
        // Check if sessions table has all required columns
        $required_columns = [
            'session_id', 'session_data', 'expires', 'user_id', 
            'ip_address', 'user_agent', 'created_at', 'last_activity'
        ];
        
        $missing_columns = [];
        foreach ($required_columns as $column) {
            $sql = "SHOW COLUMNS FROM `sessions` LIKE '$column'";
            $column_result = $db->query($sql);
            
            if (!$column_result || $column_result->rowCount() == 0) {
                $missing_columns[] = $column;
            }
        }
        
        if (!empty($missing_columns)) {
            echo "Sessions table is missing columns: " . implode(', ', $missing_columns) . "\n";
            
            // Add missing columns
            foreach ($missing_columns as $column) {
                switch ($column) {
                    case 'expires':
                        $sql = "ALTER TABLE `sessions` ADD COLUMN `expires` INT(11) UNSIGNED NOT NULL AFTER `session_data`";
                        break;
                    case 'user_id':
                        $sql = "ALTER TABLE `sessions` ADD COLUMN `user_id` INT(11) UNSIGNED NULL AFTER `expires`";
                        break;
                    case 'ip_address':
                        $sql = "ALTER TABLE `sessions` ADD COLUMN `ip_address` VARCHAR(45) NOT NULL AFTER `user_id`";
                        break;
                    case 'user_agent':
                        $sql = "ALTER TABLE `sessions` ADD COLUMN `user_agent` TEXT NOT NULL AFTER `ip_address`";
                        break;
                    case 'created_at':
                        $sql = "ALTER TABLE `sessions` ADD COLUMN `created_at` INT(11) UNSIGNED NOT NULL AFTER `user_agent`";
                        break;
                    case 'last_activity':
                        $sql = "ALTER TABLE `sessions` ADD COLUMN `last_activity` INT(11) UNSIGNED NOT NULL AFTER `created_at`";
                        break;
                    default:
                        $sql = "";
                }
                
                if (!empty($sql)) {
                    $db->query($sql);
                    echo "Added column '$column' to sessions table.\n";
                }
            }
            
            // Add indexes if missing
            $sql = "ALTER TABLE `sessions` ADD INDEX (expires), ADD INDEX (user_id)";
            $db->query($sql);
            
            echo "Added indexes to sessions table.\n";
        } else {
            echo "Sessions table has all required columns.\n";
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
