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

// Get pharmacist name
$pharmacist_name = $_SESSION['name'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Auto-refresh every hour -->
    <meta http-equiv="refresh" content="3600">
    <title>Sales Report - Pharmacy Management</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../assets/favicon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon-16x16.png">
    <link rel="shortcut icon" href="../assets/favicon.ico">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/pharmacist-style.css" rel="stylesheet">
    <link href="../assets/sales-report-style.css" rel="stylesheet">
    
    <!-- Script to refresh at midnight for daily data reset -->
    <script>
        function refreshAtMidnight() {
            const now = new Date();
            const midnight = new Date();
            midnight.setHours(24, 0, 0, 0);  // Set to next midnight
            
            const timeToMidnight = midnight - now;
            setTimeout(function() {
                window.location.reload();  // Reload page at midnight
            }, timeToMidnight);
            
            console.log("Sales report will refresh at midnight, in " + Math.floor(timeToMidnight/1000/60) + " minutes");
        }
        
        // Run when page loads
        window.onload = refreshAtMidnight;
    </script>
    <style>
        body {
            overflow-x: hidden;
            width: 100%;
            margin: 0;
            padding: 0;
            position: relative;
            min-height: 100vh;
        }
        
        .transaction-row {
            cursor: pointer;
            transition: background-color 0.2s ease;
        }
        
        .transaction-row:hover {
            background-color: #f8f9fa;
        }
        
        .expand-btn {
            color: #14b8a6;
            font-weight: 500;
            padding: 4px 8px;
            border-radius: 4px;
            transition: all 0.2s ease;
        }
        
        .expand-btn:hover {
            background-color: #14b8a6;
            color: white;
        }
        
        .details-row {
            background-color: #f8f9fa;
        }
        
        .transaction-details {
            padding: 15px;
            border-left: 4px solid #14b8a6;
            margin: 10px 0;
        }
        
        .transaction-details h4 {
            margin: 0 0 15px 0;
            color: #333;
            font-size: 16px;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            background: white;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .items-table th,
        .items-table td {
            padding: 8px 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .items-table th {
            background-color: #14b8a6;
            color: white;
            font-weight: 500;
            font-size: 14px;
        }
        
        .items-table td {
            font-size: 14px;
        }
        
        .items-table tr:last-child td {
            border-bottom: none;
        }
        
        .items-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .filter-section {
            padding: 0;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .filter-form {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .date-input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
            background-color: #fff;
        }
        
        .date-input:focus {
            outline: none;
            border-color: #14b8a6;
            box-shadow: 0 0 5px rgba(20, 184, 166, 0.2);
        }
        
        .filter-button {
            background-color: #14b8a6;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(20, 184, 166, 0.2);
        }
        
        .filter-button:hover {
            background-color: #0d9488;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(20, 184, 166, 0.3);
        }
        
        .clear-filter {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(108, 117, 125, 0.2);
        }
        
        .clear-filter:hover {
            background-color: #5a6268;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(108, 117, 125, 0.3);
        }

        .filter-label {
            font-weight: 500;
            color: #1f2937;
        }
        
        .branch-info-bar {
            background-color: rgba(233, 247, 246, 0.7);
            color: #14b8a6;
            padding: 10px 0;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .branch-info-bar i {
            margin-right: 10px;
            font-size: 18px;
        }
        
        .summary-card {
            background-color: rgba(233, 247, 246, 0.7);
            padding: 12px 15px;
            margin-bottom: 15px;
            border-radius: 6px;
            border-left: 4px solid #14b8a6;
        }
        
        .summary-header {
            font-weight: 600;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #14b8a6;
        }

        /* Header styles */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            margin-bottom: 20px;
            padding-top: 20px;
        }

        .page-title {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }

        .back-btn {
            background-color: #14b8a6;
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: background-color 0.3s;
        }

        .back-btn:hover {
            background-color: #0d9488;
        }

        .main-content {
            position: absolute;
            left: 280px;
            right: 0;
            padding: 0px 20px 40px 20px;
            background: #f8fafc;
            width: calc(100% - 280px);
        }

        /* Make rows more readable */
        tbody tr:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
        <div class="sidebar" style="display: flex; flex-direction: column; height: 100%;">
            <div class="logo">
                <img src="../assets/logo.png" alt="Yvette Farmacia Logo" style="height: 60px; margin-right: 15px;">
                Yvette Farmacia
            </div>
            
            <a href="pharmacist.php" class="menu-item">
                <i class="fas fa-th-large"></i>
                Dashboard
            </a>

            <a href="pos.php" class="menu-item">
                <i class="fas fa-cash-register"></i>
                POS System
            </a>
            
            <a href="manageorders.php" class="menu-item">
                <i class="fas fa-clipboard-list"></i>
                Manage Pre-Orders
            </a>
            
            <a href="salesreport.php" class="menu-item active">
                <i class="fas fa-chart-line"></i>
                Sales Report
            </a>
            
            <div style="margin-top: auto; padding-top: 20px; margin-bottom: 15px;">
                <a href="../authentication/logout.php" class="menu-item" style="color: #ff3b30; border-top: 1px solid rgba(255, 255, 255, 0.1); padding-top: 15px;">
                    <i class="fas fa-sign-out-alt"></i>
                    Log out
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <form method="GET" class="filter-form" style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap; padding: 20px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="background: linear-gradient(135deg, #f0fdfa, #ccfbf1); padding: 8px 12px; border-radius: 8px; border-left: 4px solid #20b2aa;">
                        <span class="filter-label" style="color: #064e3b; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-calendar-alt" style="color: #20b2aa;"></i>
                            Filter by Date:
                        </span>
                    </div>
                    <input type="date" name="date" class="date-input" value="<?php echo isset($_GET['date']) ? htmlspecialchars($_GET['date']) : ''; ?>" style="padding: 10px 16px; border: 2px solid #e2e8f0; border-radius: 10px; font-size: 0.9rem; font-weight: 500; background: white; color: #1e293b; transition: all 0.3s ease; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                </div>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <button type="submit" class="filter-button" style="background: linear-gradient(135deg, #20b2aa, #17a2b8); color: white; border: none; padding: 10px 20px; border-radius: 10px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(32, 178, 170, 0.3); cursor: pointer;">
                        <i class="fas fa-filter"></i> Apply Filter
                    </button>
                    <?php if (isset($_GET['date'])): ?>
                    <a href="salesreport.php" class="clear-filter" style="background: linear-gradient(135deg, #6b7280, #4b5563); color: white; text-decoration: none; padding: 10px 20px; border-radius: 10px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(107, 114, 128, 0.3);">
                        <i class="fas fa-times"></i> Clear Filter
                    </a>
                    <?php endif; ?>
                </div>
            </form>

            <?php
            // Build date filter for query
            $date_condition = "";
            $date_label = "All Time";
            
            if (isset($_GET['date']) && !empty($_GET['date'])) {
                $date_from_safe = $conn->real_escape_string($_GET['date']);
                $date_condition = " AND DATE(s.sale_date) = '$date_from_safe'";
                $date_label = date('M j, Y', strtotime($_GET['date']));
            } else {
                // Default to today's data
                $today = date('Y-m-d');
                $date_condition = " AND DATE(s.sale_date) = '$today'";
                $date_label = "Today (" . date('M j, Y') . ")";
            }
            
            // Quick summary with selected filters
            $summary_query = "SELECT COUNT(*) as total_transactions, 
                                    SUM(total_amount) as total_sales 
                             FROM sales s 
                             WHERE s.branch_id = $assigned_branch_id $date_condition";
            
            $summary_result = $conn->query($summary_query);
            
            if ($summary_result) {
                $summary_data = $summary_result->fetch_assoc();
                echo "<div style='padding: 30px 40px; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);'>";
                echo "<div style='max-width: 1200px; margin: 0 auto;'>";
                echo "<div class='summary-card' style='background: linear-gradient(145deg, #ffffff, #f1f5f9); border-radius: 16px; padding: 25px; box-shadow: 0 10px 30px rgba(0,0,0,0.08), 0 4px 8px rgba(0,0,0,0.04); border: 1px solid rgba(226, 232, 240, 0.8);'>";
                echo "<div class='summary-header' style='display: flex; align-items: center; gap: 12px; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #20b2aa;'>";
                echo "<div style='background: linear-gradient(135deg, #20b2aa, #17a2b8); padding: 12px; border-radius: 12px; box-shadow: 0 4px 12px rgba(32, 178, 170, 0.3);'>";
                echo "<i class='fas fa-chart-bar' style='color: white; font-size: 1.3rem;'></i>";
                echo "</div>";
                echo "<h2 style='color: #1e293b; font-size: 1.4rem; font-weight: 700; margin: 0;'>Sales Summary - $date_label</h2>";
                echo "</div>";
                echo "<div style='display: grid; grid-template-columns: 1fr 1fr; gap: 25px;'>";
                echo "<div style='background: linear-gradient(135def, #f0fdf4, #dcfce7); padding: 20px; border-radius: 12px; border-left: 4px solid #22c55e; text-align: center;'>";
                echo "<div style='display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 8px;'>";
                echo "<i class='fas fa-receipt' style='color: #22c55e; font-size: 1.5rem;'></i>";
                echo "<span style='color: #166534; font-size: 2rem; font-weight: 800;'>{$summary_data['total_transactions']}</span>";
                echo "</div>";
                echo "<div style='color: #166534; font-weight: 600; font-size: 1rem;'>Total Transactions</div>";
                echo "</div>";
                echo "<div style='background: linear-gradient(135deg, #eff6ff, #dbeafe); padding: 20px; border-radius: 12px; border-left: 4px solid #3b82f6; text-align: center;'>";
                echo "<div style='display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 8px;'>";
                echo "<i class='fas fa-peso-sign' style='color: #3b82f6; font-size: 1.5rem;'></i>";
                echo "<span style='color: #1e40af; font-size: 2rem; font-weight: 800;'>₱" . number_format($summary_data['total_sales'] ?? 0, 2) . "</span>";
                echo "</div>";
                echo "<div style='color: #1e40af; font-weight: 600; font-size: 1rem;'>Total Sales</div>";
                echo "</div>";
                echo "</div>";
                echo "</div>";
                echo "</div>";
                echo "</div>";
            }
            ?>

            <!-- Sales Table -->
            <div style="padding: 0 40px 40px 40px; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);">
                <div style="max-width: 1200px; margin: 0 auto;">
                    <div style="background: linear-gradient(145deg, #ffffff, #f1f5f9); border-radius: 16px; padding: 25px; box-shadow: 0 10px 30px rgba(0,0,0,0.08), 0 4px 8px rgba(0,0,0,0.04); border: 1px solid rgba(226, 232, 240, 0.8); overflow: hidden;">
                        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #20b2aa;">
                            <div style="background: linear-gradient(135deg, #20b2aa, #17a2b8); padding: 12px; border-radius: 12px; box-shadow: 0 4px 12px rgba(32, 178, 170, 0.3);">
                                <i class="fas fa-table" style="color: white; font-size: 1.3rem;"></i>
                            </div>
                            <h2 style="color: #1e293b; font-size: 1.4rem; font-weight: 700; margin: 0;">Transaction Details</h2>
                        </div>
                        <div style="overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                                <thead>
                                    <tr style="background: linear-gradient(135deg, #20b2aa, #17a2b8); color: white;">
                                        <th style="padding: 16px; text-align: left; font-weight: 600; font-size: 0.95rem;">Transaction ID</th>
                                        <th style="padding: 16px; text-align: left; font-weight: 600; font-size: 0.95rem;">Date & Time</th>
                                        <th style="padding: 16px; text-align: center; font-weight: 600; font-size: 0.95rem;">Items Count</th>
                                        <th style="padding: 16px; text-align: right; font-weight: 600; font-size: 0.95rem;">Total Amount</th>
                                        <th style="padding: 16px; text-align: center; font-weight: 600; font-size: 0.95rem;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Fetch sales transactions for this branch only
                                    $sql = "SELECT s.id as transaction_id, s.sale_date, s.total_amount,
                                                  COUNT(si.id) as item_count
                                           FROM sales s
                                           LEFT JOIN sales_items si ON s.id = si.sale_id
                                           WHERE s.branch_id = ? $date_condition
                                           GROUP BY s.id, s.sale_date, s.total_amount
                                           ORDER BY s.sale_date DESC";
                                           
                                    $stmt = $conn->prepare($sql);
                                    $stmt->bind_param("i", $assigned_branch_id);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    $grandTotal = 0;

                                    if ($result && $result->num_rows > 0) {
                                        while ($row = $result->fetch_assoc()) {
                                            $transactionId = $row['transaction_id'];
                                            $date = date('M j, Y g:i A', strtotime($row['sale_date']));
                                            
                                            echo "<tr class='transaction-row' onclick='toggleDetails({$transactionId})' style='border-bottom: 1px solid #f1f5f9; transition: all 0.2s ease; cursor: pointer;'>";
                                            echo "<td style='padding: 16px; color: #1e293b; font-weight: 600;'>";
                                            echo "<div style='display: flex; align-items: center; gap: 8px;'>";
                                            echo "<div style='background: linear-gradient(135deg, #20b2aa, #17a2b8); color: white; padding: 4px 8px; border-radius: 6px; font-size: 0.8rem; font-weight: 700;'>#" . str_pad($transactionId, 4, '0', STR_PAD_LEFT) . "</div>";
                                            echo "</div>";
                                            echo "</td>";
                                            echo "<td style='padding: 16px; color: #64748b; font-weight: 500;'>" . htmlspecialchars($date) . "</td>";
                                            echo "<td style='padding: 16px; text-align: center;'>";
                                            echo "<div style='background: linear-gradient(135deg, #fffbeb, #fef3c7); color: #92400e; padding: 6px 12px; border-radius: 20px; font-weight: 600; font-size: 0.85rem; display: inline-block;'>";
                                            echo "<i class='fas fa-pills' style='margin-right: 4px;'></i>" . $row['item_count'] . " items";
                                            echo "</div>";
                                            echo "</td>";
                                            echo "<td style='padding: 16px; text-align: right; color: #059669; font-weight: 700; font-size: 1.05rem;'>₱" . number_format($row['total_amount'], 2) . "</td>";
                                            echo "<td style='padding: 16px; text-align: center;'>";
                                            echo "<span class='expand-btn' id='btn-{$transactionId}' style='background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 0.85rem; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 6px;'>";
                                            echo "<i class='fas fa-eye'></i> View Details";
                                            echo "</span>";
                                            echo "</td>";
                                            echo "</tr>";
                            
                            // Hidden details row
                            echo "<tr class='details-row' id='details-{$transactionId}' style='display: none; background: linear-gradient(135deg, #f8fafc, #f1f5f9);'>";
                            echo "<td colspan='5' style='padding: 0;'>";
                            echo "<div class='transaction-details' style='padding: 20px; border-left: 4px solid #20b2aa; margin: 0; background: white; box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);'>";
                            echo "<h4 style='margin: 0 0 16px 0; color: #1e293b; font-size: 1.1rem; font-weight: 700; display: flex; align-items: center; gap: 8px;'>";
                            echo "<i class='fas fa-list-ul' style='color: #20b2aa;'></i>Transaction Details";
                            echo "</h4>";
                            
                            // Fetch items for this transaction
                            $itemsSql = "SELECT p.product_name, si.quantity, si.price as unit_price, si.total as item_total
                                        FROM sales_items si
                                        JOIN products p ON si.product_id = p.id
                                        WHERE si.sale_id = {$transactionId}
                                        ORDER BY p.product_name";
                            
                            $itemsResult = $conn->query($itemsSql);
                            if ($itemsResult && $itemsResult->num_rows > 0) {
                                echo "<div style='overflow-x: auto;'>";
                                echo "<table class='items-table' style='width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.08);'>";
                                echo "<thead>";
                                echo "<tr style='background: linear-gradient(135deg, #f59e0b, #d97706); color: white;'>";
                                echo "<th style='padding: 12px 16px; text-align: left; font-weight: 600; font-size: 0.9rem;'>Product</th>";
                                echo "<th style='padding: 12px 16px; text-align: center; font-weight: 600; font-size: 0.9rem;'>Qty</th>";
                                echo "<th style='padding: 12px 16px; text-align: right; font-weight: 600; font-size: 0.9rem;'>Unit Price</th>";
                                echo "<th style='padding: 12px 16px; text-align: right; font-weight: 600; font-size: 0.9rem;'>Subtotal</th>";
                                echo "</tr>";
                                echo "</thead>";
                                echo "<tbody>";
                                
                                while ($item = $itemsResult->fetch_assoc()) {
                                    echo "<tr style='border-bottom: 1px solid #f1f5f9;'>";
                                    echo "<td style='padding: 12px 16px; color: #1e293b; font-weight: 500;'>" . htmlspecialchars($item['product_name']) . "</td>";
                                    echo "<td style='padding: 12px 16px; text-align: center; color: #64748b; font-weight: 600;'>" . $item['quantity'] . "</td>";
                                    echo "<td style='padding: 12px 16px; text-align: right; color: #64748b;'>₱" . number_format($item['unit_price'], 2) . "</td>";
                                    echo "<td style='padding: 12px 16px; text-align: right; color: #059669; font-weight: 700;'>₱" . number_format($item['item_total'], 2) . "</td>";
                                    echo "</tr>";
                                }
                                
                                echo "</tbody>";
                                echo "</table>";
                                echo "</div>";
                            } else {
                                echo "<div style='padding: 20px; text-align: center; background: linear-gradient(135deg, #fef3c7, #fde68a); border-radius: 12px; border-left: 4px solid #f59e0b;'>";
                                echo "<i class='fas fa-info-circle' style='font-size: 2rem; color: #d97706; margin-bottom: 12px; display: block;'></i>";
                                echo "<p style='margin: 0; font-style: italic; color: #92400e; font-weight: 500;'>This transaction doesn't have detailed item breakdown.</p>";
                                echo "<p style='margin: 8px 0 0 0; font-size: 1rem; color: #92400e;'>Total amount: <strong style='color: #d97706;'>₱" . number_format($row['total_amount'], 2) . "</strong></p>";
                                echo "</div>";
                            }
                            
                            echo "</div>";
                            echo "</td>";
                            echo "</tr>";
                            
                            $grandTotal += $row['total_amount'];
                        }
                                    } else {
                                        echo "<tr><td colspan='5' style='padding: 40px; text-align: center;'>";
                                        echo "<div style='background: linear-gradient(135deg, #fef3c7, #fde68a); padding: 30px; border-radius: 16px; border-left: 4px solid #f59e0b;'>";
                                        echo "<div style='background: linear-gradient(135deg, #f59e0b, #d97706); width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;'>";
                                        echo "<i class='fas fa-chart-line' style='font-size: 1.8rem; color: white;'></i>";
                                        echo "</div>";
                                        echo "<h3 style='color: #92400e; font-size: 1.2rem; font-weight: 700; margin: 0 0 8px 0;'>No Sales Data</h3>";
                                        echo "<p style='color: #92400e; margin: 0; font-weight: 500;'>No sales transactions found for the selected period</p>";
                                        echo "</div>";
                                        echo "</td></tr>";
                                    }
                                    ?>
                                </tbody>
                                <?php if ($result && $result->num_rows > 0): ?>
                                <tfoot>
                                    <tr style="background: linear-gradient(135deg, #f1f5f9, #e2e8f0); border-top: 2px solid #20b2aa;">
                                        <td colspan="3" class="total-label" style="padding: 20px; font-size: 1.1rem; font-weight: 700; color: #1e293b;">Grand Total</td>
                                        <td colspan="2" style="padding: 20px; text-align: right;">
                                            <div style="background: linear-gradient(135deg, #20b2aa, #17a2b8); color: white; padding: 12px 20px; border-radius: 8px; display: inline-block; box-shadow: 0 4px 12px rgba(32, 178, 170, 0.3);">
                                                <strong style="font-size: 1.3rem;">₱<?php echo number_format($grandTotal, 2); ?></strong>
                                            </div>
                                        </td>
                                    </tr>
                                </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <script>
        function toggleDetails(transactionId) {
            const detailsRow = document.getElementById('details-' + transactionId);
            const expandBtn = document.getElementById('btn-' + transactionId);
            
            if (detailsRow.style.display === 'none' || detailsRow.style.display === '') {
                detailsRow.style.display = 'table-row';
                expandBtn.innerHTML = '👁️ Hide Details';
                expandBtn.style.backgroundColor = '#dc3545';
                expandBtn.style.color = 'white';
            } else {
                detailsRow.style.display = 'none';
                expandBtn.innerHTML = '👁️ View Details';
                expandBtn.style.backgroundColor = '';
                expandBtn.style.color = '#14b8a6';
            }
        }
    </script>
</body>
</html>