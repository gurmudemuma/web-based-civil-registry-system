<?php
/**
 * Database Connection Check
 *
 * This file checks the database connection and displays the status.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Database Connection Check';

// Check database connection
$db_status = [
    'connected' => is_db_connected(),
    'error' => $db_error ?? 'None'
];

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
    'system_images'
];

$table_status = [];

if ($db_status['connected']) {
    foreach ($required_tables as $table) {
        $sql = "SHOW TABLES LIKE '$table'";
        $result = $db->query($sql);
        $table_status[$table] = ($result && $result->rowCount() > 0);
    }
}

// Check system directories
$directory_status = [
    'uploads' => is_dir('uploads') && is_writable('uploads'),
    'logs' => is_dir('logs') && is_writable('logs'),
    'images' => is_dir('images') && is_writable('images'),
    'templates' => is_dir('templates') && is_writable('templates')
];

// Get PHP information
$php_info = [
    'version' => phpversion(),
    'extensions' => [
        'pdo' => extension_loaded('pdo'),
        'pdo_mysql' => extension_loaded('pdo_mysql'),
        'gd' => extension_loaded('gd'),
        'mbstring' => extension_loaded('mbstring'),
        'json' => extension_loaded('json'),
        'curl' => extension_loaded('curl')
    ],
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time')
];

// Simple HTML output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            padding: 20px;
            background-color: #f8f9fa;
        }
        .status-card {
            margin-bottom: 20px;
        }
        .status-success {
            color: #198754;
        }
        .status-error {
            color: #dc3545;
        }
        .status-warning {
            color: #fd7e14;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="my-4"><?php echo htmlspecialchars($page_title); ?></h1>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card status-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Database Connection</h5>
                    </div>
                    <div class="card-body">
                        <p>
                            <strong>Status:</strong> 
                            <?php if ($db_status['connected']): ?>
                                <span class="status-success">Connected</span>
                            <?php else: ?>
                                <span class="status-error">Not Connected</span>
                            <?php endif; ?>
                        </p>
                        <p><strong>Error:</strong> <?php echo htmlspecialchars($db_status['error']); ?></p>
                        <p><strong>Host:</strong> <?php echo htmlspecialchars(DB_HOST); ?></p>
                        <p><strong>Database:</strong> <?php echo htmlspecialchars(DB_NAME); ?></p>
                        <p><strong>User:</strong> <?php echo htmlspecialchars(DB_USER); ?></p>
                    </div>
                </div>
                
                <div class="card status-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">System Directories</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group">
                            <?php foreach ($directory_status as $dir => $status): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo htmlspecialchars($dir); ?>
                                    <?php if ($status): ?>
                                        <span class="badge bg-success rounded-pill">OK</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger rounded-pill">Error</span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                
                <div class="card status-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">PHP Information</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>PHP Version:</strong> <?php echo htmlspecialchars($php_info['version']); ?></p>
                        <p><strong>Upload Max Filesize:</strong> <?php echo htmlspecialchars($php_info['upload_max_filesize']); ?></p>
                        <p><strong>Post Max Size:</strong> <?php echo htmlspecialchars($php_info['post_max_size']); ?></p>
                        <p><strong>Memory Limit:</strong> <?php echo htmlspecialchars($php_info['memory_limit']); ?></p>
                        <p><strong>Max Execution Time:</strong> <?php echo htmlspecialchars($php_info['max_execution_time']); ?> seconds</p>
                        
                        <h6 class="mt-3">Extensions:</h6>
                        <ul class="list-group">
                            <?php foreach ($php_info['extensions'] as $ext => $loaded): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo htmlspecialchars($ext); ?>
                                    <?php if ($loaded): ?>
                                        <span class="badge bg-success rounded-pill">Loaded</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger rounded-pill">Not Loaded</span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card status-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Required Tables</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!$db_status['connected']): ?>
                            <div class="alert alert-warning">
                                Cannot check tables: Database connection not available
                            </div>
                        <?php else: ?>
                            <ul class="list-group">
                                <?php foreach ($table_status as $table => $exists): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?php echo htmlspecialchars($table); ?>
                                        <?php if ($exists): ?>
                                            <span class="badge bg-success rounded-pill">Exists</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger rounded-pill">Missing</span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            
                            <?php
                            $missing_tables = array_filter($table_status, function($exists) {
                                return !$exists;
                            });
                            
                            if (count($missing_tables) > 0):
                            ?>
                                <div class="alert alert-warning mt-3">
                                    <p><strong>Missing Tables Detected!</strong></p>
                                    <p>You need to run the database rebuild script to create the missing tables.</p>
                                    <a href="db_rebuild.php" class="btn btn-warning">Run Database Rebuild</a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card status-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">System Information</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>System Name:</strong> <?php echo htmlspecialchars(SYSTEM_NAME); ?></p>
                        <p><strong>System Description:</strong> <?php echo htmlspecialchars(SYSTEM_DESCRIPTION); ?></p>
                        <p><strong>System Version:</strong> <?php echo htmlspecialchars(SYSTEM_VERSION); ?></p>
                        <p><strong>Environment:</strong> <?php echo htmlspecialchars(ENVIRONMENT); ?></p>
                        <p><strong>Server Software:</strong> <?php echo htmlspecialchars($_SERVER['SERVER_SOFTWARE']); ?></p>
                        <p><strong>Server Name:</strong> <?php echo htmlspecialchars($_SERVER['SERVER_NAME']); ?></p>
                        <p><strong>Document Root:</strong> <?php echo htmlspecialchars($_SERVER['DOCUMENT_ROOT']); ?></p>
                    </div>
                </div>
                
                <div class="card status-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="db_rebuild.php" class="btn btn-warning">Rebuild Database</a>
                            <a href="index.php" class="btn btn-primary">Go to Homepage</a>
                            <a href="enhanced_login.php" class="btn btn-success">Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
