<?php
/**
 * Fix Account Table Script
 * 
 * This script ensures the account table has the correct structure.
 * It will:
 * 1. Check if the account table exists
 * 2. Check if it has the correct columns
 * 3. Add missing columns or rename incorrect ones
 */

// Include initialization file
require_once 'includes/init.php';

// Set page title
$page_title = "Fix Account Table";

// Check if user is admin
$is_admin = $session->isAdmin();

// Initialize variables
$log = [];
$errors = [];
$success = false;

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm']) && $_POST['confirm'] === 'YES') {
    try {
        // Check if database is connected
        if (!$db->isConnected()) {
            throw new Exception("Database connection failed. Please check your database settings.");
        }

        $log[] = "Connected to database successfully.";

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
            $required_columns = ['account_id', 'username', 'password', 'user_type', 'fname', 'lname', 'email', 'is_active'];
            $missing_columns = array_diff($required_columns, $column_names);
            
            if (!empty($missing_columns)) {
                $log[] = "Account table is missing columns: " . implode(', ', $missing_columns);
                
                // Add missing columns
                foreach ($missing_columns as $column) {
                    switch ($column) {
                        case 'is_active':
                            $sql = "ALTER TABLE account ADD COLUMN is_active BOOLEAN DEFAULT TRUE";
                            $db->query($sql);
                            $log[] = "Added column 'is_active' to account table.";
                            break;
                        case 'fname':
                            $sql = "ALTER TABLE account ADD COLUMN fname VARCHAR(50)";
                            $db->query($sql);
                            $log[] = "Added column 'fname' to account table.";
                            break;
                        case 'lname':
                            $sql = "ALTER TABLE account ADD COLUMN lname VARCHAR(50)";
                            $db->query($sql);
                            $log[] = "Added column 'lname' to account table.";
                            break;
                        case 'email':
                            $sql = "ALTER TABLE account ADD COLUMN email VARCHAR(100)";
                            $db->query($sql);
                            $log[] = "Added column 'email' to account table.";
                            break;
                        default:
                            $log[] = "Missing column '$column' not added automatically.";
                    }
                }
            } else {
                $log[] = "Account table has all required columns.";
            }
            
            // Check if 'status' column exists (should be 'is_active' instead)
            if (in_array('status', $column_names)) {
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
                
                // Create admin user
                $hashed_password = $security->hashPassword('admin123');
                $sql = "INSERT INTO account (username, password, user_type, fname, lname, email, is_active) 
                        VALUES ('admin', ?, 'admin', 'System', 'Administrator', 'admin@example.com', 1)";
                $db->query($sql, [$hashed_password]);
                $log[] = "Created admin user.";
            }
            
            $success = true;
        } else {
            $errors[] = "Account table does not exist. Please run the database rebuild script.";
            $log[] = "Account table does not exist.";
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
                <p><strong>Success!</strong> The account table has been fixed.</p>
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
                    <h3>Fix Account Table</h3>
                </div>
                <div class="card-body">
                    <p>This tool will fix the account table in the database. It will:</p>
                    <ul>
                        <li>Check if the account table exists</li>
                        <li>Check if it has the correct columns</li>
                        <li>Add missing columns or rename incorrect ones</li>
                        <li>Ensure the admin user exists and is active</li>
                    </ul>
                    <p class="text-danger"><strong>Warning:</strong> This may modify your account data.</p>
                    
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                        <div class="form-group">
                            <label for="confirm">Type "YES" to confirm:</label>
                            <input type="text" name="confirm" id="confirm" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Fix Account Table</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="mt-4">
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
            <a href="fix_sessions_table.php" class="btn btn-info">Fix Sessions Table</a>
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
