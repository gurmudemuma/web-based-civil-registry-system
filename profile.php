<?php
/**
 * Profile — view and edit your own account details.
 * Created 2026-12-07: every dashboard user menu linked here but the page
 * did not exist (404). Only the logged-in user's own row is ever read or
 * written; role, town and kebele are shown read-only (an admin changes
 * those in user_management.php).
 */
require_once 'includes/init.php';
$page_title = 'My Profile';
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}
$page_error = '';
$page_success = '';
$user_id = $session->getUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $fname = isset($_POST['fname']) ? trim($_POST['fname']) : '';
        $lname = isset($_POST['lname']) ? trim($_POST['lname']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
        if ($fname === '' || $lname === '' || $email === '') {
            $page_error = 'First name, last name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $page_error = 'Please enter a valid email address.';
        } else {
            $n = $db->execute(
                "UPDATE account SET fname = ?, lname = ?, email = ?, phone = ? WHERE account_id = ?",
                [$fname, $lname, $email, $phone, $user_id]);
            if ($n === 1) {
                $page_success = 'Profile updated successfully.';
            } elseif ($n === false) {
                $page_error = 'Failed to update profile: database error.';
            } else {
                $page_success = 'Profile saved (no changes made).';
            }
        }
    }
}

$user = $db->getRecord(
    "SELECT a.*, k.kebele_name, t.town_name FROM account a
     LEFT JOIN kebeles k ON a.kebele_id = k.kebele_id
     LEFT JOIN towns t ON a.town_id = t.town_id WHERE a.account_id = ?",
    [$user_id]);
if (!$user) {
    redirect('login_page.php?msg=unauthorized');
}
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">My Profile</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="change_password.php" class="btn btn-sm btn-outline-secondary"><i class="fa fa-lock"></i> Change Password</a>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>
<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white"><h5 class="card-title mb-0">Account Details</h5></div>
            <div class="card-body">
                <form method="post" action="profile.php">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                    <div class="form-group"><label>Username</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled></div>
                    <div class="form-group"><label>First Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="fname" value="<?php echo htmlspecialchars($user['fname']); ?>" required></div>
                    <div class="form-group"><label>Last Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="lname" value="<?php echo htmlspecialchars($user['lname']); ?>" required></div>
                    <div class="form-group"><label>Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required></div>
                    <div class="form-group"><label>Phone</label>
                        <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"></div>
                    <button type="submit" class="btn btn-primary">Save Profile</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white"><h5 class="card-title mb-0">Role &amp; Assignment</h5></div>
            <div class="card-body">
                <p><strong>Role:</strong> <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $user['user_type']))); ?></p>
                <p><strong>Town:</strong> <?php echo htmlspecialchars($user['town_name'] ?? '—'); ?></p>
                <p><strong>Kebele:</strong> <?php echo htmlspecialchars($user['kebele_name'] ?? '—'); ?></p>
                <p><strong>Member since:</strong> <?php echo !empty($user['created_at']) ? date('Y-m-d', strtotime($user['created_at'])) : '—'; ?></p>
                <p><strong>Last login:</strong> <?php echo !empty($user['last_login']) ? date('Y-m-d H:i', strtotime($user['last_login'])) : '—'; ?></p>
            </div>
        </div>
    </div>
</div>

<?php include_template('global_footer'); ?>
