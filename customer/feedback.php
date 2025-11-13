<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer' || !isset($_SESSION['user_id'])) {
    header("Location: ../authentication/login.php");
    exit();
}
include('../config/database.php');

$user_id = intval($_SESSION['user_id']);

// Fetch user details
$stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$message = '';
$messageType = '';

// Process feedback submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_feedback'])) {
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    $feedbackText = $conn->real_escape_string($_POST['feedback_message']);
    $name = $conn->real_escape_string($user['name']);
    
    if ($rating < 1 || $rating > 5) {
        $message = "❌ Please select a rating between 1 and 5 stars.";
        $messageType = "error";
    } elseif (empty($feedbackText)) {
        $message = "❌ Please provide feedback message.";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO feedback (user_id, name, rating, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isis", $user_id, $name, $rating, $feedbackText);
        
        if ($stmt->execute()) {
            $message = "✅ Thank you for your feedback! We appreciate your input.";
            $messageType = "success";
        } else {
            $message = "❌ Error submitting feedback. Please try again.";
            $messageType = "error";
        }
    }
}

// Check if user has already submitted feedback in the last 3 days
$stmt = $conn->prepare("SELECT id FROM feedback WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 3 DAY)");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recentFeedback = $stmt->get_result()->num_rows > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - Yvette Farmacia</title>
    <link rel="stylesheet" href="../assets/customer-style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../assets/profile-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            margin-bottom: 20px;
        }
        
        .rating > input {
            display: none;
        }
        
        .rating > label {
            font-size: 30px;
            color: #ddd;
            cursor: pointer;
            padding: 0 5px;
        }
        
        .rating > input:checked ~ label,
        .rating > label:hover,
        .rating > input:checked + label:hover,
        .rating > input:checked ~ label:hover,
        .rating > label:hover ~ input:checked ~ label {
            color: #ffc107;
        }
        
        .feedback-form {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .feedback-textarea {
            width: 100%;
            min-height: 150px;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 20px;
            font-family: inherit;
            resize: vertical;
        }
        
        .message-alert {
            padding: 10px 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .message-alert.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message-alert.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .feedback-note {
            font-size: 14px;
            color: #666;
            margin-bottom: 15px;
        }
        
        .thank-you-container {
            text-align: center;
            padding: 30px;
        }
        
        .thank-you-container i {
            font-size: 60px;
            color: #4CAF50;
            margin-bottom: 20px;
        }
        
        .back-home-link {
            display: inline-flex;
            align-items: center;
            font-size: 14px;
            color: #3b82f6;
            text-decoration: none;
            padding: 6px 12px;
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 4px;
            transition: all 0.2s ease;
        }
        
        .back-home-link:hover {
            background-color: #e0f2fe;
            color: #2563eb;
        }
        
        .back-home-link i {
            font-size: 12px;
            margin-right: 6px;
        }
    </style>
</head>
<body>

<?php include('customer_header.php'); ?>

<main>
    <section class="profile-section">
        <div class="container">
            <div class="section-header">
                <h2>Customer Feedback</h2>
                <p>We value your opinion! Please share your thoughts about our service.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="message-alert <?php echo $messageType; ?>"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($messageType == 'success'): ?>
                <div class="thank-you-container">
                    <i class="fas fa-check-circle"></i>
                    <h3>Thank you for your feedback!</h3>
                    <p>We appreciate your time and will use your input to improve our services.</p>
                    <div style="margin-top: 20px;">
                        <a href="customer.php" class="back-home-link">
                            <i class="fas fa-arrow-left"></i> Return to Home
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="profile-layout">
                    <div class="profile-content" style="width: 100%;">
                        <div class="content-card">
                            <div class="card-header">
                                <h3>Share Your Experience</h3>
                            </div>
                            <div class="card-content">
                                <?php if ($recentFeedback): ?>
                                    <div class="message-alert info">
                                        <i class="fas fa-info-circle"></i> You've already submitted feedback in the last 3 days. Thank you for your input!
                                    </div>
                                    <div style="margin-top: 20px;">
                                        <a href="customer.php" class="back-home-link">
                                            <i class="fas fa-arrow-left"></i> Return to Home
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <form action="feedback.php" method="POST" class="feedback-form">
                                        <div class="form-group">
                                            <label>How would you rate your experience with our pharmacy?</label>
                                            <div class="rating">
                                                <input type="radio" name="rating" id="star5" value="5" required />
                                                <label for="star5" title="5 stars"><i class="fas fa-star"></i></label>
                                                
                                                <input type="radio" name="rating" id="star4" value="4" />
                                                <label for="star4" title="4 stars"><i class="fas fa-star"></i></label>
                                                
                                                <input type="radio" name="rating" id="star3" value="3" />
                                                <label for="star3" title="3 stars"><i class="fas fa-star"></i></label>
                                                
                                                <input type="radio" name="rating" id="star2" value="2" />
                                                <label for="star2" title="2 stars"><i class="fas fa-star"></i></label>
                                                
                                                <input type="radio" name="rating" id="star1" value="1" />
                                                <label for="star1" title="1 star"><i class="fas fa-star"></i></label>
                                            </div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="feedback_message">Your feedback:</label>
                                            <textarea name="feedback_message" id="feedback_message" class="feedback-textarea" placeholder="Please share your experience with our products and services..." required></textarea>
                                            <p class="feedback-note">Your feedback helps us improve our service. Thank you for taking the time to share your thoughts.</p>
                                        </div>
                                        
                                        <div class="form-actions">
                                            <a href="customer.php" class="back-home-link">
                                                <i class="fas fa-arrow-left"></i> Cancel
                                            </a>
                                            <button type="submit" name="submit_feedback" class="btn-primary" style="margin-left: 10px;">Submit Feedback</button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php include('../customer/footer.php'); ?>

<script src="../assets/customer-script.js"></script>
</body>
</html>