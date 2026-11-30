<?php
// admin/products/detail.php

// ===== সেশন স্টার্ট =====
if (session_status() === PHP_SESSION_NONE) {
    session_name('TECHPINIK_SESSION');
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== সেশন চেক =====
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['redirect_after_login'] = '/admin/products/detail';
    header('Location: ../login.php');
    exit;
}

// ===== কনফিগ লোড =====
$config_file = __DIR__ . '/../../config/config.php';
if (file_exists($config_file)) {
    require_once $config_file;
} else {
    die('Config file not found!');
}

// ===== ডাটাবেস কানেকশন =====
if (!function_exists('getDB')) {
    die('getDB() function not found!');
}
$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$site_url = defined('SITE_URL') ? SITE_URL : '';

// ===== PRODUCT ID =====
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id == 0) {
    header('Location: index.php');
    exit;
}

// ===== PRODUCT ডিটেইলস =====
$product_query = "SELECT p.*, 
    c.name as category_name, 
    sc.name as subcategory_name,
    b.name as brand_name
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN categories sc ON p.subcategory_id = sc.id 
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE p.id = $product_id";

$product_result = $conn->query($product_query);
$product = $product_result->fetch_assoc();

if (!$product) {
    header('Location: index.php');
    exit;
}

// ===== GET EXISTING IMAGES =====
$existing_images = [];
$img_query = $conn->query("SELECT * FROM product_images WHERE product_id = $product_id ORDER BY is_primary DESC, order_position ASC");
if ($img_query) {
    while ($img = $img_query->fetch_assoc()) {
        $existing_images[] = $img;
    }
}

// ===== GET EXISTING VARIATIONS =====
$existing_variations = [];
$var_query = $conn->query("SELECT * FROM product_variations WHERE product_id = $product_id ORDER BY is_default DESC, variation_label ASC");
if ($var_query) {
    while ($var = $var_query->fetch_assoc()) {
        $existing_variations[] = $var;
    }
}

// ===== GET SPECIFICATIONS =====
$specs = [];
if (!empty($product['specifications'])) {
    $specs = json_decode($product['specifications'], true);
    if (!is_array($specs)) $specs = [];
}

// ===== DELETE IMAGE =====
if (isset($_GET['delete_image'])) {
    $img_id = intval($_GET['delete_image']);
    $img_data = $conn->query("SELECT image_path FROM product_images WHERE id = $img_id")->fetch_assoc();
    if ($img_data) {
        $file_path = $_SERVER['DOCUMENT_ROOT'] . $img_data['image_path'];
        if (file_exists($file_path)) unlink($file_path);
        $conn->query("DELETE FROM product_images WHERE id = $img_id");
    }
    header("Location: detail?id=$product_id");
    exit;
}

