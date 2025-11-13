<?php
session_start();
include '../config/database.php';

// Check if logged in as owner
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'owner') {
    header("Location: ../authentication/login.php");
    exit();
}

// Handle search and filters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$branch_filter = isset($_GET['branch']) ? $_GET['branch'] : '';
$stock_filter = isset($_GET['stock']) ? $_GET['stock'] : '';

// Build query with filters
$where_conditions = [];
$params = [];
$types = '';

if (!empty($search)) {
    $where_conditions[] = "(p.product_name LIKE ? OR p.product_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ss';
}

if (!empty($category_filter)) {
    $where_conditions[] = "p.category = ?";
    $params[] = $category_filter;
    $types .= 's';
}

if (!empty($status_filter)) {
    $where_conditions[] = "p.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($stock_filter)) {
    if (!empty($branch_filter)) {
        // Filter by branch-specific stock
        switch ($stock_filter) {
            case 'low':
                $where_conditions[] = "ps.stock_quantity <= 10";
                break;
            case 'medium':
                $where_conditions[] = "ps.stock_quantity > 10 AND ps.stock_quantity <= 50";
                break;
            case 'high':
                $where_conditions[] = "ps.stock_quantity > 50";
                break;
            case 'out_of_stock':
                $where_conditions[] = "ps.stock_quantity = 0";
                break;
        }
    } else {
        // Store stock filter for HAVING clause since we can't use aggregates in WHERE
        $stock_having_condition = "";
        switch ($stock_filter) {
            case 'low':
                $stock_having_condition = "HAVING COALESCE(SUM(ps.stock_quantity), 0) <= 10";
                break;
            case 'medium':
                $stock_having_condition = "HAVING COALESCE(SUM(ps.stock_quantity), 0) > 10 AND COALESCE(SUM(ps.stock_quantity), 0) <= 50";
                break;
            case 'high':
                $stock_having_condition = "HAVING COALESCE(SUM(ps.stock_quantity), 0) > 50";
                break;
            case 'out_of_stock':
                $stock_having_condition = "HAVING COALESCE(SUM(ps.stock_quantity), 0) = 0";
                break;
        }
        // We'll append this to the query later after GROUP BY
        $_SESSION['stock_having_condition'] = $stock_having_condition;
    }
}

