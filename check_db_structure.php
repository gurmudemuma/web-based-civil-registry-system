<?php
/**
 * Database Structure Check Script
 *
 * This script checks the database tables to ensure they have the correct structure.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Database Structure Check';

// Initialize variables
$tables = [];
$overall_status = 'success';

// Check if database is connected
if (!$db->isConnected()) {
    $overall_status = 'danger';
} else {
    // Get list of tables
    $sql = "SHOW TABLES";
    $result = $db->query($sql);
    
    if ($result) {
        $table_list = [];
        while ($row = $result->fetch(PDO::FETCH_NUM)) {
            $table_list[] = $row[0];
        }
        
        // Check each table
        foreach ($table_list as $table) {
            // Get table structure
            $sql = "DESCRIBE $table";
            $result = $db->query($sql);
            
            if ($result) {
                $columns = [];
                while ($row = $result->fetch()) {
                    $columns[] = $row;
                }
                
                $tables[$table] = [
                    'name' => $table,
                    'columns' => count($columns),
                    'status' => 'success',
                    'message' => 'Table structure is valid'
                ];
            } else {
                $tables[$table] = [
                    'name' => $table,
                    'columns' => 0,
                    'status' => 'danger',
                    'message' => 'Failed to get table structure'
                ];
                
                $overall_status = 'danger';
            }
        }
        
        // Check required tables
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
            'system_images'
        ];
        
        foreach ($required_tables as $table) {
            if (!in_array($table, $table_list)) {
                $tables[$table] = [
                    'name' => $table,
                    'columns' => 0,
                    'status' => 'danger',
                    'message' => 'Table does not exist'
                ];
                
                $overall_status = 'danger';
            }
        }
        
        // Check specific table structures
        
        // Check account table
        if (in_array('account', $table_list)) {
            $sql = "DESCRIBE account";
            $result = $db->query($sql);
            
            if ($result) {
                $columns = [];
                while ($row = $result->fetch()) {
                    $columns[$row['Field']] = $row;
                }
                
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
                    if (!isset($columns[$column])) {
                        $missing_columns[] = $column;
                    }
                }
                
                if (!empty($missing_columns)) {
                    $tables['account']['status'] = 'danger';
                    $tables['account']['message'] = 'Missing columns: ' . implode(', ', $missing_columns);
                    $overall_status = 'danger';
                }
            }
        }
        
        // Check certificates table
        if (in_array('certificates', $table_list)) {
            $sql = "DESCRIBE certificates";
            $result = $db->query($sql);
            
            if ($result) {
                $columns = [];
                while ($row = $result->fetch()) {
                    $columns[$row['Field']] = $row;
                }
                
                $required_columns = [
                    'certificate_id',
                    'certificate_type',
                    'record_id',
                    'certificate_number',
                    'issue_date',
                    'issued_by',
                    'issued_to',
                    'status'
                ];
                
                $missing_columns = [];
                
                foreach ($required_columns as $column) {
                    if (!isset($columns[$column])) {
                        $missing_columns[] = $column;
                    }
                }
                
                if (!empty($missing_columns)) {
                    $tables['certificates']['status'] = 'danger';
                    $tables['certificates']['message'] = 'Missing columns: ' . implode(', ', $missing_columns);
                    $overall_status = 'danger';
                }
            }
        }
        
        // Check sessions table
        if (in_array('sessions', $table_list)) {
            $sql = "DESCRIBE sessions";
            $result = $db->query($sql);
            
            if ($result) {
                $columns = [];
                while ($row = $result->fetch()) {
                    $columns[$row['Field']] = $row;
                }
                
                $required_columns = [
                    'session_id',
                    'session_data',
                    'last_activity'
                ];
                
                $missing_columns = [];
                
                foreach ($required_columns as $column) {
                    if (!isset($columns[$column])) {
                        $missing_columns[] = $column;
                    }
                }
                
                if (!empty($missing_columns)) {
                    $tables['sessions']['status'] = 'danger';
                    $tables['sessions']['message'] = 'Missing columns: ' . implode(', ', $missing_columns);
                    $overall_status = 'danger';
                }
            }
        }
    } else {
        $overall_status = 'danger';
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => true
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-<?php echo $overall_status; ?> text-white">
                <h5 class="card-title mb-0">Database Structure Check Results</h5>
            </div>
            <div class="card-body">
                <?php if (!$db->isConnected()): ?>
                    <div class="alert alert-danger">
                        <h5>Database Connection Error</h5>
                        <p>Failed to connect to database: <?php echo htmlspecialchars($db->getError()); ?></p>
                        <a href="rebuild_all_db.php" class="btn btn-primary">Rebuild Database</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Table</th>
                                    <th>Columns</th>
                                    <th>Status</th>
                                    <th>Message</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tables as $table): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($table['name']); ?></td>
                                        <td><?php echo htmlspecialchars($table['columns']); ?></td>
                                        <td>
                                            <?php if ($table['status'] === 'success'): ?>
                                                <span class="badge badge-success">Valid</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Invalid</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($table['message']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if ($overall_status === 'danger'): ?>
                        <div class="alert alert-danger mt-3">
                            <h5>Database Structure Issues Detected</h5>
                            <p>The database structure has one or more issues that need to be fixed. Please review the table results above.</p>
                            <a href="rebuild_all_db.php" class="btn btn-primary">Rebuild Database</a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success mt-3">
                            <h5>Database Structure is Valid</h5>
                            <p>All tables have the correct structure.</p>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
