<?php
/**
 * Divorce Certificate Page
 *
 * This file allows users to view and print divorce certificates.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Divorce Certificate';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}

// Initialize variables
$page_error = '';
$page_success = '';
$certificate_data = null;
$divorce_record = null;

// Get certificate ID from URL
$certificate_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        // Check action
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        
        if ($action === 'request_certificate') {
            // Get divorce record ID
            $divorce_id = isset($_POST['divorce_id']) ? (int)$_POST['divorce_id'] : 0;
            
            if ($divorce_id <= 0) {
                $page_error = 'Invalid divorce record ID.';
            } else {
                // Check if divorce record exists and is approved
                $sql = "SELECT * FROM divorce_records WHERE divorce_id = ? AND status = 'Approved'";
                $divorce_record = $db->getRecord($sql, [$divorce_id]);
                
                if (!$divorce_record) {
                    $page_error = 'Divorce record not found or not approved.';
                } else {
                    // Check if certificate already exists
                    $sql = "SELECT * FROM certificates WHERE certificate_type = 'Divorce' AND record_id = ?";
                    $existing_certificate = $db->getRecord($sql, [$divorce_id]);
                    
                    if ($existing_certificate) {
                        $certificate_id = $existing_certificate['certificate_id'];
                        $page_success = 'Certificate already exists. Redirecting to certificate...';
                        redirect("divorce_certificate.php?id=$certificate_id");
                    } else {
                        // Generate certificate number
                        $certificate_number = 'DIVORCE-' . date('Y') . '-' . str_pad($divorce_id, 6, '0', STR_PAD_LEFT);
                        
                        // Insert certificate record
                        $sql = "INSERT INTO certificates (certificate_type, record_id, certificate_number, issue_date, issued_by, issued_to, status)
                                VALUES ('Divorce', ?, ?, CURDATE(), ?, ?, 'Issued')";
                        $result = $db->query($sql, [
                            $divorce_id,
                            $certificate_number,
                            $session->getUserId(),
                            $divorce_record['husband_id'] // Using husband_id as the primary recipient
                        ]);
                        
                        if ($result) {
                            $certificate_id = $db->lastInsertId();
                            $page_success = 'Certificate generated successfully.';
                            redirect("divorce_certificate.php?id=$certificate_id");
                        } else {
                            $page_error = 'Failed to generate certificate. Please try again.';
                        }
                    }
                }
            }
        }
    }
}

// Get certificate data
if ($certificate_id > 0) {
    $sql = "SELECT c.*, d.*, d.date_of_divorce AS divorce_date, m.date_of_marriage AS marriage_date, m.place_of_marriage AS marriage_place, m.marriage_type, m.registration_number as marriage_reg_number,
            h.first_name as husband_fname, h.middle_name as husband_mname, h.last_name as husband_lname, 
            h.date_of_birth as husband_dob, h.nationality as husband_nationality, NULL AS husband_photo,
            w.first_name as wife_fname, w.middle_name as wife_mname, w.last_name as wife_lname, 
            w.date_of_birth as wife_dob, w.nationality as wife_nationality, NULL AS wife_photo,
            t.town_name, k.kebele_name,
            a1.fname as issued_by_fname, a1.lname as issued_by_lname
            FROM certificates c
            JOIN divorce_records d ON c.record_id = d.divorce_id
            JOIN marriage_records m ON d.marriage_id = m.marriage_id
            JOIN persons h ON m.husband_id = h.person_id
            JOIN persons w ON m.wife_id = w.person_id
            LEFT JOIN towns t ON d.town_id = t.town_id
            LEFT JOIN kebeles k ON d.kebele_id = k.kebele_id
            LEFT JOIN account a1 ON c.issued_by = a1.account_id
            WHERE c.certificate_id = ? AND c.certificate_type = 'Divorce'";
    $certificate_data = $db->getRecord($sql, [$certificate_id]);
    
    if (!$certificate_data) {
        $page_error = 'Certificate not found.';
    }
}

// Get divorce records for the current user if no certificate is specified
if ($certificate_id <= 0) {
    if ($session->isResident()) {
        // Get divorce records for the resident
        $sql = "SELECT d.*, m.date_of_marriage,
                h.first_name as husband_fname, h.middle_name as husband_mname, h.last_name as husband_lname,
                w.first_name as wife_fname, w.middle_name as wife_mname, w.last_name as wife_lname,
                m.date_of_marriage AS marriage_date, d.date_of_divorce AS divorce_date
                FROM divorce_records d
                JOIN marriage_records m ON d.marriage_id = m.marriage_id
                JOIN persons h ON m.husband_id = h.person_id
                JOIN persons w ON m.wife_id = w.person_id
                WHERE d.registered_by = ? AND d.status = 'Approved'
                ORDER BY d.registration_date DESC";
        $divorce_records = $db->getRecords($sql, [$session->getUserId()]);
    } elseif ($session->isAdmin()) {
        // Admin sees all approved records (admin has no town_id) — 2026-12-07 fix
        // Get all approved divorce records for the town
        $sql = "SELECT d.*, m.date_of_marriage,
                h.first_name as husband_fname, h.middle_name as husband_mname, h.last_name as husband_lname,
                w.first_name as wife_fname, w.middle_name as wife_mname, w.last_name as wife_lname,
                m.date_of_marriage AS marriage_date, d.date_of_divorce AS divorce_date
                FROM divorce_records d
                JOIN marriage_records m ON d.marriage_id = m.marriage_id
                JOIN persons h ON m.husband_id = h.person_id
                JOIN persons w ON m.wife_id = w.person_id
                WHERE d.status = 'Approved'
                ORDER BY d.registration_date DESC";
        $divorce_records = $db->getRecords($sql, []);} elseif ($session->isTownAdmin()) {
        // Get all approved divorce records for the town
        $sql = "SELECT d.*, m.date_of_marriage,
                h.first_name as husband_fname, h.middle_name as husband_mname, h.last_name as husband_lname,
                w.first_name as wife_fname, w.middle_name as wife_mname, w.last_name as wife_lname,
                m.date_of_marriage AS marriage_date, d.date_of_divorce AS divorce_date
                FROM divorce_records d
                JOIN marriage_records m ON d.marriage_id = m.marriage_id
                JOIN persons h ON m.husband_id = h.person_id
                JOIN persons w ON m.wife_id = w.person_id
                WHERE d.town_id = ? AND d.status = 'Approved'
                ORDER BY d.registration_date DESC";
        $divorce_records = $db->getRecords($sql, [$session->getTownId()]);
    } elseif ($session->isKebeleAdmin()) {
        // Get all approved divorce records for the kebele
        $sql = "SELECT d.*, m.date_of_marriage,
                h.first_name as husband_fname, h.middle_name as husband_mname, h.last_name as husband_lname,
                w.first_name as wife_fname, w.middle_name as wife_mname, w.last_name as wife_lname,
                m.date_of_marriage AS marriage_date, d.date_of_divorce AS divorce_date
                FROM divorce_records d
                JOIN marriage_records m ON d.marriage_id = m.marriage_id
                JOIN persons h ON m.husband_id = h.person_id
                JOIN persons w ON m.wife_id = w.person_id
                WHERE d.kebele_id = ? AND d.status = 'Approved'
                ORDER BY d.registration_date DESC";
        $divorce_records = $db->getRecords($sql, [$session->getKebeleId()]);
    } else {
        $divorce_records = [];
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<?php if ($certificate_data): ?>
    <!-- Certificate Display -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="card-title mb-0">Divorce Certificate #<?php echo htmlspecialchars($certificate_data['certificate_number']); ?></h5>
        </div>
        <div class="card-body">
            <div class="text-center mb-4">
                <h2>Federal Democratic Republic of Ethiopia</h2>
                <h3><?php echo htmlspecialchars($certificate_data['town_name']); ?> Town Administration</h3>
                <h4>Divorce Certificate</h4>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">Husband</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <p><strong>Full Name:</strong> <?php echo htmlspecialchars($certificate_data['husband_fname'] . ' ' . $certificate_data['husband_mname'] . ' ' . $certificate_data['husband_lname']); ?></p>
                                    <p><strong>Date of Birth:</strong> <?php echo date('F j, Y', strtotime($certificate_data['husband_dob'])); ?></p>
                                    <p><strong>Nationality:</strong> <?php echo htmlspecialchars($certificate_data['husband_nationality'] ?? 'Ethiopian'); ?></p>
                                </div>
                                <div class="col-md-4">
                                    <?php if (!empty($certificate_data['husband_photo'])): ?>
                                        <img src="uploads/<?php echo htmlspecialchars($certificate_data['husband_photo']); ?>" alt="Husband Photo" class="img-thumbnail" style="max-width: 100px;">
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">Wife</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <p><strong>Full Name:</strong> <?php echo htmlspecialchars($certificate_data['wife_fname'] . ' ' . $certificate_data['wife_mname'] . ' ' . $certificate_data['wife_lname']); ?></p>
                                    <p><strong>Date of Birth:</strong> <?php echo date('F j, Y', strtotime($certificate_data['wife_dob'])); ?></p>
                                    <p><strong>Nationality:</strong> <?php echo htmlspecialchars($certificate_data['wife_nationality'] ?? 'Ethiopian'); ?></p>
                                </div>
                                <div class="col-md-4">
                                    <?php if (!empty($certificate_data['wife_photo'])): ?>
                                        <img src="uploads/<?php echo htmlspecialchars($certificate_data['wife_photo']); ?>" alt="Wife Photo" class="img-thumbnail" style="max-width: 100px;">
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12">
                    <table class="table table-bordered">
                        <tr>
                            <th>Marriage Date:</th>
                            <td><?php echo date('F j, Y', strtotime($certificate_data['marriage_date'])); ?></td>
                        </tr>
                        <tr>
                            <th>Marriage Place:</th>
                            <td><?php echo htmlspecialchars($certificate_data['marriage_place']); ?></td>
                        </tr>
                        <tr>
                            <th>Marriage Registration Number:</th>
                            <td><?php echo htmlspecialchars($certificate_data['marriage_reg_number']); ?></td>
                        </tr>
                        <tr>
                            <th>Date of Divorce:</th>
                            <td><?php echo date('F j, Y', strtotime($certificate_data['divorce_date'])); ?></td>
                        </tr>
                        <tr>
                            <th>Reason for Divorce:</th>
                            <td><?php echo htmlspecialchars($certificate_data['divorce_reason'] ?? 'Not specified'); ?></td>
                        </tr>
                        <tr>
                            <th>Registration Number:</th>
                            <td><?php echo htmlspecialchars($certificate_data['registration_number']); ?></td>
                        </tr>
                        <tr>
                            <th>Registration Date:</th>
                            <td><?php echo date('F j, Y', strtotime($certificate_data['registration_date'])); ?></td>
                        </tr>
                        <tr>
                            <th>Certificate Number:</th>
                            <td><?php echo htmlspecialchars($certificate_data['certificate_number']); ?></td>
                        </tr>
                        <tr>
                            <th>Issue Date:</th>
                            <td><?php echo date('F j, Y', strtotime($certificate_data['issue_date'])); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-6">
                    <p><strong>Issued By:</strong> <?php echo htmlspecialchars($certificate_data['issued_by_fname'] . ' ' . $certificate_data['issued_by_lname']); ?></p>
                </div>
                <div class="col-md-6 text-right">
                    <p><strong>Official Stamp</strong></p>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-12 text-center">
                    <button class="btn btn-primary" onclick="window.print();">
                        <i class="fa fa-print"></i> Print Certificate
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fa fa-arrow-left"></i> Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php elseif (isset($divorce_records)): ?>
    <!-- Divorce Records List -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="card-title mb-0">Available Divorce Records</h5>
        </div>
        <div class="card-body">
            <?php if (empty($divorce_records)): ?>
                <div class="alert alert-info">No approved divorce records found. Please register a divorce first.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Husband</th>
                                <th>Wife</th>
                                <th>Marriage Date</th>
                                <th>Divorce Date</th>
                                <th>Registration Date</th>
                                <th>Registration Number</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($divorce_records as $record): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($record['husband_fname'] . ' ' . $record['husband_lname']); ?></td>
                                    <td><?php echo htmlspecialchars($record['wife_fname'] . ' ' . $record['wife_lname']); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($record['marriage_date'])); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($record['divorce_date'])); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($record['registration_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                    <td>
                                        <form method="post" action="">
                                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                            <input type="hidden" name="action" value="request_certificate">
                                            <input type="hidden" name="divorce_id" value="<?php echo $record['divorce_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-primary">
                                                <i class="fa fa-certificate"></i> Generate Certificate
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php
// Include footer template
include_template('global_footer');
?>
