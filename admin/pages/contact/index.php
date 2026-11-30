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

// Create contact_settings table if not exists
$table_check = $conn->query("SHOW TABLES LIKE 'contact_settings'");
if($table_check && $table_check->num_rows == 0) {
    $conn->query("CREATE TABLE IF NOT EXISTS `contact_settings` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `page_title` varchar(200) DEFAULT 'Contact Us',
        `page_subtitle` text DEFAULT NULL,
        `address` text DEFAULT NULL,
        `phone` varchar(50) DEFAULT NULL,
        `email` varchar(100) DEFAULT NULL,
        `whatsapp` varchar(50) DEFAULT NULL,
        `map_embed` text DEFAULT NULL,
        `facebook` varchar(255) DEFAULT NULL,
        `twitter` varchar(255) DEFAULT NULL,
        `instagram` varchar(255) DEFAULT NULL,
        `youtube` varchar(255) DEFAULT NULL,
        `linkedin` varchar(255) DEFAULT NULL,
        `meta_title` varchar(200) DEFAULT NULL,
        `meta_description` text DEFAULT NULL,
        `meta_keywords` text DEFAULT NULL,
        `contact_form_enabled` tinyint(4) DEFAULT 1,
        `status` varchar(20) DEFAULT 'active',
        `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Insert default settings
    $conn->query("INSERT INTO contact_settings (id, page_title, page_subtitle, address, phone, email, whatsapp, contact_form_enabled) VALUES 
        (1, 'Contact Us', 'Get in touch with us for any queries or support', '1034, East Shewrapara, Kafrul, Mirpur, Dhaka-1216', '+8801815115533', 'info@techpinik.com', '+8801815115533', 1)");
}

// Create contact_messages table if not exists with status column
$msg_table_check = $conn->query("SHOW TABLES LIKE 'contact_messages'");
if($msg_table_check && $msg_table_check->num_rows == 0) {
    $conn->query("CREATE TABLE IF NOT EXISTS `contact_messages` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(100) NOT NULL,
        `email` varchar(100) NOT NULL,
        `phone` varchar(50) DEFAULT NULL,
        `subject` varchar(200) DEFAULT NULL,
        `message` text NOT NULL,
        `status` varchar(20) DEFAULT 'unread',
        `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} else {
    // Check if status column exists in contact_messages
    $col_check = $conn->query("SHOW COLUMNS FROM contact_messages LIKE 'status'");
    if(!$col_check || $col_check->num_rows == 0) {
        $conn->query("ALTER TABLE contact_messages ADD COLUMN `status` VARCHAR(20) DEFAULT 'unread'");
    }
}

// Get current settings
$settings = [];
$set_query = $conn->query("SELECT * FROM contact_settings WHERE id = 1");
if($set_query && $set_query->num_rows > 0) { 
    $settings = $set_query->fetch_assoc(); 
}

$message = '';
$message_type = '';

// Handle settings update
if(isset($_POST['update_settings'])) {
    $page_title = trim($_POST['page_title']);
    $page_subtitle = trim($_POST['page_subtitle']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $whatsapp = trim($_POST['whatsapp']);
    $map_embed = trim($_POST['map_embed']);
    $facebook = trim($_POST['facebook']);
    $twitter = trim($_POST['twitter']);
    $instagram = trim($_POST['instagram']);
    $youtube = trim($_POST['youtube']);
    $linkedin = trim($_POST['linkedin']);
    $meta_title = trim($_POST['meta_title']);
    $meta_description = trim($_POST['meta_description']);
    $meta_keywords = trim($_POST['meta_keywords']);
    $contact_form_enabled = isset($_POST['contact_form_enabled']) ? 1 : 0;
    $status = $_POST['status'];
    
    $update_query = "UPDATE contact_settings SET 
        page_title = ?, page_subtitle = ?, address = ?, phone = ?, email = ?, whatsapp = ?,
        map_embed = ?, facebook = ?, twitter = ?, instagram = ?, youtube = ?, linkedin = ?,
        meta_title = ?, meta_description = ?, meta_keywords = ?,
        contact_form_enabled = ?, status = ?
        WHERE id = 1";
    
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("sssssssssssssssis", 
        $page_title, $page_subtitle, $address, $phone, $email, $whatsapp,
        $map_embed, $facebook, $twitter, $instagram, $youtube, $linkedin,
        $meta_title, $meta_description, $meta_keywords,
        $contact_form_enabled, $status
    );
    
    if($stmt->execute()) {
        header("Location: index.php?tab=general&updated=1");
        exit;
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "error";
    }
    $stmt->close();
}

// Handle Delete Message
if(isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: index.php?tab=messages&deleted=1");
    exit;
}

// Handle Mark as Read/Unread
if(isset($_GET['toggle_read']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $new_status = ($_GET['toggle_read'] == 'unread') ? 'read' : 'unread';
    $stmt = $conn->prepare("UPDATE contact_messages SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $id);
    $stmt->execute();
    $stmt->close();
    header("Location: index.php?tab=messages&toggled=1");
    exit;
}

// Pagination for messages
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Get total messages count
$total_messages = 0;
$total_query = $conn->query("SELECT COUNT(*) as total FROM contact_messages");
if($total_query && $total_query->num_rows > 0) {
    $total_row = $total_query->fetch_assoc();
    $total_messages = $total_row['total'];
}
$total_pages = ($limit > 0) ? ceil($total_messages / $limit) : 1;

// Get messages with pagination
$messages = [];
$msg_query = $conn->query("SELECT * FROM contact_messages ORDER BY id DESC LIMIT $offset, $limit");
if($msg_query && $msg_query->num_rows > 0) {
    while($row = $msg_query->fetch_assoc()) {
        $messages[] = $row;
    }
}

// Get unread count
$unread_count = 0;
$unread_query = $conn->query("SELECT COUNT(*) as total FROM contact_messages WHERE status = 'unread'");
if($unread_query && $unread_query->num_rows > 0) {
    $unread_count = $unread_query->fetch_assoc()['total'];
}

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'general';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Contact Page - TechPinik Admin</title>
    
    <!-- ===== FAVICON (Root folder) ===== -->
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="shortcut icon" href="/favicon.ico">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, 
                #00b4d8 0%,
                #0077b6 25%,
                #6a4c93 50%,
                #9d4edd 75%,
                #00b4d8 100%
            );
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
        
        /* ===== ALERT STYLES ===== */
        .alert {
            padding: 15px 20px;
            border-radius: 16px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideDown 0.3s ease;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .alert-success { background: rgba(40, 167, 69, 0.2); color: #88ff9e; border-left: 4px solid #28a745; }
        .alert-error { background: rgba(220, 53, 69, 0.2); color: #ffaaaa; border-left: 4px solid #dc3545; }
        .alert-close { background: none; border: none; font-size: 20px; cursor: pointer; opacity: 0.7; color: #fff; }
        .alert-close:hover { opacity: 1; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        
        .tabs-container { 
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px);
            border-radius: 28px; 
            margin-bottom: 25px; 
            overflow: hidden; 
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .tabs { 
            display: flex; 
            border-bottom: 1px solid rgba(255, 255, 255, 0.15); 
            background: rgba(0, 0, 0, 0.2);
            padding: 0 20px; 
            flex-wrap: wrap; 
        }
        .tab { 
            padding: 15px 22px; 
            font-size: 13px; 
            font-weight: 600; 
            color: rgba(255, 255, 255, 0.8); 
            cursor: pointer; 
            border-bottom: 3px solid transparent; 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            transition: all 0.3s; 
            text-decoration: none;
        }
        .tab:hover { color: #ffd166; }
        .tab.active { 
            color: #ffd166; 
            border-bottom-color: #ffd166; 
        }
        .tab i { font-size: 14px; }
        .badge-unread {
            background: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 0 6px;
            font-size: 10px;
            font-weight: 700;
            line-height: 18px;
            min-width: 18px;
            text-align: center;
        }
        
        .tab-content { 
            display: none; 
            padding: 25px; 
            background: transparent;
            animation: fadeIn 0.3s ease;
        }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 600; 
            font-size: 13px; 
            color: #ffd166; 
        }
        .form-group label i { margin-right: 6px; }
        .form-group input, .form-group select, .form-group textarea { 
            width: 100%; 
            padding: 12px 15px; 
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px; 
            font-size: 14px; 
            transition: 0.3s; 
            font-family: 'Inter', sans-serif;
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
        }
        .form-group input::placeholder, .form-group textarea::placeholder {
            color: rgba(255,255,255,0.5);
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { 
            outline: none; 
            border-color: #ffd166; 
            box-shadow: 0 0 0 3px rgba(255, 209, 102, 0.15);
        }
        .form-group select option {
            background: #1a1a2e;
            color: #ffffff;
        }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .form-row-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        
        .btn-submit { 
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white; 
            border: none; 
            padding: 12px 30px; 
            border-radius: 40px; 
            cursor: pointer; 
            font-size: 14px; 
            font-weight: 700; 
            transition: 0.3s; 
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .btn-submit:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4); 
        }
        .btn-submit i { font-size: 16px; }
        
        .preview-text { 
            font-size: 11px; 
            color: rgba(255, 255, 255, 0.5); 
            margin-top: 5px; 
        }
        .checkbox-group { display: flex; align-items: center; gap: 12px; }
        .checkbox-group input[type="checkbox"] { 
            width: 18px; 
            height: 18px; 
            cursor: pointer; 
            accent-color: #ffd166;
            margin: 0;
        }
        .checkbox-group label { 
            margin: 0; 
            cursor: pointer; 
            color: #ffffff; 
            font-weight: 500;
        }
        
        .form-actions {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            justify-content: flex-end;
        }
        
        /* ===== MESSAGE CARDS ===== */
        .message-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(4px);
            border-radius: 16px;
            padding: 18px 20px;
            margin-bottom: 12px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            transition: all 0.3s ease;
            display: flex;
            align-items: flex-start;
            gap: 15px;
            flex-wrap: wrap;
        }
        .message-card:hover {
            border-color: rgba(255, 209, 102, 0.5);
            background: rgba(255, 255, 255, 0.12);
        }
        .message-card.unread {
            border-left: 4px solid #ffd166;
            background: rgba(255, 209, 102, 0.08);
        }
        .message-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ffd166, #ff9f4a);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1a1a2e;
            font-weight: 700;
            font-size: 20px;
            flex-shrink: 0;
        }
        .message-info {
            flex: 1;
            min-width: 150px;
        }
        .message-name {
            font-size: 15px;
            font-weight: 700;
            color: #ffd166;
        }
        .message-email {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.6);
        }
        .message-subject {
            font-size: 13px;
            color: #ffffff;
            margin-top: 3px;
            font-weight: 500;
        }
        .message-text {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.7);
            margin-top: 3px;
            max-width: 400px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .message-date {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.4);
            margin-top: 3px;
        }
        .message-status-badge {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            display: inline-block;
        }
        .status-unread { background: rgba(255, 209, 102, 0.2); color: #ffd166; }
        .status-read { background: rgba(40, 167, 69, 0.2); color: #90EE90; }
        
        .message-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }
        .action-btn-sm {
            padding: 5px 12px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        .action-btn-sm:hover { transform: translateY(-2px); }
        .action-read { background: rgba(40, 167, 69, 0.8); color: white; }
        .action-read:hover { background: rgba(40, 167, 69, 1); }
        .action-unread { background: rgba(255, 193, 7, 0.8); color: #1a1a2e; }
        .action-unread:hover { background: rgba(255, 193, 7, 1); }
        .action-delete-sm { background: rgba(220, 53, 69, 0.8); color: white; }
        .action-delete-sm:hover { background: rgba(220, 53, 69, 1); }
        
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: rgba(255, 255, 255, 0.6);
        }
        .empty-state i {
            font-size: 48px;
            color: rgba(255, 255, 255, 0.2);
            display: block;
            margin-bottom: 15px;
        }
        
        .pagination { 
            display: flex; 
            justify-content: center; 
            gap: 8px; 
            margin-top: 25px; 
            flex-wrap: wrap; 
        }
        .pagination a, .pagination span { 
            padding: 8px 16px; 
            border-radius: 30px; 
            text-decoration: none; 
            font-size: 13px; 
            font-weight: 500; 
            transition: all 0.3s; 
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .pagination a:hover { 
            background: rgba(255, 209, 102, 0.3);
            color: #ffd166; 
            transform: translateY(-2px); 
        }
        .pagination .active { 
            background: linear-gradient(135deg, #ffd166, #ff9f4a); 
            color: #1a1a2e; 
            border-color: transparent;
        }
        .pagination .disabled { 
            opacity: 0.5; 
            cursor: not-allowed; 
        }
        .pagination-info {
            text-align: center;
            margin-top: 15px;
            color: rgba(255, 255, 255, 0.6);
            font-size: 12px;
        }
        
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #ffd166; border-radius: 10px; }
        
        @media (max-width: 992px) { 
            .main-content { margin-left: 0 !important; padding: 15px; }
            .main-content.collapsed { margin-left: 0 !important; }
            .form-row, .form-row-3 { grid-template-columns: 1fr; }
            .tabs { padding: 0 10px; }
            .tab { padding: 12px 15px; font-size: 12px; }
            .tab-content { padding: 15px; }
            .message-card { flex-direction: column; }
            .message-actions { margin-top: 8px; }
        }
        @media (max-width: 576px) {
            .tab { font-size: 11px; padding: 10px 12px; }
            .tab i { display: none; }
        }
    </style>
</head>
<body>

<?php include '../../includes/sidebar.php'; ?>
<?php include '../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    
    <!-- ===== ALERTS ===== -->
    <?php if(isset($_GET['updated'])): ?>
    <div class="alert alert-success">
        <span><i class="fas fa-check-circle"></i> Contact page settings updated successfully!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if(isset($_GET['deleted'])): ?>
    <div class="alert alert-success">
        <span><i class="fas fa-check-circle"></i> Message deleted successfully!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if(isset($_GET['toggled'])): ?>
    <div class="alert alert-success">
        <span><i class="fas fa-check-circle"></i> Message status updated successfully!</span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <?php if($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <span><i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i> <?php echo $message; ?></span>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <script>setTimeout(() => { let a = document.querySelector('.alert'); if(a) a.remove(); }, 3000);</script>
    <?php endif; ?>
    
    <div class="tabs-container">
        <div class="tabs">
            <a href="?tab=general" class="tab <?php echo $active_tab == 'general' ? 'active' : ''; ?>" data-tab="general">
                <i class="fas fa-cog"></i> Settings
            </a>
            <a href="?tab=messages" class="tab <?php echo $active_tab == 'messages' ? 'active' : ''; ?>" data-tab="messages">
                <i class="fas fa-envelope"></i> Messages 
                <?php if($unread_count > 0): ?>
                    <span class="badge-unread"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </a>
        </div>
        
        <!-- ===== GENERAL TAB ===== -->
        <div class="tab-content <?php echo $active_tab == 'general' ? 'active' : ''; ?>" id="tab-general">
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Page Title</label>
                        <input type="text" name="page_title" value="<?php echo htmlspecialchars($settings['page_title'] ?? 'Contact Us'); ?>" required>
                        <span class="preview-text">Title displayed on the contact page</span>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-paragraph"></i> Page Subtitle</label>
                        <input type="text" name="page_subtitle" value="<?php echo htmlspecialchars($settings['page_subtitle'] ?? ''); ?>" placeholder="Get in touch with us">
                        <span class="preview-text">Subtitle below the page title</span>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Address</label>
                        <input type="text" name="address" value="<?php echo htmlspecialchars($settings['address'] ?? ''); ?>" placeholder="Your business address">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone-alt"></i> Phone Number</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($settings['phone'] ?? ''); ?>" placeholder="+8801XXXXXXXXX">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($settings['email'] ?? ''); ?>" placeholder="info@yourdomain.com">
                    </div>
                    <div class="form-group">
                        <label><i class="fab fa-whatsapp"></i> WhatsApp Number</label>
                        <input type="text" name="whatsapp" value="<?php echo htmlspecialchars($settings['whatsapp'] ?? ''); ?>" placeholder="+8801XXXXXXXXX">
                        <span class="preview-text">For WhatsApp chat button</span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-map"></i> Google Map Embed Code</label>
                    <textarea name="map_embed" rows="3" placeholder="Paste your Google Map embed iframe code here"><?php echo htmlspecialchars($settings['map_embed'] ?? ''); ?></textarea>
                    <span class="preview-text">Paste the iframe code from Google Maps</span>
                </div>
                
                <div class="form-row-3">
                    <div class="form-group">
                        <label><i class="fab fa-facebook"></i> Facebook</label>
                        <input type="url" name="facebook" value="<?php echo htmlspecialchars($settings['facebook'] ?? ''); ?>" placeholder="https://facebook.com/yourpage">
                    </div>
                    <div class="form-group">
                        <label><i class="fab fa-twitter"></i> Twitter</label>
                        <input type="url" name="twitter" value="<?php echo htmlspecialchars($settings['twitter'] ?? ''); ?>" placeholder="https://twitter.com/yourhandle">
                    </div>
                    <div class="form-group">
                        <label><i class="fab fa-instagram"></i> Instagram</label>
                        <input type="url" name="instagram" value="<?php echo htmlspecialchars($settings['instagram'] ?? ''); ?>" placeholder="https://instagram.com/yourprofile">
                    </div>
                    <div class="form-group">
                        <label><i class="fab fa-youtube"></i> YouTube</label>
                        <input type="url" name="youtube" value="<?php echo htmlspecialchars($settings['youtube'] ?? ''); ?>" placeholder="https://youtube.com/c/yourchannel">
                    </div>
                    <div class="form-group">
                        <label><i class="fab fa-linkedin"></i> LinkedIn</label>
                        <input type="url" name="linkedin" value="<?php echo htmlspecialchars($settings['linkedin'] ?? ''); ?>" placeholder="https://linkedin.com/company/yourcompany">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-toggle-on"></i> Status</label>
                        <select name="status">
                            <option value="active" <?php echo ($settings['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($settings['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" name="contact_form_enabled" id="contact_form_enabled" value="1" <?php echo ($settings['contact_form_enabled'] ?? 1) == 1 ? 'checked' : ''; ?>>
                        <label for="contact_form_enabled"><i class="fas fa-check-circle" style="color:#ffd166;"></i> Enable Contact Form</label>
                    </div>
                    <span class="preview-text">When enabled, users can send messages through the contact form</span>
                </div>
                
                <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.1);">
                    <h4 style="color:#ffd166; font-size:14px; margin-bottom:15px;"><i class="fas fa-search"></i> SEO Settings</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Meta Title</label>
                            <input type="text" name="meta_title" value="<?php echo htmlspecialchars($settings['meta_title'] ?? ''); ?>" placeholder="Contact Us | Your Site">
                            <span class="preview-text">SEO title (60-70 characters recommended)</span>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-align-left"></i> Meta Description</label>
                            <input type="text" name="meta_description" value="<?php echo htmlspecialchars($settings['meta_description'] ?? ''); ?>" placeholder="Get in touch with us for any queries">
                            <span class="preview-text">SEO description (150-160 characters recommended)</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-key"></i> Meta Keywords</label>
                        <input type="text" name="meta_keywords" value="<?php echo htmlspecialchars($settings['meta_keywords'] ?? ''); ?>" placeholder="contact us, support, get in touch">
                        <span class="preview-text">Separate with commas</span>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="update_settings" class="btn-submit">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
        
        <!-- ===== MESSAGES TAB ===== -->
        <div class="tab-content <?php echo $active_tab == 'messages' ? 'active' : ''; ?>" id="tab-messages">
            <?php if(count($messages) > 0): ?>
                <?php foreach($messages as $msg): ?>
                <div class="message-card <?php echo ($msg['status'] ?? 'unread') == 'unread' ? 'unread' : ''; ?>">
                    <div class="message-avatar"><?php echo strtoupper(substr($msg['name'] ?? 'U', 0, 1)); ?></div>
                    <div class="message-info">
                        <div class="message-name"><?php echo htmlspecialchars($msg['name'] ?? 'Unknown'); ?></div>
                        <div class="message-email"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($msg['email'] ?? ''); ?> <?php if(!empty($msg['phone'])): ?>| <i class="fas fa-phone"></i> <?php echo htmlspecialchars($msg['phone']); endif; ?></div>
                        <div class="message-subject"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($msg['subject'] ?? 'No Subject'); ?></div>
                        <div class="message-text"><?php echo htmlspecialchars(substr($msg['message'] ?? '', 0, 150)); ?><?php echo (strlen($msg['message'] ?? '') > 150) ? '...' : ''; ?></div>
                        <div class="message-date"><i class="far fa-clock"></i> <?php echo date('d M Y, h:i A', strtotime($msg['created_at'])); ?></div>
                        <div style="margin-top:5px;">
                            <span class="message-status-badge <?php echo ($msg['status'] ?? 'unread') == 'unread' ? 'status-unread' : 'status-read'; ?>">
                                <?php echo ucfirst($msg['status'] ?? 'Unread'); ?>
                            </span>
                        </div>
                    </div>
                    <div class="message-actions">
                        <?php if(($msg['status'] ?? 'unread') == 'unread'): ?>
                        <a href="?toggle_read=unread&id=<?php echo $msg['id']; ?>" class="action-btn-sm action-read"><i class="fas fa-check"></i> Mark Read</a>
                        <?php else: ?>
                        <a href="?toggle_read=read&id=<?php echo $msg['id']; ?>" class="action-btn-sm action-unread"><i class="fas fa-undo"></i> Mark Unread</a>
                        <?php endif; ?>
                        <a href="?delete_id=<?php echo $msg['id']; ?>" class="action-btn-sm action-delete-sm" onclick="return confirm('Delete this message?')"><i class="fas fa-trash"></i> Delete</a>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <!-- Pagination -->
                <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php if($page > 1): ?>
                        <a href="?tab=messages&page=1"><i class="fas fa-angle-double-left"></i></a>
                        <a href="?tab=messages&page=<?php echo $page-1; ?>"><i class="fas fa-angle-left"></i></a>
                    <?php else: ?>
                        <span class="disabled"><i class="fas fa-angle-double-left"></i></span>
                        <span class="disabled"><i class="fas fa-angle-left"></i></span>
                    <?php endif; ?>
                    
                    <?php 
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    if($start_page > 1) {
                        echo '<a href="?tab=messages&page=1">1</a>';
                        if($start_page > 2) echo '<span class="disabled">...</span>';
                    }
                    for($i = $start_page; $i <= $end_page; $i++):
                    ?>
                        <a href="?tab=messages&page=<?php echo $i; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                    <?php endfor;
                    if($end_page < $total_pages) {
                        if($end_page < $total_pages - 1) echo '<span class="disabled">...</span>';
                        echo '<a href="?tab=messages&page=' . $total_pages . '">' . $total_pages . '</a>';
                    }
                    ?>
                    
                    <?php if($page < $total_pages): ?>
                        <a href="?tab=messages&page=<?php echo $page+1; ?>"><i class="fas fa-angle-right"></i></a>
                        <a href="?tab=messages&page=<?php echo $total_pages; ?>"><i class="fas fa-angle-double-right"></i></a>
                    <?php else: ?>
                        <span class="disabled"><i class="fas fa-angle-right"></i></span>
                        <span class="disabled"><i class="fas fa-angle-double-right"></i></span>
                    <?php endif; ?>
                </div>
                <div class="pagination-info">
                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total_messages); ?> of <?php echo $total_messages; ?> messages
                </div>
                <?php endif; ?>
                
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>No contact messages yet. When customers send messages, they will appear here.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// ===== TAB SWITCHING =====
(function() {
    const tabs = document.querySelectorAll('.tab');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            const tabId = this.dataset.tab;
            if (tabId) {
                // Update URL
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabId);
                window.history.pushState({}, '', url);
                
                // Update tabs
                tabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                // Update tab contents
                document.querySelectorAll('.tab-content').forEach(content => {
                    if (content.id === `tab-${tabId}`) {
                        content.classList.add('active');
                    } else {
                        content.classList.remove('active');
                    }
                });
            }
        });
    });
})();

// ===== SIDEBAR TOGGLE =====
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