<?php
/**
 * Divorce Registration Module
 *
 * This module handles the registration of divorces in the Civil and Vital Event Registration System.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Divorce Registration';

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

// Get marriage records for dropdown
$marriage_list = [];
try {
    if ($session->isAdmin() || $session->isTownAdmin()) {
        // Admin and Town Admin can see all marriages
        $sql = "SELECT m.marriage_id, h.fname as husband_fname, h.lname as husband_lname,
                w.fname as wife_fname, w.lname as wife_lname, m.marriage_date, k.kebele_name, t.town_name
                FROM marriage_records m
                JOIN persons h ON m.husband_id = h.person_id
                JOIN persons w ON m.wife_id = w.person_id
                JOIN kebeles k ON m.kebele_id = k.kebele_id
                JOIN towns t ON k.town_id = t.town_id
                WHERE m.status = 'approved'
                ORDER BY m.marriage_date DESC";
        $marriage_list = $db->getRecords($sql);
    } elseif ($session->isKebeleAdmin()) {
        // Kebele Admin can only see marriages in their kebele
        $sql = "SELECT m.marriage_id, h.fname as husband_fname, h.lname as husband_lname,
                w.fname as wife_fname, w.lname as wife_lname, m.marriage_date, k.kebele_name, t.town_name
                FROM marriage_records m
                JOIN persons h ON m.husband_id = h.person_id
                JOIN persons w ON m.wife_id = w.person_id
                JOIN kebeles k ON m.kebele_id = k.kebele_id
                JOIN towns t ON k.town_id = t.town_id
                JOIN account a ON k.kebele_id = a.kebele_id
                WHERE a.account_id = ? AND m.status = 'approved'
                ORDER BY m.marriage_date DESC";
        $marriage_list = $db->getRecords($sql, [$session->getUserId()]);
    } else {
        // Resident can only see marriages in their kebele
        $sql = "SELECT m.marriage_id, h.fname as husband_fname, h.lname as husband_lname,
                w.fname as wife_fname, w.lname as wife_lname, m.marriage_date, k.kebele_name, t.town_name
                FROM marriage_records m
                JOIN persons h ON m.husband_id = h.person_id
                JOIN persons w ON m.wife_id = w.person_id
                JOIN kebeles k ON m.kebele_id = k.kebele_id
                JOIN towns t ON k.town_id = t.town_id
                JOIN account a ON k.kebele_id = a.kebele_id
                WHERE a.account_id = ? AND m.status = 'approved'
                ORDER BY m.marriage_date DESC";
        $marriage_list = $db->getRecords($sql, [$session->getUserId()]);
    }
} catch (Exception $e) {
    $page_error = 'Error loading marriage list: ' . $e->getMessage();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        // Get form data
        $form_data = [
            'marriage_id' => intval($_POST['marriage_id'] ?? 0),
            'divorce_date' => trim($_POST['divorce_date'] ?? ''),
            'divorce_reason' => trim($_POST['divorce_reason'] ?? ''),
            'court_name' => trim($_POST['court_name'] ?? ''),
            'court_case_number' => trim($_POST['court_case_number'] ?? ''),
            'kebele_id' => intval($_POST['kebele_id'] ?? 0),
            'notes' => trim($_POST['notes'] ?? '')
        ];

        // Validate form data
        if ($form_data['marriage_id'] <= 0) {
            $validation_errors['marriage_id'] = 'Marriage is required.';
        }

        if (empty($form_data['divorce_date'])) {
            $validation_errors['divorce_date'] = 'Divorce date is required.';
        } elseif (strtotime($form_data['divorce_date']) > time()) {
            $validation_errors['divorce_date'] = 'Divorce date cannot be in the future.';
        }

        if (empty($form_data['divorce_reason'])) {
            $validation_errors['divorce_reason'] = 'Divorce reason is required.';
        } else if (!preg_match('/^[A-Za-z0-9\s\-\.,\/\(\)\'\"\:\;]+$/', $form_data['divorce_reason'])) {
            $validation_errors['divorce_reason'] = 'Divorce reason should contain only letters, numbers, spaces, and common punctuation.';
        }

        if (empty($form_data['court_name'])) {
            $validation_errors['court_name'] = 'Court name is required.';
        } else if (!preg_match('/^[A-Za-z0-9\s\-\.]+$/', $form_data['court_name'])) {
            $validation_errors['court_name'] = 'Court name should contain only letters, numbers, spaces, hyphens, and periods.';
        }

        if (empty($form_data['court_case_number'])) {
            $validation_errors['court_case_number'] = 'Court case number is required.';
        } else if (!preg_match('/^[A-Za-z0-9\-\/\.]+$/', $form_data['court_case_number'])) {
            $validation_errors['court_case_number'] = 'Court case number should contain only letters, numbers, hyphens, slashes, and periods.';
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

                // Check if marriage exists
                $sql = "SELECT * FROM marriage_records WHERE marriage_id = ?";
                $marriage = $db->getRecord($sql, [$form_data['marriage_id']]);

                if (!$marriage) {
                    throw new Exception('Marriage not found.');
                }

                // Check if divorce already exists
                $sql = "SELECT * FROM divorce_records WHERE marriage_id = ?";
                $existing_divorce = $db->getRecord($sql, [$form_data['marriage_id']]);

                if ($existing_divorce) {
                    throw new Exception('Divorce record already exists for this marriage.');
                }

                // Create divorce record
                $divorce_data = [
                    'marriage_id' => $form_data['marriage_id'],
                    'divorce_date' => $form_data['divorce_date'],
                    'divorce_reason' => $form_data['divorce_reason'],
                    'court_name' => $form_data['court_name'],
                    'court_case_number' => $form_data['court_case_number'],
                    'kebele_id' => $form_data['kebele_id'],
                    'notes' => $form_data['notes'],
                    'status' => 'pending',
                    'registered_by' => $session->getUserId(),
                    'registered_at' => date('Y-m-d H:i:s')
                ];

                $divorce_id = $db->insert('divorce_records', $divorce_data);

                if (!$divorce_id) {
                    throw new Exception('Failed to create divorce record.');
                }

                // Update marriage status
                $update_data = [
                    'status' => 'divorced',
                    'updated_at' => date('Y-m-d H:i:s'),
                    'updated_by' => $session->getUserId()
                ];

                $result = $db->update('marriage_records', $update_data, 'marriage_id = ?', [$form_data['marriage_id']]);

                if (!$result) {
                    throw new Exception('Failed to update marriage status.');
                }

                // Update husband's marital status
                $update_data = [
                    'marital_status' => 'divorced',
                    'updated_at' => date('Y-m-d H:i:s'),
                    'updated_by' => $session->getUserId()
                ];

                $result = $db->update('persons', $update_data, 'person_id = ?', [$marriage['husband_id']]);

                if (!$result) {
                    throw new Exception('Failed to update husband\'s marital status.');
                }

                // Update wife's marital status
                $update_data = [
                    'marital_status' => 'divorced',
                    'updated_at' => date('Y-m-d H:i:s'),
                    'updated_by' => $session->getUserId()
                ];

                $result = $db->update('persons', $update_data, 'person_id = ?', [$marriage['wife_id']]);

                if (!$result) {
                    throw new Exception('Failed to update wife\'s marital status.');
                }

                // Log the activity
                log_activity('Divorce registration created for marriage ID ' . $form_data['marriage_id'], 'divorce_registration', $divorce_id);

                // Commit transaction
                $db->commit();

                // Set success message
                $page_success = 'Divorce registration submitted successfully.';

                // Clear form data
                $form_data = [];

            } catch (Exception $e) {
                // Rollback transaction
                $db->rollback();

                $page_error = 'Error saving divorce registration: ' . $e->getMessage();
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
    <h1 class="h2">Divorce Registration</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="divorce_records.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-list"></i> View Divorce Records
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Divorce Registration Form</h5>
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">

                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="mb-3">Marriage Information</h5>

                            <div class="form-group">
                                <label for="marriage_id">Marriage <span class="text-danger">*</span></label>
                                <select class="form-control <?php echo isset($validation_errors['marriage_id']) ? 'is-invalid' : ''; ?>" id="marriage_id" name="marriage_id">
                                    <option value="">-- Select Marriage --</option>
                                    <?php foreach ($marriage_list as $marriage): ?>
                                        <option value="<?php echo $marriage['marriage_id']; ?>" <?php echo (isset($form_data['marriage_id']) && $form_data['marriage_id'] == $marriage['marriage_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($marriage['husband_fname'] . ' ' . $marriage['husband_lname'] . ' & ' . $marriage['wife_fname'] . ' ' . $marriage['wife_lname'] . ' (' . date('Y-m-d', strtotime($marriage['marriage_date'])) . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($validation_errors['marriage_id'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['marriage_id']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="divorce_date">Divorce Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control <?php echo isset($validation_errors['divorce_date']) ? 'is-invalid' : ''; ?>" id="divorce_date" name="divorce_date" value="<?php echo htmlspecialchars($form_data['divorce_date'] ?? ''); ?>">
                                <?php if (isset($validation_errors['divorce_date'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['divorce_date']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="divorce_reason">Divorce Reason <span class="text-danger">*</span></label>
                                <textarea class="form-control <?php echo isset($validation_errors['divorce_reason']) ? 'is-invalid' : ''; ?>" id="divorce_reason" name="divorce_reason" rows="3"><?php echo htmlspecialchars($form_data['divorce_reason'] ?? ''); ?></textarea>
                                <?php if (isset($validation_errors['divorce_reason'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['divorce_reason']; ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h5 class="mb-3">Court Information</h5>

                            <div class="form-group">
                                <label for="court_name">Court Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php echo isset($validation_errors['court_name']) ? 'is-invalid' : ''; ?>" id="court_name" name="court_name" value="<?php echo htmlspecialchars($form_data['court_name'] ?? ''); ?>">
                                <?php if (isset($validation_errors['court_name'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['court_name']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="court_case_number">Court Case Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php echo isset($validation_errors['court_case_number']) ? 'is-invalid' : ''; ?>" id="court_case_number" name="court_case_number" value="<?php echo htmlspecialchars($form_data['court_case_number'] ?? ''); ?>">
                                <?php if (isset($validation_errors['court_case_number'])): ?>
                                    <div class="invalid-feedback"><?php echo $validation_errors['court_case_number']; ?></div>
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
