<?php
/**
 * Advanced Database Fix Script
 *
 * This script fixes the database structure with advanced checks and error handling.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Advanced Database Fix';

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

// Function to create a table if it doesn't exist
function create_table_if_not_exists($db, $table_name, $create_statement) {
    if (table_exists($db, $table_name)) {
        return [
            'success' => true,
            'message' => "Table $table_name already exists"
        ];
    }
    
    return safe_execute_query($db, $create_statement, "Create $table_name table");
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
        // Fix account table
        $results[] = add_column_if_not_exists($db, 'account', 'created_by', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'account', 'created_date', 'DATETIME NULL');
        $results[] = add_column_if_not_exists($db, 'account', 'updated_by', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'account', 'updated_date', 'DATETIME NULL');
        $results[] = add_column_if_not_exists($db, 'account', 'status', "VARCHAR(20) DEFAULT 'Active'");

        // Fix towns table
        $results[] = add_column_if_not_exists($db, 'towns', 'town_code', 'VARCHAR(20) NULL');
        $results[] = add_column_if_not_exists($db, 'towns', 'created_by', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'towns', 'created_date', 'DATETIME NULL');
        $results[] = add_column_if_not_exists($db, 'towns', 'updated_by', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'towns', 'updated_date', 'DATETIME NULL');
        $results[] = add_column_if_not_exists($db, 'towns', 'status', "VARCHAR(20) DEFAULT 'Active'");

        // Fix kebeles table
        $results[] = add_column_if_not_exists($db, 'kebeles', 'kebele_code', 'VARCHAR(20) NULL');
        $results[] = add_column_if_not_exists($db, 'kebeles', 'created_by', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'kebeles', 'created_date', 'DATETIME NULL');
        $results[] = add_column_if_not_exists($db, 'kebeles', 'updated_by', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'kebeles', 'updated_date', 'DATETIME NULL');
        $results[] = add_column_if_not_exists($db, 'kebeles', 'status', "VARCHAR(20) DEFAULT 'Active'");

        // Fix persons table
        $results[] = add_column_if_not_exists($db, 'persons', 'fname', 'VARCHAR(100) NULL');
        $results[] = add_column_if_not_exists($db, 'persons', 'mname', 'VARCHAR(100) NULL');
        $results[] = add_column_if_not_exists($db, 'persons', 'lname', 'VARCHAR(100) NULL');
        $results[] = add_column_if_not_exists($db, 'persons', 'created_date', 'DATETIME NULL');
        $results[] = add_column_if_not_exists($db, 'persons', 'updated_by', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'persons', 'updated_date', 'DATETIME NULL');
        $results[] = add_column_if_not_exists($db, 'persons', 'status', "VARCHAR(20) DEFAULT 'Active'");

        // Fix birth_records table
        $results[] = add_column_if_not_exists($db, 'birth_records', 'person_id', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'birth_records', 'verified_by', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'birth_records', 'verified_date', 'DATETIME NULL');

        // Fix death_records table
        $results[] = add_column_if_not_exists($db, 'death_records', 'verified_by', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'death_records', 'verified_date', 'DATETIME NULL');

        // Fix marriage_records table
        $results[] = add_column_if_not_exists($db, 'marriage_records', 'verified_by', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'marriage_records', 'verified_date', 'DATETIME NULL');

        // Fix divorce_records table
        $results[] = add_column_if_not_exists($db, 'divorce_records', 'verified_by', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'divorce_records', 'verified_date', 'DATETIME NULL');

        // Fix certificates table
        $results[] = add_column_if_not_exists($db, 'certificates', 'issued_date', 'DATETIME NULL');

        // Create certificate_requests table if it doesn't exist
        $results[] = create_table_if_not_exists($db, 'certificate_requests', 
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
                `created_by` INT NULL,
                `created_date` DATETIME NULL,
                `updated_by` INT NULL,
                `updated_date` DATETIME NULL
            )");

        // Create user_activity_log table if it doesn't exist
        $results[] = create_table_if_not_exists($db, 'user_activity_log', 
            "CREATE TABLE `user_activity_log` (
                `log_id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NOT NULL,
                `message` TEXT NOT NULL,
                `log_date` DATETIME NOT NULL,
                `ip_address` VARCHAR(45) NULL,
                `user_agent` TEXT NULL,
                `module` VARCHAR(50) NULL,
                `record_id` INT NULL
            )");

        // Create security_log table if it doesn't exist
        $results[] = create_table_if_not_exists($db, 'security_log', 
            "CREATE TABLE `security_log` (
                `log_id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NULL,
                `message` TEXT NOT NULL,
                `log_date` DATETIME NOT NULL,
                `ip_address` VARCHAR(45) NULL,
                `user_agent` TEXT NULL,
                `severity` VARCHAR(20) DEFAULT 'info',
                `details` TEXT NULL
            )");

        // Create error_log table if it doesn't exist
        $results[] = create_table_if_not_exists($db, 'error_log', 
            "CREATE TABLE `error_log` (
                `log_id` INT AUTO_INCREMENT PRIMARY KEY,
                `message` TEXT NOT NULL,
                `log_date` DATETIME NOT NULL,
                `file` VARCHAR(255) NULL,
                `line` INT NULL,
                `trace` TEXT NULL,
                `severity` VARCHAR(20) DEFAULT 'error'
            )");

        // Special handling for audit_log table
        if (table_exists($db, 'audit_log')) {
            // Check if log_id exists
            if (!column_exists($db, 'audit_log', 'log_id')) {
                // First check if there's already a primary key
                $sql = "SHOW KEYS FROM `audit_log` WHERE Key_name = 'PRIMARY'";
                $primary_key_result = $db->query($sql);
                
                if ($primary_key_result && $primary_key_result->rowCount() > 0) {
                    // Table already has a primary key, just add log_id as a regular column
                    $results[] = add_column_if_not_exists($db, 'audit_log', 'log_id', 'INT NULL');
                } else {
                    // No primary key, try to add one
                    $results[] = safe_execute_query($db, 
                        "ALTER TABLE `audit_log` ADD COLUMN `log_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY", 
                        "Add log_id as primary key to audit_log table");
                }
            }
            
            $results[] = add_column_if_not_exists($db, 'audit_log', 'log_date', 'DATETIME NULL');
        } else {
            // Create the table
            $results[] = create_table_if_not_exists($db, 'audit_log', 
                "CREATE TABLE `audit_log` (
                    `log_id` INT AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT NULL,
                    `action` VARCHAR(50) NOT NULL,
                    `table_name` VARCHAR(100) NOT NULL,
                    `record_id` INT NOT NULL,
                    `old_values` TEXT NULL,
                    `new_values` TEXT NULL,
                    `log_date` DATETIME NULL,
                    `ip_address` VARCHAR(45) NULL
                )");
        }

        // Special handling for login_attempts table
        if (table_exists($db, 'login_attempts')) {
            // Check if attempt_id exists
            if (!column_exists($db, 'login_attempts', 'attempt_id')) {
                // First check if there's already a primary key
                $sql = "SHOW KEYS FROM `login_attempts` WHERE Key_name = 'PRIMARY'";
                $primary_key_result = $db->query($sql);
                
                if ($primary_key_result && $primary_key_result->rowCount() > 0) {
                    // Table already has a primary key, just add attempt_id as a regular column
                    $results[] = add_column_if_not_exists($db, 'login_attempts', 'attempt_id', 'INT NULL');
                } else {
                    // No primary key, try to add one
                    $results[] = safe_execute_query($db, 
                        "ALTER TABLE `login_attempts` ADD COLUMN `attempt_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY", 
                        "Add attempt_id as primary key to login_attempts table");
                }
            }
            
            $results[] = add_column_if_not_exists($db, 'login_attempts', 'user_agent', 'TEXT NULL');
            $results[] = add_column_if_not_exists($db, 'login_attempts', 'attempt_date', 'DATETIME NULL');
        } else {
            // Create the table
            $results[] = create_table_if_not_exists($db, 'login_attempts', 
                "CREATE TABLE `login_attempts` (
                    `attempt_id` INT AUTO_INCREMENT PRIMARY KEY,
                    `username` VARCHAR(100) NOT NULL,
                    `ip_address` VARCHAR(45) NOT NULL,
                    `attempt_time` DATETIME NOT NULL,
                    `success` TINYINT(1) NOT NULL DEFAULT 0,
                    `user_agent` TEXT NULL,
                    `attempt_date` DATETIME NULL
                )");
        }

        // Special handling for password_reset_tokens table
        if (table_exists($db, 'password_reset_tokens')) {
            // Check if token_id exists
            if (!column_exists($db, 'password_reset_tokens', 'token_id')) {
                // First check if there's already a primary key
                $sql = "SHOW KEYS FROM `password_reset_tokens` WHERE Key_name = 'PRIMARY'";
                $primary_key_result = $db->query($sql);
                
                if ($primary_key_result && $primary_key_result->rowCount() > 0) {
                    // Table already has a primary key, just add token_id as a regular column
                    $results[] = add_column_if_not_exists($db, 'password_reset_tokens', 'token_id', 'INT NULL');
                } else {
                    // No primary key, try to add one
                    $results[] = safe_execute_query($db, 
                        "ALTER TABLE `password_reset_tokens` ADD COLUMN `token_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY", 
                        "Add token_id as primary key to password_reset_tokens table");
                }
            }
            
            $results[] = add_column_if_not_exists($db, 'password_reset_tokens', 'created_date', 'DATETIME NULL');
            $results[] = add_column_if_not_exists($db, 'password_reset_tokens', 'expires_date', 'DATETIME NULL');
        } else {
            // Create the table
            $results[] = create_table_if_not_exists($db, 'password_reset_tokens', 
                "CREATE TABLE `password_reset_tokens` (
                    `token_id` INT AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT NOT NULL,
                    `token` VARCHAR(255) NOT NULL,
                    `created_date` DATETIME NULL,
                    `expires_date` DATETIME NULL,
                    `used` TINYINT(1) NOT NULL DEFAULT 0
                )");
        }

        // Fix contact_messages table
        $results[] = add_column_if_not_exists($db, 'contact_messages', 'ip_address', 'VARCHAR(45) NULL');
        $results[] = add_column_if_not_exists($db, 'contact_messages', 'response', 'TEXT NULL');
        $results[] = add_column_if_not_exists($db, 'contact_messages', 'responded_by', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'contact_messages', 'response_date', 'DATETIME NULL');

        // Fix system_images table
        $results[] = add_column_if_not_exists($db, 'system_images', 'uploaded_by', 'INT NULL');
        $results[] = add_column_if_not_exists($db, 'system_images', 'upload_date', 'DATETIME NULL');
        $results[] = add_column_if_not_exists($db, 'system_images', 'status', "VARCHAR(20) DEFAULT 'Active'");

        // Log activity
        if (function_exists('log_activity')) {
            log_activity('Database structure fixed with advanced checks', 'system', 0);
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
                        <p>This script will fix the database structure with advanced checks and error handling. Please make sure you have a backup of your database before proceeding.</p>
                        
                        <div class="alert alert-warning">
                            <h4><i class="fa fa-exclamation-circle"></i> Warning</h4>
                            <p>This operation will modify your database structure. It is recommended to create a backup before proceeding.</p>
                        </div>
                        
                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-database"></i> Fix Database Structure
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
