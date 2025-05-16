<?php
/**
 * Fix Navigation and UI Issues
 *
 * This script fixes navigation and UI issues in the system:
 * 1. Updates CSS to remove bullet points from menu items
 * 2. Ensures there's no meaningless content after the system name in the UI
 * 3. Verifies image upload functionality for logos
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Fix Navigation and UI Issues';

// Check if user is logged in and is admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('enhanced_login.php?msg=unauthorized');
}

// Initialize variables
$issues = [];
$fixes = [];

// Function to check if a file exists
function file_exists_in_path($file_path) {
    return file_exists($file_path);
}

// Function to check if a directory exists
function directory_exists($dir_path) {
    return is_dir($dir_path);
}

// Check if custom-fixes.css exists
$css_file = 'css/custom-fixes.css';
if (!file_exists_in_path($css_file)) {
    $issues[] = [
        'type' => 'error',
        'message' => 'Custom CSS file for fixes does not exist'
    ];
    
    // Create custom-fixes.css
    try {
        $css_content = "/* Custom CSS fixes for Civil Vital Registration System */

/* Remove bullet points from all navigation menus */
.navbar-nav,
.navbar-nav li,
.dropdown-menu,
.dropdown-menu li,
.nav,
.nav li,
.sidebar .nav,
.sidebar .nav li,
.sidebar ul,
.sidebar ul li,
.side-nav,
.side-nav li,
.side-nav ul,
.side-nav ul li,
ul.nav,
ul.nav li,
.nav-second-level,
.nav-second-level li,
.nav-third-level,
.nav-third-level li {
    list-style: none !important;
    list-style-type: none !important;
    padding-left: 0 !important;
    margin-left: 0 !important;
}

/* Fix for nav-header items */
.nav-header {
    list-style: none !important;
    list-style-type: none !important;
    padding: 10px 15px 5px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
    color: #999;
    margin-top: 15px;
}

/* Fix for sidebar navigation */
.sidebar .nav {
    margin-bottom: 20px;
}

.sidebar .nav-item {
    width: 100%;
}

.sidebar .nav-link {
    padding: 8px 16px;
    color: #333;
    transition: all 0.3s ease;
}

.sidebar .nav-link:hover {
    background-color: #f8f9fa;
}

.sidebar .nav-link.active {
    background-color: #007bff;
    color: white;
}

/* Fix for dropdown menus */
.dropdown-menu {
    padding: 0.5rem 0;
}

.dropdown-item {
    padding: 0.5rem 1.5rem;
}

/* Fix for navbar */
.navbar-nav .nav-link {
    padding-right: 1rem;
    padding-left: 1rem;
}

/* Fix for mobile navigation */
@media (max-width: 767.98px) {
    .navbar-nav .nav-item {
        width: 100%;
    }
    
    .dropdown-menu {
        border: none;
        padding-left: 1.5rem;
    }
}

/* Fix for system name in navbar */
.navbar-brand {
    max-width: 80%;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Fix for small screens */
@media (max-width: 576px) {
    .navbar-brand {
        max-width: 60%;
    }
}
";
        
        if (!directory_exists('css')) {
            mkdir('css', 0755, true);
        }
        
        file_put_contents($css_file, $css_content);
        
        $fixes[] = [
            'type' => 'success',
            'message' => 'Created custom CSS file for fixes'
        ];
    } catch (Exception $e) {
        $fixes[] = [
            'type' => 'error',
            'message' => 'Failed to create custom CSS file: ' . $e->getMessage()
        ];
    }
} else {
    $issues[] = [
        'type' => 'success',
        'message' => 'Custom CSS file for fixes exists'
    ];
    
    // Check if the CSS file includes the necessary fixes
    $css_content = file_get_contents($css_file);
    
    if (strpos($css_content, 'list-style: none') === false) {
        $issues[] = [
            'type' => 'warning',
            'message' => 'Custom CSS file does not include fixes for bullet points'
        ];
        
        // Update the CSS file
        try {
            $css_content .= "\n\n/* Remove bullet points from all navigation menus */
.navbar-nav,
.navbar-nav li,
.dropdown-menu,
.dropdown-menu li,
.nav,
.nav li,
.sidebar .nav,
.sidebar .nav li,
.sidebar ul,
.sidebar ul li,
.side-nav,
.side-nav li,
.side-nav ul,
.side-nav ul li,
ul.nav,
ul.nav li,
.nav-second-level,
.nav-second-level li,
.nav-third-level,
.nav-third-level li {
    list-style: none !important;
    list-style-type: none !important;
    padding-left: 0 !important;
    margin-left: 0 !important;
}";
            
            file_put_contents($css_file, $css_content);
            
            $fixes[] = [
                'type' => 'success',
                'message' => 'Updated custom CSS file with bullet point fixes'
            ];
        } catch (Exception $e) {
            $fixes[] = [
                'type' => 'error',
                'message' => 'Failed to update custom CSS file: ' . $e->getMessage()
            ];
        }
    }
}

