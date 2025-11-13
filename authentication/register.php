<?php
include('../config/database.php');
require_once('../includes/password_security.php');
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';

$error = '';
$success = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name  = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    // Validate password strength
    $password_check = validate_password_strength($password);
    if (!$password_check['valid']) {
        $error = $password_check['message'];
    } else {
        $pass  = secure_hash_password($password); 
        $role  = "customer";
        $verification_code = rand(100000, 999999);

        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, verification_code) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $name, $email, $pass, $role, $verification_code);

    if ($stmt->execute()) {
        // Send email with improved anti-spam configuration
        $mail = new PHPMailer(true);
        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'yvetterfarmacia@gmail.com';  // replace with your Gmail
            $mail->Password   = 'svkscuccyliocvlx';    // replace with Gmail App Password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            
            // Anti-spam configurations
            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'base64';
            $mail->Priority = 3; // Normal priority
            
            // Sender and recipient
            $mail->setFrom('yvetterfarmacia@gmail.com', 'Yvette Farmacia');
            $mail->addAddress($email, $name);
            $mail->addReplyTo('yvetterfarmacia@gmail.com', 'Yvette Farmacia Support');
            
            // Anti-spam headers
            $mail->addCustomHeader('X-Mailer', 'Yvette Farmacia System');
            $mail->addCustomHeader('X-Auto-Response-Suppress', 'OOF, DR, RN, NRN, AutoReply');
            $mail->addCustomHeader('List-Unsubscribe', '<mailto:unsubscribe@yvetterfarmacia.com>');
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = '🏥 Verify Your Yvette Farmacia Account';
            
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
            
            // Plain text alternative
            $mail->AltBody = "Hello $name,\n\nThank you for registering with Yvette Farmacia!\n\nYour verification code is: $verification_code\n\nPlease enter this code on the verification page to complete your registration.\n\nBest regards,\nYvette Farmacia Team";

            $mail->send();
            $success = "✅ Registration successful! Verification code sent to $email. <a href='verify.php'>Verify Here</a>";
        } catch (Exception $e) {
            $error = "❌ Email could not be sent. Error: {$mail->ErrorInfo}";
        }
        } else {
            // Check for duplicate email error
            if (strpos($stmt->error, 'Duplicate entry') !== false && strpos($stmt->error, 'email') !== false) {
                $error = "This email address is already registered. <a href='login.php' style='color: #14b8a6; text-decoration: underline;'>Back to Login</a>";
            } else {
                $error = "Registration failed. Please try again later.";
            }
        }
    } // Close password validation else block
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Join Us - Yvette Farmacia</title>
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
                <h1>Join Yvette Farmacia</h1>
                <p>Start Your Healthcare Journey</p>
                <div class="brand-features">
                    <div class="feature">
                        <i class="fas fa-user-plus"></i>
                        <span>Easy Registration</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-shield-alt"></i>
                        <span>Secure Account</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-heart"></i>
                        <span>Health Care</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Side - Register Form -->
        <div class="login-form-section">
            <div class="login-form-container">
                <div class="login-header">
                    <h2>Create Account</h2>
                    <p>Join our pharmacy family today</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo $success; ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="login-form">
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <div class="input-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" id="name" name="name" placeholder="Enter your full name" required autocomplete="name">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope"></i>
                            <input type="email" id="email" name="email" placeholder="Enter your email" required autocomplete="username">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="password" name="password" placeholder="Create a password" required autocomplete="new-password">
                            <span class="toggle-password" onclick="togglePasswordVisibility('password')">
                                <i class="fas fa-eye" id="password-eye"></i>
                            </span>
                        </div>
                    </div>
                    
                    <button type="submit" class="login-btn">
                        <i class="fas fa-user-plus"></i>
                        Create Account
                    </button>
                    
                    <div class="login-footer">
                        <p>Already have an account? <a href="login.php"><i class="fas fa-sign-in-alt"></i> Sign in here</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Add smooth animations
        // Toggle password visibility
        function togglePasswordVisibility(inputId) {
            const passwordInput = document.getElementById(inputId);
            const eyeIcon = document.getElementById(inputId + '-eye');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }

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