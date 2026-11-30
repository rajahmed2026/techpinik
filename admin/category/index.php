<?php
// admin/category/index.php

// ===== সেশন শুরু =====
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===== কনফিগ লোড =====
if (!defined('DB_HOST') || !function_exists('getDB')) {
    $root_config = dirname(__DIR__, 2) . '/config/config.php';
    
    if (file_exists($root_config)) {
        require_once $root_config;
    } else {
        $alt_config = dirname(__DIR__) . '/../config.php';
        if (file_exists($alt_config)) {
            require_once $alt_config;
        } else {
            die('Error: Configuration file not found!');
        }
    }
}

// ===== ডাটাবেস কানেকশন =====
if (function_exists('getDB')) {
    $conn = getDB();
} else {
    die('Error: Database connection function not found!');
}

// ===== টেবিল চেক করুন (ERROR হ্যান্ডেলিং সহ) =====
try {
    // টেবিল আছে কিনা চেক করুন
    $table_check = $conn->query("SHOW TABLES LIKE 'categories'");
    if ($table_check && $table_check->num_rows > 0) {
        
        // PRIMARY KEY চেক করুন
        $pk_check = $conn->query("SHOW KEYS FROM categories WHERE Key_name = 'PRIMARY'");
        if ($pk_check && $pk_check->num_rows == 0) {
            // PRIMARY KEY নেই, যোগ করার চেষ্টা করুন
            // প্রথমে id কলামে ডুপ্লিকেট চেক করুন
            $dup_check = $conn->query("SELECT id, COUNT(*) as cnt FROM categories GROUP BY id HAVING cnt > 1");
            if ($dup_check && $dup_check->num_rows > 0) {
                // ডুপ্লিকেট আছে, সেগুলো ঠিক করুন
                $conn->query("SET @new_id = 0");
                $conn->query("UPDATE categories SET id = (@new_id := @new_id + 1) ORDER BY id");
            }
            
            // এখন PRIMARY KEY যোগ করুন
            $conn->query("ALTER TABLE categories ADD PRIMARY KEY (id)");
        }
        
        // AUTO_INCREMENT চেক করুন
        $ai_check = $conn->query("SHOW COLUMNS FROM categories LIKE 'id'");
        if ($ai_check && $ai_check->num_rows > 0) {
            $col_info = $ai_check->fetch_assoc();
            if (strpos($col_info['Extra'] ?? '', 'auto_increment') === false) {
                $conn->query("ALTER TABLE categories MODIFY id INT(11) NOT NULL AUTO_INCREMENT");
            }
        }
    }
} catch (Exception $e) {
    // ERROR হলে কিছু করবেন না
}

// বাকি কলাম চেক
$check_order = $conn->query("SHOW COLUMNS FROM categories LIKE 'order_position'");
if($check_order && $check_order->num_rows == 0) {
    $conn->query("ALTER TABLE categories ADD COLUMN order_position INT(11) DEFAULT 0");
}

$check_status = $conn->query("SHOW COLUMNS FROM categories LIKE 'status'");
if($check_status && $check_status->num_rows == 0) {
    $conn->query("ALTER TABLE categories ADD COLUMN status VARCHAR(50) DEFAULT 'active'");
}

$check_slug = $conn->query("SHOW COLUMNS FROM categories LIKE 'slug'");
if($check_slug && $check_slug->num_rows == 0) {
    $conn->query("ALTER TABLE categories ADD COLUMN slug VARCHAR(255) DEFAULT NULL");
}

$check_icon = $conn->query("SHOW COLUMNS FROM categories LIKE 'icon'");
if($check_icon && $check_icon->num_rows == 0) {
    $conn->query("ALTER TABLE categories ADD COLUMN icon VARCHAR(100) DEFAULT NULL");
}

// ========== SEARCH FUNCTIONALITY ==========
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_condition = '';
if(!empty($search)) {
    $search_escaped = $conn->real_escape_string($search);
    $search_condition = "WHERE name LIKE '%$search_escaped%' OR slug LIKE '%$search_escaped%'";
}

// ========== PAGINATION SETUP ==========
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$count_query = "SELECT COUNT(*) as total FROM categories $search_condition";
$total_query = $conn->query($count_query);
$total_rows = $total_query->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

