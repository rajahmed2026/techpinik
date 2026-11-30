<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
$config_file = __DIR__ . '/../../../config/config.php';
if (file_exists($config_file)) {
    require_once $config_file;
} else {
    die('Config file not found!');
}

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../../login.php');
    exit;
}

// ===== DATABASE =====
if (!function_exists('getDB')) {
    die('getDB() function not found!');
}
$conn = getDB();
if (!$conn) {
    die('Database connection failed!');
}

$site_url = defined('SITE_URL') ? SITE_URL : '';

// ===== CREATE BANNERS TABLE IF NOT EXISTS =====
$table_check = $conn->query("SHOW TABLES LIKE 'banners'");
if($table_check && $table_check->num_rows == 0) {
    $conn->query("CREATE TABLE IF NOT EXISTS `banners` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `title` varchar(200) DEFAULT NULL,
        `subtitle` varchar(300) DEFAULT NULL,
        `image` varchar(255) NOT NULL,
        `button_link` varchar(500) DEFAULT NULL,
        `button_text` varchar(50) DEFAULT 'Shop Now',
        `position` varchar(20) DEFAULT 'slider',
        `order_position` int(11) DEFAULT 0,
        `status` varchar(20) DEFAULT 'active',
        `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// ============================================================
// AJAX HANDLERS
// ============================================================
header('Cache-Control: no-store, no-cache, must-revalidate');

// ===== AJAX: DELETE BANNER =====
if (isset($_POST['ajax_delete_banner'])) {
    header('Content-Type: application/json');
    $id = intval($_POST['banner_id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid banner ID']);
        exit;
    }

    $img_stmt = $conn->prepare("SELECT image FROM banners WHERE id = ?");
    $img_stmt->bind_param("i", $id);
    $img_stmt->execute();
    $img_data = $img_stmt->get_result()->fetch_assoc();
    $img_stmt->close();

    if ($img_data && !empty($img_data['image'])) {
        $file_path = $_SERVER['DOCUMENT_ROOT'] . $img_data['image'];
        if (file_exists($file_path)) {
            @unlink($file_path);
        }
    }

    $stmt = $conn->prepare("DELETE FROM banners WHERE id = ?");
    $stmt->bind_param("i", $id);
    $ok = $stmt->execute();
    $stmt->close();

    echo json_encode([
        'success' => (bool)$ok,
        'message' => $ok ? 'Deleted successfully!' : 'Failed to delete: ' . $conn->error,
        'id' => $id
    ]);
    exit;
}

// ===== AJAX: TOGGLE STATUS =====
if (isset($_POST['ajax_toggle_status'])) {
    header('Content-Type: application/json');
    $id = intval($_POST['banner_id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid banner ID']);
        exit;
    }

    $st = $conn->prepare("SELECT status FROM banners WHERE id = ?");
    $st->bind_param("i", $id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();

    if (!$row) {
        echo json_encode(['success' => false, 'message' => 'Banner not found']);
        exit;
    }

    $new_status = ($row['status'] === 'active') ? 'inactive' : 'active';
    $upd = $conn->prepare("UPDATE banners SET status = ? WHERE id = ?");
    $upd->bind_param("si", $new_status, $id);
    $ok = $upd->execute();
    $upd->close();

    echo json_encode([
        'success' => (bool)$ok,
        'message' => $ok ? 'Status updated!' : 'Failed: ' . $conn->error,
        'id' => $id,
        'status' => $new_status
    ]);
    exit;
}

// ===== LEGACY: Delete via GET =====
if(isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    if($id > 0) {
        $img_query = $conn->prepare("SELECT image FROM banners WHERE id = ?");
        $img_query->bind_param("i", $id);
        $img_query->execute();
        $img_data = $img_query->get_result()->fetch_assoc();
        if($img_data && !empty($img_data['image']) && file_exists($_SERVER['DOCUMENT_ROOT'] . $img_data['image'])) {
            @unlink($_SERVER['DOCUMENT_ROOT'] . $img_data['image']);
        }
        $img_query->close();

        $stmt = $conn->prepare("DELETE FROM banners WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: /admin/slider');
    exit;
}

// ===== LEGACY: Toggle via GET =====
if(isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $current_status = $_GET['toggle_status'];
    $new_status = ($current_status == 'active') ? 'inactive' : 'active';
    $stmt = $conn->prepare("UPDATE banners SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $id);
    $stmt->execute();
    $stmt->close();
    header("Location: /admin/slider");
    exit;
}

// ===== ACTIVE TAB =====
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'slider';
$valid_tabs = ['slider', 'offer-1', 'offer-2'];
if(!in_array($active_tab, $valid_tabs)) $active_tab = 'slider';

// ===== COUNT FOR EACH TAB =====
$counts = ['slider' => 0, 'offer-1' => 0, 'offer-2' => 0];
$cnt_result = $conn->query("SELECT position, COUNT(*) as total FROM banners GROUP BY position");
if($cnt_result) {
    while($r = $cnt_result->fetch_assoc()) {
        if(isset($counts[$r['position']])) $counts[$r['position']] = $r['total'];
    }
}

// ===== GET BANNERS FOR ACTIVE TAB =====
$banners = [];
$stmt = $conn->prepare("SELECT * FROM banners WHERE position = ? ORDER BY order_position ASC, id DESC");
$stmt->bind_param("s", $active_tab);
$stmt->execute();
$result = $stmt->get_result();
if($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $banners[] = $row;
    }
}
$stmt->close();

// ===== TAB LABELS =====
$tab_labels = [
    'slider'  => ['label' => 'Slider',      'icon' => 'sliders-h'],
    'offer-1' => ['label' => 'Offer Banner 1', 'icon' => 'image'],
    'offer-2' => ['label' => 'Offer Banner 2', 'icon' => 'image']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Slider & Offer Manager - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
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

        .card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px);
            border-radius: 28px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }
        .card-header h3 {
            font-size: 20px;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .card-header h3 i { color: #ffd166; }
        .card-header p { color: rgba(255, 255, 255, 0.7); font-size: 12px; margin-top: 5px; }

        .tab-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .tabs { display: flex; gap: 10px; flex-wrap: wrap; }
        .tab-btn {
            padding: 10px 22px;
            border: none;
            border-radius: 40px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.15);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.3s;
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .tab-btn i { font-size: 13px; }
        .tab-btn:hover { background: rgba(255, 255, 255, 0.25); transform: translateY(-2px); color: #ffd166; }
        .tab-btn.active {
            background: linear-gradient(135deg, #ffd166, #ff9f4a);
            color: #1a1a2e;
            box-shadow: 0 4px 12px rgba(255, 209, 102, 0.3);
            border-color: transparent;
        }

        .btn-add {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            border: none;
            padding: 10px 24px;
            border-radius: 40px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-add:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(40,167,69,0.3); color: white; }

        .table-wrapper {
            overflow-x: auto;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 5px;
        }
        .data-table { width: 100%; border-collapse: collapse; min-width: 750px; }
        .data-table thead th {
            padding: 14px 16px;
            text-align: left;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: rgba(255, 255, 255, 0.6);
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }
        .data-table tbody td {
            padding: 12px 16px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.9);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            vertical-align: middle;
        }
        .data-table tbody tr:hover { background: rgba(255, 255, 255, 0.05); }
        .data-table tbody tr:last-child td { border-bottom: none; }
        .data-table tbody tr.removing { opacity: 0.3; pointer-events: none; transition: 0.3s; }

        .table-img {
            width: 80px;
            height: 45px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            background: rgba(0, 0, 0, 0.2);
        }

        .toggle-switch {
            display: inline-block;
            position: relative;
            width: 50px;
            height: 26px;
            cursor: pointer;
        }
        .toggle-switch .toggle-slider {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: #dc3545;
            border-radius: 30px;
            transition: 0.3s ease;
        }
        .toggle-switch .toggle-slider::before {
            content: "";
            position: absolute;
            height: 20px;
            width: 20px;
            left: 3px;
            bottom: 3px;
            background: #ffffff;
            border-radius: 50%;
            transition: 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        .toggle-switch.active .toggle-slider { background: #28a745; }
        .toggle-switch.active .toggle-slider::before { transform: translateX(24px); }
        .toggle-switch.inactive .toggle-slider { background: #dc3545; }

        .order-badge {
            display: inline-block;
            padding: 2px 12px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.7);
        }
        .sl-no { font-weight: 700; color: #ffd166; font-size: 14px; }
        .title-cell { font-weight: 600; }
        .subtitle-cell { color: rgba(255, 255, 255, 0.4); font-size: 12px; }

        .action-btns {
            display: flex;
            gap: 8px;
            justify-content: center;
            align-items: center;
            flex-wrap: nowrap;
        }
        .action-btn {
            padding: 6px 14px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            white-space: nowrap;
        }
        .action-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
        .action-edit { background: rgba(255, 193, 7, 0.25); color: #ffd166; border: 1px solid rgba(255, 193, 7, 0.2); }
        .action-edit:hover { background: rgba(255, 193, 7, 0.4); }
        .action-delete { background: rgba(220, 53, 69, 0.25); color: #ff9999; border: 1px solid rgba(220, 53, 69, 0.2); }
        .action-delete:hover { background: rgba(220, 53, 69, 0.4); }

        .info-alert {
            background: rgba(209, 236, 241, 0.15);
            color: #7ec8e0;
            padding: 40px 20px;
            border-radius: 12px;
            text-align: center;
            font-size: 13px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .info-alert i { font-size: 32px; display: block; margin-bottom: 10px; }

        .status-text { font-size: 11px; font-weight: 600; display: block; margin-top: 2px; }
        .status-active-text { color: #90EE90; }
        .status-inactive-text { color: #ff9999; }

        .toast-container { position: fixed; bottom: 25px; right: 25px; z-index: 99999; display: flex; flex-direction: column; gap: 10px; }
        .toast {
            background: #1a1a2e; color: #fff; padding: 14px 22px; border-radius: 14px;
            display: flex; align-items: center; gap: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            transform: translateX(400px);
            transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            font-size: 14px; font-weight: 500; min-width: 260px; max-width: 400px;
        }
        .toast.show { transform: translateX(0); }
        .toast-success { background: linear-gradient(135deg, #28a745, #1e7e34); }
        .toast-error { background: linear-gradient(135deg, #dc3545, #c82333); }
        .toast-info { background: linear-gradient(135deg, #17a2b8, #138496); }
        .toast i { font-size: 18px; }

        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #ffd166; border-radius: 10px; }

        @media (max-width: 992px) {
            .main-content { margin-left: 0 !important; padding: 15px; }
            .tab-header { flex-direction: column; align-items: flex-start; }
        }
        @media (max-width: 768px) {
            .data-table { min-width: 600px; }
            .data-table thead th, .data-table tbody td { padding: 8px 10px; font-size: 12px; }
            .action-btn { padding: 4px 10px; font-size: 10px; }
        }
        @media (max-width: 576px) {
            .card { padding: 15px; }
            .tab-btn { padding: 8px 14px; font-size: 11px; }
            .btn-add { padding: 8px 16px; font-size: 12px; }
        }
    </style>
</head>
<body>

<?php include '../../includes/sidebar.php'; ?>
<?php include '../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">

    <div class="card">
        <div class="card-header">
            <div>
                <h3><i class="fas fa-sliders-h"></i> Slider & Offer Banner Manager</h3>
                <p>Manage homepage slider and offer banners</p>
            </div>
        </div>

        <!-- ===== TABS ===== -->
        <div class="tab-header">
            <div class="tabs">
                <?php foreach($tab_labels as $key => $info): ?>
                <a href="/admin/slider?tab=<?php echo $key; ?>" class="tab-btn <?php echo $active_tab == $key ? 'active' : ''; ?>">
                    <i class="fas fa-<?php echo $info['icon']; ?>"></i> <?php echo $info['label']; ?> (<?php echo $counts[$key]; ?>)
                </a>
                <?php endforeach; ?>
            </div>
            <a href="/admin/slider/add?position=<?php echo $active_tab; ?>" class="btn-add">
                <i class="fas fa-plus-circle"></i> Add New
            </a>
        </div>

        <div class="table-wrapper">
            <?php if(count($banners) > 0): ?>
            <table class="data-table" id="bannerTable">
                <thead>
                    <tr>
                        <th style="width:45px;">#</th>
                        <th style="width:100px;">Image</th>
                        <th>Title / Subtitle</th>
                        <th style="width:70px; text-align:center;">Order</th>
                        <th style="width:120px; text-align:center;">Status</th>
                        <th style="width:220px; text-align:center;">Actions</th>
                    </tr>
                </thead>
                <tbody id="bannerTbody">
                    <?php $serial = 1; foreach($banners as $banner):
                        $is_active = ($banner['status'] == 'active');
                        $status_class = $is_active ? 'active' : 'inactive';
                        $status_text = $is_active ? 'Active' : 'Inactive';
                        $status_text_class = $is_active ? 'status-active-text' : 'status-inactive-text';
                    ?>
                    <tr data-banner-id="<?php echo (int)$banner['id']; ?>">
                        <td><span class="sl-no"><?php echo $serial++; ?></span></td>
                        <td>
                            <img src="<?php echo rtrim($site_url, '/') . '/' . ltrim($banner['image'], '/'); ?>" 
                                 class="table-img" 
                                 alt="<?php echo htmlspecialchars($banner['title'] ?? 'Banner'); ?>" 
                                 onerror="this.src='<?php echo rtrim($site_url, '/'); ?>/assets/images/no-image.png'">
                        </td>
                        <td>
                            <div class="title-cell"><?php echo htmlspecialchars($banner['title'] ?? 'Untitled'); ?></div>
                            <div class="subtitle-cell"><?php echo htmlspecialchars($banner['subtitle'] ?? ''); ?></div>
                            <?php if(!empty($banner['button_text'])): ?>
                            <span style="color:rgba(255,255,255,0.3); font-size:10px;">
                                <i class="fas fa-link"></i> <?php echo htmlspecialchars($banner['button_text']); ?>
                            </span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center;"><span class="order-badge"><?php echo (int)$banner['order_position']; ?></span></td>
                        <td style="text-align:center;">
                            <a href="javascript:void(0);"
                               class="toggle-switch <?php echo $status_class; ?>"
                               data-banner-id="<?php echo (int)$banner['id']; ?>"
                               onclick="toggleStatus(this)"
                               title="Click to toggle status">
                                <span class="toggle-slider"></span>
                            </a>
                            <span class="status-text <?php echo $status_text_class; ?>"><?php echo $status_text; ?></span>
                        </td>
                        <td style="text-align:center;">
                            <div class="action-btns">
                                <a href="/admin/slider/edit/<?php echo (int)$banner['id']; ?>" class="action-btn action-edit">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <button type="button" class="action-btn action-delete"
                                        data-banner-id="<?php echo (int)$banner['id']; ?>"
                                        onclick="deleteBanner(this)">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="info-alert">
                <i class="fas fa-<?php echo $tab_labels[$active_tab]['icon']; ?>"></i>
                No <?php echo strtolower($tab_labels[$active_tab]['label']); ?> found. 
                Click <strong>"Add New"</strong> to create one.
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script>
// ==================== TOAST ====================
function showToast(msg, type) {
    type = type || 'info';
    var container = document.getElementById('toastContainer');
    var toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    var icon = type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';
    toast.innerHTML = '<i class="fas ' + icon + '"></i><span>' + msg + '</span>';
    container.appendChild(toast);
    setTimeout(function() { toast.classList.add('show'); }, 10);
    setTimeout(function() {
        toast.classList.remove('show');
        setTimeout(function() { toast.remove(); }, 400);
    }, 3000);
}

// ==================== DELETE ====================
function deleteBanner(btn) {
    if (!confirm('Delete this banner? This action cannot be undone!')) return;

    var bannerId = btn.getAttribute('data-banner-id');
    var row = document.querySelector('tr[data-banner-id="' + bannerId + '"]');

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';

    var fd = new FormData();
    fd.append('ajax_delete_banner', '1');
    fd.append('banner_id', bannerId);

    fetch(window.location.pathname + window.location.search, {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            showToast('Deleted successfully!', 'success');
            if (row) {
                row.classList.add('removing');
                setTimeout(function() {
                    row.remove();
                    var tbody = document.getElementById('bannerTbody');
                    if (tbody && tbody.querySelectorAll('tr').length === 0) {
                        var wrapper = document.querySelector('.table-wrapper');
                        wrapper.innerHTML = '<div class="info-alert"><i class="fas fa-sliders-h"></i>No items found. Click <strong>"Add New"</strong> to create one.</div>';
                    } else {
                        var rows = tbody.querySelectorAll('tr');
                        rows.forEach(function(r, i) {
                            var sn = r.querySelector('.sl-no');
                            if (sn) sn.textContent = i + 1;
                        });
                    }
                }, 300);
            }
        } else {
            showToast(data.message || 'Delete failed', 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-trash"></i> Delete';
        }
    })
    .catch(function(err) {
        console.error('Delete error:', err);
        showToast('Network error. Try again.', 'error');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-trash"></i> Delete';
    });
}

// ==================== TOGGLE STATUS ====================
function toggleStatus(el) {
    var bannerId = el.getAttribute('data-banner-id');

    el.style.pointerEvents = 'none';
    el.style.opacity = '0.5';

    var fd = new FormData();
    fd.append('ajax_toggle_status', '1');
    fd.append('banner_id', bannerId);

    fetch(window.location.pathname + window.location.search, {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        el.style.pointerEvents = '';
        el.style.opacity = '1';

        if (data.success) {
            var isNowActive = (data.status === 'active');
            var statusTextEl = el.parentElement.querySelector('.status-text');

            if (isNowActive) {
                el.classList.remove('inactive');
                el.classList.add('active');
                if (statusTextEl) {
                    statusTextEl.textContent = 'Active';
                    statusTextEl.classList.remove('status-inactive-text');
                    statusTextEl.classList.add('status-active-text');
                }
            } else {
                el.classList.remove('active');
                el.classList.add('inactive');
                if (statusTextEl) {
                    statusTextEl.textContent = 'Inactive';
                    statusTextEl.classList.remove('status-active-text');
                    statusTextEl.classList.add('status-inactive-text');
                }
            }
            showToast('Status updated!', 'success');
        } else {
            showToast(data.message || 'Update failed', 'error');
        }
    })
    .catch(function(err) {
        console.error('Toggle error:', err);
        el.style.pointerEvents = '';
        el.style.opacity = '1';
        showToast('Network error. Try again.', 'error');
    });
}

// ==================== SIDEBAR TOGGLE ====================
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