<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../../config/config.php';

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../../login.php');
    exit;
}

// ===== GET DATABASE CONNECTION =====
$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;
$site_url = SITE_URL;

// ========== CREATE TABLE IF NOT EXISTS ==========
$conn->query("CREATE TABLE IF NOT EXISTS brands (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    logo VARCHAR(255) DEFAULT NULL,
    order_position INT(11) DEFAULT 0,
    status VARCHAR(20) DEFAULT 'active',
    description TEXT DEFAULT NULL,
    website VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// ========== ADD MISSING COLUMNS ==========
$check = $conn->query("SHOW COLUMNS FROM brands LIKE 'description'");
if($check && $check->num_rows == 0) {
    $conn->query("ALTER TABLE brands ADD COLUMN description TEXT DEFAULT NULL");
}

$check = $conn->query("SHOW COLUMNS FROM brands LIKE 'website'");
if($check && $check->num_rows == 0) {
    $conn->query("ALTER TABLE brands ADD COLUMN website VARCHAR(255) DEFAULT NULL");
}

$check = $conn->query("SHOW COLUMNS FROM brands LIKE 'order_position'");
if($check && $check->num_rows == 0) {
    $conn->query("ALTER TABLE brands ADD COLUMN order_position INT(11) DEFAULT 0");
}

$check = $conn->query("SHOW COLUMNS FROM brands LIKE 'status'");
if($check && $check->num_rows == 0) {
    $conn->query("ALTER TABLE brands ADD COLUMN status VARCHAR(20) DEFAULT 'active'");
}

$check = $conn->query("SHOW COLUMNS FROM brands LIKE 'slug'");
if($check && $check->num_rows == 0) {
    $conn->query("ALTER TABLE brands ADD COLUMN slug VARCHAR(100) NOT NULL DEFAULT ''");
}

// ========== AJAX SEARCH HANDLER ==========
if(isset($_GET['ajax_search'])) {
    header('Content-Type: application/json');
    $search = trim($_GET['search'] ?? '');
    $status_filter = trim($_GET['status'] ?? '');
    
    $where_conditions = [];
    
    if(!empty($search)) {
        $search_escaped = $conn->real_escape_string($search);
        $where_conditions[] = "(name LIKE '%$search_escaped%' OR slug LIKE '%$search_escaped%' OR description LIKE '%$search_escaped%')";
    }
    
    if(!empty($status_filter)) {
        $status_escaped = $conn->real_escape_string($status_filter);
        $where_conditions[] = "status = '$status_escaped'";
    }
    
    $where_sql = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    $query = "SELECT * FROM brands $where_sql ORDER BY order_position ASC, name ASC LIMIT 100";
    $result = $conn->query($query);
    $brands_data = [];
    
    if($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $brands_data[] = $row;
        }
    }
    
    echo json_encode(['success' => true, 'data' => $brands_data, 'total' => count($brands_data)]);
    exit;
}

// ========== DELETE BRAND ==========
if(isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    
    $img_query = $conn->query("SELECT logo FROM brands WHERE id = $id");
    if($img_query && $img_query->num_rows > 0) {
        $img_data = $img_query->fetch_assoc();
        if(!empty($img_data['logo']) && file_exists($_SERVER['DOCUMENT_ROOT'] . $img_data['logo'])) {
            @unlink($_SERVER['DOCUMENT_ROOT'] . $img_data['logo']);
        }
    }
    
    $conn->query("DELETE FROM brands WHERE id = $id");
    header("Location: /admin/brands/index.php?deleted=1");
    exit;
}

// ========== TOGGLE STATUS ==========
if(isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $conn->query("UPDATE brands SET status = IF(status='active', 'inactive', 'active') WHERE id = $id");
    header("Location: /admin/brands/index.php?toggled=1");
    exit;
}

