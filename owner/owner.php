<?php
session_start();
include '../config/database.php';

// Handle AJAX requests for change detection
if (isset($_GET['check_updates']) && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    // Get current data hash to detect changes
    $branch_filter = $_GET['branch_filter'] ?? '';
    $month_filter = $_GET['month_filter'] ?? '';
    
    // Get current filters to match main query
    $branch_filter = $_GET['branch_filter'] ?? '';
    $today = date('Y-m-d');
    
    // Query key metrics to create a hash - using same logic as daily metrics
    $hash_query = "
        SELECT 
            COUNT(*) as transaction_count,
            COALESCE(SUM(total_amount), 0) as daily_sales
        FROM sales 
        WHERE branch_id IS NOT NULL AND DATE(sale_date) = '$today'
        " . ($branch_filter && $branch_filter !== 'all' ? " AND branch_id = " . intval($branch_filter) : "") . "
    ";
    
    $hash_result = $conn->query($hash_query);
    $hash_data = $hash_result ? $hash_result->fetch_assoc() : ['transaction_count' => 0, 'daily_sales' => 0];
    
    // Create unique hash from current data
    $data_hash = md5(json_encode($hash_data) . date('Y-m-d H:i'));
    
    header('Content-Type: application/json');
    echo json_encode(['hash' => $data_hash]);
    exit;
}

// Check if logged in as owner
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'owner') {
    header("Location: ../authentication/login.php");
    exit();
}

// Get filter parameters
$branch_filter = $_GET['branch'] ?? '';
$month_filter = $_GET['month'] ?? '';

// Build filter conditions
$branch_condition = '';
$month_condition = '';
$branch_params = [];
$month_params = [];

if ($branch_filter && $branch_filter !== 'all') {
    $branch_condition = " AND branches_id = ?";
    $branch_params = [$branch_filter];
}

if ($month_filter) {
    $month_condition = " AND DATE_FORMAT(created_at, '%Y-%m') = ?";
    $month_params = [$month_filter];
}

// Fetch dashboard statistics
$stats = [];

// Total Branches - filtered by branch if specified
if ($branch_filter && $branch_filter !== 'all') {
    // When viewing specific branch, show 1
    $stats['total_branches'] = 1;
} else {
    $result = $conn->query("SELECT COUNT(*) as total FROM branches");
    $stats['total_branches'] = $result->fetch_assoc()['total'];
}

// Branch Managers (users with role 'branch_manager') - fixed at 1 per branch
if ($branch_filter && $branch_filter !== 'all') {
    // Each branch has exactly 1 branch manager
    $stats['branch_managers'] = 1;
} else {
    $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'branch_manager'");
    $stats['branch_managers'] = $result->fetch_assoc()['total'];
}

// Pharmacists (users with role 'pharmacist') - filtered by branch if specified
if ($branch_filter && $branch_filter !== 'all') {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'pharmacist' AND branch_id = ?");
    $stmt->bind_param("i", $branch_filter);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['pharmacists'] = $result->fetch_assoc()['total'];
} else {
    $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'pharmacist'");
    $stats['pharmacists'] = $result->fetch_assoc()['total'];
}

// Total Products
$result = $conn->query("SELECT COUNT(*) as total FROM products WHERE status = 'active'");
$stats['total_products'] = $result->fetch_assoc()['total'];

// Total Stock (sum of all product quantities) - filtered by branch if specified
if ($branch_filter && $branch_filter !== 'all') {
    // Show stock for specific branch only
    $stmt = $conn->prepare("SELECT SUM(ps.stock_quantity) as total FROM product_stock ps WHERE ps.branches_id = ?");
    $stmt->bind_param("i", $branch_filter);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['total_stock'] = $result->fetch_assoc()['total'] ?? 0;
} else {
    // Show combined stock from all branches (now stored in products table)
    $result = $conn->query("SELECT SUM(stock_quantity) as total FROM products WHERE status = 'active'");
    $stats['total_stock'] = $result->fetch_assoc()['total'] ?? 0;
}

// Total Sales (sum of all POS sales) - filtered by branch and month
$sales_query = "SELECT SUM(total_amount) as total FROM sales WHERE branch_id IS NOT NULL";
$sales_params = [];
$sales_types = '';

if ($branch_filter && $branch_filter !== 'all') {
    $sales_query .= " AND branch_id = ?";
    $sales_params[] = $branch_filter;
    $sales_types .= 'i';
}

if ($month_filter) {
    $sales_query .= " AND DATE_FORMAT(sale_date, '%Y-%m') = ?";
    $sales_params[] = $month_filter;
    $sales_types .= 's';
}

if (!empty($sales_params)) {
    $stmt = $conn->prepare($sales_query);
    $stmt->bind_param($sales_types, ...$sales_params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sales_query);
}
$stats['total_sales'] = $result->fetch_assoc()['total'] ?? 0;

// Expired Items (products with expiry date in the past) - filtered by branch if specified
if ($branch_filter && $branch_filter !== 'all') {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM product_stock ps JOIN products p ON ps.product_id = p.id WHERE p.expiry_date < CURDATE() AND p.status = 'active' AND ps.branches_id = ?");
    $stmt->bind_param("i", $branch_filter);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['expired_items'] = $result->fetch_assoc()['total'];
} else {
    $result = $conn->query("SELECT COUNT(*) as total FROM products WHERE expiry_date < CURDATE() AND status = 'active'");
    $stats['expired_items'] = $result->fetch_assoc()['total'];
}

