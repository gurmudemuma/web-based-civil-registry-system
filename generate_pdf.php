<?php
/**
 * PDF Report Generator
 *
 * This script generates PDF reports for the Civil and Vital Event Registration System.
 */

// Include system initialization
require_once 'includes/init.php';

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}

// Get report parameters
$report_type = isset($_GET['report_type']) ? sanitize_input($_GET['report_type']) : '';
$date_from = isset($_GET['date_from']) ? sanitize_input($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitize_input($_GET['date_to']) : '';
$kebele_id = isset($_GET['kebele_id']) ? (int)$_GET['kebele_id'] : 0;
$town_id = isset($_GET['town_id']) ? (int)$_GET['town_id'] : 0;
$status = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';

// Validate report type
$valid_report_types = ['birth', 'death', 'marriage', 'divorce', 'certificates', 'users', 'summary'];
if (!in_array($report_type, $valid_report_types)) {
    die('Invalid report type');
}

// Check permissions for user reports
if ($report_type === 'users' && !($session->isAdmin() || $session->isTownAdmin())) {
    die('You do not have permission to access user reports');
}

// Set report title and filename
$report_titles = [
    'birth' => 'Birth Registration Report',
    'death' => 'Death Registration Report',
    'marriage' => 'Marriage Registration Report',
    'divorce' => 'Divorce Registration Report',
    'certificates' => 'Certificate Issuance Report',
    'users' => 'User Activity Report',
    'summary' => 'Summary Report'
];

$report_title = $report_titles[$report_type];
$filename = $report_type . '_report_' . date('Y-m-d') . '.pdf';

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
$report_data = [];
$report_columns = [];

try {
    switch ($report_type) {
        case 'birth':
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
            // For summary reports, we'll create a simplified PDF with key statistics
            // This will be handled differently than detailed reports
            break;
    }
} catch (Exception $e) {
    die('Error generating report: ' . $e->getMessage());
}

// Generate PDF using a simple HTML to PDF approach
// In a production environment, you would use a proper PDF library like TCPDF, FPDF, or mPDF
// For this example, we'll use a simple HTML output that can be printed to PDF by the browser

// Set headers for PDF download
header('Content-Type: text/html; charset=utf-8');
//header('Content-Disposition: attachment; filename="' . $filename . '"');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars($report_title); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            font-size: 12px;
        }
        h1 {
            text-align: center;
            margin-bottom: 20px;
        }
        .report-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .report-info {
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: center; margin-bottom: 20px;">
        <button onclick="window.print()">Print Report</button>
        <button onclick="window.close()">Close</button>
    </div>

    <div class="report-header">
        <h1><?php echo htmlspecialchars($report_title); ?></h1>
        <div>Civil and Vital Event Registration System</div>
        <div>Date Range: <?php echo htmlspecialchars($date_from); ?> to <?php echo htmlspecialchars($date_to); ?></div>
    </div>

    <div class="report-info">
        <div>Generated on: <?php echo date('Y-m-d H:i:s'); ?></div>
        <div>Generated by: <?php echo htmlspecialchars($session->getUserName()); ?></div>
        <?php if (!empty($town_id) && isset($report_data[0]['town_name'])): ?>
            <div>Town: <?php echo htmlspecialchars($report_data[0]['town_name']); ?></div>
        <?php endif; ?>
        <?php if (!empty($kebele_id) && isset($report_data[0]['kebele_name'])): ?>
            <div>Kebele: <?php echo htmlspecialchars($report_data[0]['kebele_name']); ?></div>
        <?php endif; ?>
        <?php if (!empty($status)): ?>
            <div>Status: <?php echo htmlspecialchars($status); ?></div>
        <?php endif; ?>
    </div>

    <?php if ($report_type === 'summary'): ?>
        <!-- Summary Report -->
        <h2>Summary Statistics</h2>
        <p>This report provides a summary of registration statistics for the selected period.</p>

        <!-- We would include summary statistics here -->
        <div>Please view the summary report online for detailed statistics.</div>
    <?php else: ?>
        <!-- Detailed Report -->
        <table>
            <thead>
                <tr>
                    <?php foreach ($report_columns as $column): ?>
                        <th><?php echo htmlspecialchars($column); ?></th>
                    <?php endforeach; ?>
                    <th>Location</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($report_data)): ?>
                    <tr>
                        <td colspan="<?php echo count($report_columns) + 1; ?>" style="text-align: center;">No data found for the selected criteria.</td>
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
                                <td><?php echo htmlspecialchars($row['status']); ?></td>
                                <td><?php echo htmlspecialchars($row['kebele_name'] . ', ' . $row['town_name']); ?></td>
                            <?php elseif ($report_type === 'death'): ?>
                                <td><?php echo htmlspecialchars($row['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['fname'] . ' ' . $row['mname'] . ' ' . $row['lname']); ?></td>
                                <td><?php echo htmlspecialchars($row['gender']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($row['date_of_death'])); ?></td>
                                <td><?php echo htmlspecialchars($row['place_of_death']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($row['registration_date'])); ?></td>
                                <td><?php echo htmlspecialchars($row['status']); ?></td>
                                <td><?php echo htmlspecialchars($row['kebele_name'] . ', ' . $row['town_name']); ?></td>
                            <?php elseif ($report_type === 'marriage'): ?>
                                <td><?php echo htmlspecialchars($row['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['husband_fname'] . ' ' . $row['husband_mname'] . ' ' . $row['husband_lname']); ?></td>
                                <td><?php echo htmlspecialchars($row['wife_fname'] . ' ' . $row['wife_mname'] . ' ' . $row['wife_lname']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($row['marriage_date'])); ?></td>
                                <td><?php echo htmlspecialchars($row['marriage_place']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($row['registration_date'])); ?></td>
                                <td><?php echo htmlspecialchars($row['status']); ?></td>
                                <td><?php echo htmlspecialchars($row['kebele_name'] . ', ' . $row['town_name']); ?></td>
                            <?php elseif ($report_type === 'divorce'): ?>
                                <td><?php echo htmlspecialchars($row['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['husband_fname'] . ' ' . $row['husband_mname'] . ' ' . $row['husband_lname']); ?></td>
                                <td><?php echo htmlspecialchars($row['wife_fname'] . ' ' . $row['wife_mname'] . ' ' . $row['wife_lname']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($row['divorce_date'])); ?></td>
                                <td><?php echo htmlspecialchars($row['court_name']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($row['registration_date'])); ?></td>
                                <td><?php echo htmlspecialchars($row['status']); ?></td>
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
                                <td><?php echo htmlspecialchars($row['town_name'] ?? 'System'); ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="footer">
        <p>This is an official report generated by the Civil and Vital Event Registration System.</p>
        <p>© <?php echo date('Y'); ?> - All Rights Reserved</p>
    </div>
</body>
</html>
