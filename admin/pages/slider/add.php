<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
$config_file = __DIR__ . '/../../../config/config.php';
if (file_exists($config_file)) {
    require_once $config_file;
} else {
    die('Config file not found!');
}

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../../login.php');
    exit;
}

// ===== DATABASE =====
if (!function_exists('getDB')) {
    die('getDB() function not found!');
}
$conn = getDB();
if (!$conn) {
    die('Database connection failed!');
}

$site_url = defined('SITE_URL') ? SITE_URL : '';

// ===== CREATE TABLE IF NOT EXISTS =====
$table_check = $conn->query("SHOW TABLES LIKE 'banners'");
if($table_check && $table_check->num_rows == 0) {
    $conn->query("CREATE TABLE IF NOT EXISTS `banners` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `title` varchar(200) DEFAULT NULL,
        `subtitle` varchar(300) DEFAULT NULL,
        `image` varchar(255) NOT NULL,
        `button_link` varchar(500) DEFAULT NULL,
        `button_text` varchar(50) DEFAULT 'Shop Now',
        `position` varchar(20) DEFAULT 'slider',
        `order_position` int(11) DEFAULT 0,
        `status` varchar(20) DEFAULT 'active',
        `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// ===== GET POSITION =====
$position = isset($_GET['position']) ? $_GET['position'] : 'slider';
$valid_positions = ['slider', 'offer-1', 'offer-2'];
if(!in_array($position, $valid_positions)) $position = 'slider';

// ===== POSITION LABELS =====
$position_labels = [
    'slider'  => ['label' => 'Slider',         'icon' => 'sliders-h', 'note' => 'Homepage slider banner',        'size' => '1400x360 px'],
    'offer-1' => ['label' => 'Offer Banner 1', 'icon' => 'image',     'note' => 'Homepage Offer Banner #1',      'size' => '1400x170 px'],
    'offer-2' => ['label' => 'Offer Banner 2', 'icon' => 'image',     'note' => 'Homepage Offer Banner #2',      'size' => '1400x170 px']
];

$current = $position_labels[$position];

// ===== COUNT FOR TABS =====
$counts = ['slider' => 0, 'offer-1' => 0, 'offer-2' => 0];
$cnt_result = $conn->query("SELECT position, COUNT(*) as total FROM banners GROUP BY position");
if($cnt_result) {
    while($r = $cnt_result->fetch_assoc()) {
        if(isset($counts[$r['position']])) $counts[$r['position']] = $r['total'];
    }
}

$message = '';
$message_type = '';

// ===== HANDLE ADD =====
if(isset($_POST['add_banner'])) {
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $button_text = trim($_POST['button_text'] ?? 'Shop Now');
    $button_link = trim($_POST['button_link'] ?? '/shop');
    $order_position = intval($_POST['order_position'] ?? 0);
    $status = isset($_POST['status']) ? $_POST['status'] : 'active';
    $position = isset($_POST['position']) ? $_POST['position'] : 'slider';
    if(!in_array($position, $valid_positions)) $position = 'slider';
    
    $image_path = '';
    if(isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK && !empty($_FILES['image']['tmp_name'])) {
        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/banners/';
        if (!file_exists($upload_dir)) { mkdir($upload_dir, 0777, true); }
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if(in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $filename = 'banner_' . time() . '_' . uniqid() . '.' . $ext;
            if(move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
                $image_path = '/uploads/banners/' . $filename;
            } else {
                $message = "Failed to upload image!";
                $message_type = "error";
            }
        } else {
            $message = "Invalid image format! Allowed: JPG, PNG, WEBP, GIF";
            $message_type = "error";
        }
    } else {
        $message = "Banner image is required!";
        $message_type = "error";
    }
    
    if(empty($message)) {
        $stmt = $conn->prepare("INSERT INTO banners (title, subtitle, image, position, button_text, button_link, order_position, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if($stmt) {
            $stmt->bind_param("ssssssis", $title, $subtitle, $image_path, $position, $button_text, $button_link, $order_position, $status);
            if($stmt->execute()) {
                $stmt->close();
                header("Location: /admin/slider?tab=" . $position . "&added=1");
                exit;
            } else {
                $message = "Database error: " . $conn->error;
                $message_type = "error";
            }
            $stmt->close();
        } else {
            $message = "Prepare failed: " . $conn->error;
            $message_type = "error";
        }
    }
}

// Refresh counts after add attempt
$counts = ['slider' => 0, 'offer-1' => 0, 'offer-2' => 0];
$cnt_result = $conn->query("SELECT position, COUNT(*) as total FROM banners GROUP BY position");
if($cnt_result) {
    while($r = $cnt_result->fetch_assoc()) {
        if(isset($counts[$r['position']])) $counts[$r['position']] = $r['total'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Add <?php echo htmlspecialchars($current['label']); ?> - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 25%, #6a4c93 50%, #9d4edd 75%, #00b4d8 100%);
            background-attachment: fixed;
            background-size: 200% 200%;
            animation: bodyGradientShift 15s ease infinite;
            min-height: 100vh;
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
        
        .card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px);
            border-radius: 28px;
            padding: 25px;
            margin-bottom: 28px;
            border: 1px solid rgba(255, 255, 255, 0.2);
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
            font-size: 20px;
            font-weight: 700;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }
        .card-header h3 i { color: #ffd166; }
        .card-header p { color: rgba(255, 255, 255, 0.7); font-size: 12px; margin-top: 5px; }
        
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
            padding: 10px 22px; 
            border: none; 
            border-radius: 40px; 
            cursor: pointer; 
            font-size: 13px; 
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
        .tab-btn i { font-size: 13px; }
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
        
        .btn-submit { 
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            border: none; 
            padding: 12px 35px; 
            border-radius: 50px; 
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
            background: rgba(108, 117, 125, 0.6);
            color: white; 
            border: none; 
            padding: 12px 35px; 
            border-radius: 50px; 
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
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 13px; color: #ffd166; }
        .form-group label i { margin-right: 6px; }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            font-size: 14px;
            transition: 0.3s;
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
        }
        .form-group input::placeholder { color: rgba(255,255,255,0.5); }
        .form-group input:focus, .form-group select:focus {
            border-color: #ffd166;
            outline: none;
            box-shadow: 0 0 0 3px rgba(255, 209, 102, 0.2);
        }
        .form-group select option { background: #1a1a2e; color: #ffffff; }
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .help-text {
            font-size: 11px;
            color: rgba(255,255,255,0.5);
            margin-top: 4px;
            display: block;
        }
        
        .info-box {
            background: rgba(23, 162, 184, 0.15);
            border-left: 4px solid #17a2b8;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            color: #a0e9ff;
            font-size: 13px;
        }
        .info-box i { color: #17a2b8; margin-right: 6px; }
        
        .alert {
            padding: 15px 20px;
            border-radius: 16px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            backdrop-filter: blur(10px);
            animation: slideDown 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .alert-success { background: rgba(40, 167, 69, 0.2); color: #88ff9e; border-left: 4px solid #28a745; }
        .alert-error { background: rgba(220, 53, 69, 0.2); color: #ffaaaa; border-left: 4px solid #dc3545; }
        .alert-close { background: none; border: none; font-size: 20px; cursor: pointer; opacity: 0.7; color: #fff; }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #ffd166; border-radius: 10px; }
        
        @media (max-width: 992px) {
            .main-content { margin-left: 0 !important; padding: 15px; }
            .form-row { grid-template-columns: 1fr; }
            .tab-header { flex-direction: column; align-items: flex-start; }
        }
        @media (max-width: 550px) {
            .main-content { padding: 12px; margin-top: 60px; }
            .card { padding: 15px; }
            .tab-btn { padding: 8px 14px; font-size: 11px; }
            .btn-submit, .btn-cancel { padding: 10px 20px; font-size: 13px; }
        }
    </style>
</head>
<body>

<?php include '../../includes/sidebar.php'; ?>
<?php include '../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    <div class="card">
        <div class="card-header">
            <div>
                <h3><i class="fas fa-plus-circle"></i> Add <?php echo htmlspecialchars($current['label']); ?></h3>
                <p><?php echo htmlspecialchars($current['note']); ?></p>
            </div>
        </div>
        
        <!-- ===== TABS ===== -->
        <div class="tab-header">
            <div class="tabs">
                <a href="/admin/slider?tab=slider" class="tab-btn <?php echo $position == 'slider' ? 'active' : ''; ?>">
                    <i class="fas fa-sliders-h"></i> Slider (<?php echo $counts['slider']; ?>)
                </a>
                <a href="/admin/slider?tab=offer-1" class="tab-btn <?php echo $position == 'offer-1' ? 'active' : ''; ?>">
                    <i class="fas fa-image"></i> Offer 1 (<?php echo $counts['offer-1']; ?>)
                </a>
                <a href="/admin/slider?tab=offer-2" class="tab-btn <?php echo $position == 'offer-2' ? 'active' : ''; ?>">
                    <i class="fas fa-image"></i> Offer 2 (<?php echo $counts['offer-2']; ?>)
                </a>
                <a href="/admin/slider/add?position=<?php echo $position; ?>" class="tab-btn active">
                    <i class="fas fa-plus-circle"></i> Add
                </a>
            </div>
        </div>
        
        <div class="info-box">
            <i class="fas fa-info-circle"></i>
            <strong>Recommended size:</strong> <?php echo $current['size']; ?> — this banner will appear as <strong><?php echo $current['label']; ?></strong> on the homepage.
        </div>
        
        <?php if($message): ?>
        <div class="alert alert-<?php echo $message_type; ?>" id="alertMsg">
            <span><i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i> <?php echo htmlspecialchars($message); ?></span>
            <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="/admin/slider/add?position=<?php echo $position; ?>" enctype="multipart/form-data">
            <input type="hidden" name="position" value="<?php echo $position; ?>">
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-sort-numeric-down"></i> Order Position</label>
                    <input type="number" name="order_position" value="0" placeholder="0 = first">
                    <span class="help-text">Lower number appears first</span>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-toggle-on"></i> Status</label>
                    <select name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            
            <?php if($position == 'slider'): ?>
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Title</label>
                    <input type="text" name="title" placeholder="e.g., Welcome to TechPinik">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-paragraph"></i> Subtitle</label>
                    <input type="text" name="subtitle" placeholder="e.g., Best Tech Accessories Shop">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-link"></i> Button Text</label>
                    <input type="text" name="button_text" value="Shop Now" placeholder="Shop Now">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-external-link-alt"></i> Button Link</label>
                    <input type="text" name="button_link" value="/shop" placeholder="/shop">
                </div>
            </div>
            <?php else: ?>
            <div class="form-group">
                <label><i class="fas fa-external-link-alt"></i> Banner Link</label>
                <input type="text" name="button_link" value="/shop" placeholder="/combo or /shop">
                <span class="help-text">Banner-এ ক্লিক করলে যেখানে যাবে (e.g., /combo, /shop)</span>
                <input type="hidden" name="title" value="Offer Banner">
                <input type="hidden" name="subtitle" value="">
                <input type="hidden" name="button_text" value="">
            </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label><i class="fas fa-image"></i> Banner Image *</label>
                <input type="file" name="image" accept="image/*" required>
                <span class="help-text">
                    <strong>Recommended:</strong> <?php echo $current['size']; ?><br>
                    Supported formats: JPG, PNG, WEBP, GIF | Max 2MB
                </span>
            </div>
            
            <div style="margin-top: 25px; text-align: right;">
                <a href="/admin/slider?tab=<?php echo $position; ?>" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                <button type="submit" name="add_banner" class="btn-submit"><i class="fas fa-save"></i> Add <?php echo htmlspecialchars($current['label']); ?></button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    var sidebar = document.getElementById('techSidebar');
    var mainContent = document.getElementById('adminMainContent');
    function updateLayout() {
        if(sidebar && sidebar.classList.contains('collapsed')) {
            if(mainContent) mainContent.classList.add('collapsed');
        } else {
            if(mainContent) mainContent.classList.remove('collapsed');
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