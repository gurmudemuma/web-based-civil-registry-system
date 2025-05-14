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
require_once __DIR__ . '/db_session_handler.php';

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

        global $db;

        // Set secure session parameters
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
        ini_set('session.cookie_samesite', 'Strict');
        ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
        ini_set('session.use_strict_mode', 1);

        // Set session name
        session_name(SESSION_NAME);

        // Initialize database session handler if database is connected
        if ($db && $db->isConnected()) {
            try {
                // Create session handler
                $session_handler = new DatabaseSessionHandler($db, SESSION_LIFETIME);

                // Create sessions table if it doesn't exist
                $session_handler->createSessionsTable();

                // Set the session handler
                session_set_save_handler($session_handler, true);
            } catch (Exception $e) {
                error_log("Failed to initialize database session handler: " . $e->getMessage());
                // Fall back to default session handler
            }
        }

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
                    log_security_event("Possible session hijacking attempt for user ID: " . $_SESSION['user_id'], 'warning');
                }
            }

            // Load user data
            $this->loadUserData();

            // Update session activity in database
            if ($db && $db->isConnected() && function_exists('session_id')) {
                try {
                    $session_handler = new DatabaseSessionHandler($db, SESSION_LIFETIME);
                    $session_handler->updateActivity(session_id());
                } catch (Exception $e) {
                    error_log("Failed to update session activity: " . $e->getMessage());
                }
            }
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

        global $db;

        // Initialize with session data
        $this->user_data = [
            'user_id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'] ?? '',
            'user_type' => $_SESSION['user_type'] ?? '',
            'fname' => $_SESSION['fname'] ?? '',
            'lname' => $_SESSION['lname'] ?? ''
        ];

        // Load fresh user data from database if connected
        if ($db && $db->isConnected()) {
            try {
                $sql = "SELECT account_id, username, user_type, fname, lname, email, status,
                        town_id, kebele_id, last_login
                        FROM account WHERE account_id = ?";
                $user = $db->getRecord($sql, [$_SESSION['user_id']]);

                if ($user) {
                    // Update user data with fresh database data
                    $this->user_data = [
                        'user_id' => $user['account_id'],
                        'username' => $user['username'],
                        'user_type' => $user['user_type'],
                        'fname' => $user['fname'] ?? '',
                        'lname' => $user['lname'] ?? '',
                        'email' => $user['email'] ?? '',
                        'status' => $user['status'] ?? '',
                        'town_id' => $user['town_id'] ?? null,
                        'kebele_id' => $user['kebele_id'] ?? null,
                        'last_login' => $user['last_login'] ?? null
                    ];

                    // Check if account is still active
                    if (isset($user['status']) && $user['status'] !== 'active') {
                        // Account has been deactivated, destroy session
                        $this->destroy('deactivated');
                        log_security_event("Session destroyed for deactivated account: " . $user['username'], 'warning');
                    }
                } else {
                    // User no longer exists in database, destroy session
                    $this->destroy('deleted');
                    log_security_event("Session destroyed for deleted user ID: " . $_SESSION['user_id'], 'warning');
                }
            } catch (Exception $e) {
                error_log("Failed to load user data: " . $e->getMessage());
                // Continue with session data
            }
        }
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

    /**
     * Get active sessions for the current user
     *
     * @return array Active sessions
     */
    public function getActiveSessions() {
        global $db;

        if (!$this->isLoggedIn() || !$db || !$db->isConnected()) {
            return [];
        }

        try {
            $session_handler = new DatabaseSessionHandler($db, SESSION_LIFETIME);
            return $session_handler->getActiveSessions($this->getUserId());
        } catch (Exception $e) {
            error_log("Failed to get active sessions: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Destroy all other sessions for the current user
     *
     * @return bool True on success, false on failure
     */
    public function destroyOtherSessions() {
        global $db;

        if (!$this->isLoggedIn() || !$db || !$db->isConnected() || !function_exists('session_id')) {
            return false;
        }

        try {
            $session_handler = new DatabaseSessionHandler($db, SESSION_LIFETIME);
            $result = $session_handler->destroyOtherSessions($this->getUserId(), session_id());

            if ($result) {
                log_security_event("All other sessions destroyed for user ID: " . $this->getUserId(), 'info');
            }

            return $result;
        } catch (Exception $e) {
            error_log("Failed to destroy other sessions: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get user's town ID
     *
     * @return int|null Town ID
     */
    public function getTownId() {
        return $this->user_data['town_id'] ?? null;
    }

    /**
     * Get user's kebele ID
     *
     * @return int|null Kebele ID
     */
    public function getKebeleId() {
        return $this->user_data['kebele_id'] ?? null;
    }

    /**
     * Get user's email
     *
     * @return string|null Email
     */
    public function getUserEmail() {
        return $this->user_data['email'] ?? null;
    }

    /**
     * Get user's first name
     *
     * @return string|null First name
     */
    public function getUserFirstName() {
        return $this->user_data['fname'] ?? null;
    }

    /**
     * Get user's last name
     *
     * @return string|null Last name
     */
    public function getUserLastName() {
        return $this->user_data['lname'] ?? null;
    }

    /**
     * Get user's status
     *
     * @return string|null Status
     */
    public function getUserStatus() {
        return $this->user_data['status'] ?? null;
    }

    /**
     * Get user's last login time
     *
     * @return string|null Last login time
     */
    public function getLastLogin() {
        return $this->user_data['last_login'] ?? null;
    }

    /**
     * Check if session is valid
     *
     * @return bool True if session is valid, false otherwise
     */
    public function isSessionValid() {
        if (!$this->isLoggedIn()) {
            return false;
        }

        // Check if session has expired
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_LIFETIME)) {
            return false;
        }

        // Verify session fingerprint
        if (!isset($_SESSION['fingerprint'])) {
            return false;
        }

        $current_fingerprint = $this->createFingerprint();
        if ($_SESSION['fingerprint'] !== $current_fingerprint) {
            return false;
        }

        return true;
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
