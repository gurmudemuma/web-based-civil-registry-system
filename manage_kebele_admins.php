<?php
/**
 * Manage Kebele Admins — list, create and activate/deactivate kebele-admin
 * accounts. Created 2026-12-07: town_dashboard_fallback.php linked here
 * but the page did not exist (404). Town admins manage only kebele admins
 * in their own town; system admins manage all towns. New accounts are
 * created with bcrypt passwords via $security->hashPassword() and only
 * canonical account columns (no created_by / status columns — the table
 * has is_active instead, which the legacy user_management.php gets wrong).
 */
require_once 'includes/init.php';
$page_title = 'Manage Kebele Admins';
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
        if ($action === 'add_kebele_admin') {
            $username = isset($_POST['username']) ? trim($_POST['username']) : '';
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            $fname = isset($_POST['fname']) ? trim($_POST['fname']) : '';
            $lname = isset($_POST['lname']) ? trim($_POST['lname']) : '';
            $email = isset($_POST['email']) ? trim($_POST['email']) : '';
            $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
            $kebele_id = isset($_POST['kebele_id']) ? (int)$_POST['kebele_id'] : 0;
            $kebele = $kebele_id > 0 ? $db->getRecord("SELECT * FROM kebeles WHERE kebele_id = ?", [$kebele_id]) : null;
            if ($username === '' || $password === '' || $fname === '' || $lname === '' || $email === '' || !$kebele) {
                $page_error = 'All fields and a valid kebele are required.';
            } elseif ($session->isTownAdmin() && (int)$kebele['town_id'] !== (int)$session->getTownId()) {
                $page_error = 'You can only create kebele admins in your own town.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $page_error = 'Please enter a valid email address.';
            } elseif ($db->getRecord("SELECT account_id FROM account WHERE username = ?", [$username])) {
                $page_error = 'That username is already taken.';
            } elseif (!empty($security->validatePasswordStrength($password))) {
                $page_error = implode(' ', $security->validatePasswordStrength($password));
            } else {
                $id = $db->insert('account', [
                    'username' => $username, 'password' => $security->hashPassword($password),
                    'user_type' => 'kebele_admin', 'fname' => $fname, 'lname' => $lname,
                    'email' => $email, 'phone' => $phone,
                    'kebele_id' => $kebele_id, 'town_id' => (int)$kebele['town_id'], 'is_active' => 1,
                ]);
                if ($id) $page_success = 'Kebele admin account created successfully.';
                else { $page_error = 'Failed to create account: database error.'; $page_success = ''; }
            }
        } elseif ($action === 'toggle_active') {
            $aid = isset($_POST['account_id']) ? (int)$_POST['account_id'] : 0;
            $row = $aid > 0 ? $db->getRecord("SELECT * FROM account WHERE account_id = ? AND user_type = 'kebele_admin'", [$aid]) : null;
            if (!$row) {
                $page_error = 'Kebele admin not found.';
            } elseif ($session->isTownAdmin() && (int)$row['town_id'] !== (int)$session->getTownId()) {
                $page_error = 'You do not have permission to change this account.';
            } else {
                $n = $db->execute("UPDATE account SET is_active = ? WHERE account_id = ?", [(int)$row['is_active'] ? 0 : 1, $aid]);
                if ($n === 1) $page_success = 'Account status updated.';
                elseif ($n === false) $page_error = 'Failed to update account: database error.';
                else $page_error = 'Account could not be updated.';
            }
        }
    }
}

$params = [];
$where = "WHERE a.user_type = 'kebele_admin'";
if ($session->isTownAdmin()) {
    $where .= " AND a.town_id = ?";
    $params[] = $session->getTownId();
}
$admins = $db->getRecords(
    "SELECT a.*, k.kebele_name, t.town_name FROM account a
     LEFT JOIN kebeles k ON a.kebele_id = k.kebele_id
     LEFT JOIN towns t ON a.town_id = t.town_id $where ORDER BY t.town_name, k.kebele_name, a.username", $params);
$kebeles = $session->isTownAdmin()
    ? $db->getRecords("SELECT kebele_id, kebele_name FROM kebeles WHERE town_id = ? ORDER BY kebele_name", [$session->getTownId()])
    : $db->getRecords("SELECT k.kebele_id, k.kebele_name, t.town_name FROM kebeles k JOIN towns t ON k.town_id = t.town_id ORDER BY t.town_name, k.kebele_name");
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manage Kebele Admins</h1>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>
<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header bg-primary text-white"><h5 class="card-title mb-0">Add Kebele Admin</h5></div>
    <div class="card-body">
        <form method="post" action="manage_kebele_admins.php">
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
            <input type="hidden" name="action" value="add_kebele_admin">
            <div class="form-row">
                <div class="form-group col-md-3"><label>Username <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="username" required></div>
                <div class="form-group col-md-3"><label>Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" name="password" required>
                    <small class="form-text text-muted">8+ chars, upper/lowercase, number, special character.</small></div>
                <div class="form-group col-md-3"><label>First Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="fname" required></div>
                <div class="form-group col-md-3"><label>Last Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="lname" required></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-4"><label>Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" name="email" required></div>
                <div class="form-group col-md-4"><label>Phone</label>
                    <input type="text" class="form-control" name="phone"></div>
                <div class="form-group col-md-4"><label>Kebele <span class="text-danger">*</span></label>
                    <select class="form-control" name="kebele_id" required>
                        <option value="">Select Kebele…</option>
                        <?php foreach ($kebeles as $k): ?>
                        <option value="<?php echo $k['kebele_id']; ?>"><?php echo htmlspecialchars($k['kebele_name'] . (isset($k['town_name']) ? ' (' . $k['town_name'] . ')' : '')); ?></option>
                        <?php endforeach; ?>
                    </select></div>
            </div>
            <button type="submit" class="btn btn-primary">Create Kebele Admin</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light"><tr><th>Username</th><th>Name</th><th>Email</th><th>Kebele</th><th>Town</th><th>Active</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if (empty($admins)): ?>
                        <tr><td colspan="7" class="text-center">No kebele admins found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($admins as $a): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($a['username']); ?></td>
                            <td><?php echo htmlspecialchars(trim($a['fname'] . ' ' . $a['lname'])); ?></td>
                            <td><?php echo htmlspecialchars($a['email']); ?></td>
                            <td><?php echo htmlspecialchars($a['kebele_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($a['town_name'] ?? ''); ?></td>
                            <td><?php echo (int)$a['is_active'] ? 'Yes' : 'No'; ?></td>
                            <td>
                                <form method="post" action="manage_kebele_admins.php" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                    <input type="hidden" name="action" value="toggle_active">
                                    <input type="hidden" name="account_id" value="<?php echo (int)$a['account_id']; ?>">
                                    <button type="submit" class="btn btn-sm <?php echo (int)$a['is_active'] ? 'btn-warning' : 'btn-success'; ?>">
                                        <?php echo (int)$a['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </button>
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
