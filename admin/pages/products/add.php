<?php
// =============================================
// ADD / EDIT PRODUCT - TECH PINIK ADMIN
// Physical paths used (no .htaccess dependency)
// =============================================

if (session_status() === PHP_SESSION_NONE) {
    session_name('TECHPINIK_SESSION');
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['admin_id'])) {
    $_SESSION['redirect_after_login'] = '/admin/products/add';
    header('Location: ../../login.php');
    exit;
}

$config_file = __DIR__ . '/../../../config/config.php';
if (file_exists($config_file)) {
    require_once $config_file;
} else {
    die('Config file not found!');
}

if (!function_exists('getDB')) {
    die('getDB() function not found!');
}
$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$site_url = defined('SITE_URL') ? SITE_URL : '';

$edit_product = null;

// ===== EDIT MODE =====
if (isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    $result = $conn->query("SELECT * FROM products WHERE id = $edit_id");
    $edit_product = $result->fetch_assoc();
}

// ===== GET MAIN CATEGORIES =====
$categories = $conn->query("SELECT * FROM categories WHERE (parent_id = 0 OR parent_id IS NULL) AND status = 'active' AND name NOT IN ('About', 'Contact', 'Shop') ORDER BY name");

// ===== GET BRANDS =====
$brands = $conn->query("SELECT * FROM brands WHERE status = 'active' ORDER BY name");

// ===== GET SUBCATEGORIES FOR EDIT MODE =====
$subcategories = [];
if ($edit_product && $edit_product['category_id'] > 0) {
    $sub_query = $conn->query("SELECT * FROM categories WHERE parent_id = {$edit_product['category_id']} AND status = 'active' ORDER BY name");
    if ($sub_query) {
        while ($row = $sub_query->fetch_assoc()) {
            $subcategories[] = $row;
        }
    }
}

// ===== GET EXISTING IMAGES FOR EDIT =====
$existing_images = [];
if ($edit_product) {
    $img_query = $conn->query("SELECT * FROM product_images WHERE product_id = {$edit_product['id']} ORDER BY is_primary DESC, order_position ASC");
    if ($img_query) {
        while ($img = $img_query->fetch_assoc()) {
            $existing_images[] = $img;
        }
    }
}

// ===== GET EXISTING VARIATIONS FOR EDIT =====
$existing_variations = [];
if ($edit_product) {
    $var_query = $conn->query("SELECT * FROM product_variations WHERE product_id = {$edit_product['id']} ORDER BY is_default DESC, variation_label ASC");
    if ($var_query) {
        while ($var = $var_query->fetch_assoc()) {
            $existing_variations[] = $var;
        }
    }
}

// ===== GET EXISTING COUPON FOR EDIT =====
$existing_coupon = null;
if ($edit_product) {
    $cp_table_check = $conn->query("SHOW TABLES LIKE 'coupons'");
    if ($cp_table_check && $cp_table_check->num_rows > 0) {
        $cp_query = $conn->query("SELECT * FROM coupons WHERE product_id = {$edit_product['id']} LIMIT 1");
        if ($cp_query && $cp_query->num_rows > 0) {
            $existing_coupon = $cp_query->fetch_assoc();
        }
    }
}

