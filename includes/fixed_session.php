<?php
// Fixed session manager for refresh issue
if (session_status() == PHP_SESSION_NONE) {
    // Clear any existing session settings that might cause issues
    ini_set('session.use_cookies', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_httponly', 1);
    
    // Set session directory to a known writable location
    $session_dir = $_SERVER['DOCUMENT_ROOT'] . '/pharmacy_system/sessions';
    if (!is_dir($session_dir)) {
        mkdir($session_dir, 0777, true);
    }
    session_save_path($session_dir);
    
    // Configure session for better persistence
    ini_set('session.gc_maxlifetime', 86400); // 24 hours
    ini_set('session.cookie_lifetime', 0); // Browser session
    ini_set('session.gc_probability', 0); // Disable automatic cleanup
    
    // Set cookie parameters for the entire pharmacy_system directory
    session_set_cookie_params(0, '/pharmacy_system/', '', false, true);
    
    session_start();
}

// Always ensure we have activity tracking
if (!isset($_SESSION['last_activity'])) {
    $_SESSION['last_activity'] = time();
}
$_SESSION['last_activity'] = time();

/**
 * Simple authentication check
 */
function fixed_auth_check($required_role) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $required_role) {
        $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];
        $redirect_url = $base_url . "/pharmacy_system/authentication/login.php";
        header("Location: " . $redirect_url);
        exit();
    }
}

// Handle AJAX session keepalive requests
if (isset($_POST['action']) && $_POST['action'] === 'keep_alive') {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'time' => time(), 'session_id' => session_id()]);
    exit();
}
?>