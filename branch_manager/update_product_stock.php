<?php
session_start();
include('../config/database.php');

header('Content-Type: application/json');

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['updates']) || !is_array($input['updates'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input data']);
    exit;
}

$updates = $input['updates'];

try {
    $conn->begin_transaction();
    
    $success_count = 0;
    $total_count = count($updates);
    
    foreach ($updates as $update) {
        $product_id = intval($update['product_id']);
        $branch_id = intval($update['branch_id']);
        $stock_quantity = intval($update['stock_quantity']);
        
        // Check if record exists
        $check_query = $conn->prepare("
            SELECT id FROM product_stock 
            WHERE product_id = ? AND branches_id = ?
        ");
        $check_query->bind_param("ii", $product_id, $branch_id);
        $check_query->execute();
        $exists = $check_query->get_result()->num_rows > 0;
        
        if ($exists) {
            // Update existing record
            $update_query = $conn->prepare("
                UPDATE product_stock 
                SET stock_quantity = ?, updated_at = NOW() 
                WHERE product_id = ? AND branches_id = ?
            ");
            $update_query->bind_param("iii", $stock_quantity, $product_id, $branch_id);
            
            if ($update_query->execute()) {
                $success_count++;
            }
        } else {
            // Insert new record
            $insert_query = $conn->prepare("
                INSERT INTO product_stock (product_id, branches_id, stock_quantity, created_at, updated_at) 
                VALUES (?, ?, ?, NOW(), NOW())
            ");
            $insert_query->bind_param("iii", $product_id, $branch_id, $stock_quantity);
            
            if ($insert_query->execute()) {
                $success_count++;
            }
        }
    }
    
    if ($success_count == $total_count) {
        $conn->commit();
        echo json_encode([
            'success' => true,
            'message' => "Successfully updated $success_count stock entries"
        ]);
    } else {
        $conn->rollback();
        echo json_encode([
            'success' => false,
            'message' => "Only $success_count of $total_count updates succeeded"
        ]);
    }
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>