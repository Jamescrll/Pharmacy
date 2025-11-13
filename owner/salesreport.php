<?php
session_start();
require_once '../config/database.php';

// Set Philippines timezone
date_default_timezone_set('Asia/Manila');

// Check if user is owner
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'owner') {
    header("Location: ../authentication/login.php");
    exit();
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report - Yvette Farmacia</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../assets/favicon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon-16x16.png">
    <link rel="shortcut icon" href="../assets/favicon.ico">
    
    <!-- Link to the owner dashboard stylesheet for sidebar -->
    <link rel="stylesheet" href="../assets/owner-style.css">
    <!-- Link to the sales report stylesheet -->
    <link rel="stylesheet" href="../assets/sales-report-style.css">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        .transaction-row {
            cursor: pointer;
            transition: background-color 0.2s ease;
        }
        
        .transaction-row:hover {
            background-color: #f8f9fa;
        }
        
        .expand-btn {
            color: #007bff;
            font-weight: 500;
            padding: 4px 8px;
            border-radius: 4px;
            transition: all 0.2s ease;
        }
        
        .expand-btn:hover {
            background-color: #007bff;
            color: white;
        }
        
        .details-row {
            background-color: #f8f9fa;
        }
        
        .transaction-details {
            padding: 15px;
            border-left: 4px solid #007bff;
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
            background-color: #007bff;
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
        
        /* Date styling */
        .date-cell {
            min-width: 120px;
        }
        
        .date-cell strong {
            font-size: 14px;
            color: #333;
        }
        
        /* Filter button styles matching dashboard */
        .filter-btn {
            padding: 8px 16px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
            margin-left: 12px;
        }
        
        .filter-btn:hover {
            background: #0d5d56;
            transform: translateY(-1px);
        }
        
        .clear-btn {
            padding: 8px 16px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
            margin-left: 8px;
            display: inline-block;
        }
        
        .clear-btn:hover {
            background: #5a6268;
            transform: translateY(-1px);
        }
        
        .date-input {
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.2s ease;
        }
        
        .date-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.1);
        }
        
        /* Make body cover all available space */
        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
            width: 100%;
            overflow-x: hidden;
        }
        
        .dashboard-container {
            min-height: 100vh;
            width: 100%;
        }
        
        .main-content {
            min-height: 100vh;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <img src="../assets/logo.png" alt="Yvette Farmacia Logo" class="logo-img">
                <span class="logo-text">Yvette Farmacia</span>
            </div>
            <nav class="sidebar-nav">
                <a href="owner.php" class="nav-item">
                    <i class="fa-solid fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="#" class="nav-item active">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>Sales Reports</span>
                </a>
                <a href="inventory.php" class="nav-item">
                    <i class="fa-solid fa-boxes-stacked"></i>
                    <span>Inventory List</span>
                </a>
            </nav>
            <div class="sidebar-footer">
                <a href="../authentication/logout.php" class="logout-btn">
                    <i class="fa-solid fa-sign-out-alt"></i>
                    <span>Log Out</span>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <?php
            // Initialize variables for daily reset functionality
            $branch_filter = $_GET['branch'] ?? 'all';
            $date_from = $_GET['date_from'] ?? '';
            $daily_reset_active = false;
            $branch_filter_param = '';
            
            // Build branch filter parameter for URLs
            if (isset($_GET['branch']) && $_GET['branch'] != 'all' && $_GET['branch'] != '') {
                $branch_filter_param = '&branch=' . urlencode($_GET['branch']);
            }
            
            // Determine if daily reset should be active (hide today's data by default)
            if (empty($date_from)) {
                $daily_reset_active = true;
            }
            ?>
            <header class="main-header">
                <div>
                    <h1>Sales Report</h1>
                    <p class="text-secondary">
                        Comprehensive sales and transaction analysis
                        <?php if ((isset($_GET['branch']) && $_GET['branch'] != 'all') || !empty($_GET['date_from'])): ?>
                            <span class="filter-indicator">
                                <i class="fa-solid fa-filter"></i> Filtered View
                            </span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="user-profile">
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
                        <div class="user-role">Owner</div>
                    </div>
                    <div class="user-avatar">
                        <span><?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?></span>
                    </div>
                </div>
            </header>

            <!-- Sales Report Filters -->
            <section class="dashboard-filters">
                <form method="GET" style="display: contents;">
                    <div class="filter-group">
                        <label for="branch-filter"><i class="fa-solid fa-building"></i></label>
                        <select id="branch-filter" name="branch">
                            <option value="" <?php echo (!isset($_GET['branch']) || $_GET['branch'] == '') ? 'selected' : ''; ?>>Filter by Branch...</option>
                            <option value="all" <?php echo (isset($_GET['branch']) && $_GET['branch'] == 'all') ? 'selected' : ''; ?>>All Branches</option>
                            <?php
                            // Get all branches for the dropdown with address
                            $branches_result = $conn->query("SELECT id, name, address FROM branches ORDER BY name");
                            if ($branches_result) {
                                while ($branch = $branches_result->fetch_assoc()) {
                                    $selected = (isset($_GET['branch']) && $_GET['branch'] == $branch['id']) ? 'selected' : '';
                                    $branch_info = "{$branch['name']}";
                                    if (!empty($branch['address'])) {
                                        $branch_info .= " ({$branch['address']})";
                                    }
                                    echo "<option value='{$branch['id']}' $selected>$branch_info</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="date-filter"><i class="fa-solid fa-calendar-alt"></i></label>
                        <input type="date" id="date-filter" name="date_from" value="<?php echo $_GET['date_from'] ?? ''; ?>" class="date-input">
                    </div>
                    <button type="submit" class="filter-btn">
                        <i class="fa-solid fa-filter"></i> Apply
                    </button>
                    <?php if ((isset($_GET['branch']) && $_GET['branch'] != 'all' && $_GET['branch'] != '') || !empty($_GET['date_from'])): ?>
                        <a href="salesreport.php" class="clear-btn">
                            <i class="fa-solid fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </form>
            </section>

            <!-- Sales Report Table -->
            <section class="analytics-section">
                <div class="analytics-grid">
                    <div class="analytics-card chart-card">
                        <?php
        // Build branch filter for query
        $branch_filter = $_GET['branch'] ?? 'all';
        $branch_condition = "";
        $branch_label = "All Branches";
        
        if ($branch_filter && $branch_filter !== 'all') {
            $branch_condition = " AND s.branch_id = " . intval($branch_filter);
            // Get branch name and address for display
            $branch_name_result = $conn->query("SELECT name, address FROM branches WHERE id = " . intval($branch_filter));
            if ($branch_name_result && $branch_name_result->num_rows > 0) {
                $branch_data = $branch_name_result->fetch_assoc();
                $branch_label = "{$branch_data['name']}";
                if (!empty($branch_data['address'])) {
                    $branch_label .= " ({$branch_data['address']})";
                }
            } else {
                $branch_label = "Branch {$branch_filter}";
            }
        }
        
        // Build date filter for query with monthly reset logic
        $date_condition = "";
        $date_label = "All Time";
        
        if ($date_from) {
            $date_from_safe = $conn->real_escape_string($date_from);
            $date_condition = " AND DATE(s.sale_date) = '$date_from_safe'";
            $date_label = date('M j, Y', strtotime($date_from));
            $daily_reset_active = false; // Disable reset when filtering by date
        } else {
            // Daily focus logic: Show only today's data by default
            // Hide all past data, show only today's transactions
            date_default_timezone_set('Asia/Manila'); // Set Philippines timezone
            $today = date('Y-m-d');
            $date_condition = " AND DATE(s.sale_date) = '$today'";
            $daily_reset_active = true;
            $date_label = "Today Only (" . date('M j, Y') . ")";
        }
        
        // Quick summary with selected filters
        $summary_query = "SELECT COUNT(*) as total_transactions, SUM(total_amount) as total_sales FROM sales s WHERE s.branch_id IS NOT NULL $branch_condition $date_condition";
        $summary_result = $conn->query($summary_query);
        if ($summary_result) {
            $summary_data = $summary_result->fetch_assoc();
            echo "<div style='background: #e7f3ff; padding: 15px; margin-bottom: 20px; border-radius: 5px; font-size: 14px; border-left: 4px solid #007bff;'>";
            echo "<i class='fas fa-chart-bar' style='color: #007bff; margin-right: 8px;'></i>";
            
            // Display filter info
            $filter_info = [];
            if ($branch_filter !== 'all') $filter_info[] = $branch_label;
            if ($date_from) $filter_info[] = $date_label;
            
            if (empty($filter_info)) {
                echo "<strong>All Sales:</strong>";
            } else {
                echo "<strong>" . implode(' | ', $filter_info) . ":</strong>";
            }
            
            echo " {$summary_data['total_transactions']} transactions | ";
            echo "<strong>Total Sales:</strong> ₱" . number_format($summary_data['total_sales'] ?? 0, 2);
            echo "</div>";
        }
        ?>

        <table>
            <thead>
                <tr>
                    <th>Transaction ID</th>
                    <th>Date</th>
                    <th>Items Count</th>
                    <th>Total Amount</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                    // Set MySQL timezone to Philippines for direct time handling
                    $conn->query("SET time_zone = 'Asia/Manila'");
                    
                    // Fetch sales transactions (use stored time as-is)
                    $sql = "SELECT s.id as transaction_id, s.sale_date, s.total_amount,
                                   COUNT(si.id) as item_count
                            FROM sales s
                            LEFT JOIN sales_items si ON s.id = si.sale_id
                            WHERE s.branch_id IS NOT NULL $branch_condition $date_condition
                            GROUP BY s.id, s.sale_date, s.total_amount
                            ORDER BY s.sale_date DESC";
                    
                    $result = $conn->query($sql);
                    $grandTotal = 0;

                    if ($result && $result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            // Set Philippines timezone for date display
                            date_default_timezone_set('Asia/Manila');
                            
                            // Format date only (no time)
                            $datetime = new DateTime($row['sale_date']);
                            $date = $datetime->format('M j, Y');
                            $transactionId = $row['transaction_id'];
                            echo "<tr class='transaction-row' onclick='toggleDetails({$transactionId})'>";
                            echo "<td>#" . str_pad($transactionId, 4, '0', STR_PAD_LEFT) . "</td>";
                            echo "<td class='date-cell'><strong>" . htmlspecialchars($date) . "</strong></td>";
                            echo "<td>" . $row['item_count'] . " items</td>";
                            echo "<td>₱" . number_format($row['total_amount'], 2) . "</td>";
                            echo "<td><span class='expand-btn' id='btn-{$transactionId}'>👁️ View Details</span></td>";
                            echo "</tr>";
                            
                            // Hidden details row
                            echo "<tr class='details-row' id='details-{$transactionId}' style='display: none;'>";
                            echo "<td colspan='5'>";
                            echo "<div class='transaction-details'>";
                            echo "<h4>Transaction Details:</h4>";
                            
                            // Fetch items for this transaction
                            $itemsSql = "SELECT p.product_name, si.quantity, si.price as unit_price, si.total as item_total
                                        FROM sales_items si
                                        JOIN products p ON si.product_id = p.id
                                        WHERE si.sale_id = {$transactionId}
                                        ORDER BY p.product_name";
                            
                            $itemsResult = $conn->query($itemsSql);
                            if ($itemsResult && $itemsResult->num_rows > 0) {
                                echo "<table class='items-table'>";
                                echo "<thead>";
                                echo "<tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr>";
                                echo "</thead>";
                                echo "<tbody>";
                                
                                while ($item = $itemsResult->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($item['product_name']) . "</td>";
                                    echo "<td>" . $item['quantity'] . "</td>";
                                    echo "<td>₱" . number_format($item['unit_price'], 2) . "</td>";
                                    echo "<td>₱" . number_format($item['item_total'], 2) . "</td>";
                                    echo "</tr>";
                                }
                                
                                echo "</tbody>";
                                echo "</table>";
                            } else {
                                echo "<div style='padding: 15px; text-align: center; color: #666;'>";
                                echo "<i class='fas fa-info-circle' style='font-size: 24px; margin-bottom: 10px; display: block;'></i>";
                                echo "<p style='margin: 0; font-style: italic;'>This transaction doesn't have detailed item breakdown.</p>";
                                echo "<p style='margin: 5px 0 0 0; font-size: 14px;'>Total amount: <strong>₱" . number_format($row['total_amount'], 2) . "</strong></p>";
                                echo "</div>";
                            }
                            
                            echo "</div>";
                            echo "</td>";
                            echo "</tr>";
                            
                            $grandTotal += $row['total_amount'];
                        }
                    } else {
                        echo "<tr><td colspan='5' style='text-align: center; color: #666;'>No sales transactions available</td></tr>";
                    }
                ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="total-label">Grand Total</td>
                    <td>
                        <?php
                            // Display the calculated grand total
                            echo "₱" . number_format($grandTotal, 2);
                        ?>
                    </td>
                </tr>
            </tfoot>
        </table>
                    </div>
                </div>
            </section>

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
                expandBtn.style.color = '#007bff';
            }
        }
        
        // Add some interactive feedback
        document.addEventListener('DOMContentLoaded', function() {
            const transactionRows = document.querySelectorAll('.transaction-row');
            
            transactionRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-1px)';
                    this.style.boxShadow = '0 2px 8px rgba(0,0,0,0.1)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = '';
                    this.style.boxShadow = '';
                });
            });
        });
    </script>
        </main>
    </div>
</body>
</html>