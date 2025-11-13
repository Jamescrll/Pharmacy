<?php
session_start();

// Set timezone for consistent time calculations
date_default_timezone_set('Asia/Manila');

// Check store hours first - prevent order placement outside hours
include('../includes/store_hours.php');
if (!StoreHours::isStoreOpen()) {
    $_SESSION['checkout_error'] = 'Store is currently closed. Orders cannot be placed outside store hours (6:00 AM - 7:30 PM).';
    header("Location: cart.php");
    exit();
}

include('../config/database.php');

// Security checks
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['role']) || $_SESSION['role'] != 'customer' || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$cart = $_SESSION['cart'];
$total_amount = $_SESSION['cart_total'];

// Get form data and validate - PICKUP ONLY
$pickup_name = trim($_POST['shipping_name']); // Using 'shipping_name' for compatibility but it's really pickup name
$pickup_phone = trim($_POST['shipping_phone']); // Using 'shipping_phone' for compatibility but it's pickup phone
$payment_method = trim($_POST['payment_method']);
$pickup_branch_id = intval($_POST['pickup_branch']); // Selected branch for pickup

// No shipping address needed - pickup only
$pickup_location = 'Store Pickup Only'; 

// Validate required fields
if (empty($pickup_name) || empty($pickup_phone) || empty($pickup_branch_id)) {
    $_SESSION['checkout_error'] = "Please provide your name, contact number, and select a pickup branch.";
    header("Location: checkout.php");
    exit();
}

// Validate phone number format (Philippine format)
if (!preg_match('/^(09|\+639)\d{9}$/', $pickup_phone)) {
    $_SESSION['checkout_error'] = "Please enter a valid Philippine phone number (e.g., 09123456789).";
    header("Location: checkout.php");
    exit();
}

// Validate that the selected branch exists
$branch_check = $conn->prepare("SELECT id, name FROM branches WHERE id = ?");
$branch_check->bind_param("i", $pickup_branch_id);
$branch_check->execute();
$branch_result = $branch_check->get_result();
if ($branch_result->num_rows === 0) {
    $_SESSION['checkout_error'] = "Please select a valid pickup branch.";
    header("Location: checkout.php");
    exit();
}
$selected_branch = $branch_result->fetch_assoc();

// Update customer's preferred branch for future orders
$update_preference_sql = "INSERT INTO customer_branches (customer_id, branch_id, reason) 
                          VALUES (?, ?, 'Customer selected during checkout') 
                          ON DUPLICATE KEY UPDATE 
                          branch_id = VALUES(branch_id), 
                          reason = 'Updated preference during checkout',
                          assigned_at = CURRENT_TIMESTAMP";
$update_stmt = $conn->prepare($update_preference_sql);
$update_stmt->bind_param("ii", $user_id, $pickup_branch_id);
$update_stmt->execute();

// Ensure payment method is pickup only
if ($payment_method !== 'pay_on_pickup') {
    $_SESSION['checkout_error'] = "Only cash on pickup payment is available.";
    header("Location: checkout.php");
    exit();
}

// SERVER-SIDE PRESCRIPTION VALIDATION - Critical Security Check
$requires_prescription = false;
$prescription_products = [];
foreach ($cart as $product_id => $item) {
    $check_stmt = $conn->prepare("SELECT product_name, requires_prescription FROM products WHERE id = ?");
    $check_stmt->bind_param("i", $product_id);
    $check_stmt->execute();
    $product_info = $check_stmt->get_result()->fetch_assoc();
    if ($product_info && $product_info['requires_prescription']) {
        $requires_prescription = true;
        $prescription_products[] = $product_info['product_name'];
    }
}

// If prescriptions are required but no files uploaded, block the order
if ($requires_prescription && (empty($_FILES['prescription_files']['name'][0]) || $_FILES['prescription_files']['name'][0] === '')) {
    $_SESSION['checkout_error'] = "Prescription upload is required for: " . implode(', ', $prescription_products) . ". Please upload your prescription(s) before placing the order.";
    header("Location: checkout.php");
    exit();
}

// Generate a unique order number
$order_number = 'ORD-' . strtoupper(uniqid());

// Start a transaction to ensure data integrity
$conn->begin_transaction();

