<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit();
}

include('../config/database.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['product_id']) || !isset($_POST['quantity'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

$product_id = intval($_POST['product_id']);
$quantity = intval($_POST['quantity']);

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID.']);
    exit();
}

// If quantity is 0 or less, remove the item
if ($quantity <= 0) {
    unset($_SESSION['cart'][$product_id]);
    
    // Also remove from database
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        $delete_stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $delete_stmt->bind_param("ii", $user_id, $product_id);
        $delete_stmt->execute();
    }
} else {
    // Check maximum quantity per product (limit: 5 per product)
    if ($quantity > 5) {
        echo json_encode(['success' => false, 'message' => 'Maximum 5 items allowed per product.']);
        exit();
    }

    // Fetch product from DB to verify stock
    $stmt = $conn->prepare("SELECT stock_quantity FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();

    if (!$product || $quantity > $product['stock_quantity']) {
        echo json_encode(['success' => false, 'message' => 'Cannot add more than available stock.']);
        exit();
    }
    
    // Update quantity in cart
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['quantity'] = $quantity;
    }
    
    // Also update in database
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        $update_stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $update_stmt->bind_param("iii", $quantity, $user_id, $product_id);
        $update_stmt->execute();
    }
}

// Recalculate cart totals
$cartItemCount = 0;
$cartTotal = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartItemCount += $item['quantity'];
        $cartTotal += $item['price'] * $item['quantity'];
    }
}

$_SESSION['cart_item_count'] = $cartItemCount;
$_SESSION['cart_total'] = $cartTotal;

echo json_encode(['success' => true]);
?>