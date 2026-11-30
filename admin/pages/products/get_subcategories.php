<?php
// admin/products/get_subcategories.php

error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

// Config load
$config_file = __DIR__ . '/../../config/config.php';
if (!file_exists($config_file)) {
    echo json_encode(['error' => 'Config not found']);
    exit;
}
require_once $config_file;

// Database
if (!function_exists('getDB')) {
    echo json_encode(['error' => 'getDB not found']);
    exit;
}
$conn = getDB();

// Get category ID
$cat_id = isset($_GET['cat_id']) ? intval($_GET['cat_id']) : 0;

if ($cat_id <= 0) {
    echo json_encode([]);
    exit;
}

// Fetch subcategories
$subcategories = [];
$stmt = $conn->prepare("SELECT id, name FROM categories WHERE parent_id = ? AND status = 'active' ORDER BY name ASC");
$stmt->bind_param("i", $cat_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $subcategories[] = [
        'id' => (int)$row['id'],
        'name' => $row['name']
    ];
}
$stmt->close();

echo json_encode($subcategories);
exit;