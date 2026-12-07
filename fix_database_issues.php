<?php
/**
 * Fix Database Issues — run from system_diagnostics.php when it finds
 * database problems. Created 2026-12-07: the diagnostics page linked here
 * but the page did not exist (404). Checks that all 17 canonical tables
 * exist; the safe fix applies db/create_missing_tables.sql (CREATE TABLE
 * IF NOT EXISTS only — it never drops or alters existing data). A full
 * rebuild, which DOES drop tables, lives in db_rebuild.php and is linked
 * separately with its own confirmation.
 */
require_once 'includes/init.php';
$page_title = 'Fix Database Issues';
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';
$required = ['towns', 'kebeles', 'account', 'notifications', 'login_attempts',
    'user_activity_log', 'audit_log', 'password_reset_tokens', 'contact_messages',
    'persons', 'birth_records', 'death_records', 'marriage_records', 'divorce_records',
    'certificates', 'system_settings', 'sessions'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply_fixes') {
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $file = 'db/create_missing_tables.sql';
        if (!file_exists($file)) {
            $page_error = 'Fix script not found: ' . $file;
        } else {
            $applied = 0;
            // Strip full-line SQL comments first: explode(';') alone would
            // merge a "-- comment" line with the CREATE TABLE after it, and
            // the old stripos($stmt, '--') === 0 skip then discarded the
            // whole fragment — all 9 CREATE TABLEs were silently skipped
            // (only the 6 INSERTs ran) and missing tables stayed missing.
            $lines = [];
            foreach (explode("\n", file_get_contents($file)) as $line) {
                $t = trim($line);
                if ($t === '' || strpos($t, '--') === 0 || strpos($t, '#') === 0) continue;
                $lines[] = $line;
            }
            foreach (explode(';', implode("\n", $lines)) as $stmt) {
                $stmt = trim($stmt);
                if ($stmt === '') continue;
                $res = $db->query($stmt);
                if ($res !== false) $applied++;
            }
            $page_success = "Safe fixes applied: $applied statement(s) executed from create_missing_tables.sql (tables are created only if missing).";
        }
    }
}

$missing = [];
$counts = [];
foreach ($required as $table) {
    try {
        // NOTE: SHOW TABLES LIKE ? cannot use a placeholder (native prepared
        // statements reject it, so every table looked missing). information_schema
        // accepts a bound parameter and is the correct check.
        $row = $db->getRecord(
            "SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?",
            [$table]);
        if (!$row || (int)$row['c'] === 0) {
            $missing[] = $table;
        } else {
            $c = $db->getRecord("SELECT COUNT(*) AS c FROM `$table`");
            $counts[$table] = $c ? (int)$c['c'] : 0;
        }
    } catch (Exception $e) {
        $missing[] = $table . ' (error: ' . $e->getMessage() . ')';
    }
}
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Fix Database Issues</h1>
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

<div class="card mb-4">
    <div class="card-body">
        <?php if (empty($missing)): ?>
            <div class="alert alert-success mb-0">No database issues found: all <?php echo count($required); ?> required tables exist.</div>
        <?php else: ?>
            <div class="alert alert-danger">Missing tables (<?php echo count($missing); ?>): <?php echo htmlspecialchars(implode(', ', $missing)); ?></div>
            <form method="post" action="fix_database_issues.php">
                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                <input type="hidden" name="action" value="apply_fixes">
                <button type="submit" class="btn btn-primary">Apply Safe Fixes (create missing tables only)</button>
            </form>
        <?php endif; ?>
        <p class="text-muted mt-3 mb-0">For a full rebuild (drops and recreates all tables — all data is lost), use <a href="db_rebuild.php">Database Rebuild</a> instead. Take a <a href="db_backup.php">backup</a> first.</p>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white"><h5 class="mb-0">Table Row Counts</h5></div>
    <div class="card-body p-0">
        <table class="table table-striped mb-0">
            <thead class="thead-light"><tr><th>Table</th><th>Rows</th></tr></thead>
            <tbody>
                <?php foreach ($required as $t): ?>
                <tr><td><?php echo htmlspecialchars($t); ?></td><td><?php echo isset($counts[$t]) ? (int)$counts[$t] : 'missing'; ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_template('global_footer'); ?>
