<?php
/**
 * Remove Deprecated Files
 * 
 * This script identifies and removes deprecated files related to the legacy vehicle registration system.
 */

// Define known deprecated files
$deprecated_files = [
    // Vehicle registration related files
    'vehicle_registration.php',
    'vehicle_details.php',
    'vehicle_list.php',
    'vehicle_search.php',
    'vehicle_report.php',
    'owner_registration.php',
    'owner_details.php',
    'owner_list.php',
    'owner_search.php',
    'violation_registration.php',
    'violation_details.php',
    'violation_list.php',
    'violation_search.php',
    'payment_details.php',
    'payment_list.php',
    'payment_search.php',
    
    // City admin related files (replaced by town admin)
    'citynavbar.php',
    'city_admin.php',
    'city_dashboard.php',
    'city_management.php',
    'city_report.php',
    'city_settings.php',
    'city_users.php',
    'city_certificate.php',
    
    // Old or backup files
    'old_index.php',
    'old_login.php',
    'login_page.php.bak',
    'index.php.bak',
    
    // Unused or empty files
    'empty.php',
    'test.php',
    'temp.php',
    'backup.php'
];

// Initialize arrays to track results
$files_found = [];
$files_removed = [];
$files_not_found = [];
$errors = [];

// Check if running in command line
$is_cli = (php_sapi_name() === 'cli');

// Function to output message based on environment
function output_message($message) {
    global $is_cli;
    if ($is_cli) {
        echo $message . PHP_EOL;
    } else {
        echo htmlspecialchars($message) . '<br>';
    }
}

// Check each deprecated file
foreach ($deprecated_files as $file) {
    if (file_exists($file)) {
        $files_found[] = $file;
        
        // Attempt to remove the file
        try {
            if (unlink($file)) {
                $files_removed[] = $file;
                output_message("✓ Removed: $file");
            } else {
                $errors[] = "Failed to remove: $file";
                output_message("✗ Failed to remove: $file");
            }
        } catch (Exception $e) {
            $errors[] = "Error removing $file: " . $e->getMessage();
            output_message("✗ Error removing $file: " . $e->getMessage());
        }
    } else {
        $files_not_found[] = $file;
        output_message("! Not found: $file");
    }
}

// Check for vehicle-related files in includes directory
$includes_dir = 'includes/';
if (is_dir($includes_dir)) {
    $includes_files = scandir($includes_dir);
    foreach ($includes_files as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        
        // Check if file name contains vehicle-related terms
        if (strpos($file, 'vehicle') !== false || 
            strpos($file, 'owner') !== false || 
            strpos($file, 'violation') !== false || 
            strpos($file, 'payment') !== false ||
            strpos($file, 'city_admin') !== false) {
            
            $full_path = $includes_dir . $file;
            $files_found[] = $full_path;
            
            // Attempt to remove the file
            try {
                if (unlink($full_path)) {
                    $files_removed[] = $full_path;
                    output_message("✓ Removed: $full_path");
                } else {
                    $errors[] = "Failed to remove: $full_path";
                    output_message("✗ Failed to remove: $full_path");
                }
            } catch (Exception $e) {
                $errors[] = "Error removing $full_path: " . $e->getMessage();
                output_message("✗ Error removing $full_path: " . $e->getMessage());
            }
        }
    }
}

// Check for vehicle-related files in templates directory
$templates_dir = 'templates/';
if (is_dir($templates_dir)) {
    $templates_files = scandir($templates_dir);
    foreach ($templates_files as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        
        // Check if file name contains vehicle-related terms
        if (strpos($file, 'vehicle') !== false || 
            strpos($file, 'owner') !== false || 
            strpos($file, 'violation') !== false || 
            strpos($file, 'payment') !== false ||
            strpos($file, 'city_admin') !== false) {
            
            $full_path = $templates_dir . $file;
            $files_found[] = $full_path;
            
            // Attempt to remove the file
            try {
                if (unlink($full_path)) {
                    $files_removed[] = $full_path;
                    output_message("✓ Removed: $full_path");
                } else {
                    $errors[] = "Failed to remove: $full_path";
                    output_message("✗ Failed to remove: $full_path");
                }
            } catch (Exception $e) {
                $errors[] = "Error removing $full_path: " . $e->getMessage();
                output_message("✗ Error removing $full_path: " . $e->getMessage());
            }
        }
    }
}

// Output summary
output_message("\n=== Summary ===");
output_message("Total deprecated files checked: " . count($deprecated_files));
output_message("Files found: " . count($files_found));
output_message("Files successfully removed: " . count($files_removed));
output_message("Files not found: " . count($files_not_found));
output_message("Errors encountered: " . count($errors));

// If running in browser, provide a more user-friendly output
if (!$is_cli) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Remove Deprecated Files</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 20px;
                line-height: 1.6;
            }
            .container {
                max-width: 800px;
                margin: 0 auto;
            }
            h1 {
                color: #333;
            }
            .success {
                color: green;
            }
            .error {
                color: red;
            }
            .warning {
                color: orange;
            }
            .summary {
                margin-top: 20px;
                padding: 10px;
                background-color: #f5f5f5;
                border-radius: 5px;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>Remove Deprecated Files</h1>
            
            <h2>Results</h2>
            
            <?php if (!empty($files_removed)): ?>
                <h3 class="success">Files Successfully Removed</h3>
                <ul>
                    <?php foreach ($files_removed as $file): ?>
                        <li class="success"><?php echo htmlspecialchars($file); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <h3 class="error">Errors</h3>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li class="error"><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            
            <?php if (!empty($files_not_found)): ?>
                <h3 class="warning">Files Not Found</h3>
                <ul>
                    <?php foreach ($files_not_found as $file): ?>
                        <li class="warning"><?php echo htmlspecialchars($file); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            
            <div class="summary">
                <h3>Summary</h3>
                <p>Total deprecated files checked: <?php echo count($deprecated_files); ?></p>
                <p>Files found: <?php echo count($files_found); ?></p>
                <p>Files successfully removed: <?php echo count($files_removed); ?></p>
                <p>Files not found: <?php echo count($files_not_found); ?></p>
                <p>Errors encountered: <?php echo count($errors); ?></p>
            </div>
            
            <p><a href="index.php">Return to Home</a></p>
        </div>
    </body>
    </html>
    <?php
}
?>
