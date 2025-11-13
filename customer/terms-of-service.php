<?php
session_start();
include('../config/database.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: ../authentication/login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms of Service - Pharmacy Management System</title>
    <link rel="stylesheet" href="customer-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="main-content">
        <div class="container">
            <div class="terms-page">
                <div class="page-header">
                    <h1><i class="fas fa-file-contract"></i> Terms of Service</h1>
                    <p>Please read these terms carefully before using our pharmacy services.</p>
                    <div class="last-updated">Last updated: October 25, 2025</div>
                </div>

                <div class="terms-content">
                    <div class="terms-section">
                        <h2>Acceptance of Terms</h2>
                        <p>By accessing and using our pharmacy services, whether online or in-person, you agree to be bound by these Terms of Service. If you do not agree to these terms, please do not use our services.</p>
                        <div class="important-note">
                            <i class="fas fa-exclamation-triangle"></i>
                            <p>These terms constitute a legally binding agreement between you and our pharmacy.</p>
                        </div>
                    </div>

                    <div class="terms-section">
                        <h2>Pharmacy Services</h2>
                        <div class="services-grid">
                            <div class="service-item">
                                <i class="fas fa-prescription-bottle-alt"></i>
                                <h3>Prescription Services</h3>
                                <p>We provide prescription filling, medication counseling, and pharmaceutical care services.</p>
                            </div>
                            <div class="service-item">
                                <i class="fas fa-shopping-bag"></i>
                                <h3>Over-the-Counter Products</h3>
                                <p>We offer a wide range of health and wellness products available without prescription.</p>
                            </div>
                        </div>
                    </div>

                    <div class="terms-section">
                        <h2>Prescription Requirements</h2>
                        <div class="prescription-rules">
                            <div class="rule-item">
                                <h3><i class="fas fa-check-circle"></i> Valid Prescriptions</h3>
                                <ul>
                                    <li>Must be written by a licensed healthcare provider</li>
                                    <li>Must be current and not expired</li>
                                    <li>Must include patient information, medication details, and prescriber signature</li>
                                    <li>Must comply with local pharmaceutical regulations</li>
                                </ul>
                            </div>
                            <div class="rule-item">
                                <h3><i class="fas fa-times-circle"></i> We Cannot Fill</h3>
                                <ul>
                                    <li>Expired or illegible prescriptions</li>
                                    <li>Prescriptions from unlicensed providers</li>
                                    <li>Altered or suspicious prescriptions</li>
                                    <li>Prescriptions that exceed safe dosage limits</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="terms-section">
                        <h2>Patient Responsibilities</h2>
                        <div class="responsibilities">
                            <div class="responsibility-category">
                                <h3>Information Accuracy</h3>
                                <ul>
                                    <li>Provide accurate personal and medical information</li>
                                    <li>Update your profile with current contact details</li>
                                    <li>Inform us of any allergies or medical conditions</li>
                                    <li>Report any changes in your health status</li>
                                </ul>
                            </div>
                            <div class="responsibility-category">
                                <h3>Medication Safety</h3>
                                <ul>
                                    <li>Follow medication instructions exactly as prescribed</li>
                                    <li>Ask questions if you don't understand directions</li>
                                    <li>Report any adverse reactions immediately</li>
                                    <li>Store medications properly and safely</li>
                                </ul>
                            </div>
                            <div class="responsibility-category">
                                <h3>Payment and Insurance</h3>
                                <ul>
                                    <li>Provide valid payment method or insurance information</li>
                                    <li>Pay all applicable fees and co-payments</li>
                                    <li>Notify us of insurance changes</li>
                                    <li>Understand your insurance coverage limitations</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="terms-section">
                        <h2>Online Services</h2>
                        <div class="online-terms">
                            <div class="online-category">
                                <h3><i class="fas fa-user-lock"></i> Account Security</h3>
                                <p>You are responsible for maintaining the confidentiality of your account credentials. Notify us immediately if you suspect unauthorized access to your account.</p>
                            </div>
                            <div class="online-category">
                                <h3><i class="fas fa-upload"></i> Prescription Uploads</h3>
                                <p>When uploading prescriptions, ensure images are clear and readable. We reserve the right to reject unclear or suspicious uploads.</p>
                            </div>
                        </div>
                    </div>

                    <div class="terms-section">
                        <h2>Limitation of Liability</h2>
                        <div class="liability-info">
                            <div class="liability-item">
                                <h3>Professional Services</h3>
                                <p>Our pharmacists provide services according to professional standards and regulations. We are not liable for adverse reactions when medications are used as directed.</p>
                            </div>
                            <div class="liability-item">
                                <h3>Product Information</h3>
                                <p>While we strive for accuracy, we are not liable for errors in manufacturer product information or packaging.</p>
                            </div>
                            <div class="liability-item">
                                <h3>Third-Party Services</h3>
                                <p>We are not responsible for issues with third-party services such as payment processors.</p>
                            </div>
                        </div>
                    </div>

                    <div class="terms-section">
                        <h2>Privacy and Confidentiality</h2>
                        <div class="privacy-terms">
                            <p>We are committed to protecting your health information in accordance with applicable privacy laws. Your medical information will only be shared with authorized parties as required for treatment, payment, or healthcare operations.</p>
                            <div class="privacy-highlights">
                                <div class="privacy-point">
                                    <i class="fas fa-shield-alt"></i>
                                    <p>HIPAA Compliance</p>
                                </div>
                                <div class="privacy-point">
                                    <i class="fas fa-lock"></i>
                                    <p>Secure Data Storage</p>
                                </div>
                                <div class="privacy-point">
                                    <i class="fas fa-user-shield"></i>
                                    <p>Limited Access</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="terms-section">
                        <h2>Prohibited Uses</h2>
                        <div class="prohibited-list">
                            <div class="prohibited-item">
                                <i class="fas fa-ban"></i>
                                <div>
                                    <h3>Fraudulent Activities</h3>
                                    <p>Any attempt to obtain medications through fraud, forgery, or misrepresentation.</p>
                                </div>
                            </div>
                            <div class="prohibited-item">
                                <i class="fas fa-ban"></i>
                                <div>
                                    <h3>Unauthorized Access</h3>
                                    <p>Attempting to access systems or information without proper authorization.</p>
                                </div>
                            </div>
                            <div class="prohibited-item">
                                <i class="fas fa-ban"></i>
                                <div>
                                    <h3>Harmful Activities</h3>
                                    <p>Using our services for any illegal or harmful purposes.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="terms-section">
                        <h2>Termination</h2>
                        <p>We reserve the right to terminate or suspend your access to our services at any time for violation of these terms, fraudulent activity, or other reasonable cause. You may also terminate your account at any time by contacting us.</p>
                        <div class="termination-effects">
                            <h3>Effects of Termination:</h3>
                            <ul>
                                <li>Loss of access to online services and account information</li>
                                <li>Cancellation of pending orders (where possible)</li>
                                <li>Retention of records as required by law</li>
                                <li>No refund of completed transactions</li>
                            </ul>
                        </div>
                    </div>

                    <div class="terms-section">
                        <h2>Changes to Terms</h2>
                        <p>We may update these Terms of Service from time to time. Changes will be posted on our website and, for significant changes, we will notify you directly. Your continued use of our services after changes are posted constitutes acceptance of the updated terms.</p>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <style>
        .terms-page {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 50px;
            padding: 40px 0;
            background: linear-gradient(135deg, #14b8a6, #0d9488);
            color: white;
            border-radius: 15px;
        }

        .page-header h1 {
            font-size: 2.5em;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .page-header p {
            font-size: 1.2em;
            opacity: 0.9;
            margin-bottom: 10px;
        }

        .last-updated {
            font-size: 0.9em;
            opacity: 0.8;
            font-style: italic;
        }

        .terms-content {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .terms-section {
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 2px solid #f1f5f9;
        }

        .terms-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .terms-section h2 {
            color: #0d9488;
            font-size: 1.8em;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .terms-section p {
            color: #4b5563;
            line-height: 1.7;
            margin-bottom: 15px;
        }

        .important-note {
            background: #fef3c7;
            border: 2px solid #f59e0b;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .important-note i {
            color: #d97706;
            font-size: 1.5em;
        }

        .important-note p {
            margin: 0;
            color: #92400e;
            font-weight: 600;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }

        .service-item {
            background: #f8fafc;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            border: 2px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .service-item:hover {
            border-color: #14b8a6;
            box-shadow: 0 8px 25px rgba(20, 184, 166, 0.1);
        }

        .service-item i {
            font-size: 2.5em;
            color: #14b8a6;
            margin-bottom: 15px;
        }

        .service-item h3 {
            color: #1f2937;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .prescription-rules {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
        }

        .rule-item {
            padding: 25px;
            border-radius: 12px;
        }

        .rule-item:first-child {
            background: #f0fdf4;
            border-left: 4px solid #22c55e;
        }

        .rule-item:last-child {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
        }

        .rule-item h3 {
            margin-bottom: 15px;
            font-weight: 600;
        }

        .rule-item:first-child h3 {
            color: #15803d;
        }

        .rule-item:last-child h3 {
            color: #dc2626;
        }

        .rule-item i {
            margin-right: 10px;
        }

        .rule-item ul {
            margin: 0;
            padding-left: 20px;
        }

        .rule-item li {
            margin-bottom: 8px;
            color: #4b5563;
            line-height: 1.6;
        }

        .responsibilities {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .responsibility-category {
            background: #f0fdfa;
            padding: 25px;
            border-radius: 12px;
            border-left: 4px solid #14b8a6;
        }

        .responsibility-category h3 {
            color: #0d9488;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .responsibility-category ul {
            margin: 0;
            padding-left: 20px;
        }

        .responsibility-category li {
            margin-bottom: 8px;
            color: #4b5563;
            line-height: 1.6;
        }

        .online-terms {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .online-category {
            background: #f8fafc;
            padding: 25px;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
        }

        .online-category h3 {
            color: #0d9488;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .online-category i {
            margin-right: 10px;
        }

        .liability-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .liability-item {
            background: #f8fafc;
            padding: 25px;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
        }

        .liability-item h3 {
            color: #1f2937;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .privacy-terms {
            background: #f0fdfa;
            padding: 25px;
            border-radius: 12px;
            border-left: 4px solid #14b8a6;
        }

        .privacy-highlights {
            display: flex;
            justify-content: space-around;
            margin-top: 20px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .privacy-point {
            text-align: center;
            flex: 1;
            min-width: 120px;
        }

        .privacy-point i {
            font-size: 2em;
            color: #14b8a6;
            margin-bottom: 10px;
        }

        .privacy-point p {
            color: #0d9488;
            font-weight: 600;
            margin: 0;
        }

        .prohibited-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .prohibited-item {
            display: flex;
            align-items: flex-start;
            gap: 20px;
            background: #fef2f2;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #ef4444;
        }

        .prohibited-item i {
            color: #ef4444;
            font-size: 1.5em;
            margin-top: 5px;
        }

        .prohibited-item h3 {
            color: #dc2626;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .prohibited-item p {
            margin: 0;
            color: #4b5563;
        }

        .termination-effects {
            background: #f8fafc;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }

        .termination-effects h3 {
            color: #1f2937;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .termination-effects ul {
            margin: 0;
            padding-left: 20px;
        }

        .termination-effects li {
            margin-bottom: 8px;
            color: #4b5563;
            line-height: 1.6;
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2em;
            }
            
            .terms-content {
                padding: 25px;
            }
            
            .services-grid, .prescription-rules, .responsibilities, .online-terms, .liability-info, .prohibited-list {
                grid-template-columns: 1fr;
            }
            
            .privacy-highlights {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</body>
</html>