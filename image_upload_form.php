<?php
/**
 * Image Upload Form
 *
 * This file provides a form for uploading images to the system.
 */

// Include system initialization
require_once 'includes/init.php';
require_once 'includes/image_upload.php';

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=expired');
}

// Check if user has permission to upload images
if (!$session->isAdmin() && !$session->isTownAdmin()) {
    redirect('index.php?msg=unauthorized');
}

// Set page title
$page_title = 'Image Upload';

// Set sidebar flag
$show_sidebar = true;

// Additional CSS files
$additional_css = [
    'css/dropzone.min.css'
];

// Additional JavaScript files
$additional_js = [
    'js/dropzone.min.js'
];

// Initialize variables
$errors = [];
$success = '';
$upload_types = [
    'logo' => 'System Logo',
    'banner' => 'System Banner',
    'certificate_background' => 'Certificate Background',
    'user_avatar' => 'User Avatar',
    'other' => 'Other'
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        // Get form data
        $upload_type = $security->sanitizeInput($_POST['upload_type'] ?? '');
        $description = $security->sanitizeInput($_POST['description'] ?? '');
        $custom_filename = $security->sanitizeInput($_POST['custom_filename'] ?? '');

        // Validate upload type
        if (empty($upload_type) || !array_key_exists($upload_type, $upload_types)) {
            $errors[] = 'Please select a valid upload type.';
        }

        // Check if file was uploaded
        if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Please select an image to upload.';
        }

        // If no errors, process the upload
        if (empty($errors)) {
            // Set upload options
            $options = [
                'max_width' => 2000,
                'max_height' => 2000
            ];

            // Set destination directory based on upload type
            $destination = $upload_type;

            // Use custom filename if provided
            $filename = !empty($custom_filename) ? $custom_filename : null;

            // Upload the image
            $result = upload_image($_FILES['image'], $destination, $filename, $options);

            if ($result['status']) {
                // Insert record into database
                try {
                    $sql = "INSERT INTO system_images (filename, path, type, description, uploaded_by, upload_date)
                            VALUES (?, ?, ?, ?, ?, NOW())";
                    $db->execute($sql, [
                        $result['filename'],
                        $result['path'],
                        $upload_type,
                        $description,
                        $session->getUserId()
                    ]);

                    $success = $result['message'] . ' Image has been saved to the database.';

                    // Log the activity
                    log_activity("Uploaded image: {$result['filename']}", 'image_upload', 0);
                } catch (Exception $e) {
                    $errors[] = 'Database error: ' . $e->getMessage();
                    log_error('Image upload database error: ' . $e->getMessage());
                }
            } else {
                $errors[] = $result['message'];
            }
        }
    }
}

// Get existing images
$images = [];
try {
    $sql = "SELECT i.*, a.username as uploader
            FROM system_images i
            LEFT JOIN account a ON i.uploaded_by = a.account_id
            ORDER BY i.upload_date DESC
            LIMIT 20";
    $images = $db->getRecords($sql);
} catch (Exception $e) {
    $errors[] = 'Error retrieving images: ' . $e->getMessage();
    log_error('Error retrieving images: ' . $e->getMessage());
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
            <h2 class="form-title">Image Upload Form</h2>
            <p class="form-description">Upload images to use throughout the system. Supported formats: JPG, PNG, GIF, WEBP.</p>
        </div>

        <div class="form-section">
            <h3 class="form-section-title">Upload New Image</h3>
            <div class="row">
                <div class="col-md-6">
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">

                        <div class="form-group">
                            <label for="upload_type">Image Type <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-tag"></i></span>
                                <select class="form-control" id="upload_type" name="upload_type" required>
                                    <option value="">Select Image Type</option>
                                    <?php foreach ($upload_types as $value => $label): ?>
                                        <option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <small class="form-text text-muted">Select the type of image you are uploading.</small>
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-comment"></i></span>
                                <textarea class="form-control" id="description" name="description" rows="2"></textarea>
                            </div>
                            <small class="form-text text-muted">Optional description of the image.</small>
                        </div>

                        <div class="form-group">
                            <label for="custom_filename">Custom Filename (optional)</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-file"></i></span>
                                <input type="text" class="form-control" id="custom_filename" name="custom_filename">
                            </div>
                            <small class="form-text text-muted">Leave blank to generate automatically.</small>
                        </div>

                        <div class="form-group">
                            <label for="image">Select Image <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-image"></i></span>
                                <input type="file" class="form-control" id="image" name="image" accept="image/*" required>
                            </div>
                            <small class="form-text text-muted">
                                Allowed types: JPG, PNG, GIF, WEBP. Maximum size: 5MB.
                            </small>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-upload"></i> Upload Image
                            </button>
                            <button type="reset" class="btn btn-secondary">
                                <i class="fa fa-refresh"></i> Reset Form
                            </button>
                        </div>
                    </form>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">Image Preview</h5>
                        </div>
                        <div class="card-body">
                            <div id="image-preview" class="text-center p-3 border rounded mb-3">
                                <p class="text-muted">Select an image to preview</p>
                            </div>
                            <div class="image-info">
                                <p><strong>File Name:</strong> <span id="file-name">-</span></p>
                                <p><strong>File Size:</strong> <span id="file-size">-</span></p>
                                <p><strong>File Type:</strong> <span id="file-type">-</span></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title">Recently Uploaded Images</h3>
            <?php if (empty($images)): ?>
                <div class="alert alert-info">
                    <p class="mb-0">No images have been uploaded yet.</p>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($images as $image): ?>
                        <div class="col-md-3 mb-4">
                            <div class="card h-100">
                                <img src="uploads/<?php echo htmlspecialchars($image['path']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($image['description'] ?: $image['filename']); ?>" style="height: 150px; object-fit: cover;">
                                <div class="card-body">
                                    <h6 class="card-title"><?php echo htmlspecialchars($upload_types[$image['type']] ?? $image['type']); ?></h6>
                                    <p class="card-text small"><?php echo htmlspecialchars($image['description'] ?: 'No description'); ?></p>
                                    <p class="card-text small text-muted">
                                        Uploaded by: <?php echo htmlspecialchars($image['uploader']); ?><br>
                                        Date: <?php echo date('Y-m-d H:i', strtotime($image['upload_date'])); ?>
                                    </p>
                                    <div class="d-flex justify-content-between">
                                        <a href="uploads/<?php echo htmlspecialchars($image['path']); ?>" target="_blank" class="btn btn-sm btn-primary">View</a>
                                        <button class="btn btn-sm btn-secondary copy-path" data-path="uploads/<?php echo htmlspecialchars($image['path']); ?>">Copy Path</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Image preview
        $('#image').change(function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#image-preview').html('<img src="' + e.target.result + '" class="img-fluid" style="max-height: 300px;">');
                    $('#file-name').text(file.name);
                    $('#file-size').text(formatFileSize(file.size));
                    $('#file-type').text(file.type);
                }
                reader.readAsDataURL(file);
            } else {
                $('#image-preview').html('<p class="text-muted">Select an image to preview</p>');
                $('#file-name').text('-');
                $('#file-size').text('-');
                $('#file-type').text('-');
            }
        });

        // Copy path button
        $('.copy-path').click(function() {
            const path = $(this).data('path');
            navigator.clipboard.writeText(path).then(function() {
                alert('Path copied to clipboard: ' + path);
            }, function() {
                alert('Failed to copy path');
            });
        });

        // Format file size
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
    });
</script>

<?php
// Include footer template
include_template('global_footer', [
    'additional_js' => $additional_js
]);
?>
