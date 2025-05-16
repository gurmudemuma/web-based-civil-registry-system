<?php
/**
 * Database Rebuild Script
 *
 * This file provides a way to rebuild the database structure.
 * It should be used with caution as it will drop and recreate all tables.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Database Rebuild';

// Initialize variables
$errors = [];
$success = '';
$log = [];

// Check if user is logged in and is admin
$is_admin = false;
if (isset($session) && $session->isLoggedIn() && $session->isAdmin()) {
    $is_admin = true;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        // Check if user confirmed the action
        if (!isset($_POST['confirm']) || $_POST['confirm'] !== 'YES') {
            $errors[] = 'You must type YES to confirm the database rebuild.';
        } else {
            try {
                // Start rebuilding the database
                $log[] = 'Starting database rebuild...';

                // Get SQL files
                $sql_files = [
                    'db/updated_rebuild_database.sql',
                    'db/image_tables.sql',
                    'db/sessions_table.sql'
                ];

                // Execute each SQL file
                foreach ($sql_files as $file) {
                    if (file_exists($file)) {
                        $log[] = "Executing SQL file: $file";

                        // Read SQL file
                        $sql = file_get_contents($file);

                        // Split SQL file into individual statements
                        $statements = explode(';', $sql);

                        // Execute each statement
                        foreach ($statements as $statement) {
                            $statement = trim($statement);
                            if (!empty($statement)) {
                                $db->query($statement);
                                $log[] = "Executed: " . substr($statement, 0, 50) . '...';
                            }
                        }

                        $log[] = "Completed executing SQL file: $file";
                    } else {
                        $log[] = "SQL file not found: $file";
                        $errors[] = "SQL file not found: $file";
                    }
                }

                // Hash passwords for all users
                $log[] = "Hashing passwords for all users...";
                $users = $db->getRecords("SELECT account_id, username, password FROM account");
                foreach ($users as $user) {
                    if (strlen($user['password']) < 40) { // Not already hashed
                        $hashed_password = $security->hashPassword($user['password']);
                        $db->update('account', ['password' => $hashed_password], 'account_id = ?', [$user['account_id']]);
                        $log[] = "Hashed password for user: " . $user['username'];
                    }
                }

                // Create necessary directories if they don't exist
                $directories = [
                    'uploads',
                    'uploads/logo',
                    'uploads/banner',
                    'uploads/certificate_background',
                    'uploads/user_avatar',
                    'uploads/other',
                    'logs'
                ];

                foreach ($directories as $dir) {
                    if (!is_dir($dir)) {
                        if (mkdir($dir, 0755, true)) {
                            $log[] = "Created directory: $dir";
                        } else {
                            $log[] = "Failed to create directory: $dir";
                            $errors[] = "Failed to create directory: $dir";
                        }
                    } else {
                        $log[] = "Directory already exists: $dir";
                    }
                }

                // Set success message if no errors
                if (empty($errors)) {
                    $success = 'Database rebuild completed successfully.';
                    $log[] = 'Database rebuild completed successfully.';

                    // Log the activity
                    if ($is_admin) {
                        $security->logUserActivity($session->getUserId(), 'database_rebuild', 'Database rebuild completed successfully');
                    }
                }

            } catch (Exception $e) {
                $errors[] = 'Error: ' . $e->getMessage();
                $log[] = 'Error: ' . $e->getMessage();
            }
        }
    }
}

// Include header template if available
if (file_exists('templates/global_header.php')) {
    include_template('global_header', [
        'page_title' => $page_title
    ]);
} else {
    // Simple header if template is not available
    echo '<!DOCTYPE html>
    <html>
    <head>
        <title>' . htmlspecialchars($page_title) . '</title>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    </head>
    <body>
    <div class="container mt-4">';
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Database Rebuild</h1>
</div>

<div class="alert alert-danger">
    <h4 class="alert-heading"><i class="fa fa-exclamation-triangle"></i> Warning!</h4>
    <p>This action will rebuild the database structure. It will:</p>
    <ul>
        <li>Drop all existing tables</li>
        <li>Create new tables with the latest structure</li>
        <li>Insert initial data</li>
    </ul>
    <p class="mb-0"><strong>This action cannot be undone. Make sure you have a backup of your data before proceeding.</strong></p>
</div>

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

<?php if (!empty($success)): ?>
    <div class="alert alert-success">
        <h4 class="alert-heading">Success</h4>
        <p><?php echo htmlspecialchars($success); ?></p>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Database Rebuild Form</h5>
    </div>
    <div class="card-body">
        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">

            <div class="form-group mb-3">
                <label for="confirm">Type "YES" to confirm</label>
                <input type="text" class="form-control" id="confirm" name="confirm" required>
                <small class="form-text text-muted">Type "YES" (all caps) to confirm that you want to rebuild the database.</small>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-danger">
                    <i class="fa fa-database"></i> Rebuild Database
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fa fa-arrow-left"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($log)): ?>
    <div class="card mt-4">
        <div class="card-header bg-primary text-white">
            <h5 class="card-title mb-0">Rebuild Log</h5>
        </div>
        <div class="card-body">
            <pre class="bg-light p-3" style="max-height: 400px; overflow-y: auto;"><?php foreach ($log as $entry) echo htmlspecialchars($entry) . "\n"; ?></pre>
        </div>
    </div>
<?php endif; ?>

<?php
// Include footer template if available
if (file_exists('templates/global_footer.php')) {
    include_template('global_footer');
} else {
    // Simple footer if template is not available
    echo '</div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>';
}
?>
