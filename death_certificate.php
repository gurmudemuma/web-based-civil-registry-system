<?php
/**
 * Death Certificate Page
 *
 * This file allows users to view and print death certificates.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Death Certificate';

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
$death_record = null;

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
            // Get death record ID
            $death_id = isset($_POST['death_id']) ? (int)$_POST['death_id'] : 0;
            
            if ($death_id <= 0) {
                $page_error = 'Invalid death record ID.';
            } else {
                // Check if death record exists and is approved
                $sql = "SELECT * FROM death_records WHERE death_id = ? AND status = 'Approved'";
                $death_record = $db->getRecord($sql, [$death_id]);
                
                if (!$death_record) {
                    $page_error = 'Death record not found or not approved.';
                } else {
                    // Check if certificate already exists
                    $sql = "SELECT * FROM certificates WHERE certificate_type = 'Death' AND record_id = ?";
                    $existing_certificate = $db->getRecord($sql, [$death_id]);
                    
                    if ($existing_certificate) {
                        $certificate_id = $existing_certificate['certificate_id'];
                        $page_success = 'Certificate already exists. Redirecting to certificate...';
                        redirect("death_certificate.php?id=$certificate_id");
                    } else {
                        // Generate certificate number
                        $certificate_number = 'DEATH-' . date('Y') . '-' . str_pad($death_id, 6, '0', STR_PAD_LEFT);
                        
                        // Insert certificate record
                        $sql = "INSERT INTO certificates (certificate_type, record_id, certificate_number, issue_date, issued_by, issued_to, status)
                                VALUES ('Death', ?, ?, CURDATE(), ?, ?, 'Issued')";
                        $result = $db->query($sql, [
                            $death_id,
                            $certificate_number,
                            $session->getUserId(),
                            $death_record['person_id']
                        ]);
                        
                        if ($result) {
                            $certificate_id = $db->lastInsertId();
                            $page_success = 'Certificate generated successfully.';
                            redirect("death_certificate.php?id=$certificate_id");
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
    $sql = "SELECT c.*, d.*, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, p.gender, p.date_of_birth, p.nationality, NULL AS photo,
            t.town_name, k.kebele_name,
            a1.fname as issued_by_fname, a1.lname as issued_by_lname,
            p.first_name as issued_to_fname, p.last_name as issued_to_lname
            FROM certificates c
            JOIN death_records d ON c.record_id = d.death_id
            JOIN persons p ON d.person_id = p.person_id
            LEFT JOIN towns t ON d.town_id = t.town_id
            LEFT JOIN kebeles k ON d.kebele_id = k.kebele_id
            LEFT JOIN account a1 ON c.issued_by = a1.account_id
            WHERE c.certificate_id = ? AND c.certificate_type = 'Death'";
    $certificate_data = $db->getRecord($sql, [$certificate_id]);
    
    if (!$certificate_data) {
        $page_error = 'Certificate not found.';
    }
}

// Get death records for the current user if no certificate is specified
if ($certificate_id <= 0) {
    if ($session->isResident()) {
        // Get death records for the resident
        $sql = "SELECT d.*, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, p.gender, p.date_of_birth
                FROM death_records d
                JOIN persons p ON d.person_id = p.person_id
                WHERE d.registered_by = ? AND d.status = 'Approved'
                ORDER BY d.registration_date DESC";
        $death_records = $db->getRecords($sql, [$session->getUserId()]);
    } elseif ($session->isAdmin()) {
        // Admin sees all approved records (admin has no town_id) — 2026-12-07 fix
        // Get all approved death records for the town
        $sql = "SELECT d.*, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, p.gender, p.date_of_birth
                FROM death_records d
                JOIN persons p ON d.person_id = p.person_id
                WHERE d.status = 'Approved'
                ORDER BY d.registration_date DESC";
        $death_records = $db->getRecords($sql, []);} elseif ($session->isTownAdmin()) {
        // Get all approved death records for the town
        $sql = "SELECT d.*, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, p.gender, p.date_of_birth
                FROM death_records d
                JOIN persons p ON d.person_id = p.person_id
                WHERE d.town_id = ? AND d.status = 'Approved'
                ORDER BY d.registration_date DESC";
        $death_records = $db->getRecords($sql, [$session->getTownId()]);
    } elseif ($session->isKebeleAdmin()) {
        // Get all approved death records for the kebele
        $sql = "SELECT d.*, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, p.gender, p.date_of_birth
                FROM death_records d
                JOIN persons p ON d.person_id = p.person_id
                WHERE d.kebele_id = ? AND d.status = 'Approved'
                ORDER BY d.registration_date DESC";
        $death_records = $db->getRecords($sql, [$session->getKebeleId()]);
    } else {
        $death_records = [];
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
            <h5 class="card-title mb-0">Death Certificate #<?php echo htmlspecialchars($certificate_data['certificate_number']); ?></h5>
        </div>
        <div class="card-body">
            <div class="text-center mb-4">
                <h2>Federal Democratic Republic of Ethiopia</h2>
                <h3><?php echo htmlspecialchars($certificate_data['town_name']); ?> Town Administration</h3>
                <h4>Death Certificate</h4>
            </div>
            
            <div class="row">
                <div class="col-md-8">
                    <table class="table table-bordered">
                        <tr>
                            <th>Full Name:</th>
                            <td><?php echo htmlspecialchars($certificate_data['fname'] . ' ' . $certificate_data['mname'] . ' ' . $certificate_data['lname']); ?></td>
                        </tr>
                        <tr>
                            <th>Sex:</th>
                            <td><?php echo htmlspecialchars($certificate_data['gender']); ?></td>
                        </tr>
                        <tr>
                            <th>Date of Birth:</th>
                            <td><?php echo date('F j, Y', strtotime($certificate_data['date_of_birth'])); ?></td>
                        </tr>
                        <tr>
                            <th>Date of Death:</th>
                            <td><?php echo date('F j, Y', strtotime($certificate_data['date_of_death'])); ?></td>
                        </tr>
                        <tr>
                            <th>Place of Death:</th>
                            <td><?php echo htmlspecialchars($certificate_data['place_of_death']); ?></td>
                        </tr>
                        <tr>
                            <th>Cause of Death:</th>
                            <td><?php echo htmlspecialchars($certificate_data['cause_of_death'] ?? 'Not specified'); ?></td>
                        </tr>
                        <tr>
                            <th>Nationality:</th>
                            <td><?php echo htmlspecialchars($certificate_data['nationality'] ?? 'Ethiopian'); ?></td>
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
                <div class="col-md-4">
                    <?php if (!empty($certificate_data['photo'])): ?>
                        <div class="text-center">
                            <img src="uploads/<?php echo htmlspecialchars($certificate_data['photo']); ?>" alt="Photo" class="img-thumbnail" style="max-width: 200px;">
                        </div>
                    <?php else: ?>
                        <div class="text-center">
                            <div class="alert alert-info">No photo available</div>
                        </div>
                    <?php endif; ?>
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
<?php elseif (isset($death_records)): ?>
    <!-- Death Records List -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="card-title mb-0">Available Death Records</h5>
        </div>
        <div class="card-body">
            <?php if (empty($death_records)): ?>
                <div class="alert alert-info">No approved death records found. Please register a death first.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Sex</th>
                                <th>Date of Death</th>
                                <th>Registration Date</th>
                                <th>Registration Number</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($death_records as $record): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($record['fname'] . ' ' . $record['mname'] . ' ' . $record['lname']); ?></td>
                                    <td><?php echo htmlspecialchars($record['gender']); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($record['date_of_death'])); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($record['registration_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                    <td>
                                        <form method="post" action="">
                                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                            <input type="hidden" name="action" value="request_certificate">
                                            <input type="hidden" name="death_id" value="<?php echo $record['death_id']; ?>">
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
