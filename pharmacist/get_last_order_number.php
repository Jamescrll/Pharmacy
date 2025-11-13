<?php
session_start();
require_once '../config/database.php';
header('Content-Type: application/json');

// Get the last order number from sales table
$sql = "SELECT MAX(id) as lastOrderNumber FROM sales";
$result = $conn->query($sql);

if ($result && $row = $result->fetch_assoc()) {
    $lastOrderNumber = $row['lastOrderNumber'] ?? 0;
    echo json_encode(['success' => true, 'lastOrderNumber' => (int)$lastOrderNumber]);
} else {
    echo json_encode(['success' => true, 'lastOrderNumber' => 0]);
}
?>