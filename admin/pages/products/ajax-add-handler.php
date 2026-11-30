<?php
// =============================================
// AJAX ADD/EDIT PRODUCT HANDLER
// Path: admin/pages/products/ajax-add-handler.php
// =============================================

error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_name('TECHPINIK_SESSION');
    session_start();
}

header('Content-Type: application/json');

// ===== CONFIG LOAD =====
$config_file = dirname(dirname(dirname(__DIR__))) . '/config/config.php';

if (!file_exists($config_file)) {
    echo json_encode([
        'success' => false, 
        'message' => 'Config not found',
        'debug' => ['attempted_path' => $config_file]
    ]);
    exit;
}

require_once $config_file;

// ===== DATABASE CONNECTION =====
if (!function_exists('getDB')) {
    echo json_encode([
        'success' => false, 
        'message' => 'getDB() function not found'
    ]);
    exit;
}

try {
    $conn = getDB();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'DB connection failed: ' . $e->getMessage()
    ]);
    exit;
}

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'DB connection returned null']);
    exit;
}

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    echo json_encode([
        'success' => false, 
        'message' => 'Unauthorized - Session admin_id not set',
        'debug' => [
            'session_data' => array_keys($_SESSION),
            'session_name' => session_name()
        ]
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method - use POST']);
    exit;
}

// ===== GET FORM DATA =====
$product_id = intval($_POST['product_id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$price = floatval($_POST['price'] ?? 0);
$category_id = intval($_POST['category_id'] ?? 0);

if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Product name is required']);
    exit;
}

if ($price <= 0) {
    echo json_encode(['success' => false, 'message' => 'Valid price is required']);
    exit;
}

if ($category_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Category is required']);
    exit;
}

// ===== CHECK PRODUCTS TABLE =====
$table_check = $conn->query("SHOW TABLES LIKE 'products'");
if (!$table_check || $table_check->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'products table not found']);
    exit;
}

// ===== PROCESS FORM DATA =====
$product_code = $conn->real_escape_string(trim($_POST['product_code'] ?? ''));
$compare_price_val = !empty($_POST['compare_price']) ? floatval($_POST['compare_price']) : NULL;
$discount_percent = intval($_POST['discount_percent'] ?? 0);
$description = $conn->real_escape_string($_POST['description'] ?? '');
$stock = intval($_POST['stock'] ?? 0);
$subcategory_id = intval($_POST['subcategory_id'] ?? 0) > 0 ? intval($_POST['subcategory_id']) : NULL;
$brand_id = intval($_POST['brand_id'] ?? 0) > 0 ? intval($_POST['brand_id']) : NULL;
$status = $conn->real_escape_string($_POST['status'] ?? 'active');
$show_new = isset($_POST['show_in_new_arrivals']) ? 1 : 0;
$show_hot = isset($_POST['show_in_hot_offers']) ? 1 : 0;
$show_acc = isset($_POST['show_in_accessories']) ? 1 : 0;
$free_delivery = isset($_POST['free_delivery']) ? 1 : 0;

// ===== SPECIFICATIONS =====
$specifications = '';
if (isset($_POST['spec_keys']) && is_array($_POST['spec_keys'])) {
    $specs = [];
    for ($i = 0; $i < count($_POST['spec_keys']); $i++) {
        if (!empty($_POST['spec_keys'][$i]) && !empty($_POST['spec_values'][$i])) {
            $specs[trim($_POST['spec_keys'][$i])] = trim($_POST['spec_values'][$i]);
        }
    }
    if (!empty($specs)) $specifications = $conn->real_escape_string(json_encode($specs));
}

