<?php
/**
 * Fix Database Connections
 *
 * This script identifies and fixes database connection issues in the codebase.
 * It replaces old mysql_* functions with PDO-based connections.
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

// Function to scan directory for PHP files
function scan_directory($dir, &$results = array()) {
    $files = scandir($dir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;

        $path = $dir . '/' . $file;
        if (is_dir($path)) {
            scan_directory($path, $results);
        } else {
            if (pathinfo($path, PATHINFO_EXTENSION) === 'php') {
                $results[] = $path;
            }
        }
    }
    return $results;
}

// Function to check if a file contains mysql_* functions
function contains_mysql_functions($file_path) {
    $content = file_get_contents($file_path);
    if ($content === false) {
        return false;
    }

    $mysql_functions = [
        'mysql_connect',
        'mysql_select_db',
        'mysql_query',
        'mysql_fetch_array',
        'mysql_fetch_assoc',
        'mysql_fetch_row',
        'mysql_num_rows',
        'mysql_affected_rows',
        'mysql_error',
        'mysql_close'
    ];

    foreach ($mysql_functions as $function) {
        if (strpos($content, $function . '(') !== false) {
            return true;
        }
    }

    return false;
}

// Function to fix mysql_* functions in a file
function fix_mysql_functions($file_path) {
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

    // Replace mysql_connect with PDO
    $content = preg_replace(
        '/(\$[a-zA-Z0-9_]+)\s*=\s*mysql_connect\s*\(\s*([^,]+)\s*,\s*([^,]+)\s*,\s*([^)]+)\s*\)\s*;/',
        'try {
    $1 = new PDO("mysql:host=" . $2 . ";dbname=" . $db_name, $3, $4);
    $1->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}',
        $content
    );

    // Replace mysql_select_db
    $content = preg_replace(
        '/mysql_select_db\s*\(\s*([^,]+)\s*(?:,\s*([^)]+)\s*)?\)\s*;/',
        '// Database selected in PDO connection string',
        $content
    );

    // Replace mysql_query
    $content = preg_replace(
        '/(\$[a-zA-Z0-9_]+)\s*=\s*mysql_query\s*\(\s*([^,]+)(?:\s*,\s*([^)]+))?\s*\)\s*;/',
        '$1 = $pdo->query($2);',
        $content
    );

    // Replace mysql_fetch_array
    $content = preg_replace(
        '/(\$[a-zA-Z0-9_]+)\s*=\s*mysql_fetch_array\s*\(\s*([^)]+)\s*\)\s*;/',
        '$1 = $2->fetch(PDO::FETCH_BOTH);',
        $content
    );

    // Replace mysql_fetch_assoc
    $content = preg_replace(
        '/(\$[a-zA-Z0-9_]+)\s*=\s*mysql_fetch_assoc\s*\(\s*([^)]+)\s*\)\s*;/',
        '$1 = $2->fetch(PDO::FETCH_ASSOC);',
        $content
    );

    // Replace mysql_fetch_row
    $content = preg_replace(
        '/(\$[a-zA-Z0-9_]+)\s*=\s*mysql_fetch_row\s*\(\s*([^)]+)\s*\)\s*;/',
        '$1 = $2->fetch(PDO::FETCH_NUM);',
        $content
    );

    // Replace mysql_num_rows
    $content = preg_replace(
        '/(\$[a-zA-Z0-9_]+)\s*=\s*mysql_num_rows\s*\(\s*([^)]+)\s*\)\s*;/',
        '$1 = $2->rowCount();',
        $content
    );

    // Replace mysql_affected_rows
    $content = preg_replace(
        '/(\$[a-zA-Z0-9_]+)\s*=\s*mysql_affected_rows\s*\(\s*([^)]+)?\s*\)\s*;/',
        '$1 = $pdo->rowCount();',
        $content
    );

    // Replace mysql_error
    $content = preg_replace(
        '/(\$[a-zA-Z0-9_]+)\s*=\s*mysql_error\s*\(\s*([^)]+)?\s*\)\s*;/',
        '$1 = $pdo->errorInfo();',
        $content
    );

    // Replace mysql_close
    $content = preg_replace(
        '/mysql_close\s*\(\s*([^)]+)?\s*\)\s*;/',
        '$1 = null; // PDO connection closed by setting to null',
        $content
    );

    // Write the new content
    if (file_put_contents($file_path, $content) === false) {
        return "Failed to write file: $file_path";
    }

    return "Fixed mysql_* functions in: $file_path (Backup: $backup_path)";
}

// Automatically fix files with mysql_* functions
$files_to_fix = [
    'C_divorcereport.php',
    'C_marriagereport.php',
    'C_vew_detail.php',
    'birthreport.php',
    'deathreport.php',
    'edit_resident.php',
    'editbirth.php'
];

foreach ($files_to_fix as $file) {
    $result = fix_mysql_functions($file);
    $messages[] = $result;
    if (strpos($result, 'Fixed') === 0) {
        $fixed_files[] = $file;
    }
}

$success = true;

// Get list of files with mysql_* functions
$files_with_mysql = [];
$php_files = scan_directory('.');
foreach ($php_files as $file) {
    if (contains_mysql_functions($file)) {
        $files_with_mysql[] = $file;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fix Database Connections</title>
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
        .file-list {
            max-height: 300px;
            overflow-y: auto;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h3 class="card-title mb-0">Fix Database Connections</h3>
            </div>
            <div class="card-body">
                <div class="warning-box">
                    <strong>Warning:</strong> This script will modify system files to fix database connection issues.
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
                    <li>Scans the codebase for files using deprecated mysql_* functions</li>
                    <li>Replaces them with modern PDO-based database connections</li>
                    <li>Creates backups of all modified files</li>
                </ol>

                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">">
                    <div class="form-group">
                        <button type="submit" name="scan_files" class="btn btn-primary">Scan for Files with mysql_* Functions</button>
                    </div>
                </form>

                <?php if (!empty($files_with_mysql)): ?>
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">">
                        <h5>Files with mysql_* Functions:</h5>
                        <div class="file-list">
                            <?php foreach ($files_with_mysql as $file): ?>
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="file_<?php echo md5($file); ?>" name="files_to_fix[]" value="<?php echo htmlspecialchars($file); ?>">
                                    <label class="form-check-label" for="file_<?php echo md5($file); ?>"><?php echo htmlspecialchars($file); ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="form-group">
                            <button type="submit" name="fix_files" class="btn btn-warning">Fix Selected Files</button>
                            <button type="submit" name="fix_all" class="btn btn-danger">Fix All Files</button>
                        </div>
                    </form>
                <?php endif; ?>

                <div class="mt-4">
                    <a href="index.php" class="btn btn-secondary">Back to Home</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
