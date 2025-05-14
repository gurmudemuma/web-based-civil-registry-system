<?php
/**
 * Enhanced Logout Page
 *
 * This file handles user logout with improved security and logging.
 */

// Include system initialization
require_once 'includes/init.php';

// Check if user is logged in
if ($session->isLoggedIn()) {
    // Log user activity
    $security->logUserActivity($session->getUserId(), 'logout', 'User logged out');
    log_security_event("User logged out: " . $session->getUserName(), 'info');
    
    // Destroy session
    $session->destroy('logout');
}

// Redirect to login page
redirect('enhanced_login.php?msg=logout');
?>
