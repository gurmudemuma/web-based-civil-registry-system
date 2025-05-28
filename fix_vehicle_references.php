<?php
/**
 * Fix Vehicle References
 * 
 * This script fixes references to the legacy vehicle registration system in PHP files.
 */

// Define replacements
$replacements = [
    'citynavbar.php' => 'townnavbar.php',
    'City_admin' => 'town_admin',
    'city_admin' => 'town_admin',
    'vehicle registration' => 'Civil and vital event registration',
    'Vehicle Registration' => 'Civil and Vital Event Registration',
    'VEHICLE REGISTRATION' => 'CIVIL AND VITAL EVENT REGISTRATION'
];

// Files to skip (system files that need to reference these terms)
$skip_files = [
    'remove_deprecated_files.php',
    'scan_for_vehicle_references.php',
    'fix_vehicle_references.php',
    'fix_deprecated_terminology.php',
    'fix_deprecated_terminology_script.php',
    'check_deprecated_terminology.php',
    'validate_database.php',
    'remove_deprecated_tables.php',
    'system_check.php'
];

// Initialize arrays to track results
$files_updated = [];
$files_skipped = [];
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
$php_files = get_php_files('.');

output_message("Found " . count($php_files) . " PHP files to scan.");

// Process each file
foreach ($php_files as $file) {
    // Skip the current script and specified files
    if (basename($file) === basename(__FILE__) || in_array(basename($file), $skip_files)) {
        $files_skipped[] = $file;
        continue;
    }
    
    // Read file content
    $content = file_get_contents($file);
    $original_content = $content;
    
    // Apply replacements
    $updated_content = $content;
    foreach ($replacements as $search => $replace) {
        $updated_content = str_replace($search, $replace, $updated_content);
    }
    
    // If content was changed, write it back to the file
    if ($updated_content !== $original_content) {
        try {
            file_put_contents($file, $updated_content);
            $files_updated[] = $file;
            output_message("✓ Updated: $file");
        } catch (Exception $e) {
            $errors[] = "Error updating $file: " . $e->getMessage();
            output_message("✗ Error updating $file: " . $e->getMessage());
        }
    }
}

// Output summary
output_message("\n=== Summary ===");
output_message("Total PHP files scanned: " . count($php_files));
output_message("Files updated: " . count($files_updated));
output_message("Files skipped: " . count($files_skipped));
output_message("Errors encountered: " . count($errors));

// If running in browser, provide a more user-friendly output
if (!$is_cli) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Fix Vehicle References</title>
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
            <h1>Fix Vehicle References</h1>
            
            <h2>Results</h2>
            
            <?php if (!empty($files_updated)): ?>
                <h3 class="success">Files Successfully Updated</h3>
                <ul>
                    <?php foreach ($files_updated as $file): ?>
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
            
            <div class="summary">
                <h3>Summary</h3>
                <p>Total PHP files scanned: <?php echo count($php_files); ?></p>
                <p>Files updated: <?php echo count($files_updated); ?></p>
                <p>Files skipped: <?php echo count($files_skipped); ?></p>
                <p>Errors encountered: <?php echo count($errors); ?></p>
            </div>
            
            <p><a href="index.php">Return to Home</a></p>
        </div>
    </body>
    </html>
    <?php
}
?>
