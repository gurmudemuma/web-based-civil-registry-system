<?php
/**
 * Direct Add Kebele Script
 * 
 * This script directly adds a kebele to the database using raw SQL.
 */

// Include system initialization
require_once 'includes/init.php';

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to output messages
function output_message($message, $is_error = false) {
    echo '<div style="padding: 10px; margin: 10px 0; border-radius: 5px; ' . 
         ($is_error ? 'background-color: #ffdddd; color: #990000;' : 'background-color: #ddffdd; color: #009900;') . 
         '">' . $message . '</div>';
}

// Start HTML output
echo '<!DOCTYPE html>
<html>
<head>
    <title>Direct Add Kebele</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1 { color: #333; }
        .section { margin-bottom: 30px; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .section h2 { margin-top: 0; }
        pre { background-color: #f5f5f5; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>Direct Add Kebele</h1>';

try {
    // Check database connection
    if (!$db) {
        throw new Exception("Database connection not available");
    }
    
    output_message("Database connection successful");
    
    // 1. Create towns table if it doesn't exist
    $create_towns_sql = "CREATE TABLE IF NOT EXISTS towns (
        town_id INT(11) NOT NULL AUTO_INCREMENT,
        town_name VARCHAR(100) NOT NULL,
        region VARCHAR(100) DEFAULT NULL,
        zone VARCHAR(100) DEFAULT NULL,
        status ENUM('Active', 'Inactive') DEFAULT 'Active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT NULL,
        PRIMARY KEY (town_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $db->query($create_towns_sql);
    output_message("Ensured towns table exists");
    
    // 2. Add town if it doesn't exist
    $town_sql = "SELECT * FROM towns WHERE town_name = 'Addis Ababa'";
    $town = $db->getRecord($town_sql);
    
    if ($town) {
        output_message("Town 'Addis Ababa' already exists with ID: " . $town['town_id']);
        $town_id = $town['town_id'];
    } else {
        $insert_town_sql = "INSERT INTO towns (town_name, region, zone, status, created_at) 
                           VALUES ('Addis Ababa', 'Addis Ababa', 'Central', 'Active', NOW())";
        $result = $db->query($insert_town_sql);
        
        if ($result) {
            // Get the last insert ID
            $last_id_sql = "SELECT LAST_INSERT_ID() as last_id";
            $last_id_result = $db->getRecord($last_id_sql);
            $town_id = $last_id_result ? $last_id_result['last_id'] : 0;
            
            if ($town_id) {
                output_message("Town 'Addis Ababa' added successfully with ID: $town_id");
            } else {
                // Try to get the town ID by querying for it
                $town_sql = "SELECT town_id FROM towns WHERE town_name = 'Addis Ababa'";
                $town_result = $db->getRecord($town_sql);
                
                if ($town_result) {
                    $town_id = $town_result['town_id'];
                    output_message("Found Town 'Addis Ababa' with ID: $town_id after insertion");
                } else {
                    throw new Exception("Failed to get town ID after insertion");
                }
            }
        } else {
            throw new Exception("Failed to add town");
        }
    }
    
    // 3. Create kebeles table if it doesn't exist
    $create_kebeles_sql = "CREATE TABLE IF NOT EXISTS kebeles (
        kebele_id INT(11) NOT NULL AUTO_INCREMENT,
        kebele_name VARCHAR(100) NOT NULL,
        kebele_code VARCHAR(20) DEFAULT NULL,
        town_id INT(11) NOT NULL,
        description TEXT DEFAULT NULL,
        status ENUM('Active', 'Inactive') DEFAULT 'Active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT NULL,
        PRIMARY KEY (kebele_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $db->query($create_kebeles_sql);
    output_message("Ensured kebeles table exists");
    
    // 4. Add kebele if it doesn't exist
    $kebele_sql = "SELECT * FROM kebeles WHERE kebele_name = 'Bole' AND town_id = ?";
    $kebele = $db->getRecord($kebele_sql, [$town_id]);
    
    if ($kebele) {
        output_message("Kebele 'Bole' already exists with ID: " . $kebele['kebele_id']);
        $kebele_id = $kebele['kebele_id'];
    } else {
        $insert_kebele_sql = "INSERT INTO kebeles (kebele_name, kebele_code, town_id, description, status, created_at) 
                             VALUES ('Bole', 'BL001', $town_id, 'Bole is a kebele in Addis Ababa', 'Active', NOW())";
        output_message("Executing SQL: $insert_kebele_sql");
        $result = $db->query($insert_kebele_sql);
        
        if ($result) {
            // Get the last insert ID
            $last_id_sql = "SELECT LAST_INSERT_ID() as last_id";
            $last_id_result = $db->getRecord($last_id_sql);
            $kebele_id = $last_id_result ? $last_id_result['last_id'] : 0;
            
            if ($kebele_id) {
                output_message("Kebele 'Bole' added successfully with ID: $kebele_id");
            } else {
                // Try to get the kebele ID by querying for it
                $kebele_sql = "SELECT kebele_id FROM kebeles WHERE kebele_name = 'Bole' AND town_id = ?";
                $kebele_result = $db->getRecord($kebele_sql, [$town_id]);
                
                if ($kebele_result) {
                    $kebele_id = $kebele_result['kebele_id'];
                    output_message("Found Kebele 'Bole' with ID: $kebele_id after insertion");
                } else {
                    throw new Exception("Failed to get kebele ID after insertion");
                }
            }
        } else {
            throw new Exception("Failed to add kebele");
        }
    }
    
    // 5. Show all kebeles in the database
    $all_kebeles_sql = "SELECT k.kebele_id, k.kebele_name, k.kebele_code, k.town_id, t.town_name 
                        FROM kebeles k 
                        JOIN towns t ON k.town_id = t.town_id 
                        ORDER BY k.kebele_id";
    $all_kebeles = $db->getRecords($all_kebeles_sql);
    
    if ($all_kebeles) {
        echo '<div class="section"><h2>All Kebeles</h2><pre>';
        print_r($all_kebeles);
        echo '</pre></div>';
    } else {
        output_message("No kebeles found in the database", true);
    }
    
    output_message("All operations completed successfully!");
    
} catch (Exception $e) {
    output_message("Error: " . $e->getMessage(), true);
}

// End HTML output
echo '</body></html>';
?>
