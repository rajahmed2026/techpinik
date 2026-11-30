<?php
session_start();
include 'config.php';
if(!isset($_SESSION['user_id'])) { echo json_encode(['status'=>'error','message'=>'লগইন করুন']); exit; }
$uid = $_SESSION['user_id'];
$action = $_POST['action'];
$pid = $_POST['product_id'];
if($action == 'add') {
    $check = $conn->query("SELECT id FROM cart WHERE user_id=$uid AND product_id=$pid");
    if($check->num_rows == 0) $conn->query("INSERT INTO cart (user_id, product_id) VALUES ($uid, $pid)");
    echo json_encode(['status'=>'success','message'=>'কার্টে যোগ হয়েছে']);
}
?>