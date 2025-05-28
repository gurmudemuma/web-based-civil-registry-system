<?php
/**
 * Resident Management
 *
 * This file allows kebele admins to manage residents in their kebele.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Resident Management';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and is a kebele admin
if (!$session->isLoggedIn() || !$session->isKebeleAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$page_success = '';
$residents = [];
$kebele_id = $session->getKebeleId();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';

        if ($action === 'add_resident') {
            // Add new resident
            $fname = isset($_POST['fname']) ? trim($_POST['fname']) : '';
            $mname = isset($_POST['mname']) ? trim($_POST['mname']) : '';
            $lname = isset($_POST['lname']) ? trim($_POST['lname']) : '';
            $gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
            $date_of_birth = isset($_POST['date_of_birth']) ? trim($_POST['date_of_birth']) : '';
            $place_of_birth = isset($_POST['place_of_birth']) ? trim($_POST['place_of_birth']) : '';
            $nationality = isset($_POST['nationality']) ? trim($_POST['nationality']) : '';

            // Validate input
            if (empty($fname) || empty($lname) || empty($gender) || empty($date_of_birth) || empty($nationality)) {
                $page_error = 'All required fields must be filled.';
            } elseif (!in_array($gender, ['Male', 'Female'])) {
                $page_error = 'Invalid gender.';
            } else {
                // Insert new person
                $sql = "INSERT INTO persons (fname, mname, lname, gender, date_of_birth, place_of_birth, nationality, kebele_id, created_by, created_date, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'Active')";

                $params = [
                    $fname,
                    $mname,
                    $lname,
                    $gender,
                    $date_of_birth,
                    $place_of_birth,
                    $nationality,
                    $kebele_id,
                    $session->getUserId()
                ];

                $result = $db->execute($sql, $params);

                if ($result) {
                    $person_id = $db->lastInsertId();
                    $page_success = 'Resident added successfully.';

                    // Log activity
                    log_activity('Resident added: ' . $fname . ' ' . $lname, 'person', $person_id);

                    // Check if we need to create a user account for the resident
                    $create_account = isset($_POST['create_account']) && $_POST['create_account'] === 'yes';

                    if ($create_account) {
                        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
                        $password = isset($_POST['password']) ? trim($_POST['password']) : '';
                        $confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';
                        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
                        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';

                        // Validate input
                        if (empty($username) || empty($password) || empty($confirm_password) || empty($email)) {
                            $page_error = 'Resident added, but account creation failed. All account fields are required.';
                        } elseif ($password !== $confirm_password) {
                            $page_error = 'Resident added, but account creation failed. Passwords do not match.';
                        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $page_error = 'Resident added, but account creation failed. Invalid email format.';
                        } else {
                            // Check if username already exists
                            $sql = "SELECT * FROM account WHERE username = ?";
                            $existing_user = $db->getRecord($sql, [$username]);

                            if ($existing_user) {
                                $page_error = 'Resident added, but account creation failed. Username already exists.';
                            } else {
                                // Check if email already exists
                                $sql = "SELECT * FROM account WHERE email = ?";
                                $existing_email = $db->getRecord($sql, [$email]);

                                if ($existing_email) {
                                    $page_error = 'Resident added, but account creation failed. Email already exists.';
                                } else {
                                    // Hash password
                                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                                    // Insert new user
                                    $sql = "INSERT INTO account (username, password, fname, lname, email, phone, user_type, town_id, kebele_id, created_by, created_date, status)
                                            VALUES (?, ?, ?, ?, ?, ?, 'resident', ?, ?, ?, NOW(), 'Active')";

                                    $params = [
                                        $username,
                                        $hashed_password,
                                        $fname,
                                        $lname,
                                        $email,
                                        $phone,
                                        $session->getTownId(),
                                        $kebele_id,
                                        $session->getUserId()
                                    ];

                                    $result = $db->execute($sql, $params);

                                    if ($result) {
                                        $account_id = $db->lastInsertId();
                                        $page_success = 'Resident added and account created successfully.';

                                        // Log activity
                                        log_activity('Account created for resident: ' . $username, 'user', $account_id);
                                    } else {
                                        $page_error = 'Resident added, but account creation failed. Please try again.';
                                    }
                                }
                            }
                        }
                    }
                } else {
                    $page_error = 'Failed to add resident. Please try again.';
                }
            }
        } elseif ($action === 'edit_resident') {
            // Edit existing resident
            $person_id = isset($_POST['person_id']) ? (int)$_POST['person_id'] : 0;
            $fname = isset($_POST['fname']) ? trim($_POST['fname']) : '';
            $mname = isset($_POST['mname']) ? trim($_POST['mname']) : '';
            $lname = isset($_POST['lname']) ? trim($_POST['lname']) : '';
            $gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
            $date_of_birth = isset($_POST['date_of_birth']) ? trim($_POST['date_of_birth']) : '';
            $place_of_birth = isset($_POST['place_of_birth']) ? trim($_POST['place_of_birth']) : '';
            $nationality = isset($_POST['nationality']) ? trim($_POST['nationality']) : '';
            $status = isset($_POST['status']) ? trim($_POST['status']) : '';

            // Validate input
            if ($person_id <= 0 || empty($fname) || empty($lname) || empty($gender) || empty($date_of_birth) || empty($nationality) || empty($status)) {
                $page_error = 'All required fields must be filled.';
            } elseif (!in_array($gender, ['Male', 'Female'])) {
                $page_error = 'Invalid gender.';
            } elseif (!in_array($status, ['Active', 'Inactive'])) {
                $page_error = 'Invalid status.';
            } else {
                // Check if person exists and belongs to the kebele admin's kebele
                $sql = "SELECT * FROM persons WHERE person_id = ? AND kebele_id = ?";
                $person = $db->getRecord($sql, [$person_id, $kebele_id]);

                if (!$person) {
                    $page_error = 'Resident not found or you do not have permission to edit it.';
                } else {
                    // Update person
                    $sql = "UPDATE persons SET fname = ?, mname = ?, lname = ?, gender = ?, date_of_birth = ?, place_of_birth = ?, nationality = ?, status = ?, updated_by = ?, updated_date = NOW()
                            WHERE person_id = ? AND kebele_id = ?";

                    $params = [
                        $fname,
                        $mname,
                        $lname,
                        $gender,
                        $date_of_birth,
                        $place_of_birth,
                        $nationality,
                        $status,
                        $session->getUserId(),
                        $person_id,
                        $kebele_id
                    ];

                    $result = $db->execute($sql, $params);

                    if ($result) {
                        $page_success = 'Resident updated successfully.';

                        // Log activity
                        log_activity('Resident updated: ' . $fname . ' ' . $lname, 'person', $person_id);
                    } else {
                        $page_error = 'Failed to update resident. Please try again.';
                    }
                }
            }
        } elseif ($action === 'delete_resident') {
            // Delete resident
            $person_id = isset($_POST['person_id']) ? (int)$_POST['person_id'] : 0;

            // Validate input
            if ($person_id <= 0) {
                $page_error = 'Invalid resident ID.';
            } else {
                // Check if person exists and belongs to the kebele admin's kebele
                $sql = "SELECT * FROM persons WHERE person_id = ? AND kebele_id = ?";
                $person = $db->getRecord($sql, [$person_id, $kebele_id]);

                if (!$person) {
                    $page_error = 'Resident not found or you do not have permission to delete it.';
                } else {
                    // Check if person has any associated records
                    $sql = "SELECT COUNT(*) as count FROM birth_records WHERE person_id = ? OR father_id = ? OR mother_id = ?";
                    $birth_count = $db->getRecord($sql, [$person_id, $person_id, $person_id])['count'];

                    $sql = "SELECT COUNT(*) as count FROM death_records WHERE person_id = ?";
                    $death_count = $db->getRecord($sql, [$person_id])['count'];

                    $sql = "SELECT COUNT(*) as count FROM marriage_records WHERE husband_id = ? OR wife_id = ?";
                    $marriage_count = $db->getRecord($sql, [$person_id, $person_id])['count'];

                    $total_count = $birth_count + $death_count + $marriage_count;

                    if ($total_count > 0) {
                        $page_error = 'Cannot delete resident because they have associated records. Please deactivate them instead.';
                    } else {
                        // Delete person
                        $sql = "DELETE FROM persons WHERE person_id = ? AND kebele_id = ?";
                        $result = $db->execute($sql, [$person_id, $kebele_id]);

                        if ($result) {
                            $page_success = 'Resident deleted successfully.';

                            // Log activity
                            log_activity('Resident deleted: ' . $person['fname'] . ' ' . $person['lname'], 'person', $person_id);
                        } else {
                            $page_error = 'Failed to delete resident. Please try again.';
                        }
                    }
                }
            }
        }
    }
}

// Get residents in the kebele
$sql = "SELECT * FROM persons WHERE kebele_id = ? ORDER BY fname, lname";
$residents = $db->getRecords($sql, [$kebele_id]);

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addResidentModal">
            <i class="fa fa-plus"></i> Add Resident
        </button>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<!-- Resident List -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Resident List</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Gender</th>
                        <th>Date of Birth</th>
                        <th>Nationality</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($residents)): ?>
                        <tr>
                            <td colspan="6" class="text-center">No residents found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($residents as $resident): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($resident['fname'] . ' ' . $resident['mname'] . ' ' . $resident['lname']); ?></td>
                                <td><?php echo htmlspecialchars($resident['gender']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($resident['date_of_birth'])); ?></td>
                                <td><?php echo htmlspecialchars($resident['nationality']); ?></td>
                                <td>
                                    <?php if ($resident['status'] === 'Active'): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#editResidentModal<?php echo $resident['person_id']; ?>">
                                        <i class="fa fa-edit"></i> Edit
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" data-toggle="modal" data-target="#deleteResidentModal<?php echo $resident['person_id']; ?>">
                                        <i class="fa fa-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>

                            <!-- Edit Resident Modal -->
                            <div class="modal fade" id="editResidentModal<?php echo $resident['person_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="editResidentModalLabel<?php echo $resident['person_id']; ?>" aria-hidden="true">
                                <div class="modal-dialog modal-lg" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header bg-info text-white">
                                            <h5 class="modal-title" id="editResidentModalLabel<?php echo $resident['person_id']; ?>">Edit Resident</h5>
                                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                            <input type="hidden" name="action" value="edit_resident">
                                            <input type="hidden" name="person_id" value="<?php echo $resident['person_id']; ?>">

                                            <div class="modal-body">
                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <div class="form-group">
                                                            <label for="fname<?php echo $resident['person_id']; ?>">First Name <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control" id="fname<?php echo $resident['person_id']; ?>" name="fname" value="<?php echo htmlspecialchars($resident['fname']); ?>" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="form-group">
                                                            <label for="mname<?php echo $resident['person_id']; ?>">Middle Name</label>
                                                            <input type="text" class="form-control" id="mname<?php echo $resident['person_id']; ?>" name="mname" value="<?php echo htmlspecialchars($resident['mname'] ?? ''); ?>">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="form-group">
                                                            <label for="lname<?php echo $resident['person_id']; ?>">Last Name <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control" id="lname<?php echo $resident['person_id']; ?>" name="lname" value="<?php echo htmlspecialchars($resident['lname']); ?>" required>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <div class="form-group">
                                                            <label for="gender<?php echo $resident['person_id']; ?>">Gender <span class="text-danger">*</span></label>
                                                            <select class="form-control" id="gender<?php echo $resident['person_id']; ?>" name="gender" required>
                                                                <option value="Male" <?php echo $resident['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                                                <option value="Female" <?php echo $resident['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="form-group">
                                                            <label for="date_of_birth<?php echo $resident['person_id']; ?>">Date of Birth <span class="text-danger">*</span></label>
                                                            <input type="date" class="form-control" id="date_of_birth<?php echo $resident['person_id']; ?>" name="date_of_birth" value="<?php echo date('Y-m-d', strtotime($resident['date_of_birth'])); ?>" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="form-group">
                                                            <label for="nationality<?php echo $resident['person_id']; ?>">Nationality <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control" id="nationality<?php echo $resident['person_id']; ?>" name="nationality" value="<?php echo htmlspecialchars($resident['nationality']); ?>" required>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="place_of_birth<?php echo $resident['person_id']; ?>">Place of Birth</label>
                                                            <input type="text" class="form-control" id="place_of_birth<?php echo $resident['person_id']; ?>" name="place_of_birth" value="<?php echo htmlspecialchars($resident['place_of_birth'] ?? ''); ?>">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="status<?php echo $resident['person_id']; ?>">Status <span class="text-danger">*</span></label>
                                                            <select class="form-control" id="status<?php echo $resident['person_id']; ?>" name="status" required>
                                                                <option value="Active" <?php echo $resident['status'] === 'Active' ? 'selected' : ''; ?>>Active</option>
                                                                <option value="Inactive" <?php echo $resident['status'] === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-info">Update Resident</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Delete Resident Modal -->
                            <div class="modal fade" id="deleteResidentModal<?php echo $resident['person_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="deleteResidentModalLabel<?php echo $resident['person_id']; ?>" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title" id="deleteResidentModalLabel<?php echo $resident['person_id']; ?>">Delete Resident</h5>
                                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                            <input type="hidden" name="action" value="delete_resident">
                                            <input type="hidden" name="person_id" value="<?php echo $resident['person_id']; ?>">

                                            <div class="modal-body">
                                                <div class="alert alert-danger">
                                                    <i class="fa fa-exclamation-triangle"></i> Warning! You are about to delete the resident <strong><?php echo htmlspecialchars($resident['fname'] . ' ' . $resident['lname']); ?></strong>.
                                                </div>
                                                <p>This action cannot be undone. Are you sure you want to proceed?</p>
                                                <p><strong>Note:</strong> Residents with associated records cannot be deleted. You can deactivate them instead.</p>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger">Delete Resident</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Resident Modal -->
<div class="modal fade" id="addResidentModal" tabindex="-1" role="dialog" aria-labelledby="addResidentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addResidentModalLabel">Add New Resident</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                <input type="hidden" name="action" value="add_resident">

                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="fname">First Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="fname" name="fname" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="mname">Middle Name</label>
                                <input type="text" class="form-control" id="mname" name="mname">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="lname">Last Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="lname" name="lname" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="gender">Gender <span class="text-danger">*</span></label>
                                <select class="form-control" id="gender" name="gender" required>
                                    <option value="">-- Select Gender --</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="date_of_birth">Date of Birth <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="nationality">Nationality <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nationality" name="nationality" value="Ethiopian" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="place_of_birth">Place of Birth</label>
                                <input type="text" class="form-control" id="place_of_birth" name="place_of_birth">
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="create_account" name="create_account" value="yes">
                            <label class="custom-control-label" for="create_account">Create user account for this resident</label>
                        </div>
                    </div>

                    <div id="account_details" style="display: none;">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="username">Username <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="username" name="username">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="password">Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="password" name="password">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="confirm_password">Confirm Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="phone">Phone</label>
                                    <input type="text" class="form-control" id="phone" name="phone">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Resident</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>

<script>
$(document).ready(function() {
    // Toggle account details section
    $('#create_account').change(function() {
        if ($(this).is(':checked')) {
            $('#account_details').slideDown();
            $('#username, #email, #password, #confirm_password').attr('required', true);
        } else {
            $('#account_details').slideUp();
            $('#username, #email, #password, #confirm_password').removeAttr('required');
        }
    });
});
</script>