if (!empty($branch_filter)) {
    $where_conditions[] = "ps.branches_id = ?";
    $params[] = $branch_filter;
    $types .= 'i';
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get products with REAL stock information from branches
if (!empty($branch_filter)) {
    // Show stock for specific branch only
    $query = "SELECT DISTINCT p.*, 
              CASE WHEN p.expiry_date < CURDATE() THEN 'expired'
                   WHEN p.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'expiring_soon'
                   ELSE 'normal' END as expiry_status,
              COALESCE(ps.stock_quantity, 0) as branch_stock,
              b.name as branch_name
              FROM products p 
              LEFT JOIN product_stock ps ON p.id = ps.product_id
              LEFT JOIN branches b ON ps.branches_id = b.id
              " . $where_clause . " 
              ORDER BY p.product_name";
} else {
    // Show combined stock from all branches
    $query = "SELECT p.*, 
              CASE WHEN p.expiry_date < CURDATE() THEN 'expired'
                   WHEN p.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'expiring_soon'
                   ELSE 'normal' END as expiry_status,
              COALESCE(SUM(ps.stock_quantity), 0) as total_stock
              FROM products p 
              LEFT JOIN product_stock ps ON p.id = ps.product_id
              " . $where_clause . " 
              GROUP BY p.id";
              
    // Add HAVING clause for stock filters if it exists
    if (!empty($_SESSION['stock_having_condition'])) {
        $query .= " " . $_SESSION['stock_having_condition'];
        // Clear the session variable to avoid issues with future queries
        unset($_SESSION['stock_having_condition']);
    }
    
    $query .= " ORDER BY p.product_name";
}

$stmt = $conn->prepare($query);
if ($stmt === false) {
    // Handle prepare error
    die("Prepare failed: " . $conn->error . " Query: " . $query);
}

if (!empty($params) && !empty($types)) {
    $stmt->bind_param($types, ...$params);
}

if (!$stmt->execute()) {
    // Handle execute error
    die("Execute failed: " . $stmt->error);
}
$products_result = $stmt->get_result();

// Get main categories (predefined list to ensure all categories are available)
$categories = [
    'Medicines',
    'Milk', 
    'Baby & Kids',
    'Medical Supplies',
    'Personal Care',
    'Sexual Wellness'
];

// Get branches for filter
$branches_result = $conn->query("SELECT id, name FROM branches ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - PharmaCare</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../assets/favicon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon-16x16.png">
    <link rel="shortcut icon" href="../assets/favicon.ico">
    
    <link rel="stylesheet" href="../assets/owner-style.css">
    <link rel="stylesheet" href="../assets/product-list.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .sort-form {
            display: inline-block;
        }
        
        .professional-search-container {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .marketplace-sort-select {
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            background: white;
            font-size: 14px;
            color: #374151;
            cursor: pointer;
            min-width: 180px;
            transition: all 0.2s ease;
        }
        
        .marketplace-sort-select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
        }
        
        .marketplace-sort-select:hover {
            border-color: #9ca3af;
        }
        
        .marketplace-header-title {
            font-weight: 600;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .marketplace-header-sort {
            display: flex;
            gap: 15px;
        }
        
        .clear-filter-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            text-decoration: none;
            font-size: 12px;
            font-weight: bold;
            transition: all 0.2s ease;
        }
        
        .clear-filter-btn:hover {
            background: #dc2626;
            transform: scale(1.1);
        }
        
        /* Additional styles for inventory display */
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-discontinued {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .stock-low {
            color: #dc3545 !important;
            font-weight: 600;
        }
        
        .stock-medium {
            color: #ffc107 !important;
            font-weight: 600;
        }
        
        .stock-good {
            color: #28a745 !important;
            font-weight: 600;
        }
        
        .expiry-normal {
            color: #28a745;
        }
        
        .expiry-expiring-soon {
            color: #ffc107;
            font-weight: 600;
        }
        
        .expiry-expired {
            color: #dc3545;
            font-weight: 600;
        }
        
        /* Full width layout without sidebar */
        .full-width-container {
            min-height: 100vh;
            background-color: #f5f5f5;
        }
        
        .full-width-content {
            width: 100%;
            min-height: 100vh;
        }
        
        .full-width-content .main-header {
            background: white;
            padding: 20px;
            border-bottom: 1px solid #e5e5e5;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        /* Professional Back Button */
        .professional-back-btn {
            position: absolute;
            left: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: #fff;
            border: 1px solid #d9d9d9;
            border-radius: 6px;
            color: #595959;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
            cursor: pointer;
            font-family: inherit;
        }
        
        .professional-back-btn:hover {
            background: #fafafa;
            border-color: #008080;
            color: #008080;
        }
        
        /* Header Search Styles */
        .header-search-section {
            max-width: 500px;
            width: 100%;
        }
        
        .header-search-form {
            display: flex;
            align-items: center;
            width: 100%;
        }
        
        .header-search-container {
            display: flex;
            align-items: center;
            background: #fff;
            border: 2px solid #d9d9d9;
            border-radius: 8px;
            overflow: hidden;
            width: 100%;
            transition: border-color 0.2s ease;
        }
        
        .header-search-container:focus-within {
            border-color: #008080;
            box-shadow: 0 0 0 2px rgba(0, 128, 128, 0.1);
        }
        
        .header-search-icon {
            padding: 0 12px;
            color: #8c8c8c;
        }
        
        .header-search-input {
            flex: 1;
            border: none;
            outline: none;
            padding: 12px 0;
            font-size: 14px;
            color: #262626;
        }
        
        .header-search-input::placeholder {
            color: #bfbfbf;
        }
        
        .header-search-btn {
            background: #008080;
            border: none;
            padding: 12px 16px;
            cursor: pointer;
            transition: background-color 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .header-search-btn:hover {
            background: #006666;
        }
        
        .full-width-content .marketplace-wrapper {
            max-width: none;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        
        .full-width-content .marketplace-topbar {
            margin: 0;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="full-width-container">
        <!-- Main Content -->
        <main class="full-width-content">
            <header class="main-header">
                <!-- Back Button -->
                <a href="owner.php" class="professional-back-btn">
                    <svg class="professional-back-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 12H5"/>
                        <path d="M12 19l-7-7 7-7"/>
                    </svg>
                    <span class="professional-back-text">Back</span>
                </a>
                
                <!-- Search Bar in Header -->
                <div class="header-search-section">
                    <form method="GET" class="header-search-form">
                        <div class="header-search-container">
                            <svg class="header-search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"/>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            </svg>
                            <input type="text" name="search" class="header-search-input" placeholder="Search for products..." value="<?= htmlspecialchars($search) ?>">
                            
                            <input type="hidden" name="category" value="<?= htmlspecialchars($category_filter) ?>">
                            <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
                            <input type="hidden" name="branch" value="<?= htmlspecialchars($branch_filter) ?>">
                            <input type="hidden" name="stock" value="<?= htmlspecialchars($stock_filter) ?>">
                            <button type="submit" class="header-search-btn">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="11" cy="11" r="8"/>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                </svg>
                            </button>
                        </div>
                    </form>
                </div>
            </header>

            <div class="marketplace-wrapper">

                <div class="marketplace-main">
                    <main class="marketplace-content">
                        <div class="marketplace-header-row">
                            <div class="marketplace-header-title">
                                <?php if ($category_filter): ?>
                                    <?= htmlspecialchars(ucfirst($category_filter)) ?> Products (<?= $products_result->num_rows ?>)
                                <?php else: ?>
                                    All Products (<?= $products_result->num_rows ?>)
                                <?php endif; ?>
                            </div>
                            <div class="marketplace-header-sort">
                                <form method="GET" class="sort-form">
                                    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                    <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
                                    <input type="hidden" name="branch" value="<?= htmlspecialchars($branch_filter) ?>">
                                    <input type="hidden" name="stock" value="<?= htmlspecialchars($stock_filter) ?>">
                                    <select class="marketplace-sort-select" name="category" onchange="this.form.submit()">
                                        <option value="">All Categories</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= htmlspecialchars($cat) ?>" <?= $category_filter === $cat ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($cat) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                                
                                <form method="GET" class="sort-form">
                                    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                    <input type="hidden" name="category" value="<?= htmlspecialchars($category_filter) ?>">
                                    <input type="hidden" name="branch" value="<?= htmlspecialchars($branch_filter) ?>">
                                    <select class="marketplace-sort-select" name="status" onchange="this.form.submit()">
                                        <option value="">All Products</option>
                                        <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active Products</option>
                                        <option value="discontinued" <?= $status_filter === 'discontinued' ? 'selected' : '' ?>>Discontinued Products</option>
                                    </select>
                                </form>
                                
                                <form method="GET" class="sort-form">
                                    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                    <input type="hidden" name="category" value="<?= htmlspecialchars($category_filter) ?>">
                                    <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
                                    <input type="hidden" name="branch" value="<?= htmlspecialchars($branch_filter) ?>">
                                    <select class="marketplace-sort-select" name="stock" onchange="this.form.submit()">
                                        <option value="">All Stock Levels</option>
                                        <option value="out_of_stock" <?= $stock_filter === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock (0)</option>
                                        <option value="low" <?= $stock_filter === 'low' ? 'selected' : '' ?>>Low Stock (1-10)</option>
                                        <option value="medium" <?= $stock_filter === 'medium' ? 'selected' : '' ?>>Medium Stock (11-50)</option>
                                        <option value="high" <?= $stock_filter === 'high' ? 'selected' : '' ?>>High Stock (50+)</option>
                                    </select>
                                </form>
                                
                                <form method="GET" class="sort-form">
                                    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                    <input type="hidden" name="category" value="<?= htmlspecialchars($category_filter) ?>">
                                    <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
                                    <input type="hidden" name="stock" value="<?= htmlspecialchars($stock_filter) ?>">
                                    <select class="marketplace-sort-select" name="branch" onchange="this.form.submit()">
                                        <option value="">All Branches</option>
                                        <?php 
                                        // Reset the result pointer to get branches again
                                        $branches_result = $conn->query("SELECT id, name FROM branches ORDER BY name");
                                        while ($branch = $branches_result->fetch_assoc()): ?>
                                            <option value="<?= htmlspecialchars($branch['id']) ?>" <?= $branch_filter == $branch['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($branch['name']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </form>
                            </div>
                        </div>

                        <!-- Products Grid -->
                        <div class="product-grid">
                            <?php if ($products_result->num_rows > 0): ?>
                                <?php while ($product = $products_result->fetch_assoc()): ?>
                                    <div class="new-product-card">
                                        <div class="new-product-image-container">
                                            <?php 
                                                // Use path as stored in database (consistent with update product)
                                                $image_src = $product['image_path'] ?? '../assets/default-product.png';
                                            ?>
                                            <img src="<?= htmlspecialchars($image_src) ?>" class="new-product-image" alt="<?= htmlspecialchars($product['product_name']) ?>">
                                        </div>
                                        <div class="new-product-content">
                                            <div class="new-product-title" title="<?= htmlspecialchars($product['product_name']) ?>">
                                                <?= htmlspecialchars($product['product_name']) ?>
                                                <?php if (isset($product['status']) && $product['status'] == 'discontinued'): ?>
                                                    <span style="background-color: #ff9800; color: white; font-size: 11px; padding: 2px 6px; border-radius: 4px; margin-left: 5px;">DISCONTINUED</span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="new-product-price-section">
                                                <div class="new-product-price">₱<?= number_format($product['price'], 2) ?></div>
                                            </div>

                                            <div class="new-product-stock">
                                                <div class="stock-item">
                                                    <span class="branch-name">
                                                        <?php if (!empty($branch_filter)): ?>
                                                            <?= htmlspecialchars($product['branch_name'] ?? 'Branch') ?> Stock:
                                                        <?php else: ?>
                                                            Total Stock:
                                                        <?php endif; ?>
                                                    </span>
                                                    <span class="stock-count 
                                                        <?php 
                                                        // Show stock based on filter selection
                                                        if (!empty($branch_filter)) {
                                                            $stock = isset($product['branch_stock']) ? $product['branch_stock'] : 0;
                                                        } else {
                                                            $stock = isset($product['total_stock']) ? $product['total_stock'] : 0;
                                                        }
                                                        
                                                        if ($stock <= 0) echo 'stock-low';
                                                        elseif ($stock <= 10) echo 'stock-low';
                                                        elseif ($stock <= 50) echo 'stock-medium';
                                                        else echo 'stock-good';
                                                        ?>">
                                                        <?= number_format($stock) ?>
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="new-product-location">
                                                <?php 
                                                echo 'Category: ' . htmlspecialchars($product['category'] ?: 'N/A');
                                                ?>
                                                <br>
                                                <span class="expiry-<?= $product['expiry_status'] ?>">
                                                    Expires: <?= date('M d, Y', strtotime($product['expiry_date'])) ?>
                                                    <?php if ($product['expiry_status'] == 'expired'): ?>
                                                        (EXPIRED)
                                                    <?php elseif ($product['expiry_status'] == 'expiring_soon'): ?>
                                                        (EXPIRING SOON)
                                                    <?php endif; ?>
                                                </span>
                                                <br>
                                                Prescription Required: <?= $product['requires_prescription'] ? 'Yes' : 'No' ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="custom-alert custom-alert-info">No products found.</div>
                            <?php endif; ?>
                        </div>
                    </main>
                </div>
            </div>
        </main>
    </div>
</body>
</html>