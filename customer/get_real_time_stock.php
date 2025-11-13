<?php
session_start();
include('../config/database.php');
header('Content-Type: application/json');

// Check if product ID is provided
if (!isset($_GET['product_id']) || !is_numeric($_GET['product_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit();
}

$product_id = intval($_GET['product_id']);

// Fetch all branches with their stock for this product
$stmt = $conn->prepare("
    SELECT b.id, b.name, b.address, 
           COALESCE(ps.stock_quantity, 0) as stock_quantity
    FROM branches b
    LEFT JOIN product_stock ps ON b.id = ps.branches_id AND ps.product_id = ?
    ORDER BY b.name
");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$branches = $result->fetch_all(MYSQLI_ASSOC);

if (empty($branches)) {
    echo json_encode(['success' => false, 'message' => 'No branches found']);
    exit();
}

// Calculate total stock across all branches
$total_stock = 0;
$branch_stocks = [];
foreach ($branches as $branch) {
    $total_stock += $branch['stock_quantity'];
    $branch_stocks[] = [
        'id' => $branch['id'],
        'name' => $branch['name'],
        'address' => $branch['address'],
        'stock' => $branch['stock_quantity']
    ];
}

// Return stock data for all branches
echo json_encode([
    'success' => true,
    'branches' => $branch_stocks,
    'total_stock' => $total_stock,
    'timestamp' => time()
]);
?>