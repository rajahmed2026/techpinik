<?php
// =============================================
// admin/pages/review/index.php
// Customer Reviews Manager + Pagination
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

$config_file = __DIR__ . '/../../../config/config.php';
if (file_exists($config_file)) { require_once $config_file; }
else { die('Config file not found!'); }

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../../login.php');
    exit;
}

if (!function_exists('getDB')) { die('getDB() function not found!'); }
$conn = getDB();
if (!$conn) { die('Database connection failed!'); }

$site_url = defined('SITE_URL') ? SITE_URL : '';

// AUTO-CREATE TABLE
$conn->query("CREATE TABLE IF NOT EXISTS `customer_reviews` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `image` VARCHAR(255) NOT NULL,
    `customer_name` VARCHAR(100) DEFAULT NULL,
    `customer_photo` VARCHAR(255) DEFAULT NULL,
    `order_position` INT(11) DEFAULT 0,
    `status` VARCHAR(20) DEFAULT 'active',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Auto-migrate
foreach (['customer_name' => "VARCHAR(100) DEFAULT NULL AFTER `image`", 
          'customer_photo' => "VARCHAR(255) DEFAULT NULL AFTER `customer_name`"] as $col => $def) {
    $c = $conn->query("SHOW COLUMNS FROM customer_reviews LIKE '$col'");
    if ($c && $c->num_rows == 0) {
        $conn->query("ALTER TABLE customer_reviews ADD COLUMN `$col` $def");
    }
}

// AJAX HANDLERS
header('Cache-Control: no-store, no-cache, must-revalidate');

if (isset($_POST['ajax_delete_review'])) {
    header('Content-Type: application/json');
    $id = intval($_POST['review_id'] ?? 0);
    if ($id <= 0) { echo json_encode(['success' => false, 'message' => 'Invalid ID']); exit; }

    $img_stmt = $conn->prepare("SELECT image, customer_photo FROM customer_reviews WHERE id = ?");
    $img_stmt->bind_param("i", $id);
    $img_stmt->execute();
    $img_data = $img_stmt->get_result()->fetch_assoc();
    $img_stmt->close();

    if ($img_data) {
        if (!empty($img_data['image']) && file_exists($_SERVER['DOCUMENT_ROOT'] . $img_data['image'])) {
            @unlink($_SERVER['DOCUMENT_ROOT'] . $img_data['image']);
        }
        if (!empty($img_data['customer_photo']) && file_exists($_SERVER['DOCUMENT_ROOT'] . $img_data['customer_photo'])) {
            @unlink($_SERVER['DOCUMENT_ROOT'] . $img_data['customer_photo']);
        }
    }

    $stmt = $conn->prepare("DELETE FROM customer_reviews WHERE id = ?");
    $stmt->bind_param("i", $id);
    $ok = $stmt->execute();
    $stmt->close();

    echo json_encode([
        'success' => (bool)$ok,
        'message' => $ok ? 'Deleted!' : 'Failed: ' . $conn->error,
        'id' => $id
    ]);
    exit;
}

if (isset($_POST['ajax_toggle_status'])) {
    header('Content-Type: application/json');
    $id = intval($_POST['review_id'] ?? 0);
    if ($id <= 0) { echo json_encode(['success' => false, 'message' => 'Invalid ID']); exit; }

    $st = $conn->prepare("SELECT status FROM customer_reviews WHERE id = ?");
    $st->bind_param("i", $id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();

    if (!$row) { echo json_encode(['success' => false, 'message' => 'Not found']); exit; }

    $new_status = ($row['status'] === 'active') ? 'inactive' : 'active';
    $upd = $conn->prepare("UPDATE customer_reviews SET status = ? WHERE id = ?");
    $upd->bind_param("si", $new_status, $id);
    $ok = $upd->execute();
    $upd->close();

    echo json_encode([
        'success' => (bool)$ok,
        'message' => $ok ? 'Status updated!' : 'Failed',
        'id' => $id,
        'status' => $new_status
    ]);
    exit;
}

// ===== TOTAL COUNT =====
$total_count = 0;
$total_q = $conn->query("SELECT COUNT(*) as t FROM customer_reviews");
if ($total_q) $total_count = (int)$total_q->fetch_assoc()['t'];

// ===== PAGINATION =====
$per_page = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$total_pages = max(1, ceil($total_count / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

$reviews = [];
$stmt = $conn->prepare("SELECT * FROM customer_reviews ORDER BY order_position ASC, id DESC LIMIT ? OFFSET ?");
if ($stmt) {
    $stmt->bind_param("ii", $per_page, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) { $reviews[] = $row; }
    }
    $stmt->close();
}

// URL helper
function pageUrl($p) {
    $params = $_GET;
    $params['page'] = $p;
    return '?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Reviews - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        /* ===== LIGHT BACKGROUND ===== */
        body {
            font-family: 'Inter', sans-serif;
            background: #f4f6fa;
            overflow-x: hidden;
            min-height: 100vh;
            color: #1a1a2e;
        }

        .main-content {
            margin-top: 70px;
            margin-left: 260px;
            padding: 25px;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .main-content.collapsed { margin-left: 70px; }

        /* ===== CARD (White) ===== */
        .card {
            background: #ffffff;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.06);
            border: 1px solid #eef0f4;
        }

        /* ===== PAGE HEADER ===== */
        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 22px;
            padding-bottom: 18px;
            border-bottom: 1px solid #eef0f4;
            flex-wrap: wrap;
        }
        .page-header-left {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .page-header-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #ffb84d, #ff9f4a);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #ffffff;
            box-shadow: 0 6px 18px rgba(255, 184, 77, 0.35);
            flex-shrink: 0;
        }
        .page-header-text h1 {
            font-size: 20px;
            color: #1a1a2e;
            font-weight: 800;
            letter-spacing: -0.3px;
        }
        .page-header-text p {
            color: #8a94a6;
            font-size: 12px;
            margin-top: 3px;
        }

        /* ===== TABS ===== */
        .tab-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .tabs { display: flex; gap: 8px; flex-wrap: wrap; }
        .tab-btn {
            padding: 9px 20px;
            border-radius: 40px;
            font-size: 12px;
            font-weight: 600;
            background: #f4f6fa;
            color: #5a6478;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            text-decoration: none;
            transition: 0.3s;
            border: 1px solid #eef0f4;
        }
        .tab-btn:hover {
            background: #fff3e0;
            border-color: #ffd9a0;
            color: #e68a00;
            transform: translateY(-2px);
        }
        .tab-btn.active {
            background: linear-gradient(135deg, #ffb84d, #ff9f4a);
            color: #ffffff;
            border-color: transparent;
            box-shadow: 0 4px 15px rgba(255, 184, 77, 0.35);
        }

        .btn-add {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: #fff;
            border: none;
            padding: 10px 22px;
            border-radius: 40px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            text-decoration: none;
            transition: 0.3s;
            box-shadow: 0 6px 18px rgba(40, 167, 69, 0.25);
        }
        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(40, 167, 69, 0.4);
            color: #fff;
        }

        /* ===== TABLE ===== */
        .table-wrapper {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #eef0f4;
            overflow: hidden;
        }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table thead { background: #f9fafc; }
        .data-table th {
            padding: 13px 14px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #8a94a6;
            border-bottom: 1px solid #eef0f4;
            white-space: nowrap;
        }
        .data-table tbody td {
            padding: 11px 14px;
            font-size: 13px;
            color: #2a3040;
            border-bottom: 1px solid #f4f6fa;
            vertical-align: middle;
        }
        .data-table tbody tr { transition: background 0.15s; }
        .data-table tbody tr:hover { background: #f9fafc; }
        .data-table tbody tr:last-child td { border-bottom: none; }
        .data-table tbody tr.removing { opacity: 0.3; pointer-events: none; transition: 0.3s; }

        /* ID badge */
        .id-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            background: #f3eefe;
            border: 1px solid #e0d5fb;
            border-radius: 9px;
            font-size: 11px;
            font-weight: 800;
            color: #8b5cf6;
        }

        /* Thumbnail */
        .thumb-cell { cursor: pointer; }
        .thumb-img {
            width: 42px;
            height: 55px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #ffe4b3;
            background: #f4f6fa;
            transition: 0.3s;
            display: block;
        }
        .thumb-cell:hover .thumb-img {
            border-color: #ffb84d;
            transform: scale(1.08);
            box-shadow: 0 8px 20px rgba(255, 184, 77, 0.3);
        }

        /* Customer */
        .customer-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .customer-photo {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #ffd9a0;
            flex-shrink: 0;
            box-shadow: 0 3px 10px rgba(255, 184, 77, 0.2);
        }
        .customer-initial {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ffb84d, #ff9f4a);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 14px;
            flex-shrink: 0;
            box-shadow: 0 3px 10px rgba(255, 184, 77, 0.3);
            text-transform: uppercase;
        }
        .customer-info h6 {
            color: #1a1a2e;
            font-size: 13px;
            font-weight: 700;
            margin: 0 0 2px 0;
            line-height: 1.2;
        }
        .customer-info p {
            color: #8a94a6;
            font-size: 10px;
            margin: 0;
            line-height: 1.2;
        }
        .customer-info p i { color: #28a745; margin-right: 2px; }

        /* Status */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }
        .status-pill::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: block;
        }
        .status-pill.active {
            background: #e8f9ec;
            color: #1e7e34;
            border: 1px solid #b8e6c2;
        }
        .status-pill.active::before {
            background: #28a745;
            box-shadow: 0 0 6px #28a745;
        }
        .status-pill.inactive {
            background: #fdecee;
            color: #b02a37;
            border: 1px solid #f5c2c7;
        }
        .status-pill.inactive::before { background: #dc3545; }

        /* Order */
        .order-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 30px;
            height: 30px;
            padding: 0 9px;
            background: #fff8e8;
            border: 1px solid #ffe4b3;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 800;
            color: #e68a00;
        }

        /* Date */
        .date-cell {
            font-size: 11px;
            color: #8a94a6;
            display: flex;
            flex-direction: column;
            gap: 1px;
        }
        .date-cell .date-part {
            font-weight: 700;
            color: #4a5268;
        }

        /* Actions */
        .action-btns {
            display: flex;
            gap: 6px;
            justify-content: center;
        }
        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            transition: all 0.25s;
            text-decoration: none;
        }
        .action-btn:hover { transform: translateY(-2px); }
        .btn-edit {
            background: #fff8e8;
            color: #e68a00;
            border: 1px solid #ffe4b3;
        }
        .btn-edit:hover {
            background: #ffb84d;
            color: #fff;
            border-color: transparent;
            box-shadow: 0 6px 15px rgba(255, 184, 77, 0.35);
        }
        .btn-toggle {
            background: #e6f7f9;
            color: #0d8a9e;
            border: 1px solid #b8e6ee;
        }
        .btn-toggle:hover {
            background: #17a2b8;
            color: #fff;
            border-color: transparent;
            box-shadow: 0 6px 15px rgba(23, 162, 184, 0.35);
        }
        .btn-delete {
            background: #fdecee;
            color: #b02a37;
            border: 1px solid #f5c2c7;
        }
        .btn-delete:hover {
            background: #dc3545;
            color: #fff;
            border-color: transparent;
            box-shadow: 0 6px 15px rgba(220, 53, 69, 0.35);
        }

        /* ============================================================ */
        /* ===== PAGINATION - SINGLE LINE ===== */
        /* ============================================================ */
        .cr-pagination-wrap {
            margin-top: 22px;
            padding-top: 20px;
            border-top: 1px solid #eef0f4;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
        }
        .cr-pagination-info {
            color: #8a94a6;
            font-size: 12px;
            font-weight: 500;
            white-space: nowrap;
        }
        .cr-pagination-info strong {
            color: #1a1a2e;
            font-weight: 700;
        }
        .cr-pagination {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: nowrap;
            overflow-x: auto;
            padding: 2px 0;
        }
        .cr-page-btn {
            min-width: 36px;
            height: 36px;
            padding: 0 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
            border: 1px solid #eef0f4;
            border-radius: 9px;
            color: #5a6478;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s;
            cursor: pointer;
            font-family: inherit;
            flex-shrink: 0;
        }
        .cr-page-btn:hover:not(.disabled):not(.active) {
            background: #fff8e8;
            border-color: #ffd9a0;
            color: #e68a00;
            transform: translateY(-1px);
        }
        .cr-page-btn.active {
            background: linear-gradient(135deg, #ffb84d, #ff9f4a);
            border-color: transparent;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(255, 184, 77, 0.4);
            cursor: default;
        }
        .cr-page-btn.disabled {
            opacity: 0.35;
            cursor: not-allowed;
            pointer-events: none;
        }
        .cr-page-btn i { font-size: 11px; }
        .cr-page-dots {
            min-width: 26px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #b0b8c8;
            font-weight: 700;
            font-size: 13px;
            user-select: none;
            flex-shrink: 0;
        }

        /* Empty state */
        .empty-state {
            background: #f9fafc;
            color: #8a94a6;
            padding: 60px 20px;
            text-align: center;
            font-size: 14px;
            border: 2px dashed #eef0f4;
            border-radius: 14px;
        }
        .empty-state i {
            font-size: 48px;
            display: block;
            margin-bottom: 15px;
            color: #d0d5e0;
        }
        .empty-state a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 15px;
            background: linear-gradient(135deg, #ffb84d, #ff9f4a);
            color: #ffffff;
            padding: 10px 24px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
            box-shadow: 0 6px 18px rgba(255, 184, 77, 0.3);
        }
        .empty-state a:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 184, 77, 0.4);
        }

        /* Toast */
        .toast-container {
            position: fixed;
            bottom: 25px;
            right: 25px;
            z-index: 99999;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .toast {
            background: #1a1a2e;
            color: #fff;
            padding: 14px 22px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
            transform: translateX(400px);
            transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            font-size: 14px;
            font-weight: 600;
            min-width: 260px;
        }
        .toast.show { transform: translateX(0); }
        .toast-success { background: linear-gradient(135deg, #28a745, #1e7e34); }
        .toast-error { background: linear-gradient(135deg, #dc3545, #c82333); }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f4f6fa; border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #d0d5e0; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #b0b8c8; }

        /* ============================================================ */
        /* ===== RESPONSIVE ===== */
        /* ============================================================ */
        @media (max-width: 992px) {
            .main-content { margin-left: 0 !important; padding: 15px; }
        }
        @media (max-width: 768px) {
            .card { padding: 18px; border-radius: 16px; }
            .data-table th, .data-table td { padding: 8px 8px; font-size: 12px; }
            .thumb-img { width: 35px; height: 48px; }
            .id-badge { width: 28px; height: 28px; font-size: 10px; }
            .action-btn { width: 28px; height: 28px; font-size: 11px; }
            .customer-photo, .customer-initial { width: 30px; height: 30px; font-size: 12px; }
            .cr-pagination-wrap {
                flex-direction: column;
                align-items: flex-start;
            }
            .cr-pagination-info { order: 2; }
            .cr-pagination { order: 1; width: 100%; }
        }
        @media (max-width: 576px) {
            .data-table th:nth-child(6),
            .data-table td:nth-child(6) { display: none; }
            .cr-page-btn { min-width: 32px; height: 32px; padding: 0 8px; font-size: 11px; }
            .page-header-text h1 { font-size: 18px; }
        }
    </style>
</head>
<body>

<?php include '../../includes/sidebar.php'; ?>
<?php include '../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">

    <div class="card">

        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-left">
                <div class="page-header-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="page-header-text">
                    <h1>Customer Reviews</h1>
                    <p>Manage customer review images & photos</p>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tab-header">
            <div class="tabs">
                <a href="/admin/review" class="tab-btn active">
                    <i class="fas fa-list"></i> All (<?php echo $total_count; ?>)
                </a>
                <a href="/admin/review/add" class="tab-btn">
                    <i class="fas fa-plus-circle"></i> Add New
                </a>
            </div>
            <a href="/admin/review/add" class="btn-add">
                <i class="fas fa-cloud-upload-alt"></i> Upload Review
            </a>
        </div>

        <!-- Table -->
        <div class="table-wrapper">
            <?php if (count($reviews) > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:55px; text-align:center;">ID</th>
                        <th style="width:75px;">Screenshot</th>
                        <th>Customer</th>
                        <th style="width:70px; text-align:center;">Order</th>
                        <th style="width:115px; text-align:center;">Status</th>
                        <th style="width:110px;">Date</th>
                        <th style="width:130px; text-align:center;">Actions</th>
                    </tr>
                </thead>
                <tbody id="reviewTbody">
                    <?php foreach ($reviews as $r):
                        $is_active = ($r['status'] == 'active');
                        $img_src = !empty($r['image']) 
                            ? rtrim($site_url,'/') . '/' . ltrim($r['image'],'/') 
                            : rtrim($site_url,'/') . '/assets/images/no-image.png';
                        $photo_src = !empty($r['customer_photo']) 
                            ? rtrim($site_url,'/') . '/' . ltrim($r['customer_photo'],'/') 
                            : '';
                        $created_ts = !empty($r['created_at']) ? strtotime($r['created_at']) : time();
                        $customer = !empty($r['customer_name']) ? $r['customer_name'] : 'Verified Customer';
                        $initial = !empty($r['customer_name']) ? strtoupper(substr($r['customer_name'], 0, 1)) : 'U';
                    ?>
                    <tr data-review-id="<?php echo (int)$r['id']; ?>">
                        <td style="text-align:center;">
                            <span class="id-badge">#<?php echo (int)$r['id']; ?></span>
                        </td>
                        <td>
                            <div class="thumb-cell" onclick="window.open('<?php echo htmlspecialchars($img_src); ?>', '_blank')" title="View full screenshot">
                                <img src="<?php echo htmlspecialchars($img_src); ?>" 
                                     class="thumb-img"
                                     alt="Review #<?php echo (int)$r['id']; ?>"
                                     onerror="this.src='<?php echo rtrim($site_url,'/'); ?>/assets/images/no-image.png'">
                            </div>
                        </td>
                        <td>
                            <div class="customer-cell">
                                <?php if ($photo_src): ?>
                                    <img src="<?php echo htmlspecialchars($photo_src); ?>" 
                                         class="customer-photo" 
                                         alt="<?php echo htmlspecialchars($customer); ?>"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="customer-initial" style="display:none;"><?php echo $initial; ?></div>
                                <?php else: ?>
                                    <div class="customer-initial"><?php echo $initial; ?></div>
                                <?php endif; ?>
                                <div class="customer-info">
                                    <h6><?php echo htmlspecialchars($customer); ?></h6>
                                    <p><i class="fas fa-check-circle"></i> Verified</p>
                                </div>
                            </div>
                        </td>
                        <td style="text-align:center;">
                            <span class="order-badge"><?php echo (int)$r['order_position']; ?></span>
                        </td>
                        <td style="text-align:center;">
                            <span class="status-pill <?php echo $is_active ? 'active' : 'inactive'; ?>">
                                <?php echo $is_active ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td>
                            <div class="date-cell">
                                <span class="date-part"><?php echo date('d M Y', $created_ts); ?></span>
                                <span><?php echo date('h:i A', $created_ts); ?></span>
                            </div>
                        </td>
                        <td style="text-align:center;">
                            <div class="action-btns">
                                <a href="/admin/review/edit?id=<?php echo (int)$r['id']; ?>" 
                                   class="action-btn btn-edit" 
                                   title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" 
                                        class="action-btn btn-toggle"
                                        data-review-id="<?php echo (int)$r['id']; ?>"
                                        onclick="toggleStatus(this)"
                                        title="<?php echo $is_active ? 'Disable' : 'Enable'; ?>">
                                    <i class="fas fa-power-off"></i>
                                </button>
                                <button type="button" 
                                        class="action-btn btn-delete"
                                        data-review-id="<?php echo (int)$r['id']; ?>"
                                        onclick="deleteReview(this)"
                                        title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- ===== PAGINATION (Single line) ===== -->
            <?php if ($total_pages > 1): ?>
            <div class="cr-pagination-wrap">
                <div class="cr-pagination-info">
                    Showing <strong><?php echo $offset + 1; ?></strong>–<strong><?php echo min($offset + $per_page, $total_count); ?></strong>
                    of <strong><?php echo $total_count; ?></strong>
                </div>
                <div class="cr-pagination">
                    <!-- First -->
                    <?php if ($page > 2): ?>
                        <a href="<?php echo pageUrl(1); ?>" class="cr-page-btn" title="First"><i class="fas fa-angle-double-left"></i></a>
                    <?php else: ?>
                        <span class="cr-page-btn disabled"><i class="fas fa-angle-double-left"></i></span>
                    <?php endif; ?>

                    <!-- Prev -->
                    <?php if ($page > 1): ?>
                        <a href="<?php echo pageUrl($page - 1); ?>" class="cr-page-btn" title="Previous"><i class="fas fa-angle-left"></i></a>
                    <?php else: ?>
                        <span class="cr-page-btn disabled"><i class="fas fa-angle-left"></i></span>
                    <?php endif; ?>

                    <!-- Numbers -->
                    <?php 
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);

                    if ($start > 1): 
                    ?>
                        <a href="<?php echo pageUrl(1); ?>" class="cr-page-btn">1</a>
                        <?php if ($start > 2): ?>
                            <span class="cr-page-dots">···</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $start; $i <= $end; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="cr-page-btn active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="<?php echo pageUrl($i); ?>" class="cr-page-btn"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($end < $total_pages): ?>
                        <?php if ($end < $total_pages - 1): ?>
                            <span class="cr-page-dots">···</span>
                        <?php endif; ?>
                        <a href="<?php echo pageUrl($total_pages); ?>" class="cr-page-btn"><?php echo $total_pages; ?></a>
                    <?php endif; ?>

                    <!-- Next -->
                    <?php if ($page < $total_pages): ?>
                        <a href="<?php echo pageUrl($page + 1); ?>" class="cr-page-btn" title="Next"><i class="fas fa-angle-right"></i></a>
                    <?php else: ?>
                        <span class="cr-page-btn disabled"><i class="fas fa-angle-right"></i></span>
                    <?php endif; ?>

                    <!-- Last -->
                    <?php if ($page < $total_pages - 1): ?>
                        <a href="<?php echo pageUrl($total_pages); ?>" class="cr-page-btn" title="Last"><i class="fas fa-angle-double-right"></i></a>
                    <?php else: ?>
                        <span class="cr-page-btn disabled"><i class="fas fa-angle-double-right"></i></span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-image"></i>
                <p>No customer reviews uploaded yet.</p>
                <a href="/admin/review/add">
                    <i class="fas fa-cloud-upload-alt"></i> Upload First Review
                </a>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script>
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

function deleteReview(btn) {
    if (!confirm('Delete this review? This action cannot be undone!')) return;

    var id = btn.getAttribute('data-review-id');
    var row = document.querySelector('tr[data-review-id="' + id + '"]');

    btn.disabled = true;
    var originalHTML = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    var fd = new FormData();
    fd.append('ajax_delete_review', '1');
    fd.append('review_id', id);

    fetch(window.location.pathname + window.location.search, {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            showToast('Review deleted!', 'success');
            if (row) {
                row.classList.add('removing');
                setTimeout(function() {
                    row.remove();
                    location.reload();
                }, 400);
            }
        } else {
            showToast(data.message || 'Delete failed', 'error');
            btn.disabled = false;
            btn.innerHTML = originalHTML;
        }
    })
    .catch(function(err) {
        console.error(err);
        showToast('Network error', 'error');
        btn.disabled = false;
        btn.innerHTML = originalHTML;
    });
}

function toggleStatus(btn) {
    var id = btn.getAttribute('data-review-id');
    var row = document.querySelector('tr[data-review-id="' + id + '"]');
    btn.disabled = true;
    var originalHTML = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    var fd = new FormData();
    fd.append('ajax_toggle_status', '1');
    fd.append('review_id', id);

    fetch(window.location.pathname + window.location.search, {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        btn.disabled = false;
        if (data.success) {
            var isNowActive = (data.status === 'active');
            var pill = row.querySelector('.status-pill');
            if (pill) {
                pill.className = 'status-pill ' + (isNowActive ? 'active' : 'inactive');
                pill.textContent = isNowActive ? 'Active' : 'Inactive';
            }
            btn.innerHTML = originalHTML;
            showToast('Status updated!', 'success');
        } else {
            btn.innerHTML = originalHTML;
            showToast(data.message || 'Failed', 'error');
        }
    })
    .catch(function(err) {
        console.error(err);
        btn.disabled = false;
        btn.innerHTML = originalHTML;
        showToast('Network error', 'error');
    });
}

(function() {
    var main = document.getElementById('adminMainContent');
    function update() {
        var side = document.getElementById('techSidebar');
        if (side && side.classList.contains('collapsed')) {
            if (main) main.classList.add('collapsed');
        } else {
            if (main) main.classList.remove('collapsed');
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