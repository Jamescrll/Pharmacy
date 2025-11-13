<?php
session_start();

// Set timezone for consistency
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'pharmacist') {
    http_response_code(403);
    exit();
}

// Include database connection
require_once '../config/database.php';

// Get pharmacist's assigned branch using existing pharmacist_branches table
$pharmacist_id = $_SESSION['user_id'];
$branch_sql = "SELECT pb.branch_id, b.name as branch_name 
               FROM pharmacist_branches pb 
               LEFT JOIN branches b ON pb.branch_id = b.id 
               WHERE pb.pharmacist_id = ?";
$branch_stmt = $conn->prepare($branch_sql);
$branch_stmt->bind_param("i", $pharmacist_id);
$branch_stmt->execute();
$branch_result = $branch_stmt->get_result();
$pharmacist_branch = $branch_result->fetch_assoc();

// If pharmacist is not assigned to a branch, return error
if (!$pharmacist_branch || !$pharmacist_branch['branch_id']) {
    http_response_code(403);
    echo json_encode(['error' => 'Pharmacist not assigned to any branch']);
    exit();
}

$assigned_branch_id = $pharmacist_branch['branch_id'];
$today = date('Y-m-d'); // Get today's date for accuracy

// Get dashboard statistics - FILTERED BY BRANCH AND TODAY ONLY (matching main dashboard)
// Pending orders count (only for this branch and today)
$pending_sql = "SELECT COUNT(*) as count FROM orders WHERE order_status = 'pending' AND branch_id = ? AND DATE(created_at) = ?";
$pending_stmt = $conn->prepare($pending_sql);
$pending_stmt->bind_param("is", $assigned_branch_id, $today);
$pending_stmt->execute();
$pending_count = $pending_stmt->get_result()->fetch_assoc()['count'];

// Ready for pickup orders count (only for this branch and today)
$ready_sql = "SELECT COUNT(*) as count FROM orders WHERE order_status = 'ready_for_pickup' AND branch_id = ? AND DATE(created_at) = ?";
$ready_stmt = $conn->prepare($ready_sql);
$ready_stmt->bind_param("is", $assigned_branch_id, $today);
$ready_stmt->execute();
$ready_count = $ready_stmt->get_result()->fetch_assoc()['count'];

// Processing orders count (only for this branch and today)
$processing_sql = "SELECT COUNT(*) as count FROM orders WHERE order_status = 'processing' AND branch_id = ? AND DATE(created_at) = ?";
$processing_stmt = $conn->prepare($processing_sql);
$processing_stmt->bind_param("is", $assigned_branch_id, $today);
$processing_stmt->execute();
$processing_count = $processing_stmt->get_result()->fetch_assoc()['count'];

// Today's sales statistics - only for this branch and today
$today_sales_sql = "SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total_amount 
                    FROM sales 
                    WHERE DATE(sale_date) = ? 
                    AND branch_id = ?";
$today_sales_stmt = $conn->prepare($today_sales_sql);
$today_sales_stmt->bind_param("si", $today, $assigned_branch_id);
$today_sales_stmt->execute();
$today_sales_result = $today_sales_stmt->get_result()->fetch_assoc();
$today_sales_count = $today_sales_result['count'];

// Inventory alerts - only for this branch
$low_stock_sql = "SELECT COUNT(*) as count FROM product_stock WHERE stock_quantity < 10 AND stock_quantity > 0 AND branches_id = ?";
$low_stock_stmt = $conn->prepare($low_stock_sql);
$low_stock_stmt->bind_param("i", $assigned_branch_id);
$low_stock_stmt->execute();
$low_stock_count = $low_stock_stmt->get_result()->fetch_assoc()['count'];

$out_stock_sql = "SELECT COUNT(*) as count FROM product_stock WHERE stock_quantity = 0 AND branches_id = ?";
$out_stock_stmt = $conn->prepare($out_stock_sql);
$out_stock_stmt->bind_param("i", $assigned_branch_id);
$out_stock_stmt->execute();
$out_stock_count = $out_stock_stmt->get_result()->fetch_assoc()['count'];

// Get recent orders for ongoing transactions - ONLY FOR THIS BRANCH AND TODAY
$recent_orders_sql = "SELECT o.order_number, u.name as customer_name, o.order_status, o.total_amount, o.created_at
                      FROM orders o 
                      LEFT JOIN users u ON o.user_id = u.id 
                      WHERE o.order_status IN ('pending', 'processing', 'ready_for_pickup') 
                      AND o.branch_id = ? AND DATE(o.created_at) = ?
                      ORDER BY o.created_at DESC 
                      LIMIT 5";
$recent_orders_stmt = $conn->prepare($recent_orders_sql);
$recent_orders_stmt->bind_param("is", $assigned_branch_id, $today);
$recent_orders_stmt->execute();
$recent_orders_result = $recent_orders_stmt->get_result();

$recent_orders = [];
while ($order = $recent_orders_result->fetch_assoc()) {
    $recent_orders[] = $order;
}

// Get the latest order for notification details
$latest_order = null;
if (!empty($recent_orders)) {
    $latest_order = $recent_orders[0]; // Most recent order
}

// Prepare response data
$data = [
    'stats' => [
        'pending_count' => $pending_count,
        'ready_count' => $ready_count,
        'processing_count' => $processing_count,
        'today_sales_count' => $today_sales_count,
        'low_stock_count' => $low_stock_count,
        'out_stock_count' => $out_stock_count
    ],
    'recent_orders' => $recent_orders,
    'latest_order' => $latest_order,
    'timestamp' => date('Y-m-d H:i:s')
];

header('Content-Type: application/json');
echo json_encode($data);
?>