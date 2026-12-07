<?php
/**
 * Marriage Registration Form
 *
 * This file provides a form for registering marriages.
 */

// Include system initialization
require_once 'includes/init.php';

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=expired');
}

// Set page title
$page_title = 'Marriage Registration Form';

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
$husband_id = $wife_id = $marriage_date = $marriage_place = '';
$witness1_name = $witness1_address = $witness2_name = $witness2_address = '';
$kebele_id = $notes = '';
$errors = [];
$success = '';

// Get kebeles for dropdown
$kebeles = [];
try {
    if ($session->isAdmin()) {
        // Admin can see all kebeles
        $sql = "SELECT k.kebele_id, k.kebele_name, t.town_name 
                FROM kebeles k 
                JOIN towns t ON k.town_id = t.town_id 
                ORDER BY t.town_name, k.kebele_name";
        $kebeles = $db->getRecords($sql);
    } elseif ($session->isTownAdmin()) {
        // Town Admin can only see kebeles in their town
        $sql = "SELECT k.kebele_id, k.kebele_name, t.town_name 
                FROM kebeles k 
                JOIN towns t ON k.town_id = t.town_id 
                JOIN account a ON t.town_id = a.town_id 
                WHERE a.account_id = ?
                ORDER BY k.kebele_name";
        $kebeles = $db->getRecords($sql, [$session->getUserId()]);
    } elseif ($session->isKebeleAdmin() || $session->isResident()) {
        // Kebele Admin and Resident can only see their kebele
        $sql = "SELECT k.kebele_id, k.kebele_name, t.town_name 
                FROM kebeles k 
                JOIN towns t ON k.town_id = t.town_id 
                JOIN account a ON k.kebele_id = a.kebele_id 
                WHERE a.account_id = ?";
        $kebeles = $db->getRecords($sql, [$session->getUserId()]);
    }
} catch (Exception $e) {
    $errors[] = 'Error loading kebeles: ' . $e->getMessage();
}

