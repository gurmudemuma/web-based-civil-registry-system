<?php
/**
 * Fix Deprecated Terminology
 * 
 * This script updates deprecated terminology in the database:
 * 1. Replaces "City_admin" with "town_admin" in the account table
 * 2. Renames city_admin table to town_admin if it exists
 */

// Include system initialization
require_once 'includes/init.php';

// Check for "City_admin" user type in account table
try {
    $sql = "SELECT COUNT(*) as count FROM `account` WHERE `user_type` = 'City_admin'";
    $result = $db->getRecord($sql);
    
    if ($result && $result['count'] > 0) {
        echo "Found " . $result['count'] . " accounts with deprecated 'City_admin' user type.\n";
        
        // Update user_type from City_admin to town_admin
        $sql = "UPDATE `account` SET `user_type` = 'town_admin' WHERE `user_type` = 'City_admin'";
        $db->query($sql);
        
        echo "Updated " . $result['count'] . " accounts from 'City_admin' to 'town_admin'.\n";
    } else {
        echo "No accounts with deprecated 'City_admin' user type found.\n";
    }
} catch (Exception $e) {
    echo "Error checking for deprecated user types: " . $e->getMessage() . "\n";
}

// Check for city_admin table
try {
    $sql = "SHOW TABLES LIKE 'city_admin'";
    $result = $db->query($sql);
    
    if ($result && $result->rowCount() > 0) {
        echo "Deprecated 'city_admin' table exists.\n";
        
        // Check if town_admin table exists
        $sql = "SHOW TABLES LIKE 'town_admin'";
        $town_result = $db->query($sql);
        
        if (!$town_result || $town_result->rowCount() == 0) {
            // Create town_admin table based on city_admin structure
            $sql = "CREATE TABLE `town_admin` LIKE `city_admin`";
            $db->query($sql);
            
            // Copy data from city_admin to town_admin
            $sql = "INSERT INTO `town_admin` SELECT * FROM `city_admin`";
            $db->query($sql);
            
            echo "Created town_admin table and copied data from city_admin.\n";
        } else {
            echo "Both city_admin and town_admin tables exist.\n";
        }
        
        // Rename city_admin table to backup
        $sql = "RENAME TABLE `city_admin` TO `city_admin_backup`";
        $db->query($sql);
        
        echo "Renamed city_admin table to city_admin_backup.\n";
    } else {
        echo "No deprecated 'city_admin' table found.\n";
    }
} catch (Exception $e) {
    echo "Error checking for deprecated tables: " . $e->getMessage() . "\n";
}

// Check for "vehicle registration" in system settings
try {
    $sql = "SELECT COUNT(*) as count FROM `system_settings` WHERE `setting_value` LIKE '%vehicle registration%'";
    $result = $db->getRecord($sql);
    
    if ($result && $result['count'] > 0) {
        echo "Found " . $result['count'] . " system settings with 'vehicle registration' text.\n";
        
        // Update setting_value to replace "vehicle registration" with "Civil and vital event registration"
        $sql = "UPDATE `system_settings` SET `setting_value` = REPLACE(`setting_value`, 'vehicle registration', 'Civil and vital event registration')";
        $db->query($sql);
        
        echo "Updated system settings to use 'Civil and vital event registration'.\n";
    } else {
        echo "No system settings with 'vehicle registration' text found.\n";
    }
} catch (Exception $e) {
    echo "Error checking system settings: " . $e->getMessage() . "\n";
}
