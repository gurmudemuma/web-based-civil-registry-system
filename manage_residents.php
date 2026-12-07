<?php
/**
 * Manage Residents — kebele admins list and add persons in their kebele.
 * Created 2026-12-07: kebele_dashboard_fallback.php linked here but the
 * page did not exist (404). Persons are inserted with canonical columns
 * only (the legacy resident_management.php inserts fname/mname/lname and
 * created_date/status columns that do not exist). Delete links go to
 * delete_resident.php, which blocks deletion of referenced persons.
 */
require_once 'includes/init.php';
require_once 'includes/record_helpers.php';
$page_title = 'Manage Residents';
if (!$session->isLoggedIn() || !$session->isKebeleAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}
$page_error = '';
$page_success = '';
$kebele_id = $session->getKebeleId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
            $id = $db->insert('persons', [
                'first_name' => $fname, 'middle_name' => $mname, 'last_name' => $lname,
                'gender' => $gender, 'date_of_birth' => $dob, 'place_of_birth' => $pob,
                'nationality' => $nationality, 'id_number' => $id_number !== '' ? $id_number : null,
                'phone' => $phone, 'email' => $email,
                'kebele_id' => $kebele_id, 'town_id' => $session->getTownId(),
                'created_by' => $session->getUserId(), 'status' => 'active',
            ]);
            if ($id) $page_success = 'Resident added successfully.';
            else { $page_error = 'Failed to add resident: database error.'; $page_success = ''; }
        }
    }
}

$persons = cvrs_list_persons($db, $session);
include_template('global_header', ['page_title' => $page_title, 'show_sidebar' => true]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manage Residents</h1>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>
<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header bg-primary text-white"><h5 class="card-title mb-0">Add Resident</h5></div>
    <div class="card-body">
        <form method="post" action="manage_residents.php">
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
            <div class="form-row">
                <div class="form-group col-md-4"><label>First Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="first_name" required></div>
                <div class="form-group col-md-4"><label>Middle Name</label>
                    <input type="text" class="form-control" name="middle_name"></div>
                <div class="form-group col-md-4"><label>Last Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="last_name" required></div>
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
                <div class="form-group col-md-3"><label>Nationality</label>
                    <input type="text" class="form-control" name="nationality" value="Ethiopian"></div>
                <div class="form-group col-md-3"><label>ID Number</label>
                    <input type="text" class="form-control" name="id_number"></div>
                <div class="form-group col-md-3"><label>Phone</label>
                    <input type="text" class="form-control" name="phone"></div>
                <div class="form-group col-md-3"><label>Email</label>
                    <input type="email" class="form-control" name="email"></div>
            </div>
            <button type="submit" class="btn btn-primary">Add Resident</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light"><tr><th>Name</th><th>Gender</th><th>Date of Birth</th><th>ID Number</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if (empty($persons)): ?>
                        <tr><td colspan="7" class="text-center">No residents found in your kebele.</td></tr>
                    <?php else: ?>
                        <?php foreach ($persons as $p): ?>
                        <tr>
                            <td><?php echo htmlspecialchars(trim($p['first_name'] . ' ' . $p['middle_name'] . ' ' . $p['last_name'])); ?></td>
                            <td><?php echo htmlspecialchars($p['gender']); ?></td>
                            <td><?php echo !empty($p['date_of_birth']) ? date('Y-m-d', strtotime($p['date_of_birth'])) : ''; ?></td>
                            <td><?php echo htmlspecialchars($p['id_number'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($p['phone'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($p['status']); ?></td>
                            <td><a href="delete_resident.php?id=<?php echo (int)$p['person_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this resident?');">Delete</a></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_template('global_footer'); ?>
