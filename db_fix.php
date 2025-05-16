<?php
/**
 * Database Fix Script
 * 
 * This script checks and fixes database connection issues and creates missing tables.
 */

// Database connection parameters
$db_host = 'localhost';
$db_name = 'cvrs_db';
$db_user = 'root';
$db_pass = '';

echo "<h1>Database Connection and Structure Fix</h1>";

// Step 1: Check if MySQL server is running
echo "<h2>Step 1: Check MySQL Server</h2>";
try {
    $conn = new PDO("mysql:host=$db_host", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
    echo "<strong>Success!</strong> Connected to MySQL server.";
    echo "</div>";
} catch (PDOException $e) {
    echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px;'>";
    echo "<strong>Error!</strong> Could not connect to MySQL server: " . $e->getMessage();
    echo "</div>";
    
    echo "<div style='margin-top: 15px; background-color: #fcf8e3; color: #8a6d3b; padding: 15px; border-radius: 4px;'>";
    echo "<strong>Recommendation:</strong> Make sure the MySQL server is running. You can start it by running the following command in XAMPP Control Panel.";
    echo "</div>";
    
    exit;
}

// Step 2: Check if database exists, create if not
echo "<h2>Step 2: Check Database</h2>";
try {
    $sql = "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$db_name'";
    $result = $conn->query($sql);
    
    if ($result->rowCount() > 0) {
        echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
        echo "<strong>Success!</strong> Database '$db_name' exists.";
        echo "</div>";
    } else {
        $sql = "CREATE DATABASE $db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
        $conn->exec($sql);
        echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
        echo "<strong>Success!</strong> Database '$db_name' created.";
        echo "</div>";
    }
} catch (PDOException $e) {
    echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px;'>";
    echo "<strong>Error!</strong> Could not check or create database: " . $e->getMessage();
    echo "</div>";
    exit;
}

// Step 3: Connect to the database
echo "<h2>Step 3: Connect to Database</h2>";
try {
    $conn = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
    echo "<strong>Success!</strong> Connected to database '$db_name'.";
    echo "</div>";
} catch (PDOException $e) {
    echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px;'>";
    echo "<strong>Error!</strong> Could not connect to database: " . $e->getMessage();
    echo "</div>";
    exit;
}

// Step 4: Check and create required tables
echo "<h2>Step 4: Check and Create Required Tables</h2>";

// Define required tables
$tables = [
    'account' => "
        CREATE TABLE IF NOT EXISTS `account` (
          `account_id` INT PRIMARY KEY AUTO_INCREMENT,
          `username` VARCHAR(50) NOT NULL UNIQUE,
          `password` VARCHAR(255) NOT NULL,
          `user_type` VARCHAR(20) NOT NULL,
          `fname` VARCHAR(50),
          `lname` VARCHAR(50),
          `email` VARCHAR(100),
          `last_login` DATETIME NULL,
          `is_active` BOOLEAN DEFAULT TRUE,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ",
    'login_attempts' => "
        CREATE TABLE IF NOT EXISTS `login_attempts` (
          `id` INT PRIMARY KEY AUTO_INCREMENT,
          `username` VARCHAR(50) NOT NULL,
          `ip_address` VARCHAR(45) NOT NULL,
          `attempt_time` DATETIME NOT NULL,
          `success` BOOLEAN NOT NULL DEFAULT FALSE,
          INDEX idx_username_ip (username, ip_address),
          INDEX idx_attempt_time (attempt_time)
        )
    ",
    'user_activity_log' => "
        CREATE TABLE IF NOT EXISTS `user_activity_log` (
          `id` INT PRIMARY KEY AUTO_INCREMENT,
          `user_id` INT NOT NULL,
          `activity_type` VARCHAR(50) NOT NULL,
          `activity_details` TEXT,
          `ip_address` VARCHAR(45),
          `user_agent` TEXT,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_user_activity (user_id, activity_type, created_at)
        )
    ",
    'audit_log' => "
        CREATE TABLE IF NOT EXISTS `audit_log` (
          `id` INT PRIMARY KEY AUTO_INCREMENT,
          `user_id` INT,
          `action` VARCHAR(50) NOT NULL,
          `table_name` VARCHAR(50) NOT NULL,
          `record_id` INT,
          `old_values` TEXT,
          `new_values` TEXT,
          `ip_address` VARCHAR(45),
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_audit (user_id, action, table_name, created_at)
        )
    ",
    'password_reset_tokens' => "
        CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
          `id` INT PRIMARY KEY AUTO_INCREMENT,
          `user_id` INT NOT NULL,
          `token` VARCHAR(255) NOT NULL,
          `expires_at` DATETIME NOT NULL,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          `used` BOOLEAN DEFAULT FALSE,
          INDEX idx_token (token),
          INDEX idx_expires (expires_at)
        )
    ",
    'contact_messages' => "
        CREATE TABLE IF NOT EXISTS `contact_messages` (
          `message_id` INT PRIMARY KEY AUTO_INCREMENT,
          `name` VARCHAR(100) NOT NULL,
          `email` VARCHAR(100) NOT NULL,
          `subject` VARCHAR(200) NOT NULL,
          `message` TEXT NOT NULL,
          `submission_date` DATETIME NOT NULL,
          `status` ENUM('new','read','replied') NOT NULL DEFAULT 'new',
          INDEX idx_status (status),
          INDEX idx_submission_date (submission_date)
        )
    "
];

// Create tables
foreach ($tables as $table_name => $sql) {
    try {
        $conn->exec($sql);
        echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px; margin-bottom: 10px;'>";
        echo "<strong>Success!</strong> Table '$table_name' created or already exists.";
        echo "</div>";
    } catch (PDOException $e) {
        echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px; margin-bottom: 10px;'>";
        echo "<strong>Error!</strong> Could not create table '$table_name': " . $e->getMessage();
        echo "</div>";
    }
}

// Step 5: Check if admin account exists, create if not
echo "<h2>Step 5: Check Admin Account</h2>";
try {
    $sql = "SELECT * FROM account WHERE username = 'admin'";
    $stmt = $conn->query($sql);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
        echo "<strong>Success!</strong> Admin account exists.";
        echo "</div>";
        
        // Update admin password to a known value
        $new_password = 'admin123';
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_sql = "UPDATE account SET password = ? WHERE username = 'admin'";
        $update_stmt = $conn->prepare($update_sql);
        $result = $update_stmt->execute([$hashed_password]);
        
        if ($result) {
            echo "<div style='margin-top: 15px; background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
            echo "<strong>Success!</strong> Admin password has been reset to: <strong>$new_password</strong>";
            echo "</div>";
        }
    } else {
        // Create admin account
        $username = 'admin';
        $password = 'admin123';
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO account (username, password, user_type, fname, lname, is_active) 
                VALUES (?, ?, 'admin', 'System', 'Administrator', 1)";
        $stmt = $conn->prepare($sql);
        $result = $stmt->execute([$username, $hashed_password]);
        
        if ($result) {
            echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
            echo "<strong>Success!</strong> Admin account created with username: <strong>$username</strong> and password: <strong>$password</strong>";
            echo "</div>";
        } else {
            echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px;'>";
            echo "<strong>Error!</strong> Failed to create admin account.";
            echo "</div>";
        }
    }
} catch (PDOException $e) {
    echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px;'>";
    echo "<strong>Error!</strong> Could not check or create admin account: " . $e->getMessage();
    echo "</div>";
}

// Step 6: Summary
echo "<h2>Step 6: Summary</h2>";
echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px;'>";
echo "<strong>Database Fix Complete!</strong><br>";
echo "The database connection and structure have been checked and fixed.<br>";
echo "You should now be able to log in with the following credentials:<br>";
echo "Username: <strong>admin</strong><br>";
echo "Password: <strong>admin123</strong>";
echo "</div>";

// Show link to login page
echo "<div style='margin-top: 15px;'>";
echo "<a href='login_page.php' style='background-color: #337ab7; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px;'>Go to Login Page</a>";
echo "</div>";

// Security reminder
echo "<div style='background-color: #fcf8e3; color: #8a6d3b; padding: 15px; border-radius: 4px; margin-top: 15px;'>";
echo "<strong>Security Notice:</strong> Remember to delete this file after use.";
echo "</div>";
?>
