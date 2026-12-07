<?php
/**
 * Manage Kebeles — list, add, rename and delete kebeles.
 * Created 2026-12-07: town_dashboard_fallback.php linked here but the
 * page did not exist (404). Written against the canonical kebeles table
 * (kebele_id, kebele_name, town_id) — the legacy kebele_management.php
 * uses columns that do not exist (kebele_code, created_by, status) and
 * must not be copied. Town admins manage only their own town; admins
 * choose the town. A kebele with persons, records or accounts cannot be
 * deleted; the page says why instead of failing on the foreign key.
 */
require_once 'includes/init.php';
$page_title = 'Manage Kebeles';
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        $town_id = $session->isTownAdmin() ? (int)$session->getTownId() : (isset($_POST['town_id']) ? (int)$_POST['town_id'] : 0);
        if ($action === 'add_kebele') {
            $name = isset($_POST['kebele_name']) ? trim($_POST['kebele_name']) : '';
            if ($name === '' || $town_id <= 0) {
                $page_error = 'Kebele name and town are required.';
            } else {
                $exists = $db->getRecord("SELECT kebele_id FROM kebeles WHERE kebele_name = ? AND town_id = ?", [$name, $town_id]);
                if ($exists) {
                    $page_error = 'A kebele with that name already exists in this town.';
                } else {
                    $id = $db->insert('kebeles', ['kebele_name' => $name, 'town_id' => $town_id]);
                    $page_success = $id ? 'Kebele added successfully.' : 'Failed to add kebele: database error.';
                    if (!$id) $page_error = $page_success; $page_success = $id ? $page_success : '';
                }
            }
        } elseif ($action === 'rename_kebele') {
            $kid = isset($_POST['kebele_id']) ? (int)$_POST['kebele_id'] : 0;
            $name = isset($_POST['kebele_name']) ? trim($_POST['kebele_name']) : '';
            $row = $kid > 0 ? $db->getRecord("SELECT * FROM kebeles WHERE kebele_id = ?", [$kid]) : null;
            if (!$row || $name === '') {
                $page_error = 'Kebele not found or name is empty.';
            } elseif ($session->isTownAdmin() && (int)$row['town_id'] !== (int)$session->getTownId()) {
                $page_error = 'You do not have permission to edit this kebele.';
            } else {
                $n = $db->execute("UPDATE kebeles SET kebele_name = ? WHERE kebele_id = ?", [$name, $kid]);
                if ($n === 1) $page_success = 'Kebele renamed successfully.';
                elseif ($n === false) $page_error = 'Failed to rename kebele: database error.';
                else $page_error = 'Kebele could not be renamed.';
            }
        } elseif ($action === 'delete_kebele') {
            $kid = isset($_POST['kebele_id']) ? (int)$_POST['kebele_id'] : 0;
            $row = $kid > 0 ? $db->getRecord("SELECT * FROM kebeles WHERE kebele_id = ?", [$kid]) : null;
            if (!$row) {
                $page_error = 'Kebele not found.';
            } elseif ($session->isTownAdmin() && (int)$row['town_id'] !== (int)$session->getTownId()) {
                $page_error = 'You do not have permission to delete this kebele.';
            } else {
                $refs = 0;
                foreach (["SELECT COUNT(*) AS c FROM persons WHERE kebele_id = ?",
                          "SELECT COUNT(*) AS c FROM account WHERE kebele_id = ?",
                          "SELECT COUNT(*) AS c FROM birth_records WHERE kebele_id = ?",
                          "SELECT COUNT(*) AS c FROM death_records WHERE kebele_id = ?",
                          "SELECT COUNT(*) AS c FROM marriage_records WHERE kebele_id = ?",
                          "SELECT COUNT(*) AS c FROM divorce_records WHERE kebele_id = ?"] as $sql) {
                    $r = $db->getRecord($sql, [$kid]);
                    $refs += $r ? (int)$r['c'] : 0;
                }
                if ($refs > 0) {
                    $page_error = "This kebele cannot be deleted: $refs person(s), account(s) or record(s) still refer to it.";
                } else {
                    $n = $db->execute("DELETE FROM kebeles WHERE kebele_id = ?", [$kid]);
                    if ($n === 1) $page_success = 'Kebele deleted successfully.';
                    elseif ($n === false) $page_error = 'Failed to delete kebele: database error.';
                    else $page_error = 'Kebele could not be deleted.';
                }
            }
        }
    }
}

$towns = $session->isAdmin() ? $db->getRecords("SELECT town_id, town_name FROM towns ORDER BY town_name") : [];
$params = [];
$where = '';
if ($session->isTownAdmin()) {
    $where = 'WHERE k.town_id = ?';
    $params[] = $session->getTownId();
}
$kebeles = $db->getRecords(
    "SELECT k.*, t.town_name,
            (SELECT COUNT(*) FROM persons p WHERE p.kebele_id = k.kebele_id) AS person_count,
            (SELECT COUNT(*) FROM account a WHERE a.kebele_id = k.kebele_id) AS account_count
     FROM kebeles k JOIN towns t ON k.town_id = t.town_id $where ORDER BY t.town_name, k.kebele_name", $params);
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manage Kebeles</h1>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>
<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header bg-primary text-white"><h5 class="card-title mb-0">Add Kebele</h5></div>
    <div class="card-body">
        <form method="post" action="manage_kebeles.php" class="form-inline">
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
            <input type="hidden" name="action" value="add_kebele">
            <?php if ($session->isAdmin()): ?>
            <select class="form-control mr-2" name="town_id" required>
                <option value="">Select Town…</option>
                <?php foreach ($towns as $t): ?>
                <option value="<?php echo $t['town_id']; ?>"><?php echo htmlspecialchars($t['town_name']); ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <input type="text" class="form-control mr-2" name="kebele_name" placeholder="Kebele name" required>
            <button type="submit" class="btn btn-primary">Add Kebele</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light"><tr><th>Kebele</th><th>Town</th><th>Persons</th><th>Accounts</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if (empty($kebeles)): ?>
                        <tr><td colspan="5" class="text-center">No kebeles found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($kebeles as $k): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($k['kebele_name']); ?></td>
                            <td><?php echo htmlspecialchars($k['town_name']); ?></td>
                            <td><?php echo (int)$k['person_count']; ?></td>
                            <td><?php echo (int)$k['account_count']; ?></td>
                            <td>
                                <form method="post" action="manage_kebeles.php" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                    <input type="hidden" name="action" value="rename_kebele">
                                    <input type="hidden" name="kebele_id" value="<?php echo (int)$k['kebele_id']; ?>">
                                    <input type="text" name="kebele_name" value="<?php echo htmlspecialchars($k['kebele_name']); ?>" class="form-control form-control-sm d-inline" style="width:150px;" required>
                                    <button type="submit" class="btn btn-sm btn-primary">Rename</button>
                                </form>
                                <form method="post" action="manage_kebeles.php" style="display:inline;" onsubmit="return confirm('Delete this kebele? Only kebeles with no persons, accounts or records can be deleted.');">
                                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                    <input type="hidden" name="action" value="delete_kebele">
                                    <input type="hidden" name="kebele_id" value="<?php echo (int)$k['kebele_id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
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
