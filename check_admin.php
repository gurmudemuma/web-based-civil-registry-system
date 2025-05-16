<?php
/**
 * Check Admin Account
 * 
 * This script checks if the admin account exists in the database and creates it if it doesn't.
 */

// Database connection parameters
$db_host = 'localhost';
$db_name = 'cvrs_db';
$db_user = 'root';
$db_pass = '';

// Set the admin username and new password
$admin_username = 'admin';
$new_password = 'admin123'; // You can change this to any password you want

// Connect to database directly
try {
    $conn = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if admin account exists
    $sql = "SELECT * FROM account WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$admin_username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px;'>";
        echo "<strong>Admin Account Found:</strong><br>";
        echo "ID: " . htmlspecialchars($admin['account_id']) . "<br>";
        echo "Username: " . htmlspecialchars($admin['username']) . "<br>";
        echo "User Type: " . htmlspecialchars($admin['user_type']) . "<br>";
        echo "Password Hash: " . htmlspecialchars($admin['password']) . "<br>";
        echo "</div>";
        
        // Update admin password to a known value
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_sql = "UPDATE account SET password = ? WHERE username = ?";
        $update_stmt = $conn->prepare($update_sql);
        $result = $update_stmt->execute([$hashed_password, $admin_username]);
        
        if ($result) {
            echo "<div style='margin-top: 15px; background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
            echo "<strong>Success!</strong> Admin password has been updated to: <strong>{$new_password}</strong>";
            echo "</div>";
        } else {
            echo "<div style='margin-top: 15px; background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px;'>";
            echo "<strong>Error!</strong> Failed to update admin password.";
            echo "</div>";
        }
    } else {
        echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px;'>";
        echo "<strong>Warning!</strong> No admin account found in the database.";
        echo "</div>";
        
        // Create admin account
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $insert_sql = "INSERT INTO account (username, password, user_type, fname, lname, is_active) 
                      VALUES (?, ?, 'admin', 'System', 'Administrator', 1)";
        $insert_stmt = $conn->prepare($insert_sql);
        $result = $insert_stmt->execute([$admin_username, $hashed_password]);
        
        if ($result) {
            echo "<div style='margin-top: 15px; background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
            echo "<strong>Success!</strong> Admin account has been created with username: <strong>{$admin_username}</strong> and password: <strong>{$new_password}</strong>";
            echo "</div>";
        } else {
            echo "<div style='margin-top: 15px; background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px;'>";
            echo "<strong>Error!</strong> Failed to create admin account.";
            echo "</div>";
        }
    }
    
    // Check if the account table exists
    $sql = "SHOW TABLES LIKE 'account'";
    $stmt = $conn->query($sql);
    $table_exists = $stmt->rowCount() > 0;
    
    echo "<div style='margin-top: 15px; background-color: " . ($table_exists ? '#dff0d8' : '#f2dede') . "; color: " . ($table_exists ? '#3c763d' : '#a94442') . "; padding: 15px; border-radius: 4px;'>";
    echo "<strong>" . ($table_exists ? 'Success!' : 'Error!') . "</strong> Account table " . ($table_exists ? 'exists' : 'does not exist') . " in the database.";
    echo "</div>";
    
    // Check database connection
    echo "<div style='margin-top: 15px; background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
    echo "<strong>Success!</strong> Connected to database: <strong>{$db_name}</strong>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px;'>";
    echo "<strong>Database Error!</strong> " . $e->getMessage();
    echo "</div>";
}

// Security reminder
echo "<div style='background-color: #fcf8e3; color: #8a6d3b; padding: 15px; border-radius: 4px; margin-top: 15px;'>";
echo "<strong>Security Notice:</strong> Remember to delete this file after use.";
echo "</div>";

// Show link to login page
echo "<div style='margin-top: 15px;'>";
echo "<a href='login_page.php' style='background-color: #337ab7; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px;'>Go to Login Page</a>";
echo "</div>";
?>
