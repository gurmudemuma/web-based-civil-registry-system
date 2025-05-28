<?php
/**
 * Marriage Registration Module
 *
 * This module handles the registration of marriages in the Civil and Vital Event Registration System.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Marriage Registration';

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
                WHERE p.status = 'active'
                ORDER BY p.fname, p.lname";
        $persons_list = $db->getRecords($sql);
    } elseif ($session->isKebeleAdmin()) {
        // Kebele Admin can only see persons in their kebele
        $sql = "SELECT p.person_id, p.fname, p.lname, p.gender, p.date_of_birth, k.kebele_name, t.town_name
                FROM persons p
                JOIN kebeles k ON p.kebele_id = k.kebele_id
                JOIN towns t ON k.town_id = t.town_id
                JOIN account a ON k.kebele_id = a.kebele_id
                WHERE a.account_id = ? AND p.status = 'active'
                ORDER BY p.fname, p.lname";
        $persons_list = $db->getRecords($sql, [$session->getUserId()]);
    } else {
        // Resident can only see persons in their kebele
        $sql = "SELECT p.person_id, p.fname, p.lname, p.gender, p.date_of_birth, k.kebele_name, t.town_name
                FROM persons p
                JOIN kebeles k ON p.kebele_id = k.kebele_id
                JOIN towns t ON k.town_id = t.town_id
                JOIN account a ON k.kebele_id = a.kebele_id
                WHERE a.account_id = ? AND p.status = 'active'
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
            'husband_id' => intval($_POST['husband_id'] ?? 0),
            'wife_id' => intval($_POST['wife_id'] ?? 0),
            'marriage_date' => trim($_POST['marriage_date'] ?? ''),
            'marriage_place' => trim($_POST['marriage_place'] ?? ''),
            'witness1_name' => trim($_POST['witness1_name'] ?? ''),
            'witness1_address' => trim($_POST['witness1_address'] ?? ''),
            'witness2_name' => trim($_POST['witness2_name'] ?? ''),
            'witness2_address' => trim($_POST['witness2_address'] ?? ''),
            'kebele_id' => intval($_POST['kebele_id'] ?? 0),
            'notes' => trim($_POST['notes'] ?? '')
        ];

        // Validate form data
        if ($form_data['husband_id'] <= 0) {
            $validation_errors['husband_id'] = 'Husband is required.';
        }

        if ($form_data['wife_id'] <= 0) {
            $validation_errors['wife_id'] = 'Wife is required.';
        }

        if ($form_data['husband_id'] == $form_data['wife_id']) {
            $validation_errors['husband_id'] = 'Husband and wife cannot be the same person.';
            $validation_errors['wife_id'] = 'Husband and wife cannot be the same person.';
        }

        if (empty($form_data['marriage_date'])) {
            $validation_errors['marriage_date'] = 'Marriage date is required.';
        } elseif (strtotime($form_data['marriage_date']) > time()) {
            $validation_errors['marriage_date'] = 'Marriage date cannot be in the future.';
        }

        if (empty($form_data['marriage_place'])) {
            $validation_errors['marriage_place'] = 'Marriage place is required.';
        } else if (!preg_match('/^[A-Za-z0-9\s\-\.,\/]+$/', $form_data['marriage_place'])) {
            $validation_errors['marriage_place'] = 'Marriage place should contain only letters, numbers, spaces, and common punctuation.';
        }

        if (empty($form_data['witness1_name'])) {
            $validation_errors['witness1_name'] = 'First witness name is required.';
        } else if (!preg_match('/^[A-Za-z\s\-\.]+$/', $form_data['witness1_name'])) {
            $validation_errors['witness1_name'] = 'First witness name should contain only letters, spaces, hyphens, and periods.';
        }

        if (empty($form_data['witness1_address'])) {
            $validation_errors['witness1_address'] = 'First witness address is required.';
        } else if (!preg_match('/^[A-Za-z0-9\s\-\.,\/\#]+$/', $form_data['witness1_address'])) {
            $validation_errors['witness1_address'] = 'First witness address should contain only letters, numbers, spaces, and common punctuation.';
        }

        if (empty($form_data['witness2_name'])) {
            $validation_errors['witness2_name'] = 'Second witness name is required.';
        } else if (!preg_match('/^[A-Za-z\s\-\.]+$/', $form_data['witness2_name'])) {
            $validation_errors['witness2_name'] = 'Second witness name should contain only letters, spaces, hyphens, and periods.';
        }

        if (empty($form_data['witness2_address'])) {
            $validation_errors['witness2_address'] = 'Second witness address is required.';
        } else if (!preg_match('/^[A-Za-z0-9\s\-\.,\/\#]+$/', $form_data['witness2_address'])) {
            $validation_errors['witness2_address'] = 'Second witness address should contain only letters, numbers, spaces, and common punctuation.';
        }

        // Validate notes if provided
        if (!empty($form_data['notes']) && !preg_match('/^[A-Za-z0-9\s\-\.,\/\(\)\'\"\:\;]+$/', $form_data['notes'])) {
            $validation_errors['notes'] = 'Notes should contain only letters, numbers, spaces, and common punctuation.';
        }

        if ($form_data['kebele_id'] <= 0) {
            $validation_errors['kebele_id'] = 'Kebele is required.';
        }

        // If no validation errors, save the data
        if (empty($validation_errors)) {
            try {
                // Begin transaction
                $db->beginTransaction();

                // Check if husband exists
                $sql = "SELECT * FROM persons WHERE person_id = ?";
                $husband = $db->getRecord($sql, [$form_data['husband_id']]);

                if (!$husband) {
                    throw new Exception('Husband not found.');
                }

                // Check if wife exists
                $sql = "SELECT * FROM persons WHERE person_id = ?";
                $wife = $db->getRecord($sql, [$form_data['wife_id']]);

                if (!$wife) {
                    throw new Exception('Wife not found.');
                }

                // Check if husband is already married
                $sql = "SELECT * FROM marriage_records WHERE (husband_id = ? OR wife_id = ?) AND status != 'divorced'";
                $existing_marriage = $db->getRecord($sql, [$form_data['husband_id'], $form_data['husband_id']]);

                if ($existing_marriage) {
                    throw new Exception('Husband is already married.');
                }

                // Check if wife is already married
                $sql = "SELECT * FROM marriage_records WHERE (husband_id = ? OR wife_id = ?) AND status != 'divorced'";
                $existing_marriage = $db->getRecord($sql, [$form_data['wife_id'], $form_data['wife_id']]);

                if ($existing_marriage) {
                    throw new Exception('Wife is already married.');
                }

                // Create marriage record
                $marriage_data = [
                    'husband_id' => $form_data['husband_id'],
                    'wife_id' => $form_data['wife_id'],
                    'marriage_date' => $form_data['marriage_date'],
                    'marriage_place' => $form_data['marriage_place'],
                    'witness1_name' => $form_data['witness1_name'],
                    'witness1_address' => $form_data['witness1_address'],
                    'witness2_name' => $form_data['witness2_name'],
                    'witness2_address' => $form_data['witness2_address'],
                    'kebele_id' => $form_data['kebele_id'],
                    'notes' => $form_data['notes'],
                    'status' => 'pending',
                    'registered_by' => $session->getUserId(),
                    'registered_at' => date('Y-m-d H:i:s')
                ];

                $marriage_id = $db->insert('marriage_records', $marriage_data);

                if (!$marriage_id) {
                    throw new Exception('Failed to create marriage record.');
                }

                // Update husband's marital status
                $update_data = [
                    'marital_status' => 'married',
                    'updated_at' => date('Y-m-d H:i:s'),
                    'updated_by' => $session->getUserId()
                ];

                $result = $db->update('persons', $update_data, 'person_id = ?', [$form_data['husband_id']]);

                if (!$result) {
                    throw new Exception('Failed to update husband\'s marital status.');
                }

                // Update wife's marital status
                $update_data = [
                    'marital_status' => 'married',
                    'updated_at' => date('Y-m-d H:i:s'),
                    'updated_by' => $session->getUserId()
                ];

                $result = $db->update('persons', $update_data, 'person_id = ?', [$form_data['wife_id']]);

                if (!$result) {
                    throw new Exception('Failed to update wife\'s marital status.');
                }

                // Log the activity
                log_activity('Marriage registration created for ' . $husband['fname'] . ' ' . $husband['lname'] . ' and ' . $wife['fname'] . ' ' . $wife['lname'], 'marriage_registration', $marriage_id);

                // Commit transaction
                $db->commit();

                // Set success message
                $page_success = 'Marriage registration submitted successfully.';

                // Clear form data
                $form_data = [];

            } catch (Exception $e) {
                // Rollback transaction
                $db->rollback();

                $page_error = 'Error saving marriage registration: ' . $e->getMessage();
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
    <h1 class="h2">Marriage Registration</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="marriage_records.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-list"></i> View Marriage Records
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Marriage Registration Form</h5>
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">

                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="mb-3">Couple Information</h5>

                            <div class="form-group">
                                <label for="husband_id">Husband <span class="text-danger">*</span></label>
                                <select class="form-control <?php echo isset($validation_errors['husband_id']) ? 'is-invalid' : ''; ?>" id="husband_id" name="husband_id">
                                    <option value="">-- Select Husband --</option>
                                    <?php foreach ($persons_list as $person): ?>
                                        <?php if ($person['gender'] === 'Male'): ?>
                                            <option value="<?php echo $person['person_id']; ?>" <?php echo (isset($form_data['husband_id']) && $form_data['husband_id'] == $person['person_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($person['fname'] . ' ' . $person['lname'] . ' (' . date('Y-m-d', strtotime($person['date_of_birth'])) . ')'); ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($validation_errors['husband_id'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['husband_id']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="wife_id">Wife <span class="text-danger">*</span></label>
                                <select class="form-control <?php echo isset($validation_errors['wife_id']) ? 'is-invalid' : ''; ?>" id="wife_id" name="wife_id">
                                    <option value="">-- Select Wife --</option>
                                    <?php foreach ($persons_list as $person): ?>
                                        <?php if ($person['gender'] === 'Female'): ?>
                                            <option value="<?php echo $person['person_id']; ?>" <?php echo (isset($form_data['wife_id']) && $form_data['wife_id'] == $person['person_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($person['fname'] . ' ' . $person['lname'] . ' (' . date('Y-m-d', strtotime($person['date_of_birth'])) . ')'); ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($validation_errors['wife_id'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['wife_id']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="marriage_date">Marriage Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control <?php echo isset($validation_errors['marriage_date']) ? 'is-invalid' : ''; ?>" id="marriage_date" name="marriage_date" value="<?php echo htmlspecialchars($form_data['marriage_date'] ?? ''); ?>">
                                <?php if (isset($validation_errors['marriage_date'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['marriage_date']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="marriage_place">Marriage Place <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php echo isset($validation_errors['marriage_place']) ? 'is-invalid' : ''; ?>" id="marriage_place" name="marriage_place" value="<?php echo htmlspecialchars($form_data['marriage_place'] ?? ''); ?>">
                                <?php if (isset($validation_errors['marriage_place'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['marriage_place']; ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h5 class="mb-3">Witness Information</h5>

                            <div class="form-group">
                                <label for="witness1_name">First Witness Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php echo isset($validation_errors['witness1_name']) ? 'is-invalid' : ''; ?>" id="witness1_name" name="witness1_name" value="<?php echo htmlspecialchars($form_data['witness1_name'] ?? ''); ?>">
                                <?php if (isset($validation_errors['witness1_name'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['witness1_name']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="witness1_address">First Witness Address <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php echo isset($validation_errors['witness1_address']) ? 'is-invalid' : ''; ?>" id="witness1_address" name="witness1_address" value="<?php echo htmlspecialchars($form_data['witness1_address'] ?? ''); ?>">
                                <?php if (isset($validation_errors['witness1_address'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['witness1_address']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="witness2_name">Second Witness Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php echo isset($validation_errors['witness2_name']) ? 'is-invalid' : ''; ?>" id="witness2_name" name="witness2_name" value="<?php echo htmlspecialchars($form_data['witness2_name'] ?? ''); ?>">
                                <?php if (isset($validation_errors['witness2_name'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['witness2_name']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="witness2_address">Second Witness Address <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php echo isset($validation_errors['witness2_address']) ? 'is-invalid' : ''; ?>" id="witness2_address" name="witness2_address" value="<?php echo htmlspecialchars($form_data['witness2_address'] ?? ''); ?>">
                                <?php if (isset($validation_errors['witness2_address'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['witness2_address']; ?></div>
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
