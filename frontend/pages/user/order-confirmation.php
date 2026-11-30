<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// =============================================
// ORDER CONFIRMATION PAGE
// =============================================

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';

$conn = getDB();

// ===== SITE_URL =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$base_url = rtrim(SITE_URL, '/');

// ===== GET ORDER =====
$order_number = isset($_GET['order']) ? trim($_GET['order']) : '';
$order = null;

// ===== WHATSAPP CONFIG =====
$admin_whatsapp = "8801674297522";

// ===== FETCH ORDER (Single optimized query) =====
if(!empty($order_number) && $conn) {
    $stmt = $conn->prepare("
        SELECT o.*, 
               d.name as district_name, 
               t.name as thana_name
        FROM orders o
        LEFT JOIN districts d ON o.district_id = d.id
        LEFT JOIN thanas t ON o.thana_id = t.id
        WHERE o.order_number = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $order_number);
    $stmt->execute();
    $order_result = $stmt->get_result();
    
    if($order_result && $order_result->num_rows > 0) {
        $order_data = $order_result->fetch_assoc();
        
        // Get order items
        $items_stmt = $conn->prepare("SELECT oi.*, p.name as product_name FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
        $items_stmt->bind_param("i", $order_data['id']);
        $items_stmt->execute();
        $items_result = $items_stmt->get_result();
        
        $items = [];
        while($item = $items_result->fetch_assoc()) {
            $items[] = $item;
        }
        $items_stmt->close();
        
        $order = [
            'order_number' => $order_data['order_number'],
            'customer_name' => $order_data['customer_name'],
            'customer_phone' => $order_data['customer_phone'],
            'customer_address' => $order_data['customer_address'],
            'district' => $order_data['district_name'] ?? '',
            'thana' => $order_data['thana_name'] ?? '',
            'payment_method' => $order_data['payment_method'],
            'order_date' => $order_data['created_at'],
            'items' => $items,
            'total_amount' => $order_data['total_amount'],
            'delivery_charge' => $order_data['delivery_charge'],
            'status' => $order_data['status'],
            'order_notes' => $order_data['order_notes'] ?? ''
        ];
    }
    $stmt->close();
}

// ===== NO ORDER → REDIRECT =====
if(!$order) {
    header('Location: ' . $base_url . '/');
    exit;
}

// ===== WHATSAPP LINK =====
$whatsapp_link = "https://wa.me/{$admin_whatsapp}?text=" . urlencode("Order: {$order['order_number']} from {$order['customer_name']} - Total: Tk {$order['total_amount']}");

// ===== META PIXEL / CAPI DEDUP =====
$meta_purchase_event_id = $_SESSION['meta_capi_event_id'] ?? ('purchase_' . $order['order_number']);
$meta_pixel_contents = [];
$meta_pixel_content_ids = [];
$meta_num_items = 0;
foreach ($order['items'] as $it) {
    $pid = (string)($it['product_id'] ?? '');
    $qty = (int)($it['quantity'] ?? 1);
    $price = (float)($it['price'] ?? 0);
    if ($pid !== '') {
        $meta_pixel_content_ids[] = $pid;
        $meta_pixel_contents[] = [
            'id' => $pid,
            'quantity' => $qty,
            'item_price' => $price,
        ];
    }
    $meta_num_items += $qty;
}
// Fire browser Purchase only once per order
$fire_meta_purchase = empty($_SESSION['meta_pixel_purchase_sent'])
    || ($_SESSION['meta_pixel_purchase_sent'] !== $order['order_number']);
if ($fire_meta_purchase) {
    $_SESSION['meta_pixel_purchase_sent'] = $order['order_number'];
}

// ===== INCLUDE HEADER & NAVBAR =====
include __DIR__ . '/../../includes/header-middle.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<?php if ($fire_meta_purchase): ?>
<script>
(function() {
    var payload = {
        value: <?php echo json_encode((float)$order['total_amount']); ?>,
        currency: 'BDT',
        content_type: 'product',
        content_ids: <?php echo json_encode(array_map('strval', $meta_pixel_content_ids)); ?>,
        contents: <?php echo json_encode($meta_pixel_contents); ?>,
        num_items: <?php echo (int)$meta_num_items; ?>,
        order_id: <?php echo json_encode($order['order_number']); ?>
    };
    var eventId = <?php echo json_encode($meta_purchase_event_id); ?>;
    if (window.TechPinikMeta && typeof window.TechPinikMeta.track === 'function') {
        window.TechPinikMeta.track('Purchase', payload, eventId);
    } else if (typeof fbq === 'function') {
        fbq('track', 'Purchase', payload, { eventID: eventId });
    }
   // TikTok fallback: track CompletePayment even if TechPinikMeta isn't loaded yet
   // (ttq is initialized synchronously in header, uses queue pattern for deferred loading)
   if (window.ttq && typeof window.ttq.track === 'function') {
       var tiktokPayload = Object.assign({}, payload);
       // Ensure content_id for TikTok (same logic as meta-pixel.js)
       if (tiktokPayload.content_ids && tiktokPayload.content_ids.length && !tiktokPayload.content_id) {
           tiktokPayload.content_id = tiktokPayload.content_ids[0];
       }
       try {
           window.ttq.track('CompletePayment', tiktokPayload, { eventID: eventId });
       } catch (e) {}
   }
    try {
        if (window.TechPinikMeta) {
            window.TechPinikMeta.rememberCustomer({
                name: <?php echo json_encode($order['customer_name']); ?>,
                phone: <?php echo json_encode($order['customer_phone']); ?>
            });
        }
    } catch (e) {}
})();
</script>
<?php endif; ?>

<div class="oc-page">
    <div class="oc-container">

        <!-- ===== SUCCESS HEADER ===== -->
        <div class="oc-success">
            <div class="oc-success-icon"><i class="fas fa-check"></i></div>
            <h1>আপনার অর্ডারটি সফলভাবে সম্পন্ন হয়েছে!</h1>
            <p>খুব শীঘ্রই পন্য ডেলিভারীর জন্য আপনার সাথে যোগাযোগ করা হবে। ডেলিভারী সময় ২-৩ দিন। অবশ্যই আপনার প্রদত্ত মোবাইল নাম্বার টি সচল রাখবেন</p>
            <div class="oc-order-id">
                <span>Order ID:</span>
                <strong><?php echo htmlspecialchars($order['order_number']); ?></strong>
            </div>
            <span class="oc-status oc-status-<?php echo strtolower($order['status']); ?>">
                <i class="fas fa-clock"></i> <?php echo ucfirst($order['status']); ?>
            </span>
        </div>

        <!-- ===== INFO GRID ===== -->
        <div class="oc-grid">
            <div class="oc-card">
                <h3><i class="fas fa-truck"></i> Shipping</h3>
                <p><strong><?php echo htmlspecialchars($order['customer_name']); ?></strong></p>
                <p><?php echo nl2br(htmlspecialchars($order['customer_address'])); ?></p>
                <p>
                    <?php 
                    echo htmlspecialchars($order['thana'] ? $order['thana'] . ', ' : '');
                    echo htmlspecialchars($order['district']); 
                    ?>
                </p>
                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($order['customer_phone']); ?></p>
            </div>

            <div class="oc-card">
                <h3><i class="fas fa-credit-card"></i> Payment</h3>
                <p><strong>Method:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>
                <p><strong>Status:</strong> <span class="oc-badge">Pending</span></p>
                <p><strong>Date:</strong> <?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></p>
            </div>
        </div>

        <!-- ===== ITEMS TABLE ===== -->
        <div class="oc-items">
            <h3><i class="fas fa-box"></i> Order Items</h3>
            <div class="oc-table-wrap">
                <table class="oc-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Qty</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $subtotal = 0;
                        foreach($order['items'] as $item): 
                            $item_total = $item['price'] * $item['quantity'];
                            $subtotal += $item_total;
                            $img_name = !empty($item['product_image']) ? basename($item['product_image']) : '';
                            $img_url = $img_name ? $base_url . '/uploads/products/' . $img_name : $base_url . '/assets/images/no-image.png';
                        ?>
                        <tr>
                            <td>
                                <div class="oc-product">
                                    <img src="<?php echo $img_url; ?>" onerror="this.src='<?php echo $base_url; ?>/assets/images/no-image.png'" alt="">
                                    <span><?php echo htmlspecialchars($item['product_name'] ?? 'Product'); ?></span>
                                </div>
                            </td>
                            <td>Tk <?php echo number_format($item['price'], 0); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td>Tk <?php echo number_format($item_total, 0); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="oc-align-right">Subtotal</td>
                            <td>Tk <?php echo number_format($subtotal, 0); ?></td>
                        </tr>
                        <tr>
                            <td colspan="3" class="oc-align-right">Delivery</td>
                            <td><?php echo $order['delivery_charge'] > 0 ? 'Tk ' . number_format($order['delivery_charge'], 0) : '<span class="oc-free">Free</span>'; ?></td>
                        </tr>
                        <tr class="oc-total-row">
                            <td colspan="3" class="oc-align-right">Grand Total</td>
                            <td>Tk <?php echo number_format($order['total_amount'], 0); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- ===== ACTION BUTTONS ===== -->
        <div class="oc-actions">
            <a href="<?php echo $base_url; ?>/" class="oc-btn oc-btn-primary">
                <i class="fas fa-home"></i> Continue Shopping
            </a>
<a href="invoice?order=<?php echo urlencode($order['order_number']); ?>" class="oc-btn oc-btn-secondary" target="_blank">
    <i class="fas fa-print"></i> Invoice
</a>
            <a href="<?php echo $whatsapp_link; ?>" class="oc-btn oc-btn-whatsapp" target="_blank">
                <i class="fab fa-whatsapp"></i> Contact
            </a>
        </div>

        <!-- ===== NOTE ===== -->
        <div class="oc-note">
            <i class="fas fa-info-circle"></i>
            <p>You will receive a confirmation call within 24 hours for order verification and delivery schedule.</p>
        </div>

    </div>
</div>

<style>
/* ================================================================ */
/* ========== ORDER CONFIRMATION - COMPACT STYLES ========== */
/* ================================================================ */

* { margin: 0; padding: 0; box-sizing: border-box; }

.oc-page {
    font-family: 'Poppins', 'Segoe UI', sans-serif;
    background: #f8f9fa;
    min-height: 100vh;
    padding: 25px 0;
}

.oc-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 0 20px;
}

