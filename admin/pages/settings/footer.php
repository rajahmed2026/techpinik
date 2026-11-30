<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../../../config/config.php';

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../../../login.php');
    exit;
}

// ===== GET DATABASE CONNECTION =====
$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;
$site_url = SITE_URL;

// ===== ACTIVE TAB =====
$active_tab = 'footer';

$message = '';
$message_type = '';

// Create footer_settings table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS `footer_settings` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `copyright_text` text DEFAULT NULL,
    `facebook_page_url` varchar(500) DEFAULT NULL,
    `facebook_iframe` text DEFAULT NULL,
    `show_facebook_widget` tinyint(1) DEFAULT 1,
    `address` text DEFAULT NULL,
    `phone` varchar(100) DEFAULT NULL,
    `email` varchar(200) DEFAULT NULL,
    `about_text` text DEFAULT NULL,
    `quick_links` text DEFAULT NULL,
    `social_links` text DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Insert default if empty
$check = $conn->query("SELECT id FROM footer_settings WHERE id = 1");
if($check && $check->num_rows == 0) {
    $default_quick_links = json_encode([
        ['title' => 'Home', 'url' => '/'],
        ['title' => 'Shop', 'url' => '/shop.php'],
        ['title' => 'About Us', 'url' => '/about-us.php'],
        ['title' => 'Contact', 'url' => '/contact.php']
    ]);
    $default_social = json_encode([
        ['platform' => 'facebook', 'url' => '#', 'icon' => 'fab fa-facebook-f'],
        ['platform' => 'instagram', 'url' => '#', 'icon' => 'fab fa-instagram'],
        ['platform' => 'twitter', 'url' => '#', 'icon' => 'fab fa-twitter'],
        ['platform' => 'youtube', 'url' => '#', 'icon' => 'fab fa-youtube']
    ]);
    
    $conn->query("INSERT INTO footer_settings (id, copyright_text, address, phone, email, about_text, quick_links, social_links) VALUES (1, 
        '&copy; 2025 TechPinik. All rights reserved. | Developed by <a href=\"https://youthitsolution.com\" target=\"_blank\" style=\"color:#ffd166; text-decoration:none;\">Youth IT Solution</a>',
        'House #00, Road #00, Sector #00, Uttara, Dhaka-1230',
        '+880 1234 567890',
        'info@techpinik.com',
        'TechPinik is your trusted IT solution partner in Bangladesh. We provide quality tech products at affordable prices.',
        '$default_quick_links',
        '$default_social'
    )");
}

// Get current settings
$settings = [];
$query = $conn->query("SELECT * FROM footer_settings WHERE id = 1");
if($query && $query->num_rows > 0) {
    $settings = $query->fetch_assoc();
}

