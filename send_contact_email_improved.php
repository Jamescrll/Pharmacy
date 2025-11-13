<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get and validate form data
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

// Basic validation
if (empty($name) || empty($email) || empty($subject) || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

// Email validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

// Load environment configuration
try {
    require_once 'config/environment.php';
    
    // Check if email is configured properly
    if (!defined('SMTP_USERNAME') || SMTP_USERNAME === 'your_email@gmail.com' || SMTP_PASSWORD === 'your_app_password_here') {
        // Email not configured, use file logging as fallback
        throw new Exception('Email not configured');
    }
    
    // Simple network connectivity test
    $context = stream_context_create([
        'http' => [
            'timeout' => 5 // 5 seconds timeout
        ]
    ]);
    
} catch (Exception $e) {
    // Fallback to file logging if email not configured
    if (!file_exists('logs')) {
        mkdir('logs', 0755, true);
    }
    
    $logEntry = "=== NEW CONTACT FORM MESSAGE ===\n";
    $logEntry .= "Date: " . date('Y-m-d H:i:s') . "\n";
    $logEntry .= "Name: " . $name . "\n";
    $logEntry .= "Email: " . $email . "\n";
    $logEntry .= "Phone: " . ($phone ?: 'Not provided') . "\n";
    $logEntry .= "Subject: " . $subject . "\n";
    $logEntry .= "Message: " . $message . "\n";
    $logEntry .= "================================\n\n";
    
    file_put_contents('logs/contact_messages.log', $logEntry, FILE_APPEND | LOCK_EX);
    
        echo json_encode(array(
            'success' => true, 
            'message' => 'Thank you for your message! Your inquiry has been received and logged. We will get back to you soon. (Email not configured - using file backup)'
        ));
    exit;
}

// Include PHPMailer
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';
require_once 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

try {
    $mail = new PHPMailer(true);

    // Server settings using environment constants
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;
    $mail->SMTPSecure = SMTP_SECURE;
    $mail->Port = SMTP_PORT;
    
    // Network timeout settings for better error handling
    $mail->Timeout = 30;
    $mail->SMTPKeepAlive = true;
    
    // Sender and recipient
    $mail->setFrom(SMTP_USERNAME, 'Yvette Farmacia');
    $mail->addAddress(PHARMACY_EMAIL, 'Yvette Farmacia');
    $mail->addReplyTo($email, $name);
    
    // Anti-spam headers
    $mail->addCustomHeader('X-Mailer', 'Yvette Farmacia System');
    $mail->addCustomHeader('X-Auto-Response-Suppress', 'OOF, DR, RN, NRN, AutoReply');

    // Content settings
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';

    // Content
    $mail->isHTML(true);
    
    // Use the user's custom subject
    $emailSubject = 'Contact Form: ' . $subject;
    $mail->Subject = $emailSubject;

    // Professional HTML email template (same style as forgot password)
    $emailBody = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #14b8a6; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
            .field { background: #ffffff; margin: 15px 0; padding: 15px; border-radius: 5px; border-left: 4px solid #14b8a6; }
            .label { font-weight: bold; color: #14b8a6; margin-bottom: 5px; }
            .value { color: #333; }
            .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
            .message-box { background: #f0f9ff; padding: 20px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #0ea5e9; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Yvette Farmacia</h1>
                <p>New Contact Form Message</p>
            </div>
            <div class='content'>
                <h2>Contact Information:</h2>
                
                <div class='field'>
                    <div class='label'>👤 Customer Name:</div>
                    <div class='value'>" . htmlspecialchars($name) . "</div>
                </div>
                
                <div class='field'>
                    <div class='label'>📧 Email Address:</div>
                    <div class='value'>" . htmlspecialchars($email) . "</div>
                </div>";
                
    if (!empty($phone)) {
        $emailBody .= "
                <div class='field'>
                    <div class='label'>� Phone Number:</div>
                    <div class='value'>" . htmlspecialchars($phone) . "</div>
                </div>";
    }
    
    $emailBody .= "
                <div class='field'>
                    <div class='label'>📋 Subject:</div>
                    <div class='value'>" . htmlspecialchars($subject) . "</div>
                </div>
                
                <div class='field'>
                    <div class='label'>⏰ Date & Time:</div>
                    <div class='value'>" . date('F j, Y \a\t g:i A') . " (Philippines Time)</div>
                </div>
                
                <div class='message-box'>
                    <div class='label'>💬 Customer Message:</div>
                    <div class='value' style='margin-top: 10px;'>" . nl2br(htmlspecialchars($message)) . "</div>
                </div>
                
                <p><strong>Next Steps:</strong></p>
                <ul>
                    <li>Reply directly to the customer's email: <strong>" . htmlspecialchars($email) . "</strong></li>
                    <li>Expected response time: Within 24 hours</li>
                    <li>For urgent inquiries, consider calling: " . ($phone ? htmlspecialchars($phone) : 'No phone provided') . "</li>
                </ul>
                
                <p>Best regards,<br>
                <strong>Yvette Farmacia Team</strong></p>
            </div>
            <div class='footer'>
                <p>This is an automated message from the Yvette Farmacia website contact form.</p>
                <p>© 2025 Yvette Farmacia. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>";

    $mail->Body = $emailBody;

    // Plain text version
    $mail->AltBody = "New Contact Form Message\n\n" .
                    "From: $name\n" .
                    "Email: $email\n" .
                    ($phone ? "Phone: $phone\n" : "") .
                    "Subject: $subject\n" .
                    "Message: $message\n\n" .
                    "Received: " . date('F j, Y \a\t g:i A');

    // Send email
    $mail->send();
    
    // Also log successful email for backup
    if (!file_exists('logs')) {
        mkdir('logs', 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " - ✅ EMAIL SENT - Contact form from $name ($email) - Subject: $subject\n";
    file_put_contents('logs/contact_form.log', $logEntry, FILE_APPEND | LOCK_EX);
    
    echo json_encode(array(
        'success' => true,
        'message' => 'Thank you for your message! We have received your inquiry and will get back to you soon via email.'
    ));

} catch (Exception $e) {
    // Log error and fallback to file logging
    if (!file_exists('logs')) {
        mkdir('logs', 0755, true);
    }
    
    $errorMsg = $e->getMessage();
    $errorLog = date('Y-m-d H:i:s') . " - ❌ EMAIL ERROR: " . $errorMsg . "\n";
    file_put_contents('logs/contact_form_errors.log', $errorLog, FILE_APPEND | LOCK_EX);
    
    // Save message to file as backup
    $logEntry = "=== CONTACT MESSAGE (EMAIL FAILED) ===\n";
    $logEntry .= "Date: " . date('Y-m-d H:i:s') . "\n";
    $logEntry .= "Name: " . $name . "\n";
    $logEntry .= "Email: " . $email . "\n";
    $logEntry .= "Phone: " . ($phone ?: 'Not provided') . "\n";
    $logEntry .= "Subject: " . $subject . "\n";
    $logEntry .= "Message: " . $message . "\n";
    $logEntry .= "Error: " . $errorMsg . "\n";
    $logEntry .= "================================\n\n";
    
    file_put_contents('logs/contact_messages_backup.log', $logEntry, FILE_APPEND | LOCK_EX);
    
    // Provide user-friendly error message based on error type
    $userMessage = 'Thank you for your message! Your inquiry has been received and logged. We will get back to you soon.';
    
    if (stripos($errorMsg, 'network') !== false || 
        stripos($errorMsg, 'timeout') !== false || 
        stripos($errorMsg, 'connection') !== false ||
        stripos($errorMsg, 'smtp') !== false) {
        $userMessage .= ' (Network issue - message saved for manual processing)';
    } else {
        $userMessage .= ' (Email service temporarily unavailable - message saved for manual processing)';
    }
    
    echo json_encode(array(
        'success' => true,
        'message' => $userMessage
    ));
}
?>