<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../../../config/config.php';

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../../../login.php');
    exit;
}

// ===== GET DATABASE CONNECTION =====
$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;
$site_url = SITE_URL;

// ========== CREATE TABLES IF NOT EXISTS ==========
$conn->query("CREATE TABLE IF NOT EXISTS `districts` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(100) NOT NULL,
    `delivery_charge` decimal(10,2) DEFAULT 60.00,
    `status` varchar(20) DEFAULT 'active',
    `order_position` int(11) DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS `thanas` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `district_id` int(11) NOT NULL,
    `name` varchar(100) NOT NULL,
    `status` varchar(20) DEFAULT 'active',
    `order_position` int(11) DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_thana_per_district` (`district_id`, `name`),
    KEY `district_id` (`district_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Get visitor data for topbar
if (!isset($_SESSION['today_visitor']) || !isset($_SESSION['total_visitor'])) {
    $counter_file = __DIR__ . '/../../../data/visitor_counter.json';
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

// ===== PAGINATION FOR DISTRICTS (Thana Tab) =====
$district_page = isset($_GET['district_page']) ? (int)$_GET['district_page'] : 1;
$district_limit = 3;
$district_offset = ($district_page - 1) * $district_limit;

$district_total_query = $conn->query("SELECT COUNT(*) as total FROM districts");
$district_total = $district_total_query->fetch_assoc()['total'];
$district_pages = ceil($district_total / $district_limit);

$all_districts = $conn->query("SELECT d.*, COUNT(t.id) as thana_count 
                                FROM districts d 
                                LEFT JOIN thanas t ON d.id = t.district_id 
                                GROUP BY d.id 
                                ORDER BY d.name 
                                LIMIT $district_offset, $district_limit");

// ===== PAGINATION FOR DISTRICTS TAB =====
$district_tab_page = isset($_GET['district_tab_page']) ? (int)$_GET['district_tab_page'] : 1;
$district_tab_limit = 10;
$district_tab_offset = ($district_tab_page - 1) * $district_tab_limit;
$district_tab_total = $conn->query("SELECT COUNT(*) as total FROM districts")->fetch_assoc()['total'];
$district_tab_pages = ceil($district_tab_total / $district_tab_limit);
$districts_tab = $conn->query("SELECT * FROM districts ORDER BY order_position ASC, name ASC LIMIT $district_tab_offset, $district_tab_limit");

$districts_dropdown = $conn->query("SELECT * FROM districts ORDER BY name");
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'districts';

// ==================== AJAX HANDLERS ====================

// ⚡⚡⚡ AJAX: SAVE DISTRICT (INSERT OR UPDATE) ⚡⚡⚡
if (isset($_POST['ajax_save_district'])) {
    header('Content-Type: application/json');
    
    // ✅ সঠিকভাবে আইডি চেক করা হচ্ছে
    $id = intval($_POST['district_id'] ?? $_POST['id'] ?? 0);
    $name = $conn->real_escape_string(trim($_POST['name'] ?? ''));
    $charge = floatval($_POST['delivery_charge'] ?? 0);
    $status = $conn->real_escape_string($_POST['status'] ?? 'active');
    
    // Validation
    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'District name is required']);
        exit;
    }

    if ($id > 0) {
        // ✅ UPDATE (নতুন তৈরি হবে না)
        $stmt = $conn->prepare("UPDATE districts SET name=?, delivery_charge=?, status=? WHERE id=?");
        $stmt->bind_param("sdsi", $name, $charge, $status, $id);
        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(['success' => true, 'message' => 'District updated successfully!', 'action' => 'update']);
        } else {
            $stmt->close();
            echo json_encode(['success' => false, 'message' => 'Update failed: ' . $conn->error]);
        }
    } else {
        // ✅ INSERT (নতুন জেলা)
        $stmt = $conn->prepare("INSERT INTO districts (name, delivery_charge, status) VALUES (?, ?, ?)");
        $stmt->bind_param("sds", $name, $charge, $status);
        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(['success' => true, 'message' => 'District added successfully!', 'action' => 'insert']);
        } else {
            $stmt->close();
            echo json_encode(['success' => false, 'message' => 'Insert failed: ' . $conn->error]);
        }
    }
    exit;
}

// ⚡⚡⚡ AJAX: SAVE THANA (INSERT OR UPDATE) ⚡⚡⚡
if (isset($_POST['ajax_save_thana'])) {
    header('Content-Type: application/json');
    
    $id = intval($_POST['thana_id'] ?? $_POST['id'] ?? 0);
    $district_id = intval($_POST['district_id'] ?? 0);
    $name = $conn->real_escape_string(trim($_POST['name'] ?? ''));
    $status = $conn->real_escape_string($_POST['status'] ?? 'active');
    
    if (empty($name) || $district_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'District and thana name are required']);
        exit;
    }

    if ($id > 0) {
        // ✅ UPDATE
        $stmt = $conn->prepare("UPDATE thanas SET district_id=?, name=?, status=? WHERE id=?");
        $stmt->bind_param("issi", $district_id, $name, $status, $id);
        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(['success' => true, 'message' => 'Thana updated successfully!', 'action' => 'update']);
        } else {
            $stmt->close();
            echo json_encode(['success' => false, 'message' => 'Update failed: ' . $conn->error]);
        }
    } else {
        // ✅ INSERT
        $stmt = $conn->prepare("INSERT INTO thanas (district_id, name, status) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $district_id, $name, $status);
        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(['success' => true, 'message' => 'Thana added successfully!', 'action' => 'insert']);
        } else {
            $stmt->close();
            echo json_encode(['success' => false, 'message' => 'Insert failed: ' . $conn->error]);
        }
    }
    exit;
}

// AJAX: Get thanas
if(isset($_GET['ajax_get_thanas'])) {
    header('Content-Type: application/json');
    $district_id = intval($_GET['district_id'] ?? 0);
    $page = intval($_GET['page'] ?? 1);
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    if($district_id > 0) {
        $count_query = $conn->query("SELECT COUNT(*) as total FROM thanas WHERE district_id = $district_id");
        $total = $count_query->fetch_assoc()['total'];
        $total_pages = ceil($total / $limit);
        
        $query = "SELECT * FROM thanas WHERE district_id = $district_id ORDER BY order_position ASC, name ASC LIMIT $offset, $limit";
        $result = $conn->query($query);
        $thanas = [];
        if($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $thanas[] = $row;
            }
        }
        
        echo json_encode([
            'success' => true, 'data' => $thanas, 'total' => $total, 'total_pages' => $total_pages, 'current_page' => $page, 'per_page' => $limit
        ]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit;
}

// AJAX: Search thanas
if(isset($_GET['ajax_search_thanas'])) {
    header('Content-Type: application/json');
    $search = trim($_GET['search'] ?? '');
    $page = intval($_GET['page'] ?? 1);
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    $where = "";
    if(!empty($search)) {
        $search_escaped = $conn->real_escape_string($search);
        $where = "WHERE (t.name LIKE '%$search_escaped%' OR d.name LIKE '%$search_escaped%')";
    }
    
    $count_query = $conn->query("SELECT COUNT(*) as total FROM thanas t LEFT JOIN districts d ON t.district_id = d.id $where");
    $total = $count_query->fetch_assoc()['total'];
    $total_pages = ceil($total / $limit);
    
    $query = "SELECT t.*, d.name as district_name FROM thanas t LEFT JOIN districts d ON t.district_id = d.id $where ORDER BY d.name, t.name LIMIT $offset, $limit";
    $result = $conn->query($query);
    $thanas = [];
    if($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $thanas[] = $row;
        }
    }
    echo json_encode(['success' => true, 'data' => $thanas, 'total' => $total, 'total_pages' => $total_pages, 'current_page' => $page, 'per_page' => $limit]);
    exit;
}

