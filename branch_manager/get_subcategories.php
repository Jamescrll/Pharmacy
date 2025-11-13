<?php
include('../config/database.php');

header('Content-Type: application/json');

$category = $_GET['category'] ?? '';

if (empty($category)) {
    echo json_encode([]);
    exit;
}

try {
    $subcategories = [];
    
    // Define standardized subcategories for specific categories to prevent duplicates
    $standard_subcategories = [
        'Baby & Kids' => [
            'Diapers',
            'Baby Care', 
            'Feeding'
        ],
        'Personal Care' => [
            'Skin Care',
            'Oral Care',
            'Hair Care',
            'Hygiene'
        ]
    ];
    
    // Use standardized list if available
    if (isset($standard_subcategories[$category])) {
        foreach ($standard_subcategories[$category] as $sub_cat) {
            $subcategories[] = [
                'value' => $sub_cat,
                'text' => $sub_cat
            ];
        }
    } else {
        // For other categories, get from database with deduplication
        $stmt = $conn->prepare("
            SELECT sub_category, COUNT(*) as count 
            FROM products 
            WHERE category = ? AND sub_category IS NOT NULL AND sub_category != '' 
            GROUP BY LOWER(sub_category) 
            ORDER BY sub_category
        ");
        $stmt->bind_param("s", $category);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $seen_lowercase = [];
        
        while ($row = $result->fetch_assoc()) {
            $sub_cat = $row['sub_category'];
            $sub_cat_lower = strtolower($sub_cat);
            
            // Only add if we haven't seen this lowercase version
            if (!isset($seen_lowercase[$sub_cat_lower])) {
                $subcategories[] = [
                    'value' => $sub_cat,
                    'text' => ucwords($sub_cat)
                ];
                $seen_lowercase[$sub_cat_lower] = true;
            }
        }
    }
    
    echo json_encode($subcategories);
} catch (Exception $e) {
    echo json_encode([]);
}
?>