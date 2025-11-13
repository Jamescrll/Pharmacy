// Customer script for all pages - handles drawer menu and common functionality
document.addEventListener('DOMContentLoaded', function() {
    // Side Drawer functionality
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

    // Event listeners for drawer
    if (drawerToggleBtn) {
        drawerToggleBtn.addEventListener('click', openDrawer);
    }
    if (drawerCloseBtn) {
        drawerCloseBtn.addEventListener('click', closeDrawer);
    }
    if (drawerOverlay) {
        drawerOverlay.addEventListener('click', closeDrawer);
    }

    // Category toggle functionality in drawer
    const categoryItems = document.querySelectorAll('.category-item');
    categoryItems.forEach(item => {
        const mainWrapper = item.querySelector('.category-main-wrapper');
        const toggle = item.querySelector('.category-toggle');
        const subList = item.querySelector('.sub-category-list');
        
        if (mainWrapper && toggle && subList) {
            mainWrapper.addEventListener('click', function() {
                const isOpen = subList.classList.contains('open');
                
                // Close all other categories
                categoryItems.forEach(otherItem => {
                    if (otherItem !== item) {
                        const otherSubList = otherItem.querySelector('.sub-category-list');
                        const otherToggle = otherItem.querySelector('.category-toggle i');
                        if (otherSubList) {
                            otherSubList.classList.remove('open');
                        }
                        if (otherToggle) {
                            otherToggle.style.transform = 'rotate(0deg)';
                        }
                    }
                });
                
                // Toggle current category
                if (isOpen) {
                    subList.classList.remove('open');
                    toggle.querySelector('i').style.transform = 'rotate(0deg)';
                } else {
                    subList.classList.add('open');
                    toggle.querySelector('i').style.transform = 'rotate(180deg)';
                }
            });
        }
    });

    // Sub-category toggle functionality (for sub-sub-categories)
    const subCategoryItems = document.querySelectorAll('.sub-category-item');
    subCategoryItems.forEach(item => {
        const mainWrapper = item.querySelector('.sub-category-main-wrapper');
        const toggle = item.querySelector('.sub-category-toggle');
        const subSubList = item.querySelector('.sub-sub-category-list');
        
        if (mainWrapper && toggle && subSubList) {
            mainWrapper.addEventListener('click', function(e) {
                e.stopPropagation(); // Prevent triggering parent category toggle
                
                const isOpen = subSubList.classList.contains('open');
                
                // Close all other sub-categories in the same category
                const parentCategory = item.closest('.sub-category-list');
                if (parentCategory) {
                    const otherSubItems = parentCategory.querySelectorAll('.sub-category-item');
                    otherSubItems.forEach(otherItem => {
                        if (otherItem !== item) {
                            const otherSubSubList = otherItem.querySelector('.sub-sub-category-list');
                            const otherToggle = otherItem.querySelector('.sub-category-toggle i');
                            if (otherSubSubList) {
                                otherSubSubList.classList.remove('open');
                            }
                            if (otherToggle) {
                                otherToggle.style.transform = 'rotate(0deg)';
                            }
                        }
                    });
                }
                
                // Toggle current sub-category
                if (isOpen) {
                    subSubList.classList.remove('open');
                    toggle.querySelector('i').style.transform = 'rotate(0deg)';
                } else {
                    subSubList.classList.add('open');
                    toggle.querySelector('i').style.transform = 'rotate(90deg)';
                }
            });
        }
    });

    // Search functionality
    const searchInput = document.querySelector('.search-bar input');
    const searchButton = document.querySelector('.search-bar button');
    
    if (searchButton && searchInput) {
        searchButton.addEventListener('click', function() {
            const searchTerm = searchInput.value.trim();
            if (searchTerm) {
                // Redirect to products page with search term
                window.location.href = 'products.php?search=' + encodeURIComponent(searchTerm);
            }
        });
        
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchButton.click();
            }
        });
    }

    // Add to cart functionality (if buttons exist)
    const addButtons = document.querySelectorAll('.btn-add');
    addButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const productId = this.getAttribute('data-product-id');
            if (!productId) return;
            
            // Disable button temporarily
            this.disabled = true;
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
            
            // Send AJAX request to add to cart
            fetch('add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'product_id=' + productId + '&quantity=1'
            })
            .then(response => {
                // Check if response is actually JSON or if it's a redirect
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    // Likely a redirect to login page
                    throw new Error('Session expired - redirecting to login');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Update cart count in header
                    const cartCount = document.querySelector('.cart .count');
                    if (cartCount) {
                        cartCount.textContent = data.cart_count;
                    }
                    
                    // Update cart total
                    const cartTotal = document.querySelector('.cart .total');
                    if (cartTotal) {
                        cartTotal.textContent = '₱' + parseFloat(data.cart_total).toFixed(2);
                    }
                    
                    // Show success feedback
                    this.style.background = '#059669';
                    this.innerHTML = '<i class="fas fa-check"></i> Added';
                    
                    setTimeout(() => {
                        this.style.background = '';
                        this.innerHTML = originalText;
                        this.disabled = false;
                    }, 2000);
                } else {
                    // Check if it's an authentication error
                    if (data.message && data.message.includes('Authentication required')) {
                        alert('Your session has expired. Please log in again.');
                        window.location.href = '../authentication/login.php';
                        return;
                    }
                    
                    // Show error feedback
                    this.style.background = '#dc2626';
                    this.innerHTML = '<i class="fas fa-times"></i> Error';
                    
                    setTimeout(() => {
                        this.style.background = '';
                        this.innerHTML = originalText;
                        this.disabled = false;
                    }, 2000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                
                // Check if it's a session expiry error
                if (error.message.includes('Session expired')) {
                    alert('Your session has expired. Please log in again.');
                    window.location.href = '../authentication/login.php';
                    return;
                }
                
                this.style.background = '#dc2626';
                this.innerHTML = '<i class="fas fa-times"></i> Error';
                
                setTimeout(() => {
                    this.style.background = '';
                    this.innerHTML = originalText;
                    this.disabled = false;
                }, 2000);
            });
        });
    });

    // Wishlist functionality (if buttons exist)
    const wishlistButtons = document.querySelectorAll('.btn-wishlist');
    wishlistButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation(); // Prevent triggering parent link
            
            const productId = this.getAttribute('data-product-id');
            if (!productId) return;
            
            const isActive = this.classList.contains('active');
            const action = isActive ? 'remove' : 'add';
            
            // Send AJAX request
            fetch('toggle_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'product_id=' + productId + '&action=' + action
            })
            .then(response => {
                // Check if response is actually JSON or if it's a redirect
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    // Likely a redirect to login page
                    throw new Error('Session expired - redirecting to login');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Toggle active class
                    this.classList.toggle('active');
                    
                    // Update wishlist count in header
                    const wishlistCount = document.querySelector('.wishlist .count');
                    if (wishlistCount) {
                        wishlistCount.textContent = data.wishlist_count;
                    }
                    
                    // Update title
                    this.title = this.classList.contains('active') ? 'Remove from Wishlist' : 'Add to Wishlist';
                } else {
                    // Check if it's an authentication error
                    if (data.message && data.message.includes('Authentication required')) {
                        alert('Your session has expired. Please log in again.');
                        window.location.href = '../authentication/login.php';
                        return;
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                
                // Check if it's a session expiry error
                if (error.message.includes('Session expired')) {
                    alert('Your session has expired. Please log in again.');
                    window.location.href = '../authentication/login.php';
                    return;
                }
            });
        });
    });

    // Smooth scrolling for anchor links
    const anchorLinks = document.querySelectorAll('a[href^="#"]:not([href="#"])');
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

    // Close dropdown menus when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.user-menu')) {
            const userMenus = document.querySelectorAll('.user-menu.open');
            userMenus.forEach(menu => {
                menu.classList.remove('open');
            });
        }
    });

    // Handle ESC key to close drawer
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeDrawer();
        }
    });
});