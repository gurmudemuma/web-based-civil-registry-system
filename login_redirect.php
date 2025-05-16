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

// Check if template system is working
$template_system_working = file_exists('templates/global_header.php') && file_exists('templates/global_footer.php');

// Always use fallback dashboards for now until template system is fixed
if ($user_type === ROLE_ADMIN && file_exists('admin_dashboard_fallback.php')) {
    $redirect_url = 'admin_dashboard_fallback.php';
}
if ($user_type === ROLE_TOWN_ADMIN && file_exists('town_dashboard_fallback.php')) {
    $redirect_url = 'town_dashboard_fallback.php';
}
if ($user_type === ROLE_KEBELE_ADMIN && file_exists('kebele_dashboard_fallback.php')) {
    $redirect_url = 'kebele_dashboard_fallback.php';
}
if ($user_type === ROLE_RESIDENT && file_exists('resident_dashboard_fallback.php')) {
    $redirect_url = 'resident_dashboard_fallback.php';
}

// Log the redirection
log_security_event("User redirected after login: {$session->getUserName()} to {$redirect_url}", 'info');

// Redirect to appropriate page
redirect($redirect_url);
exit;
?>