// Get branches for filter dropdown
$branches_result = $conn->query("SELECT id, name FROM branches ORDER BY name");
$branches = [];
while ($row = $branches_result->fetch_assoc()) {
    $branches[] = $row;
}

// Analytics Data
// Sales by Month (Last 6 months OR specific month if filtered) - from POS sales
$sales_by_month = [];
if ($month_filter) {
    // If month filter is selected, show data for that specific month
    $months_query = "
        SELECT 
            DATE_FORMAT(sale_date, '%Y-%m') as month,
            DATE_FORMAT(sale_date, '%M %Y') as month_name,
            COALESCE(SUM(total_amount), 0) as total_sales,
            COUNT(*) as transaction_count
        FROM sales 
        WHERE branch_id IS NOT NULL AND DATE_FORMAT(sale_date, '%Y-%m') = '$month_filter'
        " . ($branch_filter && $branch_filter !== 'all' ? " AND branch_id = $branch_filter" : "") . "
        GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
    ";
} else {
    // If no month filter, show last 6 months
    $months_query = "
        SELECT 
            DATE_FORMAT(sale_date, '%Y-%m') as month,
            DATE_FORMAT(sale_date, '%M %Y') as month_name,
            COALESCE(SUM(total_amount), 0) as total_sales,
            COUNT(*) as transaction_count
        FROM sales 
        WHERE branch_id IS NOT NULL AND sale_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        " . ($branch_filter && $branch_filter !== 'all' ? " AND branch_id = $branch_filter" : "") . "
        GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
        ORDER BY month DESC
        LIMIT 6
    ";
}
$months_result = $conn->query($months_query);
if ($months_result) {
    while ($row = $months_result->fetch_assoc()) {
        $sales_by_month[] = $row;
    }
    // Only reverse when showing 6 months (to show oldest first)
    if (!$month_filter) {
        $sales_by_month = array_reverse($sales_by_month);
    }
}





// Daily Analytics (today's performance only) - from POS sales
$daily_metrics = [];
$today = date('Y-m-d');
$daily_query = "
    SELECT 
        COUNT(*) as total_transactions,
        COALESCE(SUM(total_amount), 0) as total_sales,
        COALESCE(AVG(total_amount), 0) as avg_sale_amount
    FROM sales 
    WHERE branch_id IS NOT NULL AND DATE(sale_date) = '$today'
    " . ($branch_filter && $branch_filter !== 'all' ? " AND branch_id = " . intval($branch_filter) : "") . "
";
$daily_result = $conn->query($daily_query);
if ($daily_result) {
    $daily_metrics = $daily_result->fetch_assoc();
    // Calculate hourly average based on current hour of the day
    $current_hour = (int)date('H');
    $hours_elapsed = $current_hour > 0 ? $current_hour : 1; // Avoid division by zero
    $daily_metrics['avg_sales_per_hour'] = $daily_metrics['total_sales'] / $hours_elapsed;
}

// Yearly Sales Analytics (All 12 months of current year) - from POS sales
$yearly_sales = [];
$current_year = date('Y');
$yearly_query = "
    SELECT 
        MONTH(sale_date) as month_number,
        DATE_FORMAT(sale_date, '%M') as month_name,
        COALESCE(SUM(total_amount), 0) as total_sales,
        COUNT(*) as transaction_count
    FROM sales 
    WHERE branch_id IS NOT NULL AND YEAR(sale_date) = '$current_year'
    " . ($branch_filter && $branch_filter !== 'all' ? " AND branch_id = " . intval($branch_filter) : "") . "
    GROUP BY MONTH(sale_date), DATE_FORMAT(sale_date, '%M')
    ORDER BY MONTH(sale_date)
";
$yearly_result = $conn->query($yearly_query);

// Initialize all 12 months with zero values
$months = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];

foreach ($months as $month_num => $month_name) {
    $yearly_sales[] = [
        'month_number' => $month_num,
        'month_name' => $month_name,
        'total_sales' => 0,
        'transaction_count' => 0
    ];
}

// Update with actual data
if ($yearly_result) {
    while ($row = $yearly_result->fetch_assoc()) {
        $month_index = $row['month_number'] - 1; // Convert to 0-based index
        $yearly_sales[$month_index]['total_sales'] = $row['total_sales'];
        $yearly_sales[$month_index]['transaction_count'] = $row['transaction_count'];
    }
}





