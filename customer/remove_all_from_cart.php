<?php
session_start();
header('Content-Type: application/json');

// Clear the cart session
unset($_SESSION['cart']);
$_SESSION['cart_item_count'] = 0;
$_SESSION['cart_total'] = 0;

echo json_encode([
    'success' => true,
    'message' => 'Cart cleared successfully'
]);
?>