<?php
require_once '../config/database.php';
header('Content-Type: application/json');

$id = intval($_GET['id'] ?? 0);
$images = [];
if($id) {
    $query = $conn->query("SELECT * FROM product_images WHERE product_id = $id ORDER BY is_primary DESC");
    while($img = $query->fetch_assoc()) {
        $images[] = $img;
    }
}
echo json_encode(['images' => $images]);
?>