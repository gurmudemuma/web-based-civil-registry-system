<?php
/**
 * Security Check Script
 *
 * This script checks the system's security features to ensure they're properly implemented.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Security Check';

// Initialize variables
$tests = [];
$overall_status = 'success';

// Test password hashing and verification
$password_test = true;
$password_error = '';

try {
    // Test password hashing and verification
    $password = 'test_password';
    $hashed = $security->hashPassword($password);
    
    if (!$security->verifyPassword($password, $hashed)) {
        $password_test = false;
        $password_error = 'Password hashing and verification failed';
    }
} catch (Exception $e) {
    $password_test = false;
    $password_error = 'Password error: ' . $e->getMessage();
}

$tests['password'] = [
    'name' => 'Password Hashing and Verification',
    'status' => $password_test ? 'success' : 'danger',
    'message' => $password_test ? 'Password hashing and verification are working properly' : $password_error
];

if (!$password_test) {
    $overall_status = 'danger';
}

// Test CSRF token generation and verification
$csrf_test = true;
$csrf_error = '';

try {
    // Test CSRF token generation and verification
    $token = $security->generateCsrfToken();
    
    if (!isset($_SESSION[CSRF_TOKEN_NAME]) || !$security->verifyCsrfToken($token)) {
        $csrf_test = false;
        $csrf_error = 'CSRF token generation and verification failed';
    }
} catch (Exception $e) {
    $csrf_test = false;
    $csrf_error = 'CSRF error: ' . $e->getMessage();
}

$tests['csrf'] = [
    'name' => 'CSRF Protection',
    'status' => $csrf_test ? 'success' : 'danger',
    'message' => $csrf_test ? 'CSRF protection is working properly' : $csrf_error
];

if (!$csrf_test) {
    $overall_status = 'danger';
}

// Test input sanitization
$sanitize_test = true;
$sanitize_error = '';

try {
    // Test input sanitization
    $input = '<script>alert("XSS");</script>';
    $sanitized = $security->sanitizeInput($input);
    
    if ($sanitized === $input || strpos($sanitized, '<script>') !== false) {
        $sanitize_test = false;
        $sanitize_error = 'Input sanitization failed';
    }
} catch (Exception $e) {
    $sanitize_test = false;
    $sanitize_error = 'Sanitize error: ' . $e->getMessage();
}

$tests['sanitize'] = [
    'name' => 'Input Sanitization',
    'status' => $sanitize_test ? 'success' : 'danger',
    'message' => $sanitize_test ? 'Input sanitization is working properly' : $sanitize_error
];

if (!$sanitize_test) {
    $overall_status = 'danger';
}

// Test input validation
$validate_test = true;
$validate_error = '';

try {
    // Test input validation
    $email = 'test@example.com';
    $validated = $security->validateInput($email, 'email');
    
    if ($validated !== $email) {
        $validate_test = false;
        $validate_error = 'Email validation failed';
    }
    
    $invalid_email = 'invalid-email';
    $validated = $security->validateInput($invalid_email, 'email');
    
    if ($validated !== false) {
        $validate_test = false;
        $validate_error = 'Invalid email validation failed';
    }
} catch (Exception $e) {
    $validate_test = false;
    $validate_error = 'Validate error: ' . $e->getMessage();
}

$tests['validate'] = [
    'name' => 'Input Validation',
    'status' => $validate_test ? 'success' : 'danger',
    'message' => $validate_test ? 'Input validation is working properly' : $validate_error
];

if (!$validate_test) {
    $overall_status = 'danger';
}

// Test session security
$session_test = true;
$session_error = '';

try {
    // Check if session has fingerprint
    if (!isset($_SESSION['fingerprint'])) {
        $session_test = false;
        $session_error = 'Session fingerprint is not set';
    }
    
    // Check if session has last activity
    if (!isset($_SESSION['last_activity'])) {
        $session_test = false;
        $session_error = 'Session last activity is not set';
    }
} catch (Exception $e) {
    $session_test = false;
    $session_error = 'Session error: ' . $e->getMessage();
}

$tests['session'] = [
    'name' => 'Session Security',
    'status' => $session_test ? 'success' : 'danger',
    'message' => $session_test ? 'Session security is working properly' : $session_error
];

if (!$session_test) {
    $overall_status = 'danger';
}

// Test file upload validation
$upload_test = true;
$upload_error = '';

try {
    // Test file upload validation
    $file = [
        'name' => 'test.jpg',
        'type' => 'image/jpeg',
        'size' => 1024,
        'error' => UPLOAD_ERR_OK
    ];
    
    $result = $security->validateFileUpload($file);
    
    if (!$result['valid']) {
        $upload_test = false;
        $upload_error = 'File upload validation failed';
    }
    
    $file = [
        'name' => 'test.exe',
        'type' => 'application/octet-stream',
        'size' => 1024,
        'error' => UPLOAD_ERR_OK
    ];
    
    $result = $security->validateFileUpload($file);
    
    if ($result['valid']) {
        $upload_test = false;
        $upload_error = 'Invalid file upload validation failed';
    }
} catch (Exception $e) {
    $upload_test = false;
    $upload_error = 'Upload error: ' . $e->getMessage();
}

$tests['upload'] = [
    'name' => 'File Upload Validation',
    'status' => $upload_test ? 'success' : 'danger',
    'message' => $upload_test ? 'File upload validation is working properly' : $upload_error
];

if (!$upload_test) {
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
                <h5 class="card-title mb-0">Security Check Results</h5>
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
                        <h5>Security Issues Detected</h5>
                        <p>The system has one or more security issues that need to be fixed. Please review the test results above.</p>
                    </div>
                <?php else: ?>
                    <div class="alert alert-success mt-3">
                        <h5>Security Features are Working Properly</h5>
                        <p>All security tests passed successfully.</p>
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
