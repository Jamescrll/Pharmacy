<?php
// Auto-cancel expired pickup orders
// This script can be run via cron job or accessed periodically
include('../config/database.php');

// Auto-cancel orders that exceeded 1-hour pickup deadline
$auto_cancel_sql = "UPDATE orders 
                    SET order_status = 'cancelled', 
                        updated_at = NOW() 
                    WHERE order_status = 'ready_for_pickup' 
                    AND pickup_deadline IS NOT NULL 
                    AND pickup_deadline < NOW()";

$result = $conn->query($auto_cancel_sql);

if ($result) {
    $affected_rows = $conn->affected_rows;
    echo json_encode([
        'success' => true,
        'message' => "Auto-cancelled $affected_rows expired order(s)",
        'cancelled_count' => $affected_rows,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $conn->error
    ]);
}

$conn->close();
?>
