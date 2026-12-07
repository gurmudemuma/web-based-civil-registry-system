<?php
/**
 * Shared per-type certificate-request renderer (built 2026-12-07).
 * The calling page sets $REQUEST_TYPE ('birth'|'death'|'marriage'|'divorce')
 * and $LIST_TITLE, and gates login. Lists the caller's Approved records of
 * that type; each row posts to certificate_request.php, which redirects to
 * certificate.php to generate the certificate. Scope via record_helpers.
 */
require_once __DIR__ . '/record_helpers.php';

$types = cvrs_record_types();
$type = $REQUEST_TYPE;
$cfg = $types[$type];
$resident = $session->isResident();
$rows = cvrs_list_records($db, $session, $type, 'Approved', '', $resident);

include_template('global_header', [
    'page_title' => $LIST_TITLE,
    'show_sidebar' => true,
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($LIST_TITLE); ?></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="request_certificate.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-arrow-left"></i> Back to Certificate Requests
            </a>
        </div>
    </div>
</div>

<p class="text-muted">Only <strong>Approved</strong> <?php echo htmlspecialchars(strtolower($cfg['label'])); ?> records can be certified. Choose a record and request its certificate.</p>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light">
                    <tr><th>Registration Number</th><th>Name</th><th>Event Date</th><th>Registration Date</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="5" class="text-center">No approved <?php echo htmlspecialchars(strtolower($cfg['label'])); ?> records found. A record must be verified and approved before a certificate can be requested.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['registration_number']); ?></td>
                            <td><?php echo htmlspecialchars($row['name_display']); ?></td>
                            <td><?php echo !empty($row['event_date']) ? date('Y-m-d', strtotime($row['event_date'])) : ''; ?></td>
                            <td><?php echo !empty($row['registration_date']) ? date('Y-m-d', strtotime($row['registration_date'])) : ''; ?></td>
                            <td>
                                <form method="post" action="certificate_request.php" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                    <input type="hidden" name="action" value="request_certificate">
                                    <input type="hidden" name="certificate_type" value="<?php echo htmlspecialchars($type); ?>">
                                    <input type="hidden" name="record_id" value="<?php echo (int)$row['pk']; ?>">
                                    <button type="submit" class="btn btn-sm btn-primary">Request Certificate</button>
                                </form>
                                <a href="<?php echo htmlspecialchars($cfg['view']); ?>?id=<?php echo (int)$row['pk']; ?>" class="btn btn-sm btn-info">View</a>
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
