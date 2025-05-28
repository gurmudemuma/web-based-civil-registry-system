<?php
/**
 * Database Optimization Script
 *
 * This script adds indexes to frequently queried fields to improve performance
 * and performs other database optimizations.
 */

// Include system initialization
require_once '../includes/init.php';

// Check if user is admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('../login_page.php?msg=unauthorized');
}

// Set page title
$page_title = 'Database Optimization';

// Initialize variables
$messages = [];
$errors = [];

// Function to execute SQL from file
function execute_sql_file($file_path, &$messages, &$errors) {
    global $db;
    
    if (!file_exists($file_path)) {
        $errors[] = "SQL file not found: $file_path";
        return false;
    }
    
    $sql = file_get_contents($file_path);
    $queries = explode(';', $sql);
    
    $success_count = 0;
    $error_count = 0;
    
    foreach ($queries as $query) {
        $query = trim($query);
        
        if (empty($query)) {
            continue;
        }
        
        try {
            $result = $db->query($query);
            if ($result !== false) {
                $success_count++;
            } else {
                $errors[] = "Failed to execute query: $query";
                $error_count++;
            }
        } catch (Exception $e) {
            // Skip "index already exists" warnings
            if (strpos($e->getMessage(), 'Duplicate key name') === false &&
                strpos($e->getMessage(), 'already exists') === false) {
                $errors[] = "Error executing query: " . $e->getMessage();
                $error_count++;
            }
        }
    }
    
    $messages[] = "Executed $success_count queries successfully. Failed: $error_count.";
    
    return $error_count === 0;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        // Add indexes
        if (isset($_POST['add_indexes'])) {
            $messages[] = "Adding indexes to frequently queried fields...";
            execute_sql_file(__DIR__ . '/add_indexes.sql', $messages, $errors);
        }
        
        // Optimize tables
        if (isset($_POST['optimize_tables'])) {
            $messages[] = "Optimizing database tables...";
            
            $tables = $db->getRecords("SHOW TABLES");
            foreach ($tables as $table) {
                $table_name = reset($table); // Get the first value in the array
                try {
                    $db->query("OPTIMIZE TABLE `$table_name`");
                    $messages[] = "Optimized table: $table_name";
                } catch (Exception $e) {
                    $errors[] = "Failed to optimize table $table_name: " . $e->getMessage();
                }
            }
        }
        
        // Analyze tables
        if (isset($_POST['analyze_tables'])) {
            $messages[] = "Analyzing database tables...";
            
            $tables = $db->getRecords("SHOW TABLES");
            foreach ($tables as $table) {
                $table_name = reset($table); // Get the first value in the array
                try {
                    $db->query("ANALYZE TABLE `$table_name`");
                    $messages[] = "Analyzed table: $table_name";
                } catch (Exception $e) {
                    $errors[] = "Failed to analyze table $table_name: " . $e->getMessage();
                }
            }
        }
        
        // Log the activity
        log_activity('Performed database optimization', 'database_optimization', 0);
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => true
]);
?>

<div class="container">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <h4 class="alert-heading">Errors</h4>
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($messages)): ?>
        <div class="alert alert-success">
            <h4 class="alert-heading">Results</h4>
            <ul class="mb-0">
                <?php foreach ($messages as $message): ?>
                    <li><?php echo htmlspecialchars($message); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <div class="form-container">
        <div class="form-header">
            <h2 class="form-title">Database Optimization</h2>
            <p class="form-description">Optimize database performance by adding indexes and performing maintenance tasks.</p>
        </div>
        
        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
            
            <div class="form-section">
                <h3 class="form-section-title">Available Optimizations</h3>
                
                <div class="form-group">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="add_indexes" name="add_indexes" checked>
                        <label class="form-check-label" for="add_indexes">
                            Add Indexes to Frequently Queried Fields
                        </label>
                        <small class="form-text text-muted">Adds indexes to improve query performance on commonly searched fields.</small>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="optimize_tables" name="optimize_tables" checked>
                        <label class="form-check-label" for="optimize_tables">
                            Optimize Database Tables
                        </label>
                        <small class="form-text text-muted">Defragments the database tables to improve performance.</small>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="analyze_tables" name="analyze_tables" checked>
                        <label class="form-check-label" for="analyze_tables">
                            Analyze Database Tables
                        </label>
                        <small class="form-text text-muted">Updates table statistics used by the query optimizer.</small>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-cogs"></i> Run Optimizations
                </button>
                <a href="../admin_dashboard.php" class="btn btn-secondary">
                    <i class="fa fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </form>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
