<?php
/**
 * All Registrations — every record of all four types in the caller's scope.
 * Created 2026-12-07: town_dashboard.php, kebele_dashboard.php linked here
 * but the page did not exist (404).
 */
require_once 'includes/init.php';
$page_title = 'All Registrations';
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin() && !$session->isKebeleAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';
$LIST_MODE = 'all';
$LIST_TITLE = 'All Registrations';
$BACK_LINK = $session->isTownAdmin() ? 'town_dashboard.php' : ($session->isKebeleAdmin() ? 'kebele_dashboard.php' : 'admin_dashboard.php');
$SHOW_ACTIONS = false;
$RESIDENT_ONLY = false;
require_once 'includes/registration_list.php';
