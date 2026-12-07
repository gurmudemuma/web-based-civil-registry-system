<?php
/**
 * Shared registration-list renderer (built 2026-12-07).
 *
 * The calling page sets, before including this file:
 *   $LIST_MODE   'all' | 'approved' | 'rejected' | 'verified'
 *   $LIST_TITLE  heading shown on the page
 *   $BACK_LINK   where the Back button goes
 *   $SHOW_ACTIONS (optional) show Verify/Approve/Reject buttons (pending_approvals.php)
 *   $RESIDENT_ONLY (optional) restrict to the resident's own records
 *   $page_error / $page_success (optional) messages to show
 * Auth + role gate live in the calling page; scope is enforced inside
 * cvrs_list_records() (includes/record_helpers.php).
 */
require_once __DIR__ . '/record_helpers.php';

$status_map = ['all' => null, 'approved' => 'Approved', 'rejected' => 'Rejected', 'verified' => 'Verified'];
$status_filter = $status_map[$LIST_MODE] ?? null;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$rows = [];
$only_type = $GLOBALS['cvrs_only_type'] ?? null;
foreach (cvrs_record_types() as $type => $cfg) {
    if ($only_type !== null && $type !== $only_type) continue;
    foreach (cvrs_list_records($db, $session, $type, $status_filter, $search, !empty($RESIDENT_ONLY)) as $row) {
        $row['event_type'] = $cfg['label'];
        $row['view_page'] = $cfg['view'];
        $row['record_type'] = $type;
        $rows[] = $row;
    }
}
usort($rows, function ($a, $b) {
    $c = strcmp($b['registration_date'] ?? '', $a['registration_date'] ?? '');
    return $c !== 0 ? $c : ((int)$b['pk'] - (int)$a['pk']);
});

include_template('global_header', [
    'page_title' => $LIST_TITLE,
    'show_sidebar' => true,
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($LIST_TITLE); ?></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="<?php echo htmlspecialchars($BACK_LINK); ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-arrow-left"></i> Back
            </a>
            <?php if ($LIST_MODE === 'all'): ?>
            <a href="export.php?type=all" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-download"></i> Export All (CSV)
            </a>
            <?php endif; ?>
        </div>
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
        <form method="get" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="form-inline">
            <div class="form-group mb-2 mr-2">
                <input type="text" class="form-control" name="search" placeholder="Search name or registration number"
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <button type="submit" class="btn btn-primary mb-2">Search</button>
            <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="btn btn-secondary mb-2 ml-2">Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Type</th><th>Registration Number</th><th>Name</th><th>Event Date</th>
                        <th>Registration Date</th><th>Status</th><th>Kebele</th><th>Town</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="9" class="text-center">No records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['event_type']); ?></td>
                            <td><?php echo htmlspecialchars($row['registration_number']); ?></td>
                            <td><?php echo htmlspecialchars($row['name_display']); ?></td>
                            <td><?php echo !empty($row['event_date']) ? date('Y-m-d', strtotime($row['event_date'])) : ''; ?></td>
                            <td><?php echo !empty($row['registration_date']) ? date('Y-m-d', strtotime($row['registration_date'])) : ''; ?></td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                            <td><?php echo htmlspecialchars($row['kebele_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['town_name'] ?? ''); ?></td>
                            <td>
                                <a href="<?php echo htmlspecialchars($row['view_page']); ?>?id=<?php echo (int)$row['pk']; ?>" class="btn btn-sm btn-info">
                                    <i class="fa fa-eye"></i> View
                                </a>
                                <?php if (!empty($SHOW_ACTIONS) && ($session->isAdmin() || $session->isTownAdmin())): ?>
                                <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" style="display:inline;" onsubmit="return confirm('Approve this <?php echo htmlspecialchars($row['event_type']); ?> record?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="record_type" value="<?php echo htmlspecialchars($row['record_type']); ?>">
                                    <input type="hidden" name="record_id" value="<?php echo (int)$row['pk']; ?>">
                                    <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                </form>
                                <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" style="display:inline;" onsubmit="return confirm('Reject this <?php echo htmlspecialchars($row['event_type']); ?> record?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="record_type" value="<?php echo htmlspecialchars($row['record_type']); ?>">
                                    <input type="hidden" name="record_id" value="<?php echo (int)$row['pk']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Reject</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_template('global_footer'); ?>
