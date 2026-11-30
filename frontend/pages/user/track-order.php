<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// ===== LOAD CONFIG (সঠিক পাথ: ../../../config/config.php) =====
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';

// ===== DATABASE CONNECTION =====
$conn = getDB();

// ===== SITE_URL =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$base_url = rtrim(SITE_URL, '/');

$error = '';
$order = null;
$order_items = null;
$tracking_id = isset($_GET['order_id']) ? trim($_GET['order_id']) : (isset($_POST['order_id']) ? trim($_POST['order_id']) : '');

if($tracking_id) {
    // Search by order number, ID, phone, name, or order_number
    $tracking_int = intval($tracking_id);
    $tracking_escaped = $conn->real_escape_string($tracking_id);
    
    $query = $conn->prepare("SELECT o.*, d.name as district_name, t.name as thana_name 
        FROM orders o 
        LEFT JOIN districts d ON o.district_id = d.id 
        LEFT JOIN thanas t ON o.thana_id = t.id 
        WHERE o.order_number = ? 
        OR o.id = ? 
        OR o.customer_phone LIKE ? 
        OR o.customer_name LIKE ? 
        OR o.customer_address LIKE ?");
    
    $search_pattern = '%' . $tracking_escaped . '%';
    $query->bind_param("sisss", $tracking_id, $tracking_int, $search_pattern, $search_pattern, $search_pattern);
    $query->execute();
    $result = $query->get_result();
    
    if($result && $result->num_rows > 0) {
        $order = $result->fetch_assoc();
        $order_items = $conn->query("SELECT * FROM order_items WHERE order_id = " . $order['id']);
    } else {
        $error = "No order found matching: " . htmlspecialchars($tracking_id);
    }
}

// =============================================
// ===== INCLUDE HEADER & NAVBAR =====
// =============================================
include __DIR__ . '/../../includes/header-middle.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<!-- ===== META VIEWPORT ===== -->
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">

<!-- Track Order Section -->
<div class="track-order-section">
    <div class="track-order-container">
        <div class="track-header-title">
            <h1><i class="fas fa-truck"></i> Track Your Order</h1>
            <p>Enter Order ID, Phone Number, or Customer Name to track</p>
        </div>

        <!-- Search Form -->
        <div class="track-search-card">
            <form method="GET" action="" class="track-form">
                <div class="search-wrapper">
                    <input type="text" name="order_id" class="search-input" placeholder="Search by Order ID, Phone, or Customer Name..." value="<?php echo htmlspecialchars($tracking_id); ?>">
                    <button type="submit" class="search-btn"><i class="fas fa-search"></i> Track</button>
                </div>
            </form>
        </div>

        <?php if($error): ?>
        <div class="error-box">
            <i class="fas fa-exclamation-circle"></i>
            <p><?php echo $error; ?></p>
        </div>
        <?php endif; ?>

        <?php if($order): ?>
        <!-- Order Status Card -->
        <div class="order-status-card">
            <div class="status-header">
                <div class="order-info">
                    <h3>Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h3>
                    <p>Order Number: <?php echo htmlspecialchars($order['order_number']); ?></p>
                    <p>Customer: <?php echo htmlspecialchars($order['customer_name']); ?></p>
                    <p>Phone: <?php echo htmlspecialchars($order['customer_phone']); ?></p>
                    <p>Placed on <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></p>
                </div>
                <div class="order-status-badge status-<?php echo $order['status']; ?>">
                    <i class="fas <?php 
                        echo $order['status'] == 'pending' ? 'fa-clock' : 
                            ($order['status'] == 'processing' ? 'fa-spinner fa-spin' : 
                            ($order['status'] == 'shipped' ? 'fa-truck' : 
                            ($order['status'] == 'delivered' ? 'fa-check-circle' : 'fa-times-circle'))); 
                    ?>"></i>
                    <?php echo ucfirst($order['status']); ?>
                </div>
            </div>

            <!-- Timeline Steps -->
            <div class="timeline">
                <div class="timeline-step <?php echo in_array($order['status'], ['pending', 'processing', 'shipped', 'delivered']) ? 'completed' : ''; ?>">
                    <div class="step-icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="step-content">
                        <h4>Order Placed</h4>
                        <p>Your order has been received</p>
                    </div>
                </div>
                <div class="timeline-line <?php echo in_array($order['status'], ['processing', 'shipped', 'delivered']) ? 'active' : ''; ?>"></div>
                
                <div class="timeline-step <?php echo in_array($order['status'], ['processing', 'shipped', 'delivered']) ? 'completed' : ''; ?>">
                    <div class="step-icon"><i class="fas fa-cog"></i></div>
                    <div class="step-content">
                        <h4>Processing</h4>
                        <p>Your order is being prepared</p>
                    </div>
                </div>
                <div class="timeline-line <?php echo in_array($order['status'], ['shipped', 'delivered']) ? 'active' : ''; ?>"></div>
                
                <div class="timeline-step <?php echo in_array($order['status'], ['shipped', 'delivered']) ? 'completed' : ''; ?>">
                    <div class="step-icon"><i class="fas fa-truck"></i></div>
                    <div class="step-content">
                        <h4>Shipped</h4>
                        <p>Your order is on the way</p>
                    </div>
                </div>
                <div class="timeline-line <?php echo $order['status'] == 'delivered' ? 'active' : ''; ?>"></div>
                
                <div class="timeline-step <?php echo $order['status'] == 'delivered' ? 'completed' : ''; ?>">
                    <div class="step-icon"><i class="fas fa-home"></i></div>
                    <div class="step-content">
                        <h4>Delivered</h4>
                        <p>Your order has been delivered</p>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="order-summary">
                <div class="summary-grid">
                    <div class="summary-item">
                        <i class="fas fa-user"></i>
                        <div>
                            <label>Customer Name</label>
                            <p><?php echo htmlspecialchars($order['customer_name']); ?></p>
                        </div>
                    </div>
                    <div class="summary-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <label>Phone Number</label>
                            <p><?php echo htmlspecialchars($order['customer_phone']); ?></p>
                        </div>
                    </div>
                    <div class="summary-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <label>Delivery Address</label>
                            <p><?php echo nl2br(htmlspecialchars($order['customer_address'])); ?></p>
                        </div>
                    </div>
                    <div class="summary-item">
                        <i class="fas fa-credit-card"></i>
                        <div>
                            <label>Payment Method</label>
                            <p><?php echo htmlspecialchars($order['payment_method'] ?? 'Cash on Delivery'); ?></p>
                        </div>
                    </div>
                    <div class="summary-item">
                        <i class="fas fa-money-bill-wave"></i>
                        <div>
                            <label>Total Amount</label>
                            <p class="total-amount">Tk <?php echo number_format($order['total_amount'], 2); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <?php if($order_items && $order_items->num_rows > 0): ?>
            <div class="order-items">
                <h4><i class="fas fa-box"></i> Order Items</h4>
                <div class="items-table-wrapper">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($item = $order_items->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>Tk <?php echo number_format($item['price'], 2); ?></td>
                                <td>Tk <?php echo number_format($item['total'], 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Need Help Section -->
            <div class="need-help">
                <i class="fas fa-headset"></i>
                <div>
                    <h4>Need Help?</h4>
                    <p>Contact our customer support at <strong>01815115533</strong> or email <strong>support@techpinik.com</strong></p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* ========== GLOBAL STYLES ========== */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #0a0a2a;
    overflow-x: hidden;
    width: 100%;
    min-height: 100vh;
}

body::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(ellipse at 20% 50%, rgba(0, 206, 229, 0.15) 0%, transparent 60%),
        radial-gradient(ellipse at 80% 50%, rgba(75, 32, 222, 0.15) 0%, transparent 60%),
        radial-gradient(ellipse at 50% 80%, rgba(255, 193, 7, 0.08) 0%, transparent 50%);
    z-index: -1;
    pointer-events: none;
}

.track-order-section {
    padding: 40px 0;
    min-height: calc(100vh - 200px);
}
.track-order-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 0 40px;
    width: 100%;
}
.track-header-title {
    margin-bottom: 30px;
}
.track-header-title h1 {
    font-size: 28px;
    font-weight: 700;
    color: #ffffff;
    margin-bottom: 8px;
}
.track-header-title h1 i {
    color: #ffc107;
    margin-right: 10px;
}
.track-header-title p {
    color: rgba(255,255,255,0.5);
    font-size: 14px;
}