// ===== SET PRIMARY IMAGE =====
if (isset($_GET['set_primary'])) {
    $img_id = intval($_GET['set_primary']);
    $conn->query("UPDATE product_images SET is_primary = 0 WHERE product_id = $product_id");
    $conn->query("UPDATE product_images SET is_primary = 1 WHERE id = $img_id");
    header("Location: detail?id=$product_id");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Details - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="shortcut icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #00b4d8 0%, #0077b6 25%, #6a4c93 50%, #9d4edd 75%, #00b4d8 100%); background-attachment: fixed; background-size: 200% 200%; animation: bodyGradientShift 15s ease infinite; overflow-x: hidden; }
        @keyframes bodyGradientShift { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
        .main-content { margin-top: 70px; margin-left: 260px; padding: 25px; transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1); min-height: 100vh; }
        .main-content.collapsed { margin-left: 70px; }
        .card { background: rgba(255, 255, 255, 0.08); backdrop-filter: blur(16px); border-radius: 28px; padding: 25px; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15); border: 1px solid rgba(255, 255, 255, 0.12); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .card-header h3 { font-size: 20px; color: #ffffff; display: flex; align-items: center; gap: 10px; margin: 0; }
        .card-header h3 i { color: #ffd166; }
        .btn-back { background: rgba(108,117,125,0.5); color: rgba(255,255,255,0.9); border: 1px solid rgba(255,255,255,0.08); padding: 10px 24px; border-radius: 40px; cursor: pointer; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.3s; }
        .btn-back:hover { background: rgba(108,117,125,0.7); transform: translateY(-2px); color: white; }
        .btn-submit { background: linear-gradient(135deg, #ffd166, #f0a500); color: #1a1a2e; border: none; padding: 12px 30px; border-radius: 40px; cursor: pointer; font-size: 14px; font-weight: 700; text-decoration: none; display: inline-block; transition: 0.3s; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(255,209,102,0.4); }
        .btn-edit-sm { background: rgba(255,193,7,0.75); color: #1a1a2e; border: none; padding: 4px 12px; border-radius: 25px; cursor: pointer; font-size: 11px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; transition: 0.2s; }
        .btn-edit-sm:hover { background: rgba(255,193,7,1); transform: translateY(-2px); }
        .btn-danger-sm { background: rgba(220,53,69,0.75); color: white; border: none; padding: 4px 12px; border-radius: 25px; cursor: pointer; font-size: 11px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; transition: 0.2s; }
        .btn-danger-sm:hover { background: rgba(220,53,69,1); transform: translateY(-2px); }
        .btn-primary-sm { background: rgba(23,162,184,0.75); color: white; border: none; padding: 4px 12px; border-radius: 25px; cursor: pointer; font-size: 11px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; transition: 0.2s; }
        .btn-primary-sm:hover { background: rgba(23,162,184,1); transform: translateY(-2px); }
        
        .tabs { display: flex; gap: 8px; margin-bottom: 25px; flex-wrap: wrap; }
        .tab-btn { padding: 10px 24px; border: none; border-radius: 40px; cursor: pointer; font-size: 13px; font-weight: 600; background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.8); display: inline-flex; align-items: center; gap: 8px; text-decoration: none; transition: 0.3s; border: 1px solid rgba(255,255,255,0.08); }
        .tab-btn:hover { background: rgba(255,255,255,0.18); color: #fff; transform: translateY(-2px); }
        .tab-btn.active { background: linear-gradient(135deg, #ffd166, #f0a500); color: #1a1a2e; box-shadow: 0 4px 15px rgba(255,209,102,0.3); border-color: transparent; }
        .tab-content { display: none; animation: fadeIn 0.3s ease; }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        .info-row { display: flex; padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.06); }
        .info-label { width: 150px; font-weight: 600; color: rgba(255,255,255,0.6); flex-shrink: 0; }
        .info-value { flex: 1; color: rgba(255,255,255,0.9); }
        .info-value strong { color: #ffffff; }
        .info-value .price { color: #ffd166; font-size: 20px; font-weight: 700; }
        
        .status-badge { padding: 4px 14px; border-radius: 20px; font-size: 11px; display: inline-block; font-weight: 600; text-transform: capitalize; }
        .status-active { background: rgba(40,167,69,0.2); color: #90EE90; }
        .status-inactive { background: rgba(220,53,69,0.2); color: #ff9999; }
        .section-badge { display: inline-block; padding: 2px 10px; border-radius: 12px; font-size: 10px; font-weight: 600; margin: 2px; }
        .badge-new { background: rgba(40,167,69,0.2); color: #90EE90; }
        .badge-hot { background: rgba(255,193,7,0.2); color: #ffd166; }
        .badge-accessory { background: rgba(23,162,184,0.2); color: #7ec8e0; }
        .badge-free-delivery { background: rgba(0,206,209,0.2); color: #20c4c6; }
        .badge-stock-out { background: rgba(220,53,69,0.2); color: #ff6b6b; }
        
        .image-gallery { display: flex; flex-wrap: wrap; gap: 15px; margin-top: 20px; }
        .image-item { position: relative; width: 130px; border: 1px solid rgba(255,255,255,0.12); border-radius: 12px; padding: 5px; background: rgba(255,255,255,0.05); transition: 0.3s; }
        .image-item:hover { border-color: #ffd166; transform: scale(1.02); }
        .image-item img { width: 100%; height: 100px; object-fit: cover; border-radius: 8px; cursor: pointer; }
        .image-item .badge { position: absolute; top: -8px; right: -8px; background: linear-gradient(135deg, #28a745, #1e7e34); color: white; font-size: 10px; padding: 2px 10px; border-radius: 20px; font-weight: 600; }
        .image-actions { display: flex; justify-content: center; gap: 5px; margin-top: 8px; flex-wrap: wrap; }
        
        .var-item { display: inline-block; background: rgba(255,255,255,0.05); padding: 8px 15px; border-radius: 12px; margin: 5px; border: 1px solid rgba(255,255,255,0.08); }
        .var-color { display: inline-block; width: 20px; height: 20px; border-radius: 50%; border: 1px solid rgba(255,255,255,0.2); vertical-align: middle; margin-right: 5px; }
        .var-default { background: rgba(40,167,69,0.2); color: #90EE90; font-size: 9px; padding: 1px 8px; border-radius: 10px; margin-left: 5px; }
        .var-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: 600; margin-left: 5px; }
        .var-badge-color { background: rgba(255,193,7,0.2); color: #ffd166; }
        .var-badge-size { background: rgba(40,167,69,0.2); color: #90EE90; }
        .var-badge-combo { background: rgba(23,162,184,0.2); color: #7ec8e0; }
        .var-badge-type { background: rgba(255,107,107,0.2); color: #ff6b6b; }
        .var-badge-material { background: rgba(0,206,209,0.2); color: #20c4c6; }
        .var-badge-style { background: rgba(156,39,176,0.2); color: #ce93d8; }
        .var-badge-capacity { background: rgba(255,152,0,0.2); color: #ffb74d; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 1001; align-items: center; justify-content: center; padding: 20px; }
        .modal-content { max-width: 80%; max-height: 80%; position: relative; }
        .modal-content img { width: 100%; height: auto; border-radius: 12px; max-height: 80vh; object-fit: contain; }
        .modal-close { position: absolute; top: -40px; right: -40px; font-size: 40px; color: white; cursor: pointer; transition: 0.3s; }
        .modal-close:hover { transform: rotate(90deg); }
        
        .section-title { color: #ffd166; font-size: 18px; margin: 25px 0 15px 0; padding-bottom: 10px; border-bottom: 2px solid rgba(255,209,102,0.3); display: inline-block; }
        .section-title i { margin-right: 8px; }
        
        .variation-attr-list { margin-top: 5px; font-size: 12px; color: rgba(255,255,255,0.5); }
        .variation-attr-list span { display: inline-block; background: rgba(255,255,255,0.05); padding: 2px 8px; border-radius: 4px; margin: 2px 4px 2px 0; }
        .variation-attr-list .attr-key { color: #ffd166; }
        .variation-attr-list .attr-val { color: rgba(255,255,255,0.7); }
        
        @media (max-width: 992px) { .main-content { margin-left: 0 !important; padding: 15px; } .info-row { flex-direction: column; } .info-label { width: 100%; margin-bottom: 5px; } }
        @media (max-width: 768px) { .card { padding: 18px; } .image-item { width: 100px; } .image-item img { height: 80px; } }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../includes/sidebar.php';?>
<?php include __DIR__ . '/../../includes/topbar.php';?>

<div class="main-content" id="adminMainContent">
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-eye"></i> Product Details</h3>
            <a href="index" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Products</a>
        </div>
        
        <div class="tabs">
            <a href="index" class="tab-btn"><i class="fas fa-list"></i> Product List</a>
            <a href="add" class="tab-btn"><i class="fas fa-plus-circle"></i> Add Product</a>
            <a href="edit?id=<?php echo $product_id; ?>" class="tab-btn"><i class="fas fa-edit"></i> Edit Product</a>
            <a href="detail?id=<?php echo $product_id; ?>" class="tab-btn active"><i class="fas fa-eye"></i> View Product</a>
        </div>
        
        <div id="tab-detail" class="tab-content active">
            
            <!-- ===== PRODUCT INFORMATION ===== -->
            <div style="margin-top: 20px;">
                <div class="info-row">
                    <div class="info-label">Product ID:</div>
                    <div class="info-value"><strong>#<?php echo $product['id']; ?></strong></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Product Code:</div>
                    <div class="info-value"><strong><?php echo !empty($product['product_code']) ? htmlspecialchars($product['product_code']) : 'N/A'; ?></strong></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Product Name:</div>
                    <div class="info-value"><strong><?php echo htmlspecialchars($product['name']); ?></strong></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Price:</div>
                    <div class="info-value">
                        <span class="price">৳<?php echo number_format($product['price'], 2); ?></span>
                        <?php if (!empty($product['compare_price']) && $product['compare_price'] > 0): ?>
                            <span style="text-decoration:line-through; color:rgba(255,255,255,0.4); margin-left:10px; font-size:14px;">৳<?php echo number_format($product['compare_price'], 2); ?></span>
                            <?php if ($product['discount_percent'] > 0): ?>
                                <span style="color:#28a745; margin-left:10px; font-size:13px;">(<?php echo $product['discount_percent']; ?>% off)</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-label">Category:</div>
                    <div class="info-value">
                        <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                        <?php if (!empty($product['subcategory_name'])): ?> 
                            <i class="fas fa-chevron-right" style="font-size:10px; margin:0 5px; opacity:0.4;"></i> 
                            <?php echo htmlspecialchars($product['subcategory_name']); ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-label">Brand:</div>
                    <div class="info-value"><?php echo !empty($product['brand_name']) ? htmlspecialchars($product['brand_name']) : 'N/A'; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Stock:</div>
                    <div class="info-value">
                        <strong><?php echo $product['stock'] ?? 0; ?></strong> items
                        <?php if (($product['stock'] ?? 0) <= 0): ?>
                            <span class="badge-stock-out" style="padding:2px 10px; border-radius:12px; font-size:10px; font-weight:600; margin-left:8px;"><i class="fas fa-ban"></i> Out of Stock</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-label">Status:</div>
                    <div class="info-value">
                        <span class="status-badge <?php echo ($product['status'] ?? 'active') == 'active' ? 'status-active' : 'status-inactive'; ?>">
                            <?php echo ucfirst($product['status'] ?? 'Active'); ?>
                        </span>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-label">Sections:</div>
                    <div class="info-value">
                        <?php if ($product['show_in_new_arrivals']): ?><span class="section-badge badge-new">New Arrivals</span><?php endif; ?>
                        <?php if ($product['show_in_hot_offers']): ?><span class="section-badge badge-hot">Hot Offers</span><?php endif; ?>
                        <?php if ($product['show_in_accessories']): ?><span class="section-badge badge-accessory">Accessories</span><?php endif; ?>
                        <?php if ($product['free_delivery']): ?><span class="section-badge badge-free-delivery"><i class="fas fa-truck"></i> Free Delivery</span><?php endif; ?>
                        <?php if (!$product['show_in_new_arrivals'] && !$product['show_in_hot_offers'] && !$product['show_in_accessories'] && !$product['free_delivery']): ?>
                            <span style="color:rgba(255,255,255,0.3);">None</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!empty($product['description'])): ?>
                <div class="info-row" style="border-bottom: none;">
                    <div class="info-label">Description:</div>
                    <div class="info-value"><?php echo nl2br(htmlspecialchars($product['description'])); ?></div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- ===== SPECIFICATIONS ===== -->
            <?php if (!empty($specs)): ?>
            <div style="margin-top: 25px;">
                <h4 class="section-title"><i class="fas fa-list-ul"></i> Specifications</h4>
                <?php foreach ($specs as $key => $value): ?>
                <div class="info-row" style="border-bottom: 1px solid rgba(255,255,255,0.06);">
                    <div class="info-label"><?php echo htmlspecialchars($key); ?>:</div>
                    <div class="info-value"><?php echo htmlspecialchars($value); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <!-- ===== VARIATIONS (UPDATED WITH TYPE) ===== -->
            <?php if (!empty($existing_variations)): ?>
            <div style="margin-top: 25px;">
                <h4 class="section-title"><i class="fas fa-layer-group"></i> Product Variations</h4>
                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                    <?php foreach ($existing_variations as $var): 
                        $var_type = $var['variation_type'] ?? 'color';
                        $var_label = $var['variation_label'] ?? $var['color_name'] ?? 'Variation';
                        $var_attrs = $var['variation_attributes'] ? json_decode($var['variation_attributes'], true) : [];
                        
                        $badge_class = 'var-badge-color';
                        if ($var_type == 'size') $badge_class = 'var-badge-size';
                        elseif ($var_type == 'combo') $badge_class = 'var-badge-combo';
                        elseif ($var_type == 'type') $badge_class = 'var-badge-type';
                        elseif ($var_type == 'material') $badge_class = 'var-badge-material';
                        elseif ($var_type == 'style') $badge_class = 'var-badge-style';
                        elseif ($var_type == 'capacity') $badge_class = 'var-badge-capacity';
                        
                        $var_icon = 'tag';
                        if ($var_type == 'color') $var_icon = 'palette';
                        elseif ($var_type == 'size') $var_icon = 'ruler';
                        elseif ($var_type == 'combo') $var_icon = 'layer-group';
                        elseif ($var_type == 'type') $var_icon = 'tags';
                        elseif ($var_type == 'material') $var_icon = 'cube';
                        elseif ($var_type == 'style') $var_icon = 'paint-brush';
                        elseif ($var_type == 'capacity') $var_icon = 'hdd';
                    ?>
                    <div class="var-item" style="min-width:150px;">
                        <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                            <?php if (!empty($var['color_code'])): ?>
                                <span class="var-color" style="background-color: <?php echo htmlspecialchars($var['color_code']); ?>;"></span>
                            <?php endif; ?>
                            <span class="var-badge <?php echo $badge_class; ?>">
                                <i class="fas fa-<?php echo $var_icon; ?>"></i> <?php echo ucfirst($var_type); ?>
                            </span>
                            <strong><?php echo htmlspecialchars($var_label); ?></strong>
                            <?php if ($var['is_default']): ?>
                                <span class="var-default"><i class="fas fa-check"></i> Default</span>
                            <?php endif; ?>
                        </div>
                        <div style="margin-top:4px; font-size:12px; color:rgba(255,255,255,0.6);">
                            <?php if ($var['variation_value']): ?>
                                <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($var['variation_value']); ?></span>
                            <?php endif; ?>
                            <?php if ($var['additional_price'] > 0): ?>
                                <span style="color:#ffd166; margin-left:8px;">+৳<?php echo number_format($var['additional_price'], 2); ?></span>
                            <?php endif; ?>
                            <span style="margin-left:8px;">Stock: <?php echo $var['stock']; ?></span>
                        </div>
                        <?php if (!empty($var_attrs)): ?>
                        <div class="variation-attr-list">
                            <?php foreach ($var_attrs as $attr_key => $attr_val): ?>
                                <span><span class="attr-key"><?php echo htmlspecialchars($attr_key); ?>:</span> <span class="attr-val"><?php echo htmlspecialchars($attr_val); ?></span></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($var['color_image'])): ?>
                            <div style="margin-top:4px;">
                                <a href="<?php echo rtrim($site_url, '/') . '/' . ltrim($var['color_image'], '/'); ?>" target="_blank" style="color:#20c4c6; font-size:11px;"><i class="fas fa-image"></i> View Image</a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- ===== PRODUCT IMAGES ===== -->
            <div style="margin-top: 25px;">
                <h4 class="section-title" style="border-bottom-color: rgba(40, 167, 69, 0.5);"><i class="fas fa-images"></i> Product Images</h4>
                <div style="margin-bottom:15px;">
                    <a href="edit?id=<?php echo $product_id; ?>" class="btn-back" style="background: rgba(40,167,69,0.7); color: white; padding: 6px 18px; font-size:12px;">
                        <i class="fas fa-plus"></i> Add More Images
                    </a>
                </div>
                <div class="image-gallery">
                    <?php if (!empty($existing_images)): ?>
                        <?php foreach ($existing_images as $img): ?>
                        <div class="image-item">
                            <?php if ($img['is_primary']): ?>
                                <div class="badge"><i class="fas fa-star"></i> Primary</div>
                            <?php endif; ?>
                            <img src="<?php echo rtrim($site_url, '/') . '/' . ltrim($img['image_path'], '/'); ?>" alt="Product Image" onclick="openModal('<?php echo rtrim($site_url, '/') . '/' . ltrim($img['image_path'], '/'); ?>')">
                            <div class="image-actions">
                                <?php if (!$img['is_primary']): ?>
                                    <a href="detail?id=<?php echo $product_id; ?>&set_primary=<?php echo $img['id']; ?>" class="btn-primary-sm"><i class="fas fa-star"></i> Primary</a>
                                <?php endif; ?>
                                <a href="detail?id=<?php echo $product_id; ?>&delete_image=<?php echo $img['id']; ?>" class="btn-danger-sm" onclick="return confirm('Delete this image?')"><i class="fas fa-trash"></i> Delete</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="padding:40px; text-align:center; color:rgba(255,255,255,0.3); width:100%;">
                            <i class="fas fa-image" style="font-size:32px; display:block; margin-bottom:10px;"></i>
                            No images uploaded. Click "Add More Images" to upload.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div style="margin-top: 30px; text-align: right;">
                <a href="edit?id=<?php echo $product_id; ?>" class="btn-submit"><i class="fas fa-edit"></i> Edit Product</a>
            </div>
        </div>
    </div>
</div>

<!-- ===== IMAGE MODAL ===== -->
<div id="imageModal" class="modal" onclick="closeModal()">
    <span class="modal-close">&times;</span>
    <div class="modal-content">
        <img id="modalImage" src="">
    </div>
</div>

<script>
// ===== IMAGE MODAL =====
function openModal(imgSrc) {
    document.getElementById('modalImage').src = imgSrc;
    document.getElementById('imageModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closeModal() {
    document.getElementById('imageModal').style.display = 'none';
    document.body.style.overflow = '';
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});

// ===== SIDEBAR TOGGLE =====
(function() {
    var sidebar = document.getElementById('techSidebar');
    var mainContent = document.getElementById('adminMainContent');
    function updateLayout() {
        if (sidebar && sidebar.classList.contains('collapsed')) {
            mainContent.classList.add('collapsed');
        } else {
            mainContent.classList.remove('collapsed');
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