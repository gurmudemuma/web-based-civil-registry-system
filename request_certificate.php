<?php
/**
 * Request Certificate — choose which type of certificate to request.
 * Created 2026-12-07: resident_dashboard_fallback.php linked here but the
 * page did not exist (404). Each card goes to the per-type request page,
 * which lists the caller's Approved records and posts to certificate_request.php.
 */
require_once 'includes/init.php';
$page_title = 'Request Certificate';
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Request Certificate</h1>
</div>
<p class="text-muted">Choose the type of certificate. Only records that have been verified and approved can be certified.</p>

<div class="row">
    <?php foreach (['birth' => ['Birth Certificate', 'btn-success'], 'death' => ['Death Certificate', 'btn-warning'], 'marriage' => ['Marriage Certificate', 'btn-info'], 'divorce' => ['Divorce Certificate', 'btn-secondary']] as $type => $info): ?>
    <div class="col-md-3 mb-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <h5 class="card-title"><?php echo htmlspecialchars($info[0]); ?></h5>
                <a href="request_<?php echo $type; ?>_certificate.php" class="btn <?php echo $info[1]; ?> btn-block">Request <?php echo htmlspecialchars(ucfirst($type)); ?> Certificate</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<div class="card">
    <div class="card-body">
        <a href="certificate_request.php" class="btn btn-primary">All Approved Records (Request Certificate)</a>
        <a href="my_certificates.php" class="btn btn-secondary">My Certificates</a>
    </div>
</div>

<?php include_template('global_footer'); ?>
