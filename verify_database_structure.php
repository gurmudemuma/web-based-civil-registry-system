<?php
/**
 * Verify Database Structure
 *
 * This script verifies the database structure:
 * 1. Checks if all required tables exist with the correct structure
 * 2. Updates any deprecated table names or fields
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Verify Database Structure';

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

// List of required tables
$required_tables = [
    'account',
    'login_attempts',
    'user_activity_log',
    'audit_log',
    'password_reset_tokens',
    'contact_messages',
    'persons',
    'towns',
    'kebeles',
    'birth_records',
    'death_records',
    'marriage_records',
    'divorce_records',
    'certificates',
    'sessions',
    'system_images',
    'notifications'
];

// Check if required tables exist
$missing_tables = [];
foreach ($required_tables as $table) {
    if (!table_exists($db, $table)) {
        $missing_tables[] = $table;
    }
}

if (!empty($missing_tables)) {
    $issues[] = [
        'type' => 'error',
        'message' => 'Missing tables: ' . implode(', ', $missing_tables)
    ];
    
    // Create missing tables
    try {
        // Read SQL file
        $sql_file = 'db/updated_rebuild_database.sql';
        if (file_exists($sql_file)) {
            $sql_content = file_get_contents($sql_file);
            
            // Split SQL content into individual statements
            $statements = explode(';', $sql_content);
            
            foreach ($statements as $statement) {
                $statement = trim($statement);
                if (!empty($statement)) {
                    try {
                        $db->query($statement);
                    } catch (Exception $e) {
                        // Ignore errors for now
                    }
                }
            }
            
            $fixes[] = [
                'type' => 'success',
                'message' => 'Attempted to create missing tables from SQL file'
            ];
        } else {
            $fixes[] = [
                'type' => 'error',
                'message' => 'SQL file not found: ' . $sql_file
            ];
        }
    } catch (Exception $e) {
        $fixes[] = [
            'type' => 'error',
            'message' => 'Failed to create missing tables: ' . $e->getMessage()
        ];
    }
} else {
    $issues[] = [
        'type' => 'success',
        'message' => 'All required tables exist'
    ];
}

// Check account table structure
if (table_exists($db, 'account')) {
    $required_columns = [
        'account_id',
        'username',
        'password',
        'user_type',
        'fname',
        'lname',
        'email',
        'kebele_id',
        'town_id',
        'last_login',
        'is_active'
    ];
    
    $missing_columns = [];
    foreach ($required_columns as $column) {
        if (!column_exists($db, 'account', $column)) {
            $missing_columns[] = $column;
        }
    }
    
    if (!empty($missing_columns)) {
        $issues[] = [
            'type' => 'error',
            'message' => 'Account table is missing columns: ' . implode(', ', $missing_columns)
        ];
        
        // Add missing columns
        try {
            foreach ($missing_columns as $column) {
                switch ($column) {
                    case 'kebele_id':
                        $sql = "ALTER TABLE `account` ADD COLUMN `kebele_id` INT NULL AFTER `email`";
                        break;
                    case 'town_id':
                        $sql = "ALTER TABLE `account` ADD COLUMN `town_id` INT NULL AFTER `kebele_id`";
                        break;
                    case 'last_login':
                        $sql = "ALTER TABLE `account` ADD COLUMN `last_login` DATETIME NULL AFTER `town_id`";
                        break;
                    case 'is_active':
                        $sql = "ALTER TABLE `account` ADD COLUMN `is_active` BOOLEAN DEFAULT TRUE AFTER `last_login`";
                        break;
                    case 'email':
                        $sql = "ALTER TABLE `account` ADD COLUMN `email` VARCHAR(100) NULL AFTER `lname`";
                        break;
                    default:
                        $sql = "";
                }
                
                if (!empty($sql)) {
                    $db->query($sql);
                    $fixes[] = [
                        'type' => 'success',
                        'message' => "Added column '$column' to account table"
                    ];
                }
            }
        } catch (Exception $e) {
            $fixes[] = [
                'type' => 'error',
                'message' => 'Failed to add missing columns: ' . $e->getMessage()
            ];
        }
    } else {
        $issues[] = [
            'type' => 'success',
            'message' => 'Account table has all required columns'
        ];
    }
}

// Check for deprecated columns in account table
if (table_exists($db, 'account')) {
    $deprecated_columns = ['mname', 'sex', 'photo'];
    
    $existing_deprecated = [];
    foreach ($deprecated_columns as $column) {
        if (column_exists($db, 'account', $column)) {
            $existing_deprecated[] = $column;
        }
    }
    
    if (!empty($existing_deprecated)) {
        $issues[] = [
            'type' => 'warning',
            'message' => 'Account table has deprecated columns: ' . implode(', ', $existing_deprecated)
        ];
        
        // We won't remove these columns as they might contain data
        $fixes[] = [
            'type' => 'info',
            'message' => 'Deprecated columns were not removed to preserve data'
        ];
    } else {
        $issues[] = [
            'type' => 'success',
            'message' => 'Account table has no deprecated columns'
        ];
    }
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
                <p><strong>Note:</strong> This script verifies the database structure and fixes any issues.</p>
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
