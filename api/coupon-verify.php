<?php
// =============================================
// COUPON VERIFY API - TechPinik
// =============================================
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

$config_file = __DIR__ . '/../config/config.php';
if (!file_exists($config_file)) {
    echo json_encode(['success' => false, 'message' => 'Config not found']);
    exit;
}
require_once $config_file;

$db_file = __DIR__ . '/../config/database.php';
if (file_exists($db_file)) {
    require_once $db_file;
}

if (!function_exists('getDB')) {
    echo json_encode(['success' => false, 'message' => 'DB function not found']);
    exit;
}

$conn = getDB();

$input = json_decode(file_get_contents('php://input'), true);

$coupon_code = strtoupper(trim($input['coupon_code'] ?? ''));
$product_id  = intval($input['product_id'] ?? 0);
$quantity    = max(1, intval($input['quantity'] ?? 1));
$base_price  = floatval($input['base_price'] ?? 0);

if (empty($coupon_code)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a coupon code']);
    exit;
}
if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product']);
    exit;
}

$cp_table = $conn->query("SHOW TABLES LIKE 'coupons'");
if (!$cp_table || $cp_table->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'Coupon system not available']);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM coupons 
    WHERE product_id = ? 
      AND coupon_code = ? 
      AND status = 'active' 
    LIMIT 1");
$stmt->bind_param("is", $product_id, $coupon_code);
$stmt->execute();
$res = $stmt->get_result();
$coupon = $res->fetch_assoc();
$stmt->close();

if (!$coupon) {
    echo json_encode(['success' => false, 'message' => 'Invalid coupon code for this product']);
    exit;
}

if ($coupon['usage_limit'] > 0 && $coupon['used_count'] >= $coupon['usage_limit']) {
    echo json_encode(['success' => false, 'message' => 'This coupon has reached its usage limit']);
    exit;
}

$subtotal = $base_price * $quantity;

if ($coupon['min_order_amount'] > 0 && $subtotal < $coupon['min_order_amount']) {
    echo json_encode([
        'success' => false,
        'message' => 'Minimum order ৳' . number_format($coupon['min_order_amount'], 0) . ' required'
    ]);
    exit;
}

$discount = 0;
if ($coupon['discount_type'] === 'percent') {
    $discount = $subtotal * ($coupon['discount_value'] / 100);
} else {
    $discount = $coupon['discount_value'];
}

if ($coupon['discount_type'] === 'percent' && $coupon['max_discount'] > 0 && $discount > $coupon['max_discount']) {
    $discount = $coupon['max_discount'];
}

if ($discount > $subtotal) $discount = $subtotal;
$discount = round($discount, 2);

echo json_encode([
    'success'        => true,
    'message'        => 'Coupon applied! You saved ৳' . number_format($discount, 0),
    'coupon_code'    => $coupon['coupon_code'],
    'coupon_id'      => (int)$coupon['id'],
    'discount_type'  => $coupon['discount_type'],
    'discount_value' => (float)$coupon['discount_value'],
    'max_discount'   => (float)$coupon['max_discount'],
    'discount'       => $discount,
    'new_total'      => max(0, $subtotal - $discount)
]);
exit;