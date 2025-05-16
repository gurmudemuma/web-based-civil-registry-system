<?php
/**
 * Database Connection Check
 * 
 * This script checks the database connection and displays detailed information.
 */

// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Database Connection Check</h1>";

// Step 1: Check PHP version and extensions
echo "<h2>Step 1: PHP Environment</h2>";
echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
echo "<strong>PHP Version:</strong> " . phpversion() . "<br>";
echo "<strong>PDO Available:</strong> " . (extension_loaded('pdo') ? 'Yes' : 'No') . "<br>";
echo "<strong>PDO MySQL Available:</strong> " . (extension_loaded('pdo_mysql') ? 'Yes' : 'No') . "<br>";
echo "<strong>MySQLi Available:</strong> " . (extension_loaded('mysqli') ? 'Yes' : 'No') . "<br>";
echo "</div>";

// Step 2: Check database connection parameters
echo "<h2>Step 2: Database Connection Parameters</h2>";

// Try to get parameters from config file
$config_file = 'includes/config.php';
$db_host = 'localhost';
$db_name = 'cvrs_db';
$db_user = 'root';
$db_pass = '';

if (file_exists($config_file)) {
    echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
    echo "<strong>Config File:</strong> Found at $config_file<br>";
    
    // Include the file but capture any output or errors
    ob_start();
    include $config_file;
    $output = ob_get_clean();
    
    if (defined('DB_HOST')) $db_host = DB_HOST;
    if (defined('DB_NAME')) $db_name = DB_NAME;
    if (defined('DB_USER')) $db_user = DB_USER;
    if (defined('DB_PASS')) $db_pass = DB_PASS;
    
    echo "<strong>DB_HOST:</strong> " . $db_host . "<br>";
    echo "<strong>DB_NAME:</strong> " . $db_name . "<br>";
    echo "<strong>DB_USER:</strong> " . $db_user . "<br>";
    echo "<strong>DB_PASS:</strong> " . ($db_pass ? '[Password set]' : '[Empty password]') . "<br>";
    echo "</div>";
} else {
    echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
    echo "<strong>Config File:</strong> Not found at $config_file<br>";
    echo "<strong>Using Default Parameters:</strong><br>";
    echo "DB_HOST: " . $db_host . "<br>";
    echo "DB_NAME: " . $db_name . "<br>";
    echo "DB_USER: " . $db_user . "<br>";
    echo "DB_PASS: " . ($db_pass ? '[Password set]' : '[Empty password]') . "<br>";
    echo "</div>";
}

// Step 3: Try to connect to MySQL server
echo "<h2>Step 3: MySQL Server Connection</h2>";
try {
    $conn = new PDO("mysql:host=$db_host", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
    echo "<strong>Success!</strong> Connected to MySQL server at $db_host<br>";
    echo "</div>";
    
    // Step 4: Check if database exists
    echo "<h2>Step 4: Database Check</h2>";
    $sql = "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$db_name'";
    $result = $conn->query($sql);
    
    if ($result->rowCount() > 0) {
        echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
        echo "<strong>Success!</strong> Database '$db_name' exists.<br>";
        echo "</div>";
        
        // Step 5: Connect to the database
        echo "<h2>Step 5: Database Connection</h2>";
        try {
            $db_conn = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
            $db_conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
            echo "<strong>Success!</strong> Connected to database '$db_name'.<br>";
            echo "</div>";
            
            // Step 6: Check tables
            echo "<h2>Step 6: Table Check</h2>";
            $tables = [
                'account',
                'login_attempts',
                'user_activity_log',
                'audit_log',
                'password_reset_tokens',
                'contact_messages'
            ];
            
            echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
            echo "<strong>Table Status:</strong><br>";
            echo "<table border='1' cellpadding='5' style='border-collapse: collapse; margin-top: 10px;'>";
            echo "<tr><th>Table Name</th><th>Status</th><th>Row Count</th></tr>";
            
            foreach ($tables as $table) {
                try {
                    $sql = "SELECT COUNT(*) FROM $table";
                    $stmt = $db_conn->query($sql);
                    $count = $stmt->fetchColumn();
                    echo "<tr style='background-color: #dff0d8;'>";
                    echo "<td>$table</td>";
                    echo "<td>Exists</td>";
                    echo "<td>$count</td>";
                    echo "</tr>";
                } catch (PDOException $e) {
                    echo "<tr style='background-color: #f2dede;'>";
                    echo "<td>$table</td>";
                    echo "<td>Missing</td>";
                    echo "<td>N/A</td>";
                    echo "</tr>";
                }
            }
            
            echo "</table>";
            echo "</div>";
            
            // Step 7: Check admin account
            echo "<h2>Step 7: Admin Account Check</h2>";
            try {
                $sql = "SELECT * FROM account WHERE username = 'admin'";
                $stmt = $db_conn->query($sql);
                $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($admin) {
                    echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
                    echo "<strong>Success!</strong> Admin account exists.<br>";
                    echo "<strong>Username:</strong> " . $admin['username'] . "<br>";
                    echo "<strong>User Type:</strong> " . $admin['user_type'] . "<br>";
                    echo "<strong>Password Hash:</strong> " . substr($admin['password'], 0, 20) . "...<br>";
                    echo "<strong>Is Active:</strong> " . ($admin['is_active'] ? 'Yes' : 'No') . "<br>";
                    echo "</div>";
                } else {
                    echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
                    echo "<strong>Warning!</strong> No admin account found.<br>";
                    echo "</div>";
                }
            } catch (PDOException $e) {
                echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
                echo "<strong>Error!</strong> Could not check admin account: " . $e->getMessage() . "<br>";
                echo "</div>";
            }
            
        } catch (PDOException $e) {
            echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
            echo "<strong>Error!</strong> Could not connect to database: " . $e->getMessage() . "<br>";
            echo "</div>";
        }
    } else {
        echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
        echo "<strong>Error!</strong> Database '$db_name' does not exist.<br>";
        echo "</div>";
    }
} catch (PDOException $e) {
    echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
    echo "<strong>Error!</strong> Could not connect to MySQL server: " . $e->getMessage() . "<br>";
    echo "</div>";
}

// Step 8: Check connection.php file
echo "<h2>Step 8: Connection File Check</h2>";
$connection_file = 'db/connection.php';
if (file_exists($connection_file)) {
    echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
    echo "<strong>Connection File:</strong> Found at $connection_file<br>";
    
    // Display file content
    echo "<strong>File Content:</strong><br>";
    echo "<pre style='background-color: #f5f5f5; padding: 10px; border-radius: 4px; margin-top: 10px; max-height: 300px; overflow: auto;'>";
    echo htmlspecialchars(file_get_contents($connection_file));
    echo "</pre>";
    echo "</div>";
} else {
    echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
    echo "<strong>Connection File:</strong> Not found at $connection_file<br>";
    echo "</div>";
}

// Step 9: Fix options
echo "<h2>Step 9: Fix Options</h2>";
echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
echo "<strong>Available Fixes:</strong><br>";
echo "<a href='db_fix.php' style='display: inline-block; margin-top: 10px; padding: 10px 15px; background-color: #5cb85c; color: white; text-decoration: none; border-radius: 4px;'>Run Database Fix Script</a>";
echo "</div>";
?>
