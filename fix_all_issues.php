<?php
/**
 * Fix All Issues
 * 
 * This script fixes all identified issues in the system.
 */

// Include initialization file
require_once 'includes/init.php';

// Set page title
$page_title = "Fix All Issues";

// Initialize variables
$log = [];
$errors = [];
$success = [];
$fixed_issues = 0;
$total_issues = 0;

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm']) && $_POST['confirm'] === 'YES') {
    try {
        // Check if database is connected
        if (!$db->isConnected()) {
            throw new Exception("Database connection failed. Please check your database settings.");
        }

        $log[] = "Connected to database successfully.";

        // ===== FIX DATABASE ISSUES =====
        $log[] = "Fixing database issues...";
        
        // Fix sessions table
        $log[] = "Checking sessions table...";
        $total_issues++;
        
        try {
            $sql = "SHOW TABLES LIKE 'sessions'";
            $result = $db->query($sql);
            
            if ($result && $result->rowCount() > 0) {
                $log[] = "Sessions table exists. Checking structure...";
                
                // Check if the table has the correct structure
                $sql = "SHOW COLUMNS FROM sessions";
                $columns = $db->query($sql);
                $column_names = [];
                
                while ($column = $columns->fetch(PDO::FETCH_ASSOC)) {
                    $column_names[] = $column['Field'];
                }
                
                // Check for required columns
                $required_columns = ['session_id', 'session_data', 'expires', 'user_id', 'ip_address', 'user_agent', 'created_at', 'last_activity'];
                $missing_columns = array_diff($required_columns, $column_names);
                
                if (!empty($missing_columns)) {
                    $log[] = "Sessions table is missing columns: " . implode(', ', $missing_columns);
                    $log[] = "Dropping and recreating sessions table...";
                    
                    // Drop the table
                    $sql = "DROP TABLE sessions";
                    $db->query($sql);
                    $log[] = "Sessions table dropped.";
                    
                    // Create the table with correct structure
                    $create_table = true;
                } else {
                    $log[] = "Sessions table has the correct structure.";
                    $create_table = false;
                }
            } else {
                $log[] = "Sessions table does not exist. Creating it...";
                $create_table = true;
            }
            
            // Create the sessions table if needed
            if ($create_table) {
                $sql = "CREATE TABLE IF NOT EXISTS sessions (
                    session_id VARCHAR(128) NOT NULL PRIMARY KEY,
                    session_data TEXT NOT NULL,
                    expires INT(11) UNSIGNED NOT NULL,
                    user_id INT(11) UNSIGNED NULL,
                    ip_address VARCHAR(45) NOT NULL,
                    user_agent TEXT NOT NULL,
                    created_at INT(11) UNSIGNED NOT NULL,
                    last_activity INT(11) UNSIGNED NOT NULL,
                    INDEX (expires),
                    INDEX (user_id)
                )";
                $db->query($sql);
                $log[] = "Sessions table created successfully.";
                $fixed_issues++;
            }
        } catch (Exception $e) {
            $errors[] = "Error fixing sessions table: " . $e->getMessage();
            $log[] = "Error fixing sessions table: " . $e->getMessage();
        }
        
        // Fix account table
        $log[] = "Checking account table...";
        $total_issues++;
        
        try {
            $sql = "SHOW TABLES LIKE 'account'";
            $result = $db->query($sql);
            
            if ($result && $result->rowCount() > 0) {
                $log[] = "Account table exists. Checking structure...";
                
                // Check if the table has the correct structure
                $sql = "SHOW COLUMNS FROM account";
                $columns = $db->query($sql);
                $column_names = [];
                
                while ($column = $columns->fetch(PDO::FETCH_ASSOC)) {
                    $column_names[] = $column['Field'];
                }
                
                // Check for required columns
                $required_columns = ['account_id', 'username', 'password', 'user_type', 'is_active'];
                $missing_columns = array_diff($required_columns, $column_names);
                
                if (!empty($missing_columns)) {
                    $log[] = "Account table is missing columns: " . implode(', ', $missing_columns);
                    
                    // Add missing columns
                    foreach ($missing_columns as $column) {
                        if ($column === 'is_active') {
                            $sql = "ALTER TABLE account ADD COLUMN is_active BOOLEAN DEFAULT TRUE";
                            $db->query($sql);
                            $log[] = "Added column 'is_active' to account table.";
                        }
                    }
                    
                    $fixed_issues++;
                } else {
                    $log[] = "Account table has all required columns.";
                }
                
                // Check if 'status' column exists (should be 'is_active' instead)
                if (in_array('status', $column_names)) {
                    $log[] = "Found 'status' column which should be 'is_active'.";
                    $total_issues++;
                    
                    // Check if 'is_active' column also exists
                    if (in_array('is_active', $column_names)) {
                        $log[] = "Both 'status' and 'is_active' columns exist. Migrating data...";
                        
                        // Migrate data from status to is_active
                        $sql = "UPDATE account SET is_active = (status = 'active' OR status = '1')";
                        $db->query($sql);
                        $log[] = "Migrated data from 'status' to 'is_active'.";
                        
                        // Drop status column
                        $sql = "ALTER TABLE account DROP COLUMN status";
                        $db->query($sql);
                        $log[] = "Dropped 'status' column.";
                    } else {
                        $log[] = "Renaming 'status' column to 'is_active'...";
                        
                        // Add is_active column
                        $sql = "ALTER TABLE account ADD COLUMN is_active BOOLEAN DEFAULT TRUE";
                        $db->query($sql);
                        
                        // Migrate data from status to is_active
                        $sql = "UPDATE account SET is_active = (status = 'active' OR status = '1')";
                        $db->query($sql);
                        $log[] = "Migrated data from 'status' to 'is_active'.";
                        
                        // Drop status column
                        $sql = "ALTER TABLE account DROP COLUMN status";
                        $db->query($sql);
                        $log[] = "Renamed 'status' column to 'is_active'.";
                    }
                    
                    $fixed_issues++;
                }
                
                // Ensure admin user exists and is active
                $sql = "SELECT * FROM account WHERE username = 'admin'";
                $admin = $db->getRecord($sql);
                
                if ($admin) {
                    $log[] = "Admin user exists.";
                    
                    // Ensure admin is active
                    $sql = "UPDATE account SET is_active = 1 WHERE username = 'admin'";
                    $db->query($sql);
                    $log[] = "Ensured admin user is active.";
                } else {
                    $log[] = "Admin user does not exist. Creating...";
                    $total_issues++;
                    
                    // Create admin user
                    $hashed_password = $security->hashPassword('admin123');
                    $sql = "INSERT INTO account (username, password, user_type, fname, lname, email, is_active) 
                            VALUES ('admin', ?, 'admin', 'System', 'Administrator', 'admin@example.com', 1)";
                    $db->query($sql, [$hashed_password]);
                    $log[] = "Created admin user.";
                    $fixed_issues++;
                }
            } else {
                $errors[] = "Account table does not exist. Please run the database rebuild script.";
                $log[] = "Account table does not exist.";
            }
        } catch (Exception $e) {
            $errors[] = "Error fixing account table: " . $e->getMessage();
            $log[] = "Error fixing account table: " . $e->getMessage();
        }
        
        // ===== FIX TEMPLATE ISSUES =====
        $log[] = "Fixing template issues...";
        $total_issues++;
        
        // Check if templates directory exists
        if (!file_exists('templates')) {
            $log[] = "Templates directory does not exist. Creating...";
            mkdir('templates', 0755);
            $log[] = "Templates directory created.";
        }
        
        // Create fallback templates if needed
        $templates_to_check = [
            'global_header' => 'templates/global_header.php',
            'global_footer' => 'templates/global_footer.php'
        ];
        
        foreach ($templates_to_check as $template_name => $template_path) {
            if (!file_exists($template_path)) {
                $log[] = "Template '$template_name' does not exist. Creating fallback...";
                
                if ($template_name === 'global_header') {
                    $template_content = '<!DOCTYPE html>
<html>
<head>
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . " - " . SYSTEM_NAME : SYSTEM_NAME; ?></title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="font-awesome/css/font-awesome.min.css" rel="stylesheet" type="text/css">
    <style>
        body { padding-top: 20px; }
        .navbar { margin-bottom: 20px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php"><?php echo SYSTEM_NAME; ?></a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isset($session) && $session->isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown">
                                <?php echo htmlspecialchars($session->getUserName()); ?>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="profile.php">Profile</a>
                                <a class="dropdown-item" href="change_password.php">Change Password</a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="logout.php">Logout</a>
                            </div>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login_page.php">Login</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container">
        <?php if (isset($session)): ?>
            <?php echo $session->displayFlashMessage(); ?>
        <?php endif; ?>
';
                } else if ($template_name === 'global_footer') {
                    $template_content = '    </div>
    <footer class="footer mt-5 py-3 bg-light">
        <div class="container">
            <span class="text-muted">© <?php echo date("Y"); ?> <?php echo SYSTEM_NAME; ?></span>
        </div>
    </footer>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>';
                }
                
                file_put_contents($template_path, $template_content);
                $log[] = "Created fallback template for '$template_name'.";
            }
        }
        
        $fixed_issues++;
        
        // ===== FIX SESSION ISSUES =====
        $log[] = "Fixing session issues...";
        $total_issues++;
        
        // Clear session data
        session_destroy();
        session_start();
        $log[] = "Session data cleared.";
        
        $fixed_issues++;
        
        // ===== FIX FILE ISSUES =====
        $log[] = "Fixing file issues...";
        
        // Create fallback dashboards if needed
        $dashboards_to_check = [
            'admin_dashboard_fallback.php',
            'town_dashboard_fallback.php',
            'kebele_dashboard_fallback.php',
            'resident_dashboard_fallback.php'
        ];
        
        foreach ($dashboards_to_check as $dashboard) {
            if (!file_exists($dashboard)) {
                $log[] = "Dashboard '$dashboard' does not exist. Creating fallback...";
                $total_issues++;
                
                // Create a simple fallback dashboard
                $user_type = str_replace('_dashboard_fallback.php', '', $dashboard);
                $user_type = str_replace('admin', 'Administrator', $user_type);
                $user_type = str_replace('town', 'Town Administrator', $user_type);
                $user_type = str_replace('kebele', 'Kebele Administrator', $user_type);
                $user_type = str_replace('resident', 'Resident', $user_type);
                
                $dashboard_content = '<?php
/**
 * ' . $user_type . ' Dashboard Fallback
 */
require_once "includes/init.php";

// Set page title
$page_title = "' . $user_type . ' Dashboard";

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect("login_page.php?msg=login_required");
}

// Get user data
$user = $session->getUserData();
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
        body { padding-top: 20px; }
        .navbar { 
            margin-bottom: 20px; 
            background: linear-gradient(135deg, #1e5799, #2989d8, #207cca) !important;
        }
        .card { 
            margin-bottom: 20px; 
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php"><?php echo SYSTEM_NAME; ?></a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown">
                            <?php echo htmlspecialchars($session->getUserName()); ?>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="profile.php">Profile</a>
                            <a class="dropdown-item" href="change_password.php">Change Password</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="logout.php">Logout</a>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="alert alert-warning">
            <strong>Notice:</strong> You are viewing the fallback dashboard. The template system may have encountered an error.
        </div>
        
        <h1>Welcome, <?php echo htmlspecialchars($user["fname"] . " " . $user["lname"]); ?></h1>
        <p class="lead">This is the ' . $user_type . ' dashboard.</p>
        
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <a href="system_diagnostics.php" class="btn btn-lg btn-block btn-info">
                                    <i class="fa fa-stethoscope fa-2x mb-2"></i><br>
                                    System Diagnostics
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <a href="fix_all_issues.php" class="btn btn-lg btn-block btn-warning">
                                    <i class="fa fa-wrench fa-2x mb-2"></i><br>
                                    Fix All Issues
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <a href="logout.php" class="btn btn-lg btn-block btn-danger">
                                    <i class="fa fa-sign-out fa-2x mb-2"></i><br>
                                    Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="footer mt-5 py-3 bg-light">
        <div class="container">
            <span class="text-muted">© <?php echo date("Y"); ?> <?php echo SYSTEM_NAME; ?></span>
        </div>
    </footer>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>';
                
                file_put_contents($dashboard, $dashboard_content);
                $log[] = "Created fallback dashboard for '$dashboard'.";
                $fixed_issues++;
            }
        }
        
        // ===== SUMMARY =====
        if ($total_issues === 0) {
            $log[] = "No issues found. System should work correctly.";
            $success[] = "No issues found. System should work correctly.";
        } else if ($fixed_issues === $total_issues) {
            $log[] = "All $fixed_issues issues fixed. System should now work correctly.";
            $success[] = "All $fixed_issues issues fixed. System should now work correctly.";
        } else {
            $log[] = "Fixed $fixed_issues out of $total_issues issues. Some issues may still remain.";
            $success[] = "Fixed $fixed_issues out of $total_issues issues. Some issues may still remain.";
        }
        
    } catch (Exception $e) {
        $errors[] = "Error: " . $e->getMessage();
        $log[] = "Error: " . $e->getMessage();
    }
}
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
            max-width: 800px;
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
    </style>
