<?php
/**
 * Fix Navigation Links
 * 
 * This script fixes navigation links in the system to ensure they point to valid destinations.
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

// Define link corrections
$link_corrections = [
    // Incorrect links => Correct links
    'city_dashboard.php' => 'town_dashboard.php',
    'city_admin.php' => 'town_admin.php',
    'city_management.php' => 'town_management.php',
    'city_report.php' => 'reports.php',
    'city_settings.php' => 'system_settings.php',
    'city_users.php' => 'user_management.php',
    'city_certificate.php' => 'certificate_management.php',
    'citynavbar.php' => 'townnavbar.php',
    'vehicle_registration.php' => 'birth_registration_form.php',
    'vehicle_details.php' => 'birth_registration_form.php',
    'vehicle_list.php' => 'birth_records.php',
    'vehicle_search.php' => 'birth_records.php',
    'vehicle_report.php' => 'reports.php',
    'owner_registration.php' => 'resident_management.php',
    'owner_details.php' => 'edit_resident.php',
    'owner_list.php' => 'resident_management.php',
    'owner_search.php' => 'resident_management.php',
    'violation_registration.php' => 'death_registration_form.php',
    'violation_details.php' => 'death_registration_form.php',
    'violation_list.php' => 'death_records.php',
    'violation_search.php' => 'death_records.php',
    'payment_details.php' => 'certificate_request.php',
    'payment_list.php' => 'certificate_requests.php',
    'payment_search.php' => 'certificate_requests.php',
    'birth_cirtaficate.php' => 'certificate.php?type=birth',
    'cbirth_view_detail.php' => 'certificate.php',
    'old_index.php' => 'index.php',
    'old_login.php' => 'login_page.php'
];

// Get all PHP files
$all_php_files = get_php_files('..');

output_message("Found " . count($all_php_files) . " PHP files to analyze.");

// Process each file
$files_with_corrections = [];

foreach ($all_php_files as $file) {
    $content = file_get_contents($file);
    $original_content = $content;
    $corrections_made = false;
    
    // Check for each incorrect link
    foreach ($link_corrections as $incorrect => $correct) {
        // Fix href attributes
        $pattern_href = '/href\s*=\s*["\']([^"\']*' . preg_quote($incorrect, '/') . '[^"\']*)["\']/' ;
        preg_match_all($pattern_href, $content, $href_matches);
        
        foreach ($href_matches[0] as $index => $match) {
            $full_link = $href_matches[1][$index];
            $corrected_link = str_replace($incorrect, $correct, $full_link);
            $corrected_match = str_replace($full_link, $corrected_link, $match);
            $content = str_replace($match, $corrected_match, $content);
            $corrections_made = true;
        }
        
        // Fix redirect calls
        $pattern_redirect = '/redirect\s*\(\s*["\']([^"\']*' . preg_quote($incorrect, '/') . '[^"\']*)["\']/' ;
        preg_match_all($pattern_redirect, $content, $redirect_matches);
        
        foreach ($redirect_matches[0] as $index => $match) {
            $full_link = $redirect_matches[1][$index];
            $corrected_link = str_replace($incorrect, $correct, $full_link);
            $corrected_match = str_replace($full_link, $corrected_link, $match);
            $content = str_replace($match, $corrected_match, $content);
            $corrections_made = true;
        }
        
        // Fix header location calls
        $pattern_header = '/header\s*\(\s*["\']Location:\s*([^"\']*' . preg_quote($incorrect, '/') . '[^"\']*)["\']/' ;
        preg_match_all($pattern_header, $content, $header_matches);
        
        foreach ($header_matches[0] as $index => $match) {
            $full_link = $header_matches[1][$index];
            $corrected_link = str_replace($incorrect, $correct, $full_link);
            $corrected_match = str_replace($full_link, $corrected_link, $match);
            $content = str_replace($match, $corrected_match, $content);
            $corrections_made = true;
        }
    }
    
    // If corrections were made, add to the list
    if ($corrections_made) {
        $files_with_corrections[] = [
            'file' => $file,
            'original_content' => $original_content,
            'corrected_content' => $content
        ];
    }
}

output_message("Found " . count($files_with_corrections) . " files with navigation links to correct.");

// Update files if confirmed
if ($confirmed && !empty($files_with_corrections)) {
    foreach ($files_with_corrections as $file_info) {
        try {
            file_put_contents($file_info['file'], $file_info['corrected_content']);
            $files_updated[] = $file_info['file'];
            output_message("✓ Updated: " . $file_info['file']);
        } catch (Exception $e) {
            $errors[] = "Error updating " . $file_info['file'] . ": " . $e->getMessage();
            output_message("✗ Error updating " . $file_info['file'] . ": " . $e->getMessage());
        }
    }
}

// Output results
output_message("\n=== Results ===");
output_message("Total PHP files analyzed: " . count($all_php_files));
output_message("Files with navigation links to correct: " . count($files_with_corrections));

if ($confirmed) {
    output_message("Files updated: " . count($files_updated));
    output_message("Errors encountered: " . count($errors));
} else {
    output_message("Confirmation not provided. Add ?confirm=1 to the URL or use --confirm flag to update these files.");
}

// If running in browser, provide a more user-friendly output
if (!$is_cli) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Fix Navigation Links</title>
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
            <h1>Fix Navigation Links</h1>
            
            <div class="summary">
                <h2>Results</h2>
                <p>Total PHP files analyzed: <?php echo count($all_php_files); ?></p>
                <p>Files with navigation links to correct: <?php echo count($files_with_corrections); ?></p>
                <?php if ($confirmed): ?>
                    <p>Files updated: <?php echo count($files_updated); ?></p>
                    <p>Errors encountered: <?php echo count($errors); ?></p>
                <?php else: ?>
                    <p><strong>Confirmation not provided.</strong> Click the button below to update these files.</p>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($files_with_corrections) && !$confirmed): ?>
                <div class="file-list">
                    <h2>Files to Update</h2>
                    <?php foreach ($files_with_corrections as $file_info): ?>
                        <div class="file-item"><?php echo htmlspecialchars($file_info['file']); ?></div>
                    <?php endforeach; ?>
                </div>
                
                <div class="actions">
                    <a href="fix_navigation_links.php?confirm=1" class="btn btn-danger">Fix Navigation Links</a>
                    <a href="../index.php" class="btn">Return to Home</a>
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
                    <a href="../index.php" class="btn">Return to Home</a>
                </div>
            <?php else: ?>
                <p>No files need navigation link corrections.</p>
                <div class="actions">
                    <a href="../index.php" class="btn">Return to Home</a>
                </div>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
}
?>
