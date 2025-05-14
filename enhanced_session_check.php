<?php
/**
 * Enhanced Session Check
 *
 * This file checks if the user is logged in and has the required permissions.
 * Include this file at the beginning of pages that require authentication.
 */

// Include system initialization
require_once 'includes/init.php';

// Check if user is logged in
if (!$session->isLoggedIn()) {
    // Redirect to login page
    redirect('enhanced_login.php?msg=expired');
}

// Function to check if user has required role
function require_role($required_role) {
    global $session;

    if (!$session->checkRole($required_role)) {
        // Log unauthorized access attempt
        log_security_event("Unauthorized access attempt: User tried to access page requiring role '$required_role'", 'warning');

        // Redirect to login page
        redirect('enhanced_login.php?msg=unauthorized');
    }
}

// Function to check if user has any of the required roles
function require_any_role($required_roles) {
    global $session;

    if (!$session->checkRoles($required_roles)) {
        // Log unauthorized access attempt
        log_security_event("Unauthorized access attempt: User tried to access page requiring one of roles '" . implode(', ', $required_roles) . "'", 'warning');

        // Redirect to login page
        redirect('enhanced_login.php?msg=unauthorized');
    }
}

// Function to require admin role
function require_admin() {
    require_role(ROLE_ADMIN);
}

// Function to require town admin role
function require_town_admin() {
    require_any_role([ROLE_ADMIN, ROLE_TOWN_ADMIN]);
}

// Function to require kebele admin role
function require_kebele_admin() {
    require_any_role([ROLE_ADMIN, ROLE_TOWN_ADMIN, ROLE_KEBELE_ADMIN]);
}
?>
