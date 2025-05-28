<?php
/**
 * Resident Dashboard
 *
 * This file displays the dashboard for residents.
 */

// Include system initialization
require_once 'includes/init.php';

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=expired');
}

// Set page title
$page_title = 'Resident Dashboard';

// Set sidebar flag
$show_sidebar = true;

// Additional CSS files
$additional_css = [
    'css/dashboard.css'
];

// Additional JavaScript files
$additional_js = [
    'js/dashboard.js'
];

// Get user ID from session
$user_id = $session->getUserId();

// Get user details
$sql = "SELECT a.*, k.kebele_name, t.town_name
        FROM account a
        LEFT JOIN kebeles k ON a.kebele_id = k.kebele_id
        LEFT JOIN towns t ON a.town_id = t.town_id
        WHERE a.account_id = ?";
$user = $db->getRecord($sql, [$user_id]);

// Get person ID associated with this user
$sql = "SELECT person_id FROM persons WHERE created_by = ?";
$person = $db->getRecord($sql, [$user_id]);
$person_id = $person ? $person['person_id'] : null;

// Get statistics
$stats = [
    'total_birth' => 0,
    'total_death' => 0,
    'total_marriage' => 0,
    'total_divorce' => 0,
    'total_certificates' => 0,
    'pending_requests' => 0
];

// Get birth registrations
if ($person_id) {
    // Check if person is a child in any birth record
    $sql = "SELECT COUNT(*) FROM birth_records WHERE child_id = ?";
    $result = $db->getRecord($sql, [$person_id]);
    if ($result) {
        $stats['total_birth'] += $result['COUNT(*)'];
    }

    // Check if person is a father in any birth record
    $sql = "SELECT COUNT(*) FROM birth_records WHERE father_id = ?";
    $result = $db->getRecord($sql, [$person_id]);
    if ($result) {
        $stats['total_birth'] += $result['COUNT(*)'];
    }

    // Check if person is a mother in any birth record
    $sql = "SELECT COUNT(*) FROM birth_records WHERE mother_id = ?";
    $result = $db->getRecord($sql, [$person_id]);
    if ($result) {
        $stats['total_birth'] += $result['COUNT(*)'];
    }

    // Get death registrations
    $sql = "SELECT COUNT(*) FROM death_records WHERE person_id = ?";
    $result = $db->getRecord($sql, [$person_id]);
    if ($result) {
        $stats['total_death'] = $result['COUNT(*)'];
    }

    // Get marriage registrations (as husband)
    $sql = "SELECT COUNT(*) FROM marriage_records WHERE husband_id = ?";
    $result = $db->getRecord($sql, [$person_id]);
    if ($result) {
        $stats['total_marriage'] += $result['COUNT(*)'];
    }

    // Get marriage registrations (as wife)
    $sql = "SELECT COUNT(*) FROM marriage_records WHERE wife_id = ?";
    $result = $db->getRecord($sql, [$person_id]);
    if ($result) {
        $stats['total_marriage'] += $result['COUNT(*)'];
    }

    // Get divorce registrations (as husband)
    $sql = "SELECT COUNT(*) FROM divorce_records WHERE husband_id = ?";
    $result = $db->getRecord($sql, [$person_id]);
    if ($result) {
        $stats['total_divorce'] += $result['COUNT(*)'];
    }

    // Get divorce registrations (as wife)
    $sql = "SELECT COUNT(*) FROM divorce_records WHERE wife_id = ?";
    $result = $db->getRecord($sql, [$person_id]);
    if ($result) {
        $stats['total_divorce'] += $result['COUNT(*)'];
    }

    // Get certificates
    $sql = "SELECT COUNT(*) FROM certificates WHERE issued_to = ?";
    $result = $db->getRecord($sql, [$person_id]);
    if ($result) {
        $stats['total_certificates'] = $result['COUNT(*)'];
    }
}

