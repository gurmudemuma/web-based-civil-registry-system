<?php
/**
 * Database Structure Fix Script
 *
 * This script executes the SQL commands to fix the database structure
 * by adding missing columns and tables.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Fix Database Structure';

// Check if user is logged in and is an admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$success = false;
$error_message = '';
$success_message = '';

// Function to execute SQL script
function executeSqlScript($db, $filename) {
    if (!file_exists($filename)) {
        return [
            'success' => false,
            'message' => "SQL script file not found: $filename"
        ];
    }

    // Read SQL script
    $sql = file_get_contents($filename);
    if (!$sql) {
        return [
            'success' => false,
            'message' => "Failed to read SQL script file: $filename"
        ];
    }

    // Split SQL script into individual statements
    $statements = explode(';', $sql);
    $executed = 0;
    $errors = [];
    $warnings = [];
    $executed_statements = [];

    // Process each statement individually without transaction
    // This allows some statements to succeed even if others fail
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (empty($statement)) {
            continue;
        }

        // Skip comments and transaction commands
        if (strpos($statement, '--') === 0 ||
            strpos($statement, '#') === 0 ||
            strpos($statement, 'START TRANSACTION') === 0 ||
            strpos($statement, 'COMMIT') === 0 ||
            strpos($statement, 'ROLLBACK') === 0) {
            continue;
        }

        try {
            // Execute statement
            $result = $db->query($statement);
            if ($result !== false) {
                $executed++;
                $executed_statements[] = $statement;
            } else {
                // Try to get more specific error information
                $error_info = "Unknown error";
                if ($db->getConnection() && method_exists($db->getConnection(), 'errorInfo')) {
                    $error_info = implode(' - ', $db->getConnection()->errorInfo());
                }
                $errors[] = "Failed to execute statement: " . substr($statement, 0, 100) . "... Error: " . $error_info;
            }
        } catch (Exception $e) {
            $errors[] = "Exception executing statement: " . substr($statement, 0, 100) . "... Error: " . $e->getMessage();
        }
    }

    // Return results
    if (empty($errors)) {
        return [
            'success' => true,
            'message' => "Successfully executed $executed SQL statements.",
            'executed' => $executed,
            'executed_statements' => $executed_statements,
            'warnings' => $warnings
        ];
    } else {
        // Some statements failed, but others might have succeeded
        return [
            'success' => $executed > 0, // Consider it a partial success if at least one statement executed
            'message' => "Executed $executed statements with " . count($errors) . " errors.",
            'executed' => $executed,
            'executed_statements' => $executed_statements,
            'errors' => $errors,
            'warnings' => $warnings
        ];
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $error_message = 'Invalid form submission. Please try again.';
    } else {
        // Execute SQL script
        $result = executeSqlScript($db, 'db_fix_structure.sql');

        // Store the full result for detailed display
        $execution_result = $result;

        if ($result['success']) {
            $success = true;
            $success_message = $result['message'];

            // Log activity
            if (function_exists('log_activity')) {
                log_activity('Database structure fixed', 'system', 0);
            }
        } else {
            $error_message = $result['message'];

            // If some statements executed successfully, consider it a partial success
            if (isset($result['executed']) && $result['executed'] > 0) {
                $success = true;
                $success_message = "Partially successful. " . $result['message'];
            }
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
                    <?php if ($success): ?>
                        <div class="alert alert-<?php echo isset($execution_result['errors']) && !empty($execution_result['errors']) ? 'warning' : 'success'; ?>">
                            <h4><i class="fa fa-<?php echo isset($execution_result['errors']) && !empty($execution_result['errors']) ? 'exclamation-circle' : 'check-circle'; ?>"></i>
                                <?php echo isset($execution_result['errors']) && !empty($execution_result['errors']) ? 'Partial Success' : 'Success'; ?>!
                            </h4>
                            <p><?php echo htmlspecialchars($success_message); ?></p>

                            <?php if (isset($execution_result['executed']) && $execution_result['executed'] > 0): ?>
                                <p>Successfully executed <?php echo $execution_result['executed']; ?> SQL statements.</p>
                            <?php endif; ?>

                            <?php if (isset($execution_result['errors']) && !empty($execution_result['errors'])): ?>
                                <div class="mt-3">
                                    <h5>The following errors occurred:</h5>
                                    <ul class="text-danger">
                                        <?php foreach ($execution_result['errors'] as $error): ?>
                                            <li><?php echo htmlspecialchars($error); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <p class="mt-2">
                                        <strong>Note:</strong> Some statements failed, but others were executed successfully.
                                        You can still proceed with validating the database to see if the critical issues were fixed.
                                    </p>
                                </div>
                            <?php endif; ?>

                            <p class="mt-3">You can now <a href="validate_database.php" class="alert-link">validate the database</a> again to confirm that the issues have been resolved.</p>
                        </div>
                    <?php else: ?>
                        <?php if (!empty($error_message)): ?>
                            <div class="alert alert-danger">
                                <h4><i class="fa fa-exclamation-triangle"></i> Error</h4>
                                <p><?php echo htmlspecialchars($error_message); ?></p>

                                <?php if (isset($execution_result['errors']) && !empty($execution_result['errors'])): ?>
                                    <div class="mt-3">
                                        <h5>Detailed errors:</h5>
                                        <ul>
                                            <?php foreach ($execution_result['errors'] as $error): ?>
                                                <li><?php echo htmlspecialchars($error); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <p>This script will fix the database structure by adding missing columns and tables. Please make sure you have a backup of your database before proceeding.</p>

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
