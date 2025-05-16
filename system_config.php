<?php
/**
 * System Configuration Manager
 *
 * This file allows administrators to manage system configuration settings.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'System Configuration';

// Check if user is logged in and is admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$page_success = '';
$config_categories = [
    'general' => 'General Settings',
    'security' => 'Security Settings',
    'email' => 'Email Settings',
    'appearance' => 'Appearance Settings',
    'certificates' => 'Certificate Settings',
    'advanced' => 'Advanced Settings'
];

// Get current category
$current_category = isset($_GET['category']) && array_key_exists($_GET['category'], $config_categories) ? $_GET['category'] : 'general';

// Create system_config table if it doesn't exist
$sql = "CREATE TABLE IF NOT EXISTS `system_config` (
    `config_id` INT PRIMARY KEY AUTO_INCREMENT,
    `config_key` VARCHAR(100) NOT NULL UNIQUE,
    `config_value` TEXT,
    `config_category` VARCHAR(50) NOT NULL,
    `config_label` VARCHAR(100) NOT NULL,
    `config_type` VARCHAR(20) NOT NULL,
    `config_options` TEXT,
    `config_description` TEXT,
    `is_required` BOOLEAN DEFAULT FALSE,
    `is_public` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$db->query($sql);

// Insert default configuration settings if they don't exist
$default_configs = [
    // General Settings
    [
        'config_key' => 'system_name',
        'config_value' => 'Civil and Vital Event Registration System',
        'config_category' => 'general',
        'config_label' => 'System Name',
        'config_type' => 'text',
        'config_options' => '',
        'config_description' => 'The name of the system displayed in the header and title',
        'is_required' => true,
        'is_public' => true
    ],
    [
        'config_key' => 'system_version',
        'config_value' => '1.0.0',
        'config_category' => 'general',
        'config_label' => 'System Version',
        'config_type' => 'text',
        'config_options' => '',
        'config_description' => 'The current version of the system',
        'is_required' => true,
        'is_public' => true
    ],
    [
        'config_key' => 'system_environment',
        'config_value' => 'development',
        'config_category' => 'general',
        'config_label' => 'System Environment',
        'config_type' => 'select',
        'config_options' => 'development,testing,production',
        'config_description' => 'The current environment of the system',
        'is_required' => true,
        'is_public' => false
    ],
    [
        'config_key' => 'system_timezone',
        'config_value' => 'Africa/Addis_Ababa',
        'config_category' => 'general',
        'config_label' => 'System Timezone',
        'config_type' => 'select',
        'config_options' => 'Africa/Addis_Ababa,UTC,Europe/London,America/New_York',
        'config_description' => 'The timezone used by the system',
        'is_required' => true,
        'is_public' => false
    ],
    
    // Security Settings
    [
        'config_key' => 'security_password_min_length',
        'config_value' => '8',
        'config_category' => 'security',
        'config_label' => 'Minimum Password Length',
        'config_type' => 'number',
        'config_options' => '',
        'config_description' => 'The minimum length required for user passwords',
        'is_required' => true,
        'is_public' => false
    ],
    [
        'config_key' => 'security_password_complexity',
        'config_value' => 'medium',
        'config_category' => 'security',
        'config_label' => 'Password Complexity',
        'config_type' => 'select',
        'config_options' => 'low,medium,high',
        'config_description' => 'The complexity level required for user passwords',
        'is_required' => true,
        'is_public' => false
    ],
    [
        'config_key' => 'security_session_lifetime',
        'config_value' => '3600',
        'config_category' => 'security',
        'config_label' => 'Session Lifetime (seconds)',
        'config_type' => 'number',
        'config_options' => '',
        'config_description' => 'The lifetime of user sessions in seconds',
        'is_required' => true,
        'is_public' => false
    ],
    [
        'config_key' => 'security_max_login_attempts',
        'config_value' => '5',
        'config_category' => 'security',
        'config_label' => 'Maximum Login Attempts',
        'config_type' => 'number',
        'config_options' => '',
        'config_description' => 'The maximum number of failed login attempts before account lockout',
        'is_required' => true,
        'is_public' => false
    ],
    
    // Email Settings
    [
        'config_key' => 'email_from_address',
        'config_value' => 'noreply@example.com',
        'config_category' => 'email',
        'config_label' => 'From Email Address',
        'config_type' => 'email',
        'config_options' => '',
        'config_description' => 'The email address used as the sender for system emails',
        'is_required' => true,
        'is_public' => false
    ],
    [
        'config_key' => 'email_from_name',
        'config_value' => 'CVERS Admin',
        'config_category' => 'email',
        'config_label' => 'From Name',
        'config_type' => 'text',
        'config_options' => '',
        'config_description' => 'The name used as the sender for system emails',
        'is_required' => true,
        'is_public' => false
    ],
    
    // Appearance Settings
    [
        'config_key' => 'appearance_theme',
        'config_value' => 'default',
        'config_category' => 'appearance',
        'config_label' => 'System Theme',
        'config_type' => 'select',
        'config_options' => 'default,dark,light,blue',
        'config_description' => 'The visual theme used by the system',
        'is_required' => true,
        'is_public' => true
    ],
    [
        'config_key' => 'appearance_logo',
        'config_value' => 'logo.png',
        'config_category' => 'appearance',
        'config_label' => 'System Logo',
        'config_type' => 'file',
        'config_options' => '',
        'config_description' => 'The logo displayed in the system header',
        'is_required' => false,
        'is_public' => true
    ],
    
    // Certificate Settings
    [
        'config_key' => 'certificates_watermark',
        'config_value' => 'true',
        'config_category' => 'certificates',
        'config_label' => 'Use Watermark',
        'config_type' => 'boolean',
        'config_options' => '',
        'config_description' => 'Whether to use a watermark on printed certificates',
        'is_required' => true,
        'is_public' => false
    ],
    [
        'config_key' => 'certificates_signature',
        'config_value' => 'signature.png',
        'config_category' => 'certificates',
        'config_label' => 'Official Signature',
        'config_type' => 'file',
        'config_options' => '',
        'config_description' => 'The official signature image used on certificates',
        'is_required' => false,
        'is_public' => false
    ],
    
    // Advanced Settings
    [
        'config_key' => 'advanced_debug_mode',
        'config_value' => 'false',
        'config_category' => 'advanced',
        'config_label' => 'Debug Mode',
        'config_type' => 'boolean',
        'config_options' => '',
        'config_description' => 'Whether to enable debug mode for development',
        'is_required' => true,
        'is_public' => false
    ],
    [
        'config_key' => 'advanced_maintenance_mode',
        'config_value' => 'false',
        'config_category' => 'advanced',
        'config_label' => 'Maintenance Mode',
        'config_type' => 'boolean',
        'config_options' => '',
        'config_description' => 'Whether to put the system in maintenance mode',
        'is_required' => true,
        'is_public' => true
    ]
];

foreach ($default_configs as $config) {
    $sql = "SELECT COUNT(*) as count FROM system_config WHERE config_key = ?";
    $result = $db->getRecord($sql, [$config['config_key']]);
    
    if ($result && $result['count'] == 0) {
        $db->insert('system_config', $config);
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        // Get form data
        $configs = isset($_POST['config']) ? $_POST['config'] : [];
        
        // Update configuration settings
        foreach ($configs as $key => $value) {
            $db->update('system_config', ['config_value' => $value], 'config_key = ?', [$key]);
        }
        
        // Handle file uploads
        if (!empty($_FILES['config_file'])) {
            foreach ($_FILES['config_file']['name'] as $key => $filename) {
                if (!empty($filename)) {
                    $tmp_name = $_FILES['config_file']['tmp_name'][$key];
                    $error = $_FILES['config_file']['error'][$key];
                    
                    if ($error === UPLOAD_ERR_OK) {
                        $file_info = pathinfo($filename);
                        $new_filename = uniqid() . '.' . $file_info['extension'];
                        $upload_path = PATH_UPLOADS . '/config/' . $new_filename;
                        
                        if (!file_exists(PATH_UPLOADS . '/config')) {
                            mkdir(PATH_UPLOADS . '/config', 0755, true);
                        }
                        
                        if (move_uploaded_file($tmp_name, $upload_path)) {
                            $db->update('system_config', ['config_value' => $new_filename], 'config_key = ?', [$key]);
                        }
                    }
                }
            }
        }
        
        $page_success = 'Configuration settings updated successfully.';
    }
}

// Get configuration settings for the current category
$sql = "SELECT * FROM system_config WHERE config_category = ? ORDER BY config_label";
$configs = $db->getRecords($sql, [$current_category]);

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => true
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

<div class="row">
    <div class="col-md-3">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Categories</h5>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach ($config_categories as $category => $label): ?>
                        <a href="?category=<?php echo $category; ?>" class="list-group-item list-group-item-action <?php echo $category === $current_category ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($label); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-9">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0"><?php echo htmlspecialchars($config_categories[$current_category]); ?></h5>
            </div>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                    
                    <?php foreach ($configs as $config): ?>
                        <div class="form-group">
                            <label for="config_<?php echo $config['config_key']; ?>">
                                <?php echo htmlspecialchars($config['config_label']); ?>
                                <?php if ($config['is_required']): ?>
                                    <span class="text-danger">*</span>
                                <?php endif; ?>
                            </label>
                            
                            <?php if ($config['config_type'] === 'text' || $config['config_type'] === 'email' || $config['config_type'] === 'number'): ?>
                                <input type="<?php echo $config['config_type']; ?>" class="form-control" id="config_<?php echo $config['config_key']; ?>" name="config[<?php echo $config['config_key']; ?>]" value="<?php echo htmlspecialchars($config['config_value']); ?>" <?php echo $config['is_required'] ? 'required' : ''; ?>>
                            <?php elseif ($config['config_type'] === 'textarea'): ?>
                                <textarea class="form-control" id="config_<?php echo $config['config_key']; ?>" name="config[<?php echo $config['config_key']; ?>]" rows="3" <?php echo $config['is_required'] ? 'required' : ''; ?>><?php echo htmlspecialchars($config['config_value']); ?></textarea>
                            <?php elseif ($config['config_type'] === 'select'): ?>
                                <select class="form-control" id="config_<?php echo $config['config_key']; ?>" name="config[<?php echo $config['config_key']; ?>]" <?php echo $config['is_required'] ? 'required' : ''; ?>>
                                    <?php foreach (explode(',', $config['config_options']) as $option): ?>
                                        <option value="<?php echo htmlspecialchars($option); ?>" <?php echo $option === $config['config_value'] ? 'selected' : ''; ?>><?php echo htmlspecialchars(ucfirst($option)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php elseif ($config['config_type'] === 'boolean'): ?>
                                <select class="form-control" id="config_<?php echo $config['config_key']; ?>" name="config[<?php echo $config['config_key']; ?>]" <?php echo $config['is_required'] ? 'required' : ''; ?>>
                                    <option value="true" <?php echo $config['config_value'] === 'true' ? 'selected' : ''; ?>>Yes</option>
                                    <option value="false" <?php echo $config['config_value'] === 'false' ? 'selected' : ''; ?>>No</option>
                                </select>
                            <?php elseif ($config['config_type'] === 'file'): ?>
                                <div class="input-group">
                                    <div class="custom-file">
                                        <input type="file" class="custom-file-input" id="config_file_<?php echo $config['config_key']; ?>" name="config_file[<?php echo $config['config_key']; ?>]">
                                        <label class="custom-file-label" for="config_file_<?php echo $config['config_key']; ?>">Choose file</label>
                                    </div>
                                </div>
                                <?php if (!empty($config['config_value'])): ?>
                                    <small class="form-text text-muted">
                                        Current file: <?php echo htmlspecialchars($config['config_value']); ?>
                                    </small>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php if (!empty($config['config_description'])): ?>
                                <small class="form-text text-muted"><?php echo htmlspecialchars($config['config_description']); ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
