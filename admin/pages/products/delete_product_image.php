<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$db_host = "localhost";
$db_user = "u800059398_techpinik";
$db_pass = "Rajahmed@2017";
$db_name = "u800059398_techpinik";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) { die(json_encode(['success' => false, 'error' => 'DB error'])); }

if(isset($_POST['image_id'])) {
    $image_id = intval($_POST['image_id']);
    
    // Get image path
    $img_query = $conn->query("SELECT image_path FROM product_images WHERE id = $image_id");
    if($img = $img_query->fetch_assoc()) {
        $file_path = $_SERVER['DOCUMENT_ROOT'] . $img['image_path'];
        if(file_exists($file_path)) unlink($file_path);
    }
    
    $conn->query("DELETE FROM product_images WHERE id = $image_id");
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
?>