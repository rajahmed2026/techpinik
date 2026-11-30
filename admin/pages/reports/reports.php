<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

if(!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$db_host = "localhost";
$db_user = "youthits_techpinik";
$db_pass = "Rajahmed@2017";
$db_name = "youthits_techpinik";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$site_url = 'https://youthitsolution.com';

function getUniqueVisitorCount() {
    $counter_file = __DIR__ . '/../data/visitor_counter.json';
    $today_date = date('Y-m-d');
    $visitor_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $data_dir = dirname($counter_file);
    if (!file_exists($data_dir)) { mkdir($data_dir, 0777, true); }
    if (!file_exists($counter_file)) {
        $default_data = ['total_unique_ips' => [], 'daily_unique_ips' => [], 'today' => 0, 'total' => 0, 'last_date' => ''];
        file_put_contents($counter_file, json_encode($default_data));
    }
    $data = json_decode(file_get_contents($counter_file), true);
    if ($data['last_date'] != $today_date) {
        $data['daily_unique_ips'] = [];
        $data['today'] = 0;
        $data['last_date'] = $today_date;
    }
    if (!isset($_SESSION['admin_id']) && !in_array($visitor_ip, $data['daily_unique_ips'])) {
        $data['daily_unique_ips'][] = $visitor_ip;
        $data['today']++;
        if (!in_array($visitor_ip, $data['total_unique_ips'])) {
            $data['total_unique_ips'][] = $visitor_ip;
            $data['total']++;
        }
    }
    file_put_contents($counter_file, json_encode($data));
    return ['today' => $data['today'], 'total' => $data['total']];
}

$total_products = 0; $prod = $conn->query("SELECT COUNT(*) as total FROM products"); if($prod) { $total_products = $prod->fetch_assoc()['total']; }
$total_orders = 0; $ord = $conn->query("SELECT COUNT(*) as total FROM orders"); if($ord) { $total_orders = $ord->fetch_assoc()['total']; }
$total_customers = 0; $cust = $conn->query("SELECT COUNT(*) as total FROM users WHERE role='user' OR role IS NULL"); if($cust) { $total_customers = $cust->fetch_assoc()['total']; }
$visitor = getUniqueVisitorCount();
$today_visitor = $visitor['today'];
$total_visitor = $visitor['total'];

// Monthly sales data for current year
$monthly_sales = [];
for($i=1; $i<=12; $i++) {
    $monthly_sales[$i] = 0;
}
$sales_query = $conn->query("SELECT MONTH(created_at) as month, SUM(total_amount) as total FROM orders WHERE YEAR(created_at) = YEAR(NOW()) AND status != 'cancelled' GROUP BY MONTH(created_at)");
if($sales_query) {
    while($row = $sales_query->fetch_assoc()) {
        $monthly_sales[$row['month']] = $row['total'];
    }
}

// Top selling products
$top_products = [];
$top_query = $conn->query("SELECT p.name, COUNT(oi.product_id) as sales_count FROM order_items oi JOIN products p ON oi.product_id = p.id GROUP BY oi.product_id ORDER BY sales_count DESC LIMIT 5");
if($top_query) {
    while($row = $top_query->fetch_assoc()) {
        $top_products[] = $row;
    }
}

// Recent orders count by status
$status_counts = [];
$statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
foreach($statuses as $status) {
    $cnt = $conn->query("SELECT COUNT(*) as total FROM orders WHERE status = '$status'");
    $status_counts[$status] = $cnt ? $cnt->fetch_assoc()['total'] : 0;
}

$total_revenue = 0;
$rev = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status != 'cancelled'");
if($rev) { $total_revenue = $rev->fetch_assoc()['total'] ?? 0; }

$avg_order_value = $total_orders > 0 ? $total_revenue / $total_orders : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - TechPinik Admin</title>
    <link rel="icon" href="/assets/images/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f0f2f5; }
        .topbar { position: fixed; top: 0; right: 0; left: 260px; background: white; padding: 10px 25px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); z-index: 999; transition: left 0.3s; }
        .topbar.collapsed { left: 70px; }
        .topbar-stats { display: flex; gap: 15px; }
        .stat-badge { background: #f1f5f9; padding: 5px 15px; border-radius: 30px; display: flex; align-items: center; gap: 8px; font-size: 13px; }
        .stat-badge i { color: #e74c3c; }
        .visit-btn { background: #e74c3c; color: white; padding: 5px 20px; border-radius: 30px; text-decoration: none; font-size: 13px; }
        .profile-area { position: relative; cursor: pointer; }
        .profile-btn { display: flex; align-items: center; gap: 8px; background: #f1f5f9; padding: 4px 12px; border-radius: 30px; }
        .profile-avatar { width: 32px; height: 32px; background: #e74c3c; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; }
        .dropdown-menu { position: absolute; top: 100%; right: 0; background: white; border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); min-width: 150px; margin-top: 10px; display: none; z-index: 100; }
        .profile-area:hover .dropdown-menu { display: block; }
        .dropdown-menu a { display: block; padding: 8px 15px; color: #333; text-decoration: none; border-bottom: 1px solid #eee; font-size: 13px; }
        .dropdown-menu a:hover { background: #fef2f2; color: #e74c3c; }
        .main-content { margin-top: 70px; margin-left: 260px; padding: 25px; transition: margin-left 0.3s; }
        .main-content.collapsed { margin-left: 70px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 25px; }
        .stat-card { background: white; border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .stat-info h3 { font-size: 28px; color: #1f0554; }
        .stat-info p { color: #666; font-size: 13px; }
        .stat-icon { width: 50px; height: 50px; background: #1f055410; border-radius: 12px; display: flex; align-items: center; justify-content: center; }
        .stat-icon i { font-size: 24px; color: #1f0554; }
        .card { background: white; border-radius: 12px; padding: 20px; margin-bottom: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .card h3 { font-size: 16px; color: #1f0554; margin-bottom: 15px; padding-bottom: 8px; border-bottom: 2px solid #e74c3c; display: inline-block; }
        .chart-container { display: flex; align-items: flex-end; justify-content: space-around; height: 200px; margin-top: 20px; }
        .chart-bar { flex: 1; text-align: center; margin: 0 5px; }
        .bar { background: #e74c3c; width: 100%; min-height: 2px; border-radius: 4px; transition: height 0.3s; }
        .bar-label { margin-top: 10px; font-size: 11px; color: #666; }
        .bar-value { font-size: 10px; font-weight: bold; color: #1f0554; margin-bottom: 5px; }
        .status-list { display: flex; gap: 15px; flex-wrap: wrap; margin-top: 15px; }
        .status-item { flex: 1; text-align: center; padding: 10px; border-radius: 8px; background: #f8f9fa; }
        .status-count { font-size: 24px; font-weight: bold; }
        .status-label { font-size: 12px; color: #666; }
        @media (max-width: 992px) {
            .topbar { left: 0 !important; }
            .main-content { margin-left: 0 !important; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 576px) {
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="topbar" id="adminTopbar">
    <div class="topbar-stats">
        <div class="stat-badge"><i class="fas fa-chart-line"></i> Today: <strong><?php echo $today_visitor; ?></strong></div>
        <div class="stat-badge"><i class="fas fa-users"></i> Total: <strong><?php echo number_format($total_visitor); ?></strong></div>
        <div class="stat-badge"><i class="fas fa-chart-line"></i> Reports</div>
    </div>
    <a href="<?php echo $site_url; ?>/index.php" target="_blank" class="visit-btn"><i class="fas fa-globe"></i> Visit Site</a>
    <div class="profile-area">
        <div class="profile-btn">
            <div class="profile-avatar"><?php echo strtoupper(substr($admin_name, 0, 1)); ?></div>
            <span><?php echo htmlspecialchars($admin_name); ?></span>
            <i class="fas fa-chevron-down"></i>
        </div>
        <div class="dropdown-menu">
            <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
            <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</div>

<div class="main-content" id="adminMainContent">
    <!-- Stats Row -->
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-info"><h3>৳<?php echo number_format($total_revenue, 2); ?></h3><p>Total Revenue</p></div><div class="stat-icon"><i class="fas fa-dollar-sign"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3><?php echo $total_orders; ?></h3><p>Total Orders</p></div><div class="stat-icon"><i class="fas fa-shopping-cart"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>৳<?php echo number_format($avg_order_value, 2); ?></h3><p>Avg Order Value</p></div><div class="stat-icon"><i class="fas fa-chart-line"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3><?php echo $total_customers; ?></h3><p>Total Customers</p></div><div class="stat-icon"><i class="fas fa-users"></i></div></div>
    </div>

    <!-- Monthly Sales Chart -->
    <div class="card">
        <h3><i class="fas fa-chart-bar"></i> Monthly Sales (<?php echo date('Y'); ?>)</h3>
        <div class="chart-container">
            <?php 
            $max_sales = max($monthly_sales);
            $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            for($i=1; $i<=12; $i++):
                $height = $max_sales > 0 ? ($monthly_sales[$i] / $max_sales) * 150 : 0;
            ?>
            <div class="chart-bar">
                <div class="bar-value">৳<?php echo number_format($monthly_sales[$i]); ?></div>
                <div class="bar" style="height: <?php echo $height; ?>px; background: #e74c3c;"></div>
                <div class="bar-label"><?php echo $months[$i-1]; ?></div>
            </div>
            <?php endfor; ?>
        </div>
    </div>

    <!-- Order Status Distribution -->
    <div class="card">
        <h3><i class="fas fa-chart-pie"></i> Order Status Distribution</h3>
        <div class="status-list">
            <?php foreach($statuses as $status): ?>
            <div class="status-item">
                <div class="status-count"><?php echo $status_counts[$status]; ?></div>
                <div class="status-label"><?php echo ucfirst($status); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Top Selling Products -->
    <div class="card">
        <h3><i class="fas fa-trophy"></i> Top Selling Products</h3>
        <?php if(count($top_products) > 0): ?>
        <div class="status-list">
            <?php foreach($top_products as $product): ?>
            <div class="status-item">
                <div class="status-count"><?php echo $product['sales_count']; ?></div>
                <div class="status-label"><?php echo htmlspecialchars(substr($product['name'], 0, 30)); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div style="text-align:center; padding:40px; color:#999;">No sales data available</div>
        <?php endif; ?>
    </div>
</div>

<script>
(function() {
    var topbar = document.getElementById('adminTopbar');
    var mainContent = document.getElementById('adminMainContent');
    function updateLayout() {
        var sidebar = document.getElementById('techSidebar');
        if(sidebar) {
            if(sidebar.classList.contains('collapsed')) {
                if(topbar) topbar.classList.add('collapsed');
                if(mainContent) mainContent.classList.add('collapsed');
            } else {
                if(topbar) topbar.classList.remove('collapsed');
                if(mainContent) mainContent.classList.remove('collapsed');
            }
        }
    }
    window.addEventListener('sidebarStateChange', updateLayout);
    document.addEventListener('DOMContentLoaded', updateLayout);
})();
</script>
</body>
</html>