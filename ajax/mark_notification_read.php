<?php
/**
 * AJAX Endpoint for Marking Notifications as Read
 * 
 * This script marks notifications as read and returns the result in JSON format.
 */

// Include system initialization
require_once '../includes/init.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!$session->isLoggedIn()) {
    echo json_encode([
        'success' => false,
        'message' => 'User not logged in'
    ]);
    exit;
}

// Check CSRF token
if (!isset($_POST['csrf_token']) || !$security->validateCsrfToken($_POST['csrf_token'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid CSRF token'
    ]);
    exit;
}

// Get user ID
$user_id = $session->getUserId();

try {
    // Mark all as read
    if (isset($_POST['mark_all']) && $_POST['mark_all'] == 1) {
        $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";
        $db->query($sql, [$user_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'All notifications marked as read'
        ]);
    }
    // Mark single notification as read
    elseif (isset($_POST['notification_id']) && is_numeric($_POST['notification_id'])) {
        $notification_id = intval($_POST['notification_id']);
        $sql = "UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?";
        $db->query($sql, [$notification_id, $user_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Notification marked as read'
        ]);
    }
    else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid request'
        ]);
    }
} catch (Exception $e) {
    // Log error
    error_log('Error marking notification as read: ' . $e->getMessage());
    
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => 'Error marking notification as read'
    ]);
}
?>