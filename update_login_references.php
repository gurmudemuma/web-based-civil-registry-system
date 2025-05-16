<?php
/**
 * Update Login References
 * 
 * This script updates all references to enhanced_login.php to login_page.php
 * throughout the codebase.
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize variables
$files_updated = 0;
$errors = [];
$log = [];

// Function to update file content
function update_file_content($file_path) {
    global $files_updated, $errors, $log;
    
    try {
        // Read file content
        $content = file_get_contents($file_path);
        if ($content === false) {
            throw new Exception("Failed to read file: $file_path");
        }
        
        // Check if file contains enhanced_login.php
        if (strpos($content, 'enhanced_login.php') === false) {
            return false;
        }
        
        // Replace enhanced_login.php with login_page.php
        $new_content = str_replace('enhanced_login.php', 'login_page.php', $content);
        
        // Write updated content back to file
        if (file_put_contents($file_path, $new_content) === false) {
            throw new Exception("Failed to write to file: $file_path");
        }
        
        $files_updated++;
        $log[] = "Updated file: $file_path";
        return true;
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
        return false;
    }
}

// Function to scan directory recursively
function scan_directory($dir) {
    $result = [];
    $files = scandir($dir);
    
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        
        $path = $dir . '/' . $file;
        
        if (is_dir($path)) {
            $result = array_merge($result, scan_directory($path));
        } else if (pathinfo($path, PATHINFO_EXTENSION) === 'php') {
            $result[] = $path;
        }
    }
    
    return $result;
}

// Get all PHP files
$php_files = scan_directory('.');

// Update each file
foreach ($php_files as $file) {
    update_file_content($file);
}

// Output results
?>
<!DOCTYPE html>
<html>
<head>
    <title>Update Login References</title>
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
        <h1>Update Login References</h1>
        
        <div class="alert alert-info">
            <p>This script updates all references to <code>enhanced_login.php</code> to <code>login_page.php</code> throughout the codebase.</p>
        </div>
        
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h3 class="card-title mb-0">Results</h3>
            </div>
            <div class="card-body">
                <p><strong>Files Updated:</strong> <?php echo $files_updated; ?></p>
                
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
