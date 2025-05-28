<?php
/**
 * Kebele Reports
 *
 * This file allows kebele admins to generate reports for their kebele.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Kebele Reports';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and is a kebele admin
if (!$session->isLoggedIn() || !$session->isKebeleAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$page_success = '';
$kebele_id = $session->getKebeleId();
$report_type = isset($_GET['type']) ? $_GET['type'] : 'summary';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01'); // First day of current month
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d'); // Current date
$report_data = [];

// Get kebele information
$sql = "SELECT k.*, t.town_name
        FROM kebeles k
        JOIN towns t ON k.town_id = t.town_id
        WHERE k.kebele_id = ?";
$kebele = $db->getRecord($sql, [$kebele_id]);

// Generate report based on type
if ($report_type === 'summary') {
    // Summary report
    
    // Get total residents
    $sql = "SELECT COUNT(*) as count FROM persons WHERE kebele_id = ? AND status = 'Active'";
    $total_residents = $db->getRecord($sql, [$kebele_id])['count'];
    
    // Get total birth records
    $sql = "SELECT COUNT(*) as count FROM birth_records WHERE kebele_id = ?";
    $total_births = $db->getRecord($sql, [$kebele_id])['count'];
    
    // Get total death records
    $sql = "SELECT COUNT(*) as count FROM death_records WHERE kebele_id = ?";
    $total_deaths = $db->getRecord($sql, [$kebele_id])['count'];
    
    // Get total marriage records
    $sql = "SELECT COUNT(*) as count FROM marriage_records WHERE kebele_id = ?";
    $total_marriages = $db->getRecord($sql, [$kebele_id])['count'];
    
    // Get total divorce records
    $sql = "SELECT COUNT(*) as count FROM divorce_records WHERE kebele_id = ?";
    $total_divorces = $db->getRecord($sql, [$kebele_id])['count'];
    
    // Get total certificates
    $sql = "SELECT COUNT(*) as count FROM certificates c
            LEFT JOIN birth_records b ON c.certificate_type = 'birth' AND c.record_id = b.birth_id
            LEFT JOIN death_records d ON c.certificate_type = 'death' AND c.record_id = d.death_id
            LEFT JOIN marriage_records m ON c.certificate_type = 'marriage' AND c.record_id = m.marriage_id
            LEFT JOIN divorce_records dv ON c.certificate_type = 'divorce' AND c.record_id = dv.divorce_id
            WHERE b.kebele_id = ? OR d.kebele_id = ? OR m.kebele_id = ? OR dv.kebele_id = ?";
    $total_certificates = $db->getRecord($sql, [$kebele_id, $kebele_id, $kebele_id, $kebele_id])['count'];
    
    // Get pending verifications
    $sql = "SELECT COUNT(*) as count FROM birth_records WHERE kebele_id = ? AND status = 'Pending'";
    $pending_births = $db->getRecord($sql, [$kebele_id])['count'];
    
    $sql = "SELECT COUNT(*) as count FROM death_records WHERE kebele_id = ? AND status = 'Pending'";
    $pending_deaths = $db->getRecord($sql, [$kebele_id])['count'];
    
    $sql = "SELECT COUNT(*) as count FROM marriage_records WHERE kebele_id = ? AND status = 'Pending'";
    $pending_marriages = $db->getRecord($sql, [$kebele_id])['count'];
    
    $sql = "SELECT COUNT(*) as count FROM divorce_records WHERE kebele_id = ? AND status = 'Pending'";
    $pending_divorces = $db->getRecord($sql, [$kebele_id])['count'];
    
    $total_pending = $pending_births + $pending_deaths + $pending_marriages + $pending_divorces;
    
    // Get gender distribution
    $sql = "SELECT gender, COUNT(*) as count FROM persons WHERE kebele_id = ? AND status = 'Active' GROUP BY gender";
    $gender_distribution = $db->getRecords($sql, [$kebele_id]);
    
    // Prepare report data
    $report_data = [
        'total_residents' => $total_residents,
        'total_births' => $total_births,
        'total_deaths' => $total_deaths,
        'total_marriages' => $total_marriages,
        'total_divorces' => $total_divorces,
        'total_certificates' => $total_certificates,
        'total_pending' => $total_pending,
        'gender_distribution' => $gender_distribution
    ];
} elseif ($report_type === 'birth') {
    // Birth records report
    $sql = "SELECT b.*, p.fname, p.mname, p.lname, p.gender, p.nationality,
            f.fname as father_fname, f.mname as father_mname, f.lname as father_lname,
            m.fname as mother_fname, m.mname as mother_mname, m.lname as mother_lname,
            a.username as registered_by_username
            FROM birth_records b
            JOIN persons p ON b.person_id = p.person_id
            LEFT JOIN persons f ON b.father_id = f.person_id
            LEFT JOIN persons m ON b.mother_id = m.person_id
            JOIN accounts a ON b.registered_by = a.account_id
            WHERE b.kebele_id = ? AND b.registration_date BETWEEN ? AND ?
            ORDER BY b.registration_date DESC";
    $report_data = $db->getRecords($sql, [$kebele_id, $date_from, $date_to]);
} elseif ($report_type === 'death') {
    // Death records report
    $sql = "SELECT d.*, p.fname, p.mname, p.lname, p.gender, p.date_of_birth, p.nationality,
            a.username as registered_by_username
            FROM death_records d
            JOIN persons p ON d.person_id = p.person_id
            JOIN accounts a ON d.registered_by = a.account_id
            WHERE d.kebele_id = ? AND d.registration_date BETWEEN ? AND ?
            ORDER BY d.registration_date DESC";
    $report_data = $db->getRecords($sql, [$kebele_id, $date_from, $date_to]);
} elseif ($report_type === 'marriage') {
    // Marriage records report
    $sql = "SELECT m.*, 
            h.fname as husband_fname, h.mname as husband_mname, h.lname as husband_lname, h.date_of_birth as husband_dob,
            w.fname as wife_fname, w.mname as wife_mname, w.lname as wife_lname, w.date_of_birth as wife_dob,
            a.username as registered_by_username
            FROM marriage_records m
            JOIN persons h ON m.husband_id = h.person_id
            JOIN persons w ON m.wife_id = w.person_id
            JOIN accounts a ON m.registered_by = a.account_id
            WHERE m.kebele_id = ? AND m.registration_date BETWEEN ? AND ?
            ORDER BY m.registration_date DESC";
    $report_data = $db->getRecords($sql, [$kebele_id, $date_from, $date_to]);
} elseif ($report_type === 'divorce') {
    // Divorce records report
    $sql = "SELECT d.*, m.date_of_marriage, m.place_of_marriage,
            h.fname as husband_fname, h.mname as husband_mname, h.lname as husband_lname,
            w.fname as wife_fname, w.mname as wife_mname, w.lname as wife_lname,
            a.username as registered_by_username
            FROM divorce_records d
            JOIN marriage_records m ON d.marriage_id = m.marriage_id
            JOIN persons h ON m.husband_id = h.person_id
            JOIN persons w ON m.wife_id = w.person_id
            JOIN accounts a ON d.registered_by = a.account_id
            WHERE d.kebele_id = ? AND d.registration_date BETWEEN ? AND ?
            ORDER BY d.registration_date DESC";
    $report_data = $db->getRecords($sql, [$kebele_id, $date_from, $date_to]);
} elseif ($report_type === 'certificate') {
    // Certificate report
    $sql = "SELECT c.*, 
            CASE
                WHEN c.certificate_type = 'birth' THEN CONCAT(p1.fname, ' ', p1.mname, ' ', p1.lname)
                WHEN c.certificate_type = 'death' THEN CONCAT(p2.fname, ' ', p2.mname, ' ', p2.lname)
                WHEN c.certificate_type = 'marriage' THEN CONCAT(p3.fname, ' ', p3.mname, ' ', p3.lname, ' & ', p4.fname, ' ', p4.mname, ' ', p4.lname)
                WHEN c.certificate_type = 'divorce' THEN CONCAT(p5.fname, ' ', p5.mname, ' ', p5.lname, ' & ', p6.fname, ' ', p6.mname, ' ', p6.lname)
            END as name_display,
            a.username as issued_by_username
            FROM certificates c
            LEFT JOIN birth_records b ON c.certificate_type = 'birth' AND c.record_id = b.birth_id
            LEFT JOIN death_records d ON c.certificate_type = 'death' AND c.record_id = d.death_id
            LEFT JOIN marriage_records m ON c.certificate_type = 'marriage' AND c.record_id = m.marriage_id
            LEFT JOIN divorce_records dv ON c.certificate_type = 'divorce' AND c.record_id = dv.divorce_id
            LEFT JOIN persons p1 ON c.certificate_type = 'birth' AND b.person_id = p1.person_id
            LEFT JOIN persons p2 ON c.certificate_type = 'death' AND d.person_id = p2.person_id
            LEFT JOIN persons p3 ON c.certificate_type = 'marriage' AND m.husband_id = p3.person_id
            LEFT JOIN persons p4 ON c.certificate_type = 'marriage' AND m.wife_id = p4.person_id
            LEFT JOIN marriage_records m2 ON dv.marriage_id = m2.marriage_id
            LEFT JOIN persons p5 ON c.certificate_type = 'divorce' AND m2.husband_id = p5.person_id
            LEFT JOIN persons p6 ON c.certificate_type = 'divorce' AND m2.wife_id = p6.person_id
            LEFT JOIN accounts a ON c.issued_by = a.account_id
            WHERE (b.kebele_id = ? OR d.kebele_id = ? OR m.kebele_id = ? OR dv.kebele_id = ?) AND c.issued_date BETWEEN ? AND ?
            ORDER BY c.issued_date DESC";
    $report_data = $db->getRecords($sql, [$kebele_id, $kebele_id, $kebele_id, $kebele_id, $date_from, $date_to]);
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                <i class="fa fa-print"></i> Print
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="modal" data-target="#exportReportModal">
                <i class="fa fa-download"></i> Export
            </button>
        </div>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<!-- Report Type Tabs -->
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?php echo $report_type === 'summary' ? 'active' : ''; ?>" href="?type=summary">Summary</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $report_type === 'birth' ? 'active' : ''; ?>" href="?type=birth">Birth Records</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $report_type === 'death' ? 'active' : ''; ?>" href="?type=death">Death Records</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $report_type === 'marriage' ? 'active' : ''; ?>" href="?type=marriage">Marriage Records</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $report_type === 'divorce' ? 'active' : ''; ?>" href="?type=divorce">Divorce Records</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $report_type === 'certificate' ? 'active' : ''; ?>" href="?type=certificate">Certificates</a>
    </li>
</ul>

<?php if ($report_type !== 'summary'): ?>
    <!-- Date Range Filter -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="card-title mb-0">Date Range</h5>
        </div>
        <div class="card-body">
            <form method="get" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                <input type="hidden" name="type" value="<?php echo htmlspecialchars($report_type); ?>">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="date_from">From</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="date_to">To</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-primary btn-block">Apply Filter</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Report Content -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">
            <?php if ($report_type === 'summary'): ?>
                Summary Report
            <?php elseif ($report_type === 'birth'): ?>
                Birth Records Report
            <?php elseif ($report_type === 'death'): ?>
                Death Records Report
            <?php elseif ($report_type === 'marriage'): ?>
                Marriage Records Report
            <?php elseif ($report_type === 'divorce'): ?>
                Divorce Records Report
            <?php elseif ($report_type === 'certificate'): ?>
                Certificate Report
            <?php endif; ?>
        </h5>
    </div>
    <div class="card-body">
        <div class="report-header mb-4">
            <h4 class="text-center"><?php echo htmlspecialchars($kebele['town_name'] . ' Town, ' . $kebele['kebele_name'] . ' Kebele'); ?></h4>
            <h5 class="text-center">
                <?php if ($report_type === 'summary'): ?>
                    Summary Report
                <?php elseif ($report_type === 'birth'): ?>
                    Birth Records Report
                <?php elseif ($report_type === 'death'): ?>
                    Death Records Report
                <?php elseif ($report_type === 'marriage'): ?>
                    Marriage Records Report
                <?php elseif ($report_type === 'divorce'): ?>
                    Divorce Records Report
                <?php elseif ($report_type === 'certificate'): ?>
                    Certificate Report
                <?php endif; ?>
            </h5>
            <?php if ($report_type !== 'summary'): ?>
                <p class="text-center">Period: <?php echo date('F d, Y', strtotime($date_from)); ?> to <?php echo date('F d, Y', strtotime($date_to)); ?></p>
            <?php endif; ?>
            <p class="text-center">Generated on: <?php echo date('F d, Y H:i:s'); ?></p>
        </div>
        
        <?php if ($report_type === 'summary'): ?>
            <!-- Summary Report -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="card-title mb-0">Kebele Statistics</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-striped">
                                <tr>
                                    <th>Total Residents</th>
                                    <td><?php echo number_format($report_data['total_residents']); ?></td>
                                </tr>
                                <tr>
                                    <th>Total Birth Records</th>
                                    <td><?php echo number_format($report_data['total_births']); ?></td>
                                </tr>
                                <tr>
                                    <th>Total Death Records</th>
                                    <td><?php echo number_format($report_data['total_deaths']); ?></td>
                                </tr>
                                <tr>
                                    <th>Total Marriage Records</th>
                                    <td><?php echo number_format($report_data['total_marriages']); ?></td>
                                </tr>
                                <tr>
                                    <th>Total Divorce Records</th>
                                    <td><?php echo number_format($report_data['total_divorces']); ?></td>
                                </tr>
                                <tr>
                                    <th>Total Certificates Issued</th>
                                    <td><?php echo number_format($report_data['total_certificates']); ?></td>
                                </tr>
                                <tr>
                                    <th>Pending Verifications</th>
                                    <td><?php echo number_format($report_data['total_pending']); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="card-title mb-0">Gender Distribution</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-striped">
                                <?php
                                $male_count = 0;
                                $female_count = 0;
                                
                                foreach ($report_data['gender_distribution'] as $gender) {
                                    if ($gender['gender'] === 'Male') {
                                        $male_count = $gender['count'];
                                    } elseif ($gender['gender'] === 'Female') {
                                        $female_count = $gender['count'];
                                    }
                                }
                                
                                $total = $male_count + $female_count;
                                $male_percentage = $total > 0 ? round(($male_count / $total) * 100, 2) : 0;
                                $female_percentage = $total > 0 ? round(($female_count / $total) * 100, 2) : 0;
                                ?>
                                <tr>
                                    <th>Male</th>
                                    <td><?php echo number_format($male_count); ?> (<?php echo $male_percentage; ?>%)</td>
                                </tr>
                                <tr>
                                    <th>Female</th>
                                    <td><?php echo number_format($female_count); ?> (<?php echo $female_percentage; ?>%)</td>
                                </tr>
                                <tr>
                                    <th>Total</th>
                                    <td><?php echo number_format($total); ?></td>
                                </tr>
                            </table>
                            <div class="progress mt-3">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $male_percentage; ?>%" aria-valuenow="<?php echo $male_percentage; ?>" aria-valuemin="0" aria-valuemax="100">Male: <?php echo $male_percentage; ?>%</div>
                                <div class="progress-bar bg-danger" role="progressbar" style="width: <?php echo $female_percentage; ?>%" aria-valuenow="<?php echo $female_percentage; ?>" aria-valuemin="0" aria-valuemax="100">Female: <?php echo $female_percentage; ?>%</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif ($report_type === 'birth'): ?>
            <!-- Birth Records Report -->
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Registration Number</th>
                            <th>Name</th>
                            <th>Gender</th>
                            <th>Date of Birth</th>
                            <th>Place of Birth</th>
                            <th>Father</th>
                            <th>Mother</th>
                            <th>Registration Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($report_data)): ?>
                            <tr>
                                <td colspan="9" class="text-center">No birth records found for the selected period.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($report_data as $record): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                    <td><?php echo htmlspecialchars($record['fname'] . ' ' . $record['mname'] . ' ' . $record['lname']); ?></td>
                                    <td><?php echo htmlspecialchars($record['gender']); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($record['date_of_birth'])); ?></td>
                                    <td><?php echo htmlspecialchars($record['place_of_birth']); ?></td>
                                    <td><?php echo htmlspecialchars($record['father_fname'] . ' ' . $record['father_mname'] . ' ' . $record['father_lname']); ?></td>
                                    <td><?php echo htmlspecialchars($record['mother_fname'] . ' ' . $record['mother_mname'] . ' ' . $record['mother_lname']); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($record['registration_date'])); ?></td>
                                    <td>
                                        <?php if ($record['status'] === 'Pending'): ?>
                                            <span class="badge badge-warning">Pending</span>
                                        <?php elseif ($record['status'] === 'Verified'): ?>
                                            <span class="badge badge-success">Verified</span>
                                        <?php elseif ($record['status'] === 'Rejected'): ?>
                                            <span class="badge badge-danger">Rejected</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif ($report_type === 'death'): ?>
            <!-- Death Records Report -->
            <!-- Similar table structure for death records -->
        <?php elseif ($report_type === 'marriage'): ?>
            <!-- Marriage Records Report -->
            <!-- Similar table structure for marriage records -->
        <?php elseif ($report_type === 'divorce'): ?>
            <!-- Divorce Records Report -->
            <!-- Similar table structure for divorce records -->
        <?php elseif ($report_type === 'certificate'): ?>
            <!-- Certificate Report -->
            <!-- Similar table structure for certificates -->
        <?php endif; ?>
    </div>
</div>

<!-- Export Report Modal -->
<div class="modal fade" id="exportReportModal" tabindex="-1" role="dialog" aria-labelledby="exportReportModalLabel" aria-hidden="true">
    <!-- Modal content would go here -->
</div>

<?php
// Include footer template
include_template('global_footer');
?>