// Get recent registrations
$sql = "SELECT 'Birth' as type, b.registration_number, b.registration_date, b.status,
        CONCAT(p.first_name, ' ', p.last_name) as person_name
        FROM birth_records b
        JOIN persons p ON b.child_id = p.person_id
        WHERE b.child_id = ? OR b.father_id = ? OR b.mother_id = ?
        UNION ALL
        SELECT 'Death' as type, d.registration_number, d.registration_date, d.status,
        CONCAT(p.first_name, ' ', p.last_name) as person_name
        FROM death_records d
        JOIN persons p ON d.person_id = p.person_id
        WHERE d.person_id = ?
        UNION ALL
        SELECT 'Marriage' as type, m.registration_number, m.registration_date, m.status,
        CONCAT(p1.first_name, ' ', p1.last_name, ' & ', p2.first_name, ' ', p2.last_name) as person_name
        FROM marriage_records m
        JOIN persons p1 ON m.husband_id = p1.person_id
        JOIN persons p2 ON m.wife_id = p2.person_id
        WHERE m.husband_id = ? OR m.wife_id = ?
        UNION ALL
        SELECT 'Divorce' as type, d.registration_number, d.registration_date, d.status,
        CONCAT(p1.first_name, ' ', p1.last_name, ' & ', p2.first_name, ' ', p2.last_name) as person_name
        FROM divorce_records d
        JOIN persons p1 ON d.husband_id = p1.person_id
        JOIN persons p2 ON d.wife_id = p2.person_id
        WHERE d.husband_id = ? OR d.wife_id = ?
        ORDER BY registration_date DESC
        LIMIT 10";
$recent_registrations = $db->getRecords($sql, [
    $person_id, $person_id, $person_id,
    $person_id,
    $person_id, $person_id,
    $person_id, $person_id
]);

// Get recent certificates
$sql = "SELECT c.certificate_number, c.certificate_type, c.issue_date, c.status,
        CASE
            WHEN c.certificate_type = 'Birth' THEN CONCAT(p.first_name, ' ', p.last_name)
            WHEN c.certificate_type = 'Death' THEN CONCAT(p.first_name, ' ', p.last_name)
            WHEN c.certificate_type = 'Marriage' THEN CONCAT(p1.first_name, ' ', p1.last_name, ' & ', p2.first_name, ' ', p2.last_name)
            WHEN c.certificate_type = 'Divorce' THEN CONCAT(p1.first_name, ' ', p1.last_name, ' & ', p2.first_name, ' ', p2.last_name)
        END as person_name
        FROM certificates c
        LEFT JOIN birth_records b ON c.certificate_type = 'Birth' AND c.record_id = b.birth_id
        LEFT JOIN death_records d ON c.certificate_type = 'Death' AND c.record_id = d.death_id
        LEFT JOIN marriage_records m ON c.certificate_type = 'Marriage' AND c.record_id = m.marriage_id
        LEFT JOIN divorce_records dr ON c.certificate_type = 'Divorce' AND c.record_id = dr.divorce_id
        LEFT JOIN persons p ON (c.certificate_type = 'Birth' AND b.child_id = p.person_id) OR (c.certificate_type = 'Death' AND d.person_id = p.person_id)
        LEFT JOIN persons p1 ON (c.certificate_type = 'Marriage' AND m.husband_id = p1.person_id) OR (c.certificate_type = 'Divorce' AND dr.husband_id = p1.person_id)
        LEFT JOIN persons p2 ON (c.certificate_type = 'Marriage' AND m.wife_id = p2.person_id) OR (c.certificate_type = 'Divorce' AND dr.wife_id = p2.person_id)
        WHERE c.issued_to = ?
        ORDER BY c.issue_date DESC
        LIMIT 5";
$recent_certificates = $db->getRecords($sql, [$person_id]);

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'additional_css' => $additional_css,
    'additional_js' => $additional_js,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Welcome, <?php echo htmlspecialchars($user['fname'] . ' ' . $user['lname']); ?></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print();">
                <i class="fa fa-print"></i> Print
            </button>
        </div>
    </div>
</div>

<?php if (!$person_id): ?>
    <div class="alert alert-warning">
        <i class="fa fa-exclamation-triangle"></i> Your profile is incomplete. Please <a href="complete_profile.php" class="alert-link">complete your profile</a> to access all features.
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <i class="fa fa-info-circle"></i> You are registered in <strong><?php echo htmlspecialchars($user['kebele_name'] ?? 'Unknown Kebele'); ?></strong>, <strong><?php echo htmlspecialchars($user['town_name'] ?? 'Unknown Town'); ?></strong>.
    </div>
<?php endif; ?>

