<?php
/**
 * Issued Certificates — every Issued certificate in the caller's scope.
 * Created 2026-12-07: townnavbar.php linked here but the page did not exist (404).
 */
require_once 'includes/init.php';
require_once 'includes/record_helpers.php';
$page_title = 'Issued Certificates';
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin() && !$session->isKebeleAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}
$certificates = cvrs_list_certificates($db, $session);
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Issued Certificates</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="certificate_requests.php" class="btn btn-sm btn-outline-secondary"><i class="fa fa-arrow-left"></i> Back to Certificate Requests</a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light">
                    <tr><th>Certificate Number</th><th>Type</th><th>Name</th><th>Registration Number</th><th>Issue Date</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($certificates)): ?>
                        <tr><td colspan="7" class="text-center">No issued certificates found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($certificates as $c): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($c['certificate_number']); ?></td>
                            <td><?php echo htmlspecialchars($c['certificate_type']); ?></td>
                            <td><?php echo htmlspecialchars($c['name_display']); ?></td>
                            <td><?php echo htmlspecialchars($c['registration_number']); ?></td>
                            <td><?php echo !empty($c['issue_date']) ? date('Y-m-d', strtotime($c['issue_date'])) : ''; ?></td>
                            <td><?php echo htmlspecialchars($c['status']); ?></td>
                            <td>
                                <a href="view_certificate.php?cert_number=<?php echo urlencode($c['certificate_number']); ?>" class="btn btn-sm btn-info">View</a>
                                <a href="print_certificate.php?cert_number=<?php echo urlencode($c['certificate_number']); ?>" class="btn btn-sm btn-primary">Print</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_template('global_footer'); ?>
