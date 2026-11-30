<?php
session_start();
include 'config.php';

$count = 0;
if(isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $result = $conn->query("SELECT COUNT(*) as cnt FROM wishlist WHERE user_id = $uid");
    $count = $result->fetch_assoc()['cnt'];
}
echo json_encode(['count' => $count]);
?>