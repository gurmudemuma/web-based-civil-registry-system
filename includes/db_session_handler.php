<?php
/**
 * Database Session Handler
 *
 * This file provides a custom session handler that stores sessions in the database
 * for improved security, persistence, and management.
 */

// Session handler class
class DatabaseSessionHandler implements SessionHandlerInterface {
    private $db;
    private $table_name = 'sessions';
    private $max_lifetime;

    /**
     * Constructor
     *
     * @param Database $db Database connection
     * @param int $max_lifetime Maximum session lifetime in seconds
     */
    public function __construct($db, $max_lifetime = 0) {
        $this->db = $db;
        $this->max_lifetime = $max_lifetime > 0 ? $max_lifetime : ini_get('session.gc_maxlifetime');
    }

    /**
     * Open session
     *
     * @param string $save_path Session save path
     * @param string $session_name Session name
     * @return bool True on success, false on failure
     */
    #[\ReturnTypeWillChange]
    public function open($save_path, $session_name) {
        return true;
    }

    /**
     * Close session
     *
     * @return bool True on success, false on failure
     */
    #[\ReturnTypeWillChange]
    public function close() {
        return true;
    }

    /**
     * Read session data
     *
     * @param string $session_id Session ID
     * @return string|false Session data or false on failure
     */
    #[\ReturnTypeWillChange]
    public function read($session_id) {
        try {
            // Check if the sessions table exists
            $sql = "SHOW TABLES LIKE '{$this->table_name}'";
            $result = $this->db->query($sql);

            if (!$result || $result->rowCount() == 0) {
                // Table doesn't exist, create it
                $this->createSessionsTable();
                return '';
            }

            $sql = "SELECT session_data FROM {$this->table_name} WHERE session_id = ? AND expires > ?";
            $result = $this->db->getRecord($sql, [$session_id, time()]);

            if ($result && isset($result['session_data'])) {
                return $result['session_data'];
            }
        } catch (Exception $e) {
            error_log("Session read error: " . $e->getMessage());
            // Return empty string on error to prevent session issues
            return '';
        }

        return '';
    }

    /**
     * Write session data
     *
     * @param string $session_id Session ID
     * @param string $session_data Session data
     * @return bool True on success, false on failure
     */
    #[\ReturnTypeWillChange]
    public function write($session_id, $session_data) {
        try {
            // Check if the sessions table exists
            $sql = "SHOW TABLES LIKE '{$this->table_name}'";
            $result = $this->db->query($sql);

            if (!$result || $result->rowCount() == 0) {
                // Table doesn't exist, create it
                $this->createSessionsTable();
            }

            $expires = time() + $this->max_lifetime;
            $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

            // Check if session exists
            $sql = "SELECT COUNT(*) as count FROM {$this->table_name} WHERE session_id = ?";
            $result = $this->db->getRecord($sql, [$session_id]);

            if ($result && isset($result['count']) && $result['count'] > 0) {
                // Update existing session
                $sql = "UPDATE {$this->table_name} SET
                        session_data = ?,
                        expires = ?,
                        user_id = ?,
                        ip_address = ?,
                        user_agent = ?,
                        last_activity = ?
                        WHERE session_id = ?";
                $this->db->query($sql, [
                    $session_data,
                    $expires,
                    $user_id,
                    $ip_address,
                    $user_agent,
                    time(),
                    $session_id
                ]);
            } else {
                // Insert new session
                $sql = "INSERT INTO {$this->table_name}
                        (session_id, session_data, expires, user_id, ip_address, user_agent, created_at, last_activity)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $this->db->query($sql, [
                    $session_id,
                    $session_data,
                    $expires,
                    $user_id,
                    $ip_address,
                    $user_agent,
                    time(),
                    time()
                ]);
            }

            return true;
        } catch (Exception $e) {
            error_log("Session write error: " . $e->getMessage());
            // Return true on error to prevent session issues
            return true;
        }
    }

    /**
     * Destroy session
     *
     * @param string $session_id Session ID
     * @return bool True on success, false on failure
     */
    #[\ReturnTypeWillChange]
    public function destroy($session_id) {
        try {
            $sql = "DELETE FROM {$this->table_name} WHERE session_id = ?";
            $this->db->query($sql, [$session_id]);
            return true;
        } catch (Exception $e) {
            error_log("Session destroy error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Garbage collection
     *
     * @param int $max_lifetime Maximum session lifetime in seconds
     * @return int|false Number of deleted sessions on success, false on failure
     */
    #[\ReturnTypeWillChange]
    public function gc($max_lifetime) {
        try {
            $sql = "DELETE FROM {$this->table_name} WHERE expires < ?";
            $result = $this->db->query($sql, [time()]);

            // Try to return the number of deleted rows if available
            if (method_exists($result, 'rowCount')) {
                return $result->rowCount();
            }

            return 0; // Return 0 if we can't determine the number of deleted rows
        } catch (Exception $e) {
            error_log("Session garbage collection error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create sessions table if it doesn't exist
     *
     * @return bool True on success, false on failure
     */
    public function createSessionsTable() {
        try {
            $sql = "CREATE TABLE IF NOT EXISTS {$this->table_name} (
                session_id VARCHAR(128) NOT NULL PRIMARY KEY,
                session_data TEXT NOT NULL,
                expires INT(11) UNSIGNED NOT NULL,
                user_id INT(11) UNSIGNED NULL,
                ip_address VARCHAR(45) NOT NULL,
                user_agent TEXT NOT NULL,
                created_at INT(11) UNSIGNED NOT NULL,
                last_activity INT(11) UNSIGNED NOT NULL,
                INDEX (expires),
                INDEX (user_id)
            )";
            $this->db->query($sql);
            return true;
        } catch (Exception $e) {
            error_log("Create sessions table error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get active sessions for a user
     *
     * @param int $user_id User ID
     * @return array Active sessions
     */
    public function getActiveSessions($user_id) {
        try {
            $sql = "SELECT session_id, ip_address, user_agent, created_at, last_activity
                    FROM {$this->table_name}
                    WHERE user_id = ? AND expires > ?
                    ORDER BY last_activity DESC";
            return $this->db->getRecords($sql, [$user_id, time()]);
        } catch (Exception $e) {
            error_log("Get active sessions error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Destroy all sessions for a user except the current one
     *
     * @param int $user_id User ID
     * @param string $current_session_id Current session ID to keep
     * @return bool True on success, false on failure
     */
    #[\ReturnTypeWillChange]
    public function destroyOtherSessions($user_id, $current_session_id) {
        try {
            $sql = "DELETE FROM {$this->table_name} WHERE user_id = ? AND session_id != ?";
            $this->db->query($sql, [$user_id, $current_session_id]);
            return true;
        } catch (Exception $e) {
            error_log("Destroy other sessions error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Destroy all sessions for a user
     *
     * @param int $user_id User ID
     * @return bool True on success, false on failure
     */
    #[\ReturnTypeWillChange]
    public function destroyAllUserSessions($user_id) {
        try {
            $sql = "DELETE FROM {$this->table_name} WHERE user_id = ?";
            $this->db->query($sql, [$user_id]);
            return true;
        } catch (Exception $e) {
            error_log("Destroy all user sessions error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update session activity
     *
     * @param string $session_id Session ID
     * @return bool True on success, false on failure
     */
    public function updateActivity($session_id) {
        try {
            $sql = "UPDATE {$this->table_name} SET last_activity = ? WHERE session_id = ?";
            $this->db->query($sql, [time(), $session_id]);
            return true;
        } catch (Exception $e) {
            error_log("Update session activity error: " . $e->getMessage());
            return false;
        }
    }
}
?>
