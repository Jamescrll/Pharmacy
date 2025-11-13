<?php
session_start();
header('Content-Type: application/json');
include('../config/database.php');

// Check if user is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit();
}

try {
    // Clear session cart only
    $cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
    
    unset($_SESSION['cart']);
    unset($_SESSION['cart_total']);
    unset($_SESSION['cart_item_count']);
    
    echo json_encode([
        'success' => true,
        'message' => 'Cart cleared successfully (session-only)',
        'cleared_items' => $cart_count,
        'session_cleared' => true
    ]);
    
} catch (Exception $e) {
    error_log('Clear cart error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error clearing cart: ' . $e->getMessage()
    ]);
}
?>