<?php
/**
 * WebSocket Authentication
 * 
 * This file provides functions for WebSocket authentication.
 */

/**
 * Generate WebSocket token for user
 * 
 * @param int $user_id User ID
 * @param int $expires_in Token expiration time in seconds (default: 24 hours)
 * @return string|bool Token or false on failure
 */
function generate_websocket_token($user_id, $expires_in = 86400) {
    global $db;
    
    if (!$db || !$db->isConnected()) {
        error_log("Failed to generate WebSocket token: Database not connected");
        return false;
    }
    
    try {
        // Check if websocket_tokens table exists
        $sql = "SHOW TABLES LIKE 'websocket_tokens'";
        $result = $db->query($sql);
        
        if (!$result || $result->rowCount() == 0) {
            // Create websocket_tokens table
            $sql = "CREATE TABLE IF NOT EXISTS websocket_tokens (
                token_id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT(11) UNSIGNED NOT NULL,
                token VARCHAR(64) NOT NULL,
                expires DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX (user_id),
                INDEX (token),
                INDEX (expires)
            )";
            $db->query($sql);
        }
        
        // Generate token
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + $expires_in);
        
        // Delete existing tokens for user
        $db->delete('websocket_tokens', 'user_id = ?', [$user_id]);
        
        // Store token in database
        $db->insert('websocket_tokens', [
            'user_id' => $user_id,
            'token' => $token,
            'expires' => $expires
        ]);
        
        return $token;
    } catch (Exception $e) {
        error_log("Failed to generate WebSocket token: " . $e->getMessage());
        return false;
    }
}

/**
 * Verify WebSocket token
 * 
 * @param int $user_id User ID
 * @param string $token Token
 * @return bool True if token is valid
 */
function verify_websocket_token($user_id, $token) {
    global $db;
    
    if (!$db || !$db->isConnected()) {
        error_log("Failed to verify WebSocket token: Database not connected");
        return false;
    }
    
    try {
        // Check if token exists and is valid
        $sql = "SELECT * FROM websocket_tokens WHERE user_id = ? AND token = ? AND expires > NOW()";
        $result = $db->getRecord($sql, [$user_id, $token]);
        
        return $result !== false;
    } catch (Exception $e) {
        error_log("Failed to verify WebSocket token: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete WebSocket token
 * 
 * @param int $user_id User ID
 * @return bool True on success
 */
function delete_websocket_token($user_id) {
    global $db;
    
    if (!$db || !$db->isConnected()) {
        error_log("Failed to delete WebSocket token: Database not connected");
        return false;
    }
    
    try {
        // Delete token
        $db->delete('websocket_tokens', 'user_id = ?', [$user_id]);
        
        return true;
    } catch (Exception $e) {
        error_log("Failed to delete WebSocket token: " . $e->getMessage());
        return false;
    }
}

/**
 * Clean up expired WebSocket tokens
 * 
 * @return int Number of tokens deleted
 */
function cleanup_websocket_tokens() {
    global $db;
    
    if (!$db || !$db->isConnected()) {
        error_log("Failed to clean up WebSocket tokens: Database not connected");
        return 0;
    }
    
    try {
        // Delete expired tokens
        $sql = "DELETE FROM websocket_tokens WHERE expires < NOW()";
        $stmt = $db->query($sql);
        
        return $stmt->rowCount();
    } catch (Exception $e) {
        error_log("Failed to clean up WebSocket tokens: " . $e->getMessage());
        return 0;
    }
}
?>