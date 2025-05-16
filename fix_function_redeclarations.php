<?php
/**
 * Fix Function Redeclarations
 *
 * This script identifies and fixes function redeclaration issues in the codebase.
 * It adds conditional checks to prevent functions from being redeclared.
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize variables
$success = false;
$messages = [];
$fixed_files = [];

// Function to check if a file exists and is writable
function check_file($file_path) {
    if (!file_exists($file_path)) {
        return "File does not exist: $file_path";
    }
    if (!is_writable($file_path)) {
        return "File is not writable: $file_path";
    }
    return null;
}

// Function to backup a file
function backup_file($file_path) {
    $backup_path = $file_path . '.bak.' . date('YmdHis');
    if (copy($file_path, $backup_path)) {
        return $backup_path;
    }
    return null;
}

// Function to fix function redeclarations in a file
function fix_function_redeclarations($file_path, $functions) {
    $error = check_file($file_path);
    if ($error) {
        return $error;
    }

    // Backup the file
    $backup_path = backup_file($file_path);
    if (!$backup_path) {
        return "Failed to backup file: $file_path";
    }

    // Read the file
    $content = file_get_contents($file_path);
    if ($content === false) {
        return "Failed to read file: $file_path";
    }

    $modified = false;

    // Fix each function
    foreach ($functions as $function) {
        // Find the function declaration
        $pattern = '/function\s+' . preg_quote($function, '/') . '\s*\(/';
        if (preg_match($pattern, $content)) {
            // Add conditional check if not already present
            $conditional_pattern = '/if\s*\(\s*!\s*function_exists\s*\(\s*[\'"]' . preg_quote($function, '/') . '[\'"]\s*\)\s*\)\s*{.*?function\s+' . preg_quote($function, '/') . '\s*\(/s';
            if (!preg_match($conditional_pattern, $content)) {
                $replacement = 'if (!function_exists(\'' . $function . '\')) {' . PHP_EOL . 'function ' . $function . '(';
                $content = preg_replace($pattern, $replacement, $content);

                // Add closing brace at the end of the function
                $function_pattern = '/function\s+' . preg_quote($function, '/') . '\s*\(.*?\{.*?\}/s';
                if (preg_match($function_pattern, $content, $matches)) {
                    $function_code = $matches[0];
                    $replacement = $function_code . PHP_EOL . '}';
                    $content = str_replace($function_code, $replacement, $content);
                }

                $modified = true;
            }
        }
    }

    // Write the new content
    if ($modified) {
        if (file_put_contents($file_path, $content) === false) {
            return "Failed to write file: $file_path";
        }
        return "Fixed function redeclarations in: $file_path (Backup: $backup_path)";
    }

    return "No changes needed in: $file_path";
}

// List of files and functions to fix
$files_to_fix = [
    'includes/enhanced_session.php' => ['create_session_fingerprint', 'is_logged_in', 'check_role', 'check_roles', 'get_current_user_id'],
    'includes/enhanced_security.php' => ['hash_password', 'verify_password', 'generate_csrf_token', 'verify_csrf_token', 'sanitize_input'],
    'includes/utilities.php' => ['redirect', 'format_date', 'format_currency', 'generate_pagination'],
    'includes/init.php' => ['include_template', 'redirect', 'get_current_url', 'get_base_url']
];

// Automatically fix all files
foreach ($files_to_fix as $file => $functions) {
    $result = fix_function_redeclarations($file, $functions);
    $messages[] = $result;
    if (strpos($result, 'Fixed') === 0) {
        $fixed_files[] = $file;
    }
}

$success = true;

// Function to fix session handler return types
function fix_session_handler() {
    $file_path = 'includes/db_session_handler.php';
    $error = check_file($file_path);
    if ($error) {
        return $error;
    }

    // Backup the file
    $backup_path = backup_file($file_path);
    if (!$backup_path) {
        return "Failed to backup file: $file_path";
    }

    // Read the file
    $content = file_get_contents($file_path);
    if ($content === false) {
        return "Failed to read file: $file_path";
    }

    // Add ReturnTypeWillChange attributes if not already present
    $methods = [
        'open',
        'close',
        'read',
        'write',
        'destroy',
        'gc'
    ];

    $modified = false;

    foreach ($methods as $method) {
        $pattern = '/public\s+function\s+' . preg_quote($method, '/') . '\s*\(/';
        $rtw_pattern = '/#\[\\\ReturnTypeWillChange\]\s*public\s+function\s+' . preg_quote($method, '/') . '\s*\(/s';

        if (preg_match($pattern, $content) && !preg_match($rtw_pattern, $content)) {
            $replacement = '#[\ReturnTypeWillChange]' . PHP_EOL . '    public function ' . $method;
            $content = preg_replace('/public\s+function\s+' . preg_quote($method, '/') . '/', $replacement, $content);
            $modified = true;
        }
    }

    // Write the new content
    if ($modified) {
        if (file_put_contents($file_path, $content) === false) {
            return "Failed to write file: $file_path";
        }
        return "Fixed session handler return types in: $file_path (Backup: $backup_path)";
    }

    return "No changes needed in: $file_path";
}

// Automatically fix session handler
$result = fix_session_handler();
$messages[] = $result;
if (strpos($result, 'Fixed') === 0) {
    $fixed_files[] = 'includes/db_session_handler.php';
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fix Function Redeclarations</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <style>
        .container {
            max-width: 800px;
            margin: 50px auto;
        }
        .card {
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .warning-box {
            background-color: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #ffeeba;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h3 class="card-title mb-0">Fix Function Redeclarations</h3>
            </div>
            <div class="card-body">
                <div class="warning-box">
                    <strong>Warning:</strong> This script will modify system files to fix function redeclaration issues.
                    Backups will be created, but proceed with caution.
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <h4>Results:</h4>
                        <ul>
                            <?php foreach ($messages as $message): ?>
                                <li><?php echo htmlspecialchars($message); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if (!empty($fixed_files)): ?>
                            <p>Fixed files:</p>
                            <ul>
                                <?php foreach ($fixed_files as $file): ?>
                                    <li><?php echo htmlspecialchars($file); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <h4>What This Script Does:</h4>
                <ol>
                    <li>Adds conditional checks to prevent function redeclarations</li>
                    <li>Fixes session handler return type declarations</li>
                    <li>Creates backups of all modified files</li>
                </ol>

                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <h5>Fix Function Redeclarations in Files:</h5>
                    <div class="form-group">
                        <?php foreach ($files_to_fix as $file => $functions): ?>
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="fix_<?php echo htmlspecialchars($file); ?>" name="fix_<?php echo htmlspecialchars($file); ?>">
                                <label class="form-check-label" for="fix_<?php echo htmlspecialchars($file); ?>"><?php echo htmlspecialchars($file); ?> (<?php echo implode(', ', $functions); ?>)</label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <h5>Fix Session Handler Return Types:</h5>
                    <div class="form-group">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="fix_session_handler" name="fix_session_handler">
                            <label class="form-check-label" for="fix_session_handler">includes/db_session_handler.php</label>
                        </div>
                    </div>

                    <div class="form-group mt-3">
                        <button type="submit" name="fix_all" class="btn btn-danger">Fix All Issues</button>
                    </div>
                </form>

                <div class="mt-4">
                    <a href="index.php" class="btn btn-secondary">Back to Home</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
