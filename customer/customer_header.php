<?php
// Initialize cart data if not already set
if (!isset($_SESSION)) {
    session_start();
}

// Recalculate cart totals from session data
$cartItemCount = 0;
$cartTotal = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        if (isset($item['quantity']) && isset($item['price'])) {
            $cartItemCount += $item['quantity'];
            $cartTotal += $item['price'] * $item['quantity'];
        }
    }
}

// Update session totals
$_SESSION['cart_item_count'] = $cartItemCount;
$_SESSION['cart_total'] = $cartTotal;

// Fetch user's profile picture
$user_profile_picture = null;
if (isset($_SESSION['user_id'])) {
    include_once('../config/database.php');
    $user_id = intval($_SESSION['user_id']);
    $profile_stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
    if ($profile_stmt) {
        $profile_stmt->bind_param("i", $user_id);
        $profile_stmt->execute();
        $profile_result = $profile_stmt->get_result()->fetch_assoc();
        if ($profile_result && !empty($profile_result['profile_picture']) && file_exists("../uploads/profiles/" . $profile_result['profile_picture'])) {
            $user_profile_picture = $profile_result['profile_picture'];
        }
    }
}
?>
<!-- Side Drawer -->
<div class="drawer-overlay" id="drawerOverlay" style="display: none;"></div>
<div class="side-drawer" id="sideDrawer">
    <div class="drawer-header">
        <div class="drawer-title">Categories</div>
        <button class="drawer-close" id="drawerCloseBtn"><i class="fas fa-times-circle"></i></button>
    </div>
    <nav class="drawer-nav">
        <ul>
            <li><a href="customer.php" class="home-nav-link"><i class="fas fa-house-medical" style="color: #ef4444 !important; margin-right: 12px;"></i> Home</a></li>
            <li><a href="products.php?category=all"><i class="fas fa-capsules" style="color: #0ea5e9; margin-right: 12px;"></i> All Products</a></li>
            <li class="nav-divider"></li>
            <!-- Medicine with sub-categories -->
            <li class="category-item">
                <div class="category-main-wrapper">
                    <div class="category-link">
                        <i class="fas fa-pills" style="color: #3b82f6; margin-right: 12px;"></i> 
                        Medicine
                    </div>
                    <div class="category-toggle">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
                <div class="sub-category-list" id="medicine-sub">
                    <!-- Prescription Medicines with sub-sub-categories -->
                    <div class="sub-category-item">
                        <div class="sub-category-main-wrapper">
                            <div class="sub-category-link">
                                <i class="fas fa-prescription-bottle"></i> Prescription
                            </div>
                            <div class="sub-category-toggle">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </div>
                        <div class="sub-sub-category-list">
                            <a href="products.php?category=Medicine&sub_category=Prescription&sub_sub_category=Antibiotic"><i class="fas fa-shield-virus"></i> Antibiotic</a>
                            <a href="products.php?category=Medicine&sub_category=Prescription&sub_sub_category=Pain Relief"><i class="fas fa-hand-holding-medical"></i> Pain Relief</a>
                            <a href="products.php?category=Medicine&sub_category=Prescription&sub_sub_category=Heart Medicine"><i class="fas fa-heartbeat"></i> Heart Medicine</a>
                            <a href="products.php?category=Medicine&sub_category=Prescription&sub_sub_category=Diabetes"><i class="fas fa-syringe"></i> Diabetes</a>
                        </div>
                    </div>
                    
                    <!-- Over-the-Counter with sub-sub-categories -->
                    <div class="sub-category-item">
                        <div class="sub-category-main-wrapper">
                            <div class="sub-category-link">
                                <i class="fas fa-pills"></i> OTC
                            </div>
                            <div class="sub-category-toggle">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </div>
                        <div class="sub-sub-category-list">
                            <a href="products.php?category=Medicine&sub_category=OTC&sub_sub_category=Fever%20%26%20Flu"><i class="fas fa-thermometer-half"></i> Fever & Flu</a>
                            <a href="products.php?category=Medicine&sub_category=OTC&sub_sub_category=Headache"><i class="fas fa-head-side-virus"></i> Headache</a>
                            <a href="products.php?category=Medicine&sub_category=OTC&sub_sub_category=Stomach%20Relief"><i class="fas fa-stomach"></i> Stomach Relief</a>
                            <a href="products.php?category=Medicine&sub_category=OTC&sub_sub_category=Allergy%20Relief"><i class="fas fa-allergies"></i> Allergy Relief</a>
                            <a href="products.php?category=Medicine&sub_category=OTC&sub_sub_category=Circulation%20Support"><i class="fas fa-heart-pulse"></i> Circulation Support</a>
                        </div>
                    </div>
                    
                    <!-- Vitamins (simple link, no sub-sub-categories) -->
                    <a href="products.php?category=Medicine&sub_category=Vitamins"><i class="fas fa-capsules"></i> Vitamins</a>
                    
                    <!-- Supplements (simple link, no sub-sub-categories) -->
                    <a href="products.php?category=Medicine&sub_category=Supplements"><i class="fas fa-tablets"></i> Supplements</a>
                </div>
            </li>
            
            <!-- Milk with sub-categories -->
            <li class="category-item">
                <div class="category-main-wrapper">
                    <div class="category-link">
                        <i class="fas fa-baby-carriage" style="color: #f59e0b; margin-right: 12px;"></i> 
                        Milk
                    </div>
                    <div class="category-toggle">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
                <div class="sub-category-list" id="milk-sub">
                    <a href="products.php?category=Milk&sub_category=Instant Formula"><i class="fas fa-baby-carriage"></i> Instant Formula</a>
                    <a href="products.php?category=Milk&sub_category=Toddler Milk"><i class="fas fa-child"></i> Toddler Milk</a>
                    <a href="products.php?category=Milk&sub_category=Powdered Milk"><i class="fas fa-box"></i> Powdered Milk</a>
                </div>
            </li>
            
            <!-- Baby & Kids with sub-categories -->
            <li class="category-item">
                <div class="category-main-wrapper">
                    <div class="category-link">
                        <i class="fas fa-baby" style="color: #ec4899; margin-right: 12px;"></i> 
                        Baby & Kids
                    </div>
                    <div class="category-toggle">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
                <div class="sub-category-list" id="baby-sub">
                    <!-- Diapers with sub-sub-categories -->
                    <div class="sub-category-item">
                        <div class="sub-category-main-wrapper">
                            <div class="sub-category-link">
                                <i class="fas fa-baby"></i> Diapers
                            </div>
                            <div class="sub-category-toggle">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </div>
                        <div class="sub-sub-category-list">
                            <a href="products.php?category=Baby%20%26%20Kids&sub_category=Diapers&sub_sub_category=Newborn%20%280-3m%29"><i class="fas fa-baby"></i> Newborn (0-3m)</a>
                            <a href="products.php?category=Baby%20%26%20Kids&sub_category=Diapers&sub_sub_category=Medium%20%286-12m%29"><i class="fas fa-user-friends"></i> Medium (6-12m)</a>
                            <a href="products.php?category=Baby%20%26%20Kids&sub_category=Diapers&sub_sub_category=Large%20%2812m%2B%29"><i class="fas fa-walking"></i> Large (12m+)</a>
                        </div>
                    </div>
                    
                    <!-- Feeding (simple link, no sub-sub-categories) -->
                    <a href="products.php?category=Baby%20%26%20Kids&sub_category=Feeding"><i class="fas fa-utensils"></i> Feeding</a>
                    
                    <!-- Baby Care (simple link, no sub-sub-categories) -->
                    <a href="products.php?category=Baby%20%26%20Kids&sub_category=Baby%20Care"><i class="fas fa-heart"></i> Baby Care</a>
                </div>
            </li>
            
            <!-- Medical Supplies with sub-categories -->
            <li class="category-item">
                <div class="category-main-wrapper">
                    <div class="category-link">
                        <i class="fas fa-stethoscope" style="color: #10b981; margin-right: 12px;"></i> 
                        Medical Supplies
                    </div>
                    <div class="category-toggle">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
                <div class="sub-category-list" id="medical-sub">
                    <a href="products.php?category=Medical%20Supplies&sub_category=Medical%20Devices"><i class="fas fa-thermometer-half"></i> Medical Devices</a>
                    <a href="products.php?category=Medical%20Supplies&sub_category=First%20Aid"><i class="fas fa-first-aid"></i> First Aid</a>
                    <a href="products.php?category=Medical%20Supplies&sub_category=Masks%20%26%20PPE"><i class="fas fa-head-side-mask"></i> Masks & PPE</a>
                    <a href="products.php?category=Medical%20Supplies&sub_category=Medical%20Tools"><i class="fas fa-tools"></i> Medical Tools</a>
                </div>
            </li>
            
            <!-- Personal Care with sub-categories -->
            <li class="category-item">
                <div class="category-main-wrapper">
                    <div class="category-link">
                        <i class="fas fa-spa" style="color: #8b5cf6; margin-right: 12px;"></i> 
                        Personal Care
                    </div>
                    <div class="category-toggle">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
                <div class="sub-category-list" id="personal-sub">
                    <a href="products.php?category=Personal Care&sub_category=Skin Care"><i class="fas fa-hand-sparkles"></i> Skin Care</a>
                    <a href="products.php?category=Personal Care&sub_category=Hair Care"><i class="fas fa-cut"></i> Hair Care</a>
                    <a href="products.php?category=Personal Care&sub_category=Oral Care"><i class="fas fa-tooth"></i> Oral Care</a>
                    <a href="products.php?category=Personal Care&sub_category=Hygiene"><i class="fas fa-shower"></i> Hygiene</a>
                </div>
            </li>
            
            <!-- Sexual Wellness with sub-categories -->
            <li class="category-item">
                <div class="category-main-wrapper">
                    <div class="category-link">
                        <i class="fas fa-heart" style="color: #f43f5e; margin-right: 12px;"></i> 
                        Sexual Wellness
                    </div>
                    <div class="category-toggle">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
                <div class="sub-category-list" id="sexual-sub">
                    <a href="products.php?category=Sexual%20Wellness&sub_category=Contraceptives"><i class="fas fa-shield-alt"></i> Contraceptives</a>
                    <a href="products.php?category=Sexual%20Wellness&sub_category=Enhancement"><i class="fas fa-plus-circle"></i> Enhancement</a>
                    <a href="products.php?category=Sexual%20Wellness&sub_category=Lubricants"><i class="fas fa-droplet"></i> Lubricants</a>
                    <a href="products.php?category=Sexual%20Wellness&sub_category=Testing%20Kits"><i class="fas fa-vial"></i> Testing Kits</a>
                </div>
            </li>
            <li class="nav-divider"></li>
            <li class="nav-title">My Account</li>
            <li><a href="my_orders.php"><i class="fas fa-shopping-bag" style="color: #f97316; margin-right: 12px;"></i> My Orders <span class="notification-badge" id="ordersNotificationBadge" style="display: none;">0</span></a></li>
            <li><a href="profile.php">
                <?php if ($user_profile_picture): ?>
                    <img src="../uploads/profiles/<?php echo htmlspecialchars($user_profile_picture); ?>" alt="Profile" class="sidebar-user-avatar" style="margin-right: 12px;">
                <?php else: ?>
                    <i class="fas fa-user-circle" style="color: #6366f1; margin-right: 12px;"></i>
                <?php endif; ?>
                My Profile
            </a></li>
            <li><a href="feedback.php"><i class="fas fa-comment-alt" style="color: #10b981; margin-right: 12px;"></i> Give Feedback</a></li>
            <li><a href="wishlist.php"><i class="fas fa-heart" style="color: #e11d48; margin-right: 12px;"></i> Wishlist</a></li>
            <li class="nav-divider"></li>
            <li><a href="../authentication/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>
