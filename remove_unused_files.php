<?php
/**
 * Remove Unused Files
 *
 * This script removes files that are not part of the current Civil and Vital Event Registration System workflow.
 * It should be run after identify_unused_files.php to remove the identified unused files.
 */

// Check if confirmation is provided
$confirmed = isset($_GET['confirm']) && $_GET['confirm'] == 1;

// Also check for command line confirmation
if ($argc > 1 && in_array('--confirm', $argv)) {
    $confirmed = true;
}

// Initialize arrays
$files_removed = [];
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

// Function to get files recommended for removal
function get_files_to_remove() {
    // Define patterns for files to remove
    $patterns = [
        // Files with these prefixes
        'prefixes' => [
            'vehicle_',
            'city_',
            'old_',
            'backup_',
            'temp_',
            'test_'
        ],
        // Files with these suffixes
        'suffixes' => [
            '.bak.php',
            '.old.php',
            '.backup.php',
            '.temp.php',
            '.test.php'
        ],
        // Files with these exact names
        'exact_names' => [
            'citynavbar.php',
            'city_admin.php',
            'city_dashboard.php',
            'city_management.php',
            'city_report.php',
            'city_settings.php',
            'city_users.php',
            'city_certificate.php',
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
            'old_index.php',
            'old_login.php',
            'login_page.php.bak',
            'index.php.bak',
            'empty.php',
            'test.php',
            'temp.php',
            'backup.php'
        ]
    ];

    $files_to_remove = [];

    // Function to recursively get all PHP files
    function get_php_files($dir) {
        $php_files = [];

        // Skip these directories
        $skip_dirs = ['.git', 'vendor', 'node_modules'];

        if (is_dir($dir)) {
            $files = scandir($dir);
            foreach ($files as $file) {
                if ($file === '.' || $file === '..' || in_array($file, $skip_dirs)) {
                    continue;
                }

                $path = $dir . '/' . $file;

                if (is_dir($path)) {
                    $php_files = array_merge($php_files, get_php_files($path));
                } elseif (pathinfo($path, PATHINFO_EXTENSION) === 'php') {
                    $php_files[] = $path;
                }
            }
        }

        return $php_files;
    }

    // Get all PHP files
    $all_php_files = get_php_files('.');

    // Check each file against the patterns
    foreach ($all_php_files as $file) {
        $file_name = basename($file);

        // Skip utility scripts
        if (in_array($file_name, [
            'identify_unused_files.php',
            'remove_unused_files.php',
            'validate_database.php',
            'remove_deprecated_tables.php',
            'check_deprecated_terminology.php',
            'fix_deprecated_terminology_script.php',
            'scan_for_vehicle_references.php',
            'fix_vehicle_references.php',
            'remove_deprecated_files.php'
        ])) {
            continue;
        }

        // Check exact names
        if (in_array($file_name, $patterns['exact_names'])) {
            $files_to_remove[] = $file;
            continue;
        }

        // Check prefixes
        foreach ($patterns['prefixes'] as $prefix) {
            if (strpos($file_name, $prefix) === 0) {
                $files_to_remove[] = $file;
                continue 2; // Continue the outer loop
            }
        }

        // Check suffixes
        foreach ($patterns['suffixes'] as $suffix) {
            if (substr($file_name, -strlen($suffix)) === $suffix) {
                $files_to_remove[] = $file;
                continue 2; // Continue the outer loop
            }
        }

        // Check file content for deprecated terms
        if (file_exists($file)) {
            $content = file_get_contents($file);

            // If the file contains references to vehicle registration or city admin and is not a system file
            if ((stripos($content, 'vehicle registration') !== false ||
                 stripos($content, 'city_admin') !== false ||
                 stripos($content, 'City_admin') !== false) &&
                !in_array($file_name, [
                    'index.php',
                    'login_page.php',
                    'enhanced_logout.php',
                    'global_header.php',
                    'global_footer.php',
                    'admin_dashboard.php',
                    'town_dashboard.php',
                    'kebele_dashboard.php',
                    'resident_dashboard.php'
                ])) {
                $files_to_remove[] = $file;
            }
        }
    }

    return $files_to_remove;
}

// Get files to remove
$files_to_remove = get_files_to_remove();

// Process removal if confirmed
if ($confirmed) {
    foreach ($files_to_remove as $file) {
        if (file_exists($file)) {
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
            output_message("! File does not exist: $file");
        }
    }
}

// Output results
output_message("\n=== Results ===");
output_message("Files identified for removal: " . count($files_to_remove));
if ($confirmed) {
    output_message("Files successfully removed: " . count($files_removed));
    output_message("Errors encountered: " . count($errors));
} else {
    output_message("Removal not confirmed. Add ?confirm=1 to the URL to remove these files.");
}

// If running in browser, provide a more user-friendly output
if (!$is_cli) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Remove Unused Files</title>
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
            h1, h2 {
                color: #333;
            }
            .summary {
                margin-top: 20px;
                padding: 10px;
                background-color: #f5f5f5;
                border-radius: 5px;
            }
            .file-list {
                margin-top: 20px;
            }
            .file-item {
                padding: 5px;
                border-bottom: 1px solid #eee;
            }
            .file-item:nth-child(odd) {
                background-color: #f9f9f9;
            }
            .success {
                color: green;
            }
            .error {
                color: red;
            }
            .actions {
                margin-top: 20px;
            }
            .btn {
                display: inline-block;
                padding: 8px 16px;
                background-color: #007bff;
                color: white;
                text-decoration: none;
                border-radius: 4px;
                margin-right: 10px;
            }
            .btn-danger {
                background-color: #dc3545;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>Remove Unused Files</h1>

            <div class="summary">
                <h2>Results</h2>
                <p>Files identified for removal: <?php echo count($files_to_remove); ?></p>
                <?php if ($confirmed): ?>
                    <p>Files successfully removed: <?php echo count($files_removed); ?></p>
                    <p>Errors encountered: <?php echo count($errors); ?></p>
                <?php else: ?>
                    <p><strong>Removal not confirmed.</strong> Click the button below to remove these files.</p>
                <?php endif; ?>
            </div>

            <?php if (!empty($files_to_remove) && !$confirmed): ?>
                <div class="file-list">
                    <h2>Files to Remove</h2>
                    <?php foreach ($files_to_remove as $file): ?>
                        <div class="file-item"><?php echo htmlspecialchars($file); ?></div>
                    <?php endforeach; ?>
                </div>

                <div class="actions">
                    <a href="remove_unused_files.php?confirm=1" class="btn btn-danger">Remove These Files</a>
                    <a href="index.php" class="btn">Return to Home</a>
                </div>
            <?php elseif ($confirmed): ?>
                <?php if (!empty($files_removed)): ?>
                    <div class="file-list">
                        <h2>Files Successfully Removed</h2>
                        <?php foreach ($files_removed as $file): ?>
                            <div class="file-item success"><?php echo htmlspecialchars($file); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="file-list">
                        <h2>Errors</h2>
                        <?php foreach ($errors as $error): ?>
                            <div class="file-item error"><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="actions">
                    <a href="index.php" class="btn">Return to Home</a>
                </div>
            <?php else: ?>
                <p>No files identified for removal.</p>
                <div class="actions">
                    <a href="index.php" class="btn">Return to Home</a>
                </div>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
}
?>
