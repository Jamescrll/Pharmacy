<?php
session_start();
header('Content-Type: application/json');

// Check store hours first
include('../includes/store_hours.php');
if (!StoreHours::isStoreOpen()) {
    echo json_encode([
        'success' => false, 
        'message' => 'Store is currently closed. Store hours: 6:00 AM - 7:30 PM. Please place your order during store hours.'
    ]);
    exit();
}

// Allow cart functionality even without strict customer authentication
// Just ensure session exists
if (!isset($_SESSION)) {
    session_start();
}

include('../config/database.php');

// Check for POST request and required data
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['product_id']) || !isset($_POST['quantity'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

$product_id = intval($_POST['product_id']);
$quantity = intval($_POST['quantity']);

if ($product_id <= 0 || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID or quantity.']);
    exit();
}

// Fetch product from DB to verify existence and stock
$stmt = $conn->prepare("SELECT product_name, price, image_path, category FROM products WHERE id = ? AND status = 'active'");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database prepare error: ' . $conn->error]);
    exit();
}

$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Database query error: ' . $stmt->error]);
    exit();
}

$product = $result->fetch_assoc();

if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product not found.']);
    exit();
}

// Check product stock across all branches (simplified)
$stock_stmt = $conn->prepare("SELECT SUM(stock_quantity) as total_stock FROM product_stock WHERE product_id = ?");
$stock_stmt->bind_param("i", $product_id);
$stock_stmt->execute();
$stock_result = $stock_stmt->get_result();
$stock_data = $stock_result->fetch_assoc();
$total_stock = $stock_data['total_stock'] ?? 0;

// Initialize cart if it doesn't exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Check if product is already in cart
$current_cart_quantity = isset($_SESSION['cart'][$product_id]) ? $_SESSION['cart'][$product_id]['quantity'] : 0;

// For "Add to Cart" buttons, we want to SET quantity to 1, not ADD 1
// This prevents double quantities when users click "Add to Cart" multiple times
if ($quantity == 1) {
    // This is a standard "Add to Cart" click - set quantity to 1
    $new_quantity = 1;
} else {
    // This is a quantity update (from cart page) - add to existing
    $new_quantity = $current_cart_quantity + $quantity;
}

// Debug logging
error_log("Add to cart - Product ID: $product_id, Current: $current_cart_quantity, Adding: $quantity, New: $new_quantity");

// Check maximum number of different products in cart (limit: 8 products)
if ($current_cart_quantity == 0 && count($_SESSION['cart']) >= 8) {
    echo json_encode(['success' => false, 'message' => 'Maximum 8 different products allowed in cart.']);
    exit();
}

// Check maximum quantity per product (limit: 5 per product)
if ($new_quantity > 5) {
    echo json_encode(['success' => false, 'message' => 'Maximum 5 items allowed per product.']);
    exit();
}

if ($new_quantity > $total_stock) {
    echo json_encode(['success' => false, 'message' => 'Cannot add more than available stock (' . $total_stock . ' available).']);
    exit();
}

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

// Add or update product in cart (session-only)
$_SESSION['cart'][$product_id] = [
    'product_id' => $product_id,
    'name' => $product['product_name'],
    'price' => $product['price'],
    'quantity' => $new_quantity,
    'image' => $image_path,
    'category' => $product['category'] ?? ''
];

// Note: Cart is now session-only, no database storage needed

// Recalculate cart totals
$cartItemCount = 0;
$cartTotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $cartItemCount += $item['quantity'];
    $cartTotal += $item['price'] * $item['quantity'];
}

$_SESSION['cart_item_count'] = $cartItemCount;
$_SESSION['cart_total'] = $cartTotal;

echo json_encode([
    'success' => true,
    'message' => 'Product added to cart!',
    'cartItemCount' => $cartItemCount,
    'cartTotal' => number_format($cartTotal, 2)
]);
?>