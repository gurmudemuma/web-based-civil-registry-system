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
        ini_set('session.cookie_samesite', 'Lax'); // Changed from Strict to Lax for better compatibility
        ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
        ini_set('session.use_strict_mode', 1);

        // Ensure session data is saved
        ini_set('session.save_path', sys_get_temp_dir());

        // Set session cookie parameters
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path' => '/',
            'domain' => '',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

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

        // Debug session initialization with more detailed information
        error_log("Session initialized. ID: " . session_id() . ", Status: " . session_status() .
                 ", User Agent: " . (isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'unknown') .
                 ", IP: " . (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown'));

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

        // Check if user is logged in via session
        if (isset($_SESSION['user_id'])) {
            // Verify session fingerprint to prevent session hijacking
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
        // If user is not logged in via session, check for "Remember Me" cookie
        elseif (isset($_COOKIE['remember_token']) && $db && $db->isConnected()) {
            $this->loginWithRememberToken($_COOKIE['remember_token']);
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
                $sql = "SELECT account_id, username, user_type, fname, lname, email,
                        town_id, kebele_id, last_login, is_active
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
                        'is_active' => $user['is_active'] ?? 1,
                        'town_id' => $user['town_id'] ?? null,
                        'kebele_id' => $user['kebele_id'] ?? null,
                        'last_login' => $user['last_login'] ?? null
                    ];

                    // Check if account is still active
                    if (isset($user['is_active']) && !$user['is_active']) {
                        // Account has been deactivated, destroy session
                        $this->destroy('deactivated');
                        log_security_event("Session destroyed for deactivated account: " . $user['username'], 'warning');
                    }
                } else {
                    // User no longer exists in database, destroy session
                    $user_id = $_SESSION['user_id'] ?? 'unknown';
                    $this->destroy('deleted');
                    log_security_event("Session destroyed for deleted user ID: " . $user_id, 'warning');
                }
            } catch (Exception $e) {
                error_log("Failed to load user data: " . $e->getMessage());
                // Continue with session data
            }
        }
    }

    // Destroy session
    public function destroy($reason = null) {
        global $db;

        // Get user ID before destroying session
        $user_id = $this->getUserId();

        // Unset all session variables
        $_SESSION = array();

        // Destroy the session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time()-3600, '/');
        }

        // Destroy the remember me cookie and token
        if (isset($_COOKIE['remember_token'])) {
            $token = $_COOKIE['remember_token'];

            // Delete token from database if connected
            if ($db && $db->isConnected()) {
                try {
                    $db->delete('remember_tokens', 'token = ?', [$token]);
                } catch (Exception $e) {
                    error_log("Failed to delete remember token: " . $e->getMessage());
                }
            }

            // Delete the cookie
            setcookie('remember_token', '', time()-3600, '/');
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

        // Log logout if we had a user ID
        if ($user_id && $reason !== 'security' && $reason !== 'expired' && $reason !== 'deactivated' && $reason !== 'deleted') {
            log_security_event("User logged out: ID $user_id", 'info');
        }
    }

    // Create user session
    public function createUserSession($user) {
        // Start a new session
        if (session_status() === PHP_SESSION_ACTIVE) {
            $this->destroy();
        }

        // Ensure session is started
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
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

        // Force session data to be written
        session_write_close();
        session_start();

        // Log session creation
        error_log("User session created for: {$user['username']} (ID: {$user['account_id']}, Type: {$user['user_type']})");
        error_log("Session ID: " . session_id());
        error_log("Session data: " . print_r($_SESSION, true));

        // Load user data
        $this->loadUserData();

        return true;
    }

    // Check if user is logged in
    public function isLoggedIn() {
        // Ensure session is active
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $is_logged_in = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);

        // Debug log
        error_log("isLoggedIn check: " . ($is_logged_in ? 'Yes' : 'No') .
                  ", Session ID: " . session_id() .
                  ", User ID in session: " . ($_SESSION['user_id'] ?? 'not set'));

        return $is_logged_in;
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
     * Get user's active status
     *
     * @return bool|null Active status
     */
    public function getUserStatus() {
        return $this->user_data['is_active'] ?? null;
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

    /**
     * Login with remember token
     *
     * @param string $token Remember token
     * @return bool True on success, false on failure
     */
    private function loginWithRememberToken($token) {
        global $db;

        if (!$db || !$db->isConnected()) {
            return false;
        }

        try {
            // Check if remember_tokens table exists
            $sql = "SHOW TABLES LIKE 'remember_tokens'";
            $result = $db->query($sql);

            if (!$result || $result->rowCount() == 0) {
                return false;
            }

            // Get token from database
            $sql = "SELECT * FROM remember_tokens WHERE token = ? AND expires > NOW()";
            $token_data = $db->getRecord($sql, [$token]);

            if (!$token_data) {
                // Token not found or expired, delete the cookie
                setcookie('remember_token', '', time() - 3600, '/', '', isset($_SERVER['HTTPS']), true);
                return false;
            }

            // Get user from database
            $sql = "SELECT * FROM account WHERE account_id = ?";
            $user = $db->getRecord($sql, [$token_data['user_id']]);

            if (!$user) {
                // User not found, delete the token and cookie
                $db->delete('remember_tokens', 'token = ?', [$token]);
                setcookie('remember_token', '', time() - 3600, '/', '', isset($_SERVER['HTTPS']), true);
                return false;
            }

            // Check if account is active
            if (isset($user['is_active']) && !$user['is_active']) {
                // Account is inactive, delete the token and cookie
                $db->delete('remember_tokens', 'token = ?', [$token]);
                setcookie('remember_token', '', time() - 3600, '/', '', isset($_SERVER['HTTPS']), true);
                return false;
            }

            // Create user session
            $this->createUserSession($user);

            // Update last login time
            $db->update('account', ['last_login' => date('Y-m-d H:i:s')], 'account_id = ?', [$user['account_id']]);

            // Log user activity
            log_security_event("User logged in via remember token: " . $user['username'], 'info');

            // Generate a new token for security
            $new_token = bin2hex(random_bytes(32));
            $expires = time() + COOKIE_LIFETIME;

            // Update token in database
            $db->update('remember_tokens', [
                'token' => $new_token,
                'expires' => date('Y-m-d H:i:s', $expires),
                'ip_address' => $_SERVER['REMOTE_ADDR'],
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ], 'token_id = ?', [$token_data['token_id']]);

            // Set new cookie
            setcookie('remember_token', $new_token, $expires, '/', '', isset($_SERVER['HTTPS']), true);

            return true;
        } catch (Exception $e) {
            error_log("Failed to login with remember token: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create remember token for user
     *
     * @param int $user_id User ID
     * @return bool True on success, false on failure
     */
    public function createRememberToken($user_id) {
        global $db;

        if (!$db || !$db->isConnected()) {
            return false;
        }

        try {
            // Check if remember_tokens table exists
            $sql = "SHOW TABLES LIKE 'remember_tokens'";
            $result = $db->query($sql);

            if (!$result || $result->rowCount() == 0) {
                // Create remember_tokens table if it doesn't exist
                $sql = "CREATE TABLE IF NOT EXISTS remember_tokens (
                    token_id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    user_id INT(11) UNSIGNED NOT NULL,
                    token VARCHAR(64) NOT NULL,
                    expires DATETIME NOT NULL,
                    ip_address VARCHAR(45) NOT NULL,
                    user_agent TEXT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX (user_id),
                    INDEX (token),
                    INDEX (expires)
                )";
                $db->query($sql);
            }

            // Generate a new token
            $token = bin2hex(random_bytes(32));
            $expires = time() + COOKIE_LIFETIME;

            // Store token in database
            $db->insert('remember_tokens', [
                'user_id' => $user_id,
                'token' => $token,
                'expires' => date('Y-m-d H:i:s', $expires),
                'ip_address' => $_SERVER['REMOTE_ADDR'],
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);

            // Set cookie
            setcookie('remember_token', $token, $expires, '/', '', isset($_SERVER['HTTPS']), true);

            log_security_event("Remember token created for user ID: $user_id", 'info');

            return true;
        } catch (Exception $e) {
            error_log("Failed to create remember token: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete all remember tokens for user
     *
     * @param int $user_id User ID
     * @return bool True on success, false on failure
     */
    public function deleteRememberTokens($user_id) {
        global $db;

        if (!$db || !$db->isConnected()) {
            return false;
        }

        try {
            // Check if remember_tokens table exists
            $sql = "SHOW TABLES LIKE 'remember_tokens'";
            $result = $db->query($sql);

            if (!$result || $result->rowCount() == 0) {
                return true; // Table doesn't exist, so no tokens to delete
            }

            // Delete all tokens for user
            $db->delete('remember_tokens', 'user_id = ?', [$user_id]);

            // Delete the cookie if it exists
            if (isset($_COOKIE['remember_token'])) {
                setcookie('remember_token', '', time() - 3600, '/', '', isset($_SERVER['HTTPS']), true);
            }

            log_security_event("All remember tokens deleted for user ID: $user_id", 'info');

            return true;
        } catch (Exception $e) {
            error_log("Failed to delete remember tokens: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Clean up expired remember tokens
     *
     * @return bool True on success, false on failure
     */
    public function cleanupRememberTokens() {
        global $db;

        if (!$db || !$db->isConnected()) {
            return false;
        }

        try {
            // Check if remember_tokens table exists
            $sql = "SHOW TABLES LIKE 'remember_tokens'";
            $result = $db->query($sql);

            if (!$result || $result->rowCount() == 0) {
                return true; // Table doesn't exist, so no tokens to clean up
            }

            // Delete expired tokens
            $db->delete('remember_tokens', 'expires < NOW()');

            return true;
        } catch (Exception $e) {
            error_log("Failed to clean up remember tokens: " . $e->getMessage());
            return false;
        }
    }
}

// Initialize session manager
$session = SessionManager::getInstance();

// Backward compatibility functions
if (!function_exists('is_logged_in')) {
function is_logged_in() {
    global $session;
    return $session->isLoggedIn();
}
}

if (!function_exists('check_role')) {
function check_role($required_role) {
    global $session;
    $result = $session->checkRole($required_role);
    if (!$result) {
        header("Location: login_page.php?msg=unauthorized");
        exit();
    }
    return true;
}
}

if (!function_exists('check_roles')) {
function check_roles($required_roles) {
    global $session;
    $result = $session->checkRoles($required_roles);
    if (!$result) {
        header("Location: login_page.php?msg=unauthorized");
        exit();
    }
    return true;
}
}

if (!function_exists('get_current_user_id')) {
function get_current_user_id() {
    global $session;
    return $session->getUserId();
}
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

if (!function_exists('create_session_fingerprint')) {
function create_session_fingerprint() {
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    return hash('sha256', $user_agent . $ip_address);
}
}
?>