// AJAX: Search districts
if(isset($_GET['ajax_search_districts'])) {
    header('Content-Type: application/json');
    $search = trim($_GET['search'] ?? '');
    $page = intval($_GET['page'] ?? 1);
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    $where = "";
    if(!empty($search)) {
        $search_escaped = $conn->real_escape_string($search);
        $where = "WHERE name LIKE '%$search_escaped%'";
    }
    
    $count_query = $conn->query("SELECT COUNT(*) as total FROM districts $where");
    $total = $count_query->fetch_assoc()['total'];
    $total_pages = ceil($total / $limit);
    
    $query = "SELECT * FROM districts $where ORDER BY order_position ASC, name ASC LIMIT $offset, $limit";
    $result = $conn->query($query);
    $districts = [];
    if($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $districts[] = $row;
        }
    }
    echo json_encode(['success' => true, 'data' => $districts, 'total' => $total, 'total_pages' => $total_pages, 'current_page' => $page, 'per_page' => $limit]);
    exit;
}

// Normal PHP handlers for add/edit/delete
if(isset($_POST['add_district'])) {
    $name = $conn->real_escape_string(trim($_POST['name']));
    $charge = floatval($_POST['delivery_charge']);
    $status = $conn->real_escape_string($_POST['status']);
    $conn->query("INSERT INTO districts (name, delivery_charge, status) VALUES ('$name', '$charge', '$status')");
    header("Location: /admin/locations?tab=districts&added=1");
    exit;
}

if(isset($_POST['edit_district'])) {
    $id = intval($_POST['district_id']);
    $name = $conn->real_escape_string(trim($_POST['name']));
    $charge = floatval($_POST['delivery_charge']);
    $status = $conn->real_escape_string($_POST['status']);
    $conn->query("UPDATE districts SET name='$name', delivery_charge='$charge', status='$status' WHERE id=$id");
    header("Location: /admin/locations?tab=districts&updated=1");
    exit;
}

if(isset($_GET['delete_district'])) {
    $id = intval($_GET['delete_district']);
    $conn->query("DELETE FROM thanas WHERE district_id = $id");
    $conn->query("DELETE FROM districts WHERE id = $id");
    header("Location: /admin/locations?tab=districts&deleted=1");
    exit;
}

if(isset($_POST['add_thana'])) {
    $district_id = intval($_POST['district_id']);
    $name = $conn->real_escape_string(trim($_POST['name']));
    $status = $conn->real_escape_string($_POST['status']);
    $conn->query("INSERT INTO thanas (district_id, name, status) VALUES ('$district_id', '$name', '$status')");
    header("Location: /admin/locations?tab=thanas&added=1");
    exit;
}

if(isset($_POST['edit_thana'])) {
    $id = intval($_POST['thana_id']);
    $district_id = intval($_POST['district_id']);
    $name = $conn->real_escape_string(trim($_POST['name']));
    $status = $conn->real_escape_string($_POST['status']);
    $conn->query("UPDATE thanas SET district_id='$district_id', name='$name', status='$status' WHERE id=$id");
    header("Location: /admin/locations?tab=thanas&updated=1");
    exit;
}

