<?php
/**
 * System Diagnostics
 * 
 * This script performs comprehensive diagnostics on the system to identify issues.
 */

// Include initialization file
require_once 'includes/init.php';

// Set page title
$page_title = "System Diagnostics";

// Initialize variables
$log = [];
$errors = [];
$warnings = [];
$success = [];
$database_issues = [];
$template_issues = [];
$session_issues = [];
$file_issues = [];

// Check database connection
if ($db->isConnected()) {
    $success[] = "✅ Database connection successful";
    $log[] = "Database connection successful";
} else {
    $errors[] = "❌ Database connection failed";
    $log[] = "Database connection failed";
}

// Check if required tables exist
if ($db->isConnected()) {
    $required_tables = [
        'account', 'sessions', 'towns', 'kebeles', 'birth_records', 
        'death_records', 'marriage_records', 'divorce_records', 
        'certificates', 'user_activity_log', 'login_attempts'
    ];
    
    $missing_tables = [];
    
    foreach ($required_tables as $table) {
        try {
            $sql = "SHOW TABLES LIKE '$table'";
            $result = $db->query($sql);
            
            if (!$result || $result->rowCount() == 0) {
                $missing_tables[] = $table;
                $database_issues[] = "Table '$table' does not exist";
                $log[] = "Table '$table' does not exist";
            } else {
                $log[] = "Table '$table' exists";
            }
        } catch (Exception $e) {
            $log[] = "Error checking table '$table': " . $e->getMessage();
        }
    }
    
    if (empty($missing_tables)) {
        $success[] = "✅ All required tables exist";
    } else {
        $errors[] = "❌ Missing tables: " . implode(', ', $missing_tables);
    }
}

// Check account table structure
if ($db->isConnected()) {
    try {
        $sql = "SHOW COLUMNS FROM account";
        $columns = $db->query($sql);
        
        if ($columns) {
            $column_names = [];
            while ($column = $columns->fetch(PDO::FETCH_ASSOC)) {
                $column_names[] = $column['Field'];
            }
            
            $required_columns = ['account_id', 'username', 'password', 'user_type', 'is_active'];
            $missing_columns = array_diff($required_columns, $column_names);
            
            if (empty($missing_columns)) {
                $success[] = "✅ Account table has all required columns";
                $log[] = "Account table has all required columns";
            } else {
                $errors[] = "❌ Account table is missing columns: " . implode(', ', $missing_columns);
                $database_issues[] = "Account table is missing columns: " . implode(', ', $missing_columns);
                $log[] = "Account table is missing columns: " . implode(', ', $missing_columns);
            }
            
            // Check for status vs is_active inconsistency
            if (in_array('status', $column_names) && in_array('is_active', $column_names)) {
                $warnings[] = "⚠️ Account table has both 'status' and 'is_active' columns";
                $database_issues[] = "Account table has both 'status' and 'is_active' columns";
                $log[] = "Account table has both 'status' and 'is_active' columns";
            } elseif (in_array('status', $column_names) && !in_array('is_active', $column_names)) {
                $warnings[] = "⚠️ Account table has 'status' column but not 'is_active'";
                $database_issues[] = "Account table has 'status' column but not 'is_active'";
                $log[] = "Account table has 'status' column but not 'is_active'";
            }
        }
    } catch (Exception $e) {
        $log[] = "Error checking account table structure: " . $e->getMessage();
    }
}

