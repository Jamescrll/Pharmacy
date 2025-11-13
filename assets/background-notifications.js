/**
 * Background Notification System for Order Ready Alerts
 * Plays sound and shows notifications even when user is on other pages
 */

class BackgroundNotificationSystem {
    constructor() {
        this.checkInterval = 30000; // Check every 30 seconds
        this.notifiedOrders = new Set();
        this.isActive = false;
        this.intervalId = null;
        
        // Load previously notified orders from localStorage
        const stored = localStorage.getItem('notified_orders');
        if (stored) {
            try {
                const orders = JSON.parse(stored);
                this.notifiedOrders = new Set(orders);
            } catch (e) {
                console.log('Could not load stored notifications');
            }
        }
        
        this.init();
    }
    
    init() {
        // Request notification permission
        this.requestNotificationPermission();
        
        // Enable audio context on user interaction
        this.enableAudioContext();
        
        // Initial badge count check
        this.checkForReadyOrders();
        
        // Start background checking
        this.startBackgroundCheck();
        
        // Clean up old notifications daily
        this.cleanupOldNotifications();
    }
    
    enableAudioContext() {
        // Modern browsers require user interaction to enable audio
        const enableAudio = () => {
            try {
                const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                if (audioContext.state === 'suspended') {
                    audioContext.resume().then(() => {
                        console.log('🔊 Audio context enabled for notifications');
                    });
                }
            } catch (e) {
                console.log('Audio context setup failed:', e);
            }
            
            // Remove event listeners after first interaction
            document.removeEventListener('click', enableAudio);
            document.removeEventListener('keydown', enableAudio);
            document.removeEventListener('touchstart', enableAudio);
        };
        
        // Add listeners for user interaction
        document.addEventListener('click', enableAudio);
        document.addEventListener('keydown', enableAudio);  
        document.addEventListener('touchstart', enableAudio);
    }
    
    requestNotificationPermission() {
        if ("Notification" in window && Notification.permission === "default") {
            Notification.requestPermission().then(permission => {
                if (permission === "granted") {
                    console.log("Background notifications enabled");
                }
            });
        }
    }
    
    startBackgroundCheck() {
        if (this.intervalId) {
            clearInterval(this.intervalId);
        }
        
        // Immediate check
        this.checkForReadyOrders();
        
        // Set up interval
        this.intervalId = setInterval(() => {
            this.checkForReadyOrders();
        }, this.checkInterval);
        
        this.isActive = true;
    }
    
    stopBackgroundCheck() {
        if (this.intervalId) {
            clearInterval(this.intervalId);
            this.intervalId = null;
        }
        this.isActive = false;
    }
    
    async checkForReadyOrders() {
        try {
            const response = await fetch('/pharmacy_system/api/check_ready_orders.php');
            const data = await response.json();
            
            if (data.success) {
                // Update notification badge with total ready orders count
                const readyCount = data.total_ready_count || 0;
                console.log(`📊 Badge Update: ${readyCount} orders ready for pickup`);
                this.updateNotificationBadge(readyCount);
                
                // Handle recent ready orders for notifications
                if (data.ready_orders && data.ready_orders.length > 0) {
                    console.log(`🔔 New ready orders: ${data.ready_orders.length}`);
                    data.ready_orders.forEach(order => {
                        this.handleReadyOrder(order);
                    });
                }
            } else {
                console.log('❌ API check failed:', data.message || 'Unknown error');
                // API failed, hide badge
                this.updateNotificationBadge(0);
            }
            
            // Also check for expired orders that need auto-cancellation
            this.checkExpiredOrders();
            
        } catch (error) {
            console.log('Background check failed:', error);
        }
    }
    
    async checkExpiredOrders() {
        try {
            const response = await fetch('/pharmacy_system/api/auto_cancel_expired_orders.php');
            const result = await response.text();
            
            if (result && result.includes('Auto-cancelled')) {
                console.log('Auto-cancellation executed:', result);
                // Refresh the page if we're on my_orders.php and orders were cancelled
                if (window.location.pathname.includes('my_orders.php')) {
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                }
            }
        } catch (error) {
            console.log('Auto-cancellation check failed:', error);
        }
    }
    
    handleReadyOrder(order) {
        const orderId = order.id.toString();
        
        // Check if we've already notified about this order
        if (this.notifiedOrders.has(orderId)) {
            return;
        }
        
        // Add to notified list
        this.notifiedOrders.add(orderId);
        this.saveNotifiedOrders();
        
        // Show notification and play sound
        this.showNotification(order);
        this.playNotificationSound();
        
        // Show visual alert if on a pharmacy page
        this.showVisualAlert(order);
    }
    
