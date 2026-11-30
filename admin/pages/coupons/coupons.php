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
$site_url = 'https://techpinik.com';

// Check if coupons table exists
$table_check = $conn->query("SHOW TABLES LIKE 'coupons'");
if($table_check->num_rows == 0) {
    $conn->query("CREATE TABLE IF NOT EXISTS `coupons` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `code` varchar(50) NOT NULL,
        `type` varchar(20) DEFAULT 'percentage',
        `value` decimal(10,2) NOT NULL,
        `min_order` decimal(10,2) DEFAULT 0,
        `max_discount` decimal(10,2) DEFAULT NULL,
        `usage_limit` int(11) DEFAULT NULL,
        `used_count` int(11) DEFAULT 0,
        `start_date` date DEFAULT NULL,
        `end_date` date DEFAULT NULL,
        `status` varchar(20) DEFAULT 'active',
        `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `code` (`code`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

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
$visitor = getUniqueVisitorCount();
$today_visitor = $visitor['today'];
$total_visitor = $visitor['total'];

$message = '';
$message_type = '';

// Add coupon
if(isset($_POST['add_coupon'])) {
    $code = strtoupper(trim($_POST['code']));
    $type = $_POST['type'];
    $value = floatval($_POST['value']);
    $min_order = floatval($_POST['min_order']);
    $max_discount = !empty($_POST['max_discount']) ? floatval($_POST['max_discount']) : null;
    $usage_limit = !empty($_POST['usage_limit']) ? intval($_POST['usage_limit']) : null;
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    $status = $_POST['status'];
    
    $check = $conn->prepare("SELECT id FROM coupons WHERE code = ?");
    $check->bind_param("s", $code);
    $check->execute();
    if($check->get_result()->num_rows > 0) {
        $message = "Coupon code already exists!";
        $message_type = "error";
    } else {
        $insert = $conn->prepare("INSERT INTO coupons (code, type, value, min_order, max_discount, usage_limit, start_date, end_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insert->bind_param("ssdddisss", $code, $type, $value, $min_order, $max_discount, $usage_limit, $start_date, $end_date, $status);
        if($insert->execute()) {
            $message = "Coupon added successfully!";
            $message_type = "success";
        } else {
            $message = "Error: " . $conn->error;
            $message_type = "error";
        }
        $insert->close();
    }
    $check->close();
}

// Edit coupon
if(isset($_POST['edit_coupon'])) {
    $id = intval($_POST['coupon_id']);
    $code = strtoupper(trim($_POST['code']));
    $type = $_POST['type'];
    $value = floatval($_POST['value']);
    $min_order = floatval($_POST['min_order']);
    $max_discount = !empty($_POST['max_discount']) ? floatval($_POST['max_discount']) : null;
    $usage_limit = !empty($_POST['usage_limit']) ? intval($_POST['usage_limit']) : null;
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    $status = $_POST['status'];
    
    $update = $conn->prepare("UPDATE coupons SET code=?, type=?, value=?, min_order=?, max_discount=?, usage_limit=?, start_date=?, end_date=?, status=? WHERE id=?");
    $update->bind_param("ssdddisssi", $code, $type, $value, $min_order, $max_discount, $usage_limit, $start_date, $end_date, $status, $id);
    if($update->execute()) {
        $message = "Coupon updated successfully!";
        $message_type = "success";
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "error";
    }
    $update->close();
}

// Delete coupon
if(isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    $delete = $conn->prepare("DELETE FROM coupons WHERE id = ?");
    $delete->bind_param("i", $id);
    if($delete->execute()) {
        $message = "Coupon deleted successfully!";
        $message_type = "success";
    }
    $delete->close();
}

// Toggle status
if(isset($_GET['toggle_status'])) {
    $id = intval($_GET['id']);
    $new_status = $_GET['toggle_status'];
    $update = $conn->prepare("UPDATE coupons SET status = ? WHERE id = ?");
    $update->bind_param("si", $new_status, $id);
    $update->execute();
    $update->close();
    header("Location: coupons.php");
    exit;
}

// Get edit data
$edit_coupon = null;
if(isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    $edit_q = $conn->prepare("SELECT * FROM coupons WHERE id = ?");
    $edit_q->bind_param("i", $edit_id);
    $edit_q->execute();
    $edit_coupon = $edit_q->get_result()->fetch_assoc();
    $edit_q->close();
}

// Get all coupons
$coupons = [];
$result = $conn->query("SELECT * FROM coupons ORDER BY id DESC");
if($result) {
    while($row = $result->fetch_assoc()) {
        $coupons[] = $row;
    }
}

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'list';
if(isset($_GET['edit_id'])) $active_tab = 'edit';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coupons - TechPinik Admin</title>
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
        .tabs-container { background: white; border-radius: 12px; margin-bottom: 25px; overflow: hidden; }
        .tabs { display: flex; border-bottom: 1px solid #e0e0e0; background: #fff; padding: 0 20px; }
        .tab { padding: 15px 25px; font-size: 14px; font-weight: 600; color: #666; cursor: pointer; border-bottom: 3px solid transparent; display: inline-flex; align-items: center; gap: 8px; }
        .tab.active { color: #e74c3c; border-bottom-color: #e74c3c; }
        .tab-content { display: none; padding: 25px; background: white; }
        .tab-content.active { display: block; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 13px; }
        th { background: #f8f9fa; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; display: inline-block; }
        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }
        .code-badge { background: #1f0554; color: white; padding: 4px 10px; border-radius: 5px; font-family: monospace; font-size: 12px; }
        .action-buttons { display: flex; gap: 8px; }
        .edit-btn, .delete-btn, .toggle-btn { padding: 5px 12px; border-radius: 4px; text-decoration: none; font-size: 11px; display: inline-block; }
        .edit-btn { background: #ffc107; color: #1f0554; }
        .delete-btn { background: #dc3545; color: white; }
        .toggle-btn { background: #17a2b8; color: white; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px; }
        .form-group input, .form-group select { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 8px; }
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .btn-submit { background: #e74c3c; color: white; border: none; padding: 12px 25px; border-radius: 8px; cursor: pointer; }
        .btn-cancel { background: #6c757d; color: white; text-decoration: none; padding: 12px 25px; border-radius: 8px; display: inline-block; margin-left: 10px; }
        .alert { padding: 12px 20px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .empty-state { text-align: center; padding: 60px; color: #999; }
        @media (max-width: 992px) { .topbar { left: 0 !important; } .main-content { margin-left: 0 !important; } .form-row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="topbar" id="adminTopbar">
    <div class="topbar-stats">
        <div class="stat-badge"><i class="fas fa-chart-line"></i> Today: <strong><?php echo $today_visitor; ?></strong></div>
        <div class="stat-badge"><i class="fas fa-users"></i> Total: <strong><?php echo number_format($total_visitor); ?></strong></div>
        <div class="stat-badge"><i class="fas fa-tag"></i> Coupons</div>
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
    <?php if($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
    <?php endif; ?>
    
    <div class="tabs-container">
        <div class="tabs">
            <div class="tab <?php echo $active_tab == 'list' ? 'active' : ''; ?>" data-tab="list"><i class="fas fa-list"></i> All Coupons</div>
            <div class="tab <?php echo $active_tab == 'add' ? 'active' : ''; ?>" data-tab="add"><i class="fas fa-plus"></i> Add Coupon</div>
            <?php if($edit_coupon && $active_tab == 'edit'): ?>
            <div class="tab active" data-tab="edit"><i class="fas fa-edit"></i> Edit Coupon</div>
            <?php endif; ?>
        </div>
        
        <div class="tab-content <?php echo $active_tab == 'list' ? 'active' : ''; ?>" id="tab-list">
            <div class="table-responsive">
                <?php if(count($coupons) > 0): ?>
                <table>
                    <thead><tr><th>ID</th><th>Code</th><th>Type</th><th>Value</th><th>Min Order</th><th>Uses</th><th>Valid Until</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach($coupons as $coupon): ?>
                        <tr>
                            <td>#<?php echo $coupon['id']; ?></td>
                            <td><span class="code-badge"><?php echo $coupon['code']; ?></span></td>
                            <td><?php echo ucfirst($coupon['type']); ?></td>
                            <td><?php echo $coupon['type'] == 'percentage' ? $coupon['value'] . '%' : '৳' . number_format($coupon['value'], 2); ?></td>
                            <td>৳<?php echo number_format($coupon['min_order'], 2); ?></td>
                            <td><?php echo $coupon['used_count']; ?>/<?php echo $coupon['usage_limit'] ?? '∞'; ?></td>
                            <td><?php echo $coupon['end_date'] ? date('d M Y', strtotime($coupon['end_date'])) : 'No expiry'; ?></td>
                            <td><span class="status-badge <?php echo $coupon['status'] == 'active' ? 'status-active' : 'status-inactive'; ?>"><?php echo ucfirst($coupon['status']); ?></span></td>
                            <td><div class="action-buttons"><a href="?edit_id=<?php echo $coupon['id']; ?>" class="edit-btn">Edit</a><a href="?toggle_status=<?php echo $coupon['status'] == 'active' ? 'inactive' : 'active'; ?>&id=<?php echo $coupon['id']; ?>" class="toggle-btn">Toggle</a><a href="?delete_id=<?php echo $coupon['id']; ?>" class="delete-btn" onclick="return confirm('Delete coupon?')">Delete</a></div></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="empty-state"><i class="fas fa-tag"></i><p>No coupons found. Click "Add Coupon" to create one.</p></div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="tab-content <?php echo $active_tab == 'add' ? 'active' : ''; ?>" id="tab-add">
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group"><label>Coupon Code</label><input type="text" name="code" required placeholder="e.g., SUMMER10"></div>
                    <div class="form-group"><label>Type</label><select name="type"><option value="percentage">Percentage (%)</option><option value="fixed">Fixed Amount (৳)</option></select></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Value</label><input type="number" name="value" step="0.01" required placeholder="10 for 10% or 100 for ৳100"></div>
                    <div class="form-group"><label>Minimum Order Amount</label><input type="number" name="min_order" step="0.01" value="0"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Max Discount (for percentage)</label><input type="number" name="max_discount" step="0.01" placeholder="Leave empty for no limit"></div>
                    <div class="form-group"><label>Usage Limit</label><input type="number" name="usage_limit" placeholder="Leave empty for unlimited"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Start Date</label><input type="date" name="start_date"></div>
                    <div class="form-group"><label>End Date</label><input type="date" name="end_date"></div>
                </div>
                <div class="form-group"><label>Status</label><select name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                <button type="submit" name="add_coupon" class="btn-submit"><i class="fas fa-save"></i> Add Coupon</button>
            </form>
        </div>
        
        <?php if($edit_coupon): ?>
        <div class="tab-content <?php echo $active_tab == 'edit' ? 'active' : ''; ?>" id="tab-edit">
            <form method="POST" action="">
                <input type="hidden" name="coupon_id" value="<?php echo $edit_coupon['id']; ?>">
                <div class="form-row">
                    <div class="form-group"><label>Coupon Code</label><input type="text" name="code" required value="<?php echo $edit_coupon['code']; ?>"></div>
                    <div class="form-group"><label>Type</label><select name="type"><option value="percentage" <?php echo $edit_coupon['type'] == 'percentage' ? 'selected' : ''; ?>>Percentage (%)</option><option value="fixed" <?php echo $edit_coupon['type'] == 'fixed' ? 'selected' : ''; ?>>Fixed Amount (৳)</option></select></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Value</label><input type="number" name="value" step="0.01" required value="<?php echo $edit_coupon['value']; ?>"></div>
                    <div class="form-group"><label>Minimum Order Amount</label><input type="number" name="min_order" step="0.01" value="<?php echo $edit_coupon['min_order']; ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Max Discount</label><input type="number" name="max_discount" step="0.01" value="<?php echo $edit_coupon['max_discount']; ?>"></div>
                    <div class="form-group"><label>Usage Limit</label><input type="number" name="usage_limit" value="<?php echo $edit_coupon['usage_limit']; ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Start Date</label><input type="date" name="start_date" value="<?php echo $edit_coupon['start_date']; ?>"></div>
                    <div class="form-group"><label>End Date</label><input type="date" name="end_date" value="<?php echo $edit_coupon['end_date']; ?>"></div>
                </div>
                <div class="form-group"><label>Status</label><select name="status"><option value="active" <?php echo $edit_coupon['status'] == 'active' ? 'selected' : ''; ?>>Active</option><option value="inactive" <?php echo $edit_coupon['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option></select></div>
                <button type="submit" name="edit_coupon" class="btn-submit"><i class="fas fa-save"></i> Update Coupon</button>
                <a href="?tab=list" class="btn-cancel">Cancel</a>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function() {
    const tabs = document.querySelectorAll('.tab');
    const tabContents = document.querySelectorAll('.tab-content');
    function switchTab(tabId) {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabId);
        window.history.pushState({}, '', url);
        tabs.forEach(tab => { if(tab.dataset.tab === tabId) tab.classList.add('active'); else tab.classList.remove('active'); });
        tabContents.forEach(content => { if(content.id === `tab-${tabId}`) content.classList.add('active'); else content.classList.remove('active'); });
    }
    tabs.forEach(tab => { tab.addEventListener('click', function() { if(this.dataset.tab) switchTab(this.dataset.tab); }); });
    window.addEventListener('popstate', function() { const activeTab = new URLSearchParams(window.location.search).get('tab') || 'list'; switchTab(activeTab); });
    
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