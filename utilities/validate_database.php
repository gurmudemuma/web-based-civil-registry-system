<?php
/**
 * Database Validation Script
 *
 * This script validates the database structure and identifies any conflicts
 * between the expected structure for the Civil and Vital Event Registration System
 * and the actual database structure.
 */

// Include system initialization
require_once __DIR__ . '/../includes/init.php';

// Set page title
$page_title = 'Database Validation';

// Set sidebar flag
$show_sidebar = true;

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);

// Function to check if a table exists
function table_exists($db, $table) {
    try {
        $result = $db->query("SHOW TABLES LIKE '$table'");
        return $result && $result->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}

// Function to get table columns
function get_table_columns($db, $table) {
    try {
        $result = $db->query("DESCRIBE `$table`");
        $columns = [];
        if ($result) {
            while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                $columns[] = $row['Field'];
            }
        }
        return $columns;
    } catch (Exception $e) {
        return [];
    }
}

// Define expected tables for Civil and Vital Event Registration System
$expected_tables = [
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
    'notifications',
    'system_settings'
];

// Define deprecated tables from vehicle registration system
$deprecated_tables = [
    'vehicles',
    'owners',
    'violations',
    'payments'
];

// Check database connection
$db_connected = $db->isConnected();

// Initialize results arrays
$missing_tables = [];
$deprecated_tables_found = [];
$table_column_issues = [];

// Only perform checks if database is connected
if ($db_connected) {
    // Check for missing tables
    foreach ($expected_tables as $table) {
        if (!table_exists($db, $table)) {
            $missing_tables[] = $table;
        }
    }
    
    // Check for deprecated tables
    foreach ($deprecated_tables as $table) {
        if (table_exists($db, $table)) {
            $deprecated_tables_found[] = $table;
        }
    }
    
    // Define expected columns for key tables
    $expected_columns = [
        'account' => ['account_id', 'username', 'password', 'user_type', 'fname', 'lname', 'email', 'phone', 'is_active', 'created_at', 'last_login'],
        'persons' => ['person_id', 'fname', 'lname', 'gender', 'dob', 'nationality', 'address', 'phone', 'email', 'created_at', 'updated_at'],
        'birth_records' => ['birth_id', 'person_id', 'father_id', 'mother_id', 'birth_date', 'birth_place', 'registration_date', 'status', 'kebele_id', 'town_id'],
        'death_records' => ['death_id', 'person_id', 'death_date', 'death_place', 'cause_of_death', 'registration_date', 'status', 'kebele_id', 'town_id'],
        'marriage_records' => ['marriage_id', 'husband_id', 'wife_id', 'marriage_date', 'marriage_place', 'registration_date', 'status', 'kebele_id', 'town_id'],
        'divorce_records' => ['divorce_id', 'marriage_id', 'divorce_date', 'divorce_reason', 'registration_date', 'status', 'kebele_id', 'town_id']
    ];
    
    // Check columns for key tables
    foreach ($expected_columns as $table => $columns) {
        if (table_exists($db, $table)) {
            $actual_columns = get_table_columns($db, $table);
            $missing_columns = array_diff($columns, $actual_columns);
            
            if (!empty($missing_columns)) {
                $table_column_issues[$table] = $missing_columns;
            }
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <h1 class="h2 mb-4">Database Structure Validation</h1>
            
            <?php if (!$db_connected): ?>
                <div class="alert alert-danger">
                    <strong>Database Connection Error</strong>
                    <p>Cannot connect to the database. Please check your database configuration.</p>
                    <a href="../db_rebuild.php" class="btn btn-primary mt-2">Fix Database Issues</a>
                </div>
            <?php else: ?>
                
                <!-- Overall Status -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Database Status</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($missing_tables) && empty($deprecated_tables_found) && empty($table_column_issues)): ?>
                            <div class="alert alert-success mb-0">
                                <i class="fa fa-check-circle"></i> Database structure is valid for the Civil and Vital Event Registration System.
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning mb-0">
                                <i class="fa fa-exclamation-triangle"></i> Database structure has issues that need to be addressed.
                                <a href="../db_rebuild.php" class="btn btn-primary btn-sm ml-3">Rebuild Database</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Missing Tables -->
                <div class="card mb-4">
                    <div class="card-header <?php echo empty($missing_tables) ? 'bg-success' : 'bg-danger'; ?> text-white">
                        <h5 class="mb-0">Missing Tables</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($missing_tables)): ?>
                            <p class="text-success mb-0"><i class="fa fa-check-circle"></i> All required tables exist.</p>
                        <?php else: ?>
                            <p class="text-danger"><i class="fa fa-times-circle"></i> The following required tables are missing:</p>
                            <ul>
                                <?php foreach ($missing_tables as $table): ?>
                                    <li><?php echo htmlspecialchars($table); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <p>These tables are required for the Civil and Vital Event Registration System to function properly.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Deprecated Tables -->
                <div class="card mb-4">
                    <div class="card-header <?php echo empty($deprecated_tables_found) ? 'bg-success' : 'bg-warning'; ?> text-white">
                        <h5 class="mb-0">Deprecated Tables</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($deprecated_tables_found)): ?>
                            <p class="text-success mb-0"><i class="fa fa-check-circle"></i> No deprecated tables found.</p>
                        <?php else: ?>
                            <p class="text-warning"><i class="fa fa-exclamation-triangle"></i> The following deprecated tables from the vehicle registration system were found:</p>
                            <ul>
                                <?php foreach ($deprecated_tables_found as $table): ?>
                                    <li><?php echo htmlspecialchars($table); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <p>These tables are not used by the Civil and Vital Event Registration System and can be safely removed.</p>
                            <a href="remove_deprecated_tables.php" class="btn btn-warning">Remove Deprecated Tables</a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Table Column Issues -->
                <div class="card mb-4">
                    <div class="card-header <?php echo empty($table_column_issues) ? 'bg-success' : 'bg-warning'; ?> text-white">
                        <h5 class="mb-0">Table Column Issues</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($table_column_issues)): ?>
                            <p class="text-success mb-0"><i class="fa fa-check-circle"></i> All tables have the expected columns.</p>
                        <?php else: ?>
                            <p class="text-warning"><i class="fa fa-exclamation-triangle"></i> The following tables are missing expected columns:</p>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Table</th>
                                            <th>Missing Columns</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($table_column_issues as $table => $columns): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($table); ?></td>
                                                <td><?php echo htmlspecialchars(implode(', ', $columns)); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Database Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <a href="../db_rebuild.php" class="btn btn-primary btn-block">
                                    <i class="fa fa-database"></i> Rebuild Database
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <a href="../db_backup.php" class="btn btn-info btn-block">
                                    <i class="fa fa-download"></i> Backup Database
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
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
