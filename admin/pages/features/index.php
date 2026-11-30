<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../../config/config.php';

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../../login.php');
    exit;
}

// ===== GET DATABASE CONNECTION =====
$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;
$site_url = SITE_URL;

// ===== SELF URL (for safe redirects & form action) =====
$self_url = htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8');

// Create featured_categories table if not exists
$table_check = $conn->query("SHOW TABLES LIKE 'featured_categories'");
if($table_check && $table_check->num_rows == 0) {
    $conn->query("CREATE TABLE IF NOT EXISTS `featured_categories` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(100) NOT NULL,
        `slug` varchar(100) NOT NULL,
        `custom_link` varchar(500) DEFAULT NULL,
        `image` varchar(255) DEFAULT NULL,
        `order_position` int(11) DEFAULT 0,
        `status` varchar(20) DEFAULT 'active',
        `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    $conn->query("INSERT INTO `featured_categories` (`name`, `slug`, `custom_link`, `order_position`, `status`) VALUES
        ('Laptop', 'laptop', 'shop.php?category=laptop', 1, 'active'),
        ('Desktop PC', 'desktop-pc', 'shop.php?category=desktop-pc', 2, 'active'),
        ('CCTV', 'cctv', 'shop.php?category=cctv', 3, 'active'),
        ('Components', 'components', 'shop.php?category=components', 4, 'active'),
        ('Monitor & TV', 'monitor-tv', 'shop.php?category=monitor-tv', 5, 'active'),
        ('Accessories', 'accessories', 'shop.php?category=accessories', 6, 'active'),
        ('Office Equipments', 'office-equipments', 'shop.php?category=office-equipments', 7, 'active'),
        ('Cameras', 'cameras', 'shop.php?category=cameras', 8, 'active'),
        ('Power Bank', 'powerbank', 'shop.php?category=powerbank', 9, 'active'),
        ('Cables', 'cable', 'shop.php?category=cable', 10, 'active')");
} else {
    $col_check = $conn->query("SHOW COLUMNS FROM featured_categories LIKE 'custom_link'");
    if($col_check && $col_check->num_rows == 0) {
        $conn->query("ALTER TABLE `featured_categories` ADD COLUMN `custom_link` VARCHAR(500) NULL AFTER `slug`");
    }
}

$total_products = 0; 
$prod = $conn->query("SELECT COUNT(*) as total FROM products"); 
if($prod && $prod->num_rows > 0) { 
    $row = $prod->fetch_assoc();
    $total_products = $row['total']; 
}

$total_orders = 0; 
$ord = $conn->query("SELECT COUNT(*) as total FROM orders"); 
if($ord && $ord->num_rows > 0) { 
    $row = $ord->fetch_assoc();
    $total_orders = $row['total']; 
}

$message = '';
$message_type = '';

// ==================== HANDLE ADD CATEGORY ====================
if(isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    $slug = trim($slug, '-');
    if(empty($slug)) { $slug = 'category-' . time(); }

    $check_slug = $conn->prepare("SELECT id FROM featured_categories WHERE slug = ?");
    $check_slug->bind_param("s", $slug);
    $check_slug->execute();
    $slug_result = $check_slug->get_result();
    if($slug_result->num_rows > 0) {
        $slug = $slug . '-' . time();
    }
    $check_slug->close();
    
    $custom_link = trim($_POST['custom_link']);
    $order_position = intval($_POST['order_position']);
    $status = $conn->real_escape_string($_POST['status']);
    
    $image_path = '';
    if(isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/featured_categories/';
        if (!file_exists($upload_dir)) { mkdir($upload_dir, 0777, true); }
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if(in_array($ext, ['jpg','jpeg','png','gif','webp','svg'])) {
            $filename = 'feature_' . time() . '_' . uniqid() . '.' . $ext;
            if(move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
                $image_path = '/uploads/featured_categories/' . $filename;
            }
        }
    }
    
    $stmt = $conn->prepare("INSERT INTO featured_categories (name, slug, custom_link, image, order_position, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssis", $name, $slug, $custom_link, $image_path, $order_position, $status);
    if($stmt->execute()) {
        $stmt->close();
        // ✅ Safe absolute redirect
        header("Location: " . $self_url . "?tab=list&added=1");
        exit;
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "error";
        $stmt->close();
    }
}

// ==================== HANDLE EDIT CATEGORY ====================
if(isset($_POST['edit_category'])) {
    $id = intval($_POST['category_id']);
    $name = trim($_POST['name']);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    $custom_link = trim($_POST['custom_link']);
    $order_position = intval($_POST['order_position']);
    $status = $conn->real_escape_string($_POST['status']);
    
    $img_query = $conn->prepare("SELECT image FROM featured_categories WHERE id = ?");
    $img_query->bind_param("i", $id);
    $img_query->execute();
    $current = $img_query->get_result()->fetch_assoc();
    $img_query->close();
    $image_path = $current['image'] ?? '';
    
    if(isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/featured_categories/';
        if (!file_exists($upload_dir)) { mkdir($upload_dir, 0777, true); }
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if(in_array($ext, ['jpg','jpeg','png','gif','webp','svg'])) {
            $filename = 'feature_' . time() . '_' . uniqid() . '.' . $ext;
            if(move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
                if(!empty($image_path) && file_exists($_SERVER['DOCUMENT_ROOT'] . $image_path)) {
                    @unlink($_SERVER['DOCUMENT_ROOT'] . $image_path);
                }
                $image_path = '/uploads/featured_categories/' . $filename;
            }
        }
    }
    
    $stmt = $conn->prepare("UPDATE featured_categories SET name=?, slug=?, custom_link=?, image=?, order_position=?, status=? WHERE id=?");
    $stmt->bind_param("ssssisi", $name, $slug, $custom_link, $image_path, $order_position, $status, $id);
    if($stmt->execute()) {
        $stmt->close();
        // ✅ Safe absolute redirect
        header("Location: " . $self_url . "?tab=list&updated=1");
        exit;
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "error";
        $stmt->close();
    }
}

// ==================== HANDLE DELETE ====================
if(isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    $img_query = $conn->prepare("SELECT image FROM featured_categories WHERE id = ?");
    $img_query->bind_param("i", $id);
    $img_query->execute();
    $img_data = $img_query->get_result()->fetch_assoc();
    if($img_data && !empty($img_data['image'])) {
        $file_path = $_SERVER['DOCUMENT_ROOT'] . $img_data['image'];
        if(file_exists($file_path)) { @unlink($file_path); }
    }
    $img_query->close();
    
    $stmt = $conn->prepare("DELETE FROM featured_categories WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    // ✅ Safe absolute redirect
    header("Location: " . $self_url . "?tab=list&deleted=1");
    exit;
}

// ==================== HANDLE TOGGLE STATUS ====================
if(isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $new_status = ($_GET['toggle_status'] == 'active') ? 'inactive' : 'active';
    $stmt = $conn->prepare("UPDATE featured_categories SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $id);
    $stmt->execute();
    $stmt->close();
    // ✅ Safe absolute redirect
    header("Location: " . $self_url . "?tab=list&toggled=1");
    exit;
}

// ==================== PAGINATION ====================
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$total_query = $conn->query("SELECT COUNT(*) as total FROM featured_categories");
$total_categories = 0;
if($total_query && $total_query->num_rows > 0) {
    $total_row = $total_query->fetch_assoc();
    $total_categories = $total_row['total'];
}
$total_pages = ($limit > 0) ? max(1, ceil($total_categories / $limit)) : 1;

$categories = [];
$result = $conn->query("SELECT * FROM featured_categories ORDER BY order_position ASC, id ASC LIMIT $offset, $limit");
if($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}

$edit_category = null;
$edit_id = isset($_GET['edit_id']) ? intval($_GET['edit_id']) : 0;
if($edit_id > 0) {
    $edit_query = $conn->prepare("SELECT * FROM featured_categories WHERE id = ?");
    $edit_query->bind_param("i", $edit_id);
    $edit_query->execute();
    $edit_result = $edit_query->get_result();
    if($edit_result && $edit_result->num_rows > 0) {
        $edit_category = $edit_result->fetch_assoc();
    }
    $edit_query->close();
}

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'list';
if($edit_id > 0) { $active_tab = 'edit'; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Featured Categories - TechPinik Admin</title>
    
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="shortcut icon" href="/favicon.ico">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, 
                #00b4d8 0%,
                #0077b6 25%,
                #6a4c93 50%,
                #9d4edd 75%,
                #00b4d8 100%
            );
            background-attachment: fixed;
            background-size: 200% 200%;
            animation: bodyGradientShift 15s ease infinite;
            overflow-x: hidden;
        }
        
        @keyframes bodyGradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .main-content { 
            margin-top: 70px; 
            margin-left: 260px;
            padding: 25px; 
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .main-content.collapsed { margin-left: 70px; }
        
        .alert {
            padding: 15px 20px;
            border-radius: 16px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideDown 0.3s ease;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .alert-success { background: rgba(40, 167, 69, 0.2); color: #88ff9e; border-left: 4px solid #28a745; }
        .alert-error { background: rgba(220, 53, 69, 0.2); color: #ffaaaa; border-left: 4px solid #dc3545; }
        .alert-close { background: none; border: none; font-size: 20px; cursor: pointer; opacity: 0.7; color: #fff; }
        .alert-close:hover { opacity: 1; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        
        .card { 
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px);
            border-radius: 28px; 
            padding: 25px; 
            margin-bottom: 25px; 
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .card-header { margin-bottom: 25px; }
        .card-header h3 { 
            font-size: 20px; 
            color: #ffffff; 
            display: flex; 
            align-items: center; 
            gap: 10px; 
        }
        .card-header h3 i { color: #ffd166; }
        .card-header p { 
            color: rgba(255, 255, 255, 0.7); 
            font-size: 12px; 
            margin-top: 5px; 
        }
        
        .tab-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .tabs { display: flex; gap: 10px; flex-wrap: wrap; }
        .tab-btn { 
            padding: 10px 24px; 
            border: none; 
            border-radius: 40px; 
            cursor: pointer; 
            font-size: 14px; 
            font-weight: 600; 
            background: rgba(255, 255, 255, 0.15);
            color: #ffffff; 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            text-decoration: none; 
            transition: all 0.3s; 
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .tab-btn i { font-size: 14px; }
        .tab-btn:hover { 
            background: rgba(255, 255, 255, 0.25); 
            transform: translateY(-2px); 
            color: #ffd166;
        }
        .tab-btn.active { 
            background: linear-gradient(135deg, #ffd166, #ff9f4a);
            color: #1a1a2e; 
            box-shadow: 0 4px 12px rgba(255, 209, 102, 0.3);
            border-color: transparent;
        }
        .add-btn { 
            background: linear-gradient(135deg, #28a745, #1e7e34); 
            color: white; 
            border: none; 
            padding: 10px 24px; 
            border-radius: 40px; 
            cursor: pointer; 
            font-size: 13px; 
            font-weight: 600; 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            transition: all 0.3s;
            text-decoration: none;
        }
        .add-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(40,167,69,0.3); color: #fff; }
        
        .category-preview-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(4px);
            border-radius: 16px;
            padding: 15px 20px;
            margin-bottom: 12px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        .category-preview-card:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            transform: translateY(-2px);
            border-color: rgba(255, 209, 102, 0.5);
            background: rgba(255, 255, 255, 0.12);
        }
        .category-icon-preview {
            width: 60px;
            height: 60px;
            background: rgba(0,0,0,0.3);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.2);
            flex-shrink: 0;
        }
        .category-icon-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .category-icon-preview i {
            font-size: 28px;
            color: #ffd166;
        }
        .category-info {
            flex: 1;
            min-width: 200px;
        }
        .category-name {
            font-size: 15px;
            font-weight: 700;
            color: #ffd166;
            margin-bottom: 3px;
        }
        .category-slug {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.6);
            margin-bottom: 2px;
        }
        .category-link {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.5);
            margin-bottom: 3px;
            word-break: break-all;
        }
        .category-link a {
            color: #ffd166;
            text-decoration: none;
        }
        .category-link a:hover { text-decoration: underline; }
        .category-meta {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.6);
        }
        .status-active { color: #90EE90; font-weight: 600; }
        .status-inactive { color: #ff9999; font-weight: 600; }
        
        .action-btns {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .action-btn {
            padding: 6px 14px;
            border-radius: 25px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
            color: #fff;
        }
        .action-btn:hover { transform: translateY(-2px); color: #fff; }
        .action-edit { background: rgba(255, 193, 7, 0.8); color: #1a1a2e !important; }
        .action-edit:hover { background: rgba(255, 193, 7, 1); color: #1a1a2e !important; }
        .action-toggle { background: rgba(23, 162, 184, 0.8); color: white; }
        .action-toggle:hover { background: rgba(23, 162, 184, 1); }
        .action-delete { background: rgba(220, 53, 69, 0.8); color: white; }
        .action-delete:hover { background: rgba(220, 53, 69, 1); }
        
        .pagination { 
            display: flex; 
            justify-content: center; 
            gap: 8px; 
            margin-top: 25px; 
            flex-wrap: wrap; 
        }
        .pagination a, .pagination span { 
            padding: 8px 16px; 
            border-radius: 30px; 
            text-decoration: none; 
            font-size: 13px; 
            font-weight: 500; 
            transition: all 0.3s; 
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .pagination a:hover { 
            background: rgba(255, 209, 102, 0.3);
            color: #ffd166; 
            transform: translateY(-2px); 
        }
        .pagination .active { 
            background: linear-gradient(135deg, #ffd166, #ff9f4a); 
            color: #1a1a2e; 
            border-color: transparent;
        }
        .pagination .disabled { 
            opacity: 0.5; 
            cursor: not-allowed; 
        }
        .pagination-info {
            text-align: center;
            margin-top: 15px;
            color: rgba(255, 255, 255, 0.6);
            font-size: 12px;
        }
        
        .form-group { margin-bottom: 16px; }
        .form-group label { 
            display: block; 
            margin-bottom: 6px; 
            font-weight: 600; 
            font-size: 13px; 
            color: #ffd166; 
        }
        .form-group label i { margin-right: 6px; }
        .form-group input, .form-group select, .form-group textarea { 
            width: 100%; 
            padding: 10px 14px; 
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px; 
            font-size: 14px; 
            transition: 0.3s; 
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
        }
        .form-group input::placeholder, .form-group select::placeholder {
            color: rgba(255,255,255,0.5);
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { 
            border-color: #ffd166; 
            outline: none; 
            box-shadow: 0 0 0 3px rgba(255,209,102,0.15);
        }
        .form-group select option {
            background: #1a1a2e;
            color: #ffffff;
        }
        .form-group .help-text {
            font-size: 11px;
            color: rgba(255,255,255,0.5);
            margin-top: 4px;
            display: block;
        }
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .form-actions {
            margin-top: 20px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .btn-submit { 
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            border: none; 
            padding: 10px 28px; 
            border-radius: 40px; 
            cursor: pointer; 
            font-size: 14px; 
            font-weight: 700; 
            transition: 0.3s; 
        }
        .btn-submit:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4); 
        }
        .btn-cancel { 
            background: rgba(108, 117, 125, 0.8);
            color: white; 
            border: none; 
            padding: 10px 28px; 
            border-radius: 40px; 
            cursor: pointer; 
            font-size: 14px; 
            font-weight: 600; 
            text-decoration: none; 
            display: inline-block; 
            transition: 0.3s; 
        }
        .btn-cancel:hover { 
            background: rgba(90, 98, 104, 0.9);
            transform: translateY(-2px); 
            color: white; 
        }
        .current-image {
            margin-bottom: 12px;
            padding: 12px;
            background: rgba(0,0,0,0.2);
            border-radius: 10px;
        }
        .current-image p {
            color: rgba(255,255,255,0.6);
            font-size: 12px;
            margin-bottom: 6px;
        }
        .current-image img { 
            max-width: 80px; 
            border-radius: 8px; 
            border: 1px solid rgba(255,255,255,0.2); 
            padding: 3px; 
            background: rgba(0,0,0,0.3);
        }
        .preview-box {
            margin-top: 8px;
            padding: 8px;
            background: rgba(0,0,0,0.2);
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .preview-icon {
            width: 50px;
            height: 50px;
            background: rgba(0,0,0,0.3);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .preview-icon img { width: 100%; height: 100%; object-fit: cover; border-radius: 8px; }
        
        .info-alert {
            background: rgba(209, 236, 241, 0.15);
            color: #7ec8e0;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            font-size: 13px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #ffd166; border-radius: 10px; }
        
        @media (max-width: 992px) { 
            .main-content { margin-left: 0 !important; padding: 15px; }
            .main-content.collapsed { margin-left: 0 !important; }
            .form-row { grid-template-columns: 1fr; }
            .tab-header { flex-direction: column; align-items: flex-start; }
        }
        @media (max-width: 768px) {
            .category-preview-card { flex-direction: column; align-items: flex-start; }
            .action-btns { margin-top: 8px; }
        }
        @media (max-width: 576px) {
            .card { padding: 15px; }
            .tab-btn { padding: 8px 16px; font-size: 12px; }
        }
    </style>
</head>
<body>

<?php include '../../includes/sidebar.php'; ?>
<?php include '../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    
    <!-- ===== ALERTS ===== -->
    <?php if(isset($_GET['added'])): ?>
    <div class="alert alert-success">
        <span><i class="fas fa-check-circle"></i> Category added successfully!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <?php endif; ?>
    
    <?php if(isset($_GET['updated'])): ?>
    <div class="alert alert-success">
        <span><i class="fas fa-check-circle"></i> Category updated successfully!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <?php endif; ?>
    
    <?php if(isset($_GET['deleted'])): ?>
    <div class="alert alert-success">
        <span><i class="fas fa-check-circle"></i> Category deleted successfully!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <?php endif; ?>
    
    <?php if(isset($_GET['toggled'])): ?>
    <div class="alert alert-success">
        <span><i class="fas fa-check-circle"></i> Status updated successfully!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <?php endif; ?>
    
    <?php if($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <span><i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i> <?php echo htmlspecialchars($message); ?></span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-star"></i> Featured Categories Manager</h3>
            <p style="color:rgba(255,255,255,0.7); font-size:12px; margin-top:5px;">Manage categories that appear on the homepage as featured sections</p>
        </div>
        
        <div class="tab-header">
            <div class="tabs">
                <a href="<?php echo $self_url; ?>?tab=list" class="tab-btn <?php echo $active_tab == 'list' ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i> All Categories (<?php echo $total_categories; ?>)
                </a>
                <a href="<?php echo $self_url; ?>?tab=add" class="tab-btn <?php echo $active_tab == 'add' ? 'active' : ''; ?>">
                    <i class="fas fa-plus-circle"></i> Add Category
                </a>
                <?php if($edit_category): ?>
                <a href="<?php echo $self_url; ?>?edit_id=<?php echo $edit_category['id']; ?>&tab=edit" class="tab-btn active">
                    <i class="fas fa-edit"></i> Edit Category
                </a>
                <?php endif; ?>
            </div>
            <a href="<?php echo $self_url; ?>?tab=add" class="add-btn">
                <i class="fas fa-plus-circle"></i> Add New
            </a>
        </div>
        
        <!-- Tab: All Categories -->
        <div id="tab-list" style="display: <?php echo $active_tab == 'list' ? 'block' : 'none'; ?>">
            <?php if(count($categories) > 0): ?>
                <?php foreach($categories as $cat): ?>
                <div class="category-preview-card">
                    <div class="category-icon-preview">
                        <?php if(!empty($cat['image'])): ?>
                            <img src="<?php echo $site_url . ltrim($cat['image'], '/'); ?>" alt="<?php echo htmlspecialchars($cat['name']); ?>">
                        <?php else: ?>
                            <i class="fas fa-folder-open"></i>
                        <?php endif; ?>
                    </div>
                    <div class="category-info">
                        <div class="category-name"><?php echo htmlspecialchars($cat['name']); ?></div>
                        <div class="category-slug"><i class="fas fa-tag"></i> slug: <?php echo htmlspecialchars($cat['slug']); ?></div>
                        <div class="category-link">
                            <i class="fas fa-link"></i> 
                            <a href="<?php echo $site_url . ltrim($cat['custom_link'], '/'); ?>" target="_blank" rel="noopener">
                                <?php echo htmlspecialchars(substr($cat['custom_link'], 0, 50)) . (strlen($cat['custom_link']) > 50 ? '...' : ''); ?>
                            </a>
                        </div>
                        <div class="category-meta">
                            <i class="fas fa-sort-numeric-down"></i> Order: <?php echo (int)$cat['order_position']; ?> | 
                            <i class="fas fa-circle"></i> Status: <span class="<?php echo $cat['status'] == 'active' ? 'status-active' : 'status-inactive'; ?>"><?php echo ucfirst($cat['status']); ?></span>
                        </div>
                    </div>
                    <div class="action-btns">
                        <a href="<?php echo $self_url; ?>?edit_id=<?php echo $cat['id']; ?>&tab=edit" class="action-btn action-edit"><i class="fas fa-edit"></i> Edit</a>
                        <a href="<?php echo $self_url; ?>?toggle_status=<?php echo $cat['status']; ?>&id=<?php echo $cat['id']; ?>" class="action-btn action-toggle" onclick="return confirm('Change status?')"><i class="fas fa-power-off"></i> <?php echo $cat['status'] == 'active' ? 'Disable' : 'Enable'; ?></a>
                        <a href="<?php echo $self_url; ?>?delete_id=<?php echo $cat['id']; ?>" class="action-btn action-delete" onclick="return confirm('Delete this category? This action cannot be undone!')"><i class="fas fa-trash"></i> Delete</a>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <!-- Pagination -->
                <?php if($total_pages > 1): ?>
                <div class="pagination" id="paginationContainer">
                    <?php if($page > 1): ?>
                        <a href="<?php echo $self_url; ?>?page=1&tab=list"><i class="fas fa-angle-double-left"></i></a>
                        <a href="<?php echo $self_url; ?>?page=<?php echo $page-1; ?>&tab=list"><i class="fas fa-angle-left"></i></a>
                    <?php else: ?>
                        <span class="disabled"><i class="fas fa-angle-double-left"></i></span>
                        <span class="disabled"><i class="fas fa-angle-left"></i></span>
                    <?php endif; ?>
                    
                    <?php 
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    if($start_page > 1) {
                        echo '<a href="' . $self_url . '?page=1&tab=list">1</a>';
                        if($start_page > 2) echo '<span class="disabled">...</span>';
                    }
                    for($i = $start_page; $i <= $end_page; $i++):
                    ?>
                        <a href="<?php echo $self_url; ?>?page=<?php echo $i; ?>&tab=list" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                    <?php endfor;
                    if($end_page < $total_pages) {
                        if($end_page < $total_pages - 1) echo '<span class="disabled">...</span>';
                        echo '<a href="' . $self_url . '?page=' . $total_pages . '&tab=list">' . $total_pages . '</a>';
                    }
                    ?>
                    
                    <?php if($page < $total_pages): ?>
                        <a href="<?php echo $self_url; ?>?page=<?php echo $page+1; ?>&tab=list"><i class="fas fa-angle-right"></i></a>
                        <a href="<?php echo $self_url; ?>?page=<?php echo $total_pages; ?>&tab=list"><i class="fas fa-angle-double-right"></i></a>
                    <?php else: ?>
                        <span class="disabled"><i class="fas fa-angle-right"></i></span>
                        <span class="disabled"><i class="fas fa-angle-double-right"></i></span>
                    <?php endif; ?>
                </div>
                <div class="pagination-info">
                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total_categories); ?> of <?php echo $total_categories; ?> categories
                </div>
                <?php endif; ?>
                
            <?php else: ?>
            <div class="info-alert">
                <i class="fas fa-info-circle" style="font-size:24px; display:block; margin-bottom:10px;"></i>
                No featured categories found. Click <strong>"Add New"</strong> to create one.
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Tab: Add Category -->
        <div id="tab-add" style="display: <?php echo $active_tab == 'add' ? 'block' : 'none'; ?>">
            <form method="POST" action="<?php echo $self_url; ?>?tab=add" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Category Name *</label>
                        <input type="text" name="name" required placeholder="e.g., Laptop, AirPods">
                        <span class="help-text">Display name on homepage</span>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-sort-numeric-down"></i> Order Position</label>
                        <input type="number" name="order_position" value="0" placeholder="0 = first">
                        <span class="help-text">Lower number appears first</span>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-link"></i> Custom Link *</label>
                    <input type="text" name="custom_link" required placeholder="e.g., shop.php?category=laptop">
                    <span class="help-text">
                        <i class="fas fa-info-circle"></i> 
                        Examples: shop.php?category=laptop, detail.php?id=5, https://facebook.com/techpinik
                    </span>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-image"></i> Category Image</label>
                        <input type="file" name="image" accept="image/*" onchange="previewImage(this, 'addPreview')">
                        <span class="help-text">JPG, PNG, GIF, WebP (Max 2MB)</span>
                        <div id="addPreview" class="preview-box" style="display: none;">
                            <div class="preview-icon" id="addPreviewIcon"></div>
                            <span style="font-size: 11px; color:rgba(255,255,255,0.7);">Preview</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-toggle-on"></i> Status</label>
                        <select name="status">
                            <option value="active">Active - Show on homepage</option>
                            <option value="inactive">Inactive - Hidden</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" name="add_category" class="btn-submit"><i class="fas fa-save"></i> Add Category</button>
                    <a href="<?php echo $self_url; ?>?tab=list" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                </div>
            </form>
        </div>
        
        <!-- Tab: Edit Category -->
        <?php if($edit_category): ?>
        <div id="tab-edit" style="display: <?php echo $active_tab == 'edit' ? 'block' : 'none'; ?>">
            <form method="POST" action="<?php echo $self_url; ?>?edit_id=<?php echo $edit_category['id']; ?>&tab=edit" enctype="multipart/form-data">
                <input type="hidden" name="category_id" value="<?php echo (int)$edit_category['id']; ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Category Name *</label>
                        <input type="text" name="name" required value="<?php echo htmlspecialchars($edit_category['name']); ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-sort-numeric-down"></i> Order Position</label>
                        <input type="number" name="order_position" value="<?php echo (int)$edit_category['order_position']; ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-link"></i> Custom Link *</label>
                    <input type="text" name="custom_link" required value="<?php echo htmlspecialchars($edit_category['custom_link']); ?>">
                    <span class="help-text">
                        <i class="fas fa-info-circle"></i> 
                        Current: <a href="<?php echo $site_url . ltrim($edit_category['custom_link'], '/'); ?>" target="_blank" rel="noopener" style="color:#ffd166;"><?php echo htmlspecialchars($edit_category['custom_link']); ?></a>
                    </span>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-image"></i> Category Image</label>
                        <?php if(!empty($edit_category['image'])): ?>
                        <div class="current-image">
                            <p>Current Image:</p>
                            <img src="<?php echo $site_url . ltrim($edit_category['image'], '/'); ?>" alt="Current">
                        </div>
                        <?php endif; ?>
                        <input type="file" name="image" accept="image/*" onchange="previewImage(this, 'editPreview')">
                        <span class="help-text">Upload new to replace (leave empty to keep current)</span>
                        <div id="editPreview" class="preview-box" style="display: none;">
                            <div class="preview-icon" id="editPreviewIcon"></div>
                            <span style="font-size: 11px; color:rgba(255,255,255,0.7);">New preview</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-toggle-on"></i> Status</label>
                        <select name="status">
                            <option value="active" <?php echo ($edit_category['status'] == 'active') ? 'selected' : ''; ?>>Active - Show on homepage</option>
                            <option value="inactive" <?php echo ($edit_category['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive - Hidden</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" name="edit_category" class="btn-submit"><i class="fas fa-save"></i> Update Category</button>
                    <a href="<?php echo $self_url; ?>?tab=list" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function previewImage(input, previewId) {
    const previewDiv = document.getElementById(previewId);
    const previewIcon = document.getElementById(previewId + 'Icon');
    
    if(input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewIcon.innerHTML = '<img src="' + e.target.result + '">';
            previewDiv.style.display = 'inline-flex';
        }
        reader.readAsDataURL(input.files[0]);
    } else {
        previewDiv.style.display = 'none';
    }
}

// Auto-remove alerts + clean URL (no page reload)
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        alert.style.transition = 'opacity 0.3s, transform 0.3s';
        alert.style.opacity = '0';
        alert.style.transform = 'translateY(-20px)';
        setTimeout(() => {
            alert.remove();
        }, 300);
    });
    const url = new URL(window.location.href);
    url.searchParams.delete('added');
    url.searchParams.delete('updated');
    url.searchParams.delete('deleted');
    url.searchParams.delete('toggled');
    window.history.replaceState({}, document.title, url.toString());
}, 5000);

// Tab switching (client-side, no reload)
(function() {
    const tabs = document.querySelectorAll('.tab-btn');
    const listTab = document.getElementById('tab-list');
    const addTab = document.getElementById('tab-add');
    const editTab = document.getElementById('tab-edit');
    const addBtn = document.querySelector('.add-btn');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            const href = this.getAttribute('href');
            if(href.includes('tab=list')) {
                if(listTab) listTab.style.display = 'block';
                if(addTab) addTab.style.display = 'none';
                if(editTab) editTab.style.display = 'none';
                if(addBtn) {
                    addBtn.innerHTML = '<i class="fas fa-plus-circle"></i> Add New';
                    addBtn.setAttribute('href', addBtn.getAttribute('href').replace('tab=list', 'tab=add'));
                }
                tabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
            } else if(href.includes('tab=add')) {
                if(listTab) listTab.style.display = 'none';
                if(addTab) addTab.style.display = 'block';
                if(editTab) editTab.style.display = 'none';
                if(addBtn) {
                    addBtn.innerHTML = '<i class="fas fa-list"></i> All Categories';
                    addBtn.setAttribute('href', addBtn.getAttribute('href').replace('tab=add', 'tab=list'));
                }
                tabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
            } else if(href.includes('tab=edit')) {
                if(listTab) listTab.style.display = 'none';
                if(addTab) addTab.style.display = 'none';
                if(editTab) editTab.style.display = 'block';
                tabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
            }
        });
    });
    
    if(addBtn) {
        if(window.location.search.includes('tab=add')) {
            addBtn.innerHTML = '<i class="fas fa-list"></i> All Categories';
            addBtn.setAttribute('href', addBtn.getAttribute('href').replace('tab=add', 'tab=list'));
        }
    }
})();

// ==================== SIDEBAR TOGGLE ====================
(function() {
    var main = document.getElementById('adminMainContent');
    function update() {
        var side = document.getElementById('techSidebar');
        if(side && side.classList.contains('collapsed')) {
            if(main) main.classList.add('collapsed');
        } else {
            if(main) main.classList.remove('collapsed');
        }
    }
    window.addEventListener('sidebarStateChange', update);
    window.addEventListener('sidebarToggle', update);
    document.addEventListener('DOMContentLoaded', update);
    setTimeout(update, 100);
})();
</script>
</body>
</html>