// Check sessions table structure
if ($db->isConnected()) {
    try {
        $sql = "SHOW TABLES LIKE 'sessions'";
        $result = $db->query($sql);
        
        if ($result && $result->rowCount() > 0) {
            $sql = "SHOW COLUMNS FROM sessions";
            $columns = $db->query($sql);
            
            if ($columns) {
                $column_names = [];
                while ($column = $columns->fetch(PDO::FETCH_ASSOC)) {
                    $column_names[] = $column['Field'];
                }
                
                $required_columns = ['session_id', 'session_data', 'expires', 'user_id', 'ip_address', 'user_agent', 'created_at', 'last_activity'];
                $missing_columns = array_diff($required_columns, $column_names);
                
                if (empty($missing_columns)) {
                    $success[] = "✅ Sessions table has all required columns";
                    $log[] = "Sessions table has all required columns";
                } else {
                    $errors[] = "❌ Sessions table is missing columns: " . implode(', ', $missing_columns);
                    $database_issues[] = "Sessions table is missing columns: " . implode(', ', $missing_columns);
                    $log[] = "Sessions table is missing columns: " . implode(', ', $missing_columns);
                }
            }
        }
    } catch (Exception $e) {
        $log[] = "Error checking sessions table structure: " . $e->getMessage();
    }
}

// Check template system
if (defined('PATH_TEMPLATES')) {
    $log[] = "PATH_TEMPLATES is defined: " . PATH_TEMPLATES;
    
    if (file_exists(PATH_TEMPLATES)) {
        $success[] = "✅ Templates directory exists";
        $log[] = "Templates directory exists";
        
        $required_templates = ['global_header', 'global_footer'];
        $missing_templates = [];
        
        foreach ($required_templates as $template) {
            if (file_exists(PATH_TEMPLATES . '/' . $template . '.php')) {
                $log[] = "Template '$template.php' exists";
            } else {
                $missing_templates[] = $template;
                $template_issues[] = "Template '$template.php' does not exist";
                $log[] = "Template '$template.php' does not exist";
            }
        }
        
        if (empty($missing_templates)) {
            $success[] = "✅ All required templates exist";
        } else {
            $errors[] = "❌ Missing templates: " . implode(', ', $missing_templates);
        }
    } else {
        $errors[] = "❌ Templates directory does not exist";
        $template_issues[] = "Templates directory does not exist";
        $log[] = "Templates directory does not exist";
    }
} else {
    $errors[] = "❌ PATH_TEMPLATES is not defined";
    $template_issues[] = "PATH_TEMPLATES is not defined";
    $log[] = "PATH_TEMPLATES is not defined";
}

// Check dashboard files
$dashboard_files = ['admin_dashboard.php', 'town_dashboard.php', 'kebele_dashboard.php', 'resident_dashboard.php'];
$missing_dashboards = [];

foreach ($dashboard_files as $file) {
    if (file_exists($file)) {
        $log[] = "Dashboard file '$file' exists";
    } else {
        $missing_dashboards[] = $file;
        $file_issues[] = "Dashboard file '$file' does not exist";
        $log[] = "Dashboard file '$file' does not exist";
    }
}

if (empty($missing_dashboards)) {
    $success[] = "✅ All dashboard files exist";
} else {
    $warnings[] = "⚠️ Missing dashboard files: " . implode(', ', $missing_dashboards);
}

// Check fallback dashboard
if (file_exists('admin_dashboard_fallback.php')) {
    $success[] = "✅ Admin dashboard fallback exists";
    $log[] = "Admin dashboard fallback exists";
} else {
    $warnings[] = "⚠️ Admin dashboard fallback does not exist";
    $file_issues[] = "Admin dashboard fallback does not exist";
    $log[] = "Admin dashboard fallback does not exist";
}

// Check session configuration
$log[] = "Session configuration:";
$log[] = "- Session save path: " . session_save_path();
$log[] = "- Session name: " . session_name();
$log[] = "- Session lifetime: " . ini_get('session.gc_maxlifetime') . " seconds";
$log[] = "- Session cookie lifetime: " . ini_get('session.cookie_lifetime') . " seconds";

// Check if session is active
if (session_status() === PHP_SESSION_ACTIVE) {
    $success[] = "✅ Session is active";
    $log[] = "Session is active";
} else {
    $errors[] = "❌ Session is not active";
    $session_issues[] = "Session is not active";
    $log[] = "Session is not active";
}

