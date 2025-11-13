<?php
session_start();
include('../config/database.php');

// Undo logic
if (isset($_GET['undo']) && isset($_SESSION['undo_product'])) {
    $p = $_SESSION['undo_product'];
    // Restore product
    $stmt = $conn->prepare("INSERT INTO products (id, product_name, product_code, category, type, description, expiry_date, price, stock_quantity, image_path, requires_prescription) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "issssssdisi",
        $p['id'], $p['product_name'], $p['product_code'], $p['category'], $p['type'], $p['description'], $p['expiry_date'], $p['price'], $p['stock_quantity'], $p['image_path'], $p['requires_prescription']
    );
    $stmt->execute();
    unset($_SESSION['undo_product']);
    header("Location: productlist.php?restored=1");
    exit;
}

$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'name_asc';
$category = $_GET['category'] ?? '';
$sub_category = $_GET['sub_category'] ?? '';
$sub_sub_category = $_GET['sub_sub_category'] ?? '';
$status_filter = $_GET['status'] ?? 'all'; // New filter for product status

// Add pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20; // Show 20 products per page
$offset = ($page - 1) * $limit;

// Define sorting options
$sortOptions = [
    'name_asc' => ['field' => 'product_name', 'direction' => 'ASC', 'label' => 'Name (A-Z)'],
    'name_desc' => ['field' => 'product_name', 'direction' => 'DESC', 'label' => 'Name (Z-A)'],
    'price_asc' => ['field' => 'price', 'direction' => 'ASC', 'label' => 'Price (Low to High)'],
    'price_desc' => ['field' => 'price', 'direction' => 'DESC', 'label' => 'Price (High to Low)'],
    'stock_desc' => ['field' => 'stock_quantity', 'direction' => 'DESC', 'label' => 'Stock (High to Low)'],
    'date_desc' => ['field' => 'id', 'direction' => 'DESC', 'label' => 'Recently Added']
];

// Define status options
$statusOptions = [
    'all' => 'All Products',
    'active' => 'Active Products',
    'discontinued' => 'Discontinued Products'
];

// Get main categories dynamically from database
$categories = [];
$cat_query = $conn->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category");
while ($cat_row = $cat_query->fetch_assoc()) {
    $categories[] = $cat_row['category'];
}

// Get available sub-categories dynamically based on selected category
$sub_categories = [];
if ($category) {
    $sub_cat_query = $conn->prepare("SELECT DISTINCT sub_category FROM products WHERE category = ? AND sub_category IS NOT NULL AND sub_category != '' ORDER BY sub_category");
    $sub_cat_query->bind_param("s", $category);
    $sub_cat_query->execute();
    $sub_cat_result = $sub_cat_query->get_result();
    while ($sub_cat_row = $sub_cat_result->fetch_assoc()) {
        $sub_categories[] = $sub_cat_row['sub_category'];
    }
}

// Get available sub-sub-categories dynamically based on selected category and sub-category
$sub_sub_categories = [];
if ($category && $sub_category) {
    $sub_sub_cat_query = $conn->prepare("SELECT DISTINCT sub_sub_category FROM products WHERE category = ? AND sub_category = ? AND sub_sub_category IS NOT NULL AND sub_sub_category != '' ORDER BY sub_sub_category");
    $sub_sub_cat_query->bind_param("ss", $category, $sub_category);
    $sub_sub_cat_query->execute();
    $sub_sub_cat_result = $sub_sub_cat_query->get_result();
    while ($sub_sub_cat_row = $sub_sub_cat_result->fetch_assoc()) {
        $sub_sub_categories[] = $sub_sub_cat_row['sub_sub_category'];
    }
}

// Get sort field and direction
$currentSort = $sortOptions[$sort] ?? $sortOptions['name_asc'];
$orderBy = "ORDER BY p.{$currentSort['field']} {$currentSort['direction']}";

// Build WHERE conditions
$whereConditions = [];
$params = [];
$types = '';

if ($search) {
    $whereConditions[] = "product_name LIKE ?";
    $params[] = "%$search%";
    $types .= 's';
}

