<?php
include('../config/database.php');

// Get product ID from URL
$id = $_GET['id'] ?? 0;

// Get product details
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    header("Location: productlist.php");
    exit;
}

// Get ALL branches dynamically
$branches_result = $conn->query("SELECT * FROM branches ORDER BY id");
$branches = [];
while ($branch = $branches_result->fetch_assoc()) {
    $branches[] = $branch;
}

// Get current stock for each branch
$stock_data = [];
foreach ($branches as $branch) {
    $stock_stmt = $conn->prepare("SELECT stock_quantity FROM product_stock WHERE product_id = ? AND branches_id = ?");
    $stock_stmt->bind_param("ii", $id, $branch['id']);
    $stock_stmt->execute();
    $stock_result = $stock_stmt->get_result()->fetch_assoc();
    $stock_data[$branch['id']] = $stock_result['stock_quantity'] ?? 0;
}

// Handle form submission
if ($_POST) {
    $product_name = $_POST['product_name'];
    $category = $_POST['category'];
    $sub_category = $_POST['sub_category'];
    $sub_sub_category = $_POST['sub_sub_category'] ?? '';
    $description = $_POST['description'];
    $price = $_POST['price'];
    $expiry_date = $_POST['expiry_date'] ?? null;
    $requires_prescription = isset($_POST['requires_prescription']) ? 1 : 0;
    
    // Handle image upload
    $image_path = $product['image_path']; // Keep existing image by default
    $upload_message = '';
    
    // Debug: Check if file was uploaded
    if (isset($_FILES['product_image'])) {
        $upload_message .= "<!-- Debug: File upload detected. Error code: " . $_FILES['product_image']['error'] . " -->";
    }
    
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
            $upload_message = "❌ Invalid file type: " . $file_type . ". Please upload JPG, PNG, GIF, or WebP images only.";
        }
        // Validate file size (5MB max)
        elseif ($file_size > 5 * 1024 * 1024) {
            $upload_message = "❌ File too large: " . number_format($file_size) . " bytes. Please upload images smaller than 5MB.";
        }
        else {
            // Delete old image if it exists and is not a default
            if ($product['image_path'] && !strpos($product['image_path'], 'default_cartoon.svg')) {
                $old_file = str_replace('../', '', $product['image_path']);
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }
            
            // Generate unique filename to prevent conflicts
            $file_extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
            $unique_name = 'product_' . uniqid() . '_' . time() . '.' . $file_extension;
            $target_file = $target_dir . $unique_name;
            
            if (move_uploaded_file($file_tmp, $target_file)) {
                // Store path with ../ prefix to match existing format
                $image_path = '../uploads/products/' . $unique_name;
                $upload_message = "✅ Image updated successfully! New file: " . $unique_name;
            } else {
                $upload_message = "❌ Failed to move uploaded file. Target: " . $target_file . ". Check folder permissions and disk space.";
            }
        }
    } elseif (isset($_FILES['product_image']) && $_FILES['product_image']['error'] != 4) {
        // Handle upload errors (error code 4 = no file uploaded)
        $error_messages = [
            1 => 'File too large (exceeds upload_max_filesize: ' . ini_get('upload_max_filesize') . ')',
            2 => 'File too large (exceeds MAX_FILE_SIZE)',
            3 => 'File was only partially uploaded',
            6 => 'Missing temporary folder',
            7 => 'Failed to write file to disk',
            8 => 'Upload stopped by extension'
        ];
        $error_code = $_FILES['product_image']['error'];
        $upload_message = "❌ Upload error: " . ($error_messages[$error_code] ?? "Unknown error (code: $error_code)");
    }

    // Update product information (now includes image_path and requires_prescription)
    $stmt = $conn->prepare("UPDATE products SET product_name=?, category=?, sub_category=?, sub_sub_category=?, description=?, price=?, expiry_date=?, image_path=?, requires_prescription=? WHERE id=?");
    $stmt->bind_param("sssssdssii", $product_name, $category, $sub_category, $sub_sub_category, $description, $price, $expiry_date, $image_path, $requires_prescription, $id);
    
    if ($stmt->execute()) {
        // Add success message for database update
        if (!empty($upload_message) && strpos($upload_message, '✅') !== false) {
            $upload_message .= " Database updated successfully!";
        }
    } else {
        $upload_message = "❌ Database update failed: " . $stmt->error;
    }

    // Update stock for ALL branches dynamically
    foreach ($branches as $branch) {
        $branch_id = $branch['id'];
        $stock_field = 'stock_branch_' . $branch_id;
        $stock_quantity = $_POST[$stock_field] ?? 0;
        
        // Insert or update stock for this branch
        $stmt = $conn->prepare("INSERT INTO product_stock (product_id, branches_id, stock_quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE stock_quantity = ?");
        $stmt->bind_param("iiii", $id, $branch_id, $stock_quantity, $stock_quantity);
        $stmt->execute();
    }

    // Auto-sync: Update total stock in products table (sum of all branches)
    $stmt = $conn->prepare("UPDATE products SET stock_quantity = (SELECT COALESCE(SUM(stock_quantity), 0) FROM product_stock WHERE product_id = ?) WHERE id = ?");
    $stmt->bind_param("ii", $id, $id);
    $stmt->execute();

    header("Location: productlist.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Update Product</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f7fa;
        }
        .update-card {
            max-width: 580px;
            margin: 60px auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,.12);
            padding: 32px;
        }
        .update-card h2 {
            color: #00695c;
            font-weight: 700;
            margin-bottom: 28px;
            text-align: center;
        }
        .form-label {
            color: #00796b;
            font-weight: 600;
        }
        .form-control:focus {
            border-color: #20b2aa;
            box-shadow: 0 0 0 0.2rem rgba(32,178,170,.15);
        }
        .btn-teal {
            background: #20b2aa;
            color: #fff;
            font-weight: 600;
            border: none;
        }
        .btn-teal:hover {
            background: #138d87;
            color: #fff;
        }
        .btn-secondary {
            font-weight: 600;
        }
        .stock-section {
            background: #f8fffe;
            border: 1px solid #b2dfdb;
            border-radius: 8px;
            padding: 16px;
            margin: 16px 0;
        }
        .stock-section-title {
            color: #00695c;
            font-weight: 600;
            margin-bottom: 12px;
            font-size: 16px;
        }
        .branch-stock {
            margin-bottom: 12px;
            padding: 10px;
            background: #ffffff;
            border-radius: 6px;
            border-left: 4px solid #20b2aa;
        }
        .branch-name {
            font-weight: 600;
            color: #00695c;
            margin-bottom: 5px;
        }
        
        /* Prescription Checkbox Styles */
        .form-check {
            padding: 12px;
            background: #f8fffe;
            border: 1px solid #b2dfdb;
            border-radius: 8px;
            margin-top: 8px;
        }
        .form-check-input:checked {
            background-color: #20b2aa;
            border-color: #20b2aa;
        }
        .form-check-input:focus {
            box-shadow: 0 0 0 0.2rem rgba(32,178,170,.25);
            border-color: #20b2aa;
        }
        .form-check-label {
            color: #00695c;
            font-weight: 600;
        }
        
        /* Image Upload Styles */
        .image-upload-container {
            margin-bottom: 15px;
        }

        .image-preview {
            width: 200px;
            height: 150px;
            border: 2px dashed #20b2aa;
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #f8fffe;
            position: relative;
            overflow: hidden;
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
            font-size: 24px;
            color: #20b2aa;
            margin-bottom: 8px;
        }

        .preview-placeholder p {
            margin: 0;
            font-weight: 500;
            color: #00695c;
        }

        .preview-placeholder small {
            color: #666;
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
<div class="update-card">
    <h2>Update Product & Stock</h2>
    <?php if (!empty($upload_message)): ?>
        <div class="alert <?= strpos($upload_message, '✅') !== false ? 'alert-success' : 'alert-danger' ?>" style="margin-bottom: 20px; padding: 15px; border-radius: 5px; <?= strpos($upload_message, '✅') !== false ? 'background-color: #d4edda; border-color: #c3e6cb; color: #155724;' : 'background-color: #f8d7da; border-color: #f5c6cb; color: #721c24;' ?>">
            <?= $upload_message ?>
        </div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <div class="mb-3">
            <label class="form-label">Product Name</label>
            <input type="text" name="product_name" class="form-control" value="<?= htmlspecialchars($product['product_name']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Main Category</label>
            <select name="category" id="category" class="form-control" required onchange="updateSubCategories()">
                <option value="">Select Category</option>
                <?php
                // Get all distinct categories from database with deduplication
                $cat_result = $conn->query("
                    SELECT category, COUNT(*) as count 
                    FROM products 
                    WHERE category IS NOT NULL AND category != '' 
                    GROUP BY LOWER(category) 
                    ORDER BY category
                ");
                
                $seen_categories = [];
                while ($cat_row = $cat_result->fetch_assoc()) {
                    $category = $cat_row['category'];
                    $category_lower = strtolower($category);
                    
                    // Only show each category once (case-insensitive)
                    if (!isset($seen_categories[$category_lower])) {
                        $selected = ($product['category'] == $category) ? 'selected' : '';
                        echo '<option value="' . htmlspecialchars($category) . '" ' . $selected . '>' . htmlspecialchars(ucwords($category)) . '</option>';
                        $seen_categories[$category_lower] = true;
                    }
                }
                ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Sub Category</label>
            <select name="sub_category" id="sub_category" class="form-control" onchange="updateSubSubCategories()">
                <option value="">Select Sub Category</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Sub-Sub Category</label>
            <select name="sub_sub_category" id="sub_sub_category" class="form-control">
                <option value="">Select Sub-Sub Category (Optional)</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3" required><?= htmlspecialchars($product['description']) ?></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Price</label>
            <input type="number" step="0.01" name="price" class="form-control" value="<?= htmlspecialchars($product['price']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Expiry Date</label>
            <input type="date" name="expiry_date" class="form-control" value="<?= !empty($product['expiry_date']) ? date('Y-m-d', strtotime($product['expiry_date'])) : '' ?>">
            <small class="text-muted">Leave empty if not applicable</small>
        </div>
        
        <!-- Requires Prescription Checkbox -->
        <div class="mb-3">
            <div class="form-check">
                <input type="checkbox" name="requires_prescription" id="requires_prescription" class="form-check-input" 
                       <?= (!empty($product['requires_prescription']) && $product['requires_prescription'] == 1) ? 'checked' : '' ?>>
                <label class="form-check-label" for="requires_prescription">
                    <strong>Requires Prescription</strong>
                </label>
                <small class="text-muted d-block">Check this if the product requires a doctor's prescription</small>
            </div>
        </div>
        
        <!-- Image Upload Section -->
        <div class="mb-3">
            <label class="form-label">Product Image</label>
            <div class="image-upload-container">
                <div class="image-preview" id="imagePreview" onclick="document.getElementById('product_image').click()">
                    <?php if (!empty($product['image_path'])): ?>
                        <img src="<?= htmlspecialchars($product['image_path']) ?>" alt="Current product image" class="preview-image">
                        <div class="image-preview-controls">
                            <button type="button" class="btn-remove-image" onclick="removeImage(); event.stopPropagation();">×</button>
                        </div>
                    <?php else: ?>
                        <div class="preview-placeholder">
                            <i class="fas fa-camera"></i>
                            <p>Click to upload new image</p>
                            <small>JPG, PNG, GIF, WebP • Max 5MB</small>
                        </div>
                    <?php endif; ?>
                </div>
                <input type="file" id="product_image" name="product_image" accept="image/*" onchange="previewImage(this)" style="display: none;">
            </div>
            <small class="text-muted">Leave empty to keep current image</small>
        </div>
        
        <!-- Dynamic Stock Management Section -->
        <div class="stock-section">
            <div class="stock-section-title">📦 Stock Management - All Branches</div>
            <?php foreach ($branches as $branch): ?>
                <div class="branch-stock">
                    <div class="branch-name"><?= htmlspecialchars($branch['name']) ?> - <?= htmlspecialchars($branch['address'] ?? $branch['location'] ?? '') ?></div>
                    <input type="number" min="0" name="stock_branch_<?= $branch['id'] ?>" class="form-control" 
                           value="<?= htmlspecialchars($stock_data[$branch['id']]) ?>" 
                           placeholder="Stock quantity for <?= htmlspecialchars($branch['name']) ?>" required>
                </div>
            <?php endforeach; ?>
            
            <div class="mt-2" style="font-size: 12px; color: #666;">
                <strong>✨ Now supports ALL branches dynamically!</strong><br>
                Add new branches and they'll automatically appear here.
            </div>
        </div>
        
        <div class="d-flex justify-content-between">
            <button type="submit" class="btn btn-teal px-4">Update Product & Stock</button>
            <a href="productlist.php" class="btn btn-secondary px-4">Cancel</a>
        </div>
    </form>
</div>

<script>
function updateSubCategories() {
    const categorySelect = document.getElementById('category');
    const subCategorySelect = document.getElementById('sub_category');
    const selectedCategory = categorySelect.value;

    // Store current selected value before clearing
    const currentlySelected = subCategorySelect.value;

    // Clear existing options
    subCategorySelect.innerHTML = '<option value="">Loading...</option>';

    if (!selectedCategory) {
        subCategorySelect.innerHTML = '<option value="">Select Sub Category</option>';
        updateSubSubCategories();
        return;
    }

    // Fetch subcategories from database
    fetch('get_subcategories.php?category=' + encodeURIComponent(selectedCategory))
        .then(response => response.json())
        .then(data => {
            subCategorySelect.innerHTML = '<option value="">Select Sub Category</option>';
            
            data.forEach(function(subCat) {
                const option = document.createElement('option');
                option.value = subCat.value;
                option.textContent = subCat.text;
                subCategorySelect.appendChild(option);
            });

            // Restore previously selected value or current product's subcategory
            const currentSubCategory = '<?= htmlspecialchars($product['sub_category'] ?? '') ?>';
            if (currentlySelected) {
                subCategorySelect.value = currentlySelected;
            } else if (currentSubCategory) {
                subCategorySelect.value = currentSubCategory;
            }

            // Update sub-sub categories after loading subcategories
            updateSubSubCategories();
        })
        .catch(error => {
            console.error('Error fetching subcategories:', error);
            subCategorySelect.innerHTML = '<option value="">Error loading subcategories</option>';
        });
}

function updateSubSubCategories() {
    const categorySelect = document.getElementById('category');
    const subCategorySelect = document.getElementById('sub_category');
    const subSubCategorySelect = document.getElementById('sub_sub_category');
    const selectedCategory = categorySelect.value;
    const selectedSubCategory = subCategorySelect.value;

    // Store current selected value before clearing
    const currentlySelected = subSubCategorySelect.value;

    // Clear current options
    subSubCategorySelect.innerHTML = '<option value="">Select Sub-Sub Category</option>';

    if (!selectedCategory || !selectedSubCategory) {
        return;
    }

    // Show loading state
    subSubCategorySelect.innerHTML = '<option value="">Loading...</option>';

    // Fetch sub-subcategories from database
    fetch('get_subsubcategories.php?category=' + encodeURIComponent(selectedCategory) + '&sub_category=' + encodeURIComponent(selectedSubCategory))
        .then(response => response.json())
        .then(data => {
            subSubCategorySelect.innerHTML = '<option value="">Select Sub-Sub Category (Optional)</option>';
            
            data.forEach(function(subSubCat) {
                const option = document.createElement('option');
                option.value = subSubCat.value;
                option.textContent = subSubCat.text;
                subSubCategorySelect.appendChild(option);
            });

            // Restore previously selected value or current product's sub-subcategory
            const currentSubSubCategory = '<?= htmlspecialchars($product['sub_sub_category'] ?? '') ?>';
            if (currentlySelected) {
                subSubCategorySelect.value = currentlySelected;
            } else if (currentSubSubCategory) {
                subSubCategorySelect.value = currentSubSubCategory;
            }
        })
        .catch(error => {
            console.error('Error fetching sub-subcategories:', error);
            subSubCategorySelect.innerHTML = '<option value="">Select Sub-Sub Category (Optional)</option>';
        });
}

// Initialize categories on page load
document.addEventListener('DOMContentLoaded', function() {
    // Store current values first
    const currentCategory = '<?= htmlspecialchars($product['category'] ?? '') ?>';
    const currentSubCategory = '<?= htmlspecialchars($product['sub_category'] ?? '') ?>';
    const currentSubSubCategory = '<?= htmlspecialchars($product['sub_sub_category'] ?? '') ?>';
    
    // Initialize categories if there's a current category
    if (currentCategory) {
        // Set the category dropdown first
        document.getElementById('category').value = currentCategory;
        
        // Load subcategories
        updateSubCategories();
    }
    
    // Update image preview state
    const preview = document.getElementById('imagePreview');
    const currentImg = preview.querySelector('.preview-image');
    if (currentImg) {
        preview.classList.add('has-image');
    }
});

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
            <small>JPG, PNG, GIF, WebP • Max 5MB</small>
        </div>
    `;
    preview.classList.remove('has-image');
}
</script>
</body>
</html>