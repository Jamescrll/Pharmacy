<?php
session_start();

// Set up a simple customer session for testing
$_SESSION['role'] = 'customer';
$_SESSION['user_id'] = 1; // Use first customer ID
$_SESSION['username'] = 'test_customer';

echo "Customer session created successfully!<br>";
echo "Role: " . $_SESSION['role'] . "<br>";
echo "User ID: " . $_SESSION['user_id'] . "<br>";
echo "<br>";
echo "<a href='products.php'>Go to Products Page</a><br>";
echo "<a href='customer.php'>Go to Customer Dashboard</a>";
?>