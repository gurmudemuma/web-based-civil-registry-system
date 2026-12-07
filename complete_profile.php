<?php
/**
 * Complete Profile — for residents with no persons row yet.
 * resident_dashboard.php shows "Your profile is incomplete" when there is
 * no persons row with created_by = the resident's account id, and links
 * here. This page creates that persons row (canonical columns only); if
 * one already exists it shows it and links to the profile instead.
 * Created 2026-12-07: the link existed but the page did not (404).
 */
require_once 'includes/init.php';
require_once 'includes/record_helpers.php';
$page_title = 'Complete Profile';
if (!$session->isLoggedIn() || !$session->isResident()) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';
$user_id = $session->getUserId();
$user = $db->getRecord("SELECT * FROM account WHERE account_id = ?", [$user_id]);
$person_id = cvrs_person_id_for_user($db, $user_id);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $person_id === null) {
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $fname = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
        $mname = isset($_POST['middle_name']) ? trim($_POST['middle_name']) : '';
        $lname = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
        $gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
        $dob = isset($_POST['date_of_birth']) ? trim($_POST['date_of_birth']) : '';
        $pob = isset($_POST['place_of_birth']) ? trim($_POST['place_of_birth']) : '';
        $nationality = isset($_POST['nationality']) ? trim($_POST['nationality']) : '';
        $id_number = isset($_POST['id_number']) ? trim($_POST['id_number']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        if ($fname === '' || $lname === '' || $gender === '' || $dob === '') {
            $page_error = 'First name, last name, gender and date of birth are required.';
        } elseif (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
            $page_error = 'Invalid gender.';
        } else {
            $new_id = $db->insert('persons', [
                'first_name' => $fname, 'middle_name' => $mname, 'last_name' => $lname,
                'gender' => $gender, 'date_of_birth' => $dob, 'place_of_birth' => $pob,
                'nationality' => $nationality, 'id_number' => $id_number !== '' ? $id_number : null,
                'phone' => $phone, 'email' => $email,
                'kebele_id' => $user['kebele_id'], 'town_id' => $user['town_id'],
                'created_by' => $user_id, 'status' => 'active',
            ]);
            if ($new_id) {
                $person_id = (int)$new_id;
                $page_success = 'Profile completed successfully. Your details are now linked to your account.';
            } else {
                $page_error = 'Failed to save your profile: database error.';
            }
        }
    }
}

$person = null;
if ($person_id !== null) {
    $person = $db->getRecord(
        "SELECT p.*, k.kebele_name, t.town_name FROM persons p
         LEFT JOIN kebeles k ON p.kebele_id = k.kebele_id
         LEFT JOIN towns t ON p.town_id = t.town_id WHERE p.person_id = ?",
        [$person_id]);
}
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Complete Profile</h1>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>
<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<?php if ($person): ?>
    <div class="alert alert-success">Your profile is complete — your details are linked to your account.</div>
    <div class="card"><div class="card-body">
        <p><strong>Name:</strong> <?php echo htmlspecialchars(trim($person['first_name'] . ' ' . $person['middle_name'] . ' ' . $person['last_name'])); ?></p>
        <p><strong>Gender:</strong> <?php echo htmlspecialchars($person['gender']); ?></p>
        <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($person['date_of_birth']); ?></p>
        <p><strong>Place of Birth:</strong> <?php echo htmlspecialchars($person['place_of_birth'] ?? ''); ?></p>
        <p><strong>Nationality:</strong> <?php echo htmlspecialchars($person['nationality'] ?? ''); ?></p>
        <p><strong>ID Number:</strong> <?php echo htmlspecialchars($person['id_number'] ?? ''); ?></p>
        <p><strong>Kebele:</strong> <?php echo htmlspecialchars($person['kebele_name'] ?? ''); ?>, <strong>Town:</strong> <?php echo htmlspecialchars($person['town_name'] ?? ''); ?></p>
        <a href="resident_dashboard.php" class="btn btn-primary">Back to Dashboard</a>
        <a href="profile.php" class="btn btn-secondary">My Account Profile</a>
    </div></div>
<?php else: ?>
    <p class="text-muted">Your account has no personal details linked to it yet. Fill in the form below — your kebele and town are taken from your account.</p>
    <div class="card"><div class="card-body">
        <form method="post" action="complete_profile.php">
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
            <div class="form-row">
                <div class="form-group col-md-4"><label>First Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($user['fname'] ?? ''); ?>" required></div>
                <div class="form-group col-md-4"><label>Middle Name</label>
                    <input type="text" class="form-control" name="middle_name"></div>
                <div class="form-group col-md-4"><label>Last Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($user['lname'] ?? ''); ?>" required></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-4"><label>Gender <span class="text-danger">*</span></label>
                    <select class="form-control" name="gender" required>
                        <option value="">Select…</option><option>Male</option><option>Female</option><option>Other</option>
                    </select></div>
                <div class="form-group col-md-4"><label>Date of Birth <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" name="date_of_birth" required></div>
                <div class="form-group col-md-4"><label>Place of Birth</label>
                    <input type="text" class="form-control" name="place_of_birth"></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-4"><label>Nationality</label>
                    <input type="text" class="form-control" name="nationality" value="Ethiopian"></div>
                <div class="form-group col-md-4"><label>ID Number</label>
                    <input type="text" class="form-control" name="id_number"></div>
                <div class="form-group col-md-4"><label>Phone</label>
                    <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"></div>
            </div>
            <div class="form-group"><label>Email</label>
                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"></div>
            <button type="submit" class="btn btn-primary">Save My Details</button>
        </form>
    </div></div>
<?php endif; ?>

<?php include_template('global_footer'); ?>
