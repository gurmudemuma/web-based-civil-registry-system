<?php
/**
 * Birth Registration Module
 *
 * This module handles the registration of births in the Civil and Vital Event Registration System.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Birth Registration';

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
                'child_sex' => $_POST['child_sex'] ?? '',
                'place_of_birth' => $_POST['place_of_birth'] ?? '',
                'birth_weight' => $_POST['birth_weight'] ?? '',
                'mother_name' => $_POST['mother_name'] ?? '',
                'family_religion' => $_POST['family_religion'] ?? '',
                'father_occupation' => $_POST['father_occupation'] ?? '',
                'mother_occupation' => $_POST['mother_occupation'] ?? '',
                'mother_age' => $_POST['mother_age'] ?? '',
                'father_age' => $_POST['father_age'] ?? '',
                'family_phone' => $_POST['family_phone'] ?? ''
            ];

            // Add town and kebele if applicable
            if (!$session->isKebeleAdmin()) {
                if ($session->isAdmin()) {
                    $form_data['town_id'] = isset($_POST['town_id']) ? (int)$_POST['town_id'] : 0;
                }
                $form_data['kebele_id'] = isset($_POST['kebele_id']) ? (int)$_POST['kebele_id'] : 0;
            }

            // Validate and sanitize input
            $fname = sanitize_input($form_data['fname']);
            $mname = sanitize_input($form_data['mname']);
            $lname = sanitize_input($form_data['lname']);
            $child_sex = sanitize_input($form_data['child_sex']);
            $place_of_birth = sanitize_input($form_data['place_of_birth']);
            $birth_weight = floatval($form_data['birth_weight']);
            $mother_name = sanitize_input($form_data['mother_name']);
            $family_religion = sanitize_input($form_data['family_religion']);
            $father_occupation = sanitize_input($form_data['father_occupation']);
            $mother_occupation = sanitize_input($form_data['mother_occupation']);
            $mother_age = (int)$form_data['mother_age'];
            $father_age = (int)$form_data['father_age'];
            $family_phone = sanitize_input($form_data['family_phone']);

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

            // Mother's name validation
            if (!preg_match('/^[A-Za-z\s\-]+$/', $mother_name)) {
                $regex_validations[] = 'Mother\'s name should contain only letters, spaces, and hyphens.';
            }

            // Birth weight validation (0.5-10 kg)
            if ($birth_weight < 0.5 || $birth_weight > 10) {
                $regex_validations[] = 'Birth weight must be between 0.5 and 10 kg.';
            }

            // Age validation for parents (15-100)
            if ($mother_age < 15 || $mother_age > 100) {
                $regex_validations[] = 'Mother\'s age must be between 15 and 100.';
            }

            if ($father_age < 15 || $father_age > 100) {
                $regex_validations[] = 'Father\'s age must be between 15 and 100.';
            }

            // Phone validation (optional, but if provided must be valid)
            if (!empty($family_phone) && !preg_match('/^(\+\d{1,3})?[\s\-]?\d{9,15}$/', $family_phone)) {
                $regex_validations[] = 'Phone number format is invalid. Please use a valid format (e.g., +251912345678 or 0912345678).';
            }

            // Place of birth validation (letters, numbers, spaces, and common punctuation)
            if (!preg_match('/^[A-Za-z0-9\s\-\.,\/]+$/', $place_of_birth)) {
                $regex_validations[] = 'Place of birth should contain only letters, numbers, spaces, and common punctuation.';
            }

            // Religion validation (letters, spaces, and hyphens only)
            if (!preg_match('/^[A-Za-z\s\-]+$/', $family_religion)) {
                $regex_validations[] = 'Religion should contain only letters, spaces, and hyphens.';
            }

            // Occupation validation (letters, spaces, and common punctuation)
            if (!preg_match('/^[A-Za-z\s\-\.,\/]+$/', $father_occupation)) {
                $regex_validations[] = 'Father\'s occupation should contain only letters, spaces, and common punctuation.';
            }

            if (!preg_match('/^[A-Za-z\s\-\.,\/]+$/', $mother_occupation)) {
                $regex_validations[] = 'Mother\'s occupation should contain only letters, spaces, and common punctuation.';
            }

            // If there are validation errors, throw an exception
            if (!empty($regex_validations)) {
                throw new Exception('Please correct the following errors:<br>' . implode('<br>', $regex_validations));
            }

            // Validate file upload
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
                $upload_errors = validate_file_upload($_FILES['photo'], ['jpg', 'jpeg', 'png'], 2097152); // 2MB max
                if (!empty($upload_errors)) {
                    throw new Exception(implode('<br>', $upload_errors));
                }
            }

            // Generate child ID
            $year = date('y');
            $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(child_id, '/', 1) AS UNSIGNED)) as max_id
                    FROM birth_records
                    WHERE child_id LIKE 'BR%'";
            $result = $db->getRecord($sql);
            $next_id = ($result['max_id'] ?? 0) + 1;
            $child_id = 'BR' . str_pad($next_id, 5, '0', STR_PAD_LEFT) . '/' . $year;

            // Handle file upload
            $photo = '';
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
                $photo = sanitize_filename($_FILES['photo']['name']);
                $target_path = "uploads/" . $photo;
                if (!move_uploaded_file($_FILES['photo']['tmp_name'], $target_path)) {
                    throw new Exception("Error uploading file");
                }
            }

            // Get kebele and town IDs
            $kebele_id = 0;
            $town_id = 0;

            if ($session->isKebeleAdmin()) {
                // Kebele admin can only add records to their kebele
                $kebele_id = $session->getKebeleId();
                $town_id = $session->getTownId();
            } else {
                // Admin and town admin can select kebele
                $kebele_id = isset($_POST['kebele_id']) ? (int)$_POST['kebele_id'] : 0;

                // Validate kebele ID
                if ($kebele_id <= 0) {
                    throw new Exception('Please select a kebele.');
                }

                // Get town ID from kebele
                $sql = "SELECT town_id FROM kebeles WHERE kebele_id = ?";
                $kebele = $db->getRecord($sql, [$kebele_id]);

                if (!$kebele) {
                    throw new Exception('Invalid kebele selected.');
                }

                $town_id = $kebele['town_id'];

                // If town admin, verify kebele belongs to their town
                if ($session->isTownAdmin() && $town_id != $session->getTownId()) {
                    throw new Exception('Invalid kebele selected. Please select a kebele from your town.');
                }
            }

            // Insert birth registration
            $data = [
                'child_id' => $child_id,
                'fname' => $fname,
                'mname' => $mname,
                'lname' => $lname,
                'gender' => $child_sex,
                'place_of_birth' => $place_of_birth,
                'birth_weight' => $birth_weight,
                'mother_name' => $mother_name,
                'family_religion' => $family_religion,
                'father_occupation' => $father_occupation,
                'mother_occupation' => $mother_occupation,
                'mother_age' => $mother_age,
                'father_age' => $father_age,
                'family_phone' => $family_phone,
                'photo' => $photo,
                'kebele_id' => $kebele_id,
                'town_id' => $town_id,
                'registered_by' => $session->getUserId(),
                'registration_date' => date('Y-m-d H:i:s'),
                'status' => 'Pending'
            ];

            $result = $db->insert('birth_records', $data);

            if ($result) {
                // Log the activity
                if (function_exists('log_activity')) {
                    log_activity("Registered birth for $fname $lname", 'birth', $db->lastInsertId());
                }

                $page_success = "Birth registration completed successfully. Child ID: $child_id";
            } else {
                $page_error = "Failed to register birth. Please try again.";
            }
        } catch (Exception $e) {
            $page_error = $e->getMessage();
        }
    }
}
?>

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Birth Registration</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="birth_records.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-list"></i> View Birth Records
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
        <h5 class="card-title mb-0">Birth Registration Form</h5>
    </div>
    <div class="card-body">
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="fname" class="form-control" value="<?php echo htmlspecialchars($form_data['fname'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Middle Name</label>
                        <input type="text" name="mname" class="form-control" value="<?php echo htmlspecialchars($form_data['mname'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="lname" class="form-control" value="<?php echo htmlspecialchars($form_data['lname'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Sex</label>
                        <select name="child_sex" class="form-control" required>
                            <option value="Male" <?php echo (isset($form_data['child_sex']) && $form_data['child_sex'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo (isset($form_data['child_sex']) && $form_data['child_sex'] == 'Female') ? 'selected' : ''; ?>>Female</option>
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
                        <label>Place of Birth</label>
                        <input type="text" name="place_of_birth" class="form-control" value="<?php echo htmlspecialchars($form_data['place_of_birth'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Birth Weight (kg)</label>
                        <input type="number" name="birth_weight" class="form-control" step="0.01" value="<?php echo htmlspecialchars($form_data['birth_weight'] ?? ''); ?>" required>
                    </div>
                </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Mother's Full Name</label>
                                <input type="text" name="mother_name" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Family Religion</label>
                                <input type="text" name="family_religion" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Father's Occupation</label>
                                <input type="text" name="father_occupation" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Mother's Occupation</label>
                                <input type="text" name="mother_occupation" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Mother's Age</label>
                                <input type="number" name="mother_age" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Father's Age</label>
                                <input type="number" name="father_age" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Family Phone Number</label>
                                <input type="tel" name="family_phone" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Child's Photo</label>
                                <input type="file" name="photo" class="form-control" accept="image/*">
                            </div>
                        </div>

                <div class="col-md-12 mt-3">
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Register Birth
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <i class="fa fa-refresh"></i> Clear Form
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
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