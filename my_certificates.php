<?php
/**
 * My Certificates Page
 *
 * This file allows users to view their issued certificates.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'My Certificates';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}

// Initialize variables
$page_error = '';
$page_success = '';

// Get certificates for the current user
if ($session->isResident()) {
    // Get certificates where the user is the recipient or requester
    $sql = "SELECT c.*,
            CASE
                WHEN c.certificate_type = 'Birth' THEN CONCAT(p1.fname, ' ', p1.mname, ' ', p1.lname)
                WHEN c.certificate_type = 'Death' THEN CONCAT(p2.fname, ' ', p2.mname, ' ', p2.lname)
                WHEN c.certificate_type = 'Marriage' THEN CONCAT(p3.fname, ' ', p3.mname, ' ', p3.lname, ' & ', p4.fname, ' ', p4.mname, ' ', p4.lname)
                WHEN c.certificate_type = 'Divorce' THEN CONCAT(p5.fname, ' ', p5.mname, ' ', p5.lname, ' & ', p6.fname, ' ', p6.mname, ' ', p6.lname)
            END as name_display
            FROM certificates c
            LEFT JOIN birth_records b ON c.certificate_type = 'Birth' AND c.record_id = b.birth_id
            LEFT JOIN death_records d ON c.certificate_type = 'Death' AND c.record_id = d.death_id
            LEFT JOIN marriage_records m ON c.certificate_type = 'Marriage' AND c.record_id = m.marriage_id
            LEFT JOIN divorce_records dv ON c.certificate_type = 'Divorce' AND c.record_id = dv.divorce_id
            LEFT JOIN persons p1 ON c.certificate_type = 'Birth' AND b.person_id = p1.person_id
            LEFT JOIN persons p2 ON c.certificate_type = 'Death' AND d.person_id = p2.person_id
            LEFT JOIN persons p3 ON c.certificate_type = 'Marriage' AND m.husband_id = p3.person_id
            LEFT JOIN persons p4 ON c.certificate_type = 'Marriage' AND m.wife_id = p4.person_id
            LEFT JOIN marriage_records m2 ON dv.marriage_id = m2.marriage_id
            LEFT JOIN persons p5 ON c.certificate_type = 'Divorce' AND m2.husband_id = p5.person_id
            LEFT JOIN persons p6 ON c.certificate_type = 'Divorce' AND m2.wife_id = p6.person_id
            WHERE c.issued_to = ? OR c.issued_by = ?
            ORDER BY c.issue_date DESC";
    $certificates = $db->getRecords($sql, [$session->getUserId(), $session->getUserId()]);
} elseif ($session->isKebeleAdmin()) {
    // Get certificates for the kebele
    $sql = "SELECT c.*,
            CASE
                WHEN c.certificate_type = 'Birth' THEN CONCAT(p1.fname, ' ', p1.mname, ' ', p1.lname)
                WHEN c.certificate_type = 'Death' THEN CONCAT(p2.fname, ' ', p2.mname, ' ', p2.lname)
                WHEN c.certificate_type = 'Marriage' THEN CONCAT(p3.fname, ' ', p3.mname, ' ', p3.lname, ' & ', p4.fname, ' ', p4.mname, ' ', p4.lname)
                WHEN c.certificate_type = 'Divorce' THEN CONCAT(p5.fname, ' ', p5.mname, ' ', p5.lname, ' & ', p6.fname, ' ', p6.mname, ' ', p6.lname)
            END as name_display
            FROM certificates c
            LEFT JOIN birth_records b ON c.certificate_type = 'Birth' AND c.record_id = b.birth_id
            LEFT JOIN death_records d ON c.certificate_type = 'Death' AND c.record_id = d.death_id
            LEFT JOIN marriage_records m ON c.certificate_type = 'Marriage' AND c.record_id = m.marriage_id
            LEFT JOIN divorce_records dv ON c.certificate_type = 'Divorce' AND c.record_id = dv.divorce_id
            LEFT JOIN persons p1 ON c.certificate_type = 'Birth' AND b.person_id = p1.person_id
            LEFT JOIN persons p2 ON c.certificate_type = 'Death' AND d.person_id = p2.person_id
            LEFT JOIN persons p3 ON c.certificate_type = 'Marriage' AND m.husband_id = p3.person_id
            LEFT JOIN persons p4 ON c.certificate_type = 'Marriage' AND m.wife_id = p4.person_id
            LEFT JOIN marriage_records m2 ON dv.marriage_id = m2.marriage_id
            LEFT JOIN persons p5 ON c.certificate_type = 'Divorce' AND m2.husband_id = p5.person_id
            LEFT JOIN persons p6 ON c.certificate_type = 'Divorce' AND m2.wife_id = p6.person_id
            WHERE b.kebele_id = ? OR d.kebele_id = ? OR m.kebele_id = ? OR dv.kebele_id = ?
            ORDER BY c.issue_date DESC";
    $certificates = $db->getRecords($sql, [
        $session->getKebeleId(),
        $session->getKebeleId(),
        $session->getKebeleId(),
        $session->getKebeleId()
    ]);
} elseif ($session->isTownAdmin() || $session->isAdmin()) {
    // Get all certificates for the town
    $sql = "SELECT c.*,
            CASE
                WHEN c.certificate_type = 'Birth' THEN CONCAT(p1.fname, ' ', p1.mname, ' ', p1.lname)
                WHEN c.certificate_type = 'Death' THEN CONCAT(p2.fname, ' ', p2.mname, ' ', p2.lname)
                WHEN c.certificate_type = 'Marriage' THEN CONCAT(p3.fname, ' ', p3.mname, ' ', p3.lname, ' & ', p4.fname, ' ', p4.mname, ' ', p4.lname)
                WHEN c.certificate_type = 'Divorce' THEN CONCAT(p5.fname, ' ', p5.mname, ' ', p5.lname, ' & ', p6.fname, ' ', p6.mname, ' ', p6.lname)
            END as name_display
            FROM certificates c
            LEFT JOIN birth_records b ON c.certificate_type = 'Birth' AND c.record_id = b.birth_id
            LEFT JOIN death_records d ON c.certificate_type = 'Death' AND c.record_id = d.death_id
            LEFT JOIN marriage_records m ON c.certificate_type = 'Marriage' AND c.record_id = m.marriage_id
            LEFT JOIN divorce_records dv ON c.certificate_type = 'Divorce' AND c.record_id = dv.divorce_id
            LEFT JOIN persons p1 ON c.certificate_type = 'Birth' AND b.person_id = p1.person_id
            LEFT JOIN persons p2 ON c.certificate_type = 'Death' AND d.person_id = p2.person_id
            LEFT JOIN persons p3 ON c.certificate_type = 'Marriage' AND m.husband_id = p3.person_id
            LEFT JOIN persons p4 ON c.certificate_type = 'Marriage' AND m.wife_id = p4.person_id
            LEFT JOIN marriage_records m2 ON dv.marriage_id = m2.marriage_id
            LEFT JOIN persons p5 ON c.certificate_type = 'Divorce' AND m2.husband_id = p5.person_id
            LEFT JOIN persons p6 ON c.certificate_type = 'Divorce' AND m2.wife_id = p6.person_id
            WHERE b.town_id = ? OR d.town_id = ? OR m.town_id = ? OR dv.town_id = ?
            ORDER BY c.issue_date DESC";
    $certificates = $db->getRecords($sql, [
        $session->getTownId(),
        $session->getTownId(),
        $session->getTownId(),
        $session->getTownId()
    ]);
} else {
    $certificates = [];
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">My Certificates</h5>
            </div>
            <div class="card-body">
                <?php if (empty($certificates)): ?>
                    <div class="alert alert-info">
                        <p>No certificates found. You can request certificates for approved registrations.</p>
                        <p><a href="certificate.php" class="btn btn-primary">Request Certificate</a></p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Certificate Type</th>
                                    <th>Certificate Number</th>
                                    <th>Name</th>
                                    <th>Issue Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($certificates as $certificate): ?>
                                    <tr>
                                        <td>
                                            <?php if ($certificate['certificate_type'] === 'Birth'): ?>
                                                <span class="badge badge-primary">Birth</span>
                                            <?php elseif ($certificate['certificate_type'] === 'Death'): ?>
                                                <span class="badge badge-danger">Death</span>
                                            <?php elseif ($certificate['certificate_type'] === 'Marriage'): ?>
                                                <span class="badge badge-success">Marriage</span>
                                            <?php elseif ($certificate['certificate_type'] === 'Divorce'): ?>
                                                <span class="badge badge-warning">Divorce</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($certificate['certificate_number']); ?></td>
                                        <td><?php echo htmlspecialchars($certificate['name_display']); ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($certificate['issue_date'])); ?></td>
                                        <td>
                                            <?php if ($certificate['status'] === 'Issued'): ?>
                                                <span class="badge badge-success">Issued</span>
                                            <?php elseif ($certificate['status'] === 'Revoked'): ?>
                                                <span class="badge badge-danger">Revoked</span>
                                            <?php elseif ($certificate['status'] === 'Expired'): ?>
                                                <span class="badge badge-warning">Expired</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="certificate.php?certificate_id=<?php echo $certificate['certificate_id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fa fa-eye"></i> View
                                            </a>

                                            <button class="btn btn-sm btn-success" onclick="window.open('certificate.php?certificate_id=<?php echo $certificate['certificate_id']; ?>&print=1', '_blank')">
                                                <i class="fa fa-print"></i> Print
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Certificate Information</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <h5>About Certificates</h5>
                    <p>Certificates are official documents that provide proof of registration for vital events such as births, deaths, marriages, and divorces.</p>
                    <p>Each certificate has a unique certificate number and can be verified by the issuing authority.</p>
                    <p>Certificates can be printed for official use or shared electronically.</p>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <h5>Certificate Types</h5>
                        <ul>
                            <li><strong>Birth Certificate:</strong> Proves identity, citizenship, and family relationships</li>
                            <li><strong>Death Certificate:</strong> Required for settling estates, insurance claims, and legal matters</li>
                            <li><strong>Marriage Certificate:</strong> Proves marital status for legal and administrative purposes</li>
                            <li><strong>Divorce Certificate:</strong> Documents the legal dissolution of a marriage</li>
                        </ul>
                    </div>

                    <div class="col-md-6">
                        <h5>Certificate Status</h5>
                        <ul>
                            <li><strong>Issued:</strong> Certificate is valid and can be used for official purposes</li>
                            <li><strong>Revoked:</strong> Certificate has been invalidated due to errors or fraud</li>
                            <li><strong>Expired:</strong> Certificate is no longer valid (if applicable)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
