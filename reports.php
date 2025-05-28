<?php
/**
 * Reports Module
 *
 * This module provides reporting functionality for the Civil and Vital Event Registration System.
 * It allows users to generate and view reports based on their role.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Reports';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}

// Initialize variables
$page_error = '';
$page_success = '';
$report_type = isset($_GET['type']) ? sanitize_input($_GET['type']) : '';
$date_from = isset($_GET['date_from']) ? sanitize_input($_GET['date_from']) : date('Y-m-01'); // First day of current month
$date_to = isset($_GET['date_to']) ? sanitize_input($_GET['date_to']) : date('Y-m-d'); // Current date
$kebele_id = isset($_GET['kebele_id']) ? (int)$_GET['kebele_id'] : 0;
$town_id = isset($_GET['town_id']) ? (int)$_GET['town_id'] : 0;
$status = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$format = isset($_GET['format']) ? sanitize_input($_GET['format']) : 'html';

// Get available towns for filtering
$towns = [];
try {
    if ($session->isAdmin()) {
        $towns = $db->getRecords("SELECT town_id, town_name FROM towns ORDER BY town_name");
    } elseif ($session->isTownAdmin()) {
        $town_id = $session->getTownId();
        $towns = $db->getRecords("SELECT town_id, town_name FROM towns WHERE town_id = ?", [$town_id]);
    }
} catch (Exception $e) {
    $page_error = "Error fetching towns: " . $e->getMessage();
}

// Get available kebeles for filtering
$kebeles = [];
try {
    if ($session->isAdmin()) {
        if ($town_id > 0) {
            $kebeles = $db->getRecords("SELECT kebele_id, kebele_name FROM kebeles WHERE town_id = ? ORDER BY kebele_name", [$town_id]);
        } else {
            $kebeles = $db->getRecords("SELECT k.kebele_id, k.kebele_name, t.town_name
                                      FROM kebeles k
                                      JOIN towns t ON k.town_id = t.town_id
                                      ORDER BY t.town_name, k.kebele_name");
        }
    } elseif ($session->isTownAdmin()) {
        $town_id = $session->getTownId();
        $kebeles = $db->getRecords("SELECT kebele_id, kebele_name FROM kebeles WHERE town_id = ? ORDER BY kebele_name", [$town_id]);
    } elseif ($session->isKebeleAdmin()) {
        $kebele_id = $session->getKebeleId();
        $kebeles = $db->getRecords("SELECT kebele_id, kebele_name FROM kebeles WHERE kebele_id = ?", [$kebele_id]);
    }
} catch (Exception $e) {
    $page_error = "Error fetching kebeles: " . $e->getMessage();
}

// Define report types and their descriptions
$report_types = [
    'birth' => 'Birth Registration Reports',
    'death' => 'Death Registration Reports',
    'marriage' => 'Marriage Registration Reports',
    'divorce' => 'Divorce Registration Reports',
    'certificates' => 'Certificate Issuance Reports',
    'users' => 'User Activity Reports',
    'summary' => 'Summary Reports'
];

// Get report data based on type and filters
$report_data = [];
$report_title = '';
$report_columns = [];

if (!empty($report_type)) {
    try {
        // Build query conditions based on user role and filters
        $conditions = [];
        $params = [];

        // Date range conditions
        if (!empty($date_from)) {
            $conditions[] = "registration_date >= ?";
            $params[] = $date_from . ' 00:00:00';
        }

        if (!empty($date_to)) {
            $conditions[] = "registration_date <= ?";
            $params[] = $date_to . ' 23:59:59';
        }

        // Status condition
        if (!empty($status)) {
            $conditions[] = "status = ?";
            $params[] = $status;
        }

        // Role-based conditions
        if ($session->isKebeleAdmin()) {
            $conditions[] = "kebele_id = ?";
            $params[] = $session->getKebeleId();
        } elseif ($session->isTownAdmin()) {
            $conditions[] = "town_id = ?";
            $params[] = $session->getTownId();
        } else {
            // Admin can filter by town or kebele
            if ($town_id > 0) {
                $conditions[] = "town_id = ?";
                $params[] = $town_id;
            }

            if ($kebele_id > 0) {
                $conditions[] = "kebele_id = ?";
                $params[] = $kebele_id;
            }
        }

        // Build WHERE clause
        $where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

        // Get report data based on type
        switch ($report_type) {
            case 'birth':
                $report_title = 'Birth Registration Report';
                $report_columns = ['ID', 'Child Name', 'Gender', 'Place of Birth', 'Mother\'s Name', 'Registration Date', 'Status'];

                $sql = "SELECT br.*, k.kebele_name, t.town_name
                       FROM birth_records br
                       LEFT JOIN kebeles k ON br.kebele_id = k.kebele_id
                       LEFT JOIN towns t ON br.town_id = t.town_id
                       $where_clause
                       ORDER BY br.registration_date DESC";

                $report_data = $db->getRecords($sql, $params);
                break;

            case 'death':
                $report_title = 'Death Registration Report';
                $report_columns = ['ID', 'Deceased Name', 'Gender', 'Date of Death', 'Place of Death', 'Registration Date', 'Status'];

                $sql = "SELECT dr.*, k.kebele_name, t.town_name
                       FROM death_records dr
                       LEFT JOIN kebeles k ON dr.kebele_id = k.kebele_id
                       LEFT JOIN towns t ON dr.town_id = t.town_id
                       $where_clause
                       ORDER BY dr.registration_date DESC";

                $report_data = $db->getRecords($sql, $params);
                break;

            case 'marriage':
                $report_title = 'Marriage Registration Report';
                $report_columns = ['ID', 'Husband Name', 'Wife Name', 'Marriage Date', 'Marriage Place', 'Registration Date', 'Status'];

                // Adjust the query for marriage records
                $sql = "SELECT mr.*,
                              h.fname as husband_fname, h.mname as husband_mname, h.lname as husband_lname,
                              w.fname as wife_fname, w.mname as wife_mname, w.lname as wife_lname,
                              k.kebele_name, t.town_name
                       FROM marriage_records mr
                       LEFT JOIN persons h ON mr.husband_id = h.person_id
                       LEFT JOIN persons w ON mr.wife_id = w.person_id
                       LEFT JOIN kebeles k ON mr.kebele_id = k.kebele_id
                       LEFT JOIN towns t ON mr.town_id = t.town_id
                       $where_clause
                       ORDER BY mr.registration_date DESC";

                $report_data = $db->getRecords($sql, $params);
                break;

            case 'divorce':
                $report_title = 'Divorce Registration Report';
                $report_columns = ['ID', 'Husband Name', 'Wife Name', 'Divorce Date', 'Court Name', 'Registration Date', 'Status'];

                // Adjust the query for divorce records
                $sql = "SELECT dr.*,
                              h.fname as husband_fname, h.mname as husband_mname, h.lname as husband_lname,
                              w.fname as wife_fname, w.mname as wife_mname, w.lname as wife_lname,
                              k.kebele_name, t.town_name
                       FROM divorce_records dr
                       LEFT JOIN marriage_records mr ON dr.marriage_id = mr.id
                       LEFT JOIN persons h ON mr.husband_id = h.person_id
                       LEFT JOIN persons w ON mr.wife_id = w.person_id
                       LEFT JOIN kebeles k ON dr.kebele_id = k.kebele_id
                       LEFT JOIN towns t ON dr.town_id = t.town_id
                       $where_clause
                       ORDER BY dr.registration_date DESC";

                $report_data = $db->getRecords($sql, $params);
                break;

            case 'certificates':
                $report_title = 'Certificate Issuance Report';
                $report_columns = ['Certificate ID', 'Certificate Type', 'Issued To', 'Issued Date', 'Issued By'];

                // Adjust conditions for certificates
                $cert_conditions = [];
                $cert_params = [];

                if (!empty($date_from)) {
                    $cert_conditions[] = "c.issued_date >= ?";
                    $cert_params[] = $date_from . ' 00:00:00';
                }

                if (!empty($date_to)) {
                    $cert_conditions[] = "c.issued_date <= ?";
                    $cert_params[] = $date_to . ' 23:59:59';
                }

                if ($session->isKebeleAdmin()) {
                    $cert_conditions[] = "c.kebele_id = ?";
                    $cert_params[] = $session->getKebeleId();
                } elseif ($session->isTownAdmin()) {
                    $cert_conditions[] = "c.town_id = ?";
                    $cert_params[] = $session->getTownId();
                } else {
                    if ($town_id > 0) {
                        $cert_conditions[] = "c.town_id = ?";
                        $cert_params[] = $town_id;
                    }

                    if ($kebele_id > 0) {
                        $cert_conditions[] = "c.kebele_id = ?";
                        $cert_params[] = $kebele_id;
                    }
                }

                $cert_where = !empty($cert_conditions) ? "WHERE " . implode(" AND ", $cert_conditions) : "";

                $sql = "SELECT c.*, k.kebele_name, t.town_name,
                              CONCAT(u.first_name, ' ', u.last_name) as issued_by_name
                       FROM certificates c
                       LEFT JOIN kebeles k ON c.kebele_id = k.kebele_id
                       LEFT JOIN towns t ON c.town_id = t.town_id
                       LEFT JOIN users u ON c.issued_by = u.user_id
                       $cert_where
                       ORDER BY c.issued_date DESC";

                $report_data = $db->getRecords($sql, $cert_params);
                break;

            case 'users':
                // Only admin and town_admin can access user reports
                if (!$session->isAdmin() && !$session->isTownAdmin()) {
                    $page_error = "You don't have permission to access user reports.";
                    break;
                }

                $report_title = 'User Activity Report';
                $report_columns = ['Username', 'User Type', 'Activity', 'Details', 'Date/Time'];

                // Adjust conditions for user activity
                $user_conditions = [];
                $user_params = [];

                if (!empty($date_from)) {
                    $user_conditions[] = "a.created_at >= ?";
                    $user_params[] = $date_from . ' 00:00:00';
                }

                if (!empty($date_to)) {
                    $user_conditions[] = "a.created_at <= ?";
                    $user_params[] = $date_to . ' 23:59:59';
                }

                if ($session->isTownAdmin()) {
                    $user_conditions[] = "u.town_id = ?";
                    $user_params[] = $session->getTownId();
                } else {
                    if ($town_id > 0) {
                        $user_conditions[] = "u.town_id = ?";
                        $user_params[] = $town_id;
                    }
                }

                $user_where = !empty($user_conditions) ? "WHERE " . implode(" AND ", $user_conditions) : "";

                $sql = "SELECT a.*, u.username, u.user_type, u.town_id, t.town_name
                       FROM user_activity_log a
                       JOIN account u ON a.user_id = u.account_id
                       LEFT JOIN towns t ON u.town_id = t.town_id
                       $user_where
                       ORDER BY a.created_at DESC";

                $report_data = $db->getRecords($sql, $user_params);
                break;

            case 'summary':
                $report_title = 'Summary Report';

                // Get summary statistics
                $summary_data = [];

                // Birth statistics
                $birth_conditions = $conditions;
                $birth_params = $params;
                $birth_where = !empty($birth_conditions) ? "WHERE " . implode(" AND ", $birth_conditions) : "";

                $sql = "SELECT COUNT(*) as total,
                              SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
                              SUM(CASE WHEN status = 'Verified' THEN 1 ELSE 0 END) as verified,
                              SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
                              SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected,
                              SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) as male,
                              SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) as female
                       FROM birth_records
                       $birth_where";

                $birth_stats = $db->getRecord($sql, $birth_params);
                $summary_data['birth'] = $birth_stats;

                // Death statistics
                $death_conditions = $conditions;
                $death_params = $params;
                $death_where = !empty($death_conditions) ? "WHERE " . implode(" AND ", $death_conditions) : "";

                $sql = "SELECT COUNT(*) as total,
                              SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
                              SUM(CASE WHEN status = 'Verified' THEN 1 ELSE 0 END) as verified,
                              SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
                              SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected,
                              SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) as male,
                              SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) as female
                       FROM death_records
                       $death_where";

                $death_stats = $db->getRecord($sql, $death_params);
                $summary_data['death'] = $death_stats;

                // Marriage statistics
                $marriage_conditions = $conditions;
                $marriage_params = $params;
                $marriage_where = !empty($marriage_conditions) ? "WHERE " . implode(" AND ", $marriage_conditions) : "";

                $sql = "SELECT COUNT(*) as total,
                              SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
                              SUM(CASE WHEN status = 'Verified' THEN 1 ELSE 0 END) as verified,
                              SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
                              SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
                       FROM marriage_records
                       $marriage_where";

                $marriage_stats = $db->getRecord($sql, $marriage_params);
                $summary_data['marriage'] = $marriage_stats;

                // Divorce statistics
                $divorce_conditions = $conditions;
                $divorce_params = $params;
                $divorce_where = !empty($divorce_conditions) ? "WHERE " . implode(" AND ", $divorce_conditions) : "";

                $sql = "SELECT COUNT(*) as total,
                              SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
                              SUM(CASE WHEN status = 'Verified' THEN 1 ELSE 0 END) as verified,
                              SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
                              SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
                       FROM divorce_records
                       $divorce_where";

                $divorce_stats = $db->getRecord($sql, $divorce_params);
                $summary_data['divorce'] = $divorce_stats;

                $report_data = $summary_data;
                break;

            default:
                $page_error = "Invalid report type.";
                break;
        }

        // Handle export formats
        if ($format !== 'html' && !empty($report_data)) {
            switch ($format) {
                case 'csv':
                    // Generate CSV file
                    header('Content-Type: text/csv');
                    header('Content-Disposition: attachment; filename="' . $report_type . '_report_' . date('Y-m-d') . '.csv"');

                    $output = fopen('php://output', 'w');

                    // Add report title and date range
                    fputcsv($output, [$report_title]);
                    fputcsv($output, ['Date Range: ' . $date_from . ' to ' . $date_to]);
                    fputcsv($output, []); // Empty line

                    // Add column headers
                    fputcsv($output, $report_columns);

                    // Add data rows
                    foreach ($report_data as $row) {
                        $csv_row = [];

                        switch ($report_type) {
                            case 'birth':
                                $csv_row = [
                                    $row['child_id'],
                                    $row['fname'] . ' ' . $row['mname'] . ' ' . $row['lname'],
                                    $row['gender'],
                                    $row['place_of_birth'],
                                    $row['mother_name'],
                                    date('Y-m-d', strtotime($row['registration_date'])),
                                    $row['status']
                                ];
                                break;

                            case 'death':
                                $csv_row = [
                                    $row['registration_number'],
                                    $row['fname'] . ' ' . $row['mname'] . ' ' . $row['lname'],
                                    $row['gender'],
                                    date('Y-m-d', strtotime($row['date_of_death'])),
                                    $row['place_of_death'],
                                    date('Y-m-d', strtotime($row['registration_date'])),
                                    $row['status']
                                ];
                                break;

                            case 'marriage':
                                $csv_row = [
                                    $row['registration_number'],
                                    $row['husband_fname'] . ' ' . $row['husband_mname'] . ' ' . $row['husband_lname'],
                                    $row['wife_fname'] . ' ' . $row['wife_mname'] . ' ' . $row['wife_lname'],
                                    date('Y-m-d', strtotime($row['marriage_date'])),
                                    $row['marriage_place'],
                                    date('Y-m-d', strtotime($row['registration_date'])),
                                    $row['status']
                                ];
                                break;

                            case 'divorce':
                                $csv_row = [
                                    $row['registration_number'],
                                    $row['husband_fname'] . ' ' . $row['husband_mname'] . ' ' . $row['husband_lname'],
                                    $row['wife_fname'] . ' ' . $row['wife_mname'] . ' ' . $row['wife_lname'],
                                    date('Y-m-d', strtotime($row['divorce_date'])),
                                    $row['court_name'],
                                    date('Y-m-d', strtotime($row['registration_date'])),
                                    $row['status']
                                ];
                                break;

                            case 'certificates':
                                $csv_row = [
                                    $row['certificate_id'],
                                    $row['certificate_type'],
                                    $row['issued_to'],
                                    date('Y-m-d', strtotime($row['issued_date'])),
                                    $row['issued_by_name']
                                ];
                                break;

                            case 'users':
                                $csv_row = [
                                    $row['username'],
                                    $row['user_type'],
                                    $row['activity_type'],
                                    $row['activity_details'],
                                    date('Y-m-d H:i:s', strtotime($row['created_at']))
                                ];
                                break;
                        }

                        fputcsv($output, $csv_row);
                    }

                    fclose($output);
                    exit;
                    break;

                case 'pdf':
                    // Redirect to PDF generation script
                    redirect("generate_pdf.php?report_type=$report_type&date_from=$date_from&date_to=$date_to&town_id=$town_id&kebele_id=$kebele_id&status=$status");
                    break;
            }
        }
    } catch (Exception $e) {
        $page_error = "Error generating report: " . $e->getMessage();
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Reports</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                <i class="fa fa-print"></i> Print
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

<!-- Report Filter Form -->
<div class="card mb-4">
    <div class="card-header bg-light">
        <h5 class="mb-0">Report Filters</h5>
    </div>
    <div class="card-body">
        <form method="get" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="form-inline">
            <div class="form-group mb-2 mr-2">
                <label for="type" class="sr-only">Report Type</label>
                <select class="form-control" id="type" name="type" required>
                    <option value="">Select Report Type</option>
                    <?php foreach ($report_types as $type => $description): ?>
                        <?php if ($type === 'users' && !($session->isAdmin() || $session->isTownAdmin())) continue; ?>
                        <option value="<?php echo $type; ?>" <?php echo $report_type === $type ? 'selected' : ''; ?>><?php echo $description; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group mb-2 mr-2">
                <label for="date_from" class="sr-only">From Date</label>
                <input type="date" class="form-control" id="date_from" name="date_from" placeholder="From Date" value="<?php echo htmlspecialchars($date_from); ?>">
            </div>

            <div class="form-group mb-2 mr-2">
                <label for="date_to" class="sr-only">To Date</label>
                <input type="date" class="form-control" id="date_to" name="date_to" placeholder="To Date" value="<?php echo htmlspecialchars($date_to); ?>">
            </div>

            <?php if ($session->isAdmin()): ?>
                <div class="form-group mb-2 mr-2">
                    <label for="town_id" class="sr-only">Town</label>
                    <select class="form-control" id="town_id" name="town_id">
                        <option value="0">All Towns</option>
                        <?php foreach ($towns as $town): ?>
                            <option value="<?php echo $town['town_id']; ?>" <?php echo $town_id == $town['town_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($town['town_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <?php if ($session->isAdmin() || $session->isTownAdmin()): ?>
                <div class="form-group mb-2 mr-2">
                    <label for="kebele_id" class="sr-only">Kebele</label>
                    <select class="form-control" id="kebele_id" name="kebele_id">
                        <option value="0">All Kebeles</option>
                        <?php foreach ($kebeles as $kebele): ?>
                            <option value="<?php echo $kebele['kebele_id']; ?>" <?php echo $kebele_id == $kebele['kebele_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($kebele['kebele_name']); ?>
                                <?php if ($session->isAdmin() && isset($kebele['town_name'])): ?>
                                    (<?php echo htmlspecialchars($kebele['town_name']); ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="form-group mb-2 mr-2">
                <label for="status" class="sr-only">Status</label>
                <select class="form-control" id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="Pending" <?php echo $status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="Verified" <?php echo $status === 'Verified' ? 'selected' : ''; ?>>Verified</option>
                    <option value="Approved" <?php echo $status === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="Rejected" <?php echo $status === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </div>

            <div class="form-group mb-2 mr-2">
                <label for="format" class="sr-only">Format</label>
                <select class="form-control" id="format" name="format">
                    <option value="html" <?php echo $format === 'html' ? 'selected' : ''; ?>>View Online</option>
                    <option value="csv" <?php echo $format === 'csv' ? 'selected' : ''; ?>>Export CSV</option>
                    <option value="pdf" <?php echo $format === 'pdf' ? 'selected' : ''; ?>>Export PDF</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary mb-2">Generate Report</button>
            <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="btn btn-secondary mb-2 ml-2">Reset</a>
        </form>
    </div>
</div>

<?php if (!empty($report_type) && empty($page_error)): ?>
    <!-- Report Results -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><?php echo htmlspecialchars($report_title); ?></h5>
        </div>
        <div class="card-body">
            <?php if ($report_type === 'summary'): ?>
                <!-- Summary Report -->
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Birth Registration Statistics</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h3 class="text-center"><?php echo number_format(isset($report_data['birth']['total']) ? (int)$report_data['birth']['total'] : 0); ?></h3>
                                        <p class="text-center">Total Registrations</p>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-warning" style="width: <?php echo isset($report_data['birth']['total']) && $report_data['birth']['total'] > 0 ? ((isset($report_data['birth']['pending']) ? (int)$report_data['birth']['pending'] : 0) / $report_data['birth']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['birth']['pending']) ? (int)$report_data['birth']['pending'] : 0; ?> Pending
                                            </div>
                                        </div>
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-info" style="width: <?php echo isset($report_data['birth']['total']) && $report_data['birth']['total'] > 0 ? ((isset($report_data['birth']['verified']) ? (int)$report_data['birth']['verified'] : 0) / $report_data['birth']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['birth']['verified']) ? (int)$report_data['birth']['verified'] : 0; ?> Verified
                                            </div>
                                        </div>
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-success" style="width: <?php echo isset($report_data['birth']['total']) && $report_data['birth']['total'] > 0 ? ((isset($report_data['birth']['approved']) ? (int)$report_data['birth']['approved'] : 0) / $report_data['birth']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['birth']['approved']) ? (int)$report_data['birth']['approved'] : 0; ?> Approved
                                            </div>
                                        </div>
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-danger" style="width: <?php echo isset($report_data['birth']['total']) && $report_data['birth']['total'] > 0 ? ((isset($report_data['birth']['rejected']) ? (int)$report_data['birth']['rejected'] : 0) / $report_data['birth']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['birth']['rejected']) ? (int)$report_data['birth']['rejected'] : 0; ?> Rejected
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <hr>
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5 class="text-center"><?php echo number_format(isset($report_data['birth']['male']) ? (int)$report_data['birth']['male'] : 0); ?></h5>
                                        <p class="text-center">Male</p>
                                    </div>
                                    <div class="col-md-6">
                                        <h5 class="text-center"><?php echo number_format(isset($report_data['birth']['female']) ? (int)$report_data['birth']['female'] : 0); ?></h5>
                                        <p class="text-center">Female</p>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <a href="reports.php?type=birth&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&town_id=<?php echo $town_id; ?>&kebele_id=<?php echo $kebele_id; ?>" class="btn btn-sm btn-primary w-100">View Detailed Report</a>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header bg-danger text-white">
                                <h5 class="mb-0">Death Registration Statistics</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h3 class="text-center"><?php echo number_format(isset($report_data['death']['total']) ? (int)$report_data['death']['total'] : 0); ?></h3>
                                        <p class="text-center">Total Registrations</p>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-warning" style="width: <?php echo isset($report_data['death']['total']) && $report_data['death']['total'] > 0 ? ((isset($report_data['death']['pending']) ? (int)$report_data['death']['pending'] : 0) / $report_data['death']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['death']['pending']) ? (int)$report_data['death']['pending'] : 0; ?> Pending
                                            </div>
                                        </div>
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-info" style="width: <?php echo isset($report_data['death']['total']) && $report_data['death']['total'] > 0 ? ((isset($report_data['death']['verified']) ? (int)$report_data['death']['verified'] : 0) / $report_data['death']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['death']['verified']) ? (int)$report_data['death']['verified'] : 0; ?> Verified
                                            </div>
                                        </div>
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-success" style="width: <?php echo isset($report_data['death']['total']) && $report_data['death']['total'] > 0 ? ((isset($report_data['death']['approved']) ? (int)$report_data['death']['approved'] : 0) / $report_data['death']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['death']['approved']) ? (int)$report_data['death']['approved'] : 0; ?> Approved
                                            </div>
                                        </div>
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-danger" style="width: <?php echo isset($report_data['death']['total']) && $report_data['death']['total'] > 0 ? ((isset($report_data['death']['rejected']) ? (int)$report_data['death']['rejected'] : 0) / $report_data['death']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['death']['rejected']) ? (int)$report_data['death']['rejected'] : 0; ?> Rejected
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <hr>
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5 class="text-center"><?php echo number_format(isset($report_data['death']['male']) ? (int)$report_data['death']['male'] : 0); ?></h5>
                                        <p class="text-center">Male</p>
                                    </div>
                                    <div class="col-md-6">
                                        <h5 class="text-center"><?php echo number_format(isset($report_data['death']['female']) ? (int)$report_data['death']['female'] : 0); ?></h5>
                                        <p class="text-center">Female</p>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <a href="reports.php?type=death&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&town_id=<?php echo $town_id; ?>&kebele_id=<?php echo $kebele_id; ?>" class="btn btn-sm btn-danger w-100">View Detailed Report</a>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">Marriage Registration Statistics</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h3 class="text-center"><?php echo number_format(isset($report_data['marriage']['total']) ? (int)$report_data['marriage']['total'] : 0); ?></h3>
                                        <p class="text-center">Total Registrations</p>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-warning" style="width: <?php echo isset($report_data['marriage']['total']) && $report_data['marriage']['total'] > 0 ? ((isset($report_data['marriage']['pending']) ? (int)$report_data['marriage']['pending'] : 0) / $report_data['marriage']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['marriage']['pending']) ? (int)$report_data['marriage']['pending'] : 0; ?> Pending
                                            </div>
                                        </div>
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-info" style="width: <?php echo isset($report_data['marriage']['total']) && $report_data['marriage']['total'] > 0 ? ((isset($report_data['marriage']['verified']) ? (int)$report_data['marriage']['verified'] : 0) / $report_data['marriage']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['marriage']['verified']) ? (int)$report_data['marriage']['verified'] : 0; ?> Verified
                                            </div>
                                        </div>
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-success" style="width: <?php echo isset($report_data['marriage']['total']) && $report_data['marriage']['total'] > 0 ? ((isset($report_data['marriage']['approved']) ? (int)$report_data['marriage']['approved'] : 0) / $report_data['marriage']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['marriage']['approved']) ? (int)$report_data['marriage']['approved'] : 0; ?> Approved
                                            </div>
                                        </div>
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-danger" style="width: <?php echo isset($report_data['marriage']['total']) && $report_data['marriage']['total'] > 0 ? ((isset($report_data['marriage']['rejected']) ? (int)$report_data['marriage']['rejected'] : 0) / $report_data['marriage']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['marriage']['rejected']) ? (int)$report_data['marriage']['rejected'] : 0; ?> Rejected
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <a href="reports.php?type=marriage&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&town_id=<?php echo $town_id; ?>&kebele_id=<?php echo $kebele_id; ?>" class="btn btn-sm btn-success w-100">View Detailed Report</a>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0">Divorce Registration Statistics</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h3 class="text-center"><?php echo number_format(isset($report_data['divorce']['total']) ? (int)$report_data['divorce']['total'] : 0); ?></h3>
                                        <p class="text-center">Total Registrations</p>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-warning" style="width: <?php echo isset($report_data['divorce']['total']) && $report_data['divorce']['total'] > 0 ? ((isset($report_data['divorce']['pending']) ? (int)$report_data['divorce']['pending'] : 0) / $report_data['divorce']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['divorce']['pending']) ? (int)$report_data['divorce']['pending'] : 0; ?> Pending
                                            </div>
                                        </div>
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-info" style="width: <?php echo isset($report_data['divorce']['total']) && $report_data['divorce']['total'] > 0 ? ((isset($report_data['divorce']['verified']) ? (int)$report_data['divorce']['verified'] : 0) / $report_data['divorce']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['divorce']['verified']) ? (int)$report_data['divorce']['verified'] : 0; ?> Verified
                                            </div>
                                        </div>
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-success" style="width: <?php echo isset($report_data['divorce']['total']) && $report_data['divorce']['total'] > 0 ? ((isset($report_data['divorce']['approved']) ? (int)$report_data['divorce']['approved'] : 0) / $report_data['divorce']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['divorce']['approved']) ? (int)$report_data['divorce']['approved'] : 0; ?> Approved
                                            </div>
                                        </div>
                                        <div class="progress mb-2" style="height: 20px;">
                                            <div class="progress-bar bg-danger" style="width: <?php echo isset($report_data['divorce']['total']) && $report_data['divorce']['total'] > 0 ? ((isset($report_data['divorce']['rejected']) ? (int)$report_data['divorce']['rejected'] : 0) / $report_data['divorce']['total'] * 100) : 0; ?>%">
                                                <?php echo isset($report_data['divorce']['rejected']) ? (int)$report_data['divorce']['rejected'] : 0; ?> Rejected
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <a href="reports.php?type=divorce&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&town_id=<?php echo $town_id; ?>&kebele_id=<?php echo $kebele_id; ?>" class="btn btn-sm btn-warning w-100">View Detailed Report</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Detailed Reports -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="thead-light">
                            <tr>
                                <?php foreach ($report_columns as $column): ?>
                                    <th><?php echo htmlspecialchars($column); ?></th>
                                <?php endforeach; ?>
                                <?php if ($report_type !== 'users'): ?>
                                    <th>Location</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($report_data)): ?>
                                <tr>
                                    <td colspan="<?php echo count($report_columns) + 1; ?>" class="text-center">No data found for the selected criteria.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($report_data as $row): ?>
                                    <tr>
                                        <?php if ($report_type === 'birth'): ?>
                                            <td><?php echo htmlspecialchars($row['child_id']); ?></td>
                                            <td><?php echo htmlspecialchars($row['fname'] . ' ' . $row['mname'] . ' ' . $row['lname']); ?></td>
                                            <td><?php echo htmlspecialchars($row['gender']); ?></td>
                                            <td><?php echo htmlspecialchars($row['place_of_birth']); ?></td>
                                            <td><?php echo htmlspecialchars($row['mother_name']); ?></td>
                                            <td><?php echo date('Y-m-d', strtotime($row['registration_date'])); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo get_status_class($row['status']); ?>">
                                                    <?php echo htmlspecialchars($row['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['kebele_name'] . ', ' . $row['town_name']); ?></td>
                                        <?php elseif ($report_type === 'death'): ?>
                                            <td><?php echo htmlspecialchars($row['registration_number']); ?></td>
                                            <td><?php echo htmlspecialchars($row['fname'] . ' ' . $row['mname'] . ' ' . $row['lname']); ?></td>
                                            <td><?php echo htmlspecialchars($row['gender']); ?></td>
                                            <td><?php echo date('Y-m-d', strtotime($row['date_of_death'])); ?></td>
                                            <td><?php echo htmlspecialchars($row['place_of_death']); ?></td>
                                            <td><?php echo date('Y-m-d', strtotime($row['registration_date'])); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo get_status_class($row['status']); ?>">
                                                    <?php echo htmlspecialchars($row['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['kebele_name'] . ', ' . $row['town_name']); ?></td>
                                        <?php elseif ($report_type === 'marriage'): ?>
                                            <td><?php echo htmlspecialchars($row['registration_number']); ?></td>
                                            <td><?php echo htmlspecialchars($row['husband_fname'] . ' ' . $row['husband_mname'] . ' ' . $row['husband_lname']); ?></td>
                                            <td><?php echo htmlspecialchars($row['wife_fname'] . ' ' . $row['wife_mname'] . ' ' . $row['wife_lname']); ?></td>
                                            <td><?php echo date('Y-m-d', strtotime($row['marriage_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($row['marriage_place']); ?></td>
                                            <td><?php echo date('Y-m-d', strtotime($row['registration_date'])); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo get_status_class($row['status']); ?>">
                                                    <?php echo htmlspecialchars($row['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['kebele_name'] . ', ' . $row['town_name']); ?></td>
                                        <?php elseif ($report_type === 'divorce'): ?>
                                            <td><?php echo htmlspecialchars($row['registration_number']); ?></td>
                                            <td><?php echo htmlspecialchars($row['husband_fname'] . ' ' . $row['husband_mname'] . ' ' . $row['husband_lname']); ?></td>
                                            <td><?php echo htmlspecialchars($row['wife_fname'] . ' ' . $row['wife_mname'] . ' ' . $row['wife_lname']); ?></td>
                                            <td><?php echo date('Y-m-d', strtotime($row['divorce_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($row['court_name']); ?></td>
                                            <td><?php echo date('Y-m-d', strtotime($row['registration_date'])); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo get_status_class($row['status']); ?>">
                                                    <?php echo htmlspecialchars($row['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['kebele_name'] . ', ' . $row['town_name']); ?></td>
                                        <?php elseif ($report_type === 'certificates'): ?>
                                            <td><?php echo htmlspecialchars($row['certificate_id']); ?></td>
                                            <td><?php echo htmlspecialchars($row['certificate_type']); ?></td>
                                            <td><?php echo htmlspecialchars($row['issued_to']); ?></td>
                                            <td><?php echo date('Y-m-d', strtotime($row['issued_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($row['issued_by_name']); ?></td>
                                            <td><?php echo htmlspecialchars($row['kebele_name'] . ', ' . $row['town_name']); ?></td>
                                        <?php elseif ($report_type === 'users'): ?>
                                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                                            <td><?php echo htmlspecialchars($row['user_type']); ?></td>
                                            <td><?php echo htmlspecialchars($row['activity_type']); ?></td>
                                            <td><?php echo htmlspecialchars($row['activity_details']); ?></td>
                                            <td><?php echo date('Y-m-d H:i:s', strtotime($row['created_at'])); ?></td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <div class="card-footer">
            <div class="text-muted">
                <small>Report generated on <?php echo date('Y-m-d H:i:s'); ?> by <?php echo htmlspecialchars($session->getUserName()); ?></small>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
/**
 * Helper function to get the appropriate Bootstrap badge class for a status
 */
function get_status_class($status) {
    switch ($status) {
        case 'Pending':
            return 'warning';
        case 'Verified':
            return 'info';
        case 'Approved':
            return 'success';
        case 'Rejected':
            return 'danger';
        default:
            return 'secondary';
    }
}

// Include footer template
include_template('global_footer');
?>
