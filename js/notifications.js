/**
 * Real-time Notification System
 * 
 * This script handles real-time notifications using AJAX polling
 * and browser notifications (if supported and permitted).
 */

class NotificationSystem {
    constructor(options = {}) {
        // Default configuration
        this.config = {
            pollInterval: options.pollInterval || 30000, // 30 seconds
            notificationUrl: options.notificationUrl || 'ajax/get_notifications.php',
            markReadUrl: options.markReadUrl || 'ajax/mark_notification_read.php',
            enableSound: options.enableSound !== undefined ? options.enableSound : true,
            enableDesktopNotifications: options.enableDesktopNotifications !== undefined ? options.enableDesktopNotifications : true,
            soundFile: options.soundFile || 'sounds/notification.mp3',
            maxNotifications: options.maxNotifications || 5
        };

        // State
        this.lastNotificationId = 0;
        this.notificationCount = 0;
        this.polling = false;
        this.notificationSound = null;
        this.notificationContainer = document.getElementById('notification-container');
        this.notificationBadge = document.getElementById('notification-badge');
        this.notificationList = document.getElementById('notification-list');
        
        // Initialize
        this.init();
    }

    /**
     * Initialize the notification system
     */
    init() {
        // Initialize notification sound if enabled
        if (this.config.enableSound) {
            this.notificationSound = new Audio(this.config.soundFile);
        }

        // Request permission for desktop notifications if enabled
        if (this.config.enableDesktopNotifications && 'Notification' in window) {
            if (Notification.permission !== 'granted' && Notification.permission !== 'denied') {
                Notification.requestPermission();
            }
        }

        // Set up event listeners
        this.setupEventListeners();

        // Start polling for notifications
        this.startPolling();

        // Initial fetch of notifications
        this.fetchNotifications();

        console.log('Notification system initialized');
    }

