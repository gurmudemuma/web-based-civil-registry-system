<?php
/**
 * Request Birth Certificate — the caller's Approved birth records.
 * Created 2026-12-07: resident_dashboard_fallback.php linked here but the
 * page did not exist (404).
 */
require_once 'includes/init.php';
$page_title = 'Request Birth Certificate';
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}
$REQUEST_TYPE = 'birth';
$LIST_TITLE = 'Request Birth Certificate';
require_once 'includes/request_certificate_type.php';
