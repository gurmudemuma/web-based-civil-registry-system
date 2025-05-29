<?php
/**
 * System Initialization
 *
 * This file initializes the system by loading all required modules
 * and setting up the environment.
 */

// Start output buffering
ob_start();

// Set default timezone
date_default_timezone_set('UTC');

// Include configuration
require_once __DIR__ . '/config.php';

// Include error handler (must be included first)
require_once __DIR__ . '/enhanced_error_handler.php';

// Include database connection
require_once __DIR__ . '/../db/enhanced_connection.php';

// Include session management
require_once __DIR__ . '/enhanced_session.php';

// Include security module
require_once __DIR__ . '/enhanced_security.php';

// Include utilities (after other modules to avoid function redefinition)
require_once __DIR__ . '/utilities.php';

// Include logging functions
require_once __DIR__ . '/logging.php';

// Include certificate generator
require_once __DIR__ . '/certificate_generator.php';

// Include validation class
require_once __DIR__ . '/validation.php';

// Include notification manager class
require_once __DIR__ . '/classes/NotificationManager.php';

// Include notification triggers
require_once __DIR__ . '/notification_triggers.php';

// Include WebSocket authentication
require_once __DIR__ . '/websocket_auth.php';

// Include certificate enhancer class
require_once __DIR__ . '/classes/CertificateEnhancer.php';

// Define system constants
define('SYSTEM_VERSION', '1.0.0');
define('SYSTEM_NAME', 'CVRS');
define('SYSTEM_DESCRIPTION', 'Civil and Vital Event Registration System');

// Define path constants if not already defined
if (!defined('PATH_UPLOADS')) {
    define('PATH_UPLOADS', __DIR__ . '/../uploads');
}
if (!defined('PATH_LOGS')) {
    define('PATH_LOGS', __DIR__ . '/../logs');
}
if (!defined('PATH_TEMPLATES')) {
    define('PATH_TEMPLATES', __DIR__ . '/../templates');
}

// Set up environment based on configuration
if (ENVIRONMENT === 'development') {
    // Development environment settings
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    // Production environment settings
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

// Function to check system status
function check_system_status() {
    global $db;

    $status = [
        'database' => $db->isConnected(),
        'session' => session_status() === PHP_SESSION_ACTIVE,
        'logs_writable' => is_writable(PATH_LOGS),
        'uploads_writable' => is_writable(PATH_UPLOADS)
    ];

    return $status;
}

// Function to get system info
function get_system_info() {
    $info = [
        'version' => SYSTEM_VERSION,
        'name' => SYSTEM_NAME,
        'description' => SYSTEM_DESCRIPTION,
        'environment' => ENVIRONMENT,
        'php_version' => phpversion(),
        'server' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'database' => DB_HOST . ':' . DB_NAME,
        'session_name' => session_name(),
        'timezone' => date_default_timezone_get()
    ];

    return $info;
}

// Function to include template
if (!function_exists('include_template')) {
function include_template($template, $data = []) {
    global $session;

    // Extract data to make variables available in template
    extract($data);

    // Include template file
    $template_file = PATH_TEMPLATES . '/' . $template . '.php';

    if (file_exists($template_file)) {
        include $template_file;
    } else {
        echo "Template not found: $template";
    }
}
}

// Function to redirect
if (!function_exists('redirect')) {
function redirect($url, $message = null, $message_type = 'info') {
    global $session;

    if ($message) {
        $session->setFlashMessage($message, $message_type);
    }

    header("Location: $url");
    exit();
}
}

// Function to get current URL
if (!function_exists('get_current_url')) {
function get_current_url() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $uri = $_SERVER['REQUEST_URI'];

    return "$protocol://$host$uri";
}
}

// Function to get base URL
if (!function_exists('get_base_url')) {
function get_base_url() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script_name = $_SERVER['SCRIPT_NAME'];
    $base_dir = dirname($script_name);

    if ($base_dir === '/' || $base_dir === '\\') {
        $base_dir = '';
    }

    return "$protocol://$host$base_dir";
}
}

// Function to format date
function format_date($date, $format = DATE_FORMAT) {
    if (!$date) {
        return '';
    }

    if (is_string($date)) {
        $date = new DateTime($date);
    }

    return $date->format($format);
}

// Function to format currency
function format_currency($amount, $currency = 'ETB') {
    return number_format($amount, 2) . ' ' . $currency;
}

// Function to generate pagination
function generate_pagination($total_items, $items_per_page, $current_page, $url_pattern) {
    $total_pages = ceil($total_items / $items_per_page);

    if ($total_pages <= 1) {
        return '';
    }

    $html = '<ul class="pagination">';

    // Previous button
    if ($current_page > 1) {
        $prev_url = str_replace('{page}', $current_page - 1, $url_pattern);
        $html .= '<li class="page-item"><a class="page-link" href="' . $prev_url . '">&laquo; Previous</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">&laquo; Previous</span></li>';
    }

    // Page numbers
    $start_page = max(1, $current_page - 2);
    $end_page = min($total_pages, $current_page + 2);

    if ($start_page > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . str_replace('{page}', 1, $url_pattern) . '">1</a></li>';
        if ($start_page > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }

    for ($i = $start_page; $i <= $end_page; $i++) {
        if ($i == $current_page) {
            $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
            $page_url = str_replace('{page}', $i, $url_pattern);
            $html .= '<li class="page-item"><a class="page-link" href="' . $page_url . '">' . $i . '</a></li>';
        }
    }

    if ($end_page < $total_pages) {
        if ($end_page < $total_pages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . str_replace('{page}', $total_pages, $url_pattern) . '">' . $total_pages . '</a></li>';
    }

    // Next button
    if ($current_page < $total_pages) {
        $next_url = str_replace('{page}', $current_page + 1, $url_pattern);
        $html .= '<li class="page-item"><a class="page-link" href="' . $next_url . '">Next &raquo;</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">Next &raquo;</span></li>';
    }

    $html .= '</ul>';

    return $html;
}

// Clean up expired remember tokens (1% chance to run on each page load)
if (mt_rand(1, 100) === 1 && isset($session) && isset($db) && $db->isConnected()) {
    $session->cleanupRememberTokens();
}

// Initialize notification manager
$notification_manager = new NotificationManager($db);

// Clean up old notifications (1% chance to run on each page load)
if (mt_rand(1, 100) === 1 && isset($db) && $db->isConnected()) {
    $notification_manager->cleanupOld(30); // Keep notifications for 30 days
}

// Initialize certificate enhancer
$certificate_enhancer = new CertificateEnhancer($db);

// Log system initialization
log_security_event("System initialized", 'info', get_system_info());
?>