</div>
<!-- Header Section -->
<header class="header">
    <!-- Top bar: logo + category select with search + phone/support + icons -->
    <div class="header-top">
        <div class="container">
            <div class="header-logo-group">
                <button class="drawer-toggle" id="drawerToggleBtn">
                    <i class="fas fa-grip-lines"></i>
                </button>
                <div class="logo">
                    <img src="../assets/logo.png" alt="Pharmacy Logo">
                    <span>Yvette Farmacia</span>
                </div>
                <!-- Mobile cart in top right -->
                <div class="cart-container mobile-cart">
                    <a href="cart.php" class="cart" title="Your Cart">
                        <i class="fas fa-shopping-bag"></i>
                        <div class="cart-meta">
                            <span class="label">Your Cart</span>
                            <span class="total">₱<?php echo number_format($_SESSION['cart_total'] ?? 0, 2); ?></span>
                        </div>
                        <span class="count"><?php echo $_SESSION['cart_item_count'] ?? 0; ?></span>
                    </a>
                    <div class="cart-dropdown" id="cartDropdownMobile">
                        <div class="cart-dropdown-header">
                            <h4>Shopping Cart</h4>
                            <div class="cart-loading">
                                <i class="fas fa-spinner fa-spin"></i> Loading...
                            </div>
                        </div>
                        <div class="cart-dropdown-items" id="cartDropdownItemsMobile">
                            <!-- Cart items will be loaded here -->
                        </div>
                        <div class="cart-dropdown-footer">
                            <div class="cart-dropdown-total">
                                <strong>Total: ₱<span id="cartDropdownTotalMobile">0.00</span></strong>
                            </div>
                            <div class="cart-dropdown-actions">
                                <a href="cart.php" class="btn-cart-view">View Cart</a>
                                <a href="checkout.php" class="btn-cart-checkout">Checkout</a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            
            <div class="search-wrap">
                <form class="search-bar" action="products.php" method="GET">
                    <input type="text" name="search" placeholder="I'm searching for..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" autocomplete="off">
                    <div class="search-loading"><i class="fas fa-spinner fa-spin"></i></div>
                    <button type="submit"><i class="fas fa-search-plus"></i></button>
                    <div class="search-suggestions" id="searchSuggestions">
                        <!-- Dynamic suggestions will be inserted here -->
                    </div>
                </form>
            </div>

            <div class="header-actions">
                <a href="profile.php" class="user-menu" title="My Profile">
                    <?php if ($user_profile_picture): ?>
                        <img src="../uploads/profiles/<?php echo htmlspecialchars($user_profile_picture); ?>" alt="Profile" class="user-avatar">
                    <?php else: ?>
                        <i class="fas fa-user-circle"></i>
                    <?php endif; ?>
                    <span><?php echo $_SESSION['name']; ?></span>
                </a>
                <a href="wishlist.php" class="wishlist" title="Wishlist">
                    <i class="fas fa-heart"></i>
                    <span class="count wishlist-count"><?php echo $_SESSION['wishlist_count'] ?? 0; ?></span>
                </a>
                <div class="cart-container">
                    <a href="cart.php" class="cart" title="Your Cart">
                        <i class="fas fa-shopping-bag"></i>
                        <div class="cart-meta">
                            <span class="label">Your Cart</span>
                            <span class="total">₱<?php echo number_format($_SESSION['cart_total'] ?? 0, 2); ?></span>
                        </div>
                        <span class="count"><?php echo $_SESSION['cart_item_count'] ?? 0; ?></span>
                    </a>
                    <div class="cart-dropdown" id="cartDropdown">
                        <div class="cart-dropdown-header">
                            <h4>Shopping Cart</h4>
                            <div class="cart-loading">
                                <i class="fas fa-spinner fa-spin"></i> Loading...
                            </div>
                        </div>
                        <div class="cart-dropdown-items" id="cartDropdownItems">
                            <!-- Cart items will be loaded here -->
                        </div>
                        <div class="cart-dropdown-footer">
                            <div class="cart-dropdown-total">
                                <strong>Total: ₱<span id="cartDropdownTotal">0.00</span></strong>
                            </div>
                            <div class="cart-dropdown-actions">
                                <a href="cart.php" class="btn-cart-view">View Cart</a>
                                <a href="checkout.php" class="btn-cart-checkout">Checkout</a>
                            </div>
                        </div>
                    </div>
                </div>
                <a href="../authentication/logout.php" class="logout-btn" title="Logout">
                    <i class="fas fa-power-off"></i>
                </a>
            </div>
        </div>
    </div>

