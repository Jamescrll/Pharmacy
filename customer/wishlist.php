<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer' || !isset($_SESSION['user_id'])) {
    header("Location: ../authentication/login.php");
    exit();
}
include('../config/database.php');

$user_id = intval($_SESSION['user_id']);

// Fetch wishlisted products
$sql = "SELECT p.* FROM products p
        JOIN wishlist w ON p.id = w.product_id
        WHERE w.user_id = ? AND p.status = 'active'
        ORDER BY w.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$user_wishlist = [];
while ($wish_row = $result->fetch_assoc()) {
    $user_wishlist[] = $wish_row['id'];
}
$result->data_seek(0); // Reset result pointer

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Wishlist - Yvette Farmacia</title>
  <link rel="stylesheet" href="../assets/customer-style.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

  <?php include('customer_header.php'); ?>

  <main>
    <section class="featured-products" style="padding-top: 40px;">
        <div class="container">
            <div class="section-header">
                <h2>My Wishlist</h2>
                <p>Products you love, all in one place.</p>
            </div>

            <div class="products-grid">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <?php include('product_card_template.php'); ?>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-products-found">
                        <i class="fas fa-heart-broken"></i>
                        <h3>Your Wishlist is Empty</h3>
                        <p>Looks like you haven't added any products to your wishlist yet.</p>
                        <a href="customer.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Back to Home</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
  </main>

  <?php include('../customer/footer.php'); ?>

  <script src="../assets/customer-script.js"></script>
  <!-- The same wishlist and add-to-cart scripts from products.php can be used here -->
  <!-- For simplicity, we can create a shared JS file later. For now, let's copy it. -->
  <script>
        document.addEventListener('DOMContentLoaded', function() {
        // --- Wishlist Toggle ---
        document.querySelectorAll('.btn-wishlist').forEach(button => {
            button.addEventListener('click', function(event) {
                event.preventDefault();
                event.stopPropagation();

                const productId = this.dataset.productId;
                const icon = this.querySelector('i');
                this.disabled = true;

                const formData = new FormData();
                formData.append('product_id', productId);

                fetch('toggle_wishlist.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.classList.toggle('active', data.action === 'added');
                        this.title = data.action === 'added' ? 'Remove from Wishlist' : 'Add to Wishlist';
                        
                        // Update header count
                        const wishlistCountEl = document.querySelector('.wishlist-count');
                        if (wishlistCountEl) {
                            wishlistCountEl.textContent = data.wishlistCount;
                        }
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => console.error('Error:', error))
                .finally(() => {
                    this.disabled = false;
                });
            });
        });

        const addToCartButtons = document.querySelectorAll('.btn-add');

        addToCartButtons.forEach(button => {
            button.addEventListener('click', function(event) {
                // Prevent the parent link from navigating
                event.preventDefault();
                event.stopPropagation();

                const productId = this.dataset.productId;
                const quantity = 1; // Default quantity is 1 for grid view

                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                this.disabled = true;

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
                        // Update header cart info
                        const cartCountEl = document.querySelector('.cart .count');
                        const cartTotalEl = document.querySelector('.cart .total');
                        if (cartCountEl) cartCountEl.textContent = data.cartItemCount;
                        if (cartTotalEl) cartTotalEl.textContent = '₱' + data.cartTotal;

                        // Visual feedback
                        this.innerHTML = '<i class="fas fa-check"></i> Added';
                        this.style.backgroundColor = '#16a34a'; // Success green
                    } else {
                        alert('Error: ' + data.message);
                        this.innerHTML = originalText;
                        this.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An unexpected error occurred.');
                    this.innerHTML = originalText;
                    this.disabled = false;
                });
            });
        });
    });
    // Copy the JavaScript from products.php here to make the buttons work on this page too.
    // Or better, move that JS into customer-script.js
  </script>
</body>
</html>