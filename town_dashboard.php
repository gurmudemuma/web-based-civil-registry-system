<?php
/**
 * Town Admin Dashboard
 *
 * This file displays the dashboard for town administrators.
 */

// Include system initialization
require_once 'includes/init.php';

// Check if user is logged in and has town admin role
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}

// Set page title
$page_title = 'Town Admin Dashboard';

// Set sidebar flag
$show_sidebar = true;

// Additional CSS files
$additional_css = [
    'css/dashboard.css'
];

// Additional JavaScript files
$additional_js = [
    'js/chart.min.js',
    'js/dashboard.js'
];

// Get town ID from session
$town_id = $_SESSION['town_id'] ?? null;

// Get town name
$town_name = 'Unknown Town';
if ($town_id) {
    $sql = "SELECT town_name FROM towns WHERE town_id = ?";
    $town = $db->getRecord($sql, [$town_id]);
    if ($town) {
        $town_name = $town['town_name'];
    }
}

// Get statistics
$stats = [
    'pending_birth' => 0,
    'pending_death' => 0,
    'pending_marriage' => 0,
    'pending_divorce' => 0,
    'total_birth' => 0,
    'total_death' => 0,
    'total_marriage' => 0,
    'total_divorce' => 0,
    'total_certificates' => 0,
    'total_residents' => 0,
    'total_kebeles' => 0
];

// Get pending birth registrations
$sql = "SELECT COUNT(*) FROM birth_records WHERE status = 'Pending' AND town_id = ?";
$result = $db->getRecord($sql, [$town_id]);
if ($result) {
    $stats['pending_birth'] = $result['COUNT(*)'];
}

// Get pending death registrations
$sql = "SELECT COUNT(*) FROM death_records WHERE status = 'Pending' AND town_id = ?";
$result = $db->getRecord($sql, [$town_id]);
if ($result) {
    $stats['pending_death'] = $result['COUNT(*)'];
}

// Get pending marriage registrations
$sql = "SELECT COUNT(*) FROM marriage_records WHERE status = 'Pending' AND town_id = ?";
$result = $db->getRecord($sql, [$town_id]);
if ($result) {
    $stats['pending_marriage'] = $result['COUNT(*)'];
}

// Get pending divorce registrations
$sql = "SELECT COUNT(*) FROM divorce_records WHERE status = 'Pending' AND town_id = ?";
$result = $db->getRecord($sql, [$town_id]);
if ($result) {
    $stats['pending_divorce'] = $result['COUNT(*)'];
}

// Get total birth registrations
$sql = "SELECT COUNT(*) FROM birth_records WHERE town_id = ?";
$result = $db->getRecord($sql, [$town_id]);
if ($result) {
    $stats['total_birth'] = $result['COUNT(*)'];
}

// Get total death registrations
$sql = "SELECT COUNT(*) FROM death_records WHERE town_id = ?";
$result = $db->getRecord($sql, [$town_id]);
if ($result) {
    $stats['total_death'] = $result['COUNT(*)'];
}

// Get total marriage registrations
$sql = "SELECT COUNT(*) FROM marriage_records WHERE town_id = ?";
$result = $db->getRecord($sql, [$town_id]);
if ($result) {
    $stats['total_marriage'] = $result['COUNT(*)'];
}

// Get total divorce registrations
$sql = "SELECT COUNT(*) FROM divorce_records WHERE town_id = ?";
$result = $db->getRecord($sql, [$town_id]);
if ($result) {
    $stats['total_divorce'] = $result['COUNT(*)'];
}

// Get total certificates
$sql = "SELECT COUNT(*) FROM certificates c
        JOIN birth_records b ON (c.certificate_type = 'Birth' AND c.record_id = b.birth_id)
        WHERE b.town_id = ?
        UNION ALL
        SELECT COUNT(*) FROM certificates c
        JOIN death_records d ON (c.certificate_type = 'Death' AND c.record_id = d.death_id)
        WHERE d.town_id = ?
        UNION ALL
        SELECT COUNT(*) FROM certificates c
        JOIN marriage_records m ON (c.certificate_type = 'Marriage' AND c.record_id = m.marriage_id)
        WHERE m.town_id = ?
        UNION ALL
        SELECT COUNT(*) FROM certificates c
        JOIN divorce_records d ON (c.certificate_type = 'Divorce' AND c.record_id = d.divorce_id)
        WHERE d.town_id = ?";
$result = $db->getRecords($sql, [$town_id, $town_id, $town_id, $town_id]);
if ($result) {
    foreach ($result as $row) {
        $stats['total_certificates'] += $row['COUNT(*)'];
    }
}

