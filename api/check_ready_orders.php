<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Check for orders that became ready for pickup recently (for notifications)
    $sql_recent = "SELECT id, order_number, order_status, updated_at 
                   FROM orders 
                   WHERE user_id = ? 
                   AND order_status = 'ready_for_pickup' 
                   AND updated_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                   ORDER BY updated_at DESC";
            
    $stmt_recent = $conn->prepare($sql_recent);
    $stmt_recent->bind_param("i", $user_id);
    $stmt_recent->execute();
    $result_recent = $stmt_recent->get_result();
    
    $recent_ready_orders = [];
    while ($order = $result_recent->fetch_assoc()) {
        $recent_ready_orders[] = $order;
    }
    
    // Get total count of all ready for pickup orders (for badge count)
    $sql_total = "SELECT COUNT(*) as total_count 
                  FROM orders 
                  WHERE user_id = ? 
                  AND order_status = 'ready_for_pickup'";
                  
    $stmt_total = $conn->prepare($sql_total);
    $stmt_total->bind_param("i", $user_id);
    $stmt_total->execute();
    $result_total = $stmt_total->get_result();
    $total_data = $result_total->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'ready_orders' => $recent_ready_orders,
        'recent_count' => count($recent_ready_orders),
        'total_ready_count' => (int)$total_data['total_count'],
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>