    /**
     * Set up event listeners
     */
    setupEventListeners() {
        // Mark notification as read when clicked
        if (this.notificationList) {
            this.notificationList.addEventListener('click', (e) => {
                const target = e.target.closest('.dropdown-item[data-notification-id]');
                if (target) {
                    const notificationId = target.dataset.notificationId;
                    this.markAsRead(notificationId);
                    
                    // If the item has a link, navigate to it
                    const link = target.getAttribute('href');
                    if (link && link !== '#') {
                        window.location.href = link;
                    }
                }
            });
        }

        // Mark all as read button
        const markAllReadBtn = document.getElementById('mark-all-read');
        if (markAllReadBtn) {
            markAllReadBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.markAllAsRead();
            });
        }
    }

    /**
     * Start polling for new notifications
     */
    startPolling() {
        if (!this.polling) {
            this.polling = true;
            this.pollInterval = setInterval(() => {
                this.fetchNotifications();
            }, this.config.pollInterval);
            console.log('Notification polling started');
        }
    }

    /**
     * Stop polling for new notifications
     */
    stopPolling() {
        if (this.polling) {
            clearInterval(this.pollInterval);
            this.polling = false;
            console.log('Notification polling stopped');
        }
    }

    /**
     * Fetch notifications from the server
     */
    fetchNotifications() {
        fetch(this.config.notificationUrl + '?last_id=' + this.lastNotificationId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.updateNotifications(data.notifications);
                    this.updateNotificationCount(data.unread_count);
                } else {
                    console.error('Failed to fetch notifications:', data.message);
                }
            })
            .catch(error => {
                console.error('Error fetching notifications:', error);
            });
    }

    /**
     * Update notifications in the UI
     * @param {Array} notifications - Array of notification objects
     */
    updateNotifications(notifications) {
        if (!notifications || notifications.length === 0) {
            return;
        }

        // Update last notification ID
        if (notifications.length > 0) {
            const maxId = Math.max(...notifications.map(n => parseInt(n.notification_id)));
            if (maxId > this.lastNotificationId) {
                this.lastNotificationId = maxId;
            }
        }

        // Display new notifications
        notifications.forEach(notification => {
            this.displayNotification(notification);
        });
    }

    /**
     * Display a notification in the UI
     * @param {Object} notification - Notification object
     */
    displayNotification(notification) {
        // Add to dropdown menu
        if (this.notificationList) {
            // Create notification item
            const item = document.createElement('a');
            item.className = 'dropdown-item' + (notification.is_read ? '' : ' unread');
            item.href = notification.link || '#';
            item.dataset.notificationId = notification.notification_id;

            // Create notification content
            const content = document.createElement('div');
            content.className = 'notification-content';
            
            // Title
            const title = document.createElement('div');
            title.className = 'notification-title';
            title.textContent = notification.title;
            
            // Message
            const message = document.createElement('div');
            message.className = 'notification-message';
            message.textContent = notification.message;
            
            // Time
            const time = document.createElement('div');
            time.className = 'notification-time small text-muted';
            time.textContent = this.formatTime(notification.created_at);
            
            // Assemble content
            content.appendChild(title);
            content.appendChild(message);
            content.appendChild(time);
            item.appendChild(content);
            
            // Add to list
            this.notificationList.prepend(item);
            
            // Limit the number of notifications shown
            const items = this.notificationList.querySelectorAll('.dropdown-item');
            if (items.length > this.config.maxNotifications) {
                for (let i = this.config.maxNotifications; i < items.length; i++) {
                    items[i].remove();
                }
            }
        }

        // Show desktop notification if enabled and notification is unread
        if (!notification.is_read) {
            this.showDesktopNotification(notification);
            this.playNotificationSound();
        }
    }

    /**
     * Show desktop notification
     * @param {Object} notification - Notification object
     */
    showDesktopNotification(notification) {
        if (this.config.enableDesktopNotifications && 'Notification' in window && Notification.permission === 'granted') {
            const options = {
                body: notification.message,
                icon: '/images/logo.png'
            };
            
            const desktopNotification = new Notification(notification.title, options);
            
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
    }

    /**
     * Play notification sound
     */
    playNotificationSound() {
        if (this.config.enableSound && this.notificationSound) {
            this.notificationSound.play().catch(e => {
                console.warn('Could not play notification sound:', e);
            });
        }
    }

    /**
     * Update notification count badge
     * @param {number} count - Number of unread notifications
     */
    updateNotificationCount(count) {
        this.notificationCount = count;
        
        if (this.notificationBadge) {
            if (count > 0) {
                this.notificationBadge.textContent = count > 99 ? '99+' : count;
                this.notificationBadge.style.display = 'inline-block';
            } else {
                this.notificationBadge.style.display = 'none';
            }
        }
        
        // Update page title to show notification count
        if (count > 0) {
            document.title = `(${count}) ${document.title.replace(/^\(\d+\)\s/, '')}`;
        } else {
            document.title = document.title.replace(/^\(\d+\)\s/, '');
        }
    }

    /**
     * Mark notification as read
     * @param {number} notificationId - ID of the notification to mark as read
     */
    markAsRead(notificationId) {
        fetch(this.config.markReadUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `notification_id=${notificationId}&csrf_token=${this.getCsrfToken()}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update UI
                const item = document.querySelector(`.dropdown-item[data-notification-id="${notificationId}"]`);
                if (item) {
                    item.classList.remove('unread');
                }
                
                // Update count
                if (this.notificationCount > 0) {
                    this.updateNotificationCount(this.notificationCount - 1);
                }
            } else {
                console.error('Failed to mark notification as read:', data.message);
            }
        })
        .catch(error => {
            console.error('Error marking notification as read:', error);
        });
    }

    /**
     * Mark all notifications as read
     */
    markAllAsRead() {
        fetch(this.config.markReadUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `mark_all=1&csrf_token=${this.getCsrfToken()}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update UI
                const items = document.querySelectorAll('.dropdown-item.unread');
                items.forEach(item => {
                    item.classList.remove('unread');
                });
                
                // Update count
                this.updateNotificationCount(0);
            } else {
                console.error('Failed to mark all notifications as read:', data.message);
            }
        })
        .catch(error => {
            console.error('Error marking all notifications as read:', error);
        });
    }

    /**
     * Format timestamp
     * @param {string} timestamp - Timestamp to format
     * @returns {string} Formatted time
     */
    formatTime(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diffMs = now - date;
        const diffSec = Math.floor(diffMs / 1000);
        const diffMin = Math.floor(diffSec / 60);
        const diffHour = Math.floor(diffMin / 60);
        const diffDay = Math.floor(diffHour / 24);
        
        if (diffSec < 60) {
            return 'Just now';
        } else if (diffMin < 60) {
            return `${diffMin} minute${diffMin !== 1 ? 's' : ''} ago`;
        } else if (diffHour < 24) {
            return `${diffHour} hour${diffHour !== 1 ? 's' : ''} ago`;
        } else if (diffDay < 7) {
            return `${diffDay} day${diffDay !== 1 ? 's' : ''} ago`;
        } else {
            return date.toLocaleDateString();
        }
    }

    /**
     * Get CSRF token from meta tag
     * @returns {string} CSRF token
     */
    getCsrfToken() {
        const metaTag = document.querySelector('meta[name="csrf-token"]');
        return metaTag ? metaTag.getAttribute('content') : '';
    }
}

// Initialize notification system when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Create global notification system instance
    window.notificationSystem = new NotificationSystem({
        pollInterval: 30000, // 30 seconds
        enableSound: true,
        enableDesktopNotifications: true
    });
});