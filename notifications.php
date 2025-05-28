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

// Get notifications
$notifications = [];
$unread_count = 0;

try {
    // Get unread count
    $sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0";
    $result = $db->getRecord($sql, [$user_id]);
    $unread_count = $result ? $result['count'] : 0;
    
    // Get all notifications
    $sql = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC";
    $notifications = $db->getRecords($sql, [$user_id]);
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
                    <div class="list-group">
                        <?php foreach ($notifications as $notification): ?>
                            <div class="list-group-item list-group-item-action <?php echo $notification['is_read'] ? '' : 'list-group-item-primary'; ?>">
                                <div class="d-flex w-100 justify-content-between">
                                    <h5 class="mb-1">
                                        <?php if (!$notification['is_read']): ?>
                                            <span class="badge bg-danger">New</span>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($notification['title']); ?>
                                    </h5>
                                    <small><?php echo date('Y-m-d H:i', strtotime($notification['created_at'])); ?></small>
                                </div>
                                <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                <div class="d-flex justify-content-between">
                                    <small>
                                        <?php if ($notification['notification_type']): ?>
                                            <span class="badge bg-info"><?php echo htmlspecialchars($notification['notification_type']); ?></span>
                                        <?php endif; ?>
                                    </small>
                                    <div>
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
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Notification Settings</h5>
            </div>
            <div class="card-body">
                <form method="post" action="notification_settings.php">
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="email_notifications" name="email_notifications" checked>
                        <label class="form-check-label" for="email_notifications">
                            Receive email notifications
                        </label>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="system_notifications" name="system_notifications" checked>
                        <label class="form-check-label" for="system_notifications">
                            Receive system notifications
                        </label>
                    </div>
                    
                    <h5 class="mt-4">Notification Types</h5>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="registration_notifications" name="notification_types[]" value="registration" checked>
                        <label class="form-check-label" for="registration_notifications">
                            Registration updates
                        </label>
                    </div>
                    
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="certificate_notifications" name="notification_types[]" value="certificate" checked>
                        <label class="form-check-label" for="certificate_notifications">
                            Certificate updates
                        </label>
                    </div>
                    
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="system_notifications_type" name="notification_types[]" value="system" checked>
                        <label class="form-check-label" for="system_notifications_type">
                            System announcements
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary mt-3">
                        <i class="fa fa-save"></i> Save Settings
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
