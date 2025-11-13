<?php
// This file fetches product details including images for products in cart
session_start();
include('../config/database.php');
header('Content-Type: application/json');

// Allow unauthenticated use
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    echo json_encode(['success' => false, 'message' => 'Cart is empty']);
    exit();
}

$response = ['success' => true, 'products' => []];

// For each cart item, get complete product details
foreach ($_SESSION['cart'] as $product_id => $item) {
    // Only process items that don't already have an image
    if (empty($item['image']) || $item['image'] == '../assets/default-product.svg') {
        $stmt = $conn->prepare("SELECT product_name, price, image_path, category FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $product = $result->fetch_assoc()) {
            // Process image path
            $image_path = !empty($product['image_path']) ? $product['image_path'] : '../assets/default-product.svg';
            
            // Fix image path for customer folder
            if (strpos($image_path, '/') === false && strpos($image_path, '\\') === false) {
                // It's just a filename, construct the full path
                $image_path = '../uploads/products/' . $image_path;
            } elseif (strpos($image_path, '../uploads/') === 0) {
                // Path is already correct for customer folder
                $image_path = $image_path;
            } elseif (strpos($image_path, 'uploads/') === 0) {
                // Add ../ prefix for customer folder
                $image_path = '../' . $image_path;
            }
            
            // Update the session data
            $_SESSION['cart'][$product_id]['image'] = $image_path;
            $_SESSION['cart'][$product_id]['category'] = $product['category'] ?? '';
            
            // Add to response
            $response['products'][] = [
                'id' => $product_id,
                'name' => $product['product_name'],
                'price' => $product['price'],
                'image' => $image_path,
                'category' => $product['category'] ?? ''
            ];
        }
    }
}

echo json_encode($response);
?>