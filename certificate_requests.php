<?php
/**
 * Certificate Requests Page
 *
 * This file allows kebele admins to process certificate requests from residents.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Certificate Requests';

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
        $request_id = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
        
        if ($action === 'approve' && $request_id > 0) {
            // Approve certificate request
            $sql = "UPDATE certificate_requests SET status = 'Approved', processed_by = ?, processed_date = NOW() WHERE request_id = ? AND status = 'Pending'";
            $result = $db->execute($sql, [$session->getUserId(), $request_id]);
            
            if ($result) {
                // Get request details
                $sql = "SELECT * FROM certificate_requests WHERE request_id = ?";
                $request = $db->getRecord($sql, [$request_id]);
                
                if ($request) {
                    // Generate certificate
                    $certificate_generator = new CertificateGenerator($db, $session, $security);
                    $certificate_data = $certificate_generator->generateCertificate($request['certificate_type'], $request['record_id']);
                    
                    if (isset($certificate_data['error'])) {
                        $page_error = 'Failed to generate certificate: ' . $certificate_data['error'];
                    } else {
                        $page_success = 'Certificate request approved and certificate generated successfully.';
                        
                        // Log activity
                        log_activity('Certificate request approved', 'certificate_request', $request_id);
                    }
                } else {
                    $page_error = 'Failed to retrieve request details.';
                }
            } else {
                $page_error = 'Failed to approve certificate request.';
            }
        } elseif ($action === 'reject' && $request_id > 0) {
            // Reject certificate request
            $rejection_reason = isset($_POST['rejection_reason']) ? $_POST['rejection_reason'] : '';
            
            if (empty($rejection_reason)) {
                $page_error = 'Rejection reason is required.';
            } else {
                $sql = "UPDATE certificate_requests SET status = 'Rejected', processed_by = ?, processed_date = NOW(), rejection_reason = ? WHERE request_id = ? AND status = 'Pending'";
                $result = $db->execute($sql, [$session->getUserId(), $rejection_reason, $request_id]);
                
                if ($result) {
                    $page_success = 'Certificate request rejected successfully.';
                    
                    // Log activity
                    log_activity('Certificate request rejected', 'certificate_request', $request_id);
                } else {
                    $page_error = 'Failed to reject certificate request.';
                }
            }
        } else {
            $page_error = 'Invalid action or request ID.';
        }
    }
}

// Get certificate requests for the kebele
$sql = "SELECT cr.*, 
        CASE
            WHEN cr.certificate_type = 'birth' THEN CONCAT(p1.first_name, ' ', p1.middle_name, ' ', p1.last_name)
            WHEN cr.certificate_type = 'death' THEN CONCAT(p2.first_name, ' ', p2.middle_name, ' ', p2.last_name)
            WHEN cr.certificate_type = 'marriage' THEN CONCAT(p3.first_name, ' ', p3.middle_name, ' ', p3.last_name, ' & ', p4.first_name, ' ', p4.middle_name, ' ', p4.last_name)
            WHEN cr.certificate_type = 'divorce' THEN CONCAT(p5.first_name, ' ', p5.middle_name, ' ', p5.last_name, ' & ', p6.first_name, ' ', p6.middle_name, ' ', p6.last_name)
        END as name_display,
        a.username as requester_username,
        CONCAT(a.fname, ' ', a.lname) as requester_name
        FROM certificate_requests cr
        LEFT JOIN birth_records b ON cr.certificate_type = 'birth' AND cr.record_id = b.birth_id
        LEFT JOIN death_records d ON cr.certificate_type = 'death' AND cr.record_id = d.death_id
        LEFT JOIN marriage_records m ON cr.certificate_type = 'marriage' AND cr.record_id = m.marriage_id
        LEFT JOIN divorce_records dv ON cr.certificate_type = 'divorce' AND cr.record_id = dv.divorce_id
        LEFT JOIN persons p1 ON cr.certificate_type = 'birth' AND b.child_id = p1.person_id
        LEFT JOIN persons p2 ON cr.certificate_type = 'death' AND d.person_id = p2.person_id
        LEFT JOIN persons p3 ON cr.certificate_type = 'marriage' AND m.husband_id = p3.person_id
        LEFT JOIN persons p4 ON cr.certificate_type = 'marriage' AND m.wife_id = p4.person_id
        LEFT JOIN marriage_records m2 ON dv.marriage_id = m2.marriage_id
        LEFT JOIN persons p5 ON cr.certificate_type = 'divorce' AND m2.husband_id = p5.person_id
        LEFT JOIN persons p6 ON cr.certificate_type = 'divorce' AND m2.wife_id = p6.person_id
        LEFT JOIN account a ON cr.requested_by = a.account_id
        WHERE b.kebele_id = ? OR d.kebele_id = ? OR m.kebele_id = ? OR dv.kebele_id = ?
        ORDER BY cr.request_date DESC";

$certificate_requests = $db->getRecords($sql, [
    $session->getKebeleId(),
    $session->getKebeleId(),
    $session->getKebeleId(),
    $session->getKebeleId()
]);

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

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Certificate Requests</h5>
            </div>
            <div class="card-body">
                <?php if (empty($certificate_requests)): ?>
                    <div class="alert alert-info">
                        <p>No certificate requests found.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Request ID</th>
                                    <th>Certificate Type</th>
                                    <th>Person</th>
                                    <th>Requested By</th>
                                    <th>Request Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($certificate_requests as $request): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($request['request_id']); ?></td>
                                        <td>
                                            <?php if ($request['certificate_type'] === 'birth'): ?>
                                                <span class="badge badge-primary">Birth</span>
                                            <?php elseif ($request['certificate_type'] === 'death'): ?>
                                                <span class="badge badge-danger">Death</span>
                                            <?php elseif ($request['certificate_type'] === 'marriage'): ?>
                                                <span class="badge badge-success">Marriage</span>
                                            <?php elseif ($request['certificate_type'] === 'divorce'): ?>
                                                <span class="badge badge-warning">Divorce</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($request['name_display']); ?></td>
                                        <td><?php echo htmlspecialchars($request['requester_name']); ?> (<?php echo htmlspecialchars($request['requester_username']); ?>)</td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($request['request_date'])); ?></td>
                                        <td>
                                            <?php if ($request['status'] === 'Pending'): ?>
                                                <span class="badge badge-warning">Pending</span>
                                            <?php elseif ($request['status'] === 'Approved'): ?>
                                                <span class="badge badge-success">Approved</span>
                                            <?php elseif ($request['status'] === 'Rejected'): ?>
                                                <span class="badge badge-danger">Rejected</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($request['status'] === 'Pending'): ?>
                                                <button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#approveModal<?php echo $request['request_id']; ?>">
                                                    <i class="fa fa-check"></i> Approve
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger" data-toggle="modal" data-target="#rejectModal<?php echo $request['request_id']; ?>">
                                                    <i class="fa fa-times"></i> Reject
                                                </button>
                                            <?php else: ?>
                                                <a href="view_<?php echo $request['certificate_type']; ?>_record.php?id=<?php echo $request['record_id']; ?>" class="btn btn-sm btn-info">
                                                    <i class="fa fa-eye"></i> View Record
                                                </a>
                                                <?php if ($request['status'] === 'Approved'): ?>
                                                    <a href="certificate.php?type=<?php echo $request['certificate_type']; ?>&id=<?php echo $request['record_id']; ?>" class="btn btn-sm btn-primary">
                                                        <i class="fa fa-certificate"></i> View Certificate
                                                    </a>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    
                                    <!-- Approve Modal -->
                                    <div class="modal fade" id="approveModal<?php echo $request['request_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="approveModalLabel<?php echo $request['request_id']; ?>" aria-hidden="true">
                                        <div class="modal-dialog" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="approveModalLabel<?php echo $request['request_id']; ?>">Approve Certificate Request</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                                    <div class="modal-body">
                                                        <p>Are you sure you want to approve this certificate request?</p>
                                                        <p><strong>Certificate Type:</strong> <?php echo ucfirst($request['certificate_type']); ?></p>
                                                        <p><strong>Person:</strong> <?php echo htmlspecialchars($request['name_display']); ?></p>
                                                        <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                        <input type="hidden" name="action" value="approve">
                                                        <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-success">Approve</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Reject Modal -->
                                    <div class="modal fade" id="rejectModal<?php echo $request['request_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel<?php echo $request['request_id']; ?>" aria-hidden="true">
                                        <div class="modal-dialog" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="rejectModalLabel<?php echo $request['request_id']; ?>">Reject Certificate Request</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                                    <div class="modal-body">
                                                        <p>Are you sure you want to reject this certificate request?</p>
                                                        <p><strong>Certificate Type:</strong> <?php echo ucfirst($request['certificate_type']); ?></p>
                                                        <p><strong>Person:</strong> <?php echo htmlspecialchars($request['name_display']); ?></p>
                                                        <div class="form-group">
                                                            <label for="rejection_reason">Rejection Reason</label>
                                                            <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" required></textarea>
                                                        </div>
                                                        <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                                        <input type="hidden" name="action" value="reject">
                                                        <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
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
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
