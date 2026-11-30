<?php
// =============================================
// TECH PINIK - ADMIN DASHBOARD (Light Theme)
// =============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD MAIN CONFIG =====
require_once __DIR__ . '/../config/config.php';

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// ===== GET DATABASE CONNECTION =====
$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';

// ===== HELPER FUNCTION: SAFE COUNT =====
function safeCount($conn, $table) {
    $check = $conn->query("SHOW TABLES LIKE '$table'");
    if ($check && $check->num_rows > 0) {
        $result = $conn->query("SELECT COUNT(*) as total FROM $table");
        return $result ? $result->fetch_assoc()['total'] : 0;
    }
    return 0;
}

function safeSum($conn, $table, $column, $condition = '') {
    $check = $conn->query("SHOW TABLES LIKE '$table'");
    if ($check && $check->num_rows > 0) {
        $sql = "SELECT SUM($column) as total FROM $table $condition";
        $result = $conn->query($sql);
        return $result ? ($result->fetch_assoc()['total'] ?? 0) : 0;
    }
    return 0;
}

// ===== STATISTICS (SAFE) =====
$total_products = safeCount($conn, 'products');
$total_orders = safeCount($conn, 'orders');
$total_customers = safeCount($conn, 'users');
$total_revenue = safeSum($conn, 'orders', 'total_amount', "WHERE status != 'cancelled'");

// ===== ORDER STATUS COUNTS =====
$check_orders = $conn->query("SHOW TABLES LIKE 'orders'");
$pending_orders = 0;
$processing_orders = 0;
$shipped_orders = 0;
$delivered_orders = 0;
$cancelled_orders = 0;
$no_response_orders = 0;

if ($check_orders && $check_orders->num_rows > 0) {
    $pending = $conn->query("SELECT COUNT(*) as total FROM orders WHERE status = 'pending' OR status = 'Pending'");
    $pending_orders = $pending ? $pending->fetch_assoc()['total'] : 0;
    
    $processing = $conn->query("SELECT COUNT(*) as total FROM orders WHERE status = 'processing' OR status = 'Processing'");
    $processing_orders = $processing ? $processing->fetch_assoc()['total'] : 0;
    
    $shipped = $conn->query("SELECT COUNT(*) as total FROM orders WHERE status = 'shipped' OR status = 'Shipped'");
    $shipped_orders = $shipped ? $shipped->fetch_assoc()['total'] : 0;
    
    $delivered = $conn->query("SELECT COUNT(*) as total FROM orders WHERE status = 'delivered' OR status = 'Delivered'");
    $delivered_orders = $delivered ? $delivered->fetch_assoc()['total'] : 0;
    
    $cancelled = $conn->query("SELECT COUNT(*) as total FROM orders WHERE status = 'cancelled' OR status = 'Cancelled'");
    $cancelled_orders = $cancelled ? $cancelled->fetch_assoc()['total'] : 0;
    
    $no_response = $conn->query("SELECT COUNT(*) as total FROM orders WHERE status = 'no_response' OR status = 'No Response'");
    $no_response_orders = $no_response ? $no_response->fetch_assoc()['total'] : 0;
}

// ===== RECENT ORDERS (SAFE) =====
$recent_orders = null;
if ($check_orders && $check_orders->num_rows > 0) {
    $recent_orders = $conn->query("SELECT * FROM orders ORDER BY id DESC LIMIT 10");
}

date_default_timezone_set('Asia/Dhaka');

