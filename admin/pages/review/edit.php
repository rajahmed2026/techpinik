<?php
// =============================================
// admin/pages/review/edit.php
// Edit Customer Review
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

if (!function_exists('getDB')) { die('getDB() not found!'); }
$conn = getDB();
if (!$conn) { die('Database connection failed!'); }

$site_url = defined('SITE_URL') ? SITE_URL : '';

// Auto-migrate
foreach (['customer_name' => "VARCHAR(100) DEFAULT NULL AFTER `image`", 
          'customer_photo' => "VARCHAR(255) DEFAULT NULL AFTER `customer_name`"] as $col => $def) {
    $c = $conn->query("SHOW COLUMNS FROM customer_reviews LIKE '$col'");
    if ($c && $c->num_rows == 0) {
        $conn->query("ALTER TABLE customer_reviews ADD COLUMN `$col` $def");
    }
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: /admin/review');
    exit;
}

// Fetch
$stmt = $conn->prepare("SELECT * FROM customer_reviews WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) {
    header('Location: /admin/review');
    exit;
}

$total_count = 0;
$r = $conn->query("SELECT COUNT(*) as t FROM customer_reviews");
if ($r) $total_count = $r->fetch_assoc()['t'];

$message = '';
$message_type = '';

if (isset($_POST['update_review'])) {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $order_position = intval($_POST['order_position'] ?? 0);
    $status = $_POST['status'] ?? 'active';
    $image_path = $item['image'] ?? '';
    $photo_path = $item['customer_photo'] ?? '';

    // ===== New review image (optional replace) =====
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK && !empty($_FILES['image']['tmp_name'])) {
        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/reviews/';
        if (!file_exists($upload_dir)) @mkdir($upload_dir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $filename = 'review_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
                if (!empty($item['image']) && file_exists($_SERVER['DOCUMENT_ROOT'] . $item['image'])) {
                    @unlink($_SERVER['DOCUMENT_ROOT'] . $item['image']);
                }
                $image_path = '/uploads/reviews/' . $filename;
            } else {
                $message = "Failed to upload new image!";
                $message_type = "error";
            }
        } else {
            $message = "Invalid image format!";
            $message_type = "error";
        }
    }

    // ===== Customer photo (optional add/replace) =====
    if (empty($message) && isset($_FILES['customer_photo']) && $_FILES['customer_photo']['error'] === UPLOAD_ERR_OK && !empty($_FILES['customer_photo']['tmp_name'])) {
        $photo_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/reviews/customers/';
        if (!file_exists($photo_dir)) @mkdir($photo_dir, 0755, true);
        $p_ext = strtolower(pathinfo($_FILES['customer_photo']['name'], PATHINFO_EXTENSION));
        if (in_array($p_ext, ['jpg','jpeg','png','gif','webp'])) {
            $p_filename = 'customer_' . time() . '_' . uniqid() . '.' . $p_ext;
            if (move_uploaded_file($_FILES['customer_photo']['tmp_name'], $photo_dir . $p_filename)) {
                if (!empty($item['customer_photo']) && file_exists($_SERVER['DOCUMENT_ROOT'] . $item['customer_photo'])) {
                    @unlink($_SERVER['DOCUMENT_ROOT'] . $item['customer_photo']);
                }
                $photo_path = '/uploads/reviews/customers/' . $p_filename;
            }
        }
    }

    // ===== Remove photo if requested =====
    if (isset($_POST['remove_photo']) && $_POST['remove_photo'] == '1') {
        if (!empty($photo_path) && file_exists($_SERVER['DOCUMENT_ROOT'] . $photo_path)) {
            @unlink($_SERVER['DOCUMENT_ROOT'] . $photo_path);
        }
        $photo_path = '';
    }

    if (empty($message)) {
        $stmt = $conn->prepare("UPDATE customer_reviews SET customer_name=?, image=?, customer_photo=?, order_position=?, status=? WHERE id=?");
        if ($stmt) {
            $stmt->bind_param("sssisi", $customer_name, $image_path, $photo_path, $order_position, $status, $id);
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: /admin/review?updated=1");
                exit;
            } else {
                $message = "Database error: " . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        }
    }
}

// Prepare preview
$img_src = !empty($item['image']) 
    ? rtrim($site_url,'/') . '/' . ltrim($item['image'],'/') 
    : rtrim($site_url,'/') . '/assets/images/no-image.png';