/* ===== SEARCH CARD ===== */
.track-search-card {
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(10px);
    border-radius: 60px;
    padding: 8px;
    border: 1px solid rgba(255,255,255,0.08);
    margin-bottom: 30px;
}
.track-form {
    width: 100%;
}
.search-wrapper {
    display: flex;
    gap: 10px;
}
.search-input {
    flex: 1;
    padding: 14px 22px;
    border: none;
    border-radius: 50px;
    font-size: 15px;
    background: rgba(255,255,255,0.06);
    color: #ffffff;
    transition: all 0.3s;
}
.search-input::placeholder {
    color: rgba(255,255,255,0.3);
}
.search-input:focus {
    outline: none;
    background: rgba(255,255,255,0.1);
    box-shadow: 0 0 0 2px rgba(255,193,7,0.2);
}
.search-btn {
    background: linear-gradient(135deg, #ffc107, #f0a500);
    color: #1f0554;
    border: none;
    padding: 0 28px;
    border-radius: 50px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s;
}
.search-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(255,193,7,0.3);
}

/* ===== ERROR BOX ===== */
.error-box {
    background: rgba(220,53,69,0.12);
    color: #ff6b6b;
    padding: 20px;
    border-radius: 15px;
    text-align: center;
    border: 1px solid rgba(220,53,69,0.15);
}
.error-box i {
    font-size: 30px;
    margin-bottom: 10px;
    display: block;
}

