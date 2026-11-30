<?php
session_start();
include 'config.php';

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$cart_id = $_POST['cart_id'];
$action = $_POST['action'];

$query = "SELECT quantity FROM cart WHERE id = $cart_id";
$result = $conn->query($query);
$current_qty = $result->fetch_assoc()['quantity'];

if($action == 'incr') {
    $new_qty = $current_qty + 1;
} else {
    $new_qty = $current_qty - 1;
}

if($new_qty <= 0) {
    $conn->query("DELETE FROM cart WHERE id = $cart_id");
} else {
    $conn->query("UPDATE cart SET quantity = $new_qty WHERE id = $cart_id");
}

echo json_encode(['status' => 'success']);
?>