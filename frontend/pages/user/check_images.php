<?php
include 'config.php';

echo "<h2>Image Path Check</h2>";

$products = $conn->query("SELECT id, name, image FROM products WHERE status = 'active' LIMIT 10");
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Name</th><th>Image (Database)</th><th>Full Path</th><th>File Exists?</th></tr>";

while($p = $products->fetch_assoc()) {
    $db_image = $p['image'];
    $image_name = basename($db_image);
    $full_path = $_SERVER['DOCUMENT_ROOT'] . '/uploads/products/' . $image_name;
    $exists = file_exists($full_path) ? 'Yes' : 'No';
    
    echo "<tr>";
    echo "<td>{$p['id']}</td>";
    echo "<td>{$p['name']}</td>";
    echo "<td>{$db_image}</td>";
    echo "<td>/uploads/products/{$image_name}</td>";
    echo "<td style='color:" . ($exists == 'Yes' ? 'green' : 'red') . "'>{$exists}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h3>Files in /uploads/products/ folder:</h3>";
$files = scandir($_SERVER['DOCUMENT_ROOT'] . '/uploads/products/');
echo "<ul>";
foreach($files as $file) {
    if($file != '.' && $file != '..') {
        echo "<li>{$file}</li>";
    }
}
echo "</ul>";
?>