/* ===== ORDER STATUS CARD ===== */
.order-status-card {
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 25px;
    border: 1px solid rgba(255,255,255,0.08);
    margin-top: 20px;
}
.status-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    padding-bottom: 20px;
    border-bottom: 1px solid rgba(255,255,255,0.06);
    margin-bottom: 25px;
}
.order-info h3 {
    font-size: 20px;
    color: #ffffff;
    margin-bottom: 5px;
}
.order-info p {
    color: rgba(255,255,255,0.5);
    font-size: 13px;
}
.order-status-badge {
    padding: 8px 20px;
    border-radius: 40px;
    font-size: 14px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.status-pending { background: rgba(255,193,7,0.15); color: #ffc107; }
.status-processing { background: rgba(59,130,246,0.15); color: #60a5fa; }
.status-shipped { background: rgba(20,184,166,0.15); color: #2dd4bf; }
.status-delivered { background: rgba(34,197,94,0.15); color: #4ade80; }
.status-cancelled { background: rgba(239,68,68,0.15); color: #f87171; }

/* ===== TIMELINE ===== */
.timeline {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 30px;
    flex-wrap: wrap;
}
.timeline-step {
    text-align: center;
    flex: 1;
    min-width: 100px;
}
.step-icon {
    width: 50px;
    height: 50px;
    background: rgba(255,255,255,0.05);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 8px;
    font-size: 20px;
    color: rgba(255,255,255,0.2);
    transition: all 0.3s;
    border: 2px solid rgba(255,255,255,0.06);
}
.timeline-step.completed .step-icon {
    background: linear-gradient(135deg, #28a745, #1e7e34);
    color: white;
    border-color: #28a745;
}
.timeline-step .step-content h4 {
    font-size: 13px;
    font-weight: 600;
    color: rgba(255,255,255,0.8);
    margin-bottom: 3px;
}
.timeline-step .step-content p {
    font-size: 10px;
    color: rgba(255,255,255,0.3);
}
.timeline-line {
    width: 60px;
    height: 2px;
    background: rgba(255,255,255,0.06);
    flex-shrink: 0;
}
.timeline-line.active {
    background: linear-gradient(90deg, #28a745, #ffc107);
}

/* ===== SUMMARY ===== */
.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 25px;
}
.summary-item {
    display: flex;
    gap: 12px;
    padding: 12px 15px;
    background: rgba(255,255,255,0.04);
    border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.04);
}
.summary-item i {
    font-size: 20px;
    color: #ffc107;
}
.summary-item label {
    font-size: 10px;
    color: rgba(255,255,255,0.3);
    display: block;
    margin-bottom: 2px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.summary-item p {
    font-size: 14px;
    color: rgba(255,255,255,0.8);
    font-weight: 500;
}
.total-amount {
    font-size: 18px !important;
    color: #ffc107 !important;
}

/* ===== ORDER ITEMS ===== */
.order-items h4 {
    font-size: 16px;
    color: #ffffff;
    margin-bottom: 12px;
}
.order-items h4 i {
    color: #ffc107;
    margin-right: 8px;
}
.items-table-wrapper {
    overflow-x: auto;
}
.items-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.items-table th {
    background: rgba(255,255,255,0.04);
    padding: 10px 12px;
    text-align: left;
    color: rgba(255,255,255,0.5);
    border-bottom: 1px solid rgba(255,255,255,0.06);
}
.items-table td {
    padding: 10px 12px;
    color: rgba(255,255,255,0.7);
    border-bottom: 1px solid rgba(255,255,255,0.03);
}

/* ===== NEED HELP ===== */
.need-help {
    margin-top: 25px;
    padding: 18px 20px;
    background: rgba(255,193,7,0.06);
    border-radius: 15px;
    display: flex;
    align-items: center;
    gap: 15px;
    border: 1px solid rgba(255,193,7,0.08);
}
.need-help i {
    font-size: 32px;
    color: #ffc107;
}
.need-help h4 {
    font-size: 15px;
    color: #ffffff;
    margin-bottom: 3px;
}
.need-help p {
    font-size: 13px;
    color: rgba(255,255,255,0.5);
}
.need-help p strong {
    color: #ffc107;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 992px) {
    .track-order-container { padding: 0 20px; }
}
@media (max-width: 768px) {
    .track-order-section { padding: 30px 0; }
    .track-order-container { padding: 0 15px; }
    .track-header-title h1 { font-size: 24px; }
    .track-search-card { border-radius: 20px; padding: 12px; }
    .search-wrapper { flex-direction: column; }
    .search-btn { padding: 12px; }
    .timeline { flex-direction: column; gap: 10px; }
    .timeline-line { width: 3px; height: 25px; }
    .timeline-step { min-width: auto; }
    .summary-grid { grid-template-columns: 1fr; }
    .order-status-card { padding: 18px; }
    .need-help { flex-direction: column; text-align: center; }
}
@media (max-width: 480px) {
    .track-header-title h1 { font-size: 20px; }
    .search-input { padding: 12px 16px; font-size: 14px; }
    .status-header { flex-direction: column; text-align: center; }
    .order-info h3 { font-size: 18px; }
}
</style>

<?php include __DIR__ . '/../../includes/sidebar-icons.php'; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>