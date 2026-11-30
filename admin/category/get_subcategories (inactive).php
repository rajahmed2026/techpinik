<?php
header('Content-Type: application/json');
$db_host = "localhost";
$db_user = "youthits_techpinik";
$db_pass = "Rajahmed@2017";
$db_name = "youthits_techpinik";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    echo json_encode([]);
    exit;
}

$cat_id = intval($_GET['cat_id'] ?? 0);
$subcategories = [];

if($cat_id > 0) {
    $query = $conn->query("SELECT id, name, slug FROM categories WHERE parent_id = $cat_id AND status = 'active' ORDER BY name ASC");
    while($row = $query->fetch_assoc()) {
        $subcategories[] = $row;
    }
}

echo json_encode($subcategories);
?>