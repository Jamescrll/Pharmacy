<?php
// Production environment configuration for Hostinger
date_default_timezone_set('Asia/Manila');

// Environment detection
define('ENVIRONMENT', 'development'); // Change to 'production' when deploying to Hostinger

if (ENVIRONMENT === 'production') {
    // HOSTINGER PRODUCTION SETTINGS
    // ================================
    // Update these with your actual Hostinger database credentials
    $host = "localhost"; // Hostinger DB host (usually localhost)
    $user = "u123456789_pharmacy"; // Replace with your Hostinger DB username
    $pass = "your_secure_password"; // Replace with your Hostinger DB password  
    $db = "u123456789_pharmacy_db"; // Replace with your Hostinger database name
    
    // Hide errors in production
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
    error_reporting(0);
    
    // Production email settings (use your domain email)
    define('SMTP_HOST', 'smtp.hostinger.com');
    define('SMTP_USERNAME', 'noreply@yourdomain.com'); // Change to your domain
    define('SMTP_PASSWORD', 'your_email_password'); // Your email password
    define('SMTP_PORT', 587);
    define('SMTP_SECURE', 'tls');
    
} else {
    // DEVELOPMENT SETTINGS (current XAMPP setup)
    // ==========================================
    $host = "localhost";
    $user = "root";
    $pass = "";
    $db = "capstone_db";
    
    // Show errors in development
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    error_reporting(E_ALL);
    
    // Development email settings (Gmail SMTP)
    define('SMTP_HOST', 'smtp.gmail.com');
    define('SMTP_USERNAME', 'yvetterfarmacia@gmail.com'); // Working Gmail account
    define('SMTP_PASSWORD', 'svkscuccyliocvlx'); // Working Gmail App Password
    define('SMTP_PORT', 587);
    define('SMTP_SECURE', 'tls');
    define('PHARMACY_EMAIL', 'yvetterfarmacia@gmail.com'); // Where messages will be sent
}

// Create database connection
$conn = new mysqli($host, $user, $pass, $db);

// Handle connection errors appropriately
if ($conn->connect_error) {
    if (ENVIRONMENT === 'production') {
        // Log the actual error but show generic message to users
        error_log("Database connection failed: " . $conn->connect_error);
        die("Database connection failed. Please contact support.");
    } else {
        // Show detailed error in development
        die("Connection failed: " . $conn->connect_error);
    }
}

// Set MySQL timezone
$conn->query("SET time_zone = '+08:00'");

// Additional production optimizations
if (ENVIRONMENT === 'production') {
    // Set charset for security
    $conn->set_charset("utf8mb4");
    
    // Enable prepared statement caching
    $conn->options(MYSQLI_OPT_INT_AND_FLOAT_NATIVE, 1);
}
?>