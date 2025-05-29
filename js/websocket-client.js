/**
 * WebSocket Client for Real-time Notifications
 * 
 * This script implements a WebSocket client for real-time notifications.
 * It connects to the WebSocket server and handles incoming notifications.
 */

class WebSocketNotificationClient {
    /**
     * Constructor
     * 
     * @param {Object} options Configuration options
     */
    constructor(options = {}) {
        // Default configuration
        this.config = {
            serverUrl: options.serverUrl || 'ws://localhost:8080',
            reconnectInterval: options.reconnectInterval || 5000,
            heartbeatInterval: options.heartbeatInterval || 30000,
            debug: options.debug !== undefined ? options.debug : true,
            onNotification: options.onNotification || this.defaultNotificationHandler,
            onConnect: options.onConnect || this.defaultConnectHandler,
            onDisconnect: options.onDisconnect || this.defaultDisconnectHandler,
            onError: options.onError || this.defaultErrorHandler
        };

        // State
        this.socket = null;
        this.connected = false;
        this.authenticated = false;
        this.reconnecting = false;
        this.heartbeatTimer = null;
        this.reconnectTimer = null;
        this.userId = null;
        this.token = null;

        // Bind methods
        this.connect = this.connect.bind(this);
        this.disconnect = this.disconnect.bind(this);
        this.reconnect = this.reconnect.bind(this);
        this.sendHeartbeat = this.sendHeartbeat.bind(this);
        this.handleMessage = this.handleMessage.bind(this);
        this.authenticate = this.authenticate.bind(this);
        this.send = this.send.bind(this);
    }

    /**
     * Connect to WebSocket server
     */
    connect() {
        if (this.socket && (this.socket.readyState === WebSocket.OPEN || this.socket.readyState === WebSocket.CONNECTING)) {
            this.log('Already connected or connecting');
            return;
        }

        this.log('Connecting to WebSocket server...');

        try {
            this.socket = new WebSocket(this.config.serverUrl);

            this.socket.onopen = () => {
                this.connected = true;
                this.reconnecting = false;
                this.log('Connected to WebSocket server');
                
                // Clear reconnect timer
                if (this.reconnectTimer) {
                    clearTimeout(this.reconnectTimer);
                    this.reconnectTimer = null;
                }

                // Start heartbeat
                this.startHeartbeat();

                // Authenticate if user ID and token are available
                if (this.userId && this.token) {
                    this.authenticate(this.userId, this.token);
                }

                // Call onConnect callback
                this.config.onConnect();
            };

            this.socket.onmessage = (event) => {
                this.handleMessage(event);
            };

            this.socket.onclose = () => {
                this.connected = false;
                this.authenticated = false;
                this.log('Disconnected from WebSocket server');
                
                // Stop heartbeat
                this.stopHeartbeat();

                // Reconnect if not intentionally disconnected
                if (!this.reconnecting) {
                    this.reconnecting = true;
                    this.reconnectTimer = setTimeout(this.reconnect, this.config.reconnectInterval);
                }

                // Call onDisconnect callback
                this.config.onDisconnect();
            };

            this.socket.onerror = (error) => {
                this.log('WebSocket error:', error);
                
                // Call onError callback
                this.config.onError(error);
            };
        } catch (error) {
            this.log('Failed to connect to WebSocket server:', error);
            
            // Reconnect on error
            if (!this.reconnecting) {
                this.reconnecting = true;
                this.reconnectTimer = setTimeout(this.reconnect, this.config.reconnectInterval);
            }

            // Call onError callback
            this.config.onError(error);
        }
    }

    /**
     * Disconnect from WebSocket server
     */
    disconnect() {
        if (!this.socket) {
            return;
        }

        this.log('Disconnecting from WebSocket server...');

        // Stop heartbeat
        this.stopHeartbeat();

        // Clear reconnect timer
        if (this.reconnectTimer) {
            clearTimeout(this.reconnectTimer);
            this.reconnectTimer = null;
        }

        // Close socket
        try {
            this.socket.close();
        } catch (error) {
            this.log('Error closing WebSocket:', error);
        }

        this.socket = null;
        this.connected = false;
        this.authenticated = false;
    }

    /**
     * Reconnect to WebSocket server
     */
    reconnect() {
        this.log('Reconnecting to WebSocket server...');
        this.connect();
    }

    /**
     * Start heartbeat
     */
    startHeartbeat() {
        this.stopHeartbeat();
        this.heartbeatTimer = setInterval(this.sendHeartbeat, this.config.heartbeatInterval);
    }

    /**
     * Stop heartbeat
     */
    stopHeartbeat() {
        if (this.heartbeatTimer) {
            clearInterval(this.heartbeatTimer);
            this.heartbeatTimer = null;
        }
    }

