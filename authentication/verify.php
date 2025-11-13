<?php
include('../config/database.php');

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $code  = $_POST['code'];

    // Check if the email & code match an unverified user
    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND verification_code=? AND is_verified=0");
    $stmt->bind_param("ss", $email, $code);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        // Update account to verified
        $update = $conn->prepare("UPDATE users SET is_verified=1, verification_code=NULL WHERE email=?");
        $update->bind_param("s", $email);
        $update->execute();

        $success = "✅ Account verified successfully! You can now <a href='login.php'>Login</a>";
    } else {
        $error = "❌ Invalid code or account already verified.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Verify Account - Yvette Farmacia</title>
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
                <h1>Account Verification</h1>
                <p>Secure Your Pharmacy Account</p>
                <div class="brand-features">
                    <div class="feature">
                        <i class="fas fa-envelope-open"></i>
                        <span>Email Confirmation</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-lock"></i>
                        <span>Account Protection</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Side - Verification Form -->
        <div class="login-form-section">
            <div class="login-form-container">
                <div class="login-header">
                    <h2>Verify Your Account</h2>
                    <p>Enter the 6-digit code sent to your email</p>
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
                        <label for="email">Email Address</label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope"></i>
                            <input type="email" id="email" name="email" placeholder="Enter your email" required autocomplete="username">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="code">Verification Code</label>
                        <div class="input-wrapper">
                            <i class="fas fa-key"></i>
                            <input type="text" id="code" name="code" placeholder="Enter 6-digit code" required maxlength="6" autocomplete="one-time-code">
                        </div>
                    </div>
                    
                    <button type="submit" class="login-btn">
                        <i class="fas fa-check"></i>
                        Verify Account
                    </button>
                    
                    <div class="login-footer">
                        <p><a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a> | <a href="register.php"><i class="fas fa-user-plus"></i> Register New Account</a></p>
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
