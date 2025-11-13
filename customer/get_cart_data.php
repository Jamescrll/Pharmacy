<?php
header('Content-Type: application/json');
session_start();
include('../config/database.php');

// Recalculate cart data from session and get additional product details
$cartItemCount = 0;
$cartTotal = 0;
$cartItems = [];

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $product_id => $item) {
        if (isset($item['quantity']) && isset($item['price'])) {
            $cartItemCount += $item['quantity'];
            $cartTotal += $item['price'] * $item['quantity'];
            
            // Get additional product details from database for dropdown display
            $image_path = '../assets/default-product.svg'; // Default image
            $category = '';
            
            // Fetch product details including image path
            if ($conn) {
                $stmt = $conn->prepare("SELECT image_path, category FROM products WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param("i", $product_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    if ($row = $result->fetch_assoc()) {
                        $category = $row['category'];
                        
                        // Process image path properly
                        if (!empty($row['image_path'])) {
                            $original_path = $row['image_path'];
                            
                            if (strpos($original_path, '/') === false && strpos($original_path, '\\') === false) {
                                $image_path = '../uploads/products/' . $original_path;
                            } elseif (strpos($original_path, '../uploads/') === 0) {
                                $image_path = $original_path;
                            } elseif (strpos($original_path, 'uploads/') === 0) {
                                $image_path = '../' . $original_path;
                            } else {
                                $image_path = '../uploads/products/' . basename($original_path);
                            }
                            
                            // Check if image file exists, if not use default
                            if (!file_exists($image_path)) {
                                $image_path = '../assets/default-product.svg';
                            }
                        }
                    }
                    $stmt->close();
                }
            }
            
            // Add item to cart items array for dropdown
            $cartItems[] = [
                'id' => $product_id,
                'product_id' => $product_id, // Add product_id for remove functionality
                'name' => $item['name'] ?? 'Unknown Product',
                'price' => number_format($item['price'], 2),
                'quantity' => $item['quantity'],
                'item_total' => number_format($item['price'] * $item['quantity'], 2),
                'image' => $image_path,
                'category' => $category
            ];
        }
    }
}

// Update session totals
$_SESSION['cart_item_count'] = $cartItemCount;
$_SESSION['cart_total'] = $cartTotal;

// Get total different products count for "has_more" indicator
$total_different_products = count($cartItems);

// Limit items shown in dropdown to 5 for better UX
$dropdown_items = array_slice($cartItems, 0, 5);

echo json_encode([
    'success' => true,
    'items' => $dropdown_items,
    'total_items' => $total_different_products,
    'total' => number_format($cartTotal, 2),
    'item_count' => $cartItemCount,
    'has_more' => $total_different_products > 5
]);
?>