?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard - Yvette Farmacia</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../assets/favicon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon-16x16.png">
    <link rel="shortcut icon" href="../assets/favicon.ico">
    
    <link rel="stylesheet" href="../assets/owner-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <img src="../assets/logo.png" alt="Yvette Farmacia Logo" class="logo-img">
                <span class="logo-text">Yvette Farmacia</span> <!-- Optional: Pwedeng tanggalin kung kasama na sa logo ang text -->
            </div>
            <nav class="sidebar-nav">
                <a href="#" class="nav-item active">
                    <i class="fa-solid fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="salesreport.php" class="nav-item">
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
            <header class="main-header">
                <div>
                    <h1>Owner's Dashboard</h1>
                    <p class="text-secondary">
                        Welcome back, Owner!
                        <?php if ($branch_filter || $month_filter): ?>
                            <span class="filter-indicator">
                                <i class="fa-solid fa-filter"></i> Filtered View
                                <?php if ($branch_filter && $branch_filter !== 'all'): 
                                    $branch_name = '';
                                    foreach($branches as $b) {
                                        if($b['id'] == $branch_filter) {
                                            $branch_name = $b['name'];
                                            break;
                                        }
                                    }
                                    echo " - " . htmlspecialchars($branch_name);
                                endif; ?>
                                <?php if ($month_filter): 
                                    echo " - " . date('F Y', strtotime($month_filter . '-01'));
                                endif; ?>
                            </span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="user-profile">
                    <div class="user-info">
                        <div class="user-name">Yvette</div>
                        <div class="user-role">Owner</div>
                    </div>
                    <div class="user-avatar">
                        <span>Y</span>
                    </div>
                </div>
            </header>

            <!-- Dashboard Filters -->
            <section class="dashboard-filters">
                <div class="filter-group">
                    <label for="branch-filter"><i class="fa-solid fa-filter"></i></label>
                    <select id="branch-filter" name="branch_filter">
                        <option value="" <?php echo empty($branch_filter) ? 'selected' : ''; ?>>Filter by Branch...</option>
                        <option value="all" <?php echo $branch_filter === 'all' ? 'selected' : ''; ?>>View All Branches</option>
                        <?php foreach ($branches as $branch): ?>
                            <option value="<?php echo $branch['id']; ?>" <?php echo $branch_filter == $branch['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($branch['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="month-filter"><i class="fa-solid fa-calendar-alt"></i></label>
                    <input type="month" id="month-filter" name="month_filter" class="month-input" value="<?php echo htmlspecialchars($month_filter); ?>">
                </div>
                <div class="filter-group">
                    <button id="view-feedback-btn" class="btn-primary">
                        <i class="fa-solid fa-comment"></i> View Customer Feedback
                    </button>
                </div>
            </section>
            
            <!-- Customer Feedback Modal -->
            <div id="feedback-modal" class="modal" style="display: none;">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>Customer Feedback</h3>
                        <span class="close-modal">&times;</span>
                    </div>
                    <div class="modal-body">
                        <div id="feedback-loading" style="text-align: center; padding: 20px;">
                            <i class="fa-solid fa-spinner fa-spin"></i> Loading feedback...
                        </div>
                        <div id="feedback-container"></div>
                        <div id="feedback-pagination" class="pagination"></div>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <section class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-branches"><i class="fa-solid fa-code-branch"></i></div>
                    <div>
                        <div class="stat-value"><?php echo number_format($stats['total_branches']); ?></div>
                        <div class="stat-label">Total Branches</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-managers"><i class="fa-solid fa-user-tie"></i></div>
                    <div>
                        <div class="stat-value"><?php echo number_format($stats['branch_managers']); ?></div>
                        <div class="stat-label">Branch Managers</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-pharmacists"><i class="fa-solid fa-user-doctor"></i></div>
                    <div>
                        <div class="stat-value"><?php echo number_format($stats['pharmacists']); ?></div>
                        <div class="stat-label">Pharmacists</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-products"><i class="fa-solid fa-pills"></i></div>
                    <div>
                        <div class="stat-value"><?php echo number_format($stats['total_products']); ?></div>
                        <div class="stat-label">Total Products</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-stock"><i class="fa-solid fa-boxes-stacked"></i></div>
                    <div>
                        <div class="stat-value"><?php echo number_format($stats['total_stock']); ?></div>
                        <div class="stat-label">Total Stock</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-sales"><i class="fa-solid fa-dollar-sign"></i></div>
                    <div>
                        <div class="stat-value">₱<?php echo number_format($stats['total_sales'], 2); ?></div>
                        <div class="stat-label">Total Sales</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-expired"><i class="fa-solid fa-calendar-times"></i></div>
                    <div>
                        <div class="stat-value"><?php echo number_format($stats['expired_items']); ?></div>
                        <div class="stat-label">Expired Items</div>
                    </div>
                </div>
            </section>

            <!-- Analytics Section -->
            <section class="analytics-section">

                
                <div class="analytics-grid">





                    <!-- Daily Metrics -->
                    <div class="analytics-card">

                        <div class="metrics-grid">
                            <div class="metric-item">
                                <div class="metric-icon">
                                    <i class="fa-solid fa-peso-sign"></i>
                                </div>
                                <div class="metric-content">
                                    <div class="metric-value">₱<?php echo number_format($daily_metrics['total_sales'] ?? 0, 2); ?></div>
                                    <div class="metric-label">Today's Total Sales</div>
                                </div>
                            </div>
                            
                            <div class="metric-item">
                                <div class="metric-icon">
                                    <i class="fa-solid fa-receipt"></i>
                                </div>
                                <div class="metric-content">
                                    <div class="metric-value"><?php echo number_format($daily_metrics['total_transactions'] ?? 0); ?></div>
                                    <div class="metric-label">Today's Transactions</div>
                                </div>
                            </div>
                            
                            <div class="metric-item">
                                <div class="metric-icon">
                                    <i class="fa-solid fa-clock"></i>
                                </div>
                                <div class="metric-content">
                                    <div class="metric-value">₱<?php echo number_format($daily_metrics['avg_sales_per_hour'] ?? 0, 2); ?></div>
                                    <div class="metric-label">Average Sales per Hour</div>
                                </div>
                            </div>
                            
                            <div class="metric-item">
                                <div class="metric-icon">
                                    <i class="fa-solid fa-coins"></i>
                                </div>
                                <div class="metric-content">
                                    <div class="metric-value">₱<?php echo number_format($daily_metrics['avg_sale_amount'] ?? 0, 2); ?></div>
                                    <div class="metric-label">Average per Transaction</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Yearly Sales Chart -->
                    <div class="analytics-card chart-card">

                        <div class="chart-container">
                            <canvas id="yearlySalesChart"></canvas>
                        </div>
                        <div class="chart-summary">
                            <?php 
                            $yearly_total = array_sum(array_column($yearly_sales, 'total_sales'));
                            $peak_month = array_reduce($yearly_sales, function($carry, $item) {
                                return (!$carry || $item['total_sales'] > $carry['total_sales']) ? $item : $carry;
                            });
                            $peak_month_name = $peak_month ? $peak_month['month_name'] : 'N/A';
                            $peak_sales = $peak_month ? $peak_month['total_sales'] : 0;
                            ?>
                            <div class="summary-item">
                                <span class="summary-label">🏆 Best Performing Month:</span>
                                <span class="summary-value"><?php echo $peak_month_name; ?> (₱<?php echo number_format($peak_sales, 2); ?>)</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">💰 Total Year Sales:</span>
                                <span class="summary-value">₱<?php echo number_format($yearly_total, 2); ?></span>
                            </div>
                        </div>
                    </div>

                </div>
            </section>

        </main>
    </div>

    <style>
        .analytics-section {
            margin-top: 30px;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
        }
        
        .section-title h2 {
            margin: 0 0 8px 0;
            font-size: 24px;
            font-weight: 600;
        }
        
        .section-title p {
            margin: 0;
            opacity: 0.9;
            font-size: 14px;
        }
        
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 24px;
        }
        
        .analytics-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .card-header {
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .card-header h3 {
            margin: 0 0 4px 0;
            font-size: 16px;
            font-weight: 600;
        }
        
        .card-header p {
            margin: 0;
            font-size: 12px;
            opacity: 0.8;
        }
        
        .card-header i {
            margin-right: 8px;
        }
        
        .alert-card .card-header {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        
        .chart-container {
            padding: 20px;
            height: 300px;
        }
        
        .top-products-list, .low-stock-list {
            padding: 20px;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .product-item, .stock-item {
            display: flex;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .product-item:last-child, .stock-item:last-child {
            border-bottom: none;
        }
        
        .product-rank {
            width: 30px;
            height: 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 12px;
            margin-right: 12px;
        }
        
        .product-info, .stock-info {
            flex: 1;
        }
        
        .product-name, .stock-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 4px;
        }
        
        .product-stats {
            display: flex;
            gap: 12px;
            font-size: 12px;
        }
        
        .sold {
            color: #10b981;
            background: #d1fae5;
            padding: 2px 8px;
            border-radius: 12px;
        }
        
        .revenue {
            color: #3b82f6;
            background: #dbeafe;
            padding: 2px 8px;
            border-radius: 12px;
        }
        
        .stock-level {
            font-size: 12px;
            padding: 4px 8px;
            border-radius: 12px;
            font-weight: 500;
        }
        
        .stock-level.low {
            background: #fed7aa;
            color: #ea580c;
        }
        
        .stock-level.critical {
            background: #fecaca;
            color: #dc2626;
        }
        
        .no-data {
            text-align: center;
            color: #6b7280;
            padding: 40px 20px;
            font-style: italic;
        }
        
        .no-data.success {
            color: #10b981;
        }
        
        .chart-summary, .stock-summary {
            padding: 15px 20px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        
        .summary-item:last-child {
            margin-bottom: 0;
        }
        
        .summary-label {
            color: #6b7280;
            font-size: 12px;
        }
        
        .summary-value {
            font-weight: 600;
            color: #1f2937;
        }
        
        .alert-info {
            background: #fef3c7;
            color: #92400e;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 16px;
            text-align: center;
        }
        
        .alert-info p {
            margin: 0;
            font-size: 14px;
        }
        
        .action-needed {
            font-size: 11px;
            color: #ef4444;
            font-weight: 500;
        }
        
        .no-data i {
            font-size: 24px;
            margin-bottom: 8px;
            display: block;
        }
        
        .no-data small {
            display: block;
            margin-top: 4px;
            font-size: 11px;
        }
        
        .chart-explanation {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .chart-explanation h4 {
            margin: 0 0 10px 0;
            color: #0369a1;
            font-size: 14px;
            font-weight: 600;
        }
        
        .chart-explanation ul {
            margin: 0;
            padding-left: 20px;
            list-style: none;
        }
        
        .chart-explanation li {
            margin-bottom: 6px;
            font-size: 12px;
            color: #374151;
            position: relative;
        }
        
        .chart-explanation li:last-child {
            margin-bottom: 0;
        }
        
        .green-dot {
            display: inline-block;
            width: 12px;
            height: 12px;
            background: #10b981;
            border-radius: 50%;
            margin-right: 8px;
            vertical-align: middle;
        }
        
        .blue-dot {
            display: inline-block;
            width: 12px;
            height: 12px;
            background: #3b82f6;
            border-radius: 50%;
            margin-right: 8px;
            vertical-align: middle;
        }
        
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            padding: 20px;
        }
        
        .metric-item {
            display: flex;
            align-items: center;
            padding: 16px;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }
        
        .metric-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            font-size: 20px;
        }
        
        .metric-content {
            flex: 1;
        }
        
        .metric-value {
            font-size: 20px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 4px;
        }
        
        .metric-label {
            font-size: 12px;
            color: #6b7280;
            font-weight: 500;
        }
        
        /* Feedback Modal Styles */
        .modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            overflow: auto;
        }
        
        .modal-content {
            position: relative;
            background-color: #fff;
            margin: 5% auto;
            width: 80%;
            max-width: 900px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            animation: modalopen 0.4s;
        }
        
        .modal-header {
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .modal-header h3 {
            margin: 0;
            font-size: 20px;
            color: #1f2937;
        }
        
        .close-modal {
            font-size: 24px;
            font-weight: bold;
            color: #6b7280;
            cursor: pointer;
        }
        
        .close-modal:hover {
            color: #111827;
        }
        
        .modal-body {
            padding: 20px;
            max-height: 70vh;
            overflow-y: auto;
        }
        
        @keyframes modalopen {
            from {opacity: 0; transform: translateY(-30px);}
            to {opacity: 1; transform: translateY(0);}
        }
        
        .feedback-item {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background-color: #f9fafb;
        }
        
        .feedback-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .feedback-customer {
            font-weight: 600;
            color: #1f2937;
        }
        
        .feedback-rating {
            display: flex;
            color: #fbbf24;
        }
        
        .feedback-date {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 8px;
        }
        
        .feedback-message {
            padding: 10px;
            background-color: white;
            border-radius: 4px;
            border-left: 3px solid #3b82f6;
        }
        
        .feedback-email {
            font-size: 12px;
            color: #6b7280;
            font-style: italic;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }
        
        .page-item {
            margin: 0 5px;
            padding: 5px 10px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            cursor: pointer;
            color: #374151;
            background-color: #fff;
        }
        
        .page-item:hover {
            background-color: #f3f4f6;
        }
        
        .page-item.active {
            background-color: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        
        .feedback-empty {
            text-align: center;
            padding: 40px 20px;
            color: #6b7280;
        }
        
        .feedback-empty i {
            font-size: 40px;
            margin-bottom: 10px;
            color: #d1d5db;
        }
        
        .btn-primary {
            background-color: #3b82f6;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary:hover {
            background-color: #2563eb;
        }
    </style>

    <script>
        // Branch filter functionality
        document.getElementById('branch-filter').addEventListener('change', function() {
            const branchId = this.value;
            const monthFilter = document.getElementById('month-filter').value;
            
            if (branchId === 'all') {
                // Reload page without branch filter but keep month filter
                window.location.href = `owner.php${monthFilter ? '?month=' + monthFilter : ''}`;
            } else if (branchId) {
                // Apply branch filter
                const params = new URLSearchParams();
                params.set('branch', branchId);
                if (monthFilter) params.set('month', monthFilter);
                window.location.href = `owner.php?${params.toString()}`;
            }
        });

        // Month filter functionality  
        document.getElementById('month-filter').addEventListener('change', function() {
            const month = this.value;
            const branchFilter = document.getElementById('branch-filter').value;
            
            const params = new URLSearchParams();
            if (month) params.set('month', month);
            if (branchFilter && branchFilter !== 'all') params.set('branch', branchFilter);
            
            window.location.href = `owner.php${params.toString() ? '?' + params.toString() : ''}`;
        });

        // Set current filter values from URL parameters
        window.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const branchParam = urlParams.get('branch');
            const monthParam = urlParams.get('month');
            
            if (branchParam) {
                document.getElementById('branch-filter').value = branchParam;
            }
            if (monthParam) {
                document.getElementById('month-filter').value = monthParam;
            }
        });

        // Initialize Charts
        window.addEventListener('DOMContentLoaded', function() {
            // Sales Trend Chart
            const salesCtx = document.getElementById('salesTrendChart');
            if (salesCtx) {
                const salesData = <?php echo json_encode($sales_by_month); ?>;
                const currentMonth = <?php echo json_encode($month_filter); ?>;
                
                // Show message if no data
                if (salesData.length === 0) {
                    salesCtx.getContext('2d').font = '16px Arial';
                    salesCtx.getContext('2d').fillStyle = '#6b7280';
                    salesCtx.getContext('2d').textAlign = 'center';
                    salesCtx.getContext('2d').fillText('No sales data available yet', salesCtx.width/2, salesCtx.height/2);
                    return;
                }
                
                new Chart(salesCtx, {
                    type: 'line',
                    data: {
                        labels: salesData.map(item => item.month_name),
                        datasets: [{
                            label: 'Money Earned (₱)',
                            data: salesData.map(item => parseFloat(item.total_sales) || 0),
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            tension: 0.4,
                            fill: true,
                            borderWidth: 3,
                            pointBackgroundColor: '#10b981',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: 6
                        }, {
                            label: 'Number of POS Transactions',
                            data: salesData.map(item => parseInt(item.transaction_count) || 0),
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            tension: 0.4,
                            yAxisID: 'y1',
                            borderWidth: 3,
                            pointBackgroundColor: '#3b82f6',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            title: {
                                display: true,
                                text: 'How much money you earned each month',
                                font: {
                                    size: 14,
                                    weight: 'normal'
                                },
                                color: '#6b7280'
                            },
                            legend: {
                                position: 'top',
                                labels: {
                                    usePointStyle: true,
                                    padding: 20,
                                    font: {
                                        size: 12
                                    }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    title: function(context) {
                                        return 'Month: ' + context[0].label;
                                    },
                                    label: function(context) {
                                        if (context.datasetIndex === 0) {
                                            return 'Total Revenue: ₱' + context.parsed.y.toLocaleString();
                                        } else {
                                            return 'POS Transactions: ' + context.parsed.y + ' transactions';
                                        }
                                    },
                                    afterBody: function(context) {
                                        if (context[0].datasetIndex === 0) {
                                            return ['', 'Green line = Money earned', 'Blue line = POS transactions'];
                                        }
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                title: {
                                    display: true,
                                    text: 'Months',
                                    font: {
                                        size: 12,
                                        weight: 'bold'
                                    }
                                }
                            },
                            y: {
                                type: 'linear',
                                display: true,
                                position: 'left',
                                title: {
                                    display: true,
                                    text: 'Revenue (Pesos)',
                                    color: '#10b981',
                                    font: {
                                        size: 12,
                                        weight: 'bold'
                                    }
                                },
                                ticks: {
                                    callback: function(value) {
                                        return '₱' + value.toLocaleString();
                                    },
                                    color: '#10b981'
                                }
                            },
                            y1: {
                                type: 'linear',
                                display: true,
                                position: 'right',
                                title: {
                                    display: true,
                                    text: 'POS Transactions',
                                    color: '#3b82f6',
                                    font: {
                                        size: 12,
                                        weight: 'bold'
                                    }
                                },
                                ticks: {
                                    color: '#3b82f6'
                                },
                                grid: {
                                    drawOnChartArea: false,
                                }
                            }
                        }
                    }
                });
            }

            // Yearly Sales Chart
            const yearlyCtx = document.getElementById('yearlySalesChart');
            if (yearlyCtx) {
                const yearlyData = <?php echo json_encode($yearly_sales); ?>;
                
                new Chart(yearlyCtx, {
                    type: 'bar',
                    data: {
                        labels: yearlyData.map(item => item.month_name.substring(0, 3)), // Short month names
                        datasets: [{
                            label: 'Monthly Sales (₱)',
                            data: yearlyData.map(item => parseFloat(item.total_sales)),
                            backgroundColor: yearlyData.map((item, index) => {
                                // Highlight the month with highest sales
                                const maxSales = Math.max(...yearlyData.map(d => parseFloat(d.total_sales)));
                                return parseFloat(item.total_sales) === maxSales ? '#ffd700' : '#3b82f6';
                            }),
                            borderColor: '#ffffff',
                            borderWidth: 2,
                            borderRadius: 8,
                            borderSkipped: false,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            title: {
                                display: true,
                                text: 'Which month had the most sales this year?',
                                font: { size: 14, weight: 'normal' },
                                color: '#6b7280'
                            },
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    title: function(context) {
                                        return yearlyData[context[0].dataIndex].month_name + ' <?php echo date('Y'); ?>';
                                    },
                                    label: function(context) {
                                        const item = yearlyData[context.dataIndex];
                                        return [
                                            'Sales: ₱' + parseFloat(item.total_sales).toLocaleString(),
                                            'Transactions: ' + parseInt(item.transaction_count).toLocaleString()
                                        ];
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                title: { 
                                    display: true, 
                                    text: 'Months (<?php echo date('Y'); ?>)', 
                                    font: { size: 12, weight: 'bold' } 
                                }
                            },
                            y: {
                                title: { 
                                    display: true, 
                                    text: 'Sales Amount (₱)', 
                                    font: { size: 12, weight: 'bold' } 
                                },
                                ticks: {
                                    callback: function(value) { 
                                        return '₱' + value.toLocaleString(); 
                                    }
                                }
                            }
                        }
                    }
                });
            }

        });

        // Smart update functionality - only when changes occur
        let lastUpdateHash = '';
        let updateCheckInterval;
        const CHECK_INTERVAL = 5000; // Check for changes every 5 seconds
        const MAX_CHECKS = 720; // Stop after 1 hour (720 * 5 seconds)
        let checkCounter = 0;

        // Smart update system - only updates when data actually changes
        function checkForUpdates() {
            if (checkCounter >= MAX_CHECKS) {
                clearInterval(updateCheckInterval);
                console.log('Smart update monitoring stopped after 1 hour');
                return;
            }

            // Check for changes by getting a lightweight data hash
            fetch('<?php echo $_SERVER['PHP_SELF']; ?>?check_updates=1&' + new URLSearchParams(window.location.search).toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                const currentHash = data.hash;
                
                if (lastUpdateHash && lastUpdateHash !== currentHash) {
                    console.log('Data changes detected, updating dashboard...');
                    updateDashboard();
                }
                
                lastUpdateHash = currentHash;
                checkCounter++;
            })
            .catch(error => {
                console.error('Error checking for updates:', error);
            });
        }

        function updateDashboard() {
            // Get current URL parameters to maintain filters
            const urlParams = new URLSearchParams(window.location.search);
            const currentUrl = window.location.pathname + '?' + urlParams.toString();
            
            // Use fetch to get updated data
            fetch(currentUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(html => {
                // Parse the response to extract analytics data
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                
                let hasChanges = false;
                
                // Update stat cards
                const newStatCards = doc.querySelectorAll('.stat-card .stat-value');
                const currentStatCards = document.querySelectorAll('.stat-card .stat-value');
                
                newStatCards.forEach((newCard, index) => {
                    if (currentStatCards[index]) {
                        const oldValue = currentStatCards[index].textContent;
                        const newValue = newCard.textContent;
                        
                        if (oldValue !== newValue) {
                            currentStatCards[index].textContent = newValue;
                            // Add animation for updated values
                            currentStatCards[index].style.animation = 'pulse 0.5s ease-in-out';
                            setTimeout(() => {
                                currentStatCards[index].style.animation = '';
                            }, 500);
                            hasChanges = true;
                        }
                    }
                });

                // Update metrics cards
                const newMetricValues = doc.querySelectorAll('.metric-value');
                const currentMetricValues = document.querySelectorAll('.metric-value');
                
                newMetricValues.forEach((newMetric, index) => {
                    if (currentMetricValues[index]) {
                        const oldValue = currentMetricValues[index].textContent;
                        const newValue = newMetric.textContent;
                        
                        if (oldValue !== newValue) {
                            currentMetricValues[index].textContent = newValue;
                            currentMetricValues[index].style.animation = 'pulse 0.5s ease-in-out';
                            setTimeout(() => {
                                currentMetricValues[index].style.animation = '';
                            }, 500);
                            hasChanges = true;
                        }
                    }
                });

                // Update analytics charts and components
                if (hasChanges) {
                    console.log('Data changes detected, refreshing all analytics...');
                    
                    // Refresh all Chart.js instances
                    if (window.Chart && Chart.instances) {
                        Object.values(Chart.instances).forEach(chart => {
                            if (chart && typeof chart.destroy === 'function') {
                                chart.destroy();
                            }
                        });
                    }
                    
                    // Re-extract and update chart data from new HTML
                    updateAllCharts(doc);
                    
                    // Flash a subtle indicator that data was updated
                    const title = document.querySelector('h1');
                    if (title) {
                        title.style.color = '#10b981';
                        setTimeout(() => {
                            title.style.color = '';
                        }, 1000);
                    }
                    
                    console.log('All analytics updated successfully');
                }
            })
            .catch(error => {
                console.error('Error updating dashboard:', error);
            });
        }

        // Start smart update monitoring when page loads
        window.addEventListener('DOMContentLoaded', function() {
            // Initial setup and start monitoring silently
            setTimeout(() => {
                updateCheckInterval = setInterval(checkForUpdates, CHECK_INTERVAL);
                console.log('Smart updates started silently');
            }, 3000); // Start after 3 seconds
        });

        // Function to update all charts with new data
        function updateAllCharts(doc) {
            try {
                // Extract sales by month data from updated HTML
                const salesScriptContent = doc.querySelector('script:not([src])').textContent;
                const salesDataMatch = salesScriptContent.match(/var salesData = (\[.*?\]);/s);



                
                if (salesDataMatch) {
                    const newSalesData = JSON.parse(salesDataMatch[1]);
                    recreateSalesChart(newSalesData);
                }
                

                

                

                
            } catch (error) {
                console.error('Error updating charts:', error);
                // Fallback: reload the page if chart update fails
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            }
        }

        // Recreate sales trend chart
        function recreateSalesChart(salesData) {
            const salesCtx = document.getElementById('salesChart');
            if (salesCtx && salesData.length > 0) {
                new Chart(salesCtx, {
                    type: 'line',
                    data: {
                        labels: salesData.map(item => item.month_name),
                        datasets: [{
                            label: 'Money Earned (₱)',
                            data: salesData.map(item => parseFloat(item.total_sales) || 0),
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            tension: 0.4,
                            fill: true,
                            borderWidth: 3,
                            pointBackgroundColor: '#10b981',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: 6
                        }, {
                            label: 'Number of POS Transactions',
                            data: salesData.map(item => parseInt(item.transaction_count) || 0),
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            tension: 0.4,
                            fill: false,
                            borderWidth: 2,
                            pointBackgroundColor: '#3b82f6',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                labels: {
                                    usePointStyle: true,
                                    padding: 20
                                }
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false,
                                callbacks: {
                                    label: function(context) {
                                        if (context.datasetIndex === 0) {
                                            return 'Total Revenue: ₱' + context.parsed.y.toLocaleString();
                                        } else {
                                            return 'POS Transactions: ' + context.parsed.y + ' transactions';
                                        }
                                    },
                                    afterBody: function(context) {
                                        if (context[0].datasetIndex === 0) {
                                            return ['', 'Green line = Money earned', 'Blue line = POS transactions'];
                                        }
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                title: {
                                    display: true,
                                    text: 'Months'
                                }
                            },
                            y: {
                                type: 'linear',
                                display: true,
                                position: 'left',
                                title: {
                                    display: true,
                                    text: 'Revenue (₱)',
                                    color: '#10b981'
                                },
                                ticks: {
                                    color: '#10b981'
                                }
                            },
                            y1: {
                                type: 'linear',
                                display: true,
                                position: 'right',
                                title: {
                                    display: true,
                                    text: 'POS Transactions',
                                    color: '#3b82f6'
                                },
                                ticks: {
                                    color: '#3b82f6'
                                },
                                grid: {
                                    drawOnChartArea: false,
                                }
                            }
                        }
                    }
                });
            }
        }

        // Add CSS animations
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes pulse {
                0% { transform: scale(1); }
                50% { transform: scale(1.05); color: #10b981; }
                100% { transform: scale(1); }
            }
        `;
        document.head.appendChild(style);
        // Customer Feedback Modal
        const feedbackModal = document.getElementById('feedback-modal');
        const viewFeedbackBtn = document.getElementById('view-feedback-btn');
        const closeModalBtn = document.querySelector('.close-modal');
        const feedbackContainer = document.getElementById('feedback-container');
        const feedbackPagination = document.getElementById('feedback-pagination');
        const feedbackLoading = document.getElementById('feedback-loading');
        
        let currentPage = 1;
        const limit = 10;
        
        // Open feedback modal
        viewFeedbackBtn.addEventListener('click', function() {
            feedbackModal.style.display = 'block';
            loadFeedback(currentPage);
        });
        
        // Close feedback modal
        closeModalBtn.addEventListener('click', function() {
            feedbackModal.style.display = 'none';
        });
        
        // Close modal when clicking outside
        window.addEventListener('click', function(event) {
            if (event.target === feedbackModal) {
                feedbackModal.style.display = 'none';
            }
        });
        
        // Load feedback data
        function loadFeedback(page) {
            feedbackLoading.style.display = 'block';
            feedbackContainer.innerHTML = '';
            feedbackPagination.innerHTML = '';
            
            fetch(`get_feedback.php?page=${page}&limit=${limit}`)
                .then(response => response.json())
                .then(data => {
                    feedbackLoading.style.display = 'none';
                    
                    if (data.feedback.length === 0) {
                        feedbackContainer.innerHTML = `
                            <div class="feedback-empty">
                                <i class="fa-solid fa-comment-slash"></i>
                                <h3>No feedback yet</h3>
                                <p>Customers haven't provided any feedback yet.</p>
                            </div>
                        `;
                        return;
                    }
                    
                    // Display feedback items
                    data.feedback.forEach(item => {
                        const date = new Date(item.created_at);
                        const formattedDate = date.toLocaleString('en-US', { 
                            year: 'numeric', 
                            month: 'long', 
                            day: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        });
                        
                        const stars = Array(5).fill('').map((_, i) => 
                            `<i class="fa-${i < item.rating ? 'solid' : 'regular'} fa-star"></i>`
                        ).join('');
                        
                        feedbackContainer.innerHTML += `
                            <div class="feedback-item">
                                <div class="feedback-header">
                                    <div class="feedback-customer">${item.name}</div>
                                    <div class="feedback-rating">${stars}</div>
                                </div>
                                <div class="feedback-date">${formattedDate}</div>
                                <div class="feedback-message">${item.message}</div>
                                <div class="feedback-email">Email: ${item.email}</div>
                            </div>
                        `;
                    });
                    
                    // Build pagination
                    const pagination = data.pagination;
                    currentPage = pagination.current_page;
                    
                    // Previous page
                    if (pagination.current_page > 1) {
                        feedbackPagination.innerHTML += `
                            <div class="page-item" data-page="${pagination.current_page - 1}">
                                <i class="fa-solid fa-chevron-left"></i>
                            </div>
                        `;
                    }
                    
                    // Page numbers
                    for (let i = 1; i <= pagination.pages; i++) {
                        if (
                            i === 1 || 
                            i === pagination.pages || 
                            (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)
                        ) {
                            feedbackPagination.innerHTML += `
                                <div class="page-item ${i === pagination.current_page ? 'active' : ''}" data-page="${i}">
                                    ${i}
                                </div>
                            `;
                        } else if (
                            (i === pagination.current_page - 3 && i > 1) || 
                            (i === pagination.current_page + 3 && i < pagination.pages)
                        ) {
                            feedbackPagination.innerHTML += `<div class="page-item">...</div>`;
                        }
                    }
                    
                    // Next page
                    if (pagination.current_page < pagination.pages) {
                        feedbackPagination.innerHTML += `
                            <div class="page-item" data-page="${pagination.current_page + 1}">
                                <i class="fa-solid fa-chevron-right"></i>
                            </div>
                        `;
                    }
                    
                    // Add event listeners for pagination
                    document.querySelectorAll('.page-item[data-page]').forEach(item => {
                        item.addEventListener('click', function() {
                            const page = parseInt(this.getAttribute('data-page'));
                            loadFeedback(page);
                        });
                    });
                })
                .catch(error => {
                    feedbackLoading.style.display = 'none';
                    feedbackContainer.innerHTML = `
                        <div class="feedback-empty">
                            <i class="fa-solid fa-exclamation-circle"></i>
                            <h3>Error loading feedback</h3>
                            <p>There was a problem loading the feedback data. Please try again.</p>
                        </div>
                    `;
                    console.error('Error loading feedback:', error);
                });
        }
    </script>
</body>
</html>
