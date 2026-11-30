<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    die(json_encode(['error' => 'Unauthorized']));
}

$db_host = "localhost";
$db_user = "youthits_techpinik";
$db_pass = "Rajahmed@2017";
$db_name = "youthits_techpinik";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) { die(json_encode(['error' => 'Connection failed'])); }

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if($id > 0) {
    $stmt = $conn->prepare("SELECT id, name, email, phone, subject, message, reply, DATE_FORMAT(created_at, '%d %M %Y, %h:%i %p') as created_at FROM contact_messages WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    
    $update = $conn->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
    $update->bind_param("i", $id);
    $update->execute();
    
    header('Content-Type: application/json');
    echo json_encode($data);
} else {
    echo json_encode(['error' => 'Invalid ID']);
}
?>