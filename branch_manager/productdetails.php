<?php
session_start();
include('../config/database.php');

// Generate CSRF token for form security
if (!isset($_SESSION['form_token'])) {
    $_SESSION['form_token'] = bin2hex(random_bytes(32));
}

// Check if logged in as branch manager
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'branch_manager') {
    header("Location: ../authentication/login.php");
    exit();
}

$message = '';

// Check for success message from redirect
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $message = "✅ Product added successfully!";
}

// Handle product creation
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_product'])) {
    // Validate CSRF token
    if (!isset($_POST['form_token']) || $_POST['form_token'] !== $_SESSION['form_token']) {
        $message = "❌ Invalid form submission. Please try again.";
    } else {
        // Clear the token to prevent reuse
        unset($_SESSION['form_token']);
    // --- Get form data ---
    $product_name = trim($_POST['product_name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $sub_category = trim($_POST['sub_category'] ?? '');
    $sub_sub_category = trim($_POST['sub_sub_category'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $expiry_date = $_POST['expiration_date'] ?? null;
    $price = $_POST['selling_price'] ?? 0;
    // Calculate total stock across all branches
    $stock_quantity = 0;
    $branches_result = $conn->query("SELECT id FROM branches ORDER BY id");
    while ($branch = $branches_result->fetch_assoc()) {
        $branch_id = $branch['id'];
        $stock_field = 'stock_branch_' . $branch_id;
        $stock_quantity += $_POST[$stock_field] ?? 0;
    }
    $product_code = 'PROD-' . strtoupper(substr(uniqid(), -6)); // Generate a simple unique code
    $image_path = null;
    $requires_prescription = isset($_POST['requires_prescription']) ? 1 : 0;

    // --- Enhanced Image Upload ---
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
        $target_dir = "../uploads/products/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        
        // Get file info
        $original_name = $_FILES["product_image"]["name"];
        $file_tmp = $_FILES["product_image"]["tmp_name"];
        $file_size = $_FILES["product_image"]["size"];
        $file_type = $_FILES["product_image"]["type"];
        
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file_type, $allowed_types)) {
            $message = "❌ Invalid file type. Please upload JPG, PNG, GIF, or WebP images only.";
        }
        // Validate file size (5MB max)
        elseif ($file_size > 5 * 1024 * 1024) {
            $message = "❌ File too large. Please upload images smaller than 5MB.";
        }
        else {
            // Generate unique filename to prevent conflicts
            $file_extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
            $unique_name = 'product_' . uniqid() . '_' . time() . '.' . $file_extension;
            $target_file = $target_dir . $unique_name;
            
            if (move_uploaded_file($file_tmp, $target_file)) {
                // Store path with ../ prefix to match update product format
                $image_path = '../uploads/products/' . $unique_name;
                
                // Optional: Create thumbnail for faster loading
                // createThumbnail($target_file, $target_dir . 'thumb_' . $unique_name, 300, 300);
            } else {
                $message = "❌ Sorry, there was an error uploading your file. Please check folder permissions.";
            }
        }
    }

    // --- Insert into database ---
    if (empty($message)) { // Proceed only if no upload error
        $sql = "INSERT INTO products (product_name, product_code, category, sub_category, sub_sub_category, type, description, expiry_date, price, stock_quantity, image_path, requires_prescription) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ssssssssdisi", $product_name, $product_code, $category, $sub_category, $sub_sub_category, $type, $description, $expiry_date, $price, $stock_quantity, $image_path, $requires_prescription);
            if ($stmt->execute()) {
                // After inserting the product into the products table
                $product_id = $stmt->insert_id; // Get the last inserted product ID
                
                // Insert stock for ALL branches dynamically
                $branches_result = $conn->query("SELECT id FROM branches ORDER BY id");
                while ($branch = $branches_result->fetch_assoc()) {
                    $branch_id = $branch['id'];
                    $stock_field = 'stock_branch_' . $branch_id;
                    $stock_quantity = $_POST[$stock_field] ?? 0;
                    
                    $sql_stock = "INSERT INTO product_stock (product_id, branches_id, stock_quantity) VALUES (?, ?, ?)";
                    $stmt_stock = $conn->prepare($sql_stock);
                    $stmt_stock->bind_param("iii", $product_id, $branch_id, $stock_quantity);
                    $stmt_stock->execute();
                }

                // Generate new token for next form submission
                $_SESSION['form_token'] = bin2hex(random_bytes(32));
                
                // Redirect to prevent form resubmission
                header("Location: productdetails.php?success=1");
                exit();
            } else {
                $message = "❌ Error: " . $stmt->error;
            }
        } else {
            $message = "❌ Error preparing statement: " . $conn->error;
        }
    }
    } // Close the token validation else block
}

