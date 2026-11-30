<?php
// admin/pages/review/delete.php
// Standalone delete page (GET/POST)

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

// Get ID from GET or POST
$id = 0;
if (isset($_GET['id'])) $id = intval($_GET['id']);
elseif (isset($_POST['id'])) $id = intval($_POST['id']);

if ($id <= 0) {
    header('Location: /admin/review');
    exit;
}

// AJAX mode
$is_ajax = (isset($_POST['ajax']) && $_POST['ajax'] == '1') 
        || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

if ($is_ajax) {
    header('Content-Type: application/json');
}

// Get image
$stmt = $conn->prepare("SELECT image FROM customer_reviews WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    if ($is_ajax) {
        echo json_encode(['success' => false, 'message' => 'Review not found']);
        exit;
    }
    header('Location: /admin/review');
    exit;
}

// Delete image file
if (!empty($row['image']) && file_exists($_SERVER['DOCUMENT_ROOT'] . $row['image'])) {
    @unlink($_SERVER['DOCUMENT_ROOT'] . $row['image']);
}

// Delete from DB
$del = $conn->prepare("DELETE FROM customer_reviews WHERE id = ?");
$del->bind_param("i", $id);
$ok = $del->execute();
$del->close();

if ($is_ajax) {
    echo json_encode([
        'success' => (bool)$ok,
        'message' => $ok ? 'Deleted successfully!' : 'Failed: ' . $conn->error,
        'id' => $id
    ]);
    exit;
}

header('Location: /admin/review?deleted=1');
exit;