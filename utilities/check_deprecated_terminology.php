<?php
/**
 * Check Deprecated Terminology
 * 
 * This script checks for deprecated terminology in the database and files.
 */

// Include system initialization
require_once __DIR__ . '/../includes/init.php';

// Set page title
$page_title = 'Check Deprecated Terminology';

// Set sidebar flag
$show_sidebar = true;

// Initialize variables
$issues = [];
$files_with_issues = [];

// Function to check if a table exists
function table_exists($db, $table_name) {
    try {
        $sql = "SHOW TABLES LIKE ?";
        $result = $db->getRecords($sql, [$table_name]);
        return !empty($result);
    } catch (Exception $e) {
        return false;
    }
}

// Check for "city_admin" table
if (table_exists($db, 'city_admin')) {
    $issues[] = [
        'type' => 'table',
        'name' => 'city_admin',
        'message' => 'Deprecated "city_admin" table exists and should be renamed to "town_admin"'
    ];
}

// Check for "City_admin" user type in account table
try {
    $sql = "SELECT COUNT(*) as count FROM `account` WHERE `user_type` = 'City_admin'";
    $result = $db->getRecord($sql);
    
    if ($result && $result['count'] > 0) {
        $issues[] = [
            'type' => 'user_type',
            'name' => 'City_admin',
            'count' => $result['count'],
            'message' => 'Found ' . $result['count'] . ' accounts with deprecated "City_admin" user type'
        ];
    }
} catch (Exception $e) {
    $issues[] = [
        'type' => 'error',
        'message' => 'Error checking for deprecated user types: ' . $e->getMessage()
    ];
}

// Check for "vehicle registration" in system settings
try {
    $sql = "SELECT COUNT(*) as count FROM `system_settings` WHERE `setting_value` LIKE '%vehicle registration%'";
    $result = $db->getRecord($sql);
    
    if ($result && $result['count'] > 0) {
        $issues[] = [
            'type' => 'setting',
            'count' => $result['count'],
            'message' => 'Found ' . $result['count'] . ' system settings with "vehicle registration" text'
        ];
    }
} catch (Exception $e) {
    $issues[] = [
        'type' => 'error',
        'message' => 'Error checking system settings: ' . $e->getMessage()
    ];
}

// Check for deprecated tables from vehicle registration system
$deprecated_tables = [
    'vehicles',
    'owners',
    'violations',
    'payments'
];

foreach ($deprecated_tables as $table) {
    if (table_exists($db, $table)) {
        $issues[] = [
            'type' => 'table',
            'name' => $table,
            'message' => 'Deprecated "' . $table . '" table from vehicle registration system exists'
        ];
    }
}

// Check PHP files for deprecated terminology
$php_files = glob('*.php');
$php_files = array_merge($php_files, glob('includes/*.php'), glob('templates/*.php'));

foreach ($php_files as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Check for "vehicle registration" (case insensitive)
        if (preg_match('/vehicle\s+registration/i', $content)) {
            $files_with_issues[] = [
                'file' => $file,
                'issue' => 'Contains "vehicle registration" text',
                'type' => 'vehicle_registration'
            ];
        }
        
        // Check for "City_admin" (case sensitive)
        if (strpos($content, 'City_admin') !== false) {
            $files_with_issues[] = [
                'file' => $file,
                'issue' => 'Contains "City_admin" text',
                'type' => 'city_admin'
            ];
        }
        
        // Check for "citynavbar.php" include
        if (strpos($content, 'citynavbar.php') !== false) {
            $files_with_issues[] = [
                'file' => $file,
                'issue' => 'References deprecated "citynavbar.php" file',
                'type' => 'citynavbar'
            ];
        }
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <h1 class="h2 mb-4">Check Deprecated Terminology</h1>
            
            <!-- Database Issues -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Database Terminology Issues</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($issues)): ?>
                        <div class="alert alert-success">
                            <i class="fa fa-check-circle"></i> No deprecated terminology found in the database.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fa fa-exclamation-triangle"></i> Found <?php echo count($issues); ?> issues with deprecated terminology in the database.
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Issue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($issues as $issue): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(ucfirst($issue['type'])); ?></td>
                                            <td><?php echo htmlspecialchars($issue['message']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-3">
                            <a href="fix_deprecated_terminology.php" class="btn btn-warning">
                                <i class="fa fa-wrench"></i> Fix Deprecated Terminology
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- File Issues -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">File Terminology Issues</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($files_with_issues)): ?>
                        <div class="alert alert-success">
                            <i class="fa fa-check-circle"></i> No deprecated terminology found in PHP files.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fa fa-exclamation-triangle"></i> Found <?php echo count($files_with_issues); ?> files with deprecated terminology.
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>File</th>
                                        <th>Issue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($files_with_issues as $file_issue): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($file_issue['file']); ?></td>
                                            <td><?php echo htmlspecialchars($file_issue['issue']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-3">
                            <p class="text-warning">
                                <i class="fa fa-info-circle"></i> Files with deprecated terminology need to be manually updated.
                            </p>
                        </div>
                    <?php endif; ?>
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
                            <a href="fix_deprecated_terminology.php" class="btn btn-warning btn-block">
                                <i class="fa fa-wrench"></i> Fix Deprecated Terminology
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="validate_database.php" class="btn btn-info btn-block">
                                <i class="fa fa-database"></i> Validate Database
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="../system_test.php" class="btn btn-secondary btn-block">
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
