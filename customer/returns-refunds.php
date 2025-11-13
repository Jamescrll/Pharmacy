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
    <title>Returns & Refunds - Pharmacy Management System</title>
    <link rel="stylesheet" href="customer-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Back Button -->
    <a href="javascript:history.back()" class="back-button">
        <i class="fas fa-arrow-left"></i>
        Back
    </a>
    
    <div class="main-content">
        <div class="container">
            <div class="policy-page">
                <div class="page-header">
                    <h1><i class="fas fa-undo-alt"></i> Returns & Refunds Policy</h1>
                    <p>Your satisfaction is our priority. Learn about our return and refund procedures.</p>
                </div>

                <div class="policy-content">
                    <div class="policy-section">
                        <h2>Return Eligibility</h2>
                        <ul>
                            <li>Products must be returned within 30 days of purchase</li>
                            <li>Items must be in original packaging and unopened</li>
                            <li>Original receipt or order confirmation required</li>
                            <li>Prescription medications cannot be returned for safety reasons</li>
                            <li>Temperature-sensitive products must be returned within 24 hours</li>
                        </ul>
                    </div>

                    <div class="policy-section">
                        <h2>Non-Returnable Items</h2>
                        <ul>
                            <li>Prescription medications (per FDA regulations)</li>
                            <li>Opened or used personal care items</li>
                            <li>Medical devices that have been removed from packaging</li>
                            <li>Expired products due to customer delay</li>
                            <li>Special order items (unless defective)</li>
                        </ul>
                    </div>

                    <div class="policy-section">
                        <h2>Return Process</h2>
                        <ol>
                            <li><strong>Contact Us:</strong> Call or visit any branch location</li>
                            <li><strong>Provide Information:</strong> Present receipt and explain reason for return</li>
                            <li><strong>Product Inspection:</strong> Our staff will verify product condition</li>
                            <li><strong>Processing:</strong> Approved returns processed within 3-5 business days</li>
                            <li><strong>Refund:</strong> Money returned via original payment method</li>
                        </ol>
                    </div>

                    <div class="policy-section">
                        <h2>Refund Methods</h2>
                        <div class="refund-methods">
                            <div class="method-card">
                                <i class="fas fa-money-bill-wave"></i>
                                <h3>Cash</h3>
                                <p>Immediate cash refund for cash purchases</p>
                            </div>
                            <div class="method-card">
                                <i class="fas fa-exchange-alt"></i>
                                <h3>Store Credit</h3>
                                <p>Exchange for other products of equal or greater value</p>
                            </div>
                        </div>
                    </div>

                    <div class="policy-section">
                        <h2>Contact Information</h2>
                        <div class="contact-grid">
                            <div class="contact-item">
                                <i class="fas fa-phone"></i>
                                <h4>Phone</h4>
                                <p>(555) 123-PHARMACY</p>
                            </div>
                            <div class="contact-item">
                                <i class="fas fa-envelope"></i>
                                <h4>Email</h4>
                                <p>returns@pharmacy.com</p>
                            </div>
                            <div class="contact-item">
                                <i class="fas fa-clock"></i>
                                <h4>Business Hours</h4>
                                <p>Mon-Sun: 6AM-7:30PM</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .back-button {
            position: fixed;
            top: 20px;
            left: 20px;
            background: #14b8a6;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 10px rgba(20, 184, 166, 0.3);
            transition: all 0.3s ease;
            z-index: 1000;
        }
        
        .back-button:hover {
            background: #0d9488;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(20, 184, 166, 0.4);
            color: white;
            text-decoration: none;
        }
        
        .back-button i {
            font-size: 16px;
        }

        .policy-page {
            max-width: 1000px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 40px;
            padding: 40px 20px;
            background: linear-gradient(135deg, #14b8a6 0%, #0d9488 100%);
            color: white;
            border-radius: 15px;
        }

        .page-header h1 {
            font-size: 2.5em;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .page-header i {
            margin-right: 15px;
        }

        .page-header p {
            font-size: 1.2em;
            opacity: 0.9;
            margin: 0;
        }

        .policy-content {
            background: white;
            border-radius: 15px;
            padding: 40px;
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
            margin-bottom: 20px;
            font-weight: 600;
        }

        .policy-section ul, .policy-section ol {
            margin-left: 20px;
            line-height: 1.8;
        }

        .policy-section li {
            margin-bottom: 10px;
            color: #4b5563;
        }

        .refund-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-top: 25px;
        }

        .method-card {
            background: #f8fafc;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            border: 2px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .method-card:hover {
            border-color: #14b8a6;
            box-shadow: 0 8px 25px rgba(20, 184, 166, 0.1);
        }

        .method-card i {
            font-size: 2.5em;
            color: #14b8a6;
            margin-bottom: 15px;
        }

        .method-card h3 {
            color: #1f2937;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .special-cases {
            margin-top: 25px;
        }

        .case-item {
            background: #f0fdfa;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #14b8a6;
        }

        .case-item h3 {
            color: #0d9488;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .case-item i {
            color: #f59e0b;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-top: 25px;
        }

        .contact-item {
            text-align: center;
            padding: 25px;
            background: #f8fafc;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }

        .contact-item i {
            font-size: 2em;
            color: #14b8a6;
            margin-bottom: 15px;
        }

        .contact-item h4 {
            color: #1f2937;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .contact-item p {
            color: #6b7280;
            margin: 0;
            line-height: 1.6;
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2em;
            }
            
            .policy-content {
                padding: 25px;
            }
            
            .refund-methods,
            .contact-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>