<?php
/**
 * Get Notifications Count
 * 
 * This script returns the count of unread notifications for the current user.
 */

// Include initialization file
require_once 'includes/init.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!$session->isLoggedIn()) {
    echo json_encode(['count' => 0]);
    exit;
}

// Get user ID
$user_id = $session->getUserId();

// Default count
$count = 0;

// Check if notifications table exists
if (isset($db) && $db->isConnected()) {
    try {
        $sql = "SHOW TABLES LIKE 'notifications'";
        $result = $db->query($sql);
        
        if ($result && $result->rowCount() > 0) {
            // Get count of unread notifications
            $sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0";
            $notification = $db->getRecord($sql, [$user_id]);
            
            if ($notification) {
                $count = (int)$notification['count'];
            }
        }
    } catch (Exception $e) {
        // Log error but don't expose to client
        log_error("Error getting notification count: " . $e->getMessage());
    }
}

// Return notification count
echo json_encode(['count' => $count]);
exit;
