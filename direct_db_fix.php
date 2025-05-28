<?php
/**
 * Direct Database Fix Script
 *
 * This script directly fixes the database structure by adding missing columns and tables
 * using PHP code instead of SQL scripts.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Direct Database Fix';

// Check if user is logged in and is an admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$results = [];
$success_count = 0;
$error_count = 0;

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
        $results[] = safe_execute_query($db, 
            "ALTER TABLE account ADD COLUMN IF NOT EXISTS created_by INT NULL", 
            "Add created_by to account table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE account ADD COLUMN IF NOT EXISTS created_date DATETIME NULL", 
            "Add created_date to account table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE account ADD COLUMN IF NOT EXISTS updated_by INT NULL", 
            "Add updated_by to account table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE account ADD COLUMN IF NOT EXISTS updated_date DATETIME NULL", 
            "Add updated_date to account table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE account ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'Active'", 
            "Add status to account table");

        // Fix towns table
        $results[] = safe_execute_query($db, 
            "ALTER TABLE towns ADD COLUMN IF NOT EXISTS town_code VARCHAR(20) NULL", 
            "Add town_code to towns table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE towns ADD COLUMN IF NOT EXISTS created_by INT NULL", 
            "Add created_by to towns table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE towns ADD COLUMN IF NOT EXISTS created_date DATETIME NULL", 
            "Add created_date to towns table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE towns ADD COLUMN IF NOT EXISTS updated_by INT NULL", 
            "Add updated_by to towns table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE towns ADD COLUMN IF NOT EXISTS updated_date DATETIME NULL", 
            "Add updated_date to towns table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE towns ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'Active'", 
            "Add status to towns table");

        // Fix kebeles table
        $results[] = safe_execute_query($db, 
            "ALTER TABLE kebeles ADD COLUMN IF NOT EXISTS kebele_code VARCHAR(20) NULL", 
            "Add kebele_code to kebeles table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE kebeles ADD COLUMN IF NOT EXISTS created_by INT NULL", 
            "Add created_by to kebeles table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE kebeles ADD COLUMN IF NOT EXISTS created_date DATETIME NULL", 
            "Add created_date to kebeles table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE kebeles ADD COLUMN IF NOT EXISTS updated_by INT NULL", 
            "Add updated_by to kebeles table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE kebeles ADD COLUMN IF NOT EXISTS updated_date DATETIME NULL", 
            "Add updated_date to kebeles table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE kebeles ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'Active'", 
            "Add status to kebeles table");

        // Fix persons table
        $results[] = safe_execute_query($db, 
            "ALTER TABLE persons ADD COLUMN IF NOT EXISTS fname VARCHAR(100) NULL", 
            "Add fname to persons table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE persons ADD COLUMN IF NOT EXISTS mname VARCHAR(100) NULL", 
            "Add mname to persons table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE persons ADD COLUMN IF NOT EXISTS lname VARCHAR(100) NULL", 
            "Add lname to persons table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE persons ADD COLUMN IF NOT EXISTS created_date DATETIME NULL", 
            "Add created_date to persons table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE persons ADD COLUMN IF NOT EXISTS updated_by INT NULL", 
            "Add updated_by to persons table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE persons ADD COLUMN IF NOT EXISTS updated_date DATETIME NULL", 
            "Add updated_date to persons table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE persons ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'Active'", 
            "Add status to persons table");

        // Fix birth_records table
        $results[] = safe_execute_query($db, 
            "ALTER TABLE birth_records ADD COLUMN IF NOT EXISTS person_id INT NULL", 
            "Add person_id to birth_records table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE birth_records ADD COLUMN IF NOT EXISTS verified_by INT NULL", 
            "Add verified_by to birth_records table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE birth_records ADD COLUMN IF NOT EXISTS verified_date DATETIME NULL", 
            "Add verified_date to birth_records table");

        // Fix death_records table
        $results[] = safe_execute_query($db, 
            "ALTER TABLE death_records ADD COLUMN IF NOT EXISTS verified_by INT NULL", 
            "Add verified_by to death_records table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE death_records ADD COLUMN IF NOT EXISTS verified_date DATETIME NULL", 
            "Add verified_date to death_records table");

        // Fix marriage_records table
        $results[] = safe_execute_query($db, 
            "ALTER TABLE marriage_records ADD COLUMN IF NOT EXISTS verified_by INT NULL", 
            "Add verified_by to marriage_records table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE marriage_records ADD COLUMN IF NOT EXISTS verified_date DATETIME NULL", 
            "Add verified_date to marriage_records table");

        // Fix divorce_records table
        $results[] = safe_execute_query($db, 
            "ALTER TABLE divorce_records ADD COLUMN IF NOT EXISTS verified_by INT NULL", 
            "Add verified_by to divorce_records table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE divorce_records ADD COLUMN IF NOT EXISTS verified_date DATETIME NULL", 
            "Add verified_date to divorce_records table");

        // Fix certificates table
        $results[] = safe_execute_query($db, 
            "ALTER TABLE certificates ADD COLUMN IF NOT EXISTS issued_date DATETIME NULL", 
            "Add issued_date to certificates table");

        // Create certificate_requests table if it doesn't exist
        $results[] = safe_execute_query($db, 
            "CREATE TABLE IF NOT EXISTS certificate_requests (
                request_id INT AUTO_INCREMENT PRIMARY KEY,
                certificate_type VARCHAR(20) NOT NULL,
                record_id INT NOT NULL,
                requested_by INT NOT NULL,
                request_date DATETIME NOT NULL,
                status VARCHAR(20) DEFAULT 'Pending',
                processed_by INT NULL,
                processed_date DATETIME NULL,
                notes TEXT NULL,
                created_by INT NULL,
                created_date DATETIME NULL,
                updated_by INT NULL,
                updated_date DATETIME NULL
            )", 
            "Create certificate_requests table");

        // Create or fix user_activity_log table
        $results[] = safe_execute_query($db, 
            "CREATE TABLE IF NOT EXISTS user_activity_log (
                log_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                message TEXT NOT NULL,
                log_date DATETIME NOT NULL,
                ip_address VARCHAR(45) NULL,
                user_agent TEXT NULL,
                module VARCHAR(50) NULL,
                record_id INT NULL
            )", 
            "Create user_activity_log table");

        // Create security_log table if it doesn't exist
        $results[] = safe_execute_query($db, 
            "CREATE TABLE IF NOT EXISTS security_log (
                log_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NULL,
                message TEXT NOT NULL,
                log_date DATETIME NOT NULL,
                ip_address VARCHAR(45) NULL,
                user_agent TEXT NULL,
                severity VARCHAR(20) DEFAULT 'info',
                details TEXT NULL
            )", 
            "Create security_log table");

        // Create error_log table if it doesn't exist
        $results[] = safe_execute_query($db, 
            "CREATE TABLE IF NOT EXISTS error_log (
                log_id INT AUTO_INCREMENT PRIMARY KEY,
                message TEXT NOT NULL,
                log_date DATETIME NOT NULL,
                file VARCHAR(255) NULL,
                line INT NULL,
                trace TEXT NULL,
                severity VARCHAR(20) DEFAULT 'error'
            )", 
            "Create error_log table");

        // Fix audit_log table
        $results[] = safe_execute_query($db, 
            "ALTER TABLE audit_log ADD COLUMN IF NOT EXISTS log_id INT AUTO_INCREMENT PRIMARY KEY", 
            "Add log_id to audit_log table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE audit_log ADD COLUMN IF NOT EXISTS log_date DATETIME NULL", 
            "Add log_date to audit_log table");

        // Fix login_attempts table
        $results[] = safe_execute_query($db, 
            "ALTER TABLE login_attempts ADD COLUMN IF NOT EXISTS attempt_id INT AUTO_INCREMENT PRIMARY KEY", 
            "Add attempt_id to login_attempts table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE login_attempts ADD COLUMN IF NOT EXISTS user_agent TEXT NULL", 
            "Add user_agent to login_attempts table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE login_attempts ADD COLUMN IF NOT EXISTS attempt_date DATETIME NULL", 
            "Add attempt_date to login_attempts table");

        // Fix password_reset_tokens table
        $results[] = safe_execute_query($db, 
            "ALTER TABLE password_reset_tokens ADD COLUMN IF NOT EXISTS token_id INT AUTO_INCREMENT PRIMARY KEY", 
            "Add token_id to password_reset_tokens table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE password_reset_tokens ADD COLUMN IF NOT EXISTS created_date DATETIME NULL", 
            "Add created_date to password_reset_tokens table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE password_reset_tokens ADD COLUMN IF NOT EXISTS expires_date DATETIME NULL", 
            "Add expires_date to password_reset_tokens table");

        // Fix contact_messages table
        $results[] = safe_execute_query($db, 
            "ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) NULL", 
            "Add ip_address to contact_messages table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS response TEXT NULL", 
            "Add response to contact_messages table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS responded_by INT NULL", 
            "Add responded_by to contact_messages table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS response_date DATETIME NULL", 
            "Add response_date to contact_messages table");

        // Fix system_images table
        $results[] = safe_execute_query($db, 
            "ALTER TABLE system_images ADD COLUMN IF NOT EXISTS uploaded_by INT NULL", 
            "Add uploaded_by to system_images table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE system_images ADD COLUMN IF NOT EXISTS upload_date DATETIME NULL", 
            "Add upload_date to system_images table");
            
        $results[] = safe_execute_query($db, 
            "ALTER TABLE system_images ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'Active'", 
            "Add status to system_images table");

        // Log activity
        if (function_exists('log_activity')) {
            log_activity('Database structure fixed directly', 'system', 0);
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
                        <p>This script will directly fix the database structure by adding missing columns and tables. Please make sure you have a backup of your database before proceeding.</p>
                        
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