if ($category) {
    $whereConditions[] = "category = ?";
    $params[] = $category;
    $types .= 's';
}

if ($sub_category) {
    $whereConditions[] = "sub_category = ?";
    $params[] = $sub_category;
    $types .= 's';
}

if ($sub_sub_category) {
    $whereConditions[] = "sub_sub_category = ?";
    $params[] = $sub_sub_category;
    $types .= 's';
}

// Filter by status if not showing all
if ($status_filter == 'active') {
    $whereConditions[] = "(status = 'active' OR status IS NULL)";
} else if ($status_filter == 'discontinued') {
    $whereConditions[] = "status = 'discontinued'";
}

$whereClause = count($whereConditions) > 0 ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get all branches dynamically with address
$branches_query = $conn->query("SELECT id, name, address FROM branches ORDER BY name");
$branches = [];
while ($branch = $branches_query->fetch_assoc()) {
    $branches[] = $branch;
}

// Count total products for pagination
$count_sql = "SELECT COUNT(*) as total FROM products p $whereClause";
if (count($params) > 0) {
    $count_stmt = $conn->prepare($count_sql);
    $count_stmt->bind_param($types, ...$params);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
} else {
    $count_result = $conn->query($count_sql);
}
$total_products = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_products / $limit);

// Get products with pagination
$sql = "SELECT p.* FROM products p $whereClause $orderBy LIMIT $limit OFFSET $offset";

if (count($params) > 0) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}

if ($result === false) {
    die('SQL Error: ' . $conn->error);
}

// Collect product rows for grid and modals
$productRows = [];
$product_ids = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $productRows[] = $row;
        $product_ids[] = $row['id'];
    }
}