// ===== INSERT OR UPDATE PRODUCT =====
if ($product_id > 0) {
    // ===== UPDATE =====
    $sql = "UPDATE products SET 
        product_code='$product_code',
        name='" . $conn->real_escape_string($name) . "',
        price=$price,
        compare_price=" . ($compare_price_val !== NULL ? $compare_price_val : 'NULL') . ",
        discount_percent=$discount_percent,
        description='$description',
        specifications='$specifications',
        stock=$stock,
        category_id=$category_id,
        subcategory_id=" . ($subcategory_id !== NULL ? $subcategory_id : 'NULL') . ",
        brand_id=" . ($brand_id !== NULL ? $brand_id : 'NULL') . ",
        status='$status',
        show_in_new_arrivals=$show_new,
        show_in_hot_offers=$show_hot,
        show_in_accessories=$show_acc,
        free_delivery=$free_delivery
        WHERE id=$product_id";
    
    if (!$conn->query($sql)) {
        echo json_encode([
            'success' => false, 
            'message' => 'Update failed: ' . $conn->error
        ]);
        exit;
    }
    $new_product_id = $product_id;
    $action = 'updated';
} else {
    // ===== INSERT =====
    $sql = "INSERT INTO products (
        product_code, name, price, compare_price, discount_percent, 
        description, specifications, stock, category_id, subcategory_id, 
        brand_id, status, show_in_new_arrivals, show_in_hot_offers, 
        show_in_accessories, free_delivery, created_at
    ) VALUES (
        '$product_code',
        '" . $conn->real_escape_string($name) . "',
        $price,
        " . ($compare_price_val !== NULL ? $compare_price_val : 'NULL') . ",
        $discount_percent,
        '$description',
        '$specifications',
        $stock,
        $category_id,
        " . ($subcategory_id !== NULL ? $subcategory_id : 'NULL') . ",
        " . ($brand_id !== NULL ? $brand_id : 'NULL') . ",
        '$status',
        $show_new,
        $show_hot,
        $show_acc,
        $free_delivery,
        NOW()
    )";
    
    if (!$conn->query($sql)) {
        echo json_encode([
            'success' => false, 
            'message' => 'Insert failed: ' . $conn->error
        ]);
        exit;
    }
    $new_product_id = $conn->insert_id;
    $action = 'added';
}

// =============================================
// ===== HANDLE DELETED IMAGES (Edit mode) =====
// =============================================
if ($product_id > 0 && isset($_POST['delete_old_images']) && is_array($_POST['delete_old_images'])) {
    foreach ($_POST['delete_old_images'] as $del_img_id) {
        $del_img_id = intval($del_img_id);
        if ($del_img_id > 0) {
            $img_data = $conn->query("SELECT image_path FROM product_images WHERE id = $del_img_id AND product_id = $product_id")->fetch_assoc();
            if ($img_data) {
                $file_path = $_SERVER['DOCUMENT_ROOT'] . $img_data['image_path'];
                if (file_exists($file_path)) @unlink($file_path);
                $conn->query("DELETE FROM product_images WHERE id = $del_img_id");
            }
        }
    }
}

// =============================================
// ===== HANDLE PRIMARY IMAGE UPDATE =====
// =============================================
if ($product_id > 0 && isset($_POST['primary_image_id']) && intval($_POST['primary_image_id']) > 0) {
    $new_primary_id = intval($_POST['primary_image_id']);
    // Verify this image belongs to this product
    $check_img = $conn->query("SELECT id FROM product_images WHERE id = $new_primary_id AND product_id = $product_id");
    if ($check_img && $check_img->num_rows > 0) {
        $conn->query("UPDATE product_images SET is_primary = 0 WHERE product_id = $product_id");
        $conn->query("UPDATE product_images SET is_primary = 1 WHERE id = $new_primary_id AND product_id = $product_id");
    }
}

// =============================================
// ===== UPLOAD NEW IMAGES =====
// =============================================
$upload_dir = dirname(dirname(dirname(__DIR__))) . '/uploads/products/';
if (!file_exists($upload_dir)) {
    @mkdir($upload_dir, 0777, true);
}

if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
    for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
        if ($_FILES['images']['error'][$i] == 0 && !empty($_FILES['images']['tmp_name'][$i])) {
            $ext = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $new_filename = time() . '_' . uniqid() . '_' . $i . '.' . $ext;
                if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $upload_dir . $new_filename)) {
                    $img_path = '/uploads/products/' . $new_filename;
                    $check = $conn->query("SELECT COUNT(*) as cnt FROM product_images WHERE product_id=$new_product_id");
                    $is_primary = ($check->fetch_assoc()['cnt'] == 0) ? 1 : 0;
                    $conn->query("INSERT INTO product_images (product_id, image_path, is_primary) VALUES ($new_product_id, '$img_path', $is_primary)");
                }
            }
        }
    }
}

// =============================================
// ===== SAVE VARIATIONS =====
// =============================================
$conn->query("DELETE FROM product_variations WHERE product_id=$new_product_id");

$var_upload_dir = dirname(dirname(dirname(__DIR__))) . '/uploads/variations/';
if (!file_exists($var_upload_dir)) {
    @mkdir($var_upload_dir, 0777, true);
}

