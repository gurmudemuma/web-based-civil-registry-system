<?php
/**
 * Test Notifications
 * 
 * This script demonstrates the notification system by sending test notifications.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Test Notifications';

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
        $notification_type = $_POST['notification_type'] ?? '';
        $recipient_type = $_POST['recipient_type'] ?? '';
        $title = $_POST['title'] ?? '';
        $message = $_POST['message'] ?? '';
        $link = $_POST['link'] ?? '';
        
        // Validate required fields
        if (empty($notification_type) || empty($recipient_type) || empty($title) || empty($message)) {
            $page_error = 'Please fill in all required fields';
        } else {
            try {
                $count = 0;
                
                // Send notification based on recipient type
                switch ($recipient_type) {
                    case 'all':
                        $count = send_notification_to_all($title, $message, $notification_type, $link);
                        break;
                    case 'admin':
                        $count = send_notification_to_role(ROLE_ADMIN, $title, $message, $notification_type, $link);
                        break;
                    case 'town_admin':
                        $count = send_notification_to_role(ROLE_TOWN_ADMIN, $title, $message, $notification_type, $link);
                        break;
                    case 'kebele_admin':
                        $count = send_notification_to_role(ROLE_KEBELE_ADMIN, $title, $message, $notification_type, $link);
                        break;
                    case 'resident':
                        $count = send_notification_to_role(ROLE_RESIDENT, $title, $message, $notification_type, $link);
                        break;
                    case 'self':
                        $count = send_notification($session->getUserId(), $title, $message, $notification_type, $link);
                        $count = $count ? 1 : 0;
                        break;
                    default:
                        $page_error = 'Invalid recipient type';
                        break;
                }
                
                if (!isset($page_error)) {
                    $page_success = "Successfully sent $count notification(s)";
                }
            } catch (Exception $e) {
                $page_error = 'Error sending notification: ' . $e->getMessage();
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
    <h1 class="h2">Test Notifications</h1>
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
                <h5 class="card-title mb-0">Send Test Notification</h5>
            </div>
            <div class="card-body">
                <form method="post" action="test_notifications.php">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                    
                    <div class="form-group row">
                        <label for="notification_type" class="col-sm-3 col-form-label">Notification Type</label>
                        <div class="col-sm-9">
                            <select class="form-control" id="notification_type" name="notification_type" required>
                                <option value="system">System</option>
                                <option value="registration">Registration</option>
                                <option value="certificate">Certificate</option>
                                <option value="verification">Verification</option>
                                <option value="approval">Approval</option>
                                <option value="rejection">Rejection</option>
                                <option value="reminder">Reminder</option>
                                <option value="alert">Alert</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group row">
                        <label for="recipient_type" class="col-sm-3 col-form-label">Recipient</label>
                        <div class="col-sm-9">
                            <select class="form-control" id="recipient_type" name="recipient_type" required>
                                <option value="self">Yourself (Test)</option>
                                <option value="all">All Users</option>
                                <option value="admin">All Admins</option>
                                <option value="town_admin">All Town Admins</option>
                                <option value="kebele_admin">All Kebele Admins</option>
                                <option value="resident">All Residents</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group row">
                        <label for="title" class="col-sm-3 col-form-label">Title</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                    </div>
                    
                    <div class="form-group row">
                        <label for="message" class="col-sm-3 col-form-label">Message</label>
                        <div class="col-sm-9">
                            <textarea class="form-control" id="message" name="message" rows="3" required></textarea>
                        </div>
                    </div>
                    
                    <div class="form-group row">
                        <label for="link" class="col-sm-3 col-form-label">Link (Optional)</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" id="link" name="link" placeholder="e.g., certificate.php?id=123">
                        </div>
                    </div>
                    
                    <div class="form-group row">
                        <div class="col-sm-9 offset-sm-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-paper-plane"></i> Send Notification
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="card-title mb-0">Notification System Information</h5>
            </div>
            <div class="card-body">
                <p>This page allows you to test the notification system by sending notifications to different user groups.</p>
                
                <h5>Notification Types</h5>
                <ul>
                    <li><strong>System</strong>: System-wide announcements and updates</li>
                    <li><strong>Registration</strong>: Notifications related to registration processes</li>
                    <li><strong>Certificate</strong>: Notifications about certificate requests and issuance</li>
                    <li><strong>Verification</strong>: Notifications about verification processes</li>
                    <li><strong>Approval</strong>: Notifications about approvals</li>
                    <li><strong>Rejection</strong>: Notifications about rejections</li>
                    <li><strong>Reminder</strong>: Reminder notifications</li>
                    <li><strong>Alert</strong>: Important alerts</li>
                </ul>
                
                <h5>Recipient Types</h5>
                <ul>
                    <li><strong>Yourself</strong>: Send a test notification only to yourself</li>
                    <li><strong>All Users</strong>: Send to all active users in the system</li>
                    <li><strong>All Admins</strong>: Send to all system administrators</li>
                    <li><strong>All Town Admins</strong>: Send to all town administrators</li>
                    <li><strong>All Kebele Admins</strong>: Send to all kebele administrators</li>
                    <li><strong>All Residents</strong>: Send to all residents</li>
                </ul>
                
                <div class="alert alert-warning">
                    <i class="fa fa-exclamation-triangle"></i> Use this feature responsibly. Sending too many notifications can overwhelm users.
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>