// Check if the CSS file is included in the global header
$header_file = 'templates/global_header.php';
if (file_exists_in_path($header_file)) {
    $header_content = file_get_contents($header_file);
    
    if (strpos($header_content, 'custom-fixes.css') === false) {
        $issues[] = [
            'type' => 'error',
            'message' => 'Custom CSS file is not included in the global header'
        ];
        
        // Update the global header to include the custom CSS file
        try {
            // Find the position to insert the CSS link
            $pos = strpos($header_content, '</head>');
            if ($pos !== false) {
                $insert = '    <link href="css/custom-fixes.css" rel="stylesheet">
</head>';
                $header_content = str_replace('</head>', $insert, $header_content);
                
                file_put_contents($header_file, $header_content);
                
                $fixes[] = [
                    'type' => 'success',
                    'message' => 'Updated global header to include custom CSS file'
                ];
            } else {
                $fixes[] = [
                    'type' => 'error',
                    'message' => 'Failed to find position to insert CSS link in global header'
                ];
            }
        } catch (Exception $e) {
            $fixes[] = [
                'type' => 'error',
                'message' => 'Failed to update global header: ' . $e->getMessage()
            ];
        }
    } else {
        $issues[] = [
            'type' => 'success',
            'message' => 'Custom CSS file is included in the global header'
        ];
    }
} else {
    $issues[] = [
        'type' => 'error',
        'message' => 'Global header file does not exist'
    ];
}

// Check if uploads directory exists for logos
$uploads_dir = 'uploads/logo';
if (!directory_exists($uploads_dir)) {
    $issues[] = [
        'type' => 'warning',
        'message' => 'Uploads directory for logos does not exist'
    ];
    
    // Create uploads directory
    try {
        if (!directory_exists('uploads')) {
            mkdir('uploads', 0755, true);
        }
        
        mkdir($uploads_dir, 0755, true);
        
        $fixes[] = [
            'type' => 'success',
            'message' => 'Created uploads directory for logos'
        ];
    } catch (Exception $e) {
        $fixes[] = [
            'type' => 'error',
            'message' => 'Failed to create uploads directory: ' . $e->getMessage()
        ];
    }
} else {
    $issues[] = [
        'type' => 'success',
        'message' => 'Uploads directory for logos exists'
    ];
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title
]);
?>

<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="page-header">
                <h1><?php echo $page_title; ?></h1>
            </div>
            
            <div class="alert alert-info">
                <p><strong>Note:</strong> This script fixes navigation and UI issues in the system.</p>
            </div>
            
            <h2>Issues Found</h2>
            <div class="panel panel-default">
                <div class="panel-body">
                    <?php if (empty($issues)): ?>
                        <div class="alert alert-success">
                            <p>No issues found.</p>
                        </div>
                    <?php else: ?>
                        <ul class="list-group">
                            <?php foreach ($issues as $issue): ?>
                                <li class="list-group-item list-group-item-<?php echo $issue['type']; ?>">
                                    <?php echo $issue['message']; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            
            <h2>Fixes Applied</h2>
            <div class="panel panel-default">
                <div class="panel-body">
                    <?php if (empty($fixes)): ?>
                        <div class="alert alert-info">
                            <p>No fixes were needed.</p>
                        </div>
                    <?php else: ?>
                        <ul class="list-group">
                            <?php foreach ($fixes as $fix): ?>
                                <li class="list-group-item list-group-item-<?php echo $fix['type']; ?>">
                                    <?php echo $fix['message']; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="text-center">
                <a href="system_check.php" class="btn btn-primary">Back to System Check</a>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
