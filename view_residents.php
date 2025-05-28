<?php
/**
 * View Residents Module
 * 
 * This module displays a list of all residents in the system.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'View Residents';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and has appropriate role
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin() && !$session->isKebeleAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$residents = [];

try {
    // Build query based on user role
    $sql = "SELECT r.*, k.kebele_name, t.town_name 
            FROM residentregistration r
            LEFT JOIN kebeles k ON r.kebele_no = k.kebele_id
            LEFT JOIN towns t ON k.town_id = t.town_id";
    
    $params = [];
    $where_clauses = [];
    
    // Filter by kebele for kebele admin
    if ($session->isKebeleAdmin()) {
        $where_clauses[] = "r.kebele_no = ?";
        $params[] = $session->getKebeleId();
    }
    // Filter by town for town admin
    elseif ($session->isTownAdmin()) {
        $where_clauses[] = "k.town_id = ?";
        $params[] = $session->getTownId();
    }
    
    // Add WHERE clause if needed
    if (!empty($where_clauses)) {
        $sql .= " WHERE " . implode(" AND ", $where_clauses);
    }
    
    // Add ORDER BY clause
    $sql .= " ORDER BY r.registration_date DESC";
    
    // Execute query
    $residents = $db->getRecords($sql, $params);
    
    // Log the activity
    if (function_exists('log_activity')) {
        log_activity("Viewed residents list", 'resident', null);
    }
} catch (Exception $e) {
    $page_error = $e->getMessage();
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">View Residents</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="add_resident.php" class="btn btn-sm btn-outline-primary">
                <i class="fa fa-plus"></i> Add New Resident
            </a>
        </div>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Registered Residents</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover" id="residents-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Gender</th>
                        <th>Age</th>
                        <th>House No</th>
                        <th>Occupation</th>
                        <th>Religion</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($residents)): ?>
                        <tr>
                            <td colspan="10" class="text-center">No residents found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($residents as $resident): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($resident['resident_id']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($resident['fname'] . ' ' . $resident['mname'] . ' ' . $resident['lname']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($resident['sex']); ?></td>
                                <td><?php echo htmlspecialchars($resident['age']); ?></td>
                                <td><?php echo htmlspecialchars($resident['house_no']); ?></td>
                                <td><?php echo htmlspecialchars($resident['occupation']); ?></td>
                                <td><?php echo htmlspecialchars($resident['religion']); ?></td>
                                <td>
                                    <?php 
                                    echo htmlspecialchars(
                                        ($resident['kebele_name'] ?? 'Unknown') . ', ' . 
                                        ($resident['town_name'] ?? 'Unknown')
                                    ); 
                                    ?>
                                </td>
                                <td>
                                    <?php if ($resident['status'] == 'alive'): ?>
                                        <span class="badge badge-success">Alive</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Deceased</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="view_resident.php?id=<?php echo $resident['resident_id']; ?>" class="btn btn-info">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        <a href="edit_resident.php?id=<?php echo $resident['resident_id']; ?>" class="btn btn-primary">
                                            <i class="fa fa-edit"></i>
                                        </a>
                                        <?php if ($session->isAdmin() || $session->isTownAdmin()): ?>
                                            <a href="delete_resident.php?id=<?php echo $resident['resident_id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this resident?');">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#residents-table').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[0, 'desc']]
    });
});
</script>

<?php
// Include footer template
include_template('global_footer');
?>
