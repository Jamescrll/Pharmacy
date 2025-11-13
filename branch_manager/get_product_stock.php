<?php
session_start();
include('../config/database.php');

header('Content-Type: application/json');

if (!isset($_GET['product_id'])) {
    echo json_encode(['success' => false, 'message' => 'Product ID required']);
    exit;
}

$product_id = intval($_GET['product_id']);

try {
    // Get all branches with current stock for this product
    $stock_query = $conn->prepare("
        SELECT 
            b.id as branch_id,
            b.name as branch_name,
            b.address as branch_address,
            COALESCE(ps.stock_quantity, 0) as current_stock
        FROM branches b
        LEFT JOIN product_stock ps ON b.id = ps.branches_id AND ps.product_id = ?
        ORDER BY b.name
    ");
    
    $stock_query->bind_param("i", $product_id);
    $stock_query->execute();
    $result = $stock_query->get_result();
    
    $stock_data = [];
    while ($row = $result->fetch_assoc()) {
        $stock_data[] = [
            'branch_id' => $row['branch_id'],
            'branch_name' => $row['branch_name'],
            'branch_address' => $row['branch_address'],
            'current_stock' => intval($row['current_stock'])
        ];
    }
    
    echo json_encode([
        'success' => true,
        'stock_data' => $stock_data
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>