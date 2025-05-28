<?php
/**
 * Add Resident Module
 *
 * This module allows kebele administrators to add new residents to the system.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Add New Resident';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and has appropriate role
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin() && !$session->isKebeleAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$page_success = '';
$form_data = [];

// Get town list for dropdown
$town_list = [];
try {
    if ($session->isAdmin()) {
        // Admin can see all towns
        $sql = "SELECT * FROM towns WHERE status = 'Active' ORDER BY town_name";
        $town_list = $db->getRecords($sql);
    } elseif ($session->isTownAdmin()) {
        // Town admin can only see their town
        $sql = "SELECT * FROM towns WHERE town_id = ? AND status = 'Active'";
        $town_list = $db->getRecords($sql, [$session->getTownId()]);
    }
} catch (Exception $e) {
    $page_error = 'Error loading town list: ' . $e->getMessage();
}

// Get kebele list for dropdown
$kebele_list = [];
try {
    if ($session->isAdmin()) {
        // Admin can see all kebeles
        $sql = "SELECT k.*, t.town_name
                FROM kebeles k
                JOIN towns t ON k.town_id = t.town_id
                WHERE k.status = 'Active'
                ORDER BY t.town_name, k.kebele_name";
        $kebele_list = $db->getRecords($sql);
    } elseif ($session->isTownAdmin()) {
        // Town admin can only see kebeles in their town
        $sql = "SELECT k.*, t.town_name
                FROM kebeles k
                JOIN towns t ON k.town_id = t.town_id
                WHERE k.town_id = ? AND k.status = 'Active'
                ORDER BY k.kebele_name";
        $kebele_list = $db->getRecords($sql, [$session->getTownId()]);
    } elseif ($session->isKebeleAdmin()) {
        // Kebele admin can only see their kebele
        $sql = "SELECT k.*, t.town_name
                FROM kebeles k
                JOIN towns t ON k.town_id = t.town_id
                WHERE k.kebele_id = ? AND k.status = 'Active'";
        $kebele_list = $db->getRecords($sql, [$session->getKebeleId()]);
    }
} catch (Exception $e) {
    $page_error = 'Error loading kebele list: ' . $e->getMessage();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        try {
            // Store form data for repopulating the form in case of errors
            $form_data = [
                'fname' => $_POST['fname'] ?? '',
                'mname' => $_POST['mname'] ?? '',
                'lname' => $_POST['lname'] ?? '',
                'sex' => $_POST['sex'] ?? '',
                'house_no' => $_POST['house_no'] ?? '',
                'age' => $_POST['age'] ?? '',
                'educational_status' => $_POST['educational_status'] ?? '',
                'occupation' => $_POST['occupation'] ?? '',
                'religion' => $_POST['religion'] ?? '',
                'phone' => $_POST['phone'] ?? ''
            ];

            // Add town and kebele if applicable
            if (!$session->isKebeleAdmin()) {
                if ($session->isAdmin()) {
                    $form_data['town_id'] = isset($_POST['town_id']) ? (int)$_POST['town_id'] : 0;
                }
                $form_data['kebele_id'] = isset($_POST['kebele_id']) ? (int)$_POST['kebele_id'] : 0;
            }

            // Validate required fields
            $required_fields = ['fname', 'mname', 'lname', 'sex', 'house_no', 'age', 'educational_status', 'occupation', 'religion'];

            // Add kebele_id to required fields if not kebele admin
            if (!$session->isKebeleAdmin()) {
                $required_fields[] = 'kebele_id';

                // Add town_id to required fields if admin
                if ($session->isAdmin()) {
                    $required_fields[] = 'town_id';
                }
            }

            $validation_errors = [];

            foreach ($required_fields as $field) {
                if (empty($form_data[$field])) {
                    $validation_errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
                }
            }

            if (!empty($validation_errors)) {
                throw new Exception('Please correct the following errors:<br>' . implode('<br>', $validation_errors));
            }

            // Validate and sanitize input
            $fname = sanitize_input($form_data['fname']);
            $mname = sanitize_input($form_data['mname']);
            $lname = sanitize_input($form_data['lname']);
            $sex = sanitize_input($form_data['sex']);
            $house_no = sanitize_input($form_data['house_no']);
            $age = (int)$form_data['age'];
            $educational_status = sanitize_input($form_data['educational_status']);
            $occupation = sanitize_input($form_data['occupation']);
            $religion = sanitize_input($form_data['religion']);
            $phone = sanitize_input($form_data['phone']);

            // Regex validation
            $regex_validations = [];

            // Name validation (letters, spaces, hyphens only)
            if (!preg_match('/^[A-Za-z\s\-]+$/', $fname)) {
                $regex_validations[] = 'First name should contain only letters, spaces, and hyphens.';
            }

            if (!preg_match('/^[A-Za-z\s\-]+$/', $mname)) {
                $regex_validations[] = 'Middle name should contain only letters, spaces, and hyphens.';
            }

            if (!preg_match('/^[A-Za-z\s\-]+$/', $lname)) {
                $regex_validations[] = 'Last name should contain only letters, spaces, and hyphens.';
            }

            // Age validation (1-120)
            if ($age < 1 || $age > 120) {
                $regex_validations[] = 'Age must be between 1 and 120.';
            }

            // Phone validation (optional, but if provided must be valid)
            if (!empty($phone) && !preg_match('/^(\+\d{1,3})?[\s\-]?\d{9,15}$/', $phone)) {
                $regex_validations[] = 'Phone number format is invalid. Please use a valid format (e.g., +251912345678 or 0912345678).';
            }

            // House number validation (alphanumeric with some special characters)
            if (!preg_match('/^[A-Za-z0-9\s\-\/\.]+$/', $house_no)) {
                $regex_validations[] = 'House number should contain only letters, numbers, spaces, hyphens, slashes, and periods.';
            }

            // Email validation (if creating account)
            if (isset($_POST['create_account']) && $_POST['create_account'] == 1) {
                $email = sanitize_input($_POST['email'] ?? '');
                if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $regex_validations[] = 'Please enter a valid email address.';
                }
            }

            // If there are validation errors, throw an exception
            if (!empty($regex_validations)) {
                throw new Exception('Please correct the following errors:<br>' . implode('<br>', $regex_validations));
            }

            // Validate file upload
            $photo = '';
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
                // Create uploads directory if it doesn't exist
                if (!file_exists('uploads')) {
                    mkdir('uploads', 0777, true);
                }

                $upload_errors = validate_file_upload($_FILES['photo'], ['jpg', 'jpeg', 'png'], 2097152); // 2MB max
                if (!empty($upload_errors)) {
                    throw new Exception(implode('<br>', $upload_errors));
                }

                // Handle file upload
                $photo = sanitize_filename($_FILES['photo']['name']);
                $target_path = "uploads/" . $photo;
                if (!move_uploaded_file($_FILES['photo']['tmp_name'], $target_path)) {
                    throw new Exception("Error uploading file");
                }
            }

            // Generate resident ID
            $year = date('y');
            $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(resident_id, '/', 1) AS UNSIGNED)) as max_id
                    FROM residentregistration
                    WHERE resident_id LIKE 'RES%'";
            $result = $db->getRecord($sql);
            $next_id = ($result['max_id'] ?? 0) + 1;
            $resident_id = 'RES' . str_pad($next_id, 5, '0', STR_PAD_LEFT) . '/' . $year;

            // Get kebele ID from form or session
            $kebele_id = 0;
            if ($session->isKebeleAdmin()) {
                // Kebele admin can only add residents to their kebele
                $kebele_id = $session->getKebeleId();
            } else {
                // Admin and town admin can select kebele
                $kebele_id = isset($_POST['kebele_id']) ? (int)$_POST['kebele_id'] : 0;

                // Validate kebele ID
                if ($kebele_id <= 0) {
                    throw new Exception('Please select a kebele.');
                }

                // If town admin, verify kebele belongs to their town
                if ($session->isTownAdmin()) {
                    $sql = "SELECT * FROM kebeles WHERE kebele_id = ? AND town_id = ?";
                    $kebele = $db->getRecord($sql, [$kebele_id, $session->getTownId()]);

                    if (!$kebele) {
                        throw new Exception('Invalid kebele selected. Please select a kebele from your town.');
                    }
                }
            }

            // Insert resident data
            $data = [
                'resident_id' => $resident_id,
                'fname' => $fname,
                'mname' => $mname,
                'lname' => $lname,
                'sex' => $sex,
                'house_no' => $house_no,
                'age' => $age,
                'educational_status' => $educational_status,
                'occupation' => $occupation,
                'religion' => $religion,
                'photo' => $photo,
                'kebele_no' => $kebele_id,
                'status' => 'alive',
                'registration_date' => date('Y-m-d'),
                'user_type' => 'resident' // Add user_type field
            ];

            // Check if the table exists
            $table_check = $db->query("SHOW TABLES LIKE 'residentregistration'");
            if (!$table_check || $table_check->rowCount() == 0) {
                throw new Exception("The resident registration table does not exist. Please contact the system administrator.");
            }

            // Check if the table has the required columns
            $columns_check = $db->query("DESCRIBE residentregistration");
            $columns = [];
            if ($columns_check) {
                while ($row = $columns_check->fetch(PDO::FETCH_ASSOC)) {
                    $columns[] = $row['Field'];
                }
            }

            // Remove any fields that don't exist in the table
            foreach (array_keys($data) as $key) {
                if (!in_array($key, $columns)) {
                    unset($data[$key]);
                }
            }

            // Insert the data
            $result = $db->insert('residentregistration', $data);

            if ($result) {
                // Create user account for resident if checkbox is checked
                if (isset($_POST['create_account']) && $_POST['create_account'] == 1) {
                    $username = sanitize_input($_POST['username']);
                    $password = sanitize_input($_POST['password']);
                    $email = sanitize_input($_POST['email']);

                    // Validate username and password
                    if (empty($username) || empty($password)) {
                        throw new Exception("Username and password are required to create an account.");
                    }

                    // Check if username already exists
                    $sql = "SELECT * FROM account WHERE username = ?";
                    $existing_user = $db->getRecord($sql, [$username]);

                    if ($existing_user) {
                        throw new Exception("Username already exists. Please choose a different username.");
                    }

                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    // Insert user account
                    $account_data = [
                        'username' => $username,
                        'password' => $hashed_password,
                        'user_type' => 'resident',
                        'fname' => $fname,
                        'lname' => $lname,
                        'email' => $email,
                        'phone' => $phone,
                        'kebele_id' => $session->getKebeleId(),
                        'town_id' => $session->getTownId(),
                        'status' => 'Active',
                        'created_by' => $session->getUserId(),
                        'created_at' => date('Y-m-d H:i:s')
                    ];

                    $account_result = $db->insert('account', $account_data);

                    if ($account_result) {
                        $page_success = "Resident added successfully with ID: $resident_id. User account created.";
                    } else {
                        $page_success = "Resident added successfully with ID: $resident_id. Failed to create user account.";
                    }
                } else {
                    $page_success = "Resident added successfully with ID: $resident_id";
                }

                // Log the activity
                if (function_exists('log_activity')) {
                    log_activity("Added new resident: $fname $lname", 'resident', $db->lastInsertId());
                }

                // Clear form data
                $form_data = [];
            } else {
                $page_error = "Failed to add resident. Please try again.";
            }
        } catch (Exception $e) {
            $page_error = $e->getMessage();
        }
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Add New Resident</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="view_residents.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-list"></i> View Residents
            </a>
        </div>
    </div>
</div>

<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Resident Information</h5>
    </div>
    <div class="card-body">
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="fname">First Name</label>
                        <input type="text" class="form-control" id="fname" name="fname" value="<?php echo htmlspecialchars($form_data['fname'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="mname">Middle Name</label>
                        <input type="text" class="form-control" id="mname" name="mname" value="<?php echo htmlspecialchars($form_data['mname'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="lname">Last Name</label>
                        <input type="text" class="form-control" id="lname" name="lname" value="<?php echo htmlspecialchars($form_data['lname'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="sex">Gender</label>
                        <select class="form-control" id="sex" name="sex" required>
                            <option value="">Select Gender</option>
                            <option value="Male" <?php echo (isset($form_data['sex']) && $form_data['sex'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo (isset($form_data['sex']) && $form_data['sex'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>

                    <?php if (!$session->isKebeleAdmin()): ?>
                        <?php if ($session->isAdmin()): ?>
                            <div class="form-group">
                                <label for="town_id">Town</label>
                                <select class="form-control" id="town_id" name="town_id" onchange="loadKebeles(this.value)" required>
                                    <option value="">Select Town</option>
                                    <?php foreach ($town_list as $town): ?>
                                        <option value="<?php echo $town['town_id']; ?>" <?php echo (isset($form_data['town_id']) && $form_data['town_id'] == $town['town_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($town['town_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="kebele_id">Kebele</label>
                            <select class="form-control" id="kebele_id" name="kebele_id" required>
                                <option value="">Select Kebele</option>
                                <?php foreach ($kebele_list as $kebele): ?>
                                    <option value="<?php echo $kebele['kebele_id']; ?>"
                                            <?php echo (isset($form_data['kebele_id']) && $form_data['kebele_id'] == $kebele['kebele_id']) ? 'selected' : ''; ?>
                                            <?php echo $session->isAdmin() ? 'data-town="' . $kebele['town_id'] . '"' : ''; ?>>
                                        <?php echo htmlspecialchars($kebele['kebele_name']); ?>
                                        <?php echo $session->isAdmin() ? ' (' . htmlspecialchars($kebele['town_name']) . ')' : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="house_no">House Number</label>
                        <input type="text" class="form-control" id="house_no" name="house_no" value="<?php echo htmlspecialchars($form_data['house_no'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="age">Age</label>
                        <input type="number" class="form-control" id="age" name="age" value="<?php echo htmlspecialchars($form_data['age'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="educational_status">Educational Status</label>
                        <input type="text" class="form-control" id="educational_status" name="educational_status" value="<?php echo htmlspecialchars($form_data['educational_status'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="occupation">Occupation</label>
                        <input type="text" class="form-control" id="occupation" name="occupation" value="<?php echo htmlspecialchars($form_data['occupation'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="religion">Religion</label>
                        <input type="text" class="form-control" id="religion" name="religion" value="<?php echo htmlspecialchars($form_data['religion'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="photo">Photo</label>
                        <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                    </div>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header bg-info text-white">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="create_account" name="create_account" value="1" onchange="toggleAccountFields()">
                        <label class="form-check-label" for="create_account">
                            Create User Account for this Resident
                        </label>
                    </div>
                </div>

                <div class="card-body" id="account_fields" style="display: none;">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="username">Username</label>
                                <input type="text" class="form-control" id="username" name="username">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="password">Password</label>
                                <input type="password" class="form-control" id="password" name="password">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" class="form-control" id="email" name="email">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-group mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save"></i> Add Resident
                </button>
                <button type="reset" class="btn btn-secondary">
                    <i class="fa fa-refresh"></i> Reset Form
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleAccountFields() {
    var checkbox = document.getElementById('create_account');
    var accountFields = document.getElementById('account_fields');

    if (checkbox.checked) {
        accountFields.style.display = 'block';
        document.getElementById('username').required = true;
        document.getElementById('password').required = true;
    } else {
        accountFields.style.display = 'none';
        document.getElementById('username').required = false;
        document.getElementById('password').required = false;
    }
}

function loadKebeles(townId) {
    if (!townId) {
        return;
    }

    var kebeleSelect = document.getElementById('kebele_id');

    // Clear current options
    kebeleSelect.innerHTML = '<option value="">Select Kebele</option>';

    // Filter kebeles by town
    var kebeles = document.querySelectorAll('#kebele_id option[data-town]');
    kebeles.forEach(function(kebele) {
        if (kebele.getAttribute('data-town') == townId) {
            kebeleSelect.appendChild(kebele.cloneNode(true));
        }
    });
}

// Initialize town-kebele filtering on page load
document.addEventListener('DOMContentLoaded', function() {
    var townSelect = document.getElementById('town_id');
    if (townSelect && townSelect.value) {
        loadKebeles(townSelect.value);
    }
});
</script>

<?php
// Include footer template
include_template('global_footer');
?>
