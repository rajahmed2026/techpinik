<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_cache_limiter('private');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/../../../config/config.php';
$conn = getDB();

date_default_timezone_set('Asia/Dhaka');
$conn->query("SET time_zone = '+06:00'");

// ═══════════════ HELPERS ═══════════════
function getFilters() {
    return [
        'from'     => trim($_GET['from'] ?? $_POST['from'] ?? ''),
        'to'       => trim($_GET['to'] ?? $_POST['to'] ?? ''),
        'status'   => trim($_GET['status'] ?? $_POST['status'] ?? ''),
        'district' => trim($_GET['district'] ?? $_POST['district'] ?? ''),
        'search'   => trim($_GET['search'] ?? $_POST['search'] ?? ''),
    ];
}

function buildWhere($conn, $f) {
    $w = [];
    if($f['status'] === 'today') {
        $today = date('Y-m-d');
        $w[] = "DATE(o.created_at) = '$today'";
    } elseif($f['status'] && $f['status'] !== 'all') {
        $v = $conn->real_escape_string(strtolower($f['status']));
        $w[] = "LOWER(o.status) = '$v'";
    }
    
    if($f['from'])     { $v = $conn->real_escape_string($f['from']); $w[] = "DATE(o.created_at) >= '$v'"; }
    if($f['to'])       { $v = $conn->real_escape_string($f['to']);   $w[] = "DATE(o.created_at) <= '$v'"; }
    if($f['district']) { $v = (int)$f['district']; $w[] = "o.district_id = $v"; }
    if($f['search'])   {
        $v = $conn->real_escape_string($f['search']);
        $w[] = "(o.order_number LIKE '%$v%' OR o.customer_name LIKE '%$v%' OR o.customer_phone LIKE '%$v%' OR o.customer_address LIKE '%$v%')";
    }
    return $w ? "WHERE " . implode(" AND ", $w) : "";
}