<!-- Quick Actions -->
<div class="card mt-4">
    <div class="card-header bg-light">
        <h5 class="card-title mb-0">Quick Actions</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <a href="birth_registration_form.php" class="btn btn-primary btn-block mb-3">
                    <i class="fa fa-plus-circle"></i> New Birth Registration
                </a>
            </div>
            <div class="col-md-3">
                <a href="death_registration_form.php" class="btn btn-danger btn-block mb-3">
                    <i class="fa fa-plus-circle"></i> New Death Registration
                </a>
            </div>
            <div class="col-md-3">
                <a href="marriage_registration_form.php" class="btn btn-success btn-block mb-3">
                    <i class="fa fa-plus-circle"></i> New Marriage Registration
                </a>
            </div>
            <div class="col-md-3">
                <a href="divorce_registration_form.php" class="btn btn-warning btn-block mb-3">
                    <i class="fa fa-plus-circle"></i> New Divorce Registration
                </a>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <a href="certificate_request.php" class="btn btn-info btn-block">
                    <i class="fa fa-certificate"></i> Request Certificate
                </a>
            </div>
            <div class="col-md-4">
                <a href="my_certificates.php" class="btn btn-secondary btn-block">
                    <i class="fa fa-file-text"></i> View My Certificates
                </a>
            </div>
            <div class="col-md-4">
                <a href="profile.php" class="btn btn-dark btn-block">
                    <i class="fa fa-user"></i> Update My Profile
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Dashboard Overview -->
<div class="row mt-4">
    <div class="col-md-3">
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Birth Records</h5>
            </div>
            <div class="card-body text-center">
                <div class="display-4"><?php echo $stats['total_birth']; ?></div>
                <p class="card-text">Total Records</p>
            </div>
            <div class="card-footer bg-white">
                <a href="my_birth_records.php" class="btn btn-sm btn-primary btn-block">View Details</a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card mb-3">
            <div class="card-header bg-danger text-white">
                <h5 class="card-title mb-0">Death Records</h5>
            </div>
            <div class="card-body text-center">
                <div class="display-4"><?php echo $stats['total_death']; ?></div>
                <p class="card-text">Total Records</p>
            </div>
            <div class="card-footer bg-white">
                <a href="my_death_records.php" class="btn btn-sm btn-danger btn-block">View Details</a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card mb-3">
            <div class="card-header bg-success text-white">
                <h5 class="card-title mb-0">Marriage Records</h5>
            </div>
            <div class="card-body text-center">
                <div class="display-4"><?php echo $stats['total_marriage']; ?></div>
                <p class="card-text">Total Records</p>
            </div>
            <div class="card-footer bg-white">
                <a href="my_marriage_records.php" class="btn btn-sm btn-success btn-block">View Details</a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card mb-3">
            <div class="card-header bg-warning text-white">
                <h5 class="card-title mb-0">Divorce Records</h5>
            </div>
            <div class="card-body text-center">
                <div class="display-4"><?php echo $stats['total_divorce']; ?></div>
                <p class="card-text">Total Records</p>
            </div>
            <div class="card-footer bg-white">
                <a href="my_divorce_records.php" class="btn btn-sm btn-warning btn-block">View Details</a>
            </div>
        </div>
    </div>
</div>