    /**
     * Send heartbeat
     */
    sendHeartbeat() {
        this.send({
            type: 'heartbeat',
            timestamp: Date.now()
        });
    }

    /**
     * Handle incoming message
     * 
     * @param {MessageEvent} event WebSocket message event
     */
    handleMessage(event) {
        try {
            const data = JSON.parse(event.data);
            
            this.log('Received message:', data);

            // Handle different message types
            switch (data.type) {
                case 'auth_success':
                    this.authenticated = true;
                    this.log('Authentication successful');
                    break;

                case 'auth_error':
                    this.authenticated = false;
                    this.log('Authentication failed:', data.message);
                    break;

                case 'notification':
                    this.config.onNotification(data.notification);
                    break;

                case 'notifications':
                    if (Array.isArray(data.notifications)) {
                        data.notifications.forEach(notification => {
                            this.config.onNotification(notification);
                        });
                    }
                    break;

                case 'heartbeat_response':
                    this.log('Heartbeat response received');
                    break;

                default:
                    this.log('Unknown message type:', data.type);
                    break;
            }
        } catch (error) {
            this.log('Error parsing message:', error);
        }
    }

    /**
     * Authenticate with WebSocket server
     * 
     * @param {number} userId User ID
     * @param {string} token Authentication token
     */
    authenticate(userId, token) {
        if (!this.connected) {
            this.userId = userId;
            this.token = token;
            return;
        }

        this.log('Authenticating with WebSocket server...');

        this.send({
            type: 'auth',
            user_id: userId,
            token: token
        });

        this.userId = userId;
        this.token = token;
    }

    /**
     * Send message to WebSocket server
     * 
     * @param {Object} data Message data
     */
    send(data) {
        if (!this.connected || !this.socket) {
            this.log('Cannot send message: not connected');
            return false;
        }

        try {
            this.socket.send(JSON.stringify(data));
            return true;
        } catch (error) {
            this.log('Error sending message:', error);
            return false;
        }
    }

    /**
     * Default notification handler
     * 
     * @param {Object} notification Notification data
     */
    defaultNotificationHandler(notification) {
        console.log('Notification received:', notification);
        
        // Update notification UI
        if (window.notificationSystem) {
            window.notificationSystem.addNotification(notification);
        }
    }

    /**
     * Default connect handler
     */
    defaultConnectHandler() {
        console.log('Connected to notification server');
    }

    /**
     * Default disconnect handler
     */
    defaultDisconnectHandler() {
        console.log('Disconnected from notification server');
    }

    /**
     * Default error handler
     * 
     * @param {Error} error Error object
     */
    defaultErrorHandler(error) {
        console.error('Notification server error:', error);
    }

    /**
     * Log message if debug is enabled
     * 
     * @param {string} message Message to log
     * @param {*} data Additional data to log
     */
    log(message, data) {
        if (this.config.debug) {
            if (data !== undefined) {
                console.log(`[WebSocketClient] ${message}`, data);
            } else {
                console.log(`[WebSocketClient] ${message}`);
            }
        }
    }
}

// Initialize WebSocket client when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Check if user is logged in
    const userIdElement = document.getElementById('current-user-id');
    if (!userIdElement) {
        console.log('User not logged in, WebSocket client not initialized');
        return;
    }

    const userId = userIdElement.value;
    const token = document.getElementById('websocket-token').value;

    if (!userId || !token) {
        console.log('User ID or token not available, WebSocket client not initialized');
        return;
    }

    // Create WebSocket client
    window.webSocketClient = new WebSocketNotificationClient({
        serverUrl: 'ws://' + window.location.hostname + ':8080',
        onNotification: function(notification) {
            // Update notification UI
            if (window.notificationSystem) {
                window.notificationSystem.addNotification(notification);
            }

            // Show desktop notification if enabled
            if (Notification.permission === 'granted' && window.notificationSystem && window.notificationSystem.config.enableDesktopNotifications) {
                const desktopNotification = new Notification(notification.title, {
                    body: notification.message,
                    icon: '/images/logo.png'
                });

                // Close after 5 seconds
                setTimeout(() => {
                    desktopNotification.close();
                }, 5000);

                // Navigate to link when clicked
                desktopNotification.onclick = function() {
                    window.focus();
                    if (notification.link) {
                        window.location.href = notification.link;
                    }
                    this.close();
                };
            }

            // Play notification sound if enabled
            if (window.notificationSystem && window.notificationSystem.config.enableSound) {
                window.notificationSystem.playNotificationSound();
            }
        }
    });

    // Connect to WebSocket server
    window.webSocketClient.connect();

    // Authenticate with WebSocket server
    window.webSocketClient.authenticate(userId, token);
});