/* ===== SUCCESS HEADER ===== */
.oc-success {
    background: #fff;
    border-radius: 14px;
    padding: 25px 20px;
    text-align: center;
    margin-bottom: 18px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    border: 1px solid #eee;
}

.oc-success-icon {
    width: 55px;
    height: 55px;
    background: linear-gradient(135deg, #28a745, #1e7e34);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 12px;
}

.oc-success-icon i {
    font-size: 26px;
    color: #fff;
}

.oc-success h1 {
    font-size: 20px;
    color: #1f0554;
    margin-bottom: 5px;
    font-weight: 700;
}

.oc-success > p {
    font-size: 13px;
    color: #777;
    margin-bottom: 14px;
}

.oc-order-id {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #f5f5f5;
    padding: 7px 18px;
    border-radius: 30px;
    font-size: 13px;
    margin-bottom: 8px;
}

.oc-order-id strong {
    color: #1f0554;
    font-weight: 700;
}

.oc-status {
    display: inline-block;
    padding: 4px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.oc-status-pending { background: #fff3cd; color: #856404; }
.oc-status-processing { background: #cce5ff; color: #004085; }
.oc-status-shipped, .oc-status-delivered { background: #d4edda; color: #155724; }
.oc-status-cancelled { background: #f8d7da; color: #721c24; }
.oc-status-no_response { background: #f8d7da; color: #721c24; }

/* ===== INFO GRID ===== */
.oc-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin-bottom: 18px;
}

.oc-card {
    background: #fff;
    border-radius: 14px;
    padding: 18px 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    border: 1px solid #eee;
}

.oc-card h3 {
    font-size: 14px;
    color: #1f0554;
    margin-bottom: 12px;
    padding-bottom: 8px;
    border-bottom: 2px solid #ffc107;
    display: inline-block;
    font-weight: 700;
}

.oc-card h3 i {
    color: #ffc107;
    margin-right: 6px;
}

.oc-card p {
    font-size: 13px;
    color: #555;
    margin-bottom: 5px;
    line-height: 1.5;
}

.oc-card p strong {
    color: #222;
    font-weight: 600;
}

.oc-card p i {
    color: #888;
    font-size: 11px;
    margin-right: 4px;
}

.oc-badge {
    background: #fff3cd;
    color: #856404;
    padding: 2px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
}

/* ===== ITEMS TABLE ===== */
.oc-items {
    background: #fff;
    border-radius: 14px;
    padding: 18px 20px;
    margin-bottom: 18px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    border: 1px solid #eee;
}

.oc-items h3 {
    font-size: 14px;
    color: #1f0554;
    margin-bottom: 14px;
    font-weight: 700;
}

.oc-items h3 i {
    color: #ffc107;
    margin-right: 6px;
}

.oc-table-wrap {
    overflow-x: auto;
}

.oc-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

.oc-table th,
.oc-table td {
    padding: 10px 8px;
    text-align: left;
    border-bottom: 1px solid #f0f0f0;
}

.oc-table th {
    background: #fafafa;
    font-weight: 600;
    color: #333;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.oc-table tfoot td {
    font-size: 13px;
    color: #555;
    border-bottom: none;
    padding: 7px 8px;
}

.oc-align-right {
    text-align: right !important;
    font-weight: 500;
}

.oc-total-row td {
    font-size: 15px !important;
    font-weight: 800 !important;
    color: #e67e22 !important;
    border-top: 2px solid #ffc107 !important;
    padding-top: 12px !important;
}

.oc-product {
    display: flex;
    align-items: center;
    gap: 10px;
}

.oc-product img {
    width: 40px;
    height: 40px;
    object-fit: contain;
    background: #f5f5f5;
    border-radius: 6px;
    padding: 3px;
    flex-shrink: 0;
}

.oc-product span {
    font-weight: 500;
    color: #333;
    font-size: 12px;
    line-height: 1.3;
}

.oc-free {
    color: #28a745;
    font-weight: 700;
}

/* ===== ACTION BUTTONS ===== */
.oc-actions {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-bottom: 18px;
    flex-wrap: wrap;
}

.oc-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 22px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.25s ease;
    font-family: inherit;
    border: none;
    cursor: pointer;
}

.oc-btn-primary {
    background: linear-gradient(135deg, #ffc107, #f0a500);
    color: #1f0554;
}

.oc-btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(255,193,7,0.3);
}

.oc-btn-secondary {
    background: linear-gradient(135deg, #1f0554, #2d0b6e);
    color: #fff;
}

.oc-btn-secondary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(31,5,84,0.3);
}

.oc-btn-whatsapp {
    background: #25D366;
    color: #fff;
}

.oc-btn-whatsapp:hover {
    background: #128C7E;
    transform: translateY(-2px);
}

/* ===== NOTE ===== */
.oc-note {
    background: #e8f4fd;
    border-left: 3px solid #ffc107;
    border-radius: 10px;
    padding: 12px 16px;
    display: flex;
    gap: 10px;
    align-items: flex-start;
}

.oc-note i {
    color: #ffc107;
    font-size: 15px;
    margin-top: 2px;
    flex-shrink: 0;
}

.oc-note p {
    font-size: 12px;
    color: #555;
    line-height: 1.5;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
    .oc-page { padding: 15px 0; }
    .oc-container { padding: 0 14px; }
    .oc-grid { grid-template-columns: 1fr; gap: 12px; }
    .oc-success { padding: 20px 15px; }
    .oc-success h1 { font-size: 17px; }
    .oc-card { padding: 15px 16px; }
    .oc-items { padding: 15px 14px; }
    .oc-table { font-size: 12px; }
    .oc-table th, .oc-table td { padding: 8px 5px; }
    .oc-product img { width: 34px; height: 34px; }
    .oc-product span { font-size: 11px; }
    .oc-actions { flex-direction: column; }
    .oc-btn { justify-content: center; width: 100%; }
    .oc-order-id { font-size: 12px; padding: 6px 14px; }
}

@media (max-width: 480px) {
    .oc-container { padding: 0 10px; }
    .oc-success h1 { font-size: 16px; }
    .oc-success-icon { width: 48px; height: 48px; }
    .oc-success-icon i { font-size: 22px; }
    .oc-table th { font-size: 10px; padding: 6px 4px; }
    .oc-table td { font-size: 11px; padding: 6px 4px; }
    .oc-product img { width: 30px; height: 30px; }
    .oc-btn { font-size: 12px; padding: 9px 16px; }
    .oc-total-row td { font-size: 13px !important; }
}
</style>

<?php include __DIR__ . '/../../includes/sidebar-icons.php'; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
