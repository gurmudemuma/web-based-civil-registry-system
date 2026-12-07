<?php
/**
 * Residents — persons registered in the system, in the caller's scope.
 * Created 2026-12-07: town_dashboard.php and kebele_dashboard.php linked here
 * but the page did not exist (404). This is the working replacement for the
 * legacy view_residents.php, which queries the pre-canonical
 * residentregistration table and renders no rows; residents.php queries the
 * canonical persons table. Delete links go to delete_resident.php, which
 * refuses to delete a person referenced by any record.
 */
require_once 'includes/init.php';
require_once 'includes/record_helpers.php';
$page_title = 'Residents';
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin() && !$session->isKebeleAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$persons = cvrs_list_persons($db, $session, $search);
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Residents</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="manage_residents.php" class="btn btn-sm btn-outline-primary"><i class="fa fa-plus"></i> Manage Residents</a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="residents.php" class="form-inline">
            <input type="text" class="form-control mr-2" name="search" placeholder="Search name or ID number" value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary">Search</button>
            <a href="residents.php" class="btn btn-secondary ml-2">Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light">
                    <tr><th>Name</th><th>Gender</th><th>Date of Birth</th><th>ID Number</th><th>Phone</th><th>Kebele</th><th>Town</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($persons)): ?>
                        <tr><td colspan="9" class="text-center">No residents found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($persons as $p): ?>
                        <tr>
                            <td><?php echo htmlspecialchars(trim($p['first_name'] . ' ' . $p['middle_name'] . ' ' . $p['last_name'])); ?></td>
                            <td><?php echo htmlspecialchars($p['gender']); ?></td>
                            <td><?php echo !empty($p['date_of_birth']) ? date('Y-m-d', strtotime($p['date_of_birth'])) : ''; ?></td>
                            <td><?php echo htmlspecialchars($p['id_number'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($p['phone'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($p['kebele_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($p['town_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($p['status']); ?></td>
                            <td>
                                <a href="delete_resident.php?id=<?php echo (int)$p['person_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this resident?');">Delete</a>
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
