<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// PATH FIX - সব include/require ঠিক করবে
// ============================================
$current_dir = __DIR__;
$root_dir = realpath($current_dir . '/../../../');

if (file_exists($root_dir . '/config/config.php')) {
    require_once $root_dir . '/config/config.php';
} else {
    die('config.php not found at: ' . $root_dir . '/config/config.php');
}

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    header('Location: ' . $root_dir . '/login.php');
    exit;
}

// ===== GET DATABASE CONNECTION =====
$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;
$site_url = SITE_URL;

// ===== ACTIVE TAB =====
$active_tab = 'payment';

$message = '';
$message_type = '';

// ============================================================
// CREATE PAYMENT SETTINGS TABLE
// ============================================================
$conn->query("CREATE TABLE IF NOT EXISTS `payment_settings` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `currency` varchar(10) DEFAULT 'BDT',
    `currency_symbol` varchar(10) DEFAULT '৳',
    `payment_methods` text DEFAULT NULL,
    `bank_info` text DEFAULT NULL,
    `bkash_number` varchar(50) DEFAULT NULL,
    `bkash_qr` varchar(255) DEFAULT NULL,
    `nagad_number` varchar(50) DEFAULT NULL,
    `nagad_qr` varchar(255) DEFAULT NULL,
    `rocket_number` varchar(50) DEFAULT NULL,
    `rocket_qr` varchar(255) DEFAULT NULL,
    `sslcommerz_store_id` varchar(100) DEFAULT NULL,
    `sslcommerz_store_password` varchar(200) DEFAULT NULL,
    `sslcommerz_mode` enum('sandbox','live') DEFAULT 'sandbox',
    `stripe_public_key` varchar(200) DEFAULT NULL,
    `stripe_secret_key` varchar(200) DEFAULT NULL,
    `paypal_client_id` varchar(200) DEFAULT NULL,
    `paypal_secret` varchar(200) DEFAULT NULL,
    `paypal_mode` enum('sandbox','live') DEFAULT 'sandbox',
    `cod_status` tinyint(1) DEFAULT 1,
    `bkash_status` tinyint(1) DEFAULT 1,
    `nagad_status` tinyint(1) DEFAULT 1,
    `rocket_status` tinyint(1) DEFAULT 1,
    `sslcommerz_status` tinyint(1) DEFAULT 0,
    `stripe_status` tinyint(1) DEFAULT 0,
    `paypal_status` tinyint(1) DEFAULT 0,
    `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Insert default if empty
$check = $conn->query("SELECT id FROM payment_settings WHERE id = 1");
if($check && $check->num_rows == 0) {
    $default_payment_methods = json_encode([
        ['method' => 'cod', 'label' => 'Cash on Delivery', 'icon' => 'fas fa-money-bill-wave', 'enabled' => true],
        ['method' => 'bkash', 'label' => 'bKash', 'icon' => 'fas fa-mobile-alt', 'enabled' => true],
        ['method' => 'nagad', 'label' => 'Nagad', 'icon' => 'fas fa-mobile-alt', 'enabled' => true],
        ['method' => 'rocket', 'label' => 'Rocket', 'icon' => 'fas fa-rocket', 'enabled' => true],
        ['method' => 'sslcommerz', 'label' => 'SSLCommerz', 'icon' => 'fas fa-credit-card', 'enabled' => false],
        ['method' => 'stripe', 'label' => 'Stripe', 'icon' => 'fab fa-stripe-s', 'enabled' => false],
        ['method' => 'paypal', 'label' => 'PayPal', 'icon' => 'fab fa-paypal', 'enabled' => false]
    ]);
    
    $conn->query("INSERT INTO payment_settings (id, currency, currency_symbol, payment_methods) VALUES (1, 'BDT', '৳', '$default_payment_methods')");
}

// ============================================================
// ADD MISSING COLUMNS (if any)
// ============================================================
$required_columns = [
    'currency_symbol' => "ALTER TABLE payment_settings ADD COLUMN currency_symbol VARCHAR(10) DEFAULT '৳'",
    'payment_methods' => "ALTER TABLE payment_settings ADD COLUMN payment_methods TEXT DEFAULT NULL",
    'bank_info' => "ALTER TABLE payment_settings ADD COLUMN bank_info TEXT DEFAULT NULL",
    'bkash_number' => "ALTER TABLE payment_settings ADD COLUMN bkash_number VARCHAR(50) DEFAULT NULL",
    'bkash_qr' => "ALTER TABLE payment_settings ADD COLUMN bkash_qr VARCHAR(255) DEFAULT NULL",
    'nagad_number' => "ALTER TABLE payment_settings ADD COLUMN nagad_number VARCHAR(50) DEFAULT NULL",
    'nagad_qr' => "ALTER TABLE payment_settings ADD COLUMN nagad_qr VARCHAR(255) DEFAULT NULL",
    'rocket_number' => "ALTER TABLE payment_settings ADD COLUMN rocket_number VARCHAR(50) DEFAULT NULL",
    'rocket_qr' => "ALTER TABLE payment_settings ADD COLUMN rocket_qr VARCHAR(255) DEFAULT NULL",
    'sslcommerz_store_id' => "ALTER TABLE payment_settings ADD COLUMN sslcommerz_store_id VARCHAR(100) DEFAULT NULL",
    'sslcommerz_store_password' => "ALTER TABLE payment_settings ADD COLUMN sslcommerz_store_password VARCHAR(200) DEFAULT NULL",
    'sslcommerz_mode' => "ALTER TABLE payment_settings ADD COLUMN sslcommerz_mode ENUM('sandbox','live') DEFAULT 'sandbox'",
    'stripe_public_key' => "ALTER TABLE payment_settings ADD COLUMN stripe_public_key VARCHAR(200) DEFAULT NULL",
    'stripe_secret_key' => "ALTER TABLE payment_settings ADD COLUMN stripe_secret_key VARCHAR(200) DEFAULT NULL",
    'paypal_client_id' => "ALTER TABLE payment_settings ADD COLUMN paypal_client_id VARCHAR(200) DEFAULT NULL",
    'paypal_secret' => "ALTER TABLE payment_settings ADD COLUMN paypal_secret VARCHAR(200) DEFAULT NULL",
    'paypal_mode' => "ALTER TABLE payment_settings ADD COLUMN paypal_mode ENUM('sandbox','live') DEFAULT 'sandbox'",
    'cod_status' => "ALTER TABLE payment_settings ADD COLUMN cod_status TINYINT(1) DEFAULT 1",
    'bkash_status' => "ALTER TABLE payment_settings ADD COLUMN bkash_status TINYINT(1) DEFAULT 1",
    'nagad_status' => "ALTER TABLE payment_settings ADD COLUMN nagad_status TINYINT(1) DEFAULT 1",
    'rocket_status' => "ALTER TABLE payment_settings ADD COLUMN rocket_status TINYINT(1) DEFAULT 1",
    'sslcommerz_status' => "ALTER TABLE payment_settings ADD COLUMN sslcommerz_status TINYINT(1) DEFAULT 0",
    'stripe_status' => "ALTER TABLE payment_settings ADD COLUMN stripe_status TINYINT(1) DEFAULT 0",
    'paypal_status' => "ALTER TABLE payment_settings ADD COLUMN paypal_status TINYINT(1) DEFAULT 0"
];

foreach($required_columns as $col => $sql) {
    $check = $conn->query("SHOW COLUMNS FROM payment_settings LIKE '$col'");
    if($check && $check->num_rows == 0) {
        $conn->query($sql);
    }
}

// ============================================================
// GET CURRENT SETTINGS
// ============================================================
$settings = [];
$query = $conn->query("SELECT * FROM payment_settings WHERE id = 1");
if($query && $query->num_rows > 0) {
    $settings = $query->fetch_assoc();
}

// Parse payment_methods JSON
$payment_methods = json_decode($settings['payment_methods'] ?? '[]', true);
if(!is_array($payment_methods)) $payment_methods = [];

// ============================================================
// HANDLE FORM SUBMISSION
// ============================================================
if(isset($_POST['update_payment'])) {
    $currency = trim($_POST['currency']);
    $currency_symbol = trim($_POST['currency_symbol']);
    $bank_info = trim($_POST['bank_info']);
    
    // Mobile Banking
    $bkash_number = trim($_POST['bkash_number']);
    $nagad_number = trim($_POST['nagad_number']);
    $rocket_number = trim($_POST['rocket_number']);
    
    // SSLCommerz
    $sslcommerz_store_id = trim($_POST['sslcommerz_store_id']);
    $sslcommerz_store_password = trim($_POST['sslcommerz_store_password']);
    $sslcommerz_mode = $_POST['sslcommerz_mode'] ?? 'sandbox';
    
    // Stripe
    $stripe_public_key = trim($_POST['stripe_public_key']);
    $stripe_secret_key = trim($_POST['stripe_secret_key']);
    
    // PayPal
    $paypal_client_id = trim($_POST['paypal_client_id']);
    $paypal_secret = trim($_POST['paypal_secret']);
    $paypal_mode = $_POST['paypal_mode'] ?? 'sandbox';
    
    // Status
    $cod_status = isset($_POST['cod_status']) ? 1 : 0;
    $bkash_status = isset($_POST['bkash_status']) ? 1 : 0;
    $nagad_status = isset($_POST['nagad_status']) ? 1 : 0;
    $rocket_status = isset($_POST['rocket_status']) ? 1 : 0;
    $sslcommerz_status = isset($_POST['sslcommerz_status']) ? 1 : 0;
    $stripe_status = isset($_POST['stripe_status']) ? 1 : 0;
    $paypal_status = isset($_POST['paypal_status']) ? 1 : 0;
    
    // Handle QR code uploads
    // Get current values
    $bkash_qr = $settings['bkash_qr'] ?? '';
    $nagad_qr = $settings['nagad_qr'] ?? '';
    $rocket_qr = $settings['rocket_qr'] ?? '';
    
    // Upload directory
    $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/payment/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // bKash QR
    if(isset($_FILES['bkash_qr']) && $_FILES['bkash_qr']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['bkash_qr']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        if(in_array($ext, $allowed)) {
            $filename = 'bkash_qr_' . time() . '_' . uniqid() . '.' . $ext;
            if(move_uploaded_file($_FILES['bkash_qr']['tmp_name'], $upload_dir . $filename)) {
                if(!empty($bkash_qr) && file_exists($_SERVER['DOCUMENT_ROOT'] . $bkash_qr)) {
                    @unlink($_SERVER['DOCUMENT_ROOT'] . $bkash_qr);
                }
                $bkash_qr = '/uploads/payment/' . $filename;
            }
        }
    }
    
    // Nagad QR
    if(isset($_FILES['nagad_qr']) && $_FILES['nagad_qr']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['nagad_qr']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        if(in_array($ext, $allowed)) {
            $filename = 'nagad_qr_' . time() . '_' . uniqid() . '.' . $ext;
            if(move_uploaded_file($_FILES['nagad_qr']['tmp_name'], $upload_dir . $filename)) {
                if(!empty($nagad_qr) && file_exists($_SERVER['DOCUMENT_ROOT'] . $nagad_qr)) {
                    @unlink($_SERVER['DOCUMENT_ROOT'] . $nagad_qr);
                }
                $nagad_qr = '/uploads/payment/' . $filename;
            }
        }
    }
    
    // Rocket QR
    if(isset($_FILES['rocket_qr']) && $_FILES['rocket_qr']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['rocket_qr']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        if(in_array($ext, $allowed)) {
            $filename = 'rocket_qr_' . time() . '_' . uniqid() . '.' . $ext;
            if(move_uploaded_file($_FILES['rocket_qr']['tmp_name'], $upload_dir . $filename)) {
                if(!empty($rocket_qr) && file_exists($_SERVER['DOCUMENT_ROOT'] . $rocket_qr)) {
                    @unlink($_SERVER['DOCUMENT_ROOT'] . $rocket_qr);
                }
                $rocket_qr = '/uploads/payment/' . $filename;
            }
        }
    }
    
    // Update database
    $stmt = $conn->prepare("UPDATE payment_settings SET 
        currency = ?, currency_symbol = ?, bank_info = ?,
        bkash_number = ?, bkash_qr = ?, nagad_number = ?, nagad_qr = ?, rocket_number = ?, rocket_qr = ?,
        sslcommerz_store_id = ?, sslcommerz_store_password = ?, sslcommerz_mode = ?,
        stripe_public_key = ?, stripe_secret_key = ?,
        paypal_client_id = ?, paypal_secret = ?, paypal_mode = ?,
        cod_status = ?, bkash_status = ?, nagad_status = ?, rocket_status = ?,
        sslcommerz_status = ?, stripe_status = ?, paypal_status = ?
        WHERE id = 1");
    
    $stmt->bind_param("sssssssssssssssssiiiiiii", 
        $currency, $currency_symbol, $bank_info,
        $bkash_number, $bkash_qr, $nagad_number, $nagad_qr, $rocket_number, $rocket_qr,
        $sslcommerz_store_id, $sslcommerz_store_password, $sslcommerz_mode,
        $stripe_public_key, $stripe_secret_key,
        $paypal_client_id, $paypal_secret, $paypal_mode,
        $cod_status, $bkash_status, $nagad_status, $rocket_status,
        $sslcommerz_status, $stripe_status, $paypal_status
    );
    
    if($stmt->execute()) {
        header("Location: " . SITE_URL . "/admin/payment-settings?updated=1");
        exit;
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "error";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Payment Settings - TechPinik Admin</title>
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
        
        .status-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            margin-left: 8px;
        }
        .status-badge.enabled {
            background: rgba(40, 167, 69, 0.3);
            color: #88ff9e;
        }
        .status-badge.disabled {
            background: rgba(220, 53, 69, 0.3);
            color: #ffaaaa;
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
        .current-image-qr img { 
            max-width: 100px; 
            max-height: 100px; 
            border-radius: 8px;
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
            .btn-submit { width: 100%; justify-content: center; }
        }
        
        .payment-method-card {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }
        .payment-method-card .method-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .payment-method-card .method-info i {
            font-size: 20px;
            color: #ffd166;
        }
        .payment-method-card .method-info .method-name {
            color: #ffffff;
            font-weight: 500;
        }
    </style>
</head>
<body>

<?php
// sidebar and topbar - পাথ ঠিক করে
$sidebar_path = $root_dir . '/admin/includes/sidebar.php';
if (file_exists($sidebar_path)) {
    include $sidebar_path;
} else {
    echo "<!-- sidebar.php not found at: $sidebar_path -->";
}

$topbar_path = $root_dir . '/admin/includes/topbar.php';
if (file_exists($topbar_path)) {
    include $topbar_path;
} else {
    echo "<!-- topbar.php not found at: $topbar_path -->";
}
?>

<div class="main-content" id="adminMainContent">
    
    <!-- ===== ALERTS ===== -->
    <?php if(isset($_GET['updated'])): ?>
    <div class="alert alert-success">
        <span><i class="fas fa-check-circle"></i> Payment settings updated successfully!</span>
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
        
        <!-- ===== PAYMENT SETTINGS CONTENT ===== -->
        <div class="tab-content active" id="tab-payment">
            <form method="POST" action="" enctype="multipart/form-data">
                
                <!-- ===== CURRENCY SETTINGS ===== -->
                <h4 class="section-title"><i class="fas fa-money-bill-wave"></i> Currency Settings</h4>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-code"></i> Currency Code</label>
                        <select name="currency">
                            <option value="BDT" <?php echo ($settings['currency'] ?? 'BDT') == 'BDT' ? 'selected' : ''; ?>>BDT - Bangladeshi Taka</option>
                            <option value="USD" <?php echo ($settings['currency'] ?? '') == 'USD' ? 'selected' : ''; ?>>USD - US Dollar</option>
                            <option value="INR" <?php echo ($settings['currency'] ?? '') == 'INR' ? 'selected' : ''; ?>>INR - Indian Rupee</option>
                            <option value="GBP" <?php echo ($settings['currency'] ?? '') == 'GBP' ? 'selected' : ''; ?>>GBP - British Pound</option>
                            <option value="EUR" <?php echo ($settings['currency'] ?? '') == 'EUR' ? 'selected' : ''; ?>>EUR - Euro</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-symbol"></i> Currency Symbol</label>
                        <input type="text" name="currency_symbol" value="<?php echo htmlspecialchars($settings['currency_symbol'] ?? '৳'); ?>" placeholder="e.g., ৳, $, €">
                        <span class="preview-text">Symbol displayed next to prices</span>
                    </div>
                </div>
                
                <hr class="section-divider">
                
                <!-- ===== MOBILE BANKING ===== -->
                <h4 class="section-title"><i class="fas fa-mobile-alt"></i> Mobile Banking</h4>
                
                <div class="info-box">
                    <i class="fas fa-info-circle"></i> <strong>Note:</strong> Enter mobile banking numbers and upload QR codes for payment. These will be displayed to customers at checkout.
                </div>
                
                <!-- bKash -->
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-mobile-alt"></i> bKash Number</label>
                        <input type="text" name="bkash_number" value="<?php echo htmlspecialchars($settings['bkash_number'] ?? ''); ?>" placeholder="e.g., 01XXXXXXXXX">
                        <span class="preview-text">Enter the bKash merchant/agent number</span>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-qrcode"></i> bKash QR Code</label>
                        <?php if(!empty($settings['bkash_qr'])): ?>
                        <div class="current-image current-image-qr">
                            <img src="<?php echo $site_url . ltrim($settings['bkash_qr'], '/'); ?>" alt="bKash QR">
                        </div>
                        <?php endif; ?>
                        <input type="file" name="bkash_qr" accept="image/*">
                        <span class="preview-text">Upload bKash QR code image</span>
                    </div>
                </div>
                
                <!-- Nagad -->
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-mobile-alt"></i> Nagad Number</label>
                        <input type="text" name="nagad_number" value="<?php echo htmlspecialchars($settings['nagad_number'] ?? ''); ?>" placeholder="e.g., 01XXXXXXXXX">
                        <span class="preview-text">Enter the Nagad merchant/agent number</span>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-qrcode"></i> Nagad QR Code</label>
                        <?php if(!empty($settings['nagad_qr'])): ?>
                        <div class="current-image current-image-qr">
                            <img src="<?php echo $site_url . ltrim($settings['nagad_qr'], '/'); ?>" alt="Nagad QR">
                        </div>
                        <?php endif; ?>
                        <input type="file" name="nagad_qr" accept="image/*">
                        <span class="preview-text">Upload Nagad QR code image</span>
                    </div>
                </div>
                
                <!-- Rocket -->
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-rocket"></i> Rocket Number</label>
                        <input type="text" name="rocket_number" value="<?php echo htmlspecialchars($settings['rocket_number'] ?? ''); ?>" placeholder="e.g., 01XXXXXXXXX">
                        <span class="preview-text">Enter the Rocket merchant/agent number</span>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-qrcode"></i> Rocket QR Code</label>
                        <?php if(!empty($settings['rocket_qr'])): ?>
                        <div class="current-image current-image-qr">
                            <img src="<?php echo $site_url . ltrim($settings['rocket_qr'], '/'); ?>" alt="Rocket QR">
                        </div>
                        <?php endif; ?>
                        <input type="file" name="rocket_qr" accept="image/*">
                        <span class="preview-text">Upload Rocket QR code image</span>
                    </div>
                </div>
                
                <hr class="section-divider">
                
                <!-- ===== BANK INFORMATION ===== -->
                <h4 class="section-title"><i class="fas fa-university"></i> Bank Information</h4>
                
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Bank Details</label>
                    <textarea name="bank_info" rows="4" placeholder="Enter bank account details for manual bank transfers..."><?php echo htmlspecialchars($settings['bank_info'] ?? ''); ?></textarea>
                    <span class="preview-text">This information will be shown to customers who choose bank transfer as payment method</span>
                </div>
                
                <hr class="section-divider">
                
                <!-- ===== GATEWAY STATUS ===== -->
                <h4 class="section-title"><i class="fas fa-toggle-on"></i> Payment Gateway Status</h4>
                
                <div class="form-row">
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="cod_status" id="cod_status" value="1" <?php echo ($settings['cod_status'] ?? 1) == 1 ? 'checked' : ''; ?>>
                            <label for="cod_status"><i class="fas fa-money-bill-wave"></i> Cash on Delivery</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="bkash_status" id="bkash_status" value="1" <?php echo ($settings['bkash_status'] ?? 1) == 1 ? 'checked' : ''; ?>>
                            <label for="bkash_status"><i class="fas fa-mobile-alt"></i> bKash</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="nagad_status" id="nagad_status" value="1" <?php echo ($settings['nagad_status'] ?? 1) == 1 ? 'checked' : ''; ?>>
                            <label for="nagad_status"><i class="fas fa-mobile-alt"></i> Nagad</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="rocket_status" id="rocket_status" value="1" <?php echo ($settings['rocket_status'] ?? 1) == 1 ? 'checked' : ''; ?>>
                            <label for="rocket_status"><i class="fas fa-rocket"></i> Rocket</label>
                        </div>
                    </div>
                </div>
                
                <hr class="section-divider">
                
                <!-- ===== SSLCOMMERZ ===== -->
                <h4 class="section-title"><i class="fas fa-credit-card"></i> SSLCommerz</h4>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="sslcommerz_status" id="sslcommerz_status" value="1" <?php echo ($settings['sslcommerz_status'] ?? 0) == 1 ? 'checked' : ''; ?>>
                    <label for="sslcommerz_status"><i class="fas fa-credit-card"></i> Enable SSLCommerz</label>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-store"></i> Store ID</label>
                        <input type="text" name="sslcommerz_store_id" value="<?php echo htmlspecialchars($settings['sslcommerz_store_id'] ?? ''); ?>" placeholder="Your SSLCommerz Store ID">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Store Password</label>
                        <input type="password" name="sslcommerz_store_password" value="<?php echo htmlspecialchars($settings['sslcommerz_store_password'] ?? ''); ?>" placeholder="Your SSLCommerz Store Password">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-globe"></i> Mode</label>
                    <select name="sslcommerz_mode">
                        <option value="sandbox" <?php echo ($settings['sslcommerz_mode'] ?? 'sandbox') == 'sandbox' ? 'selected' : ''; ?>>Sandbox (Testing)</option>
                        <option value="live" <?php echo ($settings['sslcommerz_mode'] ?? '') == 'live' ? 'selected' : ''; ?>>Live (Production)</option>
                    </select>
                    <span class="preview-text">Use Sandbox for testing, Live for real transactions</span>
                </div>
                
                <hr class="section-divider">
                
                <!-- ===== STRIPE ===== -->
                <h4 class="section-title"><i class="fab fa-stripe-s"></i> Stripe</h4>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="stripe_status" id="stripe_status" value="1" <?php echo ($settings['stripe_status'] ?? 0) == 1 ? 'checked' : ''; ?>>
                    <label for="stripe_status"><i class="fab fa-stripe-s"></i> Enable Stripe</label>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-key"></i> Publishable Key</label>
                        <input type="text" name="stripe_public_key" value="<?php echo htmlspecialchars($settings['stripe_public_key'] ?? ''); ?>" placeholder="pk_test_...">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Secret Key</label>
                        <input type="password" name="stripe_secret_key" value="<?php echo htmlspecialchars($settings['stripe_secret_key'] ?? ''); ?>" placeholder="sk_test_...">
                    </div>
                </div>
                
                <hr class="section-divider">
                
                <!-- ===== PAYPAL ===== -->
                <h4 class="section-title"><i class="fab fa-paypal"></i> PayPal</h4>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="paypal_status" id="paypal_status" value="1" <?php echo ($settings['paypal_status'] ?? 0) == 1 ? 'checked' : ''; ?>>
                    <label for="paypal_status"><i class="fab fa-paypal"></i> Enable PayPal</label>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> Client ID</label>
                        <input type="text" name="paypal_client_id" value="<?php echo htmlspecialchars($settings['paypal_client_id'] ?? ''); ?>" placeholder="Your PayPal Client ID">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Secret</label>
                        <input type="password" name="paypal_secret" value="<?php echo htmlspecialchars($settings['paypal_secret'] ?? ''); ?>" placeholder="Your PayPal Secret">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-globe"></i> Mode</label>
                    <select name="paypal_mode">
                        <option value="sandbox" <?php echo ($settings['paypal_mode'] ?? 'sandbox') == 'sandbox' ? 'selected' : ''; ?>>Sandbox (Testing)</option>
                        <option value="live" <?php echo ($settings['paypal_mode'] ?? '') == 'live' ? 'selected' : ''; ?>>Live (Production)</option>
                    </select>
                    <span class="preview-text">Use Sandbox for testing, Live for real transactions</span>
                </div>
                
                <!-- ===== FORM ACTIONS ===== -->
                <div class="form-actions">
                    <button type="submit" name="update_payment" class="btn-submit">
                        <i class="fas fa-save"></i> Save Payment Settings
                    </button>
                </div>
                
            </form>
        </div>
    </div>
</div>

<script>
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