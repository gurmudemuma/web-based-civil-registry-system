<?php
/**
 * Check Workflow Consistency
 * 
 * This script checks for consistency throughout the system workflow, including:
 * - Navigation structure
 * - User interface elements
 * - Terminology
 * - File references
 */

// Initialize arrays
$issues = [];
$warnings = [];
$suggestions = [];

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
$all_php_files = get_php_files('.');

output_message("Found " . count($all_php_files) . " PHP files to analyze.");

// Define expected navigation structure
$expected_navigation = [
    'admin' => [
        'admin_dashboard.php',
        'user_management.php',
        'town_management.php',
        'kebele_management.php',
        'reports.php',
        'system_logs.php',
        'system_settings.php',
        'system_test.php'
    ],
    'town_admin' => [
        'town_dashboard.php',
        'kebele_management.php',
        'certificate_management.php',
        'reports.php'
    ],
    'kebele_admin' => [
        'kebele_dashboard.php',
        'birth_registration_form.php',
        'death_registration_form.php',
        'marriage_registration_form.php',
        'divorce_registration_form.php',
        'pending_verifications.php',
        'verified_registrations.php',
        'certificate_requests.php',
        'resident_management.php',
        'kebele_reports.php'
    ],
    'resident' => [
        'resident_dashboard.php',
        'birth_registration_form.php',
        'death_registration_form.php',
        'marriage_registration_form.php',
        'divorce_registration_form.php',
        'certificate_request.php',
        'profile.php',
        'change_password.php'
    ]
];

// Check each navigation file
$navigation_files = [
    'templates/global_header.php',
    'kebelenavbar.php',
    'townnavbar.php'
];

foreach ($navigation_files as $nav_file) {
    if (file_exists($nav_file)) {
        $content = file_get_contents($nav_file);
        
        // Check for each expected navigation item
        foreach ($expected_navigation as $role => $pages) {
            foreach ($pages as $page) {
                if (strpos($content, $page) === false) {
                    $issues[] = [
                        'file' => $nav_file,
                        'type' => 'navigation',
                        'message' => "Missing navigation link to '$page' for role '$role'"
                    ];
                }
            }
        }
    } else {
        $warnings[] = [
            'file' => $nav_file,
            'type' => 'missing_file',
            'message' => "Navigation file '$nav_file' does not exist"
        ];
    }
}

// Check for consistent terminology
$deprecated_terms = [
    'vehicle' => 'civil and vital event',
    'Vehicle' => 'Civil and vital event',
    'VEHICLE' => 'CIVIL AND VITAL EVENT',
    'city_admin' => 'town_admin',
    'City_admin' => 'town_admin',
    'CITY_ADMIN' => 'TOWN_ADMIN'
];

foreach ($all_php_files as $file) {
    // Skip utility scripts
    if (strpos($file, 'check_') === 0 || 
        strpos($file, 'fix_') === 0 || 
        strpos($file, 'remove_') === 0 || 
        strpos($file, 'scan_') === 0) {
        continue;
    }
    
    $content = file_get_contents($file);
    
    // Check for deprecated terms
    foreach ($deprecated_terms as $deprecated => $replacement) {
        if (strpos($content, $deprecated) !== false) {
            $issues[] = [
                'file' => $file,
                'type' => 'terminology',
                'message' => "Contains deprecated term '$deprecated' (should be '$replacement')"
            ];
        }
    }
    
    // Check for consistent header/footer inclusion
    if (strpos($file, 'index.php') === false && 
        strpos($file, 'login_page.php') === false && 
        strpos($file, 'enhanced_logout.php') === false) {
        
        if (strpos($content, 'global_header') === false) {
            $warnings[] = [
                'file' => $file,
                'type' => 'header',
                'message' => "May be missing global_header inclusion"
            ];
        }
        
        if (strpos($content, 'global_footer') === false) {
            $warnings[] = [
                'file' => $file,
                'type' => 'footer',
                'message' => "May be missing global_footer inclusion"
            ];
        }
    }
    
    // Check for consistent CSRF token usage in forms
    if (strpos($content, '<form') !== false && 
        strpos($content, 'method="post"') !== false && 
        strpos($content, 'csrf_token') === false) {
        
        $issues[] = [
            'file' => $file,
            'type' => 'security',
            'message' => "Form may be missing CSRF token"
        ];
    }
    
    // Check for consistent error handling
    if (strpos($content, 'try') !== false && 
        strpos($content, 'catch') === false) {
        
        $warnings[] = [
            'file' => $file,
            'type' => 'error_handling',
            'message' => "Contains 'try' but may be missing 'catch' block"
        ];
    }
}

// Output results
output_message("\n=== Consistency Check Results ===");
output_message("Total PHP files analyzed: " . count($all_php_files));
output_message("Issues found: " . count($issues));
output_message("Warnings found: " . count($warnings));

if (!empty($issues)) {
    output_message("\n=== Issues ===");
    foreach ($issues as $index => $issue) {
        output_message(($index + 1) . ". " . $issue['file'] . " (" . $issue['type'] . "): " . $issue['message']);
    }
}

if (!empty($warnings)) {
    output_message("\n=== Warnings ===");
    foreach ($warnings as $index => $warning) {
        output_message(($index + 1) . ". " . $warning['file'] . " (" . $warning['type'] . "): " . $warning['message']);
    }
}

// If running in browser, provide a more user-friendly output
if (!$is_cli) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Check Workflow Consistency</title>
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
            .issue-list {
                margin-top: 20px;
            }
            .issue-item {
                padding: 10px;
                margin-bottom: 5px;
                border-radius: 5px;
            }
            .issue {
                background-color: #f8d7da;
                border: 1px solid #f5c6cb;
            }
            .warning {
                background-color: #fff3cd;
                border: 1px solid #ffeeba;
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
        </style>
    </head>
    <body>
        <div class="container">
            <h1>Check Workflow Consistency</h1>
            
            <div class="summary">
                <h2>Results</h2>
                <p>Total PHP files analyzed: <?php echo count($all_php_files); ?></p>
                <p>Issues found: <?php echo count($issues); ?></p>
                <p>Warnings found: <?php echo count($warnings); ?></p>
            </div>
            
            <?php if (!empty($issues)): ?>
                <div class="issue-list">
                    <h2>Issues</h2>
                    <?php foreach ($issues as $issue): ?>
                        <div class="issue-item issue">
                            <strong><?php echo htmlspecialchars($issue['file']); ?></strong> (<?php echo htmlspecialchars($issue['type']); ?>):
                            <?php echo htmlspecialchars($issue['message']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($warnings)): ?>
                <div class="issue-list">
                    <h2>Warnings</h2>
                    <?php foreach ($warnings as $warning): ?>
                        <div class="issue-item warning">
                            <strong><?php echo htmlspecialchars($warning['file']); ?></strong> (<?php echo htmlspecialchars($warning['type']); ?>):
                            <?php echo htmlspecialchars($warning['message']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <div class="actions">
                <a href="index.php" class="btn">Return to Home</a>
            </div>
        </div>
    </body>
    </html>
    <?php
}
?>
