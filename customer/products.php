<?php
session_start();

// Set timezone for consistent time calculations
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
	header("Location: ../authentication/login.php");
	exit();
}

// Check store hours
include('../includes/store_hours.php');
$store_status = StoreHours::getStoreStatus();
$store_closed = !$store_status['can_order'];

// --- Include database connection ---
include('../config/database.php');

// Fetch user's wishlist to mark products as wishlisted
$user_wishlist = [];
if (isset($_SESSION['user_id'])) {
    $wishlist_sql = "SELECT product_id FROM wishlist WHERE user_id = " . intval($_SESSION['user_id']);
    $wishlist_result = $conn->query($wishlist_sql);
    while ($wish_row = $wishlist_result->fetch_assoc()) {
        $user_wishlist[] = $wish_row['product_id'];
    }
}
// --- Get selected category, search term, and page ---
$category = isset($_GET['category']) ? $_GET['category'] : 'all';
$sub_category = isset($_GET['sub_category']) ? $_GET['sub_category'] : '';
$sub_sub_category = isset($_GET['sub_sub_category']) ? $_GET['sub_sub_category'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'default';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

// --- Pagination settings ---
$products_per_page = 12; // Show 12 products per page (3x4 grid)
$offset = ($page - 1) * $products_per_page;

// --- Build base query (without pagination) ---
if (!empty($search)) {
    // Search functionality - search in product name, description, category, and sub_category
    $search_term = $conn->real_escape_string($search);
    $sql = "SELECT * FROM products WHERE 
            (LOWER(product_name) LIKE LOWER('%$search_term%') 
            OR LOWER(description) LIKE LOWER('%$search_term%')
            OR LOWER(category) LIKE LOWER('%$search_term%')
            OR LOWER(sub_category) LIKE LOWER('%$search_term%')) 
            AND status = 'active' ORDER BY 
            CASE 
                WHEN LOWER(product_name) LIKE LOWER('$search_term%') THEN 1
                WHEN LOWER(product_name) LIKE LOWER('%$search_term%') THEN 2
                WHEN LOWER(description) LIKE LOWER('%$search_term%') THEN 3
                ELSE 4
            END, created_at DESC";
} elseif ($category == 'all') {
    // Build ORDER BY clause based on sort parameter
    $order_by = "ORDER BY created_at DESC"; // default
    if ($sort_by == 'price_low') {
        $order_by = "ORDER BY price ASC";
    } elseif ($sort_by == 'price_high') {
        $order_by = "ORDER BY price DESC";
    } elseif ($sort_by == 'name_asc') {
        $order_by = "ORDER BY product_name ASC";
    } elseif ($sort_by == 'name_desc') {
        $order_by = "ORDER BY product_name DESC";
    }
    
    $sql = "SELECT * FROM products WHERE status = 'active' " . $order_by;
} else {
    // Handle new URL parameter format: category=Medicine&sub_category=Prescription&sub_sub_category=Antibiotic
    $sql_conditions = ["status = 'active'"];
    
    // Sanitize inputs
    $sanitized_category = $conn->real_escape_string(urldecode($category));
    
    // Add main category filter
    if (!empty($sanitized_category)) {
        $sql_conditions[] = "LOWER(category) = LOWER('$sanitized_category')";
    }
    
    // Add sub-category filter if provided
    if (!empty($sub_category)) {
        $sanitized_sub_category = $conn->real_escape_string(urldecode($sub_category));
        $sql_conditions[] = "LOWER(sub_category) = LOWER('$sanitized_sub_category')";
        
        // If it's prescription category, also filter by requires_prescription
        if (strtolower($sanitized_sub_category) === 'prescription') {
            $sql_conditions[] = "requires_prescription = 1";
        }
    }
    
    // Add sub-sub-category filter if provided  
    if (!empty($sub_sub_category)) {
        // Clean the input - remove extra spaces and decode properly
        $raw_sub_sub_category = urldecode($sub_sub_category);
        $sanitized_sub_sub_category = $conn->real_escape_string(trim($raw_sub_sub_category));
        
        // Handle special cases for common issues
        $cleaned_lower = strtolower($sanitized_sub_sub_category);
        if ($cleaned_lower == 'fever' || $cleaned_lower == 'fever ' || 
            strpos($cleaned_lower, 'fever') === 0 && strlen($cleaned_lower) <= 10) {
            // If we get "Fever", "Fever ", or truncated "Fever & Flu", fix it
            $sanitized_sub_sub_category = 'Fever & Flu';
        }
        // Handle Large diapers - fix the + symbol that gets converted to space
        if ($cleaned_lower == 'large (12m )' || strpos($cleaned_lower, 'large') === 0 && strpos($cleaned_lower, '12m') !== false) {
            // If we get "Large (12m )" instead of "Large (12m+)", fix it
            $sanitized_sub_sub_category = 'Large (12m+)';
        }
        
        $sql_conditions[] = "LOWER(sub_sub_category) = LOWER('$sanitized_sub_sub_category')";
    }
    
    // Build ORDER BY clause based on sort parameter
    $order_by = "ORDER BY created_at DESC"; // default
    if ($sort_by == 'price_low') {
        $order_by = "ORDER BY price ASC";
    } elseif ($sort_by == 'price_high') {
        $order_by = "ORDER BY price DESC";
    } elseif ($sort_by == 'name_asc') {
        $order_by = "ORDER BY product_name ASC";
    } elseif ($sort_by == 'name_desc') {
        $order_by = "ORDER BY product_name DESC";
    }
    
    $sql = "SELECT * FROM products WHERE " . implode(' AND ', $sql_conditions) . " " . $order_by;
    
    // Legacy support: Handle old colon-separated format for backward compatibility
    if (strpos($category, ':') !== false && empty($sub_category) && empty($sub_sub_category)) {
        $category_parts = explode(':', $category);
        
        if (count($category_parts) >= 3) {
            // Three-level category: "medicines:prescription:antibiotics"
            $mainCategory = $conn->real_escape_string($category_parts[0]);
            $subCategory = $conn->real_escape_string($category_parts[1]);
            $subSubCategory = $conn->real_escape_string($category_parts[2]);
            
            // Query for exact match on all three levels + prescription requirement
            $sql = "SELECT * FROM products WHERE 
                    LOWER(category) = LOWER('$mainCategory') 
                    AND LOWER(sub_category) = LOWER('$subCategory') 
                    AND LOWER(sub_sub_category) = LOWER('$subSubCategory')";
            
            // If it's prescription category, also filter by requires_prescription
            if (strtolower($subCategory) === 'prescription') {
                $sql .= " AND requires_prescription = 1";
            }
            
            $sql .= " AND status = 'active' " . $order_by;
            
        } elseif (count($category_parts) >= 2) {
            // Two-level category: "medicines:prescription"
            $mainCategory = $conn->real_escape_string($category_parts[0]);
            $subCategory = $conn->real_escape_string($category_parts[1]);
            
            $sql = "SELECT * FROM products WHERE 
                    LOWER(category) = LOWER('$mainCategory') 
                    AND LOWER(sub_category) = LOWER('$subCategory')";
            
            // If it's prescription category, also filter by requires_prescription
            if (strtolower($subCategory) === 'prescription') {
                $sql .= " AND requires_prescription = 1";
            }
            
            $sql .= " AND status = 'active' " . $order_by;
        }
    }
}

// --- Get total count for pagination ---
$count_sql = str_replace('SELECT *', 'SELECT COUNT(*)', $sql);
// Remove ORDER BY clause from count query for better performance
$count_sql = preg_replace('/ORDER BY.*$/', '', $count_sql);
$count_result = $conn->query($count_sql);
$total_products = $count_result->fetch_row()[0];
$total_pages = ceil($total_products / $products_per_page);

// --- Add pagination to main query ---
$sql .= " LIMIT $products_per_page OFFSET $offset";
$result = $conn->query($sql);

// Build page title and breadcrumb
$page_title = "All Products";
$breadcrumb = [];

if (!empty($search)) {
    $page_title = "Search Results for \"" . htmlspecialchars($search) . "\"";
    $breadcrumb = ["Search Results"];
} elseif ($category != 'all') {
    $breadcrumb = [htmlspecialchars($category)];
    $page_title = htmlspecialchars($category);
    
    if (!empty($sub_category)) {
        $breadcrumb[] = htmlspecialchars($sub_category);
        $page_title .= " - " . htmlspecialchars($sub_category);
        
        if (!empty($sub_sub_category)) {
            $breadcrumb[] = htmlspecialchars($sub_sub_category);
            $page_title .= " - " . htmlspecialchars($sub_sub_category);
        }
    }
}

// Define categories exactly as they appear in the drawer
$product_categories = [
    'Medicine',
    'Milk', 
    'Baby & Kids',
    'Medical Supplies',
    'Personal Care',
    'Sexual Wellness'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $page_title; ?> - Yvette Farmacia</title>
  
  <!-- Favicon -->
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon-32x32.png">
  <link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon-16x16.png">
  <link rel="shortcut icon" href="../assets/favicon.ico">
  
  <link rel="stylesheet" href="../assets/customer-style.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  
  <!-- Pagination Styles -->
  <style>
    .pagination-container {
        margin: 40px 0 20px;
        text-align: center;
        border-top: 1px solid #e5e7eb;
        padding-top: 30px;
    }
    
    .pagination-info {
        margin-bottom: 20px;
    }
    
    .pagination-info p {
        color: #6b7280;
        font-size: 14px;
        margin: 0;
    }
    
    .pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    
    .pagination-btn,
    .pagination-number {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 8px 12px;
        background: white;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        color: #374151;
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.2s ease;
        min-width: 40px;
        height: 40px;
    }
    
    .pagination-btn {
        padding: 8px 16px;
        gap: 6px;
    }
    
    .pagination-btn:hover,
    .pagination-number:hover {
        background: #f9fafb;
        border-color: #20b2aa;
        color: #20b2aa;
    }
    
    .pagination-number.active {
        background: #20b2aa;
        border-color: #20b2aa;
        color: white;
    }
    
    .pagination-number.active:hover {
        background: #178f87;
        border-color: #178f87;
    }
    
    .pagination-dots {
        color: #9ca3af;
        font-weight: bold;
        padding: 0 4px;
    }
    
    .pagination-numbers {
        display: flex;
        align-items: center;
        gap: 4px;
    }
    
    /* Mobile responsiveness */
    @media (max-width: 640px) {
        .pagination {
            gap: 4px;
        }
        
        .pagination-btn,
        .pagination-number {
            padding: 6px 10px;
            font-size: 13px;
            min-width: 36px;
            height: 36px;
        }
        
        .pagination-btn span {
            display: none;
        }
        
        .pagination-btn i {
            margin: 0;
        }
    }

    /* Responsive Breadcrumb Styles */
    .breadcrumb-container {
        background: #f0f9ff;
        border: 1px solid #0ea5e9;
        padding: 15px;
        margin: 15px 0;
        border-radius: 8px;
    }

    .breadcrumb-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 8px;
        flex-wrap: wrap;
    }

    .breadcrumb-nav {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        word-break: break-word;
    }

    .breadcrumb-link {
        color: #0ea5e9;
        text-decoration: none;
        word-break: break-word;
        line-height: 1.4;
    }

    .breadcrumb-link:hover {
        text-decoration: underline;
    }

    .breadcrumb-current {
        color: #1f2937;
        font-weight: 600;
        word-break: break-word;
        line-height: 1.4;
    }

    .breadcrumb-separator {
        color: #6b7280;
        font-size: 12px;
        flex-shrink: 0;
    }

    .breadcrumb-icon {
        color: #0ea5e9;
        flex-shrink: 0;
    }

    .breadcrumb-info {
        display: flex;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
    }

    /* Mobile responsive breadcrumb */
    @media (max-width: 768px) {
        .breadcrumb-container {
            padding: 12px;
            margin: 10px 0;
        }

        .breadcrumb-header {
            gap: 8px;
            margin-bottom: 10px;
        }

        .breadcrumb-nav {
            gap: 6px;
            font-size: 14px;
        }

        .breadcrumb-separator {
            font-size: 11px;
        }

        .breadcrumb-info {
            gap: 10px;
            font-size: 13px;
        }
    }

    @media (max-width: 480px) {
        .breadcrumb-container {
            padding: 10px;
        }

        .breadcrumb-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
        }

        .breadcrumb-nav {
            width: 100%;
            gap: 4px;
            font-size: 13px;
            line-height: 1.6;
        }

        .breadcrumb-separator {
            margin: 0 2px;
        }

        .breadcrumb-info {
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
            font-size: 12px;
        }
    }
  </style>