// Get total residents
$sql = "SELECT COUNT(*) FROM account WHERE user_type = 'resident' AND town_id = ?";
$result = $db->getRecord($sql, [$town_id]);
if ($result) {
    $stats['total_residents'] = $result['COUNT(*)'];
}

// Get total kebeles
$sql = "SELECT COUNT(*) FROM kebeles WHERE town_id = ?";
$result = $db->getRecord($sql, [$town_id]);
if ($result) {
    $stats['total_kebeles'] = $result['COUNT(*)'];
}

// Get recent registrations
$sql = "SELECT 'Birth' as type, b.registration_number, b.registration_date, b.status,
        CONCAT(p.first_name, ' ', p.last_name) as person_name
        FROM birth_records b
        JOIN persons p ON b.child_id = p.person_id
        WHERE b.town_id = ?
        UNION ALL
        SELECT 'Death' as type, d.registration_number, d.registration_date, d.status,
        CONCAT(p.first_name, ' ', p.last_name) as person_name
        FROM death_records d
        JOIN persons p ON d.person_id = p.person_id
        WHERE d.town_id = ?
        UNION ALL
        SELECT 'Marriage' as type, m.registration_number, m.registration_date, m.status,
        CONCAT(p1.first_name, ' ', p1.last_name, ' & ', p2.first_name, ' ', p2.last_name) as person_name
        FROM marriage_records m
        JOIN persons p1 ON m.husband_id = p1.person_id
        JOIN persons p2 ON m.wife_id = p2.person_id
        WHERE m.town_id = ?
        UNION ALL
        SELECT 'Divorce' as type, d.registration_number, d.registration_date, d.status,
        CONCAT(p1.first_name, ' ', p1.last_name, ' & ', p2.first_name, ' ', p2.last_name) as person_name
        FROM divorce_records d
        JOIN persons p1 ON d.husband_id = p1.person_id
        JOIN persons p2 ON d.wife_id = p2.person_id
        WHERE d.town_id = ?
        ORDER BY registration_date DESC
        LIMIT 10";
$recent_registrations = $db->getRecords($sql, [$town_id, $town_id, $town_id, $town_id]);

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'additional_css' => $additional_css,
    'additional_js' => $additional_js,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($town_name); ?> Dashboard</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print();">
                <i class="fa fa-print"></i> Print
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="exportBtn">
                <i class="fa fa-download"></i> Export
            </button>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-toggle="dropdown">
            <i class="fa fa-calendar"></i> This Month
        </button>
        <div class="dropdown-menu">
            <a class="dropdown-item" href="#">This Week</a>
            <a class="dropdown-item" href="#">This Month</a>
            <a class="dropdown-item" href="#">This Year</a>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" href="#">Custom Range</a>
        </div>
    </div>
</div>

<!-- Dashboard Overview -->
<div class="row">
    <div class="col-md-3">
        <div class="card text-white bg-primary mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Pending Approvals</h6>
                        <h2 class="card-text"><?php echo $stats['pending_birth'] + $stats['pending_death'] + $stats['pending_marriage'] + $stats['pending_divorce']; ?></h2>
                    </div>
                    <i class="fa fa-clock-o fa-3x"></i>
                </div>
                <div class="mt-3">
                    <a href="pending_approvals.php" class="text-white">View Details <i class="fa fa-arrow-circle-right"></i></a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card text-white bg-success mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Total Registrations</h6>
                        <h2 class="card-text"><?php echo $stats['total_birth'] + $stats['total_death'] + $stats['total_marriage'] + $stats['total_divorce']; ?></h2>
                    </div>
                    <i class="fa fa-file-text fa-3x"></i>
                </div>
                <div class="mt-3">
                    <a href="all_registrations.php" class="text-white">View Details <i class="fa fa-arrow-circle-right"></i></a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card text-white bg-info mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Total Certificates</h6>
                        <h2 class="card-text"><?php echo $stats['total_certificates']; ?></h2>
                    </div>
                    <i class="fa fa-certificate fa-3x"></i>
                </div>
                <div class="mt-3">
                    <a href="certificate_management.php" class="text-white">View Details <i class="fa fa-arrow-circle-right"></i></a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card text-white bg-warning mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Total Residents</h6>
                        <h2 class="card-text"><?php echo $stats['total_residents']; ?></h2>
                    </div>
                    <i class="fa fa-users fa-3x"></i>
                </div>
                <div class="mt-3">
                    <a href="residents.php" class="text-white">View Details <i class="fa fa-arrow-circle-right"></i></a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Registration Types -->