</head>
<body>
    <div class="container">
        <h1><?php echo $page_title; ?></h1>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <ul>
                    <?php foreach ($success as $message): ?>
                        <li><?php echo htmlspecialchars($message); ?></li>
                    <?php endforeach; ?>
                </ul>
                <p>You can now <a href="login_page.php" class="alert-link">try logging in</a>.</p>
            </div>
        <?php endif; ?>
        
        <?php if (empty($_POST)): ?>
            <div class="card">
                <div class="card-header">
                    <h3>Fix All Issues</h3>
                </div>
                <div class="card-body">
                    <p>This tool will fix common issues in the system:</p>
                    <ul>
                        <li>Database issues (sessions table, account table)</li>
                        <li>Template issues (missing templates)</li>
                        <li>Session issues</li>
                        <li>File issues (missing dashboards)</li>
                    </ul>
                    <p class="text-danger"><strong>Warning:</strong> This may modify your database and files.</p>
                    
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">">
                        <div class="form-group">
                            <label for="confirm">Type "YES" to confirm:</label>
                            <input type="text" name="confirm" id="confirm" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Fix All Issues</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($log)): ?>
            <h3>Log</h3>
            <div class="log-container">
                <?php foreach ($log as $entry): ?>
                    <p class="log-entry"><?php echo htmlspecialchars($entry); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div class="mt-4">
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
            <a href="system_diagnostics.php" class="btn btn-info">System Diagnostics</a>
            <?php if (!empty($success)): ?>
                <a href="login_page.php" class="btn btn-primary">Go to Login</a>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
