<?php
/**
 * Kebele Management
 *
 * This file allows administrators and town admins to manage kebeles in the system.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Kebele Management';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and has appropriate permissions
if (!$session->isLoggedIn() || (!$session->isAdmin() && !$session->isTownAdmin())) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$page_success = '';
$kebeles = [];
$towns = [];

// Get towns for dropdown (if admin)
if ($session->isAdmin()) {
    $sql = "SELECT * FROM towns ORDER BY town_name";
    $towns = $db->getRecords($sql);
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';

        if ($action === 'add_kebele') {
            // Add new kebele
            $kebele_name = isset($_POST['kebele_name']) ? trim($_POST['kebele_name']) : '';
            $kebele_code = isset($_POST['kebele_code']) ? trim($_POST['kebele_code']) : '';
            $town_id = isset($_POST['town_id']) ? (int)$_POST['town_id'] : 0;

            // Validate input
            if (empty($kebele_name) || empty($kebele_code)) {
                $page_error = 'Kebele name and code are required.';
            } elseif (!preg_match('/^[A-Za-z\s\-\.]+$/', $kebele_name)) {
                $page_error = 'Kebele name should contain only letters, spaces, hyphens, and periods.';
            } elseif (!preg_match('/^[A-Za-z0-9\-\/\.]+$/', $kebele_code)) {
                $page_error = 'Kebele code should contain only letters, numbers, hyphens, slashes, and periods.';
            } elseif ($session->isAdmin() && $town_id <= 0) {
                $page_error = 'Town is required.';
            } else {
                // If town admin, use their town
                if ($session->isTownAdmin()) {
                    $town_id = $session->getTownId();
                }

                // Check if kebele code already exists in the town
                $sql = "SELECT * FROM kebeles WHERE kebele_code = ? AND town_id = ?";
                $existing_kebele = $db->getRecord($sql, [$kebele_code, $town_id]);

                if ($existing_kebele) {
                    $page_error = 'Kebele code already exists in this town. Please choose a different code.';
                } else {
                    // Insert new kebele using Database class's insert method
                    $kebeleData = [
                        'kebele_name' => $kebele_name,
                        'kebele_code' => $kebele_code,
                        'town_id' => $town_id,
                        'created_by' => $session->getUserId(),
                        'created_date' => date('Y-m-d H:i:s'),
                        'status' => 'Active'
                    ];

                    $result = $db->insert('kebeles', $kebeleData);

                    if ($result) {
                        $page_success = 'Kebele added successfully.';

                        // Log activity
                        log_activity('Kebele added: ' . $kebele_name, 'kebele_added', $result);
                    } else {
                        $page_error = 'Failed to add kebele. Please try again.';
                    }
                }
            }
        } elseif ($action === 'edit_kebele') {
            // Edit existing kebele
            $kebele_id = isset($_POST['kebele_id']) ? (int)$_POST['kebele_id'] : 0;
            $kebele_name = isset($_POST['kebele_name']) ? trim($_POST['kebele_name']) : '';
            $kebele_code = isset($_POST['kebele_code']) ? trim($_POST['kebele_code']) : '';
            $town_id = isset($_POST['town_id']) ? (int)$_POST['town_id'] : 0;
            $status = isset($_POST['status']) ? trim($_POST['status']) : '';

            // Validate input
            if ($kebele_id <= 0 || empty($kebele_name) || empty($kebele_code) || empty($status)) {
                $page_error = 'All required fields must be filled.';
            } elseif (!preg_match('/^[A-Za-z\s\-\.]+$/', $kebele_name)) {
                $page_error = 'Kebele name should contain only letters, spaces, hyphens, and periods.';
            } elseif (!preg_match('/^[A-Za-z0-9\-\/\.]+$/', $kebele_code)) {
                $page_error = 'Kebele code should contain only letters, numbers, hyphens, slashes, and periods.';
            } elseif ($session->isAdmin() && $town_id <= 0) {
                $page_error = 'Town is required.';
            } elseif ($status !== 'Active' && $status !== 'Inactive') {
                $page_error = 'Invalid status.';
            } else {
                // If town admin, use their town
                if ($session->isTownAdmin()) {
                    $town_id = $session->getTownId();
                }

                // Check if kebele code already exists in the town (excluding current kebele)
                $sql = "SELECT * FROM kebeles WHERE kebele_code = ? AND town_id = ? AND kebele_id != ?";
                $existing_kebele = $db->getRecord($sql, [$kebele_code, $town_id, $kebele_id]);

                if ($existing_kebele) {
                    $page_error = 'Kebele code already exists in this town. Please choose a different code.';
                } else {
                    // Update kebele using Database class's update method
                    $kebeleData = [
                        'kebele_name' => $kebele_name,
                        'kebele_code' => $kebele_code,
                        'town_id' => $town_id,
                        'status' => $status,
                        'updated_by' => $session->getUserId(),
                        'updated_date' => date('Y-m-d H:i:s')
                    ];

                    $result = $db->update('kebeles', $kebeleData, 'kebele_id = ?', [$kebele_id]);

                    if ($result) {
                        $page_success = 'Kebele updated successfully.';

                        // Log activity
                        log_activity('Kebele updated: ' . $kebele_name, 'kebele_updated', $kebele_id);
                    } else {
                        $page_error = 'Failed to update kebele. Please try again.';
                    }
                }
            }
        } elseif ($action === 'delete_kebele') {
            // Delete kebele
            $kebele_id = isset($_POST['kebele_id']) ? (int)$_POST['kebele_id'] : 0;

            // Validate input
            if ($kebele_id <= 0) {
                $page_error = 'Invalid kebele ID.';
            } else {
                // Check if kebele exists and belongs to the town admin's town (if town admin)
                if ($session->isTownAdmin()) {
                    $sql = "SELECT * FROM kebeles WHERE kebele_id = ? AND town_id = ?";
                    $kebele = $db->getRecord($sql, [$kebele_id, $session->getTownId()]);
                } else {
                    $sql = "SELECT * FROM kebeles WHERE kebele_id = ?";
                    $kebele = $db->getRecord($sql, [$kebele_id]);
                }

                if (!$kebele) {
                    $page_error = 'Kebele not found or you do not have permission to delete it.';
                } else {
                    // Check if kebele has any associated records
                    $sql = "SELECT COUNT(*) as count FROM account WHERE kebele_id = ?";
                    $account_count = $db->getRecord($sql, [$kebele_id])['count'];

                    $sql = "SELECT COUNT(*) as count FROM birth_records WHERE kebele_id = ?";
                    $birth_count = $db->getRecord($sql, [$kebele_id])['count'];

                    $sql = "SELECT COUNT(*) as count FROM death_records WHERE kebele_id = ?";
                    $death_count = $db->getRecord($sql, [$kebele_id])['count'];

                    $sql = "SELECT COUNT(*) as count FROM marriage_records WHERE kebele_id = ?";
                    $marriage_count = $db->getRecord($sql, [$kebele_id])['count'];

                    $sql = "SELECT COUNT(*) as count FROM divorce_records WHERE kebele_id = ?";
                    $divorce_count = $db->getRecord($sql, [$kebele_id])['count'];

                    $total_count = $account_count + $birth_count + $death_count + $marriage_count + $divorce_count;

                    if ($total_count > 0) {
                        $page_error = 'Cannot delete kebele because it has associated records. Please deactivate it instead.';
                    } else {
                        // Delete kebele
                        $result = $db->delete('kebeles', 'kebele_id = ?', [$kebele_id]);

                        if ($result) {
                            $page_success = 'Kebele deleted successfully.';

                            // Log activity
                            log_activity('Kebele deleted: ' . $kebele['kebele_name'], 'kebele_deleted', $kebele['kebele_id']);
                        } else {
                            $page_error = 'Failed to delete kebele. Please try again.';
                        }
                    }
                }
            }
        }
    }
}

// Get kebeles based on user type
if ($session->isAdmin()) {
    // Admin can see all kebeles
    $sql = "SELECT k.kebele_id, k.kebele_name, k.kebele_code, k.town_id, k.status, t.town_name
            FROM kebeles k
            JOIN towns t ON k.town_id = t.town_id
            ORDER BY t.town_name, k.kebele_name";
    $kebeles = $db->getRecords($sql);
} elseif ($session->isTownAdmin()) {
    // Town admin can see kebeles in their town
    $sql = "SELECT k.kebele_id, k.kebele_name, k.kebele_code, k.town_id, k.status, t.town_name
            FROM kebeles k
            JOIN towns t ON k.town_id = t.town_id
            WHERE k.town_id = ?
            ORDER BY k.kebele_name";
    $kebeles = $db->getRecords($sql, [$session->getTownId()]);
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addKebeleModal">
            <i class="fa fa-plus"></i> Add Kebele
        </button>
    </div>
</div>

<?php if (!empty($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if (!empty($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<!-- Kebele List -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Kebele List</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Kebele Name</th>
                        <th>Kebele Code</th>
                        <th>Town</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($kebeles)): ?>
                        <tr>
                            <td colspan="5" class="text-center">No kebeles found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($kebeles as $kebele): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($kebele['kebele_name'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($kebele['kebele_code'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($kebele['town_name'] ?? ''); ?></td>
                                <td>
                                    <?php if (isset($kebele['status']) && $kebele['status'] === 'Active'): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#editKebeleModal<?php echo $kebele['kebele_id'] ?? 0; ?>">
                                        <i class="fa fa-edit"></i> Edit
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" data-toggle="modal" data-target="#deleteKebeleModal<?php echo $kebele['kebele_id'] ?? 0; ?>">
                                        <i class="fa fa-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>

                            <!-- Edit Kebele Modal -->
                            <div class="modal fade" id="editKebeleModal<?php echo $kebele['kebele_id'] ?? 0; ?>" tabindex="-1" role="dialog" aria-labelledby="editKebeleModalLabel<?php echo $kebele['kebele_id'] ?? 0; ?>" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header bg-info text-white">
                                            <h5 class="modal-title" id="editKebeleModalLabel<?php echo $kebele['kebele_id'] ?? 0; ?>">Edit Kebele</h5>
                                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                            <input type="hidden" name="action" value="edit_kebele">
                                            <input type="hidden" name="kebele_id" value="<?php echo $kebele['kebele_id'] ?? 0; ?>">

                                            <div class="modal-body">
                                                <div class="form-group">
                                                    <label for="kebele_name<?php echo $kebele['kebele_id'] ?? 0; ?>">Kebele Name <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text"><i class="fa fa-building"></i></span>
                                                        </div>
                                                        <input type="text" class="form-control" id="kebele_name<?php echo $kebele['kebele_id'] ?? 0; ?>" name="kebele_name" value="<?php echo htmlspecialchars($kebele['kebele_name'] ?? ''); ?>" required>
                                                    </div>
                                                    <small class="form-text text-muted">Kebele name should contain only letters, spaces, hyphens, and periods.</small>
                                                </div>

                                                <div class="form-group">
                                                    <label for="kebele_code<?php echo $kebele['kebele_id'] ?? 0; ?>">Kebele Code <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text"><i class="fa fa-code"></i></span>
                                                        </div>
                                                        <input type="text" class="form-control" id="kebele_code<?php echo $kebele['kebele_id'] ?? 0; ?>" name="kebele_code" value="<?php echo htmlspecialchars($kebele['kebele_code'] ?? ''); ?>" required>
                                                    </div>
                                                    <small class="form-text text-muted">Kebele code should contain only letters, numbers, hyphens, slashes, and periods.</small>
                                                </div>

                                                <?php if ($session->isAdmin()): ?>
                                                <div class="form-group">
                                                    <label for="town_id<?php echo $kebele['kebele_id'] ?? 0; ?>">Town <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text"><i class="fa fa-map-marker"></i></span>
                                                        </div>
                                                        <select class="form-control" id="town_id<?php echo $kebele['kebele_id'] ?? 0; ?>" name="town_id" required>
                                                            <option value="">-- Select Town --</option>
                                                            <?php foreach ($towns as $town): ?>
                                                                <option value="<?php echo $town['town_id']; ?>" <?php echo ($kebele['town_id'] ?? 0) == $town['town_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($town['town_name']); ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                </div>
                                                <?php endif; ?>

                                                <div class="form-group">
                                                    <label for="status<?php echo $kebele['kebele_id'] ?? 0; ?>">Status <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text"><i class="fa fa-toggle-on"></i></span>
                                                        </div>
                                                        <select class="form-control" id="status<?php echo $kebele['kebele_id'] ?? 0; ?>" name="status" required>
                                                            <option value="Active" <?php echo ($kebele['status'] ?? '') === 'Active' ? 'selected' : ''; ?>>Active</option>
                                                            <option value="Inactive" <?php echo ($kebele['status'] ?? '') === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-info">Update Kebele</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Delete Kebele Modal -->
                            <div class="modal fade" id="deleteKebeleModal<?php echo $kebele['kebele_id'] ?? 0; ?>" tabindex="-1" role="dialog" aria-labelledby="deleteKebeleModalLabel<?php echo $kebele['kebele_id'] ?? 0; ?>" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title" id="deleteKebeleModalLabel<?php echo $kebele['kebele_id'] ?? 0; ?>">Delete Kebele</h5>
                                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                            <input type="hidden" name="action" value="delete_kebele">
                                            <input type="hidden" name="kebele_id" value="<?php echo $kebele['kebele_id'] ?? 0; ?>">

                                            <div class="modal-body">
                                                <div class="alert alert-danger">
                                                    <i class="fa fa-exclamation-triangle"></i> Warning! You are about to delete the kebele <strong><?php echo htmlspecialchars($kebele['kebele_name'] ?? ''); ?></strong>.
                                                </div>
                                                <p>This action cannot be undone. Are you sure you want to proceed?</p>
                                                <p><strong>Note:</strong> Kebeles with associated records cannot be deleted. You can deactivate them instead.</p>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger">Delete Kebele</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Kebele Modal -->
<div class="modal fade" id="addKebeleModal" tabindex="-1" role="dialog" aria-labelledby="addKebeleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addKebeleModalLabel">Add New Kebele</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                <input type="hidden" name="action" value="add_kebele">

                <div class="modal-body">
                    <div class="form-group">
                        <label for="kebele_name">Kebele Name <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fa fa-building"></i></span>
                            </div>
                            <input type="text" class="form-control" id="kebele_name" name="kebele_name" required>
                        </div>
                        <small class="form-text text-muted">Kebele name should contain only letters, spaces, hyphens, and periods.</small>
                    </div>

                    <div class="form-group">
                        <label for="kebele_code">Kebele Code <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fa fa-code"></i></span>
                            </div>
                            <input type="text" class="form-control" id="kebele_code" name="kebele_code" required>
                        </div>
                        <small class="form-text text-muted">Kebele code should contain only letters, numbers, hyphens, slashes, and periods.</small>
                    </div>

                    <?php if ($session->isAdmin()): ?>
                    <div class="form-group">
                        <label for="town_id">Town <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fa fa-map-marker"></i></span>
                            </div>
                            <select class="form-control" id="town_id" name="town_id" required>
                                <option value="">-- Select Town --</option>
                                <?php foreach ($towns as $town): ?>
                                    <option value="<?php echo $town['town_id']; ?>"><?php echo htmlspecialchars($town['town_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Kebele</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>



