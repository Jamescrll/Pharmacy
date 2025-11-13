<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'pharmacist') {
    header("Location: ../authentication/login.php");
    exit();
}

// Include database connection
require_once '../config/database.php';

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

// Fetch branch-specific sales stats and products
$today = date('Y-m-d');
$stats = [
    'dailyTransactions' => 0,
    'totalSales' => 0.00
];

// Get sales stats for this pharmacist's branch only
$sqlStats = "SELECT COUNT(*) as dailyTransactions, COALESCE(SUM(total_amount),0) as totalSales 
             FROM sales 
             WHERE DATE(sale_date) = CURDATE() 
             AND branch_id = ?";
$statsStmt = $conn->prepare($sqlStats);
$statsStmt->bind_param("i", $assigned_branch_id);
$statsStmt->execute();
$resultStats = $statsStmt->get_result();
if ($resultStats && $row = $resultStats->fetch_assoc()) {
    $stats['dailyTransactions'] = (int)$row['dailyTransactions'];
    $stats['totalSales'] = (float)$row['totalSales'];
}

// Fetch products with branch-specific stock quantities
$products = [];
$sql = "SELECT p.id as product_id, p.product_name, p.price as unit_price, p.image_path as image_url,
               ps.stock_quantity
        FROM products p 
        INNER JOIN product_stock ps ON p.id = ps.product_id 
        WHERE p.status = 'active' AND ps.branches_id = ?
        ORDER BY p.product_name ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $assigned_branch_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>POS - Sales Management</title>
  
  <!-- Favicon -->
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon-32x32.png">
  <link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon-16x16.png">
  <link rel="shortcut icon" href="../assets/favicon.ico">
  
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <link href="../assets/pos-style.css" rel="stylesheet">
  <style>
    .back-button {
      position: fixed;
      top: 20px;
      left: 20px;
      background: #20b2aa;
      color: white;
      border: none;
      padding: 12px 20px;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 500;
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: 8px;
      box-shadow: 0 2px 10px rgba(32, 178, 170, 0.3);
      transition: all 0.3s ease;
      z-index: 1000;
    }
    .back-button:hover {
      background: #17a2b8;
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(32, 178, 170, 0.4);
      color: white;
      text-decoration: none;
    }
    .back-button i {
      font-size: 16px;
    }
    .branch-info-pos {
      font-size: 14px;
      color: #6b7280;
      margin-top: 5px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .branch-info-pos i {
      color: #20b2aa;
    }
    .branch-info-pos strong {
      color: #1f2937;
      font-weight: 600;
    }
    
    /* Make medicine grid scrollable */
    .medicine-grid {
      max-height: calc(100vh - 200px);
      overflow-y: auto;
      padding-right: 8px;
    }
    
    /* Customize scrollbar */
    .medicine-grid::-webkit-scrollbar {
      width: 8px;
    }
    
    .medicine-grid::-webkit-scrollbar-track {
      background: #f1f1f1;
      border-radius: 4px;
    }
    
    .medicine-grid::-webkit-scrollbar-thumb {
      background: #20b2aa;
      border-radius: 4px;
    }
    
    .medicine-grid::-webkit-scrollbar-thumb:hover {
      background: #17a2b8;
    }
    
    /* Add right margin to right panel */
    .right-panel {
      margin-right: 20px;
    }

    /* Professional Payment Modal Styles */
    .payment-modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.6);
      backdrop-filter: blur(4px);
      z-index: 10000;
      opacity: 0;
      transition: all 0.3s ease;
    }

    .payment-modal.show {
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 1;
    }

    .modal-content {
      background: white;
      border-radius: 16px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
      overflow: hidden;
      width: 90%;
      max-width: 480px;
      transform: scale(0.9) translateY(20px);
      transition: transform 0.3s ease;
    }

    .payment-modal.show .modal-content {
      transform: scale(1) translateY(0);
    }

    .modal-header {
      background: linear-gradient(135deg, #17C8B4 0%, #20b2aa 100%);
      color: white;
      padding: 24px;
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .modal-header i {
      font-size: 24px;
    }

    .modal-header h3 {
      margin: 0;
      font-size: 20px;
      font-weight: 600;
    }

    .modal-body {
      padding: 24px;
    }

    .order-summary {
      background: #f8fafc;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
      border: 1px solid #e2e8f0;
    }

    .summary-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
    }

    .summary-item:last-child {
      margin-bottom: 0;
    }

    .summary-item .label {
      color: #64748b;
      font-weight: 500;
    }

    .summary-item .value {
      font-weight: 600;
      color: #1e293b;
    }

    .discount-row .value {
      color: #ef4444;
    }

    .total-row {
      padding-top: 12px;
      border-top: 2px solid #e2e8f0;
      margin-top: 8px;
    }

    .total-row .label,
    .total-row .value {
      font-size: 18px;
      font-weight: 700;
    }

    .total-row .value {
      color: #17C8B4;
    }

    .confirmation-message {
      text-align: center;
      padding: 16px;
      background: #fef3cd;
      border-radius: 8px;
      border-left: 4px solid #f59e0b;
    }

    .confirmation-message i {
      font-size: 24px;
      color: #f59e0b;
      margin-bottom: 8px;
    }

    .confirmation-message p {
      margin: 0;
      color: #92400e;
      font-weight: 500;
    }

    .modal-footer {
      padding: 20px 24px;
      background: #f8fafc;
      display: flex;
      gap: 12px;
      justify-content: flex-end;
    }

    .btn-modal {
      padding: 12px 24px;
      border: none;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s ease;
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 14px;
    }

    .btn-cancel-modal {
      background: #f1f5f9;
      color: #64748b;
      border: 1px solid #e2e8f0;
    }

    .btn-cancel-modal:hover {
      background: #e2e8f0;
      color: #475569;
    }

    .btn-confirm-modal {
      background: linear-gradient(135deg, #17C8B4 0%, #20b2aa 100%);
      color: white;
    }

    .btn-confirm-modal:hover {
      background: linear-gradient(135deg, #20b2aa 0%, #17a2b8 100%);
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(23, 200, 180, 0.3);
    }
  </style>
</head>
<body>
  <!-- Back Button -->
  <a href="pharmacist.php" class="back-button">
    <i class="fas fa-arrow-left"></i>
    <span>Back to Dashboard</span>
  </a>

  <!-- Stats Bar -->
  <div class="stats-bar-horizontal" id="statsBar">
    <div class="stat-item interactive" tabindex="0" title="Pharmacist">
      <div class="stat-icon pharmacist"><i class="fas fa-user"></i></div>
      <div class="stat-details">
        <h3>Pharmacist:</h3>
        <div class="stat-value"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
      </div>
    </div>
    <div class="stat-item interactive" tabindex="0" title="Daily Transactions">
      <div class="stat-icon transactions"><i class="fas fa-clipboard-list"></i></div>
      <div class="stat-details">
        <h3>Daily Transactions:</h3>
  <div class="stat-value" id="dailyTransactions"><?php echo $stats['dailyTransactions']; ?></div>
      </div>
    </div>
    <div class="stat-item interactive" tabindex="0" title="Total Sales">
      <div class="stat-icon sales"><i class="fas fa-dollar-sign"></i></div>
      <div class="stat-details">
        <h3>Total Sales:</h3>
  <div class="stat-value" id="totalSales">₱<?php echo number_format($stats['totalSales'], 2); ?></div>
      </div>
    </div>
  </div>

  <!-- Main Container -->
  <div class="main-container">
    <!-- Left Panel - Medicine Grid -->
    <div class="left-panel">
      <div class="search-section">
        <input type="text" class="search-input" placeholder="Enter medicine name..." id="medicineSearch">
      </div>
      
      <div class="medicine-grid" id="medicineGrid">
        <?php if (empty($products)): ?>
        <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #6b7280;">
          <i class="fas fa-pills" style="font-size: 48px; margin-bottom: 16px; color: #d1d5db;"></i>
          <div style="font-size: 18px; font-weight: 600; margin-bottom: 8px;">No Medicines Available</div>
          <div style="font-size: 14px;">Add medicines to the system to start using the POS</div>
        </div>
        <?php else: ?>
          <?php foreach ($products as $product): ?>
          <div class="medicine-card" 
               data-product-id="<?php echo $product['product_id']; ?>"
               data-product-name="<?php echo htmlspecialchars($product['product_name']); ?>"
               data-price="<?php echo $product['unit_price']; ?>"
               data-stock="<?php echo $product['stock_quantity']; ?>"
               onclick="addToCart(this)">
            
            <?php 
            // Fix image path for POS system
            $image_src = '';
            $image_exists = false;
            
            if (!empty($product['image_url'])) {
                // Use path as stored in database (should have ../ prefix)
                $image_src = $product['image_url'];
                $image_exists = file_exists($image_src);
            }
            ?>
            
            <?php if ($image_exists): ?>
              <img src="<?php echo htmlspecialchars($image_src); ?>" 
                   alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                   style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px; margin-bottom: 8px;">
            <?php else: ?>
              <div style="width: 60px; height: 60px; background: #f3f4f6; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-bottom: 8px;">
                <i class="fas fa-pills" style="font-size: 24px; color: #9ca3af;"></i>
              </div>
            <?php endif; ?>
            
            <div class="medicine-name"><?php echo htmlspecialchars($product['product_name']); ?></div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right Panel - Cart/Order Details -->
    <div class="right-panel">
      <div class="pharmacy-header">
        <h2 class="pharmacy-title">YVETTE FARMACIA</h2>
        <div class="branch-info-pos">
          <i class="fas fa-store"></i>
          Branch: <strong><?php echo htmlspecialchars($assigned_branch_name); ?></strong>
        </div>
        
        <div class="order-details">
          <div class="order-field">
            <label>Order Number:</label>
            <input type="text" id="orderNumber" value="" placeholder="Auto-generated" readonly>
          </div>
          <div class="order-field">
            <label>Order Date:</label>
            <input type="date" id="orderDate" value="">
          </div>
        </div>
      </div>

      <div class="product-section">
        <table class="product-table">
          <thead>
            <tr>
              <th>Product Name</th>
              <th>Quantity</th>
              <th>Price</th>
              <th>Total</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody id="productTableBody">
            <tr class="empty-cart">
              <td colspan="5">
                <i class="fas fa-shopping-cart"></i>
                <div>No items in cart</div>
                <div style="font-size: 12px; margin-top: 8px;">Select medicines from the left panel</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="order-footer">
        <div class="total-section">
          <span class="total-items" id="totalItems">Items: 0</span>
          <span class="total-amount" id="grandTotal">Total: ₱0.00</span>
        </div>
        
        <div class="payment-summary">
          <div class="payment-info">
            <span class="label">Subtotal:</span>
            <span class="value" id="subtotalAmount">₱0.00</span>
          </div>
          <div class="payment-info">
            <span class="label">Discount:</span>
            <span class="value" id="discountAmount">₱0.00</span>
          </div>
          <div class="payment-info" style="border-top: 1px solid #e5e7eb; padding-top: 8px; margin-top: 8px;">
            <span class="label" style="font-weight: 700;">Total Payable:</span>
            <span class="value" style="font-weight: 700; color: #17C8B4;" id="totalPayable">₱0.00</span>
          </div>
        </div>

        <div class="action-buttons">
          <button class="btn btn-cancel">Cancel</button>
          <button class="btn btn-discount">Discount</button>
          <button class="btn btn-pay">Pay Now</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Success Message -->
  <div id="successMessage" class="success-message">
    <i class="fas fa-check-circle"></i>
    Payment processed successfully!
  </div>

  <!-- Professional Payment Confirmation Modal -->
  <div id="paymentModal" class="payment-modal">
    <div class="modal-content">
      <div class="modal-header">
        <i class="fas fa-credit-card"></i>
        <h3>Confirm Payment</h3>
      </div>
      
      <div class="modal-body">
        <div class="order-summary">
          <div class="summary-item">
            <span class="label">Order Number:</span>
            <span class="value" id="modalOrderNumber">#ORD-001</span>
          </div>
          <div class="summary-item">
            <span class="label">Items:</span>
            <span class="value" id="modalItemCount">0 item(s)</span>
          </div>
          <div class="summary-item">
            <span class="label">Subtotal:</span>
            <span class="value" id="modalSubtotal">₱0.00</span>
          </div>
          <div class="summary-item discount-row" id="modalDiscountRow" style="display: none;">
            <span class="label">Discount:</span>
            <span class="value discount-amount" id="modalDiscount">-₱0.00</span>
          </div>
          <div class="summary-item total-row">
            <span class="label">Total Amount:</span>
            <span class="value total-amount" id="modalTotal">₱0.00</span>
          </div>
        </div>
        
        <div class="confirmation-message">
          <i class="fas fa-question-circle"></i>
          <p>Are you ready to process this payment?</p>
        </div>
      </div>
      
      <div class="modal-footer">
        <button class="btn-modal btn-cancel-modal" id="cancelPayment">
          <i class="fas fa-times"></i>
          Cancel
        </button>
        <button class="btn-modal btn-confirm-modal" id="confirmPayment">
          <i class="fas fa-check"></i>
          Process Payment
        </button>
      </div>
    </div>
  </div>

  <script>
    let cart = [];
    let orderNumber = 1;

    // Track daily transactions and total sales in JS
  let dailyTransactions = <?php echo $stats['dailyTransactions']; ?>;
  let totalSales = <?php echo $stats['totalSales']; ?>;

    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
        // Set today's date
        document.getElementById('orderDate').value = new Date().toISOString().split('T')[0];
        
        // Generate order number
        generateOrderNumber();
        
        // Add search functionality
        document.getElementById('medicineSearch').addEventListener('input', function(e) {
            searchMedicines(e.target.value);
        });
    });

    function generateOrderNumber() {
        // Fetch the last order number from database
        fetch('get_last_order_number.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    orderNumber = data.lastOrderNumber + 1;
                } else {
                    orderNumber = 1; // fallback if no orders exist
                }
                
                const today = new Date();
                const dateStr = today.getFullYear().toString() + 
                               (today.getMonth() + 1).toString().padStart(2, '0') + 
                               today.getDate().toString().padStart(2, '0');
                document.getElementById('orderNumber').value = 'SALES-' + dateStr + '-' + orderNumber.toString().padStart(3, '0');
            })
            .catch(err => {
                // Fallback to current method if fetch fails
                const today = new Date();
                const dateStr = today.getFullYear().toString() + 
                               (today.getMonth() + 1).toString().padStart(2, '0') + 
                               today.getDate().toString().padStart(2, '0');
                document.getElementById('orderNumber').value = 'SALES-' + dateStr + '-' + orderNumber.toString().padStart(3, '0');
            });
    }

    function addToCart(cardElement) {
        const productId = cardElement.dataset.productId;
        const productName = cardElement.dataset.productName;
        const price = parseFloat(cardElement.dataset.price);
        const stock = parseInt(cardElement.dataset.stock);

        if (stock <= 0) {
            alert('This product is out of stock!');
            return;
        }

        // Check if product already in cart
        const existingItem = cart.find(item => item.productId === productId);
        
        if (existingItem) {
            if (existingItem.quantity >= stock) {
                alert('Cannot add more items. Maximum stock reached!');
                return;
            }
            existingItem.quantity += 1;
            existingItem.total = existingItem.quantity * existingItem.price;
        } else {
            cart.push({
                productId: productId,
                productName: productName,
                price: price,
                quantity: 1,
                total: price,
                maxStock: stock
            });
        }

        updateCartDisplay();
        updateTotals();
    }

    function updateCartDisplay() {
        const tbody = document.getElementById('productTableBody');
        
        if (cart.length === 0) {
            tbody.innerHTML = `
                <tr class="empty-cart">
                    <td colspan="5">
                        <i class="fas fa-shopping-cart"></i>
                        <div>No items in cart</div>
                        <div style="font-size: 12px; margin-top: 8px;">Select medicines from the right panel</div>
                    </td>
                </tr>
            `;
            return;
        }

        let html = '';
        cart.forEach((item, index) => {
            html += `
                <tr class="product-row">
                    <td>${item.productName}</td>
                    <td>
                        <div class="quantity-controls">
                            <button class="qty-btn" onclick="updateQuantity(${index}, -1)">-</button>
                            <input type="number" class="qty-input" value="${item.quantity}" 
                                   onchange="setQuantity(${index}, this.value)" min="1" max="${item.maxStock}">
                            <button class="qty-btn" onclick="updateQuantity(${index}, 1)">+</button>
                        </div>
                    </td>
                    <td>₱${item.price.toFixed(2)}</td>
                    <td>₱${item.total.toFixed(2)}</td>
                    <td>
                        <button class="remove-btn" onclick="removeFromCart(${index})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
        });
        
        tbody.innerHTML = html;
    }

    function updateQuantity(index, change) {
        const item = cart[index];
        const newQuantity = item.quantity + change;
        
        if (newQuantity <= 0) {
            removeFromCart(index);
            return;
        }
        
        if (newQuantity > item.maxStock) {
            alert('Cannot exceed available stock!');
            return;
        }
        
        item.quantity = newQuantity;
        item.total = item.quantity * item.price;
        
        updateCartDisplay();
        updateTotals();
    }

    function setQuantity(index, value) {
        const item = cart[index];
        const newQuantity = parseInt(value);
        
        if (newQuantity <= 0) {
            removeFromCart(index);
            return;
        }
        
        if (newQuantity > item.maxStock) {
            alert('Cannot exceed available stock!');
            document.querySelector(`input[onchange="setQuantity(${index}, this.value)"]`).value = item.quantity;
            return;
        }
        
        item.quantity = newQuantity;
        item.total = item.quantity * item.price;
        
        updateCartDisplay();
        updateTotals();
    }

    function removeFromCart(index) {
        cart.splice(index, 1);
        updateCartDisplay();
        updateTotals();
    }

    function updateTotals() {
        const subtotal = cart.reduce((sum, item) => sum + item.total, 0);
        const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
        
        // Calculate discount
        discountAmount = (subtotal * discountPercent) / 100;
        const totalPayable = subtotal - discountAmount;
        
        document.getElementById('totalItems').textContent = `Items: ${totalItems}`;
        document.getElementById('subtotalAmount').textContent = `₱${subtotal.toFixed(2)}`;
        document.getElementById('discountAmount').textContent = `₱${discountAmount.toFixed(2)}`;
        document.getElementById('grandTotal').textContent = `Total: ₱${totalPayable.toFixed(2)}`;
        document.getElementById('totalPayable').textContent = `₱${totalPayable.toFixed(2)}`;
    }

    function searchMedicines(searchTerm) {
        const cards = document.querySelectorAll('.medicine-card');
        
        cards.forEach(card => {
            const productName = card.dataset.productName.toLowerCase();
            const isVisible = productName.includes(searchTerm.toLowerCase());
            card.style.display = isVisible ? 'flex' : 'none';
        });
    }

    // Add discount variable
    let discountPercent = 0;
    let discountAmount = 0;

    // Button event handlers
    document.querySelector('.btn-cancel').addEventListener('click', function() {
        if (confirm('Are you sure you want to cancel this order?')) {
            cart = [];
            discountPercent = 0;
            discountAmount = 0;
            // Reset discount button
            const discountBtn = document.querySelector('.btn-discount');
            discountBtn.textContent = 'Discount';
            discountBtn.style.background = '#f59e0b';
            discountBtn.disabled = false;
            discountBtn.style.opacity = '1';
            discountBtn.style.cursor = 'pointer';
            updateCartDisplay();
            updateTotals();
            orderNumber++;
            generateOrderNumber();
        }
    });

    document.querySelector('.btn-discount').addEventListener('click', function() {
        if (cart.length === 0) {
            alert('Please add items to cart before applying discount.');
            return;
        }
        
        if (discountPercent === 0) {
            // Apply 20% discount
            discountPercent = 20;
            this.textContent = 'Remove Discount';
            this.style.background = '#ef4444';
            updateTotals();
        } else {
            // Remove discount (toggle off)
            discountPercent = 0;
            this.textContent = 'Discount';
            this.style.background = '#f59e0b';
            updateTotals();
        }
    });

    document.querySelector('.btn-pay').addEventListener('click', function() {
    if (cart.length === 0) {
      alert('Please add items to cart before processing payment.');
      return;
    }
    
    // Show professional payment confirmation modal
    showPaymentConfirmation();
    });

    // Professional Payment Modal Functions
    function showPaymentConfirmation() {
        // Calculate totals
        const subtotal = cart.reduce((sum, item) => sum + item.total, 0);
        const discount = (subtotal * discountPercent) / 100;
        const total = subtotal - discount;
        
        // Update modal content
        document.getElementById('modalOrderNumber').textContent = document.getElementById('orderNumber').textContent;
        document.getElementById('modalItemCount').textContent = `${cart.length} item(s)`;
        document.getElementById('modalSubtotal').textContent = `₱${subtotal.toFixed(2)}`;
        document.getElementById('modalDiscount').textContent = `-₱${discount.toFixed(2)}`;
        document.getElementById('modalTotal').textContent = `₱${total.toFixed(2)}`;
        
        // Show/hide discount row
        const discountRow = document.getElementById('modalDiscountRow');
        discountRow.style.display = discountPercent > 0 ? 'flex' : 'none';
        
        // Show modal with animation
        const modal = document.getElementById('paymentModal');
        modal.style.display = 'flex';
        setTimeout(() => {
            modal.classList.add('show');
        }, 10);
    }

    function hidePaymentModal() {
        const modal = document.getElementById('paymentModal');
        modal.classList.remove('show');
        setTimeout(() => {
            modal.style.display = 'none';
        }, 300);
    }

    // Modal event listeners
    document.getElementById('cancelPayment').addEventListener('click', hidePaymentModal);
    
    document.getElementById('confirmPayment').addEventListener('click', function() {
        hidePaymentModal();
        processPayment();
    });

    // Close modal when clicking outside
    document.getElementById('paymentModal').addEventListener('click', function(e) {
        if (e.target === this) {
            hidePaymentModal();
        }
    });

    function processPayment() {
      // Send cart data to save_sale.php via AJAX
      fetch('save_sale.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({ 
          cart: cart,
          discountPercent: discountPercent,
          discountAmount: discountAmount
        })
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          // Show success message
          const successMsg = document.getElementById('successMessage');
          successMsg.classList.add('show');
          setTimeout(() => {
            successMsg.classList.remove('show');
          }, 3000);
          // Update daily transactions and total sales
          dailyTransactions++;
          document.getElementById('dailyTransactions').textContent = dailyTransactions;
          const orderTotal = cart.reduce((sum, item) => sum + item.total, 0) - discountAmount;
          totalSales += orderTotal;
          document.getElementById('totalSales').textContent = `₱${totalSales.toFixed(2)}`;
          // Clear cart and reset discount
          cart = [];
          discountPercent = 0;
          discountAmount = 0;
          // Reset discount button
          const discountBtn = document.querySelector('.btn-discount');
          discountBtn.textContent = 'Discount';
          discountBtn.style.background = '#f59e0b';
          discountBtn.disabled = false;
          discountBtn.style.opacity = '1';
          discountBtn.style.cursor = 'pointer';
          updateCartDisplay();
          updateTotals();
          orderNumber++;
          generateOrderNumber();
        } else {
          alert('Failed to save sale: ' + (data.message || 'Unknown error'));
        }
      })
      .catch(err => {
        console.error('Error details:', err);
        alert('Error saving sale. Details: ' + err.message);
      });
    }
  </script>

</body>
</html>
