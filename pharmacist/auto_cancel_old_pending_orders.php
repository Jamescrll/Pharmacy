<?php
// Auto-cancel pending orders that reach next day
// This script automatically cancels orders that remain "pending" for more than 24 hours

include('../config/database.php');

echo "🕐 AUTOMATIC PENDING ORDER CANCELLATION\n";
echo "======================================\n\n";

// Get current date and time
$current_datetime = date('Y-m-d H:i:s');
$yesterday = date('Y-m-d H:i:s', strtotime('-24 hours'));

echo "Current time: $current_datetime\n";
echo "Checking for pending orders older than: $yesterday\n\n";

// First, let's see how many pending orders will be affected
$check_sql = "SELECT 
                COUNT(*) as total_count,
                GROUP_CONCAT(order_number SEPARATOR ', ') as order_numbers
              FROM orders 
              WHERE order_status = 'pending' 
              AND created_at < ?";

$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $yesterday);
$check_stmt->execute();
$check_result = $check_stmt->get_result()->fetch_assoc();

$orders_to_cancel = $check_result['total_count'];
$order_list = $check_result['order_numbers'];

echo "📊 ANALYSIS:\n";
echo "Orders to be cancelled: $orders_to_cancel\n";
if ($orders_to_cancel > 0) {
    echo "Order numbers: $order_list\n";
}
echo "\n";

if ($orders_to_cancel == 0) {
    echo "✅ No pending orders older than 24 hours found.\n";
    echo "No action needed.\n";
} else {
    // Auto-cancel pending orders that are older than 24 hours
    $cancel_sql = "UPDATE orders 
                   SET order_status = 'cancelled', 
                       updated_at = NOW() 
                   WHERE order_status = 'pending' 
                   AND created_at < ?";

    $cancel_stmt = $conn->prepare($cancel_sql);
    $cancel_stmt->bind_param("s", $yesterday);
    
    if ($cancel_stmt->execute()) {
        $cancelled_count = $cancel_stmt->affected_rows;
        
        echo "✅ SUCCESS:\n";
        echo "Successfully cancelled $cancelled_count pending order(s)\n";
        echo "Reason: Orders were pending for more than 24 hours\n";
        echo "Timestamp: $current_datetime\n\n";
        
        // Log the cancellation for reference
        $log_message = "AUTO-CANCELLED: $cancelled_count pending orders older than 24 hours at $current_datetime";
        error_log($log_message);
        
        // Show cancelled orders
        if ($cancelled_count > 0) {
            echo "📋 CANCELLED ORDERS:\n";
            $cancelled_orders_sql = "SELECT order_number, user_id, total_amount, created_at 
                                    FROM orders 
                                    WHERE order_status = 'cancelled' 
                                    AND updated_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
                                    ORDER BY updated_at DESC";
            
            $result = $conn->query($cancelled_orders_sql);
            while ($row = $result->fetch_assoc()) {
                echo "- Order #{$row['order_number']} (₱{$row['total_amount']}) - Created: {$row['created_at']}\n";
            }
        }
        
    } else {
        echo "❌ ERROR: Failed to cancel orders\n";
        echo "MySQL Error: " . $conn->error . "\n";
    }
}

echo "\n🔄 NEXT STEPS:\n";
echo "This script should be run regularly (e.g., every hour or daily)\n";
echo "You can set up a cron job or run it manually as needed\n";

$conn->close();
?>