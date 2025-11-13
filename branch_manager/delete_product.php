
<?php
session_start();
include('../config/database.php');

$id = $_GET['id'] ?? null;
$action = 'discontinue'; // Only discontinue action is available now
$error = null;
$success = false;

if ($id) {
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Fetch product data before deleting
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();

        if ($product) {
            // Save to session for undo
            $_SESSION['undo_product'] = $product;
            
            // If action is to discontinue, mark product as discontinued
            if ($action == 'discontinue') {
                $update_stmt = $conn->prepare("UPDATE products SET status = 'discontinued' WHERE id = ?");
                $update_stmt->bind_param("i", $id);
                $update_stmt->execute();
                
                // Set a flag to show a different message
                $_SESSION['product_discontinued'] = true;
                $_SESSION['discontinued_name'] = $product['product_name'];
                
                $conn->commit();
                header("Location: productlist.php?discontinued=1&name=" . urlencode($product['product_name']));
                exit;
            }
            
            // Check if product exists in order_items
            $has_orders = false;
            try {
                $check_orders = $conn->prepare("SELECT COUNT(*) as count FROM order_items WHERE product_id = ?");
                if ($check_orders) {
                    $check_orders->bind_param("i", $id);
                    $check_orders->execute();
                    $order_result = $check_orders->get_result();
                    $has_orders = ($order_result->fetch_assoc()['count'] > 0);
                }
            } catch (Exception $e) {
                // If table doesn't exist or other error, assume no orders
                $has_orders = false;
            }
            
            if ($has_orders) {
                // Prevent deletion for products with order history
                throw new Exception("This product has order history and cannot be deleted. Please use the Discontinue option instead.");
                $_SESSION['discontinued_name'] = $product['product_name'];
                
                // We'll commit and exit from the try block
                $conn->commit();
                $success = true; // Mark as success
                
                // Skip the rest of the deletion code
                // This return statement was removed, causing the white screen
                return;
            } else {
                // No order history - proceed with deletion
                
                // First delete related records in product_stock to avoid foreign key constraints
                $stmt_stock = $conn->prepare("DELETE FROM product_stock WHERE product_id = ?");
                $stmt_stock->bind_param("i", $id);
                $stmt_stock->execute();
                
                // Delete records from cart table if they exist
                $stmt_cart = $conn->prepare("DELETE FROM cart WHERE product_id = ?");
                if ($stmt_cart) {
                    $stmt_cart->bind_param("i", $id);
                    $stmt_cart->execute();
                }
                
                // Delete records from wishlist table if they exist
                $stmt_wishlist = $conn->prepare("DELETE FROM wishlist WHERE product_id = ?");
                if ($stmt_wishlist) {
                    $stmt_wishlist->bind_param("i", $id);
                    $stmt_wishlist->execute();
                }
                
                // Finally delete the product
                $stmt_product = $conn->prepare("DELETE FROM products WHERE id = ?");
                $stmt_product->bind_param("i", $id);
                $result = $stmt_product->execute();
                
                if ($result) {
                    $success = true;
                    $conn->commit();
                } else {
                    throw new Exception("Failed to delete product: " . $conn->error);
                }
            }
        } else {
            throw new Exception("Product not found");
        }
    } catch (Exception $e) {
        // Roll back the transaction on error
        $conn->rollback();
        $error = $e->getMessage();
    }
}

if (isset($_SESSION['product_discontinued']) && isset($_SESSION['discontinued_name'])) {
    // Product was not deleted but marked as discontinued
    $discontinued_name = $_SESSION['discontinued_name'];
    unset($_SESSION['product_discontinued']);
    unset($_SESSION['discontinued_name']);
    header("Location: productlist.php?discontinued=1&name=" . urlencode($discontinued_name));
    exit;
} else if ($error) {
    header("Location: productlist.php?error=" . urlencode($error));
    exit;
} else if ($success) {
    header("Location: productlist.php?deleted=1");
    exit;
} else {
    header("Location: productlist.php");
}
exit;
?>