<!-- Recent Registrations -->
<div class="card mt-4">
    <div class="card-header bg-light">
        <h5 class="card-title mb-0">My Recent Registrations</h5>
    </div>
    <div class="card-body">
        <?php if (empty($recent_registrations)): ?>
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> You don't have any registrations yet. Use the quick actions above to create your first registration.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Registration Number</th>
                            <th>Person</th>
                            <th>Registration Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_registrations as $reg): ?>
                            <tr>
                                <td>
                                    <?php if ($reg['type'] == 'Birth'): ?>
                                        <span class="badge badge-primary">Birth</span>
                                    <?php elseif ($reg['type'] == 'Death'): ?>
                                        <span class="badge badge-danger">Death</span>
                                    <?php elseif ($reg['type'] == 'Marriage'): ?>
                                        <span class="badge badge-success">Marriage</span>
                                    <?php elseif ($reg['type'] == 'Divorce'): ?>
                                        <span class="badge badge-warning">Divorce</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($reg['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($reg['person_name']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($reg['registration_date'])); ?></td>
                                <td>
                                    <?php if ($reg['status'] == 'Pending'): ?>
                                        <span class="badge badge-warning">Pending</span>
                                    <?php elseif ($reg['status'] == 'Verified'): ?>
                                        <span class="badge badge-info">Verified</span>
                                    <?php elseif ($reg['status'] == 'Approved'): ?>
                                        <span class="badge badge-success">Approved</span>
                                    <?php elseif ($reg['status'] == 'Rejected'): ?>
                                        <span class="badge badge-danger">Rejected</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="view_<?php echo strtolower($reg['type']); ?>_record.php?reg_number=<?php echo urlencode($reg['registration_number']); ?>" class="btn btn-sm btn-info">
                                        <i class="fa fa-eye"></i> View
                                    </a>
                                    <?php if ($reg['status'] == 'Approved'): ?>
                                        <a href="certificate_request.php?type=<?php echo strtolower(urlencode($reg['type'])); ?>" class="btn btn-sm btn-success">
                                            <i class="fa fa-certificate"></i> Request Certificate
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <div class="card-footer bg-white">
        <a href="my_registrations.php" class="btn btn-primary">View All My Registrations</a>
    </div>
</div>

<!-- Recent Certificates -->
<div class="card mt-4">
    <div class="card-header bg-light">
        <h5 class="card-title mb-0">My Recent Certificates</h5>
    </div>
    <div class="card-body">
        <?php if (empty($recent_certificates)): ?>
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> You don't have any certificates yet. Once your registrations are approved, you can request certificates.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Certificate Number</th>
                            <th>Person</th>
                            <th>Issue Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_certificates as $cert): ?>
                            <tr>
                                <td>
                                    <?php if ($cert['certificate_type'] == 'Birth'): ?>
                                        <span class="badge badge-primary">Birth</span>
                                    <?php elseif ($cert['certificate_type'] == 'Death'): ?>
                                        <span class="badge badge-danger">Death</span>
                                    <?php elseif ($cert['certificate_type'] == 'Marriage'): ?>
                                        <span class="badge badge-success">Marriage</span>
                                    <?php elseif ($cert['certificate_type'] == 'Divorce'): ?>
                                        <span class="badge badge-warning">Divorce</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($cert['certificate_number']); ?></td>
                                <td><?php echo htmlspecialchars($cert['person_name']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($cert['issue_date'])); ?></td>
                                <td>
                                    <?php if ($cert['status'] == 'Issued'): ?>
                                        <span class="badge badge-success">Issued</span>
                                    <?php elseif ($cert['status'] == 'Revoked'): ?>
                                        <span class="badge badge-danger">Revoked</span>
                                    <?php elseif ($cert['status'] == 'Expired'): ?>
                                        <span class="badge badge-warning">Expired</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="view_certificate.php?cert_number=<?php echo urlencode($cert['certificate_number']); ?>" class="btn btn-sm btn-info">
                                        <i class="fa fa-eye"></i> View
                                    </a>
                                    <a href="print_certificate.php?cert_number=<?php echo urlencode($cert['certificate_number']); ?>" class="btn btn-sm btn-primary">
                                        <i class="fa fa-print"></i> Print
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <div class="card-footer bg-white">
        <a href="my_certificates.php" class="btn btn-primary">View All My Certificates</a>
    </div>
</div>

<!-- My Reports Section -->
<div class="card mt-4">
    <div class="card-header bg-info text-white">
        <h5 class="card-title mb-0">My Reports</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fa fa-child fa-3x text-primary mb-3"></i>
                        <h5>Birth Reports</h5>
                        <p class="small">View your birth registration reports</p>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="reports.php?type=birth" class="btn btn-sm btn-primary w-100">View</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fa fa-plus-square fa-3x text-danger mb-3"></i>
                        <h5>Death Reports</h5>
                        <p class="small">View your death registration reports</p>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="reports.php?type=death" class="btn btn-sm btn-danger w-100">View</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fa fa-heart fa-3x text-success mb-3"></i>
                        <h5>Marriage Reports</h5>
                        <p class="small">View your marriage registration reports</p>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="reports.php?type=marriage" class="btn btn-sm btn-success w-100">View</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fa fa-chain-broken fa-3x text-warning mb-3"></i>
                        <h5>Divorce Reports</h5>
                        <p class="small">View your divorce registration reports</p>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="reports.php?type=divorce" class="btn btn-sm btn-warning w-100">View</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer', [
    'additional_js' => $additional_js
]);
?>
