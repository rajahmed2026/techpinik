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

// ===== GET BRAND =====
$brand_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if($brand_id == 0) {
    header('Location: index.php');
    exit;
}

$result = $conn->query("SELECT * FROM brands WHERE id = $brand_id");
$brand = $result->fetch_assoc();
if(!$brand) {
    header('Location: index.php');
    exit;
}

// ===== GET PRODUCT COUNT FOR THIS BRAND =====
$product_count = 0;
$prod_query = $conn->query("SELECT COUNT(*) as total FROM products WHERE brand_id = $brand_id");
if($prod_query && $prod_query->num_rows > 0) {
    $prod_row = $prod_query->fetch_assoc();
    $product_count = $prod_row['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brand Details - TechPinik Admin</title>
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
        .info-value a { color: #ffd166; text-decoration: none; }
        .info-value a:hover { text-decoration: underline; }
        
        .status-badge { padding: 4px 14px; border-radius: 20px; font-size: 11px; display: inline-block; font-weight: 600; text-transform: capitalize; }
        .status-active { background: rgba(40,167,69,0.2); color: #90EE90; }
        .status-inactive { background: rgba(220,53,69,0.2); color: #ff9999; }
        
        .brand-logo-large { max-width: 150px; max-height: 150px; border-radius: 15px; border: 2px solid rgba(255,255,255,0.15); padding: 10px; background: rgba(255,255,255,0.05); }
        .brand-logo-fallback { width: 150px; height: 150px; background: rgba(255,255,255,0.05); border-radius: 15px; display: flex; align-items: center; justify-content: center; border: 2px solid rgba(255,255,255,0.15); }
        .brand-logo-fallback i { font-size: 60px; color: #ffd166; }
        
        @media (max-width: 992px) { .main-content { margin-left: 0 !important; padding: 15px; } .info-row { flex-direction: column; } .info-label { width: 100%; margin-bottom: 5px; } }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<?php include __DIR__ . '/../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-eye"></i> Brand Details</h3>
            <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Brands</a>
        </div>
        
                <div class="tabs">
                    <a href="../brands" class="tab-btn"><i class="fas fa-list"></i> Brand List</a>
                    <a href="../brands/add" class="tab-btn"><i class="fas fa-plus-circle"></i> Add Brand</a>
                    <a href="../brands/edit?id=<?php echo $brand_id; ?>" class="tab-btn"><i class="fas fa-edit"></i> Edit Brand</a>
                    <a href="../brands/detail?id=<?php echo $brand_id; ?>" class="tab-btn active"><i class="fas fa-eye"></i> View Brand</a>
                </div>
        
        <div class="tab-content active">
            
            <div style="display: flex; gap: 30px; flex-wrap: wrap; margin-bottom: 20px;">
                <div>
                    <?php if($brand['logo']): ?>
                        <img src="<?php echo $site_url . ltrim($brand['logo'], '/'); ?>" class="brand-logo-large" alt="<?php echo htmlspecialchars($brand['name']); ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="brand-logo-fallback" style="display:none;"><i class="fas fa-building"></i></div>
                    <?php else: ?>
                        <div class="brand-logo-fallback"><i class="fas fa-building"></i></div>
                    <?php endif; ?>
                </div>
                <div style="flex:1; min-width:200px;">
                    <div class="info-row" style="border-top: 1px solid rgba(255,255,255,0.06);">
                        <div class="info-label">Brand ID:</div>
                        <div class="info-value"><strong>#<?php echo $brand['id']; ?></strong></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Brand Name:</div>
                        <div class="info-value"><strong style="font-size:18px; color:#ffd166;"><?php echo htmlspecialchars($brand['name']); ?></strong></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Slug:</div>
                        <div class="info-value"><code style="color:#ffd166; background:rgba(0,0,0,0.3); padding:2px 8px; border-radius:4px;"><?php echo htmlspecialchars($brand['slug']); ?></code></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Order Position:</div>
                        <div class="info-value"><?php echo $brand['order_position']; ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Status:</div>
                        <div class="info-value">
                            <span class="status-badge <?php echo $brand['status'] == 'active' ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo ucfirst($brand['status']); ?>
                            </span>
                        </div>
                    </div>
                    <?php if(!empty($brand['website'])): ?>
                    <div class="info-row">
                        <div class="info-label">Website:</div>
                        <div class="info-value"><a href="<?php echo htmlspecialchars($brand['website']); ?>" target="_blank"><i class="fas fa-external-link-alt"></i> <?php echo htmlspecialchars($brand['website']); ?></a></div>
                    </div>
                    <?php endif; ?>
                    <div class="info-row">
                        <div class="info-label">Total Products:</div>
                        <div class="info-value"><strong style="color:#ffd166;"><?php echo $product_count; ?></strong> products</div>
                    </div>
                    <?php if(!empty($brand['created_at'])): ?>
                    <div class="info-row" style="border-bottom: none;">
                        <div class="info-label">Created At:</div>
                        <div class="info-value"><?php echo date('d M Y, h:i A', strtotime($brand['created_at'])); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if(!empty($brand['description'])): ?>
            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.06);">
                <h4 style="color:#ffd166; font-size:15px; margin-bottom:10px;"><i class="fas fa-align-left"></i> Description</h4>
                <p style="color:rgba(255,255,255,0.8); line-height:1.8;"><?php echo nl2br(htmlspecialchars($brand['description'])); ?></p>
            </div>
            <?php endif; ?>
            
            <div style="margin-top: 30px; text-align: right;">
                <a href="edit?id=<?php echo $brand_id; ?>" class="btn-submit"><i class="fas fa-edit"></i> Edit Brand</a>
            </div>
        </div>
    </div>
</div>

<script>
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