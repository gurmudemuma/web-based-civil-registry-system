<?php
/**
 * Validate Database
 *
 * This file allows administrators to validate the database structure and data.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Validate Database';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and is an admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$page_success = '';
$validation_results = [];

// Define expected database structure
$expected_tables = [
    'account' => [
        'account_id', 'username', 'password', 'fname', 'lname', 'email', 'phone', 'user_type',
        'town_id', 'kebele_id', 'created_by', 'created_date', 'updated_by', 'updated_date',
        'last_login', 'status'
    ],
    'towns' => [
        'town_id', 'town_name', 'town_code', 'created_by', 'created_date', 'updated_by',
        'updated_date', 'status'
    ],
    'kebeles' => [
        'kebele_id', 'kebele_name', 'kebele_code', 'town_id', 'created_by', 'created_date',
        'updated_by', 'updated_date', 'status'
    ],
    'persons' => [
        'person_id', 'fname', 'mname', 'lname', 'gender', 'date_of_birth', 'place_of_birth',
        'nationality', 'kebele_id', 'created_by', 'created_date', 'updated_by', 'updated_date',
        'status'
    ],
    'birth_records' => [
        'birth_id', 'registration_number', 'person_id', 'father_id', 'mother_id', 'date_of_birth',
        'place_of_birth', 'kebele_id', 'registered_by', 'registration_date', 'verified_by',
        'verified_date', 'status', 'rejection_reason'
    ],
    'death_records' => [
        'death_id', 'registration_number', 'person_id', 'date_of_death', 'place_of_death',
        'cause_of_death', 'kebele_id', 'registered_by', 'registration_date', 'verified_by',
        'verified_date', 'status', 'rejection_reason'
    ],
    'marriage_records' => [
        'marriage_id', 'registration_number', 'husband_id', 'wife_id', 'date_of_marriage',
        'place_of_marriage', 'kebele_id', 'registered_by', 'registration_date', 'verified_by',
        'verified_date', 'status', 'rejection_reason'
    ],
    'divorce_records' => [
        'divorce_id', 'registration_number', 'marriage_id', 'date_of_divorce', 'place_of_divorce',
        'reason_for_divorce', 'kebele_id', 'registered_by', 'registration_date', 'verified_by',
        'verified_date', 'status', 'rejection_reason'
    ],
    'certificates' => [
        'certificate_id', 'certificate_number', 'certificate_type', 'record_id', 'issued_date',
        'issued_by', 'status'
    ],
    'certificate_requests' => [
        'request_id', 'certificate_type', 'record_id', 'requested_by', 'request_date',
        'processed_by', 'processed_date', 'status', 'rejection_reason'
    ],
    'user_activity_log' => [
        'log_id', 'user_id', 'message', 'log_date', 'ip_address', 'user_agent', 'module', 'record_id'
    ],
    'security_log' => [
        'log_id', 'user_id', 'message', 'log_date', 'ip_address', 'user_agent', 'severity', 'details'
    ],
    'error_log' => [
        'log_id', 'message', 'log_date', 'file', 'line', 'trace', 'severity'
    ],
    'audit_log' => [
        'log_id', 'user_id', 'action', 'table_name', 'record_id', 'old_values', 'new_values',
        'log_date', 'ip_address'
    ],
    'login_attempts' => [
        'attempt_id', 'username', 'ip_address', 'user_agent', 'attempt_date', 'success'
    ],
    'password_reset_tokens' => [
        'token_id', 'user_id', 'token', 'created_date', 'expires_date', 'used'
    ],
    'contact_messages' => [
        'message_id', 'name', 'email', 'subject', 'message', 'ip_address', 'submission_date',
        'status', 'response', 'responded_by', 'response_date'
    ],
    'system_images' => [
        'image_id', 'image_type', 'image_path', 'uploaded_by', 'upload_date', 'status'
    ]
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';

        if ($action === 'validate_database') {
            // Validate database structure
            $validation_results = validateDatabaseStructure($db, $expected_tables);

            if (empty($validation_results['errors'])) {
                $page_success = 'Database validation completed successfully. No issues found.';
            } else {
                $page_error = 'Database validation completed with errors. Please check the results below.';
            }

            // Log activity
            if (function_exists('log_activity')) {
                log_activity('Database validation performed', 'system', 0);
            } else {
                error_log('Database validation performed');
            }
        } elseif ($action === 'fix_database') {
            // Fix database structure
            $fix_results = fixDatabaseStructure($db, $expected_tables);

            if ($fix_results['success']) {
                $page_success = 'Database structure fixed successfully. ' . $fix_results['message'];
            } else {
                $page_error = 'Failed to fix database structure. ' . $fix_results['message'];
            }

            // Log activity
            if (function_exists('log_activity')) {
                log_activity('Database structure fix attempted', 'system', 0);
            } else {
                error_log('Database structure fix attempted');
            }
        }
    }
}

/**
 * Validate database structure
 *
 * @param object $db Database connection object
 * @param array $expected_tables Expected tables and columns
 * @return array Validation results
 */
