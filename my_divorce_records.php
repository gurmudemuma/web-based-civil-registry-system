<?php
/**
 * My Divorce Records — divorce records the resident registered or is a spouse in.
 * Created 2026-12-07: resident dashboards linked here but the page did not exist (404).
 */
require_once 'includes/init.php';
$page_title = 'My Divorce Records';
if (!$session->isLoggedIn() || !$session->isResident()) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';
$LIST_MODE = 'all';
$LIST_TITLE = 'My Divorce Records';
$BACK_LINK = 'resident_dashboard.php';
$SHOW_ACTIONS = false;
$RESIDENT_ONLY = true;
$GLOBALS['cvrs_only_type'] = 'divorce';
require_once 'includes/registration_list.php';
