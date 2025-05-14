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
 * Note: This function is commented out because a similar function exists in init.php
 * Use the redirect() function from init.php instead.
 *
 * @param string $url URL to redirect to
 * @param int $status_code HTTP status code
 */
// function redirect($url, $status_code = 302) {
//     header("Location: $url", true, $status_code);
//     exit();
// }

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
?>
