<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/config/config.php';

// ===== SESSION CHECK =====
if (!isset($_SESSION['admin_id'])) {
    header('Location: login');
    exit;
}

// ===== GET DATABASE CONNECTION =====
$conn = getDB();
$admin_id = $_SESSION['admin_id'];
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$site_url = SITE_URL;

// ========== কলাম চেক এবং যোগ করার কোড ==========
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

$check_bio = $conn->query("SHOW COLUMNS FROM admins LIKE 'bio'");
if($check_bio && $check_bio->num_rows == 0) {
    $conn->query("ALTER TABLE admins ADD COLUMN bio TEXT DEFAULT NULL");
}
// ========== কলাম যোগ করার কোড শেষ ==========

// Create upload directory
$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Get admin data
$admin_query = $conn->prepare("SELECT * FROM admins WHERE id = ?");
$admin_query->bind_param("i", $admin_id);
$admin_query->execute();
$admin_data = $admin_query->get_result()->fetch_assoc();
$admin_query->close();

$message = '';
$message_type = '';

// Handle avatar upload
if(isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
    $file = $_FILES['avatar'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if(in_array($ext, $allowed)) {
        $filename = 'avatar_' . $admin_id . '_' . time() . '.' . $ext;
        $target = $upload_dir . $filename;
        
        if(move_uploaded_file($file['tmp_name'], $target)) {
            // Delete old avatar
            if(!empty($admin_data['avatar']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/' . $admin_data['avatar'])) {
                unlink($_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/' . $admin_data['avatar']);
            }
            
            $stmt = $conn->prepare("UPDATE admins SET avatar = ? WHERE id = ?");
            $stmt->bind_param("si", $filename, $admin_id);
            $stmt->execute();
            $stmt->close();
            
            header("Location: profile.php?success=1");
            exit;
        }
    }
}

// Remove avatar
if(isset($_POST['remove_avatar'])) {
    if(!empty($admin_data['avatar']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/' . $admin_data['avatar'])) {
        unlink($_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/' . $admin_data['avatar']);
    }
    $stmt = $conn->prepare("UPDATE admins SET avatar = NULL WHERE id = ?");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $stmt->close();
    header("Location: profile.php?removed=1");
    exit;
}

// Update profile
if(isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $bio = trim($_POST['bio']);
    
    $stmt = $conn->prepare("UPDATE admins SET name = ?, email = ?, phone = ?, address = ?, bio = ? WHERE id = ?");
    $stmt->bind_param("sssssi", $name, $email, $phone, $address, $bio, $admin_id);
    if($stmt->execute()) {
        $_SESSION['admin_name'] = $name;
        header("Location: profile.php?updated=1");
        exit;
    }
}

// Change password
if(isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    if($new !== $confirm) {
        $message = "Passwords do not match!";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare("SELECT password FROM admins WHERE id = ?");
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $hash = $stmt->get_result()->fetch_assoc()['password'];
        $stmt->close();
        
        if(password_verify($current, $hash)) {
            $new_hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $new_hash, $admin_id);
            $stmt->execute();
            $stmt->close();
            header("Location: profile.php?password=1");
            exit;
        } else {
            $message = "Current password is wrong!";
            $message_type = "error";
        }
    }
}

// Refresh admin data after updates
$admin_query = $conn->prepare("SELECT * FROM admins WHERE id = ?");
$admin_query->bind_param("i", $admin_id);
$admin_query->execute();
$admin_data = $admin_query->get_result()->fetch_assoc();
$admin_query->close();

// Get stats
$total_products = 0;
$check_products = $conn->query("SHOW TABLES LIKE 'products'");
if ($check_products && $check_products->num_rows > 0) {
    $result = $conn->query("SELECT COUNT(*) as total FROM products");
    $total_products = $result ? $result->fetch_assoc()['total'] : 0;
}

$total_orders = 0;
$check_orders = $conn->query("SHOW TABLES LIKE 'orders'");
if ($check_orders && $check_orders->num_rows > 0) {
    $result = $conn->query("SELECT COUNT(*) as total FROM orders");
    $total_orders = $result ? $result->fetch_assoc()['total'] : 0;
}

$avatar_url = !empty($admin_data['avatar']) ? $site_url . '/uploads/avatars/' . $admin_data['avatar'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>My Profile - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon.ico">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon.ico">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, 
                #0f0c29 0%,
                #302b63 50%,
                #24243e 100%
            );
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
            border: 1px solid rgba(40, 167, 69, 0.3);
        }
        .alert-error {
            background: rgba(220, 53, 69, 0.2);
            color: #ffaaaa;
            border: 1px solid rgba(220, 53, 69, 0.3);
        }
        .alert-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: inherit;
            opacity: 0.7;
        }
        .alert-close:hover { opacity: 1; }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .profile-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(12px);
            border-radius: 28px;
            padding: 30px;
            margin-bottom: 25px;
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        
        .profile-flex {
            display: flex;
            align-items: center;
            gap: 30px;
            flex-wrap: wrap;
        }
        
        .avatar-wrapper {
            position: relative;
        }
        
        .avatar-img {
            width: 120px;
            height: 120px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fbbf24;
            font-size: 48px;
            font-weight: bold;
            overflow: hidden;
            border: 3px solid #fbbf24;
        }
        .avatar-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .avatar-upload {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: #fbbf24;
            border-radius: 50%;
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: 0.3s;
            border: none;
            color: #1a1a2e;
        }
        .avatar-upload:hover { transform: scale(1.1); }
        .avatar-remove {
            right: 45px;
            background: #dc3545;
            color: white;
        }
        
        .profile-info h2 {
            font-size: 24px;
            margin-bottom: 8px;
            color: #ffffff;
        }
        .profile-info p {
            opacity: 0.8;
            margin-bottom: 5px;
            font-size: 14px;
            color: rgba(255,255,255,0.8);
        }
        .profile-info p i {
            color: #fbbf24;
            width: 20px;
        }
        
        .profile-stats {
            display: flex;
            gap: 15px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        .stat-item {
            background: rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 8px 20px;
            text-align: center;
        }
        .stat-item .number {
            font-size: 22px;
            font-weight: 700;
            color: #fbbf24;
        }
        .stat-item .label {
            font-size: 11px;
            opacity: 0.7;
        }
        
        .form-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(12px);
            border-radius: 28px;
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        
        .form-card h3 {
            font-size: 18px;
            color: #ffffff;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #fbbf24;
            display: inline-block;
        }
        .form-card h3 i {
            color: #fbbf24;
            margin-right: 8px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.85);
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 16px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #fbbf24;
        }
        .form-group input::placeholder, .form-group textarea::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40,167,69,0.3);
        }
        
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.25);
        }
        
        @media (max-width: 992px) {
            .main-content {
                margin-left: 0 !important;
                padding: 15px;
            }
            .form-row {
                grid-template-columns: 1fr;
            }
            .profile-flex {
                flex-direction: column;
                text-align: center;
            }
        }
        
        @media (max-width: 550px) {
            .main-content {
                padding: 12px;
                margin-top: 60px;
            }
            .avatar-img {
                width: 90px;
                height: 90px;
                font-size: 36px;
            }
            .profile-info h2 {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    <?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success"><span><i class="fas fa-check-circle"></i> Profile photo updated!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if(isset($_GET['removed'])): ?>
    <div class="alert alert-success"><span><i class="fas fa-check-circle"></i> Profile photo removed!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if(isset($_GET['updated'])): ?>
    <div class="alert alert-success"><span><i class="fas fa-check-circle"></i> Profile updated successfully!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if(isset($_GET['password'])): ?>
    <div class="alert alert-success"><span><i class="fas fa-check-circle"></i> Password changed successfully!</span><button class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>" id="alertMsg">
        <span><i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i> <?php echo $message; ?></span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <script>setTimeout(() => { let a = document.getElementById('alertMsg'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <!-- Profile Card -->
    <div class="profile-card">
        <div class="profile-flex">
            <div class="avatar-wrapper">
                <div class="avatar-img">
                    <?php if(!empty($avatar_url)): ?>
                        <img src="<?php echo $avatar_url; ?>" id="avatarPreview" onerror="this.onerror=null; this.parentElement.innerHTML='<?php echo strtoupper(substr($admin_data['name'] ?? 'A', 0, 1)); ?>'">
                    <?php else: ?>
                        <?php echo strtoupper(substr($admin_data['name'] ?? 'A', 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <form method="POST" action="" enctype="multipart/form-data" id="avatarForm">
                    <label for="avatarInput" class="avatar-upload">
                        <i class="fas fa-camera"></i>
                    </label>
                    <input type="file" name="avatar" id="avatarInput" accept="image/*" style="display: none;" onchange="this.form.submit()">
                </form>
                <?php if(!empty($admin_data['avatar'])): ?>
                <form method="POST" action="" style="display: inline;">
                    <button type="submit" name="remove_avatar" class="avatar-upload avatar-remove" onclick="return confirm('Remove profile photo?')" style="cursor: pointer; border: none;">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
                <?php endif; ?>
            </div>
            <div class="profile-info">
                <h2><?php echo htmlspecialchars($admin_data['name'] ?? 'Admin'); ?></h2>
                <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($admin_data['email'] ?? ''); ?></p>
                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($admin_data['phone'] ?? 'Not provided'); ?></p>
                <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($admin_data['address'] ?? 'Not provided'); ?></p>
                <div class="profile-stats">
                    <div class="stat-item"><div class="number"><?php echo $total_products; ?></div><div class="label">Products</div></div>
                    <div class="stat-item"><div class="number"><?php echo $total_orders; ?></div><div class="label">Orders</div></div>
                    <div class="stat-item"><div class="number"><?php echo date('Y'); ?></div><div class="label">Year</div></div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit Profile Form -->
    <div class="form-card">
        <h3><i class="fas fa-user-edit"></i> Edit Profile</h3>
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($admin_data['name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($admin_data['email'] ?? ''); ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($admin_data['phone'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <input type="text" name="address" value="<?php echo htmlspecialchars($admin_data['address'] ?? ''); ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Bio</label>
                <textarea name="bio" rows="3"><?php echo htmlspecialchars($admin_data['bio'] ?? ''); ?></textarea>
            </div>
            <button type="submit" name="update_profile" class="btn-submit"><i class="fas fa-save"></i> Update Profile</button>
        </form>
    </div>
    
    <!-- Change Password Form -->
    <div class="form-card">
        <h3><i class="fas fa-lock"></i> Change Password</h3>
        <form method="POST" action="">
            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
            </div>
            <button type="submit" name="change_password" class="btn-submit"><i class="fas fa-key"></i> Change Password</button>
        </form>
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