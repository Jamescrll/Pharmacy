<?php
session_start();

// Set timezone for consistent time calculations
date_default_timezone_set('Asia/Manila');

// Check store hours first
include('../includes/store_hours.php');
if (!StoreHours::isStoreOpen()) {
    $_SESSION['checkout_error'] = 'Store is currently closed. Store hours: 6:00 AM - 7:30 PM. Please complete your order during store hours.';
    header("Location: cart.php");
    exit();
}

// Redirect if not a customer, or if the cart is empty
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer' || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}
include('../config/database.php');

$cart = $_SESSION['cart'] ?? [];
$cart_total = $_SESSION['cart_total'] ?? 0;

// Fetch user details to pre-fill the form
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name, email, phone FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch available branches for pickup
$branches_stmt = $conn->prepare("SELECT id, name, address FROM branches ORDER BY name");
$branches_stmt->execute();
$branches = $branches_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Checkout - Yvette Farmacia</title>
  
  <!-- Favicon -->
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon-32x32.png">
  <link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon-16x16.png">
  <link rel="shortcut icon" href="../assets/favicon.ico">
  
  <link rel="stylesheet" href="../assets/customer-style.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="../assets/checkout-style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  
  <style>
    .prescription-section {
      border: 2px solid #14b8a6;
      border-radius: 8px;
      background: #ffffff;
      padding: 15px;
      margin: 15px 0;
      position: relative;
      overflow: hidden;
    }
    
    .prescription-section::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 3px;
      background: linear-gradient(90deg, #2dd4bf, #14b8a6);
    }
    
    .prescription-notice {
      background: #ffffff;
      padding: 12px;
      border-radius: 6px;
      margin-bottom: 12px;
      border-left: 4px solid #14b8a6;
      box-shadow: 0 2px 5px rgba(20, 184, 166, 0.1);
    }
    
    .prescription-products {
      margin: 8px 0;
      padding-left: 16px;
    }
    
    .prescription-products li {
      margin: 3px 0;
      font-weight: 600;
      color: #92400e; /* Changed to amber/orange for medical context */
    }
    
    .prescription-preview {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-top: 12px;
    }
    
    .prescription-file {
      position: relative;
      width: 100px;
      height: 100px;
      border: 2px solid #14b8a6;
      border-radius: 8px;
      overflow: hidden;
      background: #ffffff;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .prescription-file:hover {
      transform: scale(1.02);
      box-shadow: 0 8px 15px rgba(20, 184, 166, 0.2);
    }
    
    .prescription-file img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .prescription-file .file-name {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      background: linear-gradient(to top, rgba(146, 64, 14, 0.9), transparent);
      color: white;
      padding: 8px 5px 5px 5px;
      font-size: 11px;
      text-overflow: ellipsis;
      overflow: hidden;
      white-space: nowrap;
      font-weight: 500;
    }
    
    .prescription-file .remove-btn {
      position: absolute;
      top: 8px;
      right: 8px;
      background: #ef4444;
      color: white;
      border: none;
      border-radius: 50%;
      width: 26px;
      height: 26px;
      cursor: pointer;
      font-size: 12px;
      transition: all 0.3s ease;
      box-shadow: 0 2px 5px rgba(239, 68, 68, 0.3);
    }
    
    .prescription-file .remove-btn:hover {
      background: #dc2626;
      transform: scale(1.1);
    }
    
    input[type="file"] {
      padding: 10px;
      border: 2px dashed #14b8a6;
      border-radius: 6px;
      background: #ffffff;
      cursor: pointer;
      transition: all 0.3s ease;
      width: 100%;
      box-sizing: border-box;
      font-weight: 500;
      color: #92400e; /* Keep text color for medical context */
    }
    
    input[type="file"]:hover {
      border-color: #0d9488;
      background: #fafafa;
      transform: translateY(-1px);
      box-shadow: 0 4px 8px rgba(20, 184, 166, 0.15);
    }
    
    /* Mobile specific adjustments */
    @media (max-width: 768px) {
      .prescription-section {
        padding: 15px;
        margin: 15px 0;
        border-radius: 8px;
      }
      
      .prescription-preview {
        justify-content: center;
        gap: 8px;
      }
      
      .prescription-file {
        width: 100px;
        height: 100px;
        border-radius: 8px;
      }
      
      .prescription-file .file-name {
        font-size: 10px;
        padding: 5px 3px 3px 3px;
      }
      
      .prescription-file .remove-btn {
        width: 22px;
        height: 22px;
        font-size: 10px;
        top: 5px;
        right: 5px;
      }
    }
    
    @media (max-width: 480px) {
      .prescription-preview {
        flex-direction: column;
        align-items: center;
      }
      
      .prescription-file {
        width: 120px;
        height: 120px;
      }
    }
  </style>
