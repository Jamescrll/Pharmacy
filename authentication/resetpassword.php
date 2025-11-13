<?php
include('../config/database.php');
require_once('../includes/password_security.php');

$message = '';
$messageType = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $code  = $_POST['code'];
    $new_password = $_POST['new_password'];
    
    // Validate password strength
    $password_check = validate_password_strength($new_password);
    if (!$password_check['valid']) {
        $message = "❌ " . $password_check['message'];
        $messageType = 'error';
    } else {
        $new_pass = secure_hash_password($new_password);

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND reset_code=? AND reset_expires > NOW()");
    $stmt->bind_param("ss", $email, $code);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

        if ($user) {
            $stmt2 = $conn->prepare("UPDATE users SET password=?, reset_code=NULL, reset_expires=NULL WHERE email=?");
            $stmt2->bind_param("ss", $new_pass, $email);
            $stmt2->execute();
            $message = "Password reset successfully! <a href='login.php'>Login</a>";
            $messageType = 'success';
        } else {
            $message = "❌ Invalid code or code expired!";
            $messageType = 'error';
        }
    } // Close password validation else block
}
date_default_timezone_set('Asia/Manila'); // or your local timezone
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
                <h1>New Password</h1>
                <p>Complete Password Reset</p>
                <div class="brand-features">
                    <div class="feature">
                        <i class="fas fa-key"></i>
                        <span>Secure Code</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-lock"></i>
                        <span>New Password</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Account Recovery</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Side - Reset Password Form -->
        <div class="login-form-section">
            <div class="login-form-container">
                <div class="login-header">
                    <h2>Reset Your Password</h2>
                    <p>Enter your reset code and new password</p>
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
                            <input type="email" id="email" name="email" placeholder="Enter your email" required autocomplete="email">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="code">Reset Code</label>
                        <div class="input-wrapper">
                            <i class="fas fa-key"></i>
                            <input type="text" id="code" name="code" placeholder="Enter reset code" required autocomplete="off">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="new_password" name="new_password" placeholder="Enter your new password" required autocomplete="new-password">
                            <span class="toggle-password" onclick="togglePasswordVisibility('new_password')">
                                <i class="fas fa-eye" id="new_password-eye"></i>
                            </span>
                        </div>
                    </div>
                    
                    <button type="submit" class="login-btn">
                        <i class="fas fa-save"></i>
                        Reset Password
                    </button>
                    
                    <div class="login-footer">
                        <p>Remember your password? <a href="login.php"><i class="fas fa-sign-in-alt"></i> Sign in here</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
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
