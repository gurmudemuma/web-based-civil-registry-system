<?php
/**
 * System Maintenance Script
 *
 * This script performs routine system maintenance tasks.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'System Maintenance';

// Check if user is logged in and is admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$tasks = [];
$overall_status = 'success';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $tasks[] = [
            'name' => 'CSRF Verification',
            'status' => 'danger',
            'message' => 'Invalid form submission. Please try again.',
            'completed' => false
        ];
        $overall_status = 'danger';
    } else {
        // Get selected tasks
        $selected_tasks = isset($_POST['tasks']) ? $_POST['tasks'] : [];
        
        // Perform selected tasks
        if (in_array('clean_sessions', $selected_tasks)) {
            try {
                // Clean expired sessions
                $sql = "DELETE FROM sessions WHERE last_activity < ?";
                $result = $db->query($sql, [time() - (3600 * 24)]); // Delete sessions older than 24 hours
                
                $tasks[] = [
                    'name' => 'Clean Expired Sessions',
                    'status' => 'success',
                    'message' => 'Expired sessions cleaned successfully.',
                    'completed' => true
                ];
            } catch (Exception $e) {
                $tasks[] = [
                    'name' => 'Clean Expired Sessions',
                    'status' => 'danger',
                    'message' => 'Failed to clean expired sessions: ' . $e->getMessage(),
                    'completed' => false
                ];
                $overall_status = 'danger';
            }
        }
        
        if (in_array('clean_logs', $selected_tasks)) {
            try {
                // Clean old logs
                $sql = "DELETE FROM user_activity_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)";
                $db->query($sql);
                
                $sql = "DELETE FROM login_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 30 DAY)";
                $db->query($sql);
                
                $tasks[] = [
                    'name' => 'Clean Old Logs',
                    'status' => 'success',
                    'message' => 'Old logs cleaned successfully.',
                    'completed' => true
                ];
            } catch (Exception $e) {
                $tasks[] = [
                    'name' => 'Clean Old Logs',
                    'status' => 'danger',
                    'message' => 'Failed to clean old logs: ' . $e->getMessage(),
                    'completed' => false
                ];
                $overall_status = 'danger';
            }
        }
        
        if (in_array('optimize_tables', $selected_tasks)) {
            try {
                // Get list of tables
                $sql = "SHOW TABLES";
                $result = $db->query($sql);
                
                if ($result) {
                    $tables = [];
                    while ($row = $result->fetch(PDO::FETCH_NUM)) {
                        $tables[] = $row[0];
                    }
                    
                    // Optimize tables
                    $sql = "OPTIMIZE TABLE " . implode(', ', $tables);
                    $db->query($sql);
                    
                    $tasks[] = [
                        'name' => 'Optimize Database Tables',
                        'status' => 'success',
                        'message' => 'Database tables optimized successfully.',
                        'completed' => true
                    ];
                } else {
                    $tasks[] = [
                        'name' => 'Optimize Database Tables',
                        'status' => 'danger',
                        'message' => 'Failed to get list of tables.',
                        'completed' => false
                    ];
                    $overall_status = 'danger';
                }
            } catch (Exception $e) {
                $tasks[] = [
                    'name' => 'Optimize Database Tables',
                    'status' => 'danger',
                    'message' => 'Failed to optimize database tables: ' . $e->getMessage(),
                    'completed' => false
                ];
                $overall_status = 'danger';
            }
        }
        
        if (in_array('clean_temp', $selected_tasks)) {
            try {
                // Clean temporary files
                $temp_dir = PATH_TEMP;
                $files = glob($temp_dir . '/*');
                
                foreach ($files as $file) {
                    if (is_file($file) && time() - filemtime($file) > 86400) { // Older than 1 day
                        unlink($file);
                    }
                }
                
                $tasks[] = [
                    'name' => 'Clean Temporary Files',
                    'status' => 'success',
                    'message' => 'Temporary files cleaned successfully.',
                    'completed' => true
                ];
            } catch (Exception $e) {
                $tasks[] = [
                    'name' => 'Clean Temporary Files',
                    'status' => 'danger',
                    'message' => 'Failed to clean temporary files: ' . $e->getMessage(),
                    'completed' => false
                ];
                $overall_status = 'danger';
            }
        }
        
        if (in_array('backup_database', $selected_tasks)) {
            try {
                // Backup database
                $backup_dir = PATH_BACKUPS;
                
                if (!file_exists($backup_dir)) {
                    mkdir($backup_dir, 0755, true);
                }
                
                $backup_file = $backup_dir . '/backup_' . date('Y-m-d_H-i-s') . '.sql';
                
                // Get database credentials
                $db_host = DB_HOST;
                $db_name = DB_NAME;
                $db_user = DB_USER;
                $db_pass = DB_PASS;
                
                // Create backup command
                $command = "mysqldump --host=$db_host --user=$db_user --password=$db_pass $db_name > $backup_file";
                
                // Execute command
                exec($command, $output, $return_var);
                
                if ($return_var === 0) {
                    $tasks[] = [
                        'name' => 'Backup Database',
                        'status' => 'success',
                        'message' => 'Database backed up successfully to ' . $backup_file,
                        'completed' => true
                    ];
                } else {
                    $tasks[] = [
                        'name' => 'Backup Database',
                        'status' => 'danger',
                        'message' => 'Failed to backup database: ' . implode("\n", $output),
                        'completed' => false
                    ];
                    $overall_status = 'danger';
                }
            } catch (Exception $e) {
                $tasks[] = [
                    'name' => 'Backup Database',
                    'status' => 'danger',
                    'message' => 'Failed to backup database: ' . $e->getMessage(),
                    'completed' => false
                ];
                $overall_status = 'danger';
            }
        }
        
        if (in_array('check_disk_space', $selected_tasks)) {
            try {
                // Check disk space
                $total_space = disk_total_space('/');
                $free_space = disk_free_space('/');
                $used_space = $total_space - $free_space;
                $used_percent = round(($used_space / $total_space) * 100, 2);
                
                $status = $used_percent > 90 ? 'danger' : ($used_percent > 70 ? 'warning' : 'success');
                
                $tasks[] = [
                    'name' => 'Check Disk Space',
                    'status' => $status,
                    'message' => 'Disk space usage: ' . $used_percent . '% (' . formatBytes($used_space) . ' / ' . formatBytes($total_space) . ')',
                    'completed' => true
                ];
                
                if ($status === 'danger') {
                    $overall_status = 'danger';
                } elseif ($status === 'warning' && $overall_status !== 'danger') {
                    $overall_status = 'warning';
                }
            } catch (Exception $e) {
                $tasks[] = [
                    'name' => 'Check Disk Space',
                    'status' => 'danger',
                    'message' => 'Failed to check disk space: ' . $e->getMessage(),
                    'completed' => false
                ];
                $overall_status = 'danger';
            }
        }
    }
}

// Function to format bytes
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= (1 << (10 * $pow));
    
    return round($bytes, $precision) . ' ' . $units[$pow];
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
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Maintenance Tasks</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <p><strong>Note:</strong> These tasks perform routine maintenance on the system. Some tasks may take a while to complete.</p>
                </div>
                
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                    
                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="task_clean_sessions" name="tasks[]" value="clean_sessions">
                            <label class="custom-control-label" for="task_clean_sessions">Clean Expired Sessions</label>
                            <small class="form-text text-muted">Removes expired session data from the database.</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="task_clean_logs" name="tasks[]" value="clean_logs">
                            <label class="custom-control-label" for="task_clean_logs">Clean Old Logs</label>
                            <small class="form-text text-muted">Removes log entries older than 30 days.</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="task_optimize_tables" name="tasks[]" value="optimize_tables">
                            <label class="custom-control-label" for="task_optimize_tables">Optimize Database Tables</label>
                            <small class="form-text text-muted">Optimizes database tables to improve performance.</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="task_clean_temp" name="tasks[]" value="clean_temp">
                            <label class="custom-control-label" for="task_clean_temp">Clean Temporary Files</label>
                            <small class="form-text text-muted">Removes temporary files older than 1 day.</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="task_backup_database" name="tasks[]" value="backup_database">
                            <label class="custom-control-label" for="task_backup_database">Backup Database</label>
                            <small class="form-text text-muted">Creates a backup of the database.</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="task_check_disk_space" name="tasks[]" value="check_disk_space">
                            <label class="custom-control-label" for="task_check_disk_space">Check Disk Space</label>
                            <small class="form-text text-muted">Checks available disk space on the server.</small>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Run Selected Tasks</button>
                </form>
                
                <?php if (!empty($tasks)): ?>
                    <hr>
                    
                    <h5>Task Results</h5>
                    
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Task</th>
                                    <th>Status</th>
                                    <th>Message</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tasks as $task): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($task['name']); ?></td>
                                        <td>
                                            <?php if ($task['status'] === 'success'): ?>
                                                <span class="badge badge-success">Success</span>
                                            <?php elseif ($task['status'] === 'warning'): ?>
                                                <span class="badge badge-warning">Warning</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Failed</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($task['message']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if ($overall_status === 'danger'): ?>
                        <div class="alert alert-danger mt-3">
                            <h5>Maintenance Issues Detected</h5>
                            <p>One or more maintenance tasks failed. Please review the results above.</p>
                        </div>
                    <?php elseif ($overall_status === 'warning'): ?>
                        <div class="alert alert-warning mt-3">
                            <h5>Maintenance Warnings Detected</h5>
                            <p>One or more maintenance tasks generated warnings. Please review the results above.</p>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success mt-3">
                            <h5>Maintenance Tasks Completed Successfully</h5>
                            <p>All maintenance tasks completed successfully.</p>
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