$all_cats = [];
$cat_query = "SELECT * FROM categories $search_condition ORDER BY order_position ASC, id ASC LIMIT $offset, $limit";
$cat_list = $conn->query($cat_query);
if($cat_list) {
    while($cat = $cat_list->fetch_assoc()) {
        $all_cats[] = $cat;
    }
}

$all_cats_full = [];
$full_cat_query = "SELECT * FROM categories ORDER BY order_position ASC, name ASC";
$full_cat_list = $conn->query($full_cat_query);
if($full_cat_list) {
    while($cat = $full_cat_list->fetch_assoc()) {
        $all_cats_full[] = $cat;
    }
}

function getParentName($categories, $parent_id) {
    if($parent_id == 0) return '—';
    foreach($categories as $cat) {
        if($cat['id'] == $parent_id) {
            return $cat['name'];
        }
    }
    return '—';
}

// Get message from URL
$message = '';
$message_type = '';
if(isset($_GET['msg'])) {
    $message = urldecode($_GET['msg']);
    $message_type = $_GET['type'] ?? 'success';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Categories - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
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
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(12px);
            border-radius: 28px;
            padding: 25px;
            margin-bottom: 28px;
            border: 1px solid rgba(255, 255, 255, 0.08);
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
            font-weight: 700;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }
        .card-header h3 i { color: #fbbf24; }
        
        .btn-add {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            transition: 0.3s;
        }
        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40,167,69,0.3);
            color: white;
        }
        
        .search-container {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 20px;
            position: relative;
        }
        .search-container .search-wrapper {
            flex: 1;
            max-width: 500px;
            position: relative;
            display: flex;
            align-items: center;
        }
        .search-container input[type="text"] {
            width: 100%;
            padding: 10px 16px 10px 44px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 50px;
            font-size: 14px;
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            outline: none;
            transition: 0.3s;
            height: 44px;
            box-sizing: border-box;
        }
        .search-container input[type="text"]::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }
        .search-container input[type="text"]:focus {
            border-color: #fbbf24;
            background: rgba(255, 255, 255, 0.12);
        }
        .search-container .search-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.4);
            font-size: 14px;
            pointer-events: none;
            z-index: 1;
        }
        .search-container .clear-search {
            padding: 10px 18px;
            background: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 50px;
            text-decoration: none;
            font-size: 14px;
            transition: 0.3s;
            display: none;
            white-space: nowrap;
            height: 44px;
            align-items: center;
        }
        .search-container .clear-search.visible {
            display: inline-flex;
            align-items: center;
        }
        .search-container .clear-search:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
        }
        .search-result-info {
            color: rgba(255, 255, 255, 0.5);
            font-size: 13px;
            margin-bottom: 15px;
        }
        .search-result-info strong {
            color: #fbbf24;
        }
        
        .search-loading {
            display: none;
            color: rgba(255, 255, 255, 0.4);
            font-size: 13px;
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 2;
        }
        .search-loading.active {
            display: block;
        }
        .search-loading i {
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .table-wrapper { overflow-x: auto; border-radius: 20px; }
        .category-table { width: 100%; border-collapse: collapse; min-width: 700px; }
        .category-table th {
            background: rgba(255, 255, 255, 0.05);
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            color: #fbbf24;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .category-table td {
            padding: 14px 15px;
            text-align: left;
            font-size: 13px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            vertical-align: middle;
            color: rgba(255, 255, 255, 0.85);
        }
        .category-table tr:hover { background: rgba(255, 255, 255, 0.05); }
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            display: inline-block;
            font-weight: 600;
        }
        .status-active { background: rgba(40, 167, 69, 0.2); color: #88ff9e; }
        .status-inactive { background: rgba(220, 53, 69, 0.2); color: #ffaaaa; }
        .action-buttons { display: flex; gap: 6px; flex-wrap: nowrap; white-space: nowrap; }
        .action-btn {
            padding: 5px 12px;
            border-radius: 25px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: 0.2s;
        }
        .action-btn:hover { transform: translateY(-2px); }
        .btn-edit { background: #fbbf24; color: #1a1a2e; }
        .btn-delete { background: #dc3545; color: white; }
        
        .alert {
            padding: 15px 20px;
            border-radius: 16px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            backdrop-filter: blur(10px);
            animation: slideDown 0.3s ease;
        }
        .alert-success {
            background: rgba(40, 167, 69, 0.2);
            color: #88ff9e;
            border-left: 4px solid #28a745;
        }
        .alert-error {
            background: rgba(220, 53, 69, 0.2);
            color: #ffaaaa;
            border-left: 4px solid #dc3545;
        }
        .alert-close { background: none; border: none; font-size: 20px; cursor: pointer; color: inherit; opacity: 0.7; }
        .alert-close:hover { opacity: 1; }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 25px;
            flex-wrap: wrap;
        }
        .pagination a, .pagination span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 80px;
            height: 38px;
            padding: 0 16px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 30px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.7);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.06);
        }
        .pagination a:hover {
            background: rgba(251, 191, 36, 0.15);
            color: #fbbf24;
            transform: translateY(-2px);
        }
        .pagination .active {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: #1a1a2e;
            border: none;
        }
        .pagination .disabled { opacity: 0.4; cursor: not-allowed; }
        .pagination .page-number { min-width: 42px; padding: 0 12px; }
        .showing-info {
            text-align: center;
            margin-top: 15px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.4);
        }
        
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.05); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.15); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.25); }
        
        @media (max-width: 992px) {
            .main-content { margin-left: 0 !important; padding: 15px; }
            .search-container .search-wrapper { max-width: 100%; }
        }
        @media (max-width: 550px) {
            .main-content { padding: 12px; margin-top: 60px; }
            .card-header { flex-direction: column; align-items: flex-start; }
            .btn-add { padding: 10px 20px; font-size: 12px; }
            .category-table th, .category-table td { padding: 10px 12px; font-size: 11px; }
            .action-buttons { flex-direction: column; gap: 4px; }
            .action-btn { justify-content: center; }
        }
    </style>
