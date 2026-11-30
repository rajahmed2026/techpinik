<?php
// =============================================
// PRODUCTS MANAGER - TECH PINIK ADMIN
// =============================================

// ===== SESSION START =====
if (session_status() === PHP_SESSION_NONE) {
    session_name('TECHPINIK_SESSION');
    session_start();
}

// ===== ERROR REPORTING =====
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['redirect_after_login'] = '/admin/products';
    header('Location: ../login.php');
    exit;
}

// ===== LOAD CONFIG =====
$config_file = __DIR__ . '/../../../config/config.php';
if (!file_exists($config_file)) {
    die('Config file not found!');
}
require_once $config_file;

// ===== DATABASE CONNECTION =====
if (!function_exists('getDB')) {
    die('getDB() function not found!');
}
$conn = getDB();

$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;

// ===== সাইটের URL =====
if (defined('SITE_URL')) {
    $base_url = rtrim(SITE_URL, '/') . '/';
} else {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $base_url = $protocol . $host . '/';
}
$site_url = rtrim($base_url, '/');

// =============================================
// ===== CREATE TABLES IF NOT EXISTS =====
// =============================================
$conn->query("CREATE TABLE IF NOT EXISTS `product_images` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `product_id` int(11) NOT NULL,
    `image_path` varchar(500) NOT NULL,
    `is_primary` tinyint(1) DEFAULT '0',
    `order_position` int(11) DEFAULT '0',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS `product_variations` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `product_id` int(11) NOT NULL,
    `variation_label` varchar(100) NOT NULL,
    `variation_type` varchar(50) DEFAULT 'color',
    `variation_value` varchar(100) DEFAULT NULL,
    `color_code` varchar(20) DEFAULT NULL,
    `color_image` varchar(255) DEFAULT NULL,
    `additional_price` decimal(10,2) DEFAULT 0.00,
    `stock` int(11) DEFAULT 0,
    `is_default` tinyint(1) DEFAULT 0,
    `variation_attributes` text DEFAULT NULL,
    `status` varchar(20) DEFAULT 'active',
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// =============================================
// ===== ADD MISSING COLUMNS =====
// =============================================
$columns_to_add = [
    'show_in_new_arrivals' => "ALTER TABLE products ADD COLUMN IF NOT EXISTS `show_in_new_arrivals` TINYINT(1) DEFAULT 0",
    'show_in_hot_offers' => "ALTER TABLE products ADD COLUMN IF NOT EXISTS `show_in_hot_offers` TINYINT(1) DEFAULT 0",
    'show_in_accessories' => "ALTER TABLE products ADD COLUMN IF NOT EXISTS `show_in_accessories` TINYINT(1) DEFAULT 0",
    'discount_percent' => "ALTER TABLE products ADD COLUMN IF NOT EXISTS `discount_percent` INT(3) DEFAULT 0",
    'compare_price' => "ALTER TABLE products ADD COLUMN IF NOT EXISTS `compare_price` DECIMAL(10,2) DEFAULT NULL",
    'specifications' => "ALTER TABLE products ADD COLUMN IF NOT EXISTS `specifications` TEXT DEFAULT NULL",
    'product_code' => "ALTER TABLE products ADD COLUMN IF NOT EXISTS `product_code` VARCHAR(100) DEFAULT NULL",
    'brand_id' => "ALTER TABLE products ADD COLUMN IF NOT EXISTS `brand_id` INT(11) DEFAULT NULL",
    'free_delivery' => "ALTER TABLE products ADD COLUMN IF NOT EXISTS `free_delivery` TINYINT(1) DEFAULT 0"
];

foreach($columns_to_add as $column => $alter_sql) {
    $check = $conn->query("SHOW COLUMNS FROM products LIKE '$column'");
    if($check && $check->num_rows == 0) {
        $conn->query($alter_sql);
    }
}

// =============================================
// ===== AJAX SEARCH HANDLER =====
// =============================================
if(isset($_GET['ajax_search'])) {
    header('Content-Type: application/json');
    $search = trim($_GET['search'] ?? '');
    
    $where_conditions = [];
    
    if(!empty($search)) {
        $search_escaped = $conn->real_escape_string($search);
        $where_conditions[] = "(p.name LIKE '%$search_escaped%' OR p.product_code LIKE '%$search_escaped%' OR p.description LIKE '%$search_escaped%')";
    }
    
    $where_sql = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    $query = "SELECT p.*, 
        (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
        c.name as category_name, 
        sc.name as subcategory_name,
        b.name as brand_name
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        LEFT JOIN categories sc ON p.subcategory_id = sc.id 
        LEFT JOIN brands b ON p.brand_id = b.id
        $where_sql
        ORDER BY p.created_at DESC, p.id DESC 
        LIMIT 50";
    
    $result = $conn->query($query);
    $products_data = [];
    
    if($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $img_url = $base_url . 'assets/images/no-image.png';
            if(!empty($row['primary_image'])) {
                $img_url = $base_url . '/' . ltrim($row['primary_image'], '/');
            } else {
                $var_img = $conn->query("SELECT color_image FROM product_variations WHERE product_id = {$row['id']} AND color_image IS NOT NULL AND color_image != '' LIMIT 1");
                if($var_img && $var_img->num_rows > 0) {
                    $v = $var_img->fetch_assoc();
                    if(!empty($v['color_image'])) {
                        $img_url = $base_url . '/' . ltrim($v['color_image'], '/');
                    }
                }
            }
            
            $is_free_delivery = isset($row['free_delivery']) && (int)$row['free_delivery'] === 1;
            
            $products_data[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'product_code' => $row['product_code'] ?? 'N/A',
                'brand_name' => $row['brand_name'] ?? 'N/A',
                'category_name' => $row['category_name'] ?? 'Uncategorized',
                'subcategory_name' => $row['subcategory_name'] ?? 'None',
                'price' => number_format($row['price'], 2),
                'status' => $row['status'] ?? 'active',
                'image' => $img_url,
                'show_in_new_arrivals' => $row['show_in_new_arrivals'] ?? 0,
                'show_in_hot_offers' => $row['show_in_hot_offers'] ?? 0,
                'show_in_accessories' => $row['show_in_accessories'] ?? 0,
                'free_delivery' => $is_free_delivery ? 1 : 0,
                'stock' => $row['stock'] ?? 0,
                'description' => strip_tags(substr($row['description'] ?? '', 0, 40))
            ];
        }
    }
    
    echo json_encode(['success' => true, 'data' => $products_data, 'total' => count($products_data)]);
    exit;
}

// =============================================
// ===== DELETE PRODUCT =====
// =============================================
if(isset($_GET['delete_id'])) {
    $did = intval($_GET['delete_id']);
    $img_query = $conn->query("SELECT image_path FROM product_images WHERE product_id = $did");
    while($img = $img_query->fetch_assoc()) {
        if(!empty($img['image_path'])) {
            $full_path = $_SERVER['DOCUMENT_ROOT'] . $img['image_path'];
            if(file_exists($full_path)) @unlink($full_path);
        }
    }
    $conn->query("DELETE FROM product_images WHERE product_id = $did");
    
    $var_query = $conn->query("SELECT color_image FROM product_variations WHERE product_id = $did");
    while($var = $var_query->fetch_assoc()) {
        if(!empty($var['color_image']) && file_exists($_SERVER['DOCUMENT_ROOT'] . $var['color_image'])) {
            @unlink($_SERVER['DOCUMENT_ROOT'] . $var['color_image']);
        }
    }
    $conn->query("DELETE FROM product_variations WHERE product_id = $did");
    $conn->query("DELETE FROM products WHERE id = $did");
    header("Location: /admin/products?msg=" . urlencode("Product deleted successfully") . "&type=success");
    exit;
}

// =============================================
// ===== MESSAGE HANDLING =====
// =============================================
$message = '';
$message_type = '';
if(isset($_GET['msg'])) {
    $message = htmlspecialchars(urldecode($_GET['msg']), ENT_QUOTES, 'UTF-8');
    $message_type = $_GET['type'] ?? 'success';
}

// =============================================
// ===== PAGINATION =====
// =============================================
$limit = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// ===== TOTAL PRODUCTS COUNT =====
$total_query = $conn->query("SELECT COUNT(*) as total FROM products");
if (!$total_query) {
    die("Count query failed: " . $conn->error);
}
$total_products = (int)$total_query->fetch_assoc()['total'];
$total_pages = $total_products > 0 ? ceil($total_products / $limit) : 1;

// ===== GET PRODUCTS (Latest first) =====
$products_query = "SELECT p.*, 
    (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
    c.name as category_name, 
    sc.name as subcategory_name,
    b.name as brand_name
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN categories sc ON p.subcategory_id = sc.id 
    LEFT JOIN brands b ON p.brand_id = b.id
    ORDER BY p.created_at DESC, p.id DESC 
    LIMIT $offset, $limit";

$products = $conn->query($products_query);
if (!$products) {
    die("Products query failed: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - TechPinik Admin</title>
    <link rel="icon" href="<?php echo $base_url; ?>favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Inter', sans-serif; 
            background: #f0f2f5;
            overflow-x: hidden;
            min-height: 100vh;
        }
        
        .main-content { 
            margin-top: 70px; 
            margin-left: 260px; 
            padding: 25px; 
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1); 
            min-height: 100vh; 
        }
        .main-content.collapsed { margin-left: 70px; }
        
        .card { 
            background: #ffffff;
            border-radius: 20px; 
            padding: 28px; 
            box-shadow: 0 2px 16px rgba(0, 0, 0, 0.06);
            border: 1px solid #e8ecf1;
            transition: all 0.3s ease;
        }
        .card:hover {
            border-color: #d5d9e0;
        }
        .card-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 25px; 
            flex-wrap: wrap; 
            gap: 15px; 
        }
        .card-header h3 { 
            font-size: 22px; 
            color: #1a1a2e; 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            margin: 0; 
            font-weight: 700;
        }
        .card-header h3 i { 
            color: #f7c948; 
            background: rgba(247, 201, 72, 0.12);
            padding: 10px;
            border-radius: 12px;
            font-size: 18px;
        }
        .btn-add { 
            background: linear-gradient(135deg, #2ecc71, #27ae60); 
            color: white; 
            border: none; 
            padding: 10px 24px; 
            border-radius: 50px; 
            cursor: pointer; 
            font-size: 13px; 
            font-weight: 600; 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            text-decoration: none; 
            transition: all 0.3s ease; 
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.25);
        }
        .btn-add:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 6px 25px rgba(46, 204, 113, 0.4);
            color: white;
        }
        
        .alert { 
            padding: 14px 20px; 
            border-radius: 12px; 
            margin-bottom: 20px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            border: 1px solid #e8ecf1;
            animation: slideDown 0.4s ease;
        }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .alert-success { 
            background: #e8f8ed; 
            color: #1a7a42; 
            border-left: 4px solid #2ecc71; 
        }
        .alert-error { 
            background: #fde8e8; 
            color: #a93226; 
            border-left: 4px solid #e74c3c; 
        }
        .alert-close { 
            background: none; 
            border: none; 
            font-size: 20px; 
            cursor: pointer; 
            color: inherit; 
            opacity: 0.6; 
            transition: 0.3s; 
        }
        .alert-close:hover { opacity: 1; }
        
        .tabs { 
            display: flex; 
            gap: 8px; 
            margin-bottom: 25px; 
            flex-wrap: wrap; 
        }
        .tab-btn { 
            padding: 10px 24px; 
            border: none; 
            border-radius: 50px; 
            cursor: pointer; 
            font-size: 13px; 
            font-weight: 600; 
            background: #f5f7fa;
            color: #666; 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            text-decoration: none; 
            transition: all 0.3s ease; 
            border: 1px solid #e8ecf1;
        }
        .tab-btn:hover { 
            background: #e8ecf1; 
            color: #1a1a2e; 
            transform: translateY(-2px); 
        }
        .tab-btn.active { 
            background: linear-gradient(135deg, #f7c948, #f5a623);
            color: #1a1a2e; 
            box-shadow: 0 4px 20px rgba(247, 201, 72, 0.25);
            border-color: transparent;
        }
        .tab-btn i { font-size: 14px; }
        
        .search-container { 
            display: flex; 
            flex-wrap: wrap; 
            gap: 12px; 
            margin-bottom: 20px; 
            align-items: center; 
            background: #f8f9fb;
            padding: 16px 20px; 
            border-radius: 16px; 
            border: 1px solid #e8ecf1;
        }
        .search-box { 
            flex: 1; 
            min-width: 200px; 
            position: relative; 
        }
        .search-box input { 
            width: 100%; 
            padding: 10px 16px 10px 44px; 
            border: 1px solid #d5d9e0;
            border-radius: 12px; 
            background: #ffffff;
            color: #1a1a2e; 
            font-size: 14px; 
            transition: all 0.3s ease; 
        }
        .search-box input::placeholder { color: #999; }
        .search-box input:focus { 
            outline: none; 
            border-color: #f7c948; 
            box-shadow: 0 0 0 4px rgba(247, 201, 72, 0.08);
        }
        .search-box .search-icon { 
            position: absolute; 
            left: 14px; 
            top: 50%; 
            transform: translateY(-50%); 
            color: #999; 
        }
        .search-box .clear-search { 
            position: absolute; 
            right: 12px; 
            top: 50%; 
            transform: translateY(-50%); 
            color: #999;
            cursor: pointer; 
            display: none; 
            font-size: 14px; 
            padding: 4px 8px; 
            border-radius: 50%; 
            transition: 0.3s; 
        }
        .search-box .clear-search:hover { 
            color: #e74c3c; 
            background: rgba(231, 76, 60, 0.08); 
        }
        .search-results-info { 
            color: #888; 
            font-size: 13px; 
            padding: 5px 10px; 
        }
        .btn-reset-search { 
            background: #f5f7fa;
            border: 1px solid #e8ecf1;
            color: #666; 
            padding: 8px 18px; 
            border-radius: 30px; 
            cursor: pointer; 
            font-size: 13px; 
            transition: 0.3s; 
            display: inline-flex; 
            align-items: center; 
            gap: 6px; 
        }
        .btn-reset-search:hover { 
            background: #e8ecf1;
            color: #1a1a2e; 
        }

        .table-wrapper { 
            overflow-x: auto; 
            border-radius: 12px; 
            border: 1px solid #e8ecf1;
            background: #ffffff;
        }
        .product-table { 
            width: 100%; 
            border-collapse: collapse; 
            min-width: 1100px; 
        }
        .product-table th { 
            background: #f8f9fb;
            padding: 14px 16px; 
            text-align: left; 
            font-weight: 600; 
            font-size: 11px; 
            text-transform: uppercase; 
            letter-spacing: 0.8px; 
            color: #666;
            border-bottom: 1px solid #e8ecf1;
        }
        .product-table td { 
            padding: 12px 16px; 
            text-align: left; 
            font-size: 13px; 
            border-bottom: 1px solid #f0f2f5;
            vertical-align: middle; 
            color: #333;
        }
        .product-table tr:last-child td { border-bottom: none; }
        .product-table tr:hover { background: #fafbfc; }
        
        .product-img { 
            width: 48px; 
            height: 48px; 
            object-fit: cover; 
            border-radius: 8px; 
            background: #f5f7fa;
            padding: 3px;
            border: 1px solid #e8ecf1;
            transition: 0.3s;
        }
        .product-img:hover {
            transform: scale(1.05);
            border-color: #f7c948;
        }
        
        .status-badge { 
            padding: 4px 14px; 
            border-radius: 20px; 
            font-size: 11px; 
            display: inline-block; 
            font-weight: 600; 
            text-transform: capitalize; 
        }
        .status-active { 
            background: #e8f8ed; 
            color: #1a7a42; 
        }
        .status-inactive { 
            background: #fde8e8; 
            color: #a93226; 
        }
        
        .section-badge { 
            display: inline-block; 
            padding: 2px 12px; 
            border-radius: 12px; 
            font-size: 10px; 
            font-weight: 600; 
            margin: 2px; 
        }
        .badge-new { background: #e8f8ed; color: #1a7a42; }
        .badge-hot { background: #fef6e0; color: #b7950b; }
        .badge-accessory { background: #e3f0fa; color: #1a5276; }
        .badge-free-delivery { background: #e0f7f4; color: #0e6655; }
        .badge-stock-out { background: #fde8e8; color: #a93226; }
        
        .action-buttons { 
            display: flex; 
            gap: 6px; 
            flex-wrap: wrap; 
            align-items: center; 
        }
        .action-btn { 
            padding: 4px 14px; 
            border-radius: 30px; 
            text-decoration: none; 
            font-size: 11px; 
            font-weight: 600; 
            display: inline-flex; 
            align-items: center; 
            gap: 4px; 
            transition: all 0.25s ease; 
            border: none; 
            cursor: pointer; 
            white-space: nowrap; 
        }
        .action-btn:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .btn-view { background: #e3f0fa; color: #1a5276; }
        .btn-view:hover { background: #c5dbea; }
        .btn-edit { background: #fef6e0; color: #7d6608; }
        .btn-edit:hover { background: #fdebc0; }
        .btn-delete { background: #fde8e8; color: #a93226; }
        .btn-delete:hover { background: #f5d0d0; }
        
        .pagination-wrapper { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-top: 25px; 
            flex-wrap: wrap; 
            gap: 15px; 
        }
        .pagination-info { 
            color: #888; 
            font-size: 13px; 
        }
        .pagination-info strong { 
            color: #1a1a2e; 
            font-weight: 600;
        }
        .pagination { 
            display: flex; 
            gap: 4px; 
            flex-wrap: wrap; 
        }
        .pagination a, .pagination span { 
            padding: 8px 14px; 
            border-radius: 8px; 
            text-decoration: none; 
            font-size: 13px; 
            font-weight: 500; 
            background: #f5f7fa;
            color: #666; 
            border: 1px solid #e8ecf1;
            transition: all 0.3s ease; 
            min-width: 36px; 
            text-align: center; 
            cursor: pointer;
        }
        .pagination a:hover { 
            background: #f7c948;
            color: #1a1a2e; 
            transform: translateY(-2px); 
            border-color: #f7c948;
        }
        .pagination .active { 
            background: linear-gradient(135deg, #f7c948, #f5a623);
            color: #1a1a2e; 
            border: none; 
            box-shadow: 0 4px 15px rgba(247, 201, 72, 0.25);
        }
        .pagination .disabled { 
            opacity: 0.4; 
            cursor: not-allowed; 
        }
        .pagination .disabled:hover { 
            transform: none; 
            background: #f5f7fa;
            border-color: #e8ecf1;
            color: #666;
        }
        .pagination .page-dots { 
            background: transparent; 
            border: none; 
            color: #bbb;
        }
        .pagination .page-dots:hover { 
            transform: none; 
            background: transparent; 
        }
        
        .empty-state { 
            text-align: center; 
            padding: 60px 20px; 
            color: #999; 
        }
        .empty-state i { 
            font-size: 48px; 
            margin-bottom: 15px; 
            color: #ddd;
        }
        
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f0f2f5; border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #d5d9e0; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #bbb; }
        
        @media (max-width: 992px) { 
            .main-content { margin-left: 0 !important; padding: 15px; } 
        }
        @media (max-width: 768px) { 
            .card { padding: 18px; } 
            .card-header { flex-direction: column; align-items: flex-start; } 
            .product-table { min-width: 750px; } 
            .search-container { flex-direction: column; align-items: stretch; } 
            .pagination-wrapper { flex-direction: column; align-items: center; text-align: center; }
            .pagination a, .pagination span { padding: 6px 12px; font-size: 12px; min-width: 32px; }
            .action-buttons { gap: 4px; }
            .action-btn { padding: 3px 10px; font-size: 10px; }
            .action-btn span { display: none; }
        }
        @media (max-width: 576px) {
            .card { padding: 14px; }
            .card-header h3 { font-size: 18px; }
            .btn-add { padding: 8px 16px; font-size: 12px; }
            .tab-btn { padding: 8px 16px; font-size: 12px; }
            .product-table th, .product-table td { padding: 8px 10px; font-size: 11px; }
            .product-img { width: 36px; height: 36px; }
            .status-badge { padding: 2px 10px; font-size: 10px; }
            .section-badge { font-size: 8px; padding: 1px 8px; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../includes/sidebar.php';?>
<?php include __DIR__ . '/../../includes/topbar.php';?>

<div class="main-content" id="adminMainContent">
    
    <?php if($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>" id="alertMsg">
        <span><i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i> <?php echo $message; ?></span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <script>setTimeout(function() { var a = document.getElementById('alertMsg'); if(a) a.remove(); }, 5000);</script>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-box"></i> Product Manager</h3>
            <a href="/admin/products/add" class="btn-add"><i class="fas fa-plus-circle"></i> Add New Product</a>
        </div>
        
        <div class="tabs">
            <a href="/admin/products" class="tab-btn active"><i class="fas fa-list"></i> Product List</a>
            <a href="/admin/products/add" class="tab-btn"><i class="fas fa-plus-circle"></i> Add Product</a>
        </div>
        
        <div id="tab-list" class="tab-content active">
            
            <div class="search-container">
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="liveSearchInput" placeholder="Search by name, code or description...">
                    <span class="clear-search" id="clearSearchBtn"><i class="fas fa-times"></i></span>
                </div>
                <button class="btn-reset-search" onclick="resetSearch()"><i class="fas fa-undo"></i> Reset</button>
                <span class="search-results-info" id="searchResultsInfo">Showing all products (<?php echo $total_products; ?> total)</span>
            </div>
            
            <div id="productTableContainer">
                <?php if($products && $products->num_rows > 0): ?>
                <div class="table-wrapper">
                    <table class="product-table" id="productTable">
                        <thead>
                            <tr>
                                <th style="width:45px;">#</th>
                                <th style="width:60px;">Image</th>
                                <th>Product</th>
                                <th>Code</th>
                                <th>Brand</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Sections</th>
                                <th style="width:85px;">Status</th>
                                <th style="width:180px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="productTableBody">
                            <?php 
                            $serial = $offset + 1;
                            while($p = $products->fetch_assoc()): 
                                $img_url = $base_url . 'assets/images/no-image.png';
                                if(!empty($p['primary_image'])) {
                                    $img_url = $base_url . '/' . ltrim($p['primary_image'], '/');
                                } else {
                                    $var_img = $conn->query("SELECT color_image FROM product_variations WHERE product_id = {$p['id']} AND color_image IS NOT NULL AND color_image != '' LIMIT 1");
                                    if($var_img && $var_img->num_rows > 0) {
                                        $v = $var_img->fetch_assoc();
                                        if(!empty($v['color_image'])) {
                                            $img_url = $base_url . '/' . ltrim($v['color_image'], '/');
                                        }
                                    }
                                }
                                $is_out_of_stock = ($p['stock'] ?? 0) <= 0;
                                $is_free_delivery = isset($p['free_delivery']) && (int)$p['free_delivery'] === 1;
                            ?>
                            <tr data-id="<?php echo $p['id']; ?>">
                                <td style="font-weight:700; color:#f7c948;"><?php echo $serial++; ?></td>
                                <td><img src="<?php echo $img_url; ?>" class="product-img" onerror="this.src='<?php echo $base_url; ?>assets/images/no-image.png'"></td>
                                <td>
                                    <strong style="color:#1a1a2e;"><?php echo htmlspecialchars($p['name']); ?></strong>
                                    <?php if($is_free_delivery): ?>
                                        <br><span class="section-badge badge-free-delivery"><i class="fas fa-truck"></i> Free Delivery</span>
                                    <?php endif; ?>
                                    <?php if($is_out_of_stock): ?>
                                        <br><span class="section-badge badge-stock-out"><i class="fas fa-ban"></i> Out of Stock</span>
                                    <?php endif; ?>
                                    <br><small style="color:#999;"><?php echo strip_tags(substr($p['description'] ?? '', 0, 35)); ?></small>
                                </td>
                                <td><?php echo !empty($p['product_code']) ? htmlspecialchars($p['product_code']) : 'N/A'; ?></td>
                                <td><?php echo !empty($p['brand_name']) ? htmlspecialchars($p['brand_name']) : 'N/A'; ?></td>
                                <td><?php echo htmlspecialchars($p['category_name'] ?? 'Uncategorized'); ?></td>
                                <td style="font-weight:700; color:#e67e22;">৳<?php echo number_format($p['price'], 2); ?></td>
                                <td>
                                    <?php if($is_out_of_stock): ?>
                                        <span style="color:#e74c3c; font-weight:700;"><i class="fas fa-ban"></i> 0</span>
                                    <?php else: ?>
                                        <span style="color:#27ae60; font-weight:700;"><?php echo $p['stock']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if(!empty($p['show_in_new_arrivals'])): ?><span class="section-badge badge-new">New</span><?php endif; ?>
                                    <?php if(!empty($p['show_in_hot_offers'])): ?><span class="section-badge badge-hot">Hot</span><?php endif; ?>
                                    <?php if(!empty($p['show_in_accessories'])): ?><span class="section-badge badge-accessory">Accessory</span><?php endif; ?>
                                    <?php if($is_free_delivery): ?><span class="section-badge badge-free-delivery"><i class="fas fa-truck"></i> Free</span><?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo ($p['status'] ?? 'active') == 'active' ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo ucfirst($p['status'] ?? 'Active'); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="/admin/products/detail?id=<?php echo $p['id']; ?>" class="action-btn btn-view" title="View"><i class="fas fa-eye"></i> <span>View</span></a>
                                        <a href="/admin/products/edit?id=<?php echo $p['id']; ?>" class="action-btn btn-edit" title="Edit"><i class="fas fa-edit"></i> <span>Edit</span></a>
                                        <a href="/admin/products?delete_id=<?php echo $p['id']; ?>" class="action-btn btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this product?')"><i class="fas fa-trash"></i> <span>Delete</span></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if($total_pages > 1): ?>
                <div class="pagination-wrapper">
                    <div class="pagination-info">
                        Showing <strong><?php echo $offset + 1; ?></strong> to <strong><?php echo min($offset + $limit, $total_products); ?></strong> of <strong><?php echo $total_products; ?></strong> products
                    </div>
                    <div class="pagination" id="paginationContainer">
                        <?php if($page > 1): ?>
                            <a href="/admin/products?page=<?php echo $page-1; ?>" class="page-prev"><i class="fas fa-chevron-left"></i></a>
                        <?php else: ?>
                            <span class="disabled page-prev"><i class="fas fa-chevron-left"></i></span>
                        <?php endif; ?>
                        
                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        if($start_page > 1) {
                            echo '<a href="/admin/products?page=1">1</a>';
                            if($start_page > 2) echo '<span class="page-dots">…</span>';
                        }
                        
                        for($i = $start_page; $i <= $end_page; $i++): ?>
                            <a href="/admin/products?page=<?php echo $i; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                        
                        <?php if($end_page < $total_pages): ?>
                            <?php if($end_page < $total_pages - 1) echo '<span class="page-dots">…</span>'; ?>
                            <a href="/admin/products?page=<?php echo $total_pages; ?>"><?php echo $total_pages; ?></a>
                        <?php endif; ?>
                        
                        <?php if($page < $total_pages): ?>
                            <a href="/admin/products?page=<?php echo $page+1; ?>" class="page-next"><i class="fas fa-chevron-right"></i></a>
                        <?php else: ?>
                            <span class="disabled page-next"><i class="fas fa-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <p>No products found. Click "Add New Product" to create your first product.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// =============================================
// ===== SEARCH FUNCTIONS =====
// =============================================
let searchTimeout = null;

function performLiveSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(function() {
        doSearch();
    }, 400);
}

function doSearch() {
    const searchInput = document.getElementById('liveSearchInput');
    const searchTerm = searchInput.value.trim();
    
    const clearBtn = document.getElementById('clearSearchBtn');
    if(searchTerm.length > 0) {
        clearBtn.style.display = 'block';
    } else {
        clearBtn.style.display = 'none';
    }
    
    if(!searchTerm) {
        window.location.href = '/admin/products';
        return;
    }
    
    let params = new URLSearchParams();
    params.append('ajax_search', '1');
    if(searchTerm) params.append('search', searchTerm);
    
    document.getElementById('searchResultsInfo').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Searching...';
    
    fetch('/admin/products?' + params.toString())
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                updateProductTable(data.data);
                const total = data.total;
                if(total > 0) {
                    document.getElementById('searchResultsInfo').innerHTML = 'Found <strong>' + total + '</strong> product' + (total > 1 ? 's' : '');
                } else {
                    document.getElementById('searchResultsInfo').innerHTML = 'No products found';
                }
            } else {
                document.getElementById('searchResultsInfo').innerHTML = 'Error searching products';
            }
        })
        .catch(error => {
            console.error('Search error:', error);
            document.getElementById('searchResultsInfo').innerHTML = 'Error searching products';
        });
}

function updateProductTable(products) {
    const tbody = document.getElementById('productTableBody');
    const pagination = document.getElementById('paginationContainer');
    
    if(!tbody) return;
    
    if(products.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="11" style="text-align:center; padding:40px; color:#999;">
                    <i class="fas fa-search" style="font-size:32px; display:block; margin-bottom:10px; color:#ddd;"></i>
                    No products found matching your criteria
                </td>
            </tr>
        `;
        if(pagination) pagination.innerHTML = '';
        return;
    }
    
    let html = '';
    let serial = 1;
    const baseUrl = '<?php echo $base_url; ?>';
    
    products.forEach(p => {
        const statusClass = p.status === 'active' ? 'status-active' : 'status-inactive';
        const statusText = p.status === 'active' ? 'Active' : 'Inactive';
        const isOutOfStock = (p.stock || 0) <= 0;
        const isFreeDelivery = p.free_delivery === 1;
        
        let sectionsHtml = '';
        if(p.show_in_new_arrivals) sectionsHtml += `<span class="section-badge badge-new">New</span>`;
        if(p.show_in_hot_offers) sectionsHtml += `<span class="section-badge badge-hot">Hot</span>`;
        if(p.show_in_accessories) sectionsHtml += `<span class="section-badge badge-accessory">Accessory</span>`;
        if(isFreeDelivery) sectionsHtml += `<span class="section-badge badge-free-delivery"><i class="fas fa-truck"></i> Free</span>`;
        
        let freeDeliveryBadge = isFreeDelivery ? `<br><span class="section-badge badge-free-delivery"><i class="fas fa-truck"></i> Free Delivery</span>` : '';
        let stockBadge = isOutOfStock ? `<br><span class="section-badge badge-stock-out"><i class="fas fa-ban"></i> Out of Stock</span>` : '';
        
        html += `
            <tr>
                <td style="font-weight:700; color:#f7c948;">${serial++}</td>
                <td><img src="${p.image}" class="product-img" onerror="this.src='${baseUrl}assets/images/no-image.png'"></td>
                <td>
                    <strong style="color:#1a1a2e;">${escapeHtml(p.name)}</strong>
                    ${freeDeliveryBadge}
                    ${stockBadge}
                    <br><small style="color:#999;">${escapeHtml(p.description || '')}</small>
                </td>
                <td>${escapeHtml(p.product_code)}</td>
                <td>${escapeHtml(p.brand_name)}</td>
                <td>${escapeHtml(p.category_name)}</td>
                <td style="font-weight:700; color:#e67e22;">৳${p.price}</td>
                <td>
                    ${isOutOfStock ? 
                        `<span style="color:#e74c3c; font-weight:700;"><i class="fas fa-ban"></i> 0</span>` : 
                        `<span style="color:#27ae60; font-weight:700;">${p.stock}</span>`
                    }
                </td>
                <td>${sectionsHtml}</td>
                <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                <td>
                    <div class="action-buttons">
                        <a href="/admin/products/detail?id=${p.id}" class="action-btn btn-view" title="View"><i class="fas fa-eye"></i> <span>View</span></a>
                        <a href="/admin/products/edit?id=${p.id}" class="action-btn btn-edit" title="Edit"><i class="fas fa-edit"></i> <span>Edit</span></a>
                        <a href="/admin/products?delete_id=${p.id}" class="action-btn btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this product?')"><i class="fas fa-trash"></i> <span>Delete</span></a>
                    </div>
                </td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
    if(pagination) pagination.innerHTML = '';
}

function escapeHtml(text) {
    if(!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function resetSearch() {
    document.getElementById('liveSearchInput').value = '';
    document.getElementById('clearSearchBtn').style.display = 'none';
    window.location.href = '/admin/products';
}

document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('liveSearchInput');
    const clearBtn = document.getElementById('clearSearchBtn');
    
    if (searchInput) {
        searchInput.addEventListener('input', performLiveSearch);
        searchInput.addEventListener('keydown', function(e) {
            if(e.key === 'Enter') {
                e.preventDefault();
                doSearch();
            }
        });
    }
    
    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            searchInput.value = '';
            this.style.display = 'none';
            doSearch();
        });
    }
});

(function() {
    var sidebar = document.getElementById('techSidebar');
    var mainContent = document.getElementById('adminMainContent');
    function updateLayout() {
        if(sidebar) {
            if(sidebar.classList.contains('collapsed')) {
                if(mainContent) mainContent.classList.add('collapsed');
            } else {
                if(mainContent) mainContent.classList.remove('collapsed');
            }
        }
    }
    window.addEventListener('sidebarStateChange', updateLayout);
    window.addEventListener('sidebarToggle', updateLayout);
    document.addEventListener('DOMContentLoaded', updateLayout);
    window.addEventListener('resize', updateLayout);
    setTimeout(updateLayout, 100);
})();
</script>

</body>
</html>