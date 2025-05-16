<?php
/**
 * System Check Script
 *
 * This script performs a comprehensive check of the system and identifies issues.
 * It provides links to fix scripts for each type of issue.
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'cvrs_db';

// Initialize variables
$issues = [];
$warnings = [];
$info = [];

// Function to check database connection
function check_database_connection($host, $user, $pass, $name) {
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$name", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return [true, "Connected to database: $name"];
    } catch (PDOException $e) {
        return [false, "Database connection error: " . $e->getMessage()];
    }
}

// Function to check if a table exists
function table_exists($pdo, $table) {
    try {
        $result = $pdo->query("SHOW TABLES LIKE '$table'");
        return $result->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

// Function to check required tables
function check_required_tables($pdo) {
    $required_tables = [
        'account',
        'towns',
        'kebeles',
        'persons',
        'birth_records',
        'death_records',
        'marriage_records',
        'divorce_records',
        'certificates',
        'login_attempts',
        'user_activity_log',
        'audit_log',
        'password_reset_tokens',
        'contact_messages',
        'sessions',
        'system_images',
        'notifications',
        'system_settings'
    ];

    $missing_tables = [];

    foreach ($required_tables as $table) {
        if (!table_exists($pdo, $table)) {
            $missing_tables[] = $table;
        }
    }

    return $missing_tables;
}

// Function to check for function redeclarations
function check_function_redeclarations() {
    $problematic_functions = [
        'create_session_fingerprint',
        'is_logged_in',
        'redirect',
        'sanitize_input',
        'hash_password',
        'verify_password',
        'generate_csrf_token',
        'verify_csrf_token'
    ];

    $function_locations = [];

    foreach ($problematic_functions as $function) {
        $function_locations[$function] = [];
    }

    $php_files = glob('*.php');
    $php_files = array_merge($php_files, glob('includes/*.php'), glob('db/*.php'));

    foreach ($php_files as $file) {
        $content = file_get_contents($file);

        foreach ($problematic_functions as $function) {
            // Check for function declarations that are not commented out
            if (preg_match('/(?<!\/\/\s*)function\s+' . preg_quote($function, '/') . '\s*\(/', $content) &&
                !preg_match('/\/\*.*?function\s+' . preg_quote($function, '/') . '\s*\(.*?\*\//s', $content)) {
                $function_locations[$function][] = $file;
            }
        }
    }

    $redeclared_functions = [];

    foreach ($function_locations as $function => $locations) {
        if (count($locations) > 1) {
            $redeclared_functions[$function] = $locations;
        }
    }

    return $redeclared_functions;
}

// Function to check for mysql_* functions
function check_mysql_functions() {
    $mysql_functions = [
        'mysql_connect',
        'mysql_select_db',
        'mysql_query',
        'mysql_fetch_array',
        'mysql_fetch_assoc',
        'mysql_fetch_row',
        'mysql_num_rows',
        'mysql_affected_rows',
        'mysql_error',
        'mysql_close'
    ];

    $files_with_mysql = [];

    $php_files = glob('*.php');
    $php_files = array_merge($php_files, glob('includes/*.php'), glob('db/*.php'));

    foreach ($php_files as $file) {
        $content = file_get_contents($file);

        foreach ($mysql_functions as $function) {
            if (strpos($content, $function . '(') !== false) {
                $files_with_mysql[] = $file;
                break;
            }
        }
    }

    return $files_with_mysql;
}

// Function to check for constant redefinitions
function check_constant_redefinitions() {
    $problematic_constants = [
        'PATH_UPLOADS',
        'PATH_LOGS',
        'PATH_TEMPLATES',
        'SYSTEM_NAME',
        'CSRF_TOKEN_NAME'
    ];

    $constant_locations = [];

    foreach ($problematic_constants as $constant) {
        $constant_locations[$constant] = [];
    }

    $php_files = glob('*.php');
    $php_files = array_merge($php_files, glob('includes/*.php'), glob('db/*.php'));

    foreach ($php_files as $file) {
        $content = file_get_contents($file);

        foreach ($problematic_constants as $constant) {
            if (preg_match('/define\s*\(\s*[\'"]' . preg_quote($constant, '/') . '[\'"]/', $content)) {
                $constant_locations[$constant][] = $file;
            }
        }
    }

    $redefined_constants = [];

    foreach ($constant_locations as $constant => $locations) {
        if (count($locations) > 1) {
            $redefined_constants[$constant] = $locations;
        }
    }

    return $redefined_constants;
}

// Function to check for session handler issues
function check_session_handler() {
    $file = 'includes/db_session_handler.php';

    if (!file_exists($file)) {
        return ["File not found: $file"];
    }

    $content = file_get_contents($file);
    $issues = [];

    $methods = [
        'open',
        'close',
        'read',
        'write',
        'destroy',
        'gc'
    ];

    foreach ($methods as $method) {
        if (preg_match('/public function ' . $method . '\(/', $content) &&
            !preg_match('/#\[\\\\ReturnTypeWillChange\].*?public function ' . $method . '\(/s', $content)) {
            $issues[] = "Method $method is missing #[\\ReturnTypeWillChange] attribute";
        }
    }

    return $issues;
}

// Function to check for deprecated terminology
function check_deprecated_terminology($pdo) {
    $issues = [];

    // Check for "City_admin" user type in account table
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM `account` WHERE `user_type` = 'City_admin'");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result && $result['count'] > 0) {
            $issues[] = [
                'type' => 'terminology',
                'title' => 'Deprecated User Type',
                'description' => 'Found ' . $result['count'] . ' accounts with deprecated "City_admin" user type. These should be updated to "town_admin".',
                'fix_script' => 'fix_deprecated_terms.php',
                'fix_button' => 'Fix Deprecated Terms'
            ];
        }
    } catch (PDOException $e) {
        // Table might not exist yet
    }

    // Check for "city_admin" table
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'city_admin'");

        if ($stmt->rowCount() > 0) {
            $issues[] = [
                'type' => 'terminology',
                'title' => 'Deprecated Table',
                'description' => 'The deprecated "city_admin" table exists. It should be renamed to "town_admin".',
                'fix_script' => 'fix_deprecated_terms.php',
                'fix_button' => 'Fix Deprecated Terms'
            ];
        }
    } catch (PDOException $e) {
        // Database might not exist yet
    }

    // Check for "vehicle registration" in system settings
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM `system_settings` WHERE `setting_value` LIKE '%vehicle registration%'");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result && $result['count'] > 0) {
            $issues[] = [
                'type' => 'terminology',
                'title' => 'Deprecated Terminology',
                'description' => 'Found ' . $result['count'] . ' system settings with "vehicle registration" text. These should be updated to "Civil and vital event registration".',
                'fix_script' => 'fix_deprecated_terms.php',
                'fix_button' => 'Fix Deprecated Terms'
            ];
        }
    } catch (PDOException $e) {
        // Table might not exist yet
    }

    return $issues;
}

// Function to check for navigation and UI issues
function check_navigation_ui() {
    $issues = [];

    // Check if custom-fixes.css exists
    if (!file_exists('css/custom-fixes.css')) {
        $issues[] = [
            'type' => 'ui',
            'title' => 'Missing UI Fixes',
            'description' => 'The custom CSS file for UI fixes does not exist. This file is needed to remove bullet points from menu items and fix other UI issues.',
            'fix_script' => 'fix_navigation_ui.php',
            'fix_button' => 'Fix Navigation & UI'
        ];
    } else {
        // Check if the CSS file includes the necessary fixes
        $css_content = file_get_contents('css/custom-fixes.css');

        if (strpos($css_content, 'list-style: none') === false) {
            $issues[] = [
                'type' => 'ui',
                'title' => 'Incomplete UI Fixes',
                'description' => 'The custom CSS file does not include fixes for bullet points in navigation menus.',
                'fix_script' => 'fix_navigation_ui.php',
                'fix_button' => 'Fix Navigation & UI'
            ];
        }
    }

    // Check if uploads directory exists for logos
    if (!is_dir('uploads/logo')) {
        $issues[] = [
            'type' => 'ui',
            'title' => 'Missing Uploads Directory',
            'description' => 'The uploads directory for logos does not exist. This directory is needed for storing system logos.',
            'fix_script' => 'fix_navigation_ui.php',
            'fix_button' => 'Fix Navigation & UI'
        ];
    }

    return $issues;
}

// Perform checks
try {
    // Check database connection
    list($db_connected, $db_message) = check_database_connection($db_host, $db_user, $db_pass, $db_name);

    if ($db_connected) {
        $info[] = $db_message;

        // Connect to database
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Check required tables
        $missing_tables = check_required_tables($pdo);

        if (!empty($missing_tables)) {
            $issues[] = [
                'type' => 'database',
                'title' => 'Missing Database Tables',
                'description' => 'The following tables are missing from the database: ' . implode(', ', $missing_tables),
                'fix_script' => 'rebuild_all_db.php',
                'fix_button' => 'Rebuild Database'
            ];
        } else {
            $info[] = "All required database tables exist";
        }
    } else {
        $issues[] = [
            'type' => 'database',
            'title' => 'Database Connection Error',
            'description' => $db_message,
            'fix_script' => 'rebuild_all_db.php',
            'fix_button' => 'Rebuild Database'
        ];
    }

    // Check function redeclarations
    $redeclared_functions = check_function_redeclarations();

    if (!empty($redeclared_functions)) {
        $description = 'The following functions are declared in multiple files:<ul>';

        foreach ($redeclared_functions as $function => $locations) {
            $description .= "<li><strong>$function</strong> in " . implode(', ', $locations) . "</li>";
        }

        $description .= '</ul>';

        $issues[] = [
            'type' => 'code',
            'title' => 'Function Redeclarations',
            'description' => $description,
            'fix_script' => 'fix_function_redeclarations.php',
            'fix_button' => 'Fix Function Redeclarations'
        ];
    } else {
        $info[] = "No function redeclarations found";
    }

    // Check mysql_* functions
    $files_with_mysql = check_mysql_functions();

    if (!empty($files_with_mysql)) {
        $issues[] = [
            'type' => 'code',
            'title' => 'Deprecated mysql_* Functions',
            'description' => 'The following files use deprecated mysql_* functions: ' . implode(', ', $files_with_mysql),
            'fix_script' => 'fix_database_connections.php',
            'fix_button' => 'Fix Database Connections'
        ];
    } else {
        $info[] = "No deprecated mysql_* functions found";
    }

    // Check constant redefinitions
    $redefined_constants = check_constant_redefinitions();

    if (!empty($redefined_constants)) {
        $description = 'The following constants are defined in multiple files:<ul>';

        foreach ($redefined_constants as $constant => $locations) {
            $description .= "<li><strong>$constant</strong> in " . implode(', ', $locations) . "</li>";
        }

        $description .= '</ul>';

        $warnings[] = [
            'title' => 'Constant Redefinitions',
            'description' => $description
        ];
    } else {
        $info[] = "No constant redefinitions found";
    }

    // Check session handler
    $session_handler_issues = check_session_handler();

    if (!empty($session_handler_issues)) {
        $issues[] = [
            'type' => 'code',
            'title' => 'Session Handler Issues',
            'description' => 'The following issues were found in the session handler: ' . implode(', ', $session_handler_issues),
            'fix_script' => 'fix_function_redeclarations.php',
            'fix_button' => 'Fix Session Handler'
        ];
    } else {
        $info[] = "No session handler issues found";
    }

    // Check CSRF validation
    $csrf_file = 'includes/enhanced_security.php';

    if (file_exists($csrf_file)) {
        $content = file_get_contents($csrf_file);

        if (strpos($content, 'CSRF_VALIDATION_ENABLED') === false) {
            $issues[] = [
                'type' => 'security',
                'title' => 'CSRF Validation Issues',
                'description' => 'The CSRF validation does not have an option to disable it, which may cause form submission issues.',
                'fix_script' => 'fix_csrf_validation.php',
                'fix_button' => 'Fix CSRF Validation'
            ];
        } else {
            $info[] = "CSRF validation can be disabled if needed";
        }
    }

    // Check for deprecated terminology
    if ($db_connected) {
        $terminology_issues = check_deprecated_terminology($pdo);

        if (!empty($terminology_issues)) {
            $issues = array_merge($issues, $terminology_issues);
        } else {
            $info[] = "No deprecated terminology found";
        }
    }

    // Check for navigation and UI issues
    $ui_issues = check_navigation_ui();

    if (!empty($ui_issues)) {
        $issues = array_merge($issues, $ui_issues);
    } else {
        $info[] = "No navigation or UI issues found";
    }
} catch (Exception $e) {
    $issues[] = [
        'type' => 'system',
        'title' => 'System Error',
        'description' => 'An error occurred while checking the system: ' . $e->getMessage(),
        'fix_script' => '',
        'fix_button' => ''
    ];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>System Check</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <style>
        .container {
            max-width: 800px;
            margin: 50px auto;
        }
        .card {
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .issue-card {
            border-left: 5px solid #dc3545;
        }
        .warning-card {
            border-left: 5px solid #ffc107;
        }
        .info-card {
            border-left: 5px solid #17a2b8;
        }
        .issue-type {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
            margin-right: 10px;
        }
        .issue-type-database {
            background-color: #f8d7da;
            color: #721c24;
        }
        .issue-type-code {
            background-color: #fff3cd;
            color: #856404;
        }
        .issue-type-security {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .issue-type-system {
            background-color: #d6d8d9;
            color: #383d41;
        }
        .issue-type-terminology {
            background-color: #e2f0d9;
            color: #3c763d;
        }
        .issue-type-ui {
            background-color: #daedf7;
            color: #31708f;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h3 class="card-title mb-0">System Check</h3>
            </div>
            <div class="card-body">
                <h4>System Check Results</h4>

                <?php if (empty($issues) && empty($warnings)): ?>
                    <div class="alert alert-success">
                        <h5>No issues found!</h5>
                        <p>The system appears to be in good condition.</p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($issues)): ?>
                    <h5>Issues (<?php echo count($issues); ?>)</h5>
                    <?php foreach ($issues as $issue): ?>
                        <div class="card issue-card mb-3">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <?php if (isset($issue['type'])): ?>
                                        <span class="issue-type issue-type-<?php echo htmlspecialchars($issue['type']); ?>">
                                            <?php echo strtoupper(htmlspecialchars($issue['type'])); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($issue['title']); ?>
                                </h5>
                                <p class="card-text"><?php echo $issue['description']; ?></p>
                                <?php if (!empty($issue['fix_script'])): ?>
                                    <a href="<?php echo htmlspecialchars($issue['fix_script']); ?>" class="btn btn-danger">
                                        <?php echo htmlspecialchars($issue['fix_button']); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if (!empty($warnings)): ?>
                    <h5>Warnings (<?php echo count($warnings); ?>)</h5>
                    <?php foreach ($warnings as $warning): ?>
                        <div class="card warning-card mb-3">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($warning['title']); ?></h5>
                                <p class="card-text"><?php echo $warning['description']; ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if (!empty($info)): ?>
                    <h5>Information</h5>
                    <div class="card info-card mb-3">
                        <div class="card-body">
                            <ul class="mb-0">
                                <?php foreach ($info as $item): ?>
                                    <li><?php echo htmlspecialchars($item); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="mt-4">
                    <a href="index.php" class="btn btn-secondary">Back to Home</a>
                    <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="btn btn-primary">Run Check Again</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
