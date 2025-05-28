<?php
/**
 * Login Redirect Script
 *
 * This script handles redirection after successful login based on user type.
 * It checks if the appropriate dashboard files exist and redirects accordingly.
 */

// Include initialization file
require_once 'includes/init.php';

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
    exit;
}

// Get user type
$user_type = $session->getUserType();

// Set default redirect
$redirect_url = 'index.php';
$dashboard_exists = false;

// Check if template system is working
$template_system_working = file_exists('templates/global_header.php') && file_exists('templates/global_footer.php');

// Determine appropriate dashboard based on user type
switch ($user_type) {
    case ROLE_ADMIN:
        if (file_exists('admin_dashboard.php')) {
            $redirect_url = 'admin_dashboard.php';
            $dashboard_exists = true;
        } elseif (file_exists('admin_dashboard_fallback.php')) {
            $redirect_url = 'admin_dashboard_fallback.php';
            $dashboard_exists = true;
        }
        break;
    case ROLE_TOWN_ADMIN:
        if (file_exists('town_dashboard.php')) {
            $redirect_url = 'town_dashboard.php';
            $dashboard_exists = true;
        } elseif (file_exists('town_dashboard_fallback.php')) {
            $redirect_url = 'town_dashboard_fallback.php';
            $dashboard_exists = true;
        }
        break;
    case ROLE_KEBELE_ADMIN:
        if (file_exists('kebele_dashboard.php')) {
            $redirect_url = 'kebele_dashboard.php';
            $dashboard_exists = true;
        } elseif (file_exists('kebele_dashboard_fallback.php')) {
            $redirect_url = 'kebele_dashboard_fallback.php';
            $dashboard_exists = true;
        }
        break;
    case ROLE_RESIDENT:
        if (file_exists('resident_dashboard.php')) {
            $redirect_url = 'resident_dashboard.php';
            $dashboard_exists = true;
        } elseif (file_exists('resident_dashboard_fallback.php')) {
            $redirect_url = 'resident_dashboard_fallback.php';
            $dashboard_exists = true;
        }
        break;
    default:
        $redirect_url = 'index.php';
}

// Log the redirection with detailed information
$user_id = $session->getUserId();
$username = $session->getUserName();
$redirect_info = [
    'user_id' => $user_id,
    'username' => $username,
    'user_type' => $user_type,
    'redirect_url' => $redirect_url,
    'dashboard_exists' => $dashboard_exists,
    'template_system_working' => $template_system_working,
    'ip_address' => $_SERVER['REMOTE_ADDR'],
    'user_agent' => $_SERVER['HTTP_USER_AGENT'],
    'session_id' => session_id(),
    'timestamp' => date('Y-m-d H:i:s')
];
log_security_event("User redirected after login: {$username} (type: {$user_type}) to {$redirect_url}", 'info', $redirect_info);

// Add debug information if in development mode
if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
    // Write to error log for debugging
    error_log("Login redirect: User {$session->getUserName()} (type: {$user_type}) redirected to {$redirect_url}");
    error_log("Session data: " . print_r($_SESSION, true));
    error_log("User is logged in: " . ($session->isLoggedIn() ? 'Yes' : 'No'));

    // Check if the target file exists
    if (!file_exists($redirect_url)) {
        error_log("Warning: Redirect target file {$redirect_url} does not exist!");

        // Fallback to index.php if the target doesn't exist
        $redirect_url = 'index.php';
    }
}

// Force session data to be written
session_write_close();
session_start();

// Redirect to appropriate page
redirect($redirect_url);
exit;
?>
