<?php
session_start();
include 'config.php';

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error']);
    exit;
}

$cart_id = $_POST['cart_id'];
$conn->query("DELETE FROM cart WHERE id = $cart_id");

echo json_encode(['status' => 'success']);
?>