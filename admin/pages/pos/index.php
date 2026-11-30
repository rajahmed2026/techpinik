<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_cache_limiter('private');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/../../../config/config.php';
$conn = getDB();

// ═══════════════ SESSION ═══════════════
if (!isset($_SESSION['admin_id'])) { header('Location: ../../login.php'); exit; }
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_id = (int)($_SESSION['admin_id'] ?? 0);
$site_url = SITE_URL;
date_default_timezone_set('Asia/Dhaka');
$conn->query("SET time_zone = '+06:00'");

// ═══════════════ AJAX: SEARCH PRODUCTS ═══════════════
if (isset($_GET['ajax_search_products'])) {
    header('Content-Type: application/json');
    $search = trim($_GET['q'] ?? '');
    $results = [];
    
    $s = $conn->real_escape_string($search);
    
    if (strlen($search) >= 1) {
        $sql = "SELECT p.id, p.name, p.price, p.stock, p.product_code,
            (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as img
            FROM products p WHERE p.status = 'active' 
            AND (p.name LIKE '%$s%' OR p.product_code LIKE '%$s%')
            ORDER BY p.name ASC LIMIT 30";
    } else {
        $sql = "SELECT p.id, p.name, p.price, p.stock, p.product_code,
            (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as img
            FROM products p WHERE p.status = 'active' 
            ORDER BY p.id DESC LIMIT 20";
    }

    $q = $conn->query($sql);
    if ($q && $q->num_rows > 0) {
        while ($r = $q->fetch_assoc()) {
            $results[] = [
                'id' => (int)$r['id'],
                'name' => $r['name'],
                'sku' => $r['product_code'] ?? '',
                'price' => (float)$r['price'],
                'stock' => (int)$r['stock'],
                'image' => $r['img'] ? rtrim($site_url,'/') . '/' . ltrim($r['img'], '/') : rtrim($site_url,'/') . '/assets/images/no-image.png'
            ];
        }
    }
    echo json_encode($results);
    exit;
}

// ═══════════════ AJAX: GET THANAS ═══════════════
if (isset($_GET['ajax_get_thanas'])) {
    header('Content-Type: application/json');
    $district_id = intval($_GET['district_id'] ?? 0);
    $thanas = [];
    if ($district_id > 0) {
        $q = $conn->query("SELECT id, name FROM thanas WHERE district_id = $district_id ORDER BY name ASC");
        if ($q && $q->num_rows > 0) {
            while ($r = $q->fetch_assoc()) {
                $thanas[] = ['id' => (int)$r['id'], 'name' => $r['name']];
            }
        }
    }
    echo json_encode($thanas);
    exit;
}

// ═══════════════ AJAX: CREATE ORDER ═══════════════
if (isset($_POST['ajax_create_order'])) {
    header('Content-Type: application/json');

    $customer_name = trim($_POST['customer_name'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $customer_address = trim($_POST['customer_address'] ?? '');
    $customer_district = intval($_POST['customer_district'] ?? 0);
    $customer_thana = intval($_POST['customer_thana'] ?? 0);
    $payment_method = trim($_POST['payment_method'] ?? 'Cash');
    $delivery_charge = floatval($_POST['delivery_charge'] ?? 0);
    $discount_amount = floatval($_POST['discount_amount'] ?? 0);
    $paid_amount = floatval($_POST['paid_amount'] ?? 0);
    $note = trim($_POST['note'] ?? '');
    $warranty_note = trim($_POST['warranty_note'] ?? '');
    $items_json = $_POST['items_json'] ?? '[]';

    $items = json_decode($items_json, true);

    if (empty($customer_name)) { echo json_encode(['success' => false, 'message' => 'Customer name required']); exit; }
    if (empty($customer_phone)) { echo json_encode(['success' => false, 'message' => 'Customer phone required']); exit; }
    if (empty($items) || !is_array($items)) { echo json_encode(['success' => false, 'message' => 'Add at least one product']); exit; }

    $subtotal = 0;
    foreach ($items as $it) {
        $qty = max(1, intval($it['qty'] ?? 1));
        $price = max(0, floatval($it['price'] ?? 0));
        $subtotal += ($qty * $price);
    }
    $total_amount = $subtotal + $delivery_charge - $discount_amount;
    $due_amount = $total_amount - $paid_amount;

    $order_number = 'POS-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

    $stmt = $conn->prepare("INSERT INTO orders (order_number, customer_name, customer_phone, customer_address, district_id, thana_id, total_amount, status, payment_method, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'delivered', ?, NOW())");
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
        exit;
    }

    $district_id = $customer_district > 0 ? $customer_district : NULL;
    $thana_id = $customer_thana > 0 ? $customer_thana : NULL;

    $stmt->bind_param("ssssiids", $order_number, $customer_name, $customer_phone, $customer_address, $district_id, $thana_id, $total_amount, $payment_method);
    
    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Execute error: ' . $stmt->error]);
        exit;
    }
    $new_order_id = $stmt->insert_id;
    $stmt->close();

    foreach ($items as $it) {
        $pid = intval($it['id'] ?? 0);
        $pname = trim($it['name'] ?? '');
        $qty = max(1, intval($it['qty'] ?? 1));
        $price = max(0, floatval($it['price'] ?? 0));
        $total = $qty * $price;
        $serial = trim($it['serial'] ?? '');
        $warranty = trim($it['warranty'] ?? '');

        $st = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price, total, serial_number, warranty) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$st) {
            echo json_encode(['success' => false, 'message' => 'Item prepare failed: ' . $conn->error]);
            exit;
        }
        
        $st->bind_param("iisiddss", $new_order_id, $pid, $pname, $qty, $price, $total, $serial, $warranty);
        
        if (!$st->execute()) {
             echo json_encode(['success' => false, 'message' => 'Item execute error: ' . $st->error]);
             exit;
        }
        $st->close();

        if ($pid > 0) {
            $conn->query("UPDATE products SET stock = GREATEST(0, stock - $qty) WHERE id = $pid");
        }
    }

    // ⚡ Invoice URL — সরাসরি admin/pages/orders/invoice.php path
    $invoice_url = rtrim($site_url, '/') . '/admin/pages/orders/invoice.php?id=' . $new_order_id;

    echo json_encode([
        'success' => true,
        'order_id' => $new_order_id,
        'order_number' => $order_number,
        'invoice_url' => $invoice_url,
        'message' => 'Order created successfully'
    ]);
    exit;
}

