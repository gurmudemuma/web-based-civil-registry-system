<?php
/**
 * Remove Deprecated Tables
 *
 * This script removes deprecated tables from the vehicle registration system
 * that are no longer needed for the Civil and Vital Event Registration System.
 */

// Include system initialization
require_once __DIR__ . '/../includes/init.php';

// Set page title
$page_title = 'Remove Deprecated Tables';

// Set sidebar flag
$show_sidebar = true;

// Check if user is admin
if (!isset($session) || !$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Define deprecated tables from vehicle registration system
$deprecated_tables = [
    'vehicles',
    'owners',
    'violations',
    'payments'
];

// Initialize results
$results = [];
$success = true;

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_removal'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = "Invalid form submission. Please try again.";
        log_security_event("Invalid CSRF token in remove_deprecated_tables.php", 'warning');
    } else {
        // Check database connection
        if (!$db->isConnected()) {
            $page_error = "Database connection error. Please try again later.";
            $success = false;
        } else {
            // Attempt to drop each deprecated table
            foreach ($deprecated_tables as $table) {
                try {
                    // Check if table exists
                    $exists = $db->query("SHOW TABLES LIKE '$table'")->rowCount() > 0;
                    
                    if ($exists) {
                        // Drop the table
                        $db->query("DROP TABLE IF EXISTS `$table`");
                        
                        // Check if table was successfully dropped
                        $still_exists = $db->query("SHOW TABLES LIKE '$table'")->rowCount() > 0;
                        
                        if (!$still_exists) {
                            $results[$table] = [
                                'status' => 'success',
                                'message' => "Table '$table' successfully removed."
                            ];
                            
                            // Log the action
                            log_security_event("Deprecated table '$table' removed by admin", 'info');
                        } else {
                            $results[$table] = [
                                'status' => 'error',
                                'message' => "Failed to remove table '$table'."
                            ];
                            $success = false;
                        }
                    } else {
                        $results[$table] = [
                            'status' => 'info',
                            'message' => "Table '$table' does not exist."
                        ];
                    }
                } catch (Exception $e) {
                    $results[$table] = [
                        'status' => 'error',
                        'message' => "Error removing table '$table': " . $e->getMessage()
                    ];
                    $success = false;
                    log_error("Error removing deprecated table '$table': " . $e->getMessage());
                }
            }
            
            // Set success message if all operations were successful
            if ($success) {
                $page_success = "All deprecated tables have been successfully removed.";
            } else {
                $page_error = "There were issues removing some deprecated tables. Please check the results below.";
            }
        }
    }
}

// Check which deprecated tables exist
$existing_tables = [];
if ($db->isConnected()) {
    foreach ($deprecated_tables as $table) {
        $exists = $db->query("SHOW TABLES LIKE '$table'")->rowCount() > 0;
        if ($exists) {
            $existing_tables[] = $table;
        }
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar,
    'page_error' => isset($page_error) ? $page_error : null,
    'page_success' => isset($page_success) ? $page_success : null
]);
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <h1 class="h2 mb-4">Remove Deprecated Tables</h1>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Deprecated Tables</h5>
                </div>
                <div class="card-body">
                    <?php if (!$db->isConnected()): ?>
                        <div class="alert alert-danger">
                            <strong>Database Connection Error</strong>
                            <p>Cannot connect to the database. Please check your database configuration.</p>
                        </div>
                    <?php elseif (empty($existing_tables)): ?>
                        <div class="alert alert-success">
                            <i class="fa fa-check-circle"></i> No deprecated tables found in the database.
                        </div>
                    <?php else: ?>
                        <p>The following deprecated tables from the vehicle registration system were found in your database:</p>
                        <ul>
                            <?php foreach ($existing_tables as $table): ?>
                                <li><?php echo htmlspecialchars($table); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <p>These tables are not used by the Civil and Vital Event Registration System and can be safely removed.</p>
                        
                        <?php if (empty($results)): ?>
                            <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                <div class="form-group">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="confirm_removal" name="confirm_removal" required>
                                        <label class="custom-control-label" for="confirm_removal">
                                            I confirm that I want to permanently remove these deprecated tables.
                                        </label>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-danger">
                                    <i class="fa fa-trash"></i> Remove Deprecated Tables
                                </button>
                                <a href="validate_database.php" class="btn btn-secondary ml-2">
                                    <i class="fa fa-arrow-left"></i> Back to Database Validation
                                </a>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!empty($results)): ?>
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Removal Results</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Table</th>
                                        <th>Status</th>
                                        <th>Message</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($results as $table => $result): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($table); ?></td>
                                            <td>
                                                <?php if ($result['status'] === 'success'): ?>
                                                    <span class="badge badge-success">Success</span>
                                                <?php elseif ($result['status'] === 'error'): ?>
                                                    <span class="badge badge-danger">Error</span>
                                                <?php else: ?>
                                                    <span class="badge badge-info">Info</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($result['message']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-3">
                            <a href="validate_database.php" class="btn btn-primary">
                                <i class="fa fa-arrow-left"></i> Back to Database Validation
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
