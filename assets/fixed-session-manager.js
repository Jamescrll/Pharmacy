// Fixed Session Management JavaScript
class FixedSessionManager {
    constructor() {
        this.keepAliveInterval = null;
        this.lastActivity = Date.now();
        this.sessionTimeout = 28800000; // 8 hours in milliseconds
        this.keepAliveFrequency = 300000; // 5 minutes (more frequent)
        this.warningTime = 600000; // Show warning 10 minutes before expiry
        this.isActive = true;
        
        this.init();
    }
    
    init() {
        // Start the keep-alive mechanism
        this.startKeepAlive();
        
        // Track user activity
        this.trackActivity();
        
        // Handle authentication errors in AJAX responses
        this.setupAjaxErrorHandling();
        
        // Setup warning system
        this.setupWarningSystem();
    }
    
    startKeepAlive() {
        this.keepAliveInterval = setInterval(() => {
            if (this.isActive) {
                this.sendKeepAlive();
            }
        }, this.keepAliveFrequency);
    }
    
    sendKeepAlive() {
        fetch(window.location.origin + '/pharmacy_system/includes/fixed_session_manager.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=keep_alive'
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                console.log('Session kept alive. Time remaining:', data.time_remaining, 'seconds');
                this.handleSessionStatus(data.time_remaining);
            } else {
                console.warn('Session keep-alive failed:', data.message);
                this.handleSessionExpired();
            }
        })
        .catch(error => {
            console.error('Session keep-alive error:', error);
        });
    }
    
    handleSessionStatus(timeRemaining) {
        // Show warning if session is about to expire
        if (timeRemaining <= 600 && timeRemaining > 0) { // 10 minutes warning
            this.showSessionWarning(timeRemaining);
        }
    }
    
    showSessionWarning(timeRemaining) {
        // Remove existing warnings
        const existingWarning = document.getElementById('session-warning');
        if (existingWarning) {
            existingWarning.remove();
        }
        
        const minutes = Math.floor(timeRemaining / 60);
        const warning = document.createElement('div');
        warning.id = 'session-warning';
        warning.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: #ffeb3b;
            color: #333;
            padding: 15px;
            border-radius: 5px;
            border: 2px solid #ffc107;
            z-index: 10000;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            max-width: 300px;
        `;
        warning.innerHTML = `
            <strong>⚠️ Session Warning</strong><br>
            Your session will expire in ${minutes} minutes.<br>
            <button onclick="sessionManager.extendSession()" style="background: #007bff; color: white; border: none; padding: 5px 10px; border-radius: 3px; margin-top: 5px; cursor: pointer;">
                Continue Session
            </button>
        `;
        document.body.appendChild(warning);
        
        // Auto-remove warning after 30 seconds
        setTimeout(() => {
            if (document.getElementById('session-warning')) {
                document.getElementById('session-warning').remove();
            }
        }, 30000);
    }
    
    extendSession() {
        this.sendKeepAlive();
        const warning = document.getElementById('session-warning');
        if (warning) {
            warning.remove();
        }
    }
    
    handleSessionExpired() {
        this.isActive = false;
        if (this.keepAliveInterval) {
            clearInterval(this.keepAliveInterval);
        }
        
        // Show session expired message
        alert('Your session has expired. You will be redirected to the login page.');
        window.location.href = window.location.origin + '/pharmacy_system/authentication/login.php?session_expired=1';
    }
    
    trackActivity() {
        const events = ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart', 'click'];
        
        events.forEach(event => {
            document.addEventListener(event, () => {
                this.lastActivity = Date.now();
            }, true);
        });
    }
    
    setupWarningSystem() {
        // Check session status periodically
        setInterval(() => {
            if (this.isActive) {
                this.checkSessionStatus();
            }
        }, 60000); // Check every minute
    }
    
    checkSessionStatus() {
        fetch(window.location.origin + '/pharmacy_system/includes/fixed_session_manager.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=check_status'
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                this.handleSessionStatus(data.time_remaining);
            } else {
                this.handleSessionExpired();
            }
        })
        .catch(error => {
            console.error('Session status check error:', error);
        });
    }
    
    setupAjaxErrorHandling() {
        // Override fetch to handle authentication errors
        const originalFetch = window.fetch;
        window.fetch = function(...args) {
            return originalFetch.apply(this, args)
                .then(response => {
                    // Check if response indicates authentication failure
                    if (response.status === 401 || 
                        (response.headers.get('content-type') && 
                         response.headers.get('content-type').includes('text/html') && 
                         response.url.includes('login.php'))) {
                        sessionManager.handleSessionExpired();
                        return Promise.reject('Authentication required');
                    }
                    return response;
                })
                .catch(error => {
                    if (error === 'Authentication required') {
                        throw error;
                    }
                    return Promise.reject(error);
                });
        };
        
        // Override XMLHttpRequest for older AJAX implementations
        const originalXHROpen = XMLHttpRequest.prototype.open;
        const originalXHRSend = XMLHttpRequest.prototype.send;
        
        XMLHttpRequest.prototype.open = function(method, url, ...args) {
            this._url = url;
            return originalXHROpen.apply(this, [method, url, ...args]);
        };
        
        XMLHttpRequest.prototype.send = function(...args) {
            this.addEventListener('readystatechange', function() {
                if (this.readyState === 4) {
                    // Check for authentication errors
                    if (this.status === 401 || 
                        (this.responseText && this.responseText.includes('Authentication required'))) {
                        sessionManager.handleSessionExpired();
                    }
                }
            });
            
            return originalXHRSend.apply(this, args);
        };
    }
}

// Initialize the session manager when the page loads
let sessionManager;
document.addEventListener('DOMContentLoaded', function() {
    sessionManager = new FixedSessionManager();
});

// Fallback if DOMContentLoaded already fired
if (document.readyState === 'loading') {
    // Do nothing, DOMContentLoaded will fire
} else {
    sessionManager = new FixedSessionManager();
}