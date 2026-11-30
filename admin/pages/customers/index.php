<?php
// =============================================
// admin/pages/customers/index.php
// Customer List Page
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
$config_path = __DIR__ . '/../../../config/config.php';
if (file_exists($config_path)) {
    require_once $config_path;
} else {
    die('Config file not found at: ' . $config_path);
}

// ===== SESSION CHECK =====
if (session_status() === PHP_SESSION_NONE) {
    session_name('TECHPINIK_SESSION');
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header('Location: /admin/login.php');
    exit;
}

// ===== GET DATABASE CONNECTION =====
if (!function_exists('getDB')) {
    die('getDB() function not found in config.php');
}
$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$site_url = defined('SITE_URL') ? SITE_URL : 'https://techpinik.com';

// ===== VISITOR COUNT HELPER =====
if (!function_exists('getUniqueVisitorCount')) {
    function getUniqueVisitorCount() {
        $counter_file = __DIR__ . '/../../../data/visitor_counter.json';
        $today_date = date('Y-m-d');
        $visitor_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $data_dir = dirname($counter_file);
        if (!file_exists($data_dir)) { mkdir($data_dir, 0777, true); }
        if (!file_exists($counter_file)) {
            $default_data = ['total_unique_ips' => [], 'daily_unique_ips' => [], 'today' => 0, 'total' => 0, 'last_date' => ''];
            file_put_contents($counter_file, json_encode($default_data));
        }
        $data = json_decode(file_get_contents($counter_file), true);
        if (!is_array($data)) {
            $data = ['total_unique_ips' => [], 'daily_unique_ips' => [], 'today' => 0, 'total' => 0, 'last_date' => ''];
        }
        if (($data['last_date'] ?? '') != $today_date) {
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
}

// ===== GET COUNTS =====
$total_products = 0;
$prod = $conn->query("SELECT COUNT(*) as total FROM products");
if($prod) { $total_products = $prod->fetch_assoc()['total']; }

$total_orders = 0;
$ord = $conn->query("SELECT COUNT(*) as total FROM orders");
if($ord) { $total_orders = $ord->fetch_assoc()['total']; }

$total_customers = 0;
$cust = $conn->query("SELECT COUNT(*) as total FROM users WHERE role='user' OR role IS NULL");
if($cust) { $total_customers = $cust->fetch_assoc()['total']; }

$visitor = getUniqueVisitorCount();
$today_visitor = $visitor['today'];
$total_visitor = $visitor['total'];

// ===== SEARCH + PAGINATION =====
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$where = "WHERE (role='user' OR role IS NULL)";
if(!empty($search)) {
    $s = $conn->real_escape_string($search);
    $where .= " AND (name LIKE '%$s%' OR email LIKE '%$s%' OR phone LIKE '%$s%')";
}

// Total count
$total_q = $conn->query("SELECT COUNT(*) as total FROM users $where");
$total_filtered = $total_q ? $total_q->fetch_assoc()['total'] : 0;
$total_pages = max(1, ceil($total_filtered / $limit));

// Fetch customers
$customers_result = $conn->query("SELECT * FROM users $where ORDER BY id DESC LIMIT $offset, $limit");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="shortcut icon" href="/favicon.ico">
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
            min-height: 100vh;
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
            min-height: 100vh;
        }
        .main-content.collapsed { margin-left: 70px; }

        .card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border-radius: 28px;
            padding: 25px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .card-header h3 {
            font-size: 20px;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }
        .card-header h3 i { color: #ffd166; }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 22px;
        }
        .stat-mini {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 14px;
            padding: 14px 18px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: 0.3s;
        }
        .stat-mini:hover {
            background: rgba(255, 255, 255, 0.12);
            transform: translateY(-2px);
            border-color: rgba(255, 209, 102, 0.3);
        }
        .stat-mini .icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }
        .stat-mini .icon.purple { background: linear-gradient(135deg, #9d4edd, #6a4c93); color: #fff; }
        .stat-mini .icon.green { background: linear-gradient(135deg, #28a745, #1e7e34); color: #fff; }
        .stat-mini .icon.blue { background: linear-gradient(135deg, #17a2b8, #138496); color: #fff; }
        .stat-mini .icon.yellow { background: linear-gradient(135deg, #ffd166, #f0a500); color: #1a1a2e; }
        .stat-mini .info h4 { color: #fff; font-size: 18px; font-weight: 800; line-height: 1; margin-bottom: 3px; }
        .stat-mini .info p { color: rgba(255,255,255,0.5); font-size: 10px; text-transform: uppercase; letter-spacing: 0.4px; font-weight: 600; }

        .filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .search-form {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .search-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .search-wrapper input {
            padding: 11px 16px 11px 42px;
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 50px;
            background: rgba(255,255,255,0.08);
            color: #fff;
            font-size: 13px;
            font-family: inherit;
            outline: none;
            transition: 0.3s;
            width: 280px;
            height: 44px;
        }
        .search-wrapper input::placeholder { color: rgba(255,255,255,0.4); }
        .search-wrapper input:focus {
            border-color: #ffd166;
            background: rgba(255,255,255,0.12);
            box-shadow: 0 0 0 4px rgba(255,209,102,0.1);
        }
        .search-wrapper .search-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255,255,255,0.4);
            font-size: 13px;
            pointer-events: none;
        }
        .btn-search {
            background: linear-gradient(135deg, #ffd166, #f0a500);
            color: #1a1a2e;
            border: none;
            padding: 0 24px;
            height: 44px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
            font-family: inherit;
        }
        .btn-search:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(255,209,102,0.4);
        }
        .btn-clear {
            background: rgba(255,255,255,0.1);
            color: rgba(255,255,255,0.8);
            border: 1px solid rgba(255,255,255,0.1);
            padding: 0 20px;
            height: 44px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.3s;
        }
        .btn-clear:hover {
            background: rgba(255,255,255,0.2);
            color: #fff;
            transform: translateY(-2px);
        }

        .table-wrapper {
            overflow-x: auto;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.06);
            background: rgba(255,255,255,0.03);
        }
        .customers-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }
        .customers-table th {
            background: rgba(255,255,255,0.05);
            padding: 14px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #ffd166;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .customers-table td {
            padding: 12px 15px;
            text-align: left;
            font-size: 13px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            vertical-align: middle;
            color: rgba(255,255,255,0.85);
        }
        .customers-table tr:hover { background: rgba(255,255,255,0.04); }
        .customers-table tr:last-child td { border-bottom: none; }

        .customer-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #9d4edd, #6a4c93);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
            font-size: 15px;
        }
        .customer-name { color: #ffd166; font-weight: 600; }
        .serial-number { font-weight: 700; color: #ffd166; text-align: center; font-size: 13px; }

        .action-btn {
            padding: 6px 14px;
            border-radius: 25px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: 0.2s;
            white-space: nowrap;
        }
        .action-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
        .btn-orders { background: rgba(23,162,184,0.75); color: white; }
        .btn-orders:hover { background: rgba(23,162,184,1); color: #fff; }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin-top: 25px;
            flex-wrap: wrap;
        }
        .pagination a, .pagination span {
            padding: 8px 16px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            background: rgba(255,255,255,0.06);
            color: rgba(255,255,255,0.8);
            border: 1px solid rgba(255,255,255,0.06);
            transition: 0.2s;
            min-width: 40px;
            text-align: center;
        }
        .pagination a:hover {
            background: rgba(255,209,102,0.15);
            color: #ffd166;
            transform: translateY(-2px);
        }
        .pagination .active {
            background: linear-gradient(135deg, #ffd166, #f0a500);
            color: #1a1a2e;
            border: none;
        }
        .pagination .disabled { opacity: 0.4; cursor: not-allowed; }
        .pagination-info {
            text-align: center;
            margin-top: 15px;
            color: rgba(255,255,255,0.5);
            font-size: 12px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: rgba(255,255,255,0.4);
        }
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            color: rgba(255,255,255,0.15);
            display: block;
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0 !important; padding: 15px; }
            .stats-row { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .card { padding: 18px; }
            .search-wrapper input { width: 100%; }
            .search-form { width: 100%; }
            .search-wrapper { flex: 1; }
        }
        @media (max-width: 480px) {
            .stats-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<?php include __DIR__ . '/../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-users"></i> Customer List</h3>
        </div>

        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stat-mini">
                <div class="icon purple"><i class="fas fa-users"></i></div>
                <div class="info">
                    <h4><?php echo number_format($total_customers); ?></h4>
                    <p>Total Customers</p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="icon green"><i class="fas fa-chart-line"></i></div>
                <div class="info">
                    <h4><?php echo number_format($today_visitor); ?></h4>
                    <p>Today Visitors</p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="icon blue"><i class="fas fa-eye"></i></div>
                <div class="info">
                    <h4><?php echo number_format($total_visitor); ?></h4>
                    <p>Total Visitors</p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="icon yellow"><i class="fas fa-shopping-cart"></i></div>
                <div class="info">
                    <h4><?php echo number_format($total_orders); ?></h4>
                    <p>Total Orders</p>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <form method="GET" action="/admin/customers/index.php" class="search-form">
                <div class="search-wrapper">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="search" placeholder="Search by name, email, phone..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <button type="submit" class="btn-search"><i class="fas fa-search"></i> Search</button>
                <?php if(!empty($search)): ?>
                <a href="/admin/customers/index.php" class="btn-clear"><i class="fas fa-times"></i> Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Table -->
        <div class="table-wrapper">
            <?php if($customers_result && $customers_result->num_rows > 0): ?>
            <table class="customers-table">
                <thead>
                    <tr>
                        <th width="45" style="text-align:center;">#</th>
                        <th width="60"></th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Registered</th>
                        <th width="130">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $sn = $offset + 1; while($customer = $customers_result->fetch_assoc()): ?>
                    <tr>
                        <td class="serial-number"><?php echo $sn++; ?></td>
                        <td>
                            <div class="customer-avatar">
                                <?php echo strtoupper(substr($customer['name'] ?? 'U', 0, 1)); ?>
                            </div>
                        </td>
                        <td><span class="customer-name"><?php echo htmlspecialchars($customer['name'] ?? 'N/A'); ?></span></td>
                        <td><?php echo htmlspecialchars($customer['email'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($customer['phone'] ?? 'N/A'); ?></td>
                        <td><?php echo isset($customer['created_at']) ? date('d M Y', strtotime($customer['created_at'])) : '-'; ?></td>
                        <td>
                            <a href="/admin/orders/index.php?customer_id=<?php echo $customer['id']; ?>" class="action-btn btn-orders">
                                <i class="fas fa-shopping-bag"></i> Orders
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php if($page > 1): ?>
                    <a href="/admin/customers/index.php?page=<?php echo $page-1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"><i class="fas fa-chevron-left"></i></a>
                <?php else: ?>
                    <span class="disabled"><i class="fas fa-chevron-left"></i></span>
                <?php endif; ?>

                <?php
                $start = max(1, $page - 2);
                $end = min($total_pages, $page + 2);
                for($i = $start; $i <= $end; $i++): ?>
                    <a href="/admin/customers/index.php?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>

                <?php if($page < $total_pages): ?>
                    <a href="/admin/customers/index.php?page=<?php echo $page+1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"><i class="fas fa-chevron-right"></i></a>
                <?php else: ?>
                    <span class="disabled"><i class="fas fa-chevron-right"></i></span>
                <?php endif; ?>
            </div>
            <div class="pagination-info">
                Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total_filtered); ?> of <?php echo $total_filtered; ?> customers
            </div>
            <?php endif; ?>

            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-users"></i>
                <p><?php echo !empty($search) ? 'No customers found matching your search' : 'No customers found'; ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// ===== SIDEBAR TOGGLE =====
(function() {
    var sidebar = document.getElementById('techSidebar');
    var mainContent = document.getElementById('adminMainContent');
    function updateLayout() {
        if(sidebar && sidebar.classList.contains('collapsed')) {
            if(mainContent) mainContent.classList.add('collapsed');
        } else {
            if(mainContent) mainContent.classList.remove('collapsed');
        }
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