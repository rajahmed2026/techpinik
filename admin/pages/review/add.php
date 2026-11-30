<?php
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

// Auto-create table
$conn->query("CREATE TABLE IF NOT EXISTS `customer_reviews` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `image` VARCHAR(255) NOT NULL,
    `customer_name` VARCHAR(100) DEFAULT NULL,
    `customer_photo` VARCHAR(255) DEFAULT NULL,
    `order_position` INT(11) DEFAULT 0,
    `status` VARCHAR(20) DEFAULT 'active',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Auto-migrate customer_name
$col = $conn->query("SHOW COLUMNS FROM customer_reviews LIKE 'customer_name'");
if ($col && $col->num_rows == 0) {
    $conn->query("ALTER TABLE customer_reviews ADD COLUMN customer_name VARCHAR(100) DEFAULT NULL AFTER image");
}

// Auto-migrate customer_photo
$col = $conn->query("SHOW COLUMNS FROM customer_reviews LIKE 'customer_photo'");
if ($col && $col->num_rows == 0) {
    $conn->query("ALTER TABLE customer_reviews ADD COLUMN customer_photo VARCHAR(255) DEFAULT NULL AFTER customer_name");
}

$total_count = 0;
$r = $conn->query("SELECT COUNT(*) as t FROM customer_reviews");
if ($r) $total_count = $r->fetch_assoc()['t'];

$message = '';
$message_type = '';

if (isset($_POST['add_review'])) {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $order_position = intval($_POST['order_position'] ?? 0);
    $status = $_POST['status'] ?? 'active';
    $image_path = '';
    $photo_path = '';

    // ===== Main review image (required) =====
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK || empty($_FILES['image']['tmp_name'])) {
        $message = "Please select a review screenshot!";
        $message_type = "error";
    } else {
        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/reviews/';
        if (!file_exists($upload_dir)) @mkdir($upload_dir, 0755, true);

        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $message = "Invalid image format!";
            $message_type = "error";
        } else {
            $filename = 'review_' . time() . '_' . uniqid() . '.' . $ext;
            $destination = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                $image_path = '/uploads/reviews/' . $filename;
            } else {
                $message = "Failed to save image.";
                $message_type = "error";
            }
        }
    }

    // ===== Customer photo (optional) =====
    if (empty($message) && isset($_FILES['customer_photo']) && $_FILES['customer_photo']['error'] === UPLOAD_ERR_OK && !empty($_FILES['customer_photo']['tmp_name'])) {
        $photo_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/reviews/customers/';
        if (!file_exists($photo_dir)) @mkdir($photo_dir, 0755, true);

        $p_ext = strtolower(pathinfo($_FILES['customer_photo']['name'], PATHINFO_EXTENSION));
        if (in_array($p_ext, ['jpg','jpeg','png','gif','webp'])) {
            $p_filename = 'customer_' . time() . '_' . uniqid() . '.' . $p_ext;
            $p_destination = $photo_dir . $p_filename;
            if (move_uploaded_file($_FILES['customer_photo']['tmp_name'], $p_destination)) {
                $photo_path = '/uploads/reviews/customers/' . $p_filename;
            }
        }
    }

    if (empty($message) && !empty($image_path)) {
        $stmt = $conn->prepare("INSERT INTO customer_reviews (image, customer_name, customer_photo, order_position, status) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("sssis", $image_path, $customer_name, $photo_path, $order_position, $status);
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: /admin/review?added=1");
                exit;
            } else {
                $message = "Database error: " . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        } else {
            $message = "Database prepare failed: " . $conn->error;
            $message_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Review - TechPinik Admin</title>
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

        .upload-box {
            width: 100%;
            aspect-ratio: 4 / 5;
            border: 2px dashed rgba(255, 209, 102, 0.4);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.04);
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 16px;
            text-align: center;
        }
        .upload-box:hover {
            border-color: #ffd166;
            background: rgba(255, 209, 102, 0.08);
            transform: translateY(-2px);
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
        .upload-box .upload-sub { font-size: 10px; color: rgba(255, 255, 255, 0.5); line-height: 1.5; }
        .upload-box .upload-badge {
            position: absolute;
            top: 8px;
            right: 8px;
            font-size: 9px;
            font-weight: 700;
            color: #ffd166;
            background: rgba(255, 209, 102, 0.15);
            padding: 3px 10px;
            border-radius: 20px;
        }

        .preview-box {
            display: none;
            position: relative;
            width: 100%;
            aspect-ratio: 4 / 5;
            border-radius: 14px;
            overflow: hidden;
            border: 2px solid #ffd166;
            background: rgba(0,0,0,0.3);
        }
        .preview-box.show { display: block; }
        .preview-box img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .preview-remove {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 28px;
            height: 28px;
            background: rgba(220, 53, 69, 0.9);
            color: #fff;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            transition: 0.2s;
        }
        .preview-remove:hover { background: #dc3545; transform: scale(1.1); }
        .preview-badge {
            position: absolute;
            bottom: 8px;
            left: 8px;
            right: 8px;
            background: rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(8px);
            color: #fff;
            font-size: 10px;
            padding: 5px 10px;
            border-radius: 8px;
            text-align: center;
            font-weight: 600;
        }
        .preview-badge .ok { color: #90EE90; }
        .preview-badge .warn { color: #ffd166; }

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
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: #fff;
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
            box-shadow: 0 6px 20px rgba(40,167,69,0.3);
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(40,167,69,0.5); }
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
            .upload-box, .preview-box { max-width: 180px; margin: 0 auto; }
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
                <i class="fas fa-image"></i>
            </div>
            <div class="page-header-text">
                <h1>Upload Review</h1>
                <p>Add customer review with optional photo</p>
            </div>
        </div>

        <div class="tabs">
            <a href="/admin/review" class="tab-btn"><i class="fas fa-list"></i> All (<?php echo $total_count; ?>)</a>
            <a href="/admin/review/add" class="tab-btn active"><i class="fas fa-cloud-upload-alt"></i> Upload</a>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?>" id="alertMsg">
            <span><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($message); ?></span>
            <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
        <?php endif; ?>

        <form method="POST" action="/admin/review/add" enctype="multipart/form-data">

            <div class="upload-row">

                <div>
                    <div class="upload-box" id="uploadBox">
                        <input type="file" name="image" id="imageInput" accept="image/*" required onchange="handleImage(this)">
                        <span class="upload-badge">600×1000</span>
                        <i class="fas fa-cloud-upload-alt upload-icon"></i>
                        <div class="upload-title">Review Screenshot</div>
                        <div class="upload-sub">JPG • PNG • WEBP</div>
                    </div>
                    <div class="preview-box" id="previewBox">
                        <img src="" alt="Preview" id="previewImg">
                        <button type="button" class="preview-remove" onclick="removePreview()">
                            <i class="fas fa-times"></i>
                        </button>
                        <div class="preview-badge" id="previewBadge"></div>
                    </div>
                </div>

                <div class="info-panel">

                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Customer Name</label>
                        <input type="text" name="customer_name" placeholder="e.g. Rahim Ahmed" maxlength="100" value="<?php echo htmlspecialchars($_POST['customer_name'] ?? ''); ?>">
                        <span class="help-text">Shows below the review image on homepage</span>
                    </div>

                    <!-- ===== Customer Photo (Optional) ===== -->
                    <div class="form-group">
                        <label>
                            <i class="fas fa-camera"></i> Customer Photo
                            <span class="optional">Optional</span>
                        </label>
                        <div class="photo-upload-row">
                            <div class="photo-avatar-box" id="photoAvatarBox">
                                <input type="file" name="customer_photo" id="customerPhotoInput" accept="image/*" onchange="handleCustomerPhoto(this)">
                                <i class="fas fa-user ph-placeholder"></i>
                                <img src="" alt="Photo" id="customerPhotoPreview">
                            </div>
                            <div class="photo-info">
                                <h6><i class="fas fa-info-circle" style="color:#17a2b8;"></i> Profile Photo</h6>
                                <p>Optional. যদি ছবি না দেন, তাহলে নামের প্রথম অক্ষর দেখাবে।</p>
                            </div>
                            <button type="button" class="photo-remove-btn" id="photoRemoveBtn" onclick="removeCustomerPhoto()" title="Remove photo">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label><i class="fas fa-sort-numeric-down"></i> Order</label>
                            <input type="number" name="order_position" value="0" min="0">
                            <span class="help-text">Lower = first</span>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-toggle-on"></i> Status</label>
                            <select name="status">
                                <option value="active">✓ Active</option>
                                <option value="inactive">✗ Inactive</option>
                            </select>
                            <span class="help-text">Show on homepage</span>
                        </div>
                    </div>

                </div>
            </div>

            <div class="form-actions">
                <a href="/admin/review" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                <button type="submit" name="add_review" class="btn-submit">
                    <i class="fas fa-cloud-upload-alt"></i> Upload Review
                </button>
            </div>
        </form>

    </div>
</div>

<script>
// ===== Review screenshot preview =====
function handleImage(input) {
    var previewBox = document.getElementById('previewBox');
    var previewImg = document.getElementById('previewImg');
    var previewBadge = document.getElementById('previewBadge');
    var uploadBox = document.getElementById('uploadBox');

    if (input.files && input.files[0]) {
        var file = input.files[0];
        var reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            uploadBox.style.display = 'none';
            previewBox.classList.add('show');

            var tempImg = new Image();
            tempImg.onload = function() {
                var w = this.width, h = this.height;
                var fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
                var isMatch = Math.abs((w/h) - 0.6) < 0.05;
                previewBadge.innerHTML = w + '×' + h + ' • ' + fileSizeMB + 'MB ' + 
                    (isMatch ? '<span class="ok">✓ Perfect</span>' : '<span class="warn">(Target 600×1000)</span>');
            };
            tempImg.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }
}

function removePreview() {
    document.getElementById('imageInput').value = '';
    document.getElementById('previewBox').classList.remove('show');
    document.getElementById('uploadBox').style.display = 'flex';
}

// ===== Customer photo preview =====
function handleCustomerPhoto(input) {
    var box = document.getElementById('photoAvatarBox');
    var img = document.getElementById('customerPhotoPreview');
    var removeBtn = document.getElementById('photoRemoveBtn');

    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            box.classList.add('has-photo');
            removeBtn.classList.add('show');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function removeCustomerPhoto() {
    var box = document.getElementById('photoAvatarBox');
    var img = document.getElementById('customerPhotoPreview');
    var input = document.getElementById('customerPhotoInput');
    var removeBtn = document.getElementById('photoRemoveBtn');

    input.value = '';
    img.src = '';
    box.classList.remove('has-photo');
    removeBtn.classList.remove('show');
}

// Drag & drop on main upload box
var uploadBox = document.getElementById('uploadBox');
['dragenter','dragover'].forEach(function(ev) {
    uploadBox.addEventListener(ev, function(e) {
        e.preventDefault();
        uploadBox.style.borderColor = '#ffd166';
        uploadBox.style.background = 'rgba(255, 209, 102, 0.15)';
    });
});
['dragleave','drop'].forEach(function(ev) {
    uploadBox.addEventListener(ev, function(e) {
        e.preventDefault();
        uploadBox.style.borderColor = '';
        uploadBox.style.background = '';
    });
});
uploadBox.addEventListener('drop', function(e) {
    var files = e.dataTransfer.files;
    if (files.length) {
        document.getElementById('imageInput').files = files;
        handleImage(document.getElementById('imageInput'));
    }
});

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