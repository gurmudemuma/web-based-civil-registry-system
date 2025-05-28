<?php
/**
 * Enhanced Security Module
 *
 * This file provides improved security features including password management,
 * CSRF protection, input validation, and security logging.
 */

// Include required files
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/utilities.php';
require_once __DIR__ . '/../db/enhanced_connection.php';

// Security management class
class SecurityManager {
    private static $instance = null;

    // Private constructor to prevent direct instantiation
    private function __construct() {
        // Initialize security features
    }

    // Get singleton instance
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // Hash a password securely
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
    }

    // Verify a password against its hash
    public function verifyPassword($password, $hash, $userId = null) { // Added $userId for re-hashing
        global $db; // Needed for database update

        // First try standard password_verify (BCRYPT)
        if (password_verify($password, $hash)) {
            return true;
        }

        // Function to re-hash and update password
        $rehashAndUpdate = function($oldHashType) use ($password, $userId, $db) {
            if ($userId && isset($db) && $db->isConnected()) {
                $newHash = $this->hashPassword($password);
                try {
                    $db->update('account', ['password' => $newHash], 'account_id = ?', [$userId]);
                    $this->logSecurityEvent("Password for user ID {$userId} re-hashed from {$oldHashType} to BCRYPT.", 'info');
                } catch (Exception $e) {
                    $this->logSecurityEvent("Failed to re-hash password for user ID {$userId} from {$oldHashType}: " . $e->getMessage(), 'error');
                }
            }
        };

        // Try MD5
        if (md5($password) === $hash) {
            $this->logSecurityEvent("User ID {$userId} authenticated with MD5 hash. Re-hashing password.", 'warning');
            $rehashAndUpdate('MD5');
            return true;
        }

        // Try SHA1
        if (sha1($password) === $hash) {
            $this->logSecurityEvent("User ID {$userId} authenticated with SHA1 hash. Re-hashing password.", 'warning');
            $rehashAndUpdate('SHA1');
            return true;
        }

        // Try plain text (HIGHLY DISCOURAGED - REMOVE ASAP)
        // For this to work, we need to know the user ID to update the hash.
        // This check should ideally be removed or heavily restricted.
        if ($password === $hash && $userId) {
             $this->logSecurityEvent("User ID {$userId} authenticated with PLAIN TEXT password. Re-hashing password. CRITICAL SECURITY RISK!", 'critical');
             $rehashAndUpdate('Plain Text');
             return true;
        }

        $this->logSecurityEvent("Password verification failed for user ID {$userId} (or user ID not provided for re-hash). Hash: " . $hash, 'warning');
        return false;
    }

    // Generate a CSRF token
    public function generateCsrfToken() {
        if (session_status() == PHP_SESSION_NONE) {
            // Attempt to start session if not already started, though this should ideally be handled earlier.
            // Suppress errors if session cannot be started here, as it's a fallback.
            @session_start();
        }
        $token = bin2hex(random_bytes(32));
        $_SESSION[CSRF_TOKEN_NAME] = $token;
        return $token;
    }

    // Verify CSRF token
    public function verifyCsrfToken($token) {
        // If CSRF validation is disabled, always return true
        if (defined('CSRF_VALIDATION_ENABLED') && !CSRF_VALIDATION_ENABLED) {
            $this->logSecurityEvent("CSRF validation is disabled. Token check skipped.", 'warning');
            return true;
        }
        
        if (session_status() == PHP_SESSION_NONE) {
            // If session is not started, CSRF token cannot be validated.
            $this->logSecurityEvent("CSRF token verification failed: Session not started.", 'error');
            return false;
        }

        // If token is null or empty, return false
        if ($token === null || $token === '') {
            $this->logSecurityEvent("CSRF token verification failed: Submitted token is null or empty.", 'warning');
            return false;
        }

        // If session token is not set, verification must fail.
        if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
            $this->logSecurityEvent("CSRF token verification failed: No CSRF token found in session.", 'warning');
            return false; // CRITICAL CHANGE: Was true after generating a new token.
        }

        // Normal validation
        $isValid = hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
        if (!$isValid) {
            $this->logSecurityEvent("CSRF token verification failed: Submitted token does not match session token.", 'warning', ['submitted_token' => $token, 'session_token_hash_part' => substr(hash('sha256',$_SESSION[CSRF_TOKEN_NAME]),0,10)]);
        }
        return $isValid;
    }

    // Sanitize user input
    public function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map([$this, 'sanitizeInput'], $data);
        }
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }

    // Validate input based on type
    public function validateInput($data, $type = 'string') {
        $data = trim($data);
        $data = stripslashes($data);

        switch($type) {
            case 'email':
                return filter_var($data, FILTER_VALIDATE_EMAIL) ? $data : false;
            case 'int':
                return filter_var($data, FILTER_VALIDATE_INT) ? $data : false;
            case 'float':
                return filter_var($data, FILTER_VALIDATE_FLOAT) ? $data : false;
            case 'url':
                return filter_var($data, FILTER_VALIDATE_URL) ? $data : false;
            case 'date':
                $date = date_create($data);
                return $date ? date_format($date, DATE_FORMAT) : false;
            case 'datetime':
                $date = date_create($data);
                return $date ? date_format($date, DATETIME_FORMAT) : false;
            default:
                return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        }
    }

    // Validate password strength
    public function validatePasswordStrength($password) {
        $errors = [];

        if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long";
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain at least one uppercase letter";
        }
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain at least one lowercase letter";
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = "Password must contain at least one number";
        }
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = "Password must contain at least one special character";
        }

        return $errors;
    }

    // Sanitize filename
    public function sanitizeFilename($filename) {
        // Remove any directory components
        $filename = basename($filename);

        // Replace spaces with underscores
        $filename = str_replace(' ', '_', $filename);

        // Remove any non-alphanumeric characters except dots and underscores
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '', $filename);

        return $filename;
    }

    // Validate file upload
    public function validateFileUpload($file) {
        $result = ['valid' => true, 'error' => ''];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $result['valid'] = false;
            $result['error'] = 'File upload failed';
            return $result;
        }

        if ($file['size'] > MAX_FILE_SIZE) {
            $result['valid'] = false;
            $result['error'] = 'File size exceeds limit';
            return $result;
        }

        $file_type = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($file_type, ALLOWED_FILE_TYPES)) {
            $result['valid'] = false;
            $result['error'] = 'File type not allowed';
            return $result;
        }

        return $result;
    }

    // Check for too many login attempts
    public function checkLoginAttempts($username, $ip_address) {
        global $db;

        try {
            // Delete attempts older than 30 minutes
            $sql = "DELETE FROM login_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 30 MINUTE)";
            $db->query($sql);

            // Count recent failed attempts
            $sql = "SELECT COUNT(*) FROM login_attempts
                    WHERE username = ? AND ip_address = ? AND success = 0
                    AND attempt_time > DATE_SUB(NOW(), INTERVAL 30 MINUTE)";
            $stmt = $db->query($sql, [$username, $ip_address]);
            $attempts = $stmt ? $stmt->fetchColumn() : 0;

            return $attempts < MAX_LOGIN_ATTEMPTS;
        } catch(Exception $e) {
            $this->logSecurityEvent("Error checking login attempts: " . $e->getMessage(), 'error');
            return true; // Allow login on error
        }
    }

    // Log login attempt
    public function logLoginAttempt($username, $ip_address, $success) {
        global $db;

        try {
            $data = [
                'username' => $username,
                'ip_address' => $ip_address,
                'attempt_time' => date(DATETIME_FORMAT),
                'success' => $success ? 1 : 0
            ];

            $db->insert('login_attempts', $data);

            // Also log to security log
            $this->logSecurityEvent(
                ($success ? "Successful" : "Failed") . " login attempt for username: $username",
                $success ? 'info' : 'warning'
            );
        } catch(Exception $e) {
            $this->logSecurityEvent("Error logging login attempt: " . $e->getMessage(), 'error');
        }
    }

    // Log audit trail
    public function logAudit($user_id, $action, $table_name, $record_id, $old_values = null, $new_values = null) {
        global $db;

        try {
            $data = [
                'user_id' => $user_id,
                'action' => $action,
                'table_name' => $table_name,
                'record_id' => $record_id,
                'old_values' => is_array($old_values) ? json_encode($old_values) : $old_values,
                'new_values' => is_array($new_values) ? json_encode($new_values) : $new_values,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ];

            $db->insert('audit_log', $data);
        } catch(Exception $e) {
            $this->logSecurityEvent("Error logging audit: " . $e->getMessage(), 'error');
        }
    }

    // Log security event
    public function logSecurityEvent($event, $level = 'info', $context = []) {
        $log_entry = [
            'timestamp' => date(DATETIME_FORMAT),
            'level' => $level,
            'event' => $event,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_id' => $_SESSION['user_id'] ?? 'guest',
            'context' => $context
        ];

        $log_file = PATH_LOGS . '/security.log';
        $log_message = json_encode($log_entry) . PHP_EOL;

        file_put_contents($log_file, $log_message, FILE_APPEND | LOCK_EX);
    }
}

