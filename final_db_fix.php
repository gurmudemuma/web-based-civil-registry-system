<?php
/**
 * Final Database Fix Script
 *
 * This script fixes the remaining database issues.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Final Database Fix';

// Check if user is logged in and is an admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$results = [];
$success_count = 0;
$error_count = 0;

// Function to check if a table exists
function table_exists($db, $table_name) {
    $sql = "SHOW TABLES LIKE '$table_name'";
    $result = $db->query($sql);
    return $result && $result->rowCount() > 0;
}

// Function to check if a column exists in a table
function column_exists($db, $table_name, $column_name) {
    $sql = "SHOW COLUMNS FROM `$table_name` LIKE '$column_name'";
    $result = $db->query($sql);
    return $result && $result->rowCount() > 0;
}

// Function to safely execute a database query with error handling
function safe_execute_query($db, $query, $description) {
    global $success_count, $error_count;
    
    try {
        $result = $db->query($query);
        if ($result !== false) {
            $success_count++;
            return [
                'success' => true,
                'message' => "Successfully executed: $description"
            ];
        } else {
            $error_count++;
            $error_info = "Unknown error";
            if ($db->getConnection() && method_exists($db->getConnection(), 'errorInfo')) {
                $error_info = implode(' - ', $db->getConnection()->errorInfo());
            }
            return [
                'success' => false,
                'message' => "Failed to execute: $description. Error: $error_info"
            ];
        }
    } catch (Exception $e) {
        $error_count++;
        return [
            'success' => false,
            'message' => "Exception executing: $description. Error: " . $e->getMessage()
        ];
    }
}

// Function to add a column to a table if it doesn't exist
function add_column_if_not_exists($db, $table_name, $column_name, $column_definition) {
    if (!table_exists($db, $table_name)) {
        return [
            'success' => false,
            'message' => "Cannot add column $column_name: Table $table_name does not exist"
        ];
    }
    
    if (column_exists($db, $table_name, $column_name)) {
        return [
            'success' => true,
            'message' => "Column $column_name already exists in table $table_name"
        ];
    }
    
    return safe_execute_query($db, 
        "ALTER TABLE `$table_name` ADD COLUMN `$column_name` $column_definition", 
        "Add $column_name to $table_name table");
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $results[] = [
            'success' => false,
            'message' => 'Invalid form submission. Please try again.'
        ];
        $error_count++;
    } else {
        // Fix certificate_requests table
        if (table_exists($db, 'certificate_requests')) {
            $results[] = add_column_if_not_exists($db, 'certificate_requests', 'rejection_reason', 'TEXT NULL');
        } else {
            // Create the table with all required columns
            $results[] = safe_execute_query($db, 
                "CREATE TABLE `certificate_requests` (
                    `request_id` INT AUTO_INCREMENT PRIMARY KEY,
                    `certificate_type` VARCHAR(20) NOT NULL,
                    `record_id` INT NOT NULL,
                    `requested_by` INT NOT NULL,
                    `request_date` DATETIME NOT NULL,
                    `status` VARCHAR(20) DEFAULT 'Pending',
                    `processed_by` INT NULL,
                    `processed_date` DATETIME NULL,
                    `notes` TEXT NULL,
                    `rejection_reason` TEXT NULL,
                    `created_by` INT NULL,
                    `created_date` DATETIME NULL,
                    `updated_by` INT NULL,
                    `updated_date` DATETIME NULL
                )", 
                "Create certificate_requests table with all columns");
        }

        // Fix user_activity_log table
        if (table_exists($db, 'user_activity_log')) {
            // Check if we need to recreate the table
            $missing_columns = [];
            
            if (!column_exists($db, 'user_activity_log', 'log_id')) {
                $missing_columns[] = 'log_id';
            }
            
            if (!column_exists($db, 'user_activity_log', 'message')) {
                $missing_columns[] = 'message';
            }
            
            if (!column_exists($db, 'user_activity_log', 'log_date')) {
                $missing_columns[] = 'log_date';
            }
            
            if (!column_exists($db, 'user_activity_log', 'module')) {
                $missing_columns[] = 'module';
            }
            
            if (!column_exists($db, 'user_activity_log', 'record_id')) {
                $missing_columns[] = 'record_id';
            }
            
            if (count($missing_columns) > 0) {
                // Too many missing columns, let's drop and recreate the table
                $results[] = safe_execute_query($db, 
                    "DROP TABLE IF EXISTS `user_activity_log`", 
                    "Drop user_activity_log table to recreate it");
                
                $results[] = safe_execute_query($db, 
                    "CREATE TABLE `user_activity_log` (
                        `log_id` INT AUTO_INCREMENT PRIMARY KEY,
                        `user_id` INT NOT NULL,
                        `message` TEXT NOT NULL,
                        `log_date` DATETIME NOT NULL,
                        `ip_address` VARCHAR(45) NULL,
                        `user_agent` TEXT NULL,
                        `module` VARCHAR(50) NULL,
                        `record_id` INT NULL
                    )", 
                    "Recreate user_activity_log table with all columns");
            } else {
                // Add any missing columns individually
                foreach ($missing_columns as $column) {
                    if ($column === 'log_id') {
                        $results[] = add_column_if_not_exists($db, 'user_activity_log', 'log_id', 'INT AUTO_INCREMENT PRIMARY KEY');
                    } elseif ($column === 'message') {
                        $results[] = add_column_if_not_exists($db, 'user_activity_log', 'message', 'TEXT NOT NULL');
                    } elseif ($column === 'log_date') {
                        $results[] = add_column_if_not_exists($db, 'user_activity_log', 'log_date', 'DATETIME NOT NULL');
                    } elseif ($column === 'module') {
                        $results[] = add_column_if_not_exists($db, 'user_activity_log', 'module', 'VARCHAR(50) NULL');
                    } elseif ($column === 'record_id') {
                        $results[] = add_column_if_not_exists($db, 'user_activity_log', 'record_id', 'INT NULL');
                    }
                }
            }
        } else {
            // Create the table
            $results[] = safe_execute_query($db, 
                "CREATE TABLE `user_activity_log` (
                    `log_id` INT AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT NOT NULL,
                    `message` TEXT NOT NULL,
                    `log_date` DATETIME NOT NULL,
                    `ip_address` VARCHAR(45) NULL,
                    `user_agent` TEXT NULL,
                    `module` VARCHAR(50) NULL,
                    `record_id` INT NULL
                )", 
                "Create user_activity_log table");
        }

        // Log activity
        if (function_exists('log_activity')) {
            log_activity('Final database structure fixes applied', 'system', 0);
        }
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title
]);
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0"><?php echo htmlspecialchars($page_title); ?></h5>
                </div>
                <div class="card-body">
                    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                        <div class="alert alert-<?php echo $error_count > 0 ? ($success_count > 0 ? 'warning' : 'danger') : 'success'; ?>">
                            <h4>
                                <i class="fa fa-<?php echo $error_count > 0 ? ($success_count > 0 ? 'exclamation-circle' : 'exclamation-triangle') : 'check-circle'; ?>"></i>
                                <?php echo $error_count > 0 ? ($success_count > 0 ? 'Partial Success' : 'Failed') : 'Success'; ?>
                            </h4>
                            <p>
                                Executed <?php echo count($results); ?> operations: 
                                <?php echo $success_count; ?> succeeded, 
                                <?php echo $error_count; ?> failed.
                            </p>
                        </div>

                        <div class="mt-3">
                            <h5>Execution Results:</h5>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Operation</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($results as $result): ?>
                                            <tr class="<?php echo $result['success'] ? 'table-success' : 'table-danger'; ?>">
                                                <td><?php echo htmlspecialchars($result['message']); ?></td>
                                                <td>
                                                    <?php if ($result['success']): ?>
                                                        <span class="badge badge-success">Success</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">Failed</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="mt-3">
                            <a href="validate_database.php" class="btn btn-primary">
                                <i class="fa fa-check-circle"></i> Validate Database
                            </a>
                            <button type="button" class="btn btn-secondary" onclick="window.location.reload()">
                                <i class="fa fa-redo"></i> Run Again
                            </button>
                        </div>
                    <?php else: ?>
                        <p>This script will fix the remaining database structure issues. Please make sure you have a backup of your database before proceeding.</p>
                        
                        <div class="alert alert-warning">
                            <h4><i class="fa fa-exclamation-circle"></i> Warning</h4>
                            <p>This operation will modify your database structure. It is recommended to create a backup before proceeding.</p>
                        </div>
                        
                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-database"></i> Fix Remaining Issues
                            </button>
                            <a href="validate_database.php" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back to Validation
                            </a>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