// ═══════════════ LOAD DATA ═══════════════
$districts = $conn->query("SELECT id, name FROM districts ORDER BY name ASC");

$recent_pos = [];
$rp = $conn->query("SELECT id, order_number, customer_name, customer_phone, total_amount, created_at, payment_method 
    FROM orders WHERE order_number LIKE 'POS-%' ORDER BY id DESC LIMIT 10");
if ($rp && $rp->num_rows > 0) {
    while ($r = $rp->fetch_assoc()) {
        $recent_pos[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>POS — Point of Sale - TechPinik Admin</title>
<link rel="icon" href="/favicon.ico">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
:root{--primary:#ffb84d;--primary-dark:#ff9f4a;--primary-darker:#f08a1e;--primary-light:#fff5e1;--dark:#1a1a2e;--muted:#8a94a6;--border:#eef0f4;--bg:#f4f6fa;--green:#28a745;--red:#dc3545;--cyan:#17a2b8;--purple:#6c5ce7;}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Inter',sans-serif;background:var(--bg);min-height:100vh;color:var(--dark)}
.main-content{margin-top:70px;margin-left:260px;padding:25px;transition:margin-left .3s}
.main-content.collapsed{margin-left:70px}
.pos-grid{display:grid;grid-template-columns: 1.4fr 1fr;gap:20px;align-items:start;}
.card{background:#fff;border-radius:20px;padding:22px;margin-bottom:20px;box-shadow:0 4px 24px rgba(0,0,0,.06);border:1px solid var(--border)}
.card-header{margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
.card-header h3{font-size:17px;color:var(--dark);display:flex;align-items:center;gap:10px;font-weight:700;margin:0}
.card-header h3 i{color:var(--primary-darker);background:var(--primary-light);padding:9px;border-radius:10px;font-size:14px}
.search-box{position:relative;margin-bottom:14px}
.search-box input{width:100%;padding:14px 46px;border:2px solid var(--border);border-radius:30px;background:#fff;color:var(--dark);font-size:14px;font-family:inherit;transition:all .2s}
.search-box input:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 4px rgba(255,184,77,.15)}
.search-box .search-icon{position:absolute;left:18px;top:50%;transform:translateY(-50%);color:#999;font-size:15px;pointer-events:none}
.search-box .search-loading{position:absolute;right:16px;top:50%;transform:translateY(-50%);color:var(--primary-darker);display:none}
.search-box .search-loading.active{display:block}
.search-results{max-height:420px;overflow-y:auto;border-radius:12px;border:1px solid var(--border);background:#f9fafc;}
.search-results::-webkit-scrollbar{width:6px}
.search-results::-webkit-scrollbar-thumb{background:var(--primary);border-radius:10px}
.product-item{display:flex;align-items:center;gap:12px;padding:12px 14px;border-bottom:1px solid var(--border);cursor:pointer;transition:all .2s;background:#fff;}
.product-item:last-child{border-bottom:none}
.product-item:hover{background:var(--primary-light)}
.product-thumb{width:48px;height:48px;border-radius:10px;background:#f4f6fa;display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;border:1px solid var(--border);}
.product-thumb img{max-width:100%;max-height:100%;object-fit:contain}
.product-info{flex:1;min-width:0}
.product-info h5{font-size:13px;font-weight:700;color:var(--dark);margin:0 0 3px 0;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.product-info .price{font-size:13px;font-weight:800;color:var(--primary-darker)}
.product-info .stock{font-size:10px;color:var(--muted);margin-left:8px}
.product-add-btn{width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:#fff;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:13px;transition:all .2s;flex-shrink:0;}
.product-add-btn:hover{transform:scale(1.1);box-shadow:0 4px 12px rgba(255,184,77,.4)}
.cart-table-wrapper { overflow-x: auto; margin-bottom: 14px; border: 1px solid var(--border); border-radius: 10px; }
.cart-table { width: 100%; border-collapse: collapse; min-width: 600px; font-size: 12px; }
.cart-table th { background: #f9fafc; padding: 10px; text-align: left; border-bottom: 1px solid var(--border); color: var(--muted); font-weight: 600; white-space: nowrap; }
.cart-table td { padding: 8px 10px; border-bottom: 1px solid var(--border); vertical-align: middle; }
.cart-table tbody tr:last-child td { border-bottom: none; }
.cart-table input.sm-input, .cart-table select.sm-input { width: 100%; padding: 6px 8px; border: 1px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 12px; background: #fff; }
.cart-table input.sm-input:focus, .cart-table select.sm-input:focus { outline: none; border-color: var(--primary); }
.cart-table .qty-group { display: flex; align-items: center; gap: 2px; }
.cart-table .qty-group input { width: 40px; text-align: center; padding: 4px; }
.cart-table .qty-btn { padding: 4px 6px; background: var(--bg); border: 1px solid var(--border); border-radius: 4px; cursor: pointer; }
.cart-table .qty-btn:hover { background: var(--primary-light); border-color: var(--primary); }
.cart-empty{text-align:center;padding:30px;color:var(--muted);font-size:12px}
.cart-empty i{font-size:36px;color:#d0d5e0;display:block;margin-bottom:10px}
.btn-remove { background:#fdecee;color:var(--red);border:1px solid #f5c2c7;border-radius:6px;padding:4px 8px;cursor:pointer; }
.btn-remove:hover { background:var(--red);color:#fff; }
.totals-box{background:var(--primary-light);border-radius:12px;padding:14px;margin-bottom:14px;border:1px solid #ffe4b3;}
.total-row{display:flex;justify-content:space-between;font-size:12px;padding:4px 0;color:#5a6478;}
.total-row strong{color:var(--dark)}
.total-row.grand{border-top:2px dashed #ffd9a0;padding-top:8px;margin-top:6px;font-size:15px;font-weight:800;color:var(--primary-darker);}
.form-group{margin-bottom:12px}
.form-group label{display:block;font-size:11px;font-weight:700;color:#5a6478;text-transform:uppercase;letter-spacing:.4px;margin-bottom:5px;}
.form-group label i{color:var(--primary-darker);margin-right:4px}
.form-input, .form-select{width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:10px;font-size:13px;background:#fff;color:var(--dark);font-family:inherit;transition:all .2s;}
.form-input:focus, .form-select:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(255,184,77,.15);}
.form-input::placeholder{color:#b0b8c8}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.btn-primary{width:100%;background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:#fff;border:none;padding:14px 24px;border-radius:14px;cursor:pointer;font-size:14px;font-weight:800;transition:all .3s;font-family:inherit;display:inline-flex;align-items:center;justify-content:center;gap:8px;text-transform:uppercase;letter-spacing:.5px;box-shadow:0 6px 20px rgba(255,184,77,.4);}
.btn-primary:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 10px 25px rgba(255,184,77,.55);}
.btn-primary:disabled{opacity:.5;cursor:not-allowed}
.table-wrapper{overflow-x:auto;border-radius:14px;border:1px solid var(--border);background:#fff}
.pos-table{width:100%;border-collapse:collapse;min-width:600px}
.pos-table th{background:#f9fafc;padding:12px 10px;text-align:left;font-weight:700;font-size:11px;color:var(--dark);border-bottom:2px solid var(--border);white-space:nowrap;text-transform:uppercase}
.pos-table td{padding:12px 10px;font-size:12px;border-bottom:1px solid #f4f6fa;vertical-align:middle;color:var(--dark)}
.pos-table tr:hover td{background:#fffaf0}
.pos-table tr:last-child td{border-bottom:none}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.5);z-index:10000;align-items:center;justify-content:center;padding:20px;overflow-y:auto}
.modal-content{background:#fff;border-radius:20px;padding:30px;width:90%;max-width:500px;margin:auto;text-align:center}
.modal-success-icon{width:80px;height:80px;background:linear-gradient(135deg,var(--green),#1e7e34);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;color:#fff;font-size:36px;box-shadow:0 10px 30px rgba(40,167,69,.3)}
.modal-content h3{font-size:20px;color:var(--dark);margin-bottom:8px;font-weight:800}
.modal-content p{color:var(--muted);font-size:13px;margin-bottom:20px}
.modal-actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
.btn-view-invoice{background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:#fff;border:none;padding:12px 24px;border-radius:30px;cursor:pointer;font-size:13px;font-weight:700;font-family:inherit;text-decoration:none;display:inline-flex;align-items:center;gap:6px;transition:all .2s;}
.btn-view-invoice:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(255,184,77,.5);color:#fff}
.btn-new-sale{background:#e9ecef;color:var(--dark);border:none;padding:12px 24px;border-radius:30px;cursor:pointer;font-size:13px;font-weight:700;font-family:inherit;transition:all .2s;}
.btn-new-sale:hover{background:var(--dark);color:#fff}
.toast-container{position:fixed;bottom:25px;right:25px;z-index:99999;display:flex;flex-direction:column;gap:10px}
.toast{background:var(--dark);color:#fff;padding:14px 22px;border-radius:14px;display:flex;align-items:center;gap:12px;box-shadow:0 10px 30px rgba(0,0,0,.2);transform:translateX(400px);transition:transform .4s cubic-bezier(.34,1.56,.64,1);font-size:14px;font-weight:500;min-width:260px;max-width:400px}
.toast.show{transform:translateX(0)}
.toast-success{background:linear-gradient(135deg,var(--green),#1e7e34)}
.toast-error{background:linear-gradient(135deg,var(--red),#c82333)}
.toast i{font-size:18px}
@media(max-width:1100px){.pos-grid{grid-template-columns:1fr}}
@media(max-width:992px){.main-content{margin-left:0!important;padding:15px}}
@media(max-width:576px){.main-content{padding:10px}.card{padding:15px;border-radius:14px}.form-row{grid-template-columns:1fr}.modal-content{padding:20px}}
</style>
</head>
<body>

<?php include '../../includes/sidebar.php'; ?>
<?php include '../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">

    <!-- POS GRID -->
    <div class="pos-grid">

        <!-- LEFT: SEARCH + CART -->
        <div>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-search"></i> Search Products</h3>
                </div>
                <div class="search-box" id="searchBoxContainer">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="productSearch" placeholder="Search by product name or code..." autocomplete="off">
                    <span class="search-loading" id="searchLoading"><i class="fas fa-spinner fa-spin"></i></span>
                </div>
                <div class="search-results" id="searchResults"></div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-shopping-cart"></i> Cart Items</h3>
                    <span style="font-size:12px;color:var(--muted)" id="cartItemCount">0 items</span>
                </div>
                <div class="cart-table-wrapper" id="cartItems">
                    <div class="cart-empty">
                        <i class="fas fa-shopping-basket"></i>
                        <p>Cart is empty. Add products.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT: CUSTOMER + BILL -->
        <div>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-user"></i> Customer Information</h3>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Name *</label>
                        <input type="text" id="customerName" class="form-input" placeholder="Customer name" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone *</label>
                        <input type="tel" id="customerPhone" class="form-input" placeholder="01XXXXXXXXX" required>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Address</label>
                    <input type="text" id="customerAddress" class="form-input" placeholder="Full address">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-map"></i> District</label>
                        <select id="customerDistrict" class="form-select">
                            <option value="">-- Select District --</option>
                            <?php while ($d = $districts->fetch_assoc()): ?>
                            <option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-pin"></i> Thana</label>
                        <select id="customerThana" class="form-select" disabled>
                            <option value="">-- Select Thana --</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-credit-card"></i> Payment</label>
                    <select id="paymentMethod" class="form-select">
                        <option value="Cash">Cash</option>
                        <option value="bKash">bKash</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Rocket">Rocket</option>
                        <option value="Card">Card</option>
                    </select>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-receipt"></i> Bill Summary</h3>
                </div>
                <div class="totals-box">
                    <div class="total-row"><span>Subtotal:</span><strong id="subtotalVal">৳0.00</strong></div>
                    <div class="total-row"><span>Delivery:</span><input type="number" id="deliveryCharge" value="0" min="0" step="0.01" style="width:80px;padding:2px 6px;border:1px solid #ffd9a0;border-radius:6px;background:#fff;text-align:right;font-family:inherit;font-size:12px;font-weight:700;color:var(--primary-darker)"></div>
                    <div class="total-row"><span>Discount:</span><input type="number" id="discountAmount" value="0" min="0" step="0.01" style="width:80px;padding:2px 6px;border:1px solid #ffd9a0;border-radius:6px;background:#fff;text-align:right;font-family:inherit;font-size:12px;font-weight:700;color:var(--red)"></div>
                    <div class="total-row grand"><span>Grand Total:</span><span id="grandTotalVal">৳0.00</span></div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-money-bill"></i> Paid Amount</label>
                    <input type="number" id="paidAmount" class="form-input" placeholder="0.00" min="0" step="0.01" value="0">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-shield-alt"></i> Warranty Note</label>
                    <input type="text" id="warrantyNote" class="form-input" placeholder="e.g., 6 months service warranty" value="6 months service warranty (conditions apply)">
                </div>
                <button type="button" class="btn-primary" id="createOrderBtn" onclick="createOrder()">
                    <i class="fas fa-check-circle"></i> Proceed to Payment
                </button>
            </div>
        </div>
    </div>

    <!-- RECENT POS ORDERS -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-history"></i> Recent POS Orders</h3>
            <a href="/admin/orders" style="font-size:12px;color:var(--primary-darker);text-decoration:none;font-weight:700">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="table-wrapper">
            <?php if (count($recent_pos) > 0): ?>
            <table class="pos-table">
                <thead>
                    <tr><th>#</th><th>Order #</th><th>Customer</th><th>Phone</th><th>Amount</th><th>Payment</th><th>Date</th><th>Invoice</th></tr>
                </thead>
                <tbody>
                    <?php $sn = 1; foreach ($recent_pos as $r): ?>
                    <tr>
                        <td style="font-weight:700;color:var(--primary-darker)"><?= $sn++ ?></td>
                        <td style="font-weight:700;font-size:11px"><?= htmlspecialchars($r['order_number']) ?></td>
                        <td><?= htmlspecialchars($r['customer_name']) ?></td>
                        <td style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($r['customer_phone']) ?></td>
                        <td style="font-weight:800;color:var(--primary-darker)">৳<?= number_format($r['total_amount'], 2) ?></td>
                        <td><span style="background:var(--primary-light);color:var(--primary-darker);padding:3px 10px;border-radius:20px;font-size:10px;font-weight:700"><?= htmlspecialchars($r['payment_method'] ?? 'Cash') ?></span></td>
                        <td style="font-size:11px;color:var(--muted)"><?= date('d M Y, h:i A', strtotime($r['created_at'])) ?></td>
                        <td>
                            <!-- ⚡ Invoice — সরাসরি admin/pages/orders/invoice.php এ যাবে -->
                            <a href="<?= rtrim($site_url, '/') ?>/admin/pages/orders/invoice.php?id=<?= (int)$r['id'] ?>" 
                               target="_blank" 
                               rel="noopener"
                               style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:#fff;padding:6px 12px;border-radius:20px;text-decoration:none;font-size:11px;font-weight:700;display:inline-flex;align-items:center;gap:5px">
                               <i class="fas fa-file-invoice"></i> Invoice
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="search-empty" style="padding:20px"><i class="fas fa-receipt"></i><p>No POS orders yet.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- SUCCESS MODAL -->
<div id="successModal" class="modal">
    <div class="modal-content">
        <div class="modal-success-icon"><i class="fas fa-check"></i></div>
        <h3>Order Created Successfully!</h3>
        <p style="font-size:15px;color:var(--dark);font-weight:700;margin-bottom:6px" id="modalOrderNumber"></p>
        <p>Order ID: <strong id="modalOrderId"></strong></p>
        <div class="modal-actions">
            <a href="#" id="modalInvoiceBtn" class="btn-view-invoice" target="_blank" rel="noopener"><i class="fas fa-file-invoice"></i> View Invoice</a>
            <button type="button" class="btn-new-sale" onclick="closeSuccessModal()"><i class="fas fa-plus"></i> New Sale</button>
        </div>
    </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script>
let cart = [];
const SITE_URL = '<?= rtrim($site_url, '/') ?>';

function toast(msg, type = 'info') {
    const t = document.createElement('div');
    t.className = 'toast toast-' + type;
    const icon = type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';
    t.innerHTML = `<i class="fas ${icon}"></i><span>${msg}</span>`;
    document.getElementById('toastContainer').appendChild(t);
    setTimeout(() => t.classList.add('show'), 10);
    setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 400); }, 3000);
}

// ═══════════════════════════════════════
// SEARCH PRODUCTS
// ═══════════════════════════════════════
let searchTimer;
const searchInput = document.getElementById('productSearch');
const searchResults = document.getElementById('searchResults');
const searchLoading = document.getElementById('searchLoading');

searchInput.addEventListener('focus', function() {
    if (this.value.trim() === '') {
        fetchProducts('');
    }
});

searchInput.addEventListener('input', function() {
    const q = this.value.trim();
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        fetchProducts(q);
    }, 300);
});

function fetchProducts(q) {
    searchLoading.classList.add('active');
    fetch('?ajax_search_products=1&q=' + encodeURIComponent(q))
    .then(r => r.json())
    .then(data => {
        searchLoading.classList.remove('active');
        if (!data || data.length === 0) {
            searchResults.innerHTML = '<div class="search-empty" style="padding:20px"><i class="fas fa-box-open"></i><p>No products found</p></div>';
            return;
        }
        searchResults.innerHTML = data.map(p => `
            <div class="product-item" onclick='addToCart(${JSON.stringify(p).replace(/'/g, "&#39;")})'>
                <div class="product-thumb"><img src="${p.image}" alt="${escapeHtml(p.name)}" onerror="this.src='${SITE_URL}/assets/images/no-image.png'"></div>
                <div class="product-info"><h5>${escapeHtml(p.name)}</h5><span class="price">৳${p.price.toFixed(2)}</span><span class="stock">Stock: ${p.stock}</span></div>
                <button class="product-add-btn"><i class="fas fa-plus"></i></button>
            </div>
        `).join('');
    })
    .catch(err => { searchLoading.classList.remove('active'); toast('Search failed', 'error'); });
}

document.addEventListener('click', function(e) {
    const searchBox = document.getElementById('searchBoxContainer');
    const resultsBox = document.getElementById('searchResults');
    if (searchBox && !searchBox.contains(e.target) && resultsBox && !resultsBox.contains(e.target)) {
        searchResults.innerHTML = '';
    }
});

// ═══════════════════════════════════════
// CART
// ═══════════════════════════════════════
function addToCart(product) {
    const existing = cart.find(i => i.id === product.id);
    if (existing) { 
        existing.qty++; 
        toast('Quantity increased', 'success'); 
    } else {
        cart.push({ id: product.id, name: product.name, sku: product.sku || '', price: product.price, qty: 1, serial: '', warranty: 'No Warranty' });
        toast(product.name + ' added', 'success');
    }
    
    document.getElementById('productSearch').value = '';
    document.getElementById('searchResults').innerHTML = '';
    
    renderCart();
}

function renderCart() {
    const container = document.getElementById('cartItems');
    const countEl = document.getElementById('cartItemCount');

    if (cart.length === 0) {
        container.innerHTML = '<div class="cart-empty"><i class="fas fa-shopping-basket"></i><p>Cart is empty. Add products.</p></div>';
        countEl.textContent = '0 items'; updateTotals(); return;
    }

    const totalItems = cart.reduce((s, i) => s + i.qty, 0);
    countEl.textContent = totalItems + ' item' + (totalItems > 1 ? 's' : '');

    let html = `<table class="cart-table"><thead><tr>
        <th>Product</th><th style="width:100px">Serial</th><th style="width:120px">Warranty</th>
        <th style="width:100px">Qty</th><th style="width:90px">Price</th><th style="width:90px">Sub Total</th><th style="width:50px;text-align:center">Action</th>
    </tr></thead><tbody>`;

    cart.forEach((item, idx) => {
        html += `<tr>
            <td><strong style="display:block;font-size:12px;">${escapeHtml(item.name)}</strong><small style="color:var(--muted);font-size:10px;">SKU: ${escapeHtml(item.sku)}</small></td>
            <td><input type="text" class="sm-input" placeholder="Serial No" value="${escapeHtml(item.serial)}" oninput="updateItem(${idx}, 'serial', this.value)"></td>
            <td><select class="sm-input" onchange="updateItem(${idx}, 'warranty', this.value)">
                <option value="No Warranty" ${item.warranty === 'No Warranty' ? 'selected' : ''}>No Warranty</option>
                <option value="1 Month" ${item.warranty === '1 Month' ? 'selected' : ''}>1 Month</option>
                <option value="3 Months" ${item.warranty === '3 Months' ? 'selected' : ''}>3 Months</option>
                <option value="6 Months" ${item.warranty === '6 Months' ? 'selected' : ''}>6 Months</option>
                <option value="1 Year" ${item.warranty === '1 Year' ? 'selected' : ''}>1 Year</option>
                <option value="2 Years" ${item.warranty === '2 Years' ? 'selected' : ''}>2 Years</option>
            </select></td>
            <td><div class="qty-group">
                <button type="button" class="qty-btn" onclick="updateQty(${idx}, -1)">-</button>
                <input type="number" value="${item.qty}" min="1" onchange="setQty(${idx}, this.value)">
                <button type="button" class="qty-btn" onclick="updateQty(${idx}, 1)">+</button>
            </div></td>
            <td><input type="number" class="sm-input" value="${item.price}" min="0" step="0.01" onchange="updateItem(${idx}, 'price', this.value)"></td>
            <td><strong style="color:var(--primary-darker)">৳${(item.price * item.qty).toFixed(2)}</strong></td>
            <td style="text-align:center"><button type="button" class="btn-remove" onclick="removeItem(${idx})"><i class="fas fa-trash"></i></button></td>
        </tr>`;
    });

    html += `</tbody></table>`;
    container.innerHTML = html;
    updateTotals();
}

function updateItem(idx, field, val) {
    if (!cart[idx]) return;
    cart[idx][field] = val;
    if (field === 'price') { cart[idx].price = Math.max(0, parseFloat(val) || 0); renderCart(); }
}

function updateQty(idx, delta) { if (!cart[idx]) return; cart[idx].qty = Math.max(1, cart[idx].qty + delta); renderCart(); }
function setQty(idx, val) { if (!cart[idx]) return; cart[idx].qty = Math.max(1, parseInt(val) || 1); renderCart(); }
function removeItem(idx) { cart.splice(idx, 1); renderCart(); toast('Item removed', 'info'); }

function updateTotals() {
    const subtotal = cart.reduce((s, i) => s + (i.price * i.qty), 0);
    const delivery = parseFloat(document.getElementById('deliveryCharge').value) || 0;
    const discount = parseFloat(document.getElementById('discountAmount').value) || 0;
    const grand = subtotal + delivery - discount;
    document.getElementById('subtotalVal').textContent = '৳' + subtotal.toFixed(2);
    document.getElementById('grandTotalVal').textContent = '৳' + grand.toFixed(2);
}
document.getElementById('deliveryCharge').addEventListener('input', updateTotals);
document.getElementById('discountAmount').addEventListener('input', updateTotals);

// THANAS
document.getElementById('customerDistrict').addEventListener('change', function() {
    const distId = this.value;
    const thanaSelect = document.getElementById('customerThana');
    thanaSelect.innerHTML = '<option value="">Loading...</option>';
    thanaSelect.disabled = true;
    if (!distId) { thanaSelect.innerHTML = '<option value="">-- Select Thana --</option>'; return; }
    fetch('?ajax_get_thanas=1&district_id=' + distId)
    .then(r => r.json())
    .then(data => {
        thanaSelect.disabled = false;
        if (!data || data.length === 0) { thanaSelect.innerHTML = '<option value="">No Thanas found</option>'; return; }
        let html = '<option value="">-- Select Thana --</option>';
        data.forEach(t => { html += `<option value="${t.id}">${escapeHtml(t.name)}</option>`; });
        thanaSelect.innerHTML = html;
    })
    .catch(err => { thanaSelect.innerHTML = '<option value="">Error loading</option>'; });
});

// CREATE ORDER
function createOrder() {
    const name = document.getElementById('customerName').value.trim();
    const phone = document.getElementById('customerPhone').value.trim();

    if (!name) { toast('Customer name required', 'error'); document.getElementById('customerName').focus(); return; }
    if (!phone) { toast('Customer phone required', 'error'); document.getElementById('customerPhone').focus(); return; }
    if (cart.length === 0) { toast('Cart is empty. Add products.', 'error'); return; }

    const btn = document.getElementById('createOrderBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

    const fd = new FormData();
    fd.append('ajax_create_order', '1');
    fd.append('customer_name', name);
    fd.append('customer_phone', phone);
    fd.append('customer_address', document.getElementById('customerAddress').value.trim());
    fd.append('customer_district', document.getElementById('customerDistrict').value);
    fd.append('customer_thana', document.getElementById('customerThana').value);
    fd.append('payment_method', document.getElementById('paymentMethod').value);
    fd.append('delivery_charge', document.getElementById('deliveryCharge').value || 0);
    fd.append('discount_amount', document.getElementById('discountAmount').value || 0);
    fd.append('paid_amount', document.getElementById('paidAmount').value || 0);
    fd.append('warranty_note', document.getElementById('warrantyNote').value);
    fd.append('items_json', JSON.stringify(cart));

    fetch('', {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(async r => {
        const text = await r.text();
        try { return JSON.parse(text); } 
        catch (e) { throw new Error("PHP Error: " + text.substring(0, 500)); }
    })
    .then(d => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check-circle"></i> Proceed to Payment';

        if (d.success) {
            document.getElementById('modalOrderNumber').textContent = d.order_number;
            document.getElementById('modalOrderId').textContent = '#' + d.order_id;
            document.getElementById('modalInvoiceBtn').href = d.invoice_url;
            document.getElementById('successModal').style.display = 'flex';

            cart = []; renderCart();
            document.getElementById('customerName').value = '';
            document.getElementById('customerPhone').value = '';
            document.getElementById('customerAddress').value = '';
            document.getElementById('customerDistrict').value = '';
            document.getElementById('customerThana').innerHTML = '<option value="">-- Select Thana --</option>';
            document.getElementById('customerThana').disabled = true;
            document.getElementById('deliveryCharge').value = 0;
            document.getElementById('discountAmount').value = 0;
            document.getElementById('paidAmount').value = 0;
            updateTotals();
        } else {
            toast(d.message || 'Failed to create order', 'error');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check-circle"></i> Proceed to Payment';
        console.error(err);
        alert("Error:\n\n" + err.message);
        toast('Order failed. Check alert for details.', 'error');
    });
}

function closeSuccessModal() {
    document.getElementById('successModal').style.display = 'none';
    setTimeout(() => location.reload(), 200);
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = String(text);
    return div.innerHTML;
}

window.onclick = e => { if (e.target.classList.contains('modal')) document.getElementById('successModal').style.display = 'none'; };

(function() {
    var sidebar = document.getElementById('techSidebar');
    var mainContent = document.getElementById('adminMainContent');
    function updateLayout() {
        if (sidebar && sidebar.classList.contains('collapsed')) { if (mainContent) mainContent.classList.add('collapsed'); }
        else { if (mainContent) mainContent.classList.remove('collapsed'); }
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