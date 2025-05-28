<?php
/**
 * System Health Check
 *
 * This file provides a comprehensive health check of the system,
 * monitoring the communication between different components.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'System Health Check';

// Check if user is logged in and is an admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$health_checks = [];
$overall_status = 'healthy';

// Check database connection
$health_checks['database'] = [
    'name' => 'Database Connection',
    'status' => $db->isConnected() ? 'healthy' : 'unhealthy',
    'message' => $db->isConnected() ? 'Connected to database' : 'Database connection failed: ' . $db->getError(),
    'details' => [
        'host' => DB_HOST,
        'database' => DB_NAME,
        'user' => DB_USER
    ]
];

if ($health_checks['database']['status'] === 'unhealthy') {
    $overall_status = 'unhealthy';
}

// Check session status
$health_checks['session'] = [
    'name' => 'Session Management',
    'status' => session_status() === PHP_SESSION_ACTIVE ? 'healthy' : 'unhealthy',
    'message' => session_status() === PHP_SESSION_ACTIVE ? 'Session is active' : 'Session is not active',
    'details' => [
        'session_id' => session_id(),
        'session_name' => session_name(),
        'session_status' => session_status()
    ]
];

if ($health_checks['session']['status'] === 'unhealthy') {
    $overall_status = 'unhealthy';
}

// Check file system
$health_checks['file_system'] = [
    'name' => 'File System',
    'status' => 'healthy',
    'message' => 'File system is accessible',
    'details' => [
        'logs_writable' => is_writable(PATH_LOGS) ? 'Yes' : 'No',
        'uploads_writable' => is_writable(PATH_UPLOADS) ? 'Yes' : 'No',
        'templates_readable' => is_readable(PATH_TEMPLATES) ? 'Yes' : 'No'
    ]
];

if (!is_writable(PATH_LOGS) || !is_writable(PATH_UPLOADS) || !is_readable(PATH_TEMPLATES)) {
    $health_checks['file_system']['status'] = 'unhealthy';
    $health_checks['file_system']['message'] = 'File system has permission issues';
    $overall_status = 'unhealthy';
}

// Check required tables
$required_tables = [
    'account',
    'login_attempts',
    'user_activity_log',
    'audit_log',
    'password_reset_tokens',
    'contact_messages',
    'persons',
    'towns',
    'kebeles',
    'birth_records',
    'death_records',
    'marriage_records',
    'divorce_records',
    'certificates',
    'system_images'
];

$missing_tables = [];
$table_counts = [];

if ($db->isConnected()) {
    foreach ($required_tables as $table) {
        $sql = "SHOW TABLES LIKE '$table'";
        $result = $db->query($sql);
        
        if (!$result || $result->rowCount() == 0) {
            $missing_tables[] = $table;
        } else {
            // Get record count
            $count_sql = "SELECT COUNT(*) FROM $table";
            $count_result = $db->query($count_sql);
            $table_counts[$table] = $count_result ? $count_result->fetchColumn() : 'Error';
        }
    }
}

$health_checks['database_tables'] = [
    'name' => 'Database Tables',
    'status' => empty($missing_tables) ? 'healthy' : 'unhealthy',
    'message' => empty($missing_tables) ? 'All required tables exist' : 'Missing tables: ' . implode(', ', $missing_tables),
    'details' => [
        'missing_tables' => $missing_tables,
        'table_counts' => $table_counts
    ]
];

if (!empty($missing_tables)) {
    $overall_status = 'unhealthy';
}

// Check PHP configuration
$health_checks['php_config'] = [
    'name' => 'PHP Configuration',
    'status' => 'healthy',
    'message' => 'PHP configuration is acceptable',
    'details' => [
        'version' => phpversion(),
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size')
    ]
];

// Check security configuration
$health_checks['security'] = [
    'name' => 'Security Configuration',
    'status' => 'healthy',
    'message' => 'Security configuration is acceptable',
    'details' => [
        'csrf_protection' => defined('CSRF_VALIDATION_ENABLED') && CSRF_VALIDATION_ENABLED ? 'Enabled' : 'Disabled',
        'session_secure' => isset($_SERVER['HTTPS']) ? 'Yes' : 'No',
        'session_httponly' => ini_get('session.cookie_httponly') ? 'Yes' : 'No',
        'session_samesite' => ini_get('session.cookie_samesite')
    ]
];

if (defined('CSRF_VALIDATION_ENABLED') && !CSRF_VALIDATION_ENABLED) {
    $health_checks['security']['status'] = 'warning';
    $health_checks['security']['message'] = 'CSRF protection is disabled';
}

// Check certificate generation
$health_checks['certificate_generation'] = [
    'name' => 'Certificate Generation',
    'status' => 'healthy',
    'message' => 'Certificate generation is available',
    'details' => [
        'certificate_generator_class' => class_exists('CertificateGenerator') ? 'Available' : 'Missing',
        'certificate_table' => in_array('certificates', array_keys($table_counts)) ? 'Available' : 'Missing'
    ]
];

if (!class_exists('CertificateGenerator') || !in_array('certificates', array_keys($table_counts))) {
    $health_checks['certificate_generation']['status'] = 'unhealthy';
    $health_checks['certificate_generation']['message'] = 'Certificate generation has issues';
    $overall_status = 'unhealthy';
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
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.location.reload()">
                <i class="fa fa-refresh"></i> Refresh
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                <i class="fa fa-print"></i> Print
            </button>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-<?php echo $overall_status === 'healthy' ? 'success' : 'danger'; ?> text-white">
                <h5 class="card-title mb-0">System Health Status: <?php echo ucfirst($overall_status); ?></h5>
            </div>
            <div class="card-body">
                <div class="alert alert-<?php echo $overall_status === 'healthy' ? 'success' : 'danger'; ?>">
                    <?php if ($overall_status === 'healthy'): ?>
                        <i class="fa fa-check-circle"></i> All system components are functioning properly.
                    <?php else: ?>
                        <i class="fa fa-exclamation-triangle"></i> Some system components have issues. Please check the details below.
                    <?php endif; ?>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Component</th>
                                <th>Status</th>
                                <th>Message</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($health_checks as $check): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($check['name']); ?></td>
                                    <td>
                                        <?php if ($check['status'] === 'healthy'): ?>
                                            <span class="badge badge-success">Healthy</span>
                                        <?php elseif ($check['status'] === 'warning'): ?>
                                            <span class="badge badge-warning">Warning</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Unhealthy</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($check['message']); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-info" type="button" data-toggle="collapse" data-target="#details-<?php echo md5($check['name']); ?>">
                                            <i class="fa fa-info-circle"></i> View Details
                                        </button>
                                        <div class="collapse mt-2" id="details-<?php echo md5($check['name']); ?>">
                                            <div class="card card-body">
                                                <pre><?php echo htmlspecialchars(json_encode($check['details'], JSON_PRETTY_PRINT)); ?></pre>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
