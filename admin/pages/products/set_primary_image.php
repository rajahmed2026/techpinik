<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false]);
    exit;
}

$db_host = "localhost";
$db_user = "youthits_techpinik";
$db_pass = "Rajahmed@2017";
$db_name = "youthits_techpinik";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) { die(json_encode(['success' => false])); }

if(isset($_POST['image_id'])) {
    $image_id = intval($_POST['image_id']);
    
    // Get product_id from this image
    $img_query = $conn->query("SELECT product_id FROM product_images WHERE id = $image_id");
    if($img = $img_query->fetch_assoc()) {
        $product_id = $img['product_id'];
        
        // Remove primary flag from all images of this product
        $conn->query("UPDATE product_images SET is_primary = 0 WHERE product_id = $product_id");
        // Set this image as primary
        $conn->query("UPDATE product_images SET is_primary = 1 WHERE id = $image_id");
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
} else {
    echo json_encode(['success' => false]);
}
?>