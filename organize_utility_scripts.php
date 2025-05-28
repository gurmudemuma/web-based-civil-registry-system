<?php
/**
 * Organize Utility Scripts
 * 
 * This script moves utility scripts to a dedicated 'utilities' directory.
 */

// Check if confirmation is provided
$confirmed = isset($_GET['confirm']) && $_GET['confirm'] == 1;

// Also check for command line confirmation
if (isset($argc) && $argc > 1 && in_array('--confirm', $argv)) {
    $confirmed = true;
}

// Initialize arrays
$files_moved = [];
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

// List of utility scripts to move
$utility_scripts = [
    'add_csrf_tokens.php',
    'check_workflow_consistency.php',
    'fix_error_handling.php',
    'fix_vehicle_references.php',
    'remove_deprecated_files.php',
    'scan_for_vehicle_references.php',
    'validate_database.php',
    'remove_deprecated_tables.php',
    'check_deprecated_terminology.php',
    'fix_deprecated_terminology_script.php',
    'cleanup_workflow_files.php',
    'identify_unused_files.php',
    'remove_unused_files.php',
    'organize_utility_scripts.php'
];

// Create utilities directory if it doesn't exist
if (!is_dir('utilities')) {
    if (mkdir('utilities', 0755)) {
        output_message("✓ Created utilities directory");
    } else {
        output_message("✗ Failed to create utilities directory");
        exit;
    }
}

// Move utility scripts if confirmed
if ($confirmed) {
    foreach ($utility_scripts as $script) {
        if (file_exists($script)) {
            try {
                // Read the script content
                $content = file_get_contents($script);
                
                // Write the script to the utilities directory
                file_put_contents('utilities/' . $script, $content);
                
                // Remove the original script
                unlink($script);
                
                $files_moved[] = $script;
                output_message("✓ Moved: $script to utilities/$script");
            } catch (Exception $e) {
                $errors[] = "Error moving $script: " . $e->getMessage();
                output_message("✗ Error moving $script: " . $e->getMessage());
            }
        } else {
            output_message("! File does not exist: $script");
        }
    }
}

// Output results
output_message("\n=== Results ===");
output_message("Utility scripts to move: " . count($utility_scripts));

if ($confirmed) {
    output_message("Scripts moved: " . count($files_moved));
    output_message("Errors encountered: " . count($errors));
} else {
    output_message("Confirmation not provided. Add ?confirm=1 to the URL or use --confirm flag to move these scripts.");
}

// If running in browser, provide a more user-friendly output
if (!$is_cli) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Organize Utility Scripts</title>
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
            <h1>Organize Utility Scripts</h1>
            
            <div class="summary">
                <h2>Results</h2>
                <p>Utility scripts to move: <?php echo count($utility_scripts); ?></p>
                <?php if ($confirmed): ?>
                    <p>Scripts moved: <?php echo count($files_moved); ?></p>
                    <p>Errors encountered: <?php echo count($errors); ?></p>
                <?php else: ?>
                    <p><strong>Confirmation not provided.</strong> Click the button below to move these scripts.</p>
                <?php endif; ?>
            </div>
            
            <?php if (!$confirmed): ?>
                <div class="file-list">
                    <h2>Scripts to Move</h2>
                    <?php foreach ($utility_scripts as $script): ?>
                        <div class="file-item"><?php echo htmlspecialchars($script); ?></div>
                    <?php endforeach; ?>
                </div>
                
                <div class="actions">
                    <a href="organize_utility_scripts.php?confirm=1" class="btn btn-danger">Move Scripts</a>
                    <a href="index.php" class="btn">Return to Home</a>
                </div>
            <?php elseif ($confirmed): ?>
                <?php if (!empty($files_moved)): ?>
                    <div class="file-list">
                        <h2>Scripts Moved</h2>
                        <?php foreach ($files_moved as $script): ?>
                            <div class="file-item success"><?php echo htmlspecialchars($script); ?></div>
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
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
}
?>
