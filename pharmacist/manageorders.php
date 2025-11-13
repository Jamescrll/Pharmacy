<?php
session_start();
include('../config/database.php');

// Set timezone for consistent time calculations throughout the page
date_default_timezone_set('Asia/Manila');
$conn->query("SET time_zone = '+08:00'");

// Check if logged in as pharmacist
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'pharmacist') {
    header("Location: ../authentication/login.php");
    exit();
}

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

// If pharmacist is not assigned to a branch, show error
if (!$pharmacist_branch || !$pharmacist_branch['branch_id']) {
    die("Error: Pharmacist is not assigned to any branch. Please contact the administrator.");
}

$assigned_branch_id = $pharmacist_branch['branch_id'];
$assigned_branch_name = $pharmacist_branch['branch_name'];

// Fetch pharmacist's profile picture
$pharmacist_profile_picture = null;
$profile_stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
if ($profile_stmt) {
    $profile_stmt->bind_param("i", $pharmacist_id);
    $profile_stmt->execute();
    $profile_result = $profile_stmt->get_result()->fetch_assoc();
    if ($profile_result && !empty($profile_result['profile_picture']) && file_exists("../uploads/profiles/" . $profile_result['profile_picture'])) {
        $pharmacist_profile_picture = $profile_result['profile_picture'];
    }
}

