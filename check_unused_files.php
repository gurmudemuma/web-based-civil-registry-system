<?php
/**
 * Check Unused Files
 * 
 * This script checks for unused files in the system.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Check Unused Files';

// Set sidebar flag
$show_sidebar = true;

// Initialize variables
$potentially_unused_files = [];
$referenced_files = [];

// Function to check if a file is referenced in other PHP files
function is_file_referenced($file_path, $all_files) {
    global $referenced_files;
    
    // Skip checking certain system files
    $skip_files = ['index.php', 'login_page.php', 'enhanced_logout.php'];
    if (in_array(basename($file_path), $skip_files)) {
        return true;
    }
    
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
            strpos($content, str_replace('.php', '', $file_name)) !== false) {
            $is_referenced = true;
            break;
        }
    }
    
    // Cache the result
    $referenced_files[$file_path] = $is_referenced;
    
    return $is_referenced;
}

// Get all PHP files in the root directory
$root_php_files = glob('*.php');

// Get all PHP files in subdirectories
$include_php_files = glob('includes/*.php');
$template_php_files = glob('templates/*.php');
$db_php_files = glob('db/*.php');

// Combine all PHP files
$all_php_files = array_merge($root_php_files, $include_php_files, $template_php_files, $db_php_files);

// Check each PHP file
foreach ($root_php_files as $file) {
    // Skip this script and certain system files
    if ($file === basename(__FILE__) || 
        in_array($file, ['index.php', 'login_page.php', 'enhanced_logout.php', 'validate_database.php'])) {
        continue;
    }
    
    // Check if the file is referenced in other files
    if (!is_file_referenced($file, $all_php_files)) {
        $potentially_unused_files[] = [
            'file' => $file,
            'type' => 'php',
            'location' => 'root'
        ];
    }
}

// Define known deprecated files
$known_deprecated_files = [
    'citynavbar.php',
    'city_admin.php',
    'city_dashboard.php',
    'city_management.php',
    'city_report.php',
    'city_settings.php',
    'city_users.php',
    'city_certificate.php'
];

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <h1 class="h2 mb-4">Check Unused Files</h1>
            
            <!-- Potentially Unused Files -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Potentially Unused Files</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($potentially_unused_files)): ?>
                        <div class="alert alert-success">
                            <i class="fa fa-check-circle"></i> No potentially unused files found.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fa fa-exclamation-triangle"></i> Found <?php echo count($potentially_unused_files); ?> potentially unused files.
                            <p class="mb-0 mt-2">
                                <small class="text-muted">Note: These files might still be used through dynamic includes or AJAX calls. Review carefully before removing.</small>
                            </p>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>File</th>
                                        <th>Type</th>
                                        <th>Location</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($potentially_unused_files as $file): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($file['file']); ?></td>
                                            <td><?php echo htmlspecialchars($file['type']); ?></td>
                                            <td><?php echo htmlspecialchars($file['location']); ?></td>
                                            <td>
                                                <?php if (in_array($file['file'], $known_deprecated_files)): ?>
                                                    <span class="badge badge-danger">Deprecated</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Potentially Unused</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-3">
                            <a href="cleanup_files.php" class="btn btn-warning">
                                <i class="fa fa-trash"></i> Clean Up Unused Files
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Known Deprecated Files -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Known Deprecated Files</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> The following files are known to be deprecated and can be safely removed.
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>File</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($known_deprecated_files as $file): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($file); ?></td>
                                        <td>
                                            <?php if (file_exists($file)): ?>
                                                <span class="badge badge-danger">Exists - Should Be Removed</span>
                                            <?php else: ?>
                                                <span class="badge badge-success">Already Removed</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <a href="cleanup_files.php" class="btn btn-warning btn-block">
                                <i class="fa fa-trash"></i> Clean Up Unused Files
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="check_deprecated_terminology.php" class="btn btn-info btn-block">
                                <i class="fa fa-search"></i> Check Deprecated Terminology
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="system_test.php" class="btn btn-secondary btn-block">
                                <i class="fa fa-check-square"></i> Run System Test
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
