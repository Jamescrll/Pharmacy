<?php
session_start();
include('../config/database.php');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    echo json_encode(['error' => 'Not authenticated', 'items' => [], 'total' => '0.00', 'item_count' => 0]);
    exit();
}

// Check if user_id exists in session, if not try to get from database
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
            echo json_encode(['error' => 'User ID not found', 'items' => [], 'total' => '0.00', 'item_count' => 0]);
            exit();
        }
    } else {
        echo json_encode(['error' => 'User session invalid', 'items' => [], 'total' => '0.00', 'item_count' => 0]);
        exit();
    }
}

$user_id = $_SESSION['user_id'];

// Fetch cart items with product details
$sql = "SELECT 
    c.id as cart_id,
    c.product_id,
    c.quantity,
    p.product_name,
    p.price,
    p.image_path,
    p.category,
    (c.quantity * p.price) as item_total
FROM cart c 
JOIN products p ON c.product_id = p.id 
WHERE c.user_id = ? 
ORDER BY c.id DESC 
LIMIT 5";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['error' => 'Database prepare error: ' . $conn->error, 'items' => [], 'total' => '0.00', 'item_count' => 0]);
    exit();
}

$stmt->bind_param("i", $user_id);
if (!$stmt->execute()) {
    echo json_encode(['error' => 'Database execute error: ' . $stmt->error, 'items' => [], 'total' => '0.00', 'item_count' => 0]);
    exit();
}

$result = $stmt->get_result();
if (!$result) {
    echo json_encode(['error' => 'Database result error: ' . $stmt->error, 'items' => [], 'total' => '0.00', 'item_count' => 0]);
    exit();
}

$cart_items = [];
$total = 0;
$item_count = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Process image path
        $image_path = '';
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
            
            if (!file_exists($image_path)) {
                $image_path = '../assets/default-product.svg';
            }
        } else {
            $image_path = '../assets/default-product.svg';
        }
        
        $cart_items[] = [
            'cart_id' => $row['cart_id'],
            'product_id' => $row['product_id'],
            'name' => $row['product_name'],
            'price' => number_format($row['price'], 2),
            'quantity' => $row['quantity'],
            'image' => $image_path,
            'category' => $row['category'],
            'item_total' => number_format($row['item_total'], 2)
        ];
        
        $total += $row['item_total'];
        $item_count += $row['quantity'];
    }
}

// Get total count of all items in cart
$count_sql = "SELECT COUNT(*) as total_items, SUM(quantity) as total_quantity FROM cart WHERE user_id = ?";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$count_data = $count_result->fetch_assoc();

$response = [
    'items' => $cart_items,
    'total' => number_format($total, 2),
    'item_count' => $item_count,
    'total_items' => $count_data['total_items'] ?? 0,
    'has_more' => ($count_data['total_items'] ?? 0) > 5
];

header('Content-Type: application/json');
echo json_encode($response);
?>