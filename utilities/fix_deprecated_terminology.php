<?php
/**
 * Fix Deprecated Terminology — applies the fixes found by
 * check_deprecated_terminology.php. Created 2026-12-07: the check page
 * linked here (twice) but the page did not exist (404). Admin only.
 * Checks: the deprecated `city_admin` table, accounts with the deprecated
 * `City_admin` user type, and the deprecated `residentregistration` table.
 * The safe fix renames `City_admin` accounts to `town_admin` (the role
 * that replaced it) and reports the count; it never drops tables.
 * (The old fix_deprecated_terminology_script.php at the webroot was
 * deleted in the 2026-12-07 cleanup; this is its utilities/ replacement.)
 */
require_once __DIR__ . '/../includes/init.php';

$page_title = 'Fix Deprecated Terminology';
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('../login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';

function util_table_exists($db, $table) {
    $r = $db->getRecords("SHOW TABLES LIKE ?", [$table]);
    return !empty($r);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply_fixes') {
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $n = $db->execute("UPDATE account SET user_type = 'town_admin' WHERE user_type = 'City_admin'");
        if ($n === false) {
            $page_error = 'Failed to rename deprecated accounts: database error.';
        } else {
            $page_success = "Fixed $n account(s): deprecated 'City_admin' user type renamed to 'town_admin'.";
        }
    }
}

$issues = [];
if (util_table_exists($db, 'city_admin')) {
    $issues[] = 'Deprecated table `city_admin` still exists (rename it to `town_admin` manually — tables are never dropped by this fix).';
}
if (util_table_exists($db, 'residentregistration')) {
    $issues[] = 'Deprecated table `residentregistration` still exists (the canonical table is `persons`).';
}
$city_admins = $db->getRecord("SELECT COUNT(*) AS c FROM account WHERE user_type = 'City_admin'");
$city_admin_count = $city_admins ? (int)$city_admins['c'] : 0;
if ($city_admin_count > 0) {
    $issues[] = "$city_admin_count account(s) still use the deprecated 'City_admin' user type.";
}
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Fix Deprecated Terminology</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="check_deprecated_terminology.php" class="btn btn-sm btn-outline-secondary"><i class="fa fa-arrow-left"></i> Back to Check</a>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>
<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <?php if (empty($issues)): ?>
            <div class="alert alert-success mb-0">No deprecated terminology issues found.</div>
        <?php else: ?>
            <div class="alert alert-warning">Deprecated terminology found (<?php echo count($issues); ?>):</div>
            <ul>
                <?php foreach ($issues as $i): ?>
                    <li><?php echo htmlspecialchars($i); ?></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($city_admin_count > 0): ?>
            <form method="post" action="fix_deprecated_terminology.php">
                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                <input type="hidden" name="action" value="apply_fixes">
                <button type="submit" class="btn btn-primary">Rename <?php echo $city_admin_count; ?> 'City_admin' Account(s) to 'town_admin'</button>
            </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include_template('global_footer'); ?>
