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
    <title>Privacy Policy - Pharmacy Management System</title>
    <link rel="stylesheet" href="customer-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="main-content">
        <div class="container">
            <div class="policy-page">
                <div class="page-header">
                    <h1><i class="fas fa-shield-alt"></i> Privacy Policy</h1>
                    <p>Your privacy is important to us. Learn how we collect, use, and protect your personal information.</p>
                    <div class="last-updated">Last updated: October 25, 2025</div>
                </div>

                <div class="policy-content">
                    <div class="policy-section">
                        <h2>Information We Collect</h2>
                        <div class="info-types">
                            <div class="info-type">
                                <h3><i class="fas fa-user"></i> Personal Information</h3>
                                <ul>
                                    <li>Name, address, phone number, and email address</li>
                                    <li>Date of birth and government-issued ID information</li>
                                    <li>Health insurance information and membership details</li>
                                    <li>Emergency contact information</li>
                                </ul>
                            </div>
                            <div class="info-type">
                                <h3><i class="fas fa-prescription-bottle-alt"></i> Health Information</h3>
                                <ul>
                                    <li>Prescription medications and dosage information</li>
                                    <li>Medical conditions and allergies</li>
                                    <li>Healthcare provider information</li>
                                    <li>Pharmacy transaction history</li>
                                </ul>
                            </div>
                            <div class="info-type">
                                <h3><i class="fas fa-credit-card"></i> Payment Information</h3>
                                <ul>
                                    <li>Credit/debit card information (securely processed)</li>
                                    <li>Billing address and payment preferences</li>
                                    <li>Transaction history and receipts</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="policy-section">
                        <h2>How We Use Your Information</h2>
                        <div class="usage-grid">
                            <div class="usage-item">
                                <i class="fas fa-pills"></i>
                                <h3>Pharmaceutical Services</h3>
                                <p>Process prescriptions, provide medication counseling, and ensure safe dispensing practices.</p>
                            </div>
                            <div class="usage-item">
                                <i class="fas fa-shopping-cart"></i>
                                <h3>Order Processing</h3>
                                <p>Complete purchases, arrange delivery, and provide customer support for your orders.</p>
                            </div>
                            <div class="usage-item">
                                <i class="fas fa-bell"></i>
                                <h3>Health Reminders</h3>
                                <p>Send refill reminders, medication alerts, and important health notifications.</p>
                            </div>
                            <div class="usage-item">
                                <i class="fas fa-chart-line"></i>
                                <h3>Service Improvement</h3>
                                <p>Analyze usage patterns to improve our services and develop new features.</p>
                            </div>
                        </div>
                    </div>

                    <div class="policy-section">
                        <h2>Information Sharing</h2>
                        <div class="sharing-policy">
                            <div class="sharing-allowed">
                                <h3><i class="fas fa-check-circle"></i> We May Share Information With:</h3>
                                <ul>
                                    <li><strong>Healthcare Providers:</strong> Your doctors and other healthcare professionals involved in your care</li>
                                    <li><strong>Insurance Companies:</strong> For claims processing and coverage verification</li>
                                    <li><strong>Legal Authorities:</strong> When required by law or to protect public health</li>
                                    <li><strong>Service Providers:</strong> Trusted partners who help us operate our services</li>
                                </ul>
                            </div>
                            <div class="sharing-restricted">
                                <h3><i class="fas fa-times-circle"></i> We Never:</h3>
                                <ul>
                                    <li>Sell your personal information to third parties</li>
                                    <li>Share medical information for marketing purposes</li>
                                    <li>Disclose information without proper authorization</li>
                                    <li>Use your data for purposes unrelated to healthcare</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="policy-section">
                        <h2>Data Security</h2>
                        <div class="security-measures">
                            <div class="security-item">
                                <i class="fas fa-lock"></i>
                                <h3>Encryption</h3>
                                <p>All sensitive data is encrypted using industry-standard protocols both in transit and at rest.</p>
                            </div>
                            <div class="security-item">
                                <i class="fas fa-server"></i>
                                <h3>Secure Servers</h3>
                                <p>Our systems are hosted in secure data centers with 24/7 monitoring and access controls.</p>
                            </div>
                            <div class="security-item">
                                <i class="fas fa-user-shield"></i>
                                <h3>Access Controls</h3>
                                <p>Only authorized personnel can access your information on a need-to-know basis.</p>
                            </div>
                            <div class="security-item">
                                <i class="fas fa-clipboard-check"></i>
                                <h3>Regular Audits</h3>
                                <p>We conduct regular security audits and compliance reviews to maintain data protection.</p>
                            </div>
                        </div>
                    </div>

                    <div class="policy-section">
                        <h2>Your Rights</h2>
                        <div class="rights-list">
                            <div class="right-item">
                                <h3><i class="fas fa-eye"></i> Right to Access</h3>
                                <p>You can request a copy of all personal information we have about you.</p>
                            </div>
                            <div class="right-item">
                                <h3><i class="fas fa-edit"></i> Right to Correction</h3>
                                <p>You can request corrections to any inaccurate or incomplete information.</p>
                            </div>
                            <div class="right-item">
                                <h3><i class="fas fa-trash-alt"></i> Right to Deletion</h3>
                                <p>You can request deletion of your personal information, subject to legal requirements.</p>
                            </div>
                            <div class="right-item">
                                <h3><i class="fas fa-download"></i> Data Portability</h3>
                                <p>You can request your data in a portable format to transfer to another provider.</p>
                            </div>
                        </div>
                    </div>

                    <div class="policy-section">
                        <h2>Cookies and Tracking</h2>
                        <div class="cookies-info">
                            <p>We use cookies and similar technologies to:</p>
                            <ul>
                                <li>Remember your preferences and login information</li>
                                <li>Analyze website traffic and usage patterns</li>
                                <li>Provide personalized content and recommendations</li>
                                <li>Ensure website security and prevent fraud</li>
                            </ul>
                            <p>You can control cookie settings through your browser, but some features may not work properly if cookies are disabled.</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <style>
        .policy-page {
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

        .policy-content {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .policy-section {
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 2px solid #f1f5f9;
        }

        .policy-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .policy-section h2 {
            color: #0d9488;
            font-size: 1.8em;
            margin-bottom: 25px;
            font-weight: 600;
        }

        .info-types {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .info-type {
            background: #f0fdfa;
            padding: 25px;
            border-radius: 12px;
            border-left: 4px solid #14b8a6;
        }

        .info-type h3 {
            color: #0d9488;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .info-type i {
            margin-right: 10px;
        }

        .info-type ul {
            margin: 0;
            padding-left: 20px;
        }

        .info-type li {
            margin-bottom: 8px;
            color: #4b5563;
            line-height: 1.6;
        }

        .usage-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }

        .usage-item {
            background: #f8fafc;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            border: 2px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .usage-item:hover {
            border-color: #14b8a6;
            box-shadow: 0 8px 25px rgba(20, 184, 166, 0.1);
        }

        .usage-item i {
            font-size: 2.5em;
            color: #14b8a6;
            margin-bottom: 15px;
        }

        .usage-item h3 {
            color: #1f2937;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .usage-item p {
            color: #6b7280;
            line-height: 1.6;
        }

        .sharing-policy {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
        }

        .sharing-allowed, .sharing-restricted {
            padding: 25px;
            border-radius: 12px;
        }

        .sharing-allowed {
            background: #f0fdf4;
            border-left: 4px solid #22c55e;
        }

        .sharing-restricted {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
        }

        .sharing-allowed h3 {
            color: #15803d;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .sharing-restricted h3 {
            color: #dc2626;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .sharing-allowed i {
            color: #22c55e;
            margin-right: 10px;
        }

        .sharing-restricted i {
            color: #ef4444;
            margin-right: 10px;
        }

        .security-measures {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }

        .security-item {
            background: #f8fafc;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
        }

        .security-item i {
            font-size: 2.5em;
            color: #14b8a6;
            margin-bottom: 15px;
        }

        .security-item h3 {
            color: #1f2937;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .rights-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .right-item {
            background: #f0fdfa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #14b8a6;
        }

        .right-item h3 {
            color: #0d9488;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .right-item i {
            margin-right: 10px;
        }

        .cookies-info {
            background: #f8fafc;
            padding: 25px;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
        }

        .cookies-info ul {
            margin: 15px 0;
            padding-left: 20px;
        }

        .cookies-info li {
            margin-bottom: 8px;
            color: #4b5563;
            line-height: 1.6;
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2em;
            }
            
            .policy-content {
                padding: 25px;
            }
            
            .info-types, .usage-grid, .sharing-policy, .security-measures, .rights-list {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>