function validateDatabaseStructure($db, $expected_tables) {
    $results = [
        'tables' => [],
        'errors' => [],
        'warnings' => []
    ];

    // Get existing tables
    $sql = "SHOW TABLES";
    $tables_result = $db->query($sql);
    $existing_tables = [];

    if ($tables_result) {
        while ($row = $tables_result->fetch(PDO::FETCH_NUM)) {
            $existing_tables[] = $row[0];
        }
    }

    // Check for missing tables
    foreach (array_keys($expected_tables) as $table) {
        if (!in_array($table, $existing_tables)) {
            $results['errors'][] = "Missing table: $table";
            $results['tables'][$table] = [
                'exists' => false,
                'columns' => []
            ];
        } else {
            // Table exists, check columns
            $sql = "SHOW COLUMNS FROM $table";
            $columns_result = $db->query($sql);
            $existing_columns = [];

            if ($columns_result) {
                while ($row = $columns_result->fetch(PDO::FETCH_ASSOC)) {
                    $existing_columns[] = $row['Field'];
                }
            }

            $results['tables'][$table] = [
                'exists' => true,
                'columns' => $existing_columns,
                'missing_columns' => [],
                'extra_columns' => []
            ];

            // Check for missing columns
            foreach ($expected_tables[$table] as $column) {
                if (!in_array($column, $existing_columns)) {
                    $results['tables'][$table]['missing_columns'][] = $column;
                    $results['errors'][] = "Missing column: $table.$column";
                }
            }

            // Check for extra columns
            foreach ($existing_columns as $column) {
                if (!in_array($column, $expected_tables[$table])) {
                    $results['tables'][$table]['extra_columns'][] = $column;
                    $results['warnings'][] = "Extra column: $table.$column";
                }
            }
        }
    }

    // Check for extra tables
    foreach ($existing_tables as $table) {
        if (!array_key_exists($table, $expected_tables)) {
            $results['warnings'][] = "Extra table: $table";
        }
    }

    return $results;
}

/**
 * Fix database structure
 *
 * @param object $db Database connection object
 * @param array $expected_tables Expected tables and columns
 * @return array Fix results
 */