    showNotification(order) {
        if ("Notification" in window && Notification.permission === "granted") {
            const notification = new Notification("🎉 Order Ready for Pickup!", {
                body: `Your order #${order.order_number || order.id} is ready for pickup at the pharmacy!`,
                icon: "/pharmacy_system/assets/images/pharmacy-icon.png",
                tag: `order-${order.id}`,
                requireInteraction: true,
                vibrate: [200, 100, 200]
            });

            notification.onclick = () => {
                window.focus();
                // Try to navigate to orders page
                if (window.location.pathname.includes('pharmacy_system')) {
                    window.location.href = '/pharmacy_system/customer/my_orders.php';
                }
                notification.close();
            };

            // Auto-close after 15 seconds
            setTimeout(() => {
                notification.close();
            }, 15000);
        }
    }
    
    playNotificationSound() {
        console.log('🔊 Attempting to play notification sound...');
        
        // Try multiple methods to play sound
        try {
            this.playWebAudioSound();
            console.log('✅ Web Audio sound attempted');
        } catch (e) {
            console.log('❌ Web Audio failed:', e);
        }
        
        try {
            this.playHTMLAudioSound();
            console.log('✅ HTML Audio sound attempted');
        } catch (e) {
            console.log('❌ HTML Audio failed:', e);
        }
    }
    
