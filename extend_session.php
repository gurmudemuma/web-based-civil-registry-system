<?php
/**
 * Extend Session
 * 
 * This script extends the user's session when called via AJAX.
 */

// Include initialization file
require_once 'includes/init.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!$session->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

// Update session last activity time
$_SESSION['last_activity'] = time();

// Update session in database if using database sessions
if (isset($db) && $db->isConnected()) {
    try {
        $sql = "UPDATE sessions SET last_activity = ? WHERE session_id = ?";
        $db->query($sql, [time(), session_id()]);
    } catch (Exception $e) {
        // Log error but don't expose to client
        log_error("Error updating session: " . $e->getMessage());
    }
}

// Return success response
echo json_encode(['success' => true, 'message' => 'Session extended successfully']);
exit;
