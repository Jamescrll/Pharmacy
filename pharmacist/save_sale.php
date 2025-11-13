<?php
session_start();
require_once '../config/database.php';
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

// Get sale data from POST
$data = json_decode(file_get_contents('php://input'), true);
if (!$data || !isset($data['cart']) || !is_array($data['cart'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid sale data.']);
    exit();
}

$cart = $data['cart'];
$pharmacist_id = $_SESSION['user_id'] ?? null;
$sale_date = date('Y-m-d H:i:s');
$total = 0;
foreach ($cart as $item) {
    $total += $item['total'];
}

// Get pharmacist's assigned branch
$branch_sql = "SELECT pb.branch_id, b.name as branch_name FROM pharmacist_branches pb 
               LEFT JOIN branches b ON pb.branch_id = b.id 
               WHERE pb.pharmacist_id = ?";
$branch_stmt = $conn->prepare($branch_sql);
$branch_stmt->bind_param("i", $pharmacist_id);
$branch_stmt->execute();
$branch_result = $branch_stmt->get_result();
$pharmacist_branch = $branch_result->fetch_assoc();
$branch_id = $pharmacist_branch['branch_id'] ?? null;
$branch_name = $pharmacist_branch['branch_name'] ?? 'Unknown';

if (!$branch_id) {
    echo json_encode(['success' => false, 'message' => 'No branch assigned to pharmacist.']);
    exit();
}

// PRE-CHECK: Verify stock availability before processing sale
foreach ($cart as $item) {
    $stock_check_sql = "SELECT stock_quantity FROM product_stock WHERE product_id = ? AND branches_id = ?";
    $stock_check_stmt = $conn->prepare($stock_check_sql);
    $stock_check_stmt->bind_param('ii', $item['productId'], $branch_id);
    $stock_check_stmt->execute();
    $stock_check_result = $stock_check_stmt->get_result();
    
    if ($stock_check_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => "Product ID {$item['productId']} not available in branch $branch_name."]);
        exit();
    }
    
    $current_stock = $stock_check_result->fetch_assoc()['stock_quantity'];
    if ($current_stock < $item['quantity']) {
        echo json_encode(['success' => false, 'message' => "Insufficient stock for product ID {$item['productId']}. Available: $current_stock, Required: {$item['quantity']}"]);
        exit();
    }
    $stock_check_stmt->close();
}

// Start transaction for atomic operation
$conn->autocommit(FALSE);

// Insert sale with pharmacist_id and branch_id
$stmt = $conn->prepare("INSERT INTO sales (sale_date, cashier_id, pharmacist_id, branch_id, total_amount, sale_type, payment_method) VALUES (?, ?, ?, ?, ?, 'pos', 'cash')");
if (!$stmt) {
    $conn->rollback();
    $conn->autocommit(TRUE);
    echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
    exit();
}

$stmt->bind_param('siiid', $sale_date, $pharmacist_id, $pharmacist_id, $branch_id, $total);
if (!$stmt->execute()) {
    $conn->rollback();
    $conn->autocommit(TRUE);
    echo json_encode(['success' => false, 'message' => 'Failed to save sale: ' . $stmt->error]);
    exit();
}
$sale_id = $stmt->insert_id;
$stmt->close();

// Insert sale items
$item_stmt = $conn->prepare("INSERT INTO sales_items (sale_id, product_id, quantity, price, total) VALUES (?, ?, ?, ?, ?)");
if (!$item_stmt) {
    $conn->rollback();
    $conn->autocommit(TRUE);
    echo json_encode(['success' => false, 'message' => 'Prepare items failed: ' . $conn->error]);
    exit();
}

foreach ($cart as $item) {
    $item_total = $item['quantity'] * $item['price'];
    $item_stmt->bind_param('iiidd', $sale_id, $item['productId'], $item['quantity'], $item['price'], $item_total);
    if (!$item_stmt->execute()) {
        $conn->rollback();
        $conn->autocommit(TRUE);
        echo json_encode(['success' => false, 'message' => 'Failed to save item: ' . $item_stmt->error]);
        exit();
    }
    
    // AUTOMATIC STOCK DEDUCTION - Deduct from the specific branch stock
    $stock_update_sql = "UPDATE product_stock 
                        SET stock_quantity = stock_quantity - ? 
                        WHERE product_id = ? AND branches_id = ? AND stock_quantity >= ?";
    $stock_stmt = $conn->prepare($stock_update_sql);
    if (!$stock_stmt) {
        $conn->rollback();
        $conn->autocommit(TRUE);
        echo json_encode(['success' => false, 'message' => 'Stock update prepare failed: ' . $conn->error]);
        exit();
    }
    
    $stock_stmt->bind_param('iiii', $item['quantity'], $item['productId'], $branch_id, $item['quantity']);
    if (!$stock_stmt->execute()) {
        $conn->rollback();
        $conn->autocommit(TRUE);
        echo json_encode(['success' => false, 'message' => 'Failed to update stock: ' . $stock_stmt->error]);
        exit();
    }
    
    // Check if stock was actually updated (affected_rows > 0)
    if ($stock_stmt->affected_rows === 0) {
        $conn->rollback();
        $conn->autocommit(TRUE);
        // Either product not found in this branch or insufficient stock
        $check_stock_sql = "SELECT stock_quantity FROM product_stock WHERE product_id = ? AND branches_id = ?";
        $check_stmt = $conn->prepare($check_stock_sql);
        $check_stmt->bind_param('ii', $item['productId'], $branch_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Product not available in this branch.']);
            exit();
        } else {
            $current_stock = $check_result->fetch_assoc()['stock_quantity'];
            echo json_encode(['success' => false, 'message' => "Insufficient stock. Available: $current_stock, Required: {$item['quantity']}"]);
            exit();
        }
    }
    
    $stock_stmt->close();
}
$item_stmt->close();

// Commit transaction - all operations successful
$conn->commit();
$conn->autocommit(TRUE);

// Success - sale completed and stock automatically deducted per branch
echo json_encode([
    'success' => true, 
    'sale_id' => $sale_id, 
    'message' => "Sale completed and stock updated for branch: $branch_name",
    'branch_id' => $branch_id,
    'branch_name' => $branch_name
]);