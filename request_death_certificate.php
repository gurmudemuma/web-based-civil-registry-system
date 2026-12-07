<?php
/**
 * Request Death Certificate — the caller's Approved death records.
 * Created 2026-12-07: resident_dashboard_fallback.php linked here but the
 * page did not exist (404).
 */
require_once 'includes/init.php';
$page_title = 'Request Death Certificate';
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}
$REQUEST_TYPE = 'death';
$LIST_TITLE = 'Request Death Certificate';
require_once 'includes/request_certificate_type.php';
