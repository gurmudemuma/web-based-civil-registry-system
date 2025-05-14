<?php
/**
 * Session Management Page
 * 
 * This page allows users to view and manage their active sessions.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Session Management';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('enhanced_login.php?msg=login_required');
}

// Initialize variables
$page_error = '';
$page_success = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        // Check action
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        
        if ($action === 'terminate_other_sessions') {
            // Terminate all other sessions
            $result = $session->destroyOtherSessions();
            
            if ($result) {
                $page_success = 'All other sessions have been terminated successfully.';
            } else {
                $page_error = 'Failed to terminate other sessions. Please try again.';
            }
        }
    }
}

// Get active sessions
$active_sessions = $session->getActiveSessions();

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Session Management</h1>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Current Session</h5>
            </div>
            <div class="card-body">
                <p><strong>User:</strong> <?php echo htmlspecialchars($session->getUserName()); ?></p>
                <p><strong>Role:</strong> <?php echo htmlspecialchars($session->getUserType()); ?></p>
                <p><strong>Session Started:</strong> <?php echo isset($_SESSION['created']) ? date('Y-m-d H:i:s', $_SESSION['created']) : 'Unknown'; ?></p>
                <p><strong>Last Activity:</strong> <?php echo isset($_SESSION['last_activity']) ? date('Y-m-d H:i:s', $_SESSION['last_activity']) : 'Unknown'; ?></p>
                <p><strong>Session Expires:</strong> <?php echo isset($_SESSION['last_activity']) ? date('Y-m-d H:i:s', $_SESSION['last_activity'] + SESSION_LIFETIME) : 'Unknown'; ?></p>
                <p><strong>IP Address:</strong> <?php echo htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? 'Unknown'); ?></p>
                <p><strong>Browser:</strong> <?php echo htmlspecialchars($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'); ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Session Security</h5>
            </div>
            <div class="card-body">
                <p>Your session is protected with the following security measures:</p>
                <ul>
                    <li><strong>HTTP Only Cookies:</strong> Prevents JavaScript from accessing your session cookie</li>
                    <li><strong>Secure Cookies:</strong> <?php echo isset($_SERVER['HTTPS']) ? 'Enabled' : 'Disabled (not using HTTPS)'; ?></li>
                    <li><strong>Same Site Cookies:</strong> Prevents CSRF attacks</li>
                    <li><strong>Session Fingerprinting:</strong> Prevents session hijacking</li>
                    <li><strong>Session Timeout:</strong> <?php echo SESSION_LIFETIME / 60; ?> minutes of inactivity</li>
                    <li><strong>Session Regeneration:</strong> Session ID is regenerated periodically</li>
                    <li><strong>Database Storage:</strong> <?php echo ($db && $db->isConnected()) ? 'Enabled' : 'Disabled (using file-based sessions)'; ?></li>
                </ul>
                
                <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                    <input type="hidden" name="action" value="terminate_other_sessions">
                    
                    <button type="submit" class="btn btn-warning" onclick="return confirm('Are you sure you want to terminate all other sessions?');">
                        <i class="fa fa-ban"></i> Terminate All Other Sessions
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Active Sessions</h5>
            </div>
            <div class="card-body">
                <?php if (empty($active_sessions)): ?>
                    <div class="alert alert-info">
                        No active sessions found. This could be because:
                        <ul>
                            <li>Database session storage is not enabled</li>
                            <li>You only have the current session active</li>
                            <li>There was an error retrieving session data</li>
                        </ul>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>Session ID</th>
                                    <th>IP Address</th>
                                    <th>Browser</th>
                                    <th>Created</th>
                                    <th>Last Activity</th>
                                    <th>Current</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($active_sessions as $active_session): ?>
                                    <tr>
                                        <td><?php echo substr(htmlspecialchars($active_session['session_id']), 0, 10) . '...'; ?></td>
                                        <td><?php echo htmlspecialchars($active_session['ip_address']); ?></td>
                                        <td><?php echo htmlspecialchars(substr($active_session['user_agent'], 0, 50) . (strlen($active_session['user_agent']) > 50 ? '...' : '')); ?></td>
                                        <td><?php echo date('Y-m-d H:i:s', $active_session['created_at']); ?></td>
                                        <td><?php echo date('Y-m-d H:i:s', $active_session['last_activity']); ?></td>
                                        <td>
                                            <?php if (function_exists('session_id') && $active_session['session_id'] === session_id()): ?>
                                                <span class="badge bg-success">Current</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">No</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Session Management Tips</h5>
            </div>
            <div class="card-body">
                <ul>
                    <li>Always log out when you're done using the system, especially on shared computers.</li>
                    <li>If you notice any suspicious activity, terminate all other sessions and change your password.</li>
                    <li>Your session will automatically expire after <?php echo SESSION_LIFETIME / 60; ?> minutes of inactivity.</li>
                    <li>For security reasons, your session ID is regenerated periodically.</li>
                    <li>If you're logged in from multiple devices, you can terminate all other sessions from this page.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
