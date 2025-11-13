<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: ../authentication/login.php");
    exit();
}
include('../config/database.php');

$cart = $_SESSION['cart'] ?? [];
$cart_total = $_SESSION['cart_total'] ?? 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Your Shopping Cart - Yvette Farmacia</title>
  
  <!-- Favicon -->
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon-32x32.png">
  <link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon-16x16.png">
  <link rel="shortcut icon" href="../assets/favicon.ico">
  
  <link rel="stylesheet" href="../assets/customer-style.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="../assets/cart-style.css">
  <link rel="stylesheet" href="../assets/enhanced-cart.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

  <?php include('customer_header.php'); ?>

  <main>
    <section class="cart-section">
        <div class="container">
            <div class="section-header">
                <h2>Your Shopping Cart</h2>
                <div class="cart-limit-info">
                    <i class="fas fa-info-circle"></i>
                    <span>Maximum 8 different products and 5 items per product allowed</span>
                </div>
                <?php if (!empty($cart)): ?>
                <div class="cart-actions" style="display: flex; justify-content: flex-end; margin-top: 15px;">
                    <a href="products.php" class="btn-secondary" style="margin-right: 10px;">
                        <i class="fas fa-plus"></i> Add More Products
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($cart)): ?>
            <div class="cart-layout">
                <!-- Cart Items -->
                <div class="cart-items-container">
                    <div class="cart-table-header">
                        <div class="header-product">Product</div>
                        <div class="header-price">Price</div>
                        <div class="header-quantity">Quantity</div>
                        <div class="header-total">Total</div>
                        <div class="header-action">Action</div>
                    </div>
                    <div class="cart-items-list">
                        <?php foreach ($cart as $product_id => $item): ?>
                        <div class="cart-item" data-product-id="<?php echo $product_id; ?>">
                            <div class="item-product">
                                <img src="<?php echo !empty($item['image']) ? htmlspecialchars($item['image']) : '../assets/default-product.svg'; ?>" 
                                    alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                    onerror="this.onerror=null; this.src='../assets/default-product.svg';"
                                    loading="lazy">
                                <div class="item-details">
                                    <a href="product_view.php?id=<?php echo $product_id; ?>" class="item-name"><?php echo htmlspecialchars($item['name']); ?></a>
                                    <?php if(!empty($item['category'])): ?>
                                    <span class="item-category"><?php echo htmlspecialchars(ucfirst($item['category'])); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="item-price">₱<?php echo number_format($item['price'], 2); ?></div>
                            <div class="item-quantity">
                                <div class="quantity-selector">
                                    <button class="quantity-btn minus" data-action="decrease">-</button>
                                    <input type="number" class="quantity-input" value="<?php echo $item['quantity']; ?>" min="1" max="5">
                                    <button class="quantity-btn plus" data-action="increase">+</button>
                                </div>
                            </div>
                            <div class="item-total">₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                            <div class="item-remove">
                                <button class="remove-btn" data-action="remove" title="Remove item"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="order-summary">
                    <h3>Order Summary</h3>
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span id="summary-subtotal">₱<?php echo number_format($cart_total, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Pickup</span>
                        <span>Free</span>
                    </div>
                    <div class="summary-total">
                        <span>Grand Total</span>
                        <span id="summary-grandtotal">₱<?php echo number_format($cart_total, 2); ?></span>
                    </div>
                    <a href="checkout.php" class="btn-primary btn-checkout">
                        Proceed to Checkout <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="no-products-found">
                <i class="fas fa-shopping-cart"></i>
                <h3>Your Cart is Empty</h3>
                <p>Looks like you haven't added any products to your cart yet.</p>
            </div>
            <?php endif; ?>
        </div>
    </section>
  </main>

  <?php include('../customer/footer.php'); ?>

  <script src="../assets/customer-script.js"></script>
  <script>
    // Cart page specific script
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.cart-item').forEach(item => {
            item.addEventListener('click', function(e) {
                const target = e.target.closest('button');
                if (!target) return;

                const action = target.dataset.action;
                const productId = item.dataset.productId;
                let quantity = item.querySelector('.quantity-input').value;

                if (action === 'increase') quantity++;
                if (action === 'decrease') quantity--;
                if (action === 'remove') quantity = 0;

                updateCart(productId, quantity);
            });
        });

        function updateCart(productId, quantity) {
            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('quantity', quantity);

            fetch('update_cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Reload the page to reflect changes.
                    // A more advanced implementation would update the DOM without reloading.
                    window.location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Function to check for cart updates from other pages/tabs
        function checkCartUpdates() {
            fetch('get_cart_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const currentItemCount = document.querySelectorAll('.cart-item').length;
                        const newItemCount = data.items.length;
                        
                        // If item count changed, reload the page to show updated cart
                        if (currentItemCount !== newItemCount) {
                            window.location.reload();
                        }
                    }
                })
                .catch(error => console.error('Error checking cart updates:', error));
        }

        // Check for cart updates every 3 seconds
        setInterval(checkCartUpdates, 3000);

        // Also check when the page becomes visible (user switches back to this tab)
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                checkCartUpdates();
            }
        });
        
        // Update missing product images in cart
        function updateCartImages() {
            fetch('update_cart_images.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.products && data.products.length > 0) {
                        // Reload the page to show updated cart with images
                        window.location.reload();
                    }
                })
                .catch(error => console.error('Error updating cart images:', error));
        }
        
        // Run once on page load
        updateCartImages();
    });
  </script>
</body>
</html>