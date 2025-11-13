<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yvette Farmacia - We create solutions for your health</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/pharmacy_system/assets/favicon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/pharmacy_system/assets/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/pharmacy_system/assets/favicon-16x16.png">
    <link rel="shortcut icon" href="/pharmacy_system/assets/favicon.ico">
    
    <link rel="stylesheet" href="/pharmacy_system/assets/style.css?v=1">
    <link rel="stylesheet" href="/pharmacy_system/assets/customer-style.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<?php
// Database connection
require_once 'config/environment.php';
$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
<body>
    <header class="lp-header">
        <div class="container lp-header-row">
            <a class="lp-brand" href="#">
                <img src="assets/logo.png" alt="Yvette Farmacia Logo">
                <span>Yvette Farmacia</span>
            </a>
            <nav class="lp-nav">
                <a href="#home" class="active">Home</a>
                <a href="#about">About us</a>
                <a href="#services">Services</a>
                <a href="#products">Products</a>
                <a href="#contact">Contact</a>
            </nav>
            <div class="lp-cta-group">
                <a class="lp-btn lp-btn-text" href="authentication/login.php">Sign in</a>
                <a class="lp-btn lp-btn-primary" href="authentication/register.php">Sign up</a>
            </div>
        </div>
    </header>

    <main>
        <section id="home" class="lp-hero">
            <div class="container lp-hero-grid">
                <div class="lp-hero-copy">
                    <h1>We create <span class="accent">solutions</span> for your health</h1>
                    <p>Your trusted pharmacy partner dedicated to providing quality healthcare products and professional service for your wellness needs.</p>
                    <div class="lp-hero-actions">
                        <a href="authentication/register.php" class="lp-btn lp-btn-primary">Get Started</a>
                        <a href="#services" class="lp-explore"><i class="fa-solid fa-circle-play"></i> Explore more</a>
                    </div>
                </div>
            </div>
        </section>

        <section id="services" class="lp-services">
            <div class="container">
                <h2>We Provide The Best <span class="accent">Services</span></h2>
                <p class="lp-sub">We offer a wide range of pharmacy and healthcare services.</p>
                <div class="lp-card-grid">
                    <div class="lp-card">
                        <div class="lp-card-icon yellow"><i class="fa-solid fa-stethoscope"></i></div>
                        <h3>Pharmacy Consultation</h3>
                        <p>Get expert advice from our licensed pharmacists at our store.</p>
                    </div>
                    <div class="lp-card">
                        <div class="lp-card-icon green"><i class="fa-solid fa-hand-holding-medical"></i></div>
                        <h3>Medication</h3>
                        <p>Affordable prescription and OTC medicines available at our store.</p>
                    </div>
                    <div class="lp-card">
                        <div class="lp-card-icon purple"><i class="fa-solid fa-bullhorn"></i></div>
                        <h3>Health Education</h3>
                        <p>Providing health information and medicine guidance to our customers.</p>
                    </div>
                    <div class="lp-card">
                        <div class="lp-card-icon orange"><i class="fa-solid fa-shopping-cart"></i></div>
                        <h3>Pre-Order</h3>
                        <p>You can pre-order medicines online and pick them up at our store.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="products" class="lp-products">
            <div class="container">
                <h2>Featured <span class="accent">Products</span></h2>
                <p class="lp-sub">Discover our wide range of quality medicines and healthcare products.</p>
                <div class="lp-product-grid">
                    <?php
                    // Get 8 featured products from database
                    $sql = "SELECT id, product_name, price, image_path, category, sub_category 
                            FROM products 
                            WHERE status = 'active' AND image_path IS NOT NULL 
                            ORDER BY created_at DESC 
                            LIMIT 8";
                    
                    $result = $conn->query($sql);
                    
                    if ($result && $result->num_rows > 0) {
                        while ($product = $result->fetch_assoc()) {
                            $productName = htmlspecialchars($product['product_name']);
                            $price = number_format($product['price'], 2);
                            $imagePath = htmlspecialchars($product['image_path']);
                            $category = htmlspecialchars($product['category']);
                            $subCategory = htmlspecialchars($product['sub_category']);
                            
                            // Clean image path - remove ../ if present
                            $imagePath = str_replace('../', '', $imagePath);
                            
                            echo '<div class="lp-product-card">';
                            echo '<div class="product-image">';
                            echo '<img src="' . $imagePath . '" alt="' . $productName . '" onerror="this.src=\'assets/default-product.svg\'">';
                            echo '</div>';
                            echo '<div class="product-info">';
                            echo '<div class="product-category">' . $category;
                            if (!empty($subCategory)) {
                                echo ' • ' . $subCategory;
                            }
                            echo '</div>';
                            echo '<h4>' . $productName . '</h4>';
                            echo '<div class="product-price">₱' . $price . '</div>';
                            echo '<button class="product-btn" onclick="showLoginAlert()">Add to Cart</button>';
                            echo '</div>';
                            echo '</div>';
                        }
                    } else {
                        // Fallback content if no products available
                        echo '<div class="lp-product-card">';
                        echo '<div class="product-image">';
                        echo '<img src="assets/default-product.svg" alt="Paracetamol">';
                        echo '</div>';
                        echo '<div class="product-info">';
                        echo '<div class="product-category">Medicine • OTC</div>';
                        echo '<h4>Paracetamol 500mg</h4>';
                        echo '<div class="product-price">₱8.00</div>';
                        echo '<button class="product-btn" onclick="showLoginAlert()">Add to Cart</button>';
                        echo '</div>';
                        echo '</div>';
                        
                        echo '<div class="lp-product-card">';
                        echo '<div class="product-image">';
                        echo '<img src="assets/default-product.svg" alt="Biogesic">';
                        echo '</div>';
                        echo '<div class="product-info">';
                        echo '<div class="product-category">Medicine • OTC</div>';
                        echo '<h4>Biogesic 500mg</h4>';
                        echo '<div class="product-price">₱6.50</div>';
                        echo '<button class="product-btn" onclick="showLoginAlert()">Add to Cart</button>';
                        echo '</div>';
                        echo '</div>';
                    }
                    ?>
                </div>
                <div class="product-cta">
                    <a href="authentication/login.php" class="lp-btn lp-btn-primary">Browse All Products</a>
                </div>
            </div>
        </section>

        <section class="lp-steps">
            <div class="container lp-steps-grid">
                <div class="lp-steps-art">
                    <div class="lp-hero-blob small"></div>
                    <i class="fa-solid fa-tablet-screen-button"></i>
                </div>
                <div class="lp-steps-copy">
                    <h2>How It <span class="accent">Works!</span></h2>
                    <p>Getting your prescription medicines from Yvette Farmacia is easy. Follow our simple 5-step process.</p>
                    <ol class="lp-steps-list">
                        <li><span>1</span> Submit your prescription</li>
                        <li><span>2</span> Pre-order online</li>
                        <li><span>3</span> Visit our store</li>
                        <li><span>4</span> Pick up your medicines</li>
                        <li><span>5</span> Payment</li>
                    </ol>
                    <div class="lp-hero-actions">
                        <a href="authentication/register.php" class="lp-btn lp-btn-primary">Get Started</a>
                        <a href="#about" class="lp-btn lp-btn-outline">Learn more</a>
                    </div>
                </div>
            </div>
        </section>

        <section id="about" class="lp-agency">
            <div class="container lp-agency-grid">
                <div class="lp-agency-copy">
                    <h2>Our <span class="accent">Pharmacy</span></h2>
                    <p>With years of experience in healthcare, we are committed to providing quality medicines and professional pharmaceutical services. Our licensed pharmacists ensure every prescription is handled with care and expertise for your safety and well-being.</p>
                    <a href="#contact" class="lp-btn lp-btn-outline">Learn more</a>
                </div>
                <div class="lp-agency-art">
                    <div class="map-container">
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3873.327611736541!2d120.914663913196!3d13.87934880647168!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x33bd0a1e5f76ee51%3A0x39ae03149a2c160a!2sYvette%20Farmacia!5e0!3m2!1sen!2sph!4v1762852261589!5m2!1sen!2sph" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                </div>
            </div>
        </section>

        <section class="lp-testimonials">
            <div class="container">
                <h2>What <span class="accent">Customers</span> Say!</h2>
                <div class="lp-testimonial-row">
                    <?php
                    // Get latest 3 feedback entries with 4 stars and above only
                    $sql = "SELECT name, message, rating, created_at 
                            FROM feedback 
                            WHERE rating >= 4
                            ORDER BY created_at DESC 
                            LIMIT 3";
                    
                    $result = $conn->query($sql);
                    
                    if ($result && $result->num_rows > 0) {
                        while ($feedback = $result->fetch_assoc()) {
                            $customerName = htmlspecialchars($feedback['name']);
                            $message = htmlspecialchars(substr($feedback['message'], 0, 100));
                            if (strlen($feedback['message']) > 100) {
                                $message .= '...';
                            }
                            $rating = intval($feedback['rating']);
                            
                            echo '<div class="lp-t-card">';
                            echo '<div class="customer-rating">';
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= $rating) {
                                    echo '<i class="fas fa-star"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>';
                                }
                            }
                            echo '</div>';
                            echo '<h4>' . $customerName . '</h4>';
                            echo '<p>' . $message . '</p>';
                            echo '</div>';
                        }
                    } else {
                        // Fallback content if no feedback yet or table doesn't exist
                        echo '<div class="lp-t-card">';
                        echo '<div class="customer-rating">';
                        for ($i = 1; $i <= 5; $i++) {
                            echo '<i class="fas fa-star"></i>';
                        }
                        echo '</div>';
                        echo '<h4>Maria Santos</h4>';
                        echo '<p>Excellent service and quality medicines. Very professional staff!</p>';
                        echo '</div>';
                        
                        echo '<div class="lp-t-card">';
                        echo '<div class="customer-rating">';
                        for ($i = 1; $i <= 5; $i++) {
                            echo '<i class="fas fa-star"></i>';
                        }
                        echo '</div>';
                        echo '<h4>Juan Dela Cruz</h4>';
                        echo '<p>Fast service and helpful pharmacist consultation. Highly recommended!</p>';
                        echo '</div>';
                        
                        echo '<div class="lp-t-card">';
                        echo '<div class="customer-rating">';
                        for ($i = 1; $i <= 4; $i++) {
                            echo '<i class="fas fa-star"></i>';
                        }
                        echo '<i class="far fa-star"></i>';
                        echo '</div>';
                        echo '<h4>Ana Reyes</h4>';
                        echo '<p>Good prices and convenient location. Will definitely come back.</p>';
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>
        </section>

        <section id="contact" class="lp-contact">
            <div class="container">
                <h2>Contact <span class="accent">Us</span></h2>
                <p class="lp-sub">Get in touch with us for any questions about our products and services.</p>
                
                <div class="contact-grid">
                    <div class="contact-form">
                        <h3>Send us a Message</h3>
                        <form id="contactForm">
                            <div class="form-group">
                                <input type="text" id="name" name="name" placeholder="Your Name" required>
                            </div>
                            <div class="form-group">
                                <input type="email" id="email" name="email" placeholder="Your Email" required>
                            </div>
                            <div class="form-group">
                                <input type="tel" id="phone" name="phone" placeholder="Your Phone Number">
                            </div>
                            <div class="form-group">
                                <input type="text" id="subject" name="subject" placeholder="Subject" required>
                            </div>
                            <div class="form-group">
                                <textarea id="message" name="message" placeholder="Your Message" rows="5" required></textarea>
                            </div>
                            <button type="submit" id="submitBtn" class="contact-submit-btn">
                                <i class="fas fa-paper-plane"></i> Send Message
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <section class="lp-final-cta">
            <div class="container">
                <div class="final-cta-content">
                    <h2>Ready for Better <span class="accent">Healthcare?</span></h2>
                    <p>Join Yvette Farmacia today and experience professional pharmaceutical care.</p>
                    <div class="cta-buttons-compact">
                        <a href="authentication/register.php" class="lp-btn lp-btn-primary">
                            Get Started
                        </a>
                        <a href="authentication/login.php" class="lp-btn lp-btn-outline">
                            Sign In
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Yvette Farmacia</h3>
                    <p>Your trusted partner in health and wellness. We provide quality medicines and health products with professional consultation.</p>
                    <div class="contact-info">
                        <p><i class="fas fa-map-marker-alt"></i> District 2, Lemery, Batangas</p>
                        <p><i class="fas fa-map-marker-alt"></i> Butong, Taal, Batangas</p>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4>Product Categories</h4>
                    <ul>
                        <li><a href="authentication/login.php">Prescription Medicine</a></li>
                        <li><a href="authentication/login.php">Over-the-Counter</a></li>
                        <li><a href="authentication/login.php">Vitamins & Supplements</a></li>
                        <li><a href="authentication/login.php">Baby Care</a></li>
                        <li><a href="authentication/login.php">Personal Care</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="#home">🏠 Home</a></li>
                        <li><a href="#about">ℹ️ About us</a></li>
                        <li><a href="#services">🩺 Services</a></li>
                        <li><a href="#products">💊 Products</a></li>
                        <li><a href="#contact">📧 Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Customer Service</h4>
                    <ul>
                        <li><a href="customer/returns-refunds.php">Returns & Refunds</a></li>
                        <li><a href="customer/faq.php">FAQ</a></li>
                        <li><a href="privacy-policy.php">Privacy Policy</a></li>
                        <li><a href="terms-of-service.php">Terms of Service</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2024 Yvette Farmacia. All rights reserved. | Licensed Pharmacy | Professional Healthcare Services</p>
            </div>
        </div>
    </footer>

    <!-- Professional Login Modal -->
    <div id="loginModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <i class="fas fa-shopping-cart modal-icon"></i>
                <h3>Add to Cart</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p>You need to be logged in to add items to your cart.</p>
                <p>Join Yvette Farmacia today and start shopping for quality healthcare products!</p>
            </div>
            <div class="modal-footer">
                <button class="modal-btn modal-btn-secondary" onclick="goToRegister()">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
                <button class="modal-btn modal-btn-primary" onclick="goToLogin()">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </div>
        </div>
    </div>

<script>
function showLoginAlert() {
    document.getElementById('loginModal').style.display = 'flex';
    document.body.style.overflow = 'hidden'; // Prevent background scrolling
}

function closeModal() {
    document.getElementById('loginModal').style.display = 'none';
    document.body.style.overflow = 'auto'; // Re-enable scrolling
}

function goToLogin() {
    window.location.href = "authentication/login.php";
}

function goToRegister() {
    window.location.href = "authentication/register.php";
}

// Close modal when clicking outside
document.getElementById('loginModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal();
    }
});

