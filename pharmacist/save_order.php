<?php
session_start();
require_once '../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

// Get order data from POST
$data = json_decode(file_get_contents('php://input'), true);
if (!$data || !isset($data['cart']) || !is_array($data['cart'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid order data.']);
    exit();
}

$cart = $data['cart'];
$pharmacist_id = $_SESSION['user_id'] ?? null;
$order_date = date('Y-m-d');
$total = 0;
foreach ($cart as $item) {
    $total += $item['total'];
}

// Insert order
$stmt = $conn->prepare("INSERT INTO orders (user_id, order_date, total_amount, status) VALUES (?, ?, ?, 'completed')");
$stmt->bind_param('isd', $pharmacist_id, $order_date, $total);
if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to save order.']);
    exit();
}
$order_id = $stmt->insert_id;
$stmt->close();

// Insert order items
$item_stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
foreach ($cart as $item) {
    $item_stmt->bind_param('iiid', $order_id, $item['productId'], $item['quantity'], $item['price']);
    $item_stmt->execute();
}
$item_stmt->close();

// Success
echo json_encode(['success' => true, 'order_id' => $order_id]);
