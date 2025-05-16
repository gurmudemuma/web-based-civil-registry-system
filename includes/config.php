<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'cvrs_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application settings
define('SITE_NAME', 'Civil and Vital Event Registration System');
define('SITE_URL', 'http://localhost/webpro');
define('UPLOAD_PATH', __DIR__ . '/../uploads');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'pdf']);

// Session settings
define('SESSION_LIFETIME', 1800); // 30 minutes
define('SESSION_NAME', 'CVRS_SESSION');
define('COOKIE_LIFETIME', 86400); // 24 hours

// Security settings
define('HASH_COST', 12); // For password_hash()
define('TOKEN_LIFETIME', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 1800); // 30 minutes
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_VALIDATION_ENABLED', false); // Temporarily disable CSRF validation

// User roles
define('ROLE_ADMIN', 'admin');
define('ROLE_TOWN_ADMIN', 'town_admin');
define('ROLE_KEBELE_ADMIN', 'kebele_admin');
define('ROLE_RESIDENT', 'resident');

// Record types
define('RECORD_BIRTH', 'birth');
define('RECORD_DEATH', 'death');
define('RECORD_MARRIAGE', 'marriage');
define('RECORD_DIVORCE', 'divorce');

// Status codes
define('STATUS_ACTIVE', 'active');
define('STATUS_INACTIVE', 'inactive');
define('STATUS_PENDING', 'pending');
define('STATUS_REJECTED', 'rejected');
define('STATUS_APPROVED', 'approved');

// Error messages
define('ERROR_DB_CONNECTION', 'Database connection failed');
define('ERROR_INVALID_CREDENTIALS', 'Invalid username or password');
define('ERROR_SESSION_EXPIRED', 'Your session has expired');
define('ERROR_UNAUTHORIZED', 'You are not authorized to perform this action');
define('ERROR_INVALID_INPUT', 'Invalid input data');
define('ERROR_FILE_UPLOAD', 'File upload failed');
define('ERROR_RECORD_NOT_FOUND', 'Record not found');

// Success messages
define('SUCCESS_LOGIN', 'Login successful');
define('SUCCESS_LOGOUT', 'Logout successful');
define('SUCCESS_RECORD_CREATED', 'Record created successfully');
define('SUCCESS_RECORD_UPDATED', 'Record updated successfully');
define('SUCCESS_RECORD_DELETED', 'Record deleted successfully');
define('SUCCESS_PASSWORD_CHANGED', 'Password changed successfully');

// Pagination settings
define('RECORDS_PER_PAGE', 10);
define('MAX_PAGINATION_LINKS', 5);

// Date format settings
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');

// File paths
define('PATH_INCLUDES', __DIR__);
define('PATH_UPLOADS', __DIR__ . '/../uploads');
define('PATH_LOGS', __DIR__ . '/../logs');
define('PATH_TEMP', __DIR__ . '/../temp');

// Create required directories if they don't exist
$directories = [PATH_UPLOADS, PATH_LOGS, PATH_TEMP];
foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Error reporting settings
error_reporting(E_ALL);
ini_set('display_errors', 0); // Disable error display for production
ini_set('log_errors', 1);
ini_set('error_log', PATH_LOGS . '/error.log');

// Define environment (production, development, testing)
define('ENVIRONMENT', 'development');

// Define whether to display errors (false for production, true for development)
define('DISPLAY_ERRORS', ENVIRONMENT === 'development');

// Path to templates
define('PATH_TEMPLATES', __DIR__ . '/../templates');

// Database table names
define('TABLE_ACCOUNT', 'account');
define('TABLE_LOGIN_ATTEMPTS', 'login_attempts');
define('TABLE_USER_ACTIVITY', 'user_activity_log');
define('TABLE_AUDIT', 'audit_log');
define('TABLE_PASSWORD_RESET', 'password_reset_tokens');
define('TABLE_CONTACT', 'contact_messages');
define('TABLE_PERSONS', 'persons');
define('TABLE_BIRTH_RECORDS', 'birth_records');
define('TABLE_DEATH_RECORDS', 'death_records');
define('TABLE_MARRIAGE_RECORDS', 'marriage_records');
define('TABLE_DIVORCE_RECORDS', 'divorce_records');
define('TABLE_CERTIFICATES', 'certificates');

// API settings
define('API_ENABLED', true);
define('API_KEY_HEADER', 'X-API-KEY');
define('API_RATE_LIMIT', 100); // Requests per hour

// Cache settings
define('CACHE_ENABLED', true);
define('CACHE_LIFETIME', 300); // 5 minutes
define('CACHE_PATH', PATH_TEMP . '/cache');

// Include custom error handler
if (file_exists(__DIR__ . '/enhanced_error_handler.php')) {
    require_once __DIR__ . '/enhanced_error_handler.php';
} else if (file_exists(__DIR__ . '/error_handler.php')) {
    require_once __DIR__ . '/error_handler.php';
}

// Time zone setting
date_default_timezone_set('Africa/Addis_Ababa');

// Note: We don't load other files here to avoid circular dependencies
// The init.php file will load all required files in the correct order
?>