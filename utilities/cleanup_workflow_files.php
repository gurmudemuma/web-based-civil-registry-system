<?php
/**
 * Cleanup Workflow Files
 * 
 * This script removes files that are not part of the current Civil and Vital Event Registration System workflow.
 * It focuses on files that have been manually reviewed and determined to be unnecessary.
 */

// Check if confirmation is provided
$confirmed = isset($_GET['confirm']) && $_GET['confirm'] == 1;

// Also check for command line confirmation
if (isset($argc) && $argc > 1 && in_array('--confirm', $argv)) {
    $confirmed = true;
}

// Initialize arrays
$files_removed = [];
$errors = [];

// Check if running in command line
$is_cli = (php_sapi_name() === 'cli');

// Function to output message based on environment
function output_message($message) {
    global $is_cli;
    if ($is_cli) {
        echo $message . PHP_EOL;
    } else {
        echo htmlspecialchars($message) . '<br>';
    }
}

// Files to remove (manually reviewed and determined to be unnecessary)
$files_to_remove = [
    // Deprecated certificate files
    'birth_cirtaficate.php',
    'cbirth_view_detail.php',
    
    // Deprecated check files that are now replaced by more comprehensive scripts
    'check_accounts.php',
    'check_db_structure.php',
    'check_duplicate_files.php',
    'check_minimal_files.php',
    'check_security.php',
    'check_sessions_table.php',
    'check_unused_files.php',
    
    // Deprecated database scripts
    'complete_db_rebuild.php',
    'create_default_users.php',
    'fix_account_table.php',
    
    // Deprecated session management files
    'enhanced_session_check.php',
    'extend_session.php',
    'fix_session_management.php',
    
    // Deprecated utility files
    'get_notifications_count.php',
    'homedetail.php',
    'population_distribution.php',
    'process_contact.php',
    'remove_empty_files.php',
    'update_login_references.php',
    'verify_database_structure.php',
    
    // Debug and test files
    'debug_template.php',
    'remove_old_login_pages.php',
    'test_certificate.php'
];

// Process removal if confirmed
if ($confirmed) {
    foreach ($files_to_remove as $file) {
        if (file_exists($file)) {
            try {
                if (unlink($file)) {
                    $files_removed[] = $file;
                    output_message("✓ Removed: $file");
                } else {
                    $errors[] = "Failed to remove: $file";
                    output_message("✗ Failed to remove: $file");
                }
            } catch (Exception $e) {
                $errors[] = "Error removing $file: " . $e->getMessage();
                output_message("✗ Error removing $file: " . $e->getMessage());
            }
        } else {
            output_message("! File does not exist: $file");
        }
    }
}

// Output results
output_message("\n=== Results ===");
output_message("Files identified for removal: " . count($files_to_remove));
if ($confirmed) {
    output_message("Files successfully removed: " . count($files_removed));
    output_message("Errors encountered: " . count($errors));
} else {
    output_message("Removal not confirmed. Add ?confirm=1 to the URL or use --confirm flag to remove these files.");
}

// If running in browser, provide a more user-friendly output
if (!$is_cli) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Cleanup Workflow Files</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 20px;
                line-height: 1.6;
            }
            .container {
                max-width: 800px;
                margin: 0 auto;
            }
            h1, h2 {
                color: #333;
            }
            .summary {
                margin-top: 20px;
                padding: 10px;
                background-color: #f5f5f5;
                border-radius: 5px;
            }
            .file-list {
                margin-top: 20px;
            }
            .file-item {
                padding: 5px;
                border-bottom: 1px solid #eee;
            }
            .file-item:nth-child(odd) {
                background-color: #f9f9f9;
            }
            .success {
                color: green;
            }
            .error {
                color: red;
            }
            .actions {
                margin-top: 20px;
            }
            .btn {
                display: inline-block;
                padding: 8px 16px;
                background-color: #007bff;
                color: white;
                text-decoration: none;
                border-radius: 4px;
                margin-right: 10px;
            }
            .btn-danger {
                background-color: #dc3545;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>Cleanup Workflow Files</h1>
            
            <div class="summary">
                <h2>Results</h2>
                <p>Files identified for removal: <?php echo count($files_to_remove); ?></p>
                <?php if ($confirmed): ?>
                    <p>Files successfully removed: <?php echo count($files_removed); ?></p>
                    <p>Errors encountered: <?php echo count($errors); ?></p>
                <?php else: ?>
                    <p><strong>Removal not confirmed.</strong> Click the button below to remove these files.</p>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($files_to_remove) && !$confirmed): ?>
                <div class="file-list">
                    <h2>Files to Remove</h2>
                    <?php foreach ($files_to_remove as $file): ?>
                        <div class="file-item"><?php echo htmlspecialchars($file); ?></div>
                    <?php endforeach; ?>
                </div>
                
                <div class="actions">
                    <a href="cleanup_workflow_files.php?confirm=1" class="btn btn-danger">Remove These Files</a>
                    <a href="index.php" class="btn">Return to Home</a>
                </div>
            <?php elseif ($confirmed): ?>
                <?php if (!empty($files_removed)): ?>
                    <div class="file-list">
                        <h2>Files Successfully Removed</h2>
                        <?php foreach ($files_removed as $file): ?>
                            <div class="file-item success"><?php echo htmlspecialchars($file); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($errors)): ?>
                    <div class="file-list">
                        <h2>Errors</h2>
                        <?php foreach ($errors as $error): ?>
                            <div class="file-item error"><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <div class="actions">
                    <a href="index.php" class="btn">Return to Home</a>
                </div>
            <?php else: ?>
                <p>No files identified for removal.</p>
                <div class="actions">
                    <a href="index.php" class="btn">Return to Home</a>
                </div>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
}
?>