try {
    // 1. Insert into 'orders' table - PICKUP ONLY with branch selection
    $order_sql = "INSERT INTO orders (user_id, order_number, total_amount, shipping_name, shipping_address, shipping_phone, payment_method, branch_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bind_param("isdssssi", $user_id, $order_number, $total_amount, $pickup_name, $pickup_location, $pickup_phone, $payment_method, $pickup_branch_id);
    $order_stmt->execute();
    $order_id = $conn->insert_id; // Get the ID of the new order

    // 2. Insert into 'order_items' table (stock will be deducted later when order is processed)
    $item_sql = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
    $item_stmt = $conn->prepare($item_sql);
    
    if (!$item_stmt) {
        throw new Exception("Failed to prepare order items statement: " . $conn->error);
    }

    // Check stock availability but don't deduct yet (will be deducted when pharmacist processes the order)
    $check_stock_sql = "SELECT stock_quantity FROM product_stock 
                       WHERE product_id = ? 
                       AND branches_id = ?";
    $check_stmt = $conn->prepare($check_stock_sql);
    
    if (!$check_stmt) {
        throw new Exception("Failed to prepare stock check statement: " . $conn->error);
    }

    foreach ($cart as $product_id => $item) {
        // Insert order item
        $item_stmt->bind_param("iiid", $order_id, $product_id, $item['quantity'], $item['price']);
        $item_stmt->execute();

        // Check if selected branch has enough stock (but don't deduct yet)
        $check_stmt->bind_param("ii", $product_id, $pickup_branch_id);
        $check_stmt->execute();
        $stock_result = $check_stmt->get_result();
        $current_stock = $stock_result->fetch_assoc();

        if (!$current_stock || $current_stock['stock_quantity'] < $item['quantity']) {
            // Get product name for better error message
            $product_name_sql = "SELECT product_name FROM products WHERE id = ?";
            $product_name_stmt = $conn->prepare($product_name_sql);
            $product_name_stmt->bind_param("i", $product_id);
            $product_name_stmt->execute();
            $product_result = $product_name_stmt->get_result();
            $product_data = $product_result->fetch_assoc();
            $product_name = $product_data['product_name'] ?? 'Unknown Product';
            
            throw new Exception("Insufficient stock for '$product_name' at the selected pickup branch. Please reduce quantity or select a different branch.");
        }

        // NOTE: Stock will be deducted later when pharmacist processes the order
        // This allows for better inventory management and prevents stock being locked for unconfirmed orders
    }

    // 3. Handle prescription file uploads if provided
    if (!empty($_FILES['prescription_files']['name'][0])) {
        $uploadDir = '../uploads/prescriptions/';
        
        // Create directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileCount = count($_FILES['prescription_files']['name']);
        
        for ($i = 0; $i < $fileCount; $i++) {
            $fileName = $_FILES['prescription_files']['name'][$i];
            $fileSize = $_FILES['prescription_files']['size'][$i];
            $fileTmpName = $_FILES['prescription_files']['tmp_name'][$i];
            $fileError = $_FILES['prescription_files']['error'][$i];
            
            // Skip empty files
            if (empty($fileName)) continue;
            
            // Validate file
            if ($fileError === 0) {
                // Check file size (max 10MB)
                if ($fileSize <= 10485760) {
                    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    $allowedExt = ['jpg', 'jpeg', 'png', 'pdf'];
                    
                    if (in_array($fileExt, $allowedExt)) {
                        // Generate unique filename
                        $newFileName = $order_number . '_prescription_' . ($i + 1) . '_' . time() . '.' . $fileExt;
                        $fileDestination = $uploadDir . $newFileName;
                        
                        if (move_uploaded_file($fileTmpName, $fileDestination)) {
                            // Store prescription info in database
                            $prescription_query = "INSERT INTO order_prescriptions (order_id, file_name, file_path, uploaded_date) VALUES (?, ?, ?, NOW())";
                            $prescription_stmt = $conn->prepare($prescription_query);
                            $prescription_stmt->bind_param("iss", $order_id, $newFileName, $fileDestination);
                            
                            if (!$prescription_stmt->execute()) {
                                throw new Exception("Failed to save prescription information for file: " . $fileName);
                            }
                        } else {
                            throw new Exception("Failed to upload prescription file: " . $fileName);
                        }
                    } else {
                        throw new Exception("Invalid file type for '$fileName'. Please upload JPG, PNG, or PDF files only.");
                    }
                } else {
                    throw new Exception("File '$fileName' is too large. Maximum 10MB allowed.");
                }
            } else {
                throw new Exception("Error uploading prescription file: " . $fileName);
            }
        }
    }

    // If all queries were successful, commit the transaction
    $conn->commit();

    // 3. Clear the cart from the session
    unset($_SESSION['cart']);
    unset($_SESSION['cart_item_count']);
    unset($_SESSION['cart_total']);
    
    // Debug: Verify cart is actually cleared
    error_log("Cart cleared after checkout. Cart status: " . (isset($_SESSION['cart']) ? 'Still exists' : 'Properly cleared'));

    // 4. Redirect to a success page
    header("Location: order_success.php?order_number=" . $order_number);
    exit();

} catch (mysqli_sql_exception $exception) {
    // If any query fails, roll back the transaction
    $conn->rollback();

    // You can log the error and show a generic error message
    // error_log("Order placement failed: " . $exception->getMessage());
    
    // For now, let's redirect back to checkout with an error
    $_SESSION['checkout_error'] = "Something went wrong. Please try again.";
    header("Location: checkout.php");
    exit();
}

?>