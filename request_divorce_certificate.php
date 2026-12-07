<?php
/**
 * Request Divorce Certificate — the caller's Approved divorce records.
 * Created 2026-12-07: request_certificate.php links here but the page
 * did not exist (404). (Found by the post-build link re-sweep.)
 */
require_once 'includes/init.php';
$page_title = 'Request Divorce Certificate';
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}
$REQUEST_TYPE = 'divorce';
$LIST_TITLE = 'Request Divorce Certificate';
require_once 'includes/request_certificate_type.php';
