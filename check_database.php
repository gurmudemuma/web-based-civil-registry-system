<?php
/**
 * Database Structure Check Script
 * 
 * This script checks the structure of the database tables.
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
    <title>Database Structure Check</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1, h2 { color: #333; }
        .section { margin-bottom: 30px; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .section h2 { margin-top: 0; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h1>Database Structure Check</h1>';

try {
    // Check database connection
    if (!$db) {
        throw new Exception("Database connection not available");
    }
    
    output_message("Database connection successful");
    
    // Get list of tables
    $tables_sql = "SHOW TABLES";
    $tables_result = $db->query($tables_sql);
    
    if (!$tables_result) {
        throw new Exception("Failed to get list of tables");
    }
    
    $tables = [];
    while ($row = $tables_result->fetch(PDO::FETCH_NUM)) {
        $tables[] = $row[0];
    }
    
    if (empty($tables)) {
        output_message("No tables found in the database", true);
    } else {
        output_message("Found " . count($tables) . " tables in the database");
        
        echo '<div class="section">
            <h2>Tables</h2>
            <ul>';
        foreach ($tables as $table) {
            echo '<li>' . htmlspecialchars($table) . '</li>';
        }
        echo '</ul>
        </div>';
        
        // Check structure of each table
        foreach ($tables as $table) {
            echo '<div class="section">
                <h2>Table: ' . htmlspecialchars($table) . '</h2>';
            
            // Get table structure
            $structure_sql = "DESCRIBE " . $table;
            $structure_result = $db->query($structure_sql);
            
            if (!$structure_result) {
                output_message("Failed to get structure for table: $table", true);
                continue;
            }
            
            $columns = [];
            while ($row = $structure_result->fetch(PDO::FETCH_ASSOC)) {
                $columns[] = $row;
            }
            
            if (empty($columns)) {
                output_message("No columns found for table: $table", true);
            } else {
                echo '<table>
                    <thead>
                        <tr>
                            <th>Field</th>
                            <th>Type</th>
                            <th>Null</th>
                            <th>Key</th>
                            <th>Default</th>
                            <th>Extra</th>
                        </tr>
                    </thead>
                    <tbody>';
                
                foreach ($columns as $column) {
                    echo '<tr>
                        <td>' . htmlspecialchars($column['Field']) . '</td>
                        <td>' . htmlspecialchars($column['Type']) . '</td>
                        <td>' . htmlspecialchars($column['Null']) . '</td>
                        <td>' . htmlspecialchars($column['Key']) . '</td>
                        <td>' . (isset($column['Default']) ? htmlspecialchars($column['Default']) : 'NULL') . '</td>
                        <td>' . htmlspecialchars($column['Extra']) . '</td>
                    </tr>';
                }
                
                echo '</tbody>
                </table>';
                
                // Get row count
                $count_sql = "SELECT COUNT(*) as count FROM " . $table;
                $count_result = $db->getRecord($count_sql);
                
                if ($count_result && isset($count_result['count'])) {
                    output_message("Table $table has " . $count_result['count'] . " rows");
                } else {
                    output_message("Failed to get row count for table: $table", true);
                }
            }
            
            echo '</div>';
        }
    }
    
} catch (Exception $e) {
    output_message("Error: " . $e->getMessage(), true);
}

// End HTML output
echo '</body></html>';
?>
