<?php
/**
 * Enhanced Session Management
 *
 * This file provides improved session management with better security,
 * session validation, and user authentication features.
 */

// Include required files
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/utilities.php';

// Session management class
class SessionManager {
    private static $instance = null;
    private $initialized = false;
    private $user_data = null;

    // Private constructor to prevent direct instantiation
    private function __construct() {
        $this->initialize();
    }

    // Get singleton instance
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // Initialize session
    private function initialize() {
        if ($this->initialized) {
            return;
        }

        // Set secure session parameters
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
        ini_set('session.cookie_samesite', 'Strict');
        ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
        ini_set('session.use_strict_mode', 1);

        // Set session name
        session_name(SESSION_NAME);

        // Start or resume session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Check if session has expired
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_LIFETIME)) {
            $this->destroy('expired');
        }

        // Update last activity time
        $_SESSION['last_activity'] = time();

        // Regenerate session ID periodically to prevent session fixation
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } else if (time() - $_SESSION['created'] > SESSION_LIFETIME / 2) {
            // Regenerate session ID every half of the session lifetime
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }

        // Verify session fingerprint to prevent session hijacking
        if (isset($_SESSION['user_id'])) {
            if (!isset($_SESSION['fingerprint'])) {
                $_SESSION['fingerprint'] = $this->createFingerprint();
            } else {
                $current_fingerprint = $this->createFingerprint();
                if ($_SESSION['fingerprint'] !== $current_fingerprint) {
                    // Possible session hijacking attempt
                    $this->destroy('security');
                }
            }

            // Load user data
            $this->loadUserData();
        }

        $this->initialized = true;
    }

    // Create session fingerprint
    private function createFingerprint() {
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        return hash('sha256', $user_agent . $ip_address);
    }

    // Load user data
    private function loadUserData() {
        if (!isset($_SESSION['user_id'])) {
            return;
        }

        // Load user data from database if needed
        // For now, just use session data
        $this->user_data = [
            'user_id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'] ?? '',
            'user_type' => $_SESSION['user_type'] ?? '',
            'fname' => $_SESSION['fname'] ?? '',
            'lname' => $_SESSION['lname'] ?? ''
        ];
    }

    // Destroy session
    public function destroy($reason = null) {
        // Unset all session variables
        $_SESSION = array();

        // Destroy the session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time()-3600, '/');
        }

        // Destroy the session
        session_destroy();

        // Start a new session
        session_start();

        // Set reason flag if provided
        if ($reason) {
            $_SESSION[$reason] = true;
        }

        // Reset user data
        $this->user_data = null;
    }

    // Create user session
    public function createUserSession($user) {
        // Start a new session
        if (session_status() === PHP_SESSION_ACTIVE) {
            $this->destroy();
        }

        // Set session variables
        $_SESSION['user_id'] = $user['account_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_type'] = $user['user_type'];
        $_SESSION['fname'] = $user['fname'] ?? '';
        $_SESSION['lname'] = $user['lname'] ?? '';
        $_SESSION['fingerprint'] = $this->createFingerprint();
        $_SESSION['created'] = time();
        $_SESSION['last_activity'] = time();

        // Load user data
        $this->loadUserData();

        return true;
    }

    // Check if user is logged in
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }

    // Check if user has required role
    public function checkRole($required_role) {
        if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== $required_role) {
            return false;
        }
        return true;
    }

    // Check if user has any of the required roles
    public function checkRoles($required_roles) {
        if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], $required_roles)) {
            return false;
        }
        return true;
    }

    // Get current user ID
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }

    // Get current user type
    public function getUserType() {
        return $_SESSION['user_type'] ?? null;
    }

    // Get current user name
    public function getUserName() {
        if (isset($_SESSION['fname']) && isset($_SESSION['lname'])) {
            return $_SESSION['fname'] . ' ' . $_SESSION['lname'];
        }
        return $_SESSION['username'] ?? 'Unknown User';
    }

    // Check if user is admin
    public function isAdmin() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === ROLE_ADMIN;
    }

    // Check if user is town admin
    public function isTownAdmin() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === ROLE_TOWN_ADMIN;
    }

    // Check if user is kebele admin
    public function isKebeleAdmin() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === ROLE_KEBELE_ADMIN;
    }

    // Check if user is resident
    public function isResident() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === ROLE_RESIDENT;
    }

    // Get user data
    public function getUserData() {
        return $this->user_data;
    }

    // Set flash message
    public function setFlashMessage($message, $type = 'info') {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }

    // Get flash message
    public function getFlashMessage() {
        if (isset($_SESSION['flash_message'])) {
            $message = $_SESSION['flash_message'];
            $type = $_SESSION['flash_type'] ?? 'info';

            unset($_SESSION['flash_message']);
            unset($_SESSION['flash_type']);

            return ['message' => $message, 'type' => $type];
        }
        return null;
    }

    // Display flash message
    public function displayFlashMessage() {
        $flash = $this->getFlashMessage();
        if ($flash) {
            return "<div class='alert alert-{$flash['type']}'>{$flash['message']}</div>";
        }
        return '';
    }
}

// Initialize session manager
$session = SessionManager::getInstance();

// Backward compatibility functions
function is_logged_in() {
    global $session;
    return $session->isLoggedIn();
}

function check_role($required_role) {
    global $session;
    $result = $session->checkRole($required_role);
    if (!$result) {
        header("Location: login_page.php?msg=unauthorized");
        exit();
    }
    return true;
}

function check_roles($required_roles) {
    global $session;
    $result = $session->checkRoles($required_roles);
    if (!$result) {
        header("Location: login_page.php?msg=unauthorized");
        exit();
    }
    return true;
}

function get_current_user_id() {
    global $session;
    return $session->getUserId();
}

function get_current_user_type() {
    global $session;
    return $session->getUserType();
}

function get_current_user_name() {
    global $session;
    return $session->getUserName();
}

function is_admin() {
    global $session;
    return $session->isAdmin();
}

function is_town_admin() {
    global $session;
    return $session->isTownAdmin();
}

function is_kebele_admin() {
    global $session;
    return $session->isKebeleAdmin();
}

function is_resident() {
    global $session;
    return $session->isResident();
}

function create_session_fingerprint() {
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    return hash('sha256', $user_agent . $ip_address);
}
?>
