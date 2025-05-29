<?php
/**
 * Notification Settings Processor
 * 
 * This script processes notification settings form submissions.
 */

// Include system initialization
require_once 'includes/init.php';

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}

// Get user ID
$user_id = $session->getUserId();

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('notifications.php');
}

// Check CSRF token
if (!isset($_POST['csrf_token']) || !$security->validateCsrfToken($_POST['csrf_token'])) {
    $session->setFlashMessage('Invalid CSRF token. Please try again.', 'danger');
    redirect('notifications.php');
}

try {
    // Get settings from form
    $browser_notifications = isset($_POST['browser_notifications']) ? 1 : 0;
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    $sound_notifications = isset($_POST['sound_notifications']) ? 1 : 0;
    $notification_types = isset($_POST['notification_types']) ? $_POST['notification_types'] : [];
    $notification_frequency = $_POST['notification_frequency'] ?? 'immediate';
    
    // Convert notification types array to JSON
    $notification_types_json = json_encode($notification_types);
    
    // Check if user settings exist
    $sql = "SELECT * FROM user_settings WHERE user_id = ?";
    $user_settings = $db->getRecord($sql, [$user_id]);
    
    if ($user_settings) {
        // Update existing settings
        $db->update('user_settings', [
            'browser_notifications' => $browser_notifications,
            'email_notifications' => $email_notifications,
            'sound_notifications' => $sound_notifications,
            'notification_types' => $notification_types_json,
            'notification_frequency' => $notification_frequency,
            'updated_at' => date('Y-m-d H:i:s')
        ], 'user_id = ?', [$user_id]);
    } else {
        // Create settings table if it doesn't exist
        $sql = "CREATE TABLE IF NOT EXISTS user_settings (
            setting_id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT(11) UNSIGNED NOT NULL,
            browser_notifications TINYINT(1) NOT NULL DEFAULT 1,
            email_notifications TINYINT(1) NOT NULL DEFAULT 1,
            sound_notifications TINYINT(1) NOT NULL DEFAULT 1,
            notification_types TEXT,
            notification_frequency VARCHAR(20) NOT NULL DEFAULT 'immediate',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (user_id)
        )";
        $db->query($sql);
        
        // Insert new settings
        $db->insert('user_settings', [
            'user_id' => $user_id,
            'browser_notifications' => $browser_notifications,
            'email_notifications' => $email_notifications,
            'sound_notifications' => $sound_notifications,
            'notification_types' => $notification_types_json,
            'notification_frequency' => $notification_frequency,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    // Set success message
    $session->setFlashMessage('Notification settings updated successfully.', 'success');
} catch (Exception $e) {
    // Log error
    error_log('Error updating notification settings: ' . $e->getMessage());
    
    // Set error message
    $session->setFlashMessage('Error updating notification settings: ' . $e->getMessage(), 'danger');
}

// Redirect back to notifications page
redirect('notifications.php');
?>