</head>
<body>

  <?php include('customer_header.php'); ?>

  <main>
    <section class="checkout-section">
        <div class="container">
            <div class="section-header">
                <h2>Checkout</h2>
                <p class="section-subtitle">Complete your pre-order details</p>
            </div>

            <?php if (isset($_SESSION['checkout_error'])): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($_SESSION['checkout_error']); ?>
            </div>
            <?php unset($_SESSION['checkout_error']); endif; ?>

            <form action="place_order.php" method="POST" enctype="multipart/form-data" class="checkout-layout">
                <!-- Shipping & Payment Details -->
                <div class="checkout-form-container">
                    <div class="form-section">
                        <h3><i class="fas fa-store"></i> Pickup Details</h3>
                        <div class="pickup-notice">
                            <p><i class="fas fa-info-circle"></i> No delivery - Pickup only at our pharmacy. No address needed!</p>
                        </div>
                        <div class="form-group">
                            <label for="shipping_name">Your Full Name</label>
                            <input type="text" id="shipping_name" name="shipping_name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            <small>Name to be used when picking up your order</small>
                        </div>
                        <div class="form-group">
                            <label for="shipping_phone">Contact Number</label>
                            <input type="tel" id="shipping_phone" name="shipping_phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="09123456789" required>
                            <?php if (empty($user['phone'])): ?><small><span style="color: #e74c3c;"><i class="fas fa-info-circle"></i> Please add your phone number in your <a href="profile.php" style="color: #3498db;">profile</a> for faster checkout next time.</span></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="pickup_branch">Select Pickup Branch</label>
                            <select id="pickup_branch" name="pickup_branch" required class="branch-select">
                                <option value="">Choose your preferred pickup location</option>
                                <?php foreach ($branches as $branch): ?>
                                <option value="<?php echo $branch['id']; ?>">
                                    <?php echo htmlspecialchars($branch['name']); ?> - <?php echo htmlspecialchars($branch['address']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <small>Select the branch where you want to pick up your order</small>
                        </div>
                        <div class="pickup-location">
                            <h4><i class="fas fa-map-marker-alt"></i> Pickup Information</h4>
                            <p><i class="fas fa-info-circle"></i> Your order will be prepared at your selected branch and ready for pickup during business hours.</p>
                        </div>
                    </div>

                    <!-- Prescription Upload Section -->
                    <?php 
                    // Check if any item in cart requires prescription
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
                    ?>
                    
                    <?php if ($requires_prescription): ?>
                    <div class="form-section prescription-section">
                        <h3><i class="fas fa-file-medical"></i> Prescription Required</h3>
                        <div class="prescription-notice">
                            <p><i class="fas fa-exclamation-triangle"></i> The following items require a prescription:</p>
                            <ul class="prescription-products">
                                <?php foreach ($prescription_products as $product_name): ?>
                                    <li><?php echo htmlspecialchars($product_name); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <div class="form-group">
                            <label for="prescription_files">Upload Prescription(s) <span style="color: #6b7280; font-size: 0.9em;">(Max: 5 files)</span></label>
                            <input type="file" id="prescription_files" name="prescription_files[]" accept="image/*,.pdf" multiple>
                            <div class="file-counter" id="fileCounter" style="margin: 8px 0; padding: 8px 12px; background: #f0f9ff; border: 1px solid #0ea5e9; border-radius: 6px; font-size: 0.9em; color: #0369a1; display: none;">
                                <i class="fas fa-images" style="margin-right: 6px;"></i>
                                <span id="fileCountText">0 files selected</span>
                            </div>
                            <small>Upload clear photos or PDF of your prescription(s). Maximum 5 files allowed.</small>
                        </div>
                        <div class="prescription-preview" id="prescriptionPreview"></div>
                    </div>
                    <?php endif; ?>

                    <div class="form-section">
                        <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                        <div class="payment-options">
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="pay_on_pickup" checked>
                                <div class="payment-details">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <span>Cash on Pickup</span>
                                    <small>Pay when you collect your order</small>
                                </div>
                            </label>
                            <!-- Future payment methods can be added here -->
                        </div>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="order-summary">
                    <h3>Your Order</h3>
                    <div class="summary-items">
                        <?php foreach ($cart as $item): ?>
                        <div class="summary-item">
                            <span class="item-name"><?php echo htmlspecialchars($item['name']); ?> (x<?php echo $item['quantity']; ?>)</span>
                            <span class="item-price">₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span>₱<?php echo number_format($cart_total, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span><i class="fas fa-store"></i> Pickup (No Delivery)</span>
                        <span class="free-pickup">Free</span>
                    </div>
                    <div class="summary-total">
                        <span>Total to Pay on Pickup</span>
                        <span>₱<?php echo number_format($cart_total, 2); ?></span>
                    </div>
                    <button type="submit" class="btn-primary btn-place-order">
                        <i class="fas fa-store"></i> Place Pre Order
                    </button>
                </div>
            </form>
        </div>
    </section>
  </main>

  <?php include('../customer/footer.php'); ?>

  <script src="../assets/customer-script.js"></script>
  
  <script>
    // Prescription file preview functionality
    document.addEventListener('DOMContentLoaded', function() {
        // Prescription validation for checkout
        const checkoutForm = document.querySelector('form');
        const requiresPrescription = <?php echo $requires_prescription ? 'true' : 'false'; ?>;
        
        checkoutForm.addEventListener('submit', function(e) {
            if (requiresPrescription) {
                const prescriptionInput = document.getElementById('prescription_files');
                if (!prescriptionInput || prescriptionInput.files.length === 0) {
                    e.preventDefault();
                    alert('Please upload your prescription(s) before placing the order. Some items in your cart require a prescription.');
                    
                    // Scroll to prescription section
                    const prescriptionSection = document.querySelector('.prescription-section');
                    if (prescriptionSection) {
                        prescriptionSection.scrollIntoView({ behavior: 'smooth' });
                        prescriptionSection.style.border = '2px solid #ef4444';
                        setTimeout(() => {
                            prescriptionSection.style.border = '2px solid #f59e0b';
                        }, 3000);
                    }
                    return false;
                }
            }
        });
        
        const prescriptionInput = document.getElementById('prescription_files');
        const previewContainer = document.getElementById('prescriptionPreview');
        const fileCounter = document.getElementById('fileCounter');
        const fileCountText = document.getElementById('fileCountText');
        
        function updateFileCounter(count) {
            if (fileCounter && fileCountText) {
                if (count > 0) {
                    fileCounter.style.display = 'block';
                    fileCountText.textContent = `${count} file${count > 1 ? 's' : ''} selected (${count}/5)`;
                    
                    if (count >= 5) {
                        fileCounter.style.background = '#fef3c7';
                        fileCounter.style.borderColor = '#f59e0b';
                        fileCounter.style.color = '#92400e';
                    } else {
                        fileCounter.style.background = '#f0f9ff';
                        fileCounter.style.borderColor = '#0ea5e9';
                        fileCounter.style.color = '#0369a1';
                    }
                } else {
                    fileCounter.style.display = 'none';
                }
            }
        }
        
        if (prescriptionInput && previewContainer) {
            prescriptionInput.addEventListener('change', function(e) {
                previewContainer.innerHTML = '';
                let files = Array.from(e.target.files);
                
                // Limit to 5 files maximum
                if (files.length > 5) {
                    alert('⚠️ Maximum 5 files allowed. Only the first 5 files will be uploaded.');
                    files = files.slice(0, 5);
                    
                    // Update the file input to only include the first 5 files
                    const dt = new DataTransfer();
                    files.forEach(file => dt.items.add(file));
                    prescriptionInput.files = dt.files;
                }
                
                // Update file counter
                updateFileCounter(files.length);
                
                files.forEach((file, index) => {
                    const fileDiv = document.createElement('div');
                    fileDiv.className = 'prescription-file';
                    
                    if (file.type.startsWith('image/')) {
                        const img = document.createElement('img');
                        img.src = URL.createObjectURL(file);
                        fileDiv.appendChild(img);
                    } else {
                        const icon = document.createElement('div');
                        icon.innerHTML = '<i class="fas fa-file-pdf" style="font-size: 48px; color: #ef4444; display: flex; justify-content: center; align-items: center; height: 100%;"></i>';
                        fileDiv.appendChild(icon);
                    }
                    
                    const fileName = document.createElement('div');
                    fileName.className = 'file-name';
                    fileName.textContent = file.name;
                    fileDiv.appendChild(fileName);
                    
                    const removeBtn = document.createElement('button');
                    removeBtn.className = 'remove-btn';
                    removeBtn.innerHTML = '×';
                    removeBtn.type = 'button';
                    removeBtn.onclick = function() {
                        fileDiv.remove();
                        // Remove file from input (create new FileList without this file)
                        const dt = new DataTransfer();
                        const currentFiles = Array.from(prescriptionInput.files);
                        currentFiles.forEach((f, i) => {
                            if (i !== index) dt.items.add(f);
                        });
                        prescriptionInput.files = dt.files;
                        
                        // Update the file counter
                        const remainingCount = prescriptionInput.files.length;
                        updateFileCounter(remainingCount);
                    };
                    fileDiv.appendChild(removeBtn);
                    
                    previewContainer.appendChild(fileDiv);
                });
            });
        }
    });
  </script>
</body>
</html>