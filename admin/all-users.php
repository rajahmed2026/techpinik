<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/config/config.php';  // ← এইটা ঠিক আছে!

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    header('Location: login');
    exit;
}

// ===== GET DATABASE CONNECTION =====
$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;
$site_url = SITE_URL;

// ===== ADD COLUMNS IF NOT EXISTS =====
$check_avatar = $conn->query("SHOW COLUMNS FROM admins LIKE 'avatar'");
if($check_avatar && $check_avatar->num_rows == 0) {
    $conn->query("ALTER TABLE admins ADD COLUMN avatar VARCHAR(500) DEFAULT NULL");
}

$check_phone = $conn->query("SHOW COLUMNS FROM admins LIKE 'phone'");
if($check_phone && $check_phone->num_rows == 0) {
    $conn->query("ALTER TABLE admins ADD COLUMN phone VARCHAR(50) DEFAULT NULL");
}

$check_address = $conn->query("SHOW COLUMNS FROM admins LIKE 'address'");
if($check_address && $check_address->num_rows == 0) {
    $conn->query("ALTER TABLE admins ADD COLUMN address TEXT DEFAULT NULL");
}

$check_status = $conn->query("SHOW COLUMNS FROM admins LIKE 'status'");
if($check_status && $check_status->num_rows == 0) {
    $conn->query("ALTER TABLE admins ADD COLUMN status VARCHAR(20) DEFAULT 'active'");
}

$check_user_avatar = $conn->query("SHOW COLUMNS FROM users LIKE 'avatar'");
if($check_user_avatar && $check_user_avatar->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN avatar VARCHAR(500) DEFAULT NULL");
}

// ===== CREATE UPLOAD DIRECTORY =====
$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// ===== HELPER FUNCTIONS =====
function getAvatarUrl($avatar_filename) {
    global $site_url;
    if(empty($avatar_filename)) return '';
    $avatar_path = $_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/' . $avatar_filename;
    if(file_exists($avatar_path)) {
        return $site_url . '/uploads/avatars/' . $avatar_filename;
    }
    return '';
}

