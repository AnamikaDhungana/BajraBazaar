<?php
require_once "../database_connection.php";

if (!isset($_GET['query']) || trim($_GET['query']) === '') {
    header("Location: ../Products/product.php");
    exit;
}

$query = strtolower(trim($_GET['query']));

// Step 1: Keyword mapping to section IDs on your product page
$map = [
    "polythene" => "polythene-bags",
    "plastic bag" => "polythene-bags",
    "paper bag" => "paper-bags",
    "cup" => "cups and spoons",
    "spoon" => "cups and spoons",
    "diaper" => "diapers",
    "bottle" => "plastic-bottles",
    "plate" => "paper-plates"
];

foreach ($map as $keyword => $sectionId) {
    if (strpos($query, $keyword) !== false) {
        header("Location: ../Products/product.php#$sectionId");
        exit;
    }
}

// Step 2: Check in database if there's any category/product name match
$stmt = $conn->prepare("
    SELECT category 
    FROM products 
    WHERE LOWER(product_name) LIKE CONCAT('%', ?, '%') 
       OR LOWER(category) LIKE CONCAT('%', ?, '%') 
    LIMIT 1
");
$stmt->bind_param("ss", $query, $query);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->bind_result($matchedCategory);
    $stmt->fetch();

    // Map matched category to section ID
    $categoryToSectionId = [
        "Polythene Bags" => "polythene-bags",
        "Paper Bags" => "paper-bags",
        "Cups And Spoons" => "cups and spoons",
        "Diapers" => "diapers",
        "Plastic Bottles" => "plastic-bottles",
        "Paper Plates" => "paper-plates"
    ];

    if (isset($categoryToSectionId[$matchedCategory])) {
        $sectionId = $categoryToSectionId[$matchedCategory];
        header("Location: ../Products/product.php#$sectionId");
        exit;
    }
}

// Step 3: No match found
echo "<script>
    alert('No results found. Try searching: Diapers, Polythene, Bottles, Plates, etc.');
    window.location.href = '../Products/product.php';
</script>";
exit;
?>
