// Modern Pharmacy System JavaScript
document.addEventListener('DOMContentLoaded', function() {
    
    // Navbar scroll effect
    const navbar = document.querySelector('.navbar');
    if (navbar) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 100) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    }

    // Search functionality
    const searchInput = document.querySelector('.search-input');
    const searchBtn = document.querySelector('.search-btn');
    
    if (searchInput && searchBtn) {
        searchBtn.addEventListener('click', function() {
            const searchTerm = searchInput.value.trim();
            if (searchTerm) {
                alert('Searching for: ' + searchTerm);
                // Here you would implement actual search functionality
            }
        });

        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchBtn.click();
            }
        });
    }

    // Add to cart functionality
    const addToCartBtns = document.querySelectorAll('.add-to-cart, .btn-add');
    addToCartBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const productCard = this.closest('.product-card');
            const productName = productCard.querySelector('.product-name').textContent;
            
            // Add visual feedback
            this.innerHTML = '<i class="fas fa-check"></i> Added!';
            this.style.background = '#28a745';
            
            // Reset after 2 seconds
            setTimeout(() => {
                this.innerHTML = '<i class="fas fa-plus"></i> Add to Cart';
                this.style.background = '';
            }, 2000);
            
            // Update cart count (mock)
            updateCartCount();
        });
    });

    // Update cart count
    function updateCartCount() {
        const cartCount = document.querySelector('.cart-count');
        if (cartCount) {
            let currentCount = parseInt(cartCount.textContent.replace('$', '').replace('.00', '')) || 0;
            currentCount += 1;
            cartCount.textContent = '$' + (currentCount * 25).toFixed(2);
        }
    }

    // Banner button functionality
    const bannerBtns = document.querySelectorAll('.banner-btn, .btn-banner');
    bannerBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const bannerText = this.textContent.trim();
            alert('You clicked: ' + bannerText);
        });
    });

    // Hero dots functionality
    const heroDots = document.querySelectorAll('.hero-dots .dot, .hero-indicators .dot');
    heroDots.forEach((dot, index) => {
        dot.addEventListener('click', function() {
            // Remove active class from all dots
            heroDots.forEach(d => d.classList.remove('active'));
            // Add active class to clicked dot
            this.classList.add('active');
            
            // Here you would implement carousel functionality
            console.log('Switched to slide:', index + 1);
        });
    });

    // Product dots functionality
    const productDots = document.querySelectorAll('.product-dots .dot, .product-indicators .dot');
    productDots.forEach((dot, index) => {
        dot.addEventListener('click', function() {
            // Remove active class from all dots
            productDots.forEach(d => d.classList.remove('active'));
            // Add active class to clicked dot
            this.classList.add('active');
            
            // Here you would implement product carousel functionality
            console.log('Switched to product page:', index + 1);
        });
    });

    // Smooth scrolling for anchor links
    const anchorLinks = document.querySelectorAll('a[href^="#"]');
    anchorLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            const targetElement = document.querySelector(targetId);
            
            if (targetElement) {
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Category button functionality
    const categoryBtn = document.querySelector('.category-btn');
    if (categoryBtn) {
        categoryBtn.addEventListener('click', function() {
            alert('Category menu would open here');
            // Here you would implement dropdown menu functionality
        });
    }

    // Wishlist functionality
    const wishlistBtns = document.querySelectorAll('.wishlist, [href="#wishlist"]');
    wishlistBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const heartIcon = this.querySelector('i');
            if (heartIcon) {
                heartIcon.classList.toggle('fas');
                heartIcon.classList.toggle('far');
                
                if (heartIcon.classList.contains('fas')) {
                    heartIcon.style.color = '#ff6b6b';
                    alert('Added to wishlist!');
                } else {
                    heartIcon.style.color = '';
                    alert('Removed from wishlist!');
                }
            }
        });
    });

    // Mobile menu toggle (if needed)
    const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
    const mobileMenu = document.querySelector('.mobile-menu');
    
    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', function() {
            mobileMenu.classList.toggle('active');
        });
    }

    // Form validation for contact forms
    const contactForms = document.querySelectorAll('.contact-form');
    contactForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const inputs = form.querySelectorAll('input, textarea');
            let isValid = true;
            
            inputs.forEach(input => {
                if (input.hasAttribute('required') && !input.value.trim()) {
                    isValid = false;
                    input.style.borderColor = '#dc3545';
                } else {
                    input.style.borderColor = '';
                }
            });
            
            if (isValid) {
                alert('Thank you for your message! We will get back to you soon.');
                form.reset();
            } else {
                alert('Please fill in all required fields.');
            }
        });
    });

    // Loading animation for buttons
    const actionBtns = document.querySelectorAll('.btn-primary, .btn-secondary, .action-btn');
    actionBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (this.href && this.href.includes('#')) {
                e.preventDefault();
            }
            
            // Add loading state
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
            this.disabled = true;
            
            // Reset after 2 seconds
            setTimeout(() => {
                this.innerHTML = originalText;
                this.disabled = false;
            }, 2000);
        });
    });

    // Initialize tooltips (if using Bootstrap or similar)
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', function() {
            const tooltipText = this.getAttribute('data-tooltip');
            const tooltip = document.createElement('div');
            tooltip.className = 'custom-tooltip';
            tooltip.textContent = tooltipText;
            tooltip.style.cssText = `
                position: absolute;
                background: #333;
                color: white;
                padding: 5px 10px;
                border-radius: 4px;
                font-size: 12px;
                z-index: 1000;
                pointer-events: none;
            `;
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + 'px';
            tooltip.style.top = (rect.top - 30) + 'px';
        });
        
        element.addEventListener('mouseleave', function() {
            const tooltip = document.querySelector('.custom-tooltip');
            if (tooltip) {
                tooltip.remove();
            }
        });
    });

    console.log('Yvette Pharmacy System initialized successfully!');
});