<?php
/**
 * Birth Registration Form
 *
 * This file provides a form for registering births.
 */

// Include system initialization
require_once 'includes/init.php';

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=expired');
}

// Set page title
$page_title = 'Birth Registration Form';

// Set sidebar flag
$show_sidebar = true;

// Additional CSS files
$additional_css = [
    'css/datepicker.css'
];

// Additional JavaScript files
$additional_js = [
    'js/bootstrap-datepicker.min.js',
    'js/form-validation.js'
];

// Initialize variables
$errors = [];
$success = '';

// Get user ID from session
$user_id = $session->getUserId();

// Get user details
$sql = "SELECT a.*, k.kebele_name, t.town_name, k.kebele_id, t.town_id
        FROM account a
        LEFT JOIN kebeles k ON a.kebele_id = k.kebele_id
        LEFT JOIN towns t ON a.town_id = t.town_id
        WHERE a.account_id = ?";
$user = $db->getRecord($sql, [$user_id]);

// Get kebele ID and town ID
$kebele_id = $user['kebele_id'] ?? null;
$town_id = $user['town_id'] ?? null;

/**
 * Find an existing parent person row to reuse instead of inserting a duplicate
 * (2026-12-07 gap-4 fix: a second birth for the same parents used to create
 * two more person rows every time).
 *
 * Matching rule, in order:
 *  1. ID number: if an ID number was supplied, reuse the person with that
 *     exact id_number and gender. The ID number is the reliable identifier.
 *  2. Full name: otherwise reuse the earliest person with the same full name
 *     (first + middle + last, case-insensitive, trimmed), same gender, in
 *     the same kebele — unless the stored row already carries a *different*
 *     non-empty ID number, in which case it is treated as a different person
 *     and a new row is created.
 *  3. Otherwise return null and the caller inserts a new person row.
 *
 * When a name match is reused and the stored row has no id_number yet but
 * the form supplied one, the id_number is filled in so later registrations
 * match by ID number.
 *
 * Known limitation: two different adults with the identical full name in the
 * same kebele and no ID numbers cannot be told apart and will be merged.
 * The ID-number field is the disambiguator — always record it when known.
 */
