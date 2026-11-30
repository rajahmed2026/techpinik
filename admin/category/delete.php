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

// ===== CHECK FOR SUBCATEGORIES =====
$sub_check = $conn->query("SELECT COUNT(*) as cnt FROM categories WHERE parent_id = $id");
$sub_count = $sub_check->fetch_assoc()['cnt'];

// ===== HANDLE DELETE =====
if(isset($_POST['confirm_delete'])) {
    if($sub_count > 0) {
        $msg = "Cannot delete category with subcategories!";
        $type = "error";
    } else {
        $conn->query("DELETE FROM categories WHERE id = $id");
        $msg = "Category deleted successfully!";
        $type = "success";
    }
    $redirect_url = "index.php?msg=" . urlencode($msg) . "&type=" . $type;
    if(!empty($search)) {
        $redirect_url .= "&search=" . $search;
    }
    header("Location: " . $redirect_url);
    exit;
}

if(isset($_POST['cancel_delete'])) {
    $redirect_url = "index.php";
    if(!empty($search)) {
        $redirect_url .= "?search=" . $search;
    }
    header("Location: " . $redirect_url);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Delete Category - TechPinik Admin</title>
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
        
        .btn-delete {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            border: none;
            padding: 12px 35px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220,53,69,0.3);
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
            transition: 0.3s;
        }
        .btn-cancel:hover {
            background: rgba(108, 117, 125, 0.8);
            transform: translateY(-2px);
            color: white;
        }
        
        .delete-box {
            text-align: center;
            padding: 20px 0;
        }
        .delete-box .icon {
            font-size: 60px;
            color: #dc3545;
            margin-bottom: 15px;
        }
        .delete-box h4 {
            color: #fff;
            font-size: 18px;
            margin-bottom: 10px;
        }
        .delete-box p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
            margin-bottom: 5px;
        }
        .delete-box .category-name {
            color: #fbbf24;
            font-weight: 700;
            font-size: 18px;
        }
        .delete-box .warning {
            color: #ffaaaa;
            font-size: 13px;
            margin-top: 15px;
            padding: 10px;
            background: rgba(220, 53, 69, 0.15);
            border-radius: 12px;
            border-left: 3px solid #dc3545;
        }
        
        .btn-group {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 25px;
        }
        
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.05); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.15); border-radius: 10px; }
        
        @media (max-width: 992px) {
            .main-content { margin-left: 0 !important; padding: 15px; }
        }
        @media (max-width: 550px) {
            .main-content { padding: 12px; margin-top: 60px; }
            .btn-group { flex-direction: column; gap: 10px; }
            .btn-delete, .btn-cancel { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>

<?php include '../includes/sidebar.php'; ?>
<?php include '../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-trash-alt"></i> Delete Category</h3>
            <a href="index.php<?php echo !empty($search) ? '?search='.$search : ''; ?>" class="btn-back"><i class="fas fa-arrow-left"></i> Back to List</a>
        </div>
        
        <div class="delete-box">
            <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
            <h4>Are you sure you want to delete this category?</h4>
            <p>Category: <span class="category-name"><?php echo htmlspecialchars($category['name']); ?></span></p>
            <?php if(!empty($category['slug'])): ?>
                <p>Slug: <?php echo htmlspecialchars($category['slug']); ?></p>
            <?php endif; ?>
            
            <?php if($sub_count > 0): ?>
                <div class="warning">
                    <i class="fas fa-times-circle"></i> 
                    This category has <strong><?php echo $sub_count; ?></strong> subcategory(ies). 
                    Please delete them first or assign them to another parent.
                </div>
            <?php else: ?>
                <div class="warning" style="border-left-color: #fbbf24; background: rgba(251,191,36,0.1); color: #fbbf24;">
                    <i class="fas fa-info-circle"></i> 
                    This action cannot be undone. All associated data will be permanently removed.
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" style="display: inline;">
                <div class="btn-group">
                    <button type="submit" name="cancel_delete" class="btn-cancel"><i class="fas fa-times"></i> Cancel</button>
                    <?php if($sub_count == 0): ?>
                        <button type="submit" name="confirm_delete" class="btn-delete"><i class="fas fa-trash"></i> Confirm Delete</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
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