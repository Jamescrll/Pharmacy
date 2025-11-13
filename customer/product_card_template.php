<?php
// Expects $row (product data) and $user_wishlist (array of wishlisted product IDs)
$is_wishlisted = in_array($row['id'], $user_wishlist ?? []);
?>
<a href="product_view.php?id=<?php echo $row['id']; ?>" class="product-card-link">
    <div class="product-card">
        <button class="btn-wishlist <?php echo $is_wishlisted ? 'active' : ''; ?>" data-product-id="<?php echo $row['id']; ?>" title="<?php echo $is_wishlisted ? 'Remove from Wishlist' : 'Add to Wishlist'; ?>" onclick="event.preventDefault(); event.stopPropagation();">
            <i class="fas fa-heart"></i>
        </button>

        <div class="product-image">
            <?php if (!empty($row['image_path'])): ?>
                <?php 
                    // Fix image path for customer folder
                    $image_src = $row['image_path'];
                    
                    // Check if it's just a filename (no path)
                    if (strpos($image_src, '/') === false && strpos($image_src, '\\') === false) {
                        // It's just a filename, construct the full path
                        $image_src = '../uploads/products/' . $image_src;
                    } elseif (strpos($image_src, '../uploads/') === 0) {
                        // Path is already correct for customer folder
                        $image_src = $image_src;
                    } elseif (strpos($image_src, 'uploads/') === 0) {
                        // Add ../ prefix for customer folder
                        $image_src = '../' . $image_src;
                    } elseif (strpos($image_src, '../assets/') === 0) {
                        // Assets path is already correct for customer folder
                        $image_src = $image_src;
                    } elseif (strpos($image_src, 'assets/') === 0) {
                        // Add ../ prefix for assets folder
                        $image_src = '../' . $image_src;
                    } else {
                        // For any other case, assume it's in products folder
                        $image_src = '../uploads/products/' . basename($image_src);
                    }
                ?>
                <img src="<?php echo htmlspecialchars($image_src); ?>" 
                     alt="<?php echo htmlspecialchars($row['product_name']); ?>" 
                     class="product-img" 
                     loading="lazy"
                     onerror="this.onerror=null; this.src='../assets/default-product.svg';"
                     title="<?php echo htmlspecialchars($row['product_name']); ?>">
            <?php else: ?>
                <img src="../assets/default-product.svg" alt="No Image" class="product-img">
            <?php endif; ?>
        </div>
        
        <div class="product-category"><?php echo htmlspecialchars(ucfirst($row['category'])); ?></div>
        <h3 class="product-name"><?php echo htmlspecialchars($row['product_name']); ?></h3>
        
        <div class="product-price">
            <span class="current-price">₱<?php echo number_format($row['price'], 2); ?></span>
        </div>

        <?php 
        // Check if store is open (if store_closed is set from products.php)
        if (isset($store_closed) && $store_closed): ?>
            <button class="btn-add btn-disabled" disabled title="Store is closed. Open 6:00 AM - 7:30 PM">
                <i class="fas fa-clock"></i> Store Closed
            </button>
        <?php elseif ($row['stock_quantity'] <= 0): ?>
            <button class="btn-add btn-disabled" disabled>
                <i class="fas fa-times-circle"></i> Out of Stock
            </button>
        <?php else: ?>
            <button class="btn-add" 
                    data-product-id="<?php echo $row['id']; ?>" 
                    onclick="event.preventDefault(); event.stopPropagation(); addToCartFixed(<?php echo $row['id']; ?>);">
                <i class="fas fa-cart-plus"></i> Add to Cart
            </button>
        <?php endif; ?>
    </div>
</a>