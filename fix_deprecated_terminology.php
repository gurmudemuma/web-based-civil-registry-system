<?php
/**
 * Fix Deprecated Terminology
 *
 * This script updates deprecated terminology in the system:
 * 1. Replaces "vehicle registration" with "Civil and vital event registration"
 * 2. Replaces "City_admin" with "Town_admin" throughout the codebase
 * 3. Updates the database structure to reflect these changes
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Fix Deprecated Terminology';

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

// Check for "city_admin" table
if (table_exists($db, 'city_admin')) {
    $issues[] = [
        'type' => 'error',
        'message' => 'Deprecated "city_admin" table exists'
    ];
    
    // Check if town_admin table exists
    if (!table_exists($db, 'town_admin')) {
        try {
            // Create town_admin table based on city_admin structure
            $sql = "CREATE TABLE `town_admin` LIKE `city_admin`";
            $db->query($sql);
            
            // Copy data from city_admin to town_admin
            $sql = "INSERT INTO `town_admin` SELECT * FROM `city_admin`";
            $db->query($sql);
            
            $fixes[] = [
                'type' => 'success',
                'message' => 'Created town_admin table and copied data from city_admin'
            ];
        } catch (Exception $e) {
            $fixes[] = [
                'type' => 'error',
                'message' => 'Failed to create town_admin table: ' . $e->getMessage()
            ];
        }
    } else {
        $issues[] = [
            'type' => 'warning',
            'message' => 'Both city_admin and town_admin tables exist'
        ];
    }
    
    // Rename city_admin table to backup
    try {
        $sql = "RENAME TABLE `city_admin` TO `city_admin_backup`";
        $db->query($sql);
        
        $fixes[] = [
            'type' => 'success',
            'message' => 'Renamed city_admin table to city_admin_backup'
        ];
    } catch (Exception $e) {
        $fixes[] = [
            'type' => 'error',
            'message' => 'Failed to rename city_admin table: ' . $e->getMessage()
        ];
    }
} else {
    $issues[] = [
        'type' => 'success',
        'message' => 'No deprecated "city_admin" table found'
    ];
}

// Check for "City_admin" user type in account table
try {
    $sql = "SELECT COUNT(*) as count FROM `account` WHERE `user_type` = 'City_admin'";
    $result = $db->getRecord($sql);
    
    if ($result && $result['count'] > 0) {
        $issues[] = [
            'type' => 'error',
            'message' => 'Found ' . $result['count'] . ' accounts with deprecated "City_admin" user type'
        ];
        
        // Update user_type from City_admin to town_admin
        try {
            $sql = "UPDATE `account` SET `user_type` = 'town_admin' WHERE `user_type` = 'City_admin'";
            $db->query($sql);
            
            $fixes[] = [
                'type' => 'success',
                'message' => 'Updated ' . $result['count'] . ' accounts from "City_admin" to "town_admin"'
            ];
        } catch (Exception $e) {
            $fixes[] = [
                'type' => 'error',
                'message' => 'Failed to update user types: ' . $e->getMessage()
            ];
        }
    } else {
        $issues[] = [
            'type' => 'success',
            'message' => 'No accounts with deprecated "City_admin" user type found'
        ];
    }
} catch (Exception $e) {
    $issues[] = [
        'type' => 'error',
        'message' => 'Failed to check for deprecated user types: ' . $e->getMessage()
    ];
}

// Check for "vehicle registration" in system settings
try {
    $sql = "SELECT COUNT(*) as count FROM `system_settings` WHERE `setting_value` LIKE '%vehicle registration%'";
    $result = $db->getRecord($sql);
    
    if ($result && $result['count'] > 0) {
        $issues[] = [
            'type' => 'error',
            'message' => 'Found ' . $result['count'] . ' system settings with "vehicle registration" text'
        ];
        
        // Update setting_value to replace "vehicle registration" with "Civil and vital event registration"
        try {
            $sql = "UPDATE `system_settings` SET `setting_value` = REPLACE(`setting_value`, 'vehicle registration', 'Civil and vital event registration')";
            $db->query($sql);
            
            $fixes[] = [
                'type' => 'success',
                'message' => 'Updated system settings to use "Civil and vital event registration"'
            ];
        } catch (Exception $e) {
            $fixes[] = [
                'type' => 'error',
                'message' => 'Failed to update system settings: ' . $e->getMessage()
            ];
        }
    } else {
        $issues[] = [
            'type' => 'success',
            'message' => 'No system settings with "vehicle registration" text found'
        ];
    }
} catch (Exception $e) {
    $issues[] = [
        'type' => 'error',
        'message' => 'Failed to check system settings: ' . $e->getMessage()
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
                <p><strong>Note:</strong> This script updates deprecated terminology in the system.</p>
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