function fetchOrders($conn, $where, $limit = null) {
    $lim = $limit ? "LIMIT $limit" : "";
    
    $thanas_table_exists = false;
    $check_thanas = $conn->query("SHOW TABLES LIKE 'thanas'");
    if($check_thanas && $check_thanas->num_rows > 0) {
        $thanas_table_exists = true;
    }

    $q = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.customer_address,
                 o.status, o.total_amount, o.created_at, o.thana_id, d.name as district_name";
    
    if($thanas_table_exists) {
        $q .= ", t.name as thana_name";
    }
    
    $q .= " FROM orders o 
            LEFT JOIN districts d ON o.district_id = d.id ";
            
    if($thanas_table_exists) {
        $q .= " LEFT JOIN thanas t ON o.thana_id = t.id ";
    }
            
    $q .= " $where ORDER BY o.created_at DESC, o.id DESC $lim";
          
    $r = $conn->query($q);
    $rows = []; $ids = [];
    if($r) while($row = $r->fetch_assoc()) { $rows[] = $row; $ids[] = (int)$row['id']; }

    $pmap = [];
    if($ids) {
        $pr = $conn->query("SELECT order_id, GROUP_CONCAT(product_name SEPARATOR ', ') as products
                            FROM order_items WHERE order_id IN (" . implode(',', $ids) . ") GROUP BY order_id");
        if($pr) while($p = $pr->fetch_assoc()) $pmap[$p['order_id']] = $p['products'];
    }

    $out = [];
    foreach($rows as $row) {
        $ts = (!empty($row['created_at']) && $row['created_at'] !== '0000-00-00 00:00:00') ? strtotime($row['created_at']) : time();
        
        $thana_display = 'N/A';
        if (!empty($row['thana_name'])) {
            $thana_display = htmlspecialchars($row['thana_name']);
        } elseif (!empty($row['thana_id'])) {
            $thana_display = "ID: " . $row['thana_id'];
        }

        $out[] = [
            'id' => (int)$row['id'],
            'order_number' => $row['order_number'] ?? '',
            'customer_name' => $row['customer_name'] ?? '',
            'customer_phone' => $row['customer_phone'] ?? '',
            'customer_address' => $row['customer_address'] ?? '',
            'thana_name' => $thana_display,
            'district_name' => $row['district_name'] ?? 'N/A',
            'total_amount' => number_format((float)($row['total_amount'] ?? 0), 0), 
            'total_amount_raw' => (float)($row['total_amount'] ?? 0),
            'status' => $row['status'] ?? 'pending',
            'created_at' => date('d M Y, h:i A', $ts),
            'product_names' => $pmap[$row['id']] ?? ''
        ];
    }
    return $out;
}

function getStats($conn, $where) {
    $r = $conn->query("SELECT COUNT(*) as total, COALESCE(SUM(o.total_amount),0) as amount,
        SUM(LOWER(o.status)='pending') as pending, SUM(LOWER(o.status)='processing') as processing,
        SUM(LOWER(o.status)='shipped') as shipped, SUM(LOWER(o.status)='delivered') as delivered,
        SUM(LOWER(o.status)='cancelled') as cancelled, SUM(LOWER(o.status)='no_response') as no_response
        FROM orders o $where");
    $s = $r ? $r->fetch_assoc() : [];
    return [
        'total' => (int)($s['total'] ?? 0),
        'amount' => number_format((float)($s['amount'] ?? 0), 0),
        'pending' => (int)($s['pending'] ?? 0),
        'processing' => (int)($s['processing'] ?? 0),
        'shipped' => (int)($s['shipped'] ?? 0),
        'delivered' => (int)($s['delivered'] ?? 0),
        'cancelled' => (int)($s['cancelled'] ?? 0),
        'no_response' => (int)($s['no_response'] ?? 0),
    ];
}

function jsonOut($data) {
    header('Content-Type: application/json');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo json_encode($data);
    exit;
}

// ═══════════════ AJAX ENDPOINTS ═══════════════
$f = getFilters();
$where = buildWhere($conn, $f);

if(isset($_GET['ajax_latest_orders'])) {
    $latest_where = $where;
    if ($f['status'] === 'today') {
        $latest_where = "WHERE DATE(o.created_at) = '" . date('Y-m-d') . "'";
    }
    $orders = fetchOrders($conn, $latest_where, 15);
    jsonOut([
        'success' => true, 'data' => $orders, 'total' => count($orders),
        'latest_id' => $orders ? $orders[0]['id'] : 0,
        'server_date' => date('Y-m-d'),
        'server_time' => date('Y-m-d H:i:s')
    ]);
}

if(isset($_GET['ajax_search'])) {
    $orders = fetchOrders($conn, $where, 200);
    jsonOut(['success' => true, 'data' => $orders, 'total' => count($orders)]);
}

if(isset($_GET['ajax_filter_stats'])) {
    jsonOut(array_merge(['success' => true], getStats($conn, $where)));
}

if(isset($_GET['ajax_stats'])) {
    $today = date('Y-m-d');
    $all = getStats($conn, '');
    $today_count = (int)$conn->query("SELECT COUNT(*) as t FROM orders WHERE DATE(created_at)='$today'")->fetch_assoc()['t'];
    jsonOut([
        'success' => true, 'today' => $today_count, 'total' => $all['total'],
        'pending' => $all['pending'], 'processing' => $all['processing'],
        'shipped' => $all['shipped'], 'delivered' => $all['delivered'],
        'cancelled' => $all['cancelled'], 'no_response' => $all['no_response'],
        'server_date' => $today
    ]);
}

if(isset($_POST['ajax_delete_order'])) {
    $id = intval($_POST['order_id'] ?? 0);
    if($id <= 0) jsonOut(['success' => false, 'message' => 'Invalid order ID']);
    $conn->query("DELETE FROM order_items WHERE order_id = $id");
    $ok = $conn->query("DELETE FROM orders WHERE id = $id");
    jsonOut(['success' => (bool)$ok, 'message' => $ok ? 'Deleted' : $conn->error, 'id' => $id]);
}

if(isset($_POST['ajax_update_status'])) {
    $id = intval($_POST['order_id'] ?? 0);
    $status = trim($_POST['order_status'] ?? '');
    $allowed = ['pending','processing','shipped','delivered','cancelled','no_response'];
    $status_lower = strtolower($status);

    if($id <= 0 || !in_array($status_lower, $allowed)) {
        jsonOut(['success' => false, 'message' => 'Invalid order or status']);
    }

    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status_lower, $id);
    $ok = $stmt->execute();
    $stmt->close();

    jsonOut([
        'success' => (bool)$ok,
        'message' => $ok ? 'Status updated successfully' : $conn->error,
        'id' => $id,
        'status' => $status_lower,
        'status_label' => ucfirst(str_replace('_', ' ', $status_lower))
    ]);
}

// ═══════════════ EXPORT ═══════════════
if(isset($_GET['export'])) {
    $type = $_GET['export'];
    $orders = fetchOrders($conn, $where);
    $total = array_sum(array_column($orders, 'total_amount_raw'));
    $counts = array_count_values(array_map(fn($o) => strtolower($o['status']), $orders));
    foreach(['pending','processing','shipped','delivered','cancelled','no_response'] as $s) {
        $counts[$s] = $counts[$s] ?? 0;
    }
    $filename = 'orders_report_' . date('Y-m-d_His');
    $period = ($f['from'] ?: 'Beginning') . ' to ' . ($f['to'] ?: 'Now');
    $status_line = ($f['status'] && $f['status'] !== 'all') ? ucfirst($f['status']) : '';

    if($type === 'pdf') {
        header('Content-Type: text/html; charset=utf-8');
        ?>
        <!DOCTYPE html><html><head><meta charset="UTF-8"><title>Orders Report</title>
        <style>
            *{margin:0;padding:0;box-sizing:border-box}
            body{font-family:Arial,sans-serif;padding:25px;color:#1a1a2e}
            .header{text-align:center;border-bottom:3px solid #ffb84d;padding-bottom:15px;margin-bottom:20px}
            .header h1{font-size:24px;margin-bottom:8px}
            .header p{color:#6c757d;font-size:13px;margin:3px 0}
            .summary{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:20px;padding:15px;background:#fff5e1;border-radius:10px}
            .sum-item{padding:10px;background:#fff;border-radius:8px;border-left:4px solid #ffb84d}
            .sum-item h4{color:#6c757d;font-size:11px;text-transform:uppercase;margin-bottom:5px}
            .sum-item p{font-size:20px;font-weight:800}
            table{width:100%;border-collapse:collapse;margin-top:15px;font-size:11px}
            th{background:#1a1a2e;color:#fff;padding:10px 8px;text-align:left;font-size:10px;text-transform:uppercase}
            td{padding:8px;border-bottom:1px solid #f0f2f5}
            tr:nth-child(even) td{background:#fafafa}
            .total-row td{background:#fff5e1!important;font-weight:800;border-top:2px solid #ffb84d}
            .badge{padding:2px 8px;border-radius:10px;font-size:10px;font-weight:700}
            .b-pending{background:#fff3cd;color:#856404}.b-processing{background:#cfe2ff;color:#084298}
            .b-shipped{background:#d1e7dd;color:#0f5132}.b-delivered{background:#d4edda;color:#155724}
            .b-cancelled{background:#f8d7da;color:#721c24}.b-no_response{background:#fce4ec;color:#c2185b}
            .footer{margin-top:30px;text-align:center;color:#999;font-size:11px;border-top:1px solid #eee;padding-top:15px}
            .print-btn{position:fixed;bottom:20px;right:20px;background:#dc3545;color:#fff;border:none;padding:14px 26px;border-radius:30px;font-weight:700;font-size:14px;cursor:pointer;box-shadow:0 8px 24px rgba(220,53,69,0.4);z-index:999}
            @media print{.print-btn{display:none!important}body{padding:10px}table{font-size:9px}}
        </style></head><body>
        <button class="print-btn" onclick="window.print()">🖨️ Save as PDF</button>
        <div class="header"><h1>📊 Orders Report</h1>
            <p><b>Generated:</b> <?= date('d M Y, h:i A') ?></p>
            <p><b>Period:</b> <?= $period ?></p>
            <?php if($status_line): ?><p><b>Status:</b> <?= htmlspecialchars($status_line) ?></p><?php endif; ?>
        </div>
        <div class="summary">
            <div class="sum-item"><h4>Total Orders</h4><p><?= count($orders) ?></p></div>
            <div class="sum-item"><h4>Total Amount</h4><p>Tk. <?= number_format($total, 0) ?></p></div>
            <div class="sum-item"><h4>Delivered</h4><p><?= $counts['delivered'] ?></p></div>
            <div class="sum-item"><h4>Cancelled</h4><p><?= $counts['cancelled'] ?></p></div>
            <div class="sum-item"><h4>Pending</h4><p><?= $counts['pending'] ?></p></div>
            <div class="sum-item"><h4>Processing</h4><p><?= $counts['processing'] ?></p></div>
            <div class="sum-item"><h4>Shipped</h4><p><?= $counts['shipped'] ?></p></div>
            <div class="sum-item"><h4>No Response</h4><p><?= $counts['no_response'] ?></p></div>
        </div>
        <table><thead><tr><th>#</th><th>Order#</th><th>Customer</th><th>Phone</th><th>District</th><th>Products</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>
        <?php foreach($orders as $i => $o):
            $st = strtolower($o['status']); ?>
            <tr><td><?= $i+1 ?></td><td><?= htmlspecialchars($o['order_number']) ?></td>
                <td><?= htmlspecialchars($o['customer_name']) ?></td><td><?= htmlspecialchars($o['customer_phone']) ?></td>
                <td><?= htmlspecialchars($o['district_name']) ?></td><td><?= htmlspecialchars($o['product_names']) ?></td>
                <td>Tk. <?= $o['total_amount'] ?></td>
                <td><span class="badge b-<?= $st ?>"><?= ucfirst(str_replace('_',' ',$st)) ?></span></td>
                <td><?= $o['created_at'] ?></td></tr>
        <?php endforeach; ?>
        <tr class="total-row"><td colspan="6" style="text-align:right">GRAND TOTAL:</td><td>Tk. <?= number_format($total,0) ?></td><td colspan="2"></td></tr>
        </tbody></table>
        <div class="footer">Generated by TechPinik Admin • <?= date('d M Y, h:i A') ?></div>
        <script>setTimeout(()=>window.print(),800)</script></body></html>
        <?php exit;
    }

    if($type === 'excel') {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
        echo "\xEF\xBB\xBF";
        ?>
        <html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"></head><body>
        <table border="1" cellpadding="5" cellspacing="0">
        <tr><td colspan="10" style="font-weight:bold;font-size:18px;background:#ffb84d;text-align:center">📊 Orders Report</td></tr>
        <tr><td colspan="10"><b>Generated:</b> <?= date('d M Y, h:i A') ?></td></tr>
        <tr><td colspan="10"><b>Period:</b> <?= $period ?></td></tr>
        <?php if($status_line): ?><tr><td colspan="10"><b>Status:</b> <?= htmlspecialchars($status_line) ?></td></tr><?php endif; ?>
        <tr><td colspan="10"></td></tr>
        <tr style="background:#fff5e1"><td colspan="10" style="font-weight:bold">📈 SUMMARY</td></tr>
        <tr style="background:#f8f9fa"><td><b>Total Orders</b></td><td><?= count($orders) ?></td><td><b>Total Amount</b></td><td>Tk. <?= number_format($total,0) ?></td><td colspan="6"></td></tr>
        <tr style="background:#f8f9fa">
            <td><b>Pending</b></td><td><?= $counts['pending'] ?></td>
            <td><b>Processing</b></td><td><?= $counts['processing'] ?></td>
            <td><b>Shipped</b></td><td><?= $counts['shipped'] ?></td>
            <td><b>Delivered</b></td><td><?= $counts['delivered'] ?></td>
            <td><b>Cancelled</b></td><td><?= $counts['cancelled'] ?></td>
        </tr>
        <tr><td colspan="10"></td></tr>
        <tr style="background:#1a1a2e;color:#fff;font-weight:bold">
            <td>#</td><td>Order #</td><td>Customer</td><td>Phone</td><td>Address</td>
            <td>District</td><td>Products</td><td>Amount</td><td>Status</td><td>Date</td>
        </tr>
        <?php foreach($orders as $i => $o): ?>
            <tr><td><?= $i+1 ?></td><td><?= htmlspecialchars($o['order_number']) ?></td>
                <td><?= htmlspecialchars($o['customer_name']) ?></td><td><?= htmlspecialchars($o['customer_phone']) ?></td>
                <td><?= htmlspecialchars($o['customer_address']) ?></td><td><?= htmlspecialchars($o['district_name']) ?></td>
                <td><?= htmlspecialchars($o['product_names']) ?></td><td>Tk. <?= $o['total_amount'] ?></td>
                <td><?= ucfirst(str_replace('_',' ',$o['status'])) ?></td><td><?= $o['created_at'] ?></td>
            </tr>
        <?php endforeach; ?>
        <tr style="background:#f8f9fa;font-weight:bold"><td colspan="7" style="text-align:right">GRAND TOTAL:</td><td>Tk. <?= number_format($total,0) ?></td><td colspan="2"></td></tr>
        </table></body></html>
        <?php exit;
    }
}

// ═══════════════ SESSION ═══════════════
if (!isset($_SESSION['admin_id'])) { header('Location: ../../login.php'); exit; }
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$site_url = SITE_URL;

// ═══════════════ STATS ═══════════════
$today_date = date('Y-m-d');
$all_stats = getStats($conn, '');
$r = $conn->query("SELECT COUNT(*) as t FROM orders WHERE DATE(created_at)='$today_date'");
$today_orders = $r ? (int)$r->fetch_assoc()['t'] : 0;

// ═══════════════ PAGINATION — 10 per page ═══════════════
$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

$status_filter = trim($_GET['status'] ?? '');
$where_sql = '';
if($status_filter && $status_filter !== 'all') {
    if($status_filter === 'today') $where_sql = "WHERE DATE(o.created_at) = '$today_date'";
    else {
        $st = $conn->real_escape_string(strtolower($status_filter));
        $where_sql = "WHERE LOWER(o.status) = '$st'";
    }
}

$total_filtered = (int)$conn->query("SELECT COUNT(*) as t FROM orders o $where_sql")->fetch_assoc()['t'];
$total_pages = max(1, ceil($total_filtered / $limit));

$orders_array = fetchOrders($conn, $where_sql, "$offset, $limit");

$recently_updated_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$latest_order_id = $orders_array ? $orders_array[0]['id'] : 0;

extract($all_stats);

function pageUrl($p) {
    $params = $_GET;
    $params['page'] = $p;
    $params['_t'] = time();
    return '?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate">
<title>Orders - TechPinik Admin</title>
<link rel="icon" href="/favicon.ico">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
:root{
    --primary:#ffb84d;
    --primary-dark:#ff9f4a;
    --primary-darker:#f08a1e;
    --primary-light:#fff5e1;
    --dark:#1a1a2e;
    --muted:#8a94a6;
    --border:#eef0f4;
    --bg:#f4f6fa;
    --green:#28a745;
    --red:#dc3545;
    --cyan:#17a2b8;
    --purple:#6c5ce7;
}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Inter',sans-serif;background:var(--bg);min-height:100vh;color:var(--dark)}
.main-content{margin-top:70px;margin-left:260px;padding:25px;transition:margin-left .3s}
.main-content.collapsed{margin-left:70px}

.card{background:#ffffff;border-radius:20px;padding:25px;margin-bottom:25px;box-shadow:0 4px 24px rgba(0,0,0,.06);border:1px solid var(--border)}
.card-header{margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
.card-header h3{font-size:20px;color:var(--dark);display:flex;align-items:center;gap:12px;font-weight:700}
.card-header h3 i{color:var(--primary-darker);background:var(--primary-light);padding:10px;border-radius:12px}

.header-search-box{flex:2;max-width:600px;position:relative;min-width:240px}
.header-search-box input{width:100%;padding:13px 46px;border:2px solid var(--border);border-radius:30px;background:#fff;color:var(--dark);font-size:14px;font-family:inherit;transition:all .2s}
.header-search-box input:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 4px rgba(255,184,77,.15)}
.header-search-box .search-icon{position:absolute;left:18px;top:50%;transform:translateY(-50%);color:#999;font-size:15px;pointer-events:none}
.header-search-box .clear-search{position:absolute;right:14px;top:50%;transform:translateY(-50%);color:#999;cursor:pointer;display:none;padding:4px 9px;border-radius:50%;font-size:13px}
.header-search-box .clear-search:hover{color:#e74c3c;background:rgba(231,76,60,.1)}

.header-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.header-btn{display:inline-flex;align-items:center;gap:6px;padding:10px 16px;border-radius:30px;border:2px solid var(--border);background:#fff;color:var(--dark);font-family:inherit;font-size:13px;font-weight:700;cursor:pointer;transition:all .2s;white-space:nowrap;position:relative}
.header-btn:hover{transform:translateY(-2px);box-shadow:0 6px 18px rgba(0,0,0,.08)}
.header-btn.filter-btn{border-color:var(--primary);color:var(--primary-darker)}
.header-btn.filter-btn:hover,.header-btn.filter-btn.active-filter{background:var(--primary);color:#fff}
.header-btn.filter-btn .filter-dot{position:absolute;top:4px;right:6px;width:8px;height:8px;background:var(--green);border-radius:50%;border:2px solid #fff;display:none}
.header-btn.filter-btn.active-filter .filter-dot{display:block}
.header-btn.icon-btn{width:44px;height:44px;padding:0;border-radius:50%;justify-content:center}
.header-btn.icon-btn i{font-size:16px}
.header-btn.dl-excel{border-color:#1e7e34;color:#1e7e34}
.header-btn.dl-excel:hover{background:#1e7e34;color:#fff}
.header-btn.dl-pdf{border-color:var(--red);color:var(--red)}
.header-btn.dl-pdf:hover{background:var(--red);color:#fff}

.stats-grid,.stats-grid-bottom{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.stats-grid{margin-bottom:12px}
.stats-grid-bottom{margin-bottom:25px}
.stat-card{background:#fff;border-radius:16px;padding:14px 18px;display:flex;align-items:center;justify-content:space-between;box-shadow:0 2px 12px rgba(0,0,0,.04);transition:all .3s;border:2px solid transparent;cursor:pointer;min-height:64px;width:100%;text-align:left;font-family:inherit}
.stat-card:hover{transform:translateY(-3px);box-shadow:0 8px 24px rgba(0,0,0,.1)}
.stat-card.active{border-color:var(--primary);box-shadow:0 8px 24px rgba(255,184,77,.25)}
.stat-card .stat-info h4{font-size:22px;font-weight:800;line-height:1.2}
.stat-card .stat-info p{color:var(--muted);font-size:11px;font-weight:500;letter-spacing:.5px;text-transform:uppercase}
.stat-card .stat-icon{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center}
.stat-card .stat-icon i{font-size:18px}
.stat-card.today .stat-info h4,.stat-card.today .stat-icon i{color:var(--primary-darker)}
.stat-card.today .stat-icon{background:var(--primary-light)}
.stat-card.total .stat-info h4,.stat-card.total .stat-icon i{color:var(--purple)}
.stat-card.total .stat-icon{background:rgba(108,92,231,.1)}
.stat-card.pending .stat-info h4,.stat-card.pending .stat-icon i{color:#f39c12}
.stat-card.pending .stat-icon{background:rgba(243,156,18,.1)}
.stat-card.processing .stat-info h4,.stat-card.processing .stat-icon i{color:#0984e3}
.stat-card.processing .stat-icon{background:rgba(9,132,227,.1)}
.stat-card.shipped .stat-info h4,.stat-card.shipped .stat-icon i{color:#00b894}
.stat-card.shipped .stat-icon{background:rgba(0,184,148,.1)}
.stat-card.delivered .stat-info h4,.stat-card.delivered .stat-icon i{color:#27ae60}
.stat-card.delivered .stat-icon{background:rgba(39,174,96,.1)}
.stat-card.cancelled .stat-info h4,.stat-card.cancelled .stat-icon i{color:#e74c3c}
.stat-card.cancelled .stat-icon{background:rgba(231,76,60,.1)}
.stat-card.no-response .stat-info h4,.stat-card.no-response .stat-icon i{color:#fd79a8}
.stat-card.no-response .stat-icon{background:rgba(253,121,168,.1)}

.summary-report{background:linear-gradient(135deg,#fff5e1,#fffaf0);border:2px solid var(--primary);border-radius:14px;padding:16px;margin-bottom:18px;animation:slideDown .4s ease}
@keyframes slideDown{from{opacity:0;transform:translateY(-15px)}to{opacity:1;transform:translateY(0)}}
.summary-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:10px}
.summary-header h4{color:var(--dark);font-size:15px;font-weight:700;display:flex;align-items:center;gap:10px}
.summary-header h4 i{color:var(--primary-darker)}
.summary-period{font-size:11px;font-weight:700;color:var(--primary-darker);background:#fff;padding:5px 12px;border-radius:20px;border:1px solid #ffe4b3}
.summary-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:8px}
.summary-card{background:#fff;border-radius:10px;padding:10px;text-align:center;border:1px solid #ffe4b3;transition:transform .2s}
.summary-card:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,.06)}
.summary-card .sum-icon{width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;margin:0 auto 6px}
.summary-card .sum-icon i{font-size:12px}
.summary-card h5{font-size:16px;font-weight:800;color:var(--dark);line-height:1.1}
.summary-card p{font-size:9px;color:var(--muted);text-transform:uppercase;letter-spacing:.3px;font-weight:600;margin-top:2px}
.summary-card .sum-amount{font-size:10px;color:var(--primary-darker);font-weight:700;margin-top:3px}
.sum-total .sum-icon{background:rgba(108,92,231,.12);color:var(--purple)}
.sum-pending .sum-icon{background:rgba(243,156,18,.12);color:#f39c12}
.sum-processing .sum-icon{background:rgba(9,132,227,.12);color:#0984e3}
.sum-shipped .sum-icon{background:rgba(0,184,148,.12);color:#00b894}
.sum-delivered .sum-icon{background:rgba(39,174,96,.12);color:#27ae60}
.sum-cancelled .sum-icon{background:rgba(231,76,60,.12);color:#e74c3c}
.sum-no-response .sum-icon{background:rgba(253,121,168,.12);color:#fd79a8}

.search-results-info{color:var(--muted);font-size:13px;padding:8px 4px 12px;font-weight:500}
.search-results-info strong{color:var(--dark)}

.table-wrapper{overflow-x:auto;border-radius:14px;border:1px solid var(--border);background:#fff}
.orders-table{width:100%;border-collapse:collapse;min-width:750px}
.orders-table th{background:#f9fafc;padding:14px 12px;text-align:left;font-weight:700;font-size:11px;color:var(--dark);border-bottom:2px solid var(--border);white-space:nowrap;text-transform:uppercase}
.orders-table td{padding:14px 12px;font-size:13px;border-bottom:1px solid #f4f6fa;vertical-align:middle;color:var(--dark)}
.orders-table tr:hover td{background:#fffaf0}
.orders-table tr:last-child td{border-bottom:none}
.order-row.deleted-animation{animation:fadeOutRow .4s ease forwards}
@keyframes fadeOutRow{to{opacity:0;transform:translateX(-30px);max-height:0;padding:0}}
.order-row.new-order{animation:newOrderHighlight 2.5s ease}
@keyframes newOrderHighlight{0%{background:rgba(255,184,77,.25)}100%{background:transparent}}
.product-names-cell{font-size:11px;color:#444;max-width:200px;line-height:1.7}
.product-names-cell .product-tag{display:inline-block;margin:1px 3px 1px 0;font-size:10px;font-weight:500;color:#2d3436;padding:1px 7px;border-radius:4px;background:#f4f6fa}
.customer-cell{display:flex;flex-direction:column;gap:4px}
.customer-cell .customer-name{font-weight:700;font-size:14px;color:var(--dark)}
.customer-cell .customer-phone{font-size:11px;font-weight:600;background:#e8f9ec;color:#2e7d32;padding:3px 12px;border-radius:12px;display:inline-block;width:fit-content;margin-bottom:3px}
.customer-cell .customer-phone i{margin-right:4px;font-size:10px}

/* ⚡ ঠিকানা ডিজাইন (হেডিং ছাড়া শুধু ডাটা) */
.customer-address-data {
    font-size: 11px;
    color: #555;
    background: #f9fafc;
    padding: 5px 10px;
    border-radius: 6px;
    border-left: 3px solid #ffb84d;
    margin-top: 3px;
    line-height: 1.5;
    display: flex;
    flex-direction: column;
    gap: 1px;
}
.customer-address-data .district-thana {
    font-weight: 700;
    color: #1a1a2e;
    font-size: 11.5px;
    margin-bottom: 2px;
}
.customer-address-data .full-address {
    color: #555;
    font-size: 11px;
}

.date-cell{display:flex;flex-direction:column;line-height:1.3}
.date-cell .date-part{font-weight:600;font-size:12px;color:var(--dark)}
.date-cell .time-part{font-size:10px;color:#999}
.updated-badge{display:inline-block;background:rgba(255,184,77,.15);color:var(--primary-darker);font-size:9px;padding:2px 8px;border-radius:10px;font-weight:700}
.order-row.recently-updated{border-left:3px solid var(--primary)!important;background:rgba(255,184,77,.04)!important}
.serial-number{font-weight:700;color:var(--primary-darker);width:40px;text-align:center;font-size:13px}
.status-badge{padding:4px 12px;border-radius:30px;font-size:11px;display:inline-block;font-weight:700;white-space:nowrap}
.status-pending{background:#fff4d9;color:#b87333}
.status-processing{background:#e6f7f9;color:#0984e3}
.status-shipped{background:#e6f7f9;color:#00b894}
.status-delivered{background:#e8f9ec;color:var(--green)}
.status-cancelled{background:#fdecee;color:var(--red)}
.status-no_response{background:#fff0f5;color:#e17055}
.amount-cell{font-weight:700;font-size:15px;color:var(--primary-darker);white-space:nowrap}

.action-dropdown{position:relative;display:inline-block}
.action-dropdown-btn{background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:#fff;padding:6px 14px;border-radius:25px;cursor:pointer;font-size:12px;font-weight:700;display:inline-flex;align-items:center;gap:5px;border:none;font-family:inherit;transition:all .2s}
.action-dropdown-btn:hover{background:linear-gradient(135deg,var(--primary-dark),var(--primary-darker));transform:translateY(-1px)}
.action-dropdown-content{display:none;position:absolute;right:0;top:100%;margin-top:5px;background:#fff;min-width:180px;box-shadow:0 10px 40px rgba(0,0,0,.15);border-radius:14px;z-index:999;overflow:hidden;border:1px solid var(--border)}
.action-dropdown-content.show{display:block}
.action-dropdown-content a,.action-dropdown-content button{color:var(--dark);padding:11px 16px;text-decoration:none;display:flex;align-items:center;gap:10px;font-size:13px;font-weight:500;width:100%;text-align:left;border:none;background:transparent;cursor:pointer;font-family:inherit}
.action-dropdown-content a:hover,.action-dropdown-content button:hover{background:#fffaf0}

.cr-pagination-wrap{
    margin-top:22px;
    padding-top:20px;
    border-top:1px solid var(--border);
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:15px;
    flex-wrap:wrap;
}
.cr-pagination-info{
    color:var(--muted);
    font-size:12px;
    font-weight:500;
    white-space:nowrap;
}
.cr-pagination-info strong{color:var(--dark);font-weight:700}
.cr-pagination{
    display:flex;
    align-items:center;
    gap:5px;
    flex-wrap:nowrap;
    overflow-x:auto;
    padding:2px 0;
}
.cr-page-btn{
    min-width:36px;
    height:36px;
    padding:0 10px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    background:#ffffff;
    border:1px solid var(--border);
    border-radius:9px;
    color:#5a6478;
    font-size:12px;
    font-weight:700;
    text-decoration:none;
    transition:all .2s;
    cursor:pointer;
    font-family:inherit;
    flex-shrink:0;
}
.cr-page-btn:hover:not(.disabled):not(.active){
    background:#fff5e1;
    border-color:#ffd9a0;
    color:var(--primary-darker);
    transform:translateY(-1px);
}
.cr-page-btn.active{
    background:linear-gradient(135deg,var(--primary),var(--primary-dark));
    border-color:transparent;
    color:#fff;
    box-shadow:0 4px 12px rgba(255,184,77,.4);
    cursor:default;
}
.cr-page-btn.disabled{
    opacity:.35;
    cursor:not-allowed;
    pointer-events:none;
}
.cr-page-btn i{font-size:11px}
.cr-page-dots{
    min-width:26px;
    height:36px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    color:#b0b8c8;
    font-weight:700;
    font-size:13px;
    user-select:none;
    flex-shrink:0;
}

.empty-state{text-align:center;padding:60px 20px;color:#999}
.empty-state i{font-size:48px;color:#ddd;display:block;margin-bottom:15px}

.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.5);z-index:10000;align-items:center;justify-content:center;padding:20px;overflow-y:auto}
.modal-content{background:#fff;border-radius:20px;padding:30px;width:90%;max-width:400px;margin:auto}
.modal-header{display:flex;justify-content:space-between;margin-bottom:15px}
.modal-header h3{color:var(--dark);font-size:18px}
.modal-close{background:none;border:none;font-size:26px;cursor:pointer;color:#999;line-height:1}
.filter-modal-content{max-width:720px;width:92%}
.filter-modal-header{display:flex;justify-content:space-between;align-items:center;padding-bottom:15px;border-bottom:2px solid #f0f2f5;margin-bottom:20px}
.filter-modal-header h3{font-size:18px;color:var(--dark);display:flex;align-items:center;gap:10px}
.filter-modal-header h3 i{color:var(--primary-darker)}
.filter-row{display:flex;gap:12px;align-items:flex-end;margin-bottom:14px;flex-wrap:wrap}
.filter-col{flex:1;min-width:140px}
.filter-label{display:block;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px}
.filter-input{width:100%;padding:10px 14px;border:2px solid var(--border);border-radius:10px;font-size:13px;font-family:inherit;color:var(--dark);background:#fff;transition:all .2s}
.filter-input:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(255,184,77,.15)}
.quick-presets{display:flex;gap:6px;flex-wrap:wrap}
.preset-btn{background:#fff;border:1.5px solid var(--border);color:var(--dark);padding:7px 14px;border-radius:20px;font-size:12px;font-weight:600;font-family:inherit;cursor:pointer;transition:all .2s}
.preset-btn:hover{background:var(--primary);border-color:var(--primary);color:#fff}
.preset-btn.active{background:var(--dark);border-color:var(--dark);color:#fff}
.filter-modal-actions{display:flex;gap:10px;justify-content:flex-end;margin-top:20px;padding-top:20px;border-top:2px solid #f0f2f5}
.btn-apply{background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:#fff;border:none;padding:11px 24px;border-radius:25px;font-weight:700;font-family:inherit;font-size:13px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;transition:all .2s}
.btn-apply:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(255,184,77,.4)}
.btn-reset{background:#e9ecef;color:var(--dark);border:none;padding:11px 24px;border-radius:25px;font-weight:600;font-family:inherit;font-size:13px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;transition:all .2s}
.btn-reset:hover{background:var(--red);color:#fff}
.form-select{width:100%;padding:12px;border:2px solid var(--border);border-radius:12px;font-size:14px;font-family:inherit;margin:10px 0}
.form-select:focus{outline:none;border-color:var(--primary)}
.btn-submit{background:linear-gradient(135deg,var(--green),#1e7e34);color:#fff;border:none;padding:10px 24px;border-radius:30px;cursor:pointer;font-weight:700;font-family:inherit;display:inline-flex;align-items:center;gap:6px}
.btn-submit:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 5px 15px rgba(40,167,69,.3)}
.btn-submit:disabled{opacity:.6;cursor:not-allowed;transform:none!important}
.btn-cancel{background:#e9ecef;color:var(--dark);border:none;padding:10px 24px;border-radius:30px;cursor:pointer;font-family:inherit}

.alert{padding:14px 20px;border-radius:14px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;background:#e8f9ec;color:#155724}
.alert-close{background:none;border:none;font-size:20px;cursor:pointer;color:inherit}

.confirm-modal-content{text-align:center}
.confirm-modal-content .icon-warn{width:70px;height:70px;background:rgba(220,53,69,.1);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px}
.confirm-modal-content .icon-warn i{font-size:32px;color:var(--red)}
.confirm-modal-content h3{color:var(--dark);margin-bottom:10px}
.confirm-modal-content p{color:var(--muted);margin-bottom:25px;font-size:14px}
.confirm-actions{display:flex;gap:10px;justify-content:center}
.btn-delete-confirm{background:linear-gradient(135deg,var(--red),#c82333);color:#fff;border:none;padding:10px 24px;border-radius:30px;cursor:pointer;font-weight:700;font-family:inherit;transition:all .2s}
.btn-delete-confirm:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 5px 15px rgba(220,53,69,.3)}
.btn-delete-confirm:disabled{opacity:.6;cursor:not-allowed}

.toast-container{position:fixed;bottom:25px;right:25px;z-index:99999;display:flex;flex-direction:column;gap:10px}
.toast{background:var(--dark);color:#fff;padding:14px 22px;border-radius:14px;display:flex;align-items:center;gap:12px;box-shadow:0 10px 30px rgba(0,0,0,.2);transform:translateX(400px);transition:transform .4s cubic-bezier(.34,1.56,.64,1);font-size:14px;font-weight:500;min-width:260px;max-width:400px}
.toast.show{transform:translateX(0)}
.toast-success{background:linear-gradient(135deg,var(--green),#1e7e34)}
.toast-error{background:linear-gradient(135deg,var(--red),#c82333)}
.toast-info{background:linear-gradient(135deg,var(--cyan),#138496)}
.toast i{font-size:18px}

@media(max-width:1200px){.summary-grid{grid-template-columns:repeat(4,1fr)}}
@media(max-width:992px){.main-content{margin-left:0!important;padding:15px}.card{padding:20px}}
@media(max-width:768px){
    .stats-grid,.stats-grid-bottom{grid-template-columns:repeat(2,1fr);gap:10px}
    .stat-card{padding:12px 14px}.stat-card .stat-info h4{font-size:18px}
    .stat-card .stat-icon{width:36px;height:36px}
    .action-dropdown-btn span{display:none}
    .orders-table th,.orders-table td{padding:10px 8px;font-size:11px}
    .orders-table{min-width:600px}.toast{right:15px;left:15px;min-width:auto}
    .summary-grid{grid-template-columns:repeat(2,1fr)}
    .filter-col{min-width:100%}.preset-btn{padding:6px 10px;font-size:11px}
    .card-header{flex-direction:column;align-items:stretch}
    .header-search-box{max-width:100%}
    .header-actions{justify-content:flex-end;flex-wrap:wrap}
    .header-btn.filter-btn span.btn-label{display:none}
    .header-btn.filter-btn{padding:10px 14px}
    .filter-modal-actions{flex-direction:column}.btn-apply,.btn-reset{width:100%;justify-content:center}
    .cr-pagination-wrap{flex-direction:column;align-items:flex-start}
    .cr-pagination-info{order:2}
    .cr-pagination{order:1;width:100%}
}
@media(max-width:480px){
    .main-content{padding:10px}.card{padding:12px;border-radius:14px}
    .stat-card{padding:8px 10px;min-height:42px}
    .stat-card .stat-info h4{font-size:15px}.stat-card .stat-info p{font-size:9px}
    .stat-card .stat-icon{width:28px;height:28px}
    .orders-table{min-width:500px}.orders-table th,.orders-table td{padding:6px 5px;font-size:10px}
    .summary-grid{grid-template-columns:1fr}
    .cr-page-btn{min-width:32px;height:32px;padding:0 8px;font-size:11px}
}
</style>
</head>
<body>

<?php include '../../includes/sidebar.php'; ?>
<?php include '../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    <?php if(isset($_GET['updated'])): ?>
    <div class="alert">
        <span><i class="fas fa-check-circle"></i> Order status updated!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <?php endif; ?>

    <!-- STATS -->
    <?php
    $stat_cards = [
        ['id'=>'todayOrdersCount','label'=>"Today's Orders",'value'=>$today_orders,'icon'=>'calendar-day','class'=>'today','filter'=>'today'],
        ['id'=>'totalOrdersCount','label'=>'Total Orders','value'=>$total,'icon'=>'shopping-cart','class'=>'total','filter'=>'all'],
        ['id'=>'pendingOrdersCount','label'=>'Pending','value'=>$pending,'icon'=>'clock','class'=>'pending','filter'=>'pending'],
        ['id'=>'processingOrdersCount','label'=>'Processing','value'=>$processing,'icon'=>'spinner','class'=>'processing','filter'=>'processing'],
        ['id'=>'shippedOrdersCount','label'=>'Shipped','value'=>$shipped,'icon'=>'shipping-fast','class'=>'shipped','filter'=>'shipped'],
        ['id'=>'deliveredOrdersCount','label'=>'Delivered','value'=>$delivered,'icon'=>'check-circle','class'=>'delivered','filter'=>'delivered'],
        ['id'=>'cancelledOrdersCount','label'=>'Cancelled','value'=>$cancelled,'icon'=>'times-circle','class'=>'cancelled','filter'=>'cancelled'],
        ['id'=>'noResponseOrdersCount','label'=>'No Response','value'=>$no_response,'icon'=>'phone-slash','class'=>'no-response','filter'=>'no_response'],
    ];
    ?>
    <div class="stats-grid">
        <?php foreach(array_slice($stat_cards,0,4) as $s): ?>
        <button type="button" onclick="filterOrders('<?= $s['filter'] ?>')" class="stat-card <?= $s['class'] ?>" data-filter="<?= $s['filter'] ?>">
            <div class="stat-info"><h4 id="<?= $s['id'] ?>"><?= $s['value'] ?></h4><p><?= $s['label'] ?></p></div>
            <div class="stat-icon"><i class="fas fa-<?= $s['icon'] ?>"></i></div>
        </button>
        <?php endforeach; ?>
    </div>
    <div class="stats-grid-bottom">
        <?php foreach(array_slice($stat_cards,4) as $s): ?>
        <button type="button" onclick="filterOrders('<?= $s['filter'] ?>')" class="stat-card <?= $s['class'] ?>" data-filter="<?= $s['filter'] ?>">
            <div class="stat-info"><h4 id="<?= $s['id'] ?>"><?= $s['value'] ?></h4><p><?= $s['label'] ?></p></div>
            <div class="stat-icon"><i class="fas fa-<?= $s['icon'] ?>"></i></div>
        </button>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-shopping-cart"></i> All Orders</h3>
            <div class="header-search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="liveSearchInput" placeholder="Search by order #, customer, phone, address..." autocomplete="off">
                <span class="clear-search" id="clearSearchBtn" onclick="clearSearch()"><i class="fas fa-times"></i></span>
            </div>
            <div class="header-actions">
                <button type="button" class="header-btn filter-btn" id="filterBtn" onclick="openFilterModal()" title="Filter">
                    <i class="fas fa-filter"></i><span class="btn-label">Filter</span>
                    <span class="filter-dot" id="filterDot"></span>
                </button>
                <button type="button" class="header-btn icon-btn dl-excel" onclick="downloadReport('excel')" title="Download Excel">
                    <i class="fas fa-file-excel"></i>
                </button>
                <button type="button" class="header-btn icon-btn dl-pdf" onclick="downloadReport('pdf')" title="Download PDF">
                    <i class="fas fa-file-pdf"></i>
                </button>
            </div>
        </div>

        <div class="summary-report" id="summaryReport" style="display:none;">
            <div class="summary-header">
                <h4><i class="fas fa-chart-bar"></i> Filter Summary Report</h4>
                <span class="summary-period" id="summaryPeriod">All time</span>
            </div>
            <div class="summary-grid">
                <?php
                $sum_cards = [
                    ['id'=>'sumTotalOrders','label'=>'Total','class'=>'sum-total','icon'=>'shopping-cart','amount'=>true],
                    ['id'=>'sumPending','label'=>'Pending','class'=>'sum-pending','icon'=>'clock'],
                    ['id'=>'sumProcessing','label'=>'Processing','class'=>'sum-processing','icon'=>'spinner'],
                    ['id'=>'sumShipped','label'=>'Shipped','class'=>'sum-shipped','icon'=>'shipping-fast'],
                    ['id'=>'sumDelivered','label'=>'Delivered','class'=>'sum-delivered','icon'=>'check-circle'],
                    ['id'=>'sumCancelled','label'=>'Cancelled','class'=>'sum-cancelled','icon'=>'times-circle'],
                    ['id'=>'sumNoResponse','label'=>'No Response','class'=>'sum-no-response','icon'=>'phone-slash'],
                ];
                foreach($sum_cards as $c): ?>
                <div class="summary-card <?= $c['class'] ?>">
                    <div class="sum-icon"><i class="fas fa-<?= $c['icon'] ?>"></i></div>
                    <h5 id="<?= $c['id'] ?>">0</h5>
                    <p><?= $c['label'] ?></p>
                    <?php if(!empty($c['amount'])): ?><div class="sum-amount">Tk. <span id="sumTotalAmount">0</span></div><?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="search-results-info" id="searchResultsInfo">
            <i class="fas fa-store" style="color:var(--primary-darker);margin-right:6px;"></i>
            Showing all orders (<?= $total_filtered ?> total)
        </div>

        <div class="table-wrapper">
            <?php if($orders_array): ?>
            <table class="orders-table">
                <thead><tr>
                    <th class="serial-number">#</th><th>Customer</th><th>Products</th>
                    <th>Amount</th><th>Status</th><th>Date</th><th>Actions</th>
                </tr></thead>
                <tbody id="ordersTableBody">
                    <?php $counter = $offset + 1;
                    foreach($orders_array as $order):
                        $dt = DateTime::createFromFormat('d M Y, h:i A', $order['created_at']);
                        $ts = $dt ? $dt->getTimestamp() : time();
                        $date_part = date('d M Y', $ts);
                        $time_part = date('h:i A', $ts);
                        $is_recently_updated = ($recently_updated_id > 0 && $order['id'] == $recently_updated_id);
                        $product_names = $order['product_names'] ?? '';
                    ?>
                    <tr class="order-row <?= $is_recently_updated ? 'recently-updated' : '' ?>" data-order-id="<?= $order['id'] ?>">
                        <td class="serial-number"><?= $counter++ ?></td>
                        <td><div class="customer-cell">
                            <span class="customer-name"><?= htmlspecialchars($order['customer_name']) ?></span>
                            <span class="customer-phone"><i class="fas fa-phone"></i> <?= htmlspecialchars($order['customer_phone']) ?></span>
                            
                            <!-- ⚡ ঠিকানা (হেডিং ছাড়া) -->
                            <div class="customer-address-data">
                                <span class="district-thana">
                                    <?= htmlspecialchars($order['district_name']) ?> , 
                                    <?= htmlspecialchars($order['thana_name']) ?>,
                                </span>
                                <span class="full-address"><?= htmlspecialchars($order['customer_address']) ?></span>
                            </div>
                            
                            <?php if($is_recently_updated): ?><span class="updated-badge">✨ Updated</span><?php endif; ?>
                        </div></td>
                        <td><?php if($product_names): ?>
                            <div class="product-names-cell">
                                <?php foreach(explode(', ', $product_names) as $p): ?>
                                <span class="product-tag"><?= htmlspecialchars(trim($p)) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?><span style="color:#bbb;font-size:11px;">No products</span><?php endif; ?></td>
                        
                        <td><span class="amount-cell">Tk. <?= $order['total_amount'] ?></span></td>
                        <td>
                            <?php $sc = strtolower($order['status']); ?>
                            <span class="status-badge status-<?= $sc ?>"><?= ucfirst(str_replace('_',' ',$order['status'])) ?></span>
                        </td>
                        <td><div class="date-cell">
                            <span class="date-part"><?= $date_part ?></span>
                            <span class="time-part"><?= $time_part ?></span>
                        </div></td>
                        <td>
                            <div class="action-dropdown">
                                <button class="action-dropdown-btn" onclick="toggleDropdown(event, this)">
                                    <i class="fas fa-cog"></i> <span>Actions</span> <i class="fas fa-chevron-down"></i>
                                </button>
                                <div class="action-dropdown-content">
                                    <a href="/admin/orders/detail.php?id=<?= $order['id'] ?>"><i class="fas fa-eye"></i> View Details</a>
                                    <a href="/admin/orders/invoice.php?id=<?= $order['id'] ?>" target="_blank"><i class="fas fa-file-invoice"></i> Download Invoice</a>
                                    <button onclick="openModal(<?= $order['id'] ?>, '<?= strtolower($order['status']) ?>');"><i class="fas fa-edit"></i> Update Status</button>
                                    <button onclick="confirmDelete(<?= $order['id'] ?>);"><i class="fas fa-trash-alt"></i> Delete Order</button>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if($total_pages > 1): ?>
            <div class="cr-pagination-wrap" id="paginationContainer">
                <div class="cr-pagination-info">
                    Showing <strong><?= $offset + 1 ?></strong>–<strong><?= min($offset + $limit, $total_filtered) ?></strong>
                    of <strong><?= $total_filtered ?></strong> orders
                </div>
                <div class="cr-pagination">
                    <?php if($page > 2): ?>
                        <a href="<?= pageUrl(1) ?>" class="cr-page-btn" title="First"><i class="fas fa-angle-double-left"></i></a>
                    <?php else: ?>
                        <span class="cr-page-btn disabled"><i class="fas fa-angle-double-left"></i></span>
                    <?php endif; ?>

                    <?php if($page > 1): ?>
                        <a href="<?= pageUrl($page - 1) ?>" class="cr-page-btn" title="Previous"><i class="fas fa-angle-left"></i></a>
                    <?php else: ?>
                        <span class="cr-page-btn disabled"><i class="fas fa-angle-left"></i></span>
                    <?php endif; ?>

                    <?php 
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);

                    if($start > 1): 
                    ?>
                        <a href="<?= pageUrl(1) ?>" class="cr-page-btn">1</a>
                        <?php if($start > 2): ?>
                            <span class="cr-page-dots">···</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for($i = $start; $i <= $end; $i++): ?>
                        <?php if($i == $page): ?>
                            <span class="cr-page-btn active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= pageUrl($i) ?>" class="cr-page-btn"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if($end < $total_pages): ?>
                        <?php if($end < $total_pages - 1): ?>
                            <span class="cr-page-dots">···</span>
                        <?php endif; ?>
                        <a href="<?= pageUrl($total_pages) ?>" class="cr-page-btn"><?= $total_pages ?></a>
                    <?php endif; ?>

                    <?php if($page < $total_pages): ?>
                        <a href="<?= pageUrl($page + 1) ?>" class="cr-page-btn" title="Next"><i class="fas fa-angle-right"></i></a>
                    <?php else: ?>
                        <span class="cr-page-btn disabled"><i class="fas fa-angle-right"></i></span>
                    <?php endif; ?>

                    <?php if($page < $total_pages - 1): ?>
                        <a href="<?= pageUrl($total_pages) ?>" class="cr-page-btn" title="Last"><i class="fas fa-angle-double-right"></i></a>
                    <?php else: ?>
                        <span class="cr-page-btn disabled"><i class="fas fa-angle-double-right"></i></span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <div class="empty-state"><i class="fas fa-shopping-cart"></i><p>No orders found</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<!-- Filter Modal -->
<div id="filterModal" class="modal">
    <div class="modal-content filter-modal-content">
        <div class="filter-modal-header">
            <h3><i class="fas fa-filter"></i> Filter Orders & Generate Report</h3>
            <button class="modal-close" onclick="closeFilterModal()">&times;</button>
        </div>
        <div class="filter-row">
            <label class="filter-label" style="align-self:center;margin-right:10px;">Quick Range:</label>
            <div class="quick-presets">
                <?php foreach(['today'=>'Today','yesterday'=>'Yesterday','last7'=>'Last 7 Days','last30'=>'Last 30 Days','thisMonth'=>'This Month','thisYear'=>'This Year'] as $k=>$v): ?>
                <button type="button" onclick="setQuickRange('<?= $k ?>', event)" class="preset-btn"><?= $v ?></button>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="filter-row">
            <div class="filter-col"><label class="filter-label">From Date:</label><input type="date" id="filterFromDate" class="filter-input"></div>
            <div class="filter-col"><label class="filter-label">To Date:</label><input type="date" id="filterToDate" class="filter-input"></div>
        </div>
        <div class="filter-row">
            <div class="filter-col"><label class="filter-label">Status:</label>
                <select id="filterStatus" class="filter-input">
                    <option value="all">All Status</option>
                    <option value="pending">⏳ Pending</option>
                    <option value="processing">⚙️ Processing</option>
                    <option value="shipped">🚚 Shipped</option>
                    <option value="delivered">✅ Delivered</option>
                    <option value="cancelled">❌ Cancelled</option>
                    <option value="no_response">📵 No Response</option>
                </select>
            </div>
            <div class="filter-col"><label class="filter-label">District:</label>
                <select id="filterDistrict" class="filter-input">
                    <option value="">All Districts</option>
                    <?php
                    $dq = $conn->query("SELECT id, name FROM districts ORDER BY name ASC");
                    if($dq) while($d = $dq->fetch_assoc()) echo '<option value="' . (int)$d['id'] . '">' . htmlspecialchars($d['name']) . '</option>';
                    ?>
                </select>
            </div>
        </div>
        <div class="filter-modal-actions">
            <button type="button" onclick="resetFilters()" class="btn-reset"><i class="fas fa-redo"></i> Reset</button>
            <button type="button" onclick="applyFilters()" class="btn-apply"><i class="fas fa-check"></i> Apply Filters</button>
        </div>
    </div>
</div>

<!-- Status Modal -->
<div id="statusModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Update Order Status</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div>
            <input type="hidden" id="order_id">
            <select id="order_status" class="form-select">
                <option value="pending">⏳ Pending</option>
                <option value="processing">⚙️ Processing</option>
                <option value="shipped">🚚 Shipped</option>
                <option value="delivered">✅ Delivered</option>
                <option value="cancelled">❌ Cancelled</option>
                <option value="no_response">📵 No Response</option>
            </select>
            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:15px;">
                <button type="button" id="updateStatusBtn" class="btn-submit" onclick="doUpdateStatus()">
                    <i class="fas fa-check"></i> Update
                </button>
                <button type="button" onclick="closeModal()" class="btn-cancel">Cancel</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content confirm-modal-content">
        <div class="icon-warn"><i class="fas fa-exclamation-triangle"></i></div>
        <h3>Delete Order?</h3>
        <p>This action cannot be undone. The order and all its items will be permanently deleted.</p>
        <div class="confirm-actions">
            <button type="button" class="btn-delete-confirm" id="confirmDeleteBtn" onclick="doDeleteOrder()"><i class="fas fa-trash-alt"></i> Yes, Delete</button>
            <button type="button" onclick="closeDeleteModal()" class="btn-cancel">Cancel</button>
        </div>
    </div>
</div>

<script>
const STATE = {
    lastKnownLatestId: <?= $latest_order_id ?>,
    isRefreshing: false,
    status: '<?= $status_filter ?>' || 'all',
    search: '',
    from: '', to: '', district: '', activePreset: '',
    lastSignature: '',
    currentDateString: '<?= date('Y-m-d') ?>'
};
const BASE = window.location.pathname;
const CURRENT_PAGE = <?= $page ?>;
const HAS_PAGINATION = <?= ($total_pages > 1) ? 'true' : 'false' ?>;

const $ = id => document.getElementById(id);
const esc = t => { if(t == null) return ''; const d = document.createElement('div'); d.textContent = String(t); return d.innerHTML; };
const ucfirst = s => s ? s.charAt(0).toUpperCase() + s.slice(1) : '';
const fmtDate = d => { if(!d) return ''; const p = d.split('-'); const m = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']; return p[2]+' '+m[parseInt(p[1])-1]+' '+p[0]; };

function toast(msg, type='info') {
    const t = document.createElement('div');
    t.className = 'toast toast-' + type;
    const icon = type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';
    t.innerHTML = `<i class="fas ${icon}"></i><span>${msg}</span>`;
    $('toastContainer').appendChild(t);
    setTimeout(() => t.classList.add('show'), 10);
    setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 400); }, 3000);
}

function buildParams(extra = {}) {
    const p = new URLSearchParams({ _t: Date.now(), ...extra });
    if(STATE.status && STATE.status !== 'all') p.append('status', STATE.status);
    if(STATE.search) p.append('search', STATE.search);
    if(STATE.from) p.append('from', STATE.from);
    if(STATE.to) p.append('to', STATE.to);
    if(STATE.district) p.append('district', STATE.district);
    return p;
}

function fetchJSON(params) {
    return fetch(BASE + '?' + params.toString(), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store', credentials: 'same-origin'
    }).then(r => r.json());
}

function rowHTML(o, idx, highlightNew) {
    const sc = (o.status || 'pending').toLowerCase();
    const st = ucfirst((o.status || 'pending').replace('_', ' '));
    const isNew = highlightNew && idx === 0;
    let ptags = '';
    if(o.product_names) {
        ptags = '<div class="product-names-cell">' + o.product_names.split(', ').map(p => `<span class="product-tag">${esc(p.trim())}</span>`).join(' ') + '</div>';
    } else ptags = '<span style="color:#bbb;font-size:11px;">No products</span>';

    let dp = o.created_at || '', tp = '';
    const parts = dp.split(', ');
    if(parts.length > 1) { dp = parts[0]; tp = parts[1]; }

    // ⚡ ঠিকানা (হেডিং ছাড়া)
    let addressHtml = '';
    if (o.district_name || o.thana_name || o.customer_address) {
        addressHtml = `<div class="customer-address-data">
            <span class="district-thana">${esc(o.district_name)} , ${esc(o.thana_name)}</span>
            <span class="full-address">${esc(o.customer_address)}</span>
        </div>`;
    }

    return `<tr class="order-row${isNew ? ' new-order' : ''}" data-order-id="${o.id}">
        <td class="serial-number">${idx+1}</td>
        <td><div class="customer-cell">
            <span class="customer-name">${esc(o.customer_name)}</span>
            <span class="customer-phone"><i class="fas fa-phone"></i> ${esc(o.customer_phone)}</span>
            ${addressHtml}
        </div></td>
        <td>${ptags}</td>
        <td><span class="amount-cell">Tk. ${o.total_amount}</span></td>
        <td><span class="status-badge status-${sc}">${st}</span></td>
        <td><div class="date-cell"><span class="date-part">${esc(dp)}</span>${tp ? `<span class="time-part">${esc(tp)}</span>` : ''}</div></td>
        <td><div class="action-dropdown">
            <button class="action-dropdown-btn" onclick="toggleDropdown(event, this)"><i class="fas fa-cog"></i> <span>Actions</span> <i class="fas fa-chevron-down"></i></button>
            <div class="action-dropdown-content">
                <a href="/admin/orders/detail.php?id=${o.id}"><i class="fas fa-eye"></i> View Details</a>
                <a href="/admin/orders/invoice.php?id=${o.id}" target="_blank"><i class="fas fa-file-invoice"></i> Download Invoice</a>
                <button onclick="openModal(${o.id}, '${sc}');"><i class="fas fa-edit"></i> Update Status</button>
                <button onclick="confirmDelete(${o.id});"><i class="fas fa-trash-alt"></i> Delete Order</button>
            </div>
        </div></td>
    </tr>`;
}

function buildSignature(orders) {
    return orders.map(o => o.id + '|' + o.status).join(',');
}

function updateTable(orders, highlightNew = false) {
    const tbody = $('ordersTableBody');
    if(!tbody) return;

    if(!orders.length) {
        if(STATE.lastSignature !== '__empty__') {
            tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:60px;color:#999;"><i class="fas fa-search" style="font-size:40px;display:block;margin-bottom:15px;color:#ddd;"></i>No orders found</td></tr>';
            STATE.lastSignature = '__empty__';
        }
        return;
    }

    const newSig = buildSignature(orders);

    if(STATE.lastSignature === newSig) {
        if(highlightNew && orders.length) {
            const firstRow = tbody.querySelector('.order-row');
            if(firstRow && !firstRow.classList.contains('new-order')) {
                firstRow.classList.add('new-order');
                setTimeout(() => firstRow.classList.remove('new-order'), 2500);
            }
        }
        return;
    }

    tbody.innerHTML = orders.map((o, i) => rowHTML(o, i, highlightNew)).join('');
    STATE.lastSignature = newSig;
}

function autoRefresh() {
    if(STATE.isRefreshing || document.hidden) return;
    if(CURRENT_PAGE > 1) return;
    if(HAS_PAGINATION && CURRENT_PAGE !== 1) return;

    STATE.isRefreshing = true;
    const params = buildParams({ ajax_latest_orders: 1 });
    if (STATE.status === 'today') {
        params.set('status', 'today');
    }

    fetchJSON(params)
        .then(d => {
            STATE.isRefreshing = false;
            if(!d.success) return;
            
            const todayStr = new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Dhaka' });
            if (STATE.currentDateString !== todayStr) {
                if (STATE.status === 'today') {
                    window.location.reload();
                    return;
                }
                STATE.currentDateString = todayStr;
            }

            const hasNew = d.latest_id && STATE.lastKnownLatestId && d.latest_id !== STATE.lastKnownLatestId;
            updateTable(d.data, hasNew);
            updateStats();
            if(hasNew && !STATE.search) toast('🔔 New order received!', 'success');
            STATE.lastKnownLatestId = d.latest_id || STATE.lastKnownLatestId;
        })
        .catch(() => { STATE.isRefreshing = false; });
}

function updateStats() {
    fetchJSON(new URLSearchParams({ ajax_stats: 1, _t: Date.now() }))
        .then(d => {
            if(!d.success) return;
            const map = { todayOrdersCount:d.today, totalOrdersCount:d.total, pendingOrdersCount:d.pending,
                processingOrdersCount:d.processing, shippedOrdersCount:d.shipped, deliveredOrdersCount:d.delivered,
                cancelledOrdersCount:d.cancelled, noResponseOrdersCount:d.no_response };
            for(const k in map) { const el = $(k); if(el) el.textContent = map[k]; }
        }).catch(()=>{});
}

let searchTimer;
$('liveSearchInput')?.addEventListener('input', function() {
    const v = this.value.trim();
    STATE.search = v;
    $('clearSearchBtn').style.display = v ? 'block' : 'none';
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => runSearch(v), 250);
});
$('liveSearchInput')?.addEventListener('keydown', e => {
    if(e.key === 'Enter') { e.preventDefault(); clearTimeout(searchTimer); runSearch(e.target.value.trim()); }
});

function runSearch(term) {
    fetchJSON(buildParams({ ajax_search: 1 }))
        .then(d => {
            if(!d.success) return;
            updateTable(d.data, false);
            const info = $('searchResultsInfo');
            const filtered = STATE.from || STATE.to || STATE.district || (STATE.status && STATE.status !== 'all');
            const extra = filtered ? ' (filtered)' : '';
            if(info) info.innerHTML = d.total > 0
                ? `<i class="fas fa-search" style="color:var(--primary-darker);margin-right:6px;"></i> Found <strong>${d.total}</strong> order${d.total > 1 ? 's' : ''}${extra}`
                : `<i class="fas fa-search" style="color:var(--primary-darker);margin-right:6px;"></i> No orders found`;
        }).catch(err => console.error(err));
}

function clearSearch() {
    $('liveSearchInput').value = '';
    $('clearSearchBtn').style.display = 'none';
    STATE.search = '';
    STATE.status = 'all';
    STATE.lastSignature = '';
    document.querySelectorAll('.stat-card').forEach(c => c.classList.remove('active'));
    history.pushState({}, '', BASE);
    runSearch('');
}

function filterOrders(status) {
    const t = Date.now();
    window.location.href = BASE + (status && status !== 'all' ? '?status=' + status + '&_t=' + t : '?_t=' + t);
}

function openFilterModal() { $('filterModal').style.display = 'flex'; }
function closeFilterModal() { $('filterModal').style.display = 'none'; }

function setQuickRange(preset, event) {
    const today = new Date();
    const fmt = d => d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0');
    let from = '', to = '';

    if(preset === 'today') { from = to = fmt(today); }
    else if(preset === 'yesterday') { const y = new Date(today); y.setDate(y.getDate()-1); from = to = fmt(y); }
    else if(preset === 'last7') { const s = new Date(today); s.setDate(s.getDate()-6); from = fmt(s); to = fmt(today); }
    else if(preset === 'last30') { const s = new Date(today); s.setDate(s.getDate()-29); from = fmt(s); to = fmt(today); }
    else if(preset === 'thisMonth') { from = today.getFullYear() + '-' + String(today.getMonth()+1).padStart(2,'0') + '-01'; to = fmt(today); }
    else if(preset === 'thisYear') { from = today.getFullYear() + '-01-01'; to = fmt(today); }

    $('filterFromDate').value = from;
    $('filterToDate').value = to;
    STATE.activePreset = preset;
    document.querySelectorAll('.preset-btn').forEach(b => b.classList.remove('active'));
    event?.target?.classList.add('active');
}

function applyFilters() {
    STATE.from = $('filterFromDate').value;
    STATE.to = $('filterToDate').value;
    STATE.district = $('filterDistrict').value;
    const fStatus = $('filterStatus').value;
    STATE.status = (fStatus && fStatus !== 'all') ? fStatus : 'all';
    STATE.lastSignature = '';

    const hasFilter = STATE.from || STATE.to || STATE.district || (STATE.status && STATE.status !== 'all');
    $('filterBtn').classList.toggle('active-filter', !!hasFilter);
    $('filterDot').style.display = hasFilter ? 'block' : 'none';
    document.querySelectorAll('.stat-card').forEach(c => c.classList.remove('active'));
    closeFilterModal();

    fetchJSON(buildParams({ ajax_search: 1 }))
        .then(d => {
            if(!d.success) return;
            updateTable(d.data, false);
            $('searchResultsInfo').innerHTML = `<i class="fas fa-filter" style="color:var(--primary-darker);margin-right:6px;"></i> Filtered: <strong>${d.total}</strong> order${d.total > 1 ? 's' : ''}`;
        });

    fetchFilterStats();
    $('summaryReport').style.display = 'block';
    $('summaryPeriod').textContent = buildPeriod();
    if(hasFilter) toast('Filters applied', 'success');
}

function fetchFilterStats() {
    fetchJSON(buildParams({ ajax_filter_stats: 1 }))
        .then(d => {
            if(!d.success) return;
            $('sumTotalOrders').textContent = d.total;
            $('sumTotalAmount').textContent = d.amount;
            $('sumPending').textContent = d.pending;
            $('sumProcessing').textContent = d.processing;
            $('sumShipped').textContent = d.shipped;
            $('sumDelivered').textContent = d.delivered;
            $('sumCancelled').textContent = d.cancelled;
            $('sumNoResponse').textContent = d.no_response;
        });
}

function buildPeriod() {
    let period = 'All time';
    if(STATE.from && STATE.to) period = STATE.from === STATE.to ? fmtDate(STATE.from) : fmtDate(STATE.from) + ' → ' + fmtDate(STATE.to);
    else if(STATE.from) period = 'From ' + fmtDate(STATE.from);
    else if(STATE.to) period = 'Until ' + fmtDate(STATE.to);
    if(STATE.status && STATE.status !== 'all') period += ' • ' + ucfirst(STATE.status.replace('_', ' '));
    return period;
}

function resetFilters() {
    ['filterFromDate','filterToDate'].forEach(id => $(id).value = '');
    $('filterStatus').value = 'all'; $('filterDistrict').value = '';
    document.querySelectorAll('.preset-btn').forEach(b => b.classList.remove('active'));
    Object.assign(STATE, { from:'', to:'', district:'', activePreset:'', status:'all' });
    STATE.lastSignature = '';
    $('filterBtn').classList.remove('active-filter');
    $('filterDot').style.display = 'none';
    $('summaryReport').style.display = 'none';
    document.querySelectorAll('.stat-card').forEach(c => c.classList.remove('active'));
    closeFilterModal();
    history.pushState({}, '', BASE);
    runSearch('');
    toast('Filters reset', 'info');
}

function downloadReport(format) {
    const p = buildParams({ export: format });
    const url = BASE + '?' + p.toString();
    if(format === 'pdf') window.open(url, '_blank');
    else window.location.href = url;
    const filtered = STATE.from || STATE.to || STATE.district || (STATE.status && STATE.status !== 'all');
    toast(`Downloading ${format.toUpperCase()} (${filtered ? 'filtered' : 'all'} orders)...`, 'info');
}

function openModal(id, status) {
    $('order_id').value = id;
    $('order_status').value = status;
    $('statusModal').style.display = 'flex';
}
function closeModal() { $('statusModal').style.display = 'none'; }

function doUpdateStatus() {
    var orderId = $('order_id').value;
    var newStatus = $('order_status').value;
    var btn = $('updateStatusBtn');

    if(!orderId || !newStatus) return;

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';

    var fd = new FormData();
    fd.append('ajax_update_status', '1');
    fd.append('order_id', orderId);
    fd.append('order_status', newStatus);

    fetch(BASE, {
        method: 'POST',
        body: fd,
        headers: {'X-Requested-With': 'XMLHttpRequest'},
        credentials: 'same-origin'
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check"></i> Update';
        closeModal();

        if(d.success) {
            toast('✓ Status updated to ' + d.status_label, 'success');

            var row = document.querySelector('.order-row[data-order-id="' + orderId + '"]');
            if(row) {
                var badge = row.querySelector('.status-badge');
                if(badge) {
                    badge.className = 'status-badge status-' + d.status;
                    badge.textContent = d.status_label;
                }
                row.style.transition = 'background 0.8s';
                row.style.background = 'rgba(255,184,77,0.15)';
                setTimeout(function() { row.style.background = ''; }, 1200);
                STATE.lastSignature = '';
            }

            updateStats();
            if(STATE.from || STATE.to || STATE.district || (STATE.status && STATE.status !== 'all')) {
                fetchFilterStats();
            }
        } else {
            toast(d.message || 'Update failed', 'error');
        }
    })
    .catch(function(err) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check"></i> Update';
        toast('Network error. Try again.', 'error');
        console.error(err);
    });
}

let pendingDeleteId = null;
function confirmDelete(id) { pendingDeleteId = id; $('deleteModal').style.display = 'flex'; }
function closeDeleteModal() { $('deleteModal').style.display = 'none'; pendingDeleteId = null; }

function doDeleteOrder() {
    if(!pendingDeleteId) return;
    const btn = $('confirmDeleteBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
    const id = pendingDeleteId;

    const fd = new FormData();
    fd.append('ajax_delete_order', '1');
    fd.append('order_id', id);

    fetch(BASE, { method:'POST', body: fd, headers: {'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin' })
        .then(r => r.json())
        .then(d => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-trash-alt"></i> Yes, Delete';
            closeDeleteModal();
            if(d.success) {
                toast('Order deleted successfully!', 'success');
                setTimeout(() => location.reload(), 800);
            } else toast(d.message || 'Delete failed', 'error');
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-trash-alt"></i> Yes, Delete';
            toast('Network error', 'error');
        });
}

function toggleDropdown(event, btn) {
    event.preventDefault(); event.stopPropagation();
    const content = btn.nextElementSibling;
    document.querySelectorAll('.action-dropdown-content.show').forEach(el => { if(el !== content) el.classList.remove('show'); });
    content.classList.toggle('show');
}
document.addEventListener('click', e => {
    if(!e.target.closest('.action-dropdown'))
        document.querySelectorAll('.action-dropdown-content.show').forEach(d => d.classList.remove('show'));
});

window.onclick = e => {
    if(e.target.classList.contains('modal')) { closeModal(); closeDeleteModal(); closeFilterModal(); }
};

if(CURRENT_PAGE === 1) {
    setInterval(autoRefresh, 15000);
    document.addEventListener('visibilitychange', () => { if(!document.hidden) autoRefresh(); });
    window.addEventListener('focus', () => autoRefresh());
    document.addEventListener('DOMContentLoaded', () => {
        setTimeout(autoRefresh, 2000);
    });
}

(function() {
    const main = $('adminMainContent');
    const update = () => {
        const side = $('techSidebar');
        main.classList.toggle('collapsed', side && side.classList.contains('collapsed'));
    };
    window.addEventListener('sidebarStateChange', update);
    window.addEventListener('sidebarToggle', update);
    document.addEventListener('DOMContentLoaded', update);
    setTimeout(update, 100);
})();

document.addEventListener('DOMContentLoaded', () => {
    if(STATE.status && STATE.status !== 'all')
        document.querySelector('.stat-card[data-filter="' + STATE.status + '"]')?.classList.add('active');
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(a => {
            a.style.transition = 'opacity .3s'; a.style.opacity = '0';
            setTimeout(() => a.remove(), 300);
        });
    }, 4000);
});
</script>
</body>
</html>