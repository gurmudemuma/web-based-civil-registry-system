<?php
/**
 * System Test Script
 *
 * This script tests the functionality of the system to ensure it's working properly.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'System Test';

// Initialize variables
$tests = [];
$overall_status = 'success';

// Test database connection
$tests['database_connection'] = [
    'name' => 'Database Connection',
    'status' => $db->isConnected() ? 'success' : 'danger',
    'message' => $db->isConnected() ? 'Connected to database' : 'Failed to connect to database: ' . $db->getError()
];

if (!$db->isConnected()) {
    $overall_status = 'danger';
}

// Test required tables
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
    'sessions',
    'system_images'
];

$missing_tables = [];

if ($db->isConnected()) {
    foreach ($required_tables as $table) {
        $sql = "SHOW TABLES LIKE '$table'";
        $result = $db->query($sql);
        
        if (!$result || $result->rowCount() == 0) {
            $missing_tables[] = $table;
        }
    }
}

$tests['required_tables'] = [
    'name' => 'Required Tables',
    'status' => empty($missing_tables) ? 'success' : 'danger',
    'message' => empty($missing_tables) ? 'All required tables exist' : 'Missing tables: ' . implode(', ', $missing_tables)
];

if (!empty($missing_tables)) {
    $overall_status = 'danger';
}

// Test session functionality
$session_test = true;
$session_error = '';

try {
    // Set a test value in session
    $_SESSION['test_value'] = 'test';
    
    // Check if the value is set
    if (!isset($_SESSION['test_value']) || $_SESSION['test_value'] !== 'test') {
        $session_test = false;
        $session_error = 'Failed to set and retrieve session value';
    }
    
    // Remove test value
    unset($_SESSION['test_value']);
} catch (Exception $e) {
    $session_test = false;
    $session_error = 'Session error: ' . $e->getMessage();
}

$tests['session'] = [
    'name' => 'Session Functionality',
    'status' => $session_test ? 'success' : 'danger',
    'message' => $session_test ? 'Session is working properly' : $session_error
];

if (!$session_test) {
    $overall_status = 'danger';
}

// Test file permissions
$directories = [
    'uploads' => PATH_UPLOADS,
    'logs' => PATH_LOGS,
    'temp' => PATH_TEMP
];

$permission_errors = [];

foreach ($directories as $name => $path) {
    if (!file_exists($path)) {
        $permission_errors[] = "$name directory does not exist";
    } elseif (!is_writable($path)) {
        $permission_errors[] = "$name directory is not writable";
    }
}

$tests['file_permissions'] = [
    'name' => 'File Permissions',
    'status' => empty($permission_errors) ? 'success' : 'danger',
    'message' => empty($permission_errors) ? 'All directories are writable' : implode(', ', $permission_errors)
];

if (!empty($permission_errors)) {
    $overall_status = 'danger';
}

// Test security functionality
$security_test = true;
$security_error = '';

try {
    // Test password hashing and verification
    $password = 'test_password';
    $hashed = $security->hashPassword($password);
    
    if (!$security->verifyPassword($password, $hashed, null)) { // Pass null for userId in test
        $security_test = false;
        $security_error = 'Password hashing and verification failed';
    }
    
    // Test CSRF token generation and verification
    $token = $security->generateCsrfToken();
    
    if (!isset($_SESSION[CSRF_TOKEN_NAME]) || !$security->verifyCsrfToken($token)) {
        $security_test = false;
        $security_error = 'CSRF token generation and verification failed';
    }
} catch (Exception $e) {
    $security_test = false;
    $security_error = 'Security error: ' . $e->getMessage();
}

$tests['security'] = [
    'name' => 'Security Functionality',
    'status' => $security_test ? 'success' : 'danger',
    'message' => $security_test ? 'Security features are working properly' : $security_error
];

if (!$security_test) {
    $overall_status = 'danger';
}

// Test template functionality
$template_test = true;
$template_error = '';

try {
    // Check if global header template exists
    if (!file_exists(PATH_TEMPLATES . '/global_header.php')) {
        $template_test = false;
        $template_error = 'Global header template does not exist';
    }
    
    // Check if global footer template exists
    if (!file_exists(PATH_TEMPLATES . '/global_footer.php')) {
        $template_test = false;
        $template_error = 'Global footer template does not exist';
    }
} catch (Exception $e) {
    $template_test = false;
    $template_error = 'Template error: ' . $e->getMessage();
}

$tests['templates'] = [
    'name' => 'Template Functionality',
    'status' => $template_test ? 'success' : 'danger',
    'message' => $template_test ? 'Templates are working properly' : $template_error
];

if (!$template_test) {
    $overall_status = 'danger';
}

// Test certificate pages
$certificate_pages = [
    'birth_certificate.php',
    'death_certificate.php',
    'marriage_certificate.php',
    'divorce_certificate.php',
    'certificate_request.php',
    'my_certificates.php'
];

$missing_pages = [];

foreach ($certificate_pages as $page) {
    if (!file_exists($page)) {
        $missing_pages[] = $page;
    }
}

$tests['certificate_pages'] = [
    'name' => 'Certificate Pages',
    'status' => empty($missing_pages) ? 'success' : 'danger',
    'message' => empty($missing_pages) ? 'All certificate pages exist' : 'Missing pages: ' . implode(', ', $missing_pages)
];

if (!empty($missing_pages)) {
    $overall_status = 'danger';
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => true
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-<?php echo $overall_status; ?> text-white">
                <h5 class="card-title mb-0">System Test Results</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Test</th>
                                <th>Status</th>
                                <th>Message</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tests as $test): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($test['name']); ?></td>
                                    <td>
                                        <?php if ($test['status'] === 'success'): ?>
                                            <span class="badge badge-success">Success</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Failed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($test['message']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($overall_status === 'danger'): ?>
                    <div class="alert alert-danger mt-3">
                        <h5>System Issues Detected</h5>
                        <p>The system has one or more issues that need to be fixed. Please review the test results above.</p>
                        <a href="rebuild_all_db.php" class="btn btn-primary">Rebuild Database</a>
                    </div>
                <?php else: ?>
                    <div class="alert alert-success mt-3">
                        <h5>System is Fully Functional</h5>
                        <p>All tests passed successfully. The system is working properly.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
