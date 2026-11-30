<?php
// =============================================
// TECH PINIK - ADMIN ABOUT PAGE
// =============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD MAIN CONFIG =====
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    header('Location: ' . SITE_URL . '/admin/login.php');
    exit;
}

// ===== GET DATABASE CONNECTION =====
$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;
$site_url = SITE_URL;

// ===== GET VISITOR DATA =====
if (!isset($_SESSION['today_visitor']) || !isset($_SESSION['total_visitor'])) {
    $counter_file = __DIR__ . '/../../../data/visitor_counter.json';
    if (file_exists($counter_file)) {
        $data = json_decode(file_get_contents($counter_file), true);
        $today_visitor = $data['today'] ?? 0;
        $total_visitor = $data['total'] ?? 0;
        $_SESSION['today_visitor'] = $today_visitor;
        $_SESSION['total_visitor'] = $total_visitor;
    } else {
        $today_visitor = 0;
        $total_visitor = 0;
    }
} else {
    $today_visitor = $_SESSION['today_visitor'];
    $total_visitor = $_SESSION['total_visitor'];
}

// ===== CREATE ABOUT_US TABLE IF NOT EXISTS =====
$table_check = $conn->query("SHOW TABLES LIKE 'about_us'");
if ($table_check->num_rows == 0) {
    $conn->query("CREATE TABLE IF NOT EXISTS `about_us` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `title` varchar(200) DEFAULT 'About Us',
        `heading` varchar(200) DEFAULT NULL,
        `content` longtext DEFAULT NULL,
        `mission_text` text DEFAULT NULL,
        `vision_text` text DEFAULT NULL,
        `values_text` text DEFAULT NULL,
        `image` varchar(255) DEFAULT NULL,
        `image_alt` varchar(200) DEFAULT NULL,
        `video_url` varchar(500) DEFAULT NULL,
        `why_choose_us` longtext DEFAULT NULL,
        `stats` longtext DEFAULT NULL,
        `team_members` longtext DEFAULT NULL,
        `meta_title` varchar(200) DEFAULT NULL,
        `meta_description` text DEFAULT NULL,
        `meta_keywords` text DEFAULT NULL,
        `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    $default_why = json_encode([
        ['icon' => 'fa-truck-fast', 'title' => 'Fast Delivery', 'description' => 'Free delivery on orders over ৳5000'],
        ['icon' => 'fa-rotate-left', 'title' => 'Easy Returns', 'description' => '7 days return policy'],
        ['icon' => 'fa-lock', 'title' => 'Secure Payment', 'description' => '100% secure payment'],
        ['icon' => 'fa-headset', 'title' => '24/7 Support', 'description' => 'Dedicated customer support']
    ]);
    $default_stats = json_encode([
        ['number' => '5000+', 'label' => 'Happy Customers'],
        ['number' => '1000+', 'label' => 'Products Sold'],
        ['number' => '50+', 'label' => 'Brand Partners'],
        ['number' => '24/7', 'label' => 'Support Available']
    ]);
    $default_team = json_encode([
        ['name' => 'John Doe', 'position' => 'CEO & Founder', 'bio' => 'Tech enthusiast with 15+ years experience'],
        ['name' => 'Jane Smith', 'position' => 'Operations Manager', 'bio' => 'Expert in supply chain management']
    ]);
    
    $conn->query("INSERT INTO about_us (id, title, heading, content, mission_text, vision_text, values_text, why_choose_us, stats, team_members) VALUES (1, 'About Us', 'About TechPinik', '<p>TechPinik is a leading IT solution provider in Bangladesh...</p>', 'To provide high-quality tech products at affordable prices.', 'To become the most trusted IT solution provider in Bangladesh.', 'Integrity, Quality, Innovation', '$default_why', '$default_stats', '$default_team')");
}

// ===== HELPER FUNCTIONS =====
function safeCount($conn, $table) {
    $check = $conn->query("SHOW TABLES LIKE '$table'");
    if ($check && $check->num_rows > 0) {
        $result = $conn->query("SELECT COUNT(*) as total FROM $table");
        return $result ? $result->fetch_assoc()['total'] : 0;
    }
    return 0;
}

$total_products = safeCount($conn, 'products');
$total_orders = safeCount($conn, 'orders');

// ===== FETCH ABOUT DATA =====
$about = [];
$about_query = $conn->query("SELECT * FROM about_us WHERE id = 1");
if ($about_query && $about_query->num_rows > 0) {
    $about = $about_query->fetch_assoc();
}

$why_items = json_decode($about['why_choose_us'] ?? '', true);
$stats_items = json_decode($about['stats'] ?? '', true);
$team_items = json_decode($about['team_members'] ?? '', true);

if (!is_array($why_items)) $why_items = [];
if (!is_array($stats_items)) $stats_items = [];
if (!is_array($team_items)) $team_items = [];

$message = '';
$message_type = '';

// ===== UPDATE ABOUT =====
if (isset($_POST['update_about'])) {
    $title = trim($_POST['title']);
    $heading = trim($_POST['heading']);
    $content = $_POST['content'];
    $mission = trim($_POST['mission_text']);
    $vision = trim($_POST['vision_text']);
    $values = trim($_POST['values_text']);
    $image_alt = trim($_POST['image_alt']);
    $video_url = trim($_POST['video_url']);
    $meta_title = trim($_POST['meta_title']);
    $meta_desc = trim($_POST['meta_description']);
    $meta_keys = trim($_POST['meta_keywords']);
    
    // Process Why Choose Us
    $why_icons = $_POST['why_icon'] ?? [];
    $why_titles = $_POST['why_title'] ?? [];
    $why_descs = $_POST['why_desc'] ?? [];
    $new_why = [];
    for ($i = 0; $i < count($why_titles); $i++) {
        if (!empty($why_titles[$i])) {
            $new_why[] = [
                'icon' => $why_icons[$i] ?? 'fa-star',
                'title' => $why_titles[$i],
                'description' => $why_descs[$i] ?? ''
            ];
        }
    }
    
    // Process Statistics
    $stat_nums = $_POST['stat_number'] ?? [];
    $stat_labels = $_POST['stat_label'] ?? [];
    $new_stats = [];
    for ($i = 0; $i < count($stat_nums); $i++) {
        if (!empty($stat_nums[$i])) {
            $new_stats[] = [
                'number' => $stat_nums[$i],
                'label' => $stat_labels[$i] ?? ''
            ];
        }
    }
    
    // Process Team Members
    $team_names = $_POST['team_name'] ?? [];
    $team_positions = $_POST['team_position'] ?? [];
    $team_bios = $_POST['team_bio'] ?? [];
    $new_team = [];
    for ($i = 0; $i < count($team_names); $i++) {
        if (!empty($team_names[$i])) {
            $new_team[] = [
                'name' => $team_names[$i],
                'position' => $team_positions[$i] ?? '',
                'bio' => $team_bios[$i] ?? ''
            ];
        }
    }
    
    // Handle Image Upload
    $image_path = $about['image'] ?? '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../../../uploads/about/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $filename = 'about_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
                $image_path = '/uploads/about/' . $filename;
            }
        }
    }
    
    // Prepare and execute update
    $stmt = $conn->prepare("UPDATE about_us SET title=?, heading=?, content=?, mission_text=?, vision_text=?, values_text=?, image=?, image_alt=?, video_url=?, why_choose_us=?, stats=?, team_members=?, meta_title=?, meta_description=?, meta_keywords=? WHERE id=1");
    $why_json = json_encode($new_why);
    $stats_json = json_encode($new_stats);
    $team_json = json_encode($new_team);
    $stmt->bind_param("sssssssssssssss", $title, $heading, $content, $mission, $vision, $values, $image_path, $image_alt, $video_url, $why_json, $stats_json, $team_json, $meta_title, $meta_desc, $meta_keys);
    
    if ($stmt->execute()) {
        $message = "About Us page updated successfully!";
        $message_type = "success";
        
        // ===== RELOAD DATA AFTER UPDATE =====
        $about_query = $conn->query("SELECT * FROM about_us WHERE id = 1");
        if ($about_query && $about_query->num_rows > 0) {
            $about = $about_query->fetch_assoc();
            $why_items = json_decode($about['why_choose_us'] ?? '', true);
            $stats_items = json_decode($about['stats'] ?? '', true);
            $team_items = json_decode($about['team_members'] ?? '', true);
            if (!is_array($why_items)) $why_items = [];
            if (!is_array($stats_items)) $stats_items = [];
            if (!is_array($team_items)) $team_items = [];
        }
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "error";
    }
    $stmt->close();
}

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'general';
$page_title = "About Us - TechPinik Admin";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- ===== CKEDITOR CDN ===== -->
    <script src="https://cdn.ckeditor.com/4.25.1-lts/standard/ckeditor.js"></script>
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
            background-attachment: fixed;
            min-height: 100vh;
        }
        
        .main-content { 
            margin-top: 70px; 
            margin-left: 260px;
            padding: 25px; 
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .main-content.collapsed { margin-left: 70px; }
        
        .card { 
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(12px);
            border-radius: 24px; 
            padding: 28px 30px; 
            margin-bottom: 25px; 
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .card h3 { 
            font-size: 20px; 
            color: #ffffff; 
            margin-bottom: 22px; 
            padding-bottom: 12px; 
            border-bottom: 2px solid #fbbf24; 
            display: inline-block; 
            font-weight: 700;
        }
        .card h3 i { color: #fbbf24; margin-right: 10px; }
        
        .alert { 
            padding: 16px 22px; 
            border-radius: 16px; 
            margin-bottom: 22px; 
            animation: slideIn 0.4s ease; 
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .alert-success { color: #34d399; }
        .alert-error { color: #f87171; }
        .alert-content { display: flex; align-items: center; gap: 12px; }
        .alert-content i { font-size: 20px; }
        .alert-content span { flex: 1; font-weight: 500; }
        .alert-close { background: none; border: none; font-size: 20px; cursor: pointer; color: inherit; opacity: 0.6; padding: 0 5px; }
        .alert-close:hover { opacity: 1; }
        @keyframes slideIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        
        .custom-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            background: rgba(0, 0, 0, 0.25);
            padding: 8px;
            border-radius: 60px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .tab-btn {
            padding: 12px 28px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.08);
            color: rgba(255, 255, 255, 0.6);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: 'Inter', sans-serif;
        }
        .tab-btn i { font-size: 14px; }
        .tab-btn:hover { background: rgba(255, 255, 255, 0.15); color: #fbbf24; }
        .tab-btn.active { background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #1a1a2e; box-shadow: 0 4px 16px rgba(251, 191, 36, 0.3); }
        .tab-content { display: none; animation: fadeIn 0.35s ease; }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 600; 
            font-size: 13px; 
            color: #fbbf24; 
        }
        .form-group label i { margin-right: 6px; }
        .form-group input, .form-group select, .form-group textarea { 
            width: 100%; 
            padding: 12px 16px; 
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px; 
            font-size: 14px; 
            transition: all 0.3s; 
            background: rgba(255, 255, 255, 0.06);
            color: #ffffff;
            font-family: 'Inter', sans-serif;
        }
        .form-group input::placeholder, .form-group textarea::placeholder {
            color: rgba(255, 255, 255, 0.3);
        }
        .form-group input:focus, .form-group textarea:focus { 
            border-color: #fbbf24; 
            outline: none; 
            box-shadow: 0 0 0 3px rgba(251, 191, 36, 0.15);
        }
        .form-group textarea { resize: vertical; min-height: 100px; }
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        
        .btn-submit { 
            background: linear-gradient(135deg, #fbbf24, #f59e0b); 
            color: #1a1a2e; 
            border: none; 
            padding: 14px 40px; 
            border-radius: 50px; 
            cursor: pointer; 
            font-size: 14px; 
            font-weight: 700; 
            transition: all 0.3s; 
            font-family: 'Inter', sans-serif;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(251, 191, 36, 0.4); }
        .btn-preview { 
            background: rgba(255, 255, 255, 0.08);
            color: white; 
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 14px 35px; 
            border-radius: 50px; 
            font-size: 14px; 
            font-weight: 600; 
            text-decoration: none; 
            display: inline-block; 
            margin-left: 12px; 
            transition: all 0.3s; 
        }
        .btn-preview:hover { background: rgba(255, 255, 255, 0.15); color: white; }
        .current-image { margin-bottom: 12px; }
        .current-image img { max-width: 160px; border-radius: 14px; border: 1px solid rgba(255, 255, 255, 0.1); padding: 6px; background: rgba(0, 0, 0, 0.2); }
        .dynamic-item { 
            background: rgba(255, 255, 255, 0.04);
            padding: 22px; 
            border-radius: 16px; 
            margin-bottom: 16px; 
            border: 1px solid rgba(255, 255, 255, 0.06);
        }
        .btn-add { 
            background: linear-gradient(135deg, #10b981, #059669);
            color: white; 
            border: none; 
            padding: 10px 28px; 
            border-radius: 30px; 
            cursor: pointer; 
            margin-top: 10px; 
            font-size: 13px; 
            font-weight: 600; 
            transition: all 0.3s; 
            font-family: 'Inter', sans-serif;
        }
        .btn-add:hover { background: linear-gradient(135deg, #34d399, #10b981); transform: translateY(-2px); }
        .btn-remove { 
            background: rgba(239, 68, 68, 0.2);
            color: #f87171; 
            border: 1px solid rgba(239, 68, 68, 0.2);
            padding: 6px 18px; 
            border-radius: 20px; 
            cursor: pointer; 
            font-size: 12px; 
            margin-top: 10px; 
            transition: all 0.3s; 
            font-family: 'Inter', sans-serif;
        }
        .btn-remove:hover { background: rgba(239, 68, 68, 0.3); }
        
        .text-muted { color: rgba(255, 255, 255, 0.4); font-size: 12px; display: block; margin-top: 4px; }
        
        /* ===== CKEDITOR DARK THEME ===== */
        .cke {
            background: #1a1a2e !important;
            border-color: rgba(255, 255, 255, 0.15) !important;
            border-radius: 12px !important;
            overflow: hidden;
        }
        .cke_top, .cke_bottom {
            background: rgba(0, 0, 0, 0.5) !important;
            border-color: rgba(255, 255, 255, 0.05) !important;
        }
        .cke_chrome {
            border-color: rgba(255, 255, 255, 0.15) !important;
            border-radius: 12px !important;
        }
        .cke_toolgroup {
            background: rgba(255, 255, 255, 0.08) !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
        }
        .cke_button {
            color: rgba(255, 255, 255, 0.9) !important;
        }
        .cke_button:hover {
            background: rgba(255, 255, 255, 0.2) !important;
        }
        .cke_button_icon {
            filter: brightness(0) invert(1) !important;
        }
        .cke_panel {
            background: #1a1a2e !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
        }
        .cke_panel_item {
            color: #ffffff !important;
        }
        .cke_panel_item:hover {
            background: rgba(255, 255, 255, 0.1) !important;
        }
        .cke_editable {
            background-color: #1a1a2e !important;
            color: #ffffff !important;
            min-height: 300px !important;
        }
        .cke_editable * {
            color: #ffffff !important;
        }
        .cke_editable a {
            color: #fbbf24 !important;
        }
        .cke_editable a:hover {
            color: #fcd34d !important;
        }
        .cke_editable h1, .cke_editable h2, .cke_editable h3, .cke_editable h4 {
            color: #ffffff !important;
        }
        .cke_editable p {
            color: #e5e5e5 !important;
        }
        .cke_editable ul, .cke_editable ol {
            color: #e5e5e5 !important;
        }
        
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.05); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(251, 191, 36, 0.3); border-radius: 10px; }
        
        @media (max-width: 992px) { 
            .main-content { margin-left: 0 !important; padding: 15px; }
            .form-row { grid-template-columns: 1fr; }
            .custom-tabs { border-radius: 30px; }
            .tab-btn { padding: 10px 20px; font-size: 12px; }
            .card { padding: 20px; }
        }
        @media (max-width: 600px) {
            .tab-btn { padding: 8px 16px; font-size: 11px; flex: 1; justify-content: center; }
            .card { padding: 16px; }
            .btn-submit, .btn-preview { padding: 12px 25px; font-size: 13px; width: 100%; margin-left: 0; margin-top: 8px; text-align: center; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<?php include __DIR__ . '/../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    
    <?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>" id="alertMessage">
        <div class="alert-content">
            <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
            <button class="alert-close" onclick="closeAlert()">&times;</button>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="card">
        <h3><i class="fas fa-info-circle"></i> About Us Content Manager</h3>
        
        <div class="custom-tabs">
            <button class="tab-btn <?php echo $active_tab == 'general' ? 'active' : ''; ?>" data-tab="general">
                <i class="fas fa-home"></i> General
            </button>
            <button class="tab-btn <?php echo $active_tab == 'features' ? 'active' : ''; ?>" data-tab="features">
                <i class="fas fa-star"></i> Why Choose Us
            </button>
            <button class="tab-btn <?php echo $active_tab == 'stats' ? 'active' : ''; ?>" data-tab="stats">
                <i class="fas fa-chart-line"></i> Statistics
            </button>
            <button class="tab-btn <?php echo $active_tab == 'team' ? 'active' : ''; ?>" data-tab="team">
                <i class="fas fa-users"></i> Team
            </button>
            <button class="tab-btn <?php echo $active_tab == 'seo' ? 'active' : ''; ?>" data-tab="seo">
                <i class="fas fa-search"></i> SEO
            </button>
        </div>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <!-- ===== TAB 1: GENERAL ===== -->
            <div id="tab-general" class="tab-content <?php echo $active_tab == 'general' ? 'active' : ''; ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Page Title</label>
                        <input type="text" name="title" value="<?php echo htmlspecialchars($about['title'] ?? 'About Us'); ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Heading</label>
                        <input type="text" name="heading" value="<?php echo htmlspecialchars($about['heading'] ?? 'About TechPinik'); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-paragraph"></i> Main Content</label>
                    <textarea name="content" id="editor" rows="10"><?php echo htmlspecialchars($about['content'] ?? ''); ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-bullseye"></i> Mission Statement</label>
                        <textarea name="mission_text" rows="3"><?php echo htmlspecialchars($about['mission_text'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-eye"></i> Vision Statement</label>
                        <textarea name="vision_text" rows="3"><?php echo htmlspecialchars($about['vision_text'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-gem"></i> Core Values <span class="text-muted">(comma separated)</span></label>
                    <input type="text" name="values_text" value="<?php echo htmlspecialchars($about['values_text'] ?? ''); ?>" placeholder="Integrity, Quality, Innovation, Customer First">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-image"></i> Featured Image</label>
                        <?php if (!empty($about['image'])): ?>
                        <div class="current-image">
                            <img src="<?php echo $site_url . $about['image']; ?>" alt="Current Image">
                        </div>
                        <?php endif; ?>
                        <input type="file" name="image" accept="image/*">
                        <span class="text-muted">Recommended: 800x600px</span>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Image Alt Text</label>
                        <input type="text" name="image_alt" value="<?php echo htmlspecialchars($about['image_alt'] ?? ''); ?>" placeholder="About TechPinik image">
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-video"></i> Video URL <span class="text-muted">(YouTube embed)</span></label>
                    <input type="url" name="video_url" value="<?php echo htmlspecialchars($about['video_url'] ?? ''); ?>" placeholder="https://www.youtube.com/embed/...">
                </div>
            </div>
            
            <!-- ===== TAB 2: WHY CHOOSE US ===== -->
            <div id="tab-features" class="tab-content <?php echo $active_tab == 'features' ? 'active' : ''; ?>">
                <div id="features-container">
                    <?php if (empty($why_items)): ?>
                    <div class="dynamic-item">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Icon Class</label>
                                <input type="text" name="why_icon[]" placeholder="fa-truck-fast">
                            </div>
                            <div class="form-group">
                                <label>Title</label>
                                <input type="text" name="why_title[]" placeholder="Fast Delivery">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <input type="text" name="why_desc[]" placeholder="Free delivery on orders over ৳5000">
                        </div>
                        <button type="button" class="btn-remove" onclick="removeItem(this)"><i class="fas fa-trash"></i> Remove</button>
                    </div>
                    <?php else: ?>
                        <?php foreach ($why_items as $item): ?>
                        <div class="dynamic-item">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Icon Class</label>
                                    <input type="text" name="why_icon[]" value="<?php echo htmlspecialchars($item['icon'] ?? ''); ?>" placeholder="fa-truck-fast">
                                </div>
                                <div class="form-group">
                                    <label>Title</label>
                                    <input type="text" name="why_title[]" value="<?php echo htmlspecialchars($item['title'] ?? ''); ?>" placeholder="Fast Delivery">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Description</label>
                                <input type="text" name="why_desc[]" value="<?php echo htmlspecialchars($item['description'] ?? ''); ?>" placeholder="Free delivery on orders over ৳5000">
                            </div>
                            <button type="button" class="btn-remove" onclick="removeItem(this)"><i class="fas fa-trash"></i> Remove</button>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn-add" onclick="addFeature()"><i class="fas fa-plus"></i> Add Feature</button>
            </div>
            
            <!-- ===== TAB 3: STATISTICS ===== -->
            <div id="tab-stats" class="tab-content <?php echo $active_tab == 'stats' ? 'active' : ''; ?>">
                <div id="stats-container">
                    <?php if (empty($stats_items)): ?>
                    <div class="dynamic-item">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Number</label>
                                <input type="text" name="stat_number[]" placeholder="5000+">
                            </div>
                            <div class="form-group">
                                <label>Label</label>
                                <input type="text" name="stat_label[]" placeholder="Happy Customers">
                            </div>
                        </div>
                        <button type="button" class="btn-remove" onclick="removeItem(this)"><i class="fas fa-trash"></i> Remove</button>
                    </div>
                    <?php else: ?>
                        <?php foreach ($stats_items as $item): ?>
                        <div class="dynamic-item">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Number</label>
                                    <input type="text" name="stat_number[]" value="<?php echo htmlspecialchars($item['number'] ?? ''); ?>" placeholder="5000+">
                                </div>
                                <div class="form-group">
                                    <label>Label</label>
                                    <input type="text" name="stat_label[]" value="<?php echo htmlspecialchars($item['label'] ?? ''); ?>" placeholder="Happy Customers">
                                </div>
                            </div>
                            <button type="button" class="btn-remove" onclick="removeItem(this)"><i class="fas fa-trash"></i> Remove</button>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn-add" onclick="addStat()"><i class="fas fa-plus"></i> Add Statistic</button>
            </div>
            
            <!-- ===== TAB 4: TEAM ===== -->
            <div id="tab-team" class="tab-content <?php echo $active_tab == 'team' ? 'active' : ''; ?>">
                <div id="team-container">
                    <?php if (empty($team_items)): ?>
                    <div class="dynamic-item">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Name</label>
                                <input type="text" name="team_name[]" placeholder="John Doe">
                            </div>
                            <div class="form-group">
                                <label>Position</label>
                                <input type="text" name="team_position[]" placeholder="CEO & Founder">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Bio</label>
                            <textarea name="team_bio[]" rows="2" placeholder="Brief biography..."></textarea>
                        </div>
                        <button type="button" class="btn-remove" onclick="removeItem(this)"><i class="fas fa-trash"></i> Remove</button>
                    </div>
                    <?php else: ?>
                        <?php foreach ($team_items as $item): ?>
                        <div class="dynamic-item">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Name</label>
                                    <input type="text" name="team_name[]" value="<?php echo htmlspecialchars($item['name'] ?? ''); ?>" placeholder="John Doe">
                                </div>
                                <div class="form-group">
                                    <label>Position</label>
                                    <input type="text" name="team_position[]" value="<?php echo htmlspecialchars($item['position'] ?? ''); ?>" placeholder="CEO & Founder">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Bio</label>
                                <textarea name="team_bio[]" rows="2" placeholder="Brief biography..."><?php echo htmlspecialchars($item['bio'] ?? ''); ?></textarea>
                            </div>
                            <button type="button" class="btn-remove" onclick="removeItem(this)"><i class="fas fa-trash"></i> Remove</button>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn-add" onclick="addTeam()"><i class="fas fa-plus"></i> Add Team Member</button>
            </div>
            
            <!-- ===== TAB 5: SEO ===== -->
            <div id="tab-seo" class="tab-content <?php echo $active_tab == 'seo' ? 'active' : ''; ?>">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Meta Title</label>
                    <input type="text" name="meta_title" value="<?php echo htmlspecialchars($about['meta_title'] ?? ''); ?>" placeholder="About Us - TechPinik">
                    <span class="text-muted">Recommended length: 50-60 characters</span>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Meta Description</label>
                    <textarea name="meta_description" rows="3" placeholder="Learn about TechPinik - your trusted IT solution partner in Bangladesh."><?php echo htmlspecialchars($about['meta_description'] ?? ''); ?></textarea>
                    <span class="text-muted">Recommended length: 150-160 characters</span>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-key"></i> Meta Keywords</label>
                    <input type="text" name="meta_keywords" value="<?php echo htmlspecialchars($about['meta_keywords'] ?? ''); ?>" placeholder="about, techpinik, it solution, bangladesh">
                    <span class="text-muted">Comma separated keywords</span>
                </div>
            </div>
            
            <div style="margin-top: 30px; text-align: right; display: flex; justify-content: flex-end; gap: 12px; flex-wrap: wrap;">
                <button type="submit" name="update_about" class="btn-submit"><i class="fas fa-save"></i> Save All Changes</button>
                <a href="<?php echo $site_url; ?>/about-us" target="_blank" class="btn-preview"><i class="fas fa-eye"></i> Preview Page</a>
            </div>
        </form>
    </div>
</div>

<script>
// ===== CKEDITOR INITIALIZATION =====
document.addEventListener('DOMContentLoaded', function() {
    CKEDITOR.replace('editor', {
        uiColor: '#1a1a2e',
        height: 400,
        toolbar: [
            { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike'] },
            { name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote'] },
            { name: 'links', items: ['Link', 'Unlink'] },
            { name: 'insert', items: ['Image', 'Table', 'HorizontalRule'] },
            { name: 'styles', items: ['Format', 'FontSize'] },
            { name: 'colors', items: ['TextColor', 'BGColor'] },
            { name: 'tools', items: ['Maximize'] },
            { name: 'document', items: ['Source'] }
        ],
        fontSize_sizes: '8/8px;10/10px;12/12px;14/14px;16/16px;18/18px;20/20px;24/24px;28/28px;32/32px;36/36px;48/48px;72/72px',
        autoParagraph: true,
        enterMode: CKEDITOR.ENTER_P,
        shiftEnterMode: CKEDITOR.ENTER_BR,
        language: 'en',
        extraPlugins: '',
        removePlugins: 'elementspath',
        resize_enabled: true,
        resize_maxWidth: '100%',
        allowedContent: true,
        startupFocus: false,
        contentsCss: [
            'https://cdn.ckeditor.com/4.25.1-lts/standard/contents.css',
            'body { color: #ffffff; background: #1a1a2e; font-family: Inter, sans-serif; padding: 15px; }'
        ]
    });

    // CKEditor লোড হওয়ার পর স্টাইল ঠিক করা
    CKEDITOR.on('instanceReady', function(ev) {
        var editor = ev.editor;
        var body = editor.document.getBody();
        
        body.setStyle('background-color', '#1a1a2e');
        body.setStyle('color', '#ffffff');
        body.setStyle('font-family', 'Inter, sans-serif');
        body.setStyle('padding', '15px');
        body.setStyle('min-height', '300px');
        
        var links = body.find('a');
        for (var i = 0; i < links.count(); i++) {
            links.getItem(i).setStyle('color', '#fbbf24');
        }
        
        var headings = body.find('h1, h2, h3, h4, h5, h6');
        for (var i = 0; i < headings.count(); i++) {
            headings.getItem(i).setStyle('color', '#ffffff');
        }
        
        var paragraphs = body.find('p');
        for (var i = 0; i < paragraphs.count(); i++) {
            paragraphs.getItem(i).setStyle('color', '#e5e5e5');
        }
    });
});

// ===== অ্যালার্ট ক্লোজ =====
function closeAlert() {
    const alert = document.getElementById('alertMessage');
    if (alert) {
        alert.style.opacity = '0';
        alert.style.transform = 'translateY(-20px)';
        alert.style.transition = 'all 0.3s ease';
        setTimeout(function() {
            if (alert) alert.remove();
        }, 300);
    }
}

setTimeout(function() {
    const alert = document.getElementById('alertMessage');
    if (alert) {
        alert.style.opacity = '0';
        alert.style.transform = 'translateY(-20px)';
        alert.style.transition = 'all 0.3s ease';
        setTimeout(function() {
            if (alert) alert.remove();
        }, 300);
    }
}, 5000);

// ===== TAB SWITCHING =====
const tabs = document.querySelectorAll('.tab-btn');
const contents = document.querySelectorAll('.tab-content');

function switchTab(tabId) {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tabId);
    window.history.pushState({}, '', url);
    
    tabs.forEach(function(btn) {
        if (btn.dataset.tab === tabId) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });
    
    contents.forEach(function(content) {
        if (content.id === 'tab-' + tabId) {
            content.classList.add('active');
        } else {
            content.classList.remove('active');
        }
    });
}

tabs.forEach(function(btn) {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        var tabId = this.dataset.tab;
        if (tabId) switchTab(tabId);
    });
});

window.addEventListener('popstate', function() {
    var params = new URLSearchParams(window.location.search);
    var tabId = params.get('tab') || 'general';
    switchTab(tabId);
});

document.addEventListener('DOMContentLoaded', function() {
    var params = new URLSearchParams(window.location.search);
    var activeTab = params.get('tab') || 'general';
    switchTab(activeTab);
});

// ===== DYNAMIC ITEMS =====
function addFeature() {
    var container = document.getElementById('features-container');
    var html = '<div class="dynamic-item">' +
        '<div class="form-row">' +
            '<div class="form-group"><label>Icon Class</label><input type="text" name="why_icon[]" placeholder="fa-truck-fast"></div>' +
            '<div class="form-group"><label>Title</label><input type="text" name="why_title[]" placeholder="Fast Delivery"></div>' +
        '</div>' +
        '<div class="form-group"><label>Description</label><input type="text" name="why_desc[]" placeholder="Free delivery on orders over ৳5000"></div>' +
        '<button type="button" class="btn-remove" onclick="removeItem(this)"><i class="fas fa-trash"></i> Remove</button>' +
    '</div>';
    container.insertAdjacentHTML('beforeend', html);
}

function addStat() {
    var container = document.getElementById('stats-container');
    var html = '<div class="dynamic-item">' +
        '<div class="form-row">' +
            '<div class="form-group"><label>Number</label><input type="text" name="stat_number[]" placeholder="5000+"></div>' +
            '<div class="form-group"><label>Label</label><input type="text" name="stat_label[]" placeholder="Happy Customers"></div>' +
        '</div>' +
        '<button type="button" class="btn-remove" onclick="removeItem(this)"><i class="fas fa-trash"></i> Remove</button>' +
    '</div>';
    container.insertAdjacentHTML('beforeend', html);
}

function addTeam() {
    var container = document.getElementById('team-container');
    var html = '<div class="dynamic-item">' +
        '<div class="form-row">' +
            '<div class="form-group"><label>Name</label><input type="text" name="team_name[]" placeholder="John Doe"></div>' +
            '<div class="form-group"><label>Position</label><input type="text" name="team_position[]" placeholder="CEO & Founder"></div>' +
        '</div>' +
        '<div class="form-group"><label>Bio</label><textarea name="team_bio[]" rows="2" placeholder="Brief biography..."></textarea></div>' +
        '<button type="button" class="btn-remove" onclick="removeItem(this)"><i class="fas fa-trash"></i> Remove</button>' +
    '</div>';
    container.insertAdjacentHTML('beforeend', html);
}

function removeItem(btn) {
    var item = btn.closest('.dynamic-item');
    if (item) item.remove();
}

// ===== SIDEBAR TOGGLE =====
(function() {
    var mainContent = document.getElementById('adminMainContent');
    function updateLayout() {
        var sidebar = document.getElementById('techSidebar');
        if (sidebar) {
            if (sidebar.classList.contains('collapsed')) {
                if (mainContent) mainContent.classList.add('collapsed');
            } else {
                if (mainContent) mainContent.classList.remove('collapsed');
            }
        }
    }
    window.addEventListener('sidebarStateChange', updateLayout);
    window.addEventListener('sidebarToggle', updateLayout);
    document.addEventListener('DOMContentLoaded', updateLayout);
    setTimeout(updateLayout, 100);
})();
</script>

</body>
</html>