</header>

<script>
// Enhanced search functionality with instant suggestions
document.addEventListener('DOMContentLoaded', function() {
    const searchForm = document.querySelector('.search-bar');
    const searchInput = document.querySelector('.search-bar input[name="search"]');
    const searchButton = document.querySelector('.search-bar button');
    const searchLoading = document.querySelector('.search-loading');
    const suggestionsContainer = document.getElementById('searchSuggestions');
    
    let searchTimeout;
    let currentRequest;
    
    if (searchForm && searchInput && searchButton && suggestionsContainer) {
        
        // Handle input typing for instant suggestions
        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            // Clear previous timeout
            clearTimeout(searchTimeout);
            
            // Cancel previous request
            if (currentRequest) {
                currentRequest.abort();
            }
            
            // Hide loading immediately when input changes
            hideLoading();
            
            if (query.length < 2) {
                hideSuggestions();
                return;
            }
            
            // Debounce the search request
            searchTimeout = setTimeout(() => {
                // Only show loading if user stopped typing
                showLoading();
                fetchSuggestions(query);
            }, 300);
        });
        
        // Handle form submission
        searchForm.addEventListener('submit', function(e) {
            const searchTerm = searchInput.value.trim();
            if (!searchTerm) {
                e.preventDefault();
                searchInput.focus();
                return false;
            }
            hideSuggestions();
        });
        
        // Handle clicks outside to hide suggestions
        document.addEventListener('click', function(e) {
            if (!searchForm.contains(e.target)) {
                hideSuggestions();
                hideLoading(); // Hide loading when clicking outside
            }
        });
        
        // Hide loading when search input loses focus
        searchInput.addEventListener('blur', function() {
            // Small delay to allow for click on suggestions
            setTimeout(() => {
                hideLoading();
            }, 150);
        });
        
        // Handle keyboard navigation
        searchInput.addEventListener('keydown', function(e) {
            const suggestions = suggestionsContainer.querySelectorAll('.suggestion-item');
            const activeSuggestion = suggestionsContainer.querySelector('.suggestion-item.active');
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                hideLoading(); // Hide loading when navigating
                if (activeSuggestion) {
                    activeSuggestion.classList.remove('active');
                    const next = activeSuggestion.nextElementSibling;
                    if (next) {
                        next.classList.add('active');
                    } else {
                        suggestions[0]?.classList.add('active');
                    }
                } else {
                    suggestions[0]?.classList.add('active');
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                hideLoading(); // Hide loading when navigating
                if (activeSuggestion) {
                    activeSuggestion.classList.remove('active');
                    const prev = activeSuggestion.previousElementSibling;
                    if (prev) {
                        prev.classList.add('active');
                    } else {
                        suggestions[suggestions.length - 1]?.classList.add('active');
                    }
                } else {
                    suggestions[suggestions.length - 1]?.classList.add('active');
                }
            } else if (e.key === 'Enter') {
                if (activeSuggestion) {
                    e.preventDefault();
                    hideLoading(); // Hide loading when selecting
                    activeSuggestion.click();
                }
            } else if (e.key === 'Escape') {
                hideSuggestions();
                hideLoading(); // Hide loading when escaping
                searchInput.blur();
            }
        });
        
        // Fetch suggestions from server
        function fetchSuggestions(query) {
            currentRequest = new XMLHttpRequest();
            currentRequest.open('GET', 'search_suggestions.php?q=' + encodeURIComponent(query), true);
            
            currentRequest.onload = function() {
                hideLoading();
                
                if (this.status === 200) {
                    try {
                        const suggestions = JSON.parse(this.responseText);
                        displaySuggestions(suggestions, query);
                    } catch (e) {
                        console.error('Error parsing suggestions:', e);
                        hideSuggestions();
                    }
                } else {
                    hideSuggestions();
                }
            };
            
            currentRequest.onerror = function() {
                hideLoading();
                hideSuggestions();
            };
            
            currentRequest.send();
        }
        
        // Display suggestions in the dropdown
        function displaySuggestions(suggestions, query) {
            if (suggestions.length === 0) {
                showNoResults();
                return;
            }
            
            let html = '';
            suggestions.forEach(suggestion => {
                const highlightedName = highlightText(suggestion.name, query);
                const stockClass = suggestion.in_stock ? 'in-stock' : 'out-of-stock';
                const stockText = suggestion.in_stock ? `${suggestion.stock} in stock` : 'Out of stock';
                
                html += `
                    <a href="product_view.php?id=${suggestion.id}" class="suggestion-item">
                        <img src="${suggestion.image}" alt="${suggestion.name}" class="suggestion-image" onerror="this.src='../assets/default-product.svg'">
                        <div class="suggestion-content">
                            <div class="suggestion-name">${highlightedName}</div>
                            <div class="suggestion-details">
                                <span class="suggestion-price">₱${suggestion.price}</span>
                                <span class="suggestion-category">${suggestion.category}</span>
                                <span class="suggestion-stock ${stockClass}">${stockText}</span>
                            </div>
                        </div>
                    </a>
                `;
            });
            
            suggestionsContainer.innerHTML = html;
            showSuggestions();
        }
        
        // Show no results message
        function showNoResults() {
            suggestionsContainer.innerHTML = `
                <div class="search-no-results">
                    <i class="fas fa-search"></i>
                    <div>No products found</div>
                </div>
            `;
            showSuggestions();
        }
        
        // Highlight matching text
        function highlightText(text, query) {
            if (!query) return text;
            
            const regex = new RegExp(`(${query.replace(/[.*+?^${}()|[\\]\\\\]/g, '\\\\$&')})`, 'gi');
            return text.replace(regex, '<span class="suggestion-highlight">$1</span>');
        }
        
        // Show/hide functions
        function showSuggestions() {
            suggestionsContainer.classList.add('show');
        }
        
        function hideSuggestions() {
            suggestionsContainer.classList.remove('show');
            suggestionsContainer.innerHTML = '';
        }
        
        function showLoading() {
            searchLoading.classList.add('show');
        }
        
        function hideLoading() {
            searchLoading.classList.remove('show');
        }
    }
});

