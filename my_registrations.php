<?php
/**
 * My Registrations — all four record types the resident registered or is the subject of.
 * Created 2026-12-07: resident_dashboard.php linked here but the page did not exist (404).
 */
require_once 'includes/init.php';
$page_title = 'My Registrations';
if (!$session->isLoggedIn() || !$session->isResident()) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';
$LIST_MODE = 'all';
$LIST_TITLE = 'My Registrations';
$BACK_LINK = 'resident_dashboard.php';
$SHOW_ACTIONS = false;
$RESIDENT_ONLY = true;
require_once 'includes/registration_list.php';
