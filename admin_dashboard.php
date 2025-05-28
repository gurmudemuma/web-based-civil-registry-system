<?php
/**
 * Admin Dashboard
 *
 * This page serves as the main dashboard for administrators.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Admin Dashboard';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and is admin
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}

if (!$session->isAdmin()) {
    redirect('index.php?msg=access_denied');
}

// Get system statistics
$stats = [];

try {
    // Count users by type
    $sql = "SELECT user_type, COUNT(*) as count FROM account GROUP BY user_type";
    $user_stats = $db->getRecords($sql);

    $stats['users'] = [
        'total' => 0,
        'admin' => 0,
        'town_admin' => 0,
        'kebele_admin' => 0,
        'resident' => 0
    ];

    foreach ($user_stats as $stat) {
        $stats['users'][$stat['user_type']] = $stat['count'];
        $stats['users']['total'] += $stat['count'];
    }

    // Count towns and kebeles
    $sql = "SELECT COUNT(*) as count FROM towns";
    $result = $db->getRecord($sql);
    $stats['towns'] = $result ? $result['count'] : 0;

    $sql = "SELECT COUNT(*) as count FROM kebeles";
    $result = $db->getRecord($sql);
    $stats['kebeles'] = $result ? $result['count'] : 0;

    // Count registrations
    $sql = "SELECT COUNT(*) as count FROM birth_records";
    $result = $db->getRecord($sql);
    $stats['birth_records'] = $result ? $result['count'] : 0;

    $sql = "SELECT COUNT(*) as count FROM death_records";
    $result = $db->getRecord($sql);
    $stats['death_records'] = $result ? $result['count'] : 0;

    $sql = "SELECT COUNT(*) as count FROM marriage_records";
    $result = $db->getRecord($sql);
    $stats['marriage_records'] = $result ? $result['count'] : 0;

    $sql = "SELECT COUNT(*) as count FROM divorce_records";
    $result = $db->getRecord($sql);
    $stats['divorce_records'] = $result ? $result['count'] : 0;

    // Count certificates
    $sql = "SELECT COUNT(*) as count FROM certificates";
    $result = $db->getRecord($sql);
    $stats['certificates'] = $result ? $result['count'] : 0;

    // Get recent user activity
    $sql = "SELECT a.activity_type, a.activity_details, a.created_at, u.username, u.user_type
            FROM user_activity_log a
            JOIN account u ON a.user_id = u.account_id
            ORDER BY a.created_at DESC
            LIMIT 10";
    $recent_activity = $db->getRecords($sql);

    // Get system status
    $system_status = check_system_status();

} catch (Exception $e) {
    $page_error = 'Error loading dashboard data: ' . $e->getMessage();
}

// Include header template
try {
    include_template('global_header', [
        'page_title' => $page_title,
        'show_sidebar' => $show_sidebar
    ]);
} catch (Exception $e) {
    // Fallback to direct include if template system fails
    echo "<!-- Template system error: " . htmlspecialchars($e->getMessage()) . " -->";
    echo "<h1>$page_title</h1>";
    echo "<p>Welcome to the admin dashboard.</p>";
    echo "<p>The template system encountered an error. Please check the system logs.</p>";

    // Log the error
    log_error("Template system error: " . $e->getMessage());
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Admin Dashboard</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="system_config.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-cog"></i> System Config
            </a>
            <a href="system_dashboard.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-dashboard"></i> System Dashboard
            </a>
            <a href="reports.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-bar-chart"></i> Reports
            </a>
        </div>
    </div>
</div>

<?php if (isset($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-3">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Users</h5>
            </div>
            <div class="card-body">
                <h1 class="display-4 text-center"><?php echo number_format($stats['users']['total']); ?></h1>
                <div class="list-group mt-3">
                    <a href="user_management.php?type=admin" class="list-group-item d-flex justify-content-between align-items-center">
                        Administrators
                        <span class="badge bg-primary rounded-pill"><?php echo number_format($stats['users']['admin']); ?></span>
                    </a>
                    <a href="user_management.php?type=town_admin" class="list-group-item d-flex justify-content-between align-items-center">
                        Town Admins
                        <span class="badge bg-primary rounded-pill"><?php echo number_format($stats['users']['town_admin']); ?></span>
                    </a>
                    <a href="user_management.php?type=kebele_admin" class="list-group-item d-flex justify-content-between align-items-center">
                        Kebele Admins
                        <span class="badge bg-primary rounded-pill"><?php echo number_format($stats['users']['kebele_admin']); ?></span>
                    </a>
                    <a href="user_management.php?type=resident" class="list-group-item d-flex justify-content-between align-items-center">
                        Residents
                        <span class="badge bg-primary rounded-pill"><?php echo number_format($stats['users']['resident']); ?></span>
                    </a>
                </div>
            </div>
            <div class="card-footer">
                <a href="user_management.php" class="btn btn-sm btn-primary w-100">
                    <i class="fa fa-users"></i> Manage Users
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="card-title mb-0">Locations</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h2><?php echo number_format($stats['towns']); ?></h2>
                        <p>Towns</p>
                    </div>
                    <div class="col-6">
                        <h2><?php echo number_format($stats['kebeles']); ?></h2>
                        <p>Kebeles</p>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <div class="row">
                    <div class="col-6">
                        <a href="town_management.php" class="btn btn-sm btn-success w-100">
                            <i class="fa fa-building"></i> Towns
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="kebele_management.php" class="btn btn-sm btn-success w-100">
                            <i class="fa fa-map-marker"></i> Kebeles
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="card-title mb-0">Registrations</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h3><?php echo number_format($stats['birth_records']); ?></h3>
                        <p>Births</p>
                    </div>
                    <div class="col-6">
                        <h3><?php echo number_format($stats['death_records']); ?></h3>
                        <p>Deaths</p>
                    </div>
                </div>
                <div class="row text-center mt-3">
                    <div class="col-6">
                        <h3><?php echo number_format($stats['marriage_records']); ?></h3>
                        <p>Marriages</p>
                    </div>
                    <div class="col-6">
                        <h3><?php echo number_format($stats['divorce_records']); ?></h3>
                        <p>Divorces</p>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <div class="row mb-2">
                    <div class="col-6">
                        <a href="birth_records.php" class="btn btn-sm btn-info w-100">
                            <i class="fa fa-child"></i> Births
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="death_records.php" class="btn btn-sm btn-info w-100">
                            <i class="fa fa-plus-square"></i> Deaths
                        </a>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <a href="marriage_records.php" class="btn btn-sm btn-info w-100">
                            <i class="fa fa-heart"></i> Marriages
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="divorce_records.php" class="btn btn-sm btn-info w-100">
                            <i class="fa fa-chain-broken"></i> Divorces
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="card-title mb-0">Certificates</h5>
            </div>
            <div class="card-body">
                <h1 class="display-4 text-center"><?php echo number_format($stats['certificates']); ?></h1>
                <p class="text-center">Total Certificates Issued</p>
            </div>
            <div class="card-footer">
                <a href="certificate_management.php" class="btn btn-sm btn-warning w-100">
                    <i class="fa fa-certificate"></i> Manage Certificates
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Recent Activity</h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_activity)): ?>
                    <div class="alert alert-info">No recent activity found.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Activity</th>
                                    <th>Details</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_activity as $activity): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($activity['username']); ?> (<?php echo htmlspecialchars($activity['user_type']); ?>)</td>
                                        <td><?php echo htmlspecialchars($activity['activity_type']); ?></td>
                                        <td><?php echo htmlspecialchars($activity['activity_details']); ?></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($activity['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-footer">
                <a href="system_logs.php" class="btn btn-sm btn-primary w-100">
                    <i class="fa fa-list"></i> View All Logs
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">System Status</h5>
            </div>
            <div class="card-body">
                <ul class="list-group">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Database Connection
                        <?php if ($system_status['database']): ?>
                            <span class="badge bg-success">Connected</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Disconnected</span>
                        <?php endif; ?>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Session Status
                        <?php if ($system_status['session']): ?>
                            <span class="badge bg-success">Active</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Inactive</span>
                        <?php endif; ?>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Logs Directory
                        <?php if ($system_status['logs_writable']): ?>
                            <span class="badge bg-success">Writable</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Not Writable</span>
                        <?php endif; ?>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Uploads Directory
                        <?php if ($system_status['uploads_writable']): ?>
                            <span class="badge bg-success">Writable</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Not Writable</span>
                        <?php endif; ?>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        PHP Version
                        <span class="badge bg-info"><?php echo phpversion(); ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Environment
                        <span class="badge bg-info"><?php echo ENVIRONMENT; ?></span>
                    </li>
                </ul>
            </div>
            <div class="card-footer">
                <a href="system_health.php" class="btn btn-sm btn-primary w-100">
                    <i class="fa fa-heartbeat"></i> System Health
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Our Registration Services</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-child fa-3x text-primary mb-3"></i>
                                <h5>Birth Registration</h5>
                                <p class="small">Manage birth registrations and certificates</p>
                                <div class="btn-group">
                                    <a href="birth_registration.php" class="btn btn-sm btn-primary">Register</a>
                                    <a href="birth_records.php" class="btn btn-sm btn-outline-primary">Records</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-plus-square fa-3x text-danger mb-3"></i>
                                <h5>Death Registration</h5>
                                <p class="small">Manage death registrations and certificates</p>
                                <div class="btn-group">
                                    <a href="death_registration.php" class="btn btn-sm btn-danger">Register</a>
                                    <a href="death_records.php" class="btn btn-sm btn-outline-danger">Records</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-heart fa-3x text-success mb-3"></i>
                                <h5>Marriage Registration</h5>
                                <p class="small">Manage marriage registrations and certificates</p>
                                <div class="btn-group">
                                    <a href="marriage_registration.php" class="btn btn-sm btn-success">Register</a>
                                    <a href="marriage_records.php" class="btn btn-sm btn-outline-success">Records</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-chain-broken fa-3x text-warning mb-3"></i>
                                <h5>Divorce Registration</h5>
                                <p class="small">Manage divorce registrations and certificates</p>
                                <div class="btn-group">
                                    <a href="divorce_registration.php" class="btn btn-sm btn-warning">Register</a>
                                    <a href="divorce_records.php" class="btn btn-sm btn-outline-warning">Records</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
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
                                <a href="reports.php?type=summary" class="btn btn-sm btn-primary">View</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-child fa-3x text-success mb-3"></i>
                                <h5>Birth Reports</h5>
                                <p class="small">View detailed birth registration reports</p>
                                <a href="reports.php?type=birth" class="btn btn-sm btn-success">View</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-plus-square fa-3x text-danger mb-3"></i>
                                <h5>Death Reports</h5>
                                <p class="small">View detailed death registration reports</p>
                                <a href="reports.php?type=death" class="btn btn-sm btn-danger">View</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-heart fa-3x text-success mb-3"></i>
                                <h5>Marriage Reports</h5>
                                <p class="small">View detailed marriage registration reports</p>
                                <a href="reports.php?type=marriage" class="btn btn-sm btn-success">View</a>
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
                                <a href="reports.php?type=divorce" class="btn btn-sm btn-warning">View</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-certificate fa-3x text-info mb-3"></i>
                                <h5>Certificate Reports</h5>
                                <p class="small">View certificate issuance reports</p>
                                <a href="reports.php?type=certificates" class="btn btn-sm btn-info">View</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-users fa-3x text-primary mb-3"></i>
                                <h5>User Reports</h5>
                                <p class="small">View user activity reports</p>
                                <a href="reports.php?type=users" class="btn btn-sm btn-primary">View</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-file-pdf-o fa-3x text-danger mb-3"></i>
                                <h5>Export Reports</h5>
                                <p class="small">Generate and export reports in various formats</p>
                                <a href="reports.php" class="btn btn-sm btn-danger">Export</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="card-title mb-0">System Management</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-cogs fa-3x text-primary mb-3"></i>
                                <h5>System Configuration</h5>
                                <p class="small">Manage system settings and configurations</p>
                                <a href="system_settings.php" class="btn btn-sm btn-primary">Configure</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-dashboard fa-3x text-success mb-3"></i>
                                <h5>System Dashboard</h5>
                                <p class="small">View detailed system statistics and metrics</p>
                                <a href="system_dashboard.php" class="btn btn-sm btn-success">View</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-wrench fa-3x text-warning mb-3"></i>
                                <h5>System Maintenance</h5>
                                <p class="small">Perform routine system maintenance tasks</p>
                                <a href="system_maintenance.php" class="btn btn-sm btn-warning">Maintain</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-plug fa-3x text-info mb-3"></i>
                                <h5>System Integrations</h5>
                                <p class="small">Manage integrations with external services</p>
                                <a href="system_integrations.php" class="btn btn-sm btn-info">Integrate</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-shield fa-3x text-danger mb-3"></i>
                                <h5>Security Fixes</h5>
                                <p class="small">Apply critical security fixes to the system</p>
                                <a href="security_fixes.php" class="btn btn-sm btn-danger">Secure</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-database fa-3x text-secondary mb-3"></i>
                                <h5>Database Management</h5>
                                <p class="small">Manage database structure and data</p>
                                <a href="rebuild_all_db.php" class="btn btn-sm btn-secondary">Rebuild</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-file-text fa-3x text-primary mb-3"></i>
                                <h5>System Logs</h5>
                                <p class="small">View and manage system logs</p>
                                <a href="system_logs.php" class="btn btn-sm btn-primary">View Logs</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-check-circle fa-3x text-success mb-3"></i>
                                <h5>System Test</h5>
                                <p class="small">Run comprehensive system tests</p>
                                <a href="system_test.php" class="btn btn-sm btn-success">Test</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fa fa-heartbeat fa-3x text-danger mb-3"></i>
                                <h5>System Health</h5>
                                <p class="small">Monitor system communication and health</p>
                                <a href="system_health.php" class="btn btn-sm btn-danger">Check Health</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
try {
    include_template('global_footer');
} catch (Exception $e) {
    // Fallback to direct include if template system fails
    echo "<!-- Template system error: " . htmlspecialchars($e->getMessage()) . " -->";
    echo "<hr>";
    echo "<footer class='footer mt-auto py-3 bg-light'>";
    echo "  <div class='container'>";
    echo "    <span class='text-muted'>© " . date('Y') . " " . SYSTEM_NAME . " - " . SYSTEM_DESCRIPTION . "</span>";
    echo "  </div>";
    echo "</footer>";

    // Log the error
    log_error("Template system error: " . $e->getMessage());
}
?>
