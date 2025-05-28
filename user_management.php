<?php
/**
 * User Management
 *
 * This file allows administrators to manage users in the system.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'User Management';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and has appropriate permissions
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$page_success = '';
$users = [];
$towns = [];
$kebeles = [];
$user_types = ['admin', 'town_admin', 'kebele_admin', 'resident'];

// Get towns for dropdown
if ($session->isAdmin()) {
    $sql = "SELECT * FROM towns ORDER BY town_name";
    $towns = $db->getRecords($sql);
}

// Get kebeles for dropdown (if town admin)
if ($session->isTownAdmin()) {
    $sql = "SELECT * FROM kebeles WHERE town_id = ? ORDER BY kebele_name";
    $kebeles = $db->getRecords($sql, [$session->getTownId()]);
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';

        if ($action === 'add_user') {
            // Add new user
            $username = isset($_POST['username']) ? trim($_POST['username']) : '';
            $password = isset($_POST['password']) ? trim($_POST['password']) : '';
            $confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';
            $fname = isset($_POST['fname']) ? trim($_POST['fname']) : '';
            $lname = isset($_POST['lname']) ? trim($_POST['lname']) : '';
            $email = isset($_POST['email']) ? trim($_POST['email']) : '';
            $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
            $user_type = isset($_POST['user_type']) ? trim($_POST['user_type']) : '';
            $town_id = isset($_POST['town_id']) ? (int)$_POST['town_id'] : 0;
            $kebele_id = isset($_POST['kebele_id']) ? (int)$_POST['kebele_id'] : 0;

            // Validate input
            if (empty($username) || empty($password) || empty($confirm_password) || empty($fname) || empty($lname) || empty($email) || empty($user_type)) {
                $page_error = 'All required fields must be filled.';
            } elseif (!preg_match('/^[A-Za-z0-9_\-\.]+$/', $username)) {
                $page_error = 'Username should contain only letters, numbers, underscores, hyphens, and periods.';
            } elseif (strlen($password) < 6) {
                $page_error = 'Password must be at least 6 characters long.';
            } elseif ($password !== $confirm_password) {
                $page_error = 'Passwords do not match.';
            } elseif (!preg_match('/^[A-Za-z\s\-\.]+$/', $fname)) {
                $page_error = 'First name should contain only letters, spaces, hyphens, and periods.';
            } elseif (!preg_match('/^[A-Za-z\s\-\.]+$/', $lname)) {
                $page_error = 'Last name should contain only letters, spaces, hyphens, and periods.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $page_error = 'Invalid email format.';
            } elseif (!empty($phone) && !preg_match('/^(\+\d{1,3})?[\s\-]?\d{9,15}$/', $phone)) {
                $page_error = 'Phone number format is invalid. Please use a valid format (e.g., +251912345678 or 0912345678).';
            } elseif (!in_array($user_type, $user_types)) {
                $page_error = 'Invalid user type.';
            } else {
                // Check if username already exists
                $sql = "SELECT * FROM account WHERE username = ?";
                $existing_user = $db->getRecord($sql, [$username]);

                if ($existing_user) {
                    $page_error = 'Username already exists. Please choose a different username.';
                } else {
                    // Check if email already exists
                    $sql = "SELECT * FROM account WHERE email = ?";
                    $existing_email = $db->getRecord($sql, [$email]);

                    if ($existing_email) {
                        $page_error = 'Email already exists. Please choose a different email.';
                    } else {
                        // Validate town and kebele based on user type
                        if (($user_type === 'town_admin' || $user_type === 'kebele_admin') && $town_id <= 0) {
                            $page_error = 'Town is required for Town Admin and Kebele Admin users.';
                        } elseif ($user_type === 'kebele_admin' && $kebele_id <= 0) {
                            $page_error = 'Kebele is required for Kebele Admin users.';
                        } else {
                            // Hash password
                            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                            // Insert new user using Database class's insert method
                            $userData = [
                                'username' => $username,
                                'password' => $hashed_password,
                                'fname' => $fname,
                                'lname' => $lname,
                                'email' => $email,
                                'phone' => $phone,
                                'user_type' => $user_type,
                                'town_id' => $town_id > 0 ? $town_id : null,
                                'kebele_id' => $kebele_id > 0 ? $kebele_id : null,
                                'created_by' => $session->getUserId(),
                                'created_date' => date('Y-m-d H:i:s'),
                                'status' => 'Active'
                            ];

                            $result = $db->insert('account', $userData);

                            if ($result) {
                                $page_success = 'User added successfully.';

                                // Log activity
                                log_activity('User added: ' . $username, 'user_added', $result);
                            } else {
                                $page_error = 'Failed to add user. Please try again.';
                            }
                        }
                    }
                }
            }
        } elseif ($action === 'edit_user') {
            // Edit existing user
            $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
            $fname = isset($_POST['fname']) ? trim($_POST['fname']) : '';
            $lname = isset($_POST['lname']) ? trim($_POST['lname']) : '';
            $email = isset($_POST['email']) ? trim($_POST['email']) : '';
            $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
            $user_type = isset($_POST['user_type']) ? trim($_POST['user_type']) : '';
            $town_id = isset($_POST['town_id']) ? (int)$_POST['town_id'] : 0;
            $kebele_id = isset($_POST['kebele_id']) ? (int)$_POST['kebele_id'] : 0;
            $status = isset($_POST['status']) ? trim($_POST['status']) : '';

            // Validate input
            if ($user_id <= 0 || empty($fname) || empty($lname) || empty($email) || empty($user_type) || empty($status)) {
                $page_error = 'All required fields must be filled.';
            } elseif (!preg_match('/^[A-Za-z\s\-\.]+$/', $fname)) {
                $page_error = 'First name should contain only letters, spaces, hyphens, and periods.';
            } elseif (!preg_match('/^[A-Za-z\s\-\.]+$/', $lname)) {
                $page_error = 'Last name should contain only letters, spaces, hyphens, and periods.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $page_error = 'Invalid email format.';
            } elseif (!empty($phone) && !preg_match('/^(\+\d{1,3})?[\s\-]?\d{9,15}$/', $phone)) {
                $page_error = 'Phone number format is invalid. Please use a valid format (e.g., +251912345678 or 0912345678).';
            } elseif (!in_array($user_type, $user_types)) {
                $page_error = 'Invalid user type.';
            } elseif ($status !== 'Active' && $status !== 'Inactive') {
                $page_error = 'Invalid status.';
            } else {
                // Check if email already exists (excluding current user)
                $sql = "SELECT * FROM account WHERE email = ? AND account_id != ?";
                $existing_email = $db->getRecord($sql, [$email, $user_id]);

                if ($existing_email) {
                    $page_error = 'Email already exists. Please choose a different email.';
                } else {
                    // Validate town and kebele based on user type
                    if (($user_type === 'town_admin' || $user_type === 'kebele_admin') && $town_id <= 0) {
                        $page_error = 'Town is required for Town Admin and Kebele Admin users.';
                    } elseif ($user_type === 'kebele_admin' && $kebele_id <= 0) {
                        $page_error = 'Kebele is required for Kebele Admin users.';
                    } else {
                        // Update user
                        $sql = "UPDATE account SET fname = ?, lname = ?, email = ?, phone = ?, user_type = ?, town_id = ?, kebele_id = ?, status = ?, updated_by = ?, updated_date = NOW()
                                WHERE account_id = ?";

                        $params = [
                            $fname,
                            $lname,
                            $email,
                            $phone,
                            $user_type,
                            $town_id > 0 ? $town_id : null,
                            $kebele_id > 0 ? $kebele_id : null,
                            $status,
                            $session->getUserId(),
                            $user_id
                        ];

                        $result = $db->query($sql, $params);

                        if ($result) {
                            $page_success = 'User updated successfully.';

                            // Log activity
                            log_activity('User updated: ' . $user_id, 'user_updated', $user_id);
                        } else {
                            $page_error = 'Failed to update user. Please try again.';
                        }
                    }
                }
            }
        } elseif ($action === 'reset_password') {
            // Reset user password
            $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
            $new_password = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';
            $confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';

            // Validate input
            if ($user_id <= 0 || empty($new_password) || empty($confirm_password)) {
                $page_error = 'All required fields must be filled.';
            } elseif (strlen($new_password) < 6) {
                $page_error = 'Password must be at least 6 characters long.';
            } elseif ($new_password !== $confirm_password) {
                $page_error = 'Passwords do not match.';
            } else {
                // Hash password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                // Update user password
                $sql = "UPDATE account SET password = ?, updated_by = ?, updated_date = NOW() WHERE account_id = ?";
                $result = $db->query($sql, [$hashed_password, $session->getUserId(), $user_id]);

                if ($result) {
                    $page_success = 'Password reset successfully.';

                    // Log activity
                    log_activity('Password reset for user: ' . $user_id, 'password_reset', $user_id);
                } else {
                    $page_error = 'Failed to reset password. Please try again.';
                }
            }
        } elseif ($action === 'delete_user') {
            // Delete user
            $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;

            // Validate input
            if ($user_id <= 0) {
                $page_error = 'Invalid user ID.';
            } elseif ($user_id === $session->getUserId()) {
                $page_error = 'You cannot delete your own account.';
            } else {
                // Check if user exists
                $sql = "SELECT * FROM account WHERE account_id = ?";
                $user = $db->getRecord($sql, [$user_id]);

                if (!$user) {
                    $page_error = 'User not found.';
                } else {
                    // Delete user
                    $sql = "DELETE FROM account WHERE account_id = ?";
                    $result = $db->query($sql, [$user_id]);

                    if ($result) {
                        $page_success = 'User deleted successfully.';

                        // Log activity
                        log_activity('User deleted: ' . $user['username'], 'user_deleted', $user['account_id']);
                    } else {
                        $page_error = 'Failed to delete user. Please try again.';
                    }
                }
            }
        }
    }
}

// Get users based on user type
if ($session->isAdmin()) {
    // Admin can see all users
    $sql = "SELECT a.account_id, a.username, a.fname, a.lname, a.email, a.phone, a.user_type,
                   a.town_id, a.kebele_id, a.status, t.town_name, k.kebele_name
            FROM account a
            LEFT JOIN towns t ON a.town_id = t.town_id
            LEFT JOIN kebeles k ON a.kebele_id = k.kebele_id
            ORDER BY a.username";
    $users = $db->getRecords($sql);
} elseif ($session->isTownAdmin()) {
    // Town admin can see users in their town
    $sql = "SELECT a.account_id, a.username, a.fname, a.lname, a.email, a.phone, a.user_type,
                   a.town_id, a.kebele_id, a.status, t.town_name, k.kebele_name
            FROM account a
            LEFT JOIN towns t ON a.town_id = t.town_id
            LEFT JOIN kebeles k ON a.kebele_id = k.kebele_id
            WHERE a.town_id = ? OR (a.user_type = 'resident' AND a.kebele_id IN (SELECT kebele_id FROM kebeles WHERE town_id = ?))
            ORDER BY a.username";
    $users = $db->getRecords($sql, [$session->getTownId(), $session->getTownId()]);
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addUserModal">
            <i class="fa fa-plus"></i> Add User
        </button>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<!-- User List -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">User List</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>User Type</th>
                        <th>Town</th>
                        <th>Kebele</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="8" class="text-center">No users found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['fname'] . ' ' . $user['lname']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $user['user_type']))); ?></td>
                                <td><?php echo htmlspecialchars($user['town_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($user['kebele_name'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php if (isset($user['status']) && $user['status'] === 'Active'): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#editUserModal<?php echo $user['account_id']; ?>">
                                        <i class="fa fa-edit"></i> Edit
                                    </button>
                                    <button type="button" class="btn btn-sm btn-warning" data-toggle="modal" data-target="#resetPasswordModal<?php echo $user['account_id']; ?>">
                                        <i class="fa fa-key"></i> Reset Password
                                    </button>
                                    <?php if ($user['account_id'] !== $session->getUserId()): ?>
                                        <button type="button" class="btn btn-sm btn-danger" data-toggle="modal" data-target="#deleteUserModal<?php echo $user['account_id']; ?>">
                                            <i class="fa fa-trash"></i> Delete
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <!-- Edit User Modal -->
                            <div class="modal fade" id="editUserModal<?php echo $user['account_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="editUserModalLabel<?php echo $user['account_id']; ?>" aria-hidden="true">
                                <div class="modal-dialog modal-lg" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header bg-info text-white">
                                            <h5 class="modal-title" id="editUserModalLabel<?php echo $user['account_id']; ?>">Edit User: <?php echo htmlspecialchars($user['username']); ?></h5>
                                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                            <input type="hidden" name="action" value="edit_user">
                                            <input type="hidden" name="user_id" value="<?php echo $user['account_id']; ?>">

                                            <div class="modal-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="username<?php echo $user['account_id']; ?>">Username</label>
                                                            <div class="input-group">
                                                                <div class="input-group-prepend">
                                                                    <span class="input-group-text"><i class="fa fa-user"></i></span>
                                                                </div>
                                                                <input type="text" class="form-control" id="username<?php echo $user['account_id']; ?>" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                                                            </div>
                                                            <small class="form-text text-muted">Username cannot be changed.</small>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="user_type<?php echo $user['account_id']; ?>">User Type <span class="text-danger">*</span></label>
                                                            <div class="input-group">
                                                                <div class="input-group-prepend">
                                                                    <span class="input-group-text"><i class="fa fa-users"></i></span>
                                                                </div>
                                                                <select class="form-control" id="user_type<?php echo $user['account_id']; ?>" name="user_type" required>
                                                                    <?php if ($session->isAdmin()): ?>
                                                                        <option value="admin" <?php echo $user['user_type'] === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                                                                        <option value="town_admin" <?php echo $user['user_type'] === 'town_admin' ? 'selected' : ''; ?>>Town Admin</option>
                                                                    <?php endif; ?>
                                                                    <option value="kebele_admin" <?php echo $user['user_type'] === 'kebele_admin' ? 'selected' : ''; ?>>Kebele Admin</option>
                                                                    <option value="resident" <?php echo $user['user_type'] === 'resident' ? 'selected' : ''; ?>>Resident</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="fname<?php echo $user['account_id']; ?>">First Name <span class="text-danger">*</span></label>
                                                            <div class="input-group">
                                                                <div class="input-group-prepend">
                                                                    <span class="input-group-text"><i class="fa fa-user"></i></span>
                                                                </div>
                                                                <input type="text" class="form-control" id="fname<?php echo $user['account_id']; ?>" name="fname" value="<?php echo htmlspecialchars($user['fname']); ?>" required>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="lname<?php echo $user['account_id']; ?>">Last Name <span class="text-danger">*</span></label>
                                                            <div class="input-group">
                                                                <div class="input-group-prepend">
                                                                    <span class="input-group-text"><i class="fa fa-user"></i></span>
                                                                </div>
                                                                <input type="text" class="form-control" id="lname<?php echo $user['account_id']; ?>" name="lname" value="<?php echo htmlspecialchars($user['lname']); ?>" required>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="email<?php echo $user['account_id']; ?>">Email <span class="text-danger">*</span></label>
                                                            <div class="input-group">
                                                                <div class="input-group-prepend">
                                                                    <span class="input-group-text"><i class="fa fa-envelope"></i></span>
                                                                </div>
                                                                <input type="email" class="form-control" id="email<?php echo $user['account_id']; ?>" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="phone<?php echo $user['account_id']; ?>">Phone</label>
                                                            <div class="input-group">
                                                                <div class="input-group-prepend">
                                                                    <span class="input-group-text"><i class="fa fa-phone"></i></span>
                                                                </div>
                                                                <input type="text" class="form-control" id="phone<?php echo $user['account_id']; ?>" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                                            </div>
                                                            <small class="form-text text-muted">Format: +251912345678 or 0912345678</small>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="town_id<?php echo $user['account_id']; ?>">Town</label>
                                                            <div class="input-group">
                                                                <div class="input-group-prepend">
                                                                    <span class="input-group-text"><i class="fa fa-building"></i></span>
                                                                </div>
                                                                <select class="form-control" id="town_id<?php echo $user['account_id']; ?>" name="town_id">
                                                                    <option value="">-- Select Town --</option>
                                                                    <?php foreach ($towns as $town): ?>
                                                                        <option value="<?php echo $town['town_id']; ?>" <?php echo (isset($user['town_id']) && $user['town_id'] == $town['town_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($town['town_name']); ?></option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="kebele_id<?php echo $user['account_id']; ?>">Kebele</label>
                                                            <div class="input-group">
                                                                <div class="input-group-prepend">
                                                                    <span class="input-group-text"><i class="fa fa-map-marker"></i></span>
                                                                </div>
                                                                <select class="form-control" id="kebele_id<?php echo $user['account_id']; ?>" name="kebele_id">
                                                                    <option value="">-- Select Kebele --</option>
                                                                    <!-- Kebeles will be loaded dynamically based on selected town -->
                                                                    <?php if (isset($user['town_id']) && $user['town_id'] > 0): ?>
                                                                        <?php
                                                                        $kebeles_for_town = $db->getRecords("SELECT * FROM kebeles WHERE town_id = ? ORDER BY kebele_name", [$user['town_id']]);
                                                                        foreach ($kebeles_for_town as $kebele):
                                                                        ?>
                                                                            <option value="<?php echo $kebele['kebele_id']; ?>" <?php echo (isset($user['kebele_id']) && $user['kebele_id'] == $kebele['kebele_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($kebele['kebele_name']); ?></option>
                                                                        <?php endforeach; ?>
                                                                    <?php endif; ?>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="status<?php echo $user['account_id']; ?>">Status <span class="text-danger">*</span></label>
                                                            <div class="input-group">
                                                                <div class="input-group-prepend">
                                                                    <span class="input-group-text"><i class="fa fa-toggle-on"></i></span>
                                                                </div>
                                                                <select class="form-control" id="status<?php echo $user['account_id']; ?>" name="status" required>
                                                                    <option value="Active" <?php echo (isset($user['status']) && $user['status'] === 'Active') ? 'selected' : ''; ?>>Active</option>
                                                                    <option value="Inactive" <?php echo (isset($user['status']) && $user['status'] === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-info">Update User</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Reset Password Modal -->
                            <div class="modal fade" id="resetPasswordModal<?php echo $user['account_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="resetPasswordModalLabel<?php echo $user['account_id']; ?>" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header bg-warning text-dark">
                                            <h5 class="modal-title" id="resetPasswordModalLabel<?php echo $user['account_id']; ?>">Reset Password: <?php echo htmlspecialchars($user['username']); ?></h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                            <input type="hidden" name="action" value="reset_password">
                                            <input type="hidden" name="user_id" value="<?php echo $user['account_id']; ?>">

                                            <div class="modal-body">
                                                <div class="alert alert-warning">
                                                    <i class="fa fa-exclamation-triangle"></i> You are about to reset the password for user <strong><?php echo htmlspecialchars($user['username']); ?></strong>.
                                                </div>

                                                <div class="form-group">
                                                    <label for="new_password<?php echo $user['account_id']; ?>">New Password <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text"><i class="fa fa-lock"></i></span>
                                                        </div>
                                                        <input type="password" class="form-control" id="new_password<?php echo $user['account_id']; ?>" name="new_password" required>
                                                    </div>
                                                    <small class="form-text text-muted">Password must be at least 6 characters long.</small>
                                                </div>

                                                <div class="form-group">
                                                    <label for="confirm_password<?php echo $user['account_id']; ?>">Confirm Password <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text"><i class="fa fa-lock"></i></span>
                                                        </div>
                                                        <input type="password" class="form-control" id="confirm_password<?php echo $user['account_id']; ?>" name="confirm_password" required>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-warning">Reset Password</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Delete User Modal -->
                            <div class="modal fade" id="deleteUserModal<?php echo $user['account_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="deleteUserModalLabel<?php echo $user['account_id']; ?>" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title" id="deleteUserModalLabel<?php echo $user['account_id']; ?>">Delete User: <?php echo htmlspecialchars($user['username']); ?></h5>
                                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo $user['account_id']; ?>">

                                            <div class="modal-body">
                                                <div class="alert alert-danger">
                                                    <i class="fa fa-exclamation-triangle"></i> Warning! You are about to delete the user <strong><?php echo htmlspecialchars($user['username']); ?></strong>.
                                                </div>
                                                <p>This action cannot be undone. Are you sure you want to proceed?</p>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger">Delete User</button>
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

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" role="dialog" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addUserModalLabel">Add New User</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                <input type="hidden" name="action" value="add_user">

                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="username">Username <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-user"></i></span>
                                    </div>
                                    <input type="text" class="form-control" id="username" name="username" required>
                                </div>
                                <small class="form-text text-muted">Username should contain only letters, numbers, underscores, hyphens, and periods.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="user_type">User Type <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-users"></i></span>
                                    </div>
                                    <select class="form-control" id="user_type" name="user_type" required>
                                        <option value="">-- Select User Type --</option>
                                        <?php if ($session->isAdmin()): ?>
                                            <option value="admin">Administrator</option>
                                            <option value="town_admin">Town Admin</option>
                                        <?php endif; ?>
                                        <option value="kebele_admin">Kebele Admin</option>
                                        <option value="resident">Resident</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="password">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-lock"></i></span>
                                    </div>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                                <small class="form-text text-muted">Password must be at least 6 characters long.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="confirm_password">Confirm Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-lock"></i></span>
                                    </div>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fname">First Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-user"></i></span>
                                    </div>
                                    <input type="text" class="form-control" id="fname" name="fname" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="lname">Last Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-user"></i></span>
                                    </div>
                                    <input type="text" class="form-control" id="lname" name="lname" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="email">Email <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-envelope"></i></span>
                                    </div>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="phone">Phone</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-phone"></i></span>
                                    </div>
                                    <input type="text" class="form-control" id="phone" name="phone">
                                </div>
                                <small class="form-text text-muted">Format: +251912345678 or 0912345678</small>
                            </div>
                        </div>
                    </div>

                    <div class="row town-kebele-section" style="display: none;">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="town_id">Town <span class="text-danger town-required" style="display: none;">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-building"></i></span>
                                    </div>
                                    <select class="form-control" id="town_id" name="town_id">
                                        <option value="">-- Select Town --</option>
                                        <?php foreach ($towns as $town): ?>
                                            <option value="<?php echo $town['town_id']; ?>"><?php echo htmlspecialchars($town['town_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 kebele-section" style="display: none;">
                            <div class="form-group">
                                <label for="kebele_id">Kebele <span class="text-danger kebele-required" style="display: none;">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-map-marker"></i></span>
                                    </div>
                                    <select class="form-control" id="kebele_id" name="kebele_id">
                                        <option value="">-- Select Kebele --</option>
                                        <!-- Kebeles will be loaded dynamically based on selected town -->
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add User</button>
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
// Function to load kebeles based on selected town
function loadKebeles(townId, targetSelectId) {
    if (!townId) {
        // Clear kebele dropdown if no town is selected
        $('#' + targetSelectId).html('<option value="">-- Select Kebele --</option>');
        return;
    }

    // AJAX request to get kebeles for the selected town
    $.ajax({
        url: 'ajax/get_kebeles.php',
        type: 'GET',
        data: { town_id: townId },
        dataType: 'json',
        success: function(data) {
            var options = '<option value="">-- Select Kebele --</option>';

            if (data && data.length > 0) {
                $.each(data, function(index, kebele) {
                    options += '<option value="' + kebele.kebele_id + '">' + kebele.kebele_name + '</option>';
                });
            }

            $('#' + targetSelectId).html(options);
        },
        error: function() {
            alert('Failed to load kebeles. Please try again.');
        }
    });
}

// Handle user type change in Add User form
$('#user_type').change(function() {
    var userType = $(this).val();

    if (userType === 'town_admin' || userType === 'kebele_admin') {
        $('.town-kebele-section').show();
        $('.town-required').show();

        if (userType === 'kebele_admin') {
            $('.kebele-section').show();
            $('.kebele-required').show();
        } else {
            $('.kebele-section').hide();
            $('.kebele-required').hide();
        }
    } else {
        $('.town-kebele-section').hide();
        $('.town-required').hide();
        $('.kebele-section').hide();
        $('.kebele-required').hide();
    }
});

// Handle town change in Add User form
$('#town_id').change(function() {
    var townId = $(this).val();
    loadKebeles(townId, 'kebele_id');
});

// Handle user type change in Edit User forms
$('[id^="user_type"]').change(function() {
    var userId = $(this).attr('id').replace('user_type', '');
    var userType = $(this).val();

    if (userType === 'town_admin' || userType === 'kebele_admin') {
        $('#town_id' + userId).closest('.row').show();

        if (userType === 'kebele_admin') {
            $('#kebele_id' + userId).closest('.col-md-6').show();
        } else {
            $('#kebele_id' + userId).closest('.col-md-6').hide();
        }
    } else {
        $('#town_id' + userId).closest('.row').hide();
    }
});

// Handle town change in Edit User forms
$('[id^="town_id"]').change(function() {
    var userId = $(this).attr('id').replace('town_id', '');
    var townId = $(this).val();
    loadKebeles(townId, 'kebele_id' + userId);
});

// Initialize form states on page load
$(document).ready(function() {
    // Initialize Add User form
    $('#user_type').trigger('change');

    // Initialize Edit User forms
    $('[id^="user_type"]').each(function() {
        $(this).trigger('change');
    });


});
</script>
