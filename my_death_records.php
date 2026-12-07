<?php
/**
 * My Death Records — death records the resident registered or is the subject of.
 * Created 2026-12-07: resident dashboards linked here but the page did not exist (404).
 */
require_once 'includes/init.php';
$page_title = 'My Death Records';
if (!$session->isLoggedIn() || !$session->isResident()) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';
$LIST_MODE = 'all';
$LIST_TITLE = 'My Death Records';
$BACK_LINK = 'resident_dashboard.php';
$SHOW_ACTIONS = false;
$RESIDENT_ONLY = true;
$GLOBALS['cvrs_only_type'] = 'death';
require_once 'includes/registration_list.php';
