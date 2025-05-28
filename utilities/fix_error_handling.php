<?php
/**
 * Fix Error Handling
 * 
 * This script adds proper error handling to files that have try blocks without catch blocks.
 */

// Check if confirmation is provided
$confirmed = isset($_GET['confirm']) && $_GET['confirm'] == 1;

// Also check for command line confirmation
if (isset($argc) && $argc > 1 && in_array('--confirm', $argv)) {
    $confirmed = true;
}

// Initialize arrays
$files_updated = [];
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

// Function to check if a file has try blocks without catch blocks
function check_try_catch($content) {
    // Count try blocks
    $try_count = preg_match_all('/\btry\s*{/i', $content, $matches);
    
    // Count catch blocks
    $catch_count = preg_match_all('/}\s*catch\s*\(/i', $content, $matches);
    
    // If there are more try blocks than catch blocks, the file needs fixing
    return $try_count > $catch_count;
}

// Function to add catch blocks to try blocks that don't have them
function add_catch_blocks($content) {
    // Find try blocks without catch blocks
    $pattern = '/(\btry\s*{[^}]*}(?!\s*catch))/is';
    
    // Replace with try block + catch block
    $replacement = '$1 catch (Exception $e) {
        // Log the error
        log_error("Error in ' . basename(__FILE__) . ': " . $e->getMessage());
        
        // Display user-friendly error message
        $page_error = "An error occurred. Please try again or contact support.";
    }';
    
    // Perform the replacement
    $updated_content = preg_replace($pattern, $replacement, $content);
    
    return $updated_content;
}

// Get all PHP files
$all_php_files = get_php_files('.');

output_message("Found " . count($all_php_files) . " PHP files to analyze.");

// Files to skip (utility scripts, etc.)
$skip_files = [
    'fix_error_handling.php',
    'add_csrf_tokens.php',
    'check_workflow_consistency.php',
    'fix_vehicle_references.php',
    'remove_deprecated_files.php',
    'scan_for_vehicle_references.php',
    'validate_database.php',
    'remove_deprecated_tables.php',
    'check_deprecated_terminology.php',
    'fix_deprecated_terminology_script.php',
    'cleanup_workflow_files.php',
    'identify_unused_files.php',
    'remove_unused_files.php'
];

// Files that need error handling
$files_needing_error_handling = [];

// Check each file
foreach ($all_php_files as $file) {
    // Skip utility scripts
    if (in_array(basename($file), $skip_files)) {
        continue;
    }
    
    // Read file content
    $content = file_get_contents($file);
    
    // Check if the file has try blocks without catch blocks
    if (check_try_catch($content)) {
        $files_needing_error_handling[] = $file;
    }
}

// Process files if confirmed
if ($confirmed && !empty($files_needing_error_handling)) {
    foreach ($files_needing_error_handling as $file) {
        // Read file content
        $content = file_get_contents($file);
        
        // Add catch blocks
        $updated_content = add_catch_blocks($content);
        
        // Write updated content back to file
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

// Output results
output_message("\n=== Results ===");
output_message("Total PHP files analyzed: " . count($all_php_files));
output_message("Files needing error handling: " . count($files_needing_error_handling));

if ($confirmed) {
    output_message("Files updated: " . count($files_updated));
    output_message("Errors encountered: " . count($errors));
} else {
    output_message("Confirmation not provided. Add ?confirm=1 to the URL or use --confirm flag to update these files.");
}

// List files needing error handling
if (!empty($files_needing_error_handling)) {
    output_message("\n=== Files Needing Error Handling ===");
    foreach ($files_needing_error_handling as $index => $file) {
        output_message(($index + 1) . ". " . $file);
    }
}

// If running in browser, provide a more user-friendly output
if (!$is_cli) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Fix Error Handling</title>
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
            <h1>Fix Error Handling</h1>
            
            <div class="summary">
                <h2>Results</h2>
                <p>Total PHP files analyzed: <?php echo count($all_php_files); ?></p>
                <p>Files needing error handling: <?php echo count($files_needing_error_handling); ?></p>
                <?php if ($confirmed): ?>
                    <p>Files updated: <?php echo count($files_updated); ?></p>
                    <p>Errors encountered: <?php echo count($errors); ?></p>
                <?php else: ?>
                    <p><strong>Confirmation not provided.</strong> Click the button below to update these files.</p>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($files_needing_error_handling) && !$confirmed): ?>
                <div class="file-list">
                    <h2>Files Needing Error Handling</h2>
                    <?php foreach ($files_needing_error_handling as $file): ?>
                        <div class="file-item"><?php echo htmlspecialchars($file); ?></div>
                    <?php endforeach; ?>
                </div>
                
                <div class="actions">
                    <a href="fix_error_handling.php?confirm=1" class="btn btn-danger">Fix Error Handling</a>
                    <a href="index.php" class="btn">Return to Home</a>
                </div>
            <?php elseif ($confirmed): ?>
                <?php if (!empty($files_updated)): ?>
                    <div class="file-list">
                        <h2>Files Updated</h2>
                        <?php foreach ($files_updated as $file): ?>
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
                <p>No files need error handling fixes.</p>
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
