<?php
include('../config/database.php');
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';
date_default_timezone_set('Asia/Manila'); // or your local timezone

$message = '';
$messageType = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];

    // Check if email exists
    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        $reset_code = rand(100000, 999999);
        $expires = date("Y-m-d H:i:s", strtotime("+15 minutes"));

        // Save code and expiry
        $stmt2 = $conn->prepare("UPDATE users SET reset_code=?, reset_expires=? WHERE email=?");
        $stmt2->bind_param("sss", $reset_code, $expires, $email);
        $stmt2->execute();

        // Send email
        $mail = new PHPMailer(true);
        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'yvetterfarmacia@gmail.com';
            $mail->Password = 'svkscuccyliocvlx';
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;
            
            // Sender and recipient
            $mail->setFrom('yvetterfarmacia@gmail.com', 'Yvette Farmacia');
            $mail->addAddress($email, $user['name']);
            $mail->addReplyTo('yvetterfarmacia@gmail.com', 'Yvette Farmacia Support');
            
            // Anti-spam headers
            $mail->addCustomHeader('X-Mailer', 'Yvette Farmacia System');
            $mail->addCustomHeader('X-Auto-Response-Suppress', 'OOF, DR, RN, NRN, AutoReply');
            $mail->addCustomHeader('List-Unsubscribe', '<mailto:unsubscribe@yvetterfarmacia.com>');
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Code - Yvette Farmacia';
            
            // Professional HTML email template
            $mail->Body = "
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset='UTF-8'>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: #14b8a6; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                    .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
                    .code { background: #14b8a6; color: white; padding: 15px; font-size: 24px; font-weight: bold; text-align: center; border-radius: 5px; margin: 20px 0; }
                    .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
                    .warning { background: #fef2f2; color: #dc2626; padding: 10px; border-radius: 5px; margin: 15px 0; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>Yvette Farmacia</h1>
                        <p>Password Reset Request</p>
                    </div>
                    <div class='content'>
                        <h2>Hello {$user['name']},</h2>
                        <p>You requested a password reset for your Yvette Farmacia account. Use the code below to reset your password:</p>
                        
                        <div class='code'>$reset_code</div>
                        
                        <div class='warning'>
                            <strong>Important:</strong> This code will expire in 15 minutes for security reasons.
                        </div>
                        
                        <p><strong>Next steps:</strong></p>
                        <ul>
                            <li>Go to the password reset page</li>
                            <li>Enter your email and this verification code</li>
                            <li>Create your new secure password</li>
                        </ul>
                        
                        <p>If you didn't request this password reset, please ignore this email and your password will remain unchanged.</p>
                        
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
            
            // Plain text alternative
            $mail->AltBody = "Hello {$user['name']},\n\nYou requested a password reset for your Yvette Farmacia account.\n\nYour reset code is: $reset_code\n\nThis code will expire in 15 minutes.\n\nIf you didn't request this, please ignore this email.\n\nBest regards,\nYvette Farmacia Team";

            $mail->send();
            $message = "Reset code sent to your email. <a href='resetpassword.php'>Reset Password</a>";
            $messageType = 'success';
        } catch (Exception $e) {
            $message = "❌ Mail could not be sent. Error: {$mail->ErrorInfo}";
            $messageType = 'error';
        }
    } else {
        $message = "❌ Email not found!";
        $messageType = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password - Yvette Farmacia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../assets/login-style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <!-- Left Side - Branding -->
        <div class="login-brand">
            <div class="brand-content">
                <div class="brand-logo">
                    <img src="../assets/logo.png" alt="Yvette Farmacia Logo" class="logo-image">
                </div>
                <h1>Password Recovery</h1>
                <p>Secure Account Recovery</p>
                <div class="brand-features">
                    <div class="feature">
                        <i class="fas fa-key"></i>
                        <span>Secure Reset</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-envelope"></i>
                        <span>Email Recovery</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-shield-alt"></i>
                        <span>Account Safety</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Side - Forgot Password Form -->
        <div class="login-form-section">
            <div class="login-form-container">
                <div class="login-header">
                    <h2>Reset Your Password</h2>
                    <p>Enter your email to receive a reset code</p>
                </div>
                
                <?php if ($message && $messageType === 'error'): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $message; ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($message && $messageType === 'success'): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo $message; ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="login-form">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope"></i>
                            <input type="email" id="email" name="email" placeholder="Enter your email address" required autocomplete="email">
                        </div>
                    </div>
                    
                    <button type="submit" class="login-btn">
                        <i class="fas fa-paper-plane"></i>
                        Send Reset Code
                    </button>
                    
                    <div class="login-footer">
                        <p>Remember your password? <a href="login.php"><i class="fas fa-sign-in-alt"></i> Sign in here</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Add smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            const formElements = document.querySelectorAll('.form-group');
            formElements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    element.style.transition = 'all 0.5s ease';
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>