// Initialize security manager
$security = SecurityManager::getInstance();

// Backward compatibility functions
function hash_password($password) {
    global $security;
    return $security->hashPassword($password);
}

function verify_password($password, $hash, $userId = null) { // Added $userId
    global $security;
    return $security->verifyPassword($password, $hash, $userId); // Pass $userId
}

function generate_csrf_token() {
    global $security;
    return $security->generateCsrfToken();
}

function verify_csrf_token($token) {
    global $security;
    return $security->verifyCsrfToken($token);
}

if (!function_exists('sanitize_input')) {
    function sanitize_input($data) {
        global $security;
        return $security->sanitizeInput($data);
    }
}

if (!function_exists('validate_input')) {
    function validate_input($data, $type = 'string') {
        global $security;
        return $security->validateInput($data, $type);
    }
}

function validate_password_strength($password) {
    global $security;
    return $security->validatePasswordStrength($password);
}

function sanitize_filename($filename) {
    global $security;
    return $security->sanitizeFilename($filename);
}

function validate_file_upload($file) {
    global $security;
    return $security->validateFileUpload($file);
}

function check_login_attempts($username, $ip_address) {
    global $security;
    return $security->checkLoginAttempts($username, $ip_address);
}

function log_login_attempt($username, $ip_address, $success) {
    global $security;
    return $security->logLoginAttempt($username, $ip_address, $success);
}

function log_audit($user_id, $action, $table_name, $record_id, $old_values = null, $new_values = null) {
    global $security;
    return $security->logAudit($user_id, $action, $table_name, $record_id, $old_values, $new_values);
}

function log_security_event($event, $level = 'info', $context = []) {
    global $security;
    return $security->logSecurityEvent($event, $level, $context);
}
?>
