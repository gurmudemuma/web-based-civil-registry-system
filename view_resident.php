<?php
/**
 * View Resident Details Module
 * 
 * This module displays detailed information about a specific resident.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Resident Details';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and has appropriate role
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin() && !$session->isKebeleAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$resident = null;

// Get resident ID from URL
$resident_id = isset($_GET['id']) ? sanitize_input($_GET['id']) : '';

if (empty($resident_id)) {
    $page_error = 'Resident ID is required';
} else {
    try {
        // Build query based on user role
        $sql = "SELECT r.*, k.kebele_name, t.town_name 
                FROM residentregistration r
                LEFT JOIN kebeles k ON r.kebele_no = k.kebele_id
                LEFT JOIN towns t ON k.town_id = t.town_id
                WHERE r.resident_id = ?";
        
        $params = [$resident_id];
        
        // Add role-based restrictions
        if ($session->isKebeleAdmin()) {
            $sql .= " AND r.kebele_no = ?";
            $params[] = $session->getKebeleId();
        } elseif ($session->isTownAdmin()) {
            $sql .= " AND k.town_id = ?";
            $params[] = $session->getTownId();
        }
        
        // Execute query
        $resident = $db->getRecord($sql, $params);
        
        if (!$resident) {
            $page_error = 'Resident not found or you do not have permission to view this resident';
        } else {
            // Log the activity
            if (function_exists('log_activity')) {
                log_activity("Viewed resident details: $resident_id", 'resident', null);
            }
            
            // Set page title with resident name
            $page_title = 'Resident: ' . $resident['fname'] . ' ' . $resident['lname'];
        }
    } catch (Exception $e) {
        $page_error = $e->getMessage();
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Resident Details</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="view_residents.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-list"></i> Back to Residents
            </a>
            <?php if ($resident): ?>
                <a href="edit_resident.php?id=<?php echo $resident_id; ?>" class="btn btn-sm btn-outline-primary">
                    <i class="fa fa-edit"></i> Edit Resident
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if ($resident): ?>
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Resident Photo</h5>
                </div>
                <div class="card-body text-center">
                    <?php if (!empty($resident['photo'])): ?>
                        <img src="uploads/<?php echo htmlspecialchars($resident['photo']); ?>" alt="Resident Photo" class="img-fluid rounded" style="max-height: 300px;">
                    <?php else: ?>
                        <img src="assets/img/default-profile.png" alt="Default Photo" class="img-fluid rounded" style="max-height: 300px;">
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <h4 class="text-center"><?php echo htmlspecialchars($resident['fname'] . ' ' . $resident['mname'] . ' ' . $resident['lname']); ?></h4>
                    <p class="text-center mb-0">
                        <span class="badge badge-<?php echo $resident['status'] == 'alive' ? 'success' : 'danger'; ?>">
                            <?php echo $resident['status'] == 'alive' ? 'Alive' : 'Deceased'; ?>
                        </span>
                    </p>
                </div>
            </div>
            
            <div class="card mt-3">
                <div class="card-header bg-info text-white">
                    <h5 class="card-title mb-0">ID Information</h5>
                </div>
                <div class="card-body">
                    <p><strong>Resident ID:</strong> <?php echo htmlspecialchars($resident['resident_id']); ?></p>
                    <p><strong>Registration Date:</strong> <?php echo date('F j, Y', strtotime($resident['registration_date'])); ?></p>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Personal Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>First Name:</strong> <?php echo htmlspecialchars($resident['fname']); ?></p>
                            <p><strong>Middle Name:</strong> <?php echo htmlspecialchars($resident['mname']); ?></p>
                            <p><strong>Last Name:</strong> <?php echo htmlspecialchars($resident['lname']); ?></p>
                            <p><strong>Gender:</strong> <?php echo htmlspecialchars($resident['sex']); ?></p>
                            <p><strong>Age:</strong> <?php echo htmlspecialchars($resident['age']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>House Number:</strong> <?php echo htmlspecialchars($resident['house_no']); ?></p>
                            <p><strong>Educational Status:</strong> <?php echo htmlspecialchars($resident['educational_status']); ?></p>
                            <p><strong>Occupation:</strong> <?php echo htmlspecialchars($resident['occupation']); ?></p>
                            <p><strong>Religion:</strong> <?php echo htmlspecialchars($resident['religion']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card mt-3">
                <div class="card-header bg-info text-white">
                    <h5 class="card-title mb-0">Location Information</h5>
                </div>
                <div class="card-body">
                    <p><strong>Kebele:</strong> <?php echo htmlspecialchars($resident['kebele_name'] ?? 'Unknown'); ?></p>
                    <p><strong>Town:</strong> <?php echo htmlspecialchars($resident['town_name'] ?? 'Unknown'); ?></p>
                </div>
            </div>
            
            <div class="card mt-3">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">Registration History</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>Registration Type</th>
                                    <th>Registration ID</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Get birth registrations
                                $birth_sql = "SELECT * FROM birth_records WHERE fname = ? AND mname = ? AND lname = ?";
                                $birth_params = [$resident['fname'], $resident['mname'], $resident['lname']];
                                $birth_records = $db->getRecords($birth_sql, $birth_params);
                                
                                // Get death registrations
                                $death_sql = "SELECT * FROM death_records WHERE fname = ? AND mname = ? AND lname = ?";
                                $death_params = [$resident['fname'], $resident['mname'], $resident['lname']];
                                $death_records = $db->getRecords($death_sql, $death_params);
                                
                                // Get marriage registrations
                                $marriage_sql = "SELECT mr.*, 
                                                h.fname as husband_fname, h.mname as husband_mname, h.lname as husband_lname,
                                                w.fname as wife_fname, w.mname as wife_mname, w.lname as wife_lname
                                                FROM marriage_records mr
                                                LEFT JOIN persons h ON mr.husband_id = h.person_id
                                                LEFT JOIN persons w ON mr.wife_id = w.person_id
                                                WHERE (h.fname = ? AND h.mname = ? AND h.lname = ?) OR
                                                      (w.fname = ? AND w.mname = ? AND w.lname = ?)";
                                $marriage_params = [
                                    $resident['fname'], $resident['mname'], $resident['lname'],
                                    $resident['fname'], $resident['mname'], $resident['lname']
                                ];
                                $marriage_records = $db->getRecords($marriage_sql, $marriage_params);
                                
                                // Display birth records
                                foreach ($birth_records as $record): ?>
                                    <tr>
                                        <td>Birth</td>
                                        <td><?php echo htmlspecialchars($record['child_id']); ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($record['registration_date'])); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo get_status_class($record['status']); ?>">
                                                <?php echo htmlspecialchars($record['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="view_birth_record.php?id=<?php echo $record['child_id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fa fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach;
                                
                                // Display death records
                                foreach ($death_records as $record): ?>
                                    <tr>
                                        <td>Death</td>
                                        <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($record['registration_date'])); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo get_status_class($record['status']); ?>">
                                                <?php echo htmlspecialchars($record['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="view_death_record.php?id=<?php echo $record['registration_number']; ?>" class="btn btn-sm btn-info">
                                                <i class="fa fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach;
                                
                                // Display marriage records
                                foreach ($marriage_records as $record): ?>
                                    <tr>
                                        <td>Marriage</td>
                                        <td><?php echo htmlspecialchars($record['registration_number']); ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($record['registration_date'])); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo get_status_class($record['status']); ?>">
                                                <?php echo htmlspecialchars($record['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="view_marriage_record.php?id=<?php echo $record['registration_number']; ?>" class="btn btn-sm btn-info">
                                                <i class="fa fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($birth_records) && empty($death_records) && empty($marriage_records)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center">No registration records found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
/**
 * Helper function to get the appropriate Bootstrap badge class for a status
 */
function get_status_class($status) {
    switch ($status) {
        case 'Pending':
            return 'warning';
        case 'Verified':
            return 'info';
        case 'Approved':
            return 'success';
        case 'Rejected':
            return 'danger';
        default:
            return 'secondary';
    }
}

// Include footer template
include_template('global_footer');
?>
