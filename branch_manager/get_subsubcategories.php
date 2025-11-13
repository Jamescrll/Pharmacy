<?php
include('../config/database.php');

header('Content-Type: application/json');

$category = $_GET['category'] ?? '';
$sub_category = $_GET['sub_category'] ?? '';

if (empty($category) || empty($sub_category)) {
    echo json_encode([]);
    exit;
}

try {
    $subsubcategories = [];
    
    // Define standardized sub-subcategories to prevent duplicates
    $standard_subsubcategories = [
        'Baby & Kids' => [
            'Diapers' => [
                'Newborn (0-3m)',
                'Small (3-6m)', 
                'Medium (6-12m)',
                'Large (12m+)'
            ],
            'Baby Care' => [
                'Bath & Skin',
                'Baby Powder',
                'Baby Oil',
                'Baby Lotion'
            ],
            'Feeding' => [
                'Bottles & Nipples',
                'Baby Food',
                'Formula & Milk',
                'Feeding Accessories'
            ]
        ]
    ];
    
    // Use standardized list if available
    if (isset($standard_subsubcategories[$category][$sub_category])) {
        foreach ($standard_subsubcategories[$category][$sub_category] as $sub_sub_cat) {
            $subsubcategories[] = [
                'value' => $sub_sub_cat,
                'text' => $sub_sub_cat
            ];
        }
    } else {
        // For other combinations, get from database with deduplication
        $stmt = $conn->prepare("
            SELECT sub_sub_category, COUNT(*) as count 
            FROM products 
            WHERE category = ? AND sub_category = ? AND sub_sub_category IS NOT NULL AND sub_sub_category != '' 
            GROUP BY LOWER(sub_sub_category)
            ORDER BY sub_sub_category
        ");
        $stmt->bind_param("ss", $category, $sub_category);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $seen_lowercase = [];
        
        while ($row = $result->fetch_assoc()) {
            $sub_sub_cat = $row['sub_sub_category'];
            $sub_sub_cat_lower = strtolower($sub_sub_cat);
            
            // Only add if we haven't seen this lowercase version
            if (!isset($seen_lowercase[$sub_sub_cat_lower])) {
                $subsubcategories[] = [
                    'value' => $sub_sub_cat,
                    'text' => ucfirst(str_replace('_', ' ', $sub_sub_cat))
                ];
                $seen_lowercase[$sub_sub_cat_lower] = true;
            }
        }
    }
    
    echo json_encode($subsubcategories);
} catch (Exception $e) {
    echo json_encode([]);
}
?>