    playWebAudioSound() {
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            
            // Resume audio context if suspended
            if (audioContext.state === 'suspended') {
                audioContext.resume().then(() => {
                    this.createNotificationBeep(audioContext);
                });
            } else {
                this.createNotificationBeep(audioContext);
            }
        } catch (error) {
            console.log('Web Audio API not supported:', error);
        }
    }
    
    createNotificationBeep(audioContext) {
        try {
            // Create a louder, more attention-grabbing notification sound
            const oscillator1 = audioContext.createOscillator();
            const oscillator2 = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator1.connect(gainNode);
            oscillator2.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            // Louder bell-like sound with multiple beeps
            oscillator1.type = 'sine';
            oscillator2.type = 'sine';
            
            // First beep (louder and higher pitch)
            oscillator1.frequency.setValueAtTime(800, audioContext.currentTime); // Higher pitch
            oscillator2.frequency.setValueAtTime(1000, audioContext.currentTime); // Even higher
            
            // Second beep
            oscillator1.frequency.setValueAtTime(900, audioContext.currentTime + 0.2);
            oscillator2.frequency.setValueAtTime(1100, audioContext.currentTime + 0.2);
            
            // Third beep
            oscillator1.frequency.setValueAtTime(1000, audioContext.currentTime + 0.4);
            oscillator2.frequency.setValueAtTime(1200, audioContext.currentTime + 0.4);
            
            // Volume settings - much louder
            gainNode.gain.setValueAtTime(0.9, audioContext.currentTime); // Maximum safe volume
            gainNode.gain.exponentialRampToValueAtTime(0.1, audioContext.currentTime + 0.6);
            
            oscillator1.start(audioContext.currentTime);
            oscillator2.start(audioContext.currentTime);
            oscillator1.stop(audioContext.currentTime + 0.6);
            oscillator2.stop(audioContext.currentTime + 0.6);
            
            console.log('🔊 Web Audio notification beep played');
            
        } catch (e) {
            console.log('Web Audio API failed:', e);
        }
    }
    
    playHTMLAudioSound() {
        try {
            // Create multiple short beep sounds using HTML Audio
            const playBeep = (frequency, duration, delay = 0) => {
                setTimeout(() => {
                    // Use Web Audio API to create beep since HTML5 audio data URIs can be unreliable
                    try {
                        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                        const oscillator = audioContext.createOscillator();
                        const gainNode = audioContext.createGain();
                        
                        oscillator.connect(gainNode);
                        gainNode.connect(audioContext.destination);
                        
                        oscillator.frequency.value = frequency;
                        oscillator.type = 'square';
                        
                        gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                        gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + duration);
                        
                        oscillator.start(audioContext.currentTime);
                        oscillator.stop(audioContext.currentTime + duration);
                    } catch (e) {
                        console.log('Fallback beep failed:', e);
                    }
                }, delay);
            };
            
            // Play notification sequence: beep-beep-beep
            playBeep(800, 0.1, 0);
            playBeep(1000, 0.1, 150);
            playBeep(800, 0.15, 300);
            
            console.log('🔊 HTML Audio notification sequence played');
            
        } catch (e) {
            console.log('HTML Audio fallback failed:', e);
        }
    }
    
    showVisualAlert(order) {
        // Show visual alert only if we're on a pharmacy system page
        if (window.location.pathname.includes('pharmacy_system')) {
            const alertDiv = document.createElement('div');
            alertDiv.className = 'background-notification-alert';
            alertDiv.innerHTML = `
                <div class="alert-content">
                    <i class="fas fa-bell"></i>
                    <span>Order #${order.order_number || order.id} is ready for pickup!</span>
                    <button onclick="this.parentElement.parentElement.remove()">×</button>
                </div>
            `;
            
            // Add CSS if not exists
            if (!document.getElementById('background-notification-styles')) {
                const styles = document.createElement('style');
                styles.id = 'background-notification-styles';
                styles.textContent = `
                    .background-notification-alert {
                        position: fixed;
                        top: 20px;
                        right: 20px;
                        z-index: 10000;
                        animation: slideInRight 0.5s ease-out;
                    }
                    .background-notification-alert .alert-content {
                        background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
                        border: 2px solid #16a34a;
                        border-radius: 8px;
                        padding: 15px 20px;
                        box-shadow: 0 4px 12px rgba(22, 163, 74, 0.2);
                        display: flex;
                        align-items: center;
                        gap: 10px;
                        font-weight: bold;
                        color: #000;
                        min-width: 300px;
                    }
                    .background-notification-alert i {
                        color: #16a34a;
                        font-size: 1.2rem;
                    }
                    .background-notification-alert button {
                        background: none;
                        border: none;
                        font-size: 1.5rem;
                        cursor: pointer;
                        color: #666;
                        margin-left: auto;
                    }
                    @keyframes slideInRight {
                        from { transform: translateX(100%); opacity: 0; }
                        to { transform: translateX(0); opacity: 1; }
                    }
                    @media (max-width: 480px) {
                        .background-notification-alert {
                            top: 10px;
                            right: 10px;
                            left: 10px;
                        }
                        .background-notification-alert .alert-content {
                            min-width: auto;
                            padding: 12px 15px;
                            font-size: 0.9rem;
                        }
                    }
                `;
                document.head.appendChild(styles);
            }
            
            document.body.appendChild(alertDiv);
            
            // Auto-remove after 8 seconds
            setTimeout(() => {
                if (alertDiv.parentElement) {
                    alertDiv.remove();
                }
            }, 8000);
        }
    }
    
    saveNotifiedOrders() {
        try {
            // Keep only recent notifications (last 24 hours worth)
            const recentOrders = Array.from(this.notifiedOrders).slice(-50);
            localStorage.setItem('notified_orders', JSON.stringify(recentOrders));
        } catch (e) {
            console.log('Could not save notifications');
        }
    }
    
    updateNotificationBadge(count) {
        const badge = document.getElementById('ordersNotificationBadge');
        if (badge) {
            console.log(`🏷️ Updating badge: ${count} ready orders`);
            
            // Always show badge if there are ready orders (regardless of visits)
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : count.toString();
                badge.style.display = 'inline-flex';
                badge.classList.add('active');
                badge.classList.remove('hidden');
                
                // Add title attribute for accessibility
                badge.setAttribute('title', `${count} order${count > 1 ? 's' : ''} ready for pickup`);
                
                console.log(`✅ Badge shown with count: ${badge.textContent}`);
            } else {
                // Multiple ways to ensure badge is hidden
                badge.style.display = 'none';
                badge.style.visibility = 'hidden';
                badge.classList.add('hidden');
                badge.classList.remove('active');
                badge.textContent = '0';
                
                console.log('❌ Badge completely hidden - no ready orders');
            }
        } else {
            console.log('⚠️ Badge element not found!');
        }
    }
    
    cleanupOldNotifications() {
        // Clear very old notifications from localStorage
        const cleanupKey = 'last_notification_cleanup';
        const lastCleanup = localStorage.getItem(cleanupKey);
        const now = Date.now();
        
        if (!lastCleanup || (now - parseInt(lastCleanup)) > 86400000) { // 24 hours
            localStorage.removeItem('notified_orders');
            localStorage.setItem(cleanupKey, now.toString());
            this.notifiedOrders.clear();
        }
    }
    
    // Public methods
    pause() {
        this.stopBackgroundCheck();
    }
    
    resume() {
        this.startBackgroundCheck();
    }
    
    destroy() {
        this.stopBackgroundCheck();
    }
}

// Global instance
let backgroundNotifications = null;

// Auto-initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Only start if we're on a pharmacy system page and user seems to be logged in
    if (window.location.pathname.includes('pharmacy_system') && 
        (document.body.classList.contains('logged-in') || 
         document.querySelector('.user-info') || 
         window.location.pathname.includes('customer/'))) {
        
        console.log('🎵 Initializing background notifications on customer page:', window.location.pathname);
        backgroundNotifications = new BackgroundNotificationSystem();
        
        // Make it globally accessible for testing
        window.backgroundNotifications = backgroundNotifications;
        
        // Pause when page is hidden, resume when visible
        document.addEventListener('visibilitychange', function() {
            if (backgroundNotifications) {
                if (document.hidden) {
                    // Keep running in background for notifications
                    console.log('Page hidden - notifications continue in background');
                } else {
                    // Page visible again, ensure notifications are active
                    if (!backgroundNotifications.isActive) {
                        backgroundNotifications.resume();
                    }
                }
            }
        });
    }
});

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (backgroundNotifications) {
        backgroundNotifications.destroy();
    }
});