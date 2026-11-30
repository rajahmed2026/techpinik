<?php
// =============================================
// FAQ PAGE - TECH PINIK ADMIN (Bilingual ENG/BAN)
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
$config_file = __DIR__ . '/../../../config/config.php';
if (file_exists($config_file)) {
    require_once $config_file;
}

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../../login.php');
    exit;
}

// ===== GET DATABASE CONNECTION =====
if (!function_exists('getDB')) {
    die('getDB() function not found! Please check config.php');
}
$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;
$site_url = SITE_URL;

// ===== CREATE FAQ TABLE IF NOT EXISTS =====
$conn->query("CREATE TABLE IF NOT EXISTS `faqs` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `category` varchar(50) NOT NULL,
    `question_en` text NOT NULL,
    `question_bn` text NOT NULL,
    `answer_en` text NOT NULL,
    `answer_bn` text NOT NULL,
    `order_position` int(11) DEFAULT 0,
    `status` varchar(20) DEFAULT 'active',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `category` (`category`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// ===== GET VISITOR DATA FOR TOPBAR =====
if (!isset($_SESSION['today_visitor']) || !isset($_SESSION['total_visitor'])) {
    $counter_file = __DIR__ . '/../../data/visitor_counter.json';
    if (file_exists($counter_file)) {
        $data = json_decode(file_get_contents($counter_file), true);
        $today_visitor = $data['today'] ?? 0;
        $total_visitor = $data['total'] ?? 0;
        $_SESSION['today_visitor'] = $today_visitor;
        $_SESSION['total_visitor'] = $total_visitor;
    } else {
        $today_visitor = 0;
        $total_visitor = 0;
    }
} else {
    $today_visitor = $_SESSION['today_visitor'];
    $total_visitor = $_SESSION['total_visitor'];
}

// ===== PAGINATION =====
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// ===== SEARCH =====
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where = "";
if (!empty($search)) {
    $search_escaped = $conn->real_escape_string($search);
    $where = "WHERE question_en LIKE '%$search_escaped%' OR question_bn LIKE '%$search_escaped%' OR answer_en LIKE '%$search_escaped%' OR answer_bn LIKE '%$search_escaped%'";
}

// ===== CATEGORY FILTER =====
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
if (!empty($category_filter) && $category_filter !== 'all') {
    $cat_escaped = $conn->real_escape_string($category_filter);
    $where = empty($where) ? "WHERE category = '$cat_escaped'" : $where . " AND category = '$cat_escaped'";
}

// ===== STATUS FILTER =====
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
if (!empty($status_filter) && $status_filter !== 'all') {
    $status_escaped = $conn->real_escape_string($status_filter);
    $where = empty($where) ? "WHERE status = '$status_escaped'" : $where . " AND status = '$status_escaped'";
}

// ===== GET TOTAL FAQS =====
$count_query = "SELECT COUNT(*) as total FROM faqs $where";
$total_result = $conn->query($count_query);
$total_faqs = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_faqs / $limit);

// ===== GET FAQS =====
$query = "SELECT * FROM faqs $where ORDER BY order_position ASC, id DESC LIMIT $offset, $limit";
$faqs = $conn->query($query);

// ===== GET CATEGORIES WITH COUNTS =====
$categories_query = "SELECT category, COUNT(*) as count FROM faqs GROUP BY category ORDER BY category";
$categories_result = $conn->query($categories_query);
$categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $categories[] = $row;
}

// ==================== AJAX HANDLERS ====================