</head>
<body>

  <?php include('customer_header.php'); ?>

  <main>
    <section class="featured-products" style="padding-top: 40px;">
        <div class="container">
            <div class="section-header">
                <h2>Our Products</h2>
                <p>Browse our wide selection of health and wellness products.</p>
                
                <!-- Breadcrumb and Filter Display -->
                <?php if (!empty($search)): ?>
                    <div style="background: #f0f9ff; border: 1px solid #0ea5e9; padding: 15px; margin: 15px 0; border-radius: 8px;">
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                            <i class="fas fa-search" style="color: #0ea5e9;"></i>
                            <strong>Search Results for:</strong> "<?php echo htmlspecialchars($search); ?>"
                        </div>
                        <small><strong>Products found:</strong> <?php echo $total_products; ?></small>
                        <?php if ($total_products == 0): ?>
                            <br><small style="color: #dc2626;">No products found. Try different keywords or browse our categories.</small>
                        <?php endif; ?>
                    </div>
                <?php elseif (!empty($breadcrumb)): ?>
                    <div class="breadcrumb-container">
                        <div class="breadcrumb-header">
                            <i class="fas fa-tags breadcrumb-icon"></i>
                            <strong>Category:</strong>
                            <nav class="breadcrumb-nav">
                                <a href="products.php" class="breadcrumb-link">All Products</a>
                                <?php foreach ($breadcrumb as $index => $crumb): ?>
                                    <i class="fas fa-chevron-right breadcrumb-separator"></i>
                                    <?php if ($index == count($breadcrumb) - 1): ?>
                                        <span class="breadcrumb-current"><?php echo $crumb; ?></span>
                                    <?php else: ?>
                                        <?php 
                                        // Build URL for intermediate breadcrumb links
                                        if ($index == 0) {
                                            // First breadcrumb item (main category) - link to category only
                                            $breadcrumb_url = "products.php?category=" . urlencode($category);
                                        } elseif ($index == 1) {
                                            // Second breadcrumb item (sub-category) - link to category + sub_category
                                            $breadcrumb_url = "products.php?category=" . urlencode($category) . "&sub_category=" . urlencode($sub_category);
                                        } else {
                                            // Fallback for deeper levels
                                            $breadcrumb_url = "products.php?category=" . urlencode($category);
                                        }
                                        ?>
                                        <a href="<?php echo $breadcrumb_url; ?>" class="breadcrumb-link"><?php echo $crumb; ?></a>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </nav>
                        </div>
                        <div class="breadcrumb-info">
                            <small><strong>Products found:</strong> <?php echo $total_products; ?></small>
                            <?php if ($total_products == 0): ?>
                                <small style="color: #dc2626;">No products found in this category.</small>
                            <?php endif; ?>
                        </div>
                        <!-- Debug info (add &debug=1 to URL to show) -->
                        <?php if (isset($_GET['debug']) && $_GET['debug'] == '1'): ?>
                        <div style="font-size: 11px; color: #6b7280; margin-top: 8px; padding: 8px; background: #f9fafb; border-radius: 4px;">
                            <strong>Debug:</strong>
                            Category: "<?php echo htmlspecialchars($category); ?>" | 
                            Sub-Category: "<?php echo htmlspecialchars($sub_category); ?>" | 
                            Sub-Sub-Category: "<?php echo htmlspecialchars($sub_sub_category); ?>"
                            <br><strong>Total Products Found:</strong> <?php echo $total_products; ?>
                            <?php if (!empty($sub_sub_category)): ?>
                            <br><strong>Raw URL Parameter:</strong> "<?php echo htmlspecialchars($sub_sub_category); ?>"
                            <br><strong>URL Decoded:</strong> "<?php echo htmlspecialchars(urldecode($sub_sub_category)); ?>"
                            <br><strong>Cleaned/Trimmed:</strong> "<?php echo htmlspecialchars(trim(urldecode($sub_sub_category))); ?>"
                            <?php endif; ?>
                            <br><strong>SQL Query:</strong> <?php echo htmlspecialchars($count_sql); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Price Sort Dropdown -->
            <div class="category-filter-dropdown">
                <label for="sortSelect">Sort by Price:</label>
                <select id="sortSelect" onchange="sortProducts(this.value)">
                    <option value="default" <?php echo ($sort_by == 'default' ? 'selected' : ''); ?>>Default (Newest First)</option>
                    <option value="price_low" <?php echo ($sort_by == 'price_low' ? 'selected' : ''); ?>>Price: Low to High</option>
                    <option value="price_high" <?php echo ($sort_by == 'price_high' ? 'selected' : ''); ?>>Price: High to Low</option>
                    <option value="name_asc" <?php echo ($sort_by == 'name_asc' ? 'selected' : ''); ?>>Name: A to Z</option>
                    <option value="name_desc" <?php echo ($sort_by == 'name_desc' ? 'selected' : ''); ?>>Name: Z to A</option>
                </select>
            </div>

            <!-- Store Hours Notice -->
            <?php if ($store_closed): ?>
            <div class="store-closed-notice" style="background: linear-gradient(135deg, #ef4444, #dc2626); color: white; padding: 20px; border-radius: 12px; margin: 20px 0; text-align: center; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);">
                <div style="display: flex; align-items: center; justify-content: center; gap: 12px; margin-bottom: 10px;">
                    <i class="fas fa-clock" style="font-size: 1.5em;"></i>
                    <h3 style="margin: 0; font-size: 1.2em;">Store Currently Closed</h3>
                </div>
                <p style="margin: 0; font-size: 1em; opacity: 0.95;">
                    🕕 <strong>Store Hours:</strong> 6:00 AM - 7:30 PM<br>
                    Orders can only be placed during store hours. Please visit us again during operating hours.
                </p>
                <?php 
                $time_until_open = StoreHours::getTimeUntilOpen();
                if ($time_until_open): 
                ?>
                <p style="margin: 10px 0 0 0; font-size: 0.9em; opacity: 0.9;">
                    ⏰ Opens in: <?php echo $time_until_open; ?>
                </p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Products Grid -->
            <div class="products-grid">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()) { include('product_card_template.php'); } ?>
                <?php else: ?>
                    <div class="no-products-found">
                        <i class="fas fa-search"></i>
                        <h3>No Products Found</h3>
                        <p>There are no products available in the "<?php echo htmlspecialchars(ucwords($category)); ?>" category.</p>
                        <a href="products.php?category=all" class="btn-secondary">View All Products</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Pagination Controls -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination-container">
                    <div class="pagination-info">
                        <p>Showing <?php echo (($page - 1) * $products_per_page + 1); ?> to <?php echo min($page * $products_per_page, $total_products); ?> of <?php echo $total_products; ?> products</p>
                    </div>
                    
                    <div class="pagination">
                        <?php
                        // Build URL parameters for pagination links
                        $url_params = [];
                        if ($category !== 'all') $url_params[] = 'category=' . urlencode($category);
                        if (!empty($sub_category)) $url_params[] = 'sub_category=' . urlencode($sub_category);
                        if (!empty($sub_sub_category)) $url_params[] = 'sub_sub_category=' . urlencode($sub_sub_category);
                        if (!empty($search)) $url_params[] = 'search=' . urlencode($search);
                        if ($sort_by !== 'default') $url_params[] = 'sort_by=' . urlencode($sort_by);
                        $base_url = 'products.php?' . implode('&', $url_params);
                        $separator = empty($url_params) ? '' : '&';
                        ?>
                        
                        <!-- Previous Page -->
                        <?php if ($page > 1): ?>
                            <a href="<?php echo $base_url . $separator . 'page=' . ($page - 1); ?>" class="pagination-btn pagination-prev">
                                <i class="fas fa-chevron-left"></i>
                                <span>Previous</span>
                            </a>
                        <?php endif; ?>
                        
                        <!-- Page Numbers -->
                        <div class="pagination-numbers">
                            <?php
                            // Calculate which page numbers to show
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            // Show first page if not in range
                            if ($start_page > 1) {
                                echo '<a href="' . $base_url . $separator . 'page=1" class="pagination-number">1</a>';
                                if ($start_page > 2) {
                                    echo '<span class="pagination-dots">...</span>';
                                }
                            }
                            
                            // Show page numbers in range
                            for ($i = $start_page; $i <= $end_page; $i++) {
                                $active_class = ($i == $page) ? ' active' : '';
                                echo '<a href="' . $base_url . $separator . 'page=' . $i . '" class="pagination-number' . $active_class . '">' . $i . '</a>';
                            }
                            
                            // Show last page if not in range
                            if ($end_page < $total_pages) {
                                if ($end_page < $total_pages - 1) {
                                    echo '<span class="pagination-dots">...</span>';
                                }
                                echo '<a href="' . $base_url . $separator . 'page=' . $total_pages . '" class="pagination-number">' . $total_pages . '</a>';
                            }
                            ?>
                        </div>
                        
                        <!-- Next Page -->
                        <?php if ($page < $total_pages): ?>
                            <a href="<?php echo $base_url . $separator . 'page=' . ($page + 1); ?>" class="pagination-btn pagination-next">
                                <span>Next</span>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
  </main>

  <?php include('../customer/footer.php'); ?>

  <script src="../assets/customer-script.js"></script>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- Wishlist Toggle ---
        document.querySelectorAll('.btn-wishlist').forEach(button => {
            button.addEventListener('click', function(event) {
                event.preventDefault();
                event.stopPropagation();

                const productId = this.dataset.productId;
                const icon = this.querySelector('i');
                this.disabled = true;

                const formData = new FormData();
                formData.append('product_id', productId);

                fetch('toggle_wishlist.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.classList.toggle('active', data.action === 'added');
                        this.title = data.action === 'added' ? 'Remove from Wishlist' : 'Add to Wishlist';
                        
                        // Update header count
                        const wishlistCountEl = document.querySelector('.wishlist-count');
                        if (wishlistCountEl) {
                            wishlistCountEl.textContent = data.wishlistCount;
                        }
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => console.error('Error:', error))
                .finally(() => {
                    this.disabled = false;
                });
            });
        });

        const addToCartButtons = document.querySelectorAll('.btn-add');

        addToCartButtons.forEach(button => {
            button.addEventListener('click', function(event) {
                // Prevent the parent link from navigating
                event.preventDefault();
                event.stopPropagation();

                const productId = this.dataset.productId;
                const quantity = 1; // Default quantity is 1 for grid view

                const originalText = this.innerHTML;
                this.classList.add('btn-loading');
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
                this.disabled = true;

                const formData = new FormData();
                formData.append('product_id', productId);
                formData.append('quantity', quantity);

                fetch('add_to_cart.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status + ': ' + response.statusText);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Update cart counters using consistent function
                        updateCartCounters({
                            item_count: data.cartItemCount,
                            total_amount: data.cartTotal
                        });

                        // Refresh cart data in header
                        if (window.refreshCartData) {
                            window.refreshCartData();
                        }

                        // Show success feedback
                        this.classList.remove('btn-loading');
                        this.classList.add('btn-success');
                        this.innerHTML = '<i class="fas fa-check"></i> Added';
                        
                        setTimeout(() => {
                            this.classList.remove('btn-success');
                            this.innerHTML = '<i class="fas fa-cart-plus"></i> Add to Cart';
                            this.disabled = false;
                        }, 1500);

                        showNotification(data.message || 'Product added to cart!', 'success');
                    } else {
                        // Show error feedback
                        this.classList.remove('btn-loading');
                        this.classList.add('btn-error');
                        this.innerHTML = '<i class="fas fa-exclamation"></i> Error';
                        
                        setTimeout(() => {
                            this.classList.remove('btn-error');
                            this.innerHTML = '<i class="fas fa-cart-plus"></i> Add to Cart';
                            this.disabled = false;
                        }, 1500);

                        showNotification(data.message || 'Failed to add product to cart', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error adding to cart:', error);
                    
                    // Reset button state
                    this.classList.remove('btn-loading', 'btn-success', 'btn-error');
                    this.innerHTML = '<i class="fas fa-cart-plus"></i> Add to Cart';
                    this.disabled = false;

                    showNotification('Network error: ' + error.message, 'error');
                });
            });
        });
    });

    // Function to update cart counters in header (both desktop and mobile)
    function updateCartCounters(totals) {
        // Update ALL cart item count badges (both desktop and mobile)
        const cartCountElements = document.querySelectorAll('.cart .count');
        cartCountElements.forEach(element => {
            if (element) {
                element.textContent = totals.item_count || 0;
            }
        });
        
        // Update ALL cart total amounts (both desktop and mobile)
        const cartTotalElements = document.querySelectorAll('.cart .total');
        cartTotalElements.forEach(element => {
            if (element) {
                element.textContent = '₱' + (totals.total_amount || '0.00');
            }
        });
    }

    // Function to show notifications (simple toast notification)
    function showNotification(message, type = 'info') {
        // Remove existing notifications
        const existingNotification = document.querySelector('.cart-notification');
        if (existingNotification) {
            existingNotification.remove();
        }
        
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `cart-notification cart-notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        `;
        
        // Add styles
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6'};
            color: white;
            padding: 12px 16px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 10000;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 500;
            transform: translateX(100%);
            transition: transform 0.3s ease;
        `;
        
        document.body.appendChild(notification);
        
        // Animate in
        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 100);
        
        // Remove after 3 seconds
        setTimeout(() => {
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 3000);
    }

    // Price sorting function
    function sortProducts(sortBy) {
        // Get current URL parameters
        const urlParams = new URLSearchParams(window.location.search);
        
        // Update or add sort parameter
        if (sortBy === 'default') {
            urlParams.delete('sort_by');
        } else {
            urlParams.set('sort_by', sortBy);
        }
        
        // Remove page parameter when changing sort (start from page 1)
        urlParams.delete('page');
        
        // Build new URL
        const newUrl = 'products.php' + (urlParams.toString() ? '?' + urlParams.toString() : '');
        window.location.href = newUrl;
    }
  </script>
</body>
</html>
