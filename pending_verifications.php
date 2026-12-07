<?php
/**
 * Pending Verifications Page
 *
 * This file allows kebele admins to verify pending registrations.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Pending Verifications';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and is a kebele admin
if (!$session->isLoggedIn() || !$session->isKebeleAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$page_success = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        // Check action
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        $record_type = isset($_POST['record_type']) ? $_POST['record_type'] : '';
        $record_id = isset($_POST['record_id']) ? (int)$_POST['record_id'] : 0;
        
        if ($action === 'verify' && !empty($record_type) && $record_id > 0) {
            // Verify record
            $table = '';
            $id_field = '';
            
            switch ($record_type) {
                case 'birth':
                    $table = 'birth_records';
                    $id_field = 'birth_id';
                    break;
                case 'death':
                    $table = 'death_records';
                    $id_field = 'death_id';
                    break;
                case 'marriage':
                    $table = 'marriage_records';
                    $id_field = 'marriage_id';
                    break;
                case 'divorce':
                    $table = 'divorce_records';
                    $id_field = 'divorce_id';
                    break;
                default:
                    $page_error = 'Invalid record type.';
                    break;
            }
            
            if (!empty($table) && !empty($id_field)) {
                $sql = "UPDATE $table SET status = 'Verified', verified_by = ?, verified_at = NOW() WHERE $id_field = ? AND status = 'Pending' AND kebele_id = ?";
                $result = $db->execute($sql, [$session->getUserId(), $record_id, $session->getKebeleId()]);
                
                if ($result) {
                    $page_success = ucfirst($record_type) . ' record verified successfully.';
                    
                    // Log activity
                    log_activity(ucfirst($record_type) . ' record verified', $record_type, $record_id);
                } else {
                    $page_error = 'Failed to verify ' . $record_type . ' record.';
                }
            }
        } elseif ($action === 'reject' && !empty($record_type) && $record_id > 0) {
            // Reject record
            $rejection_reason = isset($_POST['rejection_reason']) ? $_POST['rejection_reason'] : '';
            
            if (empty($rejection_reason)) {
                $page_error = 'Rejection reason is required.';
            } else {
                $table = '';
                $id_field = '';
                
                switch ($record_type) {
                    case 'birth':
                        $table = 'birth_records';
                        $id_field = 'birth_id';
                        break;
                    case 'death':
                        $table = 'death_records';
                        $id_field = 'death_id';
                        break;
                    case 'marriage':
                        $table = 'marriage_records';
                        $id_field = 'marriage_id';
                        break;
                    case 'divorce':
                        $table = 'divorce_records';
                        $id_field = 'divorce_id';
                        break;
                    default:
                        $page_error = 'Invalid record type.';
                        break;
                }
                
                if (!empty($table) && !empty($id_field)) {
                    $sql = "UPDATE $table SET status = 'Rejected', rejected_by = ?, rejected_at = NOW(), rejection_reason = ? WHERE $id_field = ? AND status = 'Pending' AND kebele_id = ?";
                    $result = $db->execute($sql, [$session->getUserId(), $rejection_reason, $record_id, $session->getKebeleId()]);
                    
                    if ($result) {
                        $page_success = ucfirst($record_type) . ' record rejected successfully.';
                        
                        // Log activity
                        log_activity(ucfirst($record_type) . ' record rejected', $record_type, $record_id);
                    } else {
                        $page_error = 'Failed to reject ' . $record_type . ' record.';
                    }
                }
            }
        } else {
            $page_error = 'Invalid action, record type, or record ID.';
        }
    }
}

// Get pending birth records
$sql = "SELECT b.birth_id, b.registration_number, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, b.date_of_birth, b.place_of_birth, b.registration_date, a.username as registered_by_username
        FROM birth_records b
        JOIN persons p ON b.child_id = p.person_id
        JOIN account a ON b.registered_by = a.account_id
        WHERE b.kebele_id = ? AND b.status = 'Pending'
        ORDER BY b.registration_date DESC";
$pending_birth_records = $db->getRecords($sql, [$session->getKebeleId()]);

// Get pending death records
$sql = "SELECT d.death_id, d.registration_number, p.first_name AS fname, p.middle_name AS mname, p.last_name AS lname, d.date_of_death, d.place_of_death, d.registration_date, a.username as registered_by_username
        FROM death_records d
        JOIN persons p ON d.person_id = p.person_id
        JOIN account a ON d.registered_by = a.account_id
        WHERE d.kebele_id = ? AND d.status = 'Pending'
        ORDER BY d.registration_date DESC";
$pending_death_records = $db->getRecords($sql, [$session->getKebeleId()]);

// Get pending marriage records
$sql = "SELECT m.marriage_id, m.registration_number, 
        CONCAT(h.first_name, ' ', h.middle_name, ' ', h.last_name) as husband_name,
        CONCAT(w.first_name, ' ', w.middle_name, ' ', w.last_name) as wife_name,
        m.date_of_marriage, m.place_of_marriage, m.registration_date, a.username as registered_by_username
        FROM marriage_records m
        JOIN persons h ON m.husband_id = h.person_id
        JOIN persons w ON m.wife_id = w.person_id
        JOIN account a ON m.registered_by = a.account_id
        WHERE m.kebele_id = ? AND m.status = 'Pending'
        ORDER BY m.registration_date DESC";
$pending_marriage_records = $db->getRecords($sql, [$session->getKebeleId()]);

// Get pending divorce records
$sql = "SELECT d.divorce_id, d.registration_number, d.court_name,
        CONCAT(h.first_name, ' ', h.middle_name, ' ', h.last_name) as husband_name,
        CONCAT(w.first_name, ' ', w.middle_name, ' ', w.last_name) as wife_name,
        d.date_of_divorce, d.place_of_divorce, d.registration_date, a.username as registered_by_username
        FROM divorce_records d
        JOIN marriage_records m ON d.marriage_id = m.marriage_id
        JOIN persons h ON m.husband_id = h.person_id
        JOIN persons w ON m.wife_id = w.person_id
        JOIN account a ON d.registered_by = a.account_id
        WHERE d.kebele_id = ? AND d.status = 'Pending'
        ORDER BY d.registration_date DESC";
$pending_divorce_records = $db->getRecords($sql, [$session->getKebeleId()]);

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

<!-- Pending Birth Records -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Pending Birth Records</h5>
    </div>
    <div class="card-body">
        <?php if (empty($pending_birth_records)): ?>
            <div class="alert alert-info">No pending birth records found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Registration Number</th>
                            <th>Name</th>
                            <th>Date of Birth</th>
                            <th>Place of Birth</th>
                            <th>Registration Date</th>
                            <th>Registered By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_birth_records as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($record['fname'] . ' ' . $record['mname'] . ' ' . $record['lname']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['date_of_birth'])); ?></td>
                                <td><?php echo htmlspecialchars($record['place_of_birth']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['registration_date'])); ?></td>
                                <td><?php echo htmlspecialchars($record['registered_by_username']); ?></td>
                                <td>
                                    <a href="view_birth_record.php?id=<?php echo $record['birth_id']; ?>" class="btn btn-sm btn-info">
                                        <i class="fa fa-eye"></i> View
                                    </a>
                                    <button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#verifyBirthModal<?php echo $record['birth_id']; ?>">
                                        <i class="fa fa-check"></i> Verify
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" data-toggle="modal" data-target="#rejectBirthModal<?php echo $record['birth_id']; ?>">
                                        <i class="fa fa-times"></i> Reject
                                    </button>
                                </td>
                            </tr>
                            
                            <!-- Verify Birth Modal -->
                            <div class="modal fade" id="verifyBirthModal<?php echo $record['birth_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="verifyBirthModalLabel<?php echo $record['birth_id']; ?>" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="verifyBirthModalLabel<?php echo $record['birth_id']; ?>">Verify Birth Record</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <div class="modal-body">
                                                <p>Are you sure you want to verify this birth record?</p>
                                                <p><strong>Name:</strong> <?php echo htmlspecialchars($record['fname'] . ' ' . $record['mname'] . ' ' . $record['lname']); ?></p>
                                                <p><strong>Registration Number:</strong> <?php echo htmlspecialchars($record['registration_number']); ?></p>
                                                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                <input type="hidden" name="action" value="verify">
                                                <input type="hidden" name="record_type" value="birth">
                                                <input type="hidden" name="record_id" value="<?php echo $record['birth_id']; ?>">
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-success">Verify</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Reject Birth Modal -->
                            <div class="modal fade" id="rejectBirthModal<?php echo $record['birth_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="rejectBirthModalLabel<?php echo $record['birth_id']; ?>" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="rejectBirthModalLabel<?php echo $record['birth_id']; ?>">Reject Birth Record</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <div class="modal-body">
                                                <p>Are you sure you want to reject this birth record?</p>
                                                <p><strong>Name:</strong> <?php echo htmlspecialchars($record['fname'] . ' ' . $record['mname'] . ' ' . $record['lname']); ?></p>
                                                <p><strong>Registration Number:</strong> <?php echo htmlspecialchars($record['registration_number']); ?></p>
                                                <div class="form-group">
                                                    <label for="rejection_reason">Rejection Reason</label>
                                                    <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" required></textarea>
                                                </div>
                                                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="record_type" value="birth">
                                                <input type="hidden" name="record_id" value="<?php echo $record['birth_id']; ?>">
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger">Reject</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Pending Death Records -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Pending Death Records</h5>
    </div>
    <div class="card-body">
        <?php if (empty($pending_death_records)): ?>
            <div class="alert alert-info">No pending death records found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Registration Number</th>
                            <th>Deceased Name</th>
                            <th>Date of Death</th>
                            <th>Place of Death</th>
                            <th>Registration Date</th>
                            <th>Registered By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_death_records as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($record['fname'] . ' ' . $record['mname'] . ' ' . $record['lname']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['date_of_death'])); ?></td>
                                <td><?php echo htmlspecialchars($record['place_of_death']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['registration_date'])); ?></td>
                                <td><?php echo htmlspecialchars($record['registered_by_username']); ?></td>
                                <td>
                                    <a href="view_death_record.php?id=<?php echo $record['death_id']; ?>" class="btn btn-sm btn-info">
                                        <i class="fa fa-eye"></i> View
                                    </a>
                                    <button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#verifyDeathModal<?php echo $record['death_id']; ?>">
                                        <i class="fa fa-check"></i> Verify
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" data-toggle="modal" data-target="#rejectDeathModal<?php echo $record['death_id']; ?>">
                                        <i class="fa fa-times"></i> Reject
                                    </button>
                                </td>
                            </tr>

                            <!-- Verify Death Modal -->
                            <div class="modal fade" id="verifyDeathModal<?php echo $record['death_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="verifyDeathModalLabel<?php echo $record['death_id']; ?>" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="verifyDeathModalLabel<?php echo $record['death_id']; ?>">Verify Death Record</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <div class="modal-body">
                                                <p>Are you sure you want to verify this death record?</p>
                                                <p><strong>Name:</strong> <?php echo htmlspecialchars($record['fname'] . ' ' . $record['mname'] . ' ' . $record['lname']); ?></p>
                                                <p><strong>Registration Number:</strong> <?php echo htmlspecialchars($record['registration_number']); ?></p>
                                                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                <input type="hidden" name="action" value="verify">
                                                <input type="hidden" name="record_type" value="death">
                                                <input type="hidden" name="record_id" value="<?php echo $record['death_id']; ?>">
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-success">Verify</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Reject Death Modal -->
                            <div class="modal fade" id="rejectDeathModal<?php echo $record['death_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="rejectDeathModalLabel<?php echo $record['death_id']; ?>" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="rejectDeathModalLabel<?php echo $record['death_id']; ?>">Reject Death Record</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <div class="modal-body">
                                                <p>Are you sure you want to reject this death record?</p>
                                                <p><strong>Name:</strong> <?php echo htmlspecialchars($record['fname'] . ' ' . $record['mname'] . ' ' . $record['lname']); ?></p>
                                                <p><strong>Registration Number:</strong> <?php echo htmlspecialchars($record['registration_number']); ?></p>
                                                <div class="form-group">
                                                    <label for="rejection_reason">Rejection Reason</label>
                                                    <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" required></textarea>
                                                </div>
                                                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="record_type" value="death">
                                                <input type="hidden" name="record_id" value="<?php echo $record['death_id']; ?>">
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger">Reject</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Pending Marriage Records -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Pending Marriage Records</h5>
    </div>
    <div class="card-body">
        <?php if (empty($pending_marriage_records)): ?>
            <div class="alert alert-info">No pending marriage records found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Registration Number</th>
                            <th>Husband</th>
                            <th>Wife</th>
                            <th>Date of Marriage</th>
                            <th>Place of Marriage</th>
                            <th>Registration Date</th>
                            <th>Registered By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_marriage_records as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($record['husband_name']); ?></td>
                                <td><?php echo htmlspecialchars($record['wife_name']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['date_of_marriage'])); ?></td>
                                <td><?php echo htmlspecialchars($record['place_of_marriage']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['registration_date'])); ?></td>
                                <td><?php echo htmlspecialchars($record['registered_by_username']); ?></td>
                                <td>
                                    <a href="view_marriage_record.php?id=<?php echo $record['marriage_id']; ?>" class="btn btn-sm btn-info">
                                        <i class="fa fa-eye"></i> View
                                    </a>
                                    <button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#verifyMarriageModal<?php echo $record['marriage_id']; ?>">
                                        <i class="fa fa-check"></i> Verify
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" data-toggle="modal" data-target="#rejectMarriageModal<?php echo $record['marriage_id']; ?>">
                                        <i class="fa fa-times"></i> Reject
                                    </button>
                                </td>
                            </tr>

                            <!-- Verify Marriage Modal -->
                            <div class="modal fade" id="verifyMarriageModal<?php echo $record['marriage_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="verifyMarriageModalLabel<?php echo $record['marriage_id']; ?>" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="verifyMarriageModalLabel<?php echo $record['marriage_id']; ?>">Verify Marriage Record</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <div class="modal-body">
                                                <p>Are you sure you want to verify this marriage record?</p>
                                                <p><strong>Husband:</strong> <?php echo htmlspecialchars($record['husband_name']); ?></p>
                                                <p><strong>Wife:</strong> <?php echo htmlspecialchars($record['wife_name']); ?></p>
                                                <p><strong>Registration Number:</strong> <?php echo htmlspecialchars($record['registration_number']); ?></p>
                                                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                <input type="hidden" name="action" value="verify">
                                                <input type="hidden" name="record_type" value="marriage">
                                                <input type="hidden" name="record_id" value="<?php echo $record['marriage_id']; ?>">
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-success">Verify</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Reject Marriage Modal -->
                            <div class="modal fade" id="rejectMarriageModal<?php echo $record['marriage_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="rejectMarriageModalLabel<?php echo $record['marriage_id']; ?>" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="rejectMarriageModalLabel<?php echo $record['marriage_id']; ?>">Reject Marriage Record</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <div class="modal-body">
                                                <p>Are you sure you want to reject this marriage record?</p>
                                                <p><strong>Husband:</strong> <?php echo htmlspecialchars($record['husband_name']); ?></p>
                                                <p><strong>Wife:</strong> <?php echo htmlspecialchars($record['wife_name']); ?></p>
                                                <p><strong>Registration Number:</strong> <?php echo htmlspecialchars($record['registration_number']); ?></p>
                                                <div class="form-group">
                                                    <label for="rejection_reason">Rejection Reason</label>
                                                    <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" required></textarea>
                                                </div>
                                                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="record_type" value="marriage">
                                                <input type="hidden" name="record_id" value="<?php echo $record['marriage_id']; ?>">
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger">Reject</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Pending Divorce Records -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Pending Divorce Records</h5>
    </div>
    <div class="card-body">
        <?php if (empty($pending_divorce_records)): ?>
            <div class="alert alert-info">No pending divorce records found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Registration Number</th>
                            <th>Husband</th>
                            <th>Wife</th>
                            <th>Date of Divorce</th>
                            <th>Court Name</th>
                            <th>Registration Date</th>
                            <th>Registered By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_divorce_records as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($record['husband_name']); ?></td>
                                <td><?php echo htmlspecialchars($record['wife_name']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['date_of_divorce'])); ?></td>
                                <td><?php echo htmlspecialchars($record['court_name'] ?? ''); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($record['registration_date'])); ?></td>
                                <td><?php echo htmlspecialchars($record['registered_by_username']); ?></td>
                                <td>
                                    <a href="view_divorce_record.php?id=<?php echo $record['divorce_id']; ?>" class="btn btn-sm btn-info">
                                        <i class="fa fa-eye"></i> View
                                    </a>
                                    <button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#verifyDivorceModal<?php echo $record['divorce_id']; ?>">
                                        <i class="fa fa-check"></i> Verify
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" data-toggle="modal" data-target="#rejectDivorceModal<?php echo $record['divorce_id']; ?>">
                                        <i class="fa fa-times"></i> Reject
                                    </button>
                                </td>
                            </tr>

                            <!-- Verify Divorce Modal -->
                            <div class="modal fade" id="verifyDivorceModal<?php echo $record['divorce_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="verifyDivorceModalLabel<?php echo $record['divorce_id']; ?>" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="verifyDivorceModalLabel<?php echo $record['divorce_id']; ?>">Verify Divorce Record</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <div class="modal-body">
                                                <p>Are you sure you want to verify this divorce record?</p>
                                                <p><strong>Husband:</strong> <?php echo htmlspecialchars($record['husband_name']); ?></p>
                                                <p><strong>Wife:</strong> <?php echo htmlspecialchars($record['wife_name']); ?></p>
                                                <p><strong>Registration Number:</strong> <?php echo htmlspecialchars($record['registration_number']); ?></p>
                                                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                <input type="hidden" name="action" value="verify">
                                                <input type="hidden" name="record_type" value="divorce">
                                                <input type="hidden" name="record_id" value="<?php echo $record['divorce_id']; ?>">
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-success">Verify</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Reject Divorce Modal -->
                            <div class="modal fade" id="rejectDivorceModal<?php echo $record['divorce_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="rejectDivorceModalLabel<?php echo $record['divorce_id']; ?>" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="rejectDivorceModalLabel<?php echo $record['divorce_id']; ?>">Reject Divorce Record</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <div class="modal-body">
                                                <p>Are you sure you want to reject this divorce record?</p>
                                                <p><strong>Husband:</strong> <?php echo htmlspecialchars($record['husband_name']); ?></p>
                                                <p><strong>Wife:</strong> <?php echo htmlspecialchars($record['wife_name']); ?></p>
                                                <p><strong>Registration Number:</strong> <?php echo htmlspecialchars($record['registration_number']); ?></p>
                                                <div class="form-group">
                                                    <label for="rejection_reason">Rejection Reason</label>
                                                    <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" required></textarea>
                                                </div>
                                                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="record_type" value="divorce">
                                                <input type="hidden" name="record_id" value="<?php echo $record['divorce_id']; ?>">
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger">Reject</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
