<?php
/**
 * Debug Login Script
 * 
 * This script helps diagnose login issues by checking:
 * 1. Database connection
 * 2. Account table structure
 * 3. Sessions table structure
 * 4. Test user credentials
 */

// Include initialization file
require_once 'includes/init.php';

// Set page title
$page_title = "Debug Login";

// Initialize variables
$log = [];
$errors = [];
$success = false;
$test_username = 'admin';
$test_password = 'admin123';

// Check database connection
if ($db->isConnected()) {
    $log[] = "✅ Database connection successful.";
} else {
    $errors[] = "❌ Database connection failed. Please check your database settings.";
    $log[] = "❌ Database connection failed.";
}

// Check if account table exists
if ($db->isConnected()) {
    try {
        $sql = "SHOW TABLES LIKE 'account'";
        $result = $db->query($sql);
        
        if ($result && $result->rowCount() > 0) {
            $log[] = "✅ Account table exists.";
            
            // Check account table structure
            $sql = "SHOW COLUMNS FROM account";
            $columns = $db->query($sql);
            $column_names = [];
            
            while ($column = $columns->fetch(PDO::FETCH_ASSOC)) {
                $column_names[] = $column['Field'];
            }
            
            // Check for required columns
            $required_columns = ['account_id', 'username', 'password', 'user_type', 'is_active'];
            $missing_columns = array_diff($required_columns, $column_names);
            
            if (empty($missing_columns)) {
                $log[] = "✅ Account table has all required columns.";
            } else {
                $errors[] = "❌ Account table is missing columns: " . implode(', ', $missing_columns);
                $log[] = "❌ Account table is missing columns: " . implode(', ', $missing_columns);
            }
            
            // Check if 'status' column exists (should be 'is_active' instead)
            if (in_array('status', $column_names)) {
                $errors[] = "❌ Account table has 'status' column which should be 'is_active'.";
                $log[] = "❌ Account table has 'status' column which should be 'is_active'.";
            }
            
            // Check if admin user exists
            $sql = "SELECT * FROM account WHERE username = ?";
            $user = $db->getRecord($sql, [$test_username]);
            
            if ($user) {
                $log[] = "✅ Admin user exists.";
                
                // Check if password is correct
                if ($security->verifyPassword($test_password, $user['password'], $user['account_id'])) { // Pass account_id
                    $log[] = "✅ Admin password is correct.";
                } else {
                    $errors[] = "❌ Admin password is incorrect.";
                    $log[] = "❌ Admin password is incorrect. Using MD5 hash for password verification: " . md5($test_password);
                }
                
                // Check if user is active
                if (isset($user['is_active'])) {
                    if ($user['is_active']) {
                        $log[] = "✅ Admin user is active.";
                    } else {
                        $errors[] = "❌ Admin user is inactive.";
                        $log[] = "❌ Admin user is inactive.";
                    }
                } else {
                    $errors[] = "❌ Admin user does not have 'is_active' field.";
                    $log[] = "❌ Admin user does not have 'is_active' field.";
                }
            } else {
                $errors[] = "❌ Admin user does not exist.";
                $log[] = "❌ Admin user does not exist.";
            }
        } else {
            $errors[] = "❌ Account table does not exist.";
            $log[] = "❌ Account table does not exist.";
        }
        
        // Check if sessions table exists
        $sql = "SHOW TABLES LIKE 'sessions'";
        $result = $db->query($sql);
        
        if ($result && $result->rowCount() > 0) {
            $log[] = "✅ Sessions table exists.";
            
            // Check sessions table structure
            $sql = "SHOW COLUMNS FROM sessions";
            $columns = $db->query($sql);
            $column_names = [];
            
            while ($column = $columns->fetch(PDO::FETCH_ASSOC)) {
                $column_names[] = $column['Field'];
            }
            
            // Check for required columns
            $required_columns = ['session_id', 'session_data', 'expires', 'user_id', 'ip_address', 'user_agent', 'created_at', 'last_activity'];
            $missing_columns = array_diff($required_columns, $column_names);
            
            if (empty($missing_columns)) {
                $log[] = "✅ Sessions table has all required columns.";
            } else {
                $errors[] = "❌ Sessions table is missing columns: " . implode(', ', $missing_columns);
                $log[] = "❌ Sessions table is missing columns: " . implode(', ', $missing_columns);
            }
        } else {
            $errors[] = "❌ Sessions table does not exist.";
            $log[] = "❌ Sessions table does not exist.";
        }
        
    } catch (Exception $e) {
        $errors[] = "❌ Error checking tables: " . $e->getMessage();
        $log[] = "❌ Error checking tables: " . $e->getMessage();
    }
}

// Check session configuration
$log[] = "Session configuration:";
$log[] = "- Session save path: " . session_save_path();
$log[] = "- Session name: " . session_name();
$log[] = "- Session lifetime: " . ini_get('session.gc_maxlifetime') . " seconds";
$log[] = "- Session cookie lifetime: " . ini_get('session.cookie_lifetime') . " seconds";

// Success if no errors
$success = empty($errors);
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
                <h4>Issues Found:</h4>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <p><strong>Success!</strong> No issues found. You should be able to log in.</p>
                <p>You can now <a href="login_page.php">try logging in</a>.</p>
            </div>
        <?php endif; ?>
        
        <h3>Diagnostic Log</h3>
        <div class="log-container">
            <?php foreach ($log as $entry): ?>
                <p class="log-entry"><?php echo htmlspecialchars($entry); ?></p>
            <?php endforeach; ?>
        </div>
        
        <div class="mt-4">
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
            <a href="fix_sessions_table.php" class="btn btn-primary">Fix Sessions Table</a>
            <a href="login_page.php" class="btn btn-success">Go to Login</a>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