// ===== SITE_URL for links =====
$site_url = defined('SITE_URL') ? SITE_URL : '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Dashboard - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #f8fafc 0%, #eef2f7 50%, #e8edf3 100%);
            background-attachment: fixed;
            color: #1e293b;
        }
        
        /* ===== MAIN CONTENT ===== */
        .main-content { 
            margin-top: 70px; 
            margin-left: 260px;
            padding: 24px 28px;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .main-content.collapsed { margin-left: 70px; }

        /* ============================================================ */
        /* ===== STATS WRAPPER ===== */
        /* ============================================================ */
        .stats-wrapper {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 14px;
        }

        .stat-card {
            flex: 0 0 calc(20% - 14px);
            border-radius: 18px;
            padding: 18px 20px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            cursor: default;
            min-height: 88px;
            background: #ffffff;
            border: 1px solid #e8ecf1;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        /* ===== উপরের রঙিন বর্ডার ===== */
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            border-radius: 18px 18px 0 0;
            transition: all 0.3s ease;
        }

        .stat-card:hover::before {
            height: 5px;
        }

        .stat-card::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -30%;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            pointer-events: none;
            opacity: 0.5;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.08);
            border-color: transparent;
        }

        .stat-card:hover .stat-icon {
            transform: scale(1.08);
        }

        .stat-info h3 {
            font-size: 26px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.1;
            letter-spacing: -0.5px;
        }

        .stat-info p {
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
            margin: 4px 0 0 0;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .stat-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            flex-shrink: 0;
        }

        .stat-icon i {
            font-size: 20px;
            color: #fff;
        }

        /* ============================================================ */
        /* ===== ১০টি কার্ডের ১০টি আলাদা রঙ ===== */
        /* ============================================================ */

        .stat-card.card-products::before { background: linear-gradient(90deg, #3b82f6, #60a5fa); }
        .stat-card.card-products::after { background: radial-gradient(circle, rgba(59, 130, 246, 0.08), transparent 70%); }
        .stat-card.card-products .stat-icon { background: linear-gradient(135deg, #3b82f6, #2563eb); }
        .stat-card.card-products:hover { border-color: rgba(59, 130, 246, 0.3); }

        .stat-card.card-orders::before { background: linear-gradient(90deg, #10b981, #34d399); }
        .stat-card.card-orders::after { background: radial-gradient(circle, rgba(16, 185, 129, 0.08), transparent 70%); }
        .stat-card.card-orders .stat-icon { background: linear-gradient(135deg, #10b981, #059669); }
        .stat-card.card-orders:hover { border-color: rgba(16, 185, 129, 0.3); }

        .stat-card.card-customers::before { background: linear-gradient(90deg, #8b5cf6, #a78bfa); }
        .stat-card.card-customers::after { background: radial-gradient(circle, rgba(139, 92, 246, 0.08), transparent 70%); }
        .stat-card.card-customers .stat-icon { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }
        .stat-card.card-customers:hover { border-color: rgba(139, 92, 246, 0.3); }

        .stat-card.card-revenue::before { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
        .stat-card.card-revenue::after { background: radial-gradient(circle, rgba(245, 158, 11, 0.08), transparent 70%); }
        .stat-card.card-revenue .stat-icon { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .stat-card.card-revenue:hover { border-color: rgba(245, 158, 11, 0.3); }

        .stat-card.card-pending::before { background: linear-gradient(90deg, #ef4444, #f87171); }
        .stat-card.card-pending::after { background: radial-gradient(circle, rgba(239, 68, 68, 0.08), transparent 70%); }
        .stat-card.card-pending .stat-icon { background: linear-gradient(135deg, #ef4444, #dc2626); }
        .stat-card.card-pending:hover { border-color: rgba(239, 68, 68, 0.3); }

        .stat-card.card-processing::before { background: linear-gradient(90deg, #06b6d4, #22d3ee); }
        .stat-card.card-processing::after { background: radial-gradient(circle, rgba(6, 182, 212, 0.08), transparent 70%); }
        .stat-card.card-processing .stat-icon { background: linear-gradient(135deg, #06b6d4, #0891b2); }
        .stat-card.card-processing:hover { border-color: rgba(6, 182, 212, 0.3); }

        .stat-card.card-shipped::before { background: linear-gradient(90deg, #14b8a6, #2dd4bf); }
        .stat-card.card-shipped::after { background: radial-gradient(circle, rgba(20, 184, 166, 0.08), transparent 70%); }
        .stat-card.card-shipped .stat-icon { background: linear-gradient(135deg, #14b8a6, #0d9488); }
        .stat-card.card-shipped:hover { border-color: rgba(20, 184, 166, 0.3); }

        .stat-card.card-delivered::before { background: linear-gradient(90deg, #22c55e, #4ade80); }
        .stat-card.card-delivered::after { background: radial-gradient(circle, rgba(34, 197, 94, 0.08), transparent 70%); }
        .stat-card.card-delivered .stat-icon { background: linear-gradient(135deg, #22c55e, #16a34a); }
        .stat-card.card-delivered:hover { border-color: rgba(34, 197, 94, 0.3); }

        .stat-card.card-cancelled::before { background: linear-gradient(90deg, #f97316, #fb923c); }
        .stat-card.card-cancelled::after { background: radial-gradient(circle, rgba(249, 115, 22, 0.08), transparent 70%); }
        .stat-card.card-cancelled .stat-icon { background: linear-gradient(135deg, #f97316, #ea580c); }
        .stat-card.card-cancelled:hover { border-color: rgba(249, 115, 22, 0.3); }

        .stat-card.card-no-response::before { background: linear-gradient(90deg, #ec4899, #f472b6); }
        .stat-card.card-no-response::after { background: radial-gradient(circle, rgba(236, 72, 153, 0.08), transparent 70%); }
        .stat-card.card-no-response .stat-icon { background: linear-gradient(135deg, #ec4899, #db2777); }
        .stat-card.card-no-response:hover { border-color: rgba(236, 72, 153, 0.3); }

        /* ============================================================ */
        /* ===== RECENT ORDERS CARD ===== */
        /* ============================================================ */
        .orders-card {
            background: #ffffff;
            border-radius: 18px;
            padding: 0;
            margin-top: 14px;
            margin-bottom: 28px;
            border: 1px solid #e8ecf1;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .orders-card:hover {
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.06);
        }

        .orders-card-header {
            padding: 16px 22px;
            background: linear-gradient(90deg, #fafbfc, #f8fafc);
            border-bottom: 1px solid #e8ecf1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .orders-card-header .left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .orders-card-header .left .header-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: linear-gradient(135deg, #f59e0b, #d97706);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 15px;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.25);
        }

        .orders-card-header .left h3 {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
        }

        .orders-card-header .left .badge-count {
            background: rgba(245, 158, 11, 0.12);
            color: #d97706;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 12px;
            border-radius: 20px;
        }

        .orders-card-header .view-all {
            color: #64748b;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: 0.3s;
            padding: 7px 16px;
            border-radius: 20px;
            border: 1px solid #e8ecf1;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ffffff;
        }

        .orders-card-header .view-all:hover {
            color: #ffffff;
            border-color: #3b82f6;
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.25);
        }

        .orders-card-header .view-all i {
            font-size: 10px;
        }

        /* ===== TABLE ===== */
        .table-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            padding: 2px 0;
        }

        .orders-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 680px;
        }

        .orders-table th {
            padding: 14px 20px;
            text-align: left;
            font-weight: 700;
            font-size: 10px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            border-bottom: 2px solid #f1f5f9;
            background: #fafbfc;
        }

        .orders-table td {
            padding: 14px 20px;
            text-align: left;
            font-size: 13px;
            border-bottom: 1px solid #f1f5f9;
            color: #475569;
        }

        .orders-table tr:last-child td {
            border-bottom: none;
        }

        .orders-table tr:hover td {
            background: #f8fafc;
        }

        .orders-table .order-id {
            font-weight: 700;
            color: #3b82f6;
            font-size: 12px;
        }

        .orders-table .customer-name {
            font-weight: 600;
            color: #0f172a;
        }

        .orders-table .amount {
            font-weight: 700;
            color: #f59e0b;
        }

        .status-badge {
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            display: inline-block;
            letter-spacing: 0.2px;
        }

        .status-pending { background: #fef3c7; color: #b45309; }
        .status-processing { background: #dbeafe; color: #1d4ed8; }
        .status-shipped { background: #cffafe; color: #0e7490; }
        .status-delivered { background: #dcfce7; color: #15803d; }
        .status-cancelled { background: #fee2e2; color: #b91c1c; }
        .status-no_response { background: #fce7f3; color: #be185d; }

        .view-btn {
            background: #f1f5f9;
            color: #475569;
            padding: 5px 14px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: 1px solid transparent;
        }

        .view-btn:hover {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: #ffffff;
            border-color: #f59e0b;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.25);
        }

        .view-btn i {
            font-size: 10px;
        }

        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #94a3b8;
        }

        .empty-state i {
            font-size: 42px;
            margin-bottom: 12px;
            color: #cbd5e1;
            display: block;
        }

        .empty-state p {
            font-size: 14px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 4px;
        }

        .empty-state small {
            color: #94a3b8;
            font-size: 12px;
        }

        /* ===== SCROLLBAR ===== */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* ============================================================ */
        /* ===== RESPONSIVE ===== */
        /* ============================================================ */
        
        @media (max-width: 1200px) {
            .stat-card { flex: 0 0 calc(33.33% - 14px); }
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0 !important; padding: 16px; }
            .stat-card { flex: 0 0 calc(33.33% - 14px); }
        }

        @media (max-width: 768px) {
            .stat-card { 
                flex: 0 0 calc(50% - 14px); 
                padding: 14px 16px; 
                min-height: 76px; 
                border-radius: 14px; 
            }
            .stat-info h3 { font-size: 22px; }
            .stat-icon { width: 38px; height: 38px; border-radius: 10px; }
            .stat-icon i { font-size: 16px; }
            .orders-card-header { 
                padding: 12px 16px; 
                flex-direction: column; 
                align-items: flex-start; 
            }
            .orders-card-header .view-all {
                align-self: flex-end;
            }
            .stats-wrapper { gap: 10px; margin-bottom: 10px; }
        }

        @media (max-width: 480px) {
            .main-content { padding: 12px; margin-top: 60px; }
            .stat-card { 
                flex: 0 0 calc(50% - 8px); 
                padding: 12px 14px; 
                min-height: 68px; 
                border-radius: 12px; 
            }
            .stat-info h3 { font-size: 18px; }
            .stat-icon { 
                width: 32px; 
                height: 32px; 
                border-radius: 8px; 
            }
            .stat-icon i { font-size: 13px; }
            .stat-info p { font-size: 9px; }
            .stats-wrapper { gap: 8px; margin-bottom: 8px; }
            .orders-card-header .left h3 { font-size: 14px; }
            .orders-card-header .left .header-icon { 
                width: 30px; 
                height: 30px; 
                font-size: 12px; 
            }
            .orders-table th, .orders-table td { 
                padding: 10px 12px; 
                font-size: 11px; 
            }
            .orders-table { min-width: 520px; }
            .status-badge { padding: 4px 10px; font-size: 10px; }
            .view-btn { padding: 4px 10px; font-size: 10px; }
        }

        @media (max-width: 380px) {
            .stat-card { 
                flex: 0 0 calc(50% - 6px); 
                padding: 10px 12px; 
                min-height: 60px; 
                border-radius: 10px; 
            }
            .stat-info h3 { font-size: 16px; }
            .stat-icon { 
                width: 28px; 
                height: 28px; 
                border-radius: 7px; 
            }
            .stat-icon i { font-size: 11px; }
            .stat-info p { font-size: 8px; }
            .stats-wrapper { gap: 6px; margin-bottom: 6px; }
        }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/topbar.php'; ?>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content" id="adminMainContent">
    
    <!-- ===== ১০টি কার্ড একসাথে ===== -->
    <div class="stats-wrapper">
        <!-- 1. Products -->
        <div class="stat-card card-products">
            <div class="stat-info">
                <h3><?php echo $total_products; ?></h3>
                <p>Total Products</p>
            </div>
            <div class="stat-icon"><i class="fas fa-box"></i></div>
        </div>
        
        <!-- 2. Orders -->
        <div class="stat-card card-orders">
            <div class="stat-info">
                <h3><?php echo $total_orders; ?></h3>
                <p>Total Orders</p>
            </div>
            <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
        </div>
        
        <!-- 3. Customers -->
        <div class="stat-card card-customers">
            <div class="stat-info">
                <h3><?php echo $total_customers; ?></h3>
                <p>Total Customers</p>
            </div>
            <div class="stat-icon"><i class="fas fa-users"></i></div>
        </div>
        
        <!-- 4. Revenue -->
        <div class="stat-card card-revenue">
            <div class="stat-info">
                <h3>৳<?php echo number_format($total_revenue, 2); ?></h3>
                <p>Total Revenue</p>
            </div>
            <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
        </div>
        
        <!-- 5. Pending -->
        <div class="stat-card card-pending">
            <div class="stat-info">
                <h3><?php echo $pending_orders; ?></h3>
                <p>Pending Orders</p>
            </div>
            <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
        </div>
        
        <!-- 6. Processing -->
        <div class="stat-card card-processing">
            <div class="stat-info">
                <h3><?php echo $processing_orders; ?></h3>
                <p>Processing</p>
            </div>
            <div class="stat-icon"><i class="fas fa-spinner"></i></div>
        </div>
        
        <!-- 7. Shipped -->
        <div class="stat-card card-shipped">
            <div class="stat-info">
                <h3><?php echo $shipped_orders; ?></h3>
                <p>Shipped</p>
            </div>
            <div class="stat-icon"><i class="fas fa-shipping-fast"></i></div>
        </div>
        
        <!-- 8. Delivered -->
        <div class="stat-card card-delivered">
            <div class="stat-info">
                <h3><?php echo $delivered_orders; ?></h3>
                <p>Delivered</p>
            </div>
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        </div>
        
        <!-- 9. Cancelled -->
        <div class="stat-card card-cancelled">
            <div class="stat-info">
                <h3><?php echo $cancelled_orders; ?></h3>
                <p>Cancelled</p>
            </div>
            <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
        </div>
        
        <!-- 10. No Response -->
        <div class="stat-card card-no-response">
            <div class="stat-info">
                <h3><?php echo $no_response_orders; ?></h3>
                <p>No Response</p>
            </div>
            <div class="stat-icon"><i class="fas fa-phone-slash"></i></div>
        </div>
    </div>

    <!-- ===== RECENT ORDERS ===== -->
    <div class="orders-card">
        <div class="orders-card-header">
            <div class="left">
                <div class="header-icon"><i class="fas fa-receipt"></i></div>
                <h3>Recent Orders</h3>
                <span class="badge-count"><?php echo $total_orders; ?> Total</span>
            </div>
            <a href="<?php echo SITE_URL; ?>admin/orders" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="table-wrapper">
            <?php if ($recent_orders && $recent_orders->num_rows > 0): ?>
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $sl = 1; while ($order = $recent_orders->fetch_assoc()): 
                        $status_class = 'status-' . strtolower($order['status'] ?? 'pending');
                        $order_id = $order['id'];
                    ?>
                    <tr>
                        <td><span style="font-weight:700; color:#3b82f6;"><?php echo $sl++; ?></span></td>
                        <td><span class="order-id">#<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></span></td>
                        <td><span class="customer-name"><?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?></span></td>
                        <td><span class="amount">৳<?php echo number_format($order['total_amount'], 2); ?></span></td>
                        <td><span class="status-badge <?php echo $status_class; ?>"><?php echo ucfirst($order['status'] ?? 'Pending'); ?></span></td>
                        <td style="color:#94a3b8;"><?php echo date('d M Y', strtotime($order['created_at'] ?? date('Y-m-d'))); ?></td>
                        <td>
                            <a href="<?php echo SITE_URL; ?>admin/orders/detail?id=<?php echo $order_id; ?>" class="view-btn">
                                <i class="fas fa-eye"></i> View
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-shopping-cart"></i>
                <p>No orders found</p>
                <small>Orders will appear here once you start selling.</small>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>