// Check if user is logged in
$is_logged_in = $session->isLoggedIn();
if ($is_logged_in) {
    $success[] = "✅ User is logged in";
    $log[] = "User is logged in as: " . $session->getUserName();
} else {
    $log[] = "User is not logged in";
}

// Generate summary
$total_errors = count($errors);
$total_warnings = count($warnings);
$total_success = count($success);

$summary = "Found $total_errors errors, $total_warnings warnings, and $total_success successful checks.";
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo $page_title; ?> - <?php echo SYSTEM_NAME; ?></title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="font-awesome/css/font-awesome.min.css" rel="stylesheet" type="text/css">
    <style>
        .container {
            max-width: 1200px;
            margin: 50px auto;
        }
        .log-container {
            max-height: 400px;
            overflow-y: auto;
            background-color: #f5f5f5;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .log-entry {
            margin: 0;
            padding: 3px 0;
            border-bottom: 1px solid #eee;
        }
        .issue-card {
            margin-bottom: 20px;
        }
        .fix-button {
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><?php echo $page_title; ?></h1>
        
        <div class="alert alert-info">
            <h4><?php echo $summary; ?></h4>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header bg-danger text-white">
                        <h5 class="card-title mb-0">Errors (<?php echo count($errors); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($errors)): ?>
                            <p class="text-success">No errors found.</p>
                        <?php else: ?>
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="card-title mb-0">Warnings (<?php echo count($warnings); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($warnings)): ?>
                            <p class="text-success">No warnings found.</p>
                        <?php else: ?>
                            <ul>
                                <?php foreach ($warnings as $warning): ?>
                                    <li><?php echo $warning; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">Success (<?php echo count($success); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($success)): ?>
                            <p class="text-danger">No successful checks.</p>
                        <?php else: ?>
                            <ul>
                                <?php foreach ($success as $item): ?>
                                    <li><?php echo $item; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <?php if (!empty($database_issues)): ?>
                    <div class="card issue-card">
                        <div class="card-header bg-danger text-white">
                            <h5 class="card-title mb-0">Database Issues (<?php echo count($database_issues); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <ul>
                                <?php foreach ($database_issues as $issue): ?>
                                    <li><?php echo $issue; ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <a href="fix_database_issues.php" class="btn btn-primary fix-button">Fix Database Issues</a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($template_issues)): ?>
                    <div class="card issue-card">
                        <div class="card-header bg-danger text-white">
                            <h5 class="card-title mb-0">Template Issues (<?php echo count($template_issues); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <ul>
                                <?php foreach ($template_issues as $issue): ?>
                                    <li><?php echo $issue; ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <a href="fix_template_issues.php" class="btn btn-primary fix-button">Fix Template Issues</a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($session_issues)): ?>
                    <div class="card issue-card">
                        <div class="card-header bg-danger text-white">
                            <h5 class="card-title mb-0">Session Issues (<?php echo count($session_issues); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <ul>
                                <?php foreach ($session_issues as $issue): ?>
                                    <li><?php echo $issue; ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <a href="fix_session_issues.php" class="btn btn-primary fix-button">Fix Session Issues</a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($file_issues)): ?>
                    <div class="card issue-card">
                        <div class="card-header bg-danger text-white">
                            <h5 class="card-title mb-0">File Issues (<?php echo count($file_issues); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <ul>
                                <?php foreach ($file_issues as $issue): ?>
                                    <li><?php echo $issue; ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <a href="fix_file_issues.php" class="btn btn-primary fix-button">Fix File Issues</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <h3>Diagnostic Log</h3>
        <div class="log-container">
            <?php foreach ($log as $entry): ?>
                <p class="log-entry"><?php echo htmlspecialchars($entry); ?></p>
            <?php endforeach; ?>
        </div>
        
        <div class="mt-4">
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
            <a href="login_page.php" class="btn btn-primary">Go to Login</a>
            <a href="fix_all_issues.php" class="btn btn-danger">Fix All Issues</a>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