// Contact Form Handler
document.getElementById('contactForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const submitBtn = this.querySelector('.contact-submit-btn');
    const originalText = submitBtn.innerHTML;
    
    // Show loading state
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    submitBtn.disabled = true;
    
    // Get form data
    const formData = new FormData(this);
    const name = formData.get('name').trim();
    const email = formData.get('email').trim();
    const phone = formData.get('phone').trim();
    const subject = formData.get('subject');
    const message = formData.get('message').trim();
    
    // Client-side validation
    if (!name || !email || !subject || !message) {
        showFormMessage('Please fill in all required fields.', 'error');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
        return;
    }
    
    // Email validation
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showFormMessage('Please enter a valid email address.', 'error');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
        return;
    }
    
    // Send form data via AJAX
    fetch('send_contact_email_improved.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('Response status:', response.status);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        if (data.success) {
            showFormMessage(data.message, 'success');
            this.reset();
        } else {
            showFormMessage(data.message, 'error');
        }
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    })
    .catch(error => {
        console.error('Fetch error:', error);
        
        // More specific error messages
        if (error.name === 'TypeError' && error.message.includes('Failed to fetch')) {
            showFormMessage('Unable to connect to server. Please check if XAMPP is running.', 'error');
        } else if (error.message.includes('HTTP error')) {
            showFormMessage(`Server error (${error.message}). Please try again.`, 'error');
        } else {
            showFormMessage('Network error. Please check your connection and try again.', 'error');
        }
        
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
});

function showFormMessage(message, type) {
    // Remove existing messages
    const existingMessage = document.querySelector('.form-message');
    if (existingMessage) {
        existingMessage.remove();
    }
    
    // Create message element
    const messageDiv = document.createElement('div');
    messageDiv.className = `form-message form-message-${type}`;
    messageDiv.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;
    
    // Insert before submit button
    const form = document.getElementById('contactForm');
    const submitBtn = form.querySelector('.contact-submit-btn');
    form.insertBefore(messageDiv, submitBtn);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (messageDiv.parentNode) {
            messageDiv.remove();
        }
    }, 5000);
}
</script>

<?php
// Close database connection
if (isset($conn)) {
    $conn->close();
}
?>
</body>
</html>
 
