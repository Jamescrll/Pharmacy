<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
	header("Location: ../authentication/login.php");
	exit();
}
include('../config/database.php');

// Fetch featured products (e.g., latest 6 products)
$featured_sql = "SELECT * FROM products WHERE status = 'active' ORDER BY created_at DESC LIMIT 6";
$featured_result = $conn->query($featured_sql);

// Fetch user's wishlist to mark products as wishlisted
$user_wishlist = [];
if (isset($_SESSION['user_id'])) {
    $wishlist_sql = "SELECT product_id FROM wishlist WHERE user_id = " . intval($_SESSION['user_id']);
    $wishlist_result = $conn->query($wishlist_sql);
    if ($wishlist_result) {
        while ($wish_row = $wishlist_result->fetch_assoc()) {
            $user_wishlist[] = $wish_row['product_id'];
        }
    }
}

// Check for profile update message
$profile_message = '';
if (isset($_SESSION['profile_message'])) {
    $profile_message = $_SESSION['profile_message'];
    unset($_SESSION['profile_message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Customer Dashboard</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../assets/favicon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon-16x16.png">
    <link rel="shortcut icon" href="../assets/favicon.ico">
    
    <link rel="stylesheet" href="../assets/customer-style.css?v=<?php echo time() . rand(1000,9999); ?>">
    <link rel="stylesheet" href="../assets/responsive-search-fix.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../assets/header-visibility-fix.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../assets/responsive-banners.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../assets/banner-indicators.css?v=<?php echo time(); ?>">
    <style>
        /* Force load sub-category styles */
        .category-item { position: relative !important; }
        .sub-category-list { z-index: 1000 !important; }
        
        /* Slideshow Priority Styles - High Specificity */
        body .hero-slideshow {
            position: relative !important;
            height: 70vh !important;
            min-height: 500px !important;
            overflow: hidden !important;
            margin-bottom: 0 !important;
            z-index: 1 !important;
            display: block !important;
            visibility: visible !important;
            background: #0f766e !important; /* Fallback background */
        }
        
        body .hero-slideshow .slide {
            position: absolute !important;
            top: 0 !important;
            left: 0 !important;
            width: 100% !important;
            height: 100% !important;
            opacity: 0 !important;
            transition: opacity 1s ease-in-out !important;
            display: flex !important;
            align-items: center !important;
            z-index: 1 !important;
        }
        
        body .hero-slideshow .slide.active {
            opacity: 1 !important;
            z-index: 2 !important;
        }
        
        /* Floating buttons container */
        .floating-buttons {
            position: fixed;
            bottom: 30px;
            right: 30px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            z-index: 1000;
        }
        
        /* Common styles for floating buttons */
        .floating-btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            cursor: pointer;
            transition: all 0.3s ease;
            color: white;
        }
        
        .floating-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.25);
        }
        
        .floating-btn i {
            font-size: 24px;
        }
        
        /* Feedback button specific styles */
        .floating-feedback {
            background-color: #14b8a6; /* Teal 500 color */
        }
        
        .floating-feedback:hover {
            background-color: #0d9488; /* Teal 600 for darker hover state */
        }
        
        /* FAQ button specific styles */
        .floating-faq {
            background-color: #8b5cf6; /* Purple 500 color */
        }
        
        .floating-faq:hover {
            background-color: #7c3aed; /* Purple 600 for darker hover state */
        }
        
        /* Tooltip styles */
        .btn-tooltip {
            position: absolute;
            right: 70px;
            background-color: #1f2937;
            color: white;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 500;
            white-space: nowrap;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .floating-btn:hover .btn-tooltip {
            opacity: 1;
            visibility: visible;
        }
        .category-toggle { cursor: pointer !important; }
        
        /* Compact Hero Section */
        .hero {
            min-height: 40vh; /* Reduced from default */
            padding: 20px 0; /* Smaller padding */
        }
        
        .hero-content {
            padding: 30px; /* Reduced padding */
            margin: 10px; /* Smaller margins */
        }
        
        .hero h1 {
            font-size: 2.2rem; /* Smaller heading */
            margin-bottom: 15px; /* Less spacing */
        }
        
        .hero-subtitle {
            font-size: 1rem; /* Smaller subtitle */
            margin-bottom: 20px; /* Less spacing */
        }
        
        .professional-badge {
            padding: 6px 15px; /* Smaller badge */
            font-size: 11px; /* Smaller text */
            margin-bottom: 15px; /* Less spacing */
        }
        
        .services-highlight {
            gap: 15px; /* Closer items */
            margin-bottom: 20px; /* Less spacing */
        }
        
        .service-item {
            padding: 10px 15px; /* Smaller padding */
            font-size: 14px; /* Smaller text */
        }
        
        .service-item i {
            font-size: 1rem; /* Smaller icons */
        }
        
        .btn-primary {
            padding: 12px 25px; /* Smaller button */
            font-size: 14px; /* Smaller text */
        }
        
        .hero-nav {
            width: 40px; /* Smaller nav buttons */
            height: 40px;
        }
        
        .hero-indicators span {
            width: 10px; /* Smaller indicators */
            height: 10px;
        }
        
        /* Mobile adjustments */
        @media (max-width: 768px) {
            .hero {
                min-height: 35vh; /* Even smaller on mobile */
                padding: 15px 0;
            }
            
            .hero-content {
                padding: 20px;
                margin: 5px;
            }
            
            .hero h1 {
                font-size: 1.8rem;
            }
            
            .hero-subtitle {
                font-size: 0.9rem;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    
    <?php include('customer_header.php'); ?>

    <!-- Profile Update Message -->
    <?php if (!empty($profile_message)): ?>
        <div id="profileUpdateAlert" style="position: fixed; top: 80px; right: 20px; z-index: 10000; max-width: 400px; padding: 16px 20px; background: linear-gradient(135deg, #d1fae5, #a7f3d0); color: #065f46; border: 1px solid #10b981; border-radius: 12px; box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3); font-weight: 600; display: flex; align-items: center; gap: 12px; animation: slideInFromRight 0.5s ease-out;">
            <i class="fas fa-check-circle" style="color: #10b981; font-size: 20px;"></i>
            <div>
                <div style="font-size: 14px; margin-bottom: 4px;">Profile Updated!</div>
                <div style="font-size: 12px; opacity: 0.8;"><?php echo strip_tags($profile_message); ?></div>
            </div>
            <button onclick="hideProfileAlert()" style="background: none; border: none; color: #065f46; font-size: 18px; cursor: pointer; opacity: 0.7; margin-left: auto;">&times;</button>
        </div>
        
        <style>
        @keyframes slideInFromRight {
            from {
                opacity: 0;
                transform: translateX(100%);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        </style>
        
        <script>
        function hideProfileAlert() {
            const alert = document.getElementById('profileUpdateAlert');
            if (alert) {
                alert.style.animation = 'slideOutToRight 0.5s ease-out forwards';
                setTimeout(() => alert.remove(), 500);
            }
        }
        
        // Auto-hide after 5 seconds
        setTimeout(hideProfileAlert, 5000);
        
        // Add slideOut animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideOutToRight {
                from {
                    opacity: 1;
                    transform: translateX(0);
                }
                to {
                    opacity: 0;
                    transform: translateX(100%);
                }
            }
        `;
        document.head.appendChild(style);
        </script>
    <?php endif; ?>

    <!-- Hero Slideshow Section -->
    <section class="hero-slideshow">
        <div class="slideshow-container">
            <!-- Slide 1 - Your Current Hero Design -->
            <div class="slide active">
                <div class="slide-background" style="background: linear-gradient(135deg, #0f766e 0%, #14b8a6 50%, #5eead4 100%);">
                    <div class="slide-overlay"></div>
                    <!-- Professional Decorative Elements -->
                    <div class="slide-decorations">
                        <div class="floating-element element-1">
                            <i class="fas fa-heartbeat"></i>
                        </div>
                        <div class="floating-element element-2">
                            <i class="fas fa-pills"></i>
                        </div>
                        <div class="floating-element element-3">
                            <i class="fas fa-user-md"></i>
                        </div>
                        <div class="floating-element element-4">
                            <i class="fas fa-prescription-bottle"></i>
                        </div>
                        <div class="geometric-shape shape-1"></div>
                        <div class="geometric-shape shape-2"></div>
                        <div class="particle-system">
                            <div class="particle particle-1"></div>
                            <div class="particle particle-2"></div>
                            <div class="particle particle-3"></div>
                            <div class="particle particle-4"></div>
                            <div class="particle particle-5"></div>
                        </div>
                    </div>
                </div>
                <div class="slide-content">
                    <div class="container">
                        <div class="slide-text">
                            <div class="slide-badge-pro">
                                <i class="fas fa-hospital-symbol"></i>
                                <span>Professional Care</span>
                            </div>
                            <h2 class="slide-title enhanced-title">
                                Your <span class="highlight-text">Health</span> is Our 
                                <span class="highlight-text">Priority</span>
                            </h2>
                            <p class="slide-description enhanced-description">
                                <i class="fas fa-quote-left quote-icon"></i>
                                Experience professional pharmaceutical care with our comprehensive range of medicines, 
                                expert consultation, and convenient pre-order system. Skip the wait and prioritize your wellness.
                            </p>
                            
                            <div class="hero-stats" style="display: flex; gap: 25px; margin: 18px 0; justify-content: flex-start;">
                                <div class="stat-item" style="text-align: center;">
                                    <div class="stat-number" style="font-size: 1.2rem; font-weight: bold; color: #ff4444;">Fast</div>
                                    <div class="stat-label" style="font-size: 0.75rem; opacity: 0.9;">ORDER PROCESSING</div>
                                </div>
                                <div class="stat-item" style="text-align: center;">
                                    <div class="stat-number" style="font-size: 1.2rem; font-weight: bold; color: #ff4444;">Trusted</div>
                                    <div class="stat-label" style="font-size: 0.75rem; opacity: 0.9;">SERVICE</div>
                                </div>
                                <div class="stat-item" style="text-align: center;">
                                    <div class="stat-number" style="font-size: 1.2rem; font-weight: bold; color: #ff4444;">Quality</div>
                                    <div class="stat-label" style="font-size: 0.75rem; opacity: 0.9;">AFFORDABLE CARE</div>
                                </div>
                            </div>

                            <div class="hero-actions" style="display: flex; gap: 15px; align-items: center;">
                                <a href="products.php" class="slide-btn" style="background: #dc2626; border: none; padding: 10px 20px; font-size: 13px;">
                                    <i class="fas fa-shopping-cart"></i>
                                    <span>Get Your Medicine</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide 2 - Quick Pickup System -->
            <div class="slide">
                <div class="slide-background" style="background: linear-gradient(135deg, #7c3aed 0%, #a855f7 50%, #c084fc 100%);">
                    <div class="slide-overlay"></div>
                    <!-- Professional Decorative Elements -->
                    <div class="slide-decorations">
                        <div class="floating-element element-1">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="floating-element element-2">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div class="floating-element element-3">
                            <i class="fas fa-hand-holding-medical"></i>
                        </div>
                        <div class="geometric-shape shape-1"></div>
                        <div class="geometric-shape shape-2"></div>
                    </div>
                </div>
                <div class="slide-content">
                    <div class="container">
                        <div class="slide-text">
                            <div class="slide-badge-pro">
                                <i class="fas fa-stopwatch"></i>
                                <span>Quick Service</span>
                            </div>
                            <h2 class="slide-title enhanced-title">Fast & Easy Medicine <span class="highlight-text">Pickup</span></h2>
                            <p class="slide-description enhanced-description">
                                <i class="fas fa-info-circle quote-icon"></i>
                                Pre-order your medicines online and pick them up quickly at our pharmacy counter
                            </p>
                            <div class="process-steps">
                                <div class="step">
                                    <div class="step-icon"><i class="fas fa-mouse-pointer"></i></div>
                                    <span>Order Online</span>
                                </div>
                                <div class="step">
                                    <div class="step-icon"><i class="fas fa-bell"></i></div>
                                    <span>Get Notified</span>
                                </div>
                                <div class="step">
                                    <div class="step-icon"><i class="fas fa-hand-holding"></i></div>
                                    <span>Quick Pickup</span>
                                </div>
                            </div>
                            <a href="my_orders.php" class="slide-btn enhanced-btn">
                                <i class="fas fa-list-ul"></i>
                                <span>View My Orders</span>
                                <i class="fas fa-arrow-right btn-arrow"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide 3 - Prescription Upload -->
            <div class="slide">
                <div class="slide-background" style="background: linear-gradient(135deg, #dc2626 0%, #ef4444 50%, #f87171 100%);">
                    <div class="slide-overlay"></div>
                    <!-- Professional Decorative Elements -->
                    <div class="slide-decorations">
                        <div class="floating-element element-1">
                            <i class="fas fa-file-medical"></i>
                        </div>
                        <div class="floating-element element-2">
                            <i class="fas fa-upload"></i>
                        </div>
                        <div class="floating-element element-3">
                            <i class="fas fa-stethoscope"></i>
                        </div>
                        <div class="geometric-shape shape-1"></div>
                        <div class="geometric-shape shape-2"></div>
                    </div>
                </div>
                <div class="slide-content">
                    <div class="container">
                        <div class="slide-text">
                            <div class="slide-badge-pro">
                                <i class="fas fa-prescription-bottle"></i>
                                <span>Prescription Medicines</span>
                            </div>
                            <h2 class="slide-title enhanced-title">Browse <span class="highlight-text">Prescription</span> Medicines</h2>
                            <p class="slide-description enhanced-description">
                                <i class="fas fa-pills quote-icon"></i>
                                Explore our wide range of prescription medicines for your healthcare needs
                            </p>
                            <div class="upload-steps">
                                <div class="upload-step">
                                    <div class="step-number">1</div>
                                    <span>Browse Medicines</span>
                                </div>
                                <div class="upload-step">
                                    <div class="step-number">2</div>
                                    <span>Add to Cart</span>
                                </div>
                                <div class="upload-step">
                                    <div class="step-number">3</div>
                                    <span>Order & Pickup</span>
                                </div>
                            </div>
                            <a href="products.php?category=prescription" class="slide-btn enhanced-btn">
                                <i class="fas fa-pills"></i>
                                <span>View Prescription Medicines</span>
                                <i class="fas fa-arrow-right btn-arrow"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide 4 - Trusted Pharmacy -->
            <div class="slide">
                <div class="slide-background" style="background: linear-gradient(135deg, #059669 0%, #10b981 50%, #34d399 100%);">
                    <div class="slide-overlay"></div>
                    <!-- Professional Decorative Elements -->
                    <div class="slide-decorations">
                        <div class="floating-element element-1">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="floating-element element-2">
                            <i class="fas fa-certificate"></i>
                        </div>
                        <div class="floating-element element-3">
                            <i class="fas fa-award"></i>
                        </div>
                        <div class="geometric-shape shape-1"></div>
                        <div class="geometric-shape shape-2"></div>
                    </div>
                </div>
                <div class="slide-content">
                    <div class="container">
                        <div class="slide-text">
                            <div class="slide-badge-pro">
                                <i class="fas fa-check-circle"></i>
                                <span>Licensed Pharmacy</span>
                            </div>
                            <h2 class="slide-title enhanced-title">Trusted <span class="highlight-text">Pharmaceutical Care</span></h2>
                            <p class="slide-description enhanced-description">
                                <i class="fas fa-heart quote-icon"></i>
                                Your trusted partner in health with licensed pharmacists and quality medicines
                            </p>
                            <div class="trust-features">
                                <div class="trust-item">
                                    <i class="fas fa-user-md"></i>
                                    <span>Licensed Pharmacists</span>
                                </div>
                                <div class="trust-item">
                                    <i class="fas fa-pills"></i>
                                    <span>Quality Medicines</span>
                                </div>
                                <div class="trust-item">
                                    <i class="fas fa-clock"></i>
                                    <span>Years of Service</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigation Arrows -->
            <button class="slide-nav prev" onclick="changeSlide(-1)">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button class="slide-nav next" onclick="changeSlide(1)">
                <i class="fas fa-chevron-right"></i>
            </button>

            <!-- Slide Indicators -->
            <div class="slide-indicators">
                <span class="indicator active" onclick="currentSlide(1)" title="Your Health Priority"></span>
                <span class="indicator" onclick="currentSlide(2)" title="Quick Pickup"></span>
                <span class="indicator" onclick="currentSlide(3)" title="Prescription Medicines"></span>
                <span class="indicator" onclick="currentSlide(4)" title="Trusted Pharmacy"></span>
            </div>
        </div>
    </section>

    <!-- Professional Hero Section (Hidden - now in slideshow) -->
    <section class="hero-professional" style="display: none;">
        <div class="hero-background">
            <div class="hero-overlay"></div>
            <div class="hero-decorative">
                <div class="floating-pill pill-1"><i class="fas fa-pills"></i></div>
                <div class="floating-pill pill-2"><i class="fas fa-capsules"></i></div>
                <div class="floating-pill pill-3"><i class="fas fa-prescription-bottle"></i></div>
                <div class="hero-pattern"></div>
            </div>
        </div>
        <div class="container">
            <div class="hero-grid">
                <div class="hero-content-left">
                    <!-- Removed Licensed & Trusted Pharmacy badge -->
                    <h1 class="hero-title">
                        Your <span class="gradient-text">Health</span> is Our 
                        <span class="gradient-text">Priority</span>
                    </h1>
                    <p class="hero-description">
                        Experience professional pharmaceutical care with our comprehensive range of medicines, 
                        expert consultation, and convenient pre-order system. Skip the wait and prioritize your wellness.
                    </p>
                    
                    <div class="hero-stats">
                        <div class="stat-item">
                            <div class="stat-number">Fast</div>
                            <div class="stat-label">Order Processing</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">Trusted</div>
                            <div class="stat-label">Service</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">Quality</div>
                            <div class="stat-label">Affordable Care</div>
                        </div>
                    </div>

                    <div class="hero-actions">
                        <a href="products.php" class="btn-hero-primary">
                            <i class="fas fa-shopping-cart"></i>
                            <span>Get Your Medicine</span>
                            <div class="btn-shine"></div>
                        </a>
                        <a href="products.php?category=Medicines" class="btn-hero-secondary">
                            <i class="fas fa-clipboard-list"></i>
                            <span>View My Orders</span>
                        </a>
                    </div>
                </div>
                

            </div>
        </div>
    </section>

    <style>
        /* Hero Slideshow Styles */
        .hero-slideshow {
            position: relative;
            height: 55vh;
            min-height: 400px;
            overflow: hidden;
            margin-bottom: 0;
            z-index: 1;
            display: block !important;
            visibility: visible !important;
        }

        .slideshow-container {
            position: relative;
            width: 100%;
            height: 100%;
        }

        .slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 1s ease-in-out;
            display: flex;
            align-items: center;
            z-index: 1;
        }

        .slide.active {
            opacity: 1 !important;
            z-index: 2;
        }

        .slide-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        .slide-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.3);
            z-index: 2;
        }

        .slide-content {
            position: relative;
            z-index: 3;
            width: 100%;
            padding: 0 20px;
        }

        .slide-text {
            max-width: 600px;
            color: white;
            animation: slideInUp 1s ease-out;
        }

        .slide.active .slide-text {
            animation: slideInUp 1s ease-out;
        }

        .slide-badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .slide-title {
            font-size: 2.8rem;
            font-weight: 700;
            margin-bottom: 15px;
            line-height: 1.1;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .slide-description {
            font-size: 1.1rem;
            margin-bottom: 20px;
            line-height: 1.4;
            opacity: 0.95;
        }

        .slide-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.9);
            color: #1f2937;
            padding: 12px 24px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .slide-btn:hover {
            background: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            color: #1f2937;
        }

        .slide-btn i {
            transition: transform 0.3s ease;
        }

        .slide-btn:hover i {
            transform: translateX(5px);
        }

        /* Navigation Arrows */
        .slide-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.2);
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            color: white;
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 4;
            backdrop-filter: blur(10px);
        }

        .slide-nav:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-50%) scale(1.1);
        }

        .slide-nav.prev {
            left: 30px;
        }

        .slide-nav.next {
            right: 30px;
        }

        /* Slide Indicators */
        .slide-indicators {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            z-index: 4;
        }

        .indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.4);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .indicator.active {
            background: white;
            transform: scale(1.2);
        }

        .indicator:hover {
            background: rgba(255, 255, 255, 0.7);
        }

        /* Animations */
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Hero Stats in Slideshow */
        .slide .hero-stats {
            display: flex;
            gap: 40px;
            margin: 30px 0;
            justify-content: flex-start;
            flex-wrap: wrap;
        }

        .slide .stat-item {
            text-align: center;
            flex: 1;
            min-width: 100px;
        }

        .slide .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #ff4444;
            display: block;
            margin-bottom: 5px;
        }

        .slide .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
            display: block;
            line-height: 1.3;
        }

        .slide .hero-actions {
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
            justify-content: flex-start;
        }

        /* Ensure buttons are responsive */
        .slide .slide-btn {
            min-width: 160px;
            text-align: center;
            white-space: nowrap;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .hero-slideshow {
                height: 65vh;
                min-height: 450px;
            }

            .slide-title {
                font-size: 3rem;
                line-height: 1.1;
            }

            .slide .hero-stats {
                gap: 30px;
                margin: 25px 0;
            }

            .slide .stat-number {
                font-size: 1.4rem;
            }

            .slide .stat-label {
                font-size: 0.85rem;
            }
        }

        @media (max-width: 768px) {
            .hero-slideshow {
                height: 50vh;
                min-height: 320px;
            }

            .slide-title {
                font-size: 1.8rem !important;
                line-height: 1.1;
                margin-bottom: 10px;
            }

            .slide-description {
                font-size: 0.85rem !important;
                line-height: 1.3;
                margin-bottom: 15px;
            }

            .slide .hero-stats {
                gap: 10px;
                margin: 15px 0;
                justify-content: space-between;
                flex-wrap: nowrap;
            }

            .slide .stat-item {
                min-width: 70px;
                flex: 1;
            }

            .slide .stat-number {
                font-size: 0.95rem;
                margin-bottom: 2px;
            }

            .slide .stat-label {
                font-size: 0.65rem;
                line-height: 1.1;
            }

            .slide .hero-actions {
                justify-content: center;
                gap: 8px;
                flex-direction: column;
                align-items: center;
                width: 100%;
            }

            .slide .slide-btn {
                width: 100%;
                max-width: 240px;
                padding: 10px 15px;
                font-size: 13px;
                justify-content: center;
            }

            .slide-nav {
                width: 35px;
                height: 35px;
                font-size: 14px;
            }

            .slide-nav.prev {
                left: 10px;
            }

            .slide-nav.next {
                right: 10px;
            }

            .slide-indicators {
                bottom: 15px;
            }

            .slide-text {
                text-align: center;
                max-width: 95%;
                margin: 0 auto;
                padding: 0 10px;
            }

            .slide-badge {
                font-size: 11px;
                padding: 4px 10px;
                margin-bottom: 10px;
            }
        }

        @media (max-width: 480px) {
            .hero-slideshow {
                height: 45vh;
                min-height: 280px;
            }

            .slide-title {
                font-size: 1.5rem !important;
                margin-bottom: 8px;
                line-height: 1.2;
            }

            .slide-description {
                font-size: 0.8rem !important;
                margin-bottom: 12px;
                line-height: 1.3;
            }

            .slide .hero-stats {
                gap: 8px;
                margin: 12px 0;
                justify-content: space-between;
            }

            .slide .stat-item {
                min-width: 60px;
            }

            .slide .stat-number {
                font-size: 0.85rem;
                margin-bottom: 1px;
            }

            .slide .stat-label {
                font-size: 0.6rem;
                line-height: 1.1;
            }

            .slide .slide-btn {
                padding: 8px 15px;
                font-size: 12px;
                max-width: 200px;
            }

            .slide-badge {
                font-size: 10px;
                padding: 3px 8px;
                margin-bottom: 8px;
            }

            .slide-text {
                padding: 0 8px;
            }

            .slide-nav {
                width: 30px;
                height: 30px;
                font-size: 12px;
            }

            .slide-nav.prev {
                left: 8px;
            }

            .slide-nav.next {
                right: 8px;
            }

            .slide-indicators {
                bottom: 12px;
                gap: 6px;
            }

            .indicator {
                width: 8px;
                height: 8px;
            }
        }

        /* Extra small screens and landscape phones */
        @media (max-width: 360px) {
            .hero-slideshow {
                height: 40vh;
                min-height: 250px;
            }

            .slide-title {
                font-size: 1.3rem !important;
                margin-bottom: 6px;
            }

            .slide-description {
                font-size: 0.75rem !important;
                margin-bottom: 10px;
            }

            .slide .hero-stats {
                gap: 6px;
                margin: 10px 0;
            }

            .slide .stat-item {
                min-width: 50px;
            }

            .slide .stat-number {
                font-size: 0.8rem;
            }

            .slide .stat-label {
                font-size: 0.55rem;
            }

            .slide .slide-btn {
                padding: 7px 12px;
                font-size: 11px;
                max-width: 180px;
            }

            .slide-text {
                padding: 0 5px;
            }
        }

        /* Landscape orientation adjustments */
        @media (max-height: 500px) and (orientation: landscape) {
            .hero-slideshow {
                height: 85vh;
                min-height: 250px;
            }

            .slide-title {
                font-size: 1.6rem !important;
                margin-bottom: 8px;
            }

            .slide-description {
                font-size: 0.8rem !important;
                margin-bottom: 12px;
            }

            .slide .hero-stats {
                margin: 10px 0;
            }

            .slide .hero-actions {
                gap: 6px;
            }

            .slide .slide-btn {
                padding: 8px 15px;
                font-size: 12px;
            }
        }

        /* Responsive Design for Professional Elements */
        @media (max-width: 768px) {
            .floating-element {
                font-size: 2rem;
                opacity: 0.7;
            }

            .geometric-shape.shape-1 {
                width: 150px;
                height: 150px;
                top: -75px;
                right: -75px;
            }

            .geometric-shape.shape-2 {
                width: 100px;
                height: 100px;
                bottom: -50px;
                left: -50px;
            }

            .slide-badge-pro {
                font-size: 12px;
                padding: 8px 15px;
                margin-bottom: 15px;
                gap: 6px;
            }

            .enhanced-description {
                padding-left: 25px;
            }

            .quote-icon {
                font-size: 1rem;
            }

            .process-steps {
                gap: 15px;
                margin: 20px 0;
            }

            .step {
                padding: 12px;
                font-size: 12px;
            }

            .step-icon {
                font-size: 1.2rem;
            }

            .upload-steps {
                gap: 12px;
                margin: 20px 0;
                font-size: 12px;
            }

            .step-number {
                width: 35px;
                height: 35px;
            }

            .trust-features, .offer-grid {
                gap: 15px;
                margin: 20px 0;
            }

            .trust-item, .offer-item {
                padding: 15px;
                max-width: 120px;
            }

            .trust-item i, .offer-item i {
                font-size: 1.5rem;
            }

            .discount {
                font-size: 9px;
            }
        }

        @media (max-width: 480px) {
            .floating-element {
                font-size: 1.5rem;
                opacity: 0.5;
            }

            .geometric-shape.shape-1 {
                width: 100px;
                height: 100px;
                top: -50px;
                right: -50px;
            }

            .geometric-shape.shape-2 {
                width: 80px;
                height: 80px;
                bottom: -40px;
                left: -40px;
            }

            .slide-badge-pro {
                font-size: 11px;
                padding: 6px 12px;
                margin-bottom: 12px;
                gap: 5px;
            }

            .enhanced-description {
                padding-left: 20px;
            }

            .process-steps {
                gap: 10px;
                margin: 15px 0;
                flex-wrap: wrap;
                justify-content: center;
            }

            .step {
                padding: 10px;
                font-size: 11px;
                min-width: 80px;
            }

            .step-icon {
                font-size: 1rem;
            }

            .upload-steps {
                gap: 10px;
                margin: 15px 0;
                font-size: 11px;
            }

            .step-number {
                width: 30px;
                height: 30px;
                font-size: 12px;
            }

            .trust-features, .offer-grid {
                gap: 10px;
                margin: 15px 0;
                flex-wrap: wrap;
                justify-content: center;
            }

            .trust-item, .offer-item {
                padding: 12px;
                max-width: 100px;
                width: 100%;
                min-width: 90px;
            }

            .trust-item i, .offer-item i {
                font-size: 1.3rem;
            }

            .discount {
                font-size: 8px;
                padding: 3px 6px;
            }

            .sparkle {
                width: 4px;
                height: 4px;
            }
        }

        @media (max-width: 360px) {
            .floating-element {
                font-size: 1.2rem;
                opacity: 0.4;
            }

            .slide-badge-pro {
                font-size: 10px;
                padding: 5px 10px;
                margin-bottom: 10px;
                gap: 4px;
            }

            .enhanced-description {
                padding-left: 18px;
            }

            .process-steps {
                gap: 8px;
                margin: 12px 0;
            }

            .step {
                padding: 8px;
                font-size: 10px;
                min-width: 70px;
            }

            .upload-steps {
                gap: 8px;
                margin: 12px 0;
                font-size: 10px;
            }

            .step-number {
                width: 25px;
                height: 25px;
                font-size: 11px;
            }

            .trust-item, .offer-item {
                padding: 10px;
                max-width: 90px;
            }

            .trust-item i, .offer-item i {
                font-size: 1.1rem;
            }
        }

        /* Professional Design Elements & Animations */
        .slide-decorations {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            overflow: hidden;
            z-index: 1;
        }

        .floating-element {
            position: absolute;
            color: rgba(255, 255, 255, 0.12);
            font-size: 2.2rem;
            animation: floatingAnimation 8s ease-in-out infinite;
        }

        .floating-element.element-1 {
            top: 15%;
            left: 8%;
            animation-delay: 0s;
        }

        .floating-element.element-2 {
            top: 25%;
            right: 12%;
            animation-delay: 2s;
        }

        .floating-element.element-3 {
            bottom: 30%;
            left: 10%;
            animation-delay: 4s;
        }

        .floating-element.element-4 {
            bottom: 20%;
            right: 8%;
            animation-delay: 6s;
        }

        .geometric-shape {
            position: absolute;
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: rotateShape 15s linear infinite;
        }

        .geometric-shape.shape-1 {
            width: 150px;
            height: 150px;
            top: -75px;
            right: -75px;
            animation-direction: normal;
        }

        .geometric-shape.shape-2 {
            width: 120px;
            height: 120px;
            bottom: -60px;
            left: -60px;
            animation-direction: reverse;
            animation-duration: 20s;
        }

        .particle-system {
            position: absolute;
            width: 100%;
            height: 100%;
        }

        .particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            animation: particleFloat 6s ease-in-out infinite;
        }

        .particle-1 { top: 20%; left: 15%; animation-delay: 0s; }
        .particle-2 { top: 40%; right: 20%; animation-delay: 1s; }
        .particle-3 { bottom: 30%; left: 25%; animation-delay: 2s; }
        .particle-4 { bottom: 45%; right: 15%; animation-delay: 3s; }
        .particle-5 { top: 60%; left: 50%; animation-delay: 4s; }

        /* Enhanced Badges */
        .slide-badge-pro {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(15px);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 15px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            animation: badgePulse 3s ease-in-out infinite;
        }

        /* Removed special-badge and glow-effect - not needed for trusted pharmacy theme */

        /* Enhanced Titles */
        .enhanced-title {
            position: relative;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
            animation: titleSlideIn 1s ease-out;
        }

        .highlight-text {
            color: #fbbf24 !important;
            text-shadow: 0 0 20px rgba(251, 191, 36, 0.5);
            animation: textGlow 2s ease-in-out infinite alternate;
        }

        /* Enhanced Descriptions */
        .enhanced-description {
            position: relative;
            padding-left: 25px;
            animation: descriptionSlideIn 1s ease-out 0.3s both;
        }

        .quote-icon {
            position: absolute;
            left: 0;
            top: 2px;
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.7);
            animation: iconBounce 2s ease-in-out infinite;
        }

        /* Process Steps */
        .process-steps {
            display: flex;
            gap: 15px;
            margin: 18px 0;
            justify-content: center;
            animation: stepsSlideIn 1s ease-out 0.6s both;
        }

        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.15);
            padding: 12px;
            border-radius: 12px;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
            animation: stepFloat 3s ease-in-out infinite;
            font-size: 12px;
        }

        .step:nth-child(2) { animation-delay: 0.5s; }
        .step:nth-child(3) { animation-delay: 1s; }

        .step:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.25);
        }

        .step-icon {
            font-size: 1.2rem;
            margin-bottom: 3px;
        }

        /* Upload Steps */
        .upload-steps {
            display: flex;
            gap: 12px;
            margin: 18px 0;
            justify-content: center;
            animation: stepsSlideIn 1s ease-out 0.6s both;
        }

        .upload-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .step-number {
            width: 35px;
            height: 35px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            border: 2px solid rgba(255, 255, 255, 0.4);
            animation: numberPulse 2s ease-in-out infinite;
            font-size: 14px;
        }

        .upload-step:nth-child(2) .step-number { animation-delay: 0.5s; }
        .upload-step:nth-child(3) .step-number { animation-delay: 1s; }

        /* Trust Features & Offer Grid */
        .trust-features, .offer-grid {
            display: flex;
            gap: 15px;
            margin: 18px 0;
            justify-content: center;
            animation: gridSlideIn 1s ease-out 0.6s both;
        }

        .trust-item, .offer-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.15);
            padding: 15px;
            border-radius: 12px;
            backdrop-filter: blur(10px);
            flex: 1;
            max-width: 130px;
            transition: all 0.3s ease;
            animation: offerFloat 3s ease-in-out infinite;
            font-size: 12px;
        }

        .trust-item:nth-child(2), .offer-item:nth-child(2) { animation-delay: 0.5s; }
        .trust-item:nth-child(3) { animation-delay: 1s; }

        .trust-item:hover, .offer-item:hover {
            transform: translateY(-8px);
            background: rgba(255, 255, 255, 0.25);
        }

        .offer-item i {
            font-size: 1.6rem;
            margin-bottom: 3px;
        }

        /* Removed discount styling - not needed for trusted pharmacy theme */

        /* Enhanced Buttons */
        .enhanced-btn {
            position: relative;
            overflow: hidden;
            animation: buttonSlideIn 1s ease-out 0.9s both;
        }

        .enhanced-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .enhanced-btn:hover::before {
            left: 100%;
        }

        .btn-arrow {
            transition: transform 0.3s ease;
        }

        .enhanced-btn:hover .btn-arrow {
            transform: translateX(5px);
        }

        .special-btn {
            background: linear-gradient(45deg, #fbbf24, #f59e0b) !important;
            color: #1f2937 !important;
            box-shadow: 0 4px 15px rgba(251, 191, 36, 0.3);
        }

        .special-btn:hover {
            box-shadow: 0 6px 20px rgba(251, 191, 36, 0.4);
            transform: translateY(-2px);
        }

        .trust-btn {
            background: rgba(255, 255, 255, 0.9) !important;
            color: #047857 !important;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }

        .trust-btn:hover {
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
            transform: translateY(-2px);
            background: white !important;
        }

        /* Removed sparkle effects - not needed for trusted pharmacy theme */

        /* Professional Animations */
        @keyframes floatingAnimation {
            0%, 100% { transform: translateY(0) rotate(0deg); opacity: 0.1; }
            50% { transform: translateY(-20px) rotate(10deg); opacity: 0.2; }
        }

        @keyframes rotateShape {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @keyframes particleFloat {
            0%, 100% { transform: translateY(0); opacity: 0.3; }
            50% { transform: translateY(-15px); opacity: 0.6; }
        }

        @keyframes badgePulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        /* Removed shimmer effect - not needed for trusted pharmacy theme */

        @keyframes titleSlideIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes textGlow {
            0% { text-shadow: 0 0 20px rgba(251, 191, 36, 0.5); }
            100% { text-shadow: 0 0 30px rgba(251, 191, 36, 0.8); }
        }

        @keyframes descriptionSlideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes iconBounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-5px); }
            60% { transform: translateY(-3px); }
        }

        @keyframes stepsSlideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes stepFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-3px); }
        }

        @keyframes numberPulse {
            0%, 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(255, 255, 255, 0.4); }
            50% { transform: scale(1.1); box-shadow: 0 0 0 10px rgba(255, 255, 255, 0); }
        }

        @keyframes gridSlideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes offerFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        /* Removed discount blink animation - not needed for trusted pharmacy theme */

        @keyframes buttonSlideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Removed sparkle animation - not needed for trusted pharmacy theme */

        /* Professional Hero Section Styles */
        .hero-professional {
            position: relative;
            min-height: 60vh;
            display: flex;
            align-items: center;
            overflow: hidden;
            background: linear-gradient(135deg, #0f766e 0%, #14b8a6 50%, #5eead4 100%);
        }

        .hero-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 118, 110, 0.1);
            backdrop-filter: blur(1px);
        }

        .hero-decorative {
            position: absolute;
            width: 100%;
            height: 100%;
        }

        .floating-pill {
            position: absolute;
            color: rgba(255, 255, 255, 0.1);
            font-size: 2rem;
            animation: float 6s ease-in-out infinite;
        }

        .pill-1 {
            top: 20%;
            right: 10%;
            animation-delay: 0s;
        }

        .pill-2 {
            top: 60%;
            right: 5%;
            animation-delay: 2s;
        }

        .pill-3 {
            top: 40%;
            right: 15%;
            animation-delay: 4s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(10deg); }
        }

        .hero-pattern {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.05) 2px, transparent 2px),
                radial-gradient(circle at 80% 30%, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 100px 100px, 50px 50px;
        }

        .hero-grid {
            position: relative;
            z-index: 2;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 55vh;
            text-align: center;
        }

        .hero-content-left {
            color: white;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 12px 20px;
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 30px;
            animation: slideInUp 0.8s ease-out;
        }

        .hero-title {
            font-size: 2.8rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 20px;
            animation: slideInUp 0.8s ease-out 0.2s both;
        }

        .gradient-text {
            background: linear-gradient(45deg, #ef4444, #b91c1c);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-description {
            font-size: 1.1rem;
            line-height: 1.6;
            opacity: 0.9;
            margin-bottom: 30px;
            max-width: 90%;
            animation: slideInUp 0.8s ease-out 0.4s both;
        }

        .hero-stats {
            display: flex;
            gap: 30px;
            margin-bottom: 35px;
            animation: slideInUp 0.8s ease-out 0.6s both;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #ef4444;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .hero-actions {
            display: flex;
            gap: 20px;
            animation: slideInUp 0.8s ease-out 0.8s both;
        }

        .btn-hero-primary {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: linear-gradient(45deg, #ef4444, #b91c1c);
            color: #fff;
            padding: 10px 20px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(239, 68, 68, 0.3);
        }

        .btn-hero-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(239, 68, 68, 0.4);
        }

        .btn-shine {
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s ease;
        }

        .btn-hero-primary:hover .btn-shine {
            left: 100%;
        }

        .btn-hero-secondary {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            color: white;
            padding: 10px 20px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 500;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }

        .btn-hero-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }



        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero-stats {
                justify-content: center;
            }
        }

        @media (max-width: 768px) {
            .hero-professional {
                min-height: 60vh;
                padding: 30px 0;
            }
            
            .hero-grid {
                min-height: 50vh;
            }
            
            .hero-title {
                font-size: 2.2rem;
                margin-bottom: 15px;
            }
            
            .hero-description {
                max-width: 100%;
                font-size: 1rem;
                margin-bottom: 25px;
            }
            
            .hero-stats {
                gap: 25px;
                margin-bottom: 30px;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .stat-label {
                font-size: 0.8rem;
            }
            
            .hero-actions {
                flex-direction: row;
                gap: 15px;
                justify-content: center;
                align-items: center;
                flex-wrap: wrap;
                width: 100%;
            }
            
            .btn-hero-primary,
            .btn-hero-secondary {
                padding: 8px 14px;
                font-size: 0.85rem;
                white-space: nowrap;
            }
        }

        @media (max-width: 480px) {
            .hero-professional {
                min-height: 55vh;
                padding: 20px 0;
            }
            
            .hero-grid {
                min-height: 45vh;
            }
            
            .hero-title {
                font-size: 1.8rem;
                line-height: 1.2;
            }
            
            .hero-description {
                font-size: 0.9rem;
                line-height: 1.5;
            }
            
            .hero-stats {
                gap: 20px;
                margin-bottom: 25px;
            }
            
            .stat-number {
                font-size: 1.3rem;
            }
            
            .hero-actions {
                flex-direction: column;
                gap: 12px;
                align-items: center;
                justify-content: center;
                width: 100%;
            }
            
            .btn-hero-primary,
            .btn-hero-secondary {
                width: 100%;
                max-width: 280px;
                justify-content: center;
                padding: 14px 20px;
            }
        }
    </style>

    <!-- Promotional Banners -->
    <section class="promo-banners">
        <div class="container">
            <!-- Mobile indicator dots for scrolling -->
            <div class="scroll-indicator">
                <span class="dot active"></span>
                <span class="dot"></span>
                <span class="dot"></span>
            </div>
            <!-- Use regular grid for desktop/tablet and switch to scrollable for mobile -->
            <div class="banner-grid banner-grid-scroll">
                <div class="banner banner-1">
                    <div class="banner-content">
                        <h3>Yvette Farmacia</h3>
                        <h2>Pre-Order Online</h2>
                        <p>Order your medicines online and pick up at our store</p>
                        <div class="discount-badge">Convenient Service</div>
                        <button class="btn-banner" onclick="window.location.href='products.php'">Order Now</button>
                    </div>
                    <div class="banner-image">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                </div>
                
                <div class="banner banner-2">
                    <div class="banner-content">
                        <h3>Store Schedule</h3>
                        <h2>Visit Us Anytime</h2>
                        <p>We're open daily to serve your health needs</p>
                        <div class="discount-badge" style="font-weight:bold; font-size:13px; line-height:1.4; text-align:center;">
                            <strong>Opening Hours</strong><br>
                            6AM - 7:30PM<br>
                            <small>Monday to Sunday</small>
                        </div>
                        <button class="btn-banner" onclick="window.location.href='products.php'">Visit Now</button>
                    </div>
                    <div class="banner-image">
                        <i class="fas fa-user-md"></i>
                    </div>
                </div>
                
                <div class="banner banner-3">
                    <div class="banner-content">
                        <h3>Quality Medicines</h3>
                        <h2>Trusted Brands</h2>
                        <p>Authentic and affordable prescription medicines</p>
                        <div class="discount-badge">Senior Discount Available</div>
                        <button class="btn-banner" onclick="window.location.href='products.php'">Shop Now</button>
                    </div>
                    <div class="banner-image">
                        <i class="fas fa-pills"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products Section -->
    <section class="featured-products">
        <div class="container">
            <div class="section-header">
                <h2>Our Featured Products</h2>
                <p>Discover our carefully selected range of medicines and health products for your wellness needs.</p>
                <a href="products.php" class="btn-secondary">
                    <i class="fas fa-shopping-cart"></i>
                    View All Products
                </a>
            </div>
            
            <div class="products-grid">
                <?php if ($featured_result && $featured_result->num_rows > 0): ?>
                    <?php while ($row = $featured_result->fetch_assoc()): ?>
                        <?php 
                        // Debug: Show image path (remove this later)
                        // echo "<!-- Debug: Image path for " . $row['product_name'] . " is: " . $row['image_path'] . " -->";
                        ?>
                        <?php include('product_card_template.php'); ?>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-products-found" style="grid-column: 1 / -1;">
                        <i class="fas fa-pills"></i>
                        <h3>No Featured Products Yet</h3>
                        <p>Products will appear here once they are added by the branch manager.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Bottom CTA Section -->
    <section class="bottom-cta">
        <div class="container">
            <div class="cta-content">
                <div class="cta-image">
                    <div class="product-showcase">
                        <div class="product-item">
                            <i class="fas fa-pills"></i>
                            <span>Prescription Medicines</span>
                        </div>
                        <div class="product-item">
                            <i class="fas fa-heart"></i>
                            <span>Health Supplements</span>
                        </div>
                        <div class="product-item">
                            <i class="fas fa-shield-alt"></i>
                            <span>100% SAFE & SECURE</span>
                        </div>
                    </div>
                </div>
                
                <div class="cta-text">
                    <div class="cta-subtitle">Top Health Savings</div>
                    <h2>Naturally Good <span class="highlight">For You</span></h2>
                    <p>Experience the best in pharmaceutical care with our comprehensive range of medicines, health products, and professional consultation services.</p>
                    <a href="#" class="btn-primary">
                        <i class="fas fa-shopping-cart"></i>
                        Start Shopping
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Quick Actions Section -->
    <section class="health-tips-section" style="background:#f8fafc; padding:40px 0;">
        <div class="container">
            <div style="max-width:900px; margin:0 auto;">
                <h2 style="color:#0d9488; font-weight:700; margin-bottom:28px; text-align:center;">Health Tips & Reminders</h2>
                <div class="tips-grid responsive-tips-grid" style="display:grid; grid-template-columns:repeat(4,1fr); gap:24px;">
                    <div class="tip-card" style="background:#fff; border-radius:14px; box-shadow:0 4px 18px rgba(0,0,0,0.07); padding:28px 18px; text-align:center; display:flex; flex-direction:column; align-items:center;">
                        <i class="fas fa-clock" style="color:#ef4444; font-size:2em; margin-bottom:12px;"></i>
                        <div style="font-weight:600; color:#374151; margin-bottom:6px;">Take Medicines On Time</div>
                        <div style="font-size:0.98em; color:#6b7280;">Follow your doctor’s prescription schedule for best results.</div>
                    </div>
                    <div class="tip-card" style="background:#fff; border-radius:14px; box-shadow:0 4px 18px rgba(0,0,0,0.07); padding:28px 18px; text-align:center; display:flex; flex-direction:column; align-items:center;">
                        <i class="fas fa-user-md" style="color:#0d9488; font-size:2em; margin-bottom:12px;"></i>
                        <div style="font-weight:600; color:#374151; margin-bottom:6px;">Consult Your Pharmacist</div>
                        <div style="font-size:0.98em; color:#6b7280;">Ask for advice on safe and proper medication use.</div>
                    </div>
                    <div class="tip-card" style="background:#fff; border-radius:14px; box-shadow:0 4px 18px rgba(0,0,0,0.07); padding:28px 18px; text-align:center; display:flex; flex-direction:column; align-items:center;">
                        <i class="fas fa-file-medical" style="color:#f59e0b; font-size:2em; margin-bottom:12px;"></i>
                        <div style="font-weight:600; color:#374151; margin-bottom:6px;">Keep Prescriptions Updated</div>
                        <div style="font-size:0.98em; color:#6b7280;">Store your prescriptions in a safe place and update as needed.</div>
                    </div>
                    <div class="tip-card" style="background:#fff; border-radius:14px; box-shadow:0 4px 18px rgba(0,0,0,0.07); padding:28px 18px; text-align:center; display:flex; flex-direction:column; align-items:center;">
                        <i class="fas fa-thermometer-half" style="color:#6366f1; font-size:2em; margin-bottom:12px;"></i>
                        <div style="font-weight:600; color:#374151; margin-bottom:6px;">Store Medicines Properly</div>
                        <div style="font-size:0.98em; color:#6b7280;">Keep medicines in a cool, dry place away from sunlight.</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include('footer.php'); ?>

    <script>
        // Simple JavaScript for interactive elements
        document.addEventListener('DOMContentLoaded', function() {
            // Side Drawer
            const drawerToggleBtn = document.getElementById('drawerToggleBtn');
            const sideDrawer = document.getElementById('sideDrawer');
            const drawerOverlay = document.getElementById('drawerOverlay');
            const drawerCloseBtn = document.getElementById('drawerCloseBtn');

            function openDrawer() {
                sideDrawer.classList.add('open');
                drawerOverlay.style.display = 'block';
                document.body.classList.add('no-scroll');
            }

            function closeDrawer() {
                sideDrawer.classList.remove('open');
                drawerOverlay.style.display = 'none';
                document.body.classList.remove('no-scroll');
            }

            if (drawerToggleBtn) {
                drawerToggleBtn.addEventListener('click', openDrawer);
            }
            if (drawerCloseBtn) {
                drawerCloseBtn.addEventListener('click', closeDrawer);
            }
            if (drawerOverlay) {
                drawerOverlay.addEventListener('click', closeDrawer);
            }

            // Category and sub-category toggle functionality
            const categoryToggles = document.querySelectorAll('.category-toggle');
            const subCategoryToggles = document.querySelectorAll('.sub-category-toggle');
            
            console.log('Found category toggles:', categoryToggles.length);
            console.log('Found sub-category toggles:', subCategoryToggles.length);
            
            // Main category toggles
            categoryToggles.forEach(toggle => {
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    console.log('Category toggle clicked');
                    
                    const categoryItem = this.closest('.category-item');
                    const subCategoryList = categoryItem.querySelector('.sub-category-list');
                    const icon = this.querySelector('i');
                    
                    if (!subCategoryList) {
                        console.error('Sub-category list not found');
                        return;
                    }
                    
                    if (subCategoryList.classList.contains('open')) {
                        // Close this category
                        subCategoryList.classList.remove('open');
                        icon.classList.remove('fa-chevron-up');
                        icon.classList.add('fa-chevron-down');
                        console.log('Closed category');
                    } else {
                        // Close other open categories first
                        document.querySelectorAll('.sub-category-list.open').forEach(list => {
                            list.classList.remove('open');
                        });
                        document.querySelectorAll('.category-toggle i').forEach(i => {
                            i.classList.remove('fa-chevron-up');
                            i.classList.add('fa-chevron-down');
                        });
                        
                        // Open this category
                        subCategoryList.classList.add('open');
                        icon.classList.remove('fa-chevron-down');
                        icon.classList.add('fa-chevron-up');
                        console.log('Opened category');
                    }
                });
            });
            
            // Sub-category toggles (for sub-sub-categories)
            subCategoryToggles.forEach(toggle => {
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    console.log('Sub-category toggle clicked');
                    
                    const subCategoryItem = this.closest('.sub-category-item');
                    const subSubCategoryList = subCategoryItem.querySelector('.sub-sub-category-list');
                    const icon = this.querySelector('i');
                    
                    if (!subSubCategoryList) {
                        console.error('Sub-sub-category list not found');
                        return;
                    }
                    
                    if (subSubCategoryList.classList.contains('open')) {
                        // Close this sub-category
                        subSubCategoryList.classList.remove('open');
                        icon.classList.remove('fa-chevron-down');
                        icon.classList.add('fa-chevron-right');
                        console.log('Closed sub-category');
                    } else {
                        // Close other open sub-sub-categories in the same parent
                        const parentSubCategory = this.closest('.sub-category-list');
                        if (parentSubCategory) {
                            parentSubCategory.querySelectorAll('.sub-sub-category-list.open').forEach(list => {
                                list.classList.remove('open');
                            });
                            parentSubCategory.querySelectorAll('.sub-category-toggle i').forEach(i => {
                                i.classList.remove('fa-chevron-down');
                                i.classList.add('fa-chevron-right');
                            });
                        }
                        
                        // Open this sub-category
                        subSubCategoryList.classList.add('open');
                        icon.classList.remove('fa-chevron-right');
                        icon.classList.add('fa-chevron-down');
                        console.log('Opened sub-category');
                    }
                });
            });

            // Add navigation functionality for category links
            // Handle main category links (like Medicine, Milk, etc.)
            const categoryLinks = document.querySelectorAll('.category-link');
            categoryLinks.forEach(link => {
                // Skip if it's just a toggle, handle only clickable category names
                const categoryText = link.textContent.trim();
                if (categoryText && !link.classList.contains('category-toggle')) {
                    link.style.cursor = 'pointer';
                    link.addEventListener('click', function(e) {
                        if (e.target.closest('.category-toggle')) return; // Don't interfere with toggle
                        
                        console.log('Main category clicked:', categoryText);
                        const encodedCategory = encodeURIComponent(categoryText);
                        window.location.href = `products.php?category=${encodedCategory}`;
                    });
                }
            });

            // Handle sub-category links (like Prescription, OTC, Vitamins)
            const subCategoryLinks = document.querySelectorAll('.sub-category-link');
            subCategoryLinks.forEach(link => {
                const subCategoryText = link.textContent.trim();
                if (subCategoryText && !link.classList.contains('sub-category-toggle')) {
                    link.style.cursor = 'pointer';
                    link.addEventListener('click', function(e) {
                        if (e.target.closest('.sub-category-toggle')) return; // Don't interfere with toggle
                        
                        console.log('Sub-category clicked:', subCategoryText);
                        
                        // Find the main category
                        const categoryItem = this.closest('.category-item');
                        const mainCategoryText = categoryItem.querySelector('.category-link').textContent.trim();
                        
                        const encodedCategory = encodeURIComponent(mainCategoryText);
                        const encodedSubCategory = encodeURIComponent(subCategoryText);
                        window.location.href = `products.php?category=${encodedCategory}&sub_category=${encodedSubCategory}`;
                    });
                }
            });

            // Handle all sidebar navigation links (including sub-sub-categories)
            const sidebarLinks = document.querySelectorAll('#sideDrawer a[href*="products.php"]');
            sidebarLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    console.log('Sidebar link clicked:', this.href);
                    // Let the default behavior handle the navigation
                    // The href already contains the proper parameters
                    // Don't prevent default - let the browser handle the navigation normally
                });
            });

            // Add to cart functionality (legacy - keeping for compatibility)
            const addButtons = document.querySelectorAll('.btn-add:not([onclick])');
            addButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const productId = this.getAttribute('data-product-id');
                    if (productId) {
                        addToCart(productId);
                    }
                });
            });
            
            // Search functionality
            const searchInput = document.querySelector('.search-bar input');
            const searchButton = document.querySelector('.search-bar button');
            
            function performSearch() {
                const searchTerm = searchInput.value.trim();
                if (searchTerm) {
                    // Redirect to products page with search parameter
                    window.location.href = 'products.php?search=' + encodeURIComponent(searchTerm);
                }
            }
            
            searchButton.addEventListener('click', performSearch);
            
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    performSearch();
                }
            });
            
            // Smooth scrolling for anchor links
            const anchorLinks = document.querySelectorAll('a[href^="#"]');
            anchorLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href').substring(1);
                    const targetElement = document.getElementById(targetId);
                    if (targetElement) {
                        targetElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });

            // Hero slideshow
            const slider = document.getElementById('customerHero');
            if (slider) {
                const slides = Array.from(slider.querySelectorAll('.slide'));
                const prevBtn = slider.querySelector('.hero-prev');
                const nextBtn = slider.querySelector('.hero-next');
                const indicators = Array.from(document.querySelectorAll('.hero-indicators span'));

                let current = 0;
                let autoplayTimer = null;
                const AUTOPLAY_MS = 5000;
                const IDLE_HIDE_MS = 2000;
                let hideButtonsTimer = null;

                function showSlide(index) {
                    slides[current].classList.remove('active');
                    indicators[current]?.classList.remove('active');
                    current = (index + slides.length) % slides.length;
                    slides[current].classList.add('active');
                    indicators[current]?.classList.add('active');
                }

                function next() { showSlide(current + 1); }
                function prev() { showSlide(current - 1); }

                function startAutoplay() {
                    stopAutoplay();
                    autoplayTimer = setInterval(next, AUTOPLAY_MS);
                }

                function stopAutoplay() {
                    if (autoplayTimer) {
                        clearInterval(autoplayTimer);
                        autoplayTimer = null;
                    }
                }

                nextBtn.addEventListener('click', () => { next(); startAutoplay(); });
                prevBtn.addEventListener('click', () => { prev(); startAutoplay(); });

                indicators.forEach((dot, idx) => {
                    dot.addEventListener('click', () => { showSlide(idx); startAutoplay(); });
                });

                slider.addEventListener('mouseenter', stopAutoplay);
                slider.addEventListener('mouseleave', startAutoplay);

                // Hide/show nav buttons on inactivity
                function scheduleHide() {
                    if (hideButtonsTimer) clearTimeout(hideButtonsTimer);
                    prevBtn.classList.remove('is-hidden');
                    nextBtn.classList.remove('is-hidden');
                    hideButtonsTimer = setTimeout(() => {
                        prevBtn.classList.add('is-hidden');
                        nextBtn.classList.add('is-hidden');
                    }, IDLE_HIDE_MS);
                }

                ['mousemove','touchstart','click','keydown'].forEach(evt => {
                    slider.addEventListener(evt, scheduleHide);
                });

                // Start hidden after initial delay
                scheduleHide();

                startAutoplay();
            }
        });

        // Add to Cart function
        function addToCart(productId, quantity = 1) {
            if (!productId) {
                showNotification('Invalid product ID', 'error');
                return;
            }

            // Find the button for this product
            const button = document.querySelector(`[data-product-id="${productId}"].btn-add`);
            
            // Show loading state
            if (button) {
                button.disabled = true;
                button.classList.add('btn-loading');
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
            }

            // Create form data
            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('quantity', quantity);

            // Send AJAX request
            fetch('add_to_cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update cart counters
                    updateCartCounters({
                        item_count: data.cartItemCount,
                        total_amount: data.cartTotal
                    });

                    // Refresh cart data in header
                    if (window.refreshCartData) {
                        window.refreshCartData();
                    }

                // Show success feedback
                if (button) {
                    button.classList.remove('btn-loading');
                    button.classList.add('btn-success');
                    button.innerHTML = '<i class="fas fa-check"></i> Added';
                    
                    setTimeout(() => {
                        button.classList.remove('btn-success');
                        button.innerHTML = '<i class="fas fa-cart-plus"></i> Add to Cart';
                        button.disabled = false;
                    }, 1500);
                }                    showNotification(data.message || 'Product added to cart!', 'success');
                } else {
                // Show error feedback
                if (button) {
                    button.classList.remove('btn-loading');
                    button.classList.add('btn-error');
                    button.innerHTML = '<i class="fas fa-exclamation"></i> Error';
                    
                    setTimeout(() => {
                        button.classList.remove('btn-error');
                        button.innerHTML = '<i class="fas fa-cart-plus"></i> Add to Cart';
                        button.disabled = false;
                    }, 1500);
                }                    showNotification(data.message || 'Failed to add product to cart', 'error');
                }
            })
            .catch(error => {
                console.error('Error adding to cart:', error);
                
                // Reset button state
                if (button) {
                    button.classList.remove('btn-loading', 'btn-success', 'btn-error');
                    button.innerHTML = '<i class="fas fa-cart-plus"></i> Add to Cart';
                    button.disabled = false;
                }

                showNotification('Network error occurred', 'error');
            });
        }

        // Fixed Add to Cart function - completely prevents icon duplication
        function addToCartFixed(productId, quantity = 1) {
            const button = document.querySelector(`[data-product-id="${productId}"].btn-add`);
            if (!button) return;

            // Debug: Clear any existing duplicated content first
            const cleanContent = '<i class="fas fa-cart-plus"></i> Add to Cart';
            
            // Always reset to clean state first
            button.innerHTML = cleanContent;
            
            // Show loading
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';

            // AJAX call
            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('quantity', quantity);

            fetch('add_to_cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateCartCounters({
                        item_count: data.cartItemCount,
                        total_amount: data.cartTotal
                    });

                    // Refresh cart data in header
                    if (window.refreshCartData) {
                        window.refreshCartData();
                    }

                    // Success state
                    button.innerHTML = '<i class="fas fa-check"></i> Added';
                    button.style.backgroundColor = '#14b8a6';
                    
                    setTimeout(() => {
                        // Always restore to the same clean content
                        button.innerHTML = cleanContent;
                        button.style.backgroundColor = '';
                        button.disabled = false;
                    }, 1500);

                    showNotification(data.message || 'Product added to cart!', 'success');
                } else {
                    // Error state
                    button.innerHTML = '<i class="fas fa-exclamation"></i> Error';
                    button.style.backgroundColor = '#ef4444';
                    
                    setTimeout(() => {
                        button.innerHTML = cleanContent;
                        button.style.backgroundColor = '';
                        button.disabled = false;
                    }, 1500);

                    showNotification(data.message || 'Failed to add product to cart', 'error');
                }
            })
            .catch(error => {
                console.error('Error adding to cart:', error);
                button.innerHTML = cleanContent;
                button.style.backgroundColor = '';
                button.disabled = false;
                showNotification('Network error occurred', 'error');
            });
        }

        // Function to update cart counters in header (both desktop and mobile)
        function updateCartCounters(totals) {
            // Update ALL cart item count badges (both desktop and mobile)
            const cartCountElements = document.querySelectorAll('.cart .count');
            cartCountElements.forEach(element => {
                if (element) {
                    element.textContent = totals.item_count || 0;
                }
            });
            
            // Update ALL cart total amounts (both desktop and mobile)
            const cartTotalElements = document.querySelectorAll('.cart .total');
            cartTotalElements.forEach(element => {
                if (element) {
                    element.textContent = '₱' + (totals.total_amount || '0.00');
                }
            });
        }

        // Function to show notifications (simple toast notification)
        function showNotification(message, type = 'info') {
            // Remove existing notifications
            const existingNotification = document.querySelector('.cart-notification');
            if (existingNotification) {
                existingNotification.remove();
            }
            
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `cart-notification cart-notification-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            `;
            
            // Add styles
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: ${type === 'success' ? '#14b8a6' : type === 'error' ? '#ef4444' : '#3b82f6'};
                color: white;
                padding: 12px 16px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 10000;
                display: flex;
                align-items: center;
                gap: 8px;
                font-size: 14px;
                font-weight: 500;
                transform: translateX(100%);
                transition: transform 0.3s ease;
            `;
            
            document.body.appendChild(notification);
            
            // Animate in
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 100);
            
            // Remove after 3 seconds
            setTimeout(() => {
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 300);
            }, 3000);
        }
    </script>

    <!-- Hero Slideshow JavaScript -->
    <script>
        let currentSlideIndex = 0;
        const slides = document.querySelectorAll('.slide');
        const indicators = document.querySelectorAll('.indicator');
        const totalSlides = slides.length;

        // Auto-slide functionality
        let slideInterval;

        function showSlide(index) {
            // Remove active class from all slides and indicators
            slides.forEach(slide => slide.classList.remove('active'));
            indicators.forEach(indicator => indicator.classList.remove('active'));

            // Add active class to current slide and indicator
            slides[index].classList.add('active');
            indicators[index].classList.add('active');
        }

        function nextSlide() {
            currentSlideIndex = (currentSlideIndex + 1) % totalSlides;
            showSlide(currentSlideIndex);
        }

        function prevSlide() {
            currentSlideIndex = (currentSlideIndex - 1 + totalSlides) % totalSlides;
            showSlide(currentSlideIndex);
        }

        function changeSlide(direction) {
            clearInterval(slideInterval);
            if (direction === 1) {
                nextSlide();
            } else {
                prevSlide();
            }
            startAutoSlide();
        }

        function currentSlide(index) {
            clearInterval(slideInterval);
            currentSlideIndex = index - 1;
            showSlide(currentSlideIndex);
            startAutoSlide();
        }

        function startAutoSlide() {
            slideInterval = setInterval(nextSlide, 5000); // Change slide every 5 seconds
        }

        // Initialize slideshow
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Slideshow initializing...');
            console.log('Slides found:', slides.length);
            console.log('Indicators found:', indicators.length);
            
            if (slides.length > 0) {
                showSlide(0);
                startAutoSlide();
                console.log('Slideshow started successfully');
            } else {
                console.error('No slides found!');
            }

            // Pause auto-slide on hover
            const slideshowContainer = document.querySelector('.slideshow-container');
            if (slideshowContainer) {
                slideshowContainer.addEventListener('mouseenter', () => {
                    clearInterval(slideInterval);
                });

                slideshowContainer.addEventListener('mouseleave', () => {
                    startAutoSlide();
                });
            }

            // Keyboard navigation
            document.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowLeft') {
                    changeSlide(-1);
                } else if (e.key === 'ArrowRight') {
                    changeSlide(1);
                }
            });
        });

        // Add touch/swipe support for mobile
        let touchStartX = 0;
        let touchEndX = 0;

        document.addEventListener('touchstart', function(e) {
            touchStartX = e.changedTouches[0].screenX;
        });

        document.addEventListener('touchend', function(e) {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        });

        function handleSwipe() {
            const swipeThreshold = 50;
            const diff = touchStartX - touchEndX;

            if (Math.abs(diff) > swipeThreshold) {
                if (diff > 0) {
                    // Swipe left - next slide
                    changeSlide(1);
                } else {
                    // Swipe right - previous slide
                    changeSlide(-1);
                }
            }
        }
    </script>

    <?php // include('include_header_fix.php'); ?>
    <script src="../assets/banner-indicators-improved.js?v=<?php echo time(); ?>"></script>
    <script src="../assets/remove-navigation.js?v=<?php echo time(); ?>"></script>
    
    <!-- Floating Buttons -->
    <div class="floating-buttons">
        <a href="faq.php" class="floating-btn floating-faq">
            <span class="btn-tooltip">Frequently Asked Questions</span>
            <i class="fas fa-question"></i>
        </a>
        <a href="feedback.php" class="floating-btn floating-feedback">
            <span class="btn-tooltip">Share Your Feedback</span>
            <i class="fas fa-comment-alt"></i>
        </a>
    </div>
</body>
</html>