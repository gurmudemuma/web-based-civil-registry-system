<?php
/**
 * Identify Unused Files
 * 
 * This script identifies files that are not part of the current Civil and Vital Event Registration System workflow.
 * It analyzes file references, inclusion patterns, and known workflow paths to determine which files are unused.
 */

// Define the core workflow files for the Civil and Vital Event Registration System
$core_workflow_files = [
    // Core system files
    'index.php',
    'login_page.php',
    'enhanced_logout.php',
    'init.php',
    'config.php',
    'db_connection.php',
    'security.php',
    'session.php',
    'functions.php',
    'global_header.php',
    'global_footer.php',
    
    // Dashboard files
    'admin_dashboard.php',
    'town_dashboard.php',
    'kebele_dashboard.php',
    'resident_dashboard.php',
    
    // Registration workflow files
    'birth_registration_form.php',
    'birth_registration_process.php',
    'death_registration_form.php',
    'death_registration_process.php',
    'marriage_registration_form.php',
    'marriage_registration_process.php',
    'divorce_registration_form.php',
    'divorce_registration_process.php',
    
    // Certificate management
    'certificate_management.php',
    'certificate_request.php',
    'certificate_approval.php',
    'certificate_generation.php',
    'certificate_verification.php',
    
    // User management
    'user_management.php',
    'profile.php',
    'change_password.php',
    'session_management.php',
    
    // Administration
    'town_management.php',
    'kebele_management.php',
    'reports.php',
    'system_logs.php',
    'system_settings.php',
    'system_test.php',
    'system_integrations.php',
    
    // Contact and support
    'contact_process.php',
    'notifications.php',
    
    // Utility scripts (keep these)
    'validate_database.php',
    'remove_deprecated_tables.php',
    'check_deprecated_terminology.php',
    'fix_deprecated_terminology_script.php',
    'scan_for_vehicle_references.php',
    'fix_vehicle_references.php',
    'remove_deprecated_files.php',
    'identify_unused_files.php'
];

// Initialize arrays
$all_php_files = [];
$potentially_unused_files = [];
$referenced_files = [];
$files_to_keep = [];
$files_to_remove = [];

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

// Function to check if a file is referenced in other PHP files
function is_file_referenced($file_path, $all_files) {
    global $referenced_files;
    
    // If we've already checked this file, return the result
    if (isset($referenced_files[$file_path])) {
        return $referenced_files[$file_path];
    }
    
    $file_name = basename($file_path);
    $is_referenced = false;
    
    foreach ($all_files as $check_file) {
        // Don't check the file against itself
        if ($check_file === $file_path) {
            continue;
        }
        
        // Read the file content
        $content = file_get_contents($check_file);
        
        // Check for various ways the file might be referenced
        if (strpos($content, $file_name) !== false ||
            strpos($content, str_replace('.php', '', $file_name)) !== false ||
            strpos($content, dirname($file_path) . '/' . $file_name) !== false) {
            $is_referenced = true;
            break;
        }
    }
    
    // Cache the result
    $referenced_files[$file_path] = $is_referenced;
    
    return $is_referenced;
}

// Function to check if a file is part of the core workflow
function is_core_workflow_file($file_path) {
    global $core_workflow_files;
    
    $file_name = basename($file_path);
    
    // Check if the file is in the core workflow list
    return in_array($file_name, $core_workflow_files);
}

// Get all PHP files
$all_php_files = get_php_files('.');

output_message("Found " . count($all_php_files) . " PHP files to analyze.");

// Analyze each PHP file
foreach ($all_php_files as $file) {
    $file_name = basename($file);
    
    // Check if the file is part of the core workflow
    if (is_core_workflow_file($file)) {
        $files_to_keep[] = $file;
        continue;
    }
    
    // Check if the file is referenced in other files
    if (is_file_referenced($file, $all_php_files)) {
        $files_to_keep[] = $file;
    } else {
        $potentially_unused_files[] = $file;
    }
}

// Further analyze potentially unused files to determine if they should be removed
foreach ($potentially_unused_files as $file) {
    $file_name = basename($file);
    
    // Skip utility scripts and system files
    if (strpos($file_name, 'test') !== false ||
        strpos($file_name, 'backup') !== false ||
        strpos($file_name, 'old') !== false ||
        strpos($file_name, 'deprecated') !== false ||
        strpos($file_name, 'vehicle') !== false ||
        strpos($file_name, 'city') !== false ||
        strpos($file_name, 'temp') !== false) {
        $files_to_remove[] = $file;
    } else {
        // Read the file to check its content
        $content = file_get_contents($file);
        
        // If the file contains references to vehicle registration or city admin, mark it for removal
        if (stripos($content, 'vehicle') !== false ||
            stripos($content, 'city_admin') !== false ||
            stripos($content, 'City_admin') !== false) {
            $files_to_remove[] = $file;
        } else {
            // Otherwise, we need to manually review it
            output_message("File needs manual review: " . $file);
        }
    }
}

// Output results
output_message("\n=== Analysis Results ===");
output_message("Total PHP files: " . count($all_php_files));
output_message("Files to keep: " . count($files_to_keep));
output_message("Potentially unused files: " . count($potentially_unused_files));
output_message("Files recommended for removal: " . count($files_to_remove));

if (!empty($files_to_remove)) {
    output_message("\n=== Files Recommended for Removal ===");
    foreach ($files_to_remove as $file) {
        output_message($file);
    }
}

// If running in browser, provide a more user-friendly output
if (!$is_cli) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Identify Unused Files</title>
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
            <h1>Identify Unused Files</h1>
            
            <div class="summary">
                <h2>Analysis Results</h2>
                <p>Total PHP files: <?php echo count($all_php_files); ?></p>
                <p>Files to keep: <?php echo count($files_to_keep); ?></p>
                <p>Potentially unused files: <?php echo count($potentially_unused_files); ?></p>
                <p>Files recommended for removal: <?php echo count($files_to_remove); ?></p>
            </div>
            
            <?php if (!empty($files_to_remove)): ?>
                <div class="file-list">
                    <h2>Files Recommended for Removal</h2>
                    <?php foreach ($files_to_remove as $file): ?>
                        <div class="file-item"><?php echo htmlspecialchars($file); ?></div>
                    <?php endforeach; ?>
                </div>
                
                <div class="actions">
                    <a href="remove_unused_files.php?confirm=1" class="btn btn-danger">Remove These Files</a>
                    <a href="index.php" class="btn">Return to Home</a>
                </div>
            <?php else: ?>
                <p>No files recommended for removal.</p>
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
