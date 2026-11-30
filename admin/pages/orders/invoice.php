<?php
// ============================================
// admin/pages/orders/invoice.php
// Complete Invoice — Error Safe
// ============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ═══════════════════════════════════════
// 1. LOAD CONFIG — সঠিক পাথ
// ═══════════════════════════════════════
// admin/pages/orders/ থেকে ৩ ধাপ উপরে root/config/config.php
$config_candidates = [
    __DIR__ . '/../../../config/config.php',           // admin/pages/orders/../../../config/
    dirname(__DIR__, 3) . '/config/config.php',        // admin/pages/orders/../../../
    __DIR__ . '/../../../../config/config.php',        // fallback
    $_SERVER['DOCUMENT_ROOT'] . '/config/config.php',  // root
];

$config_file = null;
foreach ($config_candidates as $cf) {
    if (file_exists($cf)) {
        $config_file = $cf;
        break;
    }
}

if (!$config_file) {
    die('<h1>Config not found</h1><p>Tried:</p><pre>' . htmlspecialchars(print_r($config_candidates, true)) . '</pre>');
}

require_once $config_file;

// ═══════════════════════════════════════
// 2. CONFIG VALIDATION
// ═══════════════════════════════════════
if (!function_exists('getDB')) {
    die('<h1>Error: getDB() function not found</h1><p>Config loaded from: ' . htmlspecialchars($config_file) . '</p>');
}

if (!defined('SITE_URL')) {
    die('<h1>Error: SITE_URL not defined</h1><p>Config loaded from: ' . htmlspecialchars($config_file) . '</p>');
}

// ═══════════════════════════════════════
// 3. SESSION CHECK
// ═══════════════════════════════════════
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    // Login page-এ পাঠাও
    $login_url = '/admin/login.php';
    header('Location: ' . $login_url);
    exit;
}

// ═══════════════════════════════════════
// 4. DATABASE
// ═══════════════════════════════════════
$conn = getDB();

if (!$conn) {
    die('<h1>Database connection failed</h1>');
}

$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;
$site_url = SITE_URL;
$base_url = rtrim($site_url, '/') . '/';

// ═══════════════════════════════════════
// 5. ORDER ID DETECTION — Multi-source
// ═══════════════════════════════════════
$order_id = 0;

// From $_GET['id']
if (isset($_GET['id']) && intval($_GET['id']) > 0) {
    $order_id = intval($_GET['id']);
}

// From $_GET['order_id']
if ($order_id == 0 && isset($_GET['order_id']) && intval($_GET['order_id']) > 0) {
    $order_id = intval($_GET['order_id']);
}

// From $_GET['order'] (order number like POS-2026-XXXXX)
if ($order_id == 0 && !empty($_GET['order'])) {
    $order_num = $conn->real_escape_string($_GET['order']);
    $q = $conn->query("SELECT id FROM orders WHERE order_number = '$order_num' LIMIT 1");
    if ($q && $q->num_rows > 0) {
        $order_id = (int)$q->fetch_assoc()['id'];
    }
}

// From REQUEST_URI
if ($order_id == 0) {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if (preg_match('#/invoice/(\d+)#', $uri, $m)) {
        $order_id = (int)$m[1];
    } elseif (preg_match('#[?&]id=(\d+)#', $uri, $m)) {
        $order_id = (int)$m[1];
    }
}