function find_existing_parent($db, $first_name, $middle_name, $last_name, $gender, $id_number, $kebele_id) {
    $first_name = trim($first_name);
    $middle_name = trim($middle_name ?? '');
    $last_name = trim($last_name);
    $id_number = trim($id_number ?? '');

    if ($first_name === '' || $last_name === '') {
        return null;
    }

    // 1. ID-number match (strongest identifier).
    if ($id_number !== '') {
        $row = $db->getRecord(
            "SELECT person_id, id_number FROM persons WHERE id_number = ? AND gender = ? ORDER BY person_id ASC LIMIT 1",
            [$id_number, $gender]
        );
        if ($row) {
            return (int)$row['person_id'];
        }
    }

    // 2. Full-name + gender (+ kebele) match.
    $sql = "SELECT person_id, id_number FROM persons
            WHERE LOWER(TRIM(first_name)) = LOWER(?)
              AND LOWER(TRIM(COALESCE(middle_name, ''))) = LOWER(?)
              AND LOWER(TRIM(last_name)) = LOWER(?)
              AND gender = ?";
    $params = [$first_name, $middle_name, $last_name, $gender];
    if ($kebele_id !== null && $kebele_id !== '') {
        $sql .= " AND kebele_id = ?";
        $params[] = $kebele_id;
    }
    $sql .= " ORDER BY person_id ASC LIMIT 1";
    $row = $db->getRecord($sql, $params);
    if (!$row) {
        return null;
    }
    $stored_id = trim($row['id_number'] ?? '');
    if ($stored_id !== '' && $id_number !== '' && $stored_id !== $id_number) {
        // Same name but a different, already-recorded ID number: treat as a
        // different person rather than merging two identities.
        return null;
    }
    if ($stored_id === '' && $id_number !== '') {
        // Fill in the ID number on the reused row so future registrations
        // match by ID number.
        $db->execute("UPDATE persons SET id_number = ? WHERE person_id = ?", [$id_number, $row['person_id']]);
    }
    return (int)$row['person_id'];
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        // Sanitize and validate input
        $child_first_name = $security->sanitizeInput($_POST['child_first_name'] ?? '');
        $child_middle_name = $security->sanitizeInput($_POST['child_middle_name'] ?? '');
        $child_last_name = $security->sanitizeInput($_POST['child_last_name'] ?? '');
        $gender = $security->sanitizeInput($_POST['gender'] ?? '');
        $date_of_birth = $security->sanitizeInput($_POST['date_of_birth'] ?? '');
        $place_of_birth = $security->sanitizeInput($_POST['place_of_birth'] ?? '');
        $birth_type = $security->sanitizeInput($_POST['birth_type'] ?? 'Single');
        $weight_at_birth = $security->sanitizeInput($_POST['weight_at_birth'] ?? '');

        $father_first_name = $security->sanitizeInput($_POST['father_first_name'] ?? '');
        $father_middle_name = $security->sanitizeInput($_POST['father_middle_name'] ?? '');
        $father_last_name = $security->sanitizeInput($_POST['father_last_name'] ?? '');
        $father_nationality = $security->sanitizeInput($_POST['father_nationality'] ?? '');
        $father_id_number = $security->sanitizeInput($_POST['father_id_number'] ?? '');

        $mother_first_name = $security->sanitizeInput($_POST['mother_first_name'] ?? '');
        $mother_middle_name = $security->sanitizeInput($_POST['mother_middle_name'] ?? '');
        $mother_last_name = $security->sanitizeInput($_POST['mother_last_name'] ?? '');
        $mother_nationality = $security->sanitizeInput($_POST['mother_nationality'] ?? '');
        $mother_id_number = $security->sanitizeInput($_POST['mother_id_number'] ?? '');

        // Validate required fields
        if (empty($child_first_name)) {
            $errors[] = 'Child first name is required.';
        }

        if (empty($child_last_name)) {
            $errors[] = 'Child last name is required.';
        }

        if (empty($gender) || !in_array($gender, ['Male', 'Female', 'Other'])) {
            $errors[] = 'Valid gender is required.';
        }

        if (empty($date_of_birth)) {
            $errors[] = 'Date of birth is required.';
        } else {
            // Validate date format
            $date = date_create_from_format('Y-m-d', $date_of_birth);
            if (!$date || date_format($date, 'Y-m-d') !== $date_of_birth) {
                $errors[] = 'Invalid date format. Please use YYYY-MM-DD.';
            } else {
                // Check if date is in the future
                $today = new DateTime();
                if ($date > $today) {
                    $errors[] = 'Date of birth cannot be in the future.';
                }
            }
        }

        if (empty($place_of_birth)) {
            $errors[] = 'Place of birth is required.';
        }

        if (!empty($weight_at_birth) && !is_numeric($weight_at_birth)) {
            $errors[] = 'Weight must be a number.';
        }

        // Validate at least one parent
        if (empty($father_first_name) && empty($mother_first_name)) {
            $errors[] = 'At least one parent information is required.';
        }

        // If father information is provided, validate required fields
        if (!empty($father_first_name)) {
            if (empty($father_last_name)) {
                $errors[] = 'Father last name is required.';
            }
        }

        // If mother information is provided, validate required fields
        if (!empty($mother_first_name)) {
            if (empty($mother_last_name)) {
                $errors[] = 'Mother last name is required.';
            }
        }

        // If no errors, process the registration
        if (empty($errors)) {
            try {
                // Start transaction
                $db->beginTransaction();

                // Generate registration number
                $registration_number = 'BR' . date('YmdHis') . rand(1000, 9999);

                // Insert child record
                $child_data = [
                    'first_name' => $child_first_name,
                    'middle_name' => $child_middle_name,
                    'last_name' => $child_last_name,
                    'gender' => $gender,
                    'date_of_birth' => $date_of_birth,
                    'place_of_birth' => $place_of_birth,
                    'kebele_id' => $kebele_id,
                    'town_id' => $town_id,
                    'created_by' => $user_id
                ];

                $child_id = $db->insert('persons', $child_data);

                if (!$child_id) {
                    throw new Exception('Failed to insert child record.');
                }

                // Reuse the existing father row when the same parent was
                // already registered (2026-12-07 gap-4 fix); insert only if new.
                $father_id = null;
                if (!empty($father_first_name)) {
                    $father_id = find_existing_parent($db, $father_first_name, $father_middle_name, $father_last_name, 'Male', $father_id_number, $kebele_id);
                }
                if (!empty($father_first_name) && $father_id === null) {
                    $father_data = [
                        'first_name' => $father_first_name,
                        'middle_name' => $father_middle_name,
                        'last_name' => $father_last_name,
                        'gender' => 'Male',
                        'nationality' => $father_nationality,
                        'id_number' => $father_id_number,
                        'kebele_id' => $kebele_id,
                        'town_id' => $town_id,
                        'created_by' => $user_id
                    ];

                    $father_id = $db->insert('persons', $father_data);

                    if (!$father_id) {
                        throw new Exception('Failed to insert father record.');
                    }
                }

                // Reuse the existing mother row when the same parent was
                // already registered (2026-12-07 gap-4 fix); insert only if new.
                $mother_id = null;
                if (!empty($mother_first_name)) {
                    $mother_id = find_existing_parent($db, $mother_first_name, $mother_middle_name, $mother_last_name, 'Female', $mother_id_number, $kebele_id);
                }
                if (!empty($mother_first_name) && $mother_id === null) {
                    $mother_data = [
                        'first_name' => $mother_first_name,
                        'middle_name' => $mother_middle_name,
                        'last_name' => $mother_last_name,
                        'gender' => 'Female',
                        'nationality' => $mother_nationality,
                        'id_number' => $mother_id_number,
                        'kebele_id' => $kebele_id,
                        'town_id' => $town_id,
                        'created_by' => $user_id
                    ];

                    $mother_id = $db->insert('persons', $mother_data);

                    if (!$mother_id) {
                        throw new Exception('Failed to insert mother record.');
                    }
                }

                // Insert birth record
                $birth_data = [
                    'child_id' => $child_id,
                    'father_id' => $father_id,
                    'mother_id' => $mother_id,
                    'date_of_birth' => $date_of_birth,
                    'place_of_birth' => $place_of_birth,
                    'birth_type' => $birth_type,
                    'weight_at_birth' => $weight_at_birth,
                    'registration_date' => date('Y-m-d'),
                    'registration_number' => $registration_number,
                    'kebele_id' => $kebele_id,
                    'town_id' => $town_id,
                    'registered_by' => $user_id,
                    'status' => 'Pending'
                ];

                $birth_id = $db->insert('birth_records', $birth_data);

                if (!$birth_id) {
                    throw new Exception('Failed to insert birth record.');
                }

                // Log the activity
                log_activity('Registered birth for ' . $child_first_name . ' ' . $child_last_name, 'birth_registration', $birth_id);

                // Commit transaction
                $db->commit();

                // Set success message
                $success = 'Birth registration submitted successfully. Registration Number: ' . $registration_number;

                // Clear form data
                $child_first_name = $child_middle_name = $child_last_name = $gender = $date_of_birth = $place_of_birth = $birth_type = $weight_at_birth = '';
                $father_first_name = $father_middle_name = $father_last_name = $father_nationality = $father_id_number = '';
                $mother_first_name = $mother_middle_name = $mother_last_name = $mother_nationality = $mother_id_number = '';

            } catch (Exception $e) {
                // Rollback transaction
                $db->rollback();

                // Log error
                log_error('Birth Registration Error: ' . $e->getMessage());

                // Set error message
                $errors[] = 'An error occurred while processing your registration. Please try again.';
            }
        }
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'additional_css' => $additional_css,
    'additional_js' => $additional_js,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="container">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <div class="form-container">
        <div class="form-header">
            <h2 class="form-title">Birth Registration Form</h2>
            <p class="form-description">Register a new birth in the system. Fields marked with <span class="text-danger">*</span> are required.</p>
        </div>

    <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="birthRegistrationForm" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">

        <div class="form-section">
            <h3 class="form-section-title">Child Information</h3>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="child_first_name">First Name <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-user"></i></span>
                            <input type="text" class="form-control" id="child_first_name" name="child_first_name"
                                   value="<?php echo htmlspecialchars($child_first_name ?? ''); ?>" placeholder="Enter first name" required>
                        </div>
                        <div class="invalid-feedback">Please enter the child's first name.</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="child_middle_name">Middle Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-user"></i></span>
                            <input type="text" class="form-control" id="child_middle_name" name="child_middle_name"
                                   value="<?php echo htmlspecialchars($child_middle_name ?? ''); ?>" placeholder="Enter middle name">
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="child_last_name">Last Name <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-user"></i></span>
                            <input type="text" class="form-control" id="child_last_name" name="child_last_name"
                                   value="<?php echo htmlspecialchars($child_last_name ?? ''); ?>" placeholder="Enter last name" required>
                        </div>
                        <div class="invalid-feedback">Please enter the child's last name.</div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="gender">Gender <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-venus-mars"></i></span>
                            <select class="form-control" id="gender" name="gender" required>
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo (isset($gender) && $gender === 'Male') ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo (isset($gender) && $gender === 'Female') ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo (isset($gender) && $gender === 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="invalid-feedback">Please select the child's gender.</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                            <input type="date" class="form-control" id="date_of_birth" name="date_of_birth"
                                   value="<?php echo htmlspecialchars($date_of_birth ?? ''); ?>" required>
                        </div>
                        <div class="invalid-feedback">Please enter the child's date of birth.</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="place_of_birth">Place of Birth <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-map-marker"></i></span>
                            <input type="text" class="form-control" id="place_of_birth" name="place_of_birth"
                                   value="<?php echo htmlspecialchars($place_of_birth ?? ''); ?>" placeholder="Enter place of birth" required>
                        </div>
                        <div class="invalid-feedback">Please enter the place of birth.</div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="birth_type">Birth Type</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-child"></i></span>
                            <select class="form-control" id="birth_type" name="birth_type">
                                <option value="Single" <?php echo (isset($birth_type) && $birth_type === 'Single') ? 'selected' : ''; ?>>Single</option>
                                <option value="Twin" <?php echo (isset($birth_type) && $birth_type === 'Twin') ? 'selected' : ''; ?>>Twin</option>
                                <option value="Triplet" <?php echo (isset($birth_type) && $birth_type === 'Triplet') ? 'selected' : ''; ?>>Triplet</option>
                                <option value="Other" <?php echo (isset($birth_type) && $birth_type === 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="weight_at_birth">Weight at Birth (kg)</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-balance-scale"></i></span>
                            <input type="number" step="0.01" class="form-control" id="weight_at_birth" name="weight_at_birth"
                                   value="<?php echo htmlspecialchars($weight_at_birth ?? ''); ?>" placeholder="Enter weight in kg">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title">Father Information</h3>
            <p class="text-muted small">If the father has been registered before, enter the same full name (and ID number if known) — the existing record will be reused instead of creating a duplicate.</p>
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="father_first_name">First Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-male"></i></span>
                            <input type="text" class="form-control" id="father_first_name" name="father_first_name"
                                   value="<?php echo htmlspecialchars($father_first_name ?? ''); ?>" placeholder="Enter father's first name">
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="father_middle_name">Middle Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-male"></i></span>
                            <input type="text" class="form-control" id="father_middle_name" name="father_middle_name"
                                   value="<?php echo htmlspecialchars($father_middle_name ?? ''); ?>" placeholder="Enter father's middle name">
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="father_last_name">Last Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-male"></i></span>
                            <input type="text" class="form-control" id="father_last_name" name="father_last_name"
                                   value="<?php echo htmlspecialchars($father_last_name ?? ''); ?>" placeholder="Enter father's last name">
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="father_nationality">Nationality</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-flag"></i></span>
                            <input type="text" class="form-control" id="father_nationality" name="father_nationality"
                                   value="<?php echo htmlspecialchars($father_nationality ?? ''); ?>" placeholder="Enter father's nationality">
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="father_id_number">ID Number</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-id-card"></i></span>
                            <input type="text" class="form-control" id="father_id_number" name="father_id_number"
                                   value="<?php echo htmlspecialchars($father_id_number ?? ''); ?>" placeholder="Enter father's ID number">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title">Mother Information</h3>
            <p class="text-muted small">If the mother has been registered before, enter the same full name (and ID number if known) — the existing record will be reused instead of creating a duplicate.</p>
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="mother_first_name">First Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-female"></i></span>
                            <input type="text" class="form-control" id="mother_first_name" name="mother_first_name"
                                   value="<?php echo htmlspecialchars($mother_first_name ?? ''); ?>" placeholder="Enter mother's first name">
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="mother_middle_name">Middle Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-female"></i></span>
                            <input type="text" class="form-control" id="mother_middle_name" name="mother_middle_name"
                                   value="<?php echo htmlspecialchars($mother_middle_name ?? ''); ?>" placeholder="Enter mother's middle name">
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="mother_last_name">Last Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-female"></i></span>
                            <input type="text" class="form-control" id="mother_last_name" name="mother_last_name"
                                   value="<?php echo htmlspecialchars($mother_last_name ?? ''); ?>" placeholder="Enter mother's last name">
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="mother_nationality">Nationality</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-flag"></i></span>
                            <input type="text" class="form-control" id="mother_nationality" name="mother_nationality"
                                   value="<?php echo htmlspecialchars($mother_nationality ?? ''); ?>" placeholder="Enter mother's nationality">
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="mother_id_number">ID Number</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-id-card"></i></span>
                            <input type="text" class="form-control" id="mother_id_number" name="mother_id_number"
                                   value="<?php echo htmlspecialchars($mother_id_number ?? ''); ?>" placeholder="Enter mother's ID number">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> By submitting this form, you confirm that all information provided is true and accurate to the best of your knowledge.
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save"></i> Submit Registration
                </button>
                <button type="reset" class="btn btn-secondary">
                    <i class="fa fa-refresh"></i> Reset Form
                </button>
            </div>
        </div>
    </form>
</div>
</div>

<script>
    $(document).ready(function() {
        // Initialize datepicker
        $('#date_of_birth').datepicker({
            format: 'yyyy-mm-dd',
            endDate: '0d',
            autoclose: true
        });

        // Custom form validation
        $('#birthRegistrationForm').on('submit', function(e) {
            // First run the built-in validation
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
                $(this).addClass('was-validated');
                return false;
            }

            var isValid = true;

            // Check if at least one parent is provided
            if ($('#father_first_name').val() === '' && $('#mother_first_name').val() === '') {
                showValidationError('father_first_name', 'At least one parent information is required.');
                showValidationError('mother_first_name', 'At least one parent information is required.');
                isValid = false;
            }

            // If father first name is provided, last name is required
            if ($('#father_first_name').val() !== '' && $('#father_last_name').val() === '') {
                showValidationError('father_last_name', 'Father last name is required.');
                isValid = false;
            }

            // If mother first name is provided, last name is required
            if ($('#mother_first_name').val() !== '' && $('#mother_last_name').val() === '') {
                showValidationError('mother_last_name', 'Mother last name is required.');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
                $(this).addClass('was-validated');
            }
        });

        // Helper function to show validation errors
        function showValidationError(fieldId, message) {
            const field = $('#' + fieldId);
            field.addClass('is-invalid');

            // Check if error message element exists, if not create it
            let feedback = field.next('.invalid-feedback');
            if (feedback.length === 0) {
                feedback = $('<div class="invalid-feedback"></div>');
                field.after(feedback);
            }

            feedback.text(message);
        }
    });
</script>

<?php
// Include footer template
include_template('global_footer', [
    'additional_js' => $additional_js
]);
?>
