<?php
/**
 * Utility functions for the application
 *
 * This file contains common utility functions used throughout the application
 * to reduce code duplication and ensure consistent behavior.
 */

/**
 * Sanitize user input
 *
 * Note: This function is commented out because a similar function exists in enhanced_security.php
 * Use the sanitize_input() function from enhanced_security.php instead.
 *
 * @param mixed $data Input data to sanitize
 * @return mixed Sanitized data
 */
// function sanitize_input($data) {
//     if (is_array($data)) {
//         return array_map('sanitize_input', $data);
//     }
//     $data = trim($data);
//     $data = stripslashes($data);
//     $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
//     return $data;
// }

/**
 * Validate and sanitize user input based on type
 *
 * Note: This function is commented out because a similar function exists in enhanced_security.php
 * Use the validate_input() function from enhanced_security.php instead.
 *
 * @param mixed $data Input data to validate and sanitize
 * @param string $type Type of data (string, email, int, float, url)
 * @return mixed Validated and sanitized data or false if invalid
 */
// function validate_input($data, $type = 'string') {
//     $data = trim($data);
//     $data = stripslashes($data);
//
//     switch($type) {
//         case 'email':
//             return filter_var($data, FILTER_VALIDATE_EMAIL) ? $data : false;
//         case 'int':
//             return filter_var($data, FILTER_VALIDATE_INT) ? $data : false;
//         case 'float':
//             return filter_var($data, FILTER_VALIDATE_FLOAT) ? $data : false;
//         case 'url':
//             return filter_var($data, FILTER_VALIDATE_URL) ? $data : false;
//         default:
//             return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
//     }
// }

/**
 * Generate a secure random string
 *
 * @param int $length Length of the random string
 * @return string Random string
 */
function generate_random_string($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $random_string = '';
    $char_length = strlen($characters) - 1;

    for ($i = 0; $i < $length; $i++) {
        $random_string .= $characters[random_int(0, $char_length)];
    }

    return $random_string;
}

/**
 * Generate a secure random token
 *
 * @param int $length Length of the token
 * @return string Secure random token
 */
function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Check if request is AJAX
 *
 * @return bool True if request is AJAX
 */
function is_ajax_request() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

/**
 * Redirect to a URL with status code
 *
 * Note: This function is defined in init.php
 * Use the redirect() function from init.php instead.
 *
 * @param string $url URL to redirect to
 * @param int $status_code HTTP status code
 */
// IMPORTANT: This function is defined in init.php
// DO NOT uncomment or redefine it here!

/**
 * Redirect with message
 *
 * Note: This function is commented out because similar functionality exists in init.php
 * Use the redirect() function from init.php instead.
 *
 * @param string $url URL to redirect to
 * @param string $message Message to display
 * @param string $type Message type (success, error, info, warning)
 */
// function redirect_with_message($url, $message, $type = 'success') {
//     $_SESSION['flash_message'] = $message;
//     $_SESSION['flash_type'] = $type;
//     header("Location: $url");
//     exit();
// }

/**
 * Display flash message
 *
 * Note: This function is commented out because similar functionality exists in the enhanced_session.php
 * Use the $session->displayFlashMessage() method instead.
 *
 * @return string HTML for flash message or empty string if none
 */
// function display_flash_message() {
//     if (isset($_SESSION['flash_message'])) {
//         $message = $_SESSION['flash_message'];
//         $type = $_SESSION['flash_type'] ?? 'info';
//
//         unset($_SESSION['flash_message']);
//         unset($_SESSION['flash_type']);
//
//         return "<div class='alert alert-$type'>$message</div>";
//     }
//     return '';
// }

/**
 * Send JSON response
 *
 * @param mixed $data Data to send
 * @param int $status_code HTTP status code
 */
function json_response($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

/**
 * Format date according to application settings
 *
 * Note: This function is commented out because a similar function exists in init.php
 * Use the format_date() function from init.php instead.
 *
 * @param string|int $date Date string or timestamp
 * @param string $format Format to use (default or datetime)
 * @return string Formatted date
 */
// if (!function_exists('format_date')) {
// function format_date($date, $format = 'default') {
//     if (is_numeric($date)) {
//         $timestamp = $date;
//     } else {
//         $timestamp = strtotime($date);
//     }
//
//     if ($format === 'datetime') {
//         return date(DATETIME_FORMAT, $timestamp);
//     }
//
//     return date(DATE_FORMAT, $timestamp);
// }
// }

/**
 * Validate file extension
 *
 * @param string $filename Filename to validate
 * @param array $allowed_extensions Allowed file extensions
 * @return bool True if file extension is allowed
 */
function validate_file_extension($filename, $allowed_extensions = null) {
    if ($allowed_extensions === null) {
        $allowed_extensions = ALLOWED_FILE_TYPES;
    }

    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, $allowed_extensions);
}

/**
 * Generate a unique filename
 *
 * @param string $original_filename Original filename
 * @return string Unique filename
 */
function generate_unique_filename($original_filename) {
    $ext = pathinfo($original_filename, PATHINFO_EXTENSION);
    return uniqid() . '_' . time() . '.' . $ext;
}

/**
 * Get user-friendly error message
 *
 * Maps technical error codes to user-friendly messages
 * and logs the technical details for administrators
 *
 * @param string $error_code Error code
 * @param string $technical_message Technical error message for logging
 * @param bool $log_error Whether to log the error
 * @return string User-friendly error message
 */