if (isset($_POST['var_label']) && is_array($_POST['var_label'])) {
    $var_count = count($_POST['var_label']);
    for ($i = 0; $i < $var_count; $i++) {
        $var_label = trim($_POST['var_label'][$i]);
        if (empty($var_label)) continue;
        
        $var_type = $conn->real_escape_string(trim($_POST['var_type'][$i] ?? 'color'));
        $var_value = $conn->real_escape_string(trim($_POST['var_value'][$i] ?? ''));
        $color_code = $conn->real_escape_string(trim($_POST['var_color_code'][$i] ?? ''));
        $additional_price = floatval($_POST['var_additional_price'][$i] ?? 0);
        $var_stock = intval($_POST['var_stock'][$i] ?? 0);
        $is_default = (isset($_POST['var_is_default'][$i]) && $_POST['var_is_default'][$i] == '1') ? 1 : 0;
        $existing_image = trim($_POST['var_existing_image'][$i] ?? '');
        
        $attributes = [];
        if (isset($_POST['var_attr_keys'][$i]) && is_array($_POST['var_attr_keys'][$i])) {
            for ($j = 0; $j < count($_POST['var_attr_keys'][$i]); $j++) {
                if (!empty($_POST['var_attr_keys'][$i][$j]) && !empty($_POST['var_attr_values'][$i][$j])) {
                    $attributes[trim($_POST['var_attr_keys'][$i][$j])] = trim($_POST['var_attr_values'][$i][$j]);
                }
            }
        }
        $attributes_json = !empty($attributes) ? $conn->real_escape_string(json_encode($attributes)) : '';
        
        $color_image = $conn->real_escape_string($existing_image);
        if (isset($_FILES['var_color_image']['tmp_name'][$i]) && $_FILES['var_color_image']['error'][$i] == 0 && !empty($_FILES['var_color_image']['tmp_name'][$i])) {
            $ext = strtolower(pathinfo($_FILES['var_color_image']['name'][$i], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $filename = 'variation_' . $new_product_id . '_' . time() . '_' . $i . '.' . $ext;
                if (move_uploaded_file($_FILES['var_color_image']['tmp_name'][$i], $var_upload_dir . $filename)) {
                    $color_image = '/uploads/variations/' . $filename;
                    $check = $conn->query("SELECT COUNT(*) as cnt FROM product_images WHERE product_id=$new_product_id");
                    $is_primary = ($check->fetch_assoc()['cnt'] == 0) ? 1 : 0;
                    $conn->query("INSERT INTO product_images (product_id, image_path, is_primary) VALUES ($new_product_id, '$color_image', $is_primary)");
                }
            }
        }
        
        $sql_var = "INSERT INTO product_variations 
            (product_id, variation_label, variation_type, variation_value, color_code, color_image, additional_price, stock, is_default, variation_attributes) 
            VALUES 
            ($new_product_id, '" . $conn->real_escape_string($var_label) . "', '$var_type', '$var_value', '$color_code', '$color_image', $additional_price, $var_stock, $is_default, " . (!empty($attributes_json) ? "'$attributes_json'" : 'NULL') . ")";
        $conn->query($sql_var);
    }
}

if (isset($var_count) && $var_count > 0) {
    $conn->query("UPDATE product_variations SET is_default=0 WHERE product_id=$new_product_id");
    $conn->query("UPDATE product_variations SET is_default=1 WHERE product_id=$new_product_id LIMIT 1");
}

// =============================================
// ===== COUPON =====
// =============================================
$cp_check = $conn->query("SHOW TABLES LIKE 'coupons'");
if ($cp_check && $cp_check->num_rows > 0) {
    $conn->query("DELETE FROM coupons WHERE product_id=$new_product_id");
    $coupon_code = strtoupper(trim($_POST['coupon_code'] ?? ''));
    $coupon_value = floatval($_POST['coupon_value'] ?? 0);
    if (!empty($coupon_code) && $coupon_value > 0) {
        $cc = $conn->real_escape_string($coupon_code);
        $ct = $conn->real_escape_string($_POST['coupon_type'] ?? 'percent');
        $cs = $conn->real_escape_string($_POST['coupon_status'] ?? 'active');
        $cmin = floatval($_POST['coupon_min'] ?? 0);
        $cmax = floatval($_POST['coupon_max'] ?? 0);
        $climit = intval($_POST['coupon_limit'] ?? 0);
        $conn->query("INSERT INTO coupons (product_id, coupon_code, discount_type, discount_value, min_order_amount, max_discount, usage_limit, status) VALUES ($new_product_id, '$cc', '$ct', $coupon_value, $cmin, $cmax, $climit, '$cs')");
    }
}

// =============================================
// ===== SUCCESS =====
// =============================================
if (function_exists('meta_catalog_bust_cache')) {
    meta_catalog_bust_cache();
}

echo json_encode([
    'success' => true, 
    'message' => "Product $action successfully!",
    'product_id' => $new_product_id,
    'debug' => [
        'action' => $action,
        'product_id' => $new_product_id,
        'images_uploaded' => isset($_FILES['images']) ? count($_FILES['images']['name']) : 0,
        'deleted_images' => isset($_POST['delete_old_images']) ? count($_POST['delete_old_images']) : 0,
        'primary_image_set' => isset($_POST['primary_image_id']) ? intval($_POST['primary_image_id']) : 0
    ]
]);
exit;