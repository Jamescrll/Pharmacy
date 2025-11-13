<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: ../authentication/login.php");
    exit();
}

include('../config/database.php');
$order_number = isset($_GET['order_number']) ? htmlspecialchars($_GET['order_number']) : 'N/A';

// Fetch order details including branch information and prescription
$order_details = null;
$prescription_uploaded = false;
if ($order_number !== 'N/A') {
    $stmt = $conn->prepare("SELECT o.*, b.name as branch_name, b.address as branch_address 
                           FROM orders o 
                           JOIN branches b ON o.branch_id = b.id 
                           WHERE o.order_number = ? AND o.user_id = ?");
    $stmt->bind_param("si", $order_number, $_SESSION['user_id']);
    $stmt->execute();
    $order_details = $stmt->get_result()->fetch_assoc();
    
    // Check if prescription was uploaded for this order
    if ($order_details) {
        $prescription_stmt = $conn->prepare("SELECT COUNT(*) as prescription_count FROM order_prescriptions WHERE order_id = ?");
        $prescription_stmt->bind_param("i", $order_details['id']);
        $prescription_stmt->execute();
        $prescription_result = $prescription_stmt->get_result()->fetch_assoc();
        $prescription_uploaded = $prescription_result['prescription_count'] > 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order Successful - Yvette Farmacia</title>
  <link rel="stylesheet" href="../assets/customer-style.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="../assets/checkout-style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

  <?php include('customer_header.php'); ?>

  <main>
    <section class="checkout-section">
        <div class="container">
            <div class="order-success-container">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h2>Order Placed Successfully!</h2>
                <p>Your order has been placed and will be prepared for pickup at our pharmacy.</p>
                <div class="pickup-info">
                    <h4><i class="fas fa-store"></i> Pickup Information</h4>
                    <p><strong>Order Number:</strong> <?php echo $order_number; ?></p>
                    <p><strong>Status:</strong> Being Prepared</p>
                    <?php if ($order_details): ?>
                    <p><strong>Pickup Branch:</strong> <?php echo htmlspecialchars($order_details['branch_name']); ?></p>
                    <p><strong>Branch Address:</strong> <?php echo htmlspecialchars($order_details['branch_address']); ?></p>
                    <p><strong>Total Amount:</strong> ₱<?php echo number_format($order_details['total_amount'], 2); ?></p>
                    <?php else: ?>
                    <p><strong>Pickup Location:</strong> Yvette Farmacia</p>
                    <?php endif; ?>
                    <p><strong>Payment:</strong> Cash on Pickup</p>
                    <?php if ($prescription_uploaded): ?>
                    <div class="prescription-notice">
                        <i class="fas fa-file-medical"></i>
                        <span>Your prescription has been uploaded successfully!</span>
                    </div>
                    <?php endif; ?>

                </div>
                <div class="success-actions">
                    <a href="products.php" class="btn-primary">Continue Shopping</a>
                    <a href="my_orders.php" class="btn-secondary">View My Orders</a>
                </div>
            </div>
        </div>
    </section>
  </main>

  <?php include('footer.php'); ?>

</body>
</html>