<?php
/**
 * Town Reports
 *
 * Town-level reports for a town administrator: totals by event type and
 * status, a per-kebele breakdown, certificates issued, and recent records.
 * Created 2026-12-07: town_dashboard_fallback.php linked here (nav + quick
 * action), but this page did not exist (404).
 *
 * Scope: a town admin sees ONLY their own town (town_id is forced from the
 * session and any ?town_id parameter is ignored). A system admin may pass
 * ?town_id=<id> to view one town, or no town_id to see all towns combined.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Town Reports';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and is a town admin or system admin
if (!$session->isLoggedIn() || (!$session->isTownAdmin() && !$session->isAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';

// Scope: town admins are locked to their own town; admins may filter.
$town_id = 0;
$town_name = 'All Towns';
if ($session->isTownAdmin()) {
    $town_id = (int)$session->getTownId();
} elseif (isset($_GET['town_id']) && ctype_digit($_GET['town_id'])) {
    $town_id = (int)$_GET['town_id'];
}

// Filters (same defaults as reports.php: current month)
$date_from = isset($_GET['date_from']) ? sanitize_input($_GET['date_from']) : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? sanitize_input($_GET['date_to']) : date('Y-m-d');
$kebele_id = isset($_GET['kebele_id']) ? (int)$_GET['kebele_id'] : 0;
$status = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';

$towns = [];
$kebeles = [];
$counts = ['birth' => [], 'death' => [], 'marriage' => [], 'divorce' => []];
$totals = ['birth' => 0, 'death' => 0, 'marriage' => 0, 'divorce' => 0];
$kebele_breakdown = [];
$certificates_issued = 0;
$recent = [];

try {
    // Town name + town list (admin filter dropdown)
    if ($town_id > 0) {
        $town = $db->getRecord("SELECT town_name FROM towns WHERE town_id = ?", [$town_id]);
        if ($town) {
            $town_name = $town['town_name'];
        } else {
            $page_error = 'Town not found.';
            $town_id = 0;
            $town_name = 'All Towns';
        }
    }
    if ($session->isAdmin()) {
        $towns = $db->getRecords("SELECT town_id, town_name FROM towns ORDER BY town_name");
    }

    // Kebeles in scope (for the filter dropdown and the breakdown)
    if ($town_id > 0) {
        $kebeles = $db->getRecords("SELECT kebele_id, kebele_name FROM kebeles WHERE town_id = ? ORDER BY kebele_name", [$town_id]);
    } else {
        $kebeles = $db->getRecords("SELECT k.kebele_id, k.kebele_name, t.town_name FROM kebeles k JOIN towns t ON k.town_id = t.town_id ORDER BY t.town_name, k.kebele_name");
    }

    // Per-type counts by status within the date range (kebele filter applies)
    $tables = [
        'birth' => 'birth_records',
        'death' => 'death_records',
        'marriage' => 'marriage_records',
        'divorce' => 'divorce_records',
    ];
    foreach ($tables as $type => $table) {
        $conditions = ["registration_date >= ?", "registration_date <= ?"];
        $params = [$date_from . ' 00:00:00', $date_to . ' 23:59:59'];
        if ($town_id > 0) {
            $conditions[] = "town_id = ?";
            $params[] = $town_id;
        }
        if ($kebele_id > 0) {
            $conditions[] = "kebele_id = ?";
            $params[] = $kebele_id;
        }
        $where = 'WHERE ' . implode(' AND ', $conditions);
        $rows = $db->getRecords("SELECT status, COUNT(*) AS c FROM $table $where GROUP BY status", $params);
        foreach ($rows as $row) {
            $counts[$type][$row['status']] = (int)$row['c'];
            $totals[$type] += (int)$row['c'];
        }
    }

    // Per-kebele breakdown (all statuses, same date range)
    foreach ($kebeles as $k) {
        $kebele_breakdown[$k['kebele_id']] = [
            'kebele_name' => $k['kebele_name'],
            'town_name' => $k['town_name'] ?? $town_name,
            'birth' => 0, 'death' => 0, 'marriage' => 0, 'divorce' => 0,
        ];
    }
    foreach ($tables as $type => $table) {
        $conditions = ["registration_date >= ?", "registration_date <= ?"];
        $params = [$date_from . ' 00:00:00', $date_to . ' 23:59:59'];
        if ($town_id > 0) {
            $conditions[] = "town_id = ?";
            $params[] = $town_id;
        }
        if ($kebele_id > 0) {
            $conditions[] = "kebele_id = ?";
            $params[] = $kebele_id;
        }
        $where = 'WHERE ' . implode(' AND ', $conditions);
        $rows = $db->getRecords("SELECT kebele_id, COUNT(*) AS c FROM $table $where GROUP BY kebele_id", $params);
        foreach ($rows as $row) {
            if (isset($kebele_breakdown[$row['kebele_id']])) {
                $kebele_breakdown[$row['kebele_id']][$type] = (int)$row['c'];
            }
        }
    }

    // Certificates issued for records in scope
    $cert_conditions = ["c.status = 'Issued'"];
    $cert_params = [];
    // A certificate belongs to a town through its record; check all four tables.
    $cert_sql_parts = [];
    foreach (['Birth' => 'birth_records', 'Death' => 'death_records', 'Marriage' => 'marriage_records', 'Divorce' => 'divorce_records'] as $ctype => $table) {
        $pk = ['birth_records' => 'birth_id', 'death_records' => 'death_id', 'marriage_records' => 'marriage_id', 'divorce_records' => 'divorce_id'][$table];
        $conds = ["r.registration_date >= ?", "r.registration_date <= ?"];
        $p = [$date_from . ' 00:00:00', $date_to . ' 23:59:59'];
        if ($town_id > 0) {
            $conds[] = "r.town_id = ?";
            $p[] = $town_id;
        }
        if ($kebele_id > 0) {
            $conds[] = "r.kebele_id = ?";
            $p[] = $kebele_id;
        }
        $cert_sql_parts[] = "SELECT c.certificate_id FROM certificates c JOIN $table r ON c.record_id = r.$pk WHERE c.certificate_type = '$ctype' AND " . implode(' AND ', $conds);
        $cert_params = array_merge($cert_params, $p);
    }
    $cert_rows = $db->getRecords(implode(' UNION ALL ', $cert_sql_parts), $cert_params);
    $certificates_issued = count($cert_rows);

    // Recent records across all four types (status filter applies here).
    // NOTE (2026-12-07 fix): every column here MUST be qualified with r.
    // — persons also has date_of_birth and status, so unqualified names
    // make the whole UNION fail with "Column ... is ambiguous" and the
    // recent list silently renders empty.
    $recent_conditions = ["r.registration_date >= ?", "r.registration_date <= ?"];
    $recent_params = [$date_from . ' 00:00:00', $date_to . ' 23:59:59'];
    if ($town_id > 0) {
        $recent_conditions[] = "r.town_id = ?";
        $recent_params[] = $town_id;
    }
    if ($kebele_id > 0) {
        $recent_conditions[] = "r.kebele_id = ?";
        $recent_params[] = $kebele_id;
    }
    if ($status !== '') {
        $recent_conditions[] = "r.status = ?";
        $recent_params[] = $status;
    }
    $recent_where = 'WHERE ' . implode(' AND ', $recent_conditions);
    $recent_sql = "(SELECT 'Birth' AS event_type, r.registration_number, CONCAT_WS(' ', p.first_name, p.middle_name, p.last_name) AS name_display, r.date_of_birth AS event_date, r.registration_date, r.status FROM birth_records r JOIN persons p ON r.child_id = p.person_id $recent_where) "
        . "UNION ALL (SELECT 'Death' AS event_type, r.registration_number, CONCAT_WS(' ', p.first_name, p.middle_name, p.last_name) AS name_display, r.date_of_death AS event_date, r.registration_date, r.status FROM death_records r JOIN persons p ON r.person_id = p.person_id $recent_where) "
        . "UNION ALL (SELECT 'Marriage' AS event_type, r.registration_number, CONCAT_WS(' ', h.first_name, h.last_name, '&', w.first_name, w.last_name) AS name_display, r.date_of_marriage AS event_date, r.registration_date, r.status FROM marriage_records r JOIN persons h ON r.husband_id = h.person_id JOIN persons w ON r.wife_id = w.person_id $recent_where) "
        . "UNION ALL (SELECT 'Divorce' AS event_type, r.registration_number, CONCAT_WS(' ', h.first_name, h.last_name, '&', w.first_name, w.last_name) AS name_display, r.date_of_divorce AS event_date, r.registration_date, r.status FROM divorce_records r JOIN persons h ON r.husband_id = h.person_id JOIN persons w ON r.wife_id = w.person_id $recent_where) "
        . "ORDER BY registration_date DESC LIMIT 10";
    // The same WHERE placeholders repeat four times (once per UNION branch).
    $recent_all_params = array_merge($recent_params, $recent_params, $recent_params, $recent_params);
    $recent = $db->getRecords($recent_sql, $recent_all_params);
} catch (Exception $e) {
    $page_error = 'Error generating report: ' . $e->getMessage();
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Town Reports — <?php echo htmlspecialchars($town_name); ?></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="town_dashboard_fallback.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-arrow-left"></i> Back to Dashboard
            </a>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                <i class="fa fa-print"></i> Print
            </button>
        </div>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-header bg-light">
        <h5 class="mb-0">Report Filters</h5>
    </div>
    <div class="card-body">
        <form method="get" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="form-inline">
            <?php if ($session->isAdmin()): ?>
            <div class="form-group mb-2 mr-2">
                <label for="town_id" class="sr-only">Town</label>
                <select class="form-control" id="town_id" name="town_id">
                    <option value="">All Towns</option>
                    <?php foreach ($towns as $t): ?>
                        <option value="<?php echo $t['town_id']; ?>" <?php echo $town_id === (int)$t['town_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['town_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="form-group mb-2 mr-2">
                <label for="kebele_id" class="sr-only">Kebele</label>
                <select class="form-control" id="kebele_id" name="kebele_id">
                    <option value="">All Kebeles</option>
                    <?php foreach ($kebeles as $k): ?>
                        <option value="<?php echo $k['kebele_id']; ?>" <?php echo $kebele_id === (int)$k['kebele_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($k['kebele_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group mb-2 mr-2">
                <label for="status" class="sr-only">Status</label>
                <select class="form-control" id="status" name="status">
                    <option value="">All Statuses</option>
                    <?php foreach (['Pending', 'Verified', 'Approved', 'Rejected'] as $s): ?>
                        <option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group mb-2 mr-2">
                <label for="date_from" class="sr-only">From Date</label>
                <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            <div class="form-group mb-2 mr-2">
                <label for="date_to" class="sr-only">To Date</label>
                <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            <button type="submit" class="btn btn-primary mb-2">Generate Report</button>
            <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="btn btn-secondary mb-2 ml-2">Reset</a>
        </form>
        <p class="text-muted mb-0">Showing records from <?php echo htmlspecialchars($date_from); ?> to <?php echo htmlspecialchars($date_to); ?> for <?php echo htmlspecialchars($town_name); ?>.</p>
    </div>
</div>

<!-- Summary cards -->
<div class="row mb-4">
    <?php
    $type_labels = ['birth' => 'Births', 'death' => 'Deaths', 'marriage' => 'Marriages', 'divorce' => 'Divorces'];
    $type_colors = ['birth' => 'bg-primary', 'death' => 'bg-secondary', 'marriage' => 'bg-success', 'divorce' => 'bg-warning'];
    foreach ($type_labels as $type => $label):
    ?>
    <div class="col-md-3">
        <div class="card <?php echo $type_colors[$type]; ?> text-white">
            <div class="card-body">
                <h5 class="card-title"><?php echo $label; ?></h5>
                <h2><?php echo $totals[$type]; ?></h2>
                <p class="mb-0">
                    <?php foreach (['Pending', 'Verified', 'Approved', 'Rejected'] as $s): ?>
                        <?php echo $s; ?>: <?php echo $counts[$type][$s] ?? 0; ?><?php echo $s !== 'Rejected' ? ' &middot; ' : ''; ?>
                    <?php endforeach; ?>
                </p>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">Certificates Issued</h5>
                <h2><?php echo $certificates_issued; ?></h2>
            </div>
        </div>
    </div>
</div>

<!-- Per-kebele breakdown -->
<div class="card mb-4">
    <div class="card-header bg-white">
        <h5 class="mb-0">Records by Kebele</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Kebele</th>
                        <th>Births</th>
                        <th>Deaths</th>
                        <th>Marriages</th>
                        <th>Divorces</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($kebele_breakdown)): ?>
                        <tr><td colspan="6" class="text-center">No kebeles found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($kebele_breakdown as $kb): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($kb['kebele_name']); ?><?php echo $town_id === 0 ? ' (' . htmlspecialchars($kb['town_name']) . ')' : ''; ?></td>
                                <td><?php echo $kb['birth']; ?></td>
                                <td><?php echo $kb['death']; ?></td>
                                <td><?php echo $kb['marriage']; ?></td>
                                <td><?php echo $kb['divorce']; ?></td>
                                <td><?php echo $kb['birth'] + $kb['death'] + $kb['marriage'] + $kb['divorce']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Recent records -->
<div class="card mb-4">
    <div class="card-header bg-white">
        <h5 class="mb-0">Recent Records</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Type</th>
                        <th>Registration Number</th>
                        <th>Name</th>
                        <th>Event Date</th>
                        <th>Registration Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent)): ?>
                        <tr><td colspan="7" class="text-center">No records found for the selected filters.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['event_type']); ?></td>
                                <td><?php echo htmlspecialchars($row['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['name_display']); ?></td>
                                <td><?php echo !empty($row['event_date']) ? date('Y-m-d', strtotime($row['event_date'])) : ''; ?></td>
                                <td><?php echo !empty($row['registration_date']) ? date('Y-m-d', strtotime($row['registration_date'])) : ''; ?></td>
                                <td><?php echo htmlspecialchars($row['status']); ?></td>
                                <td>
                                    <a href="view_<?php echo strtolower($row['event_type']); ?>_record.php?reg_number=<?php echo urlencode($row['registration_number']); ?>" class="btn btn-sm btn-info">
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
</div>

<?php
// Include footer template
include_template('global_footer');
?>
