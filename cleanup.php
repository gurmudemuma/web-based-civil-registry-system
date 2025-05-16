<?php
/**
 * Cleanup Script
 * 
 * This script cleans up temporary files created for troubleshooting.
 */

// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Cleanup Script</h1>";

// Files to delete
$files_to_delete = [
    'test_password.php',
    'reset_admin_password.php',
    'check_db.php',
    'db_fix.php',
    'direct_password_reset.php',
    'debug_login.php',
    'legacy_password_reset.php',
    'check_admin.php',
    'cleanup.php' // This file will delete itself
];

echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
echo "<strong>Files to Delete:</strong><br>";
echo "<ul>";
foreach ($files_to_delete as $file) {
    echo "<li>" . htmlspecialchars($file) . "</li>";
}
echo "</ul>";
echo "</div>";

// Process deletion request
if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    echo "<div style='background-color: #d9edf7; color: #31708f; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
    echo "<strong>Deletion Results:</strong><br>";
    echo "<ul>";
    
    foreach ($files_to_delete as $file) {
        if (file_exists($file)) {
            if (unlink($file)) {
                echo "<li style='color: green;'>" . htmlspecialchars($file) . " - Deleted</li>";
            } else {
                echo "<li style='color: red;'>" . htmlspecialchars($file) . " - Failed to delete</li>";
            }
        } else {
            echo "<li style='color: orange;'>" . htmlspecialchars($file) . " - File not found</li>";
        }
    }
    
    echo "</ul>";
    echo "</div>";
    
    echo "<div style='background-color: #dff0d8; color: #3c763d; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
    echo "<strong>Cleanup Complete!</strong><br>";
    echo "All temporary files have been deleted.";
    echo "</div>";
} else {
    echo "<div style='background-color: #fcf8e3; color: #8a6d3b; padding: 15px; border-radius: 4px; margin-bottom: 15px;'>";
    echo "<strong>Warning!</strong><br>";
    echo "This will delete all temporary files created for troubleshooting.<br>";
    echo "Are you sure you want to proceed?";
    echo "</div>";
    
    echo "<div style='margin-top: 15px;'>";
    echo "<a href='?confirm=yes' style='background-color: #d9534f; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px;'>Yes, Delete All Files</a>";
    echo " ";
    echo "<a href='login_page.php' style='background-color: #337ab7; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px;'>No, Go to Login Page</a>";
    echo "</div>";
}
?>
