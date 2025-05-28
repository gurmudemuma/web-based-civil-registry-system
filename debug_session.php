<?php
/**
 * Session Debug Script
 * 
 * This script helps diagnose session-related issues by displaying detailed information
 * about the current session state, cookies, and user authentication.
 */

// Include initialization file
require_once 'includes/init.php';

// Set content type to plain text for easier reading
header('Content-Type: text/plain');

echo "=== SESSION DEBUG INFORMATION ===\n\n";

// Session status
echo "Session Status: ";
switch (session_status()) {
    case PHP_SESSION_DISABLED:
        echo "Sessions are disabled\n";
        break;
    case PHP_SESSION_NONE:
        echo "Sessions are enabled, but no session exists\n";
        break;
    case PHP_SESSION_ACTIVE:
        echo "Sessions are enabled, and a session exists\n";
        break;
}

// Session ID
echo "Session ID: " . session_id() . "\n";

// Session name
echo "Session Name: " . session_name() . "\n";

// Session save path
echo "Session Save Path: " . session_save_path() . "\n";

// Session cookie parameters
$params = session_get_cookie_params();
echo "\nSession Cookie Parameters:\n";
echo "  Lifetime: " . $params['lifetime'] . " seconds\n";
echo "  Path: " . $params['path'] . "\n";
echo "  Domain: " . $params['domain'] . "\n";
echo "  Secure: " . ($params['secure'] ? 'Yes' : 'No') . "\n";
echo "  HttpOnly: " . ($params['httponly'] ? 'Yes' : 'No') . "\n";

// Session data
echo "\nSession Data:\n";
if (empty($_SESSION)) {
    echo "  No session data found\n";
} else {
    foreach ($_SESSION as $key => $value) {
        if (is_array($value)) {
            echo "  $key: " . json_encode($value) . "\n";
        } else {
            echo "  $key: $value\n";
        }
    }
}

// Cookies
echo "\nCookies:\n";
if (empty($_COOKIE)) {
    echo "  No cookies found\n";
} else {
    foreach ($_COOKIE as $key => $value) {
        echo "  $key: $value\n";
    }
}

// Session class information
echo "\nSession Class Information:\n";
echo "  Is Logged In: " . ($session->isLoggedIn() ? 'Yes' : 'No') . "\n";
if ($session->isLoggedIn()) {
    echo "  User ID: " . $session->getUserId() . "\n";
    echo "  Username: " . $session->getUserName() . "\n";
    echo "  User Type: " . $session->getUserType() . "\n";
    
    // Check role-specific methods
    echo "  Is Admin: " . ($session->isAdmin() ? 'Yes' : 'No') . "\n";
    echo "  Is Town Admin: " . ($session->isTownAdmin() ? 'Yes' : 'No') . "\n";
    echo "  Is Kebele Admin: " . ($session->isKebeleAdmin() ? 'Yes' : 'No') . "\n";
    echo "  Is Resident: " . ($session->isResident() ? 'Yes' : 'No') . "\n";
    
    // Session validation
    echo "  Is Session Valid: " . ($session->isSessionValid() ? 'Yes' : 'No') . "\n";
}

// Database connection status
echo "\nDatabase Connection:\n";
echo "  Is Connected: " . ($db->isConnected() ? 'Yes' : 'No') . "\n";

// Check for dashboard files
echo "\nDashboard Files:\n";
echo "  admin_dashboard.php exists: " . (file_exists('admin_dashboard.php') ? 'Yes' : 'No') . "\n";
echo "  admin_dashboard_fallback.php exists: " . (file_exists('admin_dashboard_fallback.php') ? 'Yes' : 'No') . "\n";
echo "  town_dashboard.php exists: " . (file_exists('town_dashboard.php') ? 'Yes' : 'No') . "\n";
echo "  town_dashboard_fallback.php exists: " . (file_exists('town_dashboard_fallback.php') ? 'Yes' : 'No') . "\n";
echo "  kebele_dashboard.php exists: " . (file_exists('kebele_dashboard.php') ? 'Yes' : 'No') . "\n";
echo "  kebele_dashboard_fallback.php exists: " . (file_exists('kebele_dashboard_fallback.php') ? 'Yes' : 'No') . "\n";
echo "  resident_dashboard.php exists: " . (file_exists('resident_dashboard.php') ? 'Yes' : 'No') . "\n";
echo "  resident_dashboard_fallback.php exists: " . (file_exists('resident_dashboard_fallback.php') ? 'Yes' : 'No') . "\n";

// PHP information
echo "\nPHP Information:\n";
echo "  PHP Version: " . phpversion() . "\n";
echo "  Server Software: " . $_SERVER['SERVER_SOFTWARE'] . "\n";
echo "  Server Name: " . $_SERVER['SERVER_NAME'] . "\n";
echo "  Server Port: " . $_SERVER['SERVER_PORT'] . "\n";
echo "  Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "\n";
echo "  Script Filename: " . $_SERVER['SCRIPT_FILENAME'] . "\n";
echo "  Request URI: " . $_SERVER['REQUEST_URI'] . "\n";

// Environment information
echo "\nEnvironment Information:\n";
echo "  Environment: " . (defined('ENVIRONMENT') ? ENVIRONMENT : 'Not defined') . "\n";
echo "  System Name: " . SYSTEM_NAME . "\n";
echo "  CSRF Validation Enabled: " . (CSRF_VALIDATION_ENABLED ? 'Yes' : 'No') . "\n";

echo "\n=== END OF DEBUG INFORMATION ===\n";
?>