// Handle order status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $order_id = intval($_POST['order_id']);
    $action = $_POST['action'];
    
    $new_status = '';
    switch ($action) {
        case 'approve':
            $new_status = 'processing';
            break;
        case 'ready':
            $new_status = 'ready_for_pickup';
            // Set ready time and 1-hour pickup deadline using timezone-aware PHP time
            date_default_timezone_set('Asia/Manila'); // Ensure Philippines timezone
            $approved_at = date('Y-m-d H:i:s');
            $pickup_deadline = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $updated_at = date('Y-m-d H:i:s');
            
            // Debug: Check if columns exist before updating
            $check_columns = $conn->query("SHOW COLUMNS FROM orders LIKE 'pickup_deadline'");
            if ($check_columns->num_rows == 0) {
                die("ERROR: pickup_deadline column does not exist! Please run add_pickup_timer_columns.php first.");
            }
            
            $update_sql = "UPDATE orders SET order_status = ?, approved_at = ?, pickup_deadline = ?, updated_at = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            
            if (!$update_stmt) {
                die("ERROR preparing statement: " . $conn->error);
            }
            
            $update_stmt->bind_param("ssssi", $new_status, $approved_at, $pickup_deadline, $updated_at, $order_id);
            
            if (!$update_stmt->execute()) {
                die("ERROR executing update: " . $update_stmt->error);
            }
            
            // Debug: Verify the update worked
            $verify = $conn->query("SELECT order_status, pickup_deadline FROM orders WHERE id = $order_id");
            $verify_data = $verify->fetch_assoc();
            error_log("Order $order_id updated: status={$verify_data['order_status']}, deadline={$verify_data['pickup_deadline']}");
            
            header("Location: manageorders.php");
            exit();
            break;
        case 'complete':
            $new_status = 'completed';
            break;
        case 'cancel':
            $new_status = 'cancelled';
            break;
    }
    
    if ($new_status) {
        $update_sql = "UPDATE orders SET order_status = ?, updated_at = NOW() WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $new_status, $order_id);
        $update_stmt->execute();
        
        // Redirect to prevent form resubmission
        header("Location: manageorders.php");
        exit();
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';

// Build WHERE clause for filtering - ALWAYS filter by pharmacist's branch
$where_conditions = [];
$params = [];
$types = '';

// Always filter by pharmacist's assigned branch
$where_conditions[] = "o.branch_id = ?";
$params[] = $assigned_branch_id;
$types .= 'i';

// Daily reset: Show only today's orders by default
date_default_timezone_set('Asia/Manila');
$today = date('Y-m-d');
$where_conditions[] = "DATE(o.created_at) = ?";
$params[] = $today;
$types .= 's';

if ($status_filter !== 'all') {
    $where_conditions[] = "o.order_status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Get orders with customer and branch information and prescriptions
$orders_sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.profile_picture as customer_profile_picture, b.name as branch_name,
               GROUP_CONCAT(DISTINCT CONCAT(op.file_name, '|', op.file_path) SEPARATOR ',') as prescription_files,
               COUNT(DISTINCT op.id) as prescription_count
               FROM orders o 
               LEFT JOIN users u ON o.user_id = u.id 
               LEFT JOIN branches b ON o.branch_id = b.id
               LEFT JOIN order_prescriptions op ON o.id = op.order_id
               $where_clause 
               GROUP BY o.id
               ORDER BY o.created_at DESC";

$orders_stmt = $conn->prepare($orders_sql);
if (!empty($params)) {
    $orders_stmt->bind_param($types, ...$params);
}
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();

// Set timezone for consistent time calculations
date_default_timezone_set('Asia/Manila');
$conn->query("SET time_zone = '+08:00'");

// Auto-cancel only orders that are truly expired (using synchronized timezone)
$current_time = date('Y-m-d H:i:s'); // PHP time in Asia/Manila

// 1. Auto-cancel expired pickup orders (ready_for_pickup > 1 hour)
$auto_cancel_pickup_sql = "UPDATE orders 
                    SET order_status = 'cancelled', updated_at = '$current_time' 
                    WHERE order_status = 'ready_for_pickup' 
                    AND pickup_deadline IS NOT NULL 
                    AND pickup_deadline != '0000-00-00 00:00:00'
                    AND pickup_deadline < '$current_time'";

// 2. Auto-cancel old pending orders (pending > 24 hours / next day)
$yesterday = date('Y-m-d H:i:s', strtotime('-24 hours'));
$auto_cancel_pending_sql = "UPDATE orders 
                           SET order_status = 'cancelled', updated_at = '$current_time'
                           WHERE order_status = 'pending' 
                           AND created_at < '$yesterday'";

$cancelled_count = 0;
$cancelled_pickup_count = 0;
$cancelled_pending_count = 0;

// Execute pickup order cancellations
if ($conn->query($auto_cancel_pickup_sql)) {
    $cancelled_pickup_count = $conn->affected_rows;
    $cancelled_count += $cancelled_pickup_count;
}

// Execute pending order cancellations
if ($conn->query($auto_cancel_pending_sql)) {
    $cancelled_pending_count = $conn->affected_rows;
    $cancelled_count += $cancelled_pending_count;
}

// Refresh if any orders were cancelled
if ($cancelled_count > 0) {
    // Log the auto-cancellations
    if ($cancelled_pickup_count > 0) {
        error_log("AUTO-CANCEL: $cancelled_pickup_count expired pickup orders at $current_time");
    }
    if ($cancelled_pending_count > 0) {
        error_log("AUTO-CANCEL: $cancelled_pending_count old pending orders (>24h) at $current_time");
    }
    
    // Re-fetch orders after auto-cancel
    $orders_stmt = $conn->prepare($orders_sql);
    if (!empty($params)) {
        $orders_stmt->bind_param($types, ...$params);
    }
    $orders_stmt->execute();
    $orders_result = $orders_stmt->get_result();
}

// Get order statistics - FILTERED BY BRANCH AND TODAY ONLY
$stats_sql = "SELECT 
    COUNT(CASE WHEN order_status = 'pending' THEN 1 END) as pending_count,
    COUNT(CASE WHEN order_status = 'processing' THEN 1 END) as processing_count,
    COUNT(CASE WHEN order_status = 'ready_for_pickup' THEN 1 END) as ready_count,
    COUNT(CASE WHEN order_status = 'completed' THEN 1 END) as completed_count,
    COUNT(CASE WHEN order_status = 'cancelled' THEN 1 END) as cancelled_count
    FROM orders WHERE branch_id = ? AND DATE(created_at) = ?";
$stats_stmt = $conn->prepare($stats_sql);
$stats_stmt->bind_param("is", $assigned_branch_id, $today);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Pharmacy Management</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../assets/favicon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon-16x16.png">
    <link rel="shortcut icon" href="../assets/favicon.ico">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/manage-orders-style.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="header-content" style="display: flex; justify-content: space-between; align-items: center; padding: 0 20px;">
            <a href="pharmacist.php" class="back-btn" style="display: flex; align-items: center; gap: 8px; padding: 10px 20px; background: #20b2aa; color: white; text-decoration: none; border-radius: 8px; font-weight: 500; transition: all 0.3s ease; margin-left: 10px;">
                <i class="fas fa-arrow-left"></i>
                <span>Back to Dashboard</span>
            </a>
            <div class="pharmacist-info" style="display: flex; align-items: center; gap: 12px; background: rgba(32, 178, 170, 0.1); padding: 12px 20px; border-radius: 12px; border: 1px solid rgba(32, 178, 170, 0.2);">
                <?php if ($pharmacist_profile_picture): ?>
                    <img src="../uploads/profiles/<?php echo htmlspecialchars($pharmacist_profile_picture); ?>" alt="Pharmacist Profile" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #20b2aa;">
                <?php else: ?>
                    <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #20b2aa, #0d9488); display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-user-md" style="color: white; font-size: 18px;"></i>
                    </div>
                <?php endif; ?>
                <div style="text-align: right;">
                    <div style="font-weight: 600; color: #1e293b; font-size: 14px;"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
                    <div style="font-size: 12px; color: #64748b;">Pharmacist • <?php echo htmlspecialchars($assigned_branch_name); ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Summary -->
    <div class="stats-summary" style="padding: 30px 0; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);">
        <div class="stats-content" style="display: flex; justify-content: center; gap: 25px; max-width: 1200px; margin: 0 auto; padding: 0 40px; flex-wrap: wrap;">
            <div class="stat-item pending" style="background: linear-gradient(145deg, #ffffff, #f1f5f9); border-radius: 16px; padding: 24px 20px; min-width: 180px; text-align: center; box-shadow: 0 8px 25px rgba(0,0,0,0.08), 0 2px 6px rgba(0,0,0,0.04); border: 1px solid rgba(248, 113, 113, 0.2); transition: all 0.3s ease; position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 100%; height: 4px; background: linear-gradient(90deg, #f87171, #ef4444);"></div>
                <div style="display: flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                    <div style="background: linear-gradient(135deg, #fef2f2, #fee2e2); padding: 12px; border-radius: 12px; margin-right: 12px;">
                        <i class="fas fa-clock" style="color: #ef4444; font-size: 1.4rem;"></i>
                    </div>
                    <div class="stat-number" style="font-size: 2.2rem; font-weight: 800; color: #ef4444; line-height: 1;"><?php echo $stats['pending_count']; ?></div>
                </div>
                <div class="stat-label" style="color: #64748b; font-size: 0.9rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Pending Orders</div>
            </div>
            
            <div class="stat-item progress" style="background: linear-gradient(145deg, #ffffff, #f1f5f9); border-radius: 16px; padding: 24px 20px; min-width: 180px; text-align: center; box-shadow: 0 8px 25px rgba(0,0,0,0.08), 0 2px 6px rgba(0,0,0,0.04); border: 1px solid rgba(59, 130, 246, 0.2); transition: all 0.3s ease; position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 100%; height: 4px; background: linear-gradient(90deg, #3b82f6, #2563eb);"></div>
                <div style="display: flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                    <div style="background: linear-gradient(135deg, #eff6ff, #dbeafe); padding: 12px; border-radius: 12px; margin-right: 12px;">
                        <i class="fas fa-cog" style="color: #2563eb; font-size: 1.4rem;"></i>
                    </div>
                    <div class="stat-number" style="font-size: 2.2rem; font-weight: 800; color: #2563eb; line-height: 1;"><?php echo $stats['processing_count']; ?></div>
                </div>
                <div class="stat-label" style="color: #64748b; font-size: 0.9rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Processing</div>
            </div>
            
            <div class="stat-item completed" style="background: linear-gradient(145deg, #ffffff, #f1f5f9); border-radius: 16px; padding: 24px 20px; min-width: 180px; text-align: center; box-shadow: 0 8px 25px rgba(0,0,0,0.08), 0 2px 6px rgba(0,0,0,0.04); border: 1px solid rgba(245, 158, 11, 0.2); transition: all 0.3s ease; position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 100%; height: 4px; background: linear-gradient(90deg, #f59e0b, #d97706);"></div>
                <div style="display: flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                    <div style="background: linear-gradient(135deg, #fffbeb, #fef3c7); padding: 12px; border-radius: 12px; margin-right: 12px;">
                        <i class="fas fa-box-open" style="color: #d97706; font-size: 1.4rem;"></i>
                    </div>
                    <div class="stat-number" style="font-size: 2.2rem; font-weight: 800; color: #d97706; line-height: 1;"><?php echo $stats['ready_count']; ?></div>
                </div>
                <div class="stat-label" style="color: #64748b; font-size: 0.9rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Ready for Pickup</div>
            </div>
            
            <div class="stat-item rejected" style="background: linear-gradient(145deg, #ffffff, #f1f5f9); border-radius: 16px; padding: 24px 20px; min-width: 180px; text-align: center; box-shadow: 0 8px 25px rgba(0,0,0,0.08), 0 2px 6px rgba(0,0,0,0.04); border: 1px solid rgba(34, 197, 94, 0.2); transition: all 0.3s ease; position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 100%; height: 4px; background: linear-gradient(90deg, #22c55e, #16a34a);"></div>
                <div style="display: flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                    <div style="background: linear-gradient(135deg, #f0fdf4, #dcfce7); padding: 12px; border-radius: 12px; margin-right: 12px;">
                        <i class="fas fa-check-circle" style="color: #16a34a; font-size: 1.4rem;"></i>
                    </div>
                    <div class="stat-number" style="font-size: 2.2rem; font-weight: 800; color: #16a34a; line-height: 1;"><?php echo $stats['completed_count']; ?></div>
                </div>
                <div class="stat-label" style="color: #64748b; font-size: 0.9rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Completed</div>
            </div>
            
            <div class="stat-item cancelled" style="background: linear-gradient(145deg, #ffffff, #f1f5f9); border-radius: 16px; padding: 24px 20px; min-width: 180px; text-align: center; box-shadow: 0 8px 25px rgba(0,0,0,0.08), 0 2px 6px rgba(0,0,0,0.04); border: 1px solid rgba(107, 114, 128, 0.2); transition: all 0.3s ease; position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 100%; height: 4px; background: linear-gradient(90deg, #6b7280, #4b5563);"></div>
                <div style="display: flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                    <div style="background: linear-gradient(135deg, #f9fafb, #f3f4f6); padding: 12px; border-radius: 12px; margin-right: 12px;">
                        <i class="fas fa-times-circle" style="color: #4b5563; font-size: 1.4rem;"></i>
                    </div>
                    <div class="stat-number" style="font-size: 2.2rem; font-weight: 800; color: #4b5563; line-height: 1;"><?php echo $stats['cancelled_count']; ?></div>
                </div>
                <div class="stat-label" style="color: #64748b; font-size: 0.9rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Cancelled</div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section" style="padding: 25px 0; background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%); border-bottom: 1px solid #e2e8f0;">
        <div class="filter-content" style="max-width: 1200px; margin: 0 auto; padding: 0 40px;">
            <div class="filter-tabs" style="display: flex; justify-content: center; gap: 8px; flex-wrap: wrap;">
                <a href="?status=all" class="filter-tab <?php echo $status_filter === 'all' ? 'active' : ''; ?>" style="padding: 10px 20px; border-radius: 25px; text-decoration: none; font-weight: 600; font-size: 0.9rem; transition: all 0.3s ease; border: 2px solid transparent; <?php echo $status_filter === 'all' ? 'background: linear-gradient(135deg, #20b2aa, #17a2b8); color: white; box-shadow: 0 4px 12px rgba(32, 178, 170, 0.4);' : 'background: white; color: #64748b; border-color: #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.05);'; ?>">
                    <i class="fas fa-list"></i> All
                </a>
                <a href="?status=pending" class="filter-tab <?php echo $status_filter === 'pending' ? 'active' : ''; ?>" style="padding: 10px 20px; border-radius: 25px; text-decoration: none; font-weight: 600; font-size: 0.9rem; transition: all 0.3s ease; border: 2px solid transparent; <?php echo $status_filter === 'pending' ? 'background: linear-gradient(135deg, #ef4444, #dc2626); color: white; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);' : 'background: white; color: #64748b; border-color: #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.05);'; ?>">
                    <i class="fas fa-clock"></i> Pending
                </a>
                <a href="?status=processing" class="filter-tab <?php echo $status_filter === 'processing' ? 'active' : ''; ?>" style="padding: 10px 20px; border-radius: 25px; text-decoration: none; font-weight: 600; font-size: 0.9rem; transition: all 0.3s ease; border: 2px solid transparent; <?php echo $status_filter === 'processing' ? 'background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);' : 'background: white; color: #64748b; border-color: #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.05);'; ?>">
                    <i class="fas fa-cog"></i> Processing
                </a>
                <a href="?status=ready_for_pickup" class="filter-tab <?php echo $status_filter === 'ready_for_pickup' ? 'active' : ''; ?>" style="padding: 10px 20px; border-radius: 25px; text-decoration: none; font-weight: 600; font-size: 0.9rem; transition: all 0.3s ease; border: 2px solid transparent; <?php echo $status_filter === 'ready_for_pickup' ? 'background: linear-gradient(135deg, #f59e0b, #d97706); color: white; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.4);' : 'background: white; color: #64748b; border-color: #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.05);'; ?>">
                    <i class="fas fa-box-open"></i> Ready
                </a>
                <a href="?status=completed" class="filter-tab <?php echo $status_filter === 'completed' ? 'active' : ''; ?>" style="padding: 10px 20px; border-radius: 25px; text-decoration: none; font-weight: 600; font-size: 0.9rem; transition: all 0.3s ease; border: 2px solid transparent; <?php echo $status_filter === 'completed' ? 'background: linear-gradient(135deg, #22c55e, #16a34a); color: white; box-shadow: 0 4px 12px rgba(34, 197, 94, 0.4);' : 'background: white; color: #64748b; border-color: #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.05);'; ?>">
                    <i class="fas fa-check-circle"></i> Completed
                </a>
                <a href="?status=cancelled" class="filter-tab <?php echo $status_filter === 'cancelled' ? 'active' : ''; ?>" style="padding: 10px 20px; border-radius: 25px; text-decoration: none; font-weight: 600; font-size: 0.9rem; transition: all 0.3s ease; border: 2px solid transparent; <?php echo $status_filter === 'cancelled' ? 'background: linear-gradient(135deg, #6b7280, #4b5563); color: white; box-shadow: 0 4px 12px rgba(107, 114, 128, 0.4);' : 'background: white; color: #64748b; border-color: #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.05);'; ?>">
                    <i class="fas fa-times-circle"></i> Cancelled
                </a>
            </div>
        </div>
    </div>

    <!-- Orders List -->
    <div class="orders-container" style="max-width: 1200px; margin: 30px auto; padding: 0 40px;">
        <?php if ($orders_result->num_rows > 0): ?>
            <?php while ($order = $orders_result->fetch_assoc()): ?>
                <?php
                // Get order items
                $items_sql = "SELECT oi.*, p.product_name FROM order_items oi 
                             LEFT JOIN products p ON oi.product_id = p.id 
                             WHERE oi.order_id = ?";
                $items_stmt = $conn->prepare($items_sql);
                $items_stmt->bind_param("i", $order['id']);
                $items_stmt->execute();
                $items_result = $items_stmt->get_result();
                ?>
                
                <div class="order-card" style="background: linear-gradient(145deg, #ffffff, #f8fafc); border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.08), 0 4px 8px rgba(0,0,0,0.04); margin-bottom: 25px; overflow: hidden; border: 1px solid rgba(226, 232, 240, 0.8); transition: all 0.3s ease; position: relative;">
                    <div class="order-header" style="display: flex; justify-content: space-between; align-items: flex-start; padding: 25px 30px; border-bottom: 1px solid #e2e8f0; background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%);">
                        <div class="order-info" style="flex: 1;">
                            <h3 style="margin: 0 0 12px 0; color: #1e293b; font-size: 1.4rem; font-weight: 700; display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-receipt" style="color: #20b2aa; font-size: 1.2rem;"></i>
                                Order #<?php echo htmlspecialchars($order['order_number']); ?>
                            </h3>
                            <div class="order-meta" style="display: flex; flex-wrap: wrap; gap: 20px; font-size: 0.9rem; color: #64748b;">
                                <span style="display: flex; align-items: center; gap: 6px; background: #f1f5f9; padding: 6px 12px; border-radius: 20px;">
                                    <i class="fas fa-user" style="color: #3b82f6;"></i> 
                                    <?php echo htmlspecialchars($order['customer_name']); ?>
                                </span>
                                <span style="display: flex; align-items: center; gap: 6px; background: #f1f5f9; padding: 6px 12px; border-radius: 20px;">
                                    <i class="fas fa-map-marker-alt" style="color: #ef4444;"></i> 
                                    <?php echo htmlspecialchars($order['branch_name']); ?>
                                </span>
                                <span style="display: flex; align-items: center; gap: 6px; background: #f1f5f9; padding: 6px 12px; border-radius: 20px;">
                                    <i class="fas fa-clock" style="color: #f59e0b;"></i> 
                                    <?php echo date('M d, Y g:i A', strtotime($order['created_at'])); ?>
                                </span>
                            </div>
                            
                            <?php if ($order['order_status'] === 'ready_for_pickup' && $order['pickup_deadline']): ?>
                                <?php
                                $deadline = strtotime($order['pickup_deadline']);
                                $now = time();
                                $time_left = $deadline - $now;
                                ?>
                                <div class="pickup-timer <?php echo $time_left < 600 ? 'timer-warning' : ''; ?>" data-deadline="<?php echo $deadline; ?>" style="margin-top: 12px; padding: 12px 16px; background: <?php echo $time_left < 600 ? 'linear-gradient(135deg, #fef2f2, #fee2e2)' : 'linear-gradient(135deg, #fffbeb, #fef3c7)'; ?>; border-radius: 12px; border-left: 4px solid <?php echo $time_left < 600 ? '#ef4444' : '#f59e0b'; ?>;">
                                    <i class="fas fa-hourglass-half" style="color: <?php echo $time_left < 600 ? '#ef4444' : '#f59e0b'; ?>; margin-right: 8px;"></i>
                                    <strong style="color: <?php echo $time_left < 600 ? '#dc2626' : '#d97706'; ?>;">Pickup Deadline:</strong>
                                    <span class="timer-countdown" data-deadline="<?php echo $deadline; ?>" style="margin-left: 8px; font-weight: 600; color: <?php echo $time_left < 600 ? '#dc2626' : '#d97706'; ?>;">
                                        <?php
                                        if ($time_left > 0) {
                                            $minutes = floor($time_left / 60);
                                            $seconds = $time_left % 60;
                                            echo sprintf("%d min %d sec remaining", $minutes, $seconds);
                                        } else {
                                            echo "EXPIRED";
                                        }
                                        ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="order-status-badge status-<?php echo $order['order_status']; ?>" style="padding: 12px 20px; border-radius: 25px; font-size: 0.85rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); border: 2px solid; 
                            <?php 
                            switch($order['order_status']) {
                                case 'pending': echo 'background: linear-gradient(135deg, #ef4444, #dc2626); color: white; border-color: #ef4444;'; break;
                                case 'processing': echo 'background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; border-color: #3b82f6;'; break;
                                case 'ready_for_pickup': echo 'background: linear-gradient(135deg, #f59e0b, #d97706); color: white; border-color: #f59e0b;'; break;
                                case 'completed': echo 'background: linear-gradient(135deg, #22c55e, #16a34a); color: white; border-color: #22c55e;'; break;
                                case 'cancelled': echo 'background: linear-gradient(135deg, #6b7280, #4b5563); color: white; border-color: #6b7280;'; break;
                                default: echo 'background: #f3f4f6; color: #374151; border-color: #d1d5db;'; break;
                            }
                            ?>">
                            <?php echo ucwords(str_replace('_', ' ', $order['order_status'])); ?>
                        </div>
                    </div>
                    
                    <div class="order-details" style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px; padding: 25px 30px; background: linear-gradient(135deg, #fafbfc 0%, #ffffff 100%);">
                        <div class="customer-details" style="background: linear-gradient(145deg, #ffffff, #f8fafc); padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                            <h4 style="margin: 0 0 16px 0; color: #1e293b; font-size: 1.1rem; font-weight: 700; display: flex; align-items: center; gap: 12px; padding-bottom: 8px; border-bottom: 2px solid #20b2aa;">
                                <?php if (!empty($order['customer_profile_picture']) && file_exists("../uploads/profiles/" . $order['customer_profile_picture'])): ?>
                                    <img src="../uploads/profiles/<?php echo htmlspecialchars($order['customer_profile_picture']); ?>" alt="Customer Profile" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 2px solid #20b2aa;">
                                <?php else: ?>
                                    <div style="width: 32px; height: 32px; border-radius: 50%; background: linear-gradient(135deg, #20b2aa, #0d9488); display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-user" style="color: white; font-size: 14px;"></i>
                                    </div>
                                <?php endif; ?>
                                Customer Information
                            </h4>
                            <div style="display: flex; flex-direction: column; gap: 12px;">
                                <p style="margin: 8px 0; display: flex; align-items: center; gap: 10px; font-size: 0.9rem;">
                                    <i class="fas fa-user" style="color: #64748b; width: 16px;"></i>
                                    <strong style="color: #374151; min-width: 80px;">Name:</strong> 
                                    <span style="color: #1e293b;"><?php echo htmlspecialchars($order['shipping_name']); ?></span>
                                </p>
                                <p style="margin: 8px 0; display: flex; align-items: center; gap: 10px; font-size: 0.9rem;">
                                    <i class="fas fa-phone" style="color: #64748b; width: 16px;"></i>
                                    <strong style="color: #374151; min-width: 80px;">Phone:</strong> 
                                    <span style="color: #1e293b;"><?php echo htmlspecialchars($order['shipping_phone']); ?></span>
                                </p>
                                <p style="margin: 8px 0; display: flex; align-items: center; gap: 10px; font-size: 0.9rem;">
                                    <i class="fas fa-envelope" style="color: #64748b; width: 16px;"></i>
                                    <strong style="color: #374151; min-width: 80px;">Email:</strong> 
                                    <span style="color: #1e293b;"><?php echo htmlspecialchars($order['customer_email']); ?></span>
                                </p>
                                <?php if (!empty($order['prescription_files']) && $order['prescription_count'] > 0): ?>
                                    <div style="margin: 16px 0 0 0; padding: 12px; background: linear-gradient(135deg, #f0fdf4, #dcfce7); border-radius: 8px; border-left: 4px solid #22c55e;">
                                        <div style="color: #166534; display: flex; align-items: center; gap: 8px; font-weight: 600; margin-bottom: 4px;">
                                            <i class="fas fa-file-medical" style="color: #22c55e;"></i>
                                            Prescriptions:
                                        </div> 
                                        <div style="color: #166534; font-weight: 500; font-size: 0.9rem;">
                                            <?php echo $order['prescription_count']; ?> file(s) uploaded
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="order-items" style="background: linear-gradient(145deg, #ffffff, #f8fafc); padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                            <h4 style="margin: 0 0 16px 0; color: #1e293b; font-size: 1.1rem; font-weight: 700; display: flex; align-items: center; gap: 8px; padding-bottom: 8px; border-bottom: 2px solid #20b2aa;">
                                <i class="fas fa-pills" style="color: #20b2aa; font-size: 1.2rem;"></i>
                                Order Items
                            </h4>
                            <div style="overflow-x: auto;">
                                <table class="items-table" style="width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                                    <thead>
                                        <tr style="background: linear-gradient(135deg, #20b2aa, #17a2b8); color: white;">
                                            <th style="padding: 12px 16px; text-align: left; font-weight: 600; font-size: 0.9rem;">Product</th>
                                            <th style="padding: 12px 16px; text-align: center; font-weight: 600; font-size: 0.9rem;">Quantity</th>
                                            <th style="padding: 12px 16px; text-align: right; font-weight: 600; font-size: 0.9rem;">Price</th>
                                            <th style="padding: 12px 16px; text-align: right; font-weight: 600; font-size: 0.9rem;">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($item = $items_result->fetch_assoc()): ?>
                                        <tr style="border-bottom: 1px solid #f1f5f9; transition: all 0.2s ease;">
                                            <td style="padding: 12px 16px; color: #1e293b; font-weight: 500;"><?php echo htmlspecialchars($item['product_name']); ?></td>
                                            <td style="padding: 12px 16px; text-align: center; color: #64748b; font-weight: 600;"><?php echo $item['quantity']; ?></td>
                                            <td style="padding: 12px 16px; text-align: right; color: #64748b;">₱<?php echo number_format($item['price'], 2); ?></td>
                                            <td style="padding: 12px 16px; text-align: right; color: #1e293b; font-weight: 600;">₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr style="background: linear-gradient(135deg, #f8fafc, #e2e8f0); border-top: 2px solid #20b2aa;">
                                            <th colspan="3" style="padding: 16px; text-align: right; color: #1e293b; font-size: 1rem; font-weight: 700;">Total Amount:</th>
                                            <th style="padding: 16px; text-align: right; color: #20b2aa; font-size: 1.2rem; font-weight: 800;">₱<?php echo number_format($order['total_amount'], 2); ?></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <div class="order-actions" style="padding: 20px 30px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-top: 1px solid #e2e8f0; display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <!-- Prescription View Button -->
                        <?php if (!empty($order['prescription_files']) && $order['prescription_count'] > 0): ?>
                            <button type="button" class="btn btn-prescription" onclick="viewPrescriptions('<?php echo htmlspecialchars($order['prescription_files']); ?>', '<?php echo htmlspecialchars($order['customer_name']); ?>')" style="background: linear-gradient(135deg, #17a2b8, #138496); border: 2px solid #17a2b8; color: white; padding: 10px 18px; border-radius: 8px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(23, 162, 184, 0.3);">
                                <i class="fas fa-eye"></i> View Prescriptions (<?php echo $order['prescription_count']; ?>)
                            </button>
                        <?php endif; ?>
                        
                        <?php if ($order['order_status'] === 'pending'): ?>
                            <form method="POST" style="display: flex; gap: 12px;">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" name="action" value="approve" class="btn btn-approve" style="background: linear-gradient(135deg, #22c55e, #16a34a); border: 2px solid #22c55e; color: white; padding: 10px 18px; border-radius: 8px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);">
                                    <i class="fas fa-check"></i> Approve Order
                                </button>
                                <button type="submit" name="action" value="cancel" class="btn btn-cancel" style="background: linear-gradient(135deg, #ef4444, #dc2626); border: 2px solid #ef4444; color: white; padding: 10px 18px; border-radius: 8px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);">
                                    <i class="fas fa-times"></i> Cancel Order
                                </button>
                            </form>
                        <?php elseif ($order['order_status'] === 'processing'): ?>
                            <form method="POST" style="display: flex;">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" name="action" value="ready" class="btn btn-ready" style="background: linear-gradient(135deg, #f59e0b, #d97706); border: 2px solid #f59e0b; color: white; padding: 10px 18px; border-radius: 8px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);">
                                    <i class="fas fa-box"></i> Mark Ready for Pickup
                                </button>
                            </form>
                        <?php elseif ($order['order_status'] === 'ready_for_pickup'): ?>
                            <form method="POST" style="display: flex;">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" name="action" value="complete" class="btn btn-complete" style="background: linear-gradient(135deg, #22c55e, #16a34a); border: 2px solid #22c55e; color: white; padding: 10px 18px; border-radius: 8px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);">
                                    <i class="fas fa-check-circle"></i> Mark as Completed
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-orders" style="text-align: center; padding: 60px 40px; background: linear-gradient(145deg, #ffffff, #f8fafc); border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 8px 25px rgba(0,0,0,0.06);">
                <div style="background: linear-gradient(135deg, #f0fdfa, #ccfbf1); width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-inbox" style="font-size: 2.5rem; color: #20b2aa;"></i>
                </div>
                <h3 style="color: #1e293b; font-size: 1.4rem; font-weight: 700; margin: 0 0 12px 0;">No Orders Found</h3>
                <p style="color: #64748b; font-size: 1rem; margin: 0; max-width: 400px; margin: 0 auto;">No orders match the current filter criteria. Orders will appear here when customers place them.</p>
                <div style="margin-top: 20px; padding: 16px 24px; background: linear-gradient(135deg, #eff6ff, #dbeafe); border-radius: 12px; border-left: 4px solid #3b82f6; display: inline-block;">
                    <i class="fas fa-info-circle" style="color: #3b82f6; margin-right: 8px;"></i>
                    <span style="color: #1e40af; font-weight: 500; font-size: 0.9rem;">Try changing the filter above to view different order statuses</span>
                </div>
            </div>
        <?php endif; ?>
    </div>
               
            </div>
    
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="orders-grid" id="ordersGrid">
            <!-- No orders to display -->
        </div>
    </div>

    <!-- Prescription Modal -->
    <div id="prescriptionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Prescription Details</h2>
                <button class="close-btn" onclick="closeModal('prescriptionModal')">&times;</button>
            </div>
            <div id="prescriptionContent">
                <!-- Content will be loaded dynamically -->
            </div>
        </div>
    </div>

    <!-- Discount Card Modal -->
    <div id="discountModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Discount Card Details</h2>
                <button class="close-btn" onclick="closeModal('discountModal')">&times;</button>
            </div>
            <div id="discountContent">
                <!-- Content will be loaded dynamically -->
            </div>
        </div>
    </div>

    <!-- Order Details Modal -->
    <div id="detailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Order Details</h2>
                <button class="close-btn" onclick="closeModal('detailsModal')">&times;</button>
            </div>
            <div id="detailsContent">
                <!-- Content will be loaded dynamically -->
            </div>
        </div>
    </div>

    <!-- Success Message -->
    <div id="successMessage" class="success-message">
        <i class="fas fa-check-circle"></i>
        <span id="successText"></span>
    </div>

    <script>
        // Real-time Auto-Cancel Countdown Timer
        function updateCountdowns() {
            const timers = document.querySelectorAll('.timer-countdown');
            timers.forEach(timer => {
                const deadline = parseInt(timer.getAttribute('data-deadline'));
                const now = Math.floor(Date.now() / 1000);
                const timeLeft = deadline - now;
                
                if (timeLeft > 0) {
                    const minutes = Math.floor(timeLeft / 60);
                    const seconds = timeLeft % 60;
                    timer.textContent = `${minutes} min ${seconds} sec remaining`;
                    
                    // Add warning class if less than 10 minutes
                    const timerDiv = timer.closest('.pickup-timer');
                    if (timeLeft < 600) {
                        timerDiv.classList.add('timer-warning');
                        
                        // Show urgent warning at 3 minutes
                        if (timeLeft <= 180 && !timer.hasAttribute('data-urgent-shown')) {
                            timer.setAttribute('data-urgent-shown', 'true');
                            showUrgentWarning();
                        }
                    }
                } else {
                    // TIMER EXPIRED - IMMEDIATE AUTO-CANCEL
                    timer.textContent = 'CANCELLING...';
                    timer.closest('.pickup-timer').classList.add('timer-expired');
                    
                    // Get order ID from the timer's order card
                    const orderCard = timer.closest('.order-card');
                    if (orderCard && !timer.hasAttribute('data-cancelled')) {
                        timer.setAttribute('data-cancelled', 'true');
                        autoCancelExpiredOrder(orderCard);
                    }
                }
            });
        }

        // Immediate Auto-Cancel Function
        function autoCancelExpiredOrder(orderCard) {
            // Show cancellation message
            const timerDiv = orderCard.querySelector('.pickup-timer');
            if (timerDiv) {
                timerDiv.innerHTML = '<i class="fas fa-times-circle" style="color: #dc2626; margin-right: 8px;"></i><strong style="color: #dc2626;">AUTO-CANCELLING ORDER...</strong>';
                timerDiv.style.background = 'linear-gradient(135deg, #fef2f2, #fee2e2)';
                timerDiv.style.borderLeft = '4px solid #dc2626';
            }

            // Trigger auto-cancel via AJAX
            fetch('../api/auto_cancel_expired_orders.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
            })
            .then(response => response.json())
            .then(data => {
                console.log('Auto-cancel response:', data);
                
                // Update UI immediately
                updateOrderStatus(orderCard, 'cancelled');
                
                // Show success message
                showSuccessMessage('Order automatically cancelled due to expired pickup deadline');
                
                // Refresh page after 3 seconds to show updated data
                setTimeout(() => {
                    window.location.reload();
                }, 3000);
            })
            .catch(error => {
                console.error('Auto-cancel error:', error);
                // Still refresh page in case cancellation happened elsewhere
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            });
        }

        // Update Order Status in UI
        function updateOrderStatus(orderCard, newStatus) {
            const statusBadge = orderCard.querySelector('.order-status-badge');
            const actionButtons = orderCard.querySelector('.order-actions');
            
            if (statusBadge) {
                statusBadge.className = `order-status-badge status-${newStatus}`;
                statusBadge.textContent = 'CANCELLED';
                statusBadge.style.background = 'linear-gradient(135deg, #6b7280, #4b5563)';
                statusBadge.style.color = 'white';
                statusBadge.style.borderColor = '#6b7280';
            }
            
            // Remove action buttons for cancelled orders
            if (actionButtons) {
                actionButtons.innerHTML = '<div style="color: #6b7280; font-weight: 600; font-style: italic;"><i class="fas fa-info-circle"></i> Order has been cancelled</div>';
            }
        }

        // Show Urgent Warning
        function showUrgentWarning() {
            const warningDiv = document.createElement('div');
            warningDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: linear-gradient(135deg, #dc2626, #b91c1c);
                color: white;
                padding: 16px 20px;
                border-radius: 12px;
                box-shadow: 0 8px 25px rgba(220, 38, 38, 0.4);
                z-index: 1000;
                font-weight: 600;
                border-left: 4px solid #fef2f2;
                animation: pulse 1s infinite;
            `;
            
            warningDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> WARNING: Order will auto-cancel in 3 minutes!';
            document.body.appendChild(warningDiv);
            
            // Remove warning after 5 seconds
            setTimeout(() => {
                if (document.body.contains(warningDiv)) {
                    document.body.removeChild(warningDiv);
                }
            }, 5000);
        }

        // Show Success Message
        function showSuccessMessage(message) {
            const successDiv = document.createElement('div');
            successDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: linear-gradient(135deg, #22c55e, #16a34a);
                color: white;
                padding: 16px 20px;
                border-radius: 12px;
                box-shadow: 0 8px 25px rgba(34, 197, 94, 0.4);
                z-index: 1000;
                font-weight: 600;
                border-left: 4px solid #f0fdf4;
            `;
            
            successDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + message;
            document.body.appendChild(successDiv);
            
            // Remove message after 5 seconds
            setTimeout(() => {
                if (document.body.contains(successDiv)) {
                    document.body.removeChild(successDiv);
                }
            }, 5000);
        }
        
        // Update timers every second
        if (document.querySelectorAll('.timer-countdown').length > 0) {
            updateCountdowns();
            setInterval(updateCountdowns, 1000);
        }
        
        // Function to view prescriptions
        function viewPrescriptions(prescriptionFiles, customerName) {
            const modal = document.getElementById('prescriptionModal');
            const content = document.getElementById('prescriptionContent');
            
            if (!prescriptionFiles) {
                content.innerHTML = '<p>No prescriptions found for this order.</p>';
                modal.style.display = 'block';
                return;
            }
            
            const files = prescriptionFiles.split(',');
            let html = '<div class="prescription-viewer">';
            html += '<h3>Prescriptions for: ' + customerName + '</h3>';
            html += '<div class="prescription-images">';
            
            files.forEach((fileData, index) => {
                if (fileData.trim()) {
                    // Split file_name|file_path format
                    const [fileName, filePath] = fileData.trim().split('|');
                    if (fileName && filePath) {
                        // Adjust file path for pharmacist folder access
                        let adjustedPath = filePath;
                        if (!filePath.startsWith('../') && !filePath.startsWith('http')) {
                            adjustedPath = '../' + filePath;
                        }
                        html += '<div class="prescription-item">';
                        html += '<h4>' + fileName + '</h4>';
                        
                        // Check file type and display appropriately
                        const fileExt = fileName.split('.').pop().toLowerCase();
                        const imageTypes = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
                        
                        if (fileExt === 'pdf') {
                            html += '<div class="pdf-viewer">';
                            html += '<i class="fas fa-file-pdf" style="font-size: 48px; color: #ef4444; margin: 10px;"></i>';
                            html += '<p><a href="' + adjustedPath + '" target="_blank" class="btn btn-sm" style="margin: 10px;">View PDF</a></p>';
                            html += '</div>';
                        } else if (imageTypes.includes(fileExt)) {
                            html += '<img src="' + adjustedPath + '" alt="' + fileName + '" onclick="openFullscreen(this)" style="max-width: 100%; height: auto; cursor: zoom-in; border: 1px solid #ddd; border-radius: 4px; margin: 10px 0;">';
                            html += '<p><small>Click image to view full size</small></p>';
                        } else {
                            // Handle other file types (txt, doc, etc.)
                            html += '<div class="file-viewer" style="text-align: center; padding: 20px; border: 2px dashed #e2e8f0; border-radius: 8px; background: #f7fafc;">';
                            html += '<i class="fas fa-file-alt" style="font-size: 48px; color: #4299e1; margin: 10px;"></i>';
                            html += '<p style="margin: 10px 0; font-weight: 600;">Text/Document File</p>';
                            html += '<p><a href="' + adjustedPath + '" target="_blank" class="btn btn-sm" style="background: #4299e1; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; display: inline-block;">View/Download File</a></p>';
                            html += '</div>';
                        }
                        html += '</div>';
                    }
                }
            });
            
            html += '</div></div>';
            content.innerHTML = html;
            modal.style.display = 'block';
        }
        
        // Function to open image in fullscreen
        function openFullscreen(img) {
            const fullscreenDiv = document.createElement('div');
            fullscreenDiv.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.9);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 10000;
                cursor: pointer;
            `;
            
            const fullscreenImg = document.createElement('img');
            fullscreenImg.src = img.src;
            fullscreenImg.style.cssText = `
                max-width: 90%;
                max-height: 90%;
                object-fit: contain;
            `;
            
            fullscreenDiv.appendChild(fullscreenImg);
            document.body.appendChild(fullscreenDiv);
            
            fullscreenDiv.addEventListener('click', () => {
                document.body.removeChild(fullscreenDiv);
            });
        }
        
        // Basic modal functionality
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modals when clicking outside
        window.addEventListener('click', function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        });

        // Mark that user has visited manage orders page today (clear notification badge)
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toDateString();
            localStorage.setItem('manageOrdersVisited_' + today, 'true');
        });
    </script>
    
    <style>
        /* Animation for urgent warnings */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .timer-expired {
            animation: pulse 0.5s ease-in-out infinite;
        }
        
        .timer-warning .timer-countdown {
            color: #dc2626 !important;
            font-weight: bold;
            animation: pulse 1s ease-in-out infinite;
        }
        
        .orders-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }
        
        .order-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #e5e7eb;
            background: #f9fafb;
        }
        
        .order-info h3 {
            margin: 0 0 8px 0;
            color: #1f2937;
        }
        
        .order-meta {
            display: flex;
            gap: 20px;
            font-size: 14px;
            color: #6b7280;
        }
        
        .order-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .order-status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-processing { background: #dbeafe; color: #1e40af; }
        .status-ready_for_pickup { background: #d1fae5; color: #065f46; }
        .status-completed { background: #dcfce7; color: #166534; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        
        .order-details {
            padding: 20px;
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
        }
        
        .customer-details h4,
        .order-items h4 {
            margin: 0 0 15px 0;
            color: #1f2937;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 8px;
        }
        
        .customer-details p {
            margin: 8px 0;
            color: #4b5563;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .items-table th,
        .items-table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .items-table th {
            background: #f9fafb;
            font-weight: 600;
            color: #374151;
        }
        
        .items-table tfoot th {
            background: #1f2937;
            color: white;
            font-size: 16px;
        }
        
        .order-actions {
            padding: 20px;
            background: #f9fafb;
            border-top: 1px solid #e5e7eb;
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
        }
        
        .btn-approve { background: #059669; color: white; }
        .btn-approve:hover { background: #047857; }
        
        .btn-cancel { background: #dc2626; color: white; }
        .btn-cancel:hover { background: #b91c1c; }
        
        .btn-ready { background: #0ea5e9; color: white; }
        .btn-ready:hover { background: #0284c7; }
        
        .btn-complete { background: #16a34a; color: white; }
        .btn-complete:hover { background: #15803d; }
        
        .btn-prescription { background: #7c3aed; color: white; }
        .btn-prescription:hover { background: #6d28d9; }
        
        .no-orders {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }
        
        .no-orders i {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .filter-tab {
            color: #6b7280;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.2s;
        }
        
        .filter-tab.active {
            background: #1f2937;
            color: white;
        }
        
        .filter-tab:hover {
            background: #f3f4f6;
        }
        
        .filter-tab.active:hover {
            background: #374151;
        }
        
        .search-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }
        
        .search-form {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .search-input-group {
            position: relative;
            flex: 1;
            max-width: 400px;
        }
        
        .search-input {
            width: 100%;
            padding: 10px 50px 10px 15px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            background: white;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .pickup-timer {
            margin-top: 10px;
            padding: 10px;
            background: #dbeafe;
            border: 1px solid #3b82f6;
            border-radius: 6px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .pickup-timer i {
            color: #3b82f6;
        }
        
        .timer-countdown {
            font-weight: 600;
            color: #1e40af;
        }
        
        .pickup-timer.timer-warning {
            background: #fef3c7;
            border-color: #f59e0b;
            animation: pulse-warning 2s infinite;
        }
        
        .pickup-timer.timer-warning i {
            color: #f59e0b;
        }
        
        .pickup-timer.timer-warning .timer-countdown {
            color: #92400e;
        }
        
        .pickup-timer.timer-expired {
            background: #fee2e2;
            border-color: #dc2626;
        }
        
        .pickup-timer.timer-expired i {
            color: #dc2626;
        }
        
        .pickup-timer.timer-expired .timer-countdown {
            color: #991b1b;
            font-weight: 700;
        }
        
        @keyframes pulse-warning {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.8;
            }
        }
    </style>
</body>
</html>