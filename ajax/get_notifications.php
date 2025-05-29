<?php
/**
 * AJAX Endpoint for Fetching Notifications
 * 
 * This script returns new notifications for the current user in JSON format.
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

// Get user ID
$user_id = $session->getUserId();

// Get last notification ID from request
$last_id = isset($_GET['last_id']) ? intval($_GET['last_id']) : 0;

try {
    // Get unread count
    $sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0";
    $result = $db->getRecord($sql, [$user_id]);
    $unread_count = $result ? $result['count'] : 0;
    
    // Get new notifications
    $sql = "SELECT * FROM notifications 
            WHERE user_id = ? AND notification_id > ? 
            ORDER BY created_at DESC 
            LIMIT 10";
    $notifications = $db->getRecords($sql, [$user_id, $last_id]);
    
    // Return JSON response
    echo json_encode([
        'success' => true,
        'unread_count' => $unread_count,
        'notifications' => $notifications
    ]);
} catch (Exception $e) {
    // Log error
    error_log('Error fetching notifications: ' . $e->getMessage());
    
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching notifications'
    ]);
}
?>