<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

include('../config/database.php');

if (!isset($_GET['product_id']) || !is_numeric($_GET['product_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit();
}

$product_id = intval($_GET['product_id']);

try {
    // Fetch real-time branch stock information
    $branch_stocks = [];
    $branch_stmt = $conn->prepare("
        SELECT 
            b.branch_name,
            b.location,
            COALESCE(ps.stock_quantity, 0) as stock_quantity,
            COALESCE(ps.last_updated, NOW()) as last_updated
        FROM branches b
        LEFT JOIN product_stocks ps ON b.id = ps.branch_id AND ps.product_id = ?
        ORDER BY b.branch_name
    ");
    
    if ($branch_stmt) {
        $branch_stmt->bind_param("i", $product_id);
        $branch_stmt->execute();
        $branch_result = $branch_stmt->get_result();

        while ($branch_row = $branch_result->fetch_assoc()) {
            $branch_stocks[] = $branch_row;
        }
    }

    // If no branch table exists or no data, create mock data for demonstration
    if (empty($branch_stocks)) {
        // Get the main product stock
        $product_stmt = $conn->prepare("SELECT stock_quantity FROM products WHERE id = ?");
        $product_stmt->bind_param("i", $product_id);
        $product_stmt->execute();
        $product_result = $product_stmt->get_result();
        $product_data = $product_result->fetch_assoc();
        
        $main_stock = $product_data ? $product_data['stock_quantity'] : 0;
        
        $branch_stocks = [
            [
                'branch_name' => 'Main Branch',
                'location' => 'Downtown',
                'stock_quantity' => $main_stock,
                'last_updated' => date('Y-m-d H:i:s')
            ],
            [
                'branch_name' => 'Branch 2',
                'location' => 'Uptown',
                'stock_quantity' => rand(0, 50),
                'last_updated' => date('Y-m-d H:i:s')
            ]
        ];
    }

    echo json_encode([
        'success' => true,
        'stocks' => $branch_stocks,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching stock information: ' . $e->getMessage()
    ]);
}

$conn->close();
?>