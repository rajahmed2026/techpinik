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

function makeSlug($text) {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9-]+/', '-', $text);
    $text = trim($text, '-');
    return $text ?: 'brand-' . time();
}

// ===== GET BRAND ID =====
$brand_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if($brand_id == 0) {
    header('Location: /admin/brands/index.php');
    exit;
}

// ===== FETCH BRAND DATA =====
$result = $conn->query("SELECT * FROM brands WHERE id = $brand_id");
$brand = $result->fetch_assoc();
if(!$brand) {
    header('Location: /admin/brands/index.php');
    exit;
}

$message = '';
$message_type = '';

// ===== UPDATE BRAND =====
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_brand'])) {
    $name = trim($_POST['name']);
    $slug = makeSlug($name);
    $order = intval($_POST['order_position'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $status = $_POST['status'] ?? 'active';
    
    // Check slug uniqueness
    $check = $conn->query("SELECT id FROM brands WHERE slug = '$slug' AND id != $brand_id");
    if($check && $check->num_rows > 0) {
        $slug = $slug . '-' . $brand_id;
    }
    
    $logo = $brand['logo'] ?? '';
    
    // Upload new logo if provided
    if(isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/brands/';
        if(!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if(in_array($ext, ['jpg','jpeg','png','gif','webp','svg'])) {
            $filename = 'brand_' . time() . '_' . rand(100,999) . '.' . $ext;
            if(move_uploaded_file($_FILES['logo']['tmp_name'], $upload_dir . $filename)) {
                if(!empty($logo) && file_exists($_SERVER['DOCUMENT_ROOT'] . $logo)) {
                    @unlink($_SERVER['DOCUMENT_ROOT'] . $logo);
                }
                $logo = '/uploads/brands/' . $filename;
            }
        }
    }
    
    // ===== UPDATE QUERY =====
    $stmt = $conn->prepare("UPDATE brands SET name=?, slug=?, logo=?, order_position=?, description=?, website=?, status=? WHERE id=?");
    $stmt->bind_param("sssissis", $name, $slug, $logo, $order, $description, $website, $status, $brand_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: /admin/brands/index.php?updated=1");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Brand - TechPinik Admin</title>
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
        .btn-submit { background: linear-gradient(135deg, #ffd166, #f0a500); color: #1a1a2e; border: none; padding: 12px 30px; border-radius: 40px; cursor: pointer; font-size: 14px; font-weight: 700; transition: 0.3s; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(255,209,102,0.4); }
        .btn-cancel { background: rgba(108,117,125,0.5); color: rgba(255,255,255,0.9); border: 1px solid rgba(255,255,255,0.08); padding: 12px 30px; border-radius: 40px; cursor: pointer; font-size: 14px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: 0.3s; }
        .btn-cancel:hover { background: rgba(108,117,125,0.7); transform: translateY(-2px); color: white; }
        
        .alert { padding: 14px 20px; border-radius: 16px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.08); }
        .alert-success { background: rgba(40,167,69,0.15); color: #90EE90; border-left: 4px solid #28a745; }
        .alert-error { background: rgba(220,53,69,0.15); color: #ff9999; border-left: 4px solid #dc3545; }
        .alert-close { background: none; border: none; font-size: 20px; cursor: pointer; color: inherit; opacity: 0.6; transition: 0.3s; }
        .alert-close:hover { opacity: 1; }
        
        .tabs { display: flex; gap: 8px; margin-bottom: 25px; flex-wrap: wrap; }
        .tab-btn { padding: 10px 24px; border: none; border-radius: 40px; cursor: pointer; font-size: 13px; font-weight: 600; background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.8); display: inline-flex; align-items: center; gap: 8px; text-decoration: none; transition: 0.3s; border: 1px solid rgba(255,255,255,0.08); }
        .tab-btn:hover { background: rgba(255,255,255,0.18); color: #fff; transform: translateY(-2px); }
        .tab-btn.active { background: linear-gradient(135deg, #ffd166, #f0a500); color: #1a1a2e; box-shadow: 0 4px 15px rgba(255,209,102,0.3); border-color: transparent; }
        .tab-content { display: none; animation: fadeIn 0.3s ease; }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 13px; color: #ffd166; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px 16px; border: 1px solid rgba(255,255,255,0.12); border-radius: 16px; font-size: 14px; background: rgba(255,255,255,0.06); color: #ffffff; transition: 0.3s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #ffd166; box-shadow: 0 0 0 4px rgba(255,209,102,0.08); background: rgba(255,255,255,0.1); }
        .form-group input::placeholder, .form-group textarea::placeholder { color: rgba(255,255,255,0.3); }
        .form-group select option { background: #2d2d5e; color: #fff; }
        .form-group small { display: block; font-size: 11px; color: rgba(255,255,255,0.35); margin-top: 4px; }
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        
        .logo-preview { margin-top: 10px; }
        .logo-preview img { max-width: 100px; max-height: 100px; border-radius: 10px; border: 2px solid rgba(255,255,255,0.2); padding: 5px; background: rgba(255,255,255,0.05); }
        .current-logo { margin-bottom: 10px; }
        .current-logo img { max-width: 80px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); padding: 3px; }
        
        .form-actions { margin-top: 30px; text-align: right; }
        
        @media (max-width: 992px) { 
            .main-content { margin-left: 0 !important; padding: 15px; } 
            .form-row { grid-template-columns: 1fr; } 
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<?php include __DIR__ . '/../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    
    <?php if($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <span><i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i> <?php echo $message; ?></span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-edit"></i> Edit Brand</h3>
            <a href="/admin/brands/index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Brands</a>
        </div>
        
        <div class="tabs">
            <a href="/admin/brands/index.php" class="tab-btn"><i class="fas fa-list"></i> Brand List</a>
            <a href="/admin/brands/add.php" class="tab-btn"><i class="fas fa-plus-circle"></i> Add Brand</a>
            <a href="/admin/brands/edit.php?id=<?php echo $brand_id; ?>" class="tab-btn active"><i class="fas fa-edit"></i> Edit Brand</a>
            <a href="/admin/brands/detail.php?id=<?php echo $brand_id; ?>" class="tab-btn"><i class="fas fa-eye"></i> View Brand</a>
        </div>
        
        <div class="tab-content active">
            <form method="POST" action="/admin/brands/edit.php?id=<?php echo $brand_id; ?>" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Brand Name <span style="color:#ff6b6b;">*</span></label>
                        <input type="text" name="name" required value="<?php echo htmlspecialchars($brand['name']); ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-sort-numeric-down"></i> Order Position</label>
                        <input type="number" name="order_position" value="<?php echo $brand['order_position']; ?>" placeholder="0">
                        <small>Lower number = higher priority</small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-globe"></i> Website URL</label>
                        <input type="url" name="website" value="<?php echo htmlspecialchars($brand['website'] ?? ''); ?>" placeholder="https://example.com">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-toggle-on"></i> Status</label>
                        <select name="status">
                            <option value="active" <?php echo ($brand['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($brand['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Description</label>
                    <textarea name="description" rows="3" placeholder="Brief description about this brand..."><?php echo htmlspecialchars($brand['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Current Logo</label>
                    <?php if($brand['logo']): ?>
                        <div class="current-logo">
                            <img src="<?php echo $site_url . ltrim($brand['logo'], '/'); ?>">
                        </div>
                    <?php else: ?>
                        <p style="color:rgba(255,255,255,0.4);">No logo uploaded</p>
                    <?php endif; ?>
                    <label style="margin-top:10px;"><i class="fas fa-upload"></i> Change Logo</label>
                    <input type="file" name="logo" accept="image/*" onchange="previewLogo(this)">
                    <small>Leave empty to keep current logo</small>
                    <div class="logo-preview" id="logoPreview" style="display:none;">
                        <img src="" alt="Logo Preview">
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="/admin/brands/index.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                    <button type="submit" name="update_brand" class="btn-submit"><i class="fas fa-save"></i> Update Brand</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function previewLogo(input) {
    const preview = document.getElementById('logoPreview');
    const img = preview.querySelector('img');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// ===== SIDEBAR TOGGLE =====
(function() {
    var sidebar = document.getElementById('techSidebar');
    var mainContent = document.getElementById('adminMainContent');
    function updateLayout() {
        if(sidebar && sidebar.classList.contains('collapsed')) {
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