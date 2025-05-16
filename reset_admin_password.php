<?php
/**
 * Reset Admin Password Script
 *
 * This script resets the admin password to a known value and tests password verification.
 * Run this script once to fix admin login issues, then delete it for security.
 */

// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Admin Password Reset and Verification Test</h1>";

// Include database connection
require_once 'includes/config.php';
require_once 'db/connection.php';

// Set the admin username and new password
$admin_username = 'admin';
$new_password = 'admin123'; // You can change this to any password you want

// Get the current admin account
$sql = "SELECT * FROM account WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$admin_username]);
$admin = $stmt->fetch();

if ($admin) {
    echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
    echo "<strong>Admin Account Found:</strong><br>";
    echo "Username: " . htmlspecialchars($admin['username']) . "<br>";
    echo "User Type: " . htmlspecialchars($admin['user_type']) . "<br>";
    echo "Current Password Hash: " . htmlspecialchars($admin['password']) . "<br>";
    echo "</div>";

    // Test current password with different verification methods
    echo "<h2>Testing Current Password</h2>";
    echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
    echo "<strong>Verification Results:</strong><br>";

    // Test with password_verify
    $result1 = password_verify($new_password, $admin['password']);
    echo "password_verify(): " . ($result1 ? 'SUCCESS' : 'FAILED') . "<br>";

    // Test with MD5
    $result2 = (md5($new_password) === $admin['password']);
    echo "MD5: " . ($result2 ? 'SUCCESS' : 'FAILED') . "<br>";

    // Test with SHA1
    $result3 = (sha1($new_password) === $admin['password']);
    echo "SHA1: " . ($result3 ? 'SUCCESS' : 'FAILED') . "<br>";

    // Test with plain text
    $result4 = ($new_password === $admin['password']);
    echo "Plain Text: " . ($result4 ? 'SUCCESS' : 'FAILED') . "<br>";

    echo "</div>";
}

// Generate password hash using different methods
$hash1 = password_hash($new_password, PASSWORD_DEFAULT);
$hash2 = password_hash($new_password, PASSWORD_BCRYPT);
$hash3 = md5($new_password);
$hash4 = sha1($new_password);
$hash5 = $new_password; // Plain text

echo "<h2>Available Password Hashes</h2>";
echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
echo "<strong>Available Password Hashes:</strong><br>";
echo "1. PASSWORD_DEFAULT: " . $hash1 . "<br>";
echo "2. PASSWORD_BCRYPT: " . $hash2 . "<br>";
echo "3. MD5: " . $hash3 . "<br>";
echo "4. SHA1: " . $hash4 . "<br>";
echo "5. Plain Text: " . $hash5 . "<br>";
echo "</div>";

// Default to PASSWORD_DEFAULT hash
$selected_hash = $hash1;
$hash_method = "PASSWORD_DEFAULT";

// Check if a specific hash method was requested
if (isset($_GET['hash_method'])) {
    $method = $_GET['hash_method'];
    switch ($method) {
        case 'bcrypt':
            $selected_hash = $hash2;
            $hash_method = "PASSWORD_BCRYPT";
            break;
        case 'md5':
            $selected_hash = $hash3;
            $hash_method = "MD5";
            break;
        case 'sha1':
            $selected_hash = $hash4;
            $hash_method = "SHA1";
            break;
        case 'plain':
            $selected_hash = $hash5;
            $hash_method = "Plain Text";
            break;
        default:
            $selected_hash = $hash1;
            $hash_method = "PASSWORD_DEFAULT";
    }
}

echo "<h2>Select Hash Method</h2>";
echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
echo "<strong>Select Hash Method:</strong><br>";
echo "<a href='?hash_method=default' style='display: inline-block; margin: 5px; padding: 5px 10px; background-color: " . ($_GET['hash_method'] == 'default' ? '#5cb85c' : '#337ab7') . "; color: white; text-decoration: none; border-radius: 4px;'>PASSWORD_DEFAULT</a>";
echo "<a href='?hash_method=bcrypt' style='display: inline-block; margin: 5px; padding: 5px 10px; background-color: " . ($_GET['hash_method'] == 'bcrypt' ? '#5cb85c' : '#337ab7') . "; color: white; text-decoration: none; border-radius: 4px;'>PASSWORD_BCRYPT</a>";
echo "<a href='?hash_method=md5' style='display: inline-block; margin: 5px; padding: 5px 10px; background-color: " . ($_GET['hash_method'] == 'md5' ? '#5cb85c' : '#337ab7') . "; color: white; text-decoration: none; border-radius: 4px;'>MD5</a>";
echo "<a href='?hash_method=sha1' style='display: inline-block; margin: 5px; padding: 5px 10px; background-color: " . ($_GET['hash_method'] == 'sha1' ? '#5cb85c' : '#337ab7') . "; color: white; text-decoration: none; border-radius: 4px;'>SHA1</a>";
echo "<a href='?hash_method=plain' style='display: inline-block; margin: 5px; padding: 5px 10px; background-color: " . ($_GET['hash_method'] == 'plain' ? '#5cb85c' : '#337ab7') . "; color: white; text-decoration: none; border-radius: 4px;'>Plain Text</a>";
echo "</div>";

try {
    // Start transaction
    $conn->beginTransaction();

    // Update the admin password
    $sql = "UPDATE account SET password = ? WHERE username = ? AND user_type = 'admin'";
    $stmt = $conn->prepare($sql);
    $result = $stmt->execute([$selected_hash, $admin_username]);

    // Check if the update was successful
    if ($stmt->rowCount() > 0) {
        echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
        echo "<strong>Success!</strong> Admin password has been reset to: <strong>{$new_password}</strong><br>";
        echo "Hash Method: <strong>{$hash_method}</strong><br>";
        echo "Hash Value: <strong>{$selected_hash}</strong>";
        echo "</div>";

        // Commit transaction
        $conn->commit();
    } else {
        // Try to insert a new admin user if update failed (admin might not exist)
        $sql = "INSERT INTO account (username, password, user_type, fname, lname, is_active)
                VALUES (?, ?, 'admin', 'System', 'Administrator', 1)";
        $stmt = $conn->prepare($sql);
        $result = $stmt->execute([$admin_username, $selected_hash]);

        if ($stmt->rowCount() > 0) {
            echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px;'>";
            echo "<strong>Success!</strong> New admin account created with username: <strong>{$admin_username}</strong> and password: <strong>{$new_password}</strong><br>";
            echo "Hash Method: <strong>{$hash_method}</strong><br>";
            echo "Hash Value: <strong>{$selected_hash}</strong>";
            echo "</div>";

            // Commit transaction
            $conn->commit();
        } else {
            echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px;'>";
            echo "<strong>Error!</strong> Failed to reset admin password or create new admin account.";
            echo "</div>";

            // Rollback transaction
            $conn->rollBack();
        }
    }
} catch (PDOException $e) {
    // Rollback transaction
    $conn->rollBack();

    echo "<div style='background-color: #f2dede; color: #a94442; padding: 15px; border-radius: 4px;'>";
    echo "<strong>Error!</strong> " . $e->getMessage();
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
