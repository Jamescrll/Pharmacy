<?php
/**
 * Email Configuration for Production/Development
 * Use this for PHPMailer settings
 */

require_once __DIR__ . '/environment.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function get_email_config() {
    return [
        'host' => SMTP_HOST,
        'username' => SMTP_USERNAME, 
        'password' => SMTP_PASSWORD,
        'port' => SMTP_PORT,
        'secure' => SMTP_SECURE,
        'from_email' => SMTP_USERNAME,
        'from_name' => 'Yvette Farmacia'
    ];
}

/**
 * Configure PHPMailer with environment-appropriate settings
 * @param PHPMailer $mail PHPMailer instance
 */
function configure_phpmailer($mail) {
    $config = get_email_config();
    
    $mail->isSMTP();
    $mail->Host = $config['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['username'];
    $mail->Password = $config['password'];
    $mail->SMTPSecure = $config['secure'] === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = $config['port'];
    
    // Anti-spam configurations
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';
    $mail->Priority = 3; // Normal priority
    
    // Set sender
    $mail->setFrom($config['from_email'], $config['from_name']);
    
    // Production-specific settings
    if (ENVIRONMENT === 'production') {
        $mail->SMTPDebug = 0; // Disable debug output
        $mail->Debugoutput = 'error_log'; // Log errors instead of displaying
    } else {
        $mail->SMTPDebug = 2; // Enable debug for development
        $mail->Debugoutput = 'html';
    }
}

/**
 * Send verification email
 * @param string $email Recipient email
 * @param string $name Recipient name  
 * @param string $verification_code Verification code
 * @return array ['success' => bool, 'message' => string]
 */
function send_verification_email($email, $name, $verification_code) {
    $mail = new PHPMailer(true);
    
    try {
        configure_phpmailer($mail);
        
        $mail->addAddress($email, $name);
        $mail->isHTML(true);
        $mail->Subject = 'Verify Your Yvette Farmacia Account';
        
        $mail->Body = get_verification_email_template($name, $verification_code);
        $mail->AltBody = get_verification_email_text($name, $verification_code);
        
        $mail->send();
        return ['success' => true, 'message' => 'Verification email sent successfully'];
        
    } catch (Exception $e) {
        error_log("Email sending failed: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to send verification email'];
    }
}

/**
 * Send password reset email
 * @param string $email Recipient email
 * @param string $name Recipient name
 * @param string $reset_code Reset code
 * @return array ['success' => bool, 'message' => string]
 */
function send_password_reset_email($email, $name, $reset_code) {
    $mail = new PHPMailer(true);
    
    try {
        configure_phpmailer($mail);
        
        $mail->addAddress($email, $name);
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset - Yvette Farmacia';
        
        $mail->Body = get_reset_email_template($name, $reset_code);
        $mail->AltBody = get_reset_email_text($name, $reset_code);
        
        $mail->send();
        return ['success' => true, 'message' => 'Password reset email sent successfully'];
        
    } catch (Exception $e) {
        error_log("Password reset email failed: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to send password reset email'];
    }
}

function get_verification_email_template($name, $verification_code) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            .container { max-width: 600px; margin: 0 auto; padding: 20px; font-family: Arial, sans-serif; }
            .header { background: #14b8a6; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
            .code { background: #14b8a6; color: white; padding: 15px; font-size: 24px; font-weight: bold; text-align: center; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🏥 Yvette Farmacia</h1>
                <p>Welcome to Your Trusted Pharmacy</p>
            </div>
            <div class='content'>
                <h2>Hello $name,</h2>
                <p>Thank you for registering with Yvette Farmacia! To complete your registration, please use the verification code below:</p>
                
                <div class='code'>$verification_code</div>
                
                <p><strong>What's next?</strong></p>
                <ul>
                    <li>Enter this code on the verification page</li>
                    <li>Start browsing our wide selection of medicines and health products</li>
                    <li>Enjoy convenient online pharmacy services</li>
                </ul>
                
                <p>If you didn't create this account, please ignore this email.</p>
                
                <p>Best regards,<br>
                <strong>Yvette Farmacia Team</strong></p>
            </div>
            <div class='footer'>
                <p>This is an automated message. Please do not reply to this email.</p>
                <p>© 2025 Yvette Farmacia. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>";
}

function get_verification_email_text($name, $verification_code) {
    return "Hello $name,\n\nThank you for registering with Yvette Farmacia!\n\nYour verification code is: $verification_code\n\nPlease enter this code on the verification page to complete your registration.\n\nBest regards,\nYvette Farmacia Team";
}

function get_reset_email_template($name, $reset_code) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            .container { max-width: 600px; margin: 0 auto; padding: 20px; font-family: Arial, sans-serif; }
            .header { background: #dc2626; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
            .code { background: #dc2626; color: white; padding: 15px; font-size: 24px; font-weight: bold; text-align: center; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🏥 Yvette Farmacia</h1>
                <p>Password Reset Request</p>
            </div>
            <div class='content'>
                <h2>Hello $name,</h2>
                <p>We received a request to reset your password. Use the code below to reset your password:</p>
                
                <div class='code'>$reset_code</div>
                
                <p><strong>Important:</strong></p>
                <ul>
                    <li>This code will expire in 15 minutes</li>
                    <li>If you didn't request this reset, please ignore this email</li>
                    <li>Your password will remain unchanged until you use this code</li>
                </ul>
                
                <p>Best regards,<br>
                <strong>Yvette Farmacia Team</strong></p>
            </div>
            <div class='footer'>
                <p>This is an automated message. Please do not reply to this email.</p>
                <p>© 2025 Yvette Farmacia. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>";
}

function get_reset_email_text($name, $reset_code) {
    return "Hello $name,\n\nWe received a request to reset your password for Yvette Farmacia.\n\nYour reset code is: $reset_code\n\nThis code will expire in 15 minutes.\n\nIf you didn't request this reset, please ignore this email.\n\nBest regards,\nYvette Farmacia Team";
}
?>