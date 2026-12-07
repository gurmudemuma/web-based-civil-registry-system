<?php
/**
 * Divorce Registration Form
 *
 * This file provides a form for registering divorces.
 */

// Include system initialization
require_once 'includes/init.php';

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=expired');
}

// Set page title
$page_title = 'Divorce Registration Form';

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
$marriage_id = $divorce_date = $divorce_reason = $court_name = '';
$court_case_number = $kebele_id = $notes = '';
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

// Get marriage records for dropdown
$marriage_list = [];
try {
    if ($session->isAdmin() || $session->isTownAdmin()) {
        // Admin and Town Admin can see all marriages
        $sql = "SELECT m.marriage_id, m.husband_id, m.wife_id, h.first_name as husband_fname, h.last_name as husband_lname,
                w.first_name as wife_fname, w.last_name as wife_lname, m.date_of_marriage AS marriage_date, k.kebele_name, t.town_name
                FROM marriage_records m
                JOIN persons h ON m.husband_id = h.person_id
                JOIN persons w ON m.wife_id = w.person_id
                JOIN kebeles k ON m.kebele_id = k.kebele_id
                JOIN towns t ON k.town_id = t.town_id
                WHERE m.status = 'approved'
                ORDER BY m.date_of_marriage DESC";
        $marriage_list = $db->getRecords($sql);
    } elseif ($session->isKebeleAdmin()) {
        // Kebele Admin can only see marriages in their kebele
        $sql = "SELECT m.marriage_id, m.husband_id, m.wife_id, h.first_name as husband_fname, h.last_name as husband_lname,
                w.first_name as wife_fname, w.last_name as wife_lname, m.date_of_marriage AS marriage_date, k.kebele_name, t.town_name
                FROM marriage_records m
                JOIN persons h ON m.husband_id = h.person_id
                JOIN persons w ON m.wife_id = w.person_id
                JOIN kebeles k ON m.kebele_id = k.kebele_id
                JOIN towns t ON k.town_id = t.town_id
                JOIN account a ON k.kebele_id = a.kebele_id
                WHERE a.account_id = ? AND m.status = 'approved'
                ORDER BY m.date_of_marriage DESC";
        $marriage_list = $db->getRecords($sql, [$session->getUserId()]);
    } else {
        // Resident can only see marriages in their kebele
        $sql = "SELECT m.marriage_id, m.husband_id, m.wife_id, h.first_name as husband_fname, h.last_name as husband_lname,
                w.first_name as wife_fname, w.last_name as wife_lname, m.date_of_marriage AS marriage_date, k.kebele_name, t.town_name
                FROM marriage_records m
                JOIN persons h ON m.husband_id = h.person_id
                JOIN persons w ON m.wife_id = w.person_id
                JOIN kebeles k ON m.kebele_id = k.kebele_id
                JOIN towns t ON k.town_id = t.town_id
                JOIN account a ON k.kebele_id = a.kebele_id
                WHERE a.account_id = ? AND m.status = 'approved'
                ORDER BY m.date_of_marriage DESC";
        $marriage_list = $db->getRecords($sql, [$session->getUserId()]);
    }
} catch (Exception $e) {
    $errors[] = 'Error loading marriage list: ' . $e->getMessage();
}

