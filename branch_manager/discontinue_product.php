<?php
session_start();
include('../config/database.php');

$id = $_GET['id'] ?? null;
$action = $_GET['action'] ?? 'discontinue'; // Now supports both discontinue and undiscontinue actions
$error = null;
$success = false;

if ($id) {
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Fetch product data before discontinuing
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();

        if ($product) {
            // Save to session for undo (if needed in the future)
            $_SESSION['undo_product'] = $product;
            
            if ($action == 'discontinue') {
                // Mark product as discontinued
                $update_stmt = $conn->prepare("UPDATE products SET status = 'discontinued' WHERE id = ?");
                $update_stmt->bind_param("i", $id);
                $update_stmt->execute();
                
                // Set a flag to show a different message
                $_SESSION['product_discontinued'] = true;
                $_SESSION['discontinued_name'] = $product['product_name'];
                
                $conn->commit();
                header("Location: productlist.php?discontinued=1&name=" . urlencode($product['product_name']));
                exit;
            } else if ($action == 'undiscontinue') {
                // Mark product as active again
                $update_stmt = $conn->prepare("UPDATE products SET status = 'active' WHERE id = ?");
                $update_stmt->bind_param("i", $id);
                $update_stmt->execute();
                
                // Set a flag to show a different message
                $_SESSION['product_reactivated'] = true;
                $_SESSION['reactivated_name'] = $product['product_name'];
                
                $conn->commit();
                header("Location: productlist.php?reactivated=1&name=" . urlencode($product['product_name']));
                exit;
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

if ($error) {
    header("Location: productlist.php?error=" . urlencode($error));
    exit;
} else {
    // Redirect back to product list if something went wrong
    header("Location: productlist.php");
    exit;
}
?>