<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../../../config/config.php';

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

// ===== ACTIVE TAB DETERMINE =====
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'general';

// ===== REDIRECT TO APPROPRIATE PAGE =====
if($active_tab == 'footer') {
    header('Location: /admin/footer');
    exit;
} elseif($active_tab == 'payment') {
    header('Location: /admin/payment-settings');
    exit;
}

$message = '';
$message_type = '';

// ===== CREATE SETTINGS TABLE IF NOT EXISTS =====
$table_check = $conn->query("SHOW TABLES LIKE 'settings'");
if($table_check && $table_check->num_rows == 0) {
    $conn->query("CREATE TABLE IF NOT EXISTS `settings` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `site_name` varchar(200) DEFAULT 'TechPinik',
        `site_email` varchar(200) DEFAULT NULL,
        `site_phone` varchar(50) DEFAULT NULL,
        `site_address` text DEFAULT NULL,
        `site_logo` varchar(255) DEFAULT NULL,
        `site_favicon` varchar(255) DEFAULT NULL,
        `footer_text` text DEFAULT NULL,
        `facebook_url` varchar(255) DEFAULT NULL,
        `twitter_url` varchar(255) DEFAULT NULL,
        `instagram_url` varchar(255) DEFAULT NULL,
        `youtube_url` varchar(255) DEFAULT NULL,
        `linkedin_url` varchar(255) DEFAULT NULL,
        `whatsapp_number` varchar(50) DEFAULT NULL,
        `currency` varchar(10) DEFAULT 'BDT',
        `tax_rate` decimal(5,2) DEFAULT 0.00,
        `shipping_charge` decimal(10,2) DEFAULT 0.00,
        `meta_title` varchar(200) DEFAULT NULL,
        `meta_description` text DEFAULT NULL,
        `meta_keywords` text DEFAULT NULL,
        `google_analytics_id` varchar(100) DEFAULT NULL,
        `facebook_pixel_id` varchar(100) DEFAULT NULL,
        `maintenance_mode` tinyint(4) DEFAULT 0,
        `maintenance_message` text DEFAULT NULL,
        `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("INSERT INTO settings (id, site_name, site_email, site_phone, site_address, currency) VALUES (1, 'TechPinik', 'info@techpinik.com', '+880123456789', 'Dhaka, Bangladesh', 'BDT')");
}

// ===== ADD MISSING COLUMNS =====
$required_columns = [
    'footer_text' => "ALTER TABLE settings ADD COLUMN footer_text TEXT DEFAULT NULL",
    'google_analytics_id' => "ALTER TABLE settings ADD COLUMN google_analytics_id VARCHAR(100) DEFAULT NULL",
    'facebook_pixel_id' => "ALTER TABLE settings ADD COLUMN facebook_pixel_id VARCHAR(100) DEFAULT NULL",
    'meta_capi_access_token' => "ALTER TABLE settings ADD COLUMN meta_capi_access_token TEXT DEFAULT NULL",
    'maintenance_mode' => "ALTER TABLE settings ADD COLUMN maintenance_mode TINYINT(4) DEFAULT 0",
    'maintenance_message' => "ALTER TABLE settings ADD COLUMN maintenance_message TEXT DEFAULT NULL",
    'meta_title' => "ALTER TABLE settings ADD COLUMN meta_title VARCHAR(200) DEFAULT NULL",
    'meta_description' => "ALTER TABLE settings ADD COLUMN meta_description TEXT DEFAULT NULL",
    'meta_keywords' => "ALTER TABLE settings ADD COLUMN meta_keywords TEXT DEFAULT NULL"
];

foreach($required_columns as $col => $sql) {
    $check = $conn->query("SHOW COLUMNS FROM settings LIKE '$col'");
    if($check && $check->num_rows == 0) {
        $conn->query($sql);
    }
}

// =============================================
// HANDLE SETTINGS UPDATE
// =============================================
if(isset($_POST['update_settings'])) {
    $site_name = trim($_POST['site_name'] ?? '');
    $site_email = trim($_POST['site_email'] ?? '');
    $site_phone = trim($_POST['site_phone'] ?? '');
    $site_address = trim($_POST['site_address'] ?? '');
    $footer_text = trim($_POST['footer_text'] ?? '');
    $facebook_url = trim($_POST['facebook_url'] ?? '');
    $twitter_url = trim($_POST['twitter_url'] ?? '');
    $instagram_url = trim($_POST['instagram_url'] ?? '');
    $youtube_url = trim($_POST['youtube_url'] ?? '');
    $linkedin_url = trim($_POST['linkedin_url'] ?? '');
    $whatsapp_number = trim($_POST['whatsapp_number'] ?? '');
    $currency = trim($_POST['currency'] ?? 'BDT');
    $tax_rate = floatval($_POST['tax_rate'] ?? 0);
    $shipping_charge = floatval($_POST['shipping_charge'] ?? 0);
    $meta_title = trim($_POST['meta_title'] ?? '');
    $meta_description = trim($_POST['meta_description'] ?? '');
    $meta_keywords = trim($_POST['meta_keywords'] ?? '');
    $google_analytics_id = trim($_POST['google_analytics_id'] ?? '');
    $facebook_pixel_id = trim($_POST['facebook_pixel_id'] ?? '');
    $meta_capi_access_token = trim($_POST['meta_capi_access_token'] ?? '');
    $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
    $maintenance_message = trim($_POST['maintenance_message'] ?? '');

    // Get current settings to preserve existing images
    $current_query = $conn->query("SELECT site_logo, site_favicon FROM settings WHERE id = 1");
    $current = $current_query ? $current_query->fetch_assoc() : [];
    $logo_path = $current['site_logo'] ?? '';
    $favicon_path = $current['site_favicon'] ?? '';

    // ===== HANDLE LOGO UPLOAD =====
    if(isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/settings/';
        if (!file_exists($upload_dir)) { mkdir($upload_dir, 0777, true); }
        $ext = strtolower(pathinfo($_FILES['site_logo']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        if(in_array($ext, $allowed)) {
            $filename = 'logo_' . time() . '_' . uniqid() . '.' . $ext;
            if(move_uploaded_file($_FILES['site_logo']['tmp_name'], $upload_dir . $filename)) {
                // Delete old logo
                if(!empty($logo_path) && file_exists($_SERVER['DOCUMENT_ROOT'] . $logo_path)) {
                    @unlink($_SERVER['DOCUMENT_ROOT'] . $logo_path);
                }
                $logo_path = '/uploads/settings/' . $filename;
            }
        }
    }

    // ===== HANDLE FAVICON UPLOAD =====
    if(isset($_FILES['site_favicon']) && $_FILES['site_favicon']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/settings/';
        if (!file_exists($upload_dir)) { mkdir($upload_dir, 0777, true); }
        $ext = strtolower(pathinfo($_FILES['site_favicon']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'ico', 'svg', 'webp'];
        if(in_array($ext, $allowed)) {
            $filename = 'favicon_' . time() . '_' . uniqid() . '.' . $ext;
            if(move_uploaded_file($_FILES['site_favicon']['tmp_name'], $upload_dir . $filename)) {
                // Delete old favicon
                if(!empty($favicon_path) && file_exists($_SERVER['DOCUMENT_ROOT'] . $favicon_path)) {
                    @unlink($_SERVER['DOCUMENT_ROOT'] . $favicon_path);
                }
                $favicon_path = '/uploads/settings/' . $filename;
            }
        }
    }

    // ===== UPDATE DATABASE =====
    $stmt = $conn->prepare("UPDATE settings SET 
        site_name = ?, site_email = ?, site_phone = ?, site_address = ?,
        site_logo = ?, site_favicon = ?, footer_text = ?,
        facebook_url = ?, twitter_url = ?, instagram_url = ?, youtube_url = ?, linkedin_url = ?, whatsapp_number = ?,
        currency = ?, tax_rate = ?, shipping_charge = ?,
        meta_title = ?, meta_description = ?, meta_keywords = ?,
        google_analytics_id = ?, facebook_pixel_id = ?, meta_capi_access_token = ?,
        maintenance_mode = ?, maintenance_message = ?
        WHERE id = 1");

    $stmt->bind_param("ssssssssssssssdsssssssis",
        $site_name, $site_email, $site_phone, $site_address,
        $logo_path, $favicon_path, $footer_text,
        $facebook_url, $twitter_url, $instagram_url, $youtube_url, $linkedin_url, $whatsapp_number,
        $currency, $tax_rate, $shipping_charge,
        $meta_title, $meta_description, $meta_keywords,
        $google_analytics_id, $facebook_pixel_id, $meta_capi_access_token,
        $maintenance_mode, $maintenance_message
    );

    if($stmt->execute()) {
        $stmt->close();
        // ⚡ Redirect with cache-bust (avoids stale settings)
        header("Location: /admin/settings?updated=" . time());
        exit;
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "error";
        $stmt->close();
    }
}

// ===== GET CURRENT SETTINGS =====
$settings = [];
$set_query = $conn->query("SELECT * FROM settings WHERE id = 1");
if($set_query && $set_query->num_rows > 0) {
    $settings = $set_query->fetch_assoc();
}

// ⚡ Helper: full URL for logo/favicon
function asset_url($path, $site_url) {
    if(empty($path)) return '';
    if(strpos($path, 'http') === 0) return $path;
    return rtrim($site_url, '/') . '/' . ltrim($path, '/');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Settings - TechPinik Admin</title>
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
        .tab.active { color: #ffd166; border-bottom-color: #ffd166; }
        .tab i { font-size: 14px; }

        .tab-content { display: none; padding: 25px; background: transparent; animation: fadeIn 0.3s ease; }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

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
        .form-group select option { background: #1a1a2e; color: #ffffff; }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .form-row-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }

        .btn-submit {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 40px;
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
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }
        .btn-submit i { font-size: 16px; }

        .current-image { margin-bottom: 10px; }
        .current-image img {
            max-width: 150px;
            max-height: 60px;
            object-fit: contain;
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 8px;
            padding: 5px;
            background: rgba(0,0,0,0.2);
        }
        .current-image-favicon img {
            max-width: 50px;
            max-height: 50px;
        }
        .preview-text {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.5);
            margin-top: 5px;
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
        .checkbox-group { display: flex; align-items: center; gap: 12px; }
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
        .form-actions {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            justify-content: flex-end;
        }
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #ffd166; border-radius: 10px; }

        .tab-badge {
            background: rgba(255, 209, 102, 0.2);
            color: #ffd166;
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 40px;
            margin-left: 5px;
        }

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
        }
    </style>
</head>
<body>

<?php include '../../includes/sidebar.php'; ?>
<?php include '../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">

    <?php if(isset($_GET['updated'])): ?>
    <div class="alert alert-success">
        <span><i class="fas fa-check-circle"></i> Settings updated successfully!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <?php endif; ?>

    <?php if($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <span><i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i> <?php echo $message; ?></span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <?php endif; ?>

    <div class="settings-tabs">
        <div class="tabs">
            <a href="/admin/settings" class="tab <?php echo $active_tab == 'general' ? 'active' : ''; ?>">
                <i class="fas fa-globe"></i> General Settings
            </a>
            <a href="/admin/footer" class="tab <?php echo $active_tab == 'footer' ? 'active' : ''; ?>">
                <i class="fas fa-copyright"></i> Footer Settings
            </a>
            <a href="/admin/payment-settings" class="tab <?php echo $active_tab == 'payment' ? 'active' : ''; ?>">
                <i class="fas fa-credit-card"></i> Payment Settings
            </a>
        </div>

        <div class="tab-content active" id="tab-general">
            <form method="POST" action="" enctype="multipart/form-data">

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-globe"></i> Site Name</label>
                        <input type="text" name="site_name" value="<?php echo htmlspecialchars($settings['site_name'] ?? 'TechPinik'); ?>" required>
                        <span class="preview-text">This appears in browser title bar and header</span>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Site Email</label>
                        <input type="email" name="site_email" value="<?php echo htmlspecialchars($settings['site_email'] ?? ''); ?>" placeholder="info@yourdomain.com">
                        <span class="preview-text">Used for contact and notification emails</span>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-phone-alt"></i> Phone Number</label>
                        <input type="text" name="site_phone" value="<?php echo htmlspecialchars($settings['site_phone'] ?? ''); ?>" placeholder="+8801XXXXXXXXX">
                        <span class="preview-text">Displayed in footer and contact page</span>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Site Address</label>
                        <input type="text" name="site_address" value="<?php echo htmlspecialchars($settings['site_address'] ?? ''); ?>" placeholder="Dhaka, Bangladesh">
                        <span class="preview-text">Displayed in footer and contact page</span>
                    </div>
                </div>

                <!-- ===== LOGO & FAVICON ===== -->
                <h4 class="section-title"><i class="fas fa-image"></i> Logo & Favicon</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-image"></i> Current Logo</label>
                        <?php if(!empty($settings['site_logo'])): ?>
                        <div class="current-image">
                            <img src="<?php echo asset_url($settings['site_logo'], $site_url) . '?v=' . time(); ?>" alt="Logo">
                        </div>
                        <?php else: ?>
                        <p style="color:rgba(255,255,255,0.6);">No logo uploaded</p>
                        <?php endif; ?>
                        <label style="margin-top:10px;"><i class="fas fa-upload"></i> Upload New Logo</label>
                        <input type="file" name="site_logo" accept="image/*">
                        <span class="preview-text">Recommended: 200x60px. Supported: JPG, PNG, SVG, WEBP</span>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-fingerprint"></i> Current Favicon</label>
                        <?php if(!empty($settings['site_favicon'])): ?>
                        <div class="current-image current-image-favicon">
                            <img src="<?php echo asset_url($settings['site_favicon'], $site_url) . '?v=' . time(); ?>" alt="Favicon">
                        </div>
                        <?php else: ?>
                        <p style="color:rgba(255,255,255,0.6);">No favicon uploaded</p>
                        <?php endif; ?>
                        <label style="margin-top:10px;"><i class="fas fa-upload"></i> Upload New Favicon</label>
                        <input type="file" name="site_favicon" accept="image/*">
                        <span class="preview-text">Recommended: 32x32px. Supported: ICO, PNG, JPG</span>
                    </div>
                </div>

                <!-- ===== SOCIAL MEDIA ===== -->
                <h4 class="section-title"><i class="fas fa-share-alt"></i> Social Media</h4>
                <div class="form-row-3">
                    <div class="form-group">
                        <label><i class="fab fa-facebook"></i> Facebook URL</label>
                        <input type="url" name="facebook_url" value="<?php echo htmlspecialchars($settings['facebook_url'] ?? ''); ?>" placeholder="https://facebook.com/yourpage">
                    </div>
                    <div class="form-group">
                        <label><i class="fab fa-twitter"></i> Twitter URL</label>
                        <input type="url" name="twitter_url" value="<?php echo htmlspecialchars($settings['twitter_url'] ?? ''); ?>" placeholder="https://twitter.com/yourhandle">
                    </div>
                    <div class="form-group">
                        <label><i class="fab fa-instagram"></i> Instagram URL</label>
                        <input type="url" name="instagram_url" value="<?php echo htmlspecialchars($settings['instagram_url'] ?? ''); ?>" placeholder="https://instagram.com/yourprofile">
                    </div>
                    <div class="form-group">
                        <label><i class="fab fa-youtube"></i> YouTube URL</label>
                        <input type="url" name="youtube_url" value="<?php echo htmlspecialchars($settings['youtube_url'] ?? ''); ?>" placeholder="https://youtube.com/c/yourchannel">
                    </div>
                    <div class="form-group">
                        <label><i class="fab fa-linkedin"></i> LinkedIn URL</label>
                        <input type="url" name="linkedin_url" value="<?php echo htmlspecialchars($settings['linkedin_url'] ?? ''); ?>" placeholder="https://linkedin.com/company/yourcompany">
                    </div>
                    <div class="form-group">
                        <label><i class="fab fa-whatsapp"></i> WhatsApp Number</label>
                        <input type="text" name="whatsapp_number" value="<?php echo htmlspecialchars($settings['whatsapp_number'] ?? ''); ?>" placeholder="+8801XXXXXXXXX">
                    </div>
                </div>

                <!-- ===== BUSINESS ===== -->
                <h4 class="section-title"><i class="fas fa-chart-line"></i> Business Settings</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-percent"></i> Tax Rate (%)</label>
                        <input type="number" name="tax_rate" step="0.01" value="<?php echo $settings['tax_rate'] ?? 0; ?>" placeholder="0">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-truck"></i> Shipping Charge</label>
                        <input type="number" name="shipping_charge" step="0.01" value="<?php echo $settings['shipping_charge'] ?? 0; ?>" placeholder="0">
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-money-bill-wave"></i> Currency</label>
                    <select name="currency">
                        <option value="BDT" <?php echo ($settings['currency'] ?? 'BDT') == 'BDT' ? 'selected' : ''; ?>>BDT - Bangladeshi Taka (৳)</option>
                        <option value="USD" <?php echo ($settings['currency'] ?? '') == 'USD' ? 'selected' : ''; ?>>USD - US Dollar ($)</option>
                        <option value="INR" <?php echo ($settings['currency'] ?? '') == 'INR' ? 'selected' : ''; ?>>INR - Indian Rupee (₹)</option>
                        <option value="GBP" <?php echo ($settings['currency'] ?? '') == 'GBP' ? 'selected' : ''; ?>>GBP - British Pound (£)</option>
                        <option value="EUR" <?php echo ($settings['currency'] ?? '') == 'EUR' ? 'selected' : ''; ?>>EUR - Euro (€)</option>
                    </select>
                </div>

                <!-- ===== SEO ===== -->
                <h4 class="section-title"><i class="fas fa-search"></i> SEO Settings</h4>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Meta Title</label>
                    <input type="text" name="meta_title" value="<?php echo htmlspecialchars($settings['meta_title'] ?? ''); ?>" placeholder="Your Site Title">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Meta Description</label>
                    <textarea name="meta_description" rows="3" placeholder="Brief description"><?php echo htmlspecialchars($settings['meta_description'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-key"></i> Meta Keywords</label>
                    <input type="text" name="meta_keywords" value="<?php echo htmlspecialchars($settings['meta_keywords'] ?? ''); ?>" placeholder="keyword1, keyword2">
                </div>

                <!-- ===== ANALYTICS ===== -->
                <h4 class="section-title"><i class="fas fa-chart-simple"></i> Analytics</h4>
                <div class="form-group">
                    <label><i class="fab fa-google"></i> Google Analytics ID</label>
                    <input type="text" name="google_analytics_id" value="<?php echo htmlspecialchars($settings['google_analytics_id'] ?? ''); ?>" placeholder="G-XXXXXXXXXX">
                </div>
                <div class="form-group">
                    <label><i class="fab fa-facebook"></i> Facebook Pixel ID</label>
                    <input type="text" name="facebook_pixel_id" value="<?php echo htmlspecialchars($settings['facebook_pixel_id'] ?? ''); ?>" placeholder="XXXXXXXXXXXXXXXXX">
                </div>
                <div class="form-group">
                    <label><i class="fab fa-meta"></i> Meta Conversions API Access Token</label>
                    <textarea name="meta_capi_access_token" rows="3" placeholder="Paste access token from Events Manager → Conversions API"><?php echo htmlspecialchars($settings['meta_capi_access_token'] ?? ''); ?></textarea>
                    <small style="color:#888;display:block;margin-top:6px;">Used for server-side Purchase / Lead events. Keep this secret. Generate from Meta Events Manager → Settings → Conversions API.</small>
                </div>

                <!-- ===== MAINTENANCE ===== -->
                <h4 class="section-title"><i class="fas fa-tools"></i> Maintenance Mode</h4>
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" name="maintenance_mode" id="maintenance_mode" value="1" <?php echo ($settings['maintenance_mode'] ?? 0) == 1 ? 'checked' : ''; ?>>
                        <label for="maintenance_mode"><i class="fas fa-tools" style="color:#ffd166;"></i> Enable Maintenance Mode</label>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-comment"></i> Maintenance Message</label>
                    <textarea name="maintenance_message" rows="4"><?php echo htmlspecialchars($settings['maintenance_message'] ?? 'We are currently updating our site. Please check back soon!'); ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" name="update_settings" class="btn-submit">
                        <i class="fas fa-save"></i> Save All Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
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

// Auto-hide alerts
setTimeout(function() {
    document.querySelectorAll('.alert').forEach(function(a) {
        a.style.transition = 'opacity 0.3s';
        a.style.opacity = '0';
        setTimeout(function() { a.remove(); }, 300);
    });
}, 4000);
</script>
</body>
</html>