// Cart Preview Functionality
document.addEventListener('DOMContentLoaded', function() {
    const cartContainer = document.querySelector('.header-actions .cart-container');
    const mobileCartContainer = document.querySelector('.mobile-cart');
    const cartIcon = document.querySelector('.header-actions .cart');
    const mobileCartIcon = document.querySelector('.mobile-cart .cart');
    const cartDropdown = document.getElementById('cartDropdown');
    const mobileCartDropdown = document.getElementById('cartDropdownMobile');
    const cartDropdownItems = document.getElementById('cartDropdownItems');
    const mobileCartDropdownItems = document.getElementById('cartDropdownItemsMobile');
    const cartDropdownTotal = document.getElementById('cartDropdownTotal');
    const mobileCartDropdownTotal = document.getElementById('cartDropdownTotalMobile');
    const cartLoading = document.querySelector('.header-actions .cart-loading');
    const mobileCartLoading = document.querySelector('.mobile-cart .cart-loading');
    
    let cartHoverTimeout;
    let cartRequest;
    
    // Function to load fresh cart data
    function loadCartData() {
        fetch('get_cart_data.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateCartCounters({
                        item_count: data.item_count,
                        total_amount: data.total
                    });
                    updateCartDropdown(data);
                }
            })
            .catch(error => {
                console.error('Error loading cart data:', error);
            });
    }
    
    // Load cart data on page load
    loadCartData();
    
    // Make loadCartData globally available for other pages
    window.refreshCartData = loadCartData;
    
    // Handle both desktop and mobile cart containers
    const allCartContainers = [cartContainer, mobileCartContainer].filter(Boolean);
    const allCartDropdowns = [cartDropdown, mobileCartDropdown].filter(Boolean);
    
    if (allCartContainers.length > 0) {
        allCartContainers.forEach((container, index) => {
            if (container) {
                const dropdown = allCartDropdowns[index];
                
                // Show cart preview on hover
                container.addEventListener('mouseenter', function() {
                    clearTimeout(cartHoverTimeout);
                    showCartPreview(dropdown);
                });
                
                // Hide cart preview when mouse leaves
                container.addEventListener('mouseleave', function() {
                    cartHoverTimeout = setTimeout(() => {
                        hideCartPreview(dropdown);
                    }, 200);
                });
                
                // Keep dropdown open when hovering over it
                if (dropdown) {
                    dropdown.addEventListener('mouseenter', function() {
                        clearTimeout(cartHoverTimeout);
                    });
                    
                    dropdown.addEventListener('mouseleave', function() {
                        hideCartPreview(dropdown);
                    });
                    
                    // Prevent dropdown from closing when clicking inside
                    dropdown.addEventListener('click', function(e) {
                        e.stopPropagation();
                    });
                }
            }
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const clickedInsideAnyCart = allCartContainers.some(container => 
                container && container.contains(e.target)
            );
            if (!clickedInsideAnyCart) {
                allCartDropdowns.forEach(dropdown => hideCartPreview(dropdown));
            }
        });
        
        function showCartPreview(dropdown = cartDropdown) {
            if (dropdown) {
                dropdown.classList.add('show');
                loadCartItems();
            }
        }
        
        function hideCartPreview(dropdown = null) {
            if (dropdown) {
                dropdown.classList.remove('show');
            } else {
                // Hide all dropdowns
                allCartDropdowns.forEach(d => {
                    if (d) d.classList.remove('show');
                });
            }
            if (cartRequest) {
                cartRequest.abort();
            }
        }
        
        function loadCartItems() {
            // Cancel previous request
            if (cartRequest) {
                cartRequest.abort();
            }
            
            // Show loading on both cart loadings if they exist
            if (cartLoading) cartLoading.classList.add('show');
            if (mobileCartLoading) mobileCartLoading.classList.add('show');
            
            cartRequest = new XMLHttpRequest();
            cartRequest.open('GET', 'get_cart_data.php', true);
            
            cartRequest.onload = function() {
                if (cartLoading) cartLoading.classList.remove('show');
                if (mobileCartLoading) mobileCartLoading.classList.remove('show');
                
                if (this.status === 200) {
                    try {
                        const cartData = JSON.parse(this.responseText);
                        
                        // Check if there's an error in the response
                        if (cartData.error) {
                            console.error('Cart API Error:', cartData.error);
                            showCartError('Server Error: ' + cartData.error);
                            return;
                        }
                        
                        displayCartItems(cartData);
                    } catch (e) {
                        console.error('Error parsing cart data:', e);
                        console.error('Response text:', this.responseText);
                        showCartError('JSON Parse Error');
                    }
                } else {
                    console.error('HTTP Error:', this.status, this.statusText);
                    showCartError('HTTP ' + this.status + ' Error');
                }
            };
            
            cartRequest.onerror = function() {
                if (cartLoading) cartLoading.classList.remove('show');
                if (mobileCartLoading) mobileCartLoading.classList.remove('show');
                console.error('Network error loading cart');
                showCartError('Network Error');
            };
            
            cartRequest.send();
        }
        
        function displayCartItems(cartData) {
            if (!cartData.items || cartData.items.length === 0) {
                showEmptyCart();
                return;
            }
            
            let html = '';
            cartData.items.forEach(item => {
                html += `
                    <div class="cart-item-preview" data-product-id="${item.product_id}">
                        <img src="${item.image}" alt="${item.name}" class="cart-item-image" onerror="this.src='../assets/default-product.svg'">
                        <div class="cart-item-content">
                            <div class="cart-item-name">${item.name}</div>
                            <div class="cart-item-details">
                                <span class="cart-item-quantity">Qty: ${item.quantity}</span>
                                <span class="cart-item-price">₱${item.item_total}</span>
                            </div>
                        </div>
                        <button class="cart-item-remove" onclick="removeFromCartPreview(${item.product_id})" title="Remove item">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
            });
            
            if (cartData.has_more) {
                html += `
                    <div class="cart-has-more">
                        <i class="fas fa-ellipsis-h"></i> ${cartData.total_items - 5} more items in cart
                    </div>
                `;
            }
            
            // Update both desktop and mobile cart dropdowns
            if (cartDropdownItems) cartDropdownItems.innerHTML = html;
            if (mobileCartDropdownItems) mobileCartDropdownItems.innerHTML = html;
            if (cartDropdownTotal) cartDropdownTotal.textContent = cartData.total;
            if (mobileCartDropdownTotal) mobileCartDropdownTotal.textContent = cartData.total;
        }
        
        function showEmptyCart() {
            const emptyHtml = `
                <div class="cart-empty-message">
                    <i class="fas fa-shopping-cart"></i>
                    <p>Your cart is empty</p>
                </div>
            `;
            if (cartDropdownItems) cartDropdownItems.innerHTML = emptyHtml;
            if (mobileCartDropdownItems) mobileCartDropdownItems.innerHTML = emptyHtml;
            if (cartDropdownTotal) cartDropdownTotal.textContent = '0.00';
            if (mobileCartDropdownTotal) mobileCartDropdownTotal.textContent = '0.00';
        }
        
        function showCartError(errorMessage = 'Error loading cart items') {
            const errorHtml = `
                <div class="cart-empty-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>${errorMessage}</p>
                </div>
            `;
            if (cartDropdownItems) cartDropdownItems.innerHTML = errorHtml;
            if (mobileCartDropdownItems) mobileCartDropdownItems.innerHTML = errorHtml;
            if (cartDropdownTotal) cartDropdownTotal.textContent = '0.00';
            if (mobileCartDropdownTotal) mobileCartDropdownTotal.textContent = '0.00';
        }
        
        // Function to update cart dropdown (missing function that was being called)
        function updateCartDropdown(data) {
            if (!data || !data.items || data.items.length === 0) {
                showEmptyCart();
                return;
            }
            
            let html = '';
            data.items.forEach(item => {
                // Use image from data if available, otherwise use default
                const imagePath = item.image || '../assets/default-product.svg';
                
                html += `
                    <div class="cart-item-preview" data-product-id="${item.product_id || item.id}">
                        <img src="${imagePath}" alt="${item.name}" class="cart-item-image" onerror="this.src='../assets/default-product.svg'">
                        <div class="cart-item-content">
                            <div class="cart-item-name">${item.name}</div>
                            <div class="cart-item-details">
                                <span class="cart-item-quantity">Qty: ${item.quantity}</span>
                                <span class="cart-item-price">₱${item.item_total || (item.price * item.quantity).toFixed(2)}</span>
                            </div>
                        </div>
                        <button class="cart-item-remove" onclick="removeFromCartPreview(${item.product_id || item.id})" title="Remove item">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
            });
            
            // Show "more items" indicator if there are more than 5 items
            if (data.has_more || (data.total_items && data.total_items > 5)) {
                const moreCount = (data.total_items || data.items.length) - 5;
                if (moreCount > 0) {
                    html += `
                        <div class="cart-has-more">
                            <i class="fas fa-ellipsis-h"></i> ${moreCount} more items in cart
                        </div>
                    `;
                }
            }
            
            // Update both desktop and mobile cart dropdowns
            if (cartDropdownItems) cartDropdownItems.innerHTML = html;
            if (mobileCartDropdownItems) mobileCartDropdownItems.innerHTML = html;
            if (cartDropdownTotal) cartDropdownTotal.textContent = data.total || '0.00';
            if (mobileCartDropdownTotal) mobileCartDropdownTotal.textContent = data.total || '0.00';
        }
    }
});

