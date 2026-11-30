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

// ===== DB CONNECTION =====
$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;
$site_url = defined('SITE_URL') ? SITE_URL : '';

// ===== GET ORDER ID =====
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($order_id == 0) {
    header('Location: index.php');
    exit;
}

// ===== LOAD ORDER =====
$order_query = $conn->query("SELECT o.*, d.name as district_name, d.delivery_charge as district_charge, t.name as thana_name 
    FROM orders o 
    LEFT JOIN districts d ON o.district_id = d.id 
    LEFT JOIN thanas t ON o.thana_id = t.id 
    WHERE o.id = $order_id");
$order = $order_query->fetch_assoc();
if (!$order) {
    header('Location: index.php');
    exit;
}

$message = '';
$message_type = '';

// ============================================================
// ⚡ HANDLE UPDATE ITEM (QTY, PRICE)
// ============================================================
if (isset($_POST['update_item'])) {
    $item_id = intval($_POST['item_id'] ?? 0);
    $new_qty = max(1, intval($_POST['new_qty'] ?? 1));
    $new_price = max(0, floatval($_POST['new_price'] ?? 0));
    $new_total = $new_qty * $new_price;

    $stmt = $conn->prepare("UPDATE order_items SET quantity=?, price=?, total=? WHERE id=? AND order_id=?");
    $stmt->bind_param("iddii", $new_qty, $new_price, $new_total, $item_id, $order_id);
    if ($stmt->execute()) {
        // Recalculate order total
        recalculateOrderTotal($conn, $order_id);
        $message = "Item updated successfully!";
        $message_type = "success";
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "error";
    }
    $stmt->close();
}

// ============================================================
// ⚡ HANDLE DELETE ITEM
// ============================================================
if (isset($_POST['delete_item'])) {
    $item_id = intval($_POST['item_id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM order_items WHERE id=? AND order_id=?");
    $stmt->bind_param("ii", $item_id, $order_id);
    if ($stmt->execute()) {
        recalculateOrderTotal($conn, $order_id);
        $message = "Item deleted successfully!";
        $message_type = "success";
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "error";
    }
    $stmt->close();
}

// ============================================================
// ⚡ HANDLE ADD NEW ITEM
// ============================================================
if (isset($_POST['add_item'])) {
    $product_id = intval($_POST['product_id'] ?? 0);
    $qty = max(1, intval($_POST['add_qty'] ?? 1));
    $custom_name = trim($_POST['custom_name'] ?? '');
    $price = max(0, floatval($_POST['add_price'] ?? 0));

    // If product_id provided, get product info
    $product_name = $custom_name;
    if ($product_id > 0) {
        $p_query = $conn->prepare("SELECT name, price FROM products WHERE id=?");
        $p_query->bind_param("i", $product_id);
        $p_query->execute();
        $p_data = $p_query->get_result()->fetch_assoc();
        $p_query->close();
        if ($p_data) {
            $product_name = $p_data['name'];
            if ($price <= 0) $price = floatval($p_data['price']);
        }
    }

    if (!empty($product_name) && $price >= 0) {
        $total = $qty * $price;
        $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price, total) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisidd", $order_id, $product_id, $product_name, $qty, $price, $total);
        if ($stmt->execute()) {
            recalculateOrderTotal($conn, $order_id);
            $message = "Item added successfully!";
            $message_type = "success";
        } else {
            $message = "Error: " . $conn->error;
            $message_type = "error";
        }
        $stmt->close();
    } else {
        $message = "Please provide product name and valid price.";
        $message_type = "error";
    }
}

// ============================================================
// ⚡ HANDLE UPDATE STATUS
// ============================================================
if (isset($_POST['update_status'])) {
    $new_status = $conn->real_escape_string($_POST['order_status']);
    $conn->query("UPDATE orders SET status = '$new_status' WHERE id = $order_id");
    header("Location: detail.php?id=$order_id&updated=1");
    exit;
}

// ============================================================
// ⚡ RECALCULATE ORDER TOTAL FUNCTION
// ============================================================
function recalculateOrderTotal($conn, $order_id) {
    // Get order info
    $order_info = $conn->query("SELECT district_id FROM orders WHERE id = $order_id")->fetch_assoc();
    $district_id = intval($order_info['district_id'] ?? 0);

    // Check if any product has free delivery
    $has_free_delivery = false;
    $free_check = $conn->query("SELECT oi.product_id, p.free_delivery 
        FROM order_items oi 
        LEFT JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = $order_id AND p.free_delivery = 1 LIMIT 1");
    if ($free_check && $free_check->num_rows > 0) {
        $has_free_delivery = true;
    }

    // Get subtotal
    $subtotal_q = $conn->query("SELECT COALESCE(SUM(total), 0) as subtotal FROM order_items WHERE order_id = $order_id");
    $subtotal = floatval($subtotal_q->fetch_assoc()['subtotal'] ?? 0);

    // Get shipping charge
    $shipping = 0;
    if (!$has_free_delivery) {
        if ($district_id > 0) {
            $dc_q = $conn->query("SELECT delivery_charge FROM districts WHERE id = $district_id");
            if ($dc_q && $dc_q->num_rows > 0) {
                $shipping = floatval($dc_q->fetch_assoc()['delivery_charge']);
            } else {
                $shipping = 60;
            }
        } else {
            $shipping = 60;
        }
    }

    $new_total = $subtotal + $shipping;

    // Update order total
    $stmt = $conn->prepare("UPDATE orders SET total_amount = ? WHERE id = ?");
    $stmt->bind_param("di", $new_total, $order_id);
    $stmt->execute();
    $stmt->close();

    return $new_total;
}

// ============================================================
// ⚡ GET FRESH DATA AFTER UPDATE
// ============================================================
$order_query = $conn->query("SELECT o.*, d.name as district_name, d.delivery_charge as district_charge, t.name as thana_name 
    FROM orders o 
    LEFT JOIN districts d ON o.district_id = d.id 
    LEFT JOIN thanas t ON o.thana_id = t.id 
    WHERE o.id = $order_id");
$order = $order_query->fetch_assoc();

// Get order items
$items = $conn->query("SELECT * FROM order_items WHERE order_id = $order_id ORDER BY id ASC");

// ========== FREE DELIVERY CHECK ==========
$has_free_delivery = false;
$free_delivery_products = array();
$check_items = $conn->query("SELECT oi.product_id, oi.product_name, p.free_delivery 
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = $order_id");
if ($check_items && $check_items->num_rows > 0) {
    while ($item = $check_items->fetch_assoc()) {
        if ($item['free_delivery'] == 1) {
            $has_free_delivery = true;
            $free_delivery_products[] = $item['product_name'];
        }
    }
}

// Shipping charge
$shipping_charge = 0;
if ($has_free_delivery) {
    $shipping_charge = 0;
} else {
    if ($order['district_id'] > 0) {
        $district_charge = $conn->query("SELECT delivery_charge FROM districts WHERE id = " . intval($order['district_id']));
        if ($district_charge && $district_charge->num_rows > 0) {
            $shipping_charge = floatval($district_charge->fetch_assoc()['delivery_charge']);
        } else {
            $shipping_charge = 60;
        }
    } else {
        $shipping_charge = 60;
    }
}

// Get all products for "Add Item" dropdown
$all_products = $conn->query("SELECT id, name, price, stock FROM products WHERE status = 'active' ORDER BY name ASC LIMIT 200");

// Format date
date_default_timezone_set('Asia/Dhaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - TechPinik Admin</title>
    <link rel="icon" href="<?php echo $site_url; ?>favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #f4f6fa;
            min-height: 100vh;
            color: #1a1a2e;
        }

        .main-content { 
            margin-top: 70px; 
            margin-left: 260px;
            padding: 25px; 
            transition: margin-left 0.3s;
        }
        .main-content.collapsed { margin-left: 70px; }

        /* ===== BACK BUTTON ===== */
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            color: #5a6478;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
            transition: 0.3s;
            border: 1px solid #eef0f4;
            box-shadow: 0 2px 6px rgba(0,0,0,0.04);
        }
        .btn-back:hover { 
            background: #fff8e8;
            border-color: #ffd9a0;
            color: #e68a00;
            transform: translateY(-2px);
        }

        /* ===== ALERT ===== */
        .alert {
            padding: 14px 20px;
            border-radius: 12px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            font-weight: 500;
        }
        .alert-success { background: #e8f9ec; color: #1e7e34; border-left: 4px solid #28a745; }
        .alert-error { background: #fdecee; color: #b02a37; border-left: 4px solid #dc3545; }
        .alert-info { background: #e6f7f9; color: #0d8a9e; border-left: 4px solid #17a2b8; }
        .alert-close { background: none; border: none; font-size: 18px; cursor: pointer; color: inherit; opacity: 0.7; }

        /* ===== GRID LAYOUT ===== */
        .order-details-grid {
            display: grid;
            grid-template-columns: 420px 1fr;
            gap: 22px;
            align-items: start;
        }

        /* ===== CARD ===== */
        .info-card {
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid #eef0f4;
            overflow: hidden;
        }
        .info-card-header {
            background: linear-gradient(135deg, #fff8e8, #fff5e1);
            padding: 16px 22px;
            border-bottom: 1px solid #ffe4b3;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .info-card-header i { 
            font-size: 18px; 
            color: #e68a00;
        }
        .info-card-header h3 {
            font-size: 15px;
            font-weight: 700;
            color: #1a1a2e;
            margin: 0;
        }
        .info-card-body { padding: 22px; }

        /* ===== INFO SECTIONS ===== */
        .info-section {
            margin-bottom: 20px;
            padding-bottom: 18px;
            border-bottom: 1px solid #f4f6fa;
        }
        .info-section:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        .section-title {
            font-size: 12px;
            font-weight: 700;
            color: #e68a00;
            margin-bottom: 12px;
            padding-bottom: 6px;
            border-bottom: 2px solid #ffe4b3;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .section-title i { margin-right: 6px; }

        .info-row {
            display: flex;
            padding: 6px 0;
            font-size: 13px;
            line-height: 1.5;
        }
        .info-label {
            width: 130px;
            font-weight: 600;
            color: #8a94a6;
            flex-shrink: 0;
        }
        .info-value {
            flex: 1;
            color: #2a3040;
            word-break: break-word;
        }
        .info-value strong { color: #1a1a2e; }

        .status-badge {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }
        .status-pending { background: #fff4d9; color: #b87333; }
        .status-processing { background: #e6f7f9; color: #0d8a9e; }
        .status-shipped { background: #e6f7f9; color: #0d8a9e; }
        .status-delivered { background: #e8f9ec; color: #1e7e34; }
        .status-cancelled { background: #fdecee; color: #b02a37; }
        .status-no_response { background: #fff4d9; color: #b87333; }

        .payment-badge {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            background: #f4f6fa;
            color: #5a6478;
            border: 1px solid #eef0f4;
        }

        /* ===== UPDATE STATUS / LOGISTICS FORMS ===== */
        .mini-card {
            background: #f9fafc;
            border-radius: 12px;
            padding: 16px;
            border: 1px solid #eef0f4;
            margin-bottom: 16px;
        }
        .mini-card:last-child { margin-bottom: 0; }
        .mini-card-title {
            font-size: 13px;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .mini-card-title i { color: #e68a00; }

        .form-select, .form-input {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #eef0f4;
            border-radius: 10px;
            font-size: 13px;
            background: #ffffff;
            color: #1a1a2e;
            margin-bottom: 10px;
            font-family: inherit;
            transition: 0.2s;
        }
        .form-select:focus, .form-input:focus {
            outline: none;
            border-color: #ffb84d;
            box-shadow: 0 0 0 3px rgba(255, 184, 77, 0.15);
        }
        .form-select option {
            background: #ffffff;
            color: #1a1a2e;
        }

        .btn-update {
            width: 100%;
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            border: none;
            padding: 11px 20px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-family: inherit;
        }
        .btn-update:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(40,167,69,0.3); }

        .btn-logistics {
            width: 100%;
            background: linear-gradient(135deg, #dc3545, #b02a37);
            color: white;
            border: none;
            padding: 11px 20px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-family: inherit;
        }
        .btn-logistics:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(220,53,69,0.3); }

        /* ===== TABLE ===== */
        .table-responsive {
            overflow-x: auto;
            margin-top: 5px;
            border-radius: 12px;
            border: 1px solid #eef0f4;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
        }
        .items-table thead th {
            background: #f9fafc;
            padding: 12px 10px;
            text-align: left;
            font-weight: 700;
            font-size: 11px;
            color: #5a6478;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #eef0f4;
            white-space: nowrap;
        }
        .items-table tbody td {
            padding: 12px 10px;
            font-size: 13px;
            border-bottom: 1px solid #f4f6fa;
            vertical-align: middle;
            color: #2a3040;
        }
        .items-table tbody tr:hover {
            background: #fffaf0;
        }
        .items-table tbody tr:last-child td {
            border-bottom: none;
        }

        .product-img {
            width: 45px;
            height: 45px;
            background: #f4f6fa;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border: 1px solid #eef0f4;
        }
        .product-img img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .serial-number {
            color: #e68a00;
            font-weight: 700;
            text-align: center;
        }

        /* Editable inputs in table */
        .edit-qty, .edit-price {
            width: 80px;
            padding: 6px 10px;
            border: 1.5px solid #eef0f4;
            border-radius: 6px;
            font-size: 13px;
            text-align: center;
            background: #ffffff;
            color: #1a1a2e;
            font-family: inherit;
            font-weight: 600;
            transition: 0.2s;
        }
        .edit-qty:focus, .edit-price:focus {
            outline: none;
            border-color: #ffb84d;
            box-shadow: 0 0 0 3px rgba(255, 184, 77, 0.15);
        }
        .edit-price { width: 100px; }

        .item-total {
            font-weight: 700;
            color: #1a1a2e;
            font-size: 13px;
        }

        .btn-save-item {
            background: #28a745;
            color: #ffffff;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 11px;
            font-weight: 700;
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .btn-save-item:hover {
            background: #1e7e34;
            transform: translateY(-1px);
        }

        .btn-delete-item {
            background: #fdecee;
            color: #b02a37;
            border: 1px solid #f5c2c7;
            padding: 6px 10px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 11px;
            font-weight: 700;
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .btn-delete-item:hover {
            background: #dc3545;
            color: #ffffff;
            border-color: transparent;
        }

        /* ===== TOTALS ===== */
        .total-row {
            background: #fff8e8 !important;
        }
        .total-row td {
            font-weight: 700;
            padding: 12px 10px;
            color: #1a1a2e;
        }
        .total-amount {
            color: #e68a00 !important;
            font-size: 16px;
        }

        .free-delivery-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            background: #e8f9ec;
            color: #1e7e34;
            margin-left: 8px;
        }

        .free-delivery-info {
            background: #e8f9ec;
            border: 1px solid #b8e6c2;
            border-radius: 10px;
            padding: 10px 14px;
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #1e7e34;
            font-size: 12px;
            font-weight: 600;
        }
        .free-delivery-info i { font-size: 16px; }

        /* ===== ADD NEW ITEM FORM ===== */
        .add-item-card {
            background: #fff5e1;
            border: 2px dashed #ffd9a0;
            border-radius: 12px;
            padding: 16px;
            margin-top: 16px;
        }
        .add-item-title {
            font-size: 13px;
            font-weight: 700;
            color: #e68a00;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .add-item-grid {
            display: grid;
            grid-template-columns: 2fr 80px 120px auto;
            gap: 10px;
            align-items: end;
        }
        .btn-add-item {
            background: linear-gradient(135deg, #ffb84d, #ff9f4a);
            color: #ffffff;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 700;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            font-family: inherit;
            height: 40px;
        }
        .btn-add-item:hover {
            background: linear-gradient(135deg, #ff9f4a, #f08a1e);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(255, 184, 77, 0.4);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .main-content { margin-left: 0 !important; padding: 15px; }
            .order-details-grid { grid-template-columns: 1fr; }
            .info-row { flex-direction: column; }
            .info-label { width: 100%; margin-bottom: 3px; }
        }
        @media (max-width: 768px) {
            .items-table tbody td { padding: 10px 6px; font-size: 12px; }
            .items-table thead th { padding: 10px 6px; font-size: 10px; }
            .add-item-grid { grid-template-columns: 1fr; }
            .edit-qty, .edit-price { width: 60px; font-size: 12px; }
        }
        @media (max-width: 576px) {
            .main-content { padding: 12px; margin-top: 60px; }
            .info-card-body { padding: 16px; }
            .btn-back { padding: 8px 16px; font-size: 12px; }
        }

        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f4f6fa; border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #d0d5e0; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #b0b8c8; }
    </style>
</head>
<body>

<?php include '../../includes/sidebar.php'; ?>
<?php include '../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Orders</a>

    <?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success">
        <span><i class="fas fa-check-circle"></i> Order status updated successfully!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <?php endif; ?>

    <?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <span><i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i> <?php echo htmlspecialchars($message); ?></span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <?php endif; ?>

    <div class="order-details-grid">

        <!-- ═══════════════ LEFT COLUMN ═══════════════ -->
        <div>
            <div class="info-card" style="margin-bottom: 20px;">
                <div class="info-card-header">
                    <i class="fas fa-info-circle"></i>
                    <h3>Order & Customer Info</h3>
                </div>
                <div class="info-card-body">
                    <div class="info-section">
                        <div class="section-title"><i class="fas fa-receipt"></i> Order Information</div>
                        <div class="info-row"><div class="info-label">Order ID:</div><div class="info-value"><strong>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></strong></div></div>
                        <div class="info-row"><div class="info-label">Order Number:</div><div class="info-value"><?php echo htmlspecialchars($order['order_number'] ?? 'N/A'); ?></div></div>
                        <div class="info-row"><div class="info-label">Order Date:</div><div class="info-value"><?php echo !empty($order['created_at']) ? date('d M Y, h:i A', strtotime($order['created_at'])) : date('d M Y'); ?></div></div>
                        <div class="info-row"><div class="info-label">Status:</div><div class="info-value"><span class="status-badge status-<?php echo $order['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?></span></div></div>
                        <div class="info-row"><div class="info-label">Total:</div><div class="info-value"><strong style="color:#e68a00; font-size:15px;">৳<?php echo number_format(floatval($order['total_amount'] ?? 0), 2); ?></strong></div></div>
                    </div>

                    <div class="info-section">
                        <div class="section-title"><i class="fas fa-user"></i> Customer</div>
                        <div class="info-row"><div class="info-label">Name:</div><div class="info-value"><strong><?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?></strong></div></div>
                        <div class="info-row"><div class="info-label">Phone:</div><div class="info-value"><?php echo htmlspecialchars($order['customer_phone'] ?? 'N/A'); ?></div></div>
                        <div class="info-row"><div class="info-label">Address:</div><div class="info-value"><?php echo nl2br(htmlspecialchars($order['customer_address'] ?? 'N/A')); ?></div></div>
                        <div class="info-row"><div class="info-label">District:</div><div class="info-value"><?php echo htmlspecialchars($order['district_name'] ?? 'N/A'); ?></div></div>
                        <div class="info-row"><div class="info-label">Thana:</div><div class="info-value"><?php echo htmlspecialchars($order['thana_name'] ?? 'N/A'); ?></div></div>
                        <?php if ($has_free_delivery): ?>
                        <div class="free-delivery-info">
                            <i class="fas fa-truck"></i>
                            <span><strong>Free Delivery</strong> — This order contains free-delivery product(s)</span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="info-section">
                        <div class="section-title"><i class="fas fa-credit-card"></i> Payment</div>
                        <div class="info-row"><div class="info-label">Method:</div><div class="info-value"><span class="payment-badge"><?php echo htmlspecialchars($order['payment_method'] ?? 'Cash on Delivery'); ?></span></div></div>
                        <?php if (($order['payment_method'] ?? '') != 'Cash on Delivery'): ?>
                        <div class="info-row"><div class="info-label">Mobile:</div><div class="info-value"><?php echo htmlspecialchars($order['payment_number'] ?? 'N/A'); ?></div></div>
                        <div class="info-row"><div class="info-label">Transaction:</div><div class="info-value"><strong style="color:#28a745;"><?php echo htmlspecialchars($order['transaction_id'] ?? 'N/A'); ?></strong></div></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ═══════════════ STATUS & LOGISTICS ═══════════════ -->
            <div class="info-card">
                <div class="info-card-header">
                    <i class="fas fa-cog"></i>
                    <h3>Actions</h3>
                </div>
                <div class="info-card-body">
                    <div class="mini-card">
                        <div class="mini-card-title"><i class="fas fa-edit"></i> Update Order Status</div>
                        <form method="POST">
                            <select name="order_status" class="form-select">
                                <option value="pending" <?php echo ($order['status'] ?? '') == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo ($order['status'] ?? '') == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo ($order['status'] ?? '') == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo ($order['status'] ?? '') == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo ($order['status'] ?? '') == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                <option value="no_response" <?php echo ($order['status'] ?? '') == 'no_response' ? 'selected' : ''; ?>>No Response</option>
                            </select>
                            <button type="submit" name="update_status" class="btn-update"><i class="fas fa-save"></i> Update Status</button>
                        </form>
                    </div>

                    <div class="mini-card">
                        <div class="mini-card-title"><i class="fas fa-truck-fast"></i> Transfer to Courier</div>
                        <form method="POST" target="_blank">
                            <select name="logistics_provider" class="form-select" required>
                                <option value="">-- Select Courier --</option>
                                <option value="SteadFast">SteadFast Courier</option>
                                <option value="Pathao">Pathao Courier</option>
                            </select>
                            <button type="submit" name="transfer_to_logistics" class="btn-logistics"><i class="fas fa-paper-plane"></i> Transfer Now</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════════ RIGHT COLUMN — ORDER ITEMS ═══════════════ -->
        <div>
            <div class="info-card">
                <div class="info-card-header">
                    <i class="fas fa-box"></i>
                    <h3>Order Items — Editable</h3>
                </div>
                <div class="info-card-body">

                    <div class="table-responsive">
                        <table class="items-table">
                            <thead>
                                <tr>
                                    <th style="width:40px;">#</th>
                                    <th style="width:55px;">Image</th>
                                    <th>Product</th>
                                    <th style="width:90px;">Qty</th>
                                    <th style="width:110px;">Price</th>
                                    <th style="width:90px;">Total</th>
                                    <th style="width:130px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $subtotal = 0;
                                $sn = 1;
                                if ($items && $items->num_rows > 0):
                                    while ($item = $items->fetch_assoc()):
                                        $subtotal += floatval($item['total']);
                                        $product_id = $item['product_id'];

                                        // Get image
                                        $img_src = rtrim($site_url, '/') . '/assets/images/no-image.png';
                                        $img_query = $conn->query("SELECT image_path FROM product_images WHERE product_id = $product_id AND is_primary = 1 LIMIT 1");
                                        if ($img_query && $img_query->num_rows > 0) {
                                            $img_src = rtrim($site_url, '/') . '/' . ltrim($img_query->fetch_assoc()['image_path'], '/');
                                        } elseif (!empty($item['product_image'])) {
                                            $img_src = rtrim($site_url, '/') . '/' . ltrim($item['product_image'], '/');
                                        } elseif ($product_id > 0) {
                                            $img_q2 = $conn->query("SELECT image FROM products WHERE id = $product_id LIMIT 1");
                                            if ($img_q2 && $img_q2->num_rows > 0) {
                                                $img2 = $img_q2->fetch_assoc()['image'] ?? '';
                                                if (!empty($img2)) $img_src = rtrim($site_url, '/') . '/' . ltrim($img2, '/');
                                            }
                                        }

                                        // Free delivery check
                                        $is_free_delivery = false;
                                        if ($product_id > 0) {
                                            $fc = $conn->query("SELECT free_delivery FROM products WHERE id = $product_id LIMIT 1");
                                            if ($fc && $fc->num_rows > 0) {
                                                $is_free_delivery = ($fc->fetch_assoc()['free_delivery'] == 1);
                                            }
                                        }
                                ?>
                                <tr>
                                    <td class="serial-number"><?php echo $sn++; ?></td>
                                    <td>
                                        <div class="product-img">
                                            <img src="<?php echo $img_src; ?>" onerror="this.src='<?php echo rtrim($site_url, '/'); ?>/assets/images/no-image.png'" alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                        <?php if ($is_free_delivery): ?>
                                            <span class="free-delivery-badge"><i class="fas fa-truck"></i> Free Delivery</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline-block; width: 100%;">
                                            <input type="hidden" name="item_id" value="<?php echo (int)$item['id']; ?>">
                                            <input type="number" name="new_qty" value="<?php echo (int)$item['quantity']; ?>" min="1" class="edit-qty" required>
                                    </td>
                                    <td>
                                            <input type="number" name="new_price" value="<?php echo number_format((float)$item['price'], 2, '.', ''); ?>" step="0.01" min="0" class="edit-price" required>
                                    </td>
                                    <td class="item-total">৳<?php echo number_format((float)$item['total'], 2); ?></td>
                                    <td>
                                            <button type="submit" name="update_item" class="btn-save-item" title="Save">
                                                <i class="fas fa-check"></i> Save
                                            </button>
                                        </form>
                                        <form method="POST" style="display: inline-block;" onsubmit="return confirm('Delete this item?');">
                                            <input type="hidden" name="item_id" value="<?php echo (int)$item['id']; ?>">
                                            <button type="submit" name="delete_item" class="btn-delete-item" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; endif; ?>

                                <!-- Subtotal -->
                                <tr style="background: #f9fafc;">
                                    <td colspan="5" style="text-align:right; font-weight:600;">Subtotal:</td>
                                    <td colspan="2"><strong>৳<?php echo number_format($subtotal, 2); ?></strong></td>
                                </tr>

                                <!-- Shipping -->
                                <tr style="background: #f9fafc;">
                                    <td colspan="5" style="text-align:right;">
                                        <?php if ($has_free_delivery): ?>
                                            <span style="color:#28a745;"><i class="fas fa-truck"></i> Delivery Charge (Free)</span>
                                        <?php else: ?>
                                            Delivery Charge
                                        <?php endif; ?>
                                    </td>
                                    <td colspan="2">
                                        <?php if ($has_free_delivery): ?>
                                            <span style="color:#28a745; font-weight:700;"><i class="fas fa-truck"></i> Free</span>
                                        <?php else: ?>
                                            <strong>৳<?php echo number_format($shipping_charge, 2); ?></strong>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <!-- Total -->
                                <tr class="total-row">
                                    <td colspan="5" style="text-align:right; font-weight:700;">Grand Total:</td>
                                    <td colspan="2" class="total-amount"><strong>৳<?php echo number_format(floatval($order['total_amount'] ?? 0), 2); ?></strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- ═══════════ ADD NEW ITEM ═══════════ -->
                    <div class="add-item-card">
                        <div class="add-item-title">
                            <i class="fas fa-plus-circle"></i> Add New Item to Order
                        </div>
                        <form method="POST">
                            <div class="add-item-grid">
                                <div>
                                    <label style="display:block; font-size:11px; font-weight:600; color:#8a94a6; margin-bottom:4px; text-transform:uppercase;">Product</label>
                                    <select name="product_id" class="form-select" style="margin-bottom:0;" onchange="fillAddPrice(this)">
                                        <option value="">-- Custom / Select --</option>
                                        <?php 
                                        if ($all_products && $all_products->num_rows > 0) {
                                            while ($p = $all_products->fetch_assoc()) {
                                                echo '<option value="' . (int)$p['id'] . '" data-price="' . (float)$p['price'] . '">' . htmlspecialchars($p['name']) . ' (৳' . number_format($p['price'], 0) . ')</option>';
                                            }
                                        }
                                        ?>
                                    </select>
                                    <input type="text" name="custom_name" class="form-input" placeholder="Or enter custom name" style="margin-top:6px; margin-bottom:0; font-size:12px;">
                                </div>
                                <div>
                                    <label style="display:block; font-size:11px; font-weight:600; color:#8a94a6; margin-bottom:4px; text-transform:uppercase;">Qty</label>
                                    <input type="number" name="add_qty" value="1" min="1" class="form-input" style="margin-bottom:0;" required>
                                </div>
                                <div>
                                    <label style="display:block; font-size:11px; font-weight:600; color:#8a94a6; margin-bottom:4px; text-transform:uppercase;">Price</label>
                                    <input type="number" name="add_price" id="addPriceInput" step="0.01" min="0" class="form-input" placeholder="0.00" style="margin-bottom:0;" required>
                                </div>
                                <div>
                                    <button type="submit" name="add_item" class="btn-add-item">
                                        <i class="fas fa-plus"></i> Add
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <?php if ($has_free_delivery && !empty($free_delivery_products)): ?>
                    <div style="margin-top: 14px; padding: 12px 16px; background: #e8f9ec; border-radius: 10px; border: 1px solid #b8e6c2;">
                        <span style="color:#1e7e34; font-size: 12px; font-weight: 600;">
                            <i class="fas fa-truck"></i> 
                            <strong>Free Delivery</strong> applied for: 
                            <?php echo implode(', ', array_map('htmlspecialchars', $free_delivery_products)); ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-fill price when product selected
function fillAddPrice(select) {
    var opt = select.options[select.selectedIndex];
    var price = opt.getAttribute('data-price');
    if (price) {
        document.getElementById('addPriceInput').value = price;
    }
}

// Auto-calculate item total when qty/price changes (visual only)
document.querySelectorAll('.edit-qty, .edit-price').forEach(function(el) {
    el.addEventListener('input', function() {
        var row = this.closest('tr');
        var qty = parseFloat(row.querySelector('.edit-qty').value) || 0;
        var price = parseFloat(row.querySelector('.edit-price').value) || 0;
        var total = qty * price;
        var totalCell = row.querySelector('.item-total');
        if (totalCell) {
            totalCell.textContent = '৳' + total.toFixed(2);
        }
    });
});

// Sidebar toggle
(function() {
    var sidebar = document.getElementById('techSidebar');
    var mainContent = document.getElementById('adminMainContent');
    function updateLayout() {
        if (sidebar && sidebar.classList.contains('collapsed')) {
            if (mainContent) mainContent.classList.add('collapsed');
        } else {
            if (mainContent) mainContent.classList.remove('collapsed');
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