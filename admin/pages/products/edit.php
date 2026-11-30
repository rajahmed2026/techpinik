<?php
// admin/pages/products/edit.php

if (session_status() === PHP_SESSION_NONE) {
    session_name('TECHPINIK_SESSION');
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['admin_id'])) {
    $_SESSION['redirect_after_login'] = '/admin/products/edit';
    header('Location: ../../../login.php');
    exit;
}

$config_file = dirname(dirname(dirname(__DIR__))) . '/config/config.php';
if (file_exists($config_file)) { require_once $config_file; }
$conn = getDB();
$site_url = defined('SITE_URL') ? SITE_URL : '';

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($product_id == 0) { header('Location: /admin/products'); exit; }

// ===== FETCH DATA =====
$product_query = "SELECT p.*, c.name as category_name, sc.name as subcategory_name, b.name as brand_name
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN categories sc ON p.subcategory_id = sc.id 
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE p.id = $product_id";
$product = $conn->query($product_query)->fetch_assoc();
if (!$product) { header('Location: /admin/products'); exit; }

$categories = $conn->query("SELECT * FROM categories WHERE (parent_id = 0 OR parent_id IS NULL) AND status = 'active' AND name NOT IN ('About', 'Contact', 'Shop') ORDER BY name");
$brands = $conn->query("SELECT * FROM brands WHERE status = 'active' ORDER BY name");

$subcategories = [];
if ($product['category_id'] > 0) {
    $sub_query = $conn->query("SELECT * FROM categories WHERE parent_id = {$product['category_id']} AND status = 'active' ORDER BY name");
    if ($sub_query) { while ($row = $sub_query->fetch_assoc()) { $subcategories[] = $row; } }
}

$variation_types = [
    'color' => 'Color (রং)', 'size' => 'Size (সাইজ)', 'combo' => 'Combo (কম্বো)',
    'type' => 'Type (টাইপ)', 'material' => 'Material (মেটেরিয়াল)', 'style' => 'Style (স্টাইল)', 'capacity' => 'Capacity (ধারণক্ষমতা)'
];

$existing_images = [];
$img_query = $conn->query("SELECT * FROM product_images WHERE product_id = $product_id ORDER BY is_primary DESC, order_position ASC");
if ($img_query) { while ($img = $img_query->fetch_assoc()) { $existing_images[] = $img; } }

$existing_variations = [];
$var_query = $conn->query("SELECT * FROM product_variations WHERE product_id = $product_id ORDER BY is_default DESC, variation_label ASC");
if ($var_query) { while ($var = $var_query->fetch_assoc()) { $existing_variations[] = $var; } }

