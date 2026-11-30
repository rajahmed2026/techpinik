<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';

// ===== DATABASE CONNECTION (Same as other pages) =====
$conn = getDB();

// ===== SITE_URL =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}

// Get order ID from URL
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if($order_id == 0) {
    $demo_mode = true;
} else {
    $demo_mode = false;
    
    $order_query = $conn->query("SELECT o.*, d.name as district_name, t.name as thana_name 
        FROM orders o 
        LEFT JOIN districts d ON o.district_id = d.id 
        LEFT JOIN thanas t ON o.thana_id = t.id 
        WHERE o.id = $order_id");
    
    if($order_query && $order_query->num_rows > 0) {
        $order_data = $order_query->fetch_assoc();
    } else {
        $demo_mode = true;
    }
    
    $items_query = $conn->query("SELECT * FROM order_items WHERE order_id = $order_id");
    $order_items = [];
    if($items_query && $items_query->num_rows > 0) {
        while($item = $items_query->fetch_assoc()) {
            $order_items[] = $item;
        }
    }
}

function getDeliveryCharge($conn, $district_name) {
    $district_query = $conn->query("SELECT delivery_charge FROM districts WHERE name = '$district_name' AND status = 'active'");
    if($district_query && $district_query->num_rows > 0) {
        return floatval($district_query->fetch_assoc()['delivery_charge']);
    }
    return 60.00;
}

function getProductCategory($product_name, $conn) {
    $categories = [
        'Audio Devices' => ['airpods', 'headphone', 'speaker', 'neckband', 'earphone', 'headset', 'buds'],
        'Smart Gadgets' => ['smart watch', 'smartwatch', 'mini fan', 'power bank', 'smart band', 'gadget'],
        'Accessories' => ['cable', 'power adapter', 'microphone', 'charger', 'adapter', 'usb', 'connector'],
        'Gaming' => ['gaming', 'keyboard', 'mouse', 'controller', 'joystick', 'game'],
        'Covers' => ['cover', 'case', 'back cover', 'mobile cover', 'airpods cover', 'case cover']
    ];
    
    $product_lower = strtolower($product_name);
    
    foreach($categories as $category => $keywords) {
        foreach($keywords as $keyword) {
            if(strpos($product_lower, $keyword) !== false) {
                return $category;
            }
        }
    }
    return 'Accessories';
}

function hasFreeDelivery($conn, $order_id) {
    $check_query = $conn->query("SELECT COUNT(*) as free_count FROM order_items WHERE order_id = $order_id AND free_delivery = 1");
    if($check_query && $check_query->num_rows > 0) {
        $row = $check_query->fetch_assoc();
        return $row['free_count'] > 0;
    }
    return false;
}

function getItemFreeDeliveryStatus($conn, $order_id) {
    $status = [];
    $query = $conn->query("SELECT product_id, free_delivery FROM order_items WHERE order_id = $order_id");
    if($query) {
        while($row = $query->fetch_assoc()) {
            $status[$row['product_id']] = $row['free_delivery'] == 1;
        }
    }
    return $status;
}

if($demo_mode || empty($order_data)) {
    $inv_id = isset($_GET['id']) ? 'ORD-' . date('Ymd') . '-' . $_GET['id'] : 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
    $delivery_charge = 60.00;
    $order = [
        'invoice_no' => $inv_id,
        'date' => date('d-m-Y'),
        'customer' => [
            'name' => 'Adib Ahnam',
            'address' => 'East Shewrapara, Mirpur, Dhaka 1216',
            'phone' => '01770406020'
        ],
        'sold_by' => 'TechPinik',
        'payment_term' => 'Cash on Delivery',
        'items' => [],
        'subtotal' => 0,
        'delivery_charge' => $delivery_charge,
        'total_amount' => 0,
        'total_paid' => 0,
        'current_due' => 0,
        'total_due' => 0,
        'has_free_delivery' => false
    ];
    
    $demo_items = [
        ['name' => 'Apple AirPods Pro 2nd Gen', 'qty' => 1, 'price' => 18999.00, 'free_delivery' => 0],
        ['name' => 'Samsung Galaxy Buds2 Pro', 'qty' => 1, 'price' => 12999.00, 'free_delivery' => 0],
        ['name' => 'Boat Airdopes 131', 'qty' => 2, 'price' => 1299.00, 'free_delivery' => 0],
        ['name' => 'TP-Link Archer C6 AC1200 Router', 'qty' => 1, 'price' => 3550.00, 'free_delivery' => 0],
        ['name' => 'Dahua DHI-XVR4232AN DVR', 'qty' => 1, 'price' => 33500.00, 'free_delivery' => 0],
        ['name' => 'Adata 128GB Micro SD Card', 'qty' => 2, 'price' => 1550.00, 'free_delivery' => 0]
    ];
    
    foreach($demo_items as $item) {
        $order['items'][] = [
            'component' => getProductCategory($item['name'], $conn),
            'name' => $item['name'],
            'sn' => '',
            'warranty' => '1 Year',
            'qty' => $item['qty'],
            'price' => $item['price'],
            'free_delivery' => $item['free_delivery'] ?? 0
        ];
        $order['subtotal'] += $item['price'] * $item['qty'];
    }
    
    $order['delivery_charge'] = $delivery_charge;
    $order['total_amount'] = $order['subtotal'] + $delivery_charge;
    $order['current_due'] = $order['total_amount'];
    $order['total_due'] = $order['total_amount'];
    $order['has_free_delivery'] = false;
    
} else {
    $has_free_delivery = hasFreeDelivery($conn, $order_id);
    $free_delivery_status = getItemFreeDeliveryStatus($conn, $order_id);
    
    $delivery_charge = 0;
    if(!$has_free_delivery) {
        $delivery_charge = getDeliveryCharge($conn, $order_data['district_name']);
    }
    
    $order = [
        'invoice_no' => $order_data['order_number'],
        'date' => date('d-m-Y', strtotime($order_data['created_at'])),
        'customer' => [
            'name' => $order_data['customer_name'],
            'address' => $order_data['customer_address'],
            'phone' => $order_data['customer_phone']
        ],
        'sold_by' => 'TechPinik',
        'payment_term' => $order_data['payment_method'],
        'items' => [],
        'subtotal' => 0,
        'delivery_charge' => $delivery_charge,
        'total_amount' => floatval($order_data['total_amount']),
        'total_paid' => 0,
        'current_due' => floatval($order_data['total_amount']),
        'total_due' => floatval($order_data['total_amount']),
        'has_free_delivery' => $has_free_delivery
    ];
    
    foreach($order_items as $item) {
        $is_free = isset($free_delivery_status[$item['product_id']]) ? $free_delivery_status[$item['product_id']] : false;
        $order['items'][] = [
            'component' => getProductCategory($item['product_name'], $conn),
            'name' => $item['product_name'],
            'sn' => '',
            'warranty' => 'As per brand',
            'qty' => $item['quantity'],
            'price' => floatval($item['price']),
            'free_delivery' => $is_free ? 1 : 0
        ];
        $order['subtotal'] += $item['price'] * $item['quantity'];
    }
    
    $order['total_amount'] = $order['subtotal'] + $delivery_charge;
    $order['current_due'] = $order['total_amount'];
    $order['total_due'] = $order['total_amount'];
}

function amountInWords($number) {
    $words = array(
        '0' => '', '1' => 'One', '2' => 'Two', '3' => 'Three', '4' => 'Four', '5' => 'Five',
        '6' => 'Six', '7' => 'Seven', '8' => 'Eight', '9' => 'Nine', '10' => 'Ten',
        '11' => 'Eleven', '12' => 'Twelve', '13' => 'Thirteen', '14' => 'Fourteen',
        '15' => 'Fifteen', '16' => 'Sixteen', '17' => 'Seventeen', '18' => 'Eighteen',
        '19' => 'Nineteen', '20' => 'Twenty', '30' => 'Thirty', '40' => 'Forty',
        '50' => 'Fifty', '60' => 'Sixty', '70' => 'Seventy', '80' => 'Eighty', '90' => 'Ninety'
    );
    
    $num = round($number, 2);
    $integerPart = floor($num);
    $fractionPart = round(($num - $integerPart) * 100);
    
    if($integerPart == 0) return 'Zero Taka';
    
    $result = '';
    if($integerPart >= 1000) {
        $thousands = floor($integerPart / 1000);
        $result .= amountInWordsThousands($thousands) . ' Thousand ';
        $integerPart %= 1000;
    }
    if($integerPart >= 100) {
        $hundreds = floor($integerPart / 100);
        $result .= $words[$hundreds] . ' Hundred ';
        $integerPart %= 100;
    }
    if($integerPart > 0) {
        if($integerPart <= 20) {
            $result .= $words[$integerPart];
        } else {
            $tens = floor($integerPart / 10) * 10;
            $units = $integerPart % 10;
            $result .= $words[$tens];
            if($units > 0) $result .= ' ' . $words[$units];
        }
    }
    
    $result .= ' Taka';
    if($fractionPart > 0) {
        $result .= ' and ' . $fractionPart . ' Paisa';
    }
    return trim($result) . ' Only';
}

function amountInWordsThousands($num) {
    $words = array('', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen');
    if($num <= 19) return $words[$num];
    $tens = floor($num / 10);
    $units = $num % 10;
    $tensWords = array('', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety');
    return $tensWords[$tens] . ($units ? ' ' . $words[$units] : '');
}
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - <?php echo $order['invoice_no']; ?> | TechPinik</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="shortcut icon" href="/favicon.ico">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Poppins', 'Segoe UI', 'Tahoma', sans-serif;
            background: #e8e8e8;
            padding: 30px 20px;
        }
        
        .invoice-container {
            max-width: 1000px;
            margin: 0 auto;
            background: #fff;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .invoice-header {
            padding: 20px 30px 15px 30px;
            border-bottom: 1px solid #eee;
        }
        
        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .logo-section { flex: 1; }
        
        .logo-img {
            max-width: 130px;
            max-height: 110px;
            object-fit: contain;
        }
        
        .address-section {
            text-align: right;
            flex: 1;
        }
        
        .address-section .company-name {
            font-weight: 700;
            font-size: 22px;
            margin-bottom: 6px;
        }
        
        .company-name .tech { color: #1f0554; }
        .company-name .pinik { color: #ffc107; }
        
        .address-section p {
            font-size: 10px;
            color: #555;
            line-height: 1.4;
            margin-bottom: 2px;
        }
        
        .invoice-title-section {
            text-align: center;
            padding: 12px 0 8px 0;
            border-bottom: 1px solid #eee;
        }
        
        .invoice-title-section h2 {
            font-size: 24px;
            font-weight: 800;
            color: #1f0554;
            letter-spacing: 2px;
        }
        
        .info-section {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            padding: 18px 30px;
            background: #f8f9fa;
            border-bottom: 1px solid #eee;
        }
        
        .customer-info h4, .invoice-details h4 {
            font-size: 13px;
            font-weight: 700;
            color: #1f0554;
            margin-bottom: 8px;
            border-left: 3px solid #ffc107;
            padding-left: 8px;
        }
        
        .customer-info p, .invoice-details p {
            font-size: 12px;
            color: #555;
            margin-bottom: 4px;
            line-height: 1.4;
        }
        
        .invoice-details { text-align: right; }
        
        .invoice-details h4 {
            border-left: none;
            border-right: 3px solid #ffc107;
            padding-left: 0;
            padding-right: 8px;
            display: inline-block;
        }
        
        .invoice-details .label {
            font-weight: 600;
            color: #333;
        }
        
        .free-delivery-badge {
            display: inline-block;
            background: linear-gradient(135deg, #20c4c6, #0fa8aa);
            color: #fff;
            font-size: 9px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 12px;
            margin-top: 2px;
        }
        
        .table-section { padding: 20px 30px; }
        
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        
        .invoice-table th {
            background: #f5f0e8;
            color: #1f0554;
            padding: 10px 8px;
            text-align: left;
            font-weight: 700;
            border-bottom: 1px solid #ddd;
        }
        
        .invoice-table td {
            padding: 8px 8px;
            border-bottom: 1px solid #e0e0e0;
            vertical-align: top;
        }
        
        .product-name {
            font-weight: 600;
            color: #333;
        }
        
        .product-sn {
            font-size: 10px;
            color: #888;
            margin-top: 2px;
        }
        
        .summary-section {
            padding: 0 30px 20px 30px;
            display: flex;
            justify-content: flex-end;
        }
        
        .summary-table {
            width: 280px;
            border-collapse: collapse;
        }
        
        .summary-table td {
            padding: 5px 0;
            font-size: 12px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .summary-table td:first-child {
            font-weight: 500;
            color: #555;
        }
        
        .summary-table td:last-child {
            text-align: right;
            font-weight: 600;
        }
        
        .summary-table .delivery-row td { border-bottom: none; }
        .summary-table .delivery-row.free-delivery-row td {
            color: #20c4c6;
            font-weight: 600;
        }
        
        .summary-table .total-row td {
            padding-top: 8px;
            border-top: 1px dashed #ddd;
            border-bottom: none;
            font-size: 15px;
            font-weight: 800;
            color: #e67e22;
        }
        
        .due-row td {
            color: #dc3545;
            font-weight: 700;
        }
        
        .invoice-footer {
            padding: 15px 30px 20px 30px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .amount-words { flex: 1; }
        
        .amount-words p {
            font-size: 11px;
            color: #555;
            font-style: italic;
        }
        
        .signature-box { 
            display: flex; 
            justify-content: space-between; 
            align-items: flex-end;
            width: 100%;
            margin-top: 30px;
        }
        .signature-left { text-align: left; width: 45%; }
        .signature-right { text-align: right; width: 45%; }
        .signature-left hr, .signature-right hr { 
            width: 100%; 
            margin-top: 40px; 
            border: none; 
            border-top: 1px solid #ccc; 
        }
        .signature-left p, .signature-right p { 
            font-size: 11px; 
            color: #666; 
            margin-bottom: 5px; 
            font-weight: 500;
        }
        
        .action-buttons {
            padding: 20px 30px 25px 30px;
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
            background: transparent;
            border-top: 1px solid #eee;
        }
        
        .btn {
            padding: 10px 25px;
            border-radius: 50px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-print {
            background: linear-gradient(135deg, #ffc107, #ff9800);
            color: #1f0554;
            box-shadow: 0 2px 8px rgba(255,193,7,0.3);
        }
        .btn-print:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255,193,7,0.4);
        }
        
        .btn-shop {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: #fff;
            box-shadow: 0 2px 8px rgba(40,167,69,0.3);
        }
        .btn-shop:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(40,167,69,0.4);
        }
        
        .btn-home {
            background: linear-gradient(135deg, #6c757d, #5a6268);
            color: #fff;
            box-shadow: 0 2px 8px rgba(108,117,125,0.3);
        }
        .btn-home:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(108,117,125,0.4);
        }
        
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
            .signature-left p, .signature-right p { font-size: 11px !important; margin-bottom: 5px !important; }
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
        }
    </style>
</head>
<body>

<div class="invoice-container">
    <div class="invoice-header">
        <div class="header-row">
            <div class="logo-section">
                <img src="/assets/images/logo.png" alt="TechPinik" class="logo-img" onerror="this.src='/favicon.ico'">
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

    <div class="invoice-title-section">
        <h2>INVOICE</h2>
    </div>

    <div class="info-section">
        <div class="customer-info">
            <h4><i class="fas fa-user"></i> Bill To,</h4>
            <p><strong><?php echo htmlspecialchars($order['customer']['name']); ?></strong></p>
            <p><?php echo nl2br(htmlspecialchars($order['customer']['address'])); ?></p>
            <p><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($order['customer']['phone']); ?></p>
        </div>
        <div class="invoice-details">
            <h4><i class="fas fa-receipt"></i> Invoice Details</h4>
            <p><span class="label">Invoice No:</span> <?php echo $order['invoice_no']; ?></p>
            <p><span class="label">Date:</span> <?php echo $order['date']; ?></p>
            <p><span class="label">Sold By:</span> <?php echo $order['sold_by']; ?></p>
            <p><span class="label">Payment Term:</span> <?php echo $order['payment_term']; ?></p>
        </div>
    </div>

    <div class="table-section">
        <table class="invoice-table">
            <thead>
                <tr>
                    <th>S.N</th>
                    <th width="15%">Component</th>
                    <th width="35%">Product Name & Specification</th>
                    <th width="10%">Warranty</th>
                    <th width="8%">Qty</th>
                    <th width="12%">Unit Price</th>
                    <th width="12%">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php $sn = 1; foreach($order['items'] as $item): ?>
                <tr>
                    <td><?php echo $sn++; ?></td>
                    <td><?php echo htmlspecialchars($item['component']); ?></td>
                    <td>
                        <div class="product-name"><?php echo htmlspecialchars($item['name']); ?></div>
                        <?php if($item['free_delivery']): ?>
                        <span class="free-delivery-badge"><i class="fas fa-truck"></i> Free Delivery</span>
                        <?php endif; ?>
                        <?php if($item['sn']): ?>
                        <div class="product-sn"><i class="fas fa-barcode"></i> S.N: <?php echo htmlspecialchars($item['sn']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $item['warranty']; ?></td>
                    <td><?php echo $item['qty']; ?></td>
                    <td>Tk <?php echo number_format($item['price'], 0); ?></td>
                    <td>Tk <?php echo number_format($item['price'] * $item['qty'], 0); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="summary-section">
        <table class="summary-table">
            <tr><td style="border-bottom: none;">Subtotal</td><td>Tk <?php echo number_format($order['subtotal'], 0); ?></td></tr>
            <tr class="delivery-row <?php echo ($order['delivery_charge'] == 0) ? 'free-delivery-row' : ''; ?>">
                <td>Delivery Charge</td>
                <td><?php echo ($order['delivery_charge'] == 0) ? 'Free' : 'Tk ' . number_format($order['delivery_charge'], 0); ?></td>
            </tr>
            <tr class="total-row"><td><strong>Total Amount</strong></td><td><strong>Tk <?php echo number_format($order['total_amount'], 0); ?></strong></td></tr>
            <tr class="due-row"><td><strong>Current Due</strong></td><td><strong>Tk <?php echo number_format($order['current_due'], 0); ?></strong></td></tr>
            <tr class="due-row"><td><strong>Total Due</strong></td><td><strong>Tk <?php echo number_format($order['total_due'], 0); ?></strong></td></tr>
        </table>
    </div>

    <div class="invoice-footer">
        <div class="amount-words">
            <p><strong>In words:</strong> <?php echo amountInWords($order['total_amount']); ?></p>
        </div>
    </div>
    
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

<div class="action-buttons no-print">
    <button class="btn btn-print" onclick="window.print()">
        <i class="fas fa-print"></i> Print Invoice
    </button>
    <a href="<?php echo SITE_URL; ?>" class="btn btn-shop">
        <i class="fas fa-shopping-cart"></i> Continue Shopping
    </a>
    <a href="track-order.php?order_id=<?php echo $order['invoice_no']; ?>" class="btn btn-home">
        <i class="fas fa-truck"></i> Track Order
    </a>
</div>

</body>
</html>