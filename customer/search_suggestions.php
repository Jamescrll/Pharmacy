<?php
session_start();
include('../config/database.php');

// Check if user is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    http_response_code(401);
    exit();
}

// Get search term
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

if (empty($search) || strlen($search) < 2) {
    echo json_encode([]);
    exit();
}

// Search for products with thumbnails
$search_term = $conn->real_escape_string($search);

$sql = "SELECT 
    id,
    product_name,
    price,
    image_path,
    category,
    sub_category,
    (SELECT stock_quantity FROM product_stock WHERE product_id = products.id AND branches_id = 2) AS stock_lemery,
    (SELECT stock_quantity FROM product_stock WHERE product_id = products.id AND branches_id = 3) AS stock_butong
FROM products 
WHERE 
    (LOWER(product_name) LIKE LOWER('%$search_term%') 
    OR LOWER(description) LIKE LOWER('%$search_term%')
    OR LOWER(category) LIKE LOWER('%$search_term%')
    OR LOWER(sub_category) LIKE LOWER('%$search_term%')) 
    AND status = 'active' 
ORDER BY 
    CASE 
        WHEN LOWER(product_name) LIKE LOWER('$search_term%') THEN 1
        WHEN LOWER(product_name) LIKE LOWER('%$search_term%') THEN 2
        WHEN LOWER(description) LIKE LOWER('%$search_term%') THEN 3
        ELSE 4
    END, 
    product_name ASC
LIMIT 8";

$result = $conn->query($sql);
$suggestions = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Process image path
        $image_path = '';
        if (!empty($row['image_path'])) {
            $original_path = $row['image_path'];
            
            if (strpos($original_path, '/') === false && strpos($original_path, '\\') === false) {
                $image_path = '../uploads/products/' . $original_path;
            } elseif (strpos($original_path, '../uploads/') === 0) {
                $image_path = $original_path;
            } elseif (strpos($original_path, 'uploads/') === 0) {
                $image_path = '../' . $original_path;
            } else {
                $image_path = '../uploads/products/' . basename($original_path);
            }
            
            if (!file_exists($image_path)) {
                $image_path = '../assets/default-product.svg';
            }
        } else {
            $image_path = '../assets/default-product.svg';
        }
        
        // Calculate total stock
        $total_stock = ($row['stock_lemery'] ?? 0) + ($row['stock_butong'] ?? 0);
        
        $suggestions[] = [
            'id' => $row['id'],
            'name' => $row['product_name'],
            'price' => number_format($row['price'], 2),
            'image' => $image_path,
            'category' => $row['category'],
            'sub_category' => $row['sub_category'],
            'stock' => $total_stock,
            'in_stock' => $total_stock > 0
        ];
    }
}

header('Content-Type: application/json');
echo json_encode($suggestions);
?>