<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// ===== LOAD CONFIG =====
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

// =============================================
// CREATE TABLES IF NOT EXISTS
// =============================================
$conn->query("CREATE TABLE IF NOT EXISTS `orders` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `order_number` varchar(50) NOT NULL,
    `customer_name` varchar(100) NOT NULL,
    `customer_phone` varchar(50) NOT NULL,
    `customer_address` text NOT NULL,
    `district_id` int(11) DEFAULT NULL,
    `thana_id` int(11) DEFAULT NULL,
    `payment_method` varchar(50) DEFAULT 'Cash on Delivery',
    `payment_number` varchar(50) DEFAULT NULL,
    `transaction_id` varchar(100) DEFAULT NULL,
    `total_amount` decimal(10,2) DEFAULT 0.00,
    `delivery_charge` decimal(10,2) DEFAULT 0.00,
    `order_notes` text DEFAULT NULL,
    `status` varchar(50) DEFAULT 'pending',
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `order_number` (`order_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Add delivery_charge column if missing
$check_column = $conn->query("SHOW COLUMNS FROM orders LIKE 'delivery_charge'");
if($check_column && $check_column->num_rows == 0) {
    $conn->query("ALTER TABLE orders ADD COLUMN `delivery_charge` DECIMAL(10,2) DEFAULT 0.00 AFTER `total_amount`");
}

$conn->query("CREATE TABLE IF NOT EXISTS `order_items` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `order_id` int(11) NOT NULL,
    `product_id` int(11) NOT NULL,
    `product_name` varchar(255) NOT NULL,
    `product_image` varchar(255) DEFAULT NULL,
    `quantity` int(11) NOT NULL,
    `price` decimal(10,2) NOT NULL,
    `total` decimal(10,2) NOT NULL,
    `free_delivery` tinyint(1) DEFAULT 0,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$check_column2 = $conn->query("SHOW COLUMNS FROM order_items LIKE 'free_delivery'");
if($check_column2 && $check_column2->num_rows == 0) {
    $conn->query("ALTER TABLE order_items ADD COLUMN `free_delivery` TINYINT(1) DEFAULT 0");
}

$check_column3 = $conn->query("SHOW COLUMNS FROM products LIKE 'free_delivery'");
if($check_column3 && $check_column3->num_rows == 0) {
    $conn->query("ALTER TABLE products ADD COLUMN `free_delivery` TINYINT(1) DEFAULT 0");
}

// ===== FETCH PRODUCT FREE DELIVERY STATUSES =====
$free_delivery_products = [];
$free_delivery_query = $conn->query("SELECT id, free_delivery FROM products WHERE free_delivery = 1 AND status = 'active'");
if($free_delivery_query) {
    while($row = $free_delivery_query->fetch_assoc()) {
        $free_delivery_products[$row['id']] = true;
    }
}

// ===== FETCH DISTRICTS =====
$districts = [];
$district_query = $conn->query("SELECT * FROM districts WHERE status = 'active' ORDER BY order_position ASC, name ASC");
if($district_query) {
    while($row = $district_query->fetch_assoc()) {
        $districts[] = $row;
    }
}

// ===== GET PRODUCT IMAGES MAP =====
$product_image_map = [];
$img_query = $conn->query("SELECT product_id, image_path FROM product_images WHERE is_primary = 1");
if($img_query) {
    while($img = $img_query->fetch_assoc()) {
        $product_image_map[$img['product_id']] = basename($img['image_path']);
    }
}

// =============================================
// HANDLE FORM SUBMISSION
// =============================================
$error = '';
$success = '';
$order_number = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['fullname'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $district_id = intval($_POST['district_id'] ?? 0);
    $thana_id = intval($_POST['thana_id'] ?? 0);
    $payment_method = 'Cash on Delivery';
    $payment_number = '';
    $transaction_id = '';
    $notes = trim($_POST['notes'] ?? '');
    $cart_json = $_POST['cart_json'] ?? '';
    $cart = json_decode($cart_json, true);
    
    // ===== VALIDATION =====
    if(empty($fullname)) {
        $error = "পূর্ণ নাম প্রদান আবশ্যক।";
    } elseif(empty($phone)) {
        $error = "মোবাইল নাম্বার প্রদান আবশ্যক।";
    } elseif(!preg_match('/^01[3-9]\d{8}$/', $phone)) {
        $error = "বাংলাদেশের ১১ ডিজিটের একটি বৈধ মোবাইল নাম্বার দিন।";
    } elseif(empty($address)) {
        $error = "পূর্ণ ঠিকানা প্রদান আবশ্যক।";
    } elseif($district_id <= 0) {
        $error = "আপনার জেলা নির্বাচন করুন।";
    } elseif($thana_id <= 0) {
        $error = "আপনার থানা/উপজেলা নির্বাচন করুন।";
    } elseif(empty($cart) || !is_array($cart)) {
        $error = "আপনার কার্ট খালি।";
    }
    
    // ===== STOCK VALIDATION =====
    $stock_errors = [];
    if(empty($error)) {
        foreach($cart as $item) {
            $product_id = intval($item['id'] ?? 0);
            $requested_qty = intval($item['quantity'] ?? 1);
            $variation_id = intval($item['variationId'] ?? 0);
            
            if($product_id <= 0 || $requested_qty <= 0) continue;
            
            $p_stmt = $conn->prepare("SELECT id, name, stock FROM products WHERE id = ? AND status = 'active' LIMIT 1");
            $p_stmt->bind_param("i", $product_id);
            $p_stmt->execute();
            $product_row = $p_stmt->get_result()->fetch_assoc();
            $p_stmt->close();
            
            if(!$product_row) {
                $stock_errors[] = "পণ্য আর পাওয়া যাচ্ছে না: " . ($item['name'] ?? 'Product');
                continue;
            }
            
            $available_stock = (int)$product_row['stock'];
            
            if($variation_id > 0) {
                $v_stmt = $conn->prepare("SELECT stock FROM product_variations WHERE id = ? AND product_id = ? LIMIT 1");
                $v_stmt->bind_param("ii", $variation_id, $product_id);
                $v_stmt->execute();
                $var_row = $v_stmt->get_result()->fetch_assoc();
                $v_stmt->close();
                if($var_row) $available_stock = (int)$var_row['stock'];
            }
            
            if($available_stock < $requested_qty) {
                $stock_errors[] = $product_row['name'] . " — মাত্র " . $available_stock . " অবশিষ্ট (আপনি চেয়েছেন " . $requested_qty . ")";
            }
        }
        
        if(!empty($stock_errors)) {
            $error = "দুঃখিত! কিছু পণ্যের স্টক শেষ বা অপর্যাপ্ত:<br>• " . implode("<br>• ", $stock_errors);
        }
    }
    
    // =============================================
    // ===== PLACE ORDER =====
    // =============================================
    if(empty($error)) {
        // Calculate totals
        $subtotal = 0;
        $delivery_charge = 0;
        $has_free_delivery = false;
        
        foreach($cart as $item) {
            $item_total = ($item['price'] ?? 0) * ($item['quantity'] ?? 1);
            $subtotal += $item_total;
            if(isset($free_delivery_products[intval($item['id'])])) {
                $has_free_delivery = true;
            }
        }
        
        $dist_query = $conn->query("SELECT delivery_charge FROM districts WHERE id = $district_id");
        if($dist_query && $dist_query->num_rows > 0) {
            $dist_row = $dist_query->fetch_assoc();
            $delivery_charge = floatval($dist_row['delivery_charge'] ?? 60);
        } else {
            $delivery_charge = 60;
        }
        
        if($has_free_delivery || $subtotal > 5000) {
            $delivery_charge = 0;
        }
        
        $total_amount = $subtotal + $delivery_charge;
        
        // Generate order number
        $order_number = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
        
        // ===== BEGIN TRANSACTION =====
        $conn->begin_transaction();
        
        try {
            $stmt = $conn->prepare("INSERT INTO orders (
                order_number, customer_name, customer_phone, customer_address, 
                district_id, thana_id, payment_method, payment_number, transaction_id,
                total_amount, delivery_charge, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            
            $stmt->bind_param(
                "ssssiisssdd",
                $order_number, $fullname, $phone, $address,
                $district_id, $thana_id, $payment_method, $payment_number, $transaction_id,
                $total_amount, $delivery_charge
            );
            
            if(!$stmt->execute()) {
                throw new Exception("Failed to create order: " . $conn->error);
            }
            $order_id = $conn->insert_id;
            $stmt->close();
            
            // ===== INSERT ORDER ITEMS + UPDATE STOCK =====
            foreach($cart as $item) {
                $product_id = intval($item['id']);
                $product_name = $item['name'] ?? 'Product';
                $product_image = $item['image'] ?? '';
                $quantity = intval($item['quantity'] ?? 1);
                $price = floatval($item['price'] ?? 0);
                $item_total = $price * $quantity;
                $is_free = isset($free_delivery_products[$product_id]) ? 1 : 0;
                $variation_id = intval($item['variationId'] ?? 0);
                
                $item_stmt = $conn->prepare("INSERT INTO order_items (
                    order_id, product_id, product_name, product_image, 
                    quantity, price, total, free_delivery
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                
                $item_stmt->bind_param(
                    "iissiddi",
                    $order_id, $product_id, $product_name, $product_image,
                    $quantity, $price, $item_total, $is_free
                );
                
                if(!$item_stmt->execute()) {
                    throw new Exception("Failed to save order item: " . $product_name);
                }
                $item_stmt->close();
                
                // STOCK MINUS (Main Product)
                $update_stmt = $conn->prepare("UPDATE products 
                    SET stock = GREATEST(0, stock - ?) 
                    WHERE id = ?");
                $update_stmt->bind_param("ii", $quantity, $product_id);
                if(!$update_stmt->execute()) {
                    throw new Exception("Failed to update stock for: " . $product_name);
                }
                $update_stmt->close();
                
                // STOCK MINUS (Variation)
                if($variation_id > 0) {
                    $var_update = $conn->prepare("UPDATE product_variations 
                        SET stock = GREATEST(0, stock - ?) 
                        WHERE id = ? AND product_id = ?");
                    $var_update->bind_param("iii", $quantity, $variation_id, $product_id);
                    $var_update->execute();
                    $var_update->close();
                }
            }
            
            // ===== COMMIT =====
            $conn->commit();
            
            $_SESSION['last_order_number'] = $order_number;

            // ===== META CONVERSIONS API (server-side Purchase + Lead) =====
            $capi_event_id = 'purchase_' . $order_number;
            $_SESSION['meta_capi_event_id'] = $capi_event_id;
            $_SESSION['meta_capi_order'] = $order_number;
            try {
                if (function_exists('meta_capi_track_purchase')) {
                    meta_capi_track_purchase([
                        'event_id' => $capi_event_id,
                        'order_number' => $order_number,
                        'customer_name' => $fullname,
                        'customer_phone' => $phone,
                        'customer_address' => $address,
                        'total_amount' => $total_amount,
                        'currency' => 'BDT',
                        'items' => $cart,
                        'event_source_url' => $base_url . '/checkout',
                    ]);
                }
            } catch (Throwable $capi_ex) {
                // Never block order success on tracking errors
            }
            
            echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>অর্ডার প্রসেসিং...</title>";
            echo "<style>body{font-family:'Poppins',Arial,sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#f8f9fa;color:#333}";
            echo ".box{text-align:center;padding:40px}.spinner{width:50px;height:50px;border:4px solid #e0e0e0;border-top-color:#ffc107;border-radius:50%;animation:spin 1s linear infinite;margin:0 auto 20px}";
            echo "@keyframes spin{to{transform:rotate(360deg)}}h3{color:#1f0554;margin:0}</style></head><body>";
            echo "<div class='box'><div class='spinner'></div><h3>অর্ডার কনফার্মেশনে নিয়ে যাওয়া হচ্ছে...</h3></div>";
            echo "<script>";
            echo "try { localStorage.removeItem('cart'); } catch(e) {}";
            echo "try { sessionStorage.removeItem('cart'); } catch(e) {}";
            echo "window.location.replace('" . $base_url . "/order-confirmation?order=" . $order_number . "');";
            echo "</script>";
            echo "<noscript><meta http-equiv='refresh' content='0;url=" . $base_url . "/order-confirmation?order=" . $order_number . "'></noscript>";
            echo "</body></html>";
            exit;
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "অর্ডার ব্যর্থ: " . $e->getMessage();
        }
    }
}

// =============================================
// INCLUDE HEADER & NAVBAR
// =============================================
include __DIR__ . '/../../includes/header-middle.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">

<div class="checkout-section">
    <div class="checkout-container">
        <div class="checkout-left">
            <!-- Shipping Information -->
            <div class="checkout-form-card">
                <div class="form-card-header">
                    <i class="fas fa-map-marker-alt"></i> প্রেরণের ঠিকানা
                </div>
                <div class="form-card-body">
                    <?php if($error): ?>
                        <div class="error-message" style="background:#f8d7da;color:#721c24;padding:12px 15px;border-radius:10px;margin-bottom:15px;border-left:4px solid #dc3545;">
                            <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-row-2cols">
                        <div class="form-group" id="group-fullname">
                            <label>পূর্ণ নাম <span class="required">*</span></label>
                            <input type="text" id="fullname" class="form-control" placeholder="আপনার পূর্ণ নাম লিখুন">
                            <span class="error-text" id="error-fullname"></span>
                        </div>
                        
                        <div class="form-group" id="group-phone">
                            <label>মোবাইল নাম্বার <span class="required">*</span></label>
                            <input type="tel" id="phone" class="form-control" placeholder="০১XXXXXXXXX" maxlength="11">
                            <span class="error-text" id="error-phone"></span>
                            <small class="phone-hint">১১ ডিজিটের বাংলাদেশি মোবাইল নাম্বার (০১৭xxxxxxxx)</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group" id="group-district">
                            <label>জেলা <span class="required">*</span></label>
                            <select id="district_id" class="form-control" onchange="loadThanas()">
                                <option value="">জেলা নির্বাচন করুন</option>
                                <?php foreach($districts as $district): ?>
                                    <option value="<?php echo $district['id']; ?>" data-charge="<?php echo $district['delivery_charge']; ?>">
                                        <?php echo htmlspecialchars($district['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="error-text" id="error-district"></span>
                        </div>
                        <div class="form-group" id="group-thana">
                            <label>থানা / উপজেলা <span class="required">*</span></label>
                            <select id="thana_id" class="form-control">
                                <option value="">প্রথমে জেলা নির্বাচন করুন</option>
                            </select>
                            <span class="error-text" id="error-thana"></span>
                        </div>
                    </div>
                    
                    <div class="form-group" id="group-address">
                        <label>পূর্ণ ঠিকানা <span class="required">*</span></label>
                        <textarea id="address" class="form-control" rows="3" placeholder="আপনি যেখান থেকে পার্সেল গ্রহণ করবেন সে স্থানের বিস্তারিত ঠিকানা লিখুন"></textarea>
                        <span class="error-text" id="error-address"></span>
                    </div>
                </div>
            </div>

            <!-- Payment Method (Only COD) -->
            <div class="checkout-form-card">
                <div class="form-card-header">
                    <i class="fas fa-credit-card"></i> পেমেন্ট পদ্ধতি
                </div>
                <div class="form-card-body">
                    <div class="payment-methods-row">
                        <label class="payment-radio-simple">
                            <input type="radio" name="payment" value="Cash on Delivery" checked>
                            <span class="payment-radio-mark"></span>
                            <span class="payment-radio-text"><i class="fas fa-hand-holding-usd"></i> ক্যাশ অন ডেলিভারি (নগদে পরিশোধ)</span>
                        </label>
                    </div>
                    
                    <div id="paymentInfoContent" class="payment-info-simple">
                        <div class="payment-info-icon"><i class="fas fa-truck"></i></div>
                        <div class="payment-info-text">
                            <strong>ক্যাশ অন ডেলিভারি</strong>
                            <p>আপনার পণ্য হাতে পেয়ে নগদ টাকা দিয়ে পেমেন্ট করুন। আমাদের ডেলিভারি ম্যান আপনার দোরগোড়ায় পণ্য পৌঁছে দেবেন এবং টাকা গ্রহণ করবেন।</p>
                            <div class="payment-info-features">
                                <span><i class="fas fa-check-circle"></i> নিরাপদ ও বিশ্বস্ত</span>
                                <span><i class="fas fa-check-circle"></i> পণ্য দেখে টাকা দিন</span>
                                <span><i class="fas fa-check-circle"></i> অর্ডার ক্যান্সেল করতে হলে ডেলিভারি চার্জ পরিশোধ করতে হবে।</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="checkout-right">
            <div class="order-summary-panel">
                <div class="summary-header">
                    <i class="fas fa-shopping-bag"></i>
                    <h3>আপনার অর্ডার</h3>
                </div>
                <div class="cart-items-list" id="cartItemsList">
                    <div class="loader">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>কার্ট লোড হচ্ছে...</p>
                    </div>
                </div>
                <div class="summary-totals" id="summaryTotals"></div>
                
                <!-- Delivery Charge Info Box -->
                <div class="delivery-charge-info">
                    <div class="delivery-charge-header">
                        <i class="fas fa-truck"></i>
                        <span>ডেলিভারি চার্জ তথ্য</span>
                    </div>
                    <div class="delivery-charge-body">
                        <div class="delivery-charge-row">
                            <span class="dc-label"><i class="fas fa-map-pin"></i> ঢাকার মধ্যে</span>
                            <span class="dc-amount">৭০ টাকা</span>
                        </div>
                        <div class="delivery-charge-row">
                            <span class="dc-label"><i class="fas fa-map-marker-alt"></i> ঢাকার বাহিরে</span>
                            <span class="dc-amount">১০০ টাকা</span>
                        </div>
                        <div class="delivery-charge-note">
                            <i class="fas fa-info-circle"></i> আপনার জেলা নির্বাচন করলে ডেলিভারি চার্জ স্বয়ংক্রিয়ভাবে গণনা হবে
                        </div>
                    </div>
                </div>
                
                <!-- Hidden Form -->
                <form id="orderForm" method="POST" action="">
                    <input type="hidden" name="fullname" id="hf_fullname">
                    <input type="hidden" name="phone" id="hf_phone">
                    <input type="hidden" name="address" id="hf_address">
                    <input type="hidden" name="district_id" id="hf_district_id">
                    <input type="hidden" name="thana_id" id="hf_thana_id">
                    <input type="hidden" name="payment_method" id="hf_payment_method" value="Cash on Delivery">
                    <input type="hidden" name="cart_json" id="hf_cart_json">
                </form>
                
                <button type="button" class="confirm-order-btn" id="confirmOrderBtn">
                    <i class="fas fa-check-circle"></i> অর্ডার কনফর্ম করুন
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* ========== GLOBAL ========== */
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    font-family: 'Poppins', 'Segoe UI', sans-serif;
    background: #f8f9fa;
    overflow-x: hidden;
    width: 100%;
    min-height: 100vh;
}
.checkout-section {
    padding: 40px 0;
    background: #f8f9fa;
    min-height: calc(100vh - 200px);
}
.checkout-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
    width: 100%;
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 30px;
}
.checkout-left {
    display: flex;
    flex-direction: column;
    gap: 25px;
}
.checkout-form-card {
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}
.form-card-header {
    background: linear-gradient(135deg, #1f0554, #2a0a7a);
    color: #fff;
    padding: 14px 20px;
    font-size: 16px;
    font-weight: 600;
}
.form-card-header i {
    margin-right: 8px;
    color: #ffc107;
}
.form-card-body { padding: 20px; }

/* ========== FORM ========== */
.form-row-2cols, .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin-bottom: 5px;
}
.form-group { margin-bottom: 18px; }
.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #333;
    margin-bottom: 6px;
}
.required { color: #dc3545; }
.form-control {
    width: 100%;
    padding: 10px 12px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 14px;
    transition: all 0.3s ease;
    background: #fff;
    color: #333;
    font-family: inherit;
}
.form-control:focus {
    outline: none;
    border-color: #ffc107;
    box-shadow: 0 0 0 3px rgba(255,193,7,0.1);
}
.form-control.error {
    border-color: #dc3545;
    background-color: #fff8f8;
}
.form-control::placeholder { color: #aaa; }

/* ✅ DROPDOWN ARROW FIXED */
select.form-control {
    cursor: pointer;
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%23666' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    padding-right: 35px;
}

textarea.form-control { resize: vertical; }
.error-text {
    color: #dc3545;
    font-size: 10px;
    display: block;
    margin-top: 4px;
}
.phone-hint {
    display: block;
    font-size: 10px;
    color: #888;
    margin-top: 4px;
}

/* ========== PAYMENT ========== */
.payment-methods-row {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-bottom: 20px;
    align-items: center;
}
.payment-radio-simple {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}
.payment-radio-simple input { display: none; }
.payment-radio-mark {
    width: 18px;
    height: 18px;
    border: 2px solid #ccc;
    border-radius: 50%;
    position: relative;
    display: inline-block;
}
.payment-radio-simple input:checked + .payment-radio-mark { border-color: #ffc107; }
.payment-radio-simple input:checked + .payment-radio-mark::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 10px;
    height: 10px;
    background: #ffc107;
    border-radius: 50%;
}
.payment-radio-text {
    font-size: 14px;
    font-weight: 500;
    color: #333;
    display: flex;
    align-items: center;
    gap: 8px;
}
.payment-radio-text i { font-size: 14px; color: #ffc107; }
.payment-info-simple {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    padding: 18px 20px;
    border-radius: 12px;
    margin-bottom: 15px;
    display: flex;
    gap: 15px;
    align-items: flex-start;
    border-left: 4px solid #ffc107;
}
.payment-info-icon {
    font-size: 28px;
    color: #ffc107;
    flex-shrink: 0;
    margin-top: 2px;
}
.payment-info-text { flex: 1; }
.payment-info-text strong {
    font-size: 16px;
    color: #1f0554;
    display: block;
    margin-bottom: 4px;
}
.payment-info-text p {
    font-size: 13px;
    color: #555;
    margin-bottom: 8px;
    line-height: 1.5;
}
.payment-info-features {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 6px;
}
.payment-info-features span {
    font-size: 12px;
    color: #28a745;
    display: flex;
    align-items: center;
    gap: 5px;
}
.payment-info-features span i { font-size: 13px; }

/* ========== ORDER SUMMARY ========== */
.checkout-right {
    position: sticky;
    top: 20px;
    height: fit-content;
}
.order-summary-panel {
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}
.summary-header {
    background: linear-gradient(135deg, #1f0554, #2a0a7a);
    color: #fff;
    padding: 14px 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.summary-header i { font-size: 16px; color: #ffc107; }
.summary-header h3 { font-size: 15px; margin: 0; }
.cart-items-list {
    max-height: 400px;
    overflow-y: auto;
}
.cart-items-list::-webkit-scrollbar { width: 3px; }
.cart-items-list::-webkit-scrollbar-track { background: #f0f0f0; }
.cart-items-list::-webkit-scrollbar-thumb { background: #ffc107; border-radius: 10px; }
.loader { text-align: center; padding: 40px; color: #999; }
.loader i { font-size: 30px; margin-bottom: 10px; display: block; }
.cart-item-row {
    display: grid;
    grid-template-columns: 60px 1fr 90px 80px 30px;
    align-items: center;
    gap: 8px;
    padding: 12px;
    border-bottom: 1px solid #eee;
}
.cart-item-img {
    width: 50px;
    height: 50px;
    background: #f5f5f5;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    position: relative;
}
.cart-item-img img { width: 45px; height: 45px; object-fit: contain; }
.free-badge-checkout {
    position: absolute;
    bottom: -3px;
    right: -3px;
    background: #20c4c6;
    color: #fff;
    font-size: 8px;
    padding: 1px 6px;
    border-radius: 8px;
    font-weight: 600;
}
.cart-item-name {
    font-size: 12px;
    font-weight: 500;
    color: #333;
    line-height: 1.3;
    word-break: break-word;
}
.cart-item-name .variation-name { color: #e67e22; font-weight: 400; }
.cart-item-quantity-control {
    display: flex;
    align-items: center;
    gap: 6px;
    justify-content: center;
}
.qty-btn-mini {
    width: 24px;
    height: 24px;
    background: #f0f0f0;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: bold;
    transition: 0.2s;
}
.qty-btn-mini:hover { background: #ffc107; }
.cart-item-qty-num {
    font-size: 12px;
    font-weight: 600;
    min-width: 22px;
    text-align: center;
    color: #333;
}
.cart-item-price {
    text-align: right;
    font-size: 12px;
    font-weight: 600;
    color: #e67e22;
}
.cart-item-remove {
    text-align: center;
    cursor: pointer;
    color: #ff4444;
    font-size: 14px;
    transition: 0.2s;
}
.cart-item-remove:hover { color: #cc0000; }
.summary-totals {
    border-top: 1px solid #eee;
    padding: 12px 15px;
    background: #fafafa;
}
.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    font-size: 13px;
    color: #555;
}
.summary-row.delivery { color: #28a745; font-weight: 600; }
.summary-row.delivery.free-delivery { color: #20c4c6; }
.summary-row.delivery.select-district { color: #ff6b35; font-weight: 600; }
.summary-row.delivery.select-district .delivery-value { color: #ff6b35; font-weight: 700; }
.summary-row.total {
    margin-top: 8px;
    padding-top: 8px;
    border-top: 1px dashed #ddd;
    font-size: 16px;
    font-weight: 800;
    color: #e67e22;
}
.amount-in-words {
    margin-top: 10px;
    padding-top: 8px;
    border-top: 1px solid #eee;
    font-size: 10px;
    color: #666;
    text-align: center;
    font-style: italic;
}

/* ========== DELIVERY CHARGE INFO BOX ========== */
.delivery-charge-info {
    margin: 10px 15px 15px 15px;
    background: linear-gradient(135deg, #f0f7ff, #e8f4fd);
    border-radius: 14px;
    border: 1px solid #c5dff8;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}
.delivery-charge-header {
    background: linear-gradient(135deg, #1f0554, #2a0a7a);
    color: #fff;
    padding: 10px 16px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13px;
    font-weight: 600;
}
.delivery-charge-header i { color: #ffc107; font-size: 15px; }
.delivery-charge-body { padding: 12px 16px; }
.delivery-charge-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 6px 0;
    border-bottom: 1px dashed #e0eef9;
    font-size: 13px;
}
.delivery-charge-row:last-child { border-bottom: none; }
.delivery-charge-row .dc-label {
    color: #333;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 6px;
}
.delivery-charge-row .dc-label i { color: #ffc107; font-size: 13px; }
.delivery-charge-row .dc-amount { font-weight: 700; color: #1f0554; }
.delivery-charge-note {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid #dce8f5;
    font-size: 11px;
    color: #666;
    display: flex;
    align-items: flex-start;
    gap: 6px;
}
.delivery-charge-note i {
    color: #ffc107;
    font-size: 13px;
    margin-top: 1px;
}

/* ========== BUTTONS ========== */
.confirm-order-btn {
    width: 100%;
    background: linear-gradient(135deg, #28a745, #1e7e34);
    color: white;
    border: none;
    padding: 14px;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    font-family: inherit;
}
.confirm-order-btn:hover {
    background: linear-gradient(135deg, #1e7e34, #155d27);
    transform: translateY(-2px);
}
.confirm-order-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none !important;
}
.empty-cart-summary { text-align: center; padding: 50px 20px; }
.empty-cart-summary i {
    font-size: 60px;
    color: #ddd;
    margin-bottom: 15px;
    display: block;
}
.empty-cart-summary p { color: #999; margin-bottom: 20px; font-size: 14px; }
.continue-shopping-link {
    display: inline-block;
    background: #ffc107;
    color: #1f0554;
    padding: 10px 25px;
    border-radius: 40px;
    text-decoration: none;
    font-weight: 600;
    font-size: 13px;
    transition: 0.3s;
}
.continue-shopping-link:hover { background: #e6a800; transform: translateY(-2px); }

/* ========== RESPONSIVE ========== */
@media (max-width: 992px) {
    .checkout-container { grid-template-columns: 1fr; gap: 20px; padding: 0 20px; }
    .checkout-right { position: static; }
}
@media (max-width: 768px) {
    .checkout-section { padding: 20px 0; }
    .checkout-container { padding: 0 15px; }
    .form-row-2cols, .form-row { grid-template-columns: 1fr; gap: 0; }
    .payment-methods-row { flex-direction: column; align-items: flex-start; gap: 12px; }
    .cart-item-row { grid-template-columns: 50px 1fr 80px 70px 25px; gap: 6px; }
    .payment-info-simple { flex-direction: column; align-items: flex-start; }
    .payment-info-features { flex-direction: column; gap: 6px; }
    .delivery-charge-info { margin: 8px 10px 12px 10px; }
    .delivery-charge-row { font-size: 12px; padding: 5px 0; }
}
@media (max-width: 480px) {
    .cart-item-row { grid-template-columns: 45px 1fr 70px 60px 20px; gap: 5px; }
    .cart-item-img { width: 40px; height: 40px; }
}
</style>

<script>
const productImageMap = <?php echo json_encode($product_image_map); ?>;
const freeDeliveryProducts = <?php echo json_encode($free_delivery_products); ?>;
const baseUrl = '<?php echo $base_url; ?>';
const siteUrl = '<?php echo SITE_URL; ?>';

// ✅ ALL THANAS LOADED VIA PHP (No AJAX - 100% Working)
const allThanas = <?php 
    $all_thanas_json = [];
    $thana_query = $conn->query("SELECT id, name, district_id FROM thanas WHERE status = 'active' ORDER BY name ASC");
    if($thana_query) {
        while($th = $thana_query->fetch_assoc()) {
            $all_thanas_json[$th['district_id']][] = ['id' => (int)$th['id'], 'name' => $th['name']];
        }
    }
    echo json_encode($all_thanas_json);
?>;

function formatPrice(amount) {
    return '৳' + amount.toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}

function numberToWords(amount) {
    let num = Math.floor(amount);
    let taka = num;
    let poisha = Math.round((amount - num) * 100);
    
    const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine'];
    const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    const teens = ['Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    
    function convertToWords(n) {
        if (n === 0) return '';
        if (n < 10) return ones[n];
        if (n < 20) return teens[n - 10];
        if (n < 100) {
            let t = Math.floor(n / 10);
            let o = n % 10;
            return tens[t] + (o > 0 ? ' ' + ones[o] : '');
        }
        if (n < 1000) {
            let h = Math.floor(n / 100);
            let rest = n % 100;
            return ones[h] + ' Hundred' + (rest > 0 ? ' ' + convertToWords(rest) : '');
        }
        if (n < 100000) {
            let th = Math.floor(n / 1000);
            let rest = n % 1000;
            return convertToWords(th) + ' Thousand' + (rest > 0 ? ' ' + convertToWords(rest) : '');
        }
        if (n < 10000000) {
            let l = Math.floor(n / 100000);
            let rest = n % 100000;
            return convertToWords(l) + ' Lakh' + (rest > 0 ? ' ' + convertToWords(rest) : '');
        }
        let c = Math.floor(n / 10000000);
        let rest = n % 10000000;
        return convertToWords(c) + ' Crore' + (rest > 0 ? ' ' + convertToWords(rest) : '');
    }
    
    let takaWord = taka === 0 ? 'Zero' : convertToWords(taka);
    let result = takaWord + ' Taka';
    if (poisha > 0) {
        let poishaWord = convertToWords(poisha);
        result += ' and ' + poishaWord + ' Poisha';
    }
    return result;
}

function getProductImageUrl(productId, cartImage) {
    if(cartImage && cartImage !== '') {
        let imageName = cartImage.split('/').pop();
        return '/uploads/products/' + imageName;
    }
    if(productImageMap[productId]) {
        return '/uploads/products/' + productImageMap[productId];
    }
    return '/assets/images/no-image.png';
}

function isProductFreeDelivery(productId) {
    return freeDeliveryProducts[productId] === true;
}

// ✅ 100% WORKING - PHP THEKE LOAD KORA
function loadThanas() {
    let districtId = document.getElementById('district_id').value;
    let thanaSelect = document.getElementById('thana_id');
    
    if(!districtId) {
        thanaSelect.innerHTML = '<option value="">প্রথমে জেলা নির্বাচন করুন</option>';
        loadOrderSummary();
        return;
    }
    
    if(allThanas[districtId] && allThanas[districtId].length > 0) {
        thanaSelect.innerHTML = '<option value="">থানা / উপজেলা নির্বাচন করুন</option>';
        allThanas[districtId].forEach(thana => {
            let option = document.createElement('option');
            option.value = thana.id;
            option.textContent = thana.name;
            thanaSelect.appendChild(option);
        });
    } else {
        thanaSelect.innerHTML = '<option value="">কোন থানা পাওয়া যায়নি</option>';
    }
    
    loadOrderSummary();
    clearError('thana');
}

function getDeliveryCharge() {
    let districtSelect = document.getElementById('district_id');
    let selectedOption = districtSelect.options[districtSelect.selectedIndex];
    if(selectedOption && selectedOption.value) {
        let charge = selectedOption.getAttribute('data-charge');
        return charge ? parseFloat(charge) : 0;
    }
    return 0;
}

function loadOrderSummary() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let container = document.getElementById('cartItemsList');
    let totalsContainer = document.getElementById('summaryTotals');
    
    if(!cart.length) {
        container.innerHTML = '<div class="empty-cart-summary"><i class="fas fa-shopping-cart"></i><p>আপনার কার্ট খালি</p><a href="' + baseUrl + '/" class="continue-shopping-link">শপিং চালিয়ে যান</a></div>';
        totalsContainer.innerHTML = '';
        return;
    }
    
    let subtotal = 0;
    let hasFreeDelivery = false;
    let itemsHtml = '';
    
    for(let item of cart) {
        let productPrice = item.price || 0;
        let productName = item.name || 'Product';
        let itemTotal = productPrice * item.quantity;
        subtotal += itemTotal;
        
        let isFree = isProductFreeDelivery(parseInt(item.id));
        if(isFree) hasFreeDelivery = true;
        
        let imgSrc = getProductImageUrl(item.id, item.image);
        let freeBadge = isFree ? `<span class="free-badge-checkout"><i class="fas fa-truck"></i> ফ্রি</span>` : '';
        let variationDisplay = item.selectedColor ? ` <span class="variation-name">(${item.selectedColor})</span>` : '';
        
        itemsHtml += `
            <div class="cart-item-row">
                <div class="cart-item-img">
                    <img src="${imgSrc}" onerror="this.src='/assets/images/no-image.png'" alt="${productName}">
                    ${freeBadge}
                </div>
                <div class="cart-item-name">${productName.substring(0, 30)}${variationDisplay}</div>
                <div class="cart-item-quantity-control">
                    <button class="qty-btn-mini" onclick="updateQuantityInCart(${item.id}, -1)">-</button>
                    <span class="cart-item-qty-num">${item.quantity}</span>
                    <button class="qty-btn-mini" onclick="updateQuantityInCart(${item.id}, 1)">+</button>
                </div>
                <div class="cart-item-price">${formatPrice(itemTotal)}</div>
                <div class="cart-item-remove" onclick="removeFromCart(${item.id})"><i class="fas fa-trash-alt"></i></div>
            </div>
        `;
    }
    
    let districtSelect = document.getElementById('district_id');
    let selectedDistrictId = parseInt(districtSelect.value);
    let selectedDistrictCharge = 0;
    
    if(selectedDistrictId > 0) {
        let selectedOption = districtSelect.options[districtSelect.selectedIndex];
        selectedDistrictCharge = parseFloat(selectedOption.getAttribute('data-charge')) || 0;
    }
    
    let deliveryCharge = 0;
    let deliveryDisplay = 'জেলা নির্বাচন করুন';
    let deliveryClass = 'select-district';
    let freeDeliveryNote = '';
    
    if(selectedDistrictId > 0) {
        if(hasFreeDelivery) {
            deliveryCharge = 0;
            deliveryDisplay = 'ফ্রি';
            deliveryClass = 'free-delivery';
            freeDeliveryNote = '<div style="font-size:10px;color:#20c4c6;text-align:center;margin-top:4px;"><i class="fas fa-gift"></i> নির্বাচিত পণ্যের জন্য ডেলিভারি ফ্রি</div>';
        } else {
            deliveryCharge = selectedDistrictCharge > 0 ? selectedDistrictCharge : 60;
            if(subtotal > 5000) deliveryCharge = 0;
            deliveryDisplay = deliveryCharge > 0 ? formatPrice(deliveryCharge) : 'ফ্রি';
            deliveryClass = deliveryCharge > 0 ? '' : 'free-delivery';
        }
    }
    
    let total = subtotal + deliveryCharge;
    let totalInWords = numberToWords(total);
    
    container.innerHTML = itemsHtml + (freeDeliveryNote ? `<div style="padding:5px 12px;background:#f0fcfc;border-bottom:1px solid #20c4c6;">${freeDeliveryNote}</div>` : '');
    
    totalsContainer.innerHTML = `
        <div class="summary-row"><span>সাবটোটাল:</span><span>${formatPrice(subtotal)}</span></div>
        <div class="summary-row delivery ${deliveryClass}">
            <span>ডেলিভারি চার্জ:</span>
            <span class="delivery-value">${deliveryDisplay}</span>
        </div>
        <div class="summary-row total"><span>মোট:</span><span>${formatPrice(total)}</span></div>
        <div class="amount-in-words"><i class="fas fa-language"></i> ${totalInWords}</div>
    `;
}

function updateQuantityInCart(productId, change) {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let itemIndex = cart.findIndex(item => item.id == productId);
    
    if(itemIndex !== -1) {
        let newQty = cart[itemIndex].quantity + change;
        if(newQty <= 0) {
            cart.splice(itemIndex, 1);
        } else {
            cart[itemIndex].quantity = newQty;
        }
        localStorage.setItem('cart', JSON.stringify(cart));
        loadOrderSummary();
        updateCartCount();
    }
}

function removeFromCart(productId) {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    cart = cart.filter(item => item.id != productId);
    localStorage.setItem('cart', JSON.stringify(cart));
    loadOrderSummary();
    updateCartCount();
}

function updateCartCount() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let total = cart.reduce((sum, item) => sum + item.quantity, 0);
    document.querySelectorAll('.cart-count').forEach(el => { 
        if(el) {
            el.innerText = total; 
            el.style.display = total === 0 ? 'none' : 'flex';
        }
    });
}

function showError(fieldId, message) {
    let group = document.getElementById('group-' + fieldId);
    if(group) {
        let input = group.querySelector('.form-control');
        let errorSpan = document.getElementById('error-' + fieldId);
        if(input) input.classList.add('error');
        if(errorSpan) errorSpan.innerHTML = message;
    }
}

function clearError(fieldId) {
    let group = document.getElementById('group-' + fieldId);
    if(group) {
        let input = group.querySelector('.form-control');
        let errorSpan = document.getElementById('error-' + fieldId);
        if(input) input.classList.remove('error');
        if(errorSpan) errorSpan.innerHTML = '';
    }
}

function clearAllErrors() {
    ['fullname', 'phone', 'address', 'district', 'thana'].forEach(f => clearError(f));
}

function validateForm() {
    let isValid = true;
    clearAllErrors();
    
    let fullname = document.getElementById('fullname').value.trim();
    let phone = document.getElementById('phone').value.trim();
    let address = document.getElementById('address').value.trim();
    let districtId = document.getElementById('district_id').value;
    let thanaId = document.getElementById('thana_id').value;
    
    if(!fullname) {
        showError('fullname', 'পূর্ণ নাম প্রদান আবশ্যক');
        document.getElementById('fullname').focus();
        isValid = false;
    } else if(!phone) {
        showError('phone', 'মোবাইল নাম্বার প্রদান আবশ্যক');
        document.getElementById('phone').focus();
        isValid = false;
    } else if(!/^01[3-9]\d{8}$/.test(phone)) {
        showError('phone', 'বাংলাদেশের ১১ ডিজিটের একটি বৈধ মোবাইল নাম্বার দিন');
        document.getElementById('phone').focus();
        isValid = false;
    } else if(!address) {
        showError('address', 'পূর্ণ ঠিকানা প্রদান আবশ্যক');
        document.getElementById('address').focus();
        isValid = false;
    } else if(!districtId) {
        showError('district', 'আপনার জেলা নির্বাচন করুন');
        document.getElementById('district_id').focus();
        isValid = false;
    } else if(!thanaId) {
        showError('thana', 'আপনার থানা/উপজেলা নির্বাচন করুন');
        document.getElementById('thana_id').focus();
        isValid = false;
    }
    
    return isValid;
}

// ===== SUBMIT ORDER =====
document.getElementById('confirmOrderBtn').addEventListener('click', function(e) {
    e.preventDefault();
    
    var btn = this;
    if(btn.disabled) return;
    
    if(!validateForm()) return;
    
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    if(cart.length === 0) {
        alert('আপনার কার্ট খালি');
        window.location.href = baseUrl + '/';
        return;
    }
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> প্রসেসিং...';

    var customerName = document.getElementById('fullname').value.trim();
    var customerPhone = document.getElementById('phone').value.trim();
    
    document.getElementById('hf_fullname').value = customerName;
    document.getElementById('hf_phone').value = customerPhone;
    document.getElementById('hf_address').value = document.getElementById('address').value.trim();
    document.getElementById('hf_district_id').value = document.getElementById('district_id').value;
    document.getElementById('hf_thana_id').value = document.getElementById('thana_id').value;
    document.getElementById('hf_payment_method').value = 'Cash on Delivery';
    document.getElementById('hf_cart_json').value = JSON.stringify(cart);

    // Meta Ads: remember customer for Advanced Matching + AddPaymentInfo (COD selected)
    try {
        if (window.TechPinikMeta) {
            window.TechPinikMeta.rememberCustomer({ name: customerName, phone: customerPhone });
            var payPayload = window.TechPinikMeta.contentPayload(cart);
            window.TechPinikMeta.track('AddPaymentInfo', payPayload);
        }
    } catch (metaErr) {}
    
    document.getElementById('orderForm').submit();
});

document.addEventListener('DOMContentLoaded', function() {
    loadOrderSummary();
    updateCartCount();
    
    ['fullname', 'phone', 'address'].forEach(id => {
        let el = document.getElementById(id);
        if(el) el.addEventListener('input', () => clearError(id));
    });
    
    let districtSelect = document.getElementById('district_id');
    if(districtSelect) {
        districtSelect.addEventListener('change', function() {
            clearError('district');
            loadOrderSummary();
        });
    }
    
    let thanaSelect = document.getElementById('thana_id');
    if(thanaSelect) {
        thanaSelect.addEventListener('change', () => clearError('thana'));
    }
    
    let phoneInput = document.getElementById('phone');
    if(phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11);
        });
    }
});
</script>

<?php include __DIR__ . '/../../includes/sidebar-icons.php'; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>