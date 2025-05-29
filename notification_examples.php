<?php
/**
 * Notification Examples
 * 
 * This script demonstrates how to use the notification system in various parts of the application.
 * It provides examples of how to trigger notifications for different events.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Notification Examples';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}

// Check if user is admin
if (!$session->isAdmin()) {
    redirect('index.php?msg=unauthorized');
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check CSRF token
    if (!isset($_POST['csrf_token']) || !$security->validateCsrfToken($_POST['csrf_token'])) {
        $page_error = 'Invalid CSRF token';
    } else {
        $example_type = $_POST['example_type'] ?? '';
        
        try {
            switch ($example_type) {
                case 'registration_submission':
                    // Example: Trigger notification for birth registration submission
                    $registration_type = 'birth';
                    $registration_id = 123; // Example ID
                    $user_id = $session->getUserId();
                    $kebele_admins = [2, 3]; // Example kebele admin IDs
                    
                    trigger_registration_submission_notification($registration_type, $registration_id, $user_id, $kebele_admins);
                    $page_success = 'Registration submission notification triggered successfully.';
                    break;
                    
                case 'registration_verification':
                    // Example: Trigger notification for birth registration verification
                    $registration_type = 'birth';
                    $registration_id = 123; // Example ID
                    $user_id = $session->getUserId();
                    $town_admins = [4, 5]; // Example town admin IDs
                    
                    trigger_registration_verification_notification($registration_type, $registration_id, $user_id, $town_admins);
                    $page_success = 'Registration verification notification triggered successfully.';
                    break;
                    
                case 'registration_approval':
                    // Example: Trigger notification for birth registration approval
                    $registration_type = 'birth';
                    $registration_id = 123; // Example ID
                    $user_id = $session->getUserId();
                    
                    trigger_registration_approval_notification($registration_type, $registration_id, $user_id);
                    $page_success = 'Registration approval notification triggered successfully.';
                    break;
                    
                case 'registration_rejection':
                    // Example: Trigger notification for birth registration rejection
                    $registration_type = 'birth';
                    $registration_id = 123; // Example ID
                    $user_id = $session->getUserId();
                    $reason = 'Incomplete information provided.';
                    
                    trigger_registration_rejection_notification($registration_type, $registration_id, $user_id, $reason);
                    $page_success = 'Registration rejection notification triggered successfully.';
                    break;
                    
                case 'certificate_request':
                    // Example: Trigger notification for birth certificate request
                    $certificate_type = 'birth';
                    $certificate_id = 456; // Example ID
                    $user_id = $session->getUserId();
                    $kebele_admins = [2, 3]; // Example kebele admin IDs
                    
                    trigger_certificate_request_notification($certificate_type, $certificate_id, $user_id, $kebele_admins);
                    $page_success = 'Certificate request notification triggered successfully.';
                    break;
                    
                case 'certificate_generation':
                    // Example: Trigger notification for birth certificate generation
                    $certificate_type = 'birth';
                    $certificate_id = 456; // Example ID
                    $user_id = $session->getUserId();
                    
                    trigger_certificate_generation_notification($certificate_type, $certificate_id, $user_id);
                    $page_success = 'Certificate generation notification triggered successfully.';
                    break;
                    
                case 'system_announcement':
                    // Example: Trigger notification for system announcement
                    $title = 'System Update';
                    $message = 'The system will be updated to version 2.0 next week with new features and improvements.';
                    $link = 'system_documentation.php';
                    
                    trigger_system_announcement($title, $message, $link);
                    $page_success = 'System announcement notification triggered successfully.';
                    break;
                    
                case 'account_creation':
                    // Example: Trigger notification for user account creation
                    $user_id = $session->getUserId();
                    $username = $session->getUserName();
                    $user_type = $session->getUserType();
                    
                    trigger_account_creation_notification($user_id, $username, $user_type);
                    $page_success = 'Account creation notification triggered successfully.';
                    break;
                    
                case 'password_reset':
                    // Example: Trigger notification for password reset
                    $user_id = $session->getUserId();
                    
                    trigger_password_reset_notification($user_id);
                    $page_success = 'Password reset notification triggered successfully.';
                    break;
                    
                case 'account_status':
                    // Example: Trigger notification for account status change
                    $user_id = $session->getUserId();
                    $is_active = true;
                    
                    trigger_account_status_notification($user_id, $is_active);
                    $page_success = 'Account status notification triggered successfully.';
                    break;
                    
                case 'role_change':
                    // Example: Trigger notification for role change
                    $user_id = $session->getUserId();
                    $new_role = 'admin';
                    
                    trigger_role_change_notification($user_id, $new_role);
                    $page_success = 'Role change notification triggered successfully.';
                    break;
                    
                case 'certificate_expiration':
                    // Example: Trigger notification for certificate expiration
                    $user_id = $session->getUserId();
                    $certificate_type = 'birth';
                    $certificate_id = 456; // Example ID
                    $expiry_date = date('Y-m-d', strtotime('+30 days'));
                    
                    trigger_certificate_expiration_notification($user_id, $certificate_type, $certificate_id, $expiry_date);
                    $page_success = 'Certificate expiration notification triggered successfully.';
                    break;
                    
                case 'system_maintenance':
                    // Example: Trigger notification for system maintenance
                    $start_time = date('Y-m-d H:i', strtotime('+1 day'));
                    $end_time = date('Y-m-d H:i', strtotime('+1 day +2 hours'));
                    $message = 'During this time, the system will be unavailable. We apologize for any inconvenience.';
                    
                    trigger_system_maintenance_notification($start_time, $end_time, $message);
                    $page_success = 'System maintenance notification triggered successfully.';
                    break;
                    
                case 'new_feature':
                    // Example: Trigger notification for new feature announcement
                    $feature_name = 'Real-time Notifications';
                    $description = 'We have added real-time notifications to keep you updated on important events in the system.';
                    $link = 'documentation/notification_system.md';
                    
                    trigger_new_feature_notification($feature_name, $description, $link);
                    $page_success = 'New feature notification triggered successfully.';
                    break;
                    
                case 'contact_form':
                    // Example: Trigger notification for contact form submission
                    $contact_id = 789; // Example ID
                    $admin_ids = [1, 2, 3]; // Example admin IDs
                    
                    trigger_contact_form_notification($contact_id, $admin_ids);
                    $page_success = 'Contact form notification triggered successfully.';
                    break;
                    
                case 'contact_response':
                    // Example: Trigger notification for contact form response
                    $user_id = $session->getUserId();
                    $contact_id = 789; // Example ID
                    
                    trigger_contact_form_response_notification($user_id, $contact_id);
                    $page_success = 'Contact form response notification triggered successfully.';
                    break;
                    
                default:
                    $page_error = 'Invalid example type';
                    break;
            }
        } catch (Exception $e) {
            $page_error = 'Error triggering notification: ' . $e->getMessage();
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
    <h1 class="h2">Notification Examples</h1>
</div>

<?php if (isset($page_error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
<?php endif; ?>

<?php if (isset($page_success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Notification Examples</h5>
            </div>
            <div class="card-body">
                <p>This page demonstrates how to use the notification system in various parts of the application. Select an example to trigger a notification.</p>
                
                <form method="post" action="notification_examples.php">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                    
                    <div class="form-group">
                        <label for="example_type">Example Type</label>
                        <select class="form-control" id="example_type" name="example_type" required>
                            <option value="">-- Select Example --</option>
                            <optgroup label="Registration Notifications">
                                <option value="registration_submission">Registration Submission</option>
                                <option value="registration_verification">Registration Verification</option>
                                <option value="registration_approval">Registration Approval</option>
                                <option value="registration_rejection">Registration Rejection</option>
                            </optgroup>
                            <optgroup label="Certificate Notifications">
                                <option value="certificate_request">Certificate Request</option>
                                <option value="certificate_generation">Certificate Generation</option>
                                <option value="certificate_expiration">Certificate Expiration</option>
                            </optgroup>
                            <optgroup label="User Account Notifications">
                                <option value="account_creation">Account Creation</option>
                                <option value="password_reset">Password Reset</option>
                                <option value="account_status">Account Status Change</option>
                                <option value="role_change">Role Change</option>
                            </optgroup>
                            <optgroup label="System Notifications">
                                <option value="system_announcement">System Announcement</option>
                                <option value="system_maintenance">System Maintenance</option>
                                <option value="new_feature">New Feature Announcement</option>
                            </optgroup>
                            <optgroup label="Contact Form Notifications">
                                <option value="contact_form">Contact Form Submission</option>
                                <option value="contact_response">Contact Form Response</option>
                            </optgroup>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-paper-plane"></i> Trigger Notification
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="card-title mb-0">How to Integrate Notifications</h5>
            </div>
            <div class="card-body">
                <p>To integrate notifications into your application, follow these steps:</p>
                
                <h5>1. Include the Notification Triggers</h5>
                <pre><code>require_once 'includes/notification_triggers.php';</code></pre>
                
                <h5>2. Trigger Notifications at Appropriate Points</h5>
                <p>For example, to trigger a notification when a registration is submitted:</p>
                <pre><code>// Get kebele admins who should be notified
$kebele_id = $registration['kebele_id'];
$sql = "SELECT account_id FROM account WHERE user_type = 'kebele_admin' AND kebele_id = ?";
$kebele_admins = $db->getColumn($sql, [$kebele_id]);

// Trigger notification
trigger_registration_submission_notification(
    $registration_type,
    $registration_id,
    $user_id,
    $kebele_admins
);</code></pre>
                
                <h5>3. Create Custom Notification Triggers</h5>
                <p>You can create custom notification triggers for specific events in your application:</p>
                <pre><code>/**
 * Trigger notification for custom event
 * 
 * @param int $user_id User ID
 * @param string $event_type Event type
 * @param string $event_details Event details
 * @return void
 */
function trigger_custom_event_notification($user_id, $event_type, $event_details) {
    $title = 'Custom Event: ' . $event_type;
    $message = 'Event details: ' . $event_details;
    $link = 'custom_events.php';
    send_notification($user_id, $title, $message, 'custom', $link);
}</code></pre>
                
                <div class="alert alert-warning">
                    <i class="fa fa-exclamation-triangle"></i> These examples use placeholder IDs and data. In a real application, you would use actual database IDs and data.
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>