// ===== VARIATION TYPES =====
$variation_types = [
    'color' => 'Color (রং)',
    'size' => 'Size (সাইজ)',
    'combo' => 'Combo (কম্বো)',
    'type' => 'Type (টাইপ)',
    'material' => 'Material (মেটেরিয়াল)',
    'style' => 'Style (স্টাইল)',
    'capacity' => 'Capacity (ধারণক্ষমতা)'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_product ? 'Edit' : 'Add'; ?> Product - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.9.0/dist/summernote-lite.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.9.0/dist/summernote-lite.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f4f6f9; color: #2c3e50; overflow-x: hidden; -webkit-font-smoothing: antialiased; }
        .main-content { margin-top: 70px; margin-left: 260px; padding: 30px; transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1); min-height: 100vh; }
        .main-content.collapsed { margin-left: 70px; }
        .card { background: #ffffff; border-radius: 20px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.04); border: 1px solid #eef1f6; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; flex-wrap: wrap; gap: 15px; padding-bottom: 20px; border-bottom: 1px solid #f0f3f8; }
        .card-header h3 { font-size: 22px; color: #1a1a2e; display: flex; align-items: center; gap: 12px; font-weight: 700; }
        .card-header h3 i { color: #f0a500; background: #fff7e6; padding: 12px; border-radius: 12px; font-size: 18px; }
        .btn-back { background: #f1f4f9; color: #57606f; border: 1px solid #e4e9f2; padding: 10px 22px; border-radius: 12px; cursor: pointer; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.3s; }
        .btn-back:hover { background: #e4e9f2; color: #2c3e50; transform: translateY(-2px); }
        .btn-submit { background: linear-gradient(135deg, #f0a500, #e67e22); color: #ffffff; border: none; padding: 14px 32px; border-radius: 12px; cursor: pointer; font-size: 14px; font-weight: 700; transition: 0.3s; box-shadow: 0 4px 15px rgba(240, 165, 0, 0.25); display: inline-flex; align-items: center; gap: 8px; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(240, 165, 0, 0.35); }
        .btn-submit:disabled { opacity: 0.6; cursor: not-allowed; transform: none !important; }
        .btn-cancel { background: #f1f4f9; color: #57606f; border: 1px solid #e4e9f2; padding: 14px 32px; border-radius: 12px; cursor: pointer; font-size: 14px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: 0.3s; margin-right: 10px; }
        .btn-cancel:hover { background: #e4e9f2; color: #2c3e50; transform: translateY(-2px); }
        .btn-remove { background: #fff0f0; color: #e74c3c; border: 1px solid #ffe0e0; padding: 8px 18px; border-radius: 10px; cursor: pointer; font-size: 12px; font-weight: 600; transition: 0.3s; }
        .btn-remove:hover { background: #ffe0e0; transform: translateY(-2px); }
        .btn-add-variation { background: #e8f9f0; color: #27ae60; border: 1px solid #d0f0e0; padding: 10px 24px; border-radius: 12px; cursor: pointer; font-size: 13px; font-weight: 600; margin-top: 15px; transition: 0.3s; display: inline-flex; align-items: center; gap: 6px; }
        .btn-add-variation:hover { background: #d0f0e0; transform: translateY(-2px); }
        .add-spec-btn { background: #e8f9f0; color: #27ae60; border: 1px solid #d0f0e0; border-radius: 10px; padding: 10px 22px; cursor: pointer; font-size: 13px; font-weight: 600; transition: 0.3s; display: inline-flex; align-items: center; gap: 6px; }
        .add-spec-btn:hover { background: #d0f0e0; transform: translateY(-2px); }
        .alert { padding: 16px 22px; border-radius: 14px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; font-weight: 500; box-shadow: 0 4px 15px rgba(0,0,0,0.03); animation: slideDown 0.4s ease; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        .alert-success { background: #e8f9f0; color: #1e8449; border-left: 4px solid #27ae60; }
        .alert-error { background: #fff0f0; color: #c0392b; border-left: 4px solid #e74c3c; }
        .alert-close { background: none; border: none; font-size: 22px; cursor: pointer; color: inherit; opacity: 0.6; transition: 0.3s; }
        .alert-close:hover { opacity: 1; }
        .tabs { display: flex; gap: 10px; margin-bottom: 30px; flex-wrap: wrap; background: #f6f8fb; padding: 8px; border-radius: 14px; width: fit-content; }
        .tab-btn { padding: 10px 22px; border: none; border-radius: 10px; cursor: pointer; font-size: 13px; font-weight: 600; background: transparent; color: #747d8c; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; transition: 0.3s; }
        .tab-btn:hover { color: #2f3542; background: #eaedf3; }
        .tab-btn.active { background: #ffffff; color: #f0a500; box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
        .tab-content { display: none; animation: fadeIn 0.3s ease; }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .form-group { margin-bottom: 22px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 13px; color: #2c3e50; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 13px 16px; border: 1.5px solid #e4e9f2; border-radius: 12px; font-size: 14px; background: #f9fbfd; color: #2c3e50; transition: 0.3s; font-family: inherit; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #f0a500; background: #ffffff; box-shadow: 0 0 0 4px rgba(240, 165, 0, 0.08); }
        .form-group input::placeholder, .form-group textarea::placeholder { color: #a4b0be; }
        .form-group select option { background: #ffffff; color: #2c3e50; }
        .form-group small { display: block; font-size: 11px; color: #a4b0be; margin-top: 5px; }
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .free-delivery-wrapper { display: flex; align-items: center; gap: 12px; padding: 14px 18px; background: #e8f7fa; border-radius: 12px; border: 1.5px solid #b8e8f0; margin-top: 5px; }
        .free-delivery-wrapper input[type="checkbox"] { width: 20px; height: 20px; cursor: pointer; accent-color: #00bcd4; }
        .free-delivery-wrapper label { color: #00838f !important; font-weight: 600 !important; margin: 0 !important; cursor: pointer; }
        .free-delivery-wrapper .free-icon { color: #00bcd4; font-size: 18px; }
        .coupon-section-wrapper { margin-top: 30px; padding: 24px; background: #fffdf5; border-radius: 16px; border: 1.5px solid #fcefc8; }
        .coupon-section-wrapper h4 { color: #e67e22; margin-bottom: 8px; display: flex; align-items: center; gap: 10px; font-size: 16px; font-weight: 700; }
        .coupon-section-wrapper > p { color: #747d8c; font-size: 12px; margin-bottom: 20px; line-height: 1.6; }
        .coupon-section-wrapper .coupon-code-input { text-transform: uppercase; letter-spacing: 1.5px; font-weight: 700; color: #e67e22; }
        .note-editor.note-frame { border-radius: 12px !important; border: 1.5px solid #e4e9f2 !important; background: #ffffff !important; }
        .note-toolbar { background: #f9fbfd !important; border-bottom: 1px solid #e4e9f2 !important; border-radius: 12px 12px 0 0 !important; }
        .note-editable { min-height: 300px !important; border-radius: 0 0 12px 12px !important; color: #2c3e50 !important; background: #ffffff !important; font-family: 'Inter', sans-serif !important; }
        .spec-row { display: flex; gap: 10px; margin-bottom: 12px; align-items: center; }
        .spec-row input { flex: 1; margin-bottom: 0; }
        .spec-row .spec-remove { background: #fff0f0; color: #e74c3c; border: 1.5px solid #ffe0e0; border-radius: 10px; width: 40px; height: 40px; cursor: pointer; font-size: 18px; transition: 0.3s; display: flex; align-items: center; justify-content: center; }
        .spec-row .spec-remove:hover { background: #ffe0e0; transform: scale(1.05); }
        .gallery-container, .upload-preview-container { display: flex; flex-wrap: wrap; gap: 15px; margin-top: 15px; }
        .gallery-item, .upload-preview-item { position: relative; width: 110px; height: 110px; border: 2px solid #e4e9f2; border-radius: 12px; overflow: hidden; background: #f9fbfd; transition: 0.3s; }
        .gallery-item:hover, .upload-preview-item:hover { border-color: #f0a500; transform: scale(1.03); }
        .gallery-item img, .upload-preview-item img { width: 100%; height: 100%; object-fit: cover; }
        .gallery-item .remove-img { position: absolute; top: 6px; right: 6px; background: #e74c3c; color: white; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 14px; border: none; box-shadow: 0 2px 6px rgba(231, 76, 60, 0.3); transition: 0.2s; }
        .gallery-item .remove-img:hover { background: #c0392b; transform: scale(1.1); }
        .gallery-item .primary-badge { position: absolute; bottom: 6px; left: 6px; background: #27ae60; color: white; font-size: 10px; padding: 3px 10px; border-radius: 20px; font-weight: 700; box-shadow: 0 2px 6px rgba(39, 174, 96, 0.3); }
        .image-upload-wrapper { margin-top: 15px; padding: 30px 20px; border: 2px dashed #d5dde8; border-radius: 14px; text-align: center; cursor: pointer; transition: 0.3s; background: #f9fbfd; }
        .image-upload-wrapper:hover { border-color: #f0a500; background: #fffdf5; }
        .image-upload-wrapper input[type="file"] { display: none; }
        .image-upload-wrapper .image-upload-label i { font-size: 32px; color: #f0a500; margin-bottom: 12px; display: block; }
        .image-upload-wrapper .image-upload-label span { font-weight: 600; color: #2c3e50; font-size: 15px; }
        .variation-item { background: #ffffff; padding: 24px; border-radius: 16px; margin-bottom: 20px; border: 1.5px solid #eef1f6; box-shadow: 0 2px 12px rgba(0,0,0,0.02); }
        .variation-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px dashed #e4e9f2; }
        .variation-header .var-label-badge { display: inline-block; padding: 5px 14px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .var-badge-color { background: #fff4e0; color: #e67e22; }
        .var-badge-size { background: #e8f9f0; color: #27ae60; }
        .var-badge-combo { background: #e8f4fb; color: #2980b9; }
        .var-badge-type { background: #fff0f0; color: #e74c3c; }
        .var-badge-material { background: #e8f7fa; color: #00bcd4; }
        .var-badge-style { background: #f5e8fa; color: #8e44ad; }
        .var-badge-capacity { background: #fff8e0; color: #f39c12; }
        .var-badge-default { background: #27ae60; color: #ffffff; }
        .variation-image-preview { display: flex; align-items: center; gap: 12px; margin-top: 10px; }
        .variation-image-preview img { max-width: 70px; max-height: 70px; border-radius: 10px; border: 2px solid #e4e9f2; object-fit: cover; }
        .variation-image-preview .remove-var-img { background: #fff0f0; color: #e74c3c; border: 1.5px solid #ffe0e0; border-radius: 50%; width: 26px; height: 26px; cursor: pointer; font-size: 14px; display: flex; align-items: center; justify-content: center; }
        .variation-attributes-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 8px; }
        .variation-attributes-row input { padding: 9px 14px; border-radius: 10px; border: 1.5px solid #e4e9f2; background: #f9fbfd; color: #2c3e50; font-size: 13px; }
        .add-attr-btn { background: #f1f4f9; color: #57606f; border: 1px solid #e4e9f2; border-radius: 8px; padding: 6px 14px; cursor: pointer; font-size: 12px; margin-top: 8px; font-weight: 600; transition: 0.3s; }
        .add-attr-btn:hover { background: #e4e9f2; color: #2c3e50; }
        .variations-section-title { color: #2c3e50; font-size: 18px; font-weight: 700; margin: 35px 0 15px 0; padding-bottom: 12px; border-bottom: 2px solid #eef1f6; display: flex; align-items: center; gap: 10px; }
        .variations-section-title i { color: #f0a500; }
        @media (max-width: 992px) { .main-content { margin-left: 0 !important; padding: 20px; } .form-row { grid-template-columns: 1fr; } }
        @media (max-width: 768px) { .card { padding: 20px; } .card-header { flex-direction: column; align-items: flex-start; } .tabs { width: 100%; overflow-x: auto; } .tab-btn { white-space: nowrap; } }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<?php include __DIR__ . '/../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    
    <div id="alertContainer"></div>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-<?php echo $edit_product ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $edit_product ? 'Edit' : 'Add New'; ?> Product</h3>
            <a href="/admin/products" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Products</a>
        </div>
        
        <div class="tabs">
            <a href="/admin/products" class="tab-btn"><i class="fas fa-list"></i> Product List</a>
            <a href="/admin/products/add" class="tab-btn active"><i class="fas fa-plus-circle"></i> Add Product</a>
            <?php if ($edit_product): ?>
            <a href="/admin/products/edit?id=<?php echo $edit_product['id']; ?>" class="tab-btn active"><i class="fas fa-edit"></i> Edit Product</a>
            <?php endif; ?>
        </div>
        
        <div id="tab-add" class="tab-content active">
            <form method="POST" action="" enctype="multipart/form-data" id="productForm">
                <?php if ($edit_product): ?><input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>"><?php endif; ?>
                
                <!-- BASIC INFO -->
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-barcode"></i> Product Code</label>
                        <input type="text" name="product_code" value="<?php echo $edit_product ? htmlspecialchars($edit_product['product_code'] ?? '') : ''; ?>" placeholder="e.g., TECH001">
                        <small>Optional</small>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Product Name <span style="color:#e74c3c;">*</span></label>
                        <input type="text" name="name" required value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>" placeholder="Enter product name">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-dollar-sign"></i> Price (৳) <span style="color:#e74c3c;">*</span></label>
                        <input type="number" name="price" step="0.01" required value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>" placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Compare Price</label>
                        <input type="number" name="compare_price" step="0.01" value="<?php echo $edit_product ? $edit_product['compare_price'] : ''; ?>" placeholder="Original price">
                        <small>Used to show discount</small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-percent"></i> Discount %</label>
                        <input type="number" name="discount_percent" value="<?php echo $edit_product ? $edit_product['discount_percent'] : '0'; ?>" min="0" max="100">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-boxes"></i> Stock</label>
                        <input type="number" name="stock" value="<?php echo $edit_product ? ($edit_product['stock'] ?? 0) : '10'; ?>" min="0">
                    </div>
                </div>
                
                <!-- CATEGORY + SUBCATEGORY -->
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-folder"></i> Category <span style="color:#e74c3c;">*</span></label>
                        <select name="category_id" id="category_id" required onchange="loadSubcategories(this.value)">
                            <option value="">Select Category</option>
                            <?php 
                            $categories->data_seek(0);
                            while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($edit_product && $edit_product['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-code-branch"></i> Subcategory</label>
                        <select name="subcategory_id" id="subcategory_id">
                            <option value="0">-- Select Subcategory --</option>
                            <?php if ($edit_product && !empty($subcategories)): ?>
                                <?php foreach ($subcategories as $subcat): ?>
                                <option value="<?php echo $subcat['id']; ?>" <?php echo ($edit_product['subcategory_id'] == $subcat['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($subcat['name']); ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <small id="subcategory_note" style="color:#a4b0be;"><?php echo $edit_product ? 'Subcategories loaded' : 'Select a category first'; ?></small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Brand</label>
                        <select name="brand_id">
                            <option value="">-- Select Brand --</option>
                            <?php 
                            $brands->data_seek(0);
                            while ($brand = $brands->fetch_assoc()): ?>
                            <option value="<?php echo $brand['id']; ?>" <?php echo ($edit_product && $edit_product['brand_id'] == $brand['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($brand['name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-toggle-on"></i> Status</label>
                        <select name="status">
                            <option value="active" <?php echo ($edit_product && ($edit_product['status'] ?? 'active') == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($edit_product && ($edit_product['status'] ?? 'active') == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-star"></i> Show in Sections</label>
                        <div style="display: flex; gap: 20px; margin-top: 10px; flex-wrap: wrap;">
                            <label style="color:#2c3e50; display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:500;">
                                <input type="checkbox" name="show_in_new_arrivals" value="1" <?php echo ($edit_product && $edit_product['show_in_new_arrivals']) ? 'checked' : ''; ?> style="width:18px; height:18px; accent-color:#f0a500;"> New Arrivals
                            </label>
                            <label style="color:#2c3e50; display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:500;">
                                <input type="checkbox" name="show_in_hot_offers" value="1" <?php echo ($edit_product && $edit_product['show_in_hot_offers']) ? 'checked' : ''; ?> style="width:18px; height:18px; accent-color:#f0a500;"> Hot Offers
                            </label>
                            <label style="color:#2c3e50; display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:500;">
                                <input type="checkbox" name="show_in_accessories" value="1" <?php echo ($edit_product && $edit_product['show_in_accessories']) ? 'checked' : ''; ?> style="width:18px; height:18px; accent-color:#f0a500;"> Accessories
                            </label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-truck"></i> Delivery Option</label>
                        <div class="free-delivery-wrapper">
                            <i class="fas fa-truck free-icon"></i>
                            <input type="checkbox" name="free_delivery" value="1" id="free_delivery" <?php echo ($edit_product && $edit_product['free_delivery']) ? 'checked' : ''; ?>>
                            <label for="free_delivery">Free Delivery for this product</label>
                        </div>
                        <small>When checked, delivery charge will be waived</small>
                    </div>
                </div>
                
                <!-- COUPON SECTION -->
                <div class="coupon-section-wrapper">
                    <h4><i class="fas fa-ticket-alt"></i> Coupon Code (Optional)</h4>
                    <p><i class="fas fa-info-circle"></i> If you add a coupon, customers will see "Apply Coupon" on the product detail page.</p>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Coupon Code</label>
                            <input type="text" name="coupon_code" class="coupon-code-input" value="<?php echo $existing_coupon ? htmlspecialchars($existing_coupon['coupon_code']) : ''; ?>" placeholder="e.g., TECH20">
                            <small>Leave empty for no coupon.</small>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-percent"></i> Discount Type</label>
                            <select name="coupon_type">
                                <option value="percent" <?php echo ($existing_coupon && $existing_coupon['discount_type'] == 'percent') ? 'selected' : ''; ?>>Percentage (%)</option>
                                <option value="fixed" <?php echo ($existing_coupon && $existing_coupon['discount_type'] == 'fixed') ? 'selected' : ''; ?>>Fixed Amount (৳)</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-dollar-sign"></i> Discount Value</label>
                            <input type="number" name="coupon_value" step="0.01" min="0" value="<?php echo $existing_coupon ? $existing_coupon['discount_value'] : ''; ?>" placeholder="e.g., 10 or 100">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-shopping-cart"></i> Minimum Order (৳)</label>
                            <input type="number" name="coupon_min" step="0.01" min="0" value="<?php echo $existing_coupon ? $existing_coupon['min_order_amount'] : '0'; ?>" placeholder="0">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-ban"></i> Max Discount (৳)</label>
                            <input type="number" name="coupon_max" step="0.01" min="0" value="<?php echo $existing_coupon ? $existing_coupon['max_discount'] : '0'; ?>" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-users"></i> Usage Limit</label>
                            <input type="number" name="coupon_limit" min="0" value="<?php echo $existing_coupon ? $existing_coupon['usage_limit'] : '0'; ?>" placeholder="0">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-toggle-on"></i> Coupon Status</label>
                        <select name="coupon_status">
                            <option value="active" <?php echo (!$existing_coupon || $existing_coupon['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($existing_coupon && $existing_coupon['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                
                <!-- DESCRIPTION -->
                <div class="form-group" style="margin-top: 25px;">
                    <label><i class="fas fa-align-left"></i> Description</label>
                    <textarea id="summernote" name="description"><?php echo $edit_product ? htmlspecialchars($edit_product['description'] ?? '') : ''; ?></textarea>
                </div>
                
                <!-- SPECIFICATIONS -->
                <div class="form-group">
                    <label><i class="fas fa-list-ul"></i> Specifications</label>
                    <div id="specs-container">
                        <?php 
                        $specs = [];
                        if ($edit_product && !empty($edit_product['specifications'])) {
                            $specs = json_decode($edit_product['specifications'], true);
                            if (!is_array($specs)) $specs = [];
                        }
                        
                        if (empty($specs)):
                        ?>
                        <div class="spec-row">
                            <input type="text" name="spec_keys[]" placeholder="Specification name" style="flex:1;">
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
                
                <!-- VARIATIONS -->
                <h4 class="variations-section-title"><i class="fas fa-layer-group"></i> Product Variations</h4>
                <p style="color:#747d8c; font-size:12px; margin-bottom:15px;">
                    <i class="fas fa-info-circle"></i> Add variations like Color, Size, Combo, Type, Material, Style, Capacity etc.
                </p>
                
                <div id="variations-container">
                    <?php if (!empty($existing_variations)): ?>
                        <?php foreach ($existing_variations as $var): 
                            $var_type = $var['variation_type'] ?? 'color';
                            $var_attrs = $var['variation_attributes'] ? json_decode($var['variation_attributes'], true) : [];
                            $var_label = $var['variation_label'] ?? 'Variation';
                            $badge_class = 'var-badge-color';
                            if ($var_type == 'size') $badge_class = 'var-badge-size';
                            elseif ($var_type == 'combo') $badge_class = 'var-badge-combo';
                            elseif ($var_type == 'type') $badge_class = 'var-badge-type';
                            elseif ($var_type == 'material') $badge_class = 'var-badge-material';
                            elseif ($var_type == 'style') $badge_class = 'var-badge-style';
                            elseif ($var_type == 'capacity') $badge_class = 'var-badge-capacity';
                        ?>
                        <div class="variation-item" data-id="<?php echo $var['id']; ?>">
                            <div class="variation-header">
                                <div>
                                    <span class="var-label-badge <?php echo $badge_class; ?>">
                                        <i class="fas fa-<?php 
                                            echo $var_type == 'color' ? 'palette' : 
                                                ($var_type == 'size' ? 'ruler' : 
                                                ($var_type == 'combo' ? 'layer-group' : 
                                                ($var_type == 'type' ? 'tags' : 
                                                ($var_type == 'material' ? 'cube' : 
                                                ($var_type == 'style' ? 'paint-brush' : 'hdd'))))); 
                                        ?>"></i>
                                        <?php echo ucfirst($var_type); ?>
                                    </span>
                                    <?php if ($var['is_default']): ?>
                                        <span class="var-label-badge var-badge-default"><i class="fas fa-check-circle"></i> Default</span>
                                    <?php endif; ?>
                                </div>
                                <button type="button" class="btn-remove" onclick="removeVariation(this)"><i class="fas fa-trash"></i> Remove</button>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label><i class="fas fa-tag"></i> Variation Type</label>
                                    <select name="var_type[]" class="var-type-select" onchange="updateVariationBadge(this)">
                                        <?php foreach ($variation_types as $key => $label): ?>
                                        <option value="<?php echo $key; ?>" <?php echo $var_type == $key ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-tag"></i> Variation Label <span style="color:#e74c3c;">*</span></label>
                                    <input type="text" name="var_label[]" value="<?php echo htmlspecialchars($var_label); ?>" placeholder="e.g., Black, M, Pro" required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label><i class="fas fa-tag"></i> Variation Value</label>
                                    <input type="text" name="var_value[]" value="<?php echo htmlspecialchars($var['variation_value'] ?? ''); ?>" placeholder="e.g., #000, M, 64GB">
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-palette"></i> Color Code</label>
                                    <input type="text" name="var_color_code[]" value="<?php echo htmlspecialchars($var['color_code'] ?? ''); ?>" placeholder="#000000">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label><i class="fas fa-dollar-sign"></i> Additional Price (৳)</label>
                                    <input type="number" name="var_additional_price[]" step="0.01" value="<?php echo $var['additional_price']; ?>" placeholder="0.00">
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-boxes"></i> Stock</label>
                                    <input type="number" name="var_stock[]" value="<?php echo $var['stock']; ?>" placeholder="0">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-cog"></i> Additional Attributes (Optional)</label>
                                <div class="variation-attributes-row" id="varAttrs_<?php echo $var['id']; ?>">
                                    <?php if (!empty($var_attrs)): ?>
                                        <?php foreach ($var_attrs as $attr_key => $attr_val): ?>
                                        <div style="display:flex; gap:8px; align-items:center;">
                                            <input type="text" name="var_attr_keys[<?php echo $var['id']; ?>][]" value="<?php echo htmlspecialchars($attr_key); ?>" placeholder="Key" style="flex:1;">
                                            <input type="text" name="var_attr_values[<?php echo $var['id']; ?>][]" value="<?php echo htmlspecialchars($attr_val); ?>" placeholder="Value" style="flex:1;">
                                            <button type="button" onclick="this.parentElement.remove()" style="background:#fff0f0; color:#e74c3c; border:1.5px solid #ffe0e0; border-radius:8px; width:32px; cursor:pointer; height:32px; font-size:16px;">×</button>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                <button type="button" class="add-attr-btn" onclick="addAttributeRow(<?php echo $var['id']; ?>)">
                                    <i class="fas fa-plus"></i> Add Attribute
                                </button>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-image"></i> Variation Image</label>
                                <input type="file" name="var_color_image[]" accept="image/*" class="variation-image-input" onchange="previewVariationImage(this, <?php echo $var['id']; ?>)">
                                <?php if ($var['color_image']): ?>
                                <div class="variation-image-preview" id="varImagePreview_<?php echo $var['id']; ?>">
                                    <img src="<?php echo rtrim($site_url, '/') . '/' . ltrim($var['color_image'], '/'); ?>">
                                    <button type="button" class="remove-var-img" onclick="removeVariationImage(this, <?php echo $var['id']; ?>)">×</button>
                                </div>
                                <?php else: ?>
                                <div class="variation-image-preview" id="varImagePreview_<?php echo $var['id']; ?>" style="display:none;">
                                    <img src="">
                                    <button type="button" class="remove-var-img" onclick="removeVariationImage(this, <?php echo $var['id']; ?>)">×</button>
                                </div>
                                <?php endif; ?>
                                <input type="hidden" name="var_existing_image[]" value="<?php echo htmlspecialchars($var['color_image'] ?? ''); ?>">
                                <input type="hidden" name="var_image_id[]" value="<?php echo $var['id']; ?>">
                                <small>This image will also be added to product gallery</small>
                            </div>
                            
                            <div class="form-group">
                                <label style="color:#2c3e50; display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:500;">
                                    <input type="checkbox" name="var_is_default[]" value="1" <?php echo $var['is_default'] ? 'checked' : ''; ?> style="width:18px; height:18px; accent-color:#27ae60;"> Set as Default Variation
                                </label>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn-add-variation" onclick="addVariation()"><i class="fas fa-plus"></i> Add Variation</button>
                
                <!-- PRODUCT IMAGES -->
                <div style="margin-top: 30px;">
                    <h4 class="variations-section-title" style="border-bottom-color: #eef1f6;">
                        <i class="fas fa-images"></i> Product Images
                    </h4>
                    
                    <?php if (!empty($existing_images)): ?>
                    <div class="gallery-container" id="existingGallery">
                        <?php foreach ($existing_images as $img): ?>
                        <div class="gallery-item">
                            <img src="<?php echo rtrim($site_url, '/') . '/' . ltrim($img['image_path'], '/'); ?>" alt="Product Image">
                            <?php if ($img['is_primary']): ?>
                                <span class="primary-badge"><i class="fas fa-star"></i> Primary</span>
                            <?php endif; ?>
                            <button class="remove-img" onclick="removeImage(<?php echo $img['id']; ?>, this)">×</button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="image-upload-wrapper" onclick="document.getElementById('product_images').click()">
                        <div class="image-upload-label">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span>Upload Images (Multiple)</span>
                            <br><small style="color:#a4b0be;">JPG, PNG, GIF, WebP (Max 5MB)</small>
                        </div>
                        <input type="file" name="images[]" id="product_images" accept="image/*" multiple onchange="previewImages(this)">
                    </div>
                    
                    <div class="upload-preview-container" id="uploadPreviewContainer"></div>
                </div>
                
                <div style="margin-top: 30px; text-align: right;">
                    <a href="/admin/products" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                    <button type="submit" name="save_product" class="btn-submit"><i class="fas fa-save"></i> <?php echo $edit_product ? 'Update' : 'Save'; ?> Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// ⚡⚡⚡ PHYSICAL PATHS (No .htaccess dependency) ⚡⚡⚡
const AJAX_HANDLER_URL = '/admin/pages/products/ajax-add-handler.php';
const SUBCATEGORY_URL = '/admin/pages/products/get_subcategories.php';
const UPLOAD_HANDLER_URL = '/admin/pages/products/upload-handler.php';

// ===== SUMMERNOTE =====
$(document).ready(function() {
    $('#summernote').summernote({
        height: 350,
        placeholder: 'Write product description here...',
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
            ['fontname', ['fontname']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['link']],
            ['view', ['fullscreen', 'codeview', 'help']]
        ]
    });
});

// ===== LOAD SUBCATEGORIES (using physical path) =====
function loadSubcategories(catId) {
    const subSelect = document.getElementById('subcategory_id');
    const note = document.getElementById('subcategory_note');
    
    if (!catId || catId == '') {
        subSelect.innerHTML = '<option value="0">-- No Subcategory --</option>';
        note.innerHTML = 'Select a category first';
        return;
    }
    
    note.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
    subSelect.innerHTML = '<option value="0">Loading...</option>';
    
    // ⚡ Using physical path
    const url = SUBCATEGORY_URL + '?cat_id=' + catId;
    
    fetch(url)
        .then(function(response) {
            if (!response.ok) throw new Error('Network response was not ok: ' + response.status);
            return response.json();
        })
        .then(function(data) {
            subSelect.innerHTML = '<option value="0">-- Select Subcategory --</option>';
            if (data && data.length > 0) {
                data.forEach(function(sub) {
                    var selected = '';
                    <?php if ($edit_product && $edit_product['subcategory_id'] > 0): ?>
                    if (sub.id == <?php echo $edit_product['subcategory_id']; ?>) selected = 'selected';
                    <?php endif; ?>
                    subSelect.innerHTML += `<option value="${sub.id}" ${selected}>${escapeHtml(sub.name)}</option>`;
                });
                note.innerHTML = data.length + ' subcategories found';
            } else {
                subSelect.innerHTML = '<option value="0">-- No Subcategories --</option>';
                note.innerHTML = 'No subcategories found';
            }
        })
        .catch(function(error) {
            console.error('Error loading subcategories:', error);
            note.innerHTML = 'Error loading subcategories';
            subSelect.innerHTML = '<option value="0">-- Error loading --</option>';
        });
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ===== VARIABLE DECLARATION =====
const varTypeIcons = { 'color': 'palette', 'size': 'ruler', 'combo': 'layer-group', 'type': 'tags', 'material': 'cube', 'style': 'paint-brush', 'capacity': 'hdd' };
const varTypeBadgeClasses = { 'color': 'var-badge-color', 'size': 'var-badge-size', 'combo': 'var-badge-combo', 'type': 'var-badge-type', 'material': 'var-badge-material', 'style': 'var-badge-style', 'capacity': 'var-badge-capacity' };
const varTypeLabels = { 'color': 'Color', 'size': 'Size', 'combo': 'Combo', 'type': 'Type', 'material': 'Material', 'style': 'Style', 'capacity': 'Capacity' };

// ===== VARIATION FUNCTIONS =====
function updateVariationBadge(select) {
    const item = select.closest('.variation-item');
    if (!item) return;
    const badge = item.querySelector('.var-label-badge:first-child');
    const type = select.value;
    const icon = varTypeIcons[type] || 'tag';
    const label = varTypeLabels[type] || type;
    if (badge) {
        badge.className = 'var-label-badge ' + (varTypeBadgeClasses[type] || 'var-badge-color');
        badge.innerHTML = '<i class="fas fa-' + icon + '"></i> ' + label;
    }
}

function addVariation() {
    const container = document.getElementById('variations-container');
    const varId = Date.now();
    const html = `
    <div class="variation-item" data-id="${varId}">
        <div class="variation-header">
            <div><span class="var-label-badge var-badge-color"><i class="fas fa-palette"></i> Color</span></div>
            <button type="button" class="btn-remove" onclick="removeVariation(this)"><i class="fas fa-trash"></i> Remove</button>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-tag"></i> Variation Type</label>
                <select name="var_type[]" class="var-type-select" onchange="updateVariationBadge(this)">
                    <?php foreach ($variation_types as $key => $label): ?>
                    <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label><i class="fas fa-tag"></i> Variation Label <span style="color:#e74c3c;">*</span></label>
                <input type="text" name="var_label[]" placeholder="e.g., Black, M, Pro" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-tag"></i> Variation Value</label>
                <input type="text" name="var_value[]" placeholder="e.g., #000, M, 64GB">
            </div>
            <div class="form-group">
                <label><i class="fas fa-palette"></i> Color Code</label>
                <input type="text" name="var_color_code[]" placeholder="#000000">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> Additional Price (৳)</label>
                <input type="number" name="var_additional_price[]" step="0.01" placeholder="0.00">
            </div>
            <div class="form-group">
                <label><i class="fas fa-boxes"></i> Stock</label>
                <input type="number" name="var_stock[]" placeholder="0">
            </div>
        </div>
        <div class="form-group">
            <label><i class="fas fa-cog"></i> Additional Attributes (Optional)</label>
            <div class="variation-attributes-row" id="varAttrs_${varId}">
                <div style="display:flex; gap:8px; align-items:center;">
                    <input type="text" name="var_attr_keys[${varId}][]" placeholder="Key" style="flex:1;">
                    <input type="text" name="var_attr_values[${varId}][]" placeholder="Value" style="flex:1;">
                    <button type="button" onclick="this.parentElement.remove()" style="background:#fff0f0; color:#e74c3c; border:1.5px solid #ffe0e0; border-radius:8px; width:32px; cursor:pointer; height:32px; font-size:16px;">×</button>
                </div>
            </div>
            <button type="button" class="add-attr-btn" onclick="addAttributeRow(${varId})"><i class="fas fa-plus"></i> Add Attribute</button>
        </div>
        <div class="form-group">
            <label><i class="fas fa-image"></i> Variation Image</label>
            <input type="file" name="var_color_image[]" accept="image/*" class="variation-image-input" onchange="previewVariationImage(this, ${varId})">
            <div class="variation-image-preview" id="varImagePreview_${varId}" style="display:none;">
                <img src=""><button type="button" class="remove-var-img" onclick="removeVariationImage(this, ${varId})">×</button>
            </div>
            <input type="hidden" name="var_existing_image[]" value="">
            <input type="hidden" name="var_image_id[]" value="${varId}">
            <small>This image will also be added to product gallery</small>
        </div>
        <div class="form-group">
            <label style="color:#2c3e50; display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:500;">
                <input type="checkbox" name="var_is_default[]" value="1" style="width:18px; height:18px; accent-color:#27ae60;"> Set as Default Variation
            </label>
        </div>
    </div>`;
    container.insertAdjacentHTML('beforeend', html);
}

function addAttributeRow(varId) {
    const container = document.getElementById('varAttrs_' + varId);
    if (!container) return;
    const div = document.createElement('div');
    div.style.cssText = 'display:flex; gap:8px; align-items:center;';
    div.innerHTML = `
        <input type="text" name="var_attr_keys[${varId}][]" placeholder="Key" style="flex:1; padding:9px 14px; border-radius:10px; border:1.5px solid #e4e9f2; background:#f9fbfd; color:#2c3e50; font-size:13px;">
        <input type="text" name="var_attr_values[${varId}][]" placeholder="Value" style="flex:1; padding:9px 14px; border-radius:10px; border:1.5px solid #e4e9f2; background:#f9fbfd; color:#2c3e50; font-size:13px;">
        <button type="button" onclick="this.parentElement.remove()" style="background:#fff0f0; color:#e74c3c; border:1.5px solid #ffe0e0; border-radius:8px; width:32px; cursor:pointer; height:32px; font-size:16px;">×</button>
    `;
    container.appendChild(div);
}

function removeVariation(btn) {
    if (confirm('Remove this variation?')) {
        btn.closest('.variation-item').remove();
    }
}

function previewVariationImage(input, varId) {
    const previewDiv = document.getElementById('varImagePreview_' + varId);
    if (!previewDiv) return;
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewDiv.style.display = 'flex';
            previewDiv.querySelector('img').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function removeVariationImage(btn, varId) {
    if (confirm('Remove this variation image?')) {
        const previewDiv = document.getElementById('varImagePreview_' + varId);
        if (previewDiv) {
            previewDiv.style.display = 'none';
            previewDiv.querySelector('img').src = '';
        }
        const fileInput = document.querySelector(`.variation-item[data-id="${varId}"] .variation-image-input`);
        if (fileInput) fileInput.value = '';
        const hiddenInput = document.querySelector(`.variation-item[data-id="${varId}"] input[name="var_existing_image[]"]`);
        if (hiddenInput) hiddenInput.value = '';
    }
}

// ===== IMAGE FUNCTIONS =====
function previewImages(input) {
    const container = document.getElementById('uploadPreviewContainer');
    container.innerHTML = '';
    if (input.files) {
        for (let i = 0; i < input.files.length; i++) {
            const file = input.files[i];
            const reader = new FileReader();
            reader.onload = function(e) {
                const div = document.createElement('div');
                div.className = 'upload-preview-item';
                div.innerHTML = `<img src="${e.target.result}" alt="Preview"><button class="preview-remove" onclick="this.parentElement.remove()">×</button>`;
                container.appendChild(div);
            }
            reader.readAsDataURL(file);
        }
    }
}

function removeImage(imgId, element) {
    if (confirm('Remove this image?')) {
        const formData = new FormData();
        formData.append('ajax_delete_image', '1');
        formData.append('image_id', imgId);
        // ⚡ Using physical path
        fetch(UPLOAD_HANDLER_URL, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                element.closest('.gallery-item').remove();
                showNotification('Image removed successfully!', 'success');
            } else {
                showNotification(data.message || 'Failed to remove image', 'error');
            }
        })
        .catch(err => { showNotification('Error: ' + err.message, 'error'); });
    }
}

// ===== SPECIFICATIONS =====
function addSpecRow() {
    const container = document.getElementById('specs-container');
    const div = document.createElement('div');
    div.className = 'spec-row';
    div.innerHTML = `
        <input type="text" name="spec_keys[]" placeholder="Specification name" style="flex:1;">
        <input type="text" name="spec_values[]" placeholder="Value" style="flex:2;">
        <button type="button" class="spec-remove" onclick="this.parentElement.remove()">×</button>
    `;
    container.appendChild(div);
}

function showNotification(message, type) {
    const container = document.getElementById('alertContainer');
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.innerHTML = `<span><i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}</span>
                          <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>`;
    container.insertBefore(alertDiv, container.firstChild);
    setTimeout(() => { if (alertDiv) alertDiv.remove(); }, 5000);
}

// ===== FORM SUBMIT (AJAX - using physical path) =====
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
    
    const submitBtn = this.querySelector('button[name="save_product"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    submitBtn.disabled = true;
    
    const formData = new FormData(this);
    
    // ⚡ Using physical path — no .htaccess dependency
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
            throw new Error('Server returned invalid JSON. First 200 chars: ' + text.substring(0, 200));
        }
    })
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            setTimeout(() => {
                window.location.href = '/admin/products?msg=' + encodeURIComponent(data.message) + '&type=success';
            }, 1200);
        } else {
            showNotification(data.message || 'Error saving product', 'error');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    })
    .catch(err => {
        console.error('Save error:', err);
        showNotification('Error: ' + err.message, 'error');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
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

// ===== ON LOAD =====
document.addEventListener('DOMContentLoaded', function() {
    <?php if ($edit_product && $edit_product['category_id'] > 0): ?>
    setTimeout(function() {
        loadSubcategories(<?php echo $edit_product['category_id']; ?>);
    }, 300);
    <?php endif; ?>
    
    document.querySelectorAll('.var-type-select').forEach(function(select) {
        updateVariationBadge(select);
    });
});
</script>

</body>
</html>