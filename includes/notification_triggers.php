<?php
/**
 * Notification Triggers
 * 
 * This file contains functions that trigger notifications for various system events.
 * It integrates the notification system with the rest of the application.
 */

/**
 * Trigger notification for registration submission
 * 
 * @param string $registration_type Type of registration (birth, death, marriage, divorce)
 * @param int $registration_id Registration ID
 * @param int $user_id User ID who submitted the registration
 * @param array $kebele_admins Array of kebele admin user IDs
 * @return void
 */
function trigger_registration_submission_notification($registration_type, $registration_id, $user_id, $kebele_admins) {
    // Notification for the user who submitted the registration
    $title = ucfirst($registration_type) . ' Registration Submitted';
    $message = 'Your ' . $registration_type . ' registration has been submitted successfully and is pending verification.';
    $link = 'view_' . $registration_type . '_record.php?id=' . $registration_id;
    send_notification($user_id, $title, $message, 'registration', $link);
    
    // Notification for kebele admins
    $title = 'New ' . ucfirst($registration_type) . ' Registration';
    $message = 'A new ' . $registration_type . ' registration has been submitted and requires verification.';
    $link = 'pending_verifications.php?type=' . $registration_type;
    
    foreach ($kebele_admins as $admin_id) {
        send_notification($admin_id, $title, $message, 'verification', $link);
    }
}

/**
 * Trigger notification for registration verification
 * 
 * @param string $registration_type Type of registration (birth, death, marriage, divorce)
 * @param int $registration_id Registration ID
 * @param int $user_id User ID who submitted the registration
 * @param array $town_admins Array of town admin user IDs
 * @return void
 */
function trigger_registration_verification_notification($registration_type, $registration_id, $user_id, $town_admins) {
    // Notification for the user who submitted the registration
    $title = ucfirst($registration_type) . ' Registration Verified';
    $message = 'Your ' . $registration_type . ' registration has been verified and is pending approval.';
    $link = 'view_' . $registration_type . '_record.php?id=' . $registration_id;
    send_notification($user_id, $title, $message, 'verification', $link);
    
    // Notification for town admins
    $title = 'Verified ' . ucfirst($registration_type) . ' Registration';
    $message = 'A ' . $registration_type . ' registration has been verified and requires approval.';
    $link = 'pending_approvals.php?type=' . $registration_type;
    
    foreach ($town_admins as $admin_id) {
        send_notification($admin_id, $title, $message, 'approval', $link);
    }
}

/**
 * Trigger notification for registration approval
 * 
 * @param string $registration_type Type of registration (birth, death, marriage, divorce)
 * @param int $registration_id Registration ID
 * @param int $user_id User ID who submitted the registration
 * @return void
 */
function trigger_registration_approval_notification($registration_type, $registration_id, $user_id) {
    // Notification for the user who submitted the registration
    $title = ucfirst($registration_type) . ' Registration Approved';
    $message = 'Your ' . $registration_type . ' registration has been approved. You can now request a certificate.';
    $link = 'certificate_request.php?type=' . $registration_type . '&registration_id=' . $registration_id;
    send_notification($user_id, $title, $message, 'approval', $link);
}

/**
 * Trigger notification for registration rejection
 * 
 * @param string $registration_type Type of registration (birth, death, marriage, divorce)
 * @param int $registration_id Registration ID
 * @param int $user_id User ID who submitted the registration
 * @param string $reason Reason for rejection
 * @return void
 */
function trigger_registration_rejection_notification($registration_type, $registration_id, $user_id, $reason) {
    // Notification for the user who submitted the registration
    $title = ucfirst($registration_type) . ' Registration Rejected';
    $message = 'Your ' . $registration_type . ' registration has been rejected. Reason: ' . $reason;
    $link = 'view_' . $registration_type . '_record.php?id=' . $registration_id;
    send_notification($user_id, $title, $message, 'rejection', $link);
}

/**
 * Trigger notification for certificate request
 * 
 * @param string $certificate_type Type of certificate (birth, death, marriage, divorce)
 * @param int $certificate_id Certificate ID
 * @param int $user_id User ID who requested the certificate
 * @param array $kebele_admins Array of kebele admin user IDs
 * @return void
 */
function trigger_certificate_request_notification($certificate_type, $certificate_id, $user_id, $kebele_admins) {
    // Notification for the user who requested the certificate
    $title = ucfirst($certificate_type) . ' Certificate Requested';
    $message = 'Your ' . $certificate_type . ' certificate request has been submitted and is being processed.';
    $link = 'my_certificates.php';
    send_notification($user_id, $title, $message, 'certificate', $link);
    
    // Notification for kebele admins
    $title = 'New ' . ucfirst($certificate_type) . ' Certificate Request';
    $message = 'A new ' . $certificate_type . ' certificate has been requested and requires processing.';
    $link = 'certificate_requests.php?type=' . $certificate_type;
    
    foreach ($kebele_admins as $admin_id) {
        send_notification($admin_id, $title, $message, 'certificate', $link);
    }
}

/**
 * Trigger notification for certificate generation
 * 
 * @param string $certificate_type Type of certificate (birth, death, marriage, divorce)
 * @param int $certificate_id Certificate ID
 * @param int $user_id User ID who requested the certificate
 * @return void
 */