// DECISION (2026-12-07, gap 5): a divorce is only offered for marriages with
// Approved status — KEPT, not relaxed to Verified. Reasons: a divorce legally
// dissolves a marriage, so only a marriage that has completed the full
// Pending -> Verified -> Approved chain is a finalised legal fact; allowing
// divorce of a merely-Verified marriage would let the divorce path implicitly
// validate a marriage that never completed approval, and a marriage could
// then be Rejected after its divorce was already registered. The rule is
// enforced server-side (the POST handler only accepts a marriage_id from the
// Approved list above) and is now also stated in the form UI below, with the
// count of marriages still waiting for approval.
$pending_marriage_count = 0;
try {
    if ($session->isAdmin() || $session->isTownAdmin()) {
        $row = $db->getRecord("SELECT COUNT(*) AS n FROM marriage_records WHERE status IN ('Pending', 'Verified')");
        $pending_marriage_count = $row ? (int)$row['n'] : 0;
    } else {
        $row = $db->getRecord(
            "SELECT COUNT(*) AS n FROM marriage_records WHERE status IN ('Pending', 'Verified') AND kebele_id = ?",
            [$session->getKebeleId()]
        );
        $pending_marriage_count = $row ? (int)$row['n'] : 0;
    }
} catch (Exception $e) {
    $errors[] = 'Error counting marriages awaiting approval: ' . $e->getMessage();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        // Get form data
        $marriage_id = intval($_POST['marriage_id'] ?? 0);
        $divorce_date = trim($_POST['divorce_date'] ?? '');
        $divorce_reason = trim($_POST['divorce_reason'] ?? '');
        $court_name = trim($_POST['court_name'] ?? '');
        $court_case_number = trim($_POST['court_case_number'] ?? '');
        $kebele_id = intval($_POST['kebele_id'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');
        
        // Validate form data
        if (empty($marriage_id)) {
            $errors[] = 'Marriage is required.';
        }
        
        if (empty($divorce_date)) {
            $errors[] = 'Divorce date is required.';
        } else {
            // Validate date format
            $date = date_create_from_format('Y-m-d', $divorce_date);
            if (!$date || date_format($date, 'Y-m-d') !== $divorce_date) {
                $errors[] = 'Invalid date format. Please use YYYY-MM-DD.';
            } else {
                // Check if date is in the future
                $today = new DateTime();
                if ($date > $today) {
                    $errors[] = 'Divorce date cannot be in the future.';
                }
                
                // Check if divorce date is after marriage date
                if ($marriage_id > 0) {
                    $marriage = null;
                    foreach ($marriage_list as $m) {
                        if ($m['marriage_id'] == $marriage_id) {
                            $marriage = $m;
                            break;
                        }
                    }
                    
                    if ($marriage) {
                        $marriage_date = new DateTime($marriage['marriage_date']);
                        if ($date < $marriage_date) {
                            $errors[] = 'Divorce date cannot be before the marriage date.';
                        }
                    }
                }
            }
        }
        
        if (empty($divorce_reason)) {
            $errors[] = 'Divorce reason is required.';
        }
        
        if (empty($court_name)) {
            $errors[] = 'Court name is required.';
        }
        
        if (empty($court_case_number)) {
            $errors[] = 'Court case number is required.';
        }
        
        if (empty($kebele_id)) {
            $errors[] = 'Kebele is required.';
        }
        
        // If no errors, process the registration
        if (empty($errors)) {
            try {
                // Start transaction
                $db->beginTransaction();
                
                // Get marriage details
                $marriage = null;
                foreach ($marriage_list as $m) {
                    if ($m['marriage_id'] == $marriage_id) {
                        $marriage = $m;
                        break;
                    }
                }
                
                if (!$marriage) {
                    throw new Exception('Marriage not found.');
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

                // Create divorce record
                $divorce_data = [
                    'marriage_id' => $marriage_id,
                    'husband_id' => $marriage['husband_id'],
                    'wife_id' => $marriage['wife_id'],
                    'husband_id' => $marriage['husband_id'],
                    'wife_id' => $marriage['wife_id'],
                    'date_of_divorce' => $divorce_date,
                    'reason_for_divorce' => $divorce_reason,
                    'court_name' => $court_name,
                    'court_case_number' => $court_case_number,
                    'registration_date' => date('Y-m-d'),
                    'registration_number' => $registration_number,
                    'kebele_id' => $kebele_id,
                    'town_id' => $town_id,
                    'notes' => $notes,
                    'registered_by' => $session->getUserId(),
                    'status' => 'Pending'
                ];
                
                $divorce_id = $db->insert('divorce_records', $divorce_data);
                
                if (!$divorce_id) {
                    throw new Exception('Failed to insert divorce record.');
                }
                
                /* 2026-12-07 fix: do NOT change marriage_records.status on divorce.
                   Its ENUM is the Pending/Verified/Approved/Rejected workflow;
                   the divorce record itself is the proof of divorce. */
                // Log the activity
                log_activity('Registered divorce for marriage between ' . $marriage['husband_fname'] . ' ' . $marriage['husband_lname'] . ' and ' . $marriage['wife_fname'] . ' ' . $marriage['wife_lname'], 'divorce_registration', $divorce_id);

                // Commit transaction
                $db->commit();
                
                // Set success message
                $success = 'Divorce registration submitted successfully. Registration Number: ' . $registration_number;
                
                // Clear form data
                $marriage_id = $divorce_date = $divorce_reason = $court_name = '';
                $court_case_number = $kebele_id = $notes = '';
                
            } catch (Exception $e) {
                // Rollback transaction
                $db->rollback();
                
                // Log error
                log_error('Divorce Registration Error: ' . $e->getMessage());
                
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
            <h2 class="form-title">Divorce Registration Form</h2>
            <p class="form-description">Register a divorce in the system. Fields marked with <span class="text-danger">*</span> are required.</p>
        </div>

        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="divorceRegistrationForm" class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
            
            <div class="form-section">
                <h3 class="form-section-title">Marriage Information</h3>
                
                <div class="form-group">
                    <label for="marriage_id">Marriage <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa fa-heart"></i></span>
                        <select class="form-control" id="marriage_id" name="marriage_id" required>
                            <option value="">-- Select Marriage --</option>
                            <?php foreach ($marriage_list as $marriage): ?>
                                <option value="<?php echo $marriage['marriage_id']; ?>" <?php echo ($marriage_id == $marriage['marriage_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($marriage['husband_fname'] . ' ' . $marriage['husband_lname'] . ' & ' . $marriage['wife_fname'] . ' ' . $marriage['wife_lname'] . ' (' . date('Y-m-d', strtotime($marriage['marriage_date'])) . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="invalid-feedback">Please select a marriage.</div>
                </div>
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i> Only marriages with <strong>Approved</strong> status can be divorced.
                    A marriage must first be verified by the kebele admin and approved before a divorce can be registered.
                    <?php if (empty($marriage_list) && $pending_marriage_count > 0): ?>
                        <br><strong>No approved marriages are available.</strong>
                        <?php echo $pending_marriage_count; ?> marriage(s) are still Pending or Verified — they must be verified and approved first.
                    <?php elseif (empty($marriage_list)): ?>
                        <br><strong>No approved marriages are available.</strong> Register and approve a marriage first.
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="form-section">
                <h3 class="form-section-title">Divorce Information</h3>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="divorce_date">Divorce Date <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                                <input type="date" class="form-control" id="divorce_date" name="divorce_date" value="<?php echo htmlspecialchars($divorce_date); ?>" required>
                            </div>
                            <div class="invalid-feedback">Please enter the divorce date.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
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
                </div>
                
                <div class="form-group">
                    <label for="divorce_reason">Reason for Divorce <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa fa-comment"></i></span>
                        <textarea class="form-control" id="divorce_reason" name="divorce_reason" rows="3" placeholder="Enter reason for divorce" required><?php echo htmlspecialchars($divorce_reason); ?></textarea>
                    </div>
                    <div class="invalid-feedback">Please enter the reason for divorce.</div>
                </div>
            </div>
            
            <div class="form-section">
                <h3 class="form-section-title">Court Information</h3>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="court_name">Court Name <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-university"></i></span>
                                <input type="text" class="form-control" id="court_name" name="court_name" value="<?php echo htmlspecialchars($court_name); ?>" placeholder="Enter court name" required>
                            </div>
                            <div class="invalid-feedback">Please enter the court name.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="court_case_number">Court Case Number <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-gavel"></i></span>
                                <input type="text" class="form-control" id="court_case_number" name="court_case_number" value="<?php echo htmlspecialchars($court_case_number); ?>" placeholder="Enter court case number" required>
                            </div>
                            <div class="invalid-feedback">Please enter the court case number.</div>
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
        $('#divorce_date').datepicker({
            format: 'yyyy-mm-dd',
            endDate: '0d',
            autoclose: true
        });
        
        // Form validation
        $('#divorceRegistrationForm').on('submit', function(e) {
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
