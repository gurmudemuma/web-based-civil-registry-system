<?php
/**
 * Test Password Verification
 * 
 * This script tests password verification directly.
 */

// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Password Verification Test</h1>";

// Database connection parameters
$db_host = 'localhost';
$db_name = 'cvrs_db';
$db_user = 'root';
$db_pass = '';

// Admin credentials
$admin_username = 'admin';
$admin_password = 'admin123';

// Connect to database
try {
    $conn = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
    echo "<strong>Success!</strong> Connected to database.<br>";
    echo "</div>";
    
    // Get admin account
    $sql = "SELECT * FROM account WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$admin_username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
        echo "<strong>Admin Account Found:</strong><br>";
        echo "Username: " . htmlspecialchars($user['username']) . "<br>";
        echo "User Type: " . htmlspecialchars($user['user_type']) . "<br>";
        echo "Password Hash: " . htmlspecialchars($user['password']) . "<br>";
        echo "</div>";
        
        // Test password verification
        echo "<h2>Password Verification Test</h2>";
        
        // Test with password_verify
        $result1 = password_verify($admin_password, $user['password']);
        
        // Test with MD5
        $result2 = (md5($admin_password) === $user['password']);
        
        // Test with SHA1
        $result3 = (sha1($admin_password) === $user['password']);
        
        // Test with plain text
        $result4 = ($admin_password === $user['password']);
        
        echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
        echo "<strong>Verification Results:</strong><br>";
        echo "password_verify(): " . ($result1 ? '<span style="color: green">SUCCESS</span>' : '<span style="color: red">FAILED</span>') . "<br>";
        echo "MD5: " . ($result2 ? '<span style="color: green">SUCCESS</span>' : '<span style="color: red">FAILED</span>') . "<br>";
        echo "SHA1: " . ($result3 ? '<span style="color: green">SUCCESS</span>' : '<span style="color: red">FAILED</span>') . "<br>";
        echo "Plain Text: " . ($result4 ? '<span style="color: green">SUCCESS</span>' : '<span style="color: red">FAILED</span>') . "<br>";
        echo "</div>";
        
        // Reset password with different methods
        echo "<h2>Reset Password</h2>";
        
        echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
        echo "<strong>Reset Password with Different Methods:</strong><br>";
        echo "<a href='?reset=bcrypt' style='display: inline-block; margin: 5px; padding: 5px 10px; background-color: #337ab7; color: white; text-decoration: none; border-radius: 4px;'>Reset with BCrypt</a>";
        echo "<a href='?reset=md5' style='display: inline-block; margin: 5px; padding: 5px 10px; background-color: #337ab7; color: white; text-decoration: none; border-radius: 4px;'>Reset with MD5</a>";
        echo "<a href='?reset=sha1' style='display: inline-block; margin: 5px; padding: 5px 10px; background-color: #337ab7; color: white; text-decoration: none; border-radius: 4px;'>Reset with SHA1</a>";
        echo "<a href='?reset=plain' style='display: inline-block; margin: 5px; padding: 5px 10px; background-color: #337ab7; color: white; text-decoration: none; border-radius: 4px;'>Reset with Plain Text</a>";
        echo "</div>";
        
        // Process reset request
        if (isset($_GET['reset'])) {
            $reset_method = $_GET['reset'];
            $new_hash = '';
            
            switch ($reset_method) {
                case 'bcrypt':
                    $new_hash = password_hash($admin_password, PASSWORD_BCRYPT);
                    $method_name = 'BCrypt';
                    break;
                case 'md5':
                    $new_hash = md5($admin_password);
                    $method_name = 'MD5';
                    break;
                case 'sha1':
                    $new_hash = sha1($admin_password);
                    $method_name = 'SHA1';
                    break;
                case 'plain':
                    $new_hash = $admin_password;
                    $method_name = 'Plain Text';
                    break;
                default:
                    $new_hash = password_hash($admin_password, PASSWORD_DEFAULT);
                    $method_name = 'BCrypt (Default)';
            }
            
            // Update admin password
            $update_sql = "UPDATE account SET password = ? WHERE username = ?";
            $update_stmt = $conn->prepare($update_sql);
            $result = $update_stmt->execute([$new_hash, $admin_username]);
            
            if ($result) {
                echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
                echo "<strong>Success!</strong> Admin password has been reset using $method_name.<br>";
                echo "New Password: $admin_password<br>";
                echo "New Hash: $new_hash<br>";
                echo "</div>";
            } else {
                echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
                echo "<strong>Error!</strong> Failed to reset admin password.<br>";
                echo "</div>";
            }
        }
    } else {
        echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
        echo "<strong>Error!</strong> Admin account not found.<br>";
        echo "</div>";
    }
} catch (PDOException $e) {
    echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
    echo "<strong>Database Error:</strong> " . $e->getMessage() . "<br>";
    echo "</div>";
}

// Show link to login page
echo "<div style='margin-top: 15px;'>";
echo "<a href='login_page.php' style='background-color: #337ab7; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px;'>Go to Login Page</a>";
echo "</div>";

// Security reminder
echo "<div style='background-color: #fcf8e3; color: #8a6d3b; padding: 15px; border-radius: 4px; margin-top: 15px;'>";
echo "<strong>Security Notice:</strong> Remember to delete this file after use.";
echo "</div>";
?>
