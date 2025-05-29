<?php
/**
 * Notifications Page
 * 
 * This page displays user notifications.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Notifications';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}

// Get user ID
$user_id = $session->getUserId();

// Process mark as read
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    try {
        $notification_id = intval($_GET['mark_read']);
        $sql = "UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?";
        $db->query($sql, [$notification_id, $user_id]);
        redirect('notifications.php?msg=marked_read');
    } catch (Exception $e) {
        $page_error = 'Error marking notification as read: ' . $e->getMessage();
    }
}

// Process mark all as read
if (isset($_GET['mark_all_read'])) {
    try {
        $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";
        $db->query($sql, [$user_id]);
        redirect('notifications.php?msg=all_marked_read');
    } catch (Exception $e) {
        $page_error = 'Error marking all notifications as read: ' . $e->getMessage();
    }
}

// Process delete notification
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $notification_id = intval($_GET['delete']);
        $sql = "DELETE FROM notifications WHERE notification_id = ? AND user_id = ?";
        $db->query($sql, [$notification_id, $user_id]);
        redirect('notifications.php?msg=deleted');
    } catch (Exception $e) {
        $page_error = 'Error deleting notification: ' . $e->getMessage();
    }
}

// Process delete all notifications
if (isset($_GET['delete_all'])) {
    try {
        $sql = "DELETE FROM notifications WHERE user_id = ?";
        $db->query($sql, [$user_id]);
        redirect('notifications.php?msg=all_deleted');
    } catch (Exception $e) {
        $page_error = 'Error deleting all notifications: ' . $e->getMessage();
    }
}

// Get notifications using the notification manager
$notifications = [];
$unread_count = 0;
$user_settings = [];

try {
    // Get unread count
    $unread_count = $notification_manager->getUnreadCount($user_id);
    
    // Get all notifications
    $notifications = $notification_manager->getForUser($user_id, 50);
    
    // Get user notification settings
    $sql = "SELECT * FROM user_settings WHERE user_id = ?";
    $user_settings = $db->getRecord($sql, [$user_id]);
    
    // Default settings if none exist
    if (!$user_settings) {
        $user_settings = [
            'browser_notifications' => 1,
            'email_notifications' => 1,
            'sound_notifications' => 1,
            'notification_types' => json_encode(['system', 'registration', 'certificate', 'verification', 'reminder']),
            'notification_frequency' => 'immediate'
        ];
    } else if (isset($user_settings['notification_types']) && is_string($user_settings['notification_types'])) {
        $user_settings['notification_types'] = json_decode($user_settings['notification_types'], true);
    }
} catch (Exception $e) {
    $page_error = 'Error loading notifications: ' . $e->getMessage();
}

// Set success message
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'marked_read':
            $page_success = 'Notification marked as read.';
            break;
        case 'all_marked_read':
            $page_success = 'All notifications marked as read.';
            break;
        case 'deleted':
            $page_success = 'Notification deleted.';
            break;
        case 'all_deleted':
            $page_success = 'All notifications deleted.';
            break;
    }
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Notifications</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <?php if (!empty($notifications)): ?>
            <div class="btn-group mr-2">
                <a href="notifications.php?mark_all_read=1" class="btn btn-sm btn-outline-secondary" onclick="return confirm('Mark all notifications as read?');">
                    <i class="fa fa-check"></i> Mark All as Read
                </a>
                <a href="notifications.php?delete_all=1" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete all notifications? This cannot be undone.');">
                    <i class="fa fa-trash"></i> Delete All
                </a>
            </div>
        <?php endif; ?>
    </div>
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
                <h5 class="card-title mb-0">
                    Your Notifications
                    <?php if ($unread_count > 0): ?>
                        <span class="badge bg-danger"><?php echo $unread_count; ?> unread</span>
                    <?php endif; ?>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($notifications)): ?>
                    <div class="alert alert-info">
                        <p>You don't have any notifications.</p>
                    </div>
                <?php else: ?>
                    <?php if (empty($notifications)): ?>
                        <div class="notification-empty">
                            <i class="fa fa-bell-slash"></i>
                            <p>You don't have any notifications.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $notification): ?>
                            <div class="notification-list-item <?php echo $notification['is_read'] ? '' : 'unread'; ?>">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h5 class="notification-title mb-0">
                                        <?php if (!$notification['is_read']): ?>
                                            <span class="badge badge-danger">New</span>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($notification['title']); ?>
                                    </h5>
                                    <span class="notification-time"><?php echo date('M j, Y g:i A', strtotime($notification['created_at'])); ?></span>
                                </div>
                                <p class="notification-message"><?php echo htmlspecialchars($notification['message']); ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <?php if ($notification['notification_type']): ?>
                                            <span class="notification-type <?php echo htmlspecialchars($notification['notification_type']); ?>">
                                                <?php echo htmlspecialchars(ucfirst($notification['notification_type'])); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="notification-actions">
                                        <?php if (!$notification['is_read']): ?>
                                            <a href="notifications.php?mark_read=<?php echo $notification['notification_id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fa fa-check"></i> Mark as Read
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($notification['link']): ?>
                                            <a href="<?php echo htmlspecialchars($notification['link']); ?>" class="btn btn-sm btn-info">
                                                <i class="fa fa-external-link"></i> View
                                            </a>
                                        <?php endif; ?>
                                        <a href="notifications.php?delete=<?php echo $notification['notification_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this notification?');">
                                            <i class="fa fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card notification-settings">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Notification Settings</h5>
            </div>
            <div class="card-body">
                <form method="post" action="notification_settings.php">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card mb-3">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0">Delivery Methods</h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="browser_notifications" name="browser_notifications" <?php echo (isset($user_settings['browser_notifications']) && $user_settings['browser_notifications']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="browser_notifications">
                                            <i class="fa fa-bell text-primary"></i> Browser notifications
                                        </label>
                                        <small class="form-text text-muted">Receive notifications in your browser</small>
                                    </div>
                                    
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="email_notifications" name="email_notifications" <?php echo (isset($user_settings['email_notifications']) && $user_settings['email_notifications']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="email_notifications">
                                            <i class="fa fa-envelope text-primary"></i> Email notifications
                                        </label>
                                        <small class="form-text text-muted">Receive important notifications via email</small>
                                    </div>
                                    
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="sound_notifications" name="sound_notifications" <?php echo (isset($user_settings['sound_notifications']) && $user_settings['sound_notifications']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="sound_notifications">
                                            <i class="fa fa-volume-up text-primary"></i> Sound alerts
                                        </label>
                                        <small class="form-text text-muted">Play a sound when you receive a notification</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card mb-3">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0">Notification Types</h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="system_notifications_type" name="notification_types[]" value="system" <?php echo (isset($user_settings['notification_types']) && is_array($user_settings['notification_types']) && in_array('system', $user_settings['notification_types'])) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="system_notifications_type">
                                            <span class="notification-type system">System</span> System announcements
                                        </label>
                                    </div>
                                    
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="registration_notifications" name="notification_types[]" value="registration" <?php echo (isset($user_settings['notification_types']) && is_array($user_settings['notification_types']) && in_array('registration', $user_settings['notification_types'])) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="registration_notifications">
                                            <span class="notification-type registration">Registration</span> Registration updates
                                        </label>
                                    </div>
                                    
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="certificate_notifications" name="notification_types[]" value="certificate" <?php echo (isset($user_settings['notification_types']) && is_array($user_settings['notification_types']) && in_array('certificate', $user_settings['notification_types'])) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="certificate_notifications">
                                            <span class="notification-type certificate">Certificate</span> Certificate updates
                                        </label>
                                    </div>
                                    
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="verification_notifications" name="notification_types[]" value="verification" <?php echo (isset($user_settings['notification_types']) && is_array($user_settings['notification_types']) && in_array('verification', $user_settings['notification_types'])) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="verification_notifications">
                                            <span class="notification-type verification">Verification</span> Verification updates
                                        </label>
                                    </div>
                                    
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="reminder_notifications" name="notification_types[]" value="reminder" <?php echo (isset($user_settings['notification_types']) && is_array($user_settings['notification_types']) && in_array('reminder', $user_settings['notification_types'])) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="reminder_notifications">
                                            <span class="notification-type reminder">Reminder</span> Reminders
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0">Frequency Settings</h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label for="notification_frequency">Email Digest Frequency</label>
                                        <select class="form-control" id="notification_frequency" name="notification_frequency">
                                            <option value="immediate" <?php echo (isset($user_settings['notification_frequency']) && $user_settings['notification_frequency'] == 'immediate') ? 'selected' : ''; ?>>Immediate (as they happen)</option>
                                            <option value="daily" <?php echo (isset($user_settings['notification_frequency']) && $user_settings['notification_frequency'] == 'daily') ? 'selected' : ''; ?>>Daily Digest</option>
                                            <option value="weekly" <?php echo (isset($user_settings['notification_frequency']) && $user_settings['notification_frequency'] == 'weekly') ? 'selected' : ''; ?>>Weekly Digest</option>
                                        </select>
                                        <small class="form-text text-muted">How often you want to receive email notifications</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Save Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
