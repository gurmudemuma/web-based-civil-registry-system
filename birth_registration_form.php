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
    redirect('enhanced_login.php?msg=expired');
}

// Set page title
$page_title = 'Birth Registration';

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
                
                // Insert father record if provided
                $father_id = null;
                if (!empty($father_first_name)) {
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
                
                // Insert mother record if provided
                $mother_id = null;
                if (!empty($mother_first_name)) {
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
                $security->logUserActivity($user_id, 'birth_registration', 'Registered birth for ' . $child_first_name . ' ' . $child_last_name);
                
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

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Birth Registration</h1>
</div>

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

<div class="card">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Birth Registration Form</h5>
    </div>
    <div class="card-body">
        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="birthRegistrationForm">
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
            
            <h4 class="mb-3">Child Information</h4>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="child_first_name">First Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="child_first_name" name="child_first_name" value="<?php echo htmlspecialchars($child_first_name ?? ''); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="child_middle_name">Middle Name</label>
                    <input type="text" class="form-control" id="child_middle_name" name="child_middle_name" value="<?php echo htmlspecialchars($child_middle_name ?? ''); ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="child_last_name">Last Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="child_last_name" name="child_last_name" value="<?php echo htmlspecialchars($child_last_name ?? ''); ?>" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="gender">Gender <span class="text-danger">*</span></label>
                    <select class="form-control" id="gender" name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="Male" <?php echo (isset($gender) && $gender === 'Male') ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo (isset($gender) && $gender === 'Female') ? 'selected' : ''; ?>>Female</option>
                        <option value="Other" <?php echo (isset($gender) && $gender === 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="date_of_birth">Date of Birth <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" value="<?php echo htmlspecialchars($date_of_birth ?? ''); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="place_of_birth">Place of Birth <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="place_of_birth" name="place_of_birth" value="<?php echo htmlspecialchars($place_of_birth ?? ''); ?>" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="birth_type">Birth Type</label>
                    <select class="form-control" id="birth_type" name="birth_type">
                        <option value="Single" <?php echo (isset($birth_type) && $birth_type === 'Single') ? 'selected' : ''; ?>>Single</option>
                        <option value="Twin" <?php echo (isset($birth_type) && $birth_type === 'Twin') ? 'selected' : ''; ?>>Twin</option>
                        <option value="Triplet" <?php echo (isset($birth_type) && $birth_type === 'Triplet') ? 'selected' : ''; ?>>Triplet</option>
                        <option value="Other" <?php echo (isset($birth_type) && $birth_type === 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="weight_at_birth">Weight at Birth (kg)</label>
                    <input type="number" step="0.01" class="form-control" id="weight_at_birth" name="weight_at_birth" value="<?php echo htmlspecialchars($weight_at_birth ?? ''); ?>">
                </div>
            </div>
            
            <hr class="my-4">
            
            <h4 class="mb-3">Father Information</h4>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="father_first_name">First Name</label>
                    <input type="text" class="form-control" id="father_first_name" name="father_first_name" value="<?php echo htmlspecialchars($father_first_name ?? ''); ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="father_middle_name">Middle Name</label>
                    <input type="text" class="form-control" id="father_middle_name" name="father_middle_name" value="<?php echo htmlspecialchars($father_middle_name ?? ''); ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="father_last_name">Last Name</label>
                    <input type="text" class="form-control" id="father_last_name" name="father_last_name" value="<?php echo htmlspecialchars($father_last_name ?? ''); ?>">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="father_nationality">Nationality</label>
                    <input type="text" class="form-control" id="father_nationality" name="father_nationality" value="<?php echo htmlspecialchars($father_nationality ?? ''); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="father_id_number">ID Number</label>
                    <input type="text" class="form-control" id="father_id_number" name="father_id_number" value="<?php echo htmlspecialchars($father_id_number ?? ''); ?>">
                </div>
            </div>
            
            <hr class="my-4">
            
            <h4 class="mb-3">Mother Information</h4>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="mother_first_name">First Name</label>
                    <input type="text" class="form-control" id="mother_first_name" name="mother_first_name" value="<?php echo htmlspecialchars($mother_first_name ?? ''); ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="mother_middle_name">Middle Name</label>
                    <input type="text" class="form-control" id="mother_middle_name" name="mother_middle_name" value="<?php echo htmlspecialchars($mother_middle_name ?? ''); ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="mother_last_name">Last Name</label>
                    <input type="text" class="form-control" id="mother_last_name" name="mother_last_name" value="<?php echo htmlspecialchars($mother_last_name ?? ''); ?>">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="mother_nationality">Nationality</label>
                    <input type="text" class="form-control" id="mother_nationality" name="mother_nationality" value="<?php echo htmlspecialchars($mother_nationality ?? ''); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="mother_id_number">ID Number</label>
                    <input type="text" class="form-control" id="mother_id_number" name="mother_id_number" value="<?php echo htmlspecialchars($mother_id_number ?? ''); ?>">
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> By submitting this form, you confirm that all information provided is true and accurate to the best of your knowledge.
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-lg">Submit Registration</button>
                <button type="reset" class="btn btn-secondary btn-lg">Reset Form</button>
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
        
        // Form validation
        $('#birthRegistrationForm').on('submit', function(e) {
            var isValid = true;
            
            // Check if at least one parent is provided
            if ($('#father_first_name').val() === '' && $('#mother_first_name').val() === '') {
                alert('At least one parent information is required.');
                isValid = false;
            }
            
            // If father first name is provided, last name is required
            if ($('#father_first_name').val() !== '' && $('#father_last_name').val() === '') {
                alert('Father last name is required.');
                isValid = false;
            }
            
            // If mother first name is provided, last name is required
            if ($('#mother_first_name').val() !== '' && $('#mother_last_name').val() === '') {
                alert('Mother last name is required.');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    });
</script>

<?php
// Include footer template
include_template('global_footer', [
    'additional_js' => $additional_js
]);
?>
