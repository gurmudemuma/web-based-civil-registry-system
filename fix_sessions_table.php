<?php
/**
 * Fix Sessions Table Script
 * 
 * This script ensures the sessions table exists with the correct structure.
 * It will:
 * 1. Check if the sessions table exists
 * 2. Drop it if it exists but has the wrong structure
 * 3. Create it with the correct structure
 */

// Include initialization file
require_once 'includes/init.php';

// Set page title
$page_title = "Fix Sessions Table";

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
            
            // Check if required columns exist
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
        }
        
        // Verify the table exists and has the correct structure
        $sql = "SHOW TABLES LIKE 'sessions'";
        $result = $db->query($sql);
        
        if ($result && $result->rowCount() > 0) {
            $log[] = "Sessions table exists after fix.";
            $success = true;
        } else {
            throw new Exception("Failed to create sessions table.");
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
                <p><strong>Success!</strong> The sessions table has been fixed.</p>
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
                    <h3>Fix Sessions Table</h3>
                </div>
                <div class="card-body">
                    <p>This tool will fix the sessions table in the database. It will:</p>
                    <ul>
                        <li>Check if the sessions table exists</li>
                        <li>Drop it if it exists but has the wrong structure</li>
                        <li>Create it with the correct structure</li>
                    </ul>
                    <p class="text-danger"><strong>Warning:</strong> This will delete any existing session data.</p>
                    
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">">
                        <div class="form-group">
                            <label for="confirm">Type "YES" to confirm:</label>
                            <input type="text" name="confirm" id="confirm" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Fix Sessions Table</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="mt-4">
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
            <?php if ($success): ?>
                <a href="login_page.php" class="btn btn-primary">Go to Login</a>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