function fixDatabaseStructure($db, $expected_tables) {
    $results = [
        'success' => false,
        'message' => '',
        'fixed_tables' => [],
        'fixed_columns' => [],
        'errors' => []
    ];

    // Validate database structure first
    $validation_results = validateDatabaseStructure($db, $expected_tables);

    if (empty($validation_results['errors'])) {
        $results['success'] = true;
        $results['message'] = 'No issues found in database structure.';
        return $results;
    }

    // Fix missing tables
    foreach ($validation_results['tables'] as $table => $table_info) {
        if (!$table_info['exists']) {
            // Create table
            $create_table_sql = generateCreateTableSQL($table, $expected_tables[$table]);

            if ($create_table_sql) {
                try {
                    $db->execute($create_table_sql);
                    $results['fixed_tables'][] = $table;
                } catch (Exception $e) {
                    $results['errors'][] = "Failed to create table $table: " . $e->getMessage();
                }
            }
        } else {
            // Fix missing columns
            foreach ($table_info['missing_columns'] as $column) {
                $add_column_sql = generateAddColumnSQL($table, $column);

                if ($add_column_sql) {
                    try {
                        $db->query($add_column_sql);
                        $results['fixed_columns'][] = "$table.$column";
                    } catch (Exception $e) {
                        $results['errors'][] = "Failed to add column $table.$column: " . $e->getMessage();
                    }
                }
            }
        }
    }

    if (empty($results['errors'])) {
        $results['success'] = true;
        $results['message'] = count($results['fixed_tables']) . ' tables created and ' . count($results['fixed_columns']) . ' columns added.';
    } else {
        $results['message'] = 'Some errors occurred during the fix process. Please check the logs.';
    }

    return $results;
}

/**
 * Generate SQL to create a table
 *
 * @param string $table Table name
 * @param array $columns Expected columns
 * @return string SQL statement
 */
function generateCreateTableSQL($table, $columns) {
    // This is a simplified version. In a real application, you would need to specify column types, constraints, etc.
    $sql = "CREATE TABLE $table (";

    foreach ($columns as $index => $column) {
        if ($index > 0) {
            $sql .= ", ";
        }

        // Basic column definitions based on common naming conventions
        if ($column === $table . '_id') {
            $sql .= "$column INT AUTO_INCREMENT PRIMARY KEY";
        } elseif (strpos($column, '_id') !== false) {
            $sql .= "$column INT";
        } elseif (strpos($column, 'date') !== false) {
            $sql .= "$column DATETIME";
        } elseif (strpos($column, 'status') !== false) {
            $sql .= "$column VARCHAR(20)";
        } elseif (strpos($column, 'password') !== false) {
            $sql .= "$column VARCHAR(255)";
        } elseif (strpos($column, 'email') !== false) {
            $sql .= "$column VARCHAR(100)";
        } elseif (strpos($column, 'phone') !== false) {
            $sql .= "$column VARCHAR(20)";
        } elseif (strpos($column, 'name') !== false) {
            $sql .= "$column VARCHAR(100)";
        } elseif (strpos($column, 'message') !== false || strpos($column, 'reason') !== false) {
            $sql .= "$column TEXT";
        } else {
            $sql .= "$column VARCHAR(255)";
        }
    }

    $sql .= ")";

    return $sql;
}

/**
 * Generate SQL to add a column to a table
 *
 * @param string $table Table name
 * @param string $column Column name
 * @return string SQL statement
 */
