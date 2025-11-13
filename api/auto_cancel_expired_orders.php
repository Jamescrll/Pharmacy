<?php
// Auto-cancel orders that have passed their pickup deadline
require_once '../config/database.php';

// Set timezone for consistent time calculations
date_default_timezone_set('Asia/Manila');
$conn->query("SET time_zone = '+08:00'");

// Set content type for JSON response
header('Content-Type: application/json');

try {
    // Find orders that are ready_for_pickup and have passed their pickup_deadline
    $sql = "SELECT id, order_number, user_id, pickup_deadline 
            FROM orders 
            WHERE order_status = 'ready_for_pickup' 
            AND pickup_deadline IS NOT NULL 
            AND pickup_deadline != '0000-00-00 00:00:00'
            AND NOW() > pickup_deadline";
    
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $cancelled_orders = [];
        
        while ($order = $result->fetch_assoc()) {
            // Auto-cancel the order
            $update_sql = "UPDATE orders 
                          SET order_status = 'cancelled', 
                              cancellation_reason = 'Auto-cancelled: Pickup deadline expired',
                              updated_at = NOW() 
                          WHERE id = ?";
            
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("i", $order['id']);
            
            if ($stmt->execute()) {
                $cancelled_orders[] = $order;
                
                // Create notification for the user
                $notification_sql = "INSERT INTO notifications (user_id, order_id, type, title, message, status, created_at) 
                                   VALUES (?, ?, 'order_status', 'Order Auto-Cancelled', 
                                          CONCAT('Order #', ?, ' was automatically cancelled because the pickup time expired.'), 
                                          'unread', NOW())";
                
                $notif_stmt = $conn->prepare($notification_sql);
                $notif_stmt->bind_param("iis", $order['user_id'], $order['id'], $order['order_number']);
                $notif_stmt->execute();
            }
        }
        
        if (count($cancelled_orders) > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Orders auto-cancelled successfully',
                'cancelled_count' => count($cancelled_orders),
                'cancelled_orders' => $cancelled_orders,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'message' => 'No orders to cancel',
                'cancelled_count' => 0,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        }
    } else {
        echo json_encode([
            'success' => true,
            'message' => 'No orders found that need auto-cancellation',
            'cancelled_count' => 0,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error in auto-cancellation process: ' . $e->getMessage(),
        'cancelled_count' => 0,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

$conn->close();
?>