<?php
/**
 * Legacy Password Reset Script
 * 
 * This script sets the admin password using MD5 hashing, which might be
 * compatible with an older version of the system.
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
    
    // Try different password hashing methods
    $password_variants = [
        'Plain Text' => $new_password,
        'MD5' => md5($new_password),
        'SHA1' => sha1($new_password),
        'MD5+Salt' => md5('salt' . $new_password),
        'SHA1+Salt' => sha1('salt' . $new_password),
        'BCrypt' => password_hash($new_password, PASSWORD_BCRYPT),
        'Default Hash' => password_hash($new_password, PASSWORD_DEFAULT)
    ];
    
    echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px;'>";
    echo "<strong>Password Variants:</strong><br>";
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse; margin-top: 10px;'>";
    echo "<tr><th>Method</th><th>Hash</th><th>Status</th></tr>";
    
    foreach ($password_variants as $method => $hash) {
        // Update the admin password with this hash
        $sql = "UPDATE account SET password = ? WHERE username = ?";
        $stmt = $conn->prepare($sql);
        $result = $stmt->execute([$hash, $admin_username]);
        $status = $stmt->rowCount() > 0 ? 'Updated' : 'Failed';
        
        echo "<tr>";
        echo "<td>" . htmlspecialchars($method) . "</td>";
        echo "<td>" . htmlspecialchars(substr($hash, 0, 30)) . "...</td>";
        echo "<td>" . $status . "</td>";
        echo "</tr>";
        
        // If the update was successful, show a message
        if ($status === 'Updated') {
            echo "</table>";
            echo "</div>";
            
            echo "<div style='margin-top: 15px; background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
            echo "<strong>Success!</strong> Admin password has been set to <strong>{$new_password}</strong> using <strong>{$method}</strong> hashing.<br>";
            echo "Please try logging in with username <strong>{$admin_username}</strong> and password <strong>{$new_password}</strong>.";
            echo "</div>";
            
            echo "<div style='margin-top: 15px; background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px;'>";
            echo "<strong>Remaining Password Variants:</strong><br>";
            echo "<table border='1' cellpadding='5' style='border-collapse: collapse; margin-top: 10px;'>";
            echo "<tr><th>Method</th><th>Hash</th><th>Status</th></tr>";
            continue;
        }
    }
    
    echo "</table>";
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
