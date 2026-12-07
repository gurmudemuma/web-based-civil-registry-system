<?php
/**
 * Fix Session Issues — run from system_diagnostics.php when it finds
 * session problems. Created 2026-12-07: the diagnostics page linked here
 * but the page did not exist (404). Shows PHP session settings, counts
 * active vs expired rows in the sessions table, and the safe fix deletes
 * only expired sessions (expires < now). It never touches active sessions
 * or logs anyone out.
 */
require_once 'includes/init.php';
$page_title = 'Fix Session Issues';
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';
$now = time();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear_expired') {
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $n = $db->execute("DELETE FROM sessions WHERE expires < ?", [$now]);
        if ($n === false) $page_error = 'Failed to clear expired sessions: database error.';
        else $page_success = "Cleared $n expired session(s). Active sessions were not touched.";
    }
}

$active = 0;
$expired = 0;
$sessions_error = '';
try {
    $r = $db->getRecord("SELECT COUNT(*) AS c FROM sessions WHERE expires >= ?", [$now]);
    $active = $r ? (int)$r['c'] : 0;
    $r = $db->getRecord("SELECT COUNT(*) AS c FROM sessions WHERE expires < ?", [$now]);
    $expired = $r ? (int)$r['c'] : 0;
} catch (Exception $e) {
    $sessions_error = $e->getMessage();
}
$settings = [
    'session.save_handler' => ini_get('session.save_handler'),
    'session.gc_maxlifetime' => ini_get('session.gc_maxlifetime') . ' seconds',
    'session.cookie_httponly' => ini_get('session.cookie_httponly') ? 'On' : 'Off',
    'session.use_strict_mode' => ini_get('session.use_strict_mode') ? 'On' : 'Off',
    'session.cookie_samesite' => ini_get('session.cookie_samesite') ?: '(not set)',
    'PHP session status' => session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Not active',
];
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Fix Session Issues</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="system_diagnostics.php" class="btn btn-sm btn-outline-secondary"><i class="fa fa-arrow-left"></i> Back to Diagnostics</a>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>
<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">Session Settings</h5></div>
            <div class="card-body p-0">
                <table class="table table-striped mb-0">
                    <tbody>
                        <?php foreach ($settings as $k => $v): ?>
                        <tr><td><?php echo htmlspecialchars($k); ?></td><td><?php echo htmlspecialchars((string)$v); ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">Stored Sessions</h5></div>
            <div class="card-body">
                <?php if ($sessions_error !== ''): ?>
                    <div class="alert alert-danger">Could not read the sessions table: <?php echo htmlspecialchars($sessions_error); ?></div>
                <?php else: ?>
                    <p><strong>Active sessions:</strong> <?php echo $active; ?></p>
                    <p><strong>Expired sessions:</strong> <?php echo $expired; ?></p>
                    <?php if ($expired > 0): ?>
                    <form method="post" action="fix_session_issues.php">
                        <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                        <input type="hidden" name="action" value="clear_expired">
                        <button type="submit" class="btn btn-primary">Clear Expired Sessions (<?php echo $expired; ?>)</button>
                    </form>
                    <?php else: ?>
                    <div class="alert alert-success mb-0">No expired sessions to clear.</div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include_template('global_footer'); ?>
