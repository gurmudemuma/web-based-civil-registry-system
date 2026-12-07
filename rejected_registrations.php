<?php
/**
 * Rejected Registrations — Rejected records of all four types, caller's scope.
 * Created 2026-12-07: townnavbar.php linked here but the page did not exist (404).
 */
require_once 'includes/init.php';
$page_title = 'Rejected Registrations';
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin() && !$session->isKebeleAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';
$LIST_MODE = 'rejected';
$LIST_TITLE = 'Rejected Registrations';
$BACK_LINK = $session->isTownAdmin() ? 'town_dashboard.php' : 'admin_dashboard.php';
$SHOW_ACTIONS = false;
$RESIDENT_ONLY = false;
require_once 'includes/registration_list.php';
