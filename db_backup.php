<?php
/**
 * Database Backup — download a full SQL dump of the CVRS database.
 * Created 2026-12-07: utilities/validate_database.php linked to a backup
 * page that did not exist (its link is retargeted here). Admin only.
 * The dump is generated with PDO (SHOW CREATE TABLE + all rows), so it
 * does not depend on a mysqldump binary being installed.
 */
require_once 'includes/init.php';
$page_title = 'Database Backup';
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'download_backup') {
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $pdo = $db->getConnection();
        $filename = 'cvrs-backup-' . date('Ymd-His') . '.sql';
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo "-- CVRS database backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n-- Database: " . DB_NAME . "\n\n";
        echo "SET FOREIGN_KEY_CHECKS=0;\n\n";
        $tables = $db->getRecords("SHOW TABLES");
        foreach ($tables as $row) {
            $table = reset($row);
            $create = $db->getRecord("SHOW CREATE TABLE `$table`");
            echo "-- Table: $table\nDROP TABLE IF EXISTS `$table`;\n" . $create['Create Table'] . ";\n\n";
            $rows = $db->getRecords("SELECT * FROM `$table`");
            foreach ($rows as $r) {
                $cols = array_map(function ($c) { return "`$c`"; }, array_keys($r));
                $vals = array_map(function ($v) use ($pdo) {
                    if ($v === null) return 'NULL';
                    return $pdo->quote((string)$v);
                }, array_values($r));
                echo "INSERT INTO `$table` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
            }
            if (!empty($rows)) echo "\n";
        }
        echo "SET FOREIGN_KEY_CHECKS=1;\n";
        exit;
    }
}
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Database Backup</h1>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <p>Download a complete SQL backup of the <strong><?php echo htmlspecialchars(DB_NAME); ?></strong> database (schema and all data). Store the file somewhere safe — it contains personal data and password hashes.</p>
        <p class="text-muted">Tables in this database: <?php $t = $db->getRecords("SHOW TABLES"); echo count($t); ?>. Backups should be taken regularly, before any database rebuild or upgrade.</p>
        <form method="post" action="db_backup.php">
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
            <input type="hidden" name="action" value="download_backup">
            <button type="submit" class="btn btn-primary"><i class="fa fa-download"></i> Download Backup (.sql)</button>
        </form>
    </div>
</div>

<?php include_template('global_footer'); ?>
