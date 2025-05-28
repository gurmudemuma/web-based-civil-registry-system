<?php
/**
 * Death Registration Module
 *
 * This module handles the registration of deaths in the Civil and Vital Event Registration System.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Death Registration';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}

// Initialize variables
$page_error = '';
$page_success = '';
$form_data = [];
$validation_errors = [];

// Get kebele list for dropdown
$kebele_list = [];
try {
    if ($session->isAdmin() || $session->isTownAdmin()) {
        // Admin and Town Admin can see all kebeles
        $sql = "SELECT k.kebele_id, k.kebele_name, t.town_name
                FROM kebeles k
                JOIN towns t ON k.town_id = t.town_id
                ORDER BY t.town_name, k.kebele_name";
        $kebele_list = $db->getRecords($sql);
    } elseif ($session->isKebeleAdmin()) {
        // Kebele Admin can only see their kebele
        $sql = "SELECT k.kebele_id, k.kebele_name, t.town_name
                FROM kebeles k
                JOIN towns t ON k.town_id = t.town_id
                JOIN account a ON k.kebele_id = a.kebele_id
                WHERE a.account_id = ?
                ORDER BY k.kebele_name";
        $kebele_list = $db->getRecords($sql, [$session->getUserId()]);
    } else {
        // Resident can only see their kebele
        $sql = "SELECT k.kebele_id, k.kebele_name, t.town_name
                FROM kebeles k
                JOIN towns t ON k.town_id = t.town_id
                JOIN account a ON k.kebele_id = a.kebele_id
                WHERE a.account_id = ?
                ORDER BY k.kebele_name";
        $kebele_list = $db->getRecords($sql, [$session->getUserId()]);
    }
} catch (Exception $e) {
    $page_error = 'Error loading kebele list: ' . $e->getMessage();
}

// Get persons list for dropdown
$persons_list = [];
try {
    if ($session->isAdmin() || $session->isTownAdmin()) {
        // Admin and Town Admin can see all persons
        $sql = "SELECT p.person_id, p.fname, p.lname, p.gender, p.date_of_birth, k.kebele_name, t.town_name
                FROM persons p
                JOIN kebeles k ON p.kebele_id = k.kebele_id
                JOIN towns t ON k.town_id = t.town_id
                ORDER BY p.fname, p.lname";
        $persons_list = $db->getRecords($sql);
    } elseif ($session->isKebeleAdmin()) {
        // Kebele Admin can only see persons in their kebele
        $sql = "SELECT p.person_id, p.fname, p.lname, p.gender, p.date_of_birth, k.kebele_name, t.town_name
                FROM persons p
                JOIN kebeles k ON p.kebele_id = k.kebele_id
                JOIN towns t ON k.town_id = t.town_id
                JOIN account a ON k.kebele_id = a.kebele_id
                WHERE a.account_id = ?
                ORDER BY p.fname, p.lname";
        $persons_list = $db->getRecords($sql, [$session->getUserId()]);
    } else {
        // Resident can only see persons in their kebele
        $sql = "SELECT p.person_id, p.fname, p.lname, p.gender, p.date_of_birth, k.kebele_name, t.town_name
                FROM persons p
                JOIN kebeles k ON p.kebele_id = k.kebele_id
                JOIN towns t ON k.town_id = t.town_id
                JOIN account a ON k.kebele_id = a.kebele_id
                WHERE a.account_id = ?
                ORDER BY p.fname, p.lname";
        $persons_list = $db->getRecords($sql, [$session->getUserId()]);
    }
} catch (Exception $e) {
    $page_error = 'Error loading persons list: ' . $e->getMessage();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        // Get form data
        $form_data = [
            'person_id' => intval($_POST['person_id'] ?? 0),
            'date_of_death' => trim($_POST['date_of_death'] ?? ''),
            'place_of_death' => trim($_POST['place_of_death'] ?? ''),
            'cause_of_death' => trim($_POST['cause_of_death'] ?? ''),
            'informant_name' => trim($_POST['informant_name'] ?? ''),
            'informant_relationship' => trim($_POST['informant_relationship'] ?? ''),
            'kebele_id' => intval($_POST['kebele_id'] ?? 0),
            'notes' => trim($_POST['notes'] ?? '')
        ];

        // Validate form data
        if ($form_data['person_id'] <= 0) {
            $validation_errors['person_id'] = 'Person is required.';
        }

        if (empty($form_data['date_of_death'])) {
            $validation_errors['date_of_death'] = 'Date of death is required.';
        } elseif (strtotime($form_data['date_of_death']) > time()) {
            $validation_errors['date_of_death'] = 'Date of death cannot be in the future.';
        }

        if (empty($form_data['place_of_death'])) {
            $validation_errors['place_of_death'] = 'Place of death is required.';
        } else if (!preg_match('/^[A-Za-z0-9\s\-\.,\/]+$/', $form_data['place_of_death'])) {
            $validation_errors['place_of_death'] = 'Place of death should contain only letters, numbers, spaces, and common punctuation.';
        }

        if (empty($form_data['cause_of_death'])) {
            $validation_errors['cause_of_death'] = 'Cause of death is required.';
        } else if (!preg_match('/^[A-Za-z0-9\s\-\.,\/\(\)]+$/', $form_data['cause_of_death'])) {
            $validation_errors['cause_of_death'] = 'Cause of death should contain only letters, numbers, spaces, and common punctuation.';
        }

        if (empty($form_data['informant_name'])) {
            $validation_errors['informant_name'] = 'Informant name is required.';
        } else if (!preg_match('/^[A-Za-z\s\-\.]+$/', $form_data['informant_name'])) {
            $validation_errors['informant_name'] = 'Informant name should contain only letters, spaces, hyphens, and periods.';
        }

        if (empty($form_data['informant_relationship'])) {
            $validation_errors['informant_relationship'] = 'Informant relationship is required.';
        } else if (!preg_match('/^[A-Za-z\s\-]+$/', $form_data['informant_relationship'])) {
            $validation_errors['informant_relationship'] = 'Informant relationship should contain only letters, spaces, and hyphens.';
        }

        if ($form_data['kebele_id'] <= 0) {
            $validation_errors['kebele_id'] = 'Kebele is required.';
        }

        // Validate notes if provided
        if (!empty($form_data['notes']) && !preg_match('/^[A-Za-z0-9\s\-\.,\/\(\)\'\"\:\;]+$/', $form_data['notes'])) {
            $validation_errors['notes'] = 'Notes should contain only letters, numbers, spaces, and common punctuation.';
        }

        // If no validation errors, save the data
        if (empty($validation_errors)) {
            try {
                // Begin transaction
                $db->beginTransaction();

                // Check if person exists
                $sql = "SELECT * FROM persons WHERE person_id = ?";
                $person = $db->getRecord($sql, [$form_data['person_id']]);

                if (!$person) {
                    throw new Exception('Person not found.');
                }

                // Check if person is already deceased
                $sql = "SELECT * FROM death_records WHERE person_id = ?";
                $existing_death = $db->getRecord($sql, [$form_data['person_id']]);

                if ($existing_death) {
                    throw new Exception('Death record already exists for this person.');
                }

                // Create death record
                $death_data = [
                    'person_id' => $form_data['person_id'],
                    'date_of_death' => $form_data['date_of_death'],
                    'place_of_death' => $form_data['place_of_death'],
                    'cause_of_death' => $form_data['cause_of_death'],
                    'informant_name' => $form_data['informant_name'],
                    'informant_relationship' => $form_data['informant_relationship'],
                    'kebele_id' => $form_data['kebele_id'],
                    'notes' => $form_data['notes'],
                    'status' => 'pending',
                    'registered_by' => $session->getUserId(),
                    'registered_at' => date('Y-m-d H:i:s')
                ];

                $death_id = $db->insert('death_records', $death_data);

                if (!$death_id) {
                    throw new Exception('Failed to create death record.');
                }

                // Update person status
                $update_data = [
                    'status' => 'deceased',
                    'updated_at' => date('Y-m-d H:i:s'),
                    'updated_by' => $session->getUserId()
                ];

                $result = $db->update('persons', $update_data, 'person_id = ?', [$form_data['person_id']]);

                if (!$result) {
                    throw new Exception('Failed to update person status.');
                }

                // Log the activity
                log_activity('Death registration created for ' . $person['fname'] . ' ' . $person['lname'], 'death_registration', $death_id);

                // Commit transaction
                $db->commit();

                // Set success message
                $page_success = 'Death registration submitted successfully.';

                // Clear form data
                $form_data = [];

            } catch (Exception $e) {
                // Rollback transaction
                $db->rollback();

                $page_error = 'Error saving death registration: ' . $e->getMessage();
            }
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
    <h1 class="h2">Death Registration</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="death_records.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-list"></i> View Death Records
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Death Registration Form</h5>
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">

                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="mb-3">Deceased Person Information</h5>

                            <div class="form-group">
                                <label for="person_id">Person <span class="text-danger">*</span></label>
                                <select class="form-control <?php echo isset($validation_errors['person_id']) ? 'is-invalid' : ''; ?>" id="person_id" name="person_id">
                                    <option value="">-- Select Person --</option>
                                    <?php foreach ($persons_list as $person): ?>
                                        <option value="<?php echo $person['person_id']; ?>" <?php echo (isset($form_data['person_id']) && $form_data['person_id'] == $person['person_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($person['fname'] . ' ' . $person['lname'] . ' (' . $person['gender'] . ', ' . date('Y-m-d', strtotime($person['date_of_birth'])) . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($validation_errors['person_id'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['person_id']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="date_of_death">Date of Death <span class="text-danger">*</span></label>
                                <input type="date" class="form-control <?php echo isset($validation_errors['date_of_death']) ? 'is-invalid' : ''; ?>" id="date_of_death" name="date_of_death" value="<?php echo htmlspecialchars($form_data['date_of_death'] ?? ''); ?>">
                                <?php if (isset($validation_errors['date_of_death'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['date_of_death']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="place_of_death">Place of Death <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php echo isset($validation_errors['place_of_death']) ? 'is-invalid' : ''; ?>" id="place_of_death" name="place_of_death" value="<?php echo htmlspecialchars($form_data['place_of_death'] ?? ''); ?>">
                                <?php if (isset($validation_errors['place_of_death'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['place_of_death']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="cause_of_death">Cause of Death <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php echo isset($validation_errors['cause_of_death']) ? 'is-invalid' : ''; ?>" id="cause_of_death" name="cause_of_death" value="<?php echo htmlspecialchars($form_data['cause_of_death'] ?? ''); ?>">
                                <?php if (isset($validation_errors['cause_of_death'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['cause_of_death']; ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h5 class="mb-3">Informant Information</h5>

                            <div class="form-group">
                                <label for="informant_name">Informant Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php echo isset($validation_errors['informant_name']) ? 'is-invalid' : ''; ?>" id="informant_name" name="informant_name" value="<?php echo htmlspecialchars($form_data['informant_name'] ?? ''); ?>">
                                <?php if (isset($validation_errors['informant_name'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['informant_name']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="informant_relationship">Relationship to Deceased <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php echo isset($validation_errors['informant_relationship']) ? 'is-invalid' : ''; ?>" id="informant_relationship" name="informant_relationship" value="<?php echo htmlspecialchars($form_data['informant_relationship'] ?? ''); ?>">
                                <?php if (isset($validation_errors['informant_relationship'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['informant_relationship']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="kebele_id">Kebele <span class="text-danger">*</span></label>
                                <select class="form-control <?php echo isset($validation_errors['kebele_id']) ? 'is-invalid' : ''; ?>" id="kebele_id" name="kebele_id">
                                    <option value="">-- Select Kebele --</option>
                                    <?php foreach ($kebele_list as $kebele): ?>
                                        <option value="<?php echo $kebele['kebele_id']; ?>" <?php echo (isset($form_data['kebele_id']) && $form_data['kebele_id'] == $kebele['kebele_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($kebele['kebele_name'] . ' (' . $kebele['town_name'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($validation_errors['kebele_id'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['kebele_id']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="notes">Additional Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo htmlspecialchars($form_data['notes'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Submit Registration
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <i class="fa fa-refresh"></i> Reset Form
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
