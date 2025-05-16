<?php
/**
 * System Dashboard
 *
 * This file provides a comprehensive dashboard to monitor the system's health.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'System Dashboard';

// Check if user is logged in and is admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$system_info = [];
$database_stats = [];
$user_stats = [];
$record_stats = [];
$certificate_stats = [];
$recent_activity = [];

// Get system information
$system_info = [
    'php_version' => phpversion(),
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'database_version' => '',
    'system_version' => SYSTEM_VERSION,
    'environment' => ENVIRONMENT,
    'session_handler' => session_module_name(),
    'error_reporting' => error_reporting(),
    'display_errors' => ini_get('display_errors'),
    'memory_limit' => ini_get('memory_limit'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_execution_time' => ini_get('max_execution_time'),
    'timezone' => date_default_timezone_get()
];

// Get database version if connected
if ($db->isConnected()) {
    $sql = "SELECT VERSION() as version";
    $result = $db->getRecord($sql);
    $system_info['database_version'] = $result ? $result['version'] : 'Unknown';
    
    // Get database statistics
    $tables = [
        'account' => 'Users',
        'persons' => 'Persons',
        'birth_records' => 'Birth Records',
        'death_records' => 'Death Records',
        'marriage_records' => 'Marriage Records',
        'divorce_records' => 'Divorce Records',
        'certificates' => 'Certificates',
        'login_attempts' => 'Login Attempts',
        'user_activity_log' => 'User Activity',
        'audit_log' => 'Audit Log'
    ];
    
    foreach ($tables as $table => $label) {
        $sql = "SELECT COUNT(*) as count FROM $table";
        $result = $db->getRecord($sql);
        $database_stats[$table] = [
            'label' => $label,
            'count' => $result ? $result['count'] : 0
        ];
    }
    
    // Get user statistics
    $sql = "SELECT user_type, COUNT(*) as count FROM account GROUP BY user_type";
    $results = $db->getRecords($sql);
    
    foreach ($results as $result) {
        $user_stats[$result['user_type']] = $result['count'];
    }
    
    // Get record statistics
    $record_tables = [
        'birth_records' => 'Birth',
        'death_records' => 'Death',
        'marriage_records' => 'Marriage',
        'divorce_records' => 'Divorce'
    ];
    
    foreach ($record_tables as $table => $label) {
        $sql = "SELECT status, COUNT(*) as count FROM $table GROUP BY status";
        $results = $db->getRecords($sql);
        
        $record_stats[$label] = [
            'Pending' => 0,
            'Verified' => 0,
            'Approved' => 0,
            'Rejected' => 0
        ];
        
        foreach ($results as $result) {
            $record_stats[$label][$result['status']] = $result['count'];
        }
    }
    
    // Get certificate statistics
    $sql = "SELECT certificate_type, COUNT(*) as count FROM certificates GROUP BY certificate_type";
    $results = $db->getRecords($sql);
    
    foreach ($results as $result) {
        $certificate_stats[$result['certificate_type']] = $result['count'];
    }
    
    // Get recent activity
    $sql = "SELECT a.activity_type, a.activity_details, a.created_at, u.username, u.user_type
            FROM user_activity_log a
            JOIN account u ON a.user_id = u.account_id
            ORDER BY a.created_at DESC
            LIMIT 10";
    $recent_activity = $db->getRecords($sql);
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => true
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="system_test.php" class="btn btn-sm btn-outline-secondary">Run System Test</a>
            <a href="security_fixes.php" class="btn btn-sm btn-outline-secondary">Security Fixes</a>
            <a href="rebuild_all_db.php" class="btn btn-sm btn-outline-secondary">Rebuild Database</a>
        </div>
    </div>
</div>

<div class="row">
    <!-- System Information -->
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">System Information</h5>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <tbody>
                        <?php foreach ($system_info as $key => $value): ?>
                            <tr>
                                <th><?php echo ucwords(str_replace('_', ' ', $key)); ?></th>
                                <td><?php echo htmlspecialchars($value); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Database Statistics -->
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Database Statistics</h5>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Table</th>
                            <th>Records</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($database_stats as $table => $data): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($data['label']); ?></td>
                                <td><?php echo htmlspecialchars($data['count']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- User Statistics -->
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="card-title mb-0">User Statistics</h5>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>User Type</th>
                            <th>Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($user_stats as $type => $count): ?>
                            <tr>
                                <td><?php echo htmlspecialchars(ucfirst($type)); ?></td>
                                <td><?php echo htmlspecialchars($count); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Certificate Statistics -->
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="card-title mb-0">Certificate Statistics</h5>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Certificate Type</th>
                            <th>Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($certificate_stats as $type => $count): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($type); ?></td>
                                <td><?php echo htmlspecialchars($count); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Record Statistics -->
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="card-title mb-0">Record Statistics</h5>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Record Type</th>
                            <th>Pending</th>
                            <th>Verified</th>
                            <th>Approved</th>
                            <th>Rejected</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($record_stats as $type => $stats): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($type); ?></td>
                                <td><?php echo htmlspecialchars($stats['Pending']); ?></td>
                                <td><?php echo htmlspecialchars($stats['Verified']); ?></td>
                                <td><?php echo htmlspecialchars($stats['Approved']); ?></td>
                                <td><?php echo htmlspecialchars($stats['Rejected']); ?></td>
                                <td><?php echo htmlspecialchars(array_sum($stats)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Activity -->
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-header bg-warning text-white">
                <h5 class="card-title mb-0">Recent Activity</h5>
            </div>
            <div class="card-body">
                <table class="table table-striped">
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
                                <td><?php echo htmlspecialchars($activity['username'] . ' (' . $activity['user_type'] . ')'); ?></td>
                                <td><?php echo htmlspecialchars($activity['activity_type']); ?></td>
                                <td><?php echo htmlspecialchars($activity['activity_details']); ?></td>
                                <td><?php echo date('Y-m-d H:i:s', strtotime($activity['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