// Clear form values if redirected after successful submission
$clear_form = isset($_GET['success']) && $_GET['success'] == 1;

// Get all branches for dynamic form generation
$branches_stmt = $conn->query("SELECT * FROM branches ORDER BY name");
$branches = $branches_stmt->fetch_all(MYSQLI_ASSOC);

// Get existing categories from database for dynamic dropdowns
$categories_stmt = $conn->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category");
$existing_categories = $categories_stmt->fetch_all(MYSQLI_ASSOC);

$subcategories_stmt = $conn->query("SELECT DISTINCT category, sub_category FROM products WHERE category IS NOT NULL AND sub_category IS NOT NULL AND category != '' AND sub_category != '' ORDER BY category, sub_category");
$existing_subcategories = $subcategories_stmt->fetch_all(MYSQLI_ASSOC);

$subsubcategories_stmt = $conn->query("SELECT DISTINCT category, sub_category, sub_sub_category FROM products WHERE category IS NOT NULL AND sub_category IS NOT NULL AND sub_sub_category IS NOT NULL AND category != '' AND sub_category != '' AND sub_sub_category != '' ORDER BY category, sub_category, sub_sub_category");
$existing_subsubcategories = $subsubcategories_stmt->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management - Yvette Farmacia</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/branch-manager-style.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        /* Professional Font and Form Styling */
        
        .main-content {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            min-height: 100vh;
        }
        
        .content-card {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            border: none;
            overflow: hidden;
        }
        
        .card-header {
            background: linear-gradient(135deg, #20b2aa 0%, #17a2b8 100%);
            color: white;
            padding: 15px 25px;
            border-bottom: none;
        }
        
        .card-header h2 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
            letter-spacing: 0.3px;
        }
        
        h1, h2, h3 {
            font-weight: 600;
            letter-spacing: -0.025em;
        }
        
        .main-header h1 {
            font-weight: 700;
            font-size: 28px;
            letter-spacing: -0.5px;
        }
        
        .card-header p {
            margin: 8px 0 0 0;
            opacity: 0.9;
            font-size: 14px;
        }
        
        .card-content {
            padding: 40px 35px 35px 35px;
            margin-top: 10px;
        }
        
        .form-section {
            margin: 30px 0;
            padding: 30px;
            border: 1px solid #e8ecef;
            border-radius: 12px;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            position: relative;
        }
        
        .form-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #20b2aa, #17a2b8);
            border-radius: 12px 12px 0 0;
        }
        
        .form-section h3 {
            margin: 0 0 25px 0;
            color: #2c3e50;
            font-weight: 700;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Enhanced Form Inputs */
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #495057;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #ffffff;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #20b2aa;
            box-shadow: 0 0 0 0.2rem rgba(32, 178, 170, 0.15);
            outline: none;
            transform: translateY(-1px);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        .branch-stock-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .branch-stock-item {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding: 20px;
            border-radius: 12px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .branch-stock-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, #20b2aa, #17a2b8);
            transform: scaleY(0);
            transition: transform 0.3s ease;
        }
        
        .branch-stock-item:hover {
            border-color: #20b2aa;
            box-shadow: 0 8px 25px rgba(32, 178, 170, 0.15);
            transform: translateY(-3px);
        }
        
        .branch-stock-item:hover::before {
            transform: scaleY(1);
        }
        
        .branch-stock-item label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #495057;
        }
        
        .branch-stock-item label i {
            color: #007bff;
            margin-right: 6px;
        }
        
        .branch-stock-item label small {
            display: block;
            font-size: 0.85em;
            color: #6c757d;
            font-weight: normal;
            margin-top: 2px;
        }
        
        .branch-stock-item input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .branch-stock-item input:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25);
            outline: 0;
        }
        
        .no-branches-message {
            grid-column: 1 / -1;
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }
        
        .no-branches-message i {
            font-size: 48px;
            color: #ffc107;
            margin-bottom: 15px;
        }
        
        .no-branches-message p {
            font-size: 16px;
            margin: 0;
        }

        /* Premium Image Upload Styles */
        .image-upload-container {
            margin-bottom: 25px;
        }

        .image-preview {
            width: 280px;
            height: 200px;
            border: 3px dashed #20b2aa;
            border-radius: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.4s ease;
            background: linear-gradient(135deg, #f0fffe 0%, #ffffff 50%, #f0fffe 100%);
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(32, 178, 170, 0.12);
        }

        .image-preview:hover {
            border-color: #138d87;
            background: #f0fffe;
        }

        .image-preview.has-image {
            border-style: solid;
        }

        .preview-placeholder {
            text-align: center;
        }

        .preview-placeholder i {
            font-size: 32px;
            color: #20b2aa;
            margin-bottom: 12px;
            animation: pulse 2s infinite;
        }

        .preview-placeholder p {
            margin: 0;
            font-weight: 600;
            color: #00695c;
            font-size: 16px;
        }

        .preview-placeholder small {
            color: #666;
            font-size: 12px;
            margin-top: 5px;
            display: block;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        /* Professional Alert Styling */
        .alert {
            border-radius: 12px;
            border: none;
            padding: 20px 25px;
            font-weight: 500;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            border-left: 5px solid #28a745;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
            border-left: 5px solid #dc3545;
        }
        
        /* Enhanced Button Styling */
        .btn {
            padding: 14px 28px;
            border-radius: 8px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #20b2aa 0%, #17a2b8 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(32, 178, 170, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(32, 178, 170, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
        }
        
        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.4);
        }

        .preview-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .image-preview-controls {
            position: absolute;
            top: 5px;
            right: 5px;
            display: none;
        }

        .image-preview.has-image .image-preview-controls {
            display: block;
        }

        .btn-remove-image {
            background: rgba(220, 53, 69, 0.8);
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            font-size: 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-remove-image:hover {
            background: rgba(220, 53, 69, 1);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <img src="../assets/logo.png" alt="Yvette Farmacia Logo" class="logo-img" style="height: 40px; margin-right: 10px;">
                    <span class="logo-text">Yvette Farmacia</span>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <a href="branch_manager.php" class="nav-item">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="productdetails.php" class="nav-item active">
                    <i class="fas fa-plus-circle"></i>
                    <span>Product Details</span>
                </a>
                <a href="productlist.php" class="nav-item">
                    <i class="fas fa-list-ul"></i>
                    <span>Product List</span>
                </a>
                <a href="#team" class="nav-item">
                    <i class="fas fa-user-md"></i>
                    <span>Pharmacist</span>
                </a>
                <a href="#" class="nav-item">
                    <i class="fas fa-chart-line"></i>
                    <span>Sales Reports</span>
                </a>
                <a href="#" class="nav-item">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </nav>
            
            <div class="sidebar-footer">

                <a href="../authentication/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Log Out</span>
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="main-header">
                <div class="header-left">
                    <h1>Product Details</h1>
                </div>
                <div class="header-right">
                    <div class="header-actions">
                        <button class="action-btn">
                            <i class="fas fa-envelope"></i>
                        </button>
                        <button class="action-btn">
                            <i class="fas fa-bell"></i>
                        </button>
                    </div>
                    <div class="user-profile-header">
                        <div class="user-avatar-small">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="user-info-small">
                            <div class="user-name"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
                            <div class="user-role">Branch Manager</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Message Display -->
            <?php if (!empty($message)): ?>
                <div id="alertMessage" class="alert alert-<?php echo (strpos($message, '✅') !== false) ? 'success' : 'danger'; ?>" style="margin: 20px auto; max-width: 600px; padding: 15px; border-radius: 8px; border-left: 4px solid <?php echo (strpos($message, '✅') !== false) ? '#28a745' : '#dc3545'; ?>; background: <?php echo (strpos($message, '✅') !== false) ? '#d4edda' : '#f8d7da'; ?>; color: <?php echo (strpos($message, '✅') !== false) ? '#155724' : '#721c24'; ?>; text-align: center; transition: all 0.5s ease-out; opacity: 1;">
                    <i class="fas <?php echo (strpos($message, '✅') !== false) ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>" style="margin-right: 8px;"></i>
                    <?php echo $message; ?>
                    <button type="button" onclick="hideAlert()" style="float: right; background: none; border: none; color: inherit; font-size: 18px; cursor: pointer; opacity: 0.7; margin-left: 15px;">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Product Details Card -->
                <div class="content-card full-width">
                    <div class="card-header">
                        <h2><i class="fas fa-plus-circle" style="margin-right: 8px; color: white;"></i>Add New Product</h2>
                    </div>
                    <div class="card-content">
                        <form class="product-form" method="POST" action="productdetails.php" enctype="multipart/form-data">
                            <!-- CSRF Token -->
                            <input type="hidden" name="form_token" value="<?= $_SESSION['form_token'] ?>">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="product_name">Product Name</label>
                                    <input type="text" id="product_name" name="product_name" required>
                                </div>
                                <div class="form-group">
                                    <label for="category">Main Category</label>
                                    <select id="category" name="category" required onchange="updateSubCategories()">
                                        <option value="">Select Category</option>
                                        <?php foreach ($existing_categories as $cat): ?>
                                            <option value="<?php echo htmlspecialchars($cat['category']); ?>">
                                                <?php echo htmlspecialchars(ucfirst($cat['category'])); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="sub_category">Sub Category</label>
                                    <select id="sub_category" name="sub_category" onchange="updateSubSubCategories()">
                                        <option value="">Select Main Category First</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="sub_sub_category">Sub-Sub Category</label>
                                    <select id="sub_sub_category" name="sub_sub_category">
                                        <option value="">Select Sub Category First</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="type">Type</label>
                                    <input type="text" id="type" name="type" required>
                                </div>
                                <div class="form-group">
                                    <label for="description">Description</label>
                                    <input type="text" id="description" name="description" required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="expiration_date">Expiration Date</label>
                                    <input type="date" id="expiration_date" name="expiration_date" required>
                                </div>
                                <div class="form-group">
                                    <label for="selling_price">Selling Price</label>
                                    <input type="number" id="selling_price" name="selling_price" step="0.01" min="0" required>
                                </div>
                            </div>
                            
                            <!-- Dynamic Branch Stock Inputs -->
                            <div class="form-section">
                                <h3><i class="fas fa-building" style="color: #20b2aa; margin-right: 8px;"></i>Branch Inventory Distribution</h3>
                                <p style="margin: 0 0 15px 0; color: #666; font-size: 14px;">Set initial stock quantities for each branch location</p>
                                <div class="branch-stock-grid">
                                    <?php foreach ($branches as $branch): ?>
                                        <?php $stock_field = 'stock_branch_' . $branch['id']; ?>
                                        <div class="form-group branch-stock-item">
                                            <label for="<?php echo $stock_field; ?>">
                                                <i class="fas fa-map-marker-alt"></i>
                                                <?php echo htmlspecialchars($branch['name']); ?>
                                                <small><?php echo htmlspecialchars($branch['address']); ?></small>
                                            </label>
                                            <input type="number" 
                                                   id="<?php echo $stock_field; ?>" 
                                                   name="<?php echo $stock_field; ?>" 
                                                   min="0" 
                                                   value="0"
                                                   required
                                                   placeholder="Enter stock quantity">
                                        </div>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($branches)): ?>
                                        <div class="no-branches-message">
                                            <i class="fas fa-exclamation-triangle"></i>
                                            <p>No branches found. Please add branches first.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="product_image">Product Image</label>
                                    <div class="image-upload-container">
                                        <div class="image-preview" id="imagePreview" onclick="document.getElementById('product_image').click()">
                                            <div class="preview-placeholder">
                                                <i class="fas fa-camera"></i>
                                                <p>Click to upload product image</p>
                                                <small>JPG, PNG • Max 5MB</small>
                                            </div>
                                        </div>
                                        <input type="file" id="product_image" name="product_image" accept="image/*" onchange="previewImage(this)" style="display: none;">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label style="display: flex; align-items: center; gap: 8px; text-transform: none; cursor: pointer;">
                                        <input type="checkbox" name="requires_prescription" value="1" style="width: auto; margin: 0;">
                                        Requires Prescription
                                    </label>
                                </div>
                            </div>

                            <div class="form-actions" style="border-top: 2px solid #e9ecef; padding-top: 30px; margin-top: 30px; text-align: center; background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%); margin: 30px -35px -35px -35px; padding: 30px 35px;">
                                <button type="submit" name="save_product" class="btn btn-primary" style="padding: 10px 20px; font-size: 14px;">
                                    <i class="fas fa-plus-circle"></i>
                                    Add Product
                                </button>
                                <button type="reset" class="btn btn-secondary" style="margin-left: 15px; padding: 10px 20px; font-size: 14px;">
                                    <i class="fas fa-undo"></i>
                                    Clear Form
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Load dynamic category data from PHP
    const categoryData = {
        subcategories: <?php echo json_encode($existing_subcategories); ?>,
        subsubcategories: <?php echo json_encode($existing_subsubcategories); ?>
    };

    function updateSubCategories() {
        const categorySelect = document.getElementById('category');
        const subCategorySelect = document.getElementById('sub_category');
        const subSubCategorySelect = document.getElementById('sub_sub_category');
        const selectedCategory = categorySelect.value;

        // Clear current options
        subCategorySelect.innerHTML = '<option value="">Select Sub Category</option>';
        subSubCategorySelect.innerHTML = '<option value="">Select Sub Category First</option>';

        if (selectedCategory) {
            // Get unique subcategories for selected main category
            const subcategoriesForCategory = categoryData.subcategories
                .filter(item => item.category === selectedCategory)
                .map(item => item.sub_category)
                .filter((value, index, self) => self.indexOf(value) === index)
                .sort();

            // Add subcategories to dropdown
            subcategoriesForCategory.forEach(function(subCat) {
                if (subCat) { // Only add non-empty subcategories
                    const option = document.createElement('option');
                    option.value = subCat;
                    option.textContent = subCat.charAt(0).toUpperCase() + subCat.slice(1);
                    subCategorySelect.appendChild(option);
                }
            });
        }
    }

    function updateSubSubCategories() {
        const categorySelect = document.getElementById('category');
        const subCategorySelect = document.getElementById('sub_category');
        const subSubCategorySelect = document.getElementById('sub_sub_category');
        const selectedCategory = categorySelect.value;
        const selectedSubCategory = subCategorySelect.value;

        // Clear current options
        subSubCategorySelect.innerHTML = '<option value="">Select Sub-Sub Category</option>';

        // Skip loading options if sub-category is "Medical Devices"
        if (selectedSubCategory.toLowerCase() === 'medical devices') {
            subSubCategorySelect.innerHTML = '<option value="">No sub-sub categories available</option>';
            return;
        }

        if (selectedCategory && selectedSubCategory) {
            // Get unique sub-sub-categories for selected category and subcategory
            const subsubcategoriesForSelection = categoryData.subsubcategories
                .filter(item => item.category === selectedCategory && item.sub_category === selectedSubCategory)
                .map(item => item.sub_sub_category)
                .filter((value, index, self) => self.indexOf(value) === index && value !== '')
                .sort();

            // Add sub-sub-categories to dropdown
            subsubcategoriesForSelection.forEach(function(subSubCat) {
                if (subSubCat) { // Only add non-empty sub-sub-categories
                    const option = document.createElement('option');
                    option.value = subSubCat;
                    option.textContent = subSubCat.charAt(0).toUpperCase() + subSubCat.slice(1);
                    subSubCategorySelect.appendChild(option);
                }
            });
        }
    }



    // Image Preview Functionality
    function previewImage(input) {
        const preview = document.getElementById('imagePreview');
        const file = input.files[0];
        
        if (file) {
            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            const fileType = file.type.toLowerCase();
            
            if (!allowedTypes.includes(fileType)) {
                alert('❌ Invalid file type. Please upload JPG, PNG, GIF, or WebP images only.');
                input.value = '';
                return;
            }
            
            // Validate file size (5MB max)
            if (file.size > 5 * 1024 * 1024) {
                alert('❌ File too large. Please upload images smaller than 5MB.');
                input.value = '';
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.innerHTML = `
                    <img src="${e.target.result}" alt="Product image preview" class="preview-image">
                    <div class="image-preview-controls">
                        <button type="button" class="btn-remove-image" onclick="removeImage(); event.stopPropagation();">×</button>
                    </div>
                `;
                preview.classList.add('has-image');
            };
            reader.readAsDataURL(file);
        } else {
            resetImagePreview();
        }
    }

    function removeImage() {
        const input = document.getElementById('product_image');
        input.value = '';
        resetImagePreview();
    }

    function resetImagePreview() {
        const preview = document.getElementById('imagePreview');
        preview.innerHTML = `
            <div class="preview-placeholder">
                <i class="fas fa-camera"></i>
                <p>Click to upload new image</p>
                <small>JPG, PNG • Max 5MB</small>
            </div>
        `;
        preview.classList.remove('has-image');
    }

    // Auto-hide alert message functionality
    function hideAlert() {
        const alertElement = document.getElementById('alertMessage');
        if (alertElement) {
            alertElement.style.opacity = '0';
            alertElement.style.transform = 'translateY(-20px)';
            setTimeout(() => {
                alertElement.style.display = 'none';
            }, 500);
        }
    }

    // Auto-hide success messages after 4 seconds
    document.addEventListener('DOMContentLoaded', function() {
        const alertMessage = document.getElementById('alertMessage');
        if (alertMessage) {
            // Only auto-hide success messages (not error messages)
            if (alertMessage.classList.contains('alert-success')) {
                setTimeout(() => {
                    hideAlert();
                }, 4000); // 4 seconds
            }
        }
    });

    </script>
</body>
</html>