// Function to remove item from cart preview
function removeFromCartPreview(productId) {
    if (!productId) {
        console.error('Product ID is required');
        return;
    }
    
    // Show loading state on the remove button
    const cartItem = document.querySelector(`[data-product-id="${productId}"]`);
    const removeBtn = cartItem ? cartItem.querySelector('.cart-item-remove') : null;
    
    if (removeBtn) {
        removeBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        removeBtn.disabled = true;
    }
    
    // Create form data
    const formData = new FormData();
    formData.append('product_id', productId);
    
    // Send AJAX request to remove item
    fetch('remove_from_cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove the item from preview with animation
            if (cartItem) {
                cartItem.style.transition = 'all 0.3s ease';
                cartItem.style.transform = 'translateX(100%)';
                cartItem.style.opacity = '0';
                
                setTimeout(() => {
                    cartItem.remove();
                    
                    // Check if cart is now empty
                    const remainingItems = document.querySelectorAll('.cart-item-preview');
                    if (remainingItems.length === 0) {
                        showEmptyCart();
                    }
                }, 300);
            }
            
            // Update cart counters in header
            if (data.new_totals) {
                updateCartCounters(data.new_totals);
            }
            
            // Refresh cart data to sync with all pages
            if (window.refreshCartData) {
                window.refreshCartData();
            }
            
            // Update cart dropdown total
            const cartDropdownTotal = document.getElementById('cartDropdownTotal');
            const mobileCartDropdownTotal = document.getElementById('cartDropdownTotalMobile');
            if (cartDropdownTotal && data.new_totals) {
                cartDropdownTotal.textContent = data.new_totals.total_amount;
            }
            if (mobileCartDropdownTotal && data.new_totals) {
                mobileCartDropdownTotal.textContent = data.new_totals.total_amount;
            }
            
            // If no items left and we removed the last preview item, show empty message immediately
            if (data.new_totals && data.new_totals.item_count === 0) {
                setTimeout(() => {
                    showEmptyCart();
                }, 300); // Wait for animation to complete
            }
            
            // Show success message (optional)
            showNotification('Item removed from cart', 'success');
            
        } else {
            console.error('Failed to remove item:', data.message);
            showNotification(data.message || 'Failed to remove item', 'error');
            
            // Reset button state
            if (removeBtn) {
                removeBtn.innerHTML = '<i class="fas fa-times"></i>';
                removeBtn.disabled = false;
            }
        }
    })
    .catch(error => {
        console.error('Error removing item:', error);
        showNotification('Network error occurred', 'error');
        
        // Reset button state
        if (removeBtn) {
            removeBtn.innerHTML = '<i class="fas fa-times"></i>';
            removeBtn.disabled = false;
        }
    });
}

