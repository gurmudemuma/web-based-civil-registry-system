<?php
/**
 * Change Password — verify the current password, then store the new one
 * as bcrypt via $security->hashPassword(). Created 2026-12-07: every
 * dashboard user menu linked here but the page did not exist (404).
 */
require_once 'includes/init.php';
$page_title = 'Change Password';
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
        $current = isset($_POST['current_password']) ? $_POST['current_password'] : '';
        $new = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirm = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        $row = $db->getRecord("SELECT password FROM account WHERE account_id = ?", [$user_id]);
        if (!$row || !$security->verifyPassword($current, $row['password'], $user_id)) {
            $page_error = 'Current password is incorrect.';
        } elseif ($new !== $confirm) {
            $page_error = 'New password and confirmation do not match.';
        } elseif ($new === $current) {
            $page_error = 'New password must be different from the current password.';
        } else {
            $strength_errors = $security->validatePasswordStrength($new);
            if (!empty($strength_errors)) {
                $page_error = implode(' ', $strength_errors);
            } else {
                $n = $db->execute(
                    "UPDATE account SET password = ? WHERE account_id = ?",
                    [$security->hashPassword($new), $user_id]);
                if ($n === 1) {
                    $page_success = 'Password changed successfully.';
                } elseif ($n === false) {
                    $page_error = 'Failed to change password: database error.';
                } else {
                    $page_error = 'Failed to change password: account not found.';
                }
            }
        }
    }
}
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Change Password</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="profile.php" class="btn btn-sm btn-outline-secondary"><i class="fa fa-arrow-left"></i> Back to Profile</a>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>
<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <form method="post" action="change_password.php">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                    <div class="form-group"><label>Current Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="current_password" required></div>
                    <div class="form-group"><label>New Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="new_password" required>
                        <small class="form-text text-muted">At least 8 characters, with upper- and lower-case letters, a number and a special character.</small></div>
                    <div class="form-group"><label>Confirm New Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="confirm_password" required></div>
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_template('global_footer'); ?>