function get_user_friendly_error($error_code, $technical_message = '', $log_error = true) {
    $error_messages = [
        // Database errors
        'DB_CONNECTION' => 'We\'re having trouble connecting to our database. Please try again in a few minutes.',
        'DB_QUERY' => 'We encountered an issue while retrieving your information. Please try again.',
        'DB_INSERT' => 'We couldn\'t save your information. Please check your entries and try again.',
        'DB_UPDATE' => 'We couldn\'t update your information. Please try again.',
        'DB_DELETE' => 'We couldn\'t delete the record. Please try again.',

        // Authentication errors
        'INVALID_CREDENTIALS' => 'The username or password you entered is incorrect. Please try again.',
        'ACCOUNT_LOCKED' => 'Your account has been temporarily locked due to multiple failed login attempts. Please try again later or contact support.',
        'SESSION_EXPIRED' => 'Your session has expired. Please log in again to continue.',
        'UNAUTHORIZED' => 'You don\'t have permission to perform this action.',

        // Input validation errors
        'INVALID_INPUT' => 'Some information you provided is not valid. Please check the highlighted fields.',
        'REQUIRED_FIELD' => 'Please fill in all required fields.',
        'INVALID_DATE' => 'Please enter a valid date in the format YYYY-MM-DD.',
        'INVALID_EMAIL' => 'Please enter a valid email address.',
        'INVALID_PHONE' => 'Please enter a valid phone number.',
        'INVALID_ID' => 'Please enter a valid ID number.',

        // Record errors
        'RECORD_NOT_FOUND' => 'The requested record could not be found.',
        'DUPLICATE_RECORD' => 'This record already exists in our system.',
        'RECORD_IN_USE' => 'This record cannot be deleted because it is being used by other records.',

        // File errors
        'FILE_UPLOAD' => 'There was a problem uploading your file. Please try again.',
        'INVALID_FILE_TYPE' => 'The file type you uploaded is not supported. Please use one of the following formats: ',
        'FILE_TOO_LARGE' => 'The file you uploaded is too large. Maximum file size is ',

        // System errors
        'SYSTEM_ERROR' => 'Something went wrong on our end. Our team has been notified.',
        'MAINTENANCE' => 'The system is currently undergoing maintenance. Please try again later.',
        'TIMEOUT' => 'The operation timed out. Please try again.'
    ];

    // Log technical error for administrators
    if ($log_error && !empty($technical_message)) {
        error_log("Error ($error_code): $technical_message");
    }

    return $error_messages[$error_code] ?? 'An unexpected error occurred. Please try again or contact support.';
}

/**
 * Display errors in a standardized format
 *
 * @param array|string $errors Error or array of errors
 * @param string $type Alert type (danger, warning, info, success)
 * @return string HTML for displaying errors
 */
function display_errors($errors, $type = 'danger') {
    if (empty($errors)) return '';

    // Convert single error to array
    if (!is_array($errors)) {
        $errors = [$errors];
    }

    $html = '<div class="alert alert-' . $type . '">';

    if (count($errors) == 1) {
        $html .= htmlspecialchars($errors[0]);
    } else {
        $html .= '<ul class="mb-0">';
        foreach ($errors as $error) {
            $html .= '<li>' . htmlspecialchars($error) . '</li>';
        }
        $html .= '</ul>';
    }

    $html .= '</div>';

    return $html;
}

/**
 * Send a notification to a user
 * 
 * @param int $user_id User ID
 * @param string $title Notification title
 * @param string $message Notification message
 * @param string $type Notification type (optional)
 * @param string $link Notification link (optional)
 * @return int|bool Notification ID on success, false on failure
 */
function send_notification($user_id, $title, $message, $type = null, $link = null) {
    global $notification_manager;
    
    if (!isset($notification_manager)) {
        error_log("Notification manager not initialized");
        return false;
    }
    
    return $notification_manager->create($user_id, $title, $message, $type, $link);
}

/**
 * Send a notification to multiple users
 * 
 * @param array $user_ids Array of user IDs
 * @param string $title Notification title
 * @param string $message Notification message
 * @param string $type Notification type (optional)
 * @param string $link Notification link (optional)
 * @return int Number of notifications created
 */
function send_notification_to_multiple($user_ids, $title, $message, $type = null, $link = null) {
    global $notification_manager;
    
    if (!isset($notification_manager)) {
        error_log("Notification manager not initialized");
        return 0;
    }
    
    return $notification_manager->createMultiple($user_ids, $title, $message, $type, $link);
}

/**
 * Send a notification to all users with a specific role
 * 
 * @param string $role User role
 * @param string $title Notification title
 * @param string $message Notification message
 * @param string $type Notification type (optional)
 * @param string $link Notification link (optional)
 * @return int Number of notifications created
 */
function send_notification_to_role($role, $title, $message, $type = null, $link = null) {
    global $notification_manager;
    
    if (!isset($notification_manager)) {
        error_log("Notification manager not initialized");
        return 0;
    }
    
    return $notification_manager->createForRole($role, $title, $message, $type, $link);
}

/**
 * Send a notification to all users
 * 
 * @param string $title Notification title
 * @param string $message Notification message
 * @param string $type Notification type (optional)
 * @param string $link Notification link (optional)
 * @return int Number of notifications created
 */
function send_notification_to_all($title, $message, $type = null, $link = null) {
    global $notification_manager;
    
    if (!isset($notification_manager)) {
        error_log("Notification manager not initialized");
        return 0;
    }
    
    return $notification_manager->createForAll($title, $message, $type, $link);
}

/**
 * Get unread notification count for a user
 * 
 * @param int $user_id User ID
 * @return int Number of unread notifications
 */
function get_unread_notification_count($user_id) {
    global $notification_manager;
    
    if (!isset($notification_manager)) {
        error_log("Notification manager not initialized");
        return 0;
    }
    
    return $notification_manager->getUnreadCount($user_id);
}
?>
