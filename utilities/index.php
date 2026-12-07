<?php
/**
 * Utility Scripts Index — lists the developer utility scripts in this
 * directory. Created 2026-12-07: ten utility scripts link here
 * ("Return to Home") but the page did not exist (404). Admin only.
 * These are maintenance tools, not part of the registration workflow.
 */
require_once __DIR__ . '/../includes/init.php';

$page_title = 'Utility Scripts';
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}
$scripts = [];
foreach (glob(__DIR__ . '/*.php') as $file) {
    $name = basename($file);
    if ($name === 'index.php') continue;
    $head = file_get_contents($file, false, null, 0, 2000);
    $desc = '';
    if (preg_match('/\*\s*(.+?)\n/', $head, $m)) $desc = trim($m[1]);
    $scripts[] = ['name' => $name, 'desc' => $desc];
}
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Utility Scripts</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="../index.php" class="btn btn-sm btn-outline-secondary"><i class="fa fa-arrow-left"></i> Back to Home</a>
    </div>
</div>

<p class="text-muted">Developer maintenance tools. Use with care — several of these scan or modify files and database tables.</p>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light"><tr><th>Script</th><th>Description</th></tr></thead>
                <tbody>
                    <?php foreach ($scripts as $s): ?>
                    <tr>
                        <td><a href="<?php echo htmlspecialchars($s['name']); ?>"><?php echo htmlspecialchars($s['name']); ?></a></td>
                        <td><?php echo htmlspecialchars($s['desc']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_template('global_footer'); ?>
