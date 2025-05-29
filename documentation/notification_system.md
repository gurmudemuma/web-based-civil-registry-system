# Notification System Documentation

## Overview

The notification system provides real-time notifications to users across the Civil and Vital Event Registration System. It allows administrators and the system to send important updates, alerts, and information to users based on their roles and activities.

## Features

- **Real-time notifications**: Users receive notifications in real-time without page refresh
- **Notification types**: Different types of notifications (system, registration, certificate, etc.)
- **Role-based notifications**: Send notifications to specific user roles
- **Notification management**: Mark as read, delete, and view all notifications
- **Desktop notifications**: Browser notifications for important updates (if permitted)
- **Sound alerts**: Audio alerts for new notifications (can be disabled)
- **Notification badge**: Shows the number of unread notifications
- **Notification dropdown**: Quick access to recent notifications
- **Notification page**: Comprehensive view of all notifications

## Components

### 1. Backend Components

#### NotificationManager Class

Located in `includes/classes/NotificationManager.php`, this class provides methods for:

- Creating notifications for individual users
- Creating notifications for multiple users
- Creating notifications for specific user roles
- Creating notifications for all users
- Retrieving notifications for a user
- Marking notifications as read
- Deleting notifications
- Cleaning up old notifications

#### Utility Functions

Located in `includes/utilities.php`, these functions provide a simplified interface for sending notifications:

- `send_notification()`: Send a notification to a single user
- `send_notification_to_multiple()`: Send a notification to multiple users
- `send_notification_to_role()`: Send a notification to all users with a specific role
- `send_notification_to_all()`: Send a notification to all users
- `get_unread_notification_count()`: Get the number of unread notifications for a user

### 2. Frontend Components

#### Notification JavaScript

Located in `js/notifications.js`, this script provides:

- Real-time notification polling
- Desktop notifications
- Sound alerts
- Notification badge updates
- Notification dropdown functionality
- Mark as read functionality

#### AJAX Endpoints

- `ajax/get_notifications.php`: Retrieves new notifications
- `ajax/mark_notification_read.php`: Marks notifications as read

#### Notification Page

Located in `notifications.php`, this page provides:

- Comprehensive view of all notifications
- Mark as read functionality
- Delete functionality
- Notification settings

## Database Structure

The notification system uses a `notifications` table with the following structure:

```sql
CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    notification_type VARCHAR(50) DEFAULT NULL,
    link VARCHAR(255) DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (user_id),
    INDEX (is_read),
    INDEX (created_at)
);
```

## Usage Examples

### Sending a Notification to a User

```php
// Send a notification to a user
$user_id = 123;
$title = 'Birth Certificate Ready';
$message = 'Your birth certificate is ready for pickup.';
$type = 'certificate';
$link = 'certificate.php?id=456';

send_notification($user_id, $title, $message, $type, $link);
```

### Sending a Notification to All Admins

```php
// Send a notification to all admins
$title = 'System Maintenance';
$message = 'The system will be down for maintenance on Sunday from 2-4 AM.';
$type = 'system';

send_notification_to_role(ROLE_ADMIN, $title, $message, $type);
```

### Sending a Notification to All Users

```php
// Send a notification to all users
$title = 'New Feature Available';
$message = 'You can now download certificates directly from your dashboard.';
$type = 'system';
$link = 'user_guide.php#certificates';

send_notification_to_all($title, $message, $type, $link);
```

## Integration Points

The notification system is integrated with various parts of the application:

1. **Registration Process**: Notifications are sent when registrations are submitted, verified, approved, or rejected.
2. **Certificate Process**: Notifications are sent when certificates are requested, generated, or ready for pickup.
3. **User Management**: Notifications are sent when user accounts are created, activated, or deactivated.
4. **System Announcements**: Administrators can send system-wide announcements.

## Best Practices

1. **Be Selective**: Only send notifications for important events to avoid overwhelming users.
2. **Be Clear**: Use clear and concise titles and messages.
3. **Provide Context**: Include relevant information and links in notifications.
4. **Clean Up**: Old notifications are automatically cleaned up after 30 days.
5. **Test**: Use the test_notifications.php page to test notifications before implementing them in production code.

## Troubleshooting

### Common Issues

1. **Notifications not appearing**: Check if the notification table exists and if the user has any notifications.
2. **Real-time updates not working**: Check if the JavaScript is loaded and if the AJAX endpoints are accessible.
3. **Sound alerts not working**: Check if the sound file exists and if the browser allows autoplay.
4. **Desktop notifications not working**: Check if the browser supports desktop notifications and if the user has granted permission.

### Debugging

1. Check the browser console for JavaScript errors.
2. Check the server logs for PHP errors.
3. Use the test_notifications.php page to test the notification system.
4. Verify that the notifications table exists and has the correct structure.

## Future Enhancements

1. **Push Notifications**: Implement web push notifications for better real-time delivery.
2. **Email Integration**: Send important notifications via email as well.
3. **Notification Templates**: Create templates for common notification types.
4. **Notification Preferences**: Allow users to customize which notifications they receive.
5. **Notification Analytics**: Track notification open rates and engagement.