$photo_src = !empty($item['customer_photo']) 
    ? rtrim($site_url,'/') . '/' . ltrim($item['customer_photo'],'/') 
    : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Review - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 25%, #0f3460 50%, #533483 75%, #1a1a2e 100%);
            background-attachment: fixed;
            background-size: 200% 200%;
            animation: bodyGradientShift 20s ease infinite;
            min-height: 100vh;
        }
        @keyframes bodyGradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .main-content { margin-top: 70px; margin-left: 260px; padding: 25px; transition: margin-left 0.3s; }
        .main-content.collapsed { margin-left: 70px; }

        .card {
            background: rgba(255,255,255,0.06);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 28px;
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            position: relative;
            overflow: hidden;
        }
        .card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
        }

        .page-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            flex-wrap: wrap;
        }
        .page-header-icon {
            width: 52px;
            height: 52px;
            background: linear-gradient(135deg, #ffd166, #ff9f4a);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: #1a1a2e;
            box-shadow: 0 6px 20px rgba(255, 209, 102, 0.35);
            flex-shrink: 0;
        }
        .page-header-text h1 { font-size: 22px; color: #fff; font-weight: 800; }
        .page-header-text p { color: rgba(255,255,255,0.5); font-size: 12px; margin-top: 4px; }

        .tabs { display: flex; gap: 8px; margin-bottom: 22px; flex-wrap: wrap; }
        .tab-btn {
            padding: 9px 20px;
            border-radius: 40px;
            font-size: 12px;
            font-weight: 600;
            background: rgba(255,255,255,0.08);
            color: rgba(255,255,255,0.85);
            display: inline-flex;
            align-items: center;
            gap: 7px;
            text-decoration: none;
            transition: 0.3s;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .tab-btn:hover { background: rgba(255,255,255,0.15); transform: translateY(-2px); color: #ffd166; }
        .tab-btn.active { background: linear-gradient(135deg, #ffd166, #ff9f4a); color: #1a1a2e; border-color: transparent; box-shadow: 0 4px 15px rgba(255,209,102,0.3); }

        .upload-row {
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 25px;
            align-items: start;
            margin-bottom: 22px;
        }

        .current-preview {
            width: 100%;
            aspect-ratio: 4 / 5;
            border-radius: 14px;
            overflow: hidden;
            border: 2px solid #ffd166;
            background: rgba(0,0,0,0.3);
            position: relative;
        }
        .current-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .upload-box {
            display: none;
            width: 100%;
            aspect-ratio: 4 / 5;
            border: 2px dashed rgba(255, 209, 102, 0.4);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.04);
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 16px;
            text-align: center;
        }
        .upload-box.show { display: flex; }
        .upload-box:hover {
            border-color: #ffd166;
            background: rgba(255, 209, 102, 0.08);
        }
        .upload-box input[type="file"] {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        .upload-box i.upload-icon { font-size: 34px; color: #ffd166; margin-bottom: 10px; }
        .upload-box .upload-title { font-size: 12px; color: #fff; font-weight: 700; margin-bottom: 4px; }
        .upload-box .upload-sub { font-size: 10px; color: rgba(255, 255, 255, 0.5); }

        .change-image-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            padding: 8px 16px;
            background: rgba(23, 162, 184, 0.15);
            border: 1px solid rgba(23, 162, 184, 0.3);
            color: #7ec8e0;
            font-size: 11px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.3s;
            font-family: inherit;
        }
        .change-image-btn:hover {
            background: rgba(23, 162, 184, 0.3);
            color: #fff;
        }
        .cancel-change-btn {
            display: none;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            padding: 8px 16px;
            background: rgba(220, 53, 69, 0.15);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: #ff9999;
            font-size: 11px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.3s;
            font-family: inherit;
        }
        .cancel-change-btn.show { display: inline-flex; }
        .cancel-change-btn:hover {
            background: rgba(220, 53, 69, 0.3);
            color: #fff;
        }

        .info-panel { display: flex; flex-direction: column; gap: 16px; }

        .form-group { margin-bottom: 0; }
        .form-group label {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 7px;
            font-weight: 700;
            font-size: 11px;
            color: #ffd166;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .form-group label .optional {
            background: rgba(255,255,255,0.1);
            color: rgba(255,255,255,0.6);
            font-size: 9px;
            padding: 2px 8px;
            border-radius: 10px;
            text-transform: none;
            letter-spacing: 0;
            font-weight: 600;
            margin-left: auto;
        }
        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group select {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 10px;
            font-size: 13px;
            background: rgba(255,255,255,0.06);
            color: #fff;
            font-family: inherit;
            transition: 0.3s;
        }
        .form-group input::placeholder { color: rgba(255,255,255,0.4); }
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #ffd166;
            box-shadow: 0 0 0 3px rgba(255,209,102,0.15);
            background: rgba(255,255,255,0.1);
        }
        .form-group select option { background: #1a1a2e; color: #fff; }
        .help-text { display: block; font-size: 10px; color: rgba(255,255,255,0.4); margin-top: 4px; }

        .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }

        /* ===== Customer Photo Upload ===== */
        .photo-upload-row {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px;
            background: rgba(23, 162, 184, 0.08);
            border: 1px solid rgba(23, 162, 184, 0.2);
            border-radius: 12px;
        }
        .photo-avatar-box {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            overflow: hidden;
            flex-shrink: 0;
            background: rgba(255,255,255,0.08);
            border: 2px dashed rgba(23, 162, 184, 0.5);
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .photo-avatar-box:hover {
            border-color: #17a2b8;
            background: rgba(23, 162, 184, 0.15);
            transform: scale(1.05);
        }
        .photo-avatar-box input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
        }
        .photo-avatar-box .ph-placeholder {
            color: #7ec8e0;
            font-size: 22px;
        }
        .photo-avatar-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: none;
        }
        .photo-avatar-box.has-photo img { display: block; }
        .photo-avatar-box.has-photo .ph-placeholder { display: none; }

        .photo-info { flex: 1; }
        .photo-info h6 {
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 3px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .photo-info p {
            color: rgba(255,255,255,0.5);
            font-size: 11px;
            line-height: 1.4;
        }
        .photo-remove-btn {
            background: rgba(220, 53, 69, 0.2);
            color: #ff9999;
            border: 1px solid rgba(220, 53, 69, 0.3);
            width: 32px;
            height: 32px;
            border-radius: 8px;
            cursor: pointer;
            display: none;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            transition: 0.3s;
            flex-shrink: 0;
        }
        .photo-remove-btn.show { display: flex; }
        .photo-remove-btn:hover {
            background: rgba(220, 53, 69, 0.4);
            color: #fff;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            margin-top: 22px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.08);
        }
        .btn-submit {
            background: linear-gradient(135deg, #ffd166, #ff9f4a);
            color: #1a1a2e;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 700;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: inherit;
            box-shadow: 0 6px 20px rgba(255,209,102,0.3);
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(255,209,102,0.5); }
        .btn-cancel {
            background: rgba(108,117,125,0.5);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.1);
            padding: 12px 26px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.3s;
        }
        .btn-cancel:hover { background: rgba(90,98,104,0.9); transform: translateY(-2px); color: #fff; }

        .alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
        }
        .alert-error { background: rgba(220,53,69,0.15); color: #ffaaaa; border-left: 4px solid #dc3545; }
        .alert-success { background: rgba(40,167,69,0.15); color: #90EE90; border-left: 4px solid #28a745; }
        .alert-close { background: none; border: none; font-size: 18px; cursor: pointer; color: inherit; opacity: 0.7; }

        @media (max-width: 992px) {
            .main-content { margin-left: 0 !important; padding: 15px; }
        }
        @media (max-width: 768px) {
            .card { padding: 20px; }
            .upload-row { grid-template-columns: 160px 1fr; gap: 16px; }
        }
        @media (max-width: 576px) {
            .upload-row { grid-template-columns: 1fr; }
            .current-preview, .upload-box { max-width: 180px; margin: 0 auto; }
            .form-row-2 { grid-template-columns: 1fr; }
            .form-actions { flex-direction: column-reverse; }
            .btn-submit, .btn-cancel { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>

<?php include '../../includes/sidebar.php'; ?>
<?php include '../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    <div class="card">

        <div class="page-header">
            <div class="page-header-icon">
                <i class="fas fa-edit"></i>
            </div>
            <div class="page-header-text">
                <h1>Edit Review</h1>
                <p>Editing review #<?php echo (int)$id; ?></p>
            </div>
        </div>

        <div class="tabs">
            <a href="/admin/review" class="tab-btn"><i class="fas fa-list"></i> All (<?php echo $total_count; ?>)</a>
            <a href="/admin/review/add" class="tab-btn"><i class="fas fa-plus-circle"></i> Add New</a>
            <a href="/admin/review/edit?id=<?php echo (int)$id; ?>" class="tab-btn active"><i class="fas fa-edit"></i> Edit</a>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?>" id="alertMsg">
            <span><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($message); ?></span>
            <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
        <?php endif; ?>

        <form method="POST" action="/admin/review/edit?id=<?php echo (int)$id; ?>" enctype="multipart/form-data">

            <div class="upload-row">

                <div>
                    <div class="current-preview" id="currentPreview">
                        <img src="<?php echo htmlspecialchars($img_src); ?>" alt="Current Screenshot" id="currentImg">
                    </div>

                    <div class="upload-box" id="uploadBox">
                        <input type="file" name="image" id="imageInput" accept="image/*" onchange="handleNewImage(this)">
                        <i class="fas fa-cloud-upload-alt upload-icon"></i>
                        <div class="upload-title">New Screenshot</div>
                        <div class="upload-sub">Click to select</div>
                    </div>

                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="button" class="change-image-btn" id="changeBtn" onclick="showUploadBox()">
                            <i class="fas fa-sync-alt"></i> Change
                        </button>
                        <button type="button" class="cancel-change-btn" id="cancelBtn" onclick="cancelChange()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </div>

                <div class="info-panel">

                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Customer Name</label>
                        <input type="text" name="customer_name" placeholder="e.g. Rahim Ahmed" maxlength="100" value="<?php echo htmlspecialchars($item['customer_name'] ?? ''); ?>">
                        <span class="help-text">Shows below review image on homepage</span>
                    </div>

                    <!-- ===== Customer Photo (Optional) ===== -->
                    <div class="form-group">
                        <label>
                            <i class="fas fa-camera"></i> Customer Photo
                            <span class="optional">Optional</span>
                        </label>
                        <div class="photo-upload-row">
                            <div class="photo-avatar-box <?php echo $photo_src ? 'has-photo' : ''; ?>" id="photoAvatarBox">
                                <input type="file" name="customer_photo" id="customerPhotoInput" accept="image/*" onchange="handleCustomerPhoto(this)">
                                <i class="fas fa-user ph-placeholder"></i>
                                <img src="<?php echo $photo_src ? htmlspecialchars($photo_src) : ''; ?>" alt="Photo" id="customerPhotoPreview">
                            </div>
                            <div class="photo-info">
                                <h6><i class="fas fa-info-circle" style="color:#17a2b8;"></i> Profile Photo</h6>
                                <p>Optional. না দিলে নামের প্রথম অক্ষর দেখাবে।</p>
                            </div>
                            <button type="button" class="photo-remove-btn <?php echo $photo_src ? 'show' : ''; ?>" id="photoRemoveBtn" onclick="removeCustomerPhoto()" title="Remove photo">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <input type="hidden" name="remove_photo" id="removePhotoFlag" value="0">
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label><i class="fas fa-sort-numeric-down"></i> Order</label>
                            <input type="number" name="order_position" value="<?php echo (int)$item['order_position']; ?>" min="0">
                            <span class="help-text">Lower = first</span>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-toggle-on"></i> Status</label>
                            <select name="status">
                                <option value="active" <?php echo ($item['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>✓ Active</option>
                                <option value="inactive" <?php echo ($item['status'] ?? 'active') == 'inactive' ? 'selected' : ''; ?>>✗ Inactive</option>
                            </select>
                            <span class="help-text">Show on homepage</span>
                        </div>
                    </div>

                </div>
            </div>

            <div class="form-actions">
                <a href="/admin/review" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                <button type="submit" name="update_review" class="btn-submit">
                    <i class="fas fa-save"></i> Update Review
                </button>
            </div>
        </form>

    </div>
</div>

<script>
// ===== Show / hide review screenshot upload =====
function showUploadBox() {
    document.getElementById('currentPreview').style.display = 'none';
    document.getElementById('uploadBox').classList.add('show');
    document.getElementById('changeBtn').style.display = 'none';
    document.getElementById('cancelBtn').classList.add('show');
}

function cancelChange() {
    document.getElementById('imageInput').value = '';
    document.getElementById('uploadBox').classList.remove('show');
    document.getElementById('currentPreview').style.display = 'block';
    document.getElementById('changeBtn').style.display = 'inline-flex';
    document.getElementById('cancelBtn').classList.remove('show');
}

function handleNewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var preview = document.getElementById('currentPreview');
            var img = document.getElementById('currentImg');
            img.src = e.target.result;
            preview.style.display = 'block';
            document.getElementById('uploadBox').classList.remove('show');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// ===== Customer photo =====
function handleCustomerPhoto(input) {
    var box = document.getElementById('photoAvatarBox');
    var img = document.getElementById('customerPhotoPreview');
    var removeBtn = document.getElementById('photoRemoveBtn');
    var removeFlag = document.getElementById('removePhotoFlag');

    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            box.classList.add('has-photo');
            removeBtn.classList.add('show');
            removeFlag.value = '0'; // Cancel remove flag since new photo uploaded
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function removeCustomerPhoto() {
    var box = document.getElementById('photoAvatarBox');
    var img = document.getElementById('customerPhotoPreview');
    var input = document.getElementById('customerPhotoInput');
    var removeBtn = document.getElementById('photoRemoveBtn');
    var removeFlag = document.getElementById('removePhotoFlag');

    input.value = '';
    img.src = '';
    box.classList.remove('has-photo');
    removeBtn.classList.remove('show');
    removeFlag.value = '1'; // Mark for removal on save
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