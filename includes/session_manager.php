<?php
// Session management with timeout and security
if (session_status() == PHP_SESSION_NONE) {
    // Configure session parameters before starting session
    ini_set('session.gc_maxlifetime', 28800); // 8 hours instead of 2
    ini_set('session.cookie_lifetime', 0); // Session cookie (until browser closes)
    ini_set('session.gc_probability', 1);
    ini_set('session.gc_divisor', 100);
    
    session_start();
    
    // Initialize session if not set
    if (!isset($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = time();
        $_SESSION['last_regeneration'] = time();
    }
    
    // Regenerate session ID periodically for security (but less frequently)
    if (!isset($_SESSION['last_regeneration'])) {
        $_SESSION['last_regeneration'] = time();
    } elseif (time() - $_SESSION['last_regeneration'] > 1800) { // 30 minutes instead of 5
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
    
    // Check for session timeout (much more lenient)
    if (isset($_SESSION['last_activity'])) {
        $timeout = 28800; // 8 hours in seconds instead of 2
        if (time() - $_SESSION['last_activity'] > $timeout) {
            // Session has expired
            session_unset();
            session_destroy();
            header("Location: " . $_SERVER['REQUEST_SCHEME'] . "://" . $_SERVER['HTTP_HOST'] . "/pharmacy_system/authentication/login.php?timeout=1");
            exit();
        }
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
}

/**
 * Check if user is authenticated with specific role
 * @param string $required_role The role required to access the page
 * @param string $redirect_url Optional custom redirect URL
 */
function check_user_authentication($required_role, $redirect_url = null) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $required_role) {
        if ($redirect_url === null) {
            $base_url = $_SERVER['REQUEST_SCHEME'] . "://" . $_SERVER['HTTP_HOST'] . "/pharmacy_system";
            $redirect_url = $base_url . "/authentication/login.php";
        }
        header("Location: " . $redirect_url);
        exit();
    }
}

/**
 * Keep session alive - to be called via AJAX periodically
 */
function keep_session_alive() {
    $_SESSION['last_activity'] = time();
    return ['status' => 'success', 'message' => 'Session updated'];
}

// Handle AJAX session keepalive requests
if (isset($_POST['action']) && $_POST['action'] === 'keep_alive') {
    header('Content-Type: application/json');
    echo json_encode(keep_session_alive());
    exit();
}
?>