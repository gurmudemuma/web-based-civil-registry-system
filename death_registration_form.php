<?php
/**
 * Death Registration Form
 *
 * This file provides a form for registering deaths.
 */

// Include system initialization
require_once 'includes/init.php';

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=expired');
}

// Set page title
$page_title = 'Death Registration Form';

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
$person_id = $date_of_death = $place_of_death = $cause_of_death = '';
$informant_name = $informant_relationship = $kebele_id = $notes = '';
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
        $person_id = intval($_POST['person_id'] ?? 0);
        $date_of_death = trim($_POST['date_of_death'] ?? '');
        $place_of_death = trim($_POST['place_of_death'] ?? '');
        $cause_of_death = trim($_POST['cause_of_death'] ?? '');
        $informant_name = trim($_POST['informant_name'] ?? '');
        $informant_relationship = trim($_POST['informant_relationship'] ?? '');
        $kebele_id = intval($_POST['kebele_id'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');
        
        // Validate form data
        if (empty($person_id)) {
            $errors[] = 'Person is required.';
        }
        
        if (empty($date_of_death)) {
            $errors[] = 'Date of death is required.';
        } else {
            // Validate date format
            $date = date_create_from_format('Y-m-d', $date_of_death);
            if (!$date || date_format($date, 'Y-m-d') !== $date_of_death) {
                $errors[] = 'Invalid date format. Please use YYYY-MM-DD.';
            } else {
                // Check if date is in the future
                $today = new DateTime();
                if ($date > $today) {
                    $errors[] = 'Date of death cannot be in the future.';
                }
            }
        }
        
        if (empty($place_of_death)) {
            $errors[] = 'Place of death is required.';
        }
        
        if (empty($informant_name)) {
            $errors[] = 'Informant name is required.';
        }
        
        if (empty($informant_relationship)) {
            $errors[] = 'Informant relationship is required.';
        }
        
        if (empty($kebele_id)) {
            $errors[] = 'Kebele is required.';
        }
        
        // If no errors, process the registration
        if (empty($errors)) {
            try {
                // Start transaction
                $db->beginTransaction();
                
                // Get person details
                $person = $db->getRecord("SELECT first_name AS fname, last_name AS lname FROM persons WHERE person_id = ?", [$person_id]);
                
                if (!$person) {
                    throw new Exception('Person not found.');
                }
                
                // Generate registration number
                $registration_number = 'DR' . date('YmdHis') . rand(1000, 9999);

                // Derive town_id from the kebele (2026-12-07 fix): without it the
                // record was invisible to town admins and town reports, whose
                // scope is town_id. The kebele -> town link is authoritative.
                $kebele_row = $db->getRecord("SELECT town_id FROM kebeles WHERE kebele_id = ?", [$kebele_id]);
                if (!$kebele_row) {
                    throw new Exception('Kebele not found.');
                }
                $town_id = $kebele_row['town_id'];

                // Create death record
                $death_data = [
                    'person_id' => $person_id,
                    'date_of_death' => $date_of_death,
                    'place_of_death' => $place_of_death,
                    'cause_of_death' => $cause_of_death,
                    'informant_name' => $informant_name,
                    'informant_relationship' => $informant_relationship,
                    'registration_date' => date('Y-m-d'),
                    'registration_number' => $registration_number,
                    'kebele_id' => $kebele_id,
                    'town_id' => $town_id,
                    'notes' => $notes,
                    'registered_by' => $session->getUserId(),
                    'status' => 'Pending'
                ];
                
                $death_id = $db->insert('death_records', $death_data);
                
                if (!$death_id) {
                    throw new Exception('Failed to insert death record.');
                }
                
                // Update person status
                $update_data = [
                    'status' => 'deceased',
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                $result = $db->update('persons', $update_data, 'person_id = ?', [$person_id]);
                
                if (!$result) {
                    throw new Exception('Failed to update person status.');
                }
                
                // Log the activity
                log_activity('Registered death for ' . $person['fname'] . ' ' . $person['lname'], 'death_registration', $death_id);

                // Commit transaction
                $db->commit();
                
                // Set success message
                $success = 'Death registration submitted successfully. Registration Number: ' . $registration_number;
                
                // Clear form data
                $person_id = $date_of_death = $place_of_death = $cause_of_death = '';
                $informant_name = $informant_relationship = $kebele_id = $notes = '';
                
            } catch (Exception $e) {
                // Rollback transaction
                $db->rollback();
                
                // Log error
                log_error('Death Registration Error: ' . $e->getMessage());
                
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
            <h2 class="form-title">Death Registration Form</h2>
            <p class="form-description">Register a death in the system. Fields marked with <span class="text-danger">*</span> are required.</p>
        </div>

        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="deathRegistrationForm" class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
            
            <div class="form-section">
                <h3 class="form-section-title">Person Information</h3>
                
                <div class="form-group">
                    <label for="person_id">Person <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa fa-user"></i></span>
                        <select class="form-control" id="person_id" name="person_id" required>
                            <option value="">-- Select Person --</option>
                            <?php foreach ($persons_list as $person): ?>
                                <option value="<?php echo $person['person_id']; ?>" <?php echo ($person_id == $person['person_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($person['fname'] . ' ' . $person['lname'] . ' (' . $person['gender'] . ', ' . date('Y-m-d', strtotime($person['date_of_birth'])) . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="invalid-feedback">Please select a person.</div>
                </div>
            </div>
            
            <div class="form-section">
                <h3 class="form-section-title">Death Information</h3>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="date_of_death">Date of Death <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                                <input type="date" class="form-control" id="date_of_death" name="date_of_death" value="<?php echo htmlspecialchars($date_of_death); ?>" required>
                            </div>
                            <div class="invalid-feedback">Please enter the date of death.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="place_of_death">Place of Death <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-map-marker"></i></span>
                                <input type="text" class="form-control" id="place_of_death" name="place_of_death" value="<?php echo htmlspecialchars($place_of_death); ?>" placeholder="Enter place of death" required>
                            </div>
                            <div class="invalid-feedback">Please enter the place of death.</div>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="cause_of_death">Cause of Death</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa fa-stethoscope"></i></span>
                        <input type="text" class="form-control" id="cause_of_death" name="cause_of_death" value="<?php echo htmlspecialchars($cause_of_death); ?>" placeholder="Enter cause of death">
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
                <h3 class="form-section-title">Informant Information</h3>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="informant_name">Informant Name <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-user"></i></span>
                                <input type="text" class="form-control" id="informant_name" name="informant_name" value="<?php echo htmlspecialchars($informant_name); ?>" placeholder="Enter informant name" required>
                            </div>
                            <div class="invalid-feedback">Please enter the informant's name.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="informant_relationship">Relationship to Deceased <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-users"></i></span>
                                <input type="text" class="form-control" id="informant_relationship" name="informant_relationship" value="<?php echo htmlspecialchars($informant_relationship); ?>" placeholder="Enter relationship" required>
                            </div>
                            <div class="invalid-feedback">Please enter the informant's relationship to the deceased.</div>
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
        $('#date_of_death').datepicker({
            format: 'yyyy-mm-dd',
            endDate: '0d',
            autoclose: true
        });
        
        // Form validation
        $('#deathRegistrationForm').on('submit', function(e) {
            // First run the built-in validation
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
                $(this).addClass('was-validated');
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