// Function to update cart counters in header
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
    
    // Update wishlist count if needed (though this function is for cart)
    // const wishlistCountElement = document.querySelector('.wishlist-count');
    // if (wishlistCountElement) { ... }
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
        background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6'};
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

// Badge will always show current count of ready orders
document.addEventListener('DOMContentLoaded', function() {
    // Note: Badge updates automatically via background-notifications.js
    console.log('🎵 Customer page loaded - background notifications active');
    console.log('📝 Test notification sound with: testNotificationSound()');
});

// Global function to test notification sounds on any customer page
function testNotificationSound() {
    console.log('🧪 Testing notification sound from customer page...');
    
    if (window.backgroundNotifications) {
        // Test the actual notification system
        window.backgroundNotifications.playNotificationSound();
        
        // Also test notification popup
        if ("Notification" in window) {
            if (Notification.permission === "granted") {
                const testNotif = new Notification("🎉 Test Notification!", {
                    body: "This is a test notification with sound from any customer page!",
                    icon: "../assets/images/pharmacy-icon.png"
                });
                setTimeout(() => testNotif.close(), 3000);
            } else {
                console.log('⚠️ Notification permission not granted');
            }
        }
        
        console.log('✅ Test notification sound played successfully!');
    } else {
        console.log('❌ Background notifications not initialized yet');
    }
}
</script>
<script src="../assets/wishlist-script.js"></script>
<script src="../assets/background-notifications.js?v=<?php echo time(); ?>"></script>
<link rel="stylesheet" href="../assets/global-header-fix.css?v=<?php echo time(); ?>"