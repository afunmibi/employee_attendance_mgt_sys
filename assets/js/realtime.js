<?php
/**
 * Real-time Features JavaScript
 */
?>

// Real-time Updates Module
const Realtime = {
    updateInterval: 30000, // 30 seconds
    dashboardInterval: null,
    notificationInterval: null,
    
    // Initialize real-time features
    init: function() {
        this.initDashboardUpdates();
        this.initNotifications();
        this.initSessionTimeout();
    },
    
    // Dashboard statistics updates
    initDashboardUpdates: function() {
        // Only run on dashboard pages
        if (document.getElementById('totalEmployees')) {
            this.dashboardInterval = setInterval(() => {
                this.updateDashboardStats();
            }, this.updateInterval);
        }
    },
    
    // Update dashboard statistics
    updateDashboardStats: function() {
        fetch(window.APP_URL + '/ajax/dashboard_stats.php')
            .then(response => response.json())
            .then(data => {
                if (data.error) return;
                
                // Update counters with animation
                this.animateValue('totalEmployees', parseInt(document.getElementById('totalEmployees').textContent), data.total_employees);
                this.animateValue('presentToday', parseInt(document.getElementById('presentToday').textContent), data.present_today);
                this.animateValue('absentToday', parseInt(document.getElementById('absentToday').textContent), data.absent_today);
                this.animateValue('leavePending', parseInt(document.getElementById('leavePending').textContent), data.leave_pending);
                
                // Show notification if new pending leaves
                const currentPending = parseInt(document.getElementById('leavePending').textContent);
                if (data.leave_pending > currentPending) {
                    this.showNotification('New Leave Request', 'You have new pending leave requests to review.');
                }
            })
            .catch(error => console.error('Dashboard update error:', error));
    },
    
    // Animate number changes
    animateValue: function(elementId, start, end) {
        if (start === end) return;
        
        const element = document.getElementById(elementId);
        if (!element) return;
        
        const duration = 1000;
        const startTime = performance.now();
        
        const animate = (currentTime) => {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            // Easing function
            const easeOutQuart = 1 - Math.pow(1 - progress, 4);
            const current = Math.floor(start + (end - start) * easeOutQuart);
            
            element.textContent = current;
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            }
        };
        
        requestAnimationFrame(animate);
    },
    
    // Notifications
    initNotifications: function() {
        // Request notification permission
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }
        
        // Check for notifications periodically
        this.notificationInterval = setInterval(() => {
            this.checkNotifications();
        }, 60000); // Check every minute
    },
    
    // Check for new notifications
    checkNotifications: function() {
        fetch(window.APP_URL + '/ajax/realtime_data.php?action=notifications')
            .then(response => response.json())
            .then(data => {
                if (data.count > 0) {
                    this.updateNotificationBadge(data.count);
                    
                    // Show browser notification for important ones
                    if (data.notifications && data.notifications.length > 0) {
                        const latest = data.notifications[0];
                        if (latest.priority === 'high') {
                            this.showBrowserNotification(latest.title, latest.message);
                        }
                    }
                }
            })
            .catch(error => console.error('Notification check error:', error));
    },
    
    // Update notification badge
    updateNotificationBadge: function(count) {
        const badge = document.getElementById('notificationCount');
        if (badge) {
            badge.textContent = count;
            badge.style.display = count > 0 ? 'inline' : 'none';
        }
    },
    
    // Show browser notification
    showBrowserNotification: function(title, message) {
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification(title, {
                body: message,
                icon: '/assets/images/logo.png'
            });
        }
    },
    
    // Show in-app notification
    showNotification: function(title, message) {
        // Use SweetAlert2 for in-app notifications
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                text: message,
                icon: 'info',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 5000,
                timerProgressBar: true
            });
        }
    },
    
    // Session timeout handling
    initSessionTimeout: function() {
        // Reset activity timer on user interaction
        const events = ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart'];
        events.forEach(event => {
            document.addEventListener(event, () => {
                this.resetSessionTimer();
            }, true);
        });
    },
    
    // Reset session timer
    resetSessionTimer: function() {
        // Send ping to server to keep session alive
        fetch(window.APP_URL + '/ajax/realtime_data.php?action=extend_session', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            }
        }).catch(() => {});
    },
    
    // Stop all intervals
    stop: function() {
        if (this.dashboardInterval) {
            clearInterval(this.dashboardInterval);
        }
        if (this.notificationInterval) {
            clearInterval(this.notificationInterval);
        }
    }
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    Realtime.init();
});

// Export for use in other scripts
window.Realtime = Realtime;
