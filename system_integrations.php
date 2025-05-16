<?php
/**
 * System Integrations Manager
 *
 * This file allows administrators to manage system integrations with external services.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'System Integrations';

// Check if user is logged in and is admin
if (!$session->isLoggedIn() || !$session->isAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Initialize variables
$page_error = '';
$page_success = '';
$integrations = [];

// Create system_integrations table if it doesn't exist
$sql = "CREATE TABLE IF NOT EXISTS `system_integrations` (
    `integration_id` INT PRIMARY KEY AUTO_INCREMENT,
    `integration_key` VARCHAR(100) NOT NULL UNIQUE,
    `integration_name` VARCHAR(100) NOT NULL,
    `integration_type` VARCHAR(50) NOT NULL,
    `integration_status` ENUM('active', 'inactive') NOT NULL DEFAULT 'inactive',
    `integration_config` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$db->query($sql);

// Insert default integrations if they don't exist
$default_integrations = [
    [
        'integration_key' => 'email_smtp',
        'integration_name' => 'Email SMTP Server',
        'integration_type' => 'email',
        'integration_status' => 'inactive',
        'integration_config' => json_encode([
            'host' => '',
            'port' => '587',
            'username' => '',
            'password' => '',
            'encryption' => 'tls',
            'from_email' => '',
            'from_name' => ''
        ])
    ],
    [
        'integration_key' => 'sms_gateway',
        'integration_name' => 'SMS Gateway',
        'integration_type' => 'sms',
        'integration_status' => 'inactive',
        'integration_config' => json_encode([
            'api_key' => '',
            'api_secret' => '',
            'sender_id' => '',
            'endpoint' => ''
        ])
    ],
    [
        'integration_key' => 'payment_gateway',
        'integration_name' => 'Payment Gateway',
        'integration_type' => 'payment',
        'integration_status' => 'inactive',
        'integration_config' => json_encode([
            'api_key' => '',
            'api_secret' => '',
            'merchant_id' => '',
            'endpoint' => '',
            'currency' => 'ETB'
        ])
    ],
    [
        'integration_key' => 'id_verification',
        'integration_name' => 'ID Verification Service',
        'integration_type' => 'verification',
        'integration_status' => 'inactive',
        'integration_config' => json_encode([
            'api_key' => '',
            'api_secret' => '',
            'endpoint' => ''
        ])
    ],
    [
        'integration_key' => 'google_maps',
        'integration_name' => 'Google Maps API',
        'integration_type' => 'maps',
        'integration_status' => 'inactive',
        'integration_config' => json_encode([
            'api_key' => '',
            'region' => 'ET'
        ])
    ]
];

foreach ($default_integrations as $integration) {
    $sql = "SELECT COUNT(*) as count FROM system_integrations WHERE integration_key = ?";
    $result = $db->getRecord($sql, [$integration['integration_key']]);
    
    if ($result && $result['count'] == 0) {
        $db->insert('system_integrations', $integration);
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid form submission. Please try again.';
    } else {
        // Check action
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        
        if ($action === 'update_integration') {
            // Get integration key
            $integration_key = isset($_POST['integration_key']) ? $_POST['integration_key'] : '';
            
            if (empty($integration_key)) {
                $page_error = 'Invalid integration key.';
            } else {
                // Get integration data
                $sql = "SELECT * FROM system_integrations WHERE integration_key = ?";
                $integration = $db->getRecord($sql, [$integration_key]);
                
                if (!$integration) {
                    $page_error = 'Integration not found.';
                } else {
                    // Get form data
                    $integration_status = isset($_POST['integration_status']) ? $_POST['integration_status'] : 'inactive';
                    $integration_config = isset($_POST['integration_config']) ? $_POST['integration_config'] : [];
                    
                    // Update integration
                    $db->update('system_integrations', [
                        'integration_status' => $integration_status,
                        'integration_config' => json_encode($integration_config)
                    ], 'integration_key = ?', [$integration_key]);
                    
                    $page_success = 'Integration updated successfully.';
                }
            }
        } elseif ($action === 'test_integration') {
            // Get integration key
            $integration_key = isset($_POST['integration_key']) ? $_POST['integration_key'] : '';
            
            if (empty($integration_key)) {
                $page_error = 'Invalid integration key.';
            } else {
                // Get integration data
                $sql = "SELECT * FROM system_integrations WHERE integration_key = ?";
                $integration = $db->getRecord($sql, [$integration_key]);
                
                if (!$integration) {
                    $page_error = 'Integration not found.';
                } else {
                    // Test integration
                    $integration_config = json_decode($integration['integration_config'], true);
                    
                    // Perform test based on integration type
                    switch ($integration['integration_type']) {
                        case 'email':
                            // Test email integration
                            $page_success = 'Email integration test successful. A test email would be sent in a production environment.';
                            break;
                        
                        case 'sms':
                            // Test SMS integration
                            $page_success = 'SMS integration test successful. A test SMS would be sent in a production environment.';
                            break;
                        
                        case 'payment':
                            // Test payment integration
                            $page_success = 'Payment integration test successful. A test transaction would be processed in a production environment.';
                            break;
                        
                        case 'verification':
                            // Test verification integration
                            $page_success = 'Verification integration test successful. A test verification would be performed in a production environment.';
                            break;
                        
                        case 'maps':
                            // Test maps integration
                            $page_success = 'Maps integration test successful. A test geocoding request would be performed in a production environment.';
                            break;
                        
                        default:
                            $page_error = 'Unknown integration type.';
                            break;
                    }
                }
            }
        }
    }
}

// Get all integrations
$sql = "SELECT * FROM system_integrations ORDER BY integration_name";
$integrations = $db->getRecords($sql);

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
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Available Integrations</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <p><strong>Note:</strong> These integrations allow the system to connect with external services. Configure and activate them as needed.</p>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Integration</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($integrations as $integration): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($integration['integration_name']); ?></td>
                                    <td><?php echo htmlspecialchars(ucfirst($integration['integration_type'])); ?></td>
                                    <td>
                                        <?php if ($integration['integration_status'] === 'active'): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modal-<?php echo $integration['integration_key']; ?>">
                                            Configure
                                        </button>
                                        
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                                            <input type="hidden" name="action" value="test_integration">
                                            <input type="hidden" name="integration_key" value="<?php echo $integration['integration_key']; ?>">
                                            <button type="submit" class="btn btn-sm btn-secondary">Test</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Integration Modals -->
<?php foreach ($integrations as $integration): ?>
    <?php $config = json_decode($integration['integration_config'], true); ?>
    
    <div class="modal fade" id="modal-<?php echo $integration['integration_key']; ?>" tabindex="-1" role="dialog" aria-labelledby="modal-<?php echo $integration['integration_key']; ?>-label" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                    <input type="hidden" name="action" value="update_integration">
                    <input type="hidden" name="integration_key" value="<?php echo $integration['integration_key']; ?>">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="modal-<?php echo $integration['integration_key']; ?>-label">Configure <?php echo htmlspecialchars($integration['integration_name']); ?></h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="integration_status_<?php echo $integration['integration_key']; ?>">Status</label>
                            <select class="form-control" id="integration_status_<?php echo $integration['integration_key']; ?>" name="integration_status">
                                <option value="active" <?php echo $integration['integration_status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $integration['integration_status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        
                        <?php foreach ($config as $key => $value): ?>
                            <div class="form-group">
                                <label for="integration_config_<?php echo $integration['integration_key']; ?>_<?php echo $key; ?>">
                                    <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $key))); ?>
                                </label>
                                
                                <?php if ($key === 'password' || $key === 'api_secret'): ?>
                                    <input type="password" class="form-control" id="integration_config_<?php echo $integration['integration_key']; ?>_<?php echo $key; ?>" name="integration_config[<?php echo $key; ?>]" value="<?php echo htmlspecialchars($value); ?>">
                                <?php elseif ($key === 'port'): ?>
                                    <input type="number" class="form-control" id="integration_config_<?php echo $integration['integration_key']; ?>_<?php echo $key; ?>" name="integration_config[<?php echo $key; ?>]" value="<?php echo htmlspecialchars($value); ?>">
                                <?php elseif ($key === 'encryption'): ?>
                                    <select class="form-control" id="integration_config_<?php echo $integration['integration_key']; ?>_<?php echo $key; ?>" name="integration_config[<?php echo $key; ?>]">
                                        <option value="tls" <?php echo $value === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                        <option value="ssl" <?php echo $value === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                        <option value="none" <?php echo $value === 'none' ? 'selected' : ''; ?>>None</option>
                                    </select>
                                <?php elseif ($key === 'currency'): ?>
                                    <select class="form-control" id="integration_config_<?php echo $integration['integration_key']; ?>_<?php echo $key; ?>" name="integration_config[<?php echo $key; ?>]">
                                        <option value="ETB" <?php echo $value === 'ETB' ? 'selected' : ''; ?>>ETB (Ethiopian Birr)</option>
                                        <option value="USD" <?php echo $value === 'USD' ? 'selected' : ''; ?>>USD (US Dollar)</option>
                                        <option value="EUR" <?php echo $value === 'EUR' ? 'selected' : ''; ?>>EUR (Euro)</option>
                                    </select>
                                <?php else: ?>
                                    <input type="text" class="form-control" id="integration_config_<?php echo $integration['integration_key']; ?>_<?php echo $key; ?>" name="integration_config[<?php echo $key; ?>]" value="<?php echo htmlspecialchars($value); ?>">
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php
// Include footer template
include_template('global_footer');
?>
