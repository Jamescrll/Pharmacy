<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
	header("Location: ../authentication/login.php");
	exit();
}
include('../config/database.php');

// Check if product ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    // Redirect to products page if ID is missing or invalid
    header("Location: products.php");
    exit();
}

$product_id = intval($_GET['id']);

// Fetch product details from the database
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND status = 'active'");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

// If product not found, redirect
if (!$product) {
    header("Location: products.php");
    exit();
}

// Fetch all branches with their stock for this product
$branches_stmt = $conn->prepare("
    SELECT b.id, b.name, b.address, 
           COALESCE(ps.stock_quantity, 0) as stock_quantity
    FROM branches b
    LEFT JOIN product_stock ps ON b.id = ps.branches_id AND ps.product_id = ?
    ORDER BY b.name
");
$branches_stmt->bind_param("i", $product_id);
$branches_stmt->execute();
$branches_result = $branches_stmt->get_result();
$branches = $branches_result->fetch_all(MYSQLI_ASSOC);

// Calculate total stock across all branches
$total_stock = 0;
foreach ($branches as $branch) {
    $total_stock += $branch['stock_quantity'];
}



// Correct image path for display
if (!empty($product['image_path'])) {
    // Get the original path from database
    $original_path = $product['image_path'];
    
    // Check if it's just a filename (no path)
    if (strpos($original_path, '/') === false && strpos($original_path, '\\') === false) {
        // It's just a filename, construct the full path
        $image_path = '../uploads/products/' . $original_path;
    } elseif (strpos($original_path, '../uploads/') === 0) {
        // Path is already correct for customer folder
        $image_path = $original_path;
    } elseif (strpos($original_path, 'uploads/') === 0) {
        // Add ../ prefix for customer folder
        $image_path = '../' . $original_path;
    } else {
        // For any other case, assume it's in products folder
        $image_path = '../uploads/products/' . basename($original_path);
    }
    
    // Check if file exists, if not use placeholder
    if (!file_exists($image_path)) {
        $image_path = '../assets/default-product.svg';
    }
} else {
    $image_path = '../assets/default-product.svg';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($product['product_name']); ?> - Yvette Farmacia</title>
  <link rel="stylesheet" href="../assets/customer-style.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="../assets/product-view-professional.css?v=<?php echo time(); ?>&force=<?php echo rand(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  
  <!-- Real-time Stock Update Styles -->
  <style>
    .stock-good {
      color: #10b981;
      font-weight: 600;
    }
    
    .stock-low {
      color: #f59e0b;
      font-weight: 600;
      animation: pulse 2s infinite;
    }
    
    .stock-out {
      color: #ef4444;
      font-weight: 600;
    }
    
    .branch-stock-count.available {
      color: #10b981;
      transition: all 0.3s ease;
    }
    
    .branch-stock-count.unavailable {
      color: #ef4444;
      transition: all 0.3s ease;
    }
    
    .branch-stock-count {
      transition: all 0.3s ease;
    }
    
    .branch-address {
      display: block;
      font-size: 0.8em;
      color: #666;
      margin-top: 2px;
    }
    
    .branch-stock-count.stock-updated {
      animation: stockUpdate 0.6s ease;
    }
    
    @keyframes pulse {
      0%, 100% { opacity: 1; }
      50% { opacity: 0.7; }
    }
    
    @keyframes stockUpdate {
      0% { transform: scale(1); background: transparent; }
      50% { transform: scale(1.05); background: rgba(59, 130, 246, 0.1); }
      100% { transform: scale(1); background: transparent; }
    }
    

  </style>
</head>
<body>

  <?php include('customer_header.php'); ?>

  <main>
    <section class="product-view-section">
            <div class="product-view-grid">
                <!-- Product Image Gallery -->
                <div class="product-view-image">
                    <img src="<?php echo htmlspecialchars($image_path); ?>" 
                         alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                         onerror="this.src='../assets/default-product.svg';">
                </div>

                <!-- Product Details -->
                <div class="product-view-details">
                    <h1 class="product-view-title"><?php echo htmlspecialchars($product['product_name']); ?></h1>
                    
                    <!-- Category Tag -->
                    <div class="category-tag">
                        <?php echo htmlspecialchars(ucwords($product['category'])); ?>
                    </div>
                    
                    <div class="product-view-price">
                        <span>₱<?php echo number_format($product['price'], 2); ?></span>
                    </div>

                    <!-- Add to Cart Form -->
                    <div class="product-view-actions">
                        <!-- Stock availability indicator - moved to top -->
                        <div class="stock-indicator">
                            <?php if ($total_stock > 10): ?>
                                <!-- Good stock - no indicator needed -->
                            <?php elseif ($total_stock > 0): ?>
                                <span class="stock-low">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    Only <?php echo $total_stock; ?> left
                                </span>
                            <?php else: ?>
                                <span class="stock-out">
                                    <i class="fas fa-times-circle"></i>
                                    Out of Stock
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="quantity-and-cart-container" style="display: flex; align-items: center; gap: 1rem;">
                            <div class="quantity-selector">
                                <button class="quantity-btn minus" disabled>
                                    <i class="fas fa-minus"></i>
                                </button>
                                <input type="number" class="quantity-input" value="1" min="1" 
                                       max="<?php echo min($total_stock, 5); ?>" 
                                       data-max-stock="<?php echo $total_stock; ?>"
                                       <?php echo ($total_stock > 0 ? '' : 'disabled'); ?>>
                                <button class="quantity-btn plus" <?php echo ($total_stock <= 1 ? 'disabled' : ''); ?>>
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            
                            <?php if ($total_stock > 0): ?>
                                <button class="btn-add-lg" data-product-id="<?php echo $product['id']; ?>">
                                    <i class="fas fa-cart-plus"></i>
                                    <span class="btn-text">Add to Cart</span>
                                    <div class="btn-loading" style="display: none;">
                                        <i class="fas fa-spinner fa-spin"></i>
                                        <span>Adding...</span>
                                    </div>
                                </button>
                            <?php else: ?>
                                <button class="btn-add-lg btn-disabled" disabled>
                                    <i class="fas fa-times-circle"></i>
                                    <span>Out of Stock</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Stock Information -->
                    <div class="product-stock-info">
                        <!-- Branch Stock Details -->
                        <div class="branch-stock-details">
                            <h4 class="branch-stock-title">Stock by Branch:</h4>
                            <div class="branch-stock-grid">
                                <?php foreach ($branches as $branch): ?>
                                <div class="branch-stock-item">
                                    <div class="branch-info">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span class="branch-name"><?php echo htmlspecialchars($branch['name']); ?></span>
                                        <small class="branch-address"><?php echo htmlspecialchars($branch['address']); ?></small>
                                    </div>
                                    <div class="branch-stock">
                                        <span class="branch-stock-count <?php echo $branch['stock_quantity'] > 0 ? 'available' : 'unavailable'; ?>">
                                            <?php echo $branch['stock_quantity']; ?> units
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                
                                <?php if (empty($branches)): ?>
                                <div class="branch-stock-item">
                                    <div class="branch-info">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <span class="branch-name">No branches found</span>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if ($total_stock > 0 && $total_stock <= 10): ?>
                        <div class="stock-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span>Limited stock remaining!</span>
                        </div>
                        <?php endif; ?>
                    </div>


                </div>
            </div>
            
            <!-- Product Description - Now outside the grid, below everything -->
            <div class="product-description-section">
                <h3 class="description-title">Product Description</h3>
                <p class="product-view-description">
                    <?php echo !empty($product['description']) ? htmlspecialchars($product['description']) : 'No description available for this product.'; ?>
                </p>
            </div>
        </div>
    </section>

    <!-- Recommended Products Section -->
    <?php
    // Debug: Check if we have products in the same category
    $debug_stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE category = ? AND id != ? AND status = 'active'");
    $debug_stmt->bind_param("si", $product['category'], $product_id);
    $debug_stmt->execute();
    $debug_result = $debug_stmt->get_result();
    $debug_count = $debug_result->fetch_assoc();
    
    // Fetch recommended products from the same category
    $recommended_stmt = $conn->prepare("
        SELECT p.*
        FROM products p 
        WHERE p.category = ? AND p.id != ? AND p.status = 'active' 
        ORDER BY RAND() 
        LIMIT 4
    ");
    $recommended_stmt->bind_param("si", $product['category'], $product_id);
    $recommended_stmt->execute();
    $recommended_result = $recommended_stmt->get_result();
    $recommended_products = $recommended_result->fetch_all(MYSQLI_ASSOC);

    // Always show the section for debugging
    ?>
    <section class="recommended-products-section">
        <div class="container">
            <h2 class="recommended-title">You might also like</h2>
            
            <?php if (empty($recommended_products)): ?>
                <div style="text-align: center; padding: 2rem; background: #f0f9ff; border-radius: 8px; margin: 1rem 0;">
                    <p style="color: #333; margin: 0;">
                        No recommended products found in the "<?php echo htmlspecialchars($product['category']); ?>" category. 
                        (Found <?php echo $debug_count['count']; ?> products in this category excluding current product)
                    </p>
                </div>
            <?php else: ?>
                <div class="recommended-grid">
                    <?php foreach ($recommended_products as $rec_product): 
                        // Get total stock for this recommended product across all branches
                        $rec_stock_stmt = $conn->prepare("SELECT COALESCE(SUM(stock_quantity), 0) as total_stock FROM product_stock WHERE product_id = ?");
                        $rec_stock_stmt->bind_param("i", $rec_product['id']);
                        $rec_stock_stmt->execute();
                        $rec_stock_result = $rec_stock_stmt->get_result();
                        $rec_total_stock = $rec_stock_result->fetch_assoc()['total_stock'];
                        
                        // Handle image path
                        if (!empty($rec_product['image_path'])) {
                            $rec_image_path = $rec_product['image_path'];
                            
                            // Check if it's just a filename (no path)
                            if (strpos($rec_image_path, '/') === false && strpos($rec_image_path, '\\') === false) {
                                // It's just a filename, construct the full path
                                $rec_image_path = '../uploads/products/' . $rec_image_path;
                            } elseif (strpos($rec_image_path, '../uploads/') === 0) {
                                $rec_image_path = $rec_image_path;
                            } elseif (strpos($rec_image_path, 'uploads/') === 0) {
                                $rec_image_path = '../' . $rec_image_path;
                            } else {
                                // For any other case, assume it's in products folder
                                $rec_image_path = '../uploads/products/' . basename($rec_image_path);
                            }
                            
                            if (!file_exists($rec_image_path)) {
                                $rec_image_path = '../assets/default-product.svg';
                            }
                        } else {
                            $rec_image_path = '../assets/default-product.svg';
                        }
                    ?>
                    <div class="recommended-product-card">
                        <a href="product_view.php?id=<?php echo $rec_product['id']; ?>" class="product-link">
                            <div class="rec-product-image">
                                <img src="<?php echo htmlspecialchars($rec_image_path); ?>" 
                                     alt="<?php echo htmlspecialchars($rec_product['product_name']); ?>"
                                     onerror="this.src='https://via.placeholder.com/200x200.png?text=Image+Not+Found';">
                            </div>
                            <div class="rec-product-info">
                                <h3 class="rec-product-name"><?php echo htmlspecialchars($rec_product['product_name']); ?></h3>
                                <div class="rec-product-category"><?php echo htmlspecialchars(ucwords($rec_product['category'])); ?></div>
                                <div class="rec-product-price">₱<?php echo number_format($rec_product['price'], 2); ?></div>
                                <div class="rec-stock-status">
                                    <?php if ($rec_total_stock > 0): ?>
                                        <span class="in-stock">In Stock</span>
                                    <?php else: ?>
                                        <span class="out-of-stock">Out of Stock</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
  </main>

  <?php include('../customer/footer.php'); ?>

  <script src="../assets/customer-script.js"></script>
  <script src="../assets/customer-script.js"></script>
  <script>
    // Professional quantity selector logic with animations
    document.addEventListener('DOMContentLoaded', function() {
        const plusBtn = document.querySelector('.quantity-btn.plus');
        const minusBtn = document.querySelector('.quantity-btn.minus');
        const input = document.querySelector('.quantity-input');

        // Add fade-in animation to main sections
        const sections = document.querySelectorAll('.product-stock-info, .product-view-actions, .product-meta');
        sections.forEach((section, index) => {
            setTimeout(() => {
                section.classList.add('fade-in');
            }, index * 200);
        });

        if(plusBtn && minusBtn && input) {
            const maxStock = parseInt(input.getAttribute('data-max-stock'));
            const maxAllowed = Math.min(maxStock, 5); // Maximum 5 per order or stock limit
            
            // Function to update button states
            function updateButtonStates() {
                const currentValue = parseInt(input.value);
                minusBtn.disabled = currentValue <= 1;
                plusBtn.disabled = currentValue >= maxAllowed || maxStock <= 0;
            }
            
            // Initial button state
            updateButtonStates();
            
            plusBtn.addEventListener('click', () => {
                const currentValue = parseInt(input.value);
                if (currentValue < maxAllowed) {
                    input.value = currentValue + 1;
                    updateButtonStates();
                    
                    // Add animation
                    input.style.transform = 'scale(1.1)';
                    setTimeout(() => input.style.transform = 'scale(1)', 150);
                }
            });
            
            minusBtn.addEventListener('click', () => {
                const currentValue = parseInt(input.value);
                if (currentValue > 1) {
                    input.value = currentValue - 1;
                    updateButtonStates();
                    
                    // Add animation
                    input.style.transform = 'scale(0.9)';
                    setTimeout(() => input.style.transform = 'scale(1)', 150);
                }
            });
            
            // Handle manual input changes
            input.addEventListener('input', () => {
                let value = parseInt(input.value);
                if (isNaN(value) || value < 1) {
                    input.value = 1;
                } else if (value > maxAllowed) {
                    input.value = maxAllowed;
                    showProfessionalNotification(`Maximum ${maxAllowed} items allowed per product`, 'warning');
                }
                updateButtonStates();
            });
        }

        // Professional Add to Cart functionality
        const addToCartBtn = document.querySelector('.btn-add-lg:not(.btn-disabled)');
        if (addToCartBtn) {
            addToCartBtn.addEventListener('click', function() {
                if (this.disabled) return;
                
                const productId = this.dataset.productId;
                const quantityInput = document.querySelector('.quantity-input');
                const quantity = parseInt(quantityInput.value);
                
                if (!quantity || quantity < 1) {
                    showProfessionalNotification('Please enter a valid quantity', 'error');
                    return;
                }

                // Show loading state
                const btnText = this.querySelector('.btn-text');
                const btnLoading = this.querySelector('.btn-loading');
                
                btnText.style.display = 'none';
                btnLoading.style.display = 'flex';
                this.disabled = true;
                this.style.opacity = '0.8';

                const formData = new FormData();
                formData.append('product_id', productId);
                formData.append('quantity', quantity);

                fetch('add_to_cart.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Update cart counters using consistent function
                        updateCartCounters({
                            item_count: data.cartItemCount,
                            total_amount: data.cartTotal
                        });

                        // Refresh cart data in header
                        if (window.refreshCartData) {
                            window.refreshCartData();
                        }

                        // Success state
                        btnLoading.style.display = 'none';
                        btnText.innerHTML = '<i class="fas fa-check"></i> Added Successfully!';
                        btnText.style.display = 'flex';
                        this.style.background = 'linear-gradient(135deg, #10b981, #059669)';
                        this.style.transform = 'scale(1.05)';
                        
                        // Show success notification
                        showProfessionalNotification(`${quantity} item(s) added to cart successfully!`, 'success');
                        
                        // Reset after 3 seconds
                        setTimeout(() => {
                            btnText.innerHTML = 'Add to Cart';
                            this.style.background = '';
                            this.style.transform = 'scale(1)';
                            this.style.opacity = '1';
                            this.disabled = false;
                        }, 3000);
                    } else {
                        // Error state
                        btnLoading.style.display = 'none';
                        btnText.style.display = 'flex';
                        this.style.opacity = '1';
                        this.disabled = false;
                        
                        // Show error notification
                        showProfessionalNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    
                    // Error state
                    btnLoading.style.display = 'none';
                    btnText.style.display = 'flex';
                    this.style.opacity = '1';
                    this.disabled = false;
                    
                    showProfessionalNotification('An unexpected error occurred. Please try again.', 'error');
                });
            });
        }
    });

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

    // Professional notification system
    function showProfessionalNotification(message, type = 'info') {
        // Remove existing notifications
        const existingNotifications = document.querySelectorAll('.professional-notification');
        existingNotifications.forEach(notif => notif.remove());

        const icons = {
            success: 'fa-check-circle',
            error: 'fa-times-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };

        const colors = {
            success: { bg: '#10b981', border: '#059669' },
            error: { bg: '#ef4444', border: '#dc2626' },
            warning: { bg: '#f59e0b', border: '#d97706' },
            info: { bg: '#3b82f6', border: '#2563eb' }
        };

        const notification = document.createElement('div');
        notification.className = 'professional-notification';
        notification.style.cssText = `
            position: fixed;
            top: 30px;
            right: 30px;
            background: white;
            border: 2px solid ${colors[type].border};
            border-left: 6px solid ${colors[type].bg};
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            z-index: 1000;
            max-width: 400px;
            backdrop-filter: blur(10px);
            animation: slideInBounce 0.5s ease-out;
        `;

        notification.innerHTML = `
            <div style="display: flex; align-items: center; gap: 15px; padding: 25px;">
                <div style="
                    width: 50px; 
                    height: 50px; 
                    background: linear-gradient(135deg, ${colors[type].bg}, ${colors[type].border}); 
                    border-radius: 50%; 
                    display: flex; 
                    align-items: center; 
                    justify-content: center;
                    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
                ">
                    <i class="fas ${icons[type]}" style="color: white; font-size: 1.3rem;"></i>
                </div>
                <div style="flex: 1;">
                    <h4 style="margin: 0 0 5px 0; color: #1e293b; font-size: 16px; font-weight: 700;">
                        ${type.charAt(0).toUpperCase() + type.slice(1)}
                    </h4>
                    <p style="margin: 0; color: #64748b; font-size: 14px; line-height: 1.5;">${message}</p>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" 
                        style="
                            background: none; 
                            border: none; 
                            color: #94a3b8; 
                            cursor: pointer; 
                            padding: 8px; 
                            border-radius: 8px; 
                            transition: all 0.2s ease;
                            width: 35px;
                            height: 35px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                        "
                        onmouseover="this.style.background='#f1f5f9'; this.style.color='#475569';" 
                        onmouseout="this.style.background='none'; this.style.color='#94a3b8';">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;

        // Add animation styles
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideInBounce {
                0% {
                    transform: translateX(100%) scale(0.8);
                    opacity: 0;
                }
                60% {
                    transform: translateX(-10px) scale(1.05);
                    opacity: 1;
                }
                100% {
                    transform: translateX(0) scale(1);
                    opacity: 1;
                }
            }
        `;
        if (!document.querySelector('#notification-styles')) {
            style.id = 'notification-styles';
            document.head.appendChild(style);
        }

        document.body.appendChild(notification);

        // Auto remove after 5 seconds with fade out
        setTimeout(() => {
            if (notification.parentElement) {
                notification.style.animation = 'slideInBounce 0.3s ease-in reverse';
                setTimeout(() => notification.remove(), 300);
            }
        }, 5000);
    }

    // Legacy function for backward compatibility
    function showCartLimitNotification(message) {
        showProfessionalNotification(message, 'warning');
    }

    // 🔄 REAL-TIME STOCK UPDATE FUNCTIONALITY
    let stockUpdateInterval;
    let lastStockData = {
        total: <?php echo $total_stock; ?>
    };

    function updateStockDisplay() {
        fetch('get_real_time_stock.php?product_id=<?php echo $product_id; ?>')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Check if total stock changed
                    if (data.total_stock !== lastStockData.total) {
                        
                        // Update all branch stock displays
                        const stockCounts = document.querySelectorAll('.branch-stock-count');
                        data.branches.forEach((branch, index) => {
                            if (stockCounts[index]) {
                                stockCounts[index].textContent = branch.stock + ' units';
                                stockCounts[index].className = 'branch-stock-count ' + (branch.stock > 0 ? 'available' : 'unavailable');
                                // Add visual feedback for update
                                stockCounts[index].classList.add('stock-updated');
                                setTimeout(() => stockCounts[index].classList.remove('stock-updated'), 600);
                            }
                        });
                        
                        // Update quantity input max and availability
                        const quantityInput = document.querySelector('input[type="number"]');
                        if (quantityInput) {
                            const maxAllowed = Math.min(data.total_stock, 5);
                            quantityInput.max = maxAllowed;
                            quantityInput.setAttribute('data-max-stock', data.total_stock);
                            quantityInput.disabled = data.total_stock <= 0;
                            
                            // Reset quantity if current value exceeds new stock
                            if (parseInt(quantityInput.value) > maxAllowed) {
                                quantityInput.value = Math.max(1, maxAllowed);
                            }
                        }
                        
                        // Update quantity buttons
                        const plusBtn = document.querySelector('.quantity-btn.plus');
                        const minusBtn = document.querySelector('.quantity-btn.minus');
                        if (plusBtn) plusBtn.disabled = data.total_stock <= 1;
                        
                        // Update add to cart button
                        const addToCartBtn = document.querySelector('.add-to-cart-btn');
                        if (addToCartBtn) {
                            addToCartBtn.disabled = data.total_stock <= 0;
                            if (data.total_stock <= 0) {
                                addToCartBtn.textContent = 'Out of Stock';
                                addToCartBtn.style.background = '#ccc';
                            } else {
                                addToCartBtn.textContent = 'Add to Cart';
                                addToCartBtn.style.background = '';
                            }
                        }
                        
                        // Update stock status messages
                        const stockStatus = document.querySelector('.stock-status');
                        if (stockStatus) {
                            if (data.total_stock > 10) {
                                stockStatus.innerHTML = '<span class="stock-good">✅ In Stock</span>';
                            } else if (data.total_stock > 0) {
                                stockStatus.innerHTML = '<span class="stock-low">⚠️ Only ' + data.total_stock + ' left</span>';
                            } else {
                                stockStatus.innerHTML = '<span class="stock-out">❌ Out of Stock</span>';
                            }
                        }
                        

                        
                        // Update last known stock data
                        lastStockData = {
                            total: data.total_stock
                        };
                    }
                }
            })
            .catch(error => {
                console.log('Stock update error:', error);
            });
    }

    // Start real-time stock monitoring when page loads
    document.addEventListener('DOMContentLoaded', function() {
        // Update stock every 5 seconds
        stockUpdateInterval = setInterval(updateStockDisplay, 5000);
    });
  </script>


</body>
</html>