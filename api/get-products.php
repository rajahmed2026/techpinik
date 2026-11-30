<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// ===== DATABASE CONNECTION =====
$conn = getDB();

// ===== GET IDs =====
$ids = isset($_GET['ids']) ? $_GET['ids'] : '';
if(empty($ids)) {
    echo json_encode(['error' => 'No product IDs provided']);
    exit;
}

// ===== CLEAN IDs =====
$id_array = array_map('intval', explode(',', $ids));
$id_array = array_filter($id_array, function($id) { return $id > 0; });
$id_array = array_slice($id_array, 0, 4);

if(empty($id_array)) {
    echo json_encode(['error' => 'Invalid product IDs']);
    exit;
}

$ids_string = implode(',', $id_array);

// ===== FETCH PRODUCTS =====
$query = "SELECT p.id, p.name, p.price, p.stock, p.status,
          c.name as category_name,
          b.name as brand_name,
          (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          LEFT JOIN brands b ON p.brand_id = b.id 
          WHERE p.id IN ($ids_string) AND p.status = 'active'";

$result = $conn->query($query);
$products = [];

if($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $products[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'price' => (float)$row['price'],
            'stock' => (int)$row['stock'],
            'category_name' => $row['category_name'] ?? 'N/A',
            'brand_name' => $row['brand_name'] ?? 'N/A',
            'primary_image' => $row['primary_image'] ?? null
        ];
    }
}

echo json_encode($products);
exit;
?>