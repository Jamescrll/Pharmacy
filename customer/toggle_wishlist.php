<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer' || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit();
}

include('../config/database.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['product_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

$user_id = intval($_SESSION['user_id']);
$product_id = intval($_POST['product_id']);

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID.']);
    exit();
}

// Check if the item is already in the wishlist
$stmt_check = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
$stmt_check->bind_param("ii", $user_id, $product_id);
$stmt_check->execute();
$result = $stmt_check->get_result();

if ($result->num_rows > 0) {
    // Item exists, so remove it
    $stmt_delete = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt_delete->bind_param("ii", $user_id, $product_id);
    $stmt_delete->execute();
    $action = 'removed';
} else {
    // Item does not exist, so add it
    $stmt_insert = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
    $stmt_insert->bind_param("ii", $user_id, $product_id);
    $stmt_insert->execute();
    $action = 'added';
}

// Recalculate wishlist count
$count_res = $conn->query("SELECT COUNT(*) as count FROM wishlist WHERE user_id = $user_id");
$wishlist_count = $count_res->fetch_assoc()['count'];
$_SESSION['wishlist_count'] = $wishlist_count;

echo json_encode([
    'success' => true,
    'action' => $action,
    'wishlistCount' => $wishlist_count,
    'message' => 'Wishlist updated successfully'
]);
?>