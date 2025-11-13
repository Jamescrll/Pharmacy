<?php
session_start();
header('Content-Type: application/json');
include('../config/database.php');

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Changed to 0 for production

// Check if user is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

// Check if user_id exists in session
if (!isset($_SESSION['user_id'])) {
    // Try to get user_id from email if available
    if (isset($_SESSION['email'])) {
        $email = $_SESSION['email'];
        $user_sql = "SELECT id FROM users WHERE email = ?";
        $user_stmt = $conn->prepare($user_sql);
        $user_stmt->bind_param("s", $email);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();
        if ($user_row = $user_result->fetch_assoc()) {
            $_SESSION['user_id'] = $user_row['id'];
        } else {
            echo json_encode(['success' => false, 'message' => 'User ID not found']);
            exit();
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'User session invalid']);
        exit();
    }
}

// Check if product_id is provided (we'll use product_id instead of cart_id for session-based cart)
if (!isset($_POST['product_id']) || empty($_POST['product_id'])) {
    echo json_encode(['success' => false, 'message' => 'Product ID is required']);
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = intval($_POST['product_id']);

// Initialize cart session if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Check if product exists in session cart
if (!isset($_SESSION['cart'][$product_id])) {
    echo json_encode(['success' => false, 'message' => 'Product not found in cart']);
    exit();
}

// Remove from session cart
unset($_SESSION['cart'][$product_id]);

// Also remove from database cart if user is logged in
if (isset($_SESSION['user_id'])) {
    $delete_sql = "DELETE FROM cart WHERE product_id = ? AND user_id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    if ($delete_stmt) {
        $delete_stmt->bind_param("ii", $product_id, $user_id);
        $delete_stmt->execute();
    }
}
// Recalculate cart totals from session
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

// Update session variables
$_SESSION['cart_item_count'] = $cartItemCount;
$_SESSION['cart_total'] = $cartTotal;

echo json_encode([
    'success' => true, 
    'message' => 'Item removed from cart successfully',
    'new_totals' => [
        'item_count' => $cartItemCount,
        'total_amount' => number_format($cartTotal, 2),
        'cart_count' => count($_SESSION['cart'])
    ]
]);
?>