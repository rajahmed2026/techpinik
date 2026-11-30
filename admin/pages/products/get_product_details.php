<?php
header('Content-Type: application/json');

$db_host = "localhost";
$db_user = "youthits_techpinik";
$db_pass = "Rajahmed@2017";
$db_name = "youthits_techpinik";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$site_url = 'https://youthitsolution.com';
$id = intval($_GET['id'] ?? 0);

if(!$id) {
    echo json_encode(['error' => 'Invalid product ID']);
    exit;
}

$query = $conn->query("SELECT p.*, c.name as category_name, sc.name as subcategory_name 
                        FROM products p 
                        LEFT JOIN categories c ON p.category_id = c.id 
                        LEFT JOIN categories sc ON p.subcategory_id = sc.id 
                        WHERE p.id = $id");

if(!$query || $query->num_rows == 0) {
    echo json_encode(['error' => 'Product not found']);
    exit;
}

$product = $query->fetch_assoc();

// Get all gallery images
$gallery = [];
$img_query = $conn->query("SELECT * FROM product_images WHERE product_id = $id ORDER BY is_primary DESC, order_position ASC");
while($img = $img_query->fetch_assoc()) {
    $gallery[] = $site_url . $img['image_path'];
}

// Get primary image
$primary_image = !empty($gallery) ? $gallery[0] : null;

// Parse specifications
$specifications = [];
if(!empty($product['specifications'])) {
    $specifications = json_decode($product['specifications'], true);
    if(!is_array($specifications)) $specifications = [];
}

echo json_encode([
    'id' => $product['id'],
    'name' => $product['name'],
    'price' => $product['price'],
    'compare_price' => $product['compare_price'],
    'discount_percent' => $product['discount_percent'],
    'description' => $product['description'],
    'specifications' => $specifications,
    'stock' => $product['stock'] ?? 0,
    'status' => $product['status'] ?? 'active',
    'category_name' => $product['category_name'],
    'subcategory_name' => $product['subcategory_name'],
    'show_in_new_arrivals' => $product['show_in_new_arrivals'] ?? 0,
    'show_in_hot_offers' => $product['show_in_hot_offers'] ?? 0,
    'show_in_accessories' => $product['show_in_accessories'] ?? 0,
    'primary_image' => $primary_image,
    'gallery_images' => $gallery,
    'created_at' => $product['created_at']
]);
?>