function generateAddColumnSQL($table, $column) {
    // Basic column definitions based on common naming conventions
    if ($column === $table . '_id') {
        return "ALTER TABLE $table ADD COLUMN $column INT AUTO_INCREMENT PRIMARY KEY";
    } elseif (strpos($column, '_id') !== false) {
        return "ALTER TABLE $table ADD COLUMN $column INT";
    } elseif (strpos($column, 'date') !== false) {
        return "ALTER TABLE $table ADD COLUMN $column DATETIME";
    } elseif (strpos($column, 'status') !== false) {
        return "ALTER TABLE $table ADD COLUMN $column VARCHAR(20)";
    } elseif (strpos($column, 'password') !== false) {
        return "ALTER TABLE $table ADD COLUMN $column VARCHAR(255)";
    } elseif (strpos($column, 'email') !== false) {
        return "ALTER TABLE $table ADD COLUMN $column VARCHAR(100)";
    } elseif (strpos($column, 'phone') !== false) {
        return "ALTER TABLE $table ADD COLUMN $column VARCHAR(20)";
    } elseif (strpos($column, 'name') !== false) {
        return "ALTER TABLE $table ADD COLUMN $column VARCHAR(100)";
    } elseif (strpos($column, 'message') !== false || strpos($column, 'reason') !== false) {
        return "ALTER TABLE $table ADD COLUMN $column TEXT";
    } else {
        return "ALTER TABLE $table ADD COLUMN $column VARCHAR(255)";
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
            <input type="hidden" name="action" value="validate_database">
            <button type="submit" class="btn btn-sm btn-primary">
                <i class="fa fa-check-circle"></i> Validate Database
            </button>
        </form>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<?php if (!empty($validation_results)): ?>
    <!-- Validation Results -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="card-title mb-0">Validation Results</h5>
        </div>
        <div class="card-body">
            <?php if (empty($validation_results['errors']) && empty($validation_results['warnings'])): ?>
                <div class="alert alert-success">
                    <i class="fa fa-check-circle"></i> Database structure is valid. All tables and columns are present.
                </div>
            <?php else: ?>
                <?php if (!empty($validation_results['errors'])): ?>
                    <div class="alert alert-danger">
                        <h5><i class="fa fa-exclamation-triangle"></i> Errors</h5>
                        <ul>
                            <?php foreach ($validation_results['errors'] as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="mb-4">
                        <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                        <input type="hidden" name="action" value="fix_database">
                        <button type="submit" class="btn btn-danger">
                            <i class="fa fa-wrench"></i> Fix Database Structure
                        </button>
                    </form>
                <?php endif; ?>

                <?php if (!empty($validation_results['warnings'])): ?>
                    <div class="alert alert-warning">
                        <h5><i class="fa fa-exclamation-circle"></i> Warnings</h5>
                        <ul>
                            <?php foreach ($validation_results['warnings'] as $warning): ?>
                                <li><?php echo htmlspecialchars($warning); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <h5>Table Details</h5>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Table</th>
                            <th>Status</th>
                            <th>Columns</th>
                            <th>Missing Columns</th>
                            <th>Extra Columns</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($validation_results['tables'] as $table => $table_info): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($table); ?></td>
                                <td>
                                    <?php if ($table_info['exists']): ?>
                                        <span class="badge badge-success">Exists</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Missing</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($table_info['exists']): ?>
                                        <?php echo count($table_info['columns']); ?>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($table_info['exists']): ?>
                                        <?php if (empty($table_info['missing_columns'])): ?>
                                            <span class="badge badge-success">None</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger"><?php echo count($table_info['missing_columns']); ?></span>
                                            <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#missingColumnsModal<?php echo $table; ?>">
                                                <i class="fa fa-list"></i> View
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($table_info['exists']): ?>
                                        <?php if (empty($table_info['extra_columns'])): ?>
                                            <span class="badge badge-success">None</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning"><?php echo count($table_info['extra_columns']); ?></span>
                                            <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#extraColumnsModal<?php echo $table; ?>">
                                                <i class="fa fa-list"></i> View
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <?php if ($table_info['exists'] && !empty($table_info['missing_columns'])): ?>
                                <!-- Missing Columns Modal -->
                                <div class="modal fade" id="missingColumnsModal<?php echo $table; ?>" tabindex="-1" role="dialog" aria-labelledby="missingColumnsModalLabel<?php echo $table; ?>" aria-hidden="true">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="missingColumnsModalLabel<?php echo $table; ?>">Missing Columns in <?php echo htmlspecialchars($table); ?></h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <ul>
                                                    <?php foreach ($table_info['missing_columns'] as $column): ?>
                                                        <li><?php echo htmlspecialchars($column); ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($table_info['exists'] && !empty($table_info['extra_columns'])): ?>
                                <!-- Extra Columns Modal -->
                                <div class="modal fade" id="extraColumnsModal<?php echo $table; ?>" tabindex="-1" role="dialog" aria-labelledby="extraColumnsModalLabel<?php echo $table; ?>" aria-hidden="true">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="extraColumnsModalLabel<?php echo $table; ?>">Extra Columns in <?php echo htmlspecialchars($table); ?></h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <ul>
                                                    <?php foreach ($table_info['extra_columns'] as $column): ?>
                                                        <li><?php echo htmlspecialchars($column); ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
// Include footer template
include_template('global_footer');
?>
