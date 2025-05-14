<?php
/**
 * System Settings Page
 *
 * This file provides an interface for managing system settings.
 */

// Include system initialization
require_once 'includes/init.php';
require_once 'includes/image_upload.php';

// Check if user is logged in and is admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('enhanced_login.php?msg=unauthorized');
}

// Set page title
$page_title = 'System Settings';

// Set sidebar flag
$show_sidebar = true;

// Additional CSS files
$additional_css = [
    'css/global-styles.css'
];

// Additional JavaScript files
$additional_js = [
    'js/main.js'
];

// Initialize variables
$errors = [];
$success = '';

// Get current settings
$settings = [];
try {
    $sql = "SELECT * FROM system_settings ORDER BY setting_key";
    $settings_records = $db->getRecords($sql);
    
    // Convert to associative array
    foreach ($settings_records as $record) {
        $settings[$record['setting_key']] = $record;
    }
} catch (Exception $e) {
    $errors[] = 'Error retrieving settings: ' . $e->getMessage();
    error_log('Error retrieving settings: ' . $e->getMessage());
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        // Get form data
        $setting_key = $security->sanitizeInput($_POST['setting_key'] ?? '');
        $setting_value = $security->sanitizeInput($_POST['setting_value'] ?? '');
        $setting_type = $security->sanitizeInput($_POST['setting_type'] ?? '');
        
        // Validate setting key
        if (empty($setting_key)) {
            $errors[] = 'Setting key is required.';
        }
        
        // Handle image upload if present
        if ($setting_type === 'image' && isset($_FILES['image_upload']) && $_FILES['image_upload']['error'] !== UPLOAD_ERR_NO_FILE) {
            // Determine destination directory based on setting key
            $destination = 'other';
            if (strpos($setting_key, 'logo') !== false) {
                $destination = 'logo';
            } elseif (strpos($setting_key, 'banner') !== false) {
                $destination = 'banner';
            } elseif (strpos($setting_key, 'certificate') !== false) {
                $destination = 'certificate_background';
            } elseif (strpos($setting_key, 'avatar') !== false) {
                $destination = 'user_avatar';
            }
            
            // Upload the image
            $result = upload_image($_FILES['image_upload'], $destination, $setting_key, [
                'max_width' => 2000,
                'max_height' => 2000
            ]);
            
            if ($result['status']) {
                // Update setting value with new image path
                $setting_value = $result['path'];
                
                // Insert record into system_images
                try {
                    $sql = "INSERT INTO system_images (filename, path, type, description, uploaded_by, upload_date) 
                            VALUES (?, ?, ?, ?, ?, NOW())";
                    $db->execute($sql, [
                        $result['filename'],
                        $result['path'],
                        $destination,
                        "System setting: $setting_key",
                        $session->getUserId()
                    ]);
                } catch (Exception $e) {
                    $errors[] = 'Error saving image record: ' . $e->getMessage();
                    error_log('Error saving image record: ' . $e->getMessage());
                }
            } else {
                $errors[] = $result['message'];
            }
        }
        
        // If no errors, update or insert the setting
        if (empty($errors)) {
            try {
                if (isset($settings[$setting_key])) {
                    // Update existing setting
                    $sql = "UPDATE system_settings SET setting_value = ?, updated_by = ? WHERE setting_key = ?";
                    $db->execute($sql, [$setting_value, $session->getUserId(), $setting_key]);
                } else {
                    // Insert new setting
                    $sql = "INSERT INTO system_settings (setting_key, setting_value, setting_type, updated_by) 
                            VALUES (?, ?, ?, ?)";
                    $db->execute($sql, [$setting_key, $setting_value, $setting_type, $session->getUserId()]);
                }
                
                $success = 'Setting updated successfully.';
                
                // Log the activity
                $security->logUserActivity($session->getUserId(), 'update_setting', "Updated setting: $setting_key");
                
                // Refresh settings
                $sql = "SELECT * FROM system_settings ORDER BY setting_key";
                $settings_records = $db->getRecords($sql);
                
                // Convert to associative array
                $settings = [];
                foreach ($settings_records as $record) {
                    $settings[$record['setting_key']] = $record;
                }
            } catch (Exception $e) {
                $errors[] = 'Error updating setting: ' . $e->getMessage();
                error_log('Error updating setting: ' . $e->getMessage());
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

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">System Settings</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="image_upload_form.php" class="btn btn-sm btn-outline-primary">
            <i class="fa fa-upload"></i> Upload Images
        </a>
    </div>
</div>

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

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Update Setting</h5>
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                    
                    <div class="form-group mb-3">
                        <label for="setting_key">Setting Key</label>
                        <select class="form-control" id="setting_key" name="setting_key" required>
                            <option value="">Select Setting</option>
                            <?php foreach ($settings as $key => $setting): ?>
                                <option value="<?php echo htmlspecialchars($key); ?>" data-type="<?php echo htmlspecialchars($setting['setting_type']); ?>">
                                    <?php echo htmlspecialchars($key); ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="new_setting">Add New Setting</option>
                        </select>
                    </div>
                    
                    <div id="new_setting_key_group" class="form-group mb-3" style="display: none;">
                        <label for="new_setting_key">New Setting Key</label>
                        <input type="text" class="form-control" id="new_setting_key" name="new_setting_key">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="setting_type">Setting Type</label>
                        <select class="form-control" id="setting_type" name="setting_type">
                            <option value="text">Text</option>
                            <option value="number">Number</option>
                            <option value="boolean">Boolean</option>
                            <option value="image">Image</option>
                            <option value="json">JSON</option>
                        </select>
                    </div>
                    
                    <div id="text_value_group" class="form-group mb-3">
                        <label for="setting_value">Setting Value</label>
                        <input type="text" class="form-control" id="setting_value" name="setting_value">
                    </div>
                    
                    <div id="image_upload_group" class="form-group mb-3" style="display: none;">
                        <label for="image_upload">Upload Image</label>
                        <input type="file" class="form-control" id="image_upload" name="image_upload" accept="image/*">
                        <small class="form-text text-muted">
                            Leave empty to keep the current image.
                        </small>
                    </div>
                    
                    <div id="current_image_group" class="form-group mb-3" style="display: none;">
                        <label>Current Image</label>
                        <div id="current_image_preview" class="border p-2 text-center">
                            <p class="text-muted">No image selected</p>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Save Setting
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Current Settings</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th>Key</th>
                                <th>Value</th>
                                <th>Type</th>
                                <th>Last Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($settings)): ?>
                                <tr>
                                    <td colspan="4" class="text-center">No settings found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($settings as $key => $setting): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($key); ?></td>
                                        <td>
                                            <?php if ($setting['setting_type'] === 'image'): ?>
                                                <a href="#" class="view-image" data-path="uploads/<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                                    View Image
                                                </a>
                                            <?php else: ?>
                                                <?php echo htmlspecialchars(substr($setting['setting_value'], 0, 50)); ?>
                                                <?php if (strlen($setting['setting_value']) > 50): ?>...</<?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($setting['setting_type']); ?></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($setting['updated_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Image Preview Modal -->
<div class="modal fade" id="imagePreviewModal" tabindex="-1" role="dialog" aria-labelledby="imagePreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imagePreviewModalLabel">Image Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img id="previewImage" src="" class="img-fluid" alt="Preview">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Handle setting selection
        $('#setting_key').change(function() {
            const selectedValue = $(this).val();
            const selectedType = $(this).find(':selected').data('type');
            
            if (selectedValue === 'new_setting') {
                $('#new_setting_key_group').show();
                $('#setting_type').val('text');
                $('#setting_value').val('');
                $('#current_image_group').hide();
            } else {
                $('#new_setting_key_group').hide();
                
                // Get current setting value
                <?php foreach ($settings as $key => $setting): ?>
                if (selectedValue === '<?php echo $key; ?>') {
                    $('#setting_type').val('<?php echo $setting['setting_type']; ?>');
                    $('#setting_value').val('<?php echo addslashes($setting['setting_value']); ?>');
                    
                    // Show/hide appropriate value fields based on type
                    if ('<?php echo $setting['setting_type']; ?>' === 'image') {
                        $('#text_value_group').hide();
                        $('#image_upload_group').show();
                        $('#current_image_group').show();
                        $('#current_image_preview').html('<img src="uploads/<?php echo addslashes($setting['setting_value']); ?>" class="img-fluid" style="max-height: 200px;">');
                    } else {
                        $('#text_value_group').show();
                        $('#image_upload_group').hide();
                        $('#current_image_group').hide();
                    }
                }
                <?php endforeach; ?>
            }
        });
        
        // Handle setting type change
        $('#setting_type').change(function() {
            const selectedType = $(this).val();
            
            if (selectedType === 'image') {
                $('#text_value_group').hide();
                $('#image_upload_group').show();
            } else {
                $('#text_value_group').show();
                $('#image_upload_group').hide();
            }
        });
        
        // Handle image preview
        $('.view-image').click(function(e) {
            e.preventDefault();
            const imagePath = $(this).data('path');
            $('#previewImage').attr('src', imagePath);
            $('#imagePreviewModal').modal('show');
        });
    });
</script>

<?php
// Include footer template
include_template('global_footer', [
    'additional_js' => $additional_js
]);
?>
