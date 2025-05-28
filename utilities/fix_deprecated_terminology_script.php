<?php
/**
 * Fix Deprecated Terminology Script
 * 
 * This script fixes deprecated terminology in the database:
 * 1. Replaces "City_admin" with "town_admin" in the account table
 * 2. Renames city_admin table to town_admin if it exists
 * 3. Replaces "vehicle registration" with "Civil and vital event registration" in system settings
 * 4. Identifies deprecated tables from the vehicle registration system
 * 
 * This is a command-line script that outputs results directly.
 */

// Database configuration
$db_host = 'localhost';
$db_name = 'cvrs_db';
$db_user = 'root';
$db_pass = '';

// Connect to database
try {
    $db = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Connected to database successfully.\n";
} catch (PDOException $e) {
    echo "Database connection failed: " . $e->getMessage() . "\n";
    exit;
}

// Function to check if a table exists
function table_exists($db, $table_name) {
    try {
        $result = $db->query("SHOW TABLES LIKE '$table_name'");
        return $result && $result->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}

echo "\n=== Fixing Deprecated Terminology ===\n\n";

// 1. Check for "City_admin" user type in account table
try {
    $sql = "SELECT COUNT(*) as count FROM `account` WHERE `user_type` = 'City_admin'";
    $stmt = $db->query($sql);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result && $result['count'] > 0) {
        echo "Found " . $result['count'] . " accounts with deprecated 'City_admin' user type.\n";
        
        // Update user_type from City_admin to town_admin
        $sql = "UPDATE `account` SET `user_type` = 'town_admin' WHERE `user_type` = 'City_admin'";
        $db->exec($sql);
        
        echo "✓ Updated " . $result['count'] . " accounts from 'City_admin' to 'town_admin'.\n";
    } else {
        echo "✓ No accounts with deprecated 'City_admin' user type found.\n";
    }
} catch (Exception $e) {
    echo "✗ Error checking for deprecated user types: " . $e->getMessage() . "\n";
}

// 2. Check for city_admin table
try {
    if (table_exists($db, 'city_admin')) {
        echo "Found deprecated 'city_admin' table.\n";
        
        // Check if town_admin table exists
        if (!table_exists($db, 'town_admin')) {
            // Create town_admin table based on city_admin structure
            $sql = "CREATE TABLE `town_admin` LIKE `city_admin`";
            $db->exec($sql);
            
            // Copy data from city_admin to town_admin
            $sql = "INSERT INTO `town_admin` SELECT * FROM `city_admin`";
            $db->exec($sql);
            
            echo "✓ Created town_admin table and copied data from city_admin.\n";
        } else {
            echo "! Both city_admin and town_admin tables exist.\n";
        }
        
        // Rename city_admin table to backup
        $sql = "RENAME TABLE `city_admin` TO `city_admin_backup`";
        $db->exec($sql);
        
        echo "✓ Renamed city_admin table to city_admin_backup.\n";
    } else {
        echo "✓ No deprecated 'city_admin' table found.\n";
    }
} catch (Exception $e) {
    echo "✗ Error checking for deprecated tables: " . $e->getMessage() . "\n";
}

// 3. Check for "vehicle registration" in system settings
try {
    if (table_exists($db, 'system_settings')) {
        $sql = "SELECT COUNT(*) as count FROM `system_settings` WHERE `setting_value` LIKE '%vehicle registration%'";
        $stmt = $db->query($sql);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && $result['count'] > 0) {
            echo "Found " . $result['count'] . " system settings with 'vehicle registration' text.\n";
            
            // Update setting_value to replace "vehicle registration" with "Civil and vital event registration"
            $sql = "UPDATE `system_settings` SET `setting_value` = REPLACE(`setting_value`, 'vehicle registration', 'Civil and vital event registration')";
            $db->exec($sql);
            
            echo "✓ Updated system settings to use 'Civil and vital event registration'.\n";
        } else {
            echo "✓ No system settings with 'vehicle registration' text found.\n";
        }
    } else {
        echo "! System settings table does not exist.\n";
    }
} catch (Exception $e) {
    echo "✗ Error checking system settings: " . $e->getMessage() . "\n";
}

// 4. Check for deprecated tables from vehicle registration system
$deprecated_tables = [
    'vehicles',
    'owners',
    'violations',
    'payments'
];

$found_deprecated_tables = [];

foreach ($deprecated_tables as $table) {
    if (table_exists($db, $table)) {
        $found_deprecated_tables[] = $table;
    }
}

if (!empty($found_deprecated_tables)) {
    echo "\nFound " . count($found_deprecated_tables) . " deprecated tables from vehicle registration system:\n";
    foreach ($found_deprecated_tables as $table) {
        echo "- $table\n";
    }
    echo "\nThese tables should be removed using the remove_deprecated_tables.php script.\n";
} else {
    echo "\n✓ No deprecated tables from vehicle registration system found.\n";
}

echo "\nDeprecated terminology fix completed.\n";
?>
