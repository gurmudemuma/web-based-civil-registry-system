<?php
/**
 * System Logs
 *
 * This file allows administrators to view system logs.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'System Logs';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and is an admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$page_success = '';
$logs = [];
$log_types = ['activity', 'security', 'error', 'audit'];
$selected_log_type = isset($_GET['type']) && in_array($_GET['type'], $log_types) ? $_GET['type'] : 'activity';
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 50;

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        
        if ($action === 'clear_logs') {
            $log_type = isset($_POST['log_type']) ? trim($_POST['log_type']) : '';
            
            // Validate input
            if (empty($log_type) || !in_array($log_type, $log_types)) {
                $page_error = 'Invalid log type.';
            } else {
                // Clear logs
                $table = '';
                
                switch ($log_type) {
                    case 'activity':
                        $table = 'user_activity_log';
                        break;
                    case 'security':
                        $table = 'security_log';
                        break;
                    case 'error':
                        $table = 'error_log';
                        break;
                    case 'audit':
                        $table = 'audit_log';
                        break;
                }
                
                if (!empty($table)) {
                    $sql = "DELETE FROM $table";
                    $result = $db->execute($sql);
                    
                    if ($result) {
                        $page_success = ucfirst($log_type) . ' logs cleared successfully.';
                        
                        // Log activity
                        log_activity(ucfirst($log_type) . ' logs cleared', 'system', 0);
                    } else {
                        $page_error = 'Failed to clear ' . $log_type . ' logs. Please try again.';
                    }
                }
            }
        }
    }
}

// Build query based on log type
$where_clauses = [];
$params = [];

if (!empty($search_term)) {
    $where_clauses[] = "message LIKE ?";
    $params[] = "%$search_term%";
}

if (!empty($date_from)) {
    $where_clauses[] = "log_date >= ?";
    $params[] = $date_from . ' 00:00:00';
}

if (!empty($date_to)) {
    $where_clauses[] = "log_date <= ?";
    $params[] = $date_to . ' 23:59:59';
}

$where_clause = !empty($where_clauses) ? "WHERE " . implode(" AND ", $where_clauses) : "";

// Get logs based on log type
$table = '';
$columns = '';

switch ($selected_log_type) {
    case 'activity':
        $table = 'user_activity_log';
        $columns = 'log_id, user_id, message, log_date, ip_address, user_agent, module, record_id';
        break;
    case 'security':
        $table = 'security_log';
        $columns = 'log_id, user_id, message, log_date, ip_address, user_agent, severity, details';
        break;
    case 'error':
        $table = 'error_log';
        $columns = 'log_id, message, log_date, file, line, trace, severity';
        break;
    case 'audit':
        $table = 'audit_log';
        $columns = 'log_id, user_id, action, table_name, record_id, old_values, new_values, log_date, ip_address';
        break;
}

// Count total logs
$count_sql = "SELECT COUNT(*) as count FROM $table $where_clause";
$count_result = $db->getRecord($count_sql, $params);
$total_logs = $count_result ? $count_result['count'] : 0;
$total_pages = ceil($total_logs / $per_page);

// Adjust page if out of range
if ($page < 1) {
    $page = 1;
} elseif ($page > $total_pages && $total_pages > 0) {
    $page = $total_pages;
}

// Calculate offset
$offset = ($page - 1) * $per_page;

// Get logs with pagination
$sql = "SELECT $columns FROM $table $where_clause ORDER BY log_date DESC LIMIT $offset, $per_page";
$logs = $db->getRecords($sql, $params);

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
            <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="modal" data-target="#exportLogsModal">
                <i class="fa fa-download"></i> Export
            </button>
        </div>
        <button type="button" class="btn btn-sm btn-danger" data-toggle="modal" data-target="#clearLogsModal">
            <i class="fa fa-trash"></i> Clear Logs
        </button>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<!-- Log Type Tabs -->
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?php echo $selected_log_type === 'activity' ? 'active' : ''; ?>" href="?type=activity">Activity Logs</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $selected_log_type === 'security' ? 'active' : ''; ?>" href="?type=security">Security Logs</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $selected_log_type === 'error' ? 'active' : ''; ?>" href="?type=error">Error Logs</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $selected_log_type === 'audit' ? 'active' : ''; ?>" href="?type=audit">Audit Logs</a>
    </li>
</ul>

<!-- Search Form -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Search Logs</h5>
    </div>
    <div class="card-body">
        <form method="get" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
            <input type="hidden" name="type" value="<?php echo htmlspecialchars($selected_log_type); ?>">
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="search">Search Term</label>
                        <input type="text" class="form-control" id="search" name="search" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Search in logs...">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="date_from">Date From</label>
                        <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="date_to">Date To</label>
                        <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary btn-block">Search</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Log List -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0"><?php echo ucfirst($selected_log_type); ?> Logs</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <?php if ($selected_log_type === 'activity'): ?>
                            <th>ID</th>
                            <th>User ID</th>
                            <th>Message</th>
                            <th>Date</th>
                            <th>IP Address</th>
                            <th>Module</th>
                            <th>Record ID</th>
                        <?php elseif ($selected_log_type === 'security'): ?>
                            <th>ID</th>
                            <th>User ID</th>
                            <th>Message</th>
                            <th>Date</th>
                            <th>IP Address</th>
                            <th>Severity</th>
                            <th>Details</th>
                        <?php elseif ($selected_log_type === 'error'): ?>
                            <th>ID</th>
                            <th>Message</th>
                            <th>Date</th>
                            <th>File</th>
                            <th>Line</th>
                            <th>Severity</th>
                        <?php elseif ($selected_log_type === 'audit'): ?>
                            <th>ID</th>
                            <th>User ID</th>
                            <th>Action</th>
                            <th>Table</th>
                            <th>Record ID</th>
                            <th>Date</th>
                            <th>IP Address</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No logs found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <?php if ($selected_log_type === 'activity'): ?>
                                    <td><?php echo htmlspecialchars($log['log_id']); ?></td>
                                    <td><?php echo htmlspecialchars($log['user_id']); ?></td>
                                    <td><?php echo htmlspecialchars($log['message']); ?></td>
                                    <td><?php echo date('Y-m-d H:i:s', strtotime($log['log_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                    <td><?php echo htmlspecialchars($log['module']); ?></td>
                                    <td><?php echo htmlspecialchars($log['record_id']); ?></td>
                                <?php elseif ($selected_log_type === 'security'): ?>
                                    <td><?php echo htmlspecialchars($log['log_id']); ?></td>
                                    <td><?php echo htmlspecialchars($log['user_id']); ?></td>
                                    <td><?php echo htmlspecialchars($log['message']); ?></td>
                                    <td><?php echo date('Y-m-d H:i:s', strtotime($log['log_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                    <td>
                                        <?php if ($log['severity'] === 'info'): ?>
                                            <span class="badge badge-info">Info</span>
                                        <?php elseif ($log['severity'] === 'warning'): ?>
                                            <span class="badge badge-warning">Warning</span>
                                        <?php elseif ($log['severity'] === 'error'): ?>
                                            <span class="badge badge-danger">Error</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary"><?php echo htmlspecialchars(ucfirst($log['severity'])); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#detailsModal<?php echo $log['log_id']; ?>">
                                            <i class="fa fa-info-circle"></i> Details
                                        </button>
                                    </td>
                                <?php elseif ($selected_log_type === 'error'): ?>
                                    <td><?php echo htmlspecialchars($log['log_id']); ?></td>
                                    <td><?php echo htmlspecialchars($log['message']); ?></td>
                                    <td><?php echo date('Y-m-d H:i:s', strtotime($log['log_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($log['file']); ?></td>
                                    <td><?php echo htmlspecialchars($log['line']); ?></td>
                                    <td>
                                        <?php if ($log['severity'] === 'info'): ?>
                                            <span class="badge badge-info">Info</span>
                                        <?php elseif ($log['severity'] === 'warning'): ?>
                                            <span class="badge badge-warning">Warning</span>
                                        <?php elseif ($log['severity'] === 'error'): ?>
                                            <span class="badge badge-danger">Error</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary"><?php echo htmlspecialchars(ucfirst($log['severity'])); ?></span>
                                        <?php endif; ?>
                                    </td>
                                <?php elseif ($selected_log_type === 'audit'): ?>
                                    <td><?php echo htmlspecialchars($log['log_id']); ?></td>
                                    <td><?php echo htmlspecialchars($log['user_id']); ?></td>
                                    <td><?php echo htmlspecialchars($log['action']); ?></td>
                                    <td><?php echo htmlspecialchars($log['table_name']); ?></td>
                                    <td><?php echo htmlspecialchars($log['record_id']); ?></td>
                                    <td><?php echo date('Y-m-d H:i:s', strtotime($log['log_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?type=<?php echo $selected_log_type; ?>&page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search_term); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?type=<?php echo $selected_log_type; ?>&page=<?php echo $i; ?>&search=<?php echo urlencode($search_term); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?type=<?php echo $selected_log_type; ?>&page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search_term); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<!-- Clear Logs Modal -->
<div class="modal fade" id="clearLogsModal" tabindex="-1" role="dialog" aria-labelledby="clearLogsModalLabel" aria-hidden="true">
    <!-- Modal content would go here -->
</div>

<!-- Export Logs Modal -->
<div class="modal fade" id="exportLogsModal" tabindex="-1" role="dialog" aria-labelledby="exportLogsModalLabel" aria-hidden="true">
    <!-- Modal content would go here -->
</div>

<?php
// Include footer template
include_template('global_footer');
?>