function trigger_certificate_generation_notification($certificate_type, $certificate_id, $user_id) {
    // Notification for the user who requested the certificate
    $title = ucfirst($certificate_type) . ' Certificate Ready';
    $message = 'Your ' . $certificate_type . ' certificate is ready. You can download it or visit the office to collect it.';
    $link = 'certificate.php?id=' . $certificate_id . '&type=' . $certificate_type;
    send_notification($user_id, $title, $message, 'certificate', $link);
}

/**
 * Trigger notification for system announcement
 * 
 * @param string $title Announcement title
 * @param string $message Announcement message
 * @param string $link Optional link
 * @param array $user_ids Optional array of user IDs (if not provided, send to all users)
 * @return void
 */
function trigger_system_announcement($title, $message, $link = null, $user_ids = null) {
    if ($user_ids) {
        // Send to specific users
        send_notification_to_multiple($user_ids, $title, $message, 'system', $link);
    } else {
        // Send to all users
        send_notification_to_all($title, $message, 'system', $link);
    }
}

/**
 * Trigger notification for user account creation
 * 
 * @param int $user_id User ID
 * @param string $username Username
 * @param string $user_type User type
 * @return void
 */
function trigger_account_creation_notification($user_id, $username, $user_type) {
    $title = 'Welcome to the Civil and Vital Event Registration System';
    $message = 'Your account has been created successfully. You are registered as a ' . ucfirst($user_type) . '.';
    $link = 'profile.php';
    send_notification($user_id, $title, $message, 'system', $link);
}

/**
 * Trigger notification for password reset
 * 
 * @param int $user_id User ID
 * @return void
 */
function trigger_password_reset_notification($user_id) {
    $title = 'Password Reset Successful';
    $message = 'Your password has been reset successfully. If you did not request this change, please contact the administrator immediately.';
    $link = 'profile.php';
    send_notification($user_id, $title, $message, 'system', $link);
}

/**
 * Trigger notification for account status change
 * 
 * @param int $user_id User ID
 * @param bool $is_active Whether the account is active
 * @return void
 */
function trigger_account_status_notification($user_id, $is_active) {
    if ($is_active) {
        $title = 'Account Activated';
        $message = 'Your account has been activated. You can now log in and use the system.';
    } else {
        $title = 'Account Deactivated';
        $message = 'Your account has been deactivated. Please contact the administrator for more information.';
    }
    $link = 'profile.php';
    send_notification($user_id, $title, $message, 'system', $link);
}

/**
 * Trigger notification for role change
 * 
 * @param int $user_id User ID
 * @param string $new_role New role
 * @return void
 */
function trigger_role_change_notification($user_id, $new_role) {
    $title = 'Role Changed';
    $message = 'Your role has been changed to ' . ucfirst($new_role) . '. You now have different permissions in the system.';
    $link = 'profile.php';
    send_notification($user_id, $title, $message, 'system', $link);
}

/**
 * Trigger notification for upcoming certificate expiration
 * 
 * @param int $user_id User ID
 * @param string $certificate_type Certificate type
 * @param int $certificate_id Certificate ID
 * @param string $expiry_date Expiry date
 * @return void
 */
function trigger_certificate_expiration_notification($user_id, $certificate_type, $certificate_id, $expiry_date) {
    $title = ucfirst($certificate_type) . ' Certificate Expiring Soon';
    $message = 'Your ' . $certificate_type . ' certificate will expire on ' . $expiry_date . '. Please renew it before expiration.';
    $link = 'certificate.php?id=' . $certificate_id . '&type=' . $certificate_type;
    send_notification($user_id, $title, $message, 'reminder', $link);
}

/**
 * Trigger notification for system maintenance
 * 
 * @param string $start_time Start time
 * @param string $end_time End time
 * @param string $message Additional message
 * @return void
 */
function trigger_system_maintenance_notification($start_time, $end_time, $message = '') {
    $title = 'Scheduled System Maintenance';
    $full_message = 'The system will be undergoing maintenance from ' . $start_time . ' to ' . $end_time . '. ';
    if ($message) {
        $full_message .= $message;
    }
    send_notification_to_all($title, $full_message, 'system');
}

/**
 * Trigger notification for new feature announcement
 * 
 * @param string $feature_name Feature name
 * @param string $description Feature description
 * @param string $link Optional link to feature documentation
 * @return void
 */
function trigger_new_feature_notification($feature_name, $description, $link = null) {
    $title = 'New Feature: ' . $feature_name;
    send_notification_to_all($title, $description, 'system', $link);
}

/**
 * Trigger notification for contact form submission
 * 
 * @param int $contact_id Contact form submission ID
 * @param array $admin_ids Array of admin user IDs
 * @return void
 */
function trigger_contact_form_notification($contact_id, $admin_ids) {
    $title = 'New Contact Form Submission';
    $message = 'A new contact form has been submitted and requires your attention.';
    $link = 'admin_contact_messages.php?id=' . $contact_id;
    
    foreach ($admin_ids as $admin_id) {
        send_notification($admin_id, $title, $message, 'system', $link);
    }
}

/**
 * Trigger notification for contact form response
 * 
 * @param int $user_id User ID who submitted the contact form
 * @param int $contact_id Contact form submission ID
 * @return void
 */
function trigger_contact_form_response_notification($user_id, $contact_id) {
    $title = 'Response to Your Contact Form';
    $message = 'Your contact form submission has received a response.';
    // The old target contact_responses.php never existed; the response goes
    // to the user who submitted the form, so link to the public contact page
    // (admin_contact_messages.php is admin-only and would bounce them).
    $link = 'contact.php';
    send_notification($user_id, $title, $message, 'system', $link);
}
?>