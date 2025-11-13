<?php
session_start();
include('../config/database.php');

echo "<h2>📊 STOCK DEDUCTION POLICY - Current Implementation</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
    .success-box { background: #d4edda; padding: 15px; margin: 15px 0; border: 1px solid #c3e6cb; border-radius: 5px; }
    .info-box { background: #d1ecf1; padding: 15px; margin: 15px 0; border: 1px solid #bee5eb; border-radius: 5px; }
    .warning-box { background: #fff3cd; padding: 15px; margin: 15px 0; border: 1px solid #ffeaa7; border-radius: 5px; }
    table { border-collapse: collapse; width: 100%; margin: 15px 0; }
    th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
    th { background: #f2f2f2; font-weight: bold; }
    .pos-system { background: #e8f5e8; }
    .customer-order { background: #fff3e0; }
    .code { background: #f8f9fa; padding: 10px; margin: 10px 0; font-family: monospace; border-left: 4px solid #007bff; }
</style>";

echo "<div class='success-box'>";
echo "<h3>✅ PERFECT! Stock Deduction Policy na gusto mo:</h3>";
echo "<p><strong>\"Stock deduction lang sa POS, hindi sa customer orders\"</strong></p>";
echo "</div>";

echo "<div class='info-box'>";
echo "<h3>📋 Current Implementation Summary</h3>";
echo "<table>";
echo "<tr><th>System</th><th>Stock Deduction</th><th>When</th><th>Purpose</th></tr>";
echo "<tr class='pos-system'>";
echo "<td><strong>🏪 POS System</strong><br>(save_sale.php)</td>";
echo "<td><strong>✅ YES - Immediate</strong></td>";
echo "<td>When pharmacist completes sale</td>";
echo "<td>Confirmed transaction, guaranteed payment</td>";
echo "</tr>";
echo "<tr class='customer-order'>";
echo "<td><strong>🛒 Customer Orders</strong><br>(place_order.php)</td>";
echo "<td><strong>❌ NO - Check Only</strong></td>";
echo "<td>Stock check pero no deduction</td>";
echo "<td>Pending order, pwedeng ma-cancel</td>";
echo "</tr>";
echo "</table>";
echo "</div>";

echo "<div class='warning-box'>";
echo "<h3>🔄 Complete Workflow</h3>";
echo "<p><strong>Scenario: Customer Order Process</strong></p>";
echo "<ol>";
echo "<li><strong>Customer places order:</strong> Stock checked but NOT deducted</li>";
echo "<li><strong>Order goes to pharmacist:</strong> Pharmacist sees pending order</li>";
echo "<li><strong>Pharmacist processes via POS:</strong> Stock deducted here</li>";
echo "<li><strong>Or order completed via manage orders:</strong> Would need stock deduction implementation</li>";
echo "</ol>";
echo "</div>";

// Show current stock levels for demonstration
if (isset($_SESSION['role']) && $_SESSION['role'] == 'pharmacist') {
    $pharmacist_id = $_SESSION['user_id'];
    
    // Get pharmacist's branch
    $branch_sql = "SELECT pb.branch_id, b.name as branch_name FROM pharmacist_branches pb 
                   LEFT JOIN branches b ON pb.branch_id = b.id 
                   WHERE pb.pharmacist_id = ?";
    $branch_stmt = $conn->prepare($branch_sql);
    $branch_stmt->bind_param("i", $pharmacist_id);
    $branch_stmt->execute();
    $branch_result = $branch_stmt->get_result();
    $pharmacist_branch = $branch_result->fetch_assoc();
    
    if ($pharmacist_branch) {
        $assigned_branch_id = $pharmacist_branch['branch_id'];
        $assigned_branch_name = $pharmacist_branch['branch_name'];
        
        echo "<div class='info-box'>";
        echo "<h3>📊 Your Branch Stock (POS will deduct from here)</h3>";
        echo "<p><strong>Branch:</strong> $assigned_branch_name</p>";
        
        $stock_sql = "SELECT ps.product_id, p.product_name, ps.stock_quantity, p.price
                      FROM product_stock ps 
                      LEFT JOIN products p ON ps.product_id = p.id 
                      WHERE ps.branches_id = ? AND ps.stock_quantity > 0
                      ORDER BY ps.stock_quantity DESC
                      LIMIT 10";
        $stock_stmt = $conn->prepare($stock_sql);
        $stock_stmt->bind_param("i", $assigned_branch_id);
        $stock_stmt->execute();
        $stock_result = $stock_stmt->get_result();
        
        if ($stock_result->num_rows > 0) {
            echo "<table>";
            echo "<tr><th>Product</th><th>Current Stock</th><th>Price</th><th>POS Action</th></tr>";
            while($stock = $stock_result->fetch_assoc()) {
                echo "<tr class='pos-system'>";
                echo "<td>{$stock['product_name']}</td>";
                echo "<td>{$stock['stock_quantity']} units</td>";
                echo "<td>₱" . number_format($stock['price'], 2) . "</td>";
                echo "<td>✅ Will deduct when sold via POS</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        echo "</div>";
    }
}

echo "<div class='success-box'>";
echo "<h3>🎯 Benefits ng Current Setup</h3>";
echo "<ul>";
echo "<li><strong>✅ Accurate inventory:</strong> Stock deducted only on confirmed sales</li>";
echo "<li><strong>✅ No ghost reservations:</strong> Customer orders don't lock stock</li>";
echo "<li><strong>✅ Flexible order management:</strong> Orders can be cancelled without stock issues</li>";
echo "<li><strong>✅ Real-time POS accuracy:</strong> Immediate deduction on actual sales</li>";
echo "</ul>";
echo "</div>";

echo "<div class='warning-box'>";
echo "<h3>⚠️ Important Note</h3>";
echo "<p><strong>If you want stock deduction when pharmacist approves customer orders,</strong> need to add stock deduction sa manage orders page kada i-approve ng pharmacist ang order.</p>";
echo "<p>Currently, customer orders are checked for stock availability pero hindi pa nag-deduct until POS transaction.</p>";
echo "</div>";

echo "<div class='info-box'>";
echo "<h3>🧪 Test the Current System</h3>";
echo "<ol>";
echo "<li><strong>Customer Order Test:</strong>";
echo "<ul>";
echo "<li>Login as customer, place order</li>";
echo "<li>Check stock levels - should remain same</li>";
echo "</ul>";
echo "</li>";
echo "<li><strong>POS Sale Test:</strong>";
echo "<ul>";
echo "<li>Login as pharmacist, make POS sale</li>";
echo "<li>Check stock levels - should decrease immediately</li>";
echo "</ul>";
echo "</li>";
echo "</ol>";
echo "</div>";
?>