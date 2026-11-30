<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
include '../config.php';

$id = (int)$_GET['id'];
$img = $conn->query("SELECT image FROM products WHERE id = $id")->fetch_assoc();
if($img && $img['image'] && file_exists("../shop/images/".$img['image'])) {
    unlink("../shop/images/".$img['image']);
}
$conn->query("DELETE FROM products WHERE id = $id");

header('Location: products.php');
exit;
?>