// Get current primary image id
$current_primary_id = 0;
foreach ($existing_images as $img) {
    if ($img['is_primary']) { $current_primary_id = $img['id']; break; }
}
if ($current_primary_id == 0 && !empty($existing_images)) {
    $current_primary_id = $existing_images[0]['id'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.9.0/dist/summernote-lite.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.9.0/dist/summernote-lite.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f4f7f6; color: #2c3e50; overflow-x: hidden; }
        .main-content { margin-top: 70px; margin-left: 260px; padding: 30px; transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1); min-height: 100vh; }
        .main-content.collapsed { margin-left: 70px; }
        .card { background: #ffffff; border-radius: 16px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid #eaeaea; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px; border-bottom: 1px solid #f0f0f0; padding-bottom: 20px; }
        .card-header h3 { font-size: 22px; font-weight: 700; color: #1a1a2e; display: flex; align-items: center; gap: 12px; margin: 0; }
        .card-header h3 i { color: #ff9f43; background: #fff3e0; padding: 10px; border-radius: 10px; }
        .btn-back { background: #f1f2f6; color: #57606f; border: 1px solid #dfe4ea; padding: 10px 24px; border-radius: 10px; cursor: pointer; font-size: 14px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: all 0.3s ease; }
        .btn-back:hover { background: #eccc68; color: #fff; border-color: #eccc68; transform: translateY(-2px); }
        .btn-submit { background: linear-gradient(135deg, #ff9f43, #ee5253); color: #ffffff; border: none; padding: 14px 32px; border-radius: 10px; cursor: pointer; font-size: 15px; font-weight: 700; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(238, 82, 83, 0.3); }
        .btn-submit:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(238, 82, 83, 0.4); }
        .btn-submit:disabled { opacity: 0.6; cursor: not-allowed; transform: none !important; }
        .btn-cancel { background: #f1f2f6; color: #57606f; border: 1px solid #dfe4ea; padding: 14px 32px; border-radius: 10px; cursor: pointer; font-size: 15px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.3s ease; }
        .btn-cancel:hover { background: #dfe4ea; color: #2f3542; transform: translateY(-2px); }
        .btn-remove { background: #ffeaea; color: #ff4757; border: 1px solid #ffcccc; padding: 8px 18px; border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 600; transition: all 0.3s ease; }
        .btn-remove:hover { background: #ffcccc; transform: translateY(-2px); }
        .btn-add-variation { background: #e3f9e5; color: #2ed573; border: 1px solid #c8e6c9; padding: 10px 24px; border-radius: 10px; cursor: pointer; font-size: 14px; font-weight: 600; margin-top: 10px; transition: all 0.3s ease; }
        .btn-add-variation:hover { background: #c8e6c9; transform: translateY(-2px); }
        .add-spec-btn { background: #e3f9e5; color: #2ed573; border: 1px solid #c8e6c9; border-radius: 10px; padding: 10px 24px; cursor: pointer; font-size: 14px; font-weight: 600; transition: all 0.3s ease; }
        .add-spec-btn:hover { background: #c8e6c9; transform: translateY(-2px); }
        .alert { padding: 16px 24px; border-radius: 12px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; font-weight: 500; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .alert-success { background: #e3f9e5; color: #1e7e34; border-left: 5px solid #2ed573; }
        .alert-error { background: #ffeaea; color: #c0392b; border-left: 5px solid #ff4757; }
        .alert-close { background: none; border: none; font-size: 22px; cursor: pointer; color: inherit; opacity: 0.6; transition: 0.3s; }
        .alert-close:hover { opacity: 1; }
        .tabs { display: flex; gap: 10px; margin-bottom: 30px; flex-wrap: wrap; background: #f8f9fa; padding: 8px; border-radius: 12px; width: fit-content; }
        .tab-btn { padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; background: transparent; color: #747d8c; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; transition: all 0.3s ease; }
        .tab-btn:hover { color: #2f3542; background: #eaeaea; }
        .tab-btn.active { background: #ffffff; color: #ff9f43; box-shadow: 0 4px 10px rgba(0,0,0,0.08); }
        .form-group { margin-bottom: 24px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px; color: #2f3542; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 14px 18px; border: 1.5px solid #dfe4ea; border-radius: 10px; font-size: 15px; background: #f8f9fa; color: #2f3542; transition: all 0.3s ease; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #ff9f43; background: #ffffff; box-shadow: 0 0 0 4px rgba(255, 159, 67, 0.1); }
        .form-group select option { background: #ffffff; color: #2f3542; }
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; }
        .free-delivery-wrapper { display: flex; align-items: center; gap: 12px; padding: 14px 18px; background: #e0f7fa; border-radius: 10px; border: 1.5px solid #b2ebf2; margin-top: 5px; cursor: pointer; }
        .free-delivery-wrapper input[type="checkbox"] { width: 20px; height: 20px; cursor: pointer; accent-color: #00bcd4; }
        .free-delivery-wrapper label { color: #00838f !important; font-weight: 600 !important; margin: 0 !important; cursor: pointer; }
        .note-editor.note-frame { border-radius: 10px !important; border: 1.5px solid #dfe4ea !important; background: #f8f9fa !important; }
        .note-toolbar { background: #ffffff !important; border-bottom: 1px solid #dfe4ea !important; border-radius: 10px 10px 0 0 !important; }
        .note-editable { min-height: 300px !important; border-radius: 0 0 10px 10px !important; color: #2f3542 !important; background: #ffffff !important; font-size: 15px; }
        .spec-row { display: flex; gap: 12px; margin-bottom: 12px; align-items: center; }
        .spec-row input { flex: 1; margin-bottom: 0; }
        .spec-row .spec-remove { background: #ffeaea; color: #ff4757; border: none; border-radius: 8px; width: 42px; height: 42px; cursor: pointer; font-size: 20px; transition: 0.3s; display: flex; align-items: center; justify-content: center; }
        .spec-row .spec-remove:hover { background: #ffcccc; }
        .gallery-container, .upload-preview-container { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 15px; }
        .gallery-item, .upload-preview-item { position: relative; width: 130px; height: 130px; border: 2px solid #dfe4ea; border-radius: 12px; overflow: hidden; background: #f8f9fa; transition: 0.3s; }
        .gallery-item:hover, .upload-preview-item:hover { border-color: #ff9f43; transform: scale(1.03); }
        .gallery-item img, .upload-preview-item img { width: 100%; height: 100%; object-fit: cover; }
        .gallery-item .remove-img { position: absolute; top: 6px; right: 6px; background: #ff4757; color: white; border: none; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 14px; transition: 0.2s; box-shadow: 0 2px 5px rgba(0,0,0,0.2); z-index: 2; }
        .gallery-item .remove-img:hover { background: #ee5253; transform: scale(1.1); }
        .gallery-item .primary-badge { position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(135deg, #2ed573, #1e7e34); color: white; font-size: 11px; padding: 6px 10px; font-weight: 700; text-align: center; }
        .gallery-item .primary-radio { position: absolute; bottom: 0; left: 0; right: 0; background: rgba(0,0,0,0.75); color: white; font-size: 11px; padding: 6px 10px; cursor: pointer; font-weight: 600; text-align: center; transition: 0.2s; }
        .gallery-item .primary-radio:hover { background: #ff9f43; }
        .upload-preview-item .preview-remove { position: absolute; top: 6px; right: 6px; background: #ff4757; color: white; border: none; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 14px; box-shadow: 0 2px 5px rgba(0,0,0,0.2); z-index: 2; }
        .image-upload-wrapper { margin-top: 15px; padding: 30px 20px; border: 2px dashed #dfe4ea; border-radius: 12px; text-align: center; cursor: pointer; transition: 0.3s; background: #f8f9fa; }
        .image-upload-wrapper:hover { border-color: #ff9f43; background: #fffdfa; }
        .image-upload-wrapper input[type="file"] { display: none; }
        .variation-item { background: #ffffff; padding: 24px; border-radius: 12px; margin-bottom: 24px; border: 1px solid #dfe4ea; box-shadow: 0 4px 10px rgba(0,0,0,0.02); }
        .variation-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px dashed #dfe4ea; padding-bottom: 15px; }
        .variation-header .var-label-badge { display: inline-block; padding: 5px 16px; border-radius: 8px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .var-badge-color { background: #fff3e0; color: #e67e22; }
        .var-badge-size { background: #e3f9e5; color: #2ed573; }
        .var-badge-combo { background: #e3f2fd; color: #1e90ff; }
        .var-badge-type { background: #ffeaea; color: #ff4757; }
        .var-badge-material { background: #e0f7fa; color: #00bcd4; }
        .var-badge-style { background: #f3e5f5; color: #9b59b6; }
        .var-badge-capacity { background: #fff8e1; color: #f1c40f; }
        .var-badge-default { background: #2ed573; color: #ffffff; }
        .variation-image-preview { display: flex; align-items: center; gap: 12px; margin-top: 10px; }
        .variation-image-preview img { max-width: 70px; max-height: 70px; border-radius: 8px; border: 1px solid #dfe4ea; object-fit: cover; }
        .variation-image-preview .remove-var-img { background: #ffeaea; color: #ff4757; border: 1px solid #ffcccc; border-radius: 50%; width: 24px; height: 24px; cursor: pointer; font-size: 14px; display: flex; align-items: center; justify-content: center; }
        .variation-attributes-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 10px; }
        .variation-attributes-row input { padding: 10px 14px; border-radius: 8px; border: 1.5px solid #dfe4ea; background: #f8f9fa; color: #2f3542; font-size: 13px; }
        .add-attr-btn { background: #f1f2f6; color: #57606f; border: 1px solid #dfe4ea; border-radius: 8px; padding: 6px 14px; cursor: pointer; font-size: 12px; margin-top: 8px; transition: 0.3s; }
        .add-attr-btn:hover { background: #dfe4ea; color: #2f3542; }
        .variations-section-title { color: #1a1a2e; font-size: 20px; font-weight: 700; margin: 35px 0 20px 0; padding-bottom: 12px; border-bottom: 2px solid #f1f2f6; display: block; }
        .no-images-message { color: #a4b0be; padding: 30px; text-align: center; width: 100%; font-weight: 500; }
        @media (max-width: 992px) { .main-content { margin-left: 0 !important; padding: 20px; } .form-row { grid-template-columns: 1fr; } }
        @media (max-width: 768px) { .card { padding: 20px; } .card-header { flex-direction: column; align-items: flex-start; } .tabs { width: 100%; overflow-x: auto; } .tab-btn { white-space: nowrap; } }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../includes/sidebar.php';?>
<?php include __DIR__ . '/../../includes/topbar.php';?>

<div class="main-content" id="adminMainContent">
    
    <div id="alertContainer"></div>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-edit"></i> Edit Product</h3>
            <a href="/admin/products" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Products</a>
        </div>
        
        <div class="tabs">
            <a href="/admin/products" class="tab-btn"><i class="fas fa-list"></i> Product List</a>
            <a href="/admin/products/add" class="tab-btn"><i class="fas fa-plus-circle"></i> Add Product</a>
            <a href="/admin/products/edit?id=<?php echo $product_id; ?>" class="tab-btn active"><i class="fas fa-edit"></i> Edit Product</a>
            <a href="/admin/products/detail?id=<?php echo $product_id; ?>" class="tab-btn"><i class="fas fa-eye"></i> View Product</a>
        </div>
        
        <form method="POST" action="" id="productForm" enctype="multipart/form-data">
            <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
            
            <!-- ⚡ PRIMARY IMAGE ID (CRITICAL) ⚡ -->
            <input type="hidden" name="primary_image_id" id="primaryImageId" value="<?php echo $current_primary_id; ?>">
            
            <!-- ⚡ DELETED IMAGES CONTAINER ⚡ -->
            <div id="deletedImagesContainer"></div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Product Code</label>
                    <input type="text" name="product_code" value="<?php echo htmlspecialchars($product['product_code'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Product Name *</label>
                    <input type="text" name="name" required value="<?php echo htmlspecialchars($product['name']); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Price (৳) *</label>
                    <input type="number" name="price" step="0.01" required value="<?php echo $product['price']; ?>">
                </div>
                <div class="form-group">
                    <label>Compare Price</label>
                    <input type="number" name="compare_price" step="0.01" value="<?php echo $product['compare_price']; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Discount %</label>
                    <input type="number" name="discount_percent" value="<?php echo $product['discount_percent'] ?? 0; ?>">
                </div>
                <div class="form-group">
                    <label>Stock</label>
                    <input type="number" name="stock" value="<?php echo $product['stock'] ?? 0; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" id="category_id" required onchange="loadSubcategories(this.value)">
                        <option value="">Select Category</option>
                        <?php 
                        $categories->data_seek(0);
                        while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($product['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Subcategory</label>
                    <select name="subcategory_id" id="subcategory_id">
                        <option value="0">-- Select Subcategory --</option>
                        <?php foreach ($subcategories as $subcat): ?>
                        <option value="<?php echo $subcat['id']; ?>" <?php echo ($product['subcategory_id'] == $subcat['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($subcat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Brand</label>
                    <select name="brand_id">
                        <option value="">-- Select Brand --</option>
                        <?php 
                        $brands->data_seek(0);
                        while ($brand = $brands->fetch_assoc()): ?>
                        <option value="<?php echo $brand['id']; ?>" <?php echo ($product['brand_id'] == $brand['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($brand['name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active" <?php echo ($product['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($product['status'] ?? 'active') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Show in Sections</label>
                    <div style="display: flex; gap: 20px; margin-top: 15px; flex-wrap: wrap;">
                        <label style="color:#2f3542; display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:500;">
                            <input type="checkbox" name="show_in_new_arrivals" value="1" <?php echo $product['show_in_new_arrivals'] ? 'checked' : ''; ?> style="width:18px; height:18px; accent-color:#ff9f43;"> New Arrivals
                        </label>
                        <label style="color:#2f3542; display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:500;">
                            <input type="checkbox" name="show_in_hot_offers" value="1" <?php echo $product['show_in_hot_offers'] ? 'checked' : ''; ?> style="width:18px; height:18px; accent-color:#ff9f43;"> Hot Offers
                        </label>
                        <label style="color:#2f3542; display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:500;">
                            <input type="checkbox" name="show_in_accessories" value="1" <?php echo $product['show_in_accessories'] ? 'checked' : ''; ?> style="width:18px; height:18px; accent-color:#ff9f43;"> Accessories
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <label>Delivery Option</label>
                    <div class="free-delivery-wrapper">
                        <input type="checkbox" name="free_delivery" value="1" id="free_delivery" <?php echo $product['free_delivery'] ? 'checked' : ''; ?>>
                        <label for="free_delivery">Free Delivery for this product</label>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label>Description</label>
                <textarea id="summernote" name="description"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Specifications</label>
                <div id="specs-container">
                    <?php 
                    $specs = [];
                    if (!empty($product['specifications'])) {
                        $specs = json_decode($product['specifications'], true);
                        if (!is_array($specs)) $specs = [];
                    }
                    if (empty($specs)):
                    ?>
                    <div class="spec-row">
                        <input type="text" name="spec_keys[]" placeholder="Specification Name" style="flex:1;">
                        <input type="text" name="spec_values[]" placeholder="Value" style="flex:2;">
                        <button type="button" class="spec-remove" onclick="this.parentElement.remove()">×</button>
                    </div>
                    <?php else: ?>
                        <?php foreach ($specs as $key => $value): ?>
                        <div class="spec-row">
                            <input type="text" name="spec_keys[]" value="<?php echo htmlspecialchars($key); ?>" style="flex:1;">
                            <input type="text" name="spec_values[]" value="<?php echo htmlspecialchars($value); ?>" style="flex:2;">
                            <button type="button" class="spec-remove" onclick="this.parentElement.remove()">×</button>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" class="add-spec-btn" onclick="addSpecRow()"><i class="fas fa-plus"></i> Add More</button>
                <input type="hidden" name="specifications_json" id="specifications_json">
            </div>
            
            <h4 class="variations-section-title"><i class="fas fa-layer-group"></i> Product Variations</h4>
            <div id="variations-container">
                <?php if (!empty($existing_variations)): ?>
                    <?php foreach ($existing_variations as $var): 
                        $var_type = $var['variation_type'] ?? 'color';
                        $var_attrs = $var['variation_attributes'] ? json_decode($var['variation_attributes'], true) : [];
                    ?>
                    <div class="variation-item" data-id="<?php echo $var['id']; ?>">
                        <div class="variation-header">
                            <span class="var-label-badge var-badge-<?php echo $var_type; ?>"><?php echo ucfirst($var_type); ?></span>
                            <button type="button" class="btn-remove" onclick="removeVariation(this)"><i class="fas fa-trash"></i> Remove</button>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Type</label>
                                <select name="var_type[]" class="var-type-select" onchange="updateVariationBadge(this)">
                                    <?php foreach ($variation_types as $key => $label): ?>
                                    <option value="<?php echo $key; ?>" <?php echo $var_type == $key ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Label *</label>
                                <input type="text" name="var_label[]" value="<?php echo htmlspecialchars($var['variation_label'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Value</label>
                                <input type="text" name="var_value[]" value="<?php echo htmlspecialchars($var['variation_value'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Color Code</label>
                                <input type="text" name="var_color_code[]" value="<?php echo htmlspecialchars($var['color_code'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Additional Price (৳)</label>
                                <input type="number" name="var_additional_price[]" value="<?php echo $var['additional_price']; ?>">
                            </div>
                            <div class="form-group">
                                <label>Stock</label>
                                <input type="number" name="var_stock[]" value="<?php echo $var['stock']; ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Image</label>
                            <?php if ($var['color_image']): ?>
                            <div class="variation-image-preview">
                                <img src="<?php echo rtrim($site_url, '/') . '/' . ltrim($var['color_image'], '/'); ?>">
                            </div>
                            <?php endif; ?>
                            <input type="hidden" name="var_existing_image[]" value="<?php echo htmlspecialchars($var['color_image'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label style="color:#2f3542; display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:500; margin:0;">
                                <input type="checkbox" name="var_is_default[]" value="1" <?php echo $var['is_default'] ? 'checked' : ''; ?> style="width:18px; height:18px; accent-color:#2ed573;"> Set as Default
                            </label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button type="button" class="btn-add-variation" onclick="addVariation()"><i class="fas fa-plus"></i> Add Variation</button>
            
            <div style="margin-top: 40px;">
                <h4 class="variations-section-title"><i class="fas fa-images"></i> Product Images</h4>
                
                <p style="color:#747d8c; font-size:13px; margin-bottom:15px;">
                    <i class="fas fa-info-circle"></i> <strong>Set Primary</strong> ক্লিক করে যেকোনো ছবিকে Primary বানান। <strong>×</strong> ক্লিক করে ছবি ডিলিট করুন।
                </p>
                
                <div class="gallery-container" id="existingGallery">
                    <?php if (!empty($existing_images)): ?>
                        <?php foreach ($existing_images as $img): ?>
                        <div class="gallery-item" data-id="<?php echo $img['id']; ?>">
                            <img src="<?php echo rtrim($site_url, '/') . '/' . ltrim($img['image_path'], '/'); ?>">
                            <?php if ($img['id'] == $current_primary_id): ?>
                                <span class="primary-badge"><i class="fas fa-star"></i> Primary</span>
                            <?php else: ?>
                                <span class="primary-radio" onclick="setPrimaryImage(<?php echo $img['id']; ?>)">Set Primary</span>
                            <?php endif; ?>
                            <button class="remove-img" onclick="removeImage(<?php echo $img['id']; ?>, this)">×</button>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-images-message">No images uploaded yet</div>
                    <?php endif; ?>
                </div>
                
                <div class="image-upload-wrapper" onclick="document.getElementById('product_images').click()">
                    <i class="fas fa-cloud-upload-alt" style="font-size: 32px; color: #ff9f43; margin-bottom: 10px; display: block;"></i>
                    <span style="font-weight: 600; color: #2f3542; font-size: 16px;">Click to Upload New Images</span>
                    <p style="color: #a4b0be; font-size: 13px; margin-top: 5px;">JPG, PNG, WEBP (Max 5MB) — Multiple allowed</p>
                    <input type="file" name="images[]" id="product_images" accept="image/*" multiple onchange="previewImages(this)">
                </div>
                <div class="upload-preview-container" id="uploadPreviewContainer"></div>
            </div>
            
            <div style="margin-top: 40px; text-align: right; border-top: 1px solid #f1f2f6; padding-top: 25px; display: flex; justify-content: flex-end; gap: 15px;">
                <a href="/admin/products" class="btn-cancel">Cancel</a>
                <button type="submit" name="update_product" class="btn-submit"><i class="fas fa-save"></i> Update Product</button>
            </div>
        </form>
    </div>
</div>

<script>
// ⚡⚡⚡ PHYSICAL PATHS ⚡⚡⚡
const AJAX_HANDLER_URL = '/admin/pages/products/ajax-add-handler.php';
const SUBCATEGORY_URL = '/admin/pages/products/get_subcategories.php';

// ===== SUMMERNOTE =====
$(document).ready(function() {
    $('#summernote').summernote({
        height: 350,
        toolbar: [
            ['style', ['style']], ['font', ['bold', 'italic', 'underline', 'clear']],
            ['color', ['color']], ['para', ['ul', 'ol', 'paragraph']], ['insert', ['link']]
        ]
    });
});

// ===== LOAD SUBCATEGORIES =====
function loadSubcategories(catId) {
    const subSelect = document.getElementById('subcategory_id');
    if (!catId || catId == '') {
        subSelect.innerHTML = '<option value="0">-- No Subcategory --</option>';
        return;
    }
    subSelect.innerHTML = '<option value="0">Loading...</option>';
    
    fetch(SUBCATEGORY_URL + '?cat_id=' + catId)
        .then(r => r.json())
        .then(data => {
            subSelect.innerHTML = '<option value="0">-- Select Subcategory --</option>';
            if (data && data.length > 0) {
                data.forEach(sub => {
                    subSelect.innerHTML += `<option value="${sub.id}">${escapeHtml(sub.name)}</option>`;
                });
            }
        })
        .catch(err => console.error('Subcategory error:', err));
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function updateVariationBadge(select) {
    const item = select.closest('.variation-item');
    if (!item) return;
    const badge = item.querySelector('.var-label-badge');
    if (badge) badge.className = 'var-label-badge var-badge-' + select.value;
    if (badge) badge.textContent = select.value.charAt(0).toUpperCase() + select.value.slice(1);
}

function addVariation() {
    const container = document.getElementById('variations-container');
    const varId = Date.now();
    const html = `
    <div class="variation-item" data-id="${varId}">
        <div class="variation-header">
            <span class="var-label-badge var-badge-color">Color</span>
            <button type="button" class="btn-remove" onclick="removeVariation(this)"><i class="fas fa-trash"></i> Remove</button>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Type</label>
                <select name="var_type[]" class="var-type-select" onchange="updateVariationBadge(this)">
                    <?php foreach ($variation_types as $key => $label): ?>
                    <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Label *</label><input type="text" name="var_label[]" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Value</label><input type="text" name="var_value[]"></div>
            <div class="form-group"><label>Color Code</label><input type="text" name="var_color_code[]"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Additional Price</label><input type="number" name="var_additional_price[]" step="0.01"></div>
            <div class="form-group"><label>Stock</label><input type="number" name="var_stock[]"></div>
        </div>
        <div class="form-group">
            <label style="color:#2f3542; display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:500; margin:0;">
                <input type="checkbox" name="var_is_default[]" value="1" style="width:18px; height:18px; accent-color:#2ed573;"> Set as Default
            </label>
        </div>
    </div>`;
    container.insertAdjacentHTML('beforeend', html);
}

function removeVariation(btn) {
    if (confirm('Remove this variation?')) btn.closest('.variation-item').remove();
}

// ===== IMAGE PREVIEW =====
function previewImages(input) {
    const container = document.getElementById('uploadPreviewContainer');
    container.innerHTML = '';
    if (input.files) {
        for (let i = 0; i < input.files.length; i++) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const div = document.createElement('div');
                div.className = 'upload-preview-item';
                div.innerHTML = `<img src="${e.target.result}"><button class="preview-remove" onclick="this.parentElement.remove()">×</button>`;
                container.appendChild(div);
            }
            reader.readAsDataURL(input.files[i]);
        }
    }
}

// =============================================
// ⚡ SET PRIMARY IMAGE (FIXED) ⚡
// =============================================
function setPrimaryImage(imgId) {
    // Update hidden input
    document.getElementById('primaryImageId').value = imgId;
    
    // Update all gallery items
    document.querySelectorAll('#existingGallery .gallery-item').forEach(item => {
        const itemId = parseInt(item.dataset.id);
        
        // Remove existing badge/radio
        const existingBadge = item.querySelector('.primary-badge');
        const existingRadio = item.querySelector('.primary-radio');
        if (existingBadge) existingBadge.remove();
        if (existingRadio) existingRadio.remove();
        
        // Add appropriate badge
        if (itemId === imgId) {
            const badge = document.createElement('span');
            badge.className = 'primary-badge';
            badge.innerHTML = '<i class="fas fa-star"></i> Primary';
            item.appendChild(badge);
        } else {
            const radio = document.createElement('span');
            radio.className = 'primary-radio';
            radio.textContent = 'Set Primary';
            radio.onclick = function() { setPrimaryImage(itemId); };
            item.appendChild(radio);
        }
    });
    
    showNotification('Primary image will be updated on save', 'success');
}

// =============================================
// ⚡ REMOVE IMAGE (FIXED) ⚡
// =============================================
function removeImage(imgId, element) {
    if (!confirm('Remove this image?')) return;
    
    // Add to deleted list
    const container = document.getElementById('deletedImagesContainer');
    const hiddenInput = document.createElement('input');
    hiddenInput.type = 'hidden';
    hiddenInput.name = 'delete_old_images[]';
    hiddenInput.value = imgId;
    container.appendChild(hiddenInput);
    
    // Animate removal
    const galleryItem = element.closest('.gallery-item');
    galleryItem.style.transition = 'all 0.3s ease';
    galleryItem.style.opacity = '0';
    galleryItem.style.transform = 'scale(0.8)';
    
    setTimeout(() => {
        galleryItem.remove();
        showNotification('Image will be deleted on save', 'success');
        
        // Check if no images left
        const remaining = document.querySelectorAll('#existingGallery .gallery-item');
        if (remaining.length === 0) {
            const gallery = document.getElementById('existingGallery');
            gallery.innerHTML = '<div class="no-images-message">No images uploaded yet</div>';
        }
    }, 300);
}

// ===== ADD SPEC ROW =====
function addSpecRow() {
    const container = document.getElementById('specs-container');
    const div = document.createElement('div');
    div.className = 'spec-row';
    div.innerHTML = `<input type="text" name="spec_keys[]" placeholder="Specification Name" style="flex:1;"><input type="text" name="spec_values[]" placeholder="Value" style="flex:2;"><button type="button" class="spec-remove" onclick="this.parentElement.remove()">×</button>`;
    container.appendChild(div);
}

function showNotification(message, type) {
    const container = document.getElementById('alertContainer');
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.innerHTML = `<span><i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button>`;
    container.insertBefore(alertDiv, container.firstChild);
    setTimeout(() => { if (alertDiv) alertDiv.remove(); }, 3000);
}

// =============================================
// ⚡ AJAX FORM SUBMIT ⚡
// =============================================
document.getElementById('productForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    // Collect specifications
    const keys = document.querySelectorAll('input[name="spec_keys[]"]');
    const values = document.querySelectorAll('input[name="spec_values[]"]');
    const specs = {};
    for (let i = 0; i < keys.length; i++) {
        if (keys[i].value.trim() && values[i].value.trim()) {
            specs[keys[i].value.trim()] = values[i].value.trim();
        }
    }
    document.getElementById('specifications_json').value = JSON.stringify(specs);
    
    const submitBtn = this.querySelector('button[name="update_product"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
    submitBtn.disabled = true;
    
    const formData = new FormData(this);
    
    // ⚡ Ensure all important values are set
    const categoryId = document.getElementById('category_id').value;
    const subcategoryId = document.getElementById('subcategory_id').value || '0';
    const brandId = document.querySelector('select[name="brand_id"]').value || '0';
    const primaryImageId = document.getElementById('primaryImageId').value || '0';
    
    formData.set('category_id', categoryId);
    formData.set('subcategory_id', subcategoryId);
    formData.set('brand_id', brandId);
    formData.set('primary_image_id', primaryImageId);
    
    console.log('=== FORM SUBMIT ===');
    console.log('Product ID:', document.querySelector('input[name="product_id"]').value);
    console.log('Category ID:', categoryId);
    console.log('Subcategory ID:', subcategoryId);
    console.log('Primary Image ID:', primaryImageId);
    
    fetch(AJAX_HANDLER_URL, {
        method: 'POST',
        body: formData
    })
    .then(async (res) => {
        const text = await res.text();
        console.log('=== SERVER RESPONSE ===');
        console.log(text.substring(0, 1000));
        
        try {
            return JSON.parse(text);
        } catch (err) {
            throw new Error('Server returned invalid JSON: ' + text.substring(0, 200));
        }
    })
    .then(data => {
        if (data.success) {
            showNotification(data.message || 'Product updated successfully!', 'success');
            setTimeout(() => {
                window.location.href = '/admin/products?msg=' + encodeURIComponent(data.message) + '&type=success';
            }, 1200);
        } else {
            showNotification(data.message || 'Error updating product', 'error');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    })
    .catch(err => {
        console.error('Update error:', err);
        showNotification('Error: ' + err.message, 'error');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
});

// ===== INIT =====
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.var-type-select').forEach(function(select) {
        updateVariationBadge(select);
    });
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