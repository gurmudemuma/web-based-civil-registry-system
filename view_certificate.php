<?php
/**
 * View Certificate — detail page for one Issued certificate.
 * Created 2026-12-07: resident_dashboard.php linked here
 * (?cert_number=...) but the page did not exist (404). Accepts
 * ?cert_number=, ?certificate_id= or ?id=. Scope is enforced by
 * cvrs_find_certificate(): residents see only their own certificates,
 * kebele/town staff only their kebele/town. Renders the certificate
 * through the shared CertificateGenerator.
 */
require_once 'includes/init.php';
require_once 'includes/record_helpers.php';
$page_title = 'View Certificate';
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

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Certificate Details</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="my_certificates.php" class="btn btn-sm btn-outline-secondary"><i class="fa fa-arrow-left"></i> My Certificates</a>
            <?php if ($cert_data): ?>
            <a href="print_certificate.php?cert_number=<?php echo urlencode($cert_data['certificate_number']); ?>" class="btn btn-sm btn-outline-secondary"><i class="fa fa-print"></i> Print</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if ($cert_data): ?>
    <div class="card mb-4">
        <div class="card-body">
            <p><strong>Certificate Number:</strong> <?php echo htmlspecialchars($cert_data['certificate_number']); ?></p>
            <p><strong>Type:</strong> <?php echo htmlspecialchars($cert_data['certificate_type']); ?> Certificate</p>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($found['name']); ?></p>
            <p><strong>Registration Number:</strong> <?php echo htmlspecialchars($found['record']['registration_number']); ?></p>
            <p><strong>Record Status:</strong> <?php echo htmlspecialchars($found['record']['status']); ?></p>
            <p><strong>Issue Date:</strong> <?php echo !empty($cert_data['issue_date']) ? date('Y-m-d', strtotime($cert_data['issue_date'])) : ''; ?></p>
            <p><strong>Issued By:</strong> <?php echo htmlspecialchars($cert_data['issued_by_name'] ?? ''); ?></p>
            <p><strong>Status:</strong> <?php echo htmlspecialchars($cert_data['status']); ?></p>
        </div>
    </div>
    <?php echo $generator->renderCertificate($cert_data); ?>
<?php endif; ?>

<?php include_template('global_footer'); ?>
