<?php
/**
 * WebSocket Server for Real-time Notifications
 * 
 * This script implements a WebSocket server for real-time notifications.
 * It uses Ratchet, a PHP WebSocket library.
 * 
 * To run this server: php server.php
 */

// Include Composer autoloader (you'll need to install Ratchet via Composer)
// composer require cboden/ratchet
require dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/includes/config.php';

use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;
use Ratchet\ConnectionInterface;
use Ratchet\MessageComponentInterface;

/**
 * Notification WebSocket Server
 */
class NotificationServer implements MessageComponentInterface {
    protected $clients;
    protected $userConnections;
    protected $db;

    /**
     * Constructor
     */
    public function __construct() {
        $this->clients = new \SplObjectStorage;
        $this->userConnections = [];
        
        // Connect to database
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $this->db = new \PDO($dsn, DB_USER, DB_PASS);
            $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            echo "Database connected successfully\n";
        } catch (\PDOException $e) {
            echo "Database connection failed: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Handle new connection
     * 
     * @param ConnectionInterface $conn Connection object
     */
    public function onOpen(ConnectionInterface $conn) {
        // Store the new connection
        $this->clients->attach($conn);
        
        echo "New connection! ({$conn->resourceId})\n";
    }

    /**
     * Handle message from client
     * 
     * @param ConnectionInterface $from Connection object
     * @param string $msg Message from client
     */
    public function onMessage(ConnectionInterface $from, $msg) {
        $data = json_decode($msg, true);
        
        // Handle authentication
        if (isset($data['type']) && $data['type'] === 'auth') {
            if (isset($data['user_id']) && isset($data['token'])) {
                // Verify token (you should implement a more secure verification)
                if ($this->verifyToken($data['user_id'], $data['token'])) {
                    // Store user connection
                    $this->userConnections[$data['user_id']] = $from;
                    echo "User {$data['user_id']} authenticated\n";
                    
                    // Send confirmation
                    $from->send(json_encode([
                        'type' => 'auth_success',
                        'message' => 'Authentication successful'
                    ]));
                    
                    // Send any pending notifications
                    $this->sendPendingNotifications($data['user_id']);
                } else {
                    // Invalid token
                    $from->send(json_encode([
                        'type' => 'auth_error',
                        'message' => 'Authentication failed'
                    ]));
                }
            }
        }
        // Handle other message types
        else if (isset($data['type']) && $data['type'] === 'heartbeat') {
            // Respond to heartbeat
            $from->send(json_encode([
                'type' => 'heartbeat_response',
                'timestamp' => time()
            ]));
        }
    }

    /**
     * Handle connection close
     * 
     * @param ConnectionInterface $conn Connection object
     */
    public function onClose(ConnectionInterface $conn) {
        // Remove connection
        $this->clients->detach($conn);
        
        // Remove from user connections
        foreach ($this->userConnections as $userId => $connection) {
            if ($connection === $conn) {
                unset($this->userConnections[$userId]);
                echo "User $userId disconnected\n";
                break;
            }
        }
        
        echo "Connection {$conn->resourceId} has disconnected\n";
    }

    /**
     * Handle error
     * 
     * @param ConnectionInterface $conn Connection object
     * @param \Exception $e Exception object
     */
    public function onError(ConnectionInterface $conn, \Exception $e) {
        echo "An error has occurred: {$e->getMessage()}\n";
        
        $conn->close();
    }

    /**
     * Verify authentication token
     * 
     * @param int $userId User ID
     * @param string $token Authentication token
     * @return bool True if token is valid
     */
    protected function verifyToken($userId, $token) {
        try {
            // Check if token exists in database
            $stmt = $this->db->prepare("SELECT * FROM websocket_tokens WHERE user_id = ? AND token = ? AND expires > NOW()");
            $stmt->execute([$userId, $token]);
            
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            echo "Token verification failed: " . $e->getMessage() . "\n";
            return false;
        }
    }

    /**
     * Send pending notifications to user
     * 
     * @param int $userId User ID
     */
    protected function sendPendingNotifications($userId) {
        try {
            // Get unread notifications
            $stmt = $this->db->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 10");
            $stmt->execute([$userId]);
            $notifications = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            if (!empty($notifications)) {
                // Send notifications
                $this->userConnections[$userId]->send(json_encode([
                    'type' => 'notifications',
                    'notifications' => $notifications
                ]));
                
                echo "Sent " . count($notifications) . " pending notifications to user $userId\n";
            }
        } catch (\PDOException $e) {
            echo "Failed to send pending notifications: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Send notification to user
     * 
     * @param int $userId User ID
     * @param array $notification Notification data
     */
    public function sendNotification($userId, $notification) {
        // Check if user is connected
        if (isset($this->userConnections[$userId])) {
            // Send notification
            $this->userConnections[$userId]->send(json_encode([
                'type' => 'notification',
                'notification' => $notification
            ]));
            
            echo "Sent notification to user $userId\n";
            return true;
        }
        
        return false;
    }

    /**
     * Send notification to all users
     * 
     * @param array $notification Notification data
     */
    public function broadcastNotification($notification) {
        foreach ($this->clients as $client) {
            $client->send(json_encode([
                'type' => 'notification',
                'notification' => $notification
            ]));
        }
        
        echo "Broadcast notification to all users\n";
    }
}

// Create WebSocket server
$server = IoServer::factory(
    new HttpServer(
        new WsServer(
            new NotificationServer()
        )
    ),
    8080 // WebSocket port
);

echo "WebSocket server started on port 8080\n";

// Run the server
$server->run();
?>