// AJAX: Toggle FAQ status
if (isset($_GET['ajax_toggle_status'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['id']);
    $status = $_GET['status'] === 'active' ? 'inactive' : 'active';
    $conn->query("UPDATE faqs SET status = '$status' WHERE id = $id");
    echo json_encode(['success' => true, 'new_status' => $status]);
    exit;
}

// AJAX: Update order
if (isset($_POST['ajax_update_order'])) {
    header('Content-Type: application/json');
    $ids = json_decode($_POST['ids'] ?? '[]', true);
    if (is_array($ids)) {
        foreach ($ids as $index => $id) {
            $pos = $index + 1;
            $conn->query("UPDATE faqs SET order_position = $pos WHERE id = $id");
        }
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit;
}

// ==================== POST HANDLERS ====================

// Add FAQ
if (isset($_POST['add_faq'])) {
    $category = $conn->real_escape_string($_POST['category']);
    $question_en = $conn->real_escape_string($_POST['question_en']);
    $question_bn = $conn->real_escape_string($_POST['question_bn']);
    $answer_en = $conn->real_escape_string($_POST['answer_en']);
    $answer_bn = $conn->real_escape_string($_POST['answer_bn']);
    $status = $conn->real_escape_string($_POST['status']);

    $order_query = $conn->query("SELECT MAX(order_position) as max_order FROM faqs");
    $max_order = $order_query->fetch_assoc()['max_order'] ?? 0;
    $order_position = $max_order + 1;

    $conn->query("INSERT INTO faqs (category, question_en, question_bn, answer_en, answer_bn, status, order_position) 
                   VALUES ('$category', '$question_en', '$question_bn', '$answer_en', '$answer_bn', '$status', '$order_position')");
    
    header("Location: faq?added=1");
    exit;
}

// Edit FAQ
if (isset($_POST['edit_faq'])) {
    $id = intval($_POST['faq_id']);
    $category = $conn->real_escape_string($_POST['category']);
    $question_en = $conn->real_escape_string($_POST['question_en']);
    $question_bn = $conn->real_escape_string($_POST['question_bn']);
    $answer_en = $conn->real_escape_string($_POST['answer_en']);
    $answer_bn = $conn->real_escape_string($_POST['answer_bn']);
    $status = $conn->real_escape_string($_POST['status']);

    $conn->query("UPDATE faqs SET 
                   category = '$category',
                   question_en = '$question_en',
                   question_bn = '$question_bn',
                   answer_en = '$answer_en',
                   answer_bn = '$answer_bn',
                   status = '$status'
                   WHERE id = $id");
    
    header("Location: faq?updated=1");
    exit;
}

// Delete FAQ
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM faqs WHERE id = $id");
    header("Location: faq?deleted=1");
    exit;
}

// Bulk Delete
if (isset($_POST['bulk_delete'])) {
    $ids = $_POST['faq_ids'] ?? [];
    if (!empty($ids)) {
        $ids_imploded = implode(',', array_map('intval', $ids));
        $conn->query("DELETE FROM faqs WHERE id IN ($ids_imploded)");
        header("Location: faq?deleted=1");
        exit;
    }
}

// ===== LANGUAGE SELECTION =====
$lang = isset($_GET['lang']) ? $_GET['lang'] : 'bn';
if (!in_array($lang, ['en', 'bn'])) {
    $lang = 'bn';
}

// ===== PAGE TITLE =====
$page_title = $lang === 'bn' ? 'FAQ ম্যানেজার - টেকপিনিক' : 'FAQ Manager - TechPinik';

// ===== VIEW FRONTEND LINK =====
$frontend_faq_url = rtrim(SITE_URL, '/') . '/faq';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?php echo $page_title; ?></title>
    
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="shortcut icon" href="/favicon.ico">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            background-attachment: fixed;
            min-height: 100vh;
        }
        .main-content { 
            margin-top: 70px; 
            margin-left: 260px;
            padding: 25px; 
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .main-content.collapsed { margin-left: 70px; }
        
        .card { 
            background: rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(20px);
            border-radius: 24px; 
            padding: 30px; 
            margin-bottom: 25px; 
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .card-header { 
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        .card-header h3 { 
            font-size: 22px; 
            color: #ffffff; 
            display: flex; 
            align-items: center; 
            gap: 12px; 
        }
        .card-header h3 i { 
            color: #f7c948; 
            background: rgba(247, 201, 72, 0.15);
            padding: 10px;
            border-radius: 12px;
        }
        .card-header p { 
            color: rgba(255, 255, 255, 0.5); 
            font-size: 13px; 
            margin-top: 8px;
            margin-left: 50px;
        }
        
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }
        .toolbar-left { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .toolbar-right { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        
        .btn-primary { 
            background: linear-gradient(135deg, #2ecc71, #27ae60); 
            color: white; 
            border: none; 
            padding: 10px 24px; 
            border-radius: 50px; 
            cursor: pointer; 
            font-size: 13px; 
            font-weight: 600; 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            transition: all 0.3s; 
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.2);
            text-decoration: none;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 25px rgba(46, 204, 113, 0.4); }
        .btn-danger {
            background: rgba(231, 76, 60, 0.15);
            color: #ff7675;
            border: 1px solid rgba(231, 76, 60, 0.2);
            padding: 8px 18px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.3s;
        }
        .btn-danger:hover { background: rgba(231, 76, 60, 0.25); transform: translateY(-2px); }
        .btn-danger:disabled { opacity: 0.4; cursor: not-allowed; transform: none; }
        .btn-view-frontend {
            background: rgba(52, 152, 219, 0.15);
            color: #5dade2;
            border: 1px solid rgba(52, 152, 219, 0.2);
            padding: 8px 18px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.3s;
            text-decoration: none;
        }
        .btn-view-frontend:hover { background: rgba(52, 152, 219, 0.25); transform: translateY(-2px); }
        
        .lang-switcher-wrapper { display: inline-flex; }
        .lang-switcher {
            display: inline-flex;
            background: rgba(255, 255, 255, 0.06);
            border-radius: 30px;
            padding: 3px;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .lang-switcher a {
            padding: 6px 18px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            color: rgba(255, 255, 255, 0.5);
            transition: all 0.3s ease;
            border-radius: 30px;
            text-transform: uppercase;
        }
        .lang-switcher a.active {
            background: linear-gradient(135deg, #f7c948, #f5a623);
            color: #1a1a2e;
            box-shadow: 0 2px 15px rgba(247, 201, 72, 0.25);
        }
        .lang-switcher a:hover:not(.active) { color: #fff; }
        
        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
            padding: 16px 20px;
            background: rgba(255, 255, 255, 0.04);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.06);
            align-items: center;
        }
        .filter-bar select, .filter-bar input {
            padding: 10px 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.06);
            color: #ffffff;
            font-size: 13px;
            transition: 0.3s;
            min-width: 150px;
        }
        .filter-bar select:focus, .filter-bar input:focus {
            outline: none;
            border-color: #f7c948;
            background: rgba(255, 255, 255, 0.1);
            box-shadow: 0 0 0 4px rgba(247, 201, 72, 0.08);
        }
        .filter-bar select option { background: #1a1a2e; color: #ffffff; }
        .filter-bar .search-wrapper {
            position: relative;
            flex: 1;
            min-width: 200px;
        }
        .filter-bar .search-wrapper input {
            width: 100%;
            padding-left: 40px;
        }
        .filter-bar .search-wrapper i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.3);
        }
        .filter-bar .clear-btn {
            padding: 8px 16px;
            border-radius: 30px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            background: transparent;
            color: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            transition: 0.3s;
            font-size: 13px;
        }
        .filter-bar .clear-btn:hover { background: rgba(255, 255, 255, 0.08); color: #fff; }
        .filter-stats {
            color: rgba(255, 255, 255, 0.4);
            font-size: 13px;
            padding: 5px 10px;
            white-space: nowrap;
        }
        
        .table-wrapper { 
            overflow-x: auto; 
            border-radius: 16px; 
            border: 1px solid rgba(255, 255, 255, 0.06);
            background: rgba(255, 255, 255, 0.03);
        }
        .faq-table { 
            width: 100%; 
            border-collapse: collapse; 
            min-width: 900px;
        }
        .faq-table th { 
            background: rgba(255, 255, 255, 0.05); 
            padding: 14px 18px; 
            text-align: left; 
            font-weight: 600; 
            font-size: 11px; 
            color: #f7c948; 
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .faq-table td { 
            padding: 14px 18px; 
            text-align: left; 
            font-size: 13px; 
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
            vertical-align: middle; 
            color: rgba(255, 255, 255, 0.85);
        }
        .faq-table tr:hover { background: rgba(255, 255, 255, 0.04); }
        .faq-table tr:last-child td { border-bottom: none; }
        .faq-table .drag-handle {
            cursor: grab;
            color: rgba(255, 255, 255, 0.2);
            font-size: 16px;
            padding: 4px;
            transition: 0.3s;
        }
        .faq-table .drag-handle:hover { color: #f7c948; }
        .faq-table .drag-handle:active { cursor: grabbing; }
        
        .serial-number { font-weight: 700; color: #f7c948; }
        .category-badge { 
            padding: 4px 14px; 
            border-radius: 20px; 
            font-size: 10px; 
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            display: inline-block;
        }
        .cat-ordering { background: rgba(52, 152, 219, 0.15); color: #5dade2; }
        .cat-payment { background: rgba(46, 204, 113, 0.15); color: #6ddb9f; }
        .cat-shipping { background: rgba(155, 89, 182, 0.15); color: #af7ac5; }
        .cat-returns { background: rgba(231, 76, 60, 0.15); color: #ff7675; }
        .cat-account { background: rgba(241, 196, 15, 0.15); color: #f7c948; }
        
        .status-badge { 
            padding: 4px 14px; 
            border-radius: 20px; 
            font-size: 10px; 
            display: inline-block; 
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            cursor: pointer;
            transition: 0.3s;
        }
        .status-active { background: rgba(46, 204, 113, 0.15); color: #6ddb9f; }
        .status-inactive { background: rgba(231, 76, 60, 0.15); color: #ff7675; }
        .status-badge:hover { opacity: 0.7; }
        
        .faq-question-preview {
            max-width: 250px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-weight: 500;
        }
        .faq-answer-preview {
            max-width: 250px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: rgba(255, 255, 255, 0.6);
            font-size: 12px;
        }
        .lang-label {
            display: inline-block;
            padding: 1px 8px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.08);
            color: rgba(255, 255, 255, 0.4);
            margin-right: 4px;
        }
        
        .action-buttons { display: flex; gap: 6px; flex-wrap: nowrap; }
        .action-btn { 
            padding: 5px 12px; 
            border-radius: 30px; 
            text-decoration: none; 
            font-size: 11px; 
            font-weight: 600; 
            display: inline-flex; 
            align-items: center; 
            gap: 4px; 
            transition: all 0.3s; 
            border: none; 
            cursor: pointer; 
            white-space: nowrap; 
        }
        .action-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
        .btn-edit { background: rgba(247, 201, 72, 0.15); color: #f7c948; }
        .btn-edit:hover { background: rgba(247, 201, 72, 0.25); }
        .btn-delete { background: rgba(231, 76, 60, 0.15); color: #ff7675; text-decoration: none; }
        .btn-delete:hover { background: rgba(231, 76, 60, 0.25); }
        .checkbox-col { width: 40px; text-align: center; }
        .checkbox-col input[type="checkbox"] { accent-color: #f7c948; width: 16px; height: 16px; cursor: pointer; }
        
        .pagination-wrapper {
            margin-top: 25px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 4px;
            flex-wrap: wrap;
        }
        .pagination a, .pagination span {
            padding: 8px 14px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s;
            background: rgba(255, 255, 255, 0.05);
            color: rgba(255, 255, 255, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.06);
            min-width: 38px;
            text-align: center;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .pagination a:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            transform: translateY(-2px);
            border-color: rgba(255, 255, 255, 0.1);
        }
        .pagination .active {
            background: linear-gradient(135deg, #f7c948, #f5a623);
            color: #1a1a2e;
            border-color: transparent;
            box-shadow: 0 4px 15px rgba(247, 201, 72, 0.3);
        }
        .pagination .disabled { opacity: 0.3; cursor: not-allowed; transform: none !important; }
        .pagination .pagination-arrow { padding: 8px 16px; font-size: 13px; }
        .pagination .pagination-dots {
            background: transparent;
            border: none;
            color: rgba(255, 255, 255, 0.3);
            min-width: 30px;
            cursor: default;
        }
        .pagination-info {
            color: rgba(255, 255, 255, 0.4);
            font-size: 13px;
            padding: 6px 16px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.04);
        }
        
        .alert {
            padding: 16px 24px;
            border-radius: 16px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideDown 0.4s ease;
            background: rgba(46, 204, 113, 0.15);
            color: #6ddb9f;
            border-left: 4px solid #2ecc71;
        }
        .alert-close { background: none; border: none; font-size: 22px; cursor: pointer; opacity: 0.6; color: #fff; transition: 0.3s; }
        .alert-close:hover { opacity: 1; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-30px); } to { opacity: 1; transform: translateY(0); } }
        
        .empty-state { text-align: center; padding: 60px 20px; color: rgba(255, 255, 255, 0.35); }
        .empty-state i { font-size: 48px; margin-bottom: 15px; color: rgba(255, 255, 255, 0.08); }
        .empty-state p { font-size: 15px; }
        .empty-state small { display: block; margin-top: 10px; color: rgba(255, 255, 255, 0.2); font-size: 12px; }
        
        .modal { 
            display: none; 
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(10px);
            z-index: 1000000; 
            align-items: center; 
            justify-content: center; 
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .modal-content { 
            background: rgba(30, 28, 58, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px; 
            width: 92%; 
            max-width: 700px; 
            max-height: 90vh;
            overflow-y: auto;
            padding: 30px; 
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.5);
            animation: slideUp 0.3s ease;
        }
        .modal-content::-webkit-scrollbar { width: 4px; }
        .modal-content::-webkit-scrollbar-thumb { background: rgba(247, 201, 72, 0.3); border-radius: 10px; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .modal-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 25px; 
            padding-bottom: 15px; 
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        .modal-header h3 { color: #f7c948; font-size: 20px; font-weight: 700; }
        .modal-close { 
            background: rgba(255, 255, 255, 0.06); 
            border: none; 
            width: 36px;
            height: 36px;
            border-radius: 50%;
            font-size: 20px; 
            cursor: pointer; 
            color: rgba(255, 255, 255, 0.5); 
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .modal-close:hover { color: #ffffff; background: rgba(255, 255, 255, 0.12); }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 13px; color: rgba(255, 255, 255, 0.7); }
        .form-group label .req { color: #ff7675; }
        .form-group input, .form-group select, .form-group textarea { 
            width: 100%; 
            padding: 12px 16px; 
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            color: #ffffff;
            font-size: 14px;
            transition: 0.3s;
            font-family: 'Inter', sans-serif;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #f7c948;
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 4px rgba(247, 201, 72, 0.08);
        }
        .form-group select option { background: #1a1a2e; color: #ffffff; }
        .form-group textarea { min-height: 80px; resize: vertical; }
        .form-group .lang-hint { font-size: 11px; color: rgba(255, 255, 255, 0.3); margin-top: 4px; }
        .form-group .lang-hint .lang-tag {
            display: inline-block;
            padding: 0 8px;
            border-radius: 4px;
            background: rgba(255, 255, 255, 0.06);
            font-weight: 600;
        }
        
        .btn-submit { 
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            border: none; 
            padding: 14px 20px; 
            border-radius: 12px; 
            cursor: pointer; 
            margin-top: 10px; 
            width: 100%;
            font-weight: 700;
            font-size: 14px;
            transition: 0.3s;
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.2);
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 25px rgba(46, 204, 113, 0.4); }
        .btn-submit-update {
            background: linear-gradient(135deg, #f7c948, #f5a623);
            color: #1a1a2e;
            box-shadow: 0 4px 15px rgba(247, 201, 72, 0.2);
        }
        .btn-submit-update:hover { box-shadow: 0 6px 25px rgba(247, 201, 72, 0.4); }
        
        .faq-table .dragging { opacity: 0.3; background: rgba(247, 201, 72, 0.05); }
        .faq-table .drag-over td { border-bottom: 2px solid #f7c948; }
        
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.03); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(247, 201, 72, 0.3); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(247, 201, 72, 0.5); }
        
        @media (max-width: 992px) {
            .main-content { margin-left: 0 !important; padding: 15px; }
            .main-content.collapsed { margin-left: 0 !important; }
            .card { padding: 20px; }
            .form-row { grid-template-columns: 1fr; }
            .toolbar { flex-direction: column; align-items: stretch; }
            .toolbar-left, .toolbar-right { width: 100%; justify-content: center; }
        }
        @media (max-width: 576px) {
            .action-buttons { flex-direction: column; gap: 5px; }
            .modal-content { padding: 20px; margin: 15px; }
            .card { padding: 15px; }
            .pagination a, .pagination span { padding: 6px 10px; font-size: 12px; min-width: 32px; }
            .filter-bar { flex-direction: column; align-items: stretch; }
            .filter-bar .search-wrapper { min-width: auto; }
            .filter-stats { text-align: center; }
        }
        @media (max-width: 400px) { .modal-content { padding: 15px; } .faq-table { min-width: 700px; } }
    </style>
</head>
<body>

<?php include '../../includes/sidebar.php'; ?>
<?php include '../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    
    <?php if(isset($_GET['added'])): ?>
    <div class="alert">
        <span><i class="fas fa-check-circle"></i> FAQ added successfully!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if(isset($_GET['updated'])): ?>
    <div class="alert">
        <span><i class="fas fa-check-circle"></i> FAQ updated successfully!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if(isset($_GET['deleted'])): ?>
    <div class="alert">
        <span><i class="fas fa-check-circle"></i> FAQ(s) deleted successfully!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-question-circle"></i> FAQ Manager</h3>
            <p>Manage frequently asked questions in both English and Bengali</p>
        </div>
        
        <div class="toolbar">
            <div class="toolbar-left">
                <button class="btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Add FAQ
                </button>
                <button class="btn-danger" id="bulkDeleteBtn" onclick="bulkDelete()" disabled>
                    <i class="fas fa-trash"></i> Delete Selected
                </button>
            </div>
            <div class="toolbar-right">
                <a href="<?php echo $frontend_faq_url; ?>" target="_blank" class="btn-view-frontend">
                    <i class="fas fa-external-link-alt"></i> View Frontend
                </a>
                <div class="lang-switcher-wrapper">
                    <div class="lang-switcher">
                        <a href="?lang=bn<?php echo isset($_GET['page']) ? '&page='.$_GET['page'] : ''; ?><?php echo isset($_GET['search']) ? '&search='.urlencode($_GET['search']) : ''; ?><?php echo isset($_GET['category']) ? '&category='.urlencode($_GET['category']) : ''; ?><?php echo isset($_GET['status']) ? '&status='.urlencode($_GET['status']) : ''; ?>" class="<?php echo $lang === 'bn' ? 'active' : ''; ?>">বাংলা</a>
                        <a href="?lang=en<?php echo isset($_GET['page']) ? '&page='.$_GET['page'] : ''; ?><?php echo isset($_GET['search']) ? '&search='.urlencode($_GET['search']) : ''; ?><?php echo isset($_GET['category']) ? '&category='.urlencode($_GET['category']) : ''; ?><?php echo isset($_GET['status']) ? '&status='.urlencode($_GET['status']) : ''; ?>" class="<?php echo $lang === 'en' ? 'active' : ''; ?>">ENG</a>
                    </div>
                </div>
                <span class="filter-stats">Total: <?php echo $total_faqs; ?></span>
            </div>
        </div>
        
        <div class="filter-bar">
            <div class="search-wrapper">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search questions or answers..." 
                       value="<?php echo htmlspecialchars($search); ?>" 
                       onkeyup="if(event.key==='Enter') applyFilters()">
            </div>
            
            <select id="categoryFilter" onchange="applyFilters()">
                <option value="">All Categories</option>
                <option value="ordering" <?php echo $category_filter === 'ordering' ? 'selected' : ''; ?>>🛒 Ordering</option>
                <option value="payment" <?php echo $category_filter === 'payment' ? 'selected' : ''; ?>>💳 Payment</option>
                <option value="shipping" <?php echo $category_filter === 'shipping' ? 'selected' : ''; ?>>🚚 Shipping</option>
                <option value="returns" <?php echo $category_filter === 'returns' ? 'selected' : ''; ?>>🔄 Returns</option>
                <option value="account" <?php echo $category_filter === 'account' ? 'selected' : ''; ?>>👤 Account</option>
            </select>
            
            <select id="statusFilter" onchange="applyFilters()">
                <option value="">All Status</option>
                <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
            
            <button class="clear-btn" onclick="clearFilters()"><i class="fas fa-undo"></i> Reset</button>
        </div>
        
        <div class="table-wrapper">
            <form id="bulkForm" method="POST" action="faq">
                <table class="faq-table" id="faqTable">
                    <thead>
                        <tr>
                            <th width="30">
                                <input type="checkbox" id="selectAll" onchange="toggleAllCheckboxes(this)">
                            </th>
                            <th width="40">#</th>
                            <th width="40"><i class="fas fa-arrows-alt-v"></i></th>
                            <th>Category</th>
                            <th>Question</th>
                            <th>Status</th>
                            <th width="160">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="faqTableBody">
                        <?php if ($faqs && $faqs->num_rows > 0): ?>
                            <?php 
                            $serial = $offset + 1;
                            while ($faq = $faqs->fetch_assoc()): 
                                $category_class = 'cat-' . $faq['category'];
                                // JSON encode for JavaScript - এখানে সঠিকভাবে এস্কেপ করা হচ্ছে
                                $faq_json = htmlspecialchars(json_encode($faq), ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr data-id="<?php echo $faq['id']; ?>" data-order="<?php echo $faq['order_position']; ?>">
                                <td class="checkbox-col">
                                    <input type="checkbox" name="faq_ids[]" value="<?php echo $faq['id']; ?>" class="faq-checkbox" onchange="updateBulkButton()">
                                </td>
                                <td class="serial-number"><?php echo $serial++; ?></td>
                                <td><span class="drag-handle" draggable="true" data-id="<?php echo $faq['id']; ?>"><i class="fas fa-grip-vertical"></i></span></td>
                                <td>
                                    <span class="category-badge <?php echo $category_class; ?>">
                                        <?php echo ucfirst($faq['category']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="faq-question-preview">
                                        <span class="lang-label">EN</span> <?php echo htmlspecialchars($faq['question_en']); ?>
                                    </div>
                                    <div class="faq-answer-preview">
                                        <span class="lang-label">BN</span> <?php echo htmlspecialchars($faq['question_bn']); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $faq['status'] === 'active' ? 'status-active' : 'status-inactive'; ?>" 
                                          onclick="toggleStatus(<?php echo $faq['id']; ?>, '<?php echo $faq['status']; ?>')">
                                        <?php echo ucfirst($faq['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick='editFAQ(<?php echo $faq_json; ?>)' class="action-btn btn-edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <a href="?delete=<?php echo $faq['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Delete this FAQ?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="fas fa-question-circle"></i>
                                        <p>No FAQs found</p>
                                        <small>Click "Add FAQ" to create your first frequently asked question</small>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </form>
        </div>
        
        <?php if ($total_pages > 1): ?>
        <div class="pagination-wrapper">
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page-1; ?>&lang=<?php echo $lang; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category_filter); ?>&status=<?php echo urlencode($status_filter); ?>" class="pagination-arrow"><i class="fas fa-chevron-left"></i> Prev</a>
                <?php else: ?>
                    <span class="disabled pagination-arrow"><i class="fas fa-chevron-left"></i> Prev</span>
                <?php endif; ?>
                
                <?php
                $start = max(1, $page - 2);
                $end = min($total_pages, $page + 2);
                
                if ($start > 1) {
                    echo '<a href="?page=1&lang='.$lang.'&search=' . urlencode($search) . '&category=' . urlencode($category_filter) . '&status=' . urlencode($status_filter) . '">1</a>';
                    if ($start > 2) echo '<span class="pagination-dots">...</span>';
                }
                
                for ($i = $start; $i <= $end; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>&lang=<?php echo $lang; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category_filter); ?>&status=<?php echo urlencode($status_filter); ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($end < $total_pages): ?>
                    <?php if ($end < $total_pages - 1) echo '<span class="pagination-dots">...</span>'; ?>
                    <a href="?page=<?php echo $total_pages; ?>&lang=<?php echo $lang; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category_filter); ?>&status=<?php echo urlencode($status_filter); ?>"><?php echo $total_pages; ?></a>
                <?php endif; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page+1; ?>&lang=<?php echo $lang; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category_filter); ?>&status=<?php echo urlencode($status_filter); ?>" class="pagination-arrow">Next <i class="fas fa-chevron-right"></i></a>
                <?php else: ?>
                    <span class="disabled pagination-arrow">Next <i class="fas fa-chevron-right"></i></span>
                <?php endif; ?>
            </div>
            <div class="pagination-info">
                Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total_faqs); ?> of <?php echo $total_faqs; ?> FAQs
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ===== ADD/EDIT MODAL ===== -->
<div id="faqModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="faqModalTitle">Add FAQ</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form method="POST" action="faq" id="faqForm">
            <input type="hidden" name="faq_id" id="faq_id">
            
            <div class="form-row">
                <div class="form-group">
                    <label>Category <span class="req">*</span></label>
                    <select name="category" id="faq_category" required>
                        <option value="ordering">🛒 Ordering</option>
                        <option value="payment">💳 Payment</option>
                        <option value="shipping">🚚 Shipping</option>
                        <option value="returns">🔄 Returns</option>
                        <option value="account">👤 Account</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="faq_status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>Question (English) <span class="req">*</span></label>
                <input type="text" name="question_en" id="faq_question_en" required placeholder="e.g., How do I place an order?">
                <div class="lang-hint"><span class="lang-tag">EN</span> English question</div>
            </div>
            
            <div class="form-group">
                <label>Question (Bengali) <span class="req">*</span></label>
                <input type="text" name="question_bn" id="faq_question_bn" required placeholder="e.g., কীভাবে অর্ডার করব?">
                <div class="lang-hint"><span class="lang-tag">BN</span> বাংলা প্রশ্ন</div>
            </div>
            
            <div class="form-group">
                <label>Answer (English) <span class="req">*</span></label>
                <textarea name="answer_en" id="faq_answer_en" required placeholder="Write the answer in English..."></textarea>
                <div class="lang-hint"><span class="lang-tag">EN</span> English answer</div>
            </div>
            
            <div class="form-group">
                <label>Answer (Bengali) <span class="req">*</span></label>
                <textarea name="answer_bn" id="faq_answer_bn" required placeholder="বাংলায় উত্তর লিখুন..."></textarea>
                <div class="lang-hint"><span class="lang-tag">BN</span> বাংলা উত্তর</div>
            </div>
            
            <button type="submit" name="add_faq" id="faq_add_btn" class="btn-submit">Add FAQ</button>
            <button type="submit" name="edit_faq" id="faq_edit_btn" class="btn-submit btn-submit-update" style="display:none;">Update FAQ</button>
        </form>
    </div>
</div>

<script>
// ==================== MODAL ====================
function openAddModal() {
    document.getElementById('faqModalTitle').innerText = 'Add New FAQ';
    document.getElementById('faq_id').value = '';
    document.getElementById('faq_category').value = 'ordering';
    document.getElementById('faq_question_en').value = '';
    document.getElementById('faq_question_bn').value = '';
    document.getElementById('faq_answer_en').value = '';
    document.getElementById('faq_answer_bn').value = '';
    document.getElementById('faq_status').value = 'active';
    document.getElementById('faq_add_btn').style.display = 'inline-block';
    document.getElementById('faq_edit_btn').style.display = 'none';
    document.getElementById('faqModal').style.display = 'flex';
}

function editFAQ(data) {
    document.getElementById('faqModalTitle').innerText = 'Edit FAQ';
    document.getElementById('faq_id').value = data.id;
    document.getElementById('faq_category').value = data.category;
    document.getElementById('faq_question_en').value = data.question_en;
    document.getElementById('faq_question_bn').value = data.question_bn;
    document.getElementById('faq_answer_en').value = data.answer_en;
    document.getElementById('faq_answer_bn').value = data.answer_bn;
    document.getElementById('faq_status').value = data.status;
    document.getElementById('faq_add_btn').style.display = 'none';
    document.getElementById('faq_edit_btn').style.display = 'inline-block';
    document.getElementById('faqModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('faqModal').style.display = 'none';
}

// Close modal on outside click
window.onclick = function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.style.display = 'none';
    }
}

// ==================== STATUS TOGGLE ====================
function toggleStatus(id, currentStatus) {
    const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
    
    fetch(`?ajax_toggle_status=1&id=${id}&status=${currentStatus}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const row = document.querySelector(`tr[data-id="${id}"]`);
                if (row) {
                    const badge = row.querySelector('.status-badge');
                    if (badge) {
                        badge.className = `status-badge ${newStatus === 'active' ? 'status-active' : 'status-inactive'}`;
                        badge.innerText = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
                        badge.setAttribute('onclick', `toggleStatus(${id}, '${newStatus}')`);
                    }
                }
            }
        })
        .catch(() => {});
}

// ==================== BULK DELETE ====================
function toggleAllCheckboxes(master) {
    const checkboxes = document.querySelectorAll('.faq-checkbox');
    checkboxes.forEach(cb => cb.checked = master.checked);
    updateBulkButton();
}

function updateBulkButton() {
    const checked = document.querySelectorAll('.faq-checkbox:checked').length;
    const btn = document.getElementById('bulkDeleteBtn');
    btn.disabled = checked === 0;
    if (checked > 0) {
        btn.innerHTML = `<i class="fas fa-trash"></i> Delete Selected (${checked})`;
    } else {
        btn.innerHTML = `<i class="fas fa-trash"></i> Delete Selected`;
    }
}

function bulkDelete() {
    const checked = document.querySelectorAll('.faq-checkbox:checked');
    if (checked.length === 0) return;
    
    if (!confirm(`Delete ${checked.length} selected FAQ(s)?`)) return;
    
    const form = document.getElementById('bulkForm');
    form.submit();
}

// ==================== FILTERS ====================
function applyFilters() {
    const search = document.getElementById('searchInput').value.trim();
    const category = document.getElementById('categoryFilter').value;
    const status = document.getElementById('statusFilter').value;
    const lang = '<?php echo $lang; ?>';
    
    let url = '?';
    if (lang) url += `lang=${encodeURIComponent(lang)}&`;
    if (search) url += `search=${encodeURIComponent(search)}&`;
    if (category) url += `category=${encodeURIComponent(category)}&`;
    if (status) url += `status=${encodeURIComponent(status)}&`;
    url += 'page=1';
    
    window.location.href = url;
}

function clearFilters() {
    window.location.href = '?lang=<?php echo $lang; ?>';
}

// Enter key support for search
document.getElementById('searchInput')?.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        applyFilters();
    }
});

// ==================== DRAG & DROP REORDERING ====================
let draggedId = null;

document.querySelectorAll('.drag-handle').forEach(handle => {
    handle.addEventListener('dragstart', function(e) {
        draggedId = this.dataset.id;
        this.closest('tr').classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
    });
    
    handle.addEventListener('dragend', function(e) {
        this.closest('tr').classList.remove('dragging');
        document.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
    });
});

document.querySelectorAll('#faqTableBody tr').forEach(row => {
    row.addEventListener('dragover', function(e) {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        document.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
        this.classList.add('drag-over');
    });
    
    row.addEventListener('dragleave', function(e) {
        this.classList.remove('drag-over');
    });
    
    row.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('drag-over');
        
        const targetId = this.dataset.id;
        if (!draggedId || draggedId === targetId) return;
        
        const rows = document.querySelectorAll('#faqTableBody tr');
        const ids = [];
        rows.forEach(r => {
            const id = r.dataset.id;
            if (id && id !== draggedId) ids.push(parseInt(id));
        });
        
        const targetIndex = ids.findIndex(id => id === parseInt(targetId));
        if (targetIndex === -1) return;
        ids.splice(targetIndex, 0, parseInt(draggedId));
        
        fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `ajax_update_order=1&ids=${JSON.stringify(ids)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const draggedRow = document.querySelector(`tr[data-id="${draggedId}"]`);
                const targetRow = document.querySelector(`tr[data-id="${targetId}"]`);
                if (draggedRow && targetRow) {
                    targetRow.parentNode.insertBefore(draggedRow, targetRow);
                    updateSerialNumbers();
                }
            }
        })
        .catch(() => {});
    });
});

function updateSerialNumbers() {
    const rows = document.querySelectorAll('#faqTableBody tr');
    let serial = <?php echo $offset + 1; ?>;
    rows.forEach(row => {
        const td = row.querySelector('.serial-number');
        if (td) td.textContent = serial++;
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