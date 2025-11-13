<?php
// Simple session manager without aggressive timeout
if (session_status() == PHP_SESSION_NONE) {
    // Ensure session directory exists and is writable
    $session_path = session_save_path();
    if (empty($session_path)) {
        $session_path = sys_get_temp_dir();
        session_save_path($session_path);
    }
    
    // Set longer session settings
    ini_set('session.gc_maxlifetime', 86400); // 24 hours
    ini_set('session.cookie_lifetime', 0); // Browser session
    ini_set('session.gc_probability', 1);
    ini_set('session.gc_divisor', 1000);
    
    // Set session cookie parameters for better persistence
    session_set_cookie_params([
        'lifetime' => 0, // Until browser closes
        'path' => '/pharmacy_system/',
        'domain' => '',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    
    session_start();
    
    // Regenerate session ID less frequently to avoid issues
    if (!isset($_SESSION['session_started'])) {
        $_SESSION['session_started'] = time();
    }
}

// Only update activity, don't check timeout aggressively
if (!isset($_SESSION['last_activity'])) {
    $_SESSION['last_activity'] = time();
}

// Update activity on each page load
$_SESSION['last_activity'] = time();

/**
 * Simple authentication check
 */
function simple_auth_check($required_role) {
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
    echo json_encode(['status' => 'success', 'time' => time()]);
    exit();
}
?>