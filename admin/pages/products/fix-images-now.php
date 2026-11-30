<?php
// admin/fix-images-now.php
session_start();
if(!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$db_host = "localhost";
$db_user = "youthits_techpinik";
$db_pass = "Rajahmed@2017";
$db_name = "youthits_techpinik";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) { 
    die("Connection failed: " . $conn->connect_error); 
}

echo "<h1>Fix Product Images</h1>";

// Get all products
$products = $conn->query("SELECT id, name FROM products ORDER BY id");
$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/products/';

echo "<h2>Uploads directory: " . $upload_dir . "</h2>";
echo "<h2>Files in directory:</h2>";
$files = scandir($upload_dir);
echo "<ul>";
foreach($files as $file) {
    if($file != '.' && $file != '..') {
        echo "<li>$file</li>";
    }
}
echo "</ul>";

echo "<h2>Fixing image paths...</h2>";

// Update product_images table
$result = $conn->query("SELECT id, image_path FROM product_images");
$fixed = 0;
while($row = $result->fetch_assoc()) {
    $old_path = $row['image_path'];
    $filename = basename($old_path);
    $new_path = '/uploads/products/' . $filename;
    
    if($old_path != $new_path) {
        $conn->query("UPDATE product_images SET image_path = '$new_path' WHERE id = {$row['id']}");
        echo "Fixed: $old_path → $new_path<br>";
        $fixed++;
    }
}

echo "<h2>Fixed $fixed images</h2>";

// Check which products have no images
echo "<h2>Products with no images:</h2>";
$products_without = $conn->query("
    SELECT p.id, p.name 
    FROM products p 
    LEFT JOIN product_images pi ON p.id = pi.product_id 
    WHERE pi.id IS NULL
");
if($products_without->num_rows > 0) {
    while($p = $products_without->fetch_assoc()) {
        echo "Product ID {$p['id']}: {$p['name']} - No image<br>";
    }
} else {
    echo "All products have images!<br>";
}

echo "<hr>";
echo "<a href='products.php'>Go to Products</a>";
?>