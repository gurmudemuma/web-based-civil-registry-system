# Real-time Notification System

This document provides an overview of the real-time notification system implemented in the Civil and Vital Event Registration System.

## Overview

The notification system provides real-time notifications to users across the application. It allows administrators and the system to send important updates, alerts, and information to users based on their roles and activities.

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
- **Notification settings**: User-configurable notification preferences

## System Components

### Backend Components

1. **NotificationManager Class** (`includes/classes/NotificationManager.php`)
   - Manages notification creation, retrieval, and management
   - Handles database operations for notifications

2. **Notification Triggers** (`includes/notification_triggers.php`)
   - Contains functions to trigger notifications for various system events
   - Provides a standardized way to send notifications from different parts of the application

3. **Utility Functions** (`includes/utilities.php`)
   - Contains helper functions for sending notifications
   - Simplifies the notification creation process

### Frontend Components

1. **Notification JavaScript** (`js/notifications.js`)
   - Handles real-time notification polling
   - Manages desktop notifications and sound alerts
   - Updates notification badge and dropdown

2. **Notification Styles** (`css/notification-styles.css`)
   - Provides styling for notification elements
   - Ensures consistent appearance across the application

3. **AJAX Endpoints**
   - `ajax/get_notifications.php`: Retrieves new notifications
   - `ajax/mark_notification_read.php`: Marks notifications as read

## How to Use

### Sending Notifications

To send a notification to a user, use one of the following functions:

```php
// Send a notification to a single user
send_notification($user_id, $title, $message, $type, $link);

// Send a notification to multiple users
send_notification_to_multiple($user_ids, $title, $message, $type, $link);

// Send a notification to all users with a specific role
send_notification_to_role($role, $title, $message, $type, $link);

// Send a notification to all users
send_notification_to_all($title, $message, $type, $link);
```

### Using Notification Triggers

For common system events, use the predefined notification triggers:

```php
// Trigger notification for registration submission
trigger_registration_submission_notification($registration_type, $registration_id, $user_id, $kebele_admins);

// Trigger notification for certificate generation
trigger_certificate_generation_notification($certificate_type, $certificate_id, $user_id);

// Trigger notification for system announcement
trigger_system_announcement($title, $message, $link);
```

### Integration Points

The notification system is integrated with various parts of the application:

1. **Registration Process**: Notifications are sent when registrations are submitted, verified, approved, or rejected.
2. **Certificate Process**: Notifications are sent when certificates are requested, generated, or ready for pickup.
3. **User Management**: Notifications are sent when user accounts are created, activated, or deactivated.
4. **System Announcements**: Administrators can send system-wide announcements.

## Examples

See `notification_examples.php` for examples of how to use the notification system in various parts of the application.

## Configuration

Notification settings can be configured by users on the `notifications.php` page:

- **Delivery Methods**: Browser notifications, email notifications, sound alerts
- **Notification Types**: System, registration, certificate, verification, reminder
- **Frequency Settings**: Immediate, daily digest, weekly digest

## Best Practices

1. **Be Selective**: Only send notifications for important events to avoid overwhelming users.
2. **Be Clear**: Use clear and concise titles and messages.
3. **Provide Context**: Include relevant information and links in notifications.
4. **Clean Up**: Old notifications are automatically cleaned up after 30 days.
5. **Test**: Use the `test_notifications.php` page to test notifications before implementing them in production code.

## Troubleshooting

### Common Issues

1. **Notifications not appearing**: Check if the notification table exists and if the user has any notifications.
2. **Real-time updates not working**: Check if the JavaScript is loaded and if the AJAX endpoints are accessible.
3. **Sound alerts not working**: Check if the sound file exists and if the browser allows autoplay.
4. **Desktop notifications not working**: Check if the browser supports desktop notifications and if the user has granted permission.

### Debugging

1. Check the browser console for JavaScript errors.
2. Check the server logs for PHP errors.
3. Use the `test_notifications.php` page to test the notification system.
4. Verify that the notifications table exists and has the correct structure.

## Documentation

For more detailed documentation, see `documentation/notification_system.md`.