// ========== PAGINATION ==========
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$total_query = $conn->query("SELECT COUNT(*) as total FROM brands");
$total_rows = $total_query->fetch_assoc()['total'] ?? 0;
$total_pages = ($limit > 0) ? ceil($total_rows / $limit) : 1;

$brands = $conn->query("SELECT * FROM brands ORDER BY order_position ASC, name ASC LIMIT $offset, $limit");
$total_brands = $total_rows;
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'list';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brands - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="shortcut icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #00b4d8 0%, #0077b6 25%, #6a4c93 50%, #9d4edd 75%, #00b4d8 100%); background-attachment: fixed; background-size: 200% 200%; animation: bodyGradientShift 15s ease infinite; overflow-x: hidden; }
        @keyframes bodyGradientShift { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
        .main-content { margin-top: 70px; margin-left: 260px; padding: 25px; transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1); min-height: 100vh; }
        .main-content.collapsed { margin-left: 70px; }
        .card { background: rgba(255, 255, 255, 0.08); backdrop-filter: blur(16px); border-radius: 28px; padding: 25px; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15); border: 1px solid rgba(255, 255, 255, 0.12); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .card-header h3 { font-size: 20px; color: #ffffff; display: flex; align-items: center; gap: 10px; margin: 0; }
        .card-header h3 i { color: #ffd166; }
        .btn-add { background: linear-gradient(135deg, #28a745, #1e7e34); color: white; border: none; padding: 10px 24px; border-radius: 40px; cursor: pointer; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; transition: 0.3s; }
        .btn-add:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(40,167,69,0.4); color: white; }
        
        .tabs { display: flex; gap: 8px; margin-bottom: 25px; flex-wrap: wrap; }
        .tab-btn { padding: 10px 24px; border: none; border-radius: 40px; cursor: pointer; font-size: 13px; font-weight: 600; background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.8); display: inline-flex; align-items: center; gap: 8px; text-decoration: none; transition: 0.3s; border: 1px solid rgba(255,255,255,0.08); }
        .tab-btn:hover { background: rgba(255,255,255,0.18); color: #fff; transform: translateY(-2px); }
        .tab-btn.active { background: linear-gradient(135deg, #ffd166, #f0a500); color: #1a1a2e; box-shadow: 0 4px 15px rgba(255,209,102,0.3); border-color: transparent; }
        .tab-content { display: none; animation: fadeIn 0.3s ease; }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        .alert { padding: 14px 20px; border-radius: 16px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.08); }
        .alert-success { background: rgba(40,167,69,0.15); color: #90EE90; border-left: 4px solid #28a745; }
        .alert-close { background: none; border: none; font-size: 20px; cursor: pointer; color: inherit; opacity: 0.6; transition: 0.3s; }
        .alert-close:hover { opacity: 1; }
        
        .search-container { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-bottom: 20px; }
        .search-wrapper { flex: 1; max-width: 500px; position: relative; display: flex; align-items: center; }
        .search-wrapper input[type="text"] { width: 100%; padding: 10px 16px 10px 44px; border: 1px solid rgba(255,255,255,0.15); border-radius: 50px; font-size: 14px; background: rgba(255,255,255,0.08); color: #fff; outline: none; transition: 0.3s; height: 44px; box-sizing: border-box; }
        .search-wrapper input[type="text"]::placeholder { color: rgba(255,255,255,0.4); }
        .search-wrapper input[type="text"]:focus { border-color: #ffd166; background: rgba(255,255,255,0.12); }
        .search-wrapper .search-icon { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,0.4); font-size: 14px; }
        .clear-search { padding: 10px 18px; background: rgba(255,255,255,0.1); color: rgba(255,255,255,0.7); border: 1px solid rgba(255,255,255,0.1); border-radius: 50px; text-decoration: none; font-size: 14px; transition: 0.3s; display: none; white-space: nowrap; height: 44px; align-items: center; cursor: pointer; }
        .clear-search.visible { display: inline-flex; align-items: center; }
        .clear-search:hover { background: rgba(255,255,255,0.2); color: #fff; }
        .search-loading { display: none; color: rgba(255,255,255,0.4); font-size: 13px; position: absolute; right: 12px; top: 50%; transform: translateY(-50%); z-index: 2; }
        .search-loading.active { display: block; }
        .search-loading i { animation: spin 1s linear infinite; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .search-result-info { color: rgba(255,255,255,0.5); font-size: 13px; margin-bottom: 15px; }
        .search-result-info strong { color: #ffd166; }
        
        .filter-group select { padding: 8px 14px; border: 1px solid rgba(255,255,255,0.15); border-radius: 50px; font-size: 12px; background: rgba(255,255,255,0.08); color: #fff; outline: none; height: 44px; cursor: pointer; transition: 0.3s; }
        .filter-group select:focus { border-color: #ffd166; background: rgba(255,255,255,0.12); }
        .filter-group select option { background: #2d2d5e; color: #fff; }
        
        .table-wrapper { overflow-x: auto; border-radius: 20px; border: 1px solid rgba(255,255,255,0.06); background: rgba(255,255,255,0.03); }
        .brands-table { width: 100%; border-collapse: collapse; min-width: 800px; }
        .brands-table th { background: rgba(255,255,255,0.05); padding: 14px 15px; text-align: left; font-weight: 600; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: #ffd166; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .brands-table td { padding: 12px 15px; text-align: left; font-size: 13px; border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; color: rgba(255,255,255,0.85); }
        .brands-table tr:hover { background: rgba(255,255,255,0.04); }
        .brand-logo { width: 50px; height: 50px; object-fit: contain; border-radius: 10px; background: rgba(255,255,255,0.05); padding: 5px; }
        .status-badge { padding: 4px 14px; border-radius: 20px; font-size: 11px; display: inline-block; font-weight: 600; text-transform: capitalize; }
        .status-active { background: rgba(40,167,69,0.2); color: #90EE90; }
        .status-inactive { background: rgba(220,53,69,0.2); color: #ff9999; }
        .action-buttons { display: flex; gap: 4px; flex-wrap: wrap; align-items: center; }
        .action-btn { padding: 4px 12px; border-radius: 25px; text-decoration: none; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; transition: 0.2s; border: none; cursor: pointer; white-space: nowrap; }
        .action-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
        .btn-view { background: rgba(23,162,184,0.75); color: white; }
        .btn-view:hover { background: rgba(23,162,184,1); }
        .btn-edit { background: rgba(255,193,7,0.75); color: #1a1a2e; }
        .btn-edit:hover { background: rgba(255,193,7,1); }
        .btn-toggle { background: rgba(23,162,184,0.75); color: white; }
        .btn-toggle:hover { background: rgba(23,162,184,1); }
        .btn-delete { background: rgba(220,53,69,0.75); color: white; }
        .btn-delete:hover { background: rgba(220,53,69,1); }
        
        .pagination { display: flex; justify-content: center; gap: 6px; margin-top: 25px; flex-wrap: wrap; }
        .pagination a, .pagination span { padding: 8px 16px; border-radius: 30px; text-decoration: none; font-size: 13px; font-weight: 500; background: rgba(255,255,255,0.06); color: rgba(255,255,255,0.8); border: 1px solid rgba(255,255,255,0.06); transition: 0.2s; }
        .pagination a:hover { background: rgba(255,209,102,0.15); color: #ffd166; transform: translateY(-2px); }
        .pagination .active { background: linear-gradient(135deg, #ffd166, #f0a500); color: #1a1a2e; border: none; }
        .pagination .disabled { opacity: 0.4; cursor: not-allowed; }
        .pagination-info { text-align: center; margin-top: 15px; color: rgba(255,255,255,0.5); font-size: 12px; }
        
        .empty-state { text-align: center; padding: 60px 20px; color: rgba(255,255,255,0.4); }
        .empty-state i { font-size: 48px; margin-bottom: 15px; color: rgba(255,255,255,0.1); }
        
        @media (max-width: 992px) { .main-content { margin-left: 0 !important; padding: 15px; } }
        @media (max-width: 768px) { .card { padding: 18px; } .brands-table { min-width: 700px; } .action-btn span { display: none; } }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<?php include __DIR__ . '/../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    
    <?php if(isset($_GET['added'])): ?>
    <div class="alert alert-success"><span><i class="fas fa-check-circle"></i> Brand added successfully!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <?php endif; ?>
    <?php if(isset($_GET['updated'])): ?>
    <div class="alert alert-success"><span><i class="fas fa-check-circle"></i> Brand updated successfully!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <?php endif; ?>
    <?php if(isset($_GET['deleted'])): ?>
    <div class="alert alert-success"><span><i class="fas fa-check-circle"></i> Brand deleted successfully!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <?php endif; ?>
    <?php if(isset($_GET['toggled'])): ?>
    <div class="alert alert-success"><span><i class="fas fa-check-circle"></i> Brand status updated!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-building"></i> Brand Manager</h3>
            <a href="/admin/brands/add.php" class="btn-add"><i class="fas fa-plus"></i> Add New Brand</a>
        </div>
        
        <div class="tabs">
            <a href="/admin/brands/index.php" class="tab-btn <?php echo $active_tab == 'list' ? 'active' : ''; ?>"><i class="fas fa-list"></i> Brand List</a>
            <a href="/admin/brands/add.php" class="tab-btn <?php echo $active_tab == 'add' ? 'active' : ''; ?>"><i class="fas fa-plus-circle"></i> Add Brand</a>
        </div>
        
        <div id="tab-list" class="tab-content active">
            
            <div class="search-container">
                <div class="search-wrapper">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="liveSearchInput" placeholder="Search brands by name, slug or description..." autocomplete="off">
                    <div class="search-loading" id="searchLoading"><i class="fas fa-spinner"></i></div>
                </div>
                <button class="clear-search" id="clearSearchBtn"><i class="fas fa-times"></i> Clear</button>
                <div class="filter-group">
                    <select id="filterStatus">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            
            <div class="search-result-info" id="searchResultInfo"></div>
            
            <div id="brandTableContainer">
                <?php if($brands && $brands->num_rows > 0): ?>
                <div class="table-wrapper">
                    <table class="brands-table" id="brandTable">
                        <thead>
                            <tr>
                                <th width="45">#</th>
                                <th width="60">Logo</th>
                                <th>Brand Name</th>
                                <th>Slug</th>
                                <th>Order</th>
                                <th>Status</th>
                                <th width="220">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="brandTableBody">
                            <?php 
                            $serial = $offset + 1;
                            while($b = $brands->fetch_assoc()): 
                            ?>
                            <tr data-id="<?php echo $b['id']; ?>">
                                <td style="font-weight:700; color:#ffd166;"><?php echo $serial++; ?></td>
                                <td>
                                    <?php if($b['logo']): ?>
                                        <img src="<?php echo $site_url . ltrim($b['logo'], '/'); ?>" class="brand-logo" onerror="this.src='<?php echo $site_url; ?>assets/images/no-image.png'">
                                    <?php else: ?>
                                        <div class="brand-logo" style="display:flex; align-items:center; justify-content:center; background:rgba(255,255,255,0.05);">
                                            <i class="fas fa-building" style="font-size:20px; color:#ffd166;"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><strong style="color:#ffd166;"><?php echo htmlspecialchars($b['name']); ?></strong>
                                    <?php if(!empty($b['description'])): ?>
                                        <br><small style="color:rgba(255,255,255,0.4);"><?php echo htmlspecialchars(substr($b['description'], 0, 35)); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><code style="color:#ffd166; background:rgba(0,0,0,0.3); padding:2px 8px; border-radius:4px;"><?php echo htmlspecialchars($b['slug']); ?></code></td>
                                <td><?php echo $b['order_position']; ?></td>
                                <td>
                                    <span class="status-badge <?php echo $b['status'] == 'active' ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo ucfirst($b['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="/admin/brands/detail.php?id=<?php echo $b['id']; ?>" class="action-btn btn-view"><i class="fas fa-eye"></i> <span>View</span></a>
                                        <a href="/admin/brands/edit.php?id=<?php echo $b['id']; ?>" class="action-btn btn-edit"><i class="fas fa-edit"></i> <span>Edit</span></a>
                                        <a href="/admin/brands/index.php?toggle=<?php echo $b['id']; ?>" class="action-btn btn-toggle" onclick="return confirm('Change status?')"><i class="fas <?php echo $b['status'] == 'active' ? 'fa-ban' : 'fa-check-circle'; ?>"></i> <span><?php echo $b['status'] == 'active' ? 'Disable' : 'Enable'; ?></span></a>
                                        <a href="/admin/brands/index.php?delete_id=<?php echo $b['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Delete this brand?')"><i class="fas fa-trash"></i> <span>Delete</span></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php if($total_pages > 1): ?>
                <div class="pagination" id="paginationContainer">
                    <?php if($page > 1): ?><a href="/admin/brands/index.php?page=<?php echo $page-1; ?>&tab=list"><i class="fas fa-chevron-left"></i> Prev</a><?php else: ?><span class="disabled"><i class="fas fa-chevron-left"></i> Prev</span><?php endif; ?>
                    <?php for($i = 1; $i <= $total_pages; $i++): ?><a href="/admin/brands/index.php?page=<?php echo $i; ?>&tab=list" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a><?php endfor; ?>
                    <?php if($page < $total_pages): ?><a href="/admin/brands/index.php?page=<?php echo $page+1; ?>&tab=list">Next <i class="fas fa-chevron-right"></i></a><?php else: ?><span class="disabled">Next <i class="fas fa-chevron-right"></i></span><?php endif; ?>
                </div>
                <div class="pagination-info">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total_rows); ?> of <?php echo $total_rows; ?> brands</div>
                <?php endif; ?>
                <?php else: ?>
                <div class="empty-state"><i class="fas fa-building"></i><p>No brands found. Click "Add New Brand" to create one.</p></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// ===== LIVE SEARCH =====
(function() {
    const searchInput = document.getElementById('liveSearchInput');
    const clearBtn = document.getElementById('clearSearchBtn');
    const resultInfo = document.getElementById('searchResultInfo');
    const tableBody = document.getElementById('brandTableBody');
    const loading = document.getElementById('searchLoading');
    const pagination = document.getElementById('paginationContainer');
    const filterStatus = document.getElementById('filterStatus');
    
    let searchTimeout;
    
    function performSearch() {
        const query = searchInput.value.trim();
        const status = filterStatus.value;
        
        loading.classList.add('active');
        clearTimeout(searchTimeout);
        
        searchTimeout = setTimeout(function() {
            let url = window.location.pathname + '?ajax_search=1';
            if (query.length > 0) url += '&search=' + encodeURIComponent(query);
            if (status.length > 0) url += '&status=' + encodeURIComponent(status);
            
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (data.data.length > 0) {
                            let html = '';
                            let serial = 1;
                            data.data.forEach(function(brand) {
                                const logoHtml = brand.logo ? 
                                    `<img src="<?php echo $site_url; ?>${brand.logo.replace(/^\//, '')}" class="brand-logo" onerror="this.src='<?php echo $site_url; ?>assets/images/no-image.png'">` :
                                    `<div class="brand-logo" style="display:flex; align-items:center; justify-content:center; background:rgba(255,255,255,0.05);"><i class="fas fa-building" style="font-size:20px; color:#ffd166;"></i></div>`;
                                
                                html += `
                                <tr data-id="${brand.id}">
                                    <td style="font-weight:700; color:#ffd166;">${serial++}</td>
                                    <td>${logoHtml}</td>
                                    <td><strong style="color:#ffd166;">${escapeHtml(brand.name)}</strong>
                                        ${brand.description ? `<br><small style="color:rgba(255,255,255,0.4);">${escapeHtml(brand.description.substring(0, 35))}</small>` : ''}
                                    </td>
                                    <td><code style="color:#ffd166; background:rgba(0,0,0,0.3); padding:2px 8px; border-radius:4px;">${escapeHtml(brand.slug)}</code></td>
                                    <td>${brand.order_position}</td>
                                    <td><span class="status-badge ${brand.status == 'active' ? 'status-active' : 'status-inactive'}">${brand.status.charAt(0).toUpperCase() + brand.status.slice(1)}</span></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="/admin/brands/detail.php?id=${brand.id}" class="action-btn btn-view"><i class="fas fa-eye"></i> <span>View</span></a>
                                            <a href="/admin/brands/edit.php?id=${brand.id}" class="action-btn btn-edit"><i class="fas fa-edit"></i> <span>Edit</span></a>
                                            <a href="/admin/brands/index.php?toggle=${brand.id}" class="action-btn btn-toggle" onclick="return confirm('Change status?')"><i class="fas ${brand.status == 'active' ? 'fa-ban' : 'fa-check-circle'}"></i> <span>${brand.status == 'active' ? 'Disable' : 'Enable'}</span></a>
                                            <a href="/admin/brands/index.php?delete_id=${brand.id}" class="action-btn btn-delete" onclick="return confirm('Delete this brand?')"><i class="fas fa-trash"></i> <span>Delete</span></a>
                                        </div>
                                    </td>
                                </tr>`;
                            });
                            tableBody.innerHTML = html;
                            if(pagination) pagination.innerHTML = '';
                            resultInfo.innerHTML = `<strong>${data.total}</strong> brand${data.total > 1 ? 's' : ''} found`;
                        } else {
                            tableBody.innerHTML = `<tr><td colspan="7"><div class="empty-state"><i class="fas fa-search"></i><p>No brands found matching your search</p></div></td></tr>`;
                            if(pagination) pagination.innerHTML = '';
                            resultInfo.innerHTML = 'No brands found';
                        }
                    }
                    loading.classList.remove('active');
                })
                .catch(error => {
                    console.error('Search error:', error);
                    loading.classList.remove('active');
                });
        }, 400);
    }
    
    searchInput.addEventListener('input', performSearch);
    filterStatus.addEventListener('change', performSearch);
    
    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            searchInput.value = '';
            filterStatus.value = '';
            performSearch();
        });
    }
    
    searchInput.addEventListener('input', function() {
        clearBtn.classList.toggle('visible', this.value.length > 0);
    });
})();

function escapeHtml(text) { if(!text) return ''; const div = document.createElement('div'); div.textContent = text; return div.innerHTML; }

// ===== AUTO-HIDE ALERTS =====
setTimeout(function() {
    document.querySelectorAll('.alert').forEach(function(a) {
        a.style.transition = 'opacity 0.3s, transform 0.3s';
        a.style.opacity = '0';
        a.style.transform = 'translateY(-10px)';
        setTimeout(function() { a.remove(); }, 300);
    });
    const url = new URL(window.location.href);
    ['added','updated','deleted','toggled'].forEach(function(p) { url.searchParams.delete(p); });
    window.history.replaceState({}, document.title, url.toString());
}, 4000);

// ===== SIDEBAR TOGGLE =====
(function() {
    var sidebar = document.getElementById('techSidebar');
    var mainContent = document.getElementById('adminMainContent');
    function updateLayout() {
        if(sidebar && sidebar.classList.contains('collapsed')) {
            mainContent.classList.add('collapsed');
        } else {
            mainContent.classList.remove('collapsed');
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