</head>
<body>

<?php include '../includes/sidebar.php'; ?>
<?php include '../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    <?php if($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>" id="alertMsg">
        <span><i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i> <?php echo $message; ?></span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <script>setTimeout(function() { var a = document.getElementById('alertMsg'); if(a) a.remove(); }, 5000);</script>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-folder-tree"></i> Category Manager</h3>
            <a href="add.php<?php echo !empty($search) ? '?search='.urlencode($search) : ''; ?>" class="btn-add"><i class="fas fa-plus"></i> Add New Category</a>
        </div>
        
        <div class="search-container">
            <div class="search-wrapper">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="liveSearchInput" placeholder="Search categories by name or slug..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
                <div class="search-loading" id="searchLoading"><i class="fas fa-spinner"></i></div>
            </div>
            <a href="index.php" class="clear-search <?php echo !empty($search) ? 'visible' : ''; ?>" id="clearSearchBtn"><i class="fas fa-times"></i> Clear</a>
        </div>
        
        <div class="search-result-info" id="searchResultInfo">
            <?php if(!empty($search)): ?>
                Showing results for: <strong>"<?php echo htmlspecialchars($search); ?>"</strong> 
                (<?php echo $total_rows; ?> found)
            <?php endif; ?>
        </div>
        
        <div id="categoryTableWrapper">
            <div class="table-wrapper">
                <table class="category-table" id="categoryTable">
                    <thead>
                        <tr>
                            <th width="50">ID</th>
                            <th>Category Name</th>
                            <th>Parent</th>
                            <th>Slug</th>
                            <th width="80">Order</th>
                            <th width="80">Status</th>
                            <th width="140">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="categoryTableBody">
                        <?php if(count($all_cats) > 0): ?>
                            <?php foreach($all_cats as $cat): ?>
                            <tr data-id="<?php echo $cat['id']; ?>">
                                <td><?php echo $cat['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($cat['name']); ?></strong></td>
                                <td><?php echo getParentName($all_cats_full, $cat['parent_id']); ?></td>
                                <td><?php echo htmlspecialchars($cat['slug'] ?? '—'); ?></td>
                                <td><?php echo $cat['order_position']; ?></td>
                                <td><span class="status-badge <?php echo ($cat['status'] ?? 'active') == 'active' ? 'status-active' : 'status-inactive'; ?>"><?php echo ucfirst($cat['status'] ?? 'Active'); ?></span></td>
                                <td class="action-buttons">
                                    <a href="edit.php?id=<?php echo $cat['id']; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" class="action-btn btn-edit"><i class="fas fa-edit"></i> Edit</a>
                                    <a href="delete.php?id=<?php echo $cat['id']; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this category?');"><i class="fas fa-trash"></i> Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr id="noResultsRow">
                                <td colspan="7" style="text-align: center; padding: 40px;">
                                    <i class="fas fa-folder-open" style="font-size: 40px; opacity: 0.3; color: #fff;"></i>
                                    <p style="margin-top: 10px; color: rgba(255,255,255,0.5);">
                                        <?php echo !empty($search) ? 'No categories found for "<strong>' . htmlspecialchars($search) . '</strong>"' : 'No categories found'; ?>
                                    </p>
                                    <?php if(!empty($search)): ?>
                                        <a href="index.php" class="btn-add" style="margin-top: 10px; display: inline-block;">Clear Search</a>
                                    <?php else: ?>
                                        <a href="add.php" class="btn-add" style="margin-top: 10px; display: inline-block;">Add First Category</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if($total_pages > 1): ?>
            <div class="pagination" id="paginationContainer">
                <?php if($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>"><i class="fas fa-arrow-left"></i> Prev</a>
                <?php else: ?>
                    <span class="disabled"><i class="fas fa-arrow-left"></i> Prev</span>
                <?php endif; ?>
                
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" class="page-number <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
                
                <?php if($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>">Next <i class="fas fa-arrow-right"></i></a>
                <?php else: ?>
                    <span class="disabled">Next <i class="fas fa-arrow-right"></i></span>
                <?php endif; ?>
            </div>
            <div class="showing-info">
                Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total_rows); ?> of <?php echo $total_rows; ?> categories
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('liveSearchInput');
    const clearBtn = document.getElementById('clearSearchBtn');
    const resultInfo = document.getElementById('searchResultInfo');
    const tableBody = document.getElementById('categoryTableBody');
    const loading = document.getElementById('searchLoading');
    const pagination = document.getElementById('paginationContainer');
    
    let searchTimeout;
    
    function performSearch(query) {
        loading.classList.add('active');
        clearTimeout(searchTimeout);
        
        searchTimeout = setTimeout(function() {
            let url = window.location.pathname + '?';
            if (query.length > 0) {
                url += 'search=' + encodeURIComponent(query);
            }
            
            fetch(url)
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    
                    const newTableBody = doc.querySelector('#categoryTableBody');
                    const newPagination = doc.querySelector('#paginationContainer');
                    const newResultInfo = doc.querySelector('#searchResultInfo');
                    
                    if (newTableBody) tableBody.innerHTML = newTableBody.innerHTML;
                    if (newPagination) pagination.innerHTML = newPagination.innerHTML;
                    else pagination.innerHTML = '';
                    if (newResultInfo) resultInfo.innerHTML = newResultInfo.innerHTML;
                    else resultInfo.innerHTML = '';
                    
                    clearBtn.classList.toggle('visible', query.length > 0);
                    
                    const newUrl = window.location.pathname + (query.length > 0 ? '?search=' + encodeURIComponent(query) : '');
                    window.history.pushState({}, '', newUrl);
                    
                    loading.classList.remove('active');
                })
                .catch(error => {
                    console.error('Search error:', error);
                    loading.classList.remove('active');
                });
        }, 400);
    }
    
    searchInput.addEventListener('input', function() {
        performSearch(this.value.trim());
    });
    
    if (clearBtn) {
        clearBtn.addEventListener('click', function(e) {
            e.preventDefault();
            searchInput.value = '';
            performSearch('');
        });
    }
    
    var sidebar = document.getElementById('techSidebar');
    var topbar = document.getElementById('techTopbar');
    var mainContent = document.getElementById('adminMainContent');
    
    function updateLayout() {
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
    window.addEventListener('sidebarToggle', updateLayout);
    window.addEventListener('resize', updateLayout);
    setTimeout(updateLayout, 100);
});
</script>
</body>
</html>