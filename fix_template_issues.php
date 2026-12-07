<?php
/**
 * Fix Template Issues — run from system_diagnostics.php when it finds
 * template problems. Created 2026-12-07: the diagnostics page linked here
 * but the page did not exist (404). Checks that the shared templates exist
 * and that every page linked from the global header/footer actually exists
 * in the webroot (a template link is resolved from the requesting page,
 * which lives in the webroot). There is no safe automatic fix for a
 * missing template file — the page lists exactly what is broken so it can
 * be restored — but after the 2026-12-07 missing-pages round this check
 * should report zero issues.
 */
require_once 'includes/init.php';
$page_title = 'Fix Template Issues';
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}
$issues = [];
$templates = ['templates/global_header.php', 'templates/global_footer.php', 'templates/form_template.php'];
foreach ($templates as $t) {
    if (!file_exists($t)) $issues[] = "Missing template file: $t";
}
$checked = 0;
foreach (['templates/global_header.php', 'templates/global_footer.php'] as $tpl) {
    if (!file_exists($tpl)) continue;
    $html = file_get_contents($tpl);
    if (preg_match_all('/(?:href|action)\s*=\s*["\']([^"\']+\.php[^"\']*)["\']/', $html, $m)) {
        foreach ($m[1] as $url) {
            if (strpos($url, 'http') === 0 || strpos($url, '#') === 0) continue;
            $target = strtok($url, '?#');
            $checked++;
            if (!file_exists($target)) $issues[] = "Template $tpl links to missing page: $target";
        }
    }
}
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Fix Template Issues</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="system_diagnostics.php" class="btn btn-sm btn-outline-secondary"><i class="fa fa-arrow-left"></i> Back to Diagnostics</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <p>Checked <?php echo count($templates); ?> template files and <?php echo $checked; ?> links in the global header and footer.</p>
        <?php if (empty($issues)): ?>
            <div class="alert alert-success mb-0">No template issues found: all templates exist and every page they link to exists.</div>
        <?php else: ?>
            <div class="alert alert-danger">Template issues found (<?php echo count($issues); ?>):</div>
            <ul>
                <?php foreach ($issues as $i): ?>
                    <li><?php echo htmlspecialchars($i); ?></li>
                <?php endforeach; ?>
            </ul>
            <p class="text-muted">There is no safe automatic fix for a missing template or page file — restore the file from the repository or rebuild the missing page, then re-run this check.</p>
        <?php endif; ?>
    </div>
</div>

<?php include_template('global_footer'); ?>