function uploadImage($file, $existing_image = null) {
    global $upload_dir;
    
    if(!isset($file) || $file['error'] == UPLOAD_ERR_NO_FILE) {
        return $existing_image;
    }
    
    if($file['error'] != UPLOAD_ERR_OK) {
        return false;
    }
    
    $allowed = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
    if(!in_array($file['type'], $allowed)) {
        return false;
    }
    
    if($file['size'] > 2 * 1024 * 1024) {
        return false;
    }
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'avatar_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
    $target = $upload_dir . $filename;
    
    if(move_uploaded_file($file['tmp_name'], $target)) {
        if($existing_image && file_exists($_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/' . $existing_image)) {
            @unlink($_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/' . $existing_image);
        }
        return $filename;
    }
    
    return false;
}

// ===== ADD NEW ADMIN =====
if(isset($_POST['add_admin'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $role = $_POST['role'];
    $status = $_POST['status'];
    $password = $_POST['password'];
    
    $errors = [];
    if(empty($name)) $errors[] = "Name is required";
    if(empty($email)) $errors[] = "Email is required";
    if(empty($password)) $errors[] = "Password is required";
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";
    
    $check_email = $conn->query("SELECT id FROM admins WHERE email = '$email'");
    if($check_email && $check_email->num_rows > 0) {
        $errors[] = "Email already exists";
    }
    
    if(empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $avatar = uploadImage($_FILES['avatar'], null);
        
        if($avatar !== false) {
            $stmt = $conn->prepare("INSERT INTO admins (name, email, phone, address, role, status, password, avatar) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssss", $name, $email, $phone, $address, $role, $status, $hashed_password, $avatar);
        } else {
            $stmt = $conn->prepare("INSERT INTO admins (name, email, phone, address, role, status, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $name, $email, $phone, $address, $role, $status, $hashed_password);
        }
        
        if($stmt->execute()) {
            header("Location: all-users.php?tab=admins&added=1");
            exit;
        }
    } else {
        $error_msg = implode(", ", $errors);
        header("Location: all-users.php?tab=admins&error=" . urlencode($error_msg));
        exit;
    }
}

// ===== ADD NEW CUSTOMER =====
if(isset($_POST['add_customer'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $status = $_POST['status'];
    $password = $_POST['password'];
    
    $errors = [];
    if(empty($name)) $errors[] = "Name is required";
    if(empty($email)) $errors[] = "Email is required";
    if(empty($password)) $errors[] = "Password is required";
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";
    
    $check_email = $conn->query("SELECT id FROM users WHERE email = '$email'");
    if($check_email && $check_email->num_rows > 0) {
        $errors[] = "Email already exists";
    }
    
    if(empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $avatar = uploadImage($_FILES['avatar'], null);
        
        if($avatar !== false) {
            $stmt = $conn->prepare("INSERT INTO users (name, email, phone, address, status, password, avatar) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $name, $email, $phone, $address, $status, $hashed_password, $avatar);
        } else {
            $stmt = $conn->prepare("INSERT INTO users (name, email, phone, address, status, password) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $name, $email, $phone, $address, $status, $hashed_password);
        }
        
        if($stmt->execute()) {
            header("Location: all-users.php?tab=customers&added=1");
            exit;
        }
    } else {
        $error_msg = implode(", ", $errors);
        header("Location: all-users.php?tab=customers&error=" . urlencode($error_msg));
        exit;
    }
}

// ===== EDIT ADMIN =====
if(isset($_POST['edit_admin'])) {
    $id = intval($_POST['admin_id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $role = $_POST['role'];
    $status = $_POST['status'];
    
    $existing = $conn->query("SELECT avatar FROM admins WHERE id = $id")->fetch_assoc();
    $old_avatar = $existing['avatar'] ?? null;
    $new_avatar = uploadImage($_FILES['avatar'], $old_avatar);
    
    if(!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        if($new_avatar !== false) {
            $stmt = $conn->prepare("UPDATE admins SET name=?, email=?, phone=?, address=?, role=?, status=?, avatar=?, password=? WHERE id=?");
            $stmt->bind_param("ssssssssi", $name, $email, $phone, $address, $role, $status, $new_avatar, $password, $id);
        } else {
            $stmt = $conn->prepare("UPDATE admins SET name=?, email=?, phone=?, address=?, role=?, status=?, password=? WHERE id=?");
            $stmt->bind_param("sssssssi", $name, $email, $phone, $address, $role, $status, $password, $id);
        }
    } else {
        if($new_avatar !== false) {
            $stmt = $conn->prepare("UPDATE admins SET name=?, email=?, phone=?, address=?, role=?, status=?, avatar=? WHERE id=?");
            $stmt->bind_param("sssssssi", $name, $email, $phone, $address, $role, $status, $new_avatar, $id);
        } else {
            $stmt = $conn->prepare("UPDATE admins SET name=?, email=?, phone=?, address=?, role=?, status=? WHERE id=?");
            $stmt->bind_param("ssssssi", $name, $email, $phone, $address, $role, $status, $id);
        }
    }
    
    if($stmt->execute()) {
        if($id == $_SESSION['admin_id']) {
            $_SESSION['admin_name'] = $name;
        }
        header("Location: all-users.php?tab=admins&success=1");
        exit;
    }
    $stmt->close();
}

// ===== EDIT CUSTOMER =====
if(isset($_POST['edit_customer'])) {
    $id = intval($_POST['customer_id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $status = $_POST['status'];
    
    $existing = $conn->query("SELECT avatar FROM users WHERE id = $id")->fetch_assoc();
    $old_avatar = $existing['avatar'] ?? null;
    $new_avatar = uploadImage($_FILES['avatar'], $old_avatar);
    
    if($new_avatar !== false) {
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, address=?, status=?, avatar=? WHERE id=?");
        $stmt->bind_param("ssssssi", $name, $email, $phone, $address, $status, $new_avatar, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, address=?, status=? WHERE id=?");
        $stmt->bind_param("sssssi", $name, $email, $phone, $address, $status, $id);
    }
    
    if($stmt->execute()) {
        header("Location: all-users.php?tab=customers&success=1");
        exit;
    }
    $stmt->close();
}

// ===== DELETE ADMIN =====
if(isset($_GET['delete_admin'])) {
    $id = intval($_GET['delete_admin']);
    if($id != $_SESSION['admin_id']) {
        $admin = $conn->query("SELECT avatar FROM admins WHERE id = $id")->fetch_assoc();
        if($admin && !empty($admin['avatar']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/' . $admin['avatar'])) {
            unlink($_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/' . $admin['avatar']);
        }
        $conn->query("DELETE FROM admins WHERE id = $id");
    }
    header("Location: all-users.php?tab=admins&deleted=1");
    exit;
}

// ===== DELETE CUSTOMER =====
if(isset($_GET['delete_customer'])) {
    $id = intval($_GET['delete_customer']);
    $user = $conn->query("SELECT avatar FROM users WHERE id = $id")->fetch_assoc();
    if($user && !empty($user['avatar']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/' . $user['avatar'])) {
        unlink($_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/' . $user['avatar']);
    }
    $conn->query("DELETE FROM users WHERE id = $id");
    header("Location: all-users.php?tab=customers&deleted=1");
    exit;
}

// ===== TOGGLE ADMIN STATUS =====
if(isset($_GET['toggle_admin'])) {
    $id = intval($_GET['id']);
    $current = $_GET['status'];
    $new = $current == 'active' ? 'inactive' : 'active';
    $conn->query("UPDATE admins SET status = '$new' WHERE id = $id");
    header("Location: all-users.php?tab=admins&toggled=1");
    exit;
}

// ===== TOGGLE CUSTOMER STATUS =====
if(isset($_GET['toggle_customer'])) {
    $id = intval($_GET['id']);
    $current = $_GET['status'];
    $new = $current == 'active' ? 'inactive' : 'active';
    $conn->query("UPDATE users SET status = '$new' WHERE id = $id");
    header("Location: all-users.php?tab=customers&toggled=1");
    exit;
}

// ===== GET ALL ADMINS =====
$admins = [];
$admin_query = $conn->query("SELECT * FROM admins ORDER BY id DESC");
if($admin_query) {
    while($row = $admin_query->fetch_assoc()) {
        $admins[] = $row;
    }
}

// ===== GET ALL CUSTOMERS =====
$customers = [];
$cust_query = $conn->query("SELECT * FROM users WHERE role = 'user' OR role IS NULL ORDER BY id DESC");
if($cust_query) {
    while($row = $cust_query->fetch_assoc()) {
        $customers[] = $row;
    }
}

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'admins';
$edit_admin_id = isset($_GET['edit_admin_id']) ? intval($_GET['edit_admin_id']) : 0;
$edit_customer_id = isset($_GET['edit_customer_id']) ? intval($_GET['edit_customer_id']) : 0;
$add_admin = isset($_GET['add_admin']) ? true : false;
$add_customer = isset($_GET['add_customer']) ? true : false;
$edit_admin_data = null;
$edit_customer_data = null;

if($edit_admin_id > 0) {
    $edit_admin_data = $conn->query("SELECT * FROM admins WHERE id = $edit_admin_id")->fetch_assoc();
}
if($edit_customer_id > 0) {
    $edit_customer_data = $conn->query("SELECT * FROM users WHERE id = $edit_customer_id")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>All Users - TechPinik Admin</title>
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
        .page-header { margin-bottom: 25px; }
        .page-header h1 { font-size: 24px; color: #ffffff; display: flex; align-items: center; gap: 10px; }
        .page-header p { color: rgba(255,255,255,0.7); font-size: 14px; margin-top: 5px; }
        .alert { padding: 15px 20px; border-radius: 16px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; backdrop-filter: blur(10px); animation: slideDown 0.3s ease; }
        .alert-success { background: rgba(40, 167, 69, 0.2); color: #88ff9e; border-left: 4px solid #28a745; }
        .alert-error { background: rgba(220, 53, 69, 0.2); color: #ffaaaa; border-left: 4px solid #dc3545; }
        .alert-close { background: none; border: none; font-size: 20px; cursor: pointer; opacity: 0.7; color: inherit; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        .tabs { display: flex; gap: 12px; margin-bottom: 25px; flex-wrap: wrap; }
        .tab-btn { background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(8px); padding: 10px 24px; border-radius: 40px; text-decoration: none; font-size: 14px; font-weight: 600; color: rgba(255, 255, 255, 0.8); transition: 0.3s; display: inline-flex; align-items: center; gap: 8px; border: 1px solid rgba(255, 255, 255, 0.15); }
        .tab-btn.active { background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #1a1a2e; border: none; }
        .tab-btn:hover { transform: translateY(-2px); background: rgba(255, 255, 255, 0.2); }
        .btn-add {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 40px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: 0.3s;
        }
        .btn-add:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(40,167,69,0.3); color: white; }
        .card { background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(12px); border-radius: 28px; padding: 25px; border: 1px solid rgba(255, 255, 255, 0.08); }
        .card-header { margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .card-header h3 { font-size: 18px; color: #ffffff; display: flex; align-items: center; gap: 10px; margin: 0; }
        .card-header h3 i { color: #fbbf24; }
        .table-responsive { overflow-x: auto; border-radius: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 14px 12px; text-align: left; border-bottom: 1px solid rgba(255, 255, 255, 0.06); font-size: 13px; }
        th { background: rgba(255, 255, 255, 0.05); font-weight: 600; color: #fbbf24; }
        td { color: rgba(255, 255, 255, 0.85); }
        .avatar-img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }
        .avatar-placeholder { width: 40px; height: 40px; background: linear-gradient(135deg, #fbbf24, #f59e0b); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #1a1a2e; font-weight: bold; font-size: 18px; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .status-active { background: rgba(40, 167, 69, 0.2); color: #88ff9e; }
        .status-inactive { background: rgba(220, 53, 69, 0.2); color: #ffaaaa; }
        .role-badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; display: inline-block; }
        .role-super_admin { background: rgba(231, 76, 60, 0.2); color: #ffaaaa; }
        .role-admin { background: rgba(255, 193, 7, 0.2); color: #fbbf24; }
        .role-manager { background: rgba(52, 152, 219, 0.2); color: #7df0ff; }
        .role-editor { background: rgba(46, 204, 113, 0.2); color: #88ff9e; }
        .role-sales { background: rgba(155, 89, 182, 0.2); color: #d4a0ff; }
        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
        .edit-btn, .delete-btn, .toggle-btn { padding: 6px 12px; border-radius: 25px; text-decoration: none; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; transition: 0.2s; }
        .edit-btn { background: #fbbf24; color: #1a1a2e; }
        .edit-btn:hover { background: #f59e0b; transform: translateY(-2px); }
        .delete-btn { background: #dc3545; color: white; }
        .delete-btn:hover { background: #c82333; transform: translateY(-2px); }
        .toggle-btn { background: #17a2b8; color: white; }
        .toggle-btn:hover { background: #138496; transform: translateY(-2px); }
        .empty-state { text-align: center; padding: 60px; color: rgba(255,255,255,0.5); }
        .empty-state i { font-size: 48px; margin-bottom: 15px; color: rgba(255,255,255,0.15); }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 1001; align-items: center; justify-content: center; }
        .modal.show { display: flex; }
        .modal-content { background: rgba(30, 30, 60, 0.95); backdrop-filter: blur(20px); border-radius: 28px; width: 90%; max-width: 600px; max-height: 85vh; overflow-y: auto; border: 1px solid rgba(255, 255, 255, 0.1); }
        .modal-header { padding: 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; background: rgba(0,0,0,0.3); }
        .modal-header h3 { font-size: 20px; color: #fbbf24; }
        .modal-close { background: none; border: none; font-size: 28px; cursor: pointer; color: rgba(255,255,255,0.7); text-decoration: none; }
        .modal-body { padding: 20px; }
        .modal-footer { padding: 15px 20px; border-top: 1px solid rgba(255, 255, 255, 0.1); display: flex; justify-content: flex-end; gap: 10px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 13px; color: rgba(255, 255, 255, 0.85); }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 16px;
            font-size: 14px;
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #fbbf24;
        }
        .form-group input::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }
        .form-group select option {
            background: #1a1a2e;
            color: #ffffff;
            padding: 10px;
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .btn-submit { background: linear-gradient(135deg, #28a745, #1e7e34); color: white; border: none; padding: 12px 30px; border-radius: 40px; cursor: pointer; font-size: 14px; font-weight: 600; transition: 0.3s; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(40,167,69,0.3); }
        .btn-cancel { background: rgba(108, 117, 125, 0.6); color: white; border: none; padding: 12px 30px; border-radius: 40px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px; font-weight: 600; transition: 0.3s; }
        .btn-cancel:hover { transform: translateY(-2px); }
        .image-preview { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; margin-top: 10px; border: 2px solid #fbbf24; padding: 2px; }
        .avatar-upload-label { display: inline-block; background: #fbbf24; color: #1a1a2e; padding: 6px 16px; border-radius: 30px; cursor: pointer; font-size: 12px; margin-top: 8px; transition: 0.3s; }
        .avatar-upload-label:hover { background: #f59e0b; }
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.05); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.15); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.25); }
        @media (max-width: 992px) { 
            .main-content { margin-left: 0 !important; padding: 15px; } 
            .form-row { grid-template-columns: 1fr; }
        }
        @media (max-width: 550px) {
            .main-content { padding: 12px; margin-top: 60px; }
            th, td { padding: 10px 8px; font-size: 11px; }
            .avatar-img, .avatar-placeholder { width: 32px; height: 32px; font-size: 14px; }
            .action-buttons { gap: 4px; }
            .edit-btn, .delete-btn, .toggle-btn { padding: 4px 8px; font-size: 9px; }
        }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    <?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success"><span><i class="fas fa-check-circle"></i> User updated successfully!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if(isset($_GET['added'])): ?>
    <div class="alert alert-success"><span><i class="fas fa-check-circle"></i> User added successfully!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if(isset($_GET['deleted'])): ?>
    <div class="alert alert-success"><span><i class="fas fa-check-circle"></i> User deleted successfully!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if(isset($_GET['toggled'])): ?>
    <div class="alert alert-success"><span><i class="fas fa-check-circle"></i> Status updated successfully!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if(isset($_GET['error'])): ?>
    <div class="alert alert-error"><span><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_GET['error']); ?></span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <div class="page-header">
        <h1><i class="fas fa-users-cog"></i> All Users</h1>
        <p>Manage administrators, staff and customers</p>
    </div>
    
    <div class="tabs">
        <a href="?tab=admins" class="tab-btn <?php echo $active_tab == 'admins' ? 'active' : ''; ?>">
            <i class="fas fa-user-shield"></i> Administrators (<?php echo count($admins); ?>)
        </a>
        <a href="?tab=customers" class="tab-btn <?php echo $active_tab == 'customers' ? 'active' : ''; ?>">
            <i class="fas fa-user-friends"></i> Customers (<?php echo count($customers); ?>)
        </a>
    </div>
    
    <!-- Admins Tab -->
    <?php if($active_tab == 'admins'): ?>
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-user-shield"></i> Administrators & Staff</h3>
            <a href="?add_admin=1&tab=admins" class="btn-add"><i class="fas fa-plus"></i> Add New Admin</a>
        </div>
        <div class="table-responsive">
            <?php if(count($admins) > 0): ?>
            <table>
                <thead>
                    <tr><th>ID</th><th>Photo</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach($admins as $admin): 
                        $avatar_url = getAvatarUrl($admin['avatar'] ?? '');
                    ?>
                    <tr>
                        <td>#<?php echo $admin['id']; ?></td>
                        <td>
                            <?php if(!empty($avatar_url)): ?>
                                <img src="<?php echo $avatar_url; ?>" class="avatar-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="avatar-placeholder" style="display:none;"><?php echo strtoupper(substr($admin['name'], 0, 1)); ?></div>
                            <?php else: ?>
                                <div class="avatar-placeholder"><?php echo strtoupper(substr($admin['name'], 0, 1)); ?></div>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($admin['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($admin['email']); ?></td>
                        <td><span class="role-badge role-<?php echo $admin['role'] ?? 'admin'; ?>"><?php echo ucfirst(str_replace('_', ' ', $admin['role'] ?? 'Admin')); ?></span></td>
                        <td><span class="status-badge <?php echo ($admin['status'] ?? 'active') == 'active' ? 'status-active' : 'status-inactive'; ?>"><?php echo ucfirst($admin['status'] ?? 'Active'); ?></span></td>
                        <td>
                            <div class="action-buttons">
                                <a href="?edit_admin_id=<?php echo $admin['id']; ?>&tab=admins" class="edit-btn"><i class="fas fa-edit"></i></a>
                                <?php if($admin['id'] != $_SESSION['admin_id']): ?>
                                    <a href="?toggle_admin=1&id=<?php echo $admin['id']; ?>&status=<?php echo $admin['status'] ?? 'active'; ?>" class="toggle-btn" onclick="return confirm('Change status?')"><i class="fas <?php echo ($admin['status'] ?? 'active') == 'active' ? 'fa-ban' : 'fa-check-circle'; ?>"></i></a>
                                    <a href="?delete_admin=<?php echo $admin['id']; ?>" class="delete-btn" onclick="return confirm('Delete this admin?')"><i class="fas fa-trash"></i></a>
                                <?php else: ?>
                                    <span style="color:#28a745;"><i class="fas fa-check-circle"></i></span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state"><i class="fas fa-user-shield"></i><p>No administrators found</p></div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Customers Tab -->
    <?php if($active_tab == 'customers'): ?>
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-user-friends"></i> Registered Customers</h3>
            <a href="?add_customer=1&tab=customers" class="btn-add"><i class="fas fa-plus"></i> Add New Customer</a>
        </div>
        <div class="table-responsive">
            <?php if(count($customers) > 0): ?>
            <table>
                <thead>
                    <tr><th>ID</th><th>Photo</th><th>Name</th><th>Email</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach($customers as $user): 
                        $avatar_url = getAvatarUrl($user['avatar'] ?? '');
                    ?>
                    <tr>
                        <td>#<?php echo $user['id']; ?></td>
                        <td>
                            <?php if(!empty($avatar_url)): ?>
                                <img src="<?php echo $avatar_url; ?>" class="avatar-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="avatar-placeholder" style="display:none;"><?php echo strtoupper(substr($user['name'] ?? 'U', 0, 1)); ?></div>
                            <?php else: ?>
                                <div class="avatar-placeholder"><?php echo strtoupper(substr($user['name'] ?? 'U', 0, 1)); ?></div>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($user['name'] ?? 'N/A'); ?></strong></td>
                        <td><?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?></td>
                        <td><span class="status-badge <?php echo ($user['status'] ?? 'active') == 'active' ? 'status-active' : 'status-inactive'; ?>"><?php echo ucfirst($user['status'] ?? 'Active'); ?></span></td>
                        <td>
                            <div class="action-buttons">
                                <a href="?edit_customer_id=<?php echo $user['id']; ?>&tab=customers" class="edit-btn"><i class="fas fa-edit"></i></a>
                                <a href="?toggle_customer=1&id=<?php echo $user['id']; ?>&status=<?php echo $user['status'] ?? 'active'; ?>" class="toggle-btn" onclick="return confirm('Change status?')"><i class="fas <?php echo ($user['status'] ?? 'active') == 'active' ? 'fa-ban' : 'fa-check-circle'; ?>"></i></a>
                                <a href="?delete_customer=<?php echo $user['id']; ?>" class="delete-btn" onclick="return confirm('Delete this customer?')"><i class="fas fa-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state"><i class="fas fa-user-friends"></i><p>No customers found</p></div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Add Admin Modal -->
<?php if($add_admin): ?>
<div id="addAdminModal" class="modal show">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus"></i> Add New Administrator</h3>
            <a href="all-users.php?tab=admins" class="modal-close">&times;</a>
        </div>
        <form method="POST" action="all-users.php" enctype="multipart/form-data">
            <div class="modal-body">
                <div class="form-group" style="text-align: center;">
                    <div class="avatar-placeholder" style="width:80px; height:80px; margin:0 auto; font-size:32px;">A</div>
                    <div><label class="avatar-upload-label"><i class="fas fa-camera"></i> Photo <input type="file" name="avatar" accept="image/*" style="display:none;" onchange="previewImageAdd(this, 'adminAddPreview')"></label></div>
                    <div id="adminAddPreview" style="margin-top:10px;"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Full Name *</label><input type="text" name="name" required></div>
                    <div class="form-group"><label>Email *</label><input type="email" name="email" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Phone</label><input type="text" name="phone"></div>
                    <div class="form-group"><label>Address</label><input type="text" name="address"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Role</label>
                        <select name="role">
                            <option value="super_admin">Super Admin</option>
                            <option value="admin">Admin</option>
                            <option value="manager">Manager</option>
                            <option value="editor">Editor</option>
                            <option value="sales">Sales</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Status</label>
                        <select name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label>Password *</label><input type="password" name="password" required></div>
            </div>
            <div class="modal-footer">
                <a href="all-users.php?tab=admins" class="btn-cancel">Cancel</a>
                <button type="submit" name="add_admin" class="btn-submit"><i class="fas fa-save"></i> Add</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Add Customer Modal -->
<?php if($add_customer): ?>
<div id="addCustomerModal" class="modal show">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus"></i> Add New Customer</h3>
            <a href="all-users.php?tab=customers" class="modal-close">&times;</a>
        </div>
        <form method="POST" action="all-users.php" enctype="multipart/form-data">
            <div class="modal-body">
                <div class="form-group" style="text-align: center;">
                    <div class="avatar-placeholder" style="width:80px; height:80px; margin:0 auto; font-size:32px;">U</div>
                    <div><label class="avatar-upload-label"><i class="fas fa-camera"></i> Photo <input type="file" name="avatar" accept="image/*" style="display:none;" onchange="previewImageAdd(this, 'customerAddPreview')"></label></div>
                    <div id="customerAddPreview" style="margin-top:10px;"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Full Name *</label><input type="text" name="name" required></div>
                    <div class="form-group"><label>Email *</label><input type="email" name="email" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Phone</label><input type="text" name="phone"></div>
                    <div class="form-group"><label>Address</label><input type="text" name="address"></div>
                </div>
                <div class="form-group"><label>Status</label>
                    <select name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="form-group"><label>Password *</label><input type="password" name="password" required></div>
            </div>
            <div class="modal-footer">
                <a href="all-users.php?tab=customers" class="btn-cancel">Cancel</a>
                <button type="submit" name="add_customer" class="btn-submit"><i class="fas fa-save"></i> Add</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Edit Admin Modal -->
<?php if($edit_admin_data): ?>
<div id="editAdminModal" class="modal show">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-edit"></i> Edit Administrator</h3>
            <button class="modal-close" onclick="closeModal('editAdminModal')">&times;</button>
        </div>
        <form method="POST" action="all-users.php" enctype="multipart/form-data">
            <div class="modal-body">
                <input type="hidden" name="admin_id" value="<?php echo $edit_admin_data['id']; ?>">
                <div class="form-group" style="text-align: center;">
                    <?php 
                    $edit_avatar_url = getAvatarUrl($edit_admin_data['avatar'] ?? '');
                    if(!empty($edit_avatar_url)): ?>
                        <img src="<?php echo $edit_avatar_url; ?>" class="image-preview" id="adminImagePreview">
                    <?php else: ?>
                        <div class="avatar-placeholder" style="width:80px; height:80px; margin:0 auto; font-size:32px; display:flex; align-items:center; justify-content:center;"><?php echo strtoupper(substr($edit_admin_data['name'], 0, 1)); ?></div>
                    <?php endif; ?>
                    <div><label class="avatar-upload-label"><i class="fas fa-camera"></i> Change <input type="file" name="avatar" accept="image/*" style="display:none;" onchange="previewImage(this, 'adminImagePreview')"></label></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Full Name</label><input type="text" name="name" value="<?php echo htmlspecialchars($edit_admin_data['name']); ?>" required></div>
                    <div class="form-group"><label>Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($edit_admin_data['email']); ?>" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?php echo htmlspecialchars($edit_admin_data['phone'] ?? ''); ?>"></div>
                    <div class="form-group"><label>Address</label><input type="text" name="address" value="<?php echo htmlspecialchars($edit_admin_data['address'] ?? ''); ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Role</label>
                        <select name="role">
                            <option value="super_admin" <?php echo ($edit_admin_data['role'] ?? '') == 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                            <option value="admin" <?php echo ($edit_admin_data['role'] ?? 'admin') == 'admin' ? 'selected' : ''; ?>>Admin</option>
                            <option value="manager" <?php echo ($edit_admin_data['role'] ?? '') == 'manager' ? 'selected' : ''; ?>>Manager</option>
                            <option value="editor" <?php echo ($edit_admin_data['role'] ?? '') == 'editor' ? 'selected' : ''; ?>>Editor</option>
                            <option value="sales" <?php echo ($edit_admin_data['role'] ?? '') == 'sales' ? 'selected' : ''; ?>>Sales</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Status</label>
                        <select name="status">
                            <option value="active" <?php echo ($edit_admin_data['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($edit_admin_data['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label>New Password <small style="color:rgba(255,255,255,0.4);">(leave blank to keep current)</small></label><input type="password" name="password" placeholder="Enter new password"></div>
            </div>
            <div class="modal-footer">
                <a href="all-users.php?tab=admins" class="btn-cancel">Cancel</a>
                <button type="submit" name="edit_admin" class="btn-submit"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Edit Customer Modal -->
<?php if($edit_customer_data): ?>
<div id="editCustomerModal" class="modal show">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-edit"></i> Edit Customer</h3>
            <button class="modal-close" onclick="closeModal('editCustomerModal')">&times;</button>
        </div>
        <form method="POST" action="all-users.php" enctype="multipart/form-data">
            <div class="modal-body">
                <input type="hidden" name="customer_id" value="<?php echo $edit_customer_data['id']; ?>">
                <div class="form-group" style="text-align: center;">
                    <?php 
                    $edit_customer_avatar_url = getAvatarUrl($edit_customer_data['avatar'] ?? '');
                    if(!empty($edit_customer_avatar_url)): ?>
                        <img src="<?php echo $edit_customer_avatar_url; ?>" class="image-preview" id="customerImagePreview">
                    <?php else: ?>
                        <div class="avatar-placeholder" style="width:80px; height:80px; margin:0 auto; font-size:32px; display:flex; align-items:center; justify-content:center;"><?php echo strtoupper(substr($edit_customer_data['name'] ?? 'U', 0, 1)); ?></div>
                    <?php endif; ?>
                    <div><label class="avatar-upload-label"><i class="fas fa-camera"></i> Change <input type="file" name="avatar" accept="image/*" style="display:none;" onchange="previewImage(this, 'customerImagePreview')"></label></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Full Name</label><input type="text" name="name" value="<?php echo htmlspecialchars($edit_customer_data['name'] ?? ''); ?>" required></div>
                    <div class="form-group"><label>Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($edit_customer_data['email'] ?? ''); ?>" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?php echo htmlspecialchars($edit_customer_data['phone'] ?? ''); ?>"></div>
                    <div class="form-group"><label>Address</label><input type="text" name="address" value="<?php echo htmlspecialchars($edit_customer_data['address'] ?? ''); ?>"></div>
                </div>
                <div class="form-group"><label>Status</label>
                    <select name="status">
                        <option value="active" <?php echo ($edit_customer_data['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($edit_customer_data['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="banned" <?php echo ($edit_customer_data['status'] ?? '') == 'banned' ? 'selected' : ''; ?>>Banned</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <a href="all-users.php?tab=customers" class="btn-cancel">Cancel</a>
                <button type="submit" name="edit_customer" class="btn-submit"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
    window.location.href = 'all-users.php?tab=admins';
}

function previewImage(input, previewId) {
    if(input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var preview = document.getElementById(previewId);
            if(preview) {
                preview.src = e.target.result;
            } else {
                var img = document.createElement('img');
                img.id = previewId;
                img.className = 'image-preview';
                img.src = e.target.result;
                input.parentNode.parentNode.insertBefore(img, input.parentNode);
            }
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function previewImageAdd(input, containerId) {
    if(input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var container = document.getElementById(containerId);
            if(container) {
                container.innerHTML = '<img src="' + e.target.result + '" class="image-preview">';
            }
        }
        reader.readAsDataURL(input.files[0]);
    }
}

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