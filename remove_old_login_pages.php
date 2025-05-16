<?php
/**
 * Remove Old Login Pages
 * 
 * This script removes all the old login pages except login_page.php.
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize variables
$files_to_remove = [
    'debug_login.php',
    'debug_login_fixed.php',
    'direct_fix_login.php',
    'direct_login.php',
    'emergency_login.php',
    'enhanced_login.php',
    'fix_admin_login.php',
    'fix_login_credentials.php',
    'fix_login_direct.php'
];

$files_removed = 0;
$errors = [];
$log = [];

// Function to remove file
function remove_file($file_path) {
    global $files_removed, $errors, $log;
    
    try {
        // Check if file exists
        if (!file_exists($file_path)) {
            $log[] = "File does not exist: $file_path";
            return false;
        }
        
        // Create backup
        $backup_path = $file_path . '.bak';
        if (!copy($file_path, $backup_path)) {
            throw new Exception("Failed to create backup of file: $file_path");
        }
        
        // Remove file
        if (!unlink($file_path)) {
            throw new Exception("Failed to remove file: $file_path");
        }
        
        $files_removed++;
        $log[] = "Removed file: $file_path (backup created at $backup_path)";
        return true;
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
        return false;
    }
}

// Remove each file
foreach ($files_to_remove as $file) {
    remove_file($file);
}

// Output results
?>
<!DOCTYPE html>
<html>
<head>
    <title>Remove Old Login Pages</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            padding: 20px;
        }
        .container {
            max-width: 800px;
        }
        .log-container {
            max-height: 400px;
            overflow-y: auto;
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Remove Old Login Pages</h1>
        
        <div class="alert alert-info">
            <p>This script removes all the old login pages except <code>login_page.php</code>.</p>
        </div>
        
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h3 class="card-title mb-0">Results</h3>
            </div>
            <div class="card-body">
                <p><strong>Files Removed:</strong> <?php echo $files_removed; ?></p>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <h4>Errors</h4>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($log)): ?>
                    <h4>Log</h4>
                    <div class="log-container">
                        <ul>
                            <?php foreach ($log as $entry): ?>
                                <li><?php echo htmlspecialchars($entry); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="text-center">
            <a href="index.php" class="btn btn-primary">Go to Home</a>
            <a href="login_page.php" class="btn btn-success">Go to Login Page</a>
        </div>
    </div>
</body>
</html>