// Optimize: Get all stock data in one query instead of individual queries per product
$stock_data = [];
if (!empty($product_ids)) {
    $ids_placeholder = implode(',', array_fill(0, count($product_ids), '?'));
    $stock_sql = "SELECT product_id, branches_id, stock_quantity, b.name as branch_name, b.address as branch_address 
                  FROM product_stock ps 
                  JOIN branches b ON ps.branches_id = b.id 
                  WHERE product_id IN ($ids_placeholder)
                  ORDER BY b.name";
    
    $stock_stmt = $conn->prepare($stock_sql);
    $stock_stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
    $stock_stmt->execute();
    $stock_result = $stock_stmt->get_result();
    
    while ($stock_row = $stock_result->fetch_assoc()) {
        $stock_data[$stock_row['product_id']][$stock_row['branches_id']] = $stock_row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Product List</title>
    <link rel="stylesheet" href="../assets/product-list.css">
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
        
        .filter-container {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .marketplace-sort-select {
            transition: all 0.3s ease;
        }
        
        .marketplace-sort-select:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .filter-loading {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #666;
            font-size: 14px;
        }
        
        .filter-loading i {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .filter-clear-all {
            background: #f87171;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.2s ease;
        }
        
        .filter-clear-all:hover {
            background: #ef4444;
            transform: translateY(-1px);
        }
        
        /* Stock Display Improvements */
        .new-product-stock {
            margin: 12px 0;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 6px;
            border-left: 4px solid #dee2e6;
        }
        
        .stock-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 4px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .stock-item:last-of-type {
            border-bottom: none;
        }
        
        .branch-name {
            font-weight: 500;
            color: #495057;
            font-size: 13px;
        }
        
        .stock-count {
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
        }
        
        .stock-count.stock-out {
            color: #dc3545;
            font-weight: 700;
        }
        
        .stock-count.stock-low {
            color: #fd7e14;
            font-weight: 700;
        }
        
        .stock-count.stock-good {
            color: #198754;
        }
        
        .stock-summary {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 2px solid #dee2e6;
            text-align: center;
        }
        
        .stock-summary strong {
            color: #495057;
            font-size: 14px;
        }
        
        .stock-alert {
            background: #fff3cd;
            color: #856404;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .stock-alert i {
            color: #fd7e14;
        }
        
        /* Add stock management button */
        .stock-management-btn {
            background: #17a2b8;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
            margin-top: 6px;
            width: 100%;
            transition: all 0.2s ease;
        }
        
        .stock-management-btn:hover {
            background: #138496;
            transform: translateY(-1px);
        }
        
        .filter-container {
            display: flex; 
            gap: 10px; 
            flex-wrap: wrap; 
            align-items: center;
        }
        
        @media (max-width: 768px) {
            .filter-container {
                gap: 8px;
            }
            
            .marketplace-sort-select {
                min-width: 150px;
                font-size: 13px;
                padding: 6px 10px;
            }
        }
        
        .sub-filter-select {
            background-color: #f8f9fa;
            border-color: #6c757d;
        }
        
        .sub-sub-filter-select {
            background-color: #e9ecef;
            border-color: #495057;
        }

        /* Pagination Styles */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-top: 1px solid #e5e7eb;
            margin-top: 20px;
        }

        .pagination-info {
            font-size: 14px;
            color: #6b7280;
            font-weight: 500;
        }

        .pagination-controls {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .pagination-btn {
            padding: 8px 12px;
            background: white;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            text-decoration: none;
            color: #374151;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
            min-width: 40px;
            text-align: center;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .pagination-btn:hover {
            background: #f3f4f6;
            border-color: #9ca3af;
            color: #111827;
            text-decoration: none;
            transform: translateY(-1px);
        }

        .pagination-btn.active {
            background: #3b82f6;
            border-color: #3b82f6;
            color: white;
            font-weight: 600;
        }

        .pagination-btn.active:hover {
            background: #2563eb;
            border-color: #2563eb;
            transform: none;
        }

        .pagination-prev, .pagination-next {
            font-weight: 600;
            padding: 8px 16px;
        }

        .pagination-ellipsis {
            padding: 8px 4px;
            color: #9ca3af;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .pagination-container {
                flex-direction: column;
                gap: 12px;
            }

            .pagination-controls {
                overflow-x: auto;
                max-width: 100%;
                padding: 0 10px;
            }

            .pagination-btn {
                font-size: 13px;
                padding: 6px 10px;
                min-width: 35px;
            }

            .pagination-prev, .pagination-next {
                padding: 6px 12px;
            }
        }

        /* Loading Indicator */
        .page-loading {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.8);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .loading-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
        }

        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f4f6;
            border-top: 4px solid #3b82f6;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        .loading-text {
            font-size: 16px;
            color: #374151;
            font-weight: 500;
        }
    </style>
</head>
<body>

<!-- Loading Indicator -->
<div id="pageLoading" class="page-loading">
    <div class="loading-content">
        <div class="loading-spinner"></div>
        <div class="loading-text">Loading products...</div>
    </div>
</div>

<div class="marketplace-wrapper">
    <!-- Top Bar -->
    <div class="marketplace-topbar">
        <a href="branch_manager.php" class="professional-back-btn">
            <svg class="professional-back-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 12H5"/>
                <path d="M12 19l-7-7 7-7"/>
            </svg>
            <span class="professional-back-text">Back</span>
        </a>
        
        <form method="GET" class="professional-search-form">
            <div class="professional-search-container">
                <svg class="professional-search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"/>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input type="text" name="search" class="professional-search-input" placeholder="Search for products..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                
                <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
                <?php if ($category): ?>
                    <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
                <?php endif; ?>
                <?php if ($sub_category): ?>
                    <input type="hidden" name="sub_category" value="<?= htmlspecialchars($sub_category) ?>">
                <?php endif; ?>
                <?php if ($sub_sub_category): ?>
                    <input type="hidden" name="sub_sub_category" value="<?= htmlspecialchars($sub_sub_category) ?>">
                <?php endif; ?>
                <?php if ($status_filter !== 'all'): ?>
                    <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
                <?php endif; ?>
                <button type="submit" class="professional-search-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                </button>
            </div>
        </form>
    </div>

    <div class="marketplace-main">
        <main class="marketplace-content">
            <div class="marketplace-header-row">
                <div class="marketplace-header-title">
                    <?php if ($sub_sub_category): ?>
                        <?= htmlspecialchars(ucfirst($category)) ?> > <?= htmlspecialchars(ucfirst($sub_category)) ?> > <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $sub_sub_category))) ?> Products (<?= $total_products ?> total, showing <?= count($productRows) ?>)
                    <?php elseif ($sub_category): ?>
                        <?= htmlspecialchars(ucfirst($category)) ?> > <?= htmlspecialchars(ucfirst($sub_category)) ?> Products (<?= $total_products ?> total, showing <?= count($productRows) ?>)
                    <?php elseif ($category): ?>
                        <?= htmlspecialchars(ucfirst($category)) ?> Products (<?= $total_products ?> total, showing <?= count($productRows) ?>)
                    <?php else: ?>
                        All Products (<?= $total_products ?> total, showing <?= count($productRows) ?>)
                    <?php endif; ?>
                </div>
                <div class="marketplace-header-sort">
                    <form method="GET" class="sort-form" id="filterForm">
                        <!-- Hidden input to preserve search -->
                        <?php if ($search): ?>
                            <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                        <?php endif; ?>
                        
                        <div class="filter-container">
                            <!-- Type Filter -->
                            <select class="marketplace-sort-select" name="category" onchange="this.form.submit()">
                                <option value="">All Types</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                                        <?= htmlspecialchars(ucfirst($cat)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            
                            <!-- Section Filter -->
                            <?php if (!empty($sub_categories)): ?>
                                <select class="marketplace-sort-select sub-filter-select" name="sub_category" onchange="this.form.submit()">
                                    <option value="">All Sections</option>
                                    <?php foreach ($sub_categories as $sub_cat): ?>
                                        <option value="<?= htmlspecialchars($sub_cat) ?>" <?= $sub_category === $sub_cat ? 'selected' : '' ?>>
                                            <?= htmlspecialchars(ucfirst($sub_cat)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                            
                            <!-- Item Filter -->
                            <?php if (!empty($sub_sub_categories)): ?>
                                <select class="marketplace-sort-select sub-sub-filter-select" name="sub_sub_category" onchange="this.form.submit()">
                                    <option value="">All Items</option>
                                    <?php foreach ($sub_sub_categories as $sub_sub_cat): ?>
                                        <option value="<?= htmlspecialchars($sub_sub_cat) ?>" <?= $sub_sub_category === $sub_sub_cat ? 'selected' : '' ?>>
                                            <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $sub_sub_cat))) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                            
                            <!-- Status Filter -->
                            <select class="marketplace-sort-select" name="status" onchange="this.form.submit()">
                                <?php foreach ($statusOptions as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= $status_filter === $value ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            
                            <!-- Sort Filter -->
                            <select class="marketplace-sort-select" name="sort" onchange="this.form.submit()">
                                <?php foreach ($sortOptions as $value => $option): ?>
                                    <option value="<?= $value ?>" <?= $sort === $value ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($option['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            
                            <!-- Clear All Filters Button -->
                            <?php if ($category || $sub_category || $sub_sub_category || $status_filter !== 'all' || $search): ?>
                                <button type="button" class="filter-clear-all" onclick="clearAllFilters()">
                                    <i class="fas fa-times"></i> Clear All
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Undo message -->
            <?php if (isset($_SESSION['undo_product']) && isset($_GET['deleted'])): ?>
                <div class="custom-alert custom-alert-warning">
                    Product deleted. <a href="?undo=1" class="custom-btn custom-btn-success">Undo</a>
                </div>
            <?php elseif (isset($_GET['restored'])): ?>
                <div class="custom-alert custom-alert-success">Product restored!</div>
            <?php elseif (isset($_GET['discontinued'])): ?>
                <div class="custom-alert custom-alert-info">
                    <strong>Notice:</strong> "<?= htmlspecialchars($_GET['name'] ?? 'Product') ?>" has been marked as discontinued.
                </div>
            <?php elseif (isset($_GET['reactivated'])): ?>
                <div class="custom-alert custom-alert-success">
                    <strong>Success:</strong> "<?= htmlspecialchars($_GET['name'] ?? 'Product') ?>" has been reactivated and is now available for sale.
                </div>
            <?php endif; ?>
            
            <!-- Error message -->
            <?php if (isset($_GET['error'])): ?>
                <div class="custom-alert custom-alert-danger">
                    <strong>Error:</strong> <?= htmlspecialchars($_GET['error']) ?>
                </div>
            <?php endif; ?>

            <!-- Products Grid -->
            <div class="product-grid">
                <?php if (count($productRows) > 0): ?>
                    <?php foreach($productRows as $row): ?>
                        <div class="new-product-card">
                            <div class="new-product-image-container">
                                <?php 
                                    // Handle image path properly (same as update product)
                                    if (!empty($row['image_path'])) {
                                        $image_src = $row['image_path']; // Use path as stored in database
                                    } else {
                                        $image_src = '../assets/default-product.png'; // Default fallback
                                    }
                                ?>
                                <img src="<?= htmlspecialchars($image_src) ?>" class="new-product-image" alt="<?= htmlspecialchars($row['product_name']) ?>">
                            </div>
                            <div class="new-product-content">
                                <div class="new-product-title" title="<?= htmlspecialchars($row['product_name']) ?>">
                                    <?= htmlspecialchars($row['product_name']) ?>
                                    <?php if (isset($row['status']) && $row['status'] == 'discontinued'): ?>
                                        <span style="background-color: #ff9800; color: white; font-size: 11px; padding: 2px 6px; border-radius: 4px; margin-left: 5px;">DISCONTINUED</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="new-product-price-section">
                                    <div class="new-product-price">₱<?= number_format($row['price'], 2) ?></div>
                                </div>

                                <div class="new-product-stock">
                                    <?php 
                                    // Get stock for each branch from optimized data
                                    $total_stock = 0;
                                    $low_stock_branches = [];
                                    
                                    foreach ($branches as $branch): 
                                        $stock = 0;
                                        if (isset($stock_data[$row['id']][$branch['id']])) {
                                            $stock = $stock_data[$row['id']][$branch['id']]['stock_quantity'] ?? 0;
                                        }
                                        
                                        $total_stock += $stock;
                                        
                                        // Check for low stock (less than 10 units)
                                        if ($stock < 10) {
                                            $low_stock_branches[] = $branch['name'];
                                        }
                                        
                                        // Determine stock status color
                                        $stock_class = '';
                                        if ($stock == 0) {
                                            $stock_class = 'stock-out';
                                        } elseif ($stock < 10) {
                                            $stock_class = 'stock-low';
                                        } elseif ($stock >= 50) {
                                            $stock_class = 'stock-good';
                                        }
                                    ?>
                                    <div class="stock-item">
                                        <span class="branch-name"><?= htmlspecialchars($branch['address'] ?? $branch['name']) ?>:</span>
                                        <span class="stock-count <?= $stock_class ?>" title="<?= $stock == 0 ? 'Out of Stock' : ($stock < 10 ? 'Low Stock' : 'In Stock') ?>">
                                            <?= number_format($stock) ?>
                                            <?php if ($stock == 0): ?>
                                                <i class="fas fa-exclamation-triangle" style="color: #dc3545; margin-left: 4px;"></i>
                                            <?php elseif ($stock < 10): ?>
                                                <i class="fas fa-exclamation-circle" style="color: #fd7e14; margin-left: 4px;"></i>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <?php endforeach; ?>
                                    
                                    <!-- Total stock summary -->
                                    <div class="stock-summary">
                                        <strong>Total: <?= number_format($total_stock) ?> units</strong>
                                        <?php if (!empty($low_stock_branches)): ?>
                                            <div class="stock-alert">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                Low stock in: <?= implode(', ', $low_stock_branches) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="new-product-location">
                                    <?php 
                                    $categoryPath = [];
                                    if (!empty($row['category'])) $categoryPath[] = $row['category'];
                                    if (!empty($row['sub_category'])) $categoryPath[] = $row['sub_category'];
                                    if (!empty($row['sub_sub_category'])) $categoryPath[] = $row['sub_sub_category'];
                                    echo htmlspecialchars(implode(' > ', $categoryPath) ?: 'N/A');
                                    ?>
                                </div>

                                <div class="new-product-actions">
                                    <a href="update_product.php?id=<?= $row['id'] ?>" class="new-btn new-btn-update">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                            <path d="m18.5 2.5 3 3L21 6l-6 6-3-3L18.5 2.5z"/>
                                        </svg>
                                        Update
                                    </a>
                                    <?php if (isset($row['status']) && $row['status'] == 'discontinued'): ?>
                                        <!-- Undiscontinue button for discontinued products -->
                                        <button type="button" class="new-btn" style="background-color: #4CAF50; border-color: #4CAF50;" onclick="showUndiscontinueModal(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['product_name'])) ?>')">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="17,11 12,6 7,11"></polyline>
                                                <line x1="12" y1="18" x2="12" y2="6"></line>
                                            </svg>
                                            Undiscontinue
                                        </button>
                                    <?php else: ?>
                                        <!-- Discontinue button for active products -->
                                        <button type="button" class="new-btn new-btn-delete" onclick="showDiscontinueModal(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['product_name'])) ?>')">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="3,6 5,6 21,6"/>
                                                <path d="m19,6v14a2,2 0 0,1 -2,2H7a2,2 0 0,1 -2,-2V6m3,0V4a2,2 0 0,1 2,-2h4a2,2 0 0,1 2,2v2"/>
                                            </svg>
                                            Discontinue
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="custom-alert custom-alert-info">No products found.</div>
                <?php endif; ?>
            </div>

            <!-- Pagination Controls (Bottom) -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination-container" style="margin-top: 30px;">
                    <div class="pagination-info">
                        Page <?= $page ?> of <?= $total_pages ?> (<?= $total_products ?> total products)
                    </div>
                    <div class="pagination-controls">
                        <?php if ($page > 1): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="pagination-btn pagination-prev">← Previous</a>
                        <?php endif; ?>
                        
                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        if ($start_page > 1): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>" class="pagination-btn">1</a>
                            <?php if ($start_page > 2): ?><span class="pagination-ellipsis">...</span><?php endif; ?>
                        <?php endif; ?>
                        
                        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="pagination-btn <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        
                        <?php if ($end_page < $total_pages): ?>
                            <?php if ($end_page < $total_pages - 1): ?><span class="pagination-ellipsis">...</span><?php endif; ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>" class="pagination-btn"><?= $total_pages ?></a>
                        <?php endif; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="pagination-btn pagination-next">Next →</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Custom Discontinue Modal -->
<div id="customDiscontinueModal" class="custom-modal" style="display:none;">
    <div class="custom-modal-content">
        <div class="custom-modal-header">Discontinue Product</div>
        <div class="custom-modal-body">
            <p id="customDiscontinueModalText"></p>
            <a href="#" id="customDiscontinueModalYes" class="custom-btn custom-btn-danger">Yes, Discontinue</a>
            <button type="button" class="custom-btn custom-btn-secondary" onclick="hideDiscontinueModal()">Cancel</button>
        </div>
    </div>
</div>

<!-- Custom Undiscontinue Modal -->
<div id="customUndiscontinueModal" class="custom-modal" style="display:none;">
    <div class="custom-modal-content">
        <div class="custom-modal-header">Reactivate Product</div>
        <div class="custom-modal-body">
            <p id="customUndiscontinueModalText"></p>
            <a href="#" id="customUndiscontinueModalYes" class="custom-btn" style="background-color: #4CAF50; border-color: #4CAF50;">Yes, Reactivate</a>
            <button type="button" class="custom-btn custom-btn-secondary" onclick="hideUndiscontinueModal()">Cancel</button>
        </div>
    </div>
</div>

<!-- Stock Management Modal -->
<div id="stockManagementModal" class="custom-modal" style="display:none;">
    <div class="custom-modal-content" style="max-width: 600px;">
        <div class="custom-modal-header">
            <span>Manage Stock</span>
            <button type="button" style="float: right; background: none; border: none; font-size: 24px; cursor: pointer;" onclick="hideStockModal()">&times;</button>
        </div>
        <div class="custom-modal-body">
            <div id="stockModalContent">
                <h4 id="stockProductName"></h4>
                <div id="stockBranchList"></div>
                <div style="margin-top: 20px; text-align: center;">
                    <button type="button" class="custom-btn custom-btn-success" onclick="saveStockChanges()">Save Changes</button>
                    <button type="button" class="custom-btn custom-btn-secondary" onclick="hideStockModal()">Cancel</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Clear all filters function
function clearAllFilters() {
    // Only keep the sort parameter
    const params = new URLSearchParams();
    params.set('sort', '<?= htmlspecialchars($sort) ?>');
    
    window.location.href = '?' + params.toString();
}

// Show loading indicator
function showLoading() {
    document.getElementById('pageLoading').style.display = 'flex';
}

// Improved filter update function
function updateFilters(changedFilter) {
    showLoading(); // Show loading when filter changes
    
    // Get current URL parameters
    const params = new URLSearchParams(window.location.search);
    
    // Get all form elements
    const categorySelect = document.querySelector('[name="category"]');
    const subCategorySelect = document.querySelector('[name="sub_category"]');
    const subSubCategorySelect = document.querySelector('[name="sub_sub_category"]');
    const statusSelect = document.querySelector('[name="status"]');
    const sortSelect = document.querySelector('[name="sort"]');
    const searchInput = document.querySelector('[name="search"]');
    
    // Clear existing parameters
    params.delete('page'); // Reset to page 1 when filtering
    
    // Always include search if present
    if (searchInput && searchInput.value.trim()) {
        params.set('search', searchInput.value.trim());
    } else {
        params.delete('search');
    }
    
    // Handle category changes - reset sub-categories when category changes  
    if (changedFilter === 'category') {
        if (categorySelect && categorySelect.value) {
            params.set('category', categorySelect.value);
        } else {
            params.delete('category');
        }
        // Clear sub-categories when category changes
        params.delete('sub_category');
        params.delete('sub_sub_category');
    } else {
        // Keep existing category
        if (categorySelect && categorySelect.value) {
            params.set('category', categorySelect.value);
        } else {
            params.delete('category');
        }
        
        // Handle sub-category changes - reset sub-sub-category when sub-category changes
        if (changedFilter === 'sub_category') {
            if (subCategorySelect && subCategorySelect.value) {
                params.set('sub_category', subCategorySelect.value);
            } else {
                params.delete('sub_category');
            }
            // Clear sub-sub-category when sub-category changes
            params.delete('sub_sub_category');
        } else {
            // Keep existing sub-category
            if (subCategorySelect && subCategorySelect.value) {
                params.set('sub_category', subCategorySelect.value);
            } else {
                params.delete('sub_category');
            }
            
            // Keep existing sub-sub-category unless it was changed
            if (subSubCategorySelect && subSubCategorySelect.value) {
                params.set('sub_sub_category', subSubCategorySelect.value);
            } else {
                params.delete('sub_sub_category');
            }
        }
    }
    
    // Always include status and sort
    if (statusSelect && statusSelect.value && statusSelect.value !== 'all') {
        params.set('status', statusSelect.value);
    } else {
        params.delete('status');
    }
    
    if (sortSelect && sortSelect.value) {
        params.set('sort', sortSelect.value);
    } else {
        params.delete('sort');
    }
    
    // Redirect with new parameters
    window.location.href = '?' + params.toString();
}

function showDiscontinueModal(id, name) {
    document.getElementById('customDiscontinueModalText').innerHTML = 'Are you sure you want to discontinue <strong>' + name + '</strong>? This will mark the product as discontinued.';
    document.getElementById('customDiscontinueModalYes').href = 'discontinue_product.php?id=' + id + '&action=discontinue';
    document.getElementById('customDiscontinueModal').style.display = 'flex';
}

function hideDiscontinueModal() {
    document.getElementById('customDiscontinueModal').style.display = 'none';
}

function showUndiscontinueModal(id, name) {
    document.getElementById('customUndiscontinueModalText').innerHTML = 'Are you sure you want to reactivate <strong>' + name + '</strong>? This will mark the product as active again.';
    document.getElementById('customUndiscontinueModalYes').href = 'discontinue_product.php?id=' + id + '&action=undiscontinue';
    document.getElementById('customUndiscontinueModal').style.display = 'flex';
}

function hideUndiscontinueModal() {
    document.getElementById('customUndiscontinueModal').style.display = 'none';
}

// Hide modals when clicking outside
window.onclick = function(event) {
    var discontinueModal = document.getElementById('customDiscontinueModal');
    var undiscontinueModal = document.getElementById('customUndiscontinueModal');
    
    if (event.target === discontinueModal) {
        hideDiscontinueModal();
    }
    
    if (event.target === undiscontinueModal) {
        hideUndiscontinueModal();
    }
}

// Stock Management Functions
function openStockManager(productId, productName) {
    document.getElementById('stockProductName').textContent = productName;
    
    // Show loading
    document.getElementById('stockBranchList').innerHTML = '<div style="text-align: center; padding: 20px;"><i class="fas fa-spinner fa-spin"></i> Loading stock data...</div>';
    document.getElementById('stockManagementModal').style.display = 'flex';
    
    // Fetch current stock data
    fetch('get_product_stock.php?product_id=' + productId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayStockData(data.stock_data, productId);
            } else {
                document.getElementById('stockBranchList').innerHTML = '<div style="color: red;">Error loading stock data: ' + (data.message || 'Unknown error') + '</div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('stockBranchList').innerHTML = '<div style="color: red;">Error loading stock data</div>';
        });
}

function displayStockData(stockData, productId) {
    let html = '<div class="stock-inputs">';
    
    stockData.forEach(branch => {
        html += `
            <div class="stock-input-row" style="display: flex; align-items: center; margin-bottom: 15px; padding: 10px; background: #f8f9fa; border-radius: 6px;">
                <div style="flex: 1;">
                    <strong>${branch.branch_name}</strong>
                    <div style="font-size: 12px; color: #666;">${branch.branch_address}</div>
                </div>
                <div style="flex: 0 0 120px;">
                    <input type="number" 
                           id="stock_${branch.branch_id}" 
                           value="${branch.current_stock}" 
                           min="0" 
                           class="stock-input"
                           style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; text-align: center;"
                           data-branch-id="${branch.branch_id}"
                           data-product-id="${productId}">
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    document.getElementById('stockBranchList').innerHTML = html;
}

function saveStockChanges() {
    const stockInputs = document.querySelectorAll('.stock-input');
    const updates = [];
    
    stockInputs.forEach(input => {
        updates.push({
            product_id: input.dataset.productId,
            branch_id: input.dataset.branchId,
            stock_quantity: parseInt(input.value) || 0
        });
    });
    
    // Show saving state
    const saveBtn = event.target;
    const originalText = saveBtn.textContent;
    saveBtn.textContent = 'Saving...';
    saveBtn.disabled = true;
    
    // Send updates to server
    fetch('update_product_stock.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ updates: updates })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Close modal and refresh page to show updated stock
            hideStockModal();
            window.location.reload();
        } else {
            alert('Error updating stock: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error updating stock');
    })
    .finally(() => {
        saveBtn.textContent = originalText;
        saveBtn.disabled = false;
    });
}

function hideStockModal() {
    document.getElementById('stockManagementModal').style.display = 'none';
}

// Add loading states to filter dropdowns and pagination links
document.addEventListener('DOMContentLoaded', function() {
    const filterSelects = document.querySelectorAll('.marketplace-sort-select');
    
    filterSelects.forEach(select => {
        select.addEventListener('change', function() {
            showLoading();
        });
    });
    
    // Add loading to pagination links
    const paginationLinks = document.querySelectorAll('.pagination-btn');
    paginationLinks.forEach(link => {
        link.addEventListener('click', function() {
            showLoading();
        });
    });
    
    // Add loading to search form
    const searchForm = document.querySelector('.professional-search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function() {
            showLoading();
        });
    }
    
    // Add loading to back button
    const backBtn = document.querySelector('.professional-back-btn');
    if (backBtn) {
        backBtn.addEventListener('click', function() {
            showLoading();
        });
    }
});
</script>
</body>
</html>