<?php
/**
 * Logging Functions
 *
 * This file contains additional logging functions for the system.
 * Note: Some logging functions are already defined in enhanced_security.php.
 */

// Check if log_activity function already exists
if (!function_exists('log_activity')) {
    /**
     * Log user activity
     *
     * @param string $message Activity message
     * @param string $module Module name (e.g., 'user', 'registration', 'certificate')
     * @param int $record_id Related record ID (0 if not applicable)
     * @return bool True on success, false on failure
     */
    function log_activity($message, $module = '', $record_id = 0) {
        global $session;

        // Get user ID if session is available
        $user_id = isset($session) && method_exists($session, 'getUserId') ? $session->getUserId() : 0;

        // Format log message
        $log_message = sprintf(
            "[ACTIVITY] [User: %d] [Module: %s] [Record: %d] %s",
            $user_id,
            $module,
            $record_id,
            $message
        );

        // Log to PHP error log
        error_log($log_message);

        // Try to log to database if possible
        try {
            global $db;

            // Only proceed if database connection is available
            if (isset($db) && $db->isConnected() && method_exists($db, 'query')) {
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

                // Use query method which is more likely to exist
                $sql = "INSERT INTO user_activity_log (user_id, message, log_date, ip_address, user_agent, module, record_id)
                        VALUES (?, ?, NOW(), ?, ?, ?, ?)";

                $db->query($sql, [
                    $user_id,
                    $message,
                    $ip_address,
                    $user_agent,
                    $module,
                    $record_id
                ]);
            }
        } catch (Exception $e) {
            // Just log the error but don't fail
            error_log("Failed to log activity to database: " . $e->getMessage());
        }

        // Always return true since we at least logged to error_log
        return true;
    }
}

// Note: log_security_event, log_audit, and log_error functions are already defined in enhanced_security.php
// Do not redefine them here to avoid conflicts.
?>
