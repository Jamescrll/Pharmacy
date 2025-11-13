<?php
// Fixed session manager with proper timeout configuration
class FixedSessionManager {
    private static $instance = null;
    private $sessionTimeout = 28800; // 8 hours
    private $regenerationInterval = 1800; // 30 minutes
    
    private function __construct() {
        $this->initializeSession();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function initializeSession() {
        // Only start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            // CRITICAL: Set these BEFORE session_start()
            ini_set('session.gc_maxlifetime', $this->sessionTimeout);
            ini_set('session.cookie_lifetime', 0); // Session cookie
            ini_set('session.gc_probability', 1);
            ini_set('session.gc_divisor', 100);
            ini_set('session.use_strict_mode', 1);
            
            // Set custom session save handler to prevent garbage collection issues
            $session_path = __DIR__ . '/../sessions';
            if (!is_dir($session_path)) {
                mkdir($session_path, 0755, true);
            }
            session_save_path($session_path);
            
            // Start session
            session_start();
            
            // Initialize session variables if not set
            if (!isset($_SESSION['initialized'])) {
                $_SESSION['initialized'] = true;
                $_SESSION['start_time'] = time();
                $_SESSION['last_activity'] = time();
                $_SESSION['last_regeneration'] = time();
                $_SESSION['session_timeout'] = $this->sessionTimeout;
            }
            
            // Check and handle session timeout using our own logic
            $this->checkSessionTimeout();
            
            // Regenerate session ID periodically
            $this->handleSessionRegeneration();
            
            // Update last activity
            $_SESSION['last_activity'] = time();
        }
    }
    
    private function checkSessionTimeout() {
        if (isset($_SESSION['last_activity'])) {
            $timeDiff = time() - $_SESSION['last_activity'];
            
            // Use our custom timeout instead of PHP's gc_maxlifetime
            if ($timeDiff > $this->sessionTimeout) {
                $this->destroySession();
                $this->redirectToLogin('Session expired due to inactivity');
            }
        }
    }
    
    private function handleSessionRegeneration() {
        if (!isset($_SESSION['last_regeneration'])) {
            $_SESSION['last_regeneration'] = time();
        } elseif (time() - $_SESSION['last_regeneration'] > $this->regenerationInterval) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
    }
    
    public function keepAlive() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['last_activity'] = time();
            return [
                'status' => 'success',
                'message' => 'Session updated',
                'time_remaining' => $this->getTimeRemaining()
            ];
        }
        return [
            'status' => 'error',
            'message' => 'Session not active'
        ];
    }
    
    public function getTimeRemaining() {
        if (isset($_SESSION['last_activity'])) {
            return max(0, $this->sessionTimeout - (time() - $_SESSION['last_activity']));
        }
        return 0;
    }
    
    public function destroySession() {
        $_SESSION = array();
        
        // Delete session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    private function redirectToLogin($reason = '') {
        $base_url = $_SERVER['REQUEST_SCHEME'] . "://" . $_SERVER['HTTP_HOST'] . "/pharmacy_system";
        $redirect_url = $base_url . "/authentication/login.php";
        
        if ($reason) {
            $redirect_url .= "?message=" . urlencode($reason);
        }
        
        header("Location: " . $redirect_url);
        exit();
    }
    
    public function requireRole($required_role, $custom_redirect = null) {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== $required_role) {
            if ($custom_redirect) {
                header("Location: " . $custom_redirect);
            } else {
                $this->redirectToLogin('Access denied');
            }
            exit();
        }
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['role']) && isset($_SESSION['user_id']);
    }
    
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    public function getRole() {
        return $_SESSION['role'] ?? null;
    }
    
    public function getName() {
        return $_SESSION['name'] ?? null;
    }
    
    public function getSessionInfo() {
        return [
            'session_id' => session_id(),
            'role' => $this->getRole(),
            'user_id' => $this->getUserId(),
            'name' => $this->getName(),
            'last_activity' => $_SESSION['last_activity'] ?? null,
            'start_time' => $_SESSION['start_time'] ?? null,
            'time_remaining' => $this->getTimeRemaining(),
            'timeout_setting' => $this->sessionTimeout
        ];
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $sessionManager = FixedSessionManager::getInstance();
    
    if ($_POST['action'] === 'keep_alive') {
        echo json_encode($sessionManager->keepAlive());
        exit();
    } elseif ($_POST['action'] === 'check_status') {
        if ($sessionManager->isLoggedIn()) {
            echo json_encode([
                'status' => 'success',
                'time_remaining' => $sessionManager->getTimeRemaining(),
                'message' => 'Session active'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Session expired'
            ]);
        }
        exit();
    }
}

// Auto-initialize session manager
$sessionManager = FixedSessionManager::getInstance();

// Legacy function for backward compatibility
function check_user_authentication($required_role, $redirect_url = null) {
    global $sessionManager;
    $sessionManager->requireRole($required_role, $redirect_url);
}
?>