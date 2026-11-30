<?php
session_start();
include 'config.php';

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'empty']);
    exit;
}

$user_id = $_SESSION['user_id'];
$query = "SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.price, p.image 
          FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = $user_id";
$result = $conn->query($query);

if($result->num_rows == 0) {
    echo json_encode(['status' => 'empty']);
    exit;
}

$items = [];
while($row = $result->fetch_assoc()) {
    $items[] = [
        'id' => $row['cart_id'],
        'product_id' => $row['product_id'],
        'name' => $row['name'],
        'price' => $row['price'],
        'quantity' => $row['quantity'],
        'image' => $row['image']
    ];
}

echo json_encode(['status' => 'success', 'items' => $items]);
?>