// ═══════════════════════════════════════
// 6. ID MISSING
// ═══════════════════════════════════════
if ($order_id == 0) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Invoice ID Missing</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Inter', sans-serif; background: #f5f5f5; padding: 50px 20px; text-align: center; }
            .box { max-width: 500px; margin: 0 auto; background: #fff; padding: 40px 30px; border-radius: 16px; box-shadow: 0 5px 30px rgba(0,0,0,0.08); }
            h1 { color: #dc3545; font-size: 22px; margin-bottom: 15px; }
            p { color: #666; font-size: 14px; margin-bottom: 15px; line-height: 1.6; }
            .url { background: #f8f9fa; padding: 10px 15px; border-radius: 8px; font-family: monospace; font-size: 12px; color: #333; margin: 15px 0; word-break: break-all; }
            .btn { display: inline-block; background: #ffc107; color: #fff; padding: 12px 30px; border-radius: 30px; text-decoration: none; font-weight: 700; margin-top: 10px; }
        </style>
    </head>
    <body>
        <div class="box">
            <h1>Invoice ID Missing</h1>
            <p>Order ID পাওয়া যায়নি। URL-এ <code>?id=144</code> যোগ করুন।</p>
            <div class="url"><?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? '') ?></div>
            <a href="/admin/orders" class="btn">← Back to Orders</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// ═══════════════════════════════════════
// 7. GET ORDER
// ═══════════════════════════════════════
$order_query = $conn->query("
    SELECT o.*, 
           d.name as district_name,
           t.name as thana_name
    FROM orders o
    LEFT JOIN districts d ON o.district_id = d.id
    LEFT JOIN thanas t ON o.thana_id = t.id
    WHERE o.id = $order_id
    LIMIT 1
");

$order = $order_query ? $order_query->fetch_assoc() : null;

if (!$order) {
    // ⚡ Debug info
    $total_orders = 0;
    $r = $conn->query("SELECT COUNT(*) as c FROM orders");
    if ($r) $total_orders = (int)$r->fetch_assoc()['c'];
    
    $max_id = 0;
    $r2 = $conn->query("SELECT MAX(id) as m FROM orders");
    if ($r2) $max_id = (int)$r2->fetch_assoc()['m'];
    
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Order Not Found</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Inter', sans-serif; background: #f5f5f5; padding: 50px 20px; }
            .box { max-width: 600px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 16px; box-shadow: 0 5px 30px rgba(0,0,0,0.08); }
            h1 { color: #dc3545; font-size: 22px; margin-bottom: 15px; }
            .info { background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 15px 0; font-family: monospace; font-size: 12px; line-height: 1.8; }
            .info strong { color: #333; }
            .btn { display: inline-block; background: #ffc107; color: #fff; padding: 10px 25px; border-radius: 25px; text-decoration: none; font-weight: 700; margin-top: 15px; }
        </style>
    </head>
    <body>
        <div class="box">
            <h1>Order Not Found</h1>
            <p>Order #<?= $order_id ?> ডাটাবেজে নেই।</p>
            <div class="info">
                <strong>Debug Info:</strong><br>
                Requested Order ID: <strong><?= $order_id ?></strong><br>
                Database: <strong><?= htmlspecialchars(DB_NAME ?? 'N/A') ?></strong><br>
                Total Orders in DB: <strong><?= $total_orders ?></strong><br>
                Max Order ID: <strong><?= $max_id ?></strong><br>
                DB Host: <strong><?= htmlspecialchars(DB_HOST ?? 'N/A') ?></strong>
            </div>
            <a href="/admin/orders" class="btn">← Back to Orders</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// ═══════════════════════════════════════
// 8. HELPER FUNCTIONS
// ═══════════════════════════════════════

// Delivery Charge
function getDeliveryCharge($conn, $district_name) {
    $d = $conn->real_escape_string($district_name ?? '');
    $q = $conn->query("SELECT delivery_charge FROM districts WHERE name = '$d' AND status = 'active' LIMIT 1");
    if ($q && $q->num_rows > 0) {
        return floatval($q->fetch_assoc()['delivery_charge']);
    }
    return 60.00;
}

// Amount to Words (simple)
function numberToWords($amount) {
    $num = floor($amount);
    if ($num == 0) return 'Zero Taka';
    
    $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    $teens = ['Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    
    $convert = function($n) use (&$convert, $ones, $tens, $teens) {
        if ($n === 0) return '';
        if ($n < 10) return $ones[$n];
        if ($n < 20) return $teens[$n - 10];
        if ($n < 100) {
            $t = floor($n / 10);
            $o = $n % 10;
            return $tens[$t] . ($o > 0 ? ' ' . $ones[$o] : '');
        }
        if ($n < 1000) {
            $h = floor($n / 100);
            $rest = $n % 100;
            return $ones[$h] . ' Hundred' . ($rest > 0 ? ' ' . $convert($rest) : '');
        }
        if ($n < 100000) {
            $th = floor($n / 1000);
            $rest = $n % 1000;
            return $convert($th) . ' Thousand' . ($rest > 0 ? ' ' . $convert($rest) : '');
        }
        if ($n < 10000000) {
            $l = floor($n / 100000);
            $rest = $n % 100000;
            return $convert($l) . ' Lakh' . ($rest > 0 ? ' ' . $convert($rest) : '');
        }
        $c = floor($n / 10000000);
        $rest = $n % 10000000;
        return $convert($c) . ' Crore' . ($rest > 0 ? ' ' . $convert($rest) : '');
    };
    
    return $convert($num) . ' Taka';
}

// Product Category
function getProductCategory($product_name) {
    $categories = [
        'Audio Devices' => ['airpods', 'headphone', 'speaker', 'neckband', 'earphone', 'headset', 'buds'],
        'Smart Gadgets' => ['smart watch', 'smartwatch', 'mini fan', 'power bank', 'smart band', 'gadget'],
        'Accessories' => ['cable', 'power adapter', 'microphone', 'charger', 'adapter', 'usb', 'connector'],
        'Gaming' => ['gaming', 'keyboard', 'mouse', 'controller', 'joystick', 'game'],
        'Covers' => ['cover', 'case', 'back cover', 'mobile cover', 'airpods cover', 'case cover']
    ];
    $pl = strtolower($product_name);
    foreach($categories as $cat => $keywords) {
        foreach($keywords as $kw) {
            if(strpos($pl, $kw) !== false) return $cat;
        }
    }
    return 'Accessories';
}

// Product Image
function getProductImage($conn, $product_id, $site_url) {
    $q = $conn->query("SELECT image_path FROM product_images WHERE product_id = $product_id AND is_primary = 1 LIMIT 1");
    if ($q && $q->num_rows > 0) {
        $row = $q->fetch_assoc();
        $path = ltrim($row['image_path'], '/');
        if (strpos($path, 'http') === 0) return $path;
        return rtrim($site_url, '/') . '/' . $path;
    }
    return rtrim($site_url, '/') . '/assets/images/no-image.png';
}

// ═══════════════════════════════════════
// 9. GET ORDER DATA
// ═══════════════════════════════════════
$delivery_charge = getDeliveryCharge($conn, $order['district_name'] ?? '');

// Free delivery check
$has_free_delivery = false;
$check_items = $conn->query("SELECT oi.product_id, oi.product_name, p.free_delivery 
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = $order_id");
if ($check_items && $check_items->num_rows > 0) {
    while ($item = $check_items->fetch_assoc()) {
        if (!empty($item['free_delivery']) && $item['free_delivery'] == 1) {
            $has_free_delivery = true;
            break;
        }
    }
}
if ($has_free_delivery) $delivery_charge = 0;

// Get order items
$items_query = $conn->query("SELECT * FROM order_items WHERE order_id = $order_id");

// Calculate subtotal
$subtotal = 0;
$items_array = [];
if ($items_query && $items_query->num_rows > 0) {
    while ($item = $items_query->fetch_assoc()) {
        $item['_subtotal'] = $item['price'] * $item['quantity'];
        $subtotal += $item['_subtotal'];
        $items_array[] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?> - TechPinik</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #e8e8e8; padding: 30px 20px; }
        .invoice-container { max-width: 1000px; margin: 0 auto; background: #fff; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .invoice-header { padding: 20px 30px 15px; border-bottom: 1px solid #eee; }
        .header-row { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; }
        .logo-section { flex: 1; }
        .logo-img { max-width: 130px; max-height: 110px; object-fit: contain; }
        .address-section { text-align: right; flex: 1; }
        .address-section .company-name { font-weight: 700; font-size: 22px; margin-bottom: 6px; }
        .company-name .tech { color: #02a7e8; }
        .company-name .pinik { color: #f79a0d; }
        .address-section p { font-size: 10px; color: #555; line-height: 1.4; margin-bottom: 2px; }
        .invoice-title-section { text-align: center; padding: 12px 0 8px; border-bottom: 1px solid #eee; }
        .invoice-title-section h2 { font-size: 24px; font-weight: 800; color: #1f0554; letter-spacing: 2px; }
        .info-section { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 20px; padding: 18px 30px; background: #f8f9fa; border-bottom: 1px solid #eee; }
        .customer-info h4, .invoice-details h4 { font-size: 13px; font-weight: 700; color: #1f0554; margin-bottom: 8px; border-left: 3px solid #ffc107; padding-left: 8px; }
        .customer-info p, .invoice-details p { font-size: 12px; color: #555; margin-bottom: 4px; line-height: 1.4; }
        .invoice-details { text-align: right; }
        .invoice-details h4 { border-left: none; border-right: 3px solid #ffc107; padding-left: 0; padding-right: 8px; display: inline-block; }
        .invoice-details .label { font-weight: 600; color: #333; }
        .table-section { padding: 20px 30px; }
        .invoice-table { width: 100%; border-collapse: collapse; font-size: 11px; }
        .invoice-table th { background: #f5f0e8; color: #1f0554; padding: 10px 8px; text-align: left; font-weight: 700; border-bottom: 1px solid #ddd; }
        .invoice-table td { padding: 8px; border-bottom: 1px solid #e0e0e0; vertical-align: top; }
        .invoice-table .product-img { width: 40px; height: 40px; object-fit: contain; border-radius: 6px; background: #f5f5f5; padding: 3px; }
        .product-name { font-weight: 600; color: #333; }
        .free-delivery-badge-invoice { display: inline-block; padding: 1px 8px; border-radius: 12px; font-size: 8px; font-weight: 600; background: rgba(37, 211, 102, 0.15); color: #25d366; margin-left: 5px; }
        .summary-section { padding: 0 30px 20px; display: flex; justify-content: flex-end; }
        .summary-table { width: 280px; border-collapse: collapse; }
        .summary-table td { padding: 5px 0; font-size: 12px; border-bottom: 1px solid #f0f0f0; }
        .summary-table td:first-child { font-weight: 500; color: #555; }
        .summary-table td:last-child { text-align: right; font-weight: 600; }
        .summary-table .delivery-row td { border-bottom: none; }
        .summary-table .total-row td { padding-top: 8px; border-top: 1px dashed #ddd; border-bottom: none; font-size: 15px; font-weight: 800; color: #e67e22; }
        .due-row td { color: #dc3545; font-weight: 700; }
        .free-delivery-label { color: #25d366; font-weight: 600; }
        .invoice-footer { padding: 15px 30px 20px; border-top: 1px solid #eee; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 20px; }
        .amount-words { flex: 1; }
        .amount-words p { font-size: 11px; color: #555; font-style: italic; }
        .signature-box { display: flex; justify-content: space-between; align-items: flex-end; width: 100%; margin-top: 30px; }
        .signature-left { text-align: left; width: 45%; }
        .signature-right { text-align: right; width: 45%; }
        .signature-left hr, .signature-right hr { width: 100%; margin-top: 40px; border: none; border-top: 1px solid #ccc; }
        .signature-left p, .signature-right p { font-size: 11px; color: #666; margin-bottom: 5px; font-weight: 500; }
        .action-buttons { padding: 20px 30px 25px; display: flex; justify-content: center; gap: 15px; flex-wrap: wrap; background: transparent; border-top: 1px solid #eee; }
        .btn { padding: 10px 25px; border-radius: 50px; text-decoration: none; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; border: none; transition: all 0.3s ease; }
        .btn-print { background: linear-gradient(135deg, #ffc107, #ff9800); color: #1f0554; box-shadow: 0 2px 8px rgba(255,193,7,0.3); }
        .btn-print:hover { transform: translateY(-2px); box-shadow: 0 4px 15px rgba(255,193,7,0.4); }
        .btn-back { background: linear-gradient(135deg, #6c757d, #5a6268); color: #fff; box-shadow: 0 2px 8px rgba(108,117,125,0.3); }
        .btn-back:hover { transform: translateY(-2px); box-shadow: 0 4px 15px rgba(108,117,125,0.4); }
        .btn i { font-size: 13px; }
        @media print {
            body { background: #fff; padding: 0; margin: 0; }
            .action-buttons, .btn, .no-print { display: none !important; }
            .invoice-container { box-shadow: none; max-width: 100%; margin: 0; padding: 0; }
            .invoice-header, .info-section, .table-section, .invoice-footer { padding: 10px 15px; }
            .header-row { display: flex !important; justify-content: space-between !important; align-items: center !important; flex-direction: row !important; }
            .logo-section { text-align: left !important; width: auto !important; }
            .address-section { text-align: right !important; width: auto !important; }
            .info-section { display: flex !important; justify-content: space-between !important; align-items: flex-start !important; flex-direction: row !important; }
            .customer-info { text-align: left !important; width: 48% !important; }
            .invoice-details { text-align: right !important; width: 48% !important; }
            .invoice-details h4 { border-right: 3px solid #ffc107 !important; border-left: none !important; padding-right: 10px !important; padding-left: 0 !important; display: inline-block !important; }
            .summary-section { display: flex !important; justify-content: flex-end !important; }
            .summary-table { width: 280px !important; margin-left: auto !important; }
            .signature-box { display: flex !important; justify-content: space-between !important; align-items: flex-end !important; flex-direction: row !important; width: 100% !important; margin-top: 30px !important; }
            .signature-left { text-align: left !important; width: 45% !important; }
            .signature-right { text-align: right !important; width: 45% !important; }
            .signature-left hr, .signature-right hr { margin-top: 40px !important; width: 100% !important; }
            .invoice-table th { background: #e8e8e8 !important; color: #000 !important; }
            .invoice-table td { border-bottom: 1px solid #ddd !important; }
        }
        @media (max-width: 768px) {
            body { padding: 15px 10px; }
            .invoice-header, .info-section, .table-section, .invoice-footer { padding: 12px 20px; }
            .header-row { flex-direction: column; text-align: center; }
            .logo-section { text-align: center; }
            .address-section { text-align: center; }
            .info-section { flex-direction: column; }
            .invoice-details { text-align: left; }
            .invoice-details h4 { border-right: none; border-left: 3px solid #ffc107; padding-left: 8px; padding-right: 0; display: inline-block; }
            .summary-section { justify-content: center; }
            .signature-box { flex-direction: column; align-items: center; gap: 30px; margin-top: 20px; }
            .signature-left, .signature-right { text-align: center; width: 100%; }
            .action-buttons { gap: 10px; }
            .btn { padding: 8px 18px; font-size: 12px; }
        }
        @media (max-width: 480px) {
            .invoice-table th, .invoice-table td { padding: 5px 4px; font-size: 9px; }
            .summary-table { width: 100%; }
            .logo-img { max-width: 100px; max-height: 85px; }
            .address-section .company-name { font-size: 18px; }
            .action-buttons { flex-direction: column; align-items: center; }
            .btn { width: 80%; justify-content: center; }
            .invoice-table .product-img { width: 30px; height: 30px; }
        }
    </style>
</head>
<body>
<div class="invoice-container">
    <!-- Header -->
    <div class="invoice-header">
        <div class="header-row">
            <div class="logo-section">
                <img src="<?= htmlspecialchars($base_url) ?>frontend/assets/images/logo.png" alt="TechPinik" class="logo-img" onerror="this.src='/favicon.ico'">
            </div>
            <div class="address-section">
                <div class="company-name">
                    <span class="tech">Tech</span><span class="pinik">Pinik</span>
                </div>
                <p>1034, East Shewrapara, Kafrul, Mirpur, Dhaka-1216</p>
                <p><i class="fas fa-phone-alt"></i> +8801815115533 | <i class="fas fa-envelope"></i> info@techpinik.com</p>
                <p><i class="fas fa-globe"></i> www.techpinik.com</p>
            </div>
        </div>
    </div>

    <!-- Invoice Title -->
    <div class="invoice-title-section">
        <h2>INVOICE</h2>
    </div>

    <!-- Info -->
    <div class="info-section">
        <div class="customer-info">
            <h4><i class="fas fa-user"></i> Bill To,</h4>
            <p><strong><?= htmlspecialchars($order['customer_name'] ?? '') ?></strong></p>
            <p><?= htmlspecialchars($order['customer_address'] ?? '') ?></p>
            <p><i class="fas fa-phone-alt"></i> <?= htmlspecialchars($order['customer_phone'] ?? '') ?></p>
        </div>
        <div class="invoice-details">
            <h4><i class="fas fa-receipt"></i> Invoice Details</h4>
            <p><span class="label">Invoice No:</span> <?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></p>
            <p><span class="label">Date:</span> <?= date('d-m-Y', strtotime($order['created_at'])) ?></p>
            <p><span class="label">Sold By:</span> TechPinik</p>
            <p><span class="label">Payment:</span> <?= htmlspecialchars($order['payment_method'] ?? 'Cash on Delivery') ?></p>
            <?php if (!empty($order['transaction_id']) && ($order['payment_method'] ?? '') != 'Cash on Delivery'): ?>
            <p><span class="label">Transaction ID:</span> <?= htmlspecialchars($order['transaction_id']) ?></p>
            <?php endif; ?>
            <?php if ($has_free_delivery): ?>
            <p><span class="label" style="color:#25d366;"><i class="fas fa-truck"></i> Delivery:</span> <span style="color:#25d366; font-weight:600;">Free Delivery</span></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Items -->
    <div class="table-section">
        <table class="invoice-table">
            <thead>
                <tr>
                    <th width="40">S.N</th>
                    <th width="50">Image</th>
                    <th width="15%">Component</th>
                    <th width="30%">Product Name</th>
                    <th width="10%">Warranty</th>
                    <th width="8%">Qty</th>
                    <th width="12%">Unit Price</th>
                    <th width="12%">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($items_array)): 
                    $sl = 1;
                    foreach ($items_array as $item): 
                        $component = getProductCategory($item['product_name'] ?? '');
                        $product_id = (int)($item['product_id'] ?? 0);
                        $img_src = getProductImage($conn, $product_id, $site_url);
                        
                        $is_free = false;
                        if ($product_id > 0) {
                            $fc = $conn->query("SELECT free_delivery FROM products WHERE id = $product_id LIMIT 1");
                            if ($fc && $fc->num_rows > 0) {
                                $is_free = ($fc->fetch_assoc()['free_delivery'] == 1);
                            }
                        }
                ?>
                <tr>
                    <td><?= $sl++ ?></td>
                    <td><img src="<?= htmlspecialchars($img_src) ?>" class="product-img" onerror="this.src='<?= htmlspecialchars($base_url) ?>assets/images/no-image.png'" alt=""></td>
                    <td><?= htmlspecialchars($component) ?></td>
                    <td>
                        <div class="product-name"><?= htmlspecialchars($item['product_name'] ?? '') ?></div>
                        <?php if ($is_free): ?>
                        <span class="free-delivery-badge-invoice"><i class="fas fa-truck"></i> Free Delivery</span>
                        <?php endif; ?>
                    </td>
                    <td>As per brand</td>
                    <td><?= (int)$item['quantity'] ?> pc</td>
                    <td>Tk <?= number_format((float)$item['price'], 0) ?></td>
                    <td>Tk <?= number_format((float)$item['_subtotal'], 0) ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Summary -->
    <div class="summary-section">
        <table class="summary-table">
            <tr><td style="border-bottom:none;">Subtotal</td><td>Tk <?= number_format($subtotal, 0) ?></td></tr>
            <tr class="delivery-row">
                <td>
                    <?php if ($has_free_delivery): ?>
                    <span class="free-delivery-label"><i class="fas fa-truck"></i> Delivery (Free)</span>
                    <?php else: ?>
                    Delivery Charge
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($has_free_delivery): ?>
                    <span class="free-delivery-label">Free</span>
                    <?php else: ?>
                    Tk <?= number_format($delivery_charge, 0) ?>
                    <?php endif; ?>
                </td>
            </tr>
            <tr class="total-row"><td><strong>Total Amount</strong></td><td><strong>Tk <?= number_format((float)$order['total_amount'], 0) ?></strong></td></tr>
            <tr class="due-row"><td><strong>Current Due</strong></td><td><strong>Tk 0.00</strong></td></tr>
            <tr class="due-row"><td><strong>Total Due</strong></td><td><strong>Tk 0.00</strong></td></tr>
        </table>
    </div>

    <!-- Words -->
    <div class="invoice-footer">
        <div class="amount-words">
            <p><strong>In words:</strong> <?= numberToWords((float)$order['total_amount']) ?> Only</p>
        </div>
    </div>

    <!-- Signature -->
    <div class="invoice-footer">
        <div class="signature-box">
            <div class="signature-left">
                <p>Customer's Signature</p>
                <hr>
            </div>
            <div class="signature-right">
                <p>Authority Signature</p>
                <hr>
            </div>
        </div>
    </div>
</div>

<!-- Buttons -->
<div class="action-buttons no-print">
    <button class="btn btn-print" onclick="window.print()">
        <i class="fas fa-print"></i> Print Invoice
    </button>
    <a href="/admin/orders/detail.php?id=<?= (int)$order_id ?>" class="btn btn-back">
        <i class="fas fa-arrow-left"></i> Back to Order Details
    </a>
</div>
</body>
</html>