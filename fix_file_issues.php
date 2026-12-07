<?php
/**
 * Fix File Issues — run from system_diagnostics.php when it finds file
 * problems. Created 2026-12-07: the diagnostics page linked here but the
 * page did not exist (404). Checks that the logs/ and uploads/ directories
 * exist and are writable, and scans the webroot for .bak backup files
 * (87 of them were web-served with full source before the 2026-12-07 fix
 * and were deleted). The safe fix deletes any .bak files found — they are
 * editor backups, not live code — and reports how many were removed.
 */
require_once 'includes/init.php';
$page_title = 'Fix File Issues';
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';

function cvrs_find_bak_files($dir) {
    $found = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->isFile() && strpos($file->getFilename(), '.bak') !== false) {
            $found[] = $file->getPathname();
        }
    }
    return $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove_bak') {
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $removed = 0;
        foreach (cvrs_find_bak_files(__DIR__) as $f) {
            if (@unlink($f)) $removed++;
        }
        $page_success = "Removed $removed backup (.bak) file(s) from the webroot.";
    }
}

$checks = [
    'logs/ directory exists' => is_dir(__DIR__ . '/logs'),
    'logs/ directory is writable' => is_writable(__DIR__ . '/logs'),
    'uploads/ directory exists' => is_dir(__DIR__ . '/uploads'),
    'uploads/ directory is writable' => is_writable(__DIR__ . '/uploads'),
    'includes/config.php exists' => file_exists(__DIR__ . '/includes/config.php'),
    'templates/global_header.php exists' => file_exists(__DIR__ . '/templates/global_header.php'),
    'templates/global_footer.php exists' => file_exists(__DIR__ . '/templates/global_footer.php'),
];
$bak_files = cvrs_find_bak_files(__DIR__);
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Fix File Issues</h1>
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
    <div class="card-header bg-white"><h5 class="mb-0">File &amp; Directory Checks</h5></div>
    <div class="card-body p-0">
        <table class="table table-striped mb-0">
            <tbody>
                <?php foreach ($checks as $label => $ok): ?>
                <tr><td><?php echo htmlspecialchars($label); ?></td><td><?php echo $ok ? '<span class="badge badge-success">OK</span>' : '<span class="badge badge-danger">FAIL</span>'; ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white"><h5 class="mb-0">Backup (.bak) Files in the Webroot</h5></div>
    <div class="card-body">
        <?php if (empty($bak_files)): ?>
            <div class="alert alert-success mb-0">No .bak files found in the webroot.</div>
        <?php else: ?>
            <div class="alert alert-danger">Found <?php echo count($bak_files); ?> .bak file(s) — these are web-served with full source and must be removed:</div>
            <ul>
                <?php foreach (array_slice($bak_files, 0, 20) as $f): ?>
                    <li><?php echo htmlspecialchars(str_replace(__DIR__ . '/', '', $f)); ?></li>
                <?php endforeach; ?>
                <?php if (count($bak_files) > 20): ?>
                    <li>…and <?php echo count($bak_files) - 20; ?> more.</li>
                <?php endif; ?>
            </ul>
            <form method="post" action="fix_file_issues.php">
                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                <input type="hidden" name="action" value="remove_bak">
                <button type="submit" class="btn btn-primary">Remove All .bak Files (<?php echo count($bak_files); ?>)</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include_template('global_footer'); ?>
