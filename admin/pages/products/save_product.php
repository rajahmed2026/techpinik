<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

// Create uploads directory
$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/products/';
if(!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Check if form is submitted
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_product'])) {
    
    // Get form data with proper validation
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $product_code = isset($_POST['product_code']) ? trim($_POST['product_code']) : '';
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    $compare_price = isset($_POST['compare_price']) && !empty($_POST['compare_price']) ? floatval($_POST['compare_price']) : NULL;
    $discount_percent = isset($_POST['discount_percent']) ? intval($_POST['discount_percent']) : 0;
    $description = isset($_POST['description']) ? $_POST['description'] : '';
    $stock = isset($_POST['stock']) ? intval($_POST['stock']) : 0;
    $category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;
    $subcategory_id = isset($_POST['subcategory_id']) && intval($_POST['subcategory_id']) > 0 ? intval($_POST['subcategory_id']) : NULL;
    $brand_id = isset($_POST['brand_id']) && intval($_POST['brand_id']) > 0 ? intval($_POST['brand_id']) : NULL;
    $status = isset($_POST['status']) ? $_POST['status'] : 'active';
    $show_in_new_arrivals = isset($_POST['show_in_new_arrivals']) ? 1 : 0;
    $show_in_hot_offers = isset($_POST['show_in_hot_offers']) ? 1 : 0;
    $show_in_accessories = isset($_POST['show_in_accessories']) ? 1 : 0;
    
    // Handle specifications
    $specifications = '';
    if(isset($_POST['spec_keys']) && is_array($_POST['spec_keys'])) {
        $specs = array();
        for($i = 0; $i < count($_POST['spec_keys']); $i++) {
            if(!empty($_POST['spec_keys'][$i]) && !empty($_POST['spec_values'][$i])) {
                $specs[trim($_POST['spec_keys'][$i])] = trim($_POST['spec_values'][$i]);
            }
        }
        if(!empty($specs)) {
            $specifications = json_encode($specs);
        }
    }
    
    // Validate required fields
    if(empty($name)) {
        header("Location: products.php?tab=add&msg=" . urlencode("Product name is required") . "&type=error");
        exit;
    }
    
    if($price <= 0) {
        header("Location: products.php?tab=add&msg=" . urlencode("Valid price is required") . "&type=error");
        exit;
    }
    
    if($category_id <= 0) {
        header("Location: products.php?tab=add&msg=" . urlencode("Please select a category") . "&type=error");
        exit;
    }
    
    // Process image uploads
    $uploaded_images = array();
    if(isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        for($i = 0; $i < count($_FILES['images']['name']); $i++) {
            if($_FILES['images']['error'][$i] == 0 && !empty($_FILES['images']['tmp_name'][$i])) {
                $ext = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if(in_array($ext, $allowed)) {
                    $new_filename = time() . '_' . uniqid() . '.' . $ext;
                    $destination = $upload_dir . $new_filename;
                    if(move_uploaded_file($_FILES['images']['tmp_name'][$i], $destination)) {
                        $uploaded_images[] = '/uploads/products/' . $new_filename;
                    }
                }
            }
        }
    }
    
    $success = false;
    $new_product_id = 0;
    
    if($product_id > 0) {
        // UPDATE existing product
        $sql = "UPDATE products SET 
            product_code = ?,
            name = ?,
            price = ?,
            compare_price = ?,
            discount_percent = ?,
            description = ?,
            specifications = ?,
            stock = ?,
            category_id = ?,
            subcategory_id = ?,
            brand_id = ?,
            status = ?,
            show_in_new_arrivals = ?,
            show_in_hot_offers = ?,
            show_in_accessories = ?
            WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssddissiiiiisiiii", 
            $product_code, $name, $price, $compare_price, $discount_percent,
            $description, $specifications, $stock, $category_id, $subcategory_id,
            $brand_id, $status, $show_in_new_arrivals, $show_in_hot_offers,
            $show_in_accessories, $product_id
        );
        
        if($stmt->execute()) {
            $success = true;
            $new_product_id = $product_id;
            if (function_exists('meta_catalog_bust_cache')) {
                meta_catalog_bust_cache();
            }
        }
        $stmt->close();
        
    } else {
        // INSERT new product
        $sql = "INSERT INTO products (
            product_code, name, price, compare_price, discount_percent, 
            description, specifications, stock, category_id, subcategory_id, 
            brand_id, status, show_in_new_arrivals, show_in_hot_offers, 
            show_in_accessories, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssddissiiiiisiii", 
            $product_code, $name, $price, $compare_price, $discount_percent,
            $description, $specifications, $stock, $category_id, $subcategory_id,
            $brand_id, $status, $show_in_new_arrivals, $show_in_hot_offers,
            $show_in_accessories
        );
        
        if($stmt->execute()) {
            $success = true;
            $new_product_id = $stmt->insert_id;
            if (function_exists('meta_catalog_bust_cache')) {
                meta_catalog_bust_cache();
            }
        }
        $stmt->close();
    }
    
    if($success && $new_product_id > 0) {
        // Add new images
        if(!empty($uploaded_images)) {
            // Check if product already has images
            $img_check = $conn->query("SELECT COUNT(*) as cnt FROM product_images WHERE product_id = $new_product_id");
            $img_row = $img_check->fetch_assoc();
            $is_primary = ($img_row['cnt'] == 0);
            
            foreach($uploaded_images as $img_path) {
                $primary_val = $is_primary ? 1 : 0;
                $conn->query("INSERT INTO product_images (product_id, image_path, is_primary) VALUES ($new_product_id, '$img_path', $primary_val)");
                $is_primary = false;
            }
        }
        
        $msg = $product_id > 0 ? "Product updated successfully!" : "Product added successfully!";
        header("Location: products.php?msg=" . urlencode($msg) . "&type=success");
        exit;
    } else {
        $error_msg = $conn->error;
        header("Location: products.php?tab=add&msg=" . urlencode("Error: " . $error_msg) . "&type=error");
        exit;
    }
    
} else {
    header("Location: products.php");
    exit;
}
?>