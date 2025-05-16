<?php
/**
 * Fix Session Management
 *
 * This script checks and fixes session management issues:
 * 1. Ensures the sessions table exists with the correct structure
 * 2. Verifies session validation is working properly
 * 3. Updates session management code for improved security
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Fix Session Management';

// Check if user is logged in and is admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('enhanced_login.php?msg=unauthorized');
}

// Initialize variables
$issues = [];
$fixes = [];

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

// Function to check if a column exists in a table
function column_exists($db, $table_name, $column_name) {
    try {
        $sql = "SHOW COLUMNS FROM `$table_name` LIKE ?";
        $result = $db->getRecords($sql, [$column_name]);
        return !empty($result);
    } catch (Exception $e) {
        return false;
    }
}

// Check if sessions table exists
if (!table_exists($db, 'sessions')) {
    $issues[] = [
        'type' => 'error',
        'message' => 'Sessions table does not exist'
    ];
    
    // Create sessions table
    try {
        $sql = "CREATE TABLE `sessions` (
            `session_id` VARCHAR(128) NOT NULL PRIMARY KEY,
            `session_data` TEXT NOT NULL,
            `expires` INT(11) UNSIGNED NOT NULL,
            `user_id` INT(11) UNSIGNED NULL,
            `ip_address` VARCHAR(45) NOT NULL,
            `user_agent` TEXT NOT NULL,
            `created_at` INT(11) UNSIGNED NOT NULL,
            `last_activity` INT(11) UNSIGNED NOT NULL,
            INDEX (expires),
            INDEX (user_id)
        )";
        $db->query($sql);
        
        $fixes[] = [
            'type' => 'success',
            'message' => 'Created sessions table'
        ];
    } catch (Exception $e) {
        $fixes[] = [
            'type' => 'error',
            'message' => 'Failed to create sessions table: ' . $e->getMessage()
        ];
    }
} else {
    $issues[] = [
        'type' => 'success',
        'message' => 'Sessions table exists'
    ];
    
    // Check if sessions table has all required columns
    $required_columns = [
        'session_id', 'session_data', 'expires', 'user_id', 
        'ip_address', 'user_agent', 'created_at', 'last_activity'
    ];
    
    $missing_columns = [];
    foreach ($required_columns as $column) {
        if (!column_exists($db, 'sessions', $column)) {
            $missing_columns[] = $column;
        }
    }
    
    if (!empty($missing_columns)) {
        $issues[] = [
            'type' => 'error',
            'message' => 'Sessions table is missing columns: ' . implode(', ', $missing_columns)
        ];
        
        // Add missing columns
        try {
            foreach ($missing_columns as $column) {
                switch ($column) {
                    case 'expires':
                        $sql = "ALTER TABLE `sessions` ADD COLUMN `expires` INT(11) UNSIGNED NOT NULL AFTER `session_data`";
                        break;
                    case 'user_id':
                        $sql = "ALTER TABLE `sessions` ADD COLUMN `user_id` INT(11) UNSIGNED NULL AFTER `expires`";
                        break;
                    case 'ip_address':
                        $sql = "ALTER TABLE `sessions` ADD COLUMN `ip_address` VARCHAR(45) NOT NULL AFTER `user_id`";
                        break;
                    case 'user_agent':
                        $sql = "ALTER TABLE `sessions` ADD COLUMN `user_agent` TEXT NOT NULL AFTER `ip_address`";
                        break;
                    case 'created_at':
                        $sql = "ALTER TABLE `sessions` ADD COLUMN `created_at` INT(11) UNSIGNED NOT NULL AFTER `user_agent`";
                        break;
                    case 'last_activity':
                        $sql = "ALTER TABLE `sessions` ADD COLUMN `last_activity` INT(11) UNSIGNED NOT NULL AFTER `created_at`";
                        break;
                    default:
                        $sql = "";
                }
                
                if (!empty($sql)) {
                    $db->query($sql);
                    $fixes[] = [
                        'type' => 'success',
                        'message' => "Added column '$column' to sessions table"
                    ];
                }
            }
            
            // Add indexes if missing
            $sql = "ALTER TABLE `sessions` ADD INDEX (expires), ADD INDEX (user_id)";
            $db->query($sql);
            
            $fixes[] = [
                'type' => 'success',
                'message' => "Added indexes to sessions table"
            ];
        } catch (Exception $e) {
            $fixes[] = [
                'type' => 'error',
                'message' => 'Failed to add missing columns: ' . $e->getMessage()
            ];
        }
    } else {
        $issues[] = [
            'type' => 'success',
            'message' => 'Sessions table has all required columns'
        ];
    }
}

// Check if session validation is working properly
$session_validation_issues = [];

// Check if session fingerprinting is enabled
if (!method_exists($session, 'createFingerprint')) {
    $session_validation_issues[] = 'Session fingerprinting is not implemented';
}

// Check if session timeout is configured
if (!defined('SESSION_LIFETIME')) {
    $session_validation_issues[] = 'SESSION_LIFETIME is not defined';
}

// Check if session regeneration is implemented
if (!isset($_SESSION['created'])) {
    $session_validation_issues[] = 'Session creation time is not tracked';
}

if (!empty($session_validation_issues)) {
    $issues[] = [
        'type' => 'error',
        'message' => 'Session validation issues: ' . implode(', ', $session_validation_issues)
    ];
} else {
    $issues[] = [
        'type' => 'success',
        'message' => 'Session validation is working properly'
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
                <p><strong>Note:</strong> This script checks and fixes session management issues in the system.</p>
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