<div class="row mt-4">
    <div class="col-md-3">
        <div class="card mb-3">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">Birth Registrations</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="card-text"><?php echo $stats['total_birth']; ?></h3>
                        <p class="card-text text-muted">Total Registrations</p>
                    </div>
                    <i class="fa fa-child fa-3x text-primary"></i>
                </div>
                <div class="mt-3">
                    <span class="badge badge-warning"><?php echo $stats['pending_birth']; ?> Pending</span>
                </div>
            </div>
            <div class="card-footer bg-white">
                <a href="birth_records.php" class="btn btn-sm btn-primary">Manage</a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card mb-3">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">Death Registrations</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="card-text"><?php echo $stats['total_death']; ?></h3>
                        <p class="card-text text-muted">Total Registrations</p>
                    </div>
                    <i class="fa fa-plus-square fa-3x text-danger"></i>
                </div>
                <div class="mt-3">
                    <span class="badge badge-warning"><?php echo $stats['pending_death']; ?> Pending</span>
                </div>
            </div>
            <div class="card-footer bg-white">
                <a href="death_records.php" class="btn btn-sm btn-primary">Manage</a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card mb-3">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">Marriage Registrations</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="card-text"><?php echo $stats['total_marriage']; ?></h3>
                        <p class="card-text text-muted">Total Registrations</p>
                    </div>
                    <i class="fa fa-heart fa-3x text-danger"></i>
                </div>
                <div class="mt-3">
                    <span class="badge badge-warning"><?php echo $stats['pending_marriage']; ?> Pending</span>
                </div>
            </div>
            <div class="card-footer bg-white">
                <a href="marriage_records.php" class="btn btn-sm btn-primary">Manage</a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card mb-3">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">Divorce Registrations</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="card-text"><?php echo $stats['total_divorce']; ?></h3>
                        <p class="card-text text-muted">Total Registrations</p>
                    </div>
                    <i class="fa fa-chain-broken fa-3x text-warning"></i>
                </div>
                <div class="mt-3">
                    <span class="badge badge-warning"><?php echo $stats['pending_divorce']; ?> Pending</span>
                </div>
            </div>
            <div class="card-footer bg-white">
                <a href="divorce_records.php" class="btn btn-sm btn-primary">Manage</a>
            </div>
        </div>
    </div>
</div>

<!-- Recent Registrations -->
<div class="card mt-4">
    <div class="card-header bg-light">
        <h5 class="card-title mb-0">Recent Registrations</h5>
    </div>
    <div class="card-body">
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
                    <?php if (empty($recent_registrations)): ?>
                        <tr>
                            <td colspan="6" class="text-center">No recent registrations found.</td>
                        </tr>
                    <?php else: ?>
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
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white">
        <a href="all_registrations.php" class="btn btn-primary">View All Registrations</a>
    </div>
</div>

<!-- Reports Section -->
<div class="card mt-4">
    <div class="card-header bg-info text-white">
        <h5 class="card-title mb-0">Reports & Analytics</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fa fa-bar-chart fa-3x text-primary mb-3"></i>
                        <h5>Summary Reports</h5>
                        <p class="small">View summary statistics for all registrations</p>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="reports.php?type=summary" class="btn btn-sm btn-primary w-100">View</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fa fa-child fa-3x text-success mb-3"></i>
                        <h5>Birth Reports</h5>
                        <p class="small">View detailed birth registration reports</p>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="reports.php?type=birth" class="btn btn-sm btn-success w-100">View</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fa fa-plus-square fa-3x text-danger mb-3"></i>
                        <h5>Death Reports</h5>
                        <p class="small">View detailed death registration reports</p>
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
                        <p class="small">View detailed marriage registration reports</p>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="reports.php?type=marriage" class="btn btn-sm btn-success w-100">View</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-md-3 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fa fa-chain-broken fa-3x text-warning mb-3"></i>
                        <h5>Divorce Reports</h5>
                        <p class="small">View detailed divorce registration reports</p>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="reports.php?type=divorce" class="btn btn-sm btn-warning w-100">View</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fa fa-certificate fa-3x text-info mb-3"></i>
                        <h5>Certificate Reports</h5>
                        <p class="small">View certificate issuance reports</p>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="reports.php?type=certificates" class="btn btn-sm btn-info w-100">View</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fa fa-users fa-3x text-primary mb-3"></i>
                        <h5>User Reports</h5>
                        <p class="small">View user activity reports</p>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="reports.php?type=users" class="btn btn-sm btn-primary w-100">View</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fa fa-file-pdf-o fa-3x text-danger mb-3"></i>
                        <h5>Export Reports</h5>
                        <p class="small">Generate and export reports in various formats</p>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="reports.php" class="btn btn-sm btn-danger w-100">Export</a>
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
