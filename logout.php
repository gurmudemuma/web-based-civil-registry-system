<?php
/**
 * Logout
 * 
 * This file handles user logout by destroying the session and redirecting to the login page.
 */

// Include system initialization
require_once 'includes/init.php';

// Get user ID before destroying session
$user_id = $session->getUserId();

// Log the logout action if user is logged in
if ($user_id) {
    $security->logUserActivity($user_id, 'logout', 'User logged out');
    log_security_event("User logged out: ID $user_id", 'info');
    
    // Delete all remember tokens for this user
    $session->deleteRememberTokens($user_id);
}

// Destroy the session
$session->destroy();

// Set flash message
$session->setFlashMessage('You have been logged out successfully.', 'success');

// Redirect to login page
redirect('login_page.php');
?>
