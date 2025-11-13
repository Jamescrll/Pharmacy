<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: ../authentication/login.php");
    exit();
}
include('../config/database.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - Yvette Farmacia</title>
    <link rel="stylesheet" href="../assets/customer-style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .faq-section {
            padding: 40px 0;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .section-header {
            margin-bottom: 40px;
            text-align: center;
        }
        
        .section-header h2 {
            font-size: 32px;
            color: #000000; /* Black color */
            margin-bottom: 10px;
        }
        
        .section-header p {
            color: #000000; /* Black color */
            font-size: 16px;
        }
        
        .faq-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .faq-item {
            margin-bottom: 20px;
            border: 1px solid #99f6e4; /* Teal 200 color */
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(20, 184, 166, 0.1); /* Teal shadow */
        }
        
        .faq-question {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background-color: #f0fdfa; /* Teal 50 color */
            cursor: pointer;
            font-weight: 600;
            color: #0f766e; /* Teal 700 color */
        }
        
        .faq-question:hover {
            background-color: #ccfbf1; /* Teal 100 color */
        }
        
        .faq-question i {
            transition: transform 0.3s ease;
        }
        
        .faq-item.active .faq-question i {
            transform: rotate(180deg);
            color: #0d9488; /* Teal 600 color */
        }
        
        .faq-answer {
            padding: 0 20px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s ease;
            background-color: white;
        }
        
        .faq-item.active .faq-answer {
            padding: 20px;
            max-height: 1000px; /* Large enough to fit any content */
            background-color: #f0fdfa; /* Very light teal background */
            border-top: 1px solid #99f6e4; /* Teal 200 border */
        }
        
        .back-home-link {
            display: inline-flex;
            align-items: center;
            font-size: 14px;
            color: #0d9488; /* Teal 600 color */
            text-decoration: none;
            padding: 8px 16px;
            background-color: #ccfbf1; /* Teal 100 color */
            border: 1px solid #5eead4; /* Teal 300 color */
            border-radius: 4px;
            transition: all 0.2s ease;
            margin-top: 30px;
        }
        
        .back-home-link:hover {
            background-color: #99f6e4; /* Teal 200 color */
            color: #0f766e; /* Teal 700 color */
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(20, 184, 166, 0.2);
            transition: all 0.3s ease;
        }
        
        .back-home-link i {
            font-size: 12px;
            margin-right: 6px;
            color: #14b8a6; /* Teal 500 color */
        }
    </style>
</head>
<body>
    <?php include('customer_header.php'); ?>
    
    <main>
        <section class="faq-section">
            <div class="container">
                <div class="section-header">
                    <h2>Frequently Asked Questions</h2>
                    <p>Find answers to the most common questions about our pharmacy services.</p>
                </div>
                
                <div class="faq-container">
                    <div class="faq-item">
                        <div class="faq-question">
                            <span>How do I place an order?</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>To place an order, browse our products, add items to your cart, and proceed to checkout. Follow the steps to enter your shipping information and payment details. For prescription medications, you'll need to upload your valid prescription during checkout.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <span>How do I upload a prescription?</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>During checkout, if your cart contains prescription medications, you'll be prompted to upload your prescription. You can upload a clear photo or scan of your valid prescription. The prescription will be verified by our pharmacists before your order is processed.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <span>Do you offer refunds or returns?</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>For safety and quality reasons, we generally do not accept returns of medications. However, if you receive damaged products or incorrect items, please contact us directly and present the return item.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <span>What are your store hours?</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Our main branch is open from 7:00 AM to 10:00 PM daily, including weekends and most holidays. Our other branches operate from 8:00 AM to 9:00 PM. On special holidays, operating hours may vary - please check our announcements page or contact us directly.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <span>How can I pre-order medication online?</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Log in to your customer account, select the medication from the list, and click the "Pre-order" button. You will also be able to see which branch has stock available.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <span>When can I pick up my pre-order?</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>You will see the pickup date and time set by the branch in your order details. You will also receive a confirmation when your order is ready for pickup.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <span>How do I know if a medication is available at a specific branch?</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>You will see this information when you select a product.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <span>Do I need to pay online?</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>No. The system is for pre-order pickup only. Payment will be made at the pharmacy when you pick up your order.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <span>What if I want to cancel my pre-order?</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Pre-orders can be canceled before they are confirmed by the branch. Once confirmed, you will need to contact the branch directly.</p>
                        </div>
                    </div>
                </div>
                
                <div style="text-align: center; margin-top: 40px;">
                    <a href="customer.php" class="back-home-link">
                        <i class="fas fa-arrow-left"></i> Return to Home
                    </a>
                </div>
            </div>
        </section>
    </main>
    
    <?php include('../customer/footer.php'); ?>
    
    <script>
        // FAQ accordion functionality
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', () => {
                const faqItem = question.parentElement;
                faqItem.classList.toggle('active');
            });
        });
    </script>
</body>
</html>