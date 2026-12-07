<?php
/**
 * Print Certificate — print-friendly view of one Issued certificate.
 * Created 2026-12-07: resident_dashboard.php linked here
 * (?cert_number=...) but the page did not exist (404). Same lookup and
 * scope as view_certificate.php. A Revoked/Expired certificate is shown
 * with a warning and is not presented as valid for printing.
 */
require_once 'includes/init.php';
require_once 'includes/record_helpers.php';
$page_title = 'Print Certificate';
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}
$page_error = '';
$cert_data = null;
$cert_number = isset($_GET['cert_number']) ? trim($_GET['cert_number']) : '';
$cert_id = isset($_GET['certificate_id']) ? (int)$_GET['certificate_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
$found = cvrs_find_certificate($db, $session, $cert_number, $cert_id);
if (isset($found['error'])) {
    $page_error = $found['error'];
} else {
    $generator = new CertificateGenerator($db, $session, $security);
    $cert_data = $generator->getCertificate((int)$found['cert']['certificate_id']);
    if (isset($cert_data['error'])) {
        $page_error = $cert_data['error'];
        $cert_data = null;
    }
}
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<style>
@media print {
    .btn-toolbar, .no-print { display: none !important; }
    body { background: #fff; }
}
</style>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom no-print">
    <h1 class="h2">Print Certificate</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <button type="button" class="btn btn-sm btn-primary" onclick="window.print()"><i class="fa fa-print"></i> Print</button>
        <a href="my_certificates.php" class="btn btn-sm btn-outline-secondary ml-2">Back</a>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if ($cert_data): ?>
    <?php if ($cert_data['status'] !== 'Issued'): ?>
        <div class="alert alert-warning">This certificate is <strong><?php echo htmlspecialchars($cert_data['status']); ?></strong> and is not valid for printing as a current certificate.</div>
    <?php endif; ?>
    <p><strong>Certificate Number:</strong> <?php echo htmlspecialchars($cert_data['certificate_number']); ?> &nbsp; <strong>Type:</strong> <?php echo htmlspecialchars($cert_data['certificate_type']); ?> &nbsp; <strong>Name:</strong> <?php echo htmlspecialchars($found['name']); ?></p>
    <?php echo $generator->renderCertificate($cert_data); ?>
<?php endif; ?>

<?php include_template('global_footer'); ?>
