# WebSocket Implementation for Real-time Notifications

This document provides an overview of the WebSocket implementation for real-time notifications in the Civil and Vital Event Registration System.

## Overview

The WebSocket implementation enables real-time notifications to be delivered to users without requiring page refreshes. This significantly improves the user experience by providing immediate feedback on important events.

## Components

### 1. WebSocket Server

The WebSocket server is implemented using Ratchet, a PHP WebSocket library. The server is responsible for:

- Accepting WebSocket connections from clients
- Authenticating users
- Maintaining a list of connected clients
- Sending notifications to connected clients

The server is located in `websocket/server.php` and can be started using the `websocket/start_server.bat` script.

### 2. WebSocket Client

The WebSocket client is implemented in JavaScript and is responsible for:

- Connecting to the WebSocket server
- Authenticating with the server
- Receiving notifications from the server
- Updating the UI to display notifications

The client is located in `js/websocket-client.js` and is automatically loaded on all pages.

### 3. Authentication

WebSocket connections are authenticated using tokens generated on the server. The authentication process works as follows:

1. When a user logs in, a WebSocket token is generated and stored in the database
2. The token is included in the page as a hidden input field
3. When the WebSocket client connects, it sends the token to the server
4. The server verifies the token and associates the connection with the user

The authentication code is located in `includes/websocket_auth.php`.

## Implementation Details

### Server-Side Implementation

The WebSocket server is implemented as a PHP class that implements the `MessageComponentInterface` from Ratchet. The class has the following methods:

- `onOpen`: Called when a new connection is established
- `onMessage`: Called when a message is received from a client
- `onClose`: Called when a connection is closed
- `onError`: Called when an error occurs
- `sendNotification`: Sends a notification to a specific user
- `broadcastNotification`: Sends a notification to all connected users

The server maintains a list of connected clients and their associated user IDs, allowing it to send notifications to specific users.

### Client-Side Implementation

The WebSocket client is implemented as a JavaScript class that handles the connection to the server. The class has the following methods:

- `connect`: Connects to the WebSocket server
- `disconnect`: Disconnects from the WebSocket server
- `reconnect`: Reconnects to the WebSocket server after a disconnection
- `authenticate`: Authenticates with the WebSocket server
- `handleMessage`: Handles messages received from the server
- `send`: Sends a message to the server

The client automatically reconnects if the connection is lost and maintains a heartbeat to detect disconnections.

### Authentication

WebSocket authentication is implemented using tokens stored in the database. The authentication process works as follows:

1. When a user logs in, a token is generated using `generate_websocket_token($user_id)`
2. The token is stored in the `websocket_tokens` table with an expiration time
3. The token is included in the page as a hidden input field
4. When the WebSocket client connects, it sends the token to the server
5. The server verifies the token using `verify_websocket_token($user_id, $token)`
6. If the token is valid, the connection is associated with the user

Tokens expire after 24 hours by default, and expired tokens are automatically cleaned up.

## Integration with Notification System

The WebSocket implementation is integrated with the existing notification system as follows:

1. When a notification is created using `send_notification()`, it is stored in the database
2. If the user is connected to the WebSocket server, the notification is sent immediately
3. If the user is not connected, the notification will be sent when they connect
4. The WebSocket client updates the UI to display the notification

This integration ensures that notifications are delivered in real-time when possible, but are still available when the user reconnects.

## Security Considerations

The WebSocket implementation includes several security measures:

1. Authentication using tokens stored in the database
2. Token expiration to prevent unauthorized access
3. User ID verification to ensure users can only receive their own notifications
4. HTTPS support for secure connections

## Performance Considerations

The WebSocket implementation is designed to be efficient and scalable:

1. The server maintains a minimal amount of state
2. Connections are authenticated only once
3. Heartbeats are used to detect disconnections
4. Reconnection is handled automatically

## Browser Compatibility

The WebSocket implementation is compatible with all modern browsers:

- Chrome 16+
- Firefox 11+
- Safari 7+
- Edge 12+
- Opera 12.1+

For older browsers, the system falls back to the existing polling-based notification system.

## Deployment

To deploy the WebSocket server:

1. Install the required dependencies using Composer:
   ```
   composer install
   ```

2. Start the WebSocket server:
   ```
   php websocket/server.php
   ```

3. For production environments, it is recommended to use a process manager like Supervisor to keep the server running.

## Troubleshooting

If you encounter issues with the WebSocket implementation, check the following:

1. Ensure the WebSocket server is running
2. Check the server logs for errors
3. Verify that the WebSocket port (8080) is open and accessible
4. Check the browser console for client-side errors
5. Verify that the authentication tokens are being generated correctly

## Future Enhancements

Potential future enhancements for the WebSocket implementation include:

1. Clustering support for multiple WebSocket servers
2. Integration with a message queue for better scalability
3. Support for additional message types beyond notifications
4. Enhanced security features like message encryption
5. Admin interface for monitoring WebSocket connections