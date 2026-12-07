<?php
/**
 * Marriage Records Module
 * 
 * This module displays marriage records in the Civil and Vital Event Registration System.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Marriage Records';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and has appropriate role
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin() && !$session->isKebeleAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$page_success = '';

// Result message carried over the redirect after a record action (2026-12-07 fix)
if (isset($_GET['msg']) && $_GET['msg'] !== '') {
    $page_success = $_GET['msg'];
}
$records = [];
$total_records = 0;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($current_page - 1) * $records_per_page;

// Get search parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';

// Build query conditions
$conditions = [];
$params = [];

if (!empty($search)) {
    $conditions[] = "(h.first_name LIKE ? OR h.last_name LIKE ? OR w.first_name LIKE ? OR w.last_name LIKE ? OR mr.registration_number LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($status)) {
    $conditions[] = "mr.status = ?";
    $params[] = $status;
}

if (!empty($date_from)) {
    $conditions[] = "mr.registration_date >= ?";
    $params[] = $date_from . ' 00:00:00';
}

if (!empty($date_to)) {
    $conditions[] = "mr.registration_date <= ?";
    $params[] = $date_to . ' 23:59:59';
}

// Add role-based conditions
if ($session->isKebeleAdmin()) {
    $conditions[] = "mr.kebele_id = ?";
    $params[] = $session->getKebeleId();
} elseif ($session->isTownAdmin()) {
    $conditions[] = "mr.town_id = ?";
    $params[] = $session->getTownId();
}

// Build the WHERE clause
$where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// Get total records count
try {
    $count_sql = "SELECT COUNT(*) as total FROM marriage_records mr LEFT JOIN persons h ON mr.husband_id = h.person_id LEFT JOIN persons w ON mr.wife_id = w.person_id $where_clause";
    $result = $db->getRecord($count_sql, $params);
    $total_records = $result['total'];
} catch (Exception $e) {
    $page_error = "Error counting records: " . $e->getMessage();
}

// Calculate total pages
$total_pages = ceil($total_records / $records_per_page);

// Adjust current page if out of bounds
if ($current_page < 1) {
    $current_page = 1;
} elseif ($current_page > $total_pages && $total_pages > 0) {
    $current_page = $total_pages;
}

// Get records for current page
try {
    $sql = "SELECT mr.*, mr.date_of_marriage AS marriage_date, mr.place_of_marriage AS marriage_place, h.first_name as husband_fname, h.middle_name as husband_mname, h.last_name as husband_lname, w.first_name as wife_fname, w.middle_name as wife_mname, w.last_name as wife_lname, k.kebele_name, t.town_name, CONCAT(a.fname, ' ', a.lname) as registered_by_name FROM marriage_records mr LEFT JOIN persons h ON mr.husband_id = h.person_id LEFT JOIN persons w ON mr.wife_id = w.person_id LEFT JOIN kebeles k ON mr.kebele_id = k.kebele_id LEFT JOIN towns t ON mr.town_id = t.town_id LEFT JOIN account a ON mr.registered_by = a.account_id $where_clause ORDER BY mr.registration_date DESC LIMIT $offset, $records_per_page";
    
    $records = $db->getRecords($sql, $params);
} catch (Exception $e) {
    $page_error = "Error fetching records: " . $e->getMessage();
}

// Handle record actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['record_id'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $action = $_POST['action'];
        $record_id = (int)$_POST['record_id'];
        
        try {
            $action_result = null; // affected rows, or false on DB error
            switch ($action) {
                case 'approve':
                    if ($session->isAdmin() || $session->isTownAdmin()) {
                        $action_result = $db->execute(
                            "UPDATE marriage_records SET status = 'Approved', approved_by = ?, approved_at = NOW() WHERE marriage_id = ? AND status = 'Verified'",
                            [$session->getUserId(), $record_id]);
                        if ($action_result === 1) {
                            $page_success = "Record approved successfully.";
                        } elseif ($action_result === false) {
                            $page_error = "Failed to approve record: database error.";
                        } else {
                            $page_error = "Record could not be approved: it is not in Verified status (or does not exist).";
                        }
                    } else {
                        $page_error = "You don't have permission to approve records.";
                    }
                    break;
                case 'reject':
                    if ($session->isAdmin() || $session->isTownAdmin()) {
                        $action_result = $db->execute(
                            "UPDATE marriage_records SET status = 'Rejected', rejected_by = ?, rejected_at = NOW() WHERE marriage_id = ? AND status = 'Verified'",
                            [$session->getUserId(), $record_id]);
                        if ($action_result === 1) {
                            $page_success = "Record rejected successfully.";
                        } elseif ($action_result === false) {
                            $page_error = "Failed to reject record: database error.";
                        } else {
                            $page_error = "Record could not be rejected: it is not in Verified status (or does not exist).";
                        }
                    } else {
                        $page_error = "You don't have permission to reject records.";
                    }
                    break;
                case 'verify':
                    if ($session->isKebeleAdmin()) {
                        $action_result = $db->execute(
                            "UPDATE marriage_records SET status = 'Verified', verified_by = ?, verified_at = NOW() WHERE marriage_id = ? AND status = 'Pending'",
                            [$session->getUserId(), $record_id]);
                        if ($action_result === 1) {
                            $page_success = "Record verified successfully.";
                        } elseif ($action_result === false) {
                            $page_error = "Failed to verify record: database error.";
                        } else {
                            $page_error = "Record could not be verified: it is not in Pending status (or does not exist).";
                        }
                    } else {
                        $page_error = "You don't have permission to verify records.";
                    }
                    break;
                case 'delete':
                    if ($session->isAdmin()) {
                        $action_result = $db->execute("DELETE FROM marriage_records WHERE marriage_id = ?", [$record_id]);
                        if ($action_result === 1) {
                            $page_success = "Record deleted successfully.";
                        } elseif ($action_result === false) {
                            $page_error = "Failed to delete record: database error.";
                        } else {
                            $page_error = "Record could not be deleted: it does not exist.";
                        }
                    } else {
                        $page_error = "You don't have permission to delete records.";
                    }
                    break;
                default:
                    $page_error = "Invalid action.";
                    break;
            }

            if ($page_success !== '') {
                redirect("marriage_records.php?page=$current_page&search=$search&status=$status&date_from=$date_from&date_to=$date_to&msg=" . urlencode($page_success));
            }
            
        } catch (Exception $e) {
            $page_error = "Error processing action: " . $e->getMessage();
        }
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Marriage Records</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="marriage_registration_form.php" class="btn btn-sm btn-outline-primary">
                <i class="fa fa-plus"></i> New Registration
            </a>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                <i class="fa fa-print"></i> Print
            </button>
            <a href="export.php?type=marriage" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-download"></i> Export
            </a>
        </div>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<!-- Search Form -->
<div class="card mb-4">
    <div class="card-header bg-light">
        <h5 class="mb-0">Search Records</h5>
    </div>
    <div class="card-body">
        <form method="get" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="form-inline">
            <div class="form-group mb-2 mr-2">
                <label for="search" class="sr-only">Search</label>
                <input type="text" class="form-control" id="search" name="search" placeholder="Name or ID" value="<?php echo htmlspecialchars($search); ?>">
            </div>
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
                <label for="date_from" class="sr-only">From Date</label>
                <input type="date" class="form-control" id="date_from" name="date_from" placeholder="From Date" value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            <div class="form-group mb-2 mr-2">
                <label for="date_to" class="sr-only">To Date</label>
                <input type="date" class="form-control" id="date_to" name="date_to" placeholder="To Date" value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            <button type="submit" class="btn btn-primary mb-2">Search</button>
            <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="btn btn-secondary mb-2 ml-2">Reset</a>
        </form>
    </div>
</div>

<!-- Records Table -->
<div class="card">
    <div class="card-header bg-white">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Marriage Records</h5>
            <span class="badge badge-primary"><?php echo $total_records; ?> Records</span>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Registration Number</th>
                        <th>Husband</th>
                        <th>Wife</th>
                        <th>Marriage Date</th>
                        <th>Marriage Place</th>
                        <th>Registration Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr>
                            <td colspan="8" class="text-center">No records found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($records as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['registration_number'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($record['husband_fname'] . ' ' . $record['husband_mname'] . ' ' . $record['husband_lname']); ?></td>
                                <td><?php echo htmlspecialchars($record['wife_fname'] . ' ' . $record['wife_mname'] . ' ' . $record['wife_lname']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['marriage_date'])); ?></td>
                                <td><?php echo htmlspecialchars($record['marriage_place']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['registration_date'])); ?></td>
                                <td>
                                    <?php
                                    $status_class = '';
                                    switch ($record['status']) {
                                        case 'Pending':
                                            $status_class = 'badge-warning';
                                            break;
                                        case 'Verified':
                                            $status_class = 'badge-info';
                                            break;
                                        case 'Approved':
                                            $status_class = 'badge-success';
                                            break;
                                        case 'Rejected':
                                            $status_class = 'badge-danger';
                                            break;
                                    }
                                    ?>
                                    <span class="badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($record['status']); ?></span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="view_marriage_record.php?id=<?php echo $record['marriage_id']; ?>" class="btn btn-info" title="View">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        
                                        <?php if ($session->isKebeleAdmin() && $record['status'] === 'Pending'): ?>
                                            <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to verify this record?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                <input type="hidden" name="record_id" value="<?php echo $record['marriage_id']; ?>">
                                                <input type="hidden" name="action" value="verify">
                                                <button type="submit" class="btn btn-success" title="Verify">
                                                    <i class="fa fa-check"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <?php if (($session->isAdmin() || $session->isTownAdmin()) && $record['status'] === 'Verified'): ?>
                                            <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to approve this record?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                <input type="hidden" name="record_id" value="<?php echo $record['marriage_id']; ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="btn btn-success" title="Approve">
                                                    <i class="fa fa-check"></i>
                                                </button>
                                            </form>
                                            
                                            <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to reject this record?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                <input type="hidden" name="record_id" value="<?php echo $record['marriage_id']; ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <button type="submit" class="btn btn-danger" title="Reject">
                                                    <i class="fa fa-times"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <?php if ($session->isAdmin()): ?>
                                            <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this record? This action cannot be undone.');">
                                                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                <input type="hidden" name="record_id" value="<?php echo $record['marriage_id']; ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <button type="submit" class="btn btn-danger" title="Delete">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php if ($total_pages > 1): ?>
        <div class="card-footer">
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center mb-0">
                    <li class="page-item <?php echo $current_page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . "?page=" . ($current_page - 1) . "&search=$search&status=$status&date_from=$date_from&date_to=$date_to"); ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                    
                    <?php for ($i = max(1, $current_page - 2); $i <= min($total_pages, $current_page + 2); $i++): ?>
                        <li class="page-item <?php echo $i === $current_page ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . "?page=$i&search=$search&status=$status&date_from=$date_from&date_to=$date_to"); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $current_page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . "?page=" . ($current_page + 1) . "&search=$search&status=$status&date_from=$date_from&date_to=$date_to"); ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