if(isset($_GET['delete_thana'])) {
    $id = intval($_GET['delete_thana']);
    $conn->query("DELETE FROM thanas WHERE id = $id");
    header("Location: /admin/locations?tab=thanas&deleted=1");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Locations - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #0f0c29, #302b63, #24243e); background-attachment: fixed; min-height: 100vh; }
        .main-content { margin-top: 70px; margin-left: 260px; padding: 25px; transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .main-content.collapsed { margin-left: 70px; }
        .card { background: rgba(255, 255, 255, 0.06); backdrop-filter: blur(20px); border-radius: 24px; padding: 30px; margin-bottom: 25px; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3); border: 1px solid rgba(255, 255, 255, 0.08); }
        .card-header { margin-bottom: 25px; padding-bottom: 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.06); }
        .card-header h3 { font-size: 22px; color: #ffffff; display: flex; align-items: center; gap: 12px; }
        .card-header h3 i { color: #f7c948; background: rgba(247, 201, 72, 0.15); padding: 10px; border-radius: 12px; }
        .card-header p { color: rgba(255, 255, 255, 0.5); font-size: 13px; margin-top: 8px; margin-left: 50px; }
        .tab-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .tabs { display: flex; gap: 10px; flex-wrap: wrap; }
        .tab-btn { padding: 10px 24px; border: none; border-radius: 50px; cursor: pointer; font-size: 14px; font-weight: 600; background: rgba(255, 255, 255, 0.06); color: rgba(255, 255, 255, 0.6); display: inline-flex; align-items: center; gap: 8px; text-decoration: none; transition: all 0.3s; border: 1px solid rgba(255, 255, 255, 0.05); }
        .tab-btn i { font-size: 14px; }
        .tab-btn:hover { background: rgba(255, 255, 255, 0.12); transform: translateY(-2px); color: #ffffff; }
        .tab-btn.active { background: linear-gradient(135deg, #f7c948, #f5a623); color: #1a1a2e; box-shadow: 0 4px 20px rgba(247, 201, 72, 0.3); border-color: transparent; }
        .tab-btn .badge { background: rgba(255,255,255,0.1); padding: 1px 10px; border-radius: 20px; font-size: 11px; }
        .tab-btn.active .badge { background: rgba(0,0,0,0.1); }
        .add-btn { background: linear-gradient(135deg, #2ecc71, #27ae60); color: white; border: none; padding: 10px 24px; border-radius: 50px; cursor: pointer; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; transition: all 0.3s; box-shadow: 0 4px 15px rgba(46, 204, 113, 0.2); }
        .add-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 25px rgba(46, 204, 113, 0.4); }
        .alert { padding: 16px 24px; border-radius: 16px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; animation: slideDown 0.4s ease; background: rgba(46, 204, 113, 0.15); color: #6ddb9f; border-left: 4px solid #2ecc71; }
        .alert-close { background: none; border: none; font-size: 22px; cursor: pointer; opacity: 0.6; color: #fff; transition: 0.3s; }
        .alert-close:hover { opacity: 1; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-30px); } to { opacity: 1; transform: translateY(0); } }
        .search-filter-container { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; align-items: center; background: rgba(255, 255, 255, 0.04); padding: 16px 20px; border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.06); }
        .search-box { flex: 1; min-width: 200px; position: relative; }
        .search-box input { width: 100%; padding: 12px 15px 12px 45px; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 12px; background: rgba(255, 255, 255, 0.06); color: #ffffff; font-size: 14px; transition: 0.3s; }
        .search-box input:focus { outline: none; border-color: #f7c948; background: rgba(255, 255, 255, 0.1); box-shadow: 0 0 0 4px rgba(247, 201, 72, 0.1); }
        .search-box .search-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: rgba(255, 255, 255, 0.3); }
        .search-box .clear-search { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: rgba(255, 255, 255, 0.3); cursor: pointer; display: none; padding: 4px 8px; border-radius: 50%; transition: 0.3s; }
        .search-box .clear-search:hover { color: #ff6b6b; background: rgba(255, 107, 107, 0.15); }
        .search-results-info { color: rgba(255, 255, 255, 0.5); font-size: 13px; padding: 5px 10px; white-space: nowrap; }
        .btn-reset-filters { background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.08); color: rgba(255, 255, 255, 0.6); padding: 8px 18px; border-radius: 30px; cursor: pointer; font-size: 13px; transition: 0.3s; display: inline-flex; align-items: center; gap: 6px; }
        .btn-reset-filters:hover { background: rgba(255, 107, 107, 0.15); border-color: #ff6b6b; color: #ff6b6b; }
        .table-wrapper { overflow-x: auto; border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.06); background: rgba(255, 255, 255, 0.03); }
        .location-table { width: 100%; border-collapse: collapse; min-width: 650px; }
        .location-table th { background: rgba(255, 255, 255, 0.05); padding: 14px 18px; text-align: left; font-weight: 600; font-size: 12px; color: #f7c948; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid rgba(255, 255, 255, 0.06); }
        .location-table td { padding: 14px 18px; text-align: left; font-size: 13px; border-bottom: 1px solid rgba(255, 255, 255, 0.04); vertical-align: middle; color: rgba(255, 255, 255, 0.85); }
        .location-table tr:hover { background: rgba(255, 255, 255, 0.04); }
        .serial-number { font-weight: 700; color: #f7c948; }
        .charge-badge { background: rgba(247, 201, 72, 0.12); color: #f7c948; padding: 4px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; display: inline-block; }
        .status-badge { padding: 4px 14px; border-radius: 20px; font-size: 10px; display: inline-block; font-weight: 600; text-transform: uppercase; letter-spacing: 0.3px; }
        .status-active { background: rgba(46, 204, 113, 0.15); color: #6ddb9f; }
        .status-inactive { background: rgba(231, 76, 60, 0.15); color: #ff7675; }
        .action-buttons { display: flex; gap: 6px; flex-wrap: nowrap; }
        .action-btn { padding: 5px 14px; border-radius: 30px; text-decoration: none; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; transition: all 0.3s; border: none; cursor: pointer; white-space: nowrap; }
        .action-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
        .btn-edit { background: rgba(247, 201, 72, 0.15); color: #f7c948; }
        .btn-edit:hover { background: rgba(247, 201, 72, 0.25); }
        .btn-delete { background: rgba(231, 76, 60, 0.15); color: #ff7675; text-decoration: none; }
        .btn-delete:hover { background: rgba(231, 76, 60, 0.25); }
        .pagination-wrapper { margin-top: 25px; display: flex; flex-direction: column; align-items: center; gap: 12px; }
        .pagination { display: flex; justify-content: center; align-items: center; gap: 4px; flex-wrap: wrap; }
        .pagination a, .pagination span { padding: 8px 14px; border-radius: 10px; text-decoration: none; font-size: 13px; font-weight: 500; transition: all 0.3s; background: rgba(255, 255, 255, 0.05); color: rgba(255, 255, 255, 0.6); border: 1px solid rgba(255, 255, 255, 0.06); min-width: 38px; text-align: center; display: inline-flex; align-items: center; justify-content: center; }
        .pagination a:hover { background: rgba(255, 255, 255, 0.12); color: #ffffff; transform: translateY(-2px); border-color: rgba(255, 255, 255, 0.1); }
        .pagination .active { background: linear-gradient(135deg, #f7c948, #f5a623); color: #1a1a2e; border-color: transparent; box-shadow: 0 4px 15px rgba(247, 201, 72, 0.3); }
        .pagination .disabled { opacity: 0.3; cursor: not-allowed; transform: none !important; }
        .pagination-info { color: rgba(255, 255, 255, 0.4); font-size: 13px; padding: 6px 16px; background: rgba(255, 255, 255, 0.03); border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.04); }
        .district-accordion { border-bottom: 1px solid rgba(255, 255, 255, 0.06); }
        .district-accordion:last-child { border-bottom: none; }
        .district-header { display: flex; justify-content: space-between; align-items: center; padding: 16px 20px; cursor: pointer; transition: all 0.3s; border-radius: 10px; margin: 2px 0; background: rgba(255, 255, 255, 0.03); }
        .district-header:hover { background: rgba(255, 255, 255, 0.08); }
        .district-header .district-info { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .district-header .district-name { font-weight: 600; color: #ffffff; font-size: 15px; }
        .district-header .district-badge { background: rgba(247, 201, 72, 0.12); color: #f7c948; padding: 2px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .district-header .district-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .district-header .district-actions .thana-count { color: rgba(255, 255, 255, 0.4); font-size: 12px; }
        .district-header .toggle-icon { color: rgba(255, 255, 255, 0.3); transition: transform 0.3s; font-size: 14px; margin-left: 8px; }
        .district-header .toggle-icon.open { transform: rotate(180deg); }
        .district-header .action-btn-sm { padding: 4px 12px; font-size: 11px; border-radius: 20px; border: none; cursor: pointer; transition: 0.3s; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; font-weight: 600; }
        .district-header .btn-edit-sm { background: rgba(247, 201, 72, 0.12); color: #f7c948; }
        .district-header .btn-edit-sm:hover { background: rgba(247, 201, 72, 0.25); }
        .district-header .btn-delete-sm { background: rgba(231, 76, 60, 0.12); color: #ff7675; }
        .district-header .btn-delete-sm:hover { background: rgba(231, 76, 60, 0.25); }
        .thana-list { display: none; padding: 0 20px 15px 20px; background: rgba(255, 255, 255, 0.02); border-radius: 0 0 10px 10px; }
        .thana-list.open { display: block; }
        .thana-item { display: flex; justify-content: space-between; align-items: center; padding: 10px 15px; border-bottom: 1px solid rgba(255, 255, 255, 0.04); transition: 0.3s; border-radius: 6px; }
        .thana-item:hover { background: rgba(255, 255, 255, 0.04); }
        .thana-item .thana-info { display: flex; align-items: center; gap: 12px; }
        .thana-item .thana-bullet { color: #f7c948; font-size: 10px; }
        .thana-item .thana-name { color: rgba(255, 255, 255, 0.85); font-size: 13px; }
        .thana-item .thana-actions { display: flex; gap: 6px; }
        .thana-item .action-btn-xs { padding: 3px 10px; font-size: 10px; border-radius: 20px; border: none; cursor: pointer; transition: 0.3s; text-decoration: none; display: inline-flex; align-items: center; gap: 3px; font-weight: 600; }
        .thana-item .btn-edit-xs { background: rgba(247, 201, 72, 0.1); color: #f7c948; }
        .thana-item .btn-edit-xs:hover { background: rgba(247, 201, 72, 0.2); }
        .thana-item .btn-delete-xs { background: rgba(231, 76, 60, 0.1); color: #ff7675; }
        .thana-item .btn-delete-xs:hover { background: rgba(231, 76, 60, 0.2); }
        .thana-pagination-wrapper { padding-top: 10px; }
        .thana-pagination { display: flex; justify-content: center; align-items: center; gap: 4px; padding: 10px 0 5px 0; flex-wrap: wrap; }
        .thana-pagination a, .thana-pagination span { padding: 4px 12px; border-radius: 8px; font-size: 12px; text-decoration: none; transition: 0.3s; background: rgba(255, 255, 255, 0.05); color: rgba(255, 255, 255, 0.6); border: 1px solid rgba(255, 255, 255, 0.05); min-width: 32px; text-align: center; }
        .thana-pagination a:hover { background: rgba(247, 201, 72, 0.15); color: #f7c948; }
        .thana-pagination .active { background: #f7c948; color: #1a1a2e; border-color: transparent; }
        .thana-loading { text-align: center; padding: 30px; color: rgba(255, 255, 255, 0.4); }
        .thana-loading i { font-size: 24px; margin-bottom: 10px; display: block; }
        .thana-empty { text-align: center; padding: 20px; color: rgba(255, 255, 255, 0.35); font-size: 13px; }
        .thana-empty i { display: block; font-size: 28px; margin-bottom: 8px; color: rgba(255, 255, 255, 0.15); }
        .empty-state { text-align: center; padding: 60px 20px; color: rgba(255, 255, 255, 0.35); }
        .empty-state i { font-size: 48px; margin-bottom: 15px; color: rgba(255, 255, 255, 0.08); }
        .empty-state p { font-size: 15px; }
        .empty-state small { display: block; margin-top: 10px; color: rgba(255, 255, 255, 0.2); font-size: 12px; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(10px); z-index: 1000000; align-items: center; justify-content: center; animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .modal-content { background: rgba(30, 28, 58, 0.95); backdrop-filter: blur(20px); border-radius: 24px; width: 90%; max-width: 480px; padding: 30px; border: 1px solid rgba(255, 255, 255, 0.08); box-shadow: 0 30px 80px rgba(0, 0, 0, 0.5); animation: slideUp 0.3s ease; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid rgba(255, 255, 255, 0.06); }
        .modal-header h3 { color: #f7c948; font-size: 20px; font-weight: 700; }
        .modal-close { background: rgba(255, 255, 255, 0.06); border: none; width: 36px; height: 36px; border-radius: 50%; font-size: 20px; cursor: pointer; color: rgba(255, 255, 255, 0.5); transition: 0.3s; display: flex; align-items: center; justify-content: center; }
        .modal-close:hover { color: #ffffff; background: rgba(255, 255, 255, 0.12); }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 13px; color: rgba(255, 255, 255, 0.7); }
        .form-group input, .form-group select { width: 100%; padding: 12px 16px; border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px; background: rgba(255, 255, 255, 0.05); color: #ffffff; font-size: 14px; transition: 0.3s; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #f7c948; background: rgba(255, 255, 255, 0.08); box-shadow: 0 0 0 4px rgba(247, 201, 72, 0.08); }
        .form-group select option { background: #1a1a2e; color: #ffffff; }
        .btn-submit { background: linear-gradient(135deg, #2ecc71, #27ae60); color: white; border: none; padding: 14px 20px; border-radius: 12px; cursor: pointer; margin-top: 10px; width: 100%; font-weight: 700; font-size: 14px; transition: 0.3s; box-shadow: 0 4px 15px rgba(46, 204, 113, 0.2); }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 25px rgba(46, 204, 113, 0.4); }
        .btn-submit-update { background: linear-gradient(135deg, #f7c948, #f5a623); color: #1a1a2e; box-shadow: 0 4px 15px rgba(247, 201, 72, 0.2); }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.03); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(247, 201, 72, 0.3); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(247, 201, 72, 0.5); }
        @media (max-width: 992px) { .main-content { margin-left: 0 !important; padding: 15px; } .tab-header { flex-direction: column; align-items: flex-start; } .search-filter-container { flex-direction: column; align-items: stretch; } .card { padding: 20px; } }
        @media (max-width: 576px) { .action-buttons { flex-direction: column; gap: 5px; } .modal-content { padding: 20px; margin: 15px; } .card { padding: 15px; } .pagination a, .pagination span { padding: 6px 10px; font-size: 12px; min-width: 32px; } .district-header { flex-direction: column; align-items: flex-start; gap: 10px; } .district-header .district-actions { width: 100%; justify-content: flex-start; flex-wrap: wrap; } .thana-item { flex-direction: column; align-items: flex-start; gap: 8px; } .thana-item .thana-actions { width: 100%; justify-content: flex-start; } }
    </style>
</head>
<body>

<?php include '../../includes/sidebar.php'; ?>
<?php include '../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    
    <?php if(isset($_GET['added'])): ?>
    <div class="alert"><span><i class="fas fa-check-circle"></i> Location added successfully!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if(isset($_GET['updated'])): ?>
    <div class="alert"><span><i class="fas fa-check-circle"></i> Location updated successfully!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if(isset($_GET['deleted'])): ?>
    <div class="alert"><span><i class="fas fa-check-circle"></i> Location deleted successfully!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-location-dot"></i> Location Manager</h3>
            <p>Manage all districts and thanas/upazilas from one place</p>
        </div>
        
        <div class="tab-header">
            <div class="tabs">
                <a href="?tab=districts" class="tab-btn <?php echo $active_tab == 'districts' ? 'active' : ''; ?>">
                    <i class="fas fa-map-marker-alt"></i> Districts
                    <span class="badge"><?php echo $district_tab_total; ?></span>
                </a>
                <a href="?tab=thanas" class="tab-btn <?php echo $active_tab == 'thanas' ? 'active' : ''; ?>">
                    <i class="fas fa-city"></i> Thanas / Upazilas
                    <span class="badge"><?php echo $district_total; ?></span>
                </a>
            </div>
            <?php if($active_tab == 'districts'): ?>
                <button class="add-btn" onclick="openDistrictModal()"><i class="fas fa-plus"></i> Add District</button>
            <?php else: ?>
                <button class="add-btn" onclick="openThanaModal()"><i class="fas fa-plus"></i> Add Thana</button>
            <?php endif; ?>
        </div>
        
        <!-- DISTRICTS TAB -->
        <div id="districtsTab" style="display: <?php echo $active_tab == 'districts' ? 'block' : 'none'; ?>">
            
            <div class="search-filter-container">
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="districtSearchInput" placeholder="Search districts by name..." onkeyup="searchDistricts()">
                    <span class="clear-search" id="districtClearBtn" onclick="clearDistrictSearch()"><i class="fas fa-times"></i></span>
                </div>
                <span class="search-results-info" id="districtSearchInfo">Showing all districts</span>
                <button class="btn-reset-filters" onclick="resetDistrictSearch()"><i class="fas fa-undo"></i> Reset</button>
            </div>
            
            <div class="table-wrapper">
                <?php if($districts_tab && $districts_tab->num_rows > 0): ?>
                <table class="location-table">
                    <thead>
                        <tr>
                            <th width="50">SL</th>
                            <th>District Name</th>
                            <th>Delivery Charge</th>
                            <th>Status</th>
                            <th width="160">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="districtTableBody">
                        <?php 
                        $serial = $district_tab_offset + 1;
                        while($d = $districts_tab->fetch_assoc()): 
                        ?>
                        <tr>
                            <td class="serial-number"><?php echo $serial++; ?></td>
                            <td><i class="fas fa-map-marker-alt" style="color:#f7c948; margin-right:8px;"></i> <strong><?php echo htmlspecialchars($d['name']); ?></strong></td>
                            <td><span class="charge-badge">৳ <?php echo number_format($d['delivery_charge'], 2); ?></span></td>
                            <td><span class="status-badge <?php echo $d['status'] == 'active' ? 'status-active' : 'status-inactive'; ?>"><?php echo ucfirst($d['status']); ?></span></td>
                            <td>
                                <div class="action-buttons">
                                    <button onclick='editDistrict(<?php echo json_encode($d); ?>)' class="action-btn btn-edit"><i class="fas fa-edit"></i> Edit</button>
                                    <a href="?delete_district=<?php echo $d['id']; ?>&tab=districts" class="action-btn btn-delete" onclick="return confirm('Delete this district and all its thanas?')"><i class="fas fa-trash"></i> Delete</a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-map-marker-alt"></i>
                    <p>No districts found</p>
                    <small>Click "Add District" to create one</small>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if($district_tab_pages > 1): ?>
            <div class="pagination-wrapper">
                <div class="pagination">
                    <?php if($district_tab_page > 1): ?>
                        <a href="?tab=districts&district_tab_page=<?php echo $district_tab_page-1; ?>" class="pagination-arrow"><i class="fas fa-chevron-left"></i> Prev</a>
                    <?php else: ?>
                        <span class="disabled pagination-arrow"><i class="fas fa-chevron-left"></i> Prev</span>
                    <?php endif; ?>
                    
                    <?php
                    $start = max(1, $district_tab_page - 2);
                    $end = min($district_tab_pages, $district_tab_page + 2);
                    if($start > 1) {
                        echo '<a href="?tab=districts&district_tab_page=1">1</a>';
                        if($start > 2) echo '<span class="pagination-dots">...</span>';
                    }
                    for($i = $start; $i <= $end; $i++): ?>
                        <?php if($i == $district_tab_page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?tab=districts&district_tab_page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if($end < $district_tab_pages): ?>
                        <?php if($end < $district_tab_pages - 1) echo '<span class="pagination-dots">...</span>'; ?>
                        <a href="?tab=districts&district_tab_page=<?php echo $district_tab_pages; ?>"><?php echo $district_tab_pages; ?></a>
                    <?php endif; ?>
                    
                    <?php if($district_tab_page < $district_tab_pages): ?>
                        <a href="?tab=districts&district_tab_page=<?php echo $district_tab_page+1; ?>" class="pagination-arrow">Next <i class="fas fa-chevron-right"></i></a>
                    <?php else: ?>
                        <span class="disabled pagination-arrow">Next <i class="fas fa-chevron-right"></i></span>
                    <?php endif; ?>
                </div>
                <div class="pagination-info">Showing <?php echo $district_tab_offset + 1; ?> to <?php echo min($district_tab_offset + $district_tab_limit, $district_tab_total); ?> of <?php echo $district_tab_total; ?> districts</div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- THANAS TAB -->
        <div id="thanasTab" style="display: <?php echo $active_tab == 'thanas' ? 'block' : 'none'; ?>">
            <div class="search-filter-container">
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="thanaSearchInput" placeholder="Search thanas by name or district..." onkeyup="searchThanas()">
                    <span class="clear-search" id="thanaClearBtn" onclick="clearThanaSearch()"><i class="fas fa-times"></i></span>
                </div>
                <span class="search-results-info" id="thanaSearchInfo">Showing districts <?php echo $district_offset + 1; ?> - <?php echo min($district_offset + $district_limit, $district_total); ?> of <?php echo $district_total; ?></span>
                <button class="btn-reset-filters" onclick="resetThanaSearch()"><i class="fas fa-undo"></i> Reset</button>
            </div>
            
            <div id="thanaAccordionContainer">
                <?php if($all_districts && $all_districts->num_rows > 0): ?>
                    <?php while($district = $all_districts->fetch_assoc()): ?>
                    <div class="district-accordion" data-district-id="<?php echo $district['id']; ?>">
                        <div class="district-header" onclick="toggleDistrict(<?php echo $district['id']; ?>)">
                            <div class="district-info">
                                <span class="district-name"><i class="fas fa-map-marker-alt" style="color:#f7c948; margin-right:8px;"></i> <?php echo htmlspecialchars($district['name']); ?></span>
                                <span class="district-badge"><i class="fas fa-city"></i> <?php echo $district['thana_count']; ?> thanas</span>
                                <span class="status-badge <?php echo $district['status'] == 'active' ? 'status-active' : 'status-inactive'; ?>"><?php echo ucfirst($district['status']); ?></span>
                            </div>
                            <div class="district-actions">
                                <span class="thana-count">Delivery: ৳ <?php echo number_format($district['delivery_charge'], 2); ?></span>
                                <button class="action-btn-sm btn-edit-sm" onclick='event.stopPropagation(); editDistrict(<?php echo json_encode($district); ?>)'><i class="fas fa-edit"></i> Edit</button>
                                <a href="?delete_district=<?php echo $district['id']; ?>&tab=thanas" class="action-btn-sm btn-delete-sm" onclick="event.stopPropagation(); return confirm('Delete this district and all its thanas?')"><i class="fas fa-trash"></i> Delete</a>
                                <span class="toggle-icon" id="toggleIcon_<?php echo $district['id']; ?>"><i class="fas fa-chevron-down"></i></span>
                            </div>
                        </div>
                        <div class="thana-list" id="thanaList_<?php echo $district['id']; ?>">
                            <div class="thana-loading" id="thanaLoading_<?php echo $district['id']; ?>">
                                <i class="fas fa-spinner fa-spin"></i> Loading thanas...
                            </div>
                            <div id="thanaContent_<?php echo $district['id']; ?>"></div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state"><i class="fas fa-map-marker-alt"></i><p>No districts found</p><small>Please add a district first</small></div>
                <?php endif; ?>
            </div>
            
            <?php if($district_pages > 1): ?>
            <div class="pagination-wrapper">
                <div class="pagination">
                    <?php if($district_page > 1): ?>
                        <a href="?tab=thanas&district_page=<?php echo $district_page-1; ?>" class="pagination-arrow"><i class="fas fa-chevron-left"></i> Prev</a>
                    <?php else: ?>
                        <span class="disabled pagination-arrow"><i class="fas fa-chevron-left"></i> Prev</span>
                    <?php endif; ?>
                    <?php
                    $start = max(1, $district_page - 2);
                    $end = min($district_pages, $district_page + 2);
                    if($start > 1) { echo '<a href="?tab=thanas&district_page=1">1</a>'; if($start > 2) echo '<span class="pagination-dots">...</span>'; }
                    for($i = $start; $i <= $end; $i++): ?>
                        <?php if($i == $district_page): ?><span class="active"><?php echo $i; ?></span><?php else: ?><a href="?tab=thanas&district_page=<?php echo $i; ?>"><?php echo $i; ?></a><?php endif; ?>
                    <?php endfor; ?>
                    <?php if($end < $district_pages): ?>
                        <?php if($end < $district_pages - 1) echo '<span class="pagination-dots">...</span>'; ?>
                        <a href="?tab=thanas&district_page=<?php echo $district_pages; ?>"><?php echo $district_pages; ?></a>
                    <?php endif; ?>
                    <?php if($district_page < $district_pages): ?>
                        <a href="?tab=thanas&district_page=<?php echo $district_page+1; ?>" class="pagination-arrow">Next <i class="fas fa-chevron-right"></i></a>
                    <?php else: ?>
                        <span class="disabled pagination-arrow">Next <i class="fas fa-chevron-right"></i></span>
                    <?php endif; ?>
                </div>
                <div class="pagination-info">Showing <?php echo $district_offset + 1; ?> to <?php echo min($district_offset + $district_limit, $district_total); ?> of <?php echo $district_total; ?> districts</div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- DISTRICT MODAL -->
<div id="districtModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="districtModalTitle">Add District</h3>
            <button class="modal-close" onclick="closeDistrictModal()">&times;</button>
        </div>
        <form id="districtForm" method="POST">
            <input type="hidden" name="district_id" id="district_id" value="">
            <div class="form-group">
                <label>District Name *</label>
                <input type="text" name="name" id="district_name" required placeholder="e.g., Dhaka">
            </div>
            <div class="form-group">
                <label>Delivery Charge (৳) *</label>
                <input type="number" name="delivery_charge" id="delivery_charge" step="0.01" required placeholder="60.00">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" id="district_status">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <button type="submit" name="add_district" id="district_add_btn" class="btn-submit">Add District</button>
            <button type="submit" name="edit_district" id="district_edit_btn" class="btn-submit btn-submit-update" style="display:none;">Update District</button>
        </form>
    </div>
</div>

<!-- THANA MODAL -->
<div id="thanaModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="thanaModalTitle">Add Thana</h3>
            <button class="modal-close" onclick="closeThanaModal()">&times;</button>
        </div>
        <form id="thanaForm" method="POST" action="">
            <input type="hidden" name="thana_id" id="thana_id" value="">
            <div class="form-group">
                <label>Select District *</label>
                <select name="district_id" id="thana_district_id" required>
                    <option value="">-- Select District --</option>
                    <?php 
                    if($districts_dropdown && $districts_dropdown->num_rows > 0):
                    while($dd = $districts_dropdown->fetch_assoc()):
                    ?>
                    <option value="<?php echo $dd['id']; ?>"><?php echo htmlspecialchars($dd['name']); ?></option>
                    <?php endwhile; endif; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Thana / Upazila Name *</label>
                <input type="text" name="name" id="thana_name" required placeholder="e.g., Mirpur">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" id="thana_status">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <button type="submit" name="add_thana" id="thana_add_btn" class="btn-submit">Add Thana</button>
            <button type="submit" name="edit_thana" id="thana_edit_btn" class="btn-submit btn-submit-update" style="display:none;">Update Thana</button>
        </form>
    </div>
</div>

<script>
let searchTimeout = null;
let currentlyOpenDistrict = null;
let thanaPageCache = {};

// ⚡⚡⚡ AJAX: DISTRICT FORM SUBMIT (CLOUDFLARE BYPASS) ⚡⚡⚡
document.getElementById('districtForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const submitBtn = this.querySelector('button[type="submit"]:not([style*="display: none"])');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    submitBtn.disabled = true;

    const formData = new FormData(this);
    formData.append('ajax_save_district', '1');
    
    // ✅ Ensure district_id is sent correctly
    const districtId = document.getElementById('district_id').value;
    if (districtId && districtId !== '') {
        formData.set('district_id', districtId);
    }

    fetch(window.location.href, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            window.location.reload();
        } else {
            alert(data.message || 'Something went wrong');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    })
    .catch(err => {
        alert('Error: ' + err.message);
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
});

// ⚡⚡⚡ AJAX: THANA FORM SUBMIT (CLOUDFLARE BYPASS) ⚡⚡⚡
document.getElementById('thanaForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const submitBtn = this.querySelector('button[type="submit"]:not([style*="display: none"])');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    submitBtn.disabled = true;

    const formData = new FormData(this);
    formData.append('ajax_save_thana', '1');
    
    // ✅ Ensure thana_id is sent correctly
    const thanaId = document.getElementById('thana_id').value;
    if (thanaId && thanaId !== '') {
        formData.set('thana_id', thanaId);
    }

    fetch(window.location.href, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            window.location.reload();
        } else {
            alert(data.message || 'Something went wrong');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    })
    .catch(err => {
        alert('Error: ' + err.message);
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
});

// ==================== DISTRICT SEARCH ====================
function searchDistricts() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(doDistrictSearch, 400);
}

function doDistrictSearch() {
    const searchInput = document.getElementById('districtSearchInput');
    const searchTerm = searchInput.value.trim();
    const clearBtn = document.getElementById('districtClearBtn');
    
    if(searchTerm.length > 0) { clearBtn.style.display = 'block'; } 
    else { clearBtn.style.display = 'none'; }
    
    if(!searchTerm) {
        window.location.href = '/admin/locations?tab=districts';
        return;
    }
    
    document.getElementById('districtSearchInfo').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Searching...';
    let params = new URLSearchParams();
    params.append('ajax_search_districts', '1');
    params.append('search', searchTerm);
    params.append('page', '1');
    
    fetch('/admin/locations?' + params.toString())
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                updateDistrictTable(data.data);
                document.getElementById('districtSearchInfo').innerHTML = `Found <strong>${data.total}</strong> district${data.total > 1 ? 's' : ''}`;
                document.querySelector('#districtsTab .pagination-wrapper')?.remove();
            }
        })
        .catch(() => {
            document.getElementById('districtSearchInfo').innerHTML = 'Error searching';
        });
}

function updateDistrictTable(districts) {
    const tbody = document.getElementById('districtTableBody');
    if(!tbody) return;
    
    if(districts.length === 0) {
        tbody.innerHTML = `<tr><td colspan="5"><div class="empty-state" style="padding:30px;"><i class="fas fa-search"></i><p>No districts found</p></div></td></tr>`;
        return;
    }
    
    let html = ''; let sl = 1;
    districts.forEach(d => {
        const statusClass = d.status === 'active' ? 'status-active' : 'status-inactive';
        const statusText = d.status === 'active' ? 'Active' : 'Inactive';
        html += `
            <tr>
                <td class="serial-number">${sl++}</td>
                <td><i class="fas fa-map-marker-alt" style="color:#f7c948; margin-right:8px;"></i> <strong>${escapeHtml(d.name)}</strong></td>
                <td><span class="charge-badge">৳ ${parseFloat(d.delivery_charge).toFixed(2)}</span></td>
                <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                <td>
                    <div class="action-buttons">
                        <button onclick='editDistrict(${JSON.stringify(d)})' class="action-btn btn-edit"><i class="fas fa-edit"></i> Edit</button>
                        <a href="?delete_district=${d.id}&tab=districts" class="action-btn btn-delete" onclick="return confirm('Delete this district?')"><i class="fas fa-trash"></i> Delete</a>
                    </div>
                </td>
            </tr>
        `;
    });
    tbody.innerHTML = html;
}

function clearDistrictSearch() { document.getElementById('districtSearchInput').value = ''; document.getElementById('districtClearBtn').style.display = 'none'; window.location.href = '/admin/locations?tab=districts'; }
function resetDistrictSearch() { window.location.href = '/admin/locations?tab=districts'; }

// ==================== THANA SEARCH ====================
function searchThanas() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(doThanaSearch, 400);
}

function doThanaSearch() {
    const searchInput = document.getElementById('thanaSearchInput');
    const searchTerm = searchInput.value.trim();
    const clearBtn = document.getElementById('thanaClearBtn');
    
    if(searchTerm.length > 0) { clearBtn.style.display = 'block'; } 
    else { clearBtn.style.display = 'none'; }
    
    if(!searchTerm) { window.location.href = '/admin/locations?tab=thanas'; return; }
    
    document.getElementById('thanaSearchInfo').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Searching...';
    let params = new URLSearchParams();
    params.append('ajax_search_thanas', '1');
    params.append('search', searchTerm);
    params.append('page', '1');
    
    fetch('/admin/locations?' + params.toString())
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                displayThanaSearchResults(data.data);
                document.getElementById('thanaSearchInfo').innerHTML = `Found <strong>${data.total}</strong> thana${data.total > 1 ? 's' : ''}`;
                document.querySelector('#thanasTab .pagination-wrapper')?.remove();
            }
        })
        .catch(() => { document.getElementById('thanaSearchInfo').innerHTML = 'Error searching'; });
}

function displayThanaSearchResults(thanas) {
    const container = document.getElementById('thanaAccordionContainer');
    if(!thanas || thanas.length === 0) {
        container.innerHTML = `<div class="empty-state"><i class="fas fa-search"></i><p>No thanas found</p></div>`;
        return;
    }
    const grouped = {};
    thanas.forEach(t => {
        const key = t.district_id + '|' + t.district_name;
        if(!grouped[key]) grouped[key] = { district_id: t.district_id, district_name: t.district_name, thanas: [] };
        grouped[key].thanas.push(t);
    });
    let html = '';
    for(const key in grouped) {
        const group = grouped[key];
        html += `
            <div class="district-accordion" data-district-id="${group.district_id}">
                <div class="district-header" onclick="toggleDistrict(${group.district_id})">
                    <div class="district-info">
                        <span class="district-name"><i class="fas fa-map-marker-alt" style="color:#f7c948; margin-right:8px;"></i> ${escapeHtml(group.district_name)}</span>
                        <span class="district-badge"><i class="fas fa-city"></i> ${group.thanas.length} thanas</span>
                    </div>
                    <div class="district-actions"><span class="toggle-icon" id="toggleIcon_${group.district_id}"><i class="fas fa-chevron-down"></i></span></div>
                </div>
                <div class="thana-list" id="thanaList_${group.district_id}">
                    <div id="thanaContent_${group.district_id}">
                        ${group.thanas.map(t => `
                            <div class="thana-item">
                                <div class="thana-info">
                                    <span class="thana-bullet"><i class="fas fa-chevron-right"></i></span>
                                    <span class="thana-name">${escapeHtml(t.name)}</span>
                                    <span class="thana-status status-badge ${t.status === 'active' ? 'status-active' : 'status-inactive'}">${t.status === 'active' ? 'Active' : 'Inactive'}</span>
                                </div>
                                <div class="thana-actions">
                                    <button onclick='editThana(${JSON.stringify(t)})' class="action-btn-xs btn-edit-xs"><i class="fas fa-edit"></i> Edit</button>
                                    <a href="?delete_thana=${t.id}&tab=thanas" class="action-btn-xs btn-delete-xs" onclick="return confirm('Delete this thana?')"><i class="fas fa-trash"></i> Delete</a>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            </div>
        `;
    }
    container.innerHTML = html;
    setTimeout(() => {
        const first = container.querySelector('.district-accordion');
        if(first) { const id = first.dataset.districtId; if(id) toggleDistrict(id); }
    }, 300);
}

function clearThanaSearch() { document.getElementById('thanaSearchInput').value = ''; document.getElementById('thanaClearBtn').style.display = 'none'; window.location.href = '/admin/locations?tab=thanas'; }
function resetThanaSearch() { window.location.href = '/admin/locations?tab=thanas'; }

// ==================== ACCORDION ====================
function toggleDistrict(districtId) {
    const thanaList = document.getElementById('thanaList_' + districtId);
    const toggleIcon = document.getElementById('toggleIcon_' + districtId);
    if (thanaList.classList.contains('open')) {
        thanaList.classList.remove('open'); toggleIcon.classList.remove('open'); currentlyOpenDistrict = null;
    } else {
        if (currentlyOpenDistrict !== null) {
            const prevList = document.getElementById('thanaList_' + currentlyOpenDistrict);
            const prevIcon = document.getElementById('toggleIcon_' + currentlyOpenDistrict);
            if (prevList) { prevList.classList.remove('open'); prevIcon.classList.remove('open'); }
        }
        thanaList.classList.add('open'); toggleIcon.classList.add('open'); currentlyOpenDistrict = districtId; loadThanas(districtId, 1);
    }
}

function loadThanas(districtId, page) {
    const contentDiv = document.getElementById('thanaContent_' + districtId);
    const loadingDiv = document.getElementById('thanaLoading_' + districtId);
    const cacheKey = districtId + '_' + page;
    if (thanaPageCache[cacheKey]) {
        contentDiv.innerHTML = thanaPageCache[cacheKey];
        loadingDiv.style.display = 'none';
        return;
    }
    loadingDiv.style.display = 'block';
    contentDiv.innerHTML = '';
    let params = new URLSearchParams();
    params.append('ajax_get_thanas', '1'); params.append('district_id', districtId); params.append('page', page);
    
    fetch('/admin/locations?' + params.toString())
        .then(response => response.json())
        .then(data => {
            loadingDiv.style.display = 'none';
            if(data.success) {
                let html = '';
                if(data.data.length === 0) {
                    html = `<div class="thana-empty"><i class="fas fa-city"></i> No thanas found</div>`;
                } else {
                    data.data.forEach(t => {
                        const statusClass = t.status === 'active' ? 'status-active' : 'status-inactive';
                        html += `
                            <div class="thana-item">
                                <div class="thana-info">
                                    <span class="thana-bullet"><i class="fas fa-chevron-right"></i></span>
                                    <span class="thana-name">${escapeHtml(t.name)}</span>
                                    <span class="thana-status status-badge ${statusClass}">${t.status === 'active' ? 'Active' : 'Inactive'}</span>
                                </div>
                                <div class="thana-actions">
                                    <button onclick='editThana(${JSON.stringify(t)})' class="action-btn-xs btn-edit-xs"><i class="fas fa-edit"></i> Edit</button>
                                    <a href="?delete_thana=${t.id}&tab=thanas" class="action-btn-xs btn-delete-xs" onclick="return confirm('Delete this thana?')"><i class="fas fa-trash"></i> Delete</a>
                                </div>
                            </div>
                        `;
                    });
                }
                
                if(data.total_pages > 1) {
                    html += `<div class="thana-pagination-wrapper"><div class="thana-pagination">`;
                    if(data.current_page > 1) html += `<a href="#" onclick="loadThanas(${districtId}, ${data.current_page - 1}); return false;"><i class="fas fa-chevron-left"></i></a>`;
                    else html += `<span class="disabled"><i class="fas fa-chevron-left"></i></span>`;
                    
                    let start = Math.max(1, data.current_page - 2);
                    let end = Math.min(data.total_pages, data.current_page + 2);
                    if(start > 1) { html += `<a href="#" onclick="loadThanas(${districtId}, 1); return false;">1</a>`; if(start > 2) html += `<span class="thana-dots">...</span>`; }
                    for(let i = start; i <= end; i++) {
                        if(i === data.current_page) html += `<span class="active">${i}</span>`;
                        else html += `<a href="#" onclick="loadThanas(${districtId}, ${i}); return false;">${i}</a>`;
                    }
                    if(end < data.total_pages) { if(end < data.total_pages - 1) html += `<span class="thana-dots">...</span>`; html += `<a href="#" onclick="loadThanas(${districtId}, ${data.total_pages}); return false;">${data.total_pages}</a>`; }
                    
                    if(data.current_page < data.total_pages) html += `<a href="#" onclick="loadThanas(${districtId}, ${data.current_page + 1}); return false;"><i class="fas fa-chevron-right"></i></a>`;
                    else html += `<span class="disabled"><i class="fas fa-chevron-right"></i></span>`;
                    
                    html += `</div><div class="thana-pagination-info">Showing ${((data.current_page - 1) * data.per_page) + 1} to ${Math.min(data.current_page * data.per_page, data.total)} of ${data.total} thanas</div></div>`;
                }
                contentDiv.innerHTML = html;
                thanaPageCache[cacheKey] = html;
                const keys = Object.keys(thanaPageCache);
                if (keys.length > 20) delete thanaPageCache[keys[0]];
            } else {
                contentDiv.innerHTML = `<div class="thana-empty"><i class="fas fa-exclamation-circle"></i> Error loading</div>`;
            }
        })
        .catch(() => { loadingDiv.style.display = 'none'; contentDiv.innerHTML = `<div class="thana-empty"><i class="fas fa-exclamation-circle"></i> Error loading</div>`; });
}

function escapeHtml(text) { if(!text) return ''; const div = document.createElement('div'); div.textContent = text; return div.innerHTML; }

// ==================== MODALS ====================
function openDistrictModal() {
    document.getElementById('districtModalTitle').innerText = 'Add District';
    document.getElementById('district_id').value = '';
    document.getElementById('district_name').value = '';
    document.getElementById('delivery_charge').value = '60';
    document.getElementById('district_status').value = 'active';
    document.getElementById('district_add_btn').style.display = 'inline-block';
    document.getElementById('district_edit_btn').style.display = 'none';
    document.getElementById('districtModal').style.display = 'flex';
}

function editDistrict(data) {
    document.getElementById('districtModalTitle').innerText = 'Edit District';
    document.getElementById('district_id').value = data.id;
    document.getElementById('district_name').value = data.name;
    document.getElementById('delivery_charge').value = data.delivery_charge;
    document.getElementById('district_status').value = data.status;
    document.getElementById('district_add_btn').style.display = 'none';
    document.getElementById('district_edit_btn').style.display = 'inline-block';
    document.getElementById('districtModal').style.display = 'flex';
}

function closeDistrictModal() { document.getElementById('districtModal').style.display = 'none'; }

function openThanaModal() {
    document.getElementById('thanaModalTitle').innerText = 'Add Thana';
    document.getElementById('thana_id').value = '';
    document.getElementById('thana_district_id').value = '';
    document.getElementById('thana_name').value = '';
    document.getElementById('thana_status').value = 'active';
    document.getElementById('thana_add_btn').style.display = 'inline-block';
    document.getElementById('thana_edit_btn').style.display = 'none';
    document.getElementById('thanaModal').style.display = 'flex';
}

function editThana(data) {
    document.getElementById('thanaModalTitle').innerText = 'Edit Thana';
    document.getElementById('thana_id').value = data.id;
    document.getElementById('thana_district_id').value = data.district_id;
    document.getElementById('thana_name').value = data.name;
    document.getElementById('thana_status').value = data.status;
    document.getElementById('thana_add_btn').style.display = 'none';
    document.getElementById('thana_edit_btn').style.display = 'inline-block';
    document.getElementById('thanaModal').style.display = 'flex';
}

function closeThanaModal() { document.getElementById('thanaModal').style.display = 'none'; }

window.onclick = function(e) { if(e.target.classList.contains('modal')) { e.target.style.display = 'none'; } }

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('districtSearchInput')?.addEventListener('keydown', function(e) { if(e.key === 'Enter') { e.preventDefault(); doDistrictSearch(); } });
    document.getElementById('thanaSearchInput')?.addEventListener('keydown', function(e) { if(e.key === 'Enter') { e.preventDefault(); doThanaSearch(); } });
    
    setTimeout(() => {
        const first = document.querySelector('.district-accordion');
        if(first) {
            const id = first.dataset.districtId;
            if(id) {
                const list = document.getElementById('thanaList_' + id);
                const icon = document.getElementById('toggleIcon_' + id);
                if(list) { list.classList.add('open'); icon.classList.add('open'); currentlyOpenDistrict = parseInt(id); loadThanas(id, 1); }
            }
        }
    }, 400);
});

(function() {
    var main = document.getElementById('adminMainContent');
    function update() {
        var side = document.getElementById('techSidebar');
        if(side && side.classList.contains('collapsed')) { if(main) main.classList.add('collapsed'); } 
        else { if(main) main.classList.remove('collapsed'); }
    }
    window.addEventListener('sidebarStateChange', update);
    window.addEventListener('sidebarToggle', update);
    document.addEventListener('DOMContentLoaded', update);
    setTimeout(update, 100);
})();
</script>
</body>
</html>