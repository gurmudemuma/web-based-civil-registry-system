<?php
/**
 * Town Management Module
 *
 * This module handles the management of towns in the Civil and Vital Event Registration System.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Town Management';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in and has appropriate permissions
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}

// Only admin can access this page
if (!$session->isAdmin()) {
    redirect('index.php?msg=access_denied');
}

// Initialize variables
$page_error = '';
$page_success = '';
$form_data = [];
$validation_errors = [];
$edit_mode = false;
$town_id = 0;

// Get town list
$town_list = [];
try {
    $sql = "SELECT t.*, COUNT(k.kebele_id) as kebele_count
            FROM towns t
            LEFT JOIN kebeles k ON t.town_id = k.town_id
            GROUP BY t.town_id
            ORDER BY t.town_name";
    $town_list = $db->getRecords($sql);
} catch (Exception $e) {
    $page_error = 'Error loading town list: ' . $e->getMessage();
}

// Check if edit mode
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $town_id = intval($_GET['edit']);
    $edit_mode = true;

    // Get town data
    try {
        $sql = "SELECT * FROM towns WHERE town_id = ?";
        $town_data = $db->getRecord($sql, [$town_id]);

        if ($town_data) {
            $form_data = $town_data;
        } else {
            $page_error = 'Town not found.';
            $edit_mode = false;
        }
    } catch (Exception $e) {
        $page_error = 'Error loading town data: ' . $e->getMessage();
        $edit_mode = false;
    }
}

// Check if delete mode
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $town_id = intval($_GET['delete']);

    // Check if town exists
    try {
        $sql = "SELECT * FROM towns WHERE town_id = ?";
        $town_data = $db->getRecord($sql, [$town_id]);

        if (!$town_data) {
            $page_error = 'Town not found.';
        } else {
            // Check if town has kebeles
            $sql = "SELECT COUNT(*) as count FROM kebeles WHERE town_id = ?";
            $kebele_count = $db->getRecord($sql, [$town_id]);

            if ($kebele_count && $kebele_count['count'] > 0) {
                $page_error = 'Cannot delete town because it has kebeles. Please delete the kebeles first.';
            } else {
                // Delete town
                $result = $db->delete('towns', 'town_id = ?', [$town_id]);

                if ($result) {
                    // Log the activity
                    log_activity('Deleted town: ' . $town_data['town_name'], 'town_management', $town_id);

                    $page_success = 'Town deleted successfully.';
                } else {
                    $page_error = 'Failed to delete town.';
                }
            }
        }
    } catch (Exception $e) {
        $page_error = 'Error deleting town: ' . $e->getMessage();
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        // Get form data
        $form_data = [
            'town_name' => trim($_POST['town_name'] ?? ''),
            'region' => trim($_POST['region'] ?? ''),
            'zone' => trim($_POST['zone'] ?? ''),
            'description' => trim($_POST['description'] ?? '')
        ];

        // Validate form data
        if (empty($form_data['town_name'])) {
            $validation_errors['town_name'] = 'Town name is required.';
        } elseif (!preg_match('/^[A-Za-z\s\-\.]+$/', $form_data['town_name'])) {
            $validation_errors['town_name'] = 'Town name should contain only letters, spaces, hyphens, and periods.';
        }

        if (empty($form_data['region'])) {
            $validation_errors['region'] = 'Region is required.';
        } elseif (!preg_match('/^[A-Za-z\s\-\.]+$/', $form_data['region'])) {
            $validation_errors['region'] = 'Region should contain only letters, spaces, hyphens, and periods.';
        }

        if (!empty($form_data['zone']) && !preg_match('/^[A-Za-z0-9\s\-\.]+$/', $form_data['zone'])) {
            $validation_errors['zone'] = 'Zone should contain only letters, numbers, spaces, hyphens, and periods.';
        }

        if (!empty($form_data['description']) && !preg_match('/^[A-Za-z0-9\s\-\.,\/\(\)\'\"\:\;]+$/', $form_data['description'])) {
            $validation_errors['description'] = 'Description should contain only letters, numbers, spaces, and common punctuation.';
        }

        // If no validation errors, save the data
        if (empty($validation_errors)) {
            try {
                if ($edit_mode) {
                    // Update town
                    $update_data = [
                        'town_name' => $form_data['town_name'],
                        'region' => $form_data['region'],
                        'zone' => $form_data['zone'],
                        'description' => $form_data['description'],
                        'updated_at' => date('Y-m-d H:i:s'),
                        'updated_by' => $session->getUserId()
                    ];

                    $result = $db->update('towns', $update_data, 'town_id = ?', [$town_id]);

                    if ($result) {
                        // Log the activity
                        log_activity('Updated town: ' . $form_data['town_name'], 'town_management', $town_id);

                        $page_success = 'Town updated successfully.';
                        $edit_mode = false;
                        $form_data = [];
                    } else {
                        $page_error = 'Failed to update town.';
                    }
                } else {
                    // Create town
                    $insert_data = [
                        'town_name' => $form_data['town_name'],
                        'region' => $form_data['region'],
                        'zone' => $form_data['zone'],
                        'description' => $form_data['description'],
                        'created_at' => date('Y-m-d H:i:s'),
                        'created_by' => $session->getUserId()
                    ];

                    $result = $db->insert('towns', $insert_data);

                    if ($result) {
                        // Log the activity
                        log_activity('Created town: ' . $form_data['town_name'], 'town_management', $result);

                        $page_success = 'Town created successfully.';
                        $form_data = [];
                    } else {
                        $page_error = 'Failed to create town.';
                    }
                }

                // Refresh town list
                $sql = "SELECT t.*, COUNT(k.kebele_id) as kebele_count
                        FROM towns t
                        LEFT JOIN kebeles k ON t.town_id = k.town_id
                        GROUP BY t.town_id
                        ORDER BY t.town_name";
                $town_list = $db->getRecords($sql);

            } catch (Exception $e) {
                $page_error = 'Error saving town: ' . $e->getMessage();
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
    <h1 class="h2">Town Management</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group mr-2">
            <a href="kebele_management.php" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-building"></i> Kebele Management
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0"><?php echo $edit_mode ? 'Edit Town' : 'Add New Town'; ?></h5>
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo $edit_mode ? htmlspecialchars($_SERVER['PHP_SELF'] . '?edit=' . $town_id) : htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">

                    <div class="form-group">
                        <label for="town_name">Town Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?php echo isset($validation_errors['town_name']) ? 'is-invalid' : ''; ?>" id="town_name" name="town_name" value="<?php echo htmlspecialchars($form_data['town_name'] ?? ''); ?>">
                        <?php if (isset($validation_errors['town_name'])): ?>
                            <div class="invalid-feedback"><?php echo $validation_errors['town_name']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="region">Region <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?php echo isset($validation_errors['region']) ? 'is-invalid' : ''; ?>" id="region" name="region" value="<?php echo htmlspecialchars($form_data['region'] ?? ''); ?>">
                        <?php if (isset($validation_errors['region'])): ?>
                            <div class="invalid-feedback"><?php echo $validation_errors['region']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="zone">Zone</label>
                        <input type="text" class="form-control" id="zone" name="zone" value="<?php echo htmlspecialchars($form_data['zone'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($form_data['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> <?php echo $edit_mode ? 'Update Town' : 'Add Town'; ?>
                        </button>
                        <?php if ($edit_mode): ?>
                            <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="btn btn-secondary">
                                <i class="fa fa-times"></i> Cancel
                            </a>
                        <?php else: ?>
                            <button type="reset" class="btn btn-secondary">
                                <i class="fa fa-refresh"></i> Reset
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Town List</h5>
            </div>
            <div class="card-body">
                <?php if (empty($town_list)): ?>
                    <div class="alert alert-info">
                        No towns found. Please add a town.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Town Name</th>
                                    <th>Region</th>
                                    <th>Zone</th>
                                    <th>Kebeles</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($town_list as $town): ?>
                                    <tr>
                                        <td><?php echo $town['town_id']; ?></td>
                                        <td><?php echo htmlspecialchars($town['town_name']); ?></td>
                                        <td><?php echo htmlspecialchars($town['region']); ?></td>
                                        <td><?php echo htmlspecialchars($town['zone'] ?? 'N/A'); ?></td>
                                        <td><?php echo $town['kebele_count']; ?></td>
                                        <td>
                                            <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . '?edit=' . $town['town_id']); ?>" class="btn btn-sm btn-primary">
                                                <i class="fa fa-edit"></i> Edit
                                            </a>
                                            <?php if ($town['kebele_count'] == 0): ?>
                                                <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . '?delete=' . $town['town_id']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this town?');">
                                                    <i class="fa fa-trash"></i> Delete
                                                </a>
                                            <?php endif; ?>
                                            <a href="kebele_management.php?town_id=<?php echo $town['town_id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fa fa-building"></i> Kebeles
                                            </a>
                                        </td>
                                    </tr>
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


