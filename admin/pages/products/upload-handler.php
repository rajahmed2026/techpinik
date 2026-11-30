<?php
// admin/products/upload-handler.php
if (session_status() === PHP_SESSION_NONE) {
    session_name('TECHPINIK_SESSION');
    session_start();
}

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$config_file = __DIR__ . '/../../config/config.php';
if (file_exists($config_file)) {
    require_once $config_file;
}

if (!function_exists('getDB')) {
    echo json_encode(['success' => false, 'message' => 'Config error']);
    exit;
}

$conn = getDB();

// ===== AJAX DELETE IMAGE =====
if (isset($_POST['ajax_delete_image'])) {
    $img_id = intval($_POST['image_id'] ?? 0);
    $product_id = intval($_POST['product_id'] ?? 0);
    
    if ($img_id > 0) {
        $img_data = $conn->query("SELECT image_path FROM product_images WHERE id = $img_id AND product_id = $product_id")->fetch_assoc();
        if ($img_data) {
            $file_path = $_SERVER['DOCUMENT_ROOT'] . $img_data['image_path'];
            if (file_exists($file_path)) { @unlink($file_path); }
            $conn->query("DELETE FROM product_images WHERE id = $img_id");
            echo json_encode(['success' => true, 'message' => 'Image deleted']);
            exit;
        }
    }
    echo json_encode(['success' => false, 'message' => 'Image not found']);
    exit;
}

// ===== AJAX SET PRIMARY IMAGE =====
if (isset($_POST['ajax_set_primary'])) {
    $img_id = intval($_POST['image_id'] ?? 0);
    $product_id = intval($_POST['product_id'] ?? 0);
    
    if ($img_id > 0) {
        $conn->query("UPDATE product_images SET is_primary = 0 WHERE product_id = $product_id");
        $conn->query("UPDATE product_images SET is_primary = 1 WHERE id = $img_id");
        echo json_encode(['success' => true, 'message' => 'Primary image updated']);
        exit;
    }
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

// ===== AJAX UPLOAD MULTIPLE IMAGES =====
if (isset($_FILES['images'])) {
    $product_id = intval($_POST['product_id'] ?? 0);
    $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/products/';
    if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
    
    $uploaded = [];
    
    if (is_array($_FILES['images']['name'])) {
        for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
            if ($_FILES['images']['error'][$i] == 0 && !empty($_FILES['images']['tmp_name'][$i])) {
                $ext = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                    $new_filename = time() . '_' . uniqid() . '_' . $i . '.' . $ext;
                    if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $upload_dir . $new_filename)) {
                        $img_path = '/uploads/products/' . $new_filename;
                        $check = $conn->query("SELECT COUNT(*) as cnt FROM product_images WHERE product_id = $product_id");
                        $is_primary = ($check->fetch_assoc()['cnt'] == 0) ? 1 : 0;
                        $conn->query("INSERT INTO product_images (product_id, image_path, is_primary) VALUES ($product_id, '$img_path', $is_primary)");
                        $uploaded[] = $img_path;
                    }
                }
            }
        }
    } else {
        // Single file fallback
        if ($_FILES['images']['error'] == 0 && !empty($_FILES['images']['tmp_name'])) {
            $ext = strtolower(pathinfo($_FILES['images']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $new_filename = time() . '_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($_FILES['images']['tmp_name'], $upload_dir . $new_filename)) {
                    $img_path = '/uploads/products/' . $new_filename;
                    $check = $conn->query("SELECT COUNT(*) as cnt FROM product_images WHERE product_id = $product_id");
                    $is_primary = ($check->fetch_assoc()['cnt'] == 0) ? 1 : 0;
                    $conn->query("INSERT INTO product_images (product_id, image_path, is_primary) VALUES ($product_id, '$img_path', $is_primary)");
                    $uploaded[] = $img_path;
                }
            }
        }
    }
    
    if (!empty($uploaded)) {
        echo json_encode(['success' => true, 'uploaded' => $uploaded, 'count' => count($uploaded)]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No valid files uploaded']);
    }
    exit;
}

// ===== AJAX UPLOAD SINGLE FILE (for compatibility with old code) =====
if (isset($_FILES['file'])) {
    $product_id = intval($_POST['product_id'] ?? 0);
    $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/products/';
    if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
    
    $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        $new_filename = time() . '_' . uniqid() . '.' . $ext;
        if (move_uploaded_file($_FILES['file']['tmp_name'], $upload_dir . $new_filename)) {
            $img_path = '/uploads/products/' . $new_filename;
            $check = $conn->query("SELECT COUNT(*) as cnt FROM product_images WHERE product_id = $product_id");
            $is_primary = ($check->fetch_assoc()['cnt'] == 0) ? 1 : 0;
            $conn->query("INSERT INTO product_images (product_id, image_path, is_primary) VALUES ($product_id, '$img_path', $is_primary)");
            echo json_encode(['success' => true, 'path' => $img_path]);
            exit;
        }
    }
    echo json_encode(['success' => false, 'message' => 'Upload failed']);
    exit;
}

// ===== AJAX UPLOAD VARIATION IMAGE =====
if (isset($_FILES['var_image'])) {
    $product_id = intval($_POST['product_id'] ?? 0);
    $variation_index = intval($_POST['variation_index'] ?? 0);
    $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/variations/';
    if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
    
    $ext = strtolower(pathinfo($_FILES['var_image']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        $new_filename = 'variation_' . $product_id . '_' . time() . '_' . $variation_index . '.' . $ext;
        if (move_uploaded_file($_FILES['var_image']['tmp_name'], $upload_dir . $new_filename)) {
            $img_path = '/uploads/variations/' . $new_filename;
            
            // Also add to product images
            $check = $conn->query("SELECT COUNT(*) as cnt FROM product_images WHERE product_id = $product_id");
            $is_primary = ($check->fetch_assoc()['cnt'] == 0) ? 1 : 0;
            $conn->query("INSERT INTO product_images (product_id, image_path, is_primary) VALUES ($product_id, '$img_path', $is_primary)");
            
            echo json_encode(['success' => true, 'path' => $img_path]);
            exit;
        }
    }
    echo json_encode(['success' => false, 'message' => 'Upload failed']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>