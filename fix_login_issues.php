<?php
/**
 * Fix Login Issues Script
 * 
 * This script addresses all common login issues:
 * 1. Sessions table issues
 * 2. Account table structure issues
 * 3. Database connection issues
 * 4. Session configuration issues
 */

// Include initialization file
require_once 'includes/init.php';

// Set page title
$page_title = "Fix Login Issues";

// Initialize variables
$log = [];
$errors = [];
$success = false;
$issues_fixed = 0;
$total_issues = 0;

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm']) && $_POST['confirm'] === 'YES') {
    try {
        // Check if database is connected
        if (!$db->isConnected()) {
            throw new Exception("Database connection failed. Please check your database settings.");
        }

        $log[] = "Connected to database successfully.";

        // ===== FIX SESSIONS TABLE =====
        $log[] = "Checking sessions table...";
        
        // Check if sessions table exists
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
                $total_issues++;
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
            $total_issues++;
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
            $issues_fixed++;
        }
        
        // ===== FIX ACCOUNT TABLE =====
        $log[] = "Checking account table...";
        
        // Check if account table exists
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
                $total_issues++;
                $log[] = "Account table is missing columns: " . implode(', ', $missing_columns);
                
                // Add missing columns
                foreach ($missing_columns as $column) {
                    if ($column === 'is_active') {
                        $sql = "ALTER TABLE account ADD COLUMN is_active BOOLEAN DEFAULT TRUE";
                        $db->query($sql);
                        $log[] = "Added column 'is_active' to account table.";
                        $issues_fixed++;
                    }
                }
            } else {
                $log[] = "Account table has all required columns.";
            }
            
            // Check if 'status' column exists (should be 'is_active' instead)
            if (in_array('status', $column_names)) {
                $total_issues++;
                $log[] = "Found 'status' column which should be 'is_active'.";
                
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
                $issues_fixed++;
            }
            
            // Ensure admin user exists and is active
            $sql = "SELECT * FROM account WHERE username = 'admin'";
            $admin = $db->getRecord($sql);
            
            if ($admin) {
                $log[] = "Admin user exists.";
                
                // Ensure admin is active
                if (!isset($admin['is_active']) || !$admin['is_active']) {
                    $total_issues++;
                    $sql = "UPDATE account SET is_active = 1 WHERE username = 'admin'";
                    $db->query($sql);
                    $log[] = "Ensured admin user is active.";
                    $issues_fixed++;
                }
            } else {
                $total_issues++;
                $log[] = "Admin user does not exist. Creating...";
                
                // Create admin user
                $hashed_password = $security->hashPassword('admin123');
                $sql = "INSERT INTO account (username, password, user_type, fname, lname, email, is_active) 
                        VALUES ('admin', ?, 'admin', 'System', 'Administrator', 'admin@example.com', 1)";
                $db->query($sql, [$hashed_password]);
                $log[] = "Created admin user.";
                $issues_fixed++;
            }
        } else {
            $total_issues++;
            $errors[] = "Account table does not exist. Please run the database rebuild script.";
            $log[] = "Account table does not exist.";
        }
        
        // ===== CLEAR SESSION DATA =====
        $log[] = "Clearing session data...";
        session_destroy();
        session_start();
        $log[] = "Session data cleared.";
        
        // ===== SUMMARY =====
        if ($total_issues === 0) {
            $log[] = "No issues found. Login should work correctly.";
            $success = true;
        } else if ($issues_fixed === $total_issues) {
            $log[] = "All $issues_fixed issues fixed. Login should now work correctly.";
            $success = true;
        } else {
            $log[] = "Fixed $issues_fixed out of $total_issues issues. Some issues may still remain.";
            $success = $issues_fixed > 0;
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
    <link href="css/modern-business.css" rel="stylesheet">
    <link href="font-awesome/css/font-awesome.min.css" rel="stylesheet" type="text/css">
    <style>
        .container {
            max-width: 800px;
            margin: 50px auto;
        }
        .log-container {
            max-height: 300px;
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
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <p><strong>Success!</strong> Login issues have been fixed.</p>
                <p>You can now <a href="login_page.php">try logging in</a>.</p>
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
        
        <?php if (!$success): ?>
            <div class="card">
                <div class="card-header">
                    <h3>Fix Login Issues</h3>
                </div>
                <div class="card-body">
                    <p>This tool will fix common login issues:</p>
                    <ul>
                        <li>Sessions table issues</li>
                        <li>Account table structure issues</li>
                        <li>Session configuration issues</li>
                    </ul>
                    <p class="text-danger"><strong>Warning:</strong> This may modify your database.</p>
                    
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">">
                        <div class="form-group">
                            <label for="confirm">Type "YES" to confirm:</label>
                            <input type="text" name="confirm" id="confirm" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Fix Login Issues</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="mt-4">
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
            <a href="debug_login.php" class="btn btn-warning">Debug Login</a>
            <?php if ($success): ?>
                <a href="login_page.php" class="btn btn-primary">Go to Login</a>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
