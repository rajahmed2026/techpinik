<?php
session_start();
include 'config.php';
if(!isset($_SESSION['user_id'])) { echo json_encode(['status'=>'error','message'=>'লগইন করুন']); exit; }
$uid = $_SESSION['user_id'];
$pid = $_POST['product_id'];
$check = $conn->query("SELECT id FROM wishlist WHERE user_id=$uid AND product_id=$pid");
if($check->num_rows == 0) $conn->query("INSERT INTO wishlist (user_id, product_id) VALUES ($uid, $pid)");
echo json_encode(['status'=>'success','message'=>'উইশলিস্টে যোগ হয়েছে']);
?>