// Handle form submission
if(isset($_POST['update_footer'])) {
    $copyright_text = $_POST['copyright_text'];
    $facebook_page_url = trim($_POST['facebook_page_url']);
    $facebook_iframe = trim($_POST['facebook_iframe']);
    $show_facebook_widget = isset($_POST['show_facebook_widget']) ? 1 : 0;
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $about_text = trim($_POST['about_text']);
    
    // Quick links
    $quick_titles = $_POST['quick_title'] ?? [];
    $quick_urls = $_POST['quick_url'] ?? [];
    $quick_links = [];
    for($i = 0; $i < count($quick_titles); $i++) {
        if(!empty($quick_titles[$i])) {
            $quick_links[] = ['title' => $quick_titles[$i], 'url' => $quick_urls[$i] ?? '#'];
        }
    }
    $quick_links_json = json_encode($quick_links);
    
    // Social links
    $social_platforms = $_POST['social_platform'] ?? [];
    $social_urls = $_POST['social_url'] ?? [];
    $social_icons = $_POST['social_icon'] ?? [];
    $social_links = [];
    for($i = 0; $i < count($social_platforms); $i++) {
        if(!empty($social_platforms[$i]) && !empty($social_urls[$i])) {
            $social_links[] = [
                'platform' => $social_platforms[$i],
                'url' => $social_urls[$i],
                'icon' => $social_icons[$i] ?? 'fab fa-' . $social_platforms[$i]
            ];
        }
    }
    $social_links_json = json_encode($social_links);
    
    $stmt = $conn->prepare("UPDATE footer_settings SET 
        copyright_text = ?, facebook_page_url = ?, facebook_iframe = ?, show_facebook_widget = ?,
        address = ?, phone = ?, email = ?, about_text = ?, quick_links = ?, social_links = ?
        WHERE id = 1");
    $stmt->bind_param("sssissssss", 
        $copyright_text, $facebook_page_url, $facebook_iframe, $show_facebook_widget,
        $address, $phone, $email, $about_text, $quick_links_json, $social_links_json
    );
    
    if($stmt->execute()) {
        header("Location: " . SITE_URL . "admin/footer?updated=1");
        exit;
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "error";
    }
    $stmt->close();
}

// Parse JSON data
$quick_links = json_decode($settings['quick_links'] ?? '[]', true);
$social_links = json_decode($settings['social_links'] ?? '[]', true);
if(!is_array($quick_links)) $quick_links = [];
if(!is_array($social_links)) $social_links = [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Footer Settings - TechPinik Admin</title>
    
    <!-- ===== FAVICON ===== -->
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
        
        /* ===== ALERT STYLES ===== */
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
        
        /* ===== SETTINGS TABS ===== */
        .settings-tabs {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px);
            border-radius: 28px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 25px;
        }
        .tabs {
            display: flex;
            border-bottom: 1px solid rgba(255, 255, 255, 0.15);
            background: rgba(0, 0, 0, 0.2);
            padding: 0 20px;
            flex-wrap: wrap;
        }
        .tab {
            padding: 15px 22px;
            font-size: 13px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.8);
            cursor: pointer;
            border-bottom: 3px solid transparent;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            text-decoration: none;
        }
        .tab:hover { color: #ffd166; }
        .tab.active { 
            color: #ffd166; 
            border-bottom-color: #ffd166; 
        }
        .tab i { font-size: 14px; }
        
        .tab-badge {
            background: rgba(255, 209, 102, 0.2);
            color: #ffd166;
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 40px;
            margin-left: 5px;
        }
        
        .tab-content { 
            display: none; 
            padding: 25px; 
            background: transparent;
            animation: fadeIn 0.3s ease;
        }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        /* ===== FORM STYLES ===== */
        .form-group { margin-bottom: 20px; }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 600; 
            font-size: 13px; 
            color: #ffd166; 
        }
        .form-group label i { margin-right: 6px; }
        .form-group input, .form-group select, .form-group textarea { 
            width: 100%; 
            padding: 12px 15px; 
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px; 
            font-size: 14px; 
            transition: 0.3s; 
            font-family: 'Inter', sans-serif;
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
        }
        .form-group input::placeholder, .form-group textarea::placeholder {
            color: rgba(255,255,255,0.5);
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { 
            outline: none; 
            border-color: #ffd166; 
            box-shadow: 0 0 0 3px rgba(255, 209, 102, 0.15);
        }
        .form-group select option {
            background: #1a1a2e;
            color: #ffffff;
        }
        .form-group textarea { resize: vertical; min-height: 80px; }
        
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .form-row-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        
        .preview-text { 
            font-size: 11px; 
            color: rgba(255, 255, 255, 0.5); 
            margin-top: 5px; 
        }
        .preview-text a { color: #ffd166; }
        .preview-text code {
            background: rgba(255,255,255,0.1);
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
        }
        
        .checkbox-group { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            padding: 10px 0;
        }
        .checkbox-group input[type="checkbox"] { 
            width: 18px; 
            height: 18px; 
            cursor: pointer; 
            accent-color: #ffd166;
            margin: 0;
        }
        .checkbox-group label { 
            margin: 0; 
            cursor: pointer; 
            color: #ffffff; 
            font-weight: 500;
        }
        
        /* ===== DYNAMIC ITEMS ===== */
        .dynamic-item { 
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(4px);
            padding: 20px; 
            border-radius: 16px; 
            margin-bottom: 15px; 
            border: 1px solid rgba(255, 255, 255, 0.15);
            position: relative;
        }
        .dynamic-item .remove-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(220, 53, 69, 0.8);
            color: white;
            border: none;
            padding: 4px 12px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 11px;
            transition: 0.3s;
        }
        .dynamic-item .remove-btn:hover { 
            background: rgba(220, 53, 69, 1);
            transform: scale(1.05);
        }
        
        .btn-add { 
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white; 
            border: none; 
            padding: 10px 24px; 
            border-radius: 40px; 
            cursor: pointer; 
            font-size: 13px; 
            font-weight: 600; 
            margin-top: 5px; 
            transition: 0.3s; 
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-add:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 5px 15px rgba(40,167,69,0.3); 
        }
        
        .section-title { 
            font-size: 16px; 
            font-weight: 700; 
            color: #ffd166; 
            margin: 25px 0 15px 0; 
            padding-bottom: 8px; 
            border-bottom: 2px solid #ffd166; 
            display: inline-block; 
        }
        .section-divider {
            border: none;
            border-top: 1px solid rgba(255,255,255,0.1);
            margin: 25px 0;
        }
        
        /* ===== BUTTONS ===== */
        .btn-submit { 
            background: linear-gradient(135deg, #ffd166, #ff9f4a);
            color: #1a1a2e; 
            border: none; 
            padding: 14px 35px; 
            border-radius: 50px; 
            cursor: pointer; 
            font-size: 14px; 
            font-weight: 700; 
            transition: 0.3s; 
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .btn-submit:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 5px 15px rgba(255, 209, 102, 0.4); 
        }
        
        .form-actions {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        /* ===== INFO BOX ===== */
        .info-box {
            background: rgba(255, 209, 102, 0.1);
            border: 1px solid rgba(255, 209, 102, 0.2);
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 20px;
            color: rgba(255,255,255,0.8);
        }
        .info-box i { color: #ffd166; margin-right: 8px; }
        .info-box strong { color: #ffd166; }
        .info-box ol { 
            margin: 8px 0 0 20px; 
            font-size: 13px;
            color: rgba(255,255,255,0.7);
        }
        .info-box ol li { margin-bottom: 3px; }
        
        /* ===== SCROLLBAR ===== */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #ffd166; border-radius: 10px; }
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) { 
            .main-content { margin-left: 0 !important; padding: 15px; }
            .main-content.collapsed { margin-left: 0 !important; }
            .form-row, .form-row-3 { grid-template-columns: 1fr; }
            .tabs { padding: 0 10px; }
            .tab { padding: 12px 15px; font-size: 12px; }
            .tab-content { padding: 15px; }
        }
        @media (max-width: 576px) {
            .tab { font-size: 11px; padding: 10px 12px; }
            .tab i { display: none; }
            .dynamic-item { padding: 15px; }
            .btn-submit { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>

<?php include '../../includes/sidebar.php'; ?>
<?php include '../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    
    <!-- ===== ALERTS ===== -->
    <?php if(isset($_GET['updated'])): ?>
    <div class="alert alert-success">
        <span><i class="fas fa-check-circle"></i> Footer settings updated successfully!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 4000);</script>
    <?php endif; ?>
    
    <?php if($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <span><i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i> <?php echo $message; ?></span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 4000);</script>
    <?php endif; ?>
    
    <div class="settings-tabs">
        <!-- ===== TABS ===== -->
        <div class="tabs">
            <a href="<?php echo SITE_URL; ?>admin/settings" class="tab <?php echo $active_tab == 'general' ? 'active' : ''; ?>">
                <i class="fas fa-globe"></i> General Settings
            </a>
            <a href="<?php echo SITE_URL; ?>admin/footer" class="tab <?php echo $active_tab == 'footer' ? 'active' : ''; ?>">
                <i class="fas fa-copyright"></i> Footer Settings
            </a>
            <a href="<?php echo SITE_URL; ?>admin/payment-settings" class="tab <?php echo $active_tab == 'payment' ? 'active' : ''; ?>">
                <i class="fas fa-credit-card"></i> Payment Settings
            </a>
        </div>
        
        <!-- ===== FOOTER SETTINGS CONTENT ===== -->
        <div class="tab-content active" id="tab-footer">
            <form method="POST" action="">
                
                <!-- ===== BASIC INFORMATION ===== -->
                <h4 class="section-title"><i class="fas fa-info-circle"></i> Basic Information</h4>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-copyright"></i> Copyright Text</label>
                        <textarea name="copyright_text" rows="2"><?php echo htmlspecialchars_decode($settings['copyright_text'] ?? '&copy; 2025 TechPinik. All rights reserved. | Developed by <a href=\"https://youthitsolution.com\" target=\"_blank\">Youth IT Solution</a>'); ?></textarea>
                        <span class="preview-text">Use HTML for links: <code>&lt;a href="url" target="_blank"&gt;Company Name&lt;/a&gt;</code></span>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> About Text</label>
                        <textarea name="about_text" rows="2" placeholder="Short description about your company..."><?php echo htmlspecialchars($settings['about_text'] ?? ''); ?></textarea>
                        <span class="preview-text">Brief description of your company for the footer</span>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Address</label>
                        <input type="text" name="address" value="<?php echo htmlspecialchars($settings['address'] ?? ''); ?>" placeholder="Your office address">
                        <span class="preview-text">Physical address displayed in footer</span>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone-alt"></i> Phone Number</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($settings['phone'] ?? ''); ?>" placeholder="+880 1234 567890">
                        <span class="preview-text">Contact phone number</span>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($settings['email'] ?? ''); ?>" placeholder="info@example.com">
                        <span class="preview-text">Contact email address</span>
                    </div>
                    <div class="form-group">
                        <label><i class="fab fa-facebook"></i> Facebook Page URL</label>
                        <input type="url" name="facebook_page_url" value="<?php echo htmlspecialchars($settings['facebook_page_url'] ?? ''); ?>" placeholder="https://facebook.com/yourpage">
                        <span class="preview-text">For Facebook Page Plugin widget</span>
                    </div>
                </div>
                
                <hr class="section-divider">
                
                <!-- ===== FACEBOOK WIDGET ===== -->
                <h4 class="section-title"><i class="fab fa-facebook"></i> Facebook Page Plugin</h4>
                
                <div class="form-group">
                    <label><i class="fas fa-code"></i> Facebook Iframe Code</label>
                    <textarea name="facebook_iframe" rows="6" placeholder="Paste Facebook Page Plugin iframe code here..."><?php echo htmlspecialchars($settings['facebook_iframe'] ?? ''); ?></textarea>
                    
                    <div class="info-box">
                        <i class="fas fa-lightbulb"></i> <strong>How to get Facebook Page Plugin iframe code:</strong>
                        <ol>
                            <li>Go to <a href="https://developers.facebook.com/docs/plugins/page-plugin/" target="_blank" style="color:#ffd166;">Facebook Page Plugin</a></li>
                            <li>Enter your Facebook Page URL</li>
                            <li>Customize width, height, tabs (timeline, events, messages)</li>
                            <li>Click "Get Code" → Select <strong>IFRAME</strong> → Copy the code and paste here</li>
                        </ol>
                    </div>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="show_facebook_widget" id="show_facebook_widget" value="1" <?php echo ($settings['show_facebook_widget'] ?? 1) == 1 ? 'checked' : ''; ?>>
                    <label for="show_facebook_widget"><i class="fab fa-facebook"></i> Show Facebook Widget in Footer</label>
                </div>
                
                <hr class="section-divider">
                
                <!-- ===== QUICK LINKS ===== -->
                <h4 class="section-title"><i class="fas fa-link"></i> Quick Links</h4>
                <p style="color:rgba(255,255,255,0.6); font-size:13px; margin-bottom:15px;">
                    <i class="fas fa-info-circle" style="color:#ffd166;"></i> 
                    Add links that appear in the footer navigation menu
                </p>
                
                <div id="quick-links-container">
                    <?php if(empty($quick_links)): ?>
                    <div class="dynamic-item">
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-tag"></i> Link Title</label>
                                <input type="text" name="quick_title[]" placeholder="e.g., Home">
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-link"></i> Link URL</label>
                                <input type="text" name="quick_url[]" placeholder="e.g., /">
                            </div>
                        </div>
                        <button type="button" class="remove-btn" onclick="removeItem(this)"><i class="fas fa-times"></i> Remove</button>
                    </div>
                    <?php else: ?>
                        <?php foreach($quick_links as $link): ?>
                        <div class="dynamic-item">
                            <div class="form-row">
                                <div class="form-group">
                                    <label><i class="fas fa-tag"></i> Link Title</label>
                                    <input type="text" name="quick_title[]" value="<?php echo htmlspecialchars($link['title'] ?? ''); ?>" placeholder="e.g., Home">
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-link"></i> Link URL</label>
                                    <input type="text" name="quick_url[]" value="<?php echo htmlspecialchars($link['url'] ?? ''); ?>" placeholder="e.g., /">
                                </div>
                            </div>
                            <button type="button" class="remove-btn" onclick="removeItem(this)"><i class="fas fa-times"></i> Remove</button>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <button type="button" class="btn-add" onclick="addQuickLink()">
                    <i class="fas fa-plus"></i> Add Quick Link
                </button>
                
                <hr class="section-divider">
                
                <!-- ===== SOCIAL LINKS ===== -->
                <h4 class="section-title"><i class="fas fa-share-alt"></i> Social Media Links</h4>
                <p style="color:rgba(255,255,255,0.6); font-size:13px; margin-bottom:15px;">
                    <i class="fas fa-info-circle" style="color:#ffd166;"></i> 
                    Add social media links to display in the footer
                </p>
                
                <div id="social-links-container">
                    <?php if(empty($social_links)): ?>
                    <div class="dynamic-item">
                        <div class="form-row-3">
                            <div class="form-group">
                                <label><i class="fas fa-globe"></i> Platform</label>
                                <select name="social_platform[]">
                                    <option value="facebook">Facebook</option>
                                    <option value="instagram">Instagram</option>
                                    <option value="twitter">Twitter</option>
                                    <option value="youtube">YouTube</option>
                                    <option value="linkedin">LinkedIn</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-link"></i> URL</label>
                                <input type="url" name="social_url[]" placeholder="https://...">
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-icons"></i> Icon Class</label>
                                <input type="text" name="social_icon[]" placeholder="fab fa-facebook-f">
                                <span class="preview-text">Font Awesome icon class</span>
                            </div>
                        </div>
                        <button type="button" class="remove-btn" onclick="removeItem(this)"><i class="fas fa-times"></i> Remove</button>
                    </div>
                    <?php else: ?>
                        <?php foreach($social_links as $social): ?>
                        <div class="dynamic-item">
                            <div class="form-row-3">
                                <div class="form-group">
                                    <label><i class="fas fa-globe"></i> Platform</label>
                                    <select name="social_platform[]">
                                        <option value="facebook" <?php echo ($social['platform'] ?? '') == 'facebook' ? 'selected' : ''; ?>>Facebook</option>
                                        <option value="instagram" <?php echo ($social['platform'] ?? '') == 'instagram' ? 'selected' : ''; ?>>Instagram</option>
                                        <option value="twitter" <?php echo ($social['platform'] ?? '') == 'twitter' ? 'selected' : ''; ?>>Twitter</option>
                                        <option value="youtube" <?php echo ($social['platform'] ?? '') == 'youtube' ? 'selected' : ''; ?>>YouTube</option>
                                        <option value="linkedin" <?php echo ($social['platform'] ?? '') == 'linkedin' ? 'selected' : ''; ?>>LinkedIn</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-link"></i> URL</label>
                                    <input type="url" name="social_url[]" value="<?php echo htmlspecialchars($social['url'] ?? ''); ?>" placeholder="https://...">
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-icons"></i> Icon Class</label>
                                    <input type="text" name="social_icon[]" value="<?php echo htmlspecialchars($social['icon'] ?? ''); ?>" placeholder="fab fa-facebook-f">
                                    <span class="preview-text">Font Awesome icon class</span>
                                </div>
                            </div>
                            <button type="button" class="remove-btn" onclick="removeItem(this)"><i class="fas fa-times"></i> Remove</button>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <button type="button" class="btn-add" onclick="addSocialLink()">
                    <i class="fas fa-plus"></i> Add Social Link
                </button>
                
                <!-- ===== FORM ACTIONS ===== -->
                <div class="form-actions">
                    <button type="submit" name="update_footer" class="btn-submit">
                        <i class="fas fa-save"></i> Save Footer Settings
                    </button>
                </div>
                
            </form>
        </div>
    </div>
</div>

<script>
// ===== REMOVE DYNAMIC ITEM =====
function removeItem(btn) {
    const item = btn.closest('.dynamic-item');
    if (item) {
        item.remove();
    }
}

// ===== ADD QUICK LINK =====
function addQuickLink() {
    const container = document.getElementById('quick-links-container');
    const html = `
        <div class="dynamic-item">
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Link Title</label>
                    <input type="text" name="quick_title[]" placeholder="e.g., Home">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-link"></i> Link URL</label>
                    <input type="text" name="quick_url[]" placeholder="e.g., /">
                </div>
            </div>
            <button type="button" class="remove-btn" onclick="removeItem(this)"><i class="fas fa-times"></i> Remove</button>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
}

// ===== ADD SOCIAL LINK =====
function addSocialLink() {
    const container = document.getElementById('social-links-container');
    const html = `
        <div class="dynamic-item">
            <div class="form-row-3">
                <div class="form-group">
                    <label><i class="fas fa-globe"></i> Platform</label>
                    <select name="social_platform[]">
                        <option value="facebook">Facebook</option>
                        <option value="instagram">Instagram</option>
                        <option value="twitter">Twitter</option>
                        <option value="youtube">YouTube</option>
                        <option value="linkedin">LinkedIn</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-link"></i> URL</label>
                    <input type="url" name="social_url[]" placeholder="https://...">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-icons"></i> Icon Class</label>
                    <input type="text" name="social_icon[]" placeholder="fab fa-facebook-f">
                    <span class="preview-text">Font Awesome icon class</span>
                </div>
            </div>
            <button type="button" class="remove-btn" onclick="removeItem(this)"><i class="fas fa-times"></i> Remove</button>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
}

// ===== SIDEBAR TOGGLE =====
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