// Get persons list for dropdown
$persons_list = [];
try {
    if ($session->isAdmin() || $session->isTownAdmin()) {
        // Admin and Town Admin can see all persons
        $sql = "SELECT p.person_id, p.first_name AS fname, p.last_name AS lname, p.gender, p.date_of_birth, k.kebele_name, t.town_name 
                FROM persons p 
                JOIN kebeles k ON p.kebele_id = k.kebele_id 
                JOIN towns t ON k.town_id = t.town_id 
                WHERE p.status = 'active'
                ORDER BY p.first_name AS fname, p.last_name AS lname";
        $persons_list = $db->getRecords($sql);
    } elseif ($session->isKebeleAdmin()) {
        // Kebele Admin can only see persons in their kebele
        $sql = "SELECT p.person_id, p.first_name AS fname, p.last_name AS lname, p.gender, p.date_of_birth, k.kebele_name, t.town_name 
                FROM persons p 
                JOIN kebeles k ON p.kebele_id = k.kebele_id 
                JOIN towns t ON k.town_id = t.town_id 
                JOIN account a ON k.kebele_id = a.kebele_id 
                WHERE a.account_id = ? AND p.status = 'active'
                ORDER BY p.first_name AS fname, p.last_name AS lname";
        $persons_list = $db->getRecords($sql, [$session->getUserId()]);
    } else {
        // Resident can only see persons in their kebele
        $sql = "SELECT p.person_id, p.first_name AS fname, p.last_name AS lname, p.gender, p.date_of_birth, k.kebele_name, t.town_name 
                FROM persons p 
                JOIN kebeles k ON p.kebele_id = k.kebele_id 
                JOIN towns t ON k.town_id = t.town_id 
                JOIN account a ON k.kebele_id = a.kebele_id 
                WHERE a.account_id = ? AND p.status = 'active'
                ORDER BY p.first_name AS fname, p.last_name AS lname";
        $persons_list = $db->getRecords($sql, [$session->getUserId()]);
    }
} catch (Exception $e) {
    $errors[] = 'Error loading persons list: ' . $e->getMessage();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        // Get form data
        $husband_id = intval($_POST['husband_id'] ?? 0);
        $wife_id = intval($_POST['wife_id'] ?? 0);
        $marriage_date = trim($_POST['marriage_date'] ?? '');
        $marriage_place = trim($_POST['marriage_place'] ?? '');
        $witness1_name = trim($_POST['witness1_name'] ?? '');
        $witness1_address = trim($_POST['witness1_address'] ?? '');
        $witness2_name = trim($_POST['witness2_name'] ?? '');
        $witness2_address = trim($_POST['witness2_address'] ?? '');
        $kebele_id = intval($_POST['kebele_id'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');
        
        // Validate form data
        if (empty($husband_id)) {
            $errors[] = 'Husband is required.';
        }
        
        if (empty($wife_id)) {
            $errors[] = 'Wife is required.';
        }
        
        if ($husband_id == $wife_id) {
            $errors[] = 'Husband and wife cannot be the same person.';
        }
        
        if (empty($marriage_date)) {
            $errors[] = 'Marriage date is required.';
        } else {
            // Validate date format
            $date = date_create_from_format('Y-m-d', $marriage_date);
            if (!$date || date_format($date, 'Y-m-d') !== $marriage_date) {
                $errors[] = 'Invalid date format. Please use YYYY-MM-DD.';
            } else {
                // Check if date is in the future
                $today = new DateTime();
                if ($date > $today) {
                    $errors[] = 'Marriage date cannot be in the future.';
                }
            }
        }
        
        if (empty($marriage_place)) {
            $errors[] = 'Marriage place is required.';
        }
        
        if (empty($witness1_name)) {
            $errors[] = 'First witness name is required.';
        }
        
        if (empty($witness1_address)) {
            $errors[] = 'First witness address is required.';
        }
        
        if (empty($witness2_name)) {
            $errors[] = 'Second witness name is required.';
        }
        
        if (empty($witness2_address)) {
            $errors[] = 'Second witness address is required.';
        }
        
        if (empty($kebele_id)) {
            $errors[] = 'Kebele is required.';
        }
        
        // If no errors, process the registration
        if (empty($errors)) {
            try {
                // Start transaction
                $db->beginTransaction();
                
                // Get husband details
                $husband = $db->getRecord("SELECT first_name AS fname, last_name AS lname FROM persons WHERE person_id = ?", [$husband_id]);
                
                if (!$husband) {
                    throw new Exception('Husband not found.');
                }
                
                // Get wife details
                $wife = $db->getRecord("SELECT first_name AS fname, last_name AS lname FROM persons WHERE person_id = ?", [$wife_id]);
                
                if (!$wife) {
                    throw new Exception('Wife not found.');
                }
                
                // Generate registration number
                $registration_number = 'MR' . date('YmdHis') . rand(1000, 9999);

                // Derive town_id from the kebele (2026-12-07 fix): without it the
                // record was invisible to town admins and town reports, whose
                // scope is town_id. The kebele -> town link is authoritative.
                $kebele_row = $db->getRecord("SELECT town_id FROM kebeles WHERE kebele_id = ?", [$kebele_id]);
                if (!$kebele_row) {
                    throw new Exception('Kebele not found.');
                }
                $town_id = $kebele_row['town_id'];

                // Create marriage record
                $marriage_data = [
                    'husband_id' => $husband_id,
                    'wife_id' => $wife_id,
                    'date_of_marriage' => $marriage_date,
                    'place_of_marriage' => $marriage_place,
                    'witness1_name' => $witness1_name,
                    'witness1_address' => $witness1_address,
                    'witness2_name' => $witness2_name,
                    'witness2_address' => $witness2_address,
                    'registration_date' => date('Y-m-d'),
                    'registration_number' => $registration_number,
                    'kebele_id' => $kebele_id,
                    'town_id' => $town_id,
                    'notes' => $notes,
                    'registered_by' => $session->getUserId(),
                    'status' => 'Pending'
                ];
                
                $marriage_id = $db->insert('marriage_records', $marriage_data);
                
                if (!$marriage_id) {
                    throw new Exception('Failed to insert marriage record.');
                }
                
                // Log the activity
                log_activity('Registered marriage between ' . $husband['fname'] . ' ' . $husband['lname'] . ' and ' . $wife['fname'] . ' ' . $wife['lname'], 'marriage_registration', $marriage_id);

                // Commit transaction
                $db->commit();
                
                // Set success message
                $success = 'Marriage registration submitted successfully. Registration Number: ' . $registration_number;
                
                // Clear form data
                $husband_id = $wife_id = $marriage_date = $marriage_place = '';
                $witness1_name = $witness1_address = $witness2_name = $witness2_address = '';
                $kebele_id = $notes = '';
                
            } catch (Exception $e) {
                // Rollback transaction
                $db->rollback();
                
                // Log error
                log_error('Marriage Registration Error: ' . $e->getMessage());
                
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
            <h2 class="form-title">Marriage Registration Form</h2>
            <p class="form-description">Register a marriage in the system. Fields marked with <span class="text-danger">*</span> are required.</p>
        </div>

        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="marriageRegistrationForm" class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
            
            <div class="form-section">
                <h3 class="form-section-title">Couple Information</h3>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="husband_id">Husband <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-male"></i></span>
                                <select class="form-control" id="husband_id" name="husband_id" required>
                                    <option value="">-- Select Husband --</option>
                                    <?php foreach ($persons_list as $person): ?>
                                        <?php if ($person['gender'] === 'Male'): ?>
                                            <option value="<?php echo $person['person_id']; ?>" <?php echo ($husband_id == $person['person_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($person['fname'] . ' ' . $person['lname'] . ' (' . date('Y-m-d', strtotime($person['date_of_birth'])) . ')'); ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="invalid-feedback">Please select a husband.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="wife_id">Wife <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-female"></i></span>
                                <select class="form-control" id="wife_id" name="wife_id" required>
                                    <option value="">-- Select Wife --</option>
                                    <?php foreach ($persons_list as $person): ?>
                                        <?php if ($person['gender'] === 'Female'): ?>
                                            <option value="<?php echo $person['person_id']; ?>" <?php echo ($wife_id == $person['person_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($person['fname'] . ' ' . $person['lname'] . ' (' . date('Y-m-d', strtotime($person['date_of_birth'])) . ')'); ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="invalid-feedback">Please select a wife.</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h3 class="form-section-title">Marriage Information</h3>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="marriage_date">Marriage Date <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                                <input type="date" class="form-control" id="marriage_date" name="marriage_date" value="<?php echo htmlspecialchars($marriage_date); ?>" required>
                            </div>
                            <div class="invalid-feedback">Please enter the marriage date.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="marriage_place">Marriage Place <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-map-marker"></i></span>
                                <input type="text" class="form-control" id="marriage_place" name="marriage_place" value="<?php echo htmlspecialchars($marriage_place); ?>" placeholder="Enter place of marriage" required>
                            </div>
                            <div class="invalid-feedback">Please enter the place of marriage.</div>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="kebele_id">Kebele <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa fa-building"></i></span>
                        <select class="form-control" id="kebele_id" name="kebele_id" required>
                            <option value="">-- Select Kebele --</option>
                            <?php foreach ($kebeles as $kebele): ?>
                                <option value="<?php echo $kebele['kebele_id']; ?>" <?php echo ($kebele_id == $kebele['kebele_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($kebele['kebele_name'] . ' (' . $kebele['town_name'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="invalid-feedback">Please select a kebele.</div>
                </div>
            </div>
            
            <div class="form-section">
                <h3 class="form-section-title">Witness Information</h3>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="witness1_name">First Witness Name <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-user"></i></span>
                                <input type="text" class="form-control" id="witness1_name" name="witness1_name" value="<?php echo htmlspecialchars($witness1_name); ?>" placeholder="Enter first witness name" required>
                            </div>
                            <div class="invalid-feedback">Please enter the first witness name.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="witness1_address">First Witness Address <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-home"></i></span>
                                <input type="text" class="form-control" id="witness1_address" name="witness1_address" value="<?php echo htmlspecialchars($witness1_address); ?>" placeholder="Enter first witness address" required>
                            </div>
                            <div class="invalid-feedback">Please enter the first witness address.</div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="witness2_name">Second Witness Name <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-user"></i></span>
                                <input type="text" class="form-control" id="witness2_name" name="witness2_name" value="<?php echo htmlspecialchars($witness2_name); ?>" placeholder="Enter second witness name" required>
                            </div>
                            <div class="invalid-feedback">Please enter the second witness name.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="witness2_address">Second Witness Address <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-home"></i></span>
                                <input type="text" class="form-control" id="witness2_address" name="witness2_address" value="<?php echo htmlspecialchars($witness2_address); ?>" placeholder="Enter second witness address" required>
                            </div>
                            <div class="invalid-feedback">Please enter the second witness address.</div>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="notes">Additional Notes</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa fa-sticky-note"></i></span>
                        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Enter any additional information"><?php echo htmlspecialchars($notes); ?></textarea>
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
        $('#marriage_date').datepicker({
            format: 'yyyy-mm-dd',
            endDate: '0d',
            autoclose: true
        });
        
        // Form validation
        $('#marriageRegistrationForm').on('submit', function(e) {
            // First run the built-in validation
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
                $(this).addClass('was-validated');
                return false;
            }
            
            // Check if husband and wife are the same person
            var husbandId = $('#husband_id').val();
            var wifeId = $('#wife_id').val();
            
            if (husbandId === wifeId && husbandId !== '') {
                e.preventDefault();
                alert('Husband and wife cannot be the same person.');
                return false;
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
