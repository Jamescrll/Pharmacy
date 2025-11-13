<?php
session_start();
include('../config/database.php');
require_once('../includes/password_security.php');

$error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check rate limit FIRST before processing any login
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    
    $current_time = time();
    $attempts = $_SESSION['login_attempts'];
    
    // Remove old attempts (outside 5-minute window)
    $attempts = array_filter($attempts, function($timestamp) use ($current_time) {
        return ($current_time - $timestamp) <= 300; // 5 minutes
    });
    $_SESSION['login_attempts'] = $attempts;
    
    // Check if too many attempts
    if (count($attempts) >= 3) {
        $error = "❌ Too many failed attempts. Please wait 5 minutes before trying again.";
    } else {
        $email = $_POST['email'];
        $password = $_POST['password']; 

        // Get user by email only (don't include password in WHERE clause)
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        // Verify password using secure method (supports both MD5 migration and new hashes)
        if ($user && migrate_password_if_needed($password, $user['password'], $user['id'], $conn)) {
            // Successful login - clear attempts
            $_SESSION['login_attempts'] = [];
            
            if ($user['role'] == 'customer' && $user['is_verified'] == 0) {
                $error = "❌ Please verify your email first. <a href='verify.php'>Verify Here</a>";
            } else {
                $_SESSION['role'] = $user['role'];
                $_SESSION['user_id'] = $user['id']; // Store user ID
                $_SESSION['name'] = $user['name'];

                // Fetch and store wishlist count
                $wishlist_stmt = $conn->prepare("SELECT COUNT(*) as count FROM wishlist WHERE user_id = ?");
                $wishlist_stmt->bind_param("i", $user['id']);
                $wishlist_stmt->execute();
                $_SESSION['wishlist_count'] = $wishlist_stmt->get_result()->fetch_assoc()['count'];

                if ($user['role'] == "owner") {
                    header("Location: ../owner/owner.php");
                } elseif ($user['role'] == "branch_manager") {
                    header("Location: ../branch_manager/branch_manager.php");
                } elseif ($user['role'] == "pharmacist") {
                    header("Location: ../pharmacist/pharmacist.php");
                } else {
                    header("Location: ../customer/customer.php");
                }
                exit();
            }
        } else {
            // Failed login - record attempt
            $_SESSION['login_attempts'][] = $current_time;
            $remaining = 3 - count($_SESSION['login_attempts']);
            
            if ($remaining > 0) {
                $error = "❌ Invalid email or password! ($remaining attempts remaining)";
            } else {
                $error = "❌ Invalid email or password! Account temporarily locked.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welcome Back - Yvette Farmacia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../assets/favicon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon-16x16.png">
    <link rel="shortcut icon" href="../assets/favicon.ico">
    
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
                <h1>Yvette Farmacia</h1>
                <p>Your Trusted Healthcare Partner</p>
                <div class="brand-features">
                    <div class="feature">
                        <i class="fas fa-pills"></i>
                        <span>Quality Medicines</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-user-md"></i>
                        <span>Expert Care</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Side - Login Form -->
        <div class="login-form-section">
            <div class="login-form-container">
                <div class="login-header">
                    <h2>Welcome Back</h2>
                    <p>Sign in to your account to continue</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $error; ?></span>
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
                        <label for="password">Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                            <span class="toggle-password" onclick="togglePasswordVisibility('password')">
                                <i class="fas fa-eye" id="password-eye"></i>
                            </span>
                        </div>
                    </div>
                    
                    <div class="form-options">
                        <a href="forgotpassword.php" class="forgot-link">
                            <i class="fas fa-key"></i>
                            Forgot password?
                        </a>
                    </div>
                    
                    <button type="submit" class="login-btn">
                        <i class="fas fa-sign-in-alt"></i>
                        Sign In
                    </button>
                    
                    <div class="login-footer">
                        <p>Don't have an account? 
                            <a href="register.php">
                                <i class="fas fa-user-plus"></i>
                                Create Account
                            </a>
                        </p>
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
