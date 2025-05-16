<?php
/**
 * Direct Password Reset Script
 * 
 * This script directly updates the admin password in the database.
 * It uses a direct SQL update to set the password to a known value.
 * This is a temporary solution for login issues.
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
    
    // Hash the password using PHP's password_hash function
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update the admin password
    $sql = "UPDATE account SET password = ? WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $result = $stmt->execute([$hashed_password, $admin_username]);
    
    // Check if the update was successful
    if ($stmt->rowCount() > 0) {
        echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
        echo "<strong>Success!</strong> Admin password has been reset to: <strong>{$new_password}</strong>";
        echo "</div>";
    } else {
        // Try to insert a new admin user if update failed (admin might not exist)
        $sql = "INSERT INTO account (username, password, user_type, fname, lname) 
                VALUES (?, ?, 'admin', 'System', 'Administrator')";
        $stmt = $conn->prepare($sql);
        $result = $stmt->execute([$admin_username, $hashed_password]);
        
        if ($stmt->rowCount() > 0) {
            echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
            echo "<strong>Success!</strong> New admin account created with username: <strong>{$admin_username}</strong> and password: <strong>{$new_password}</strong>";
            echo "</div>";
        } else {
            echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px;'>";
            echo "<strong>Error!</strong> Failed to reset admin password or create new admin account.";
            echo "</div>";
        }
    }
    
    // Show the current admin accounts in the database
    $sql = "SELECT account_id, username, user_type, password FROM account WHERE user_type = 'admin'";
    $stmt = $conn->query($sql);
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($admins) > 0) {
        echo "<div style='margin-top: 15px; background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px;'>";
        echo "<strong>Admin Accounts in Database:</strong><br>";
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse; margin-top: 10px;'>";
        echo "<tr><th>ID</th><th>Username</th><th>User Type</th><th>Password Hash (first 20 chars)</th></tr>";
        
        foreach ($admins as $admin) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($admin['account_id']) . "</td>";
            echo "<td>" . htmlspecialchars($admin['username']) . "</td>";
            echo "<td>" . htmlspecialchars($admin['user_type']) . "</td>";
            echo "<td>" . htmlspecialchars(substr($admin['password'], 0, 20)) . "...</td>";
            echo "</tr>";
        }
        
        echo "</table>";
        echo "</div>";
    } else {
        echo "<div style='margin-top: 15px; background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px;'>";
        echo "<strong>Warning!</strong> No admin accounts found in the database.";
        echo "</div>";
    }
    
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
