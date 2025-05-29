<?php
/**
 * Notification Manager Class
 * 
 * This class provides methods for creating, retrieving, and managing notifications.
 */

class NotificationManager {
    private $db;
    
    /**
     * Constructor
     * 
     * @param object $db Database connection object
     */
    public function __construct($db) {
        $this->db = $db;
        $this->ensureTableExists();
    }
    
    /**
     * Ensure the notifications table exists
     */
    private function ensureTableExists() {
        try {
            $sql = "SHOW TABLES LIKE 'notifications'";
            $result = $this->db->query($sql);
            
            if (!$result || $result->rowCount() == 0) {
                // Create notifications table
                $sql = "CREATE TABLE IF NOT EXISTS notifications (
                    notification_id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    user_id INT(11) UNSIGNED NOT NULL,
                    title VARCHAR(255) NOT NULL,
                    message TEXT NOT NULL,
                    notification_type VARCHAR(50) DEFAULT NULL,
                    link VARCHAR(255) DEFAULT NULL,
                    is_read TINYINT(1) NOT NULL DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX (user_id),
                    INDEX (is_read),
                    INDEX (created_at)
                )";
                $this->db->query($sql);
            }
        } catch (Exception $e) {
            error_log("Failed to ensure notifications table exists: " . $e->getMessage());
        }
    }
    
    /**
     * Create a new notification
     * 
     * @param int $user_id User ID
     * @param string $title Notification title
     * @param string $message Notification message
     * @param string $type Notification type (optional)
     * @param string $link Notification link (optional)
     * @return int|bool Notification ID on success, false on failure
     */
    public function create($user_id, $title, $message, $type = null, $link = null) {
        try {
            $data = [
                'user_id' => $user_id,
                'title' => $title,
                'message' => $message,
                'notification_type' => $type,
                'link' => $link,
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $notification_id = $this->db->insert('notifications', $data);
            
            if ($notification_id) {
                // Log notification creation
                error_log("Notification created for user ID $user_id: $title");
            }
            
            return $notification_id;
        } catch (Exception $e) {
            error_log("Failed to create notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create notifications for multiple users
     * 
     * @param array $user_ids Array of user IDs
     * @param string $title Notification title
     * @param string $message Notification message
     * @param string $type Notification type (optional)
     * @param string $link Notification link (optional)
     * @return int Number of notifications created
     */
    public function createMultiple($user_ids, $title, $message, $type = null, $link = null) {
        $count = 0;
        
        foreach ($user_ids as $user_id) {
            if ($this->create($user_id, $title, $message, $type, $link)) {
                $count++;
            }
        }
        
        return $count;
    }
    
    /**
     * Create notification for all users with a specific role
     * 
     * @param string $role User role
     * @param string $title Notification title
     * @param string $message Notification message
     * @param string $type Notification type (optional)
     * @param string $link Notification link (optional)
     * @return int Number of notifications created
     */
    public function createForRole($role, $title, $message, $type = null, $link = null) {
        try {
            // Get all users with the specified role
            $sql = "SELECT account_id FROM account WHERE user_type = ?";
            $users = $this->db->getRecords($sql, [$role]);
            
            if (!$users) {
                return 0;
            }
            
            $user_ids = array_column($users, 'account_id');
            return $this->createMultiple($user_ids, $title, $message, $type, $link);
        } catch (Exception $e) {
            error_log("Failed to create notifications for role: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Create notification for all users
     * 
     * @param string $title Notification title
     * @param string $message Notification message
     * @param string $type Notification type (optional)
     * @param string $link Notification link (optional)
     * @return int Number of notifications created
     */
    public function createForAll($title, $message, $type = null, $link = null) {
        try {
            // Get all user IDs
            $sql = "SELECT account_id FROM account WHERE is_active = 1";
            $users = $this->db->getRecords($sql);
            
            if (!$users) {
                return 0;
            }
            
            $user_ids = array_column($users, 'account_id');
            return $this->createMultiple($user_ids, $title, $message, $type, $link);
        } catch (Exception $e) {
            error_log("Failed to create notifications for all users: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get notifications for a user
     * 
     * @param int $user_id User ID
     * @param int $limit Maximum number of notifications to return
     * @param int $offset Offset for pagination
     * @param bool $unread_only Whether to return only unread notifications
     * @return array Notifications
     */
    public function getForUser($user_id, $limit = 10, $offset = 0, $unread_only = false) {
        try {
            $params = [$user_id];
            $where = "user_id = ?";
            
            if ($unread_only) {
                $where .= " AND is_read = 0";
            }
            
            $sql = "SELECT * FROM notifications 
                    WHERE $where 
                    ORDER BY created_at DESC 
                    LIMIT $offset, $limit";
            
            return $this->db->getRecords($sql, $params);
        } catch (Exception $e) {
            error_log("Failed to get notifications for user: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get unread count for a user
     * 
     * @param int $user_id User ID
     * @return int Number of unread notifications
     */
    public function getUnreadCount($user_id) {
        try {
            $sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0";
            $result = $this->db->getRecord($sql, [$user_id]);
            return $result ? $result['count'] : 0;
        } catch (Exception $e) {
            error_log("Failed to get unread count: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Mark notification as read
     * 
     * @param int $notification_id Notification ID
     * @param int $user_id User ID (for security)
     * @return bool True on success, false on failure
     */
    public function markAsRead($notification_id, $user_id) {
        try {
            $sql = "UPDATE notifications SET is_read = 1 
                    WHERE notification_id = ? AND user_id = ?";
            $this->db->query($sql, [$notification_id, $user_id]);
            return true;
        } catch (Exception $e) {
            error_log("Failed to mark notification as read: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Mark all notifications as read for a user
     * 
     * @param int $user_id User ID
     * @return bool True on success, false on failure
     */
    public function markAllAsRead($user_id) {
        try {
            $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";
            $this->db->query($sql, [$user_id]);
            return true;
        } catch (Exception $e) {
            error_log("Failed to mark all notifications as read: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete notification
     * 
     * @param int $notification_id Notification ID
     * @param int $user_id User ID (for security)
     * @return bool True on success, false on failure
     */
    public function delete($notification_id, $user_id) {
        try {
            $sql = "DELETE FROM notifications 
                    WHERE notification_id = ? AND user_id = ?";
            $this->db->query($sql, [$notification_id, $user_id]);
            return true;
        } catch (Exception $e) {
            error_log("Failed to delete notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete all notifications for a user
     * 
     * @param int $user_id User ID
     * @return bool True on success, false on failure
     */
    public function deleteAll($user_id) {
        try {
            $sql = "DELETE FROM notifications WHERE user_id = ?";
            $this->db->query($sql, [$user_id]);
            return true;
        } catch (Exception $e) {
            error_log("Failed to delete all notifications: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Clean up old notifications
     * 
     * @param int $days Number of days to keep notifications
     * @return int Number of notifications deleted
     */
    public function cleanupOld($days = 30) {
        try {
            $sql = "DELETE FROM notifications 
                    WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
            $stmt = $this->db->query($sql, [$days]);
            return $stmt->rowCount();
        } catch (Exception $e) {
            error_log("Failed to clean up old notifications: " . $e->getMessage());
            return 0;
        }
    }
}
?>