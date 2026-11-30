<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../config/config.php';

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login');
    exit;
}

// ===== GET DATABASE CONNECTION =====
$conn = getDB();

// ===== GET PARAMETERS =====
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$search = isset($_GET['search']) ? urlencode($_GET['search']) : '';

if($id <= 0) {
    header('Location: index.php');
    exit;
}

// ===== FETCH CATEGORY DATA =====
$category = null;
$cat_query = $conn->query("SELECT * FROM categories WHERE id = $id");
if($cat_query && $cat_query->num_rows > 0) {
    $category = $cat_query->fetch_assoc();
} else {
    header('Location: index.php');
    exit;
}

// ===== HANDLE EDIT =====
$message = '';
$message_type = '';

if(isset($_POST['save_category'])) {
    $name = trim($_POST['name']);
    $parent_id = intval($_POST['parent_id']);
    $order_position = intval($_POST['order_position']);
    $status = $_POST['status'];
    $slug = trim($_POST['slug']);
    $icon = trim($_POST['icon']);
    
    if(empty($slug)) {
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
    }
    
    if(empty($name)) {
        $message = "Category name is required!";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare("UPDATE categories SET name = ?, parent_id = ?, order_position = ?, status = ?, slug = ?, icon = ? WHERE id = ?");
        $stmt->bind_param("siisssi", $name, $parent_id, $order_position, $status, $slug, $icon, $id);
        if($stmt->execute()) {
            $message = "Category updated successfully!";
            $message_type = "success";
            // Refresh data
            $cat_query = $conn->query("SELECT * FROM categories WHERE id = $id");
            $category = $cat_query->fetch_assoc();
        } else {
            $message = "Error: " . $stmt->error;
            $message_type = "error";
        }
        $stmt->close();
    }
}

// Get parent categories for dropdown (except self)
$parent_cats = [];
$parent_query = $conn->query("SELECT * FROM categories ORDER BY name");
if($parent_query) {
    while($row = $parent_query->fetch_assoc()) {
        if($row['id'] != $id) {
            $parent_cats[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Edit Category - TechPinik Admin</title>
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
        
        .btn-back {
            background: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 10px 24px;
            border-radius: 50px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-back:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: #1a1a2e;
            border: none;
            padding: 12px 35px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(251,191,36,0.3);
        }
        .btn-cancel {
            background: rgba(108, 117, 125, 0.6);
            color: white;
            border: none;
            padding: 12px 35px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: 0.3s;
        }
        .btn-cancel:hover {
            background: rgba(108, 117, 125, 0.8);
            transform: translateY(-2px);
            color: white;
        }
        
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.85);
        }
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 16px;
            font-size: 14px;
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
        }
        .form-group input:focus {
            outline: none;
            border-color: #fbbf24;
        }
        .form-group input::placeholder { color: rgba(255, 255, 255, 0.4); }
        
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 16px;
            font-size: 14px;
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
        }
        .form-group select:focus {
            outline: none;
            border-color: #fbbf24;
        }
        
        /* ===== শুধু ড্রপডাউন অপশনের জন্য ===== */
        select option {
            background: #1a1a3e !important;
            color: #ffffff !important;
            padding: 8px 12px;
        }
        select option:hover,
        select option:focus,
        select option:checked {
            background: #fbbf24 !important;
            color: #1a1a2e !important;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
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
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.05); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.15); border-radius: 10px; }
        
        @media (max-width: 992px) {
            .main-content { margin-left: 0 !important; padding: 15px; }
            .form-row { grid-template-columns: 1fr; }
        }
        @media (max-width: 550px) {
            .main-content { padding: 12px; margin-top: 60px; }
        }
    </style>
</head>
<body>

<?php include '../includes/sidebar.php'; ?>
<?php include '../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-edit"></i> Edit Category</h3>
            <a href="index.php<?php echo !empty($search) ? '?search='.$search : ''; ?>" class="btn-back"><i class="fas fa-arrow-left"></i> Back to List</a>
        </div>
        
        <?php if($message): ?>
        <div class="alert alert-<?php echo $message_type; ?>">
            <span><i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i> <?php echo $message; ?></span>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Category Name *</label>
                    <input type="text" name="name" id="categoryName" required value="<?php echo htmlspecialchars($category['name']); ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-link"></i> Slug (URL)</label>
                    <input type="text" name="slug" id="categorySlug" value="<?php echo htmlspecialchars($category['slug'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-level-up-alt"></i> Parent Category</label>
                    <select name="parent_id">
                        <option value="0">-- Top Level Category --</option>
                        <?php foreach($parent_cats as $pc): ?>
                            <option value="<?php echo $pc['id']; ?>" <?php echo ($category['parent_id'] == $pc['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($pc['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-sort-numeric-down"></i> Order Position</label>
                    <input type="number" name="order_position" value="<?php echo $category['order_position'] ?? 0; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-toggle-on"></i> Status</label>
                    <select name="status">
                        <option value="active" <?php echo ($category['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($category['status'] ?? 'active') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-icons"></i> Icon (Font Awesome Class)</label>
                    <input type="text" name="icon" value="<?php echo htmlspecialchars($category['icon'] ?? ''); ?>" placeholder="e.g. fas fa-laptop">
                    <small style="color: rgba(255,255,255,0.4);">Leave empty for default</small>
                </div>
            </div>
            
            <div style="margin-top: 25px; text-align: right;">
                <a href="index.php<?php echo !empty($search) ? '?search='.$search : ''; ?>" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                <button type="submit" name="save_category" class="btn-submit"><i class="fas fa-save"></i> Update Category</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('categoryName')?.addEventListener('keyup', function() {
    let slugInput = document.getElementById('categorySlug');
    if(slugInput && !slugInput.value) {
        let slug = this.value.toLowerCase()
            .replace(/[^\w\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/--+/g, '-')
            .trim();
        slugInput.value = slug;
    }
});

(function() {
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
    document.addEventListener('DOMContentLoaded', updateLayout);
    window.addEventListener('resize', updateLayout);
    setTimeout(updateLayout, 100);
})();
</script>
</body>
</html>