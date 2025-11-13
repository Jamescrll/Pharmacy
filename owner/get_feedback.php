<?php
// Fetch feedback data for owner view
session_start();
include '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'owner') {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Count total feedback entries
$count_query = "SELECT COUNT(*) as total FROM feedback";
$count_result = $conn->query($count_query);
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);

// Get feedback entries with pagination
$feedback_query = "
    SELECT f.*, u.email
    FROM feedback f
    JOIN users u ON f.user_id = u.id
    ORDER BY f.created_at DESC
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($feedback_query);
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();

$feedback = [];
while ($row = $result->fetch_assoc()) {
    $feedback[] = [
        'id' => $row['id'],
        'name' => $row['name'],
        'email' => $row['email'],
        'rating' => $row['rating'],
        'message' => $row['message'],
        'created_at' => $row['created_at']
    ];
}

$response = [
    'feedback' => $feedback,
    'pagination' => [
        'total' => $total_records,
        'pages' => $total_pages,
        'current_page' => $page,
        'limit' => $limit
    ]
];

header('Content-Type: application/json');
echo json_encode($response);
?>