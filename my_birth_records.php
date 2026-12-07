<?php
/**
 * My Birth Records — birth records the resident registered or is the subject of.
 * Created 2026-12-07: resident dashboards linked here but the page did not exist (404).
 * "Mine" = registered_by = me, or I am the child / father / mother
 * (via persons.created_by, the same link resident_dashboard.php uses).
 */
require_once 'includes/init.php';
$page_title = 'My Birth Records';
if (!$session->isLoggedIn() || !$session->isResident()) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';
$LIST_MODE = 'all';
$LIST_TITLE = 'My Birth Records';
$BACK_LINK = 'resident_dashboard.php';
$SHOW_ACTIONS = false;
$RESIDENT_ONLY = true;
// registration_list.php lists all four types; restrict it to births only here.
$GLOBALS['cvrs_only_type'] = 'birth';
require_once 'includes/registration_list.php';
