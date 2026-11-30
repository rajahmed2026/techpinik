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

// ========== FETCH PRODUCT FREE DELIVERY STATUSES ==========
$free_delivery_products = [];
$free_delivery_query = $conn->query("SELECT id, free_delivery FROM products WHERE free_delivery = 1 AND status = 'active'");
if($free_delivery_query) {
    while($row = $free_delivery_query->fetch_assoc()) {
        $free_delivery_products[$row['id']] = true;
    }
}

// প্রোডাক্টের ইমেজ ডাটা প্রিলোড করুন
$product_images_map = [];
$img_query = $conn->query("SELECT product_id, image_path FROM product_images WHERE is_primary = 1");
if($img_query) {
    while($img = $img_query->fetch_assoc()) {
        $product_images_map[$img['product_id']] = basename($img['image_path']);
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

<!-- Cart Section -->
<div class="cart-section">
    <div class="cart-container">
        <div class="cart-header-title">
            <h1><i class="fas fa-shopping-cart"></i> Your Cart</h1>
            <p>Review and manage your items before checkout</p>
        </div>
        
        <div class="cart-wrapper" id="cartWrapper">
            <div class="cart-loading">
                <i class="fas fa-spinner fa-spin"></i> Loading cart...
            </div>
        </div>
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

.cart-section {
    padding: 40px 0;
    min-height: calc(100vh - 200px);
}
.cart-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
    width: 100%;
}
.cart-header-title {
    margin-bottom: 30px;
}
.cart-header-title h1 {
    font-size: 28px;
    font-weight: 700;
    color: #ffffff;
    margin-bottom: 8px;
}
.cart-header-title h1 i {
    color: #ffc107;
    margin-right: 10px;
}
.cart-header-title p {
    color: rgba(255,255,255,0.5);
    font-size: 14px;
}
.cart-wrapper {
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 30px;
}
.cart-loading {
    text-align: center;
    padding: 60px;
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(10px);
    border-radius: 16px;
    color: rgba(255,255,255,0.5);
    border: 1px solid rgba(255,255,255,0.08);
}
.cart-loading i {
    font-size: 40px;
    margin-bottom: 15px;
    display: block;
}
.cart-items-panel {
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    overflow: hidden;
    border: 1px solid rgba(255,255,255,0.08);
}

/* ===== HEADER - ডেস্কটপ ===== */
.cart-header-row {
    display: grid;
    grid-template-columns: 40px 50px 1fr 120px 110px 100px 35px;
    background: linear-gradient(135deg, rgba(31,5,84,0.8), rgba(42,10,122,0.8));
    color: #fff;
    padding: 12px 15px;
    font-size: 12px;
    font-weight: 600;
    backdrop-filter: blur(10px);
    text-align: left;
    align-items: center;
    gap: 5px;
}
.cart-header-serial { text-align: center; }
.cart-header-image { text-align: center; }
.cart-header-product { text-align: left; }
.cart-header-price { text-align: center; }
.cart-header-quantity { text-align: center; }
.cart-header-total { text-align: center; }
.cart-header-remove { text-align: center; }

/* ===== ITEM ROW - ডেস্কটপ ===== */
.cart-item-row {
    display: grid;
    grid-template-columns: 40px 50px 1fr 120px 110px 100px 35px;
    align-items: center;
    padding: 10px 15px;
    border-bottom: 1px solid rgba(255,255,255,0.06);
    transition: all 0.3s ease;
    gap: 5px;
}
.cart-item-row:hover {
    background: rgba(255,255,255,0.04);
}

.cart-item-serial {
    text-align: center;
    font-weight: 700;
    color: #ffc107;
    font-size: 12px;
}

.cart-product-img {
    width: 40px;
    height: 40px;
    background: #ffffff;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    position: relative;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    margin: 0 auto;
}
.cart-product-img img {
    max-width: 34px;
    max-height: 34px;
    object-fit: contain;
}
.free-delivery-badge-cart {
    position: absolute;
    bottom: -4px;
    right: -4px;
    background: #20c4c6;
    color: #fff;
    font-size: 7px;
    padding: 1px 6px;
    border-radius: 10px;
    font-weight: 600;
    white-space: nowrap;
}

.cart-product-details {
    text-align: left;
    padding-left: 5px;
}
.cart-product-name {
    font-size: 13px;
    font-weight: 600;
    color: #ffffff;
    line-height: 1.3;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.cart-product-name .variation-name {
    color: #ffc107;
    font-weight: 500;
    font-size: 11px;
}
.cart-product-meta {
    font-size: 10px;
    color: rgba(255,255,255,0.35);
}
.cart-product-meta .free-delivery-text {
    color: #20c4c6;
    font-weight: 600;
}

.cart-item-price {
    text-align: center;
    font-size: 13px;
    font-weight: 600;
    color: #ffc107;
    white-space: nowrap;
}
.cart-item-quantity {
    text-align: center;
}
.quantity-control {
    display: inline-flex;
    align-items: center;
    background: rgba(255,255,255,0.08);
    border-radius: 30px;
    overflow: hidden;
    border: 1px solid rgba(255,255,255,0.1);
}
.qty-btn-cart {
    width: 28px;
    height: 28px;
    background: transparent;
    border: none;
    cursor: pointer;
    font-size: 14px;
    font-weight: bold;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    color: rgba(255,255,255,0.8);
}
.qty-btn-cart:hover {
    background: rgba(255,193,7,0.2);
    color: #ffc107;
}
.qty-input-cart {
    width: 35px;
    text-align: center;
    border: none;
    outline: none;
    font-size: 13px;
    font-weight: 500;
    padding: 4px 0;
    background: transparent;
    color: #ffffff;
}

.cart-item-total {
    text-align: center;
    font-size: 14px;
    font-weight: 700;
    color: #ffc107;
    white-space: nowrap;
}

.cart-item-remove {
    text-align: center;
    cursor: pointer;
    font-size: 14px;
    color: rgba(255,255,255,0.25);
    transition: all 0.2s;
}
.cart-item-remove:hover {
    color: #ff4444;
    transform: scale(1.1);
}

.cart-summary-panel {
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 25px;
    border: 1px solid rgba(255,255,255,0.08);
    height: fit-content;
    position: sticky;
    top: 100px;
}
.summary-title {
    font-size: 20px;
    font-weight: 700;
    color: #ffffff;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 2px solid #ffc107;
    display: inline-block;
}
.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 12px;
    font-size: 14px;
    color: rgba(255,255,255,0.7);
    padding: 8px 0;
}
.summary-row.subtotal {
    border-bottom: 1px dashed rgba(255,255,255,0.1);
}
.summary-row.shipping {
    border-bottom: 1px dashed rgba(255,255,255,0.1);
}
.summary-row.shipping.free-shipping {
    color: #20c4c6;
    font-weight: 600;
}
.summary-row.total {
    margin-top: 10px;
    padding-top: 15px;
    border-top: 2px solid rgba(255,255,255,0.1);
    font-size: 18px;
    font-weight: 800;
    color: #ffc107;
}
.shipping-note {
    font-size: 11px;
    color: rgba(255,255,255,0.4);
    text-align: center;
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid rgba(255,255,255,0.06);
}
.shipping-note.free-shipping-note {
    color: #20c4c6;
    font-weight: 600;
}
.checkout-btn {
    width: 100%;
    background: linear-gradient(135deg, #ffc107, #f0a500);
    color: #1f0554;
    border: none;
    padding: 15px;
    border-radius: 50px;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    margin-top: 20px;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}
.checkout-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(255,193,7,0.3);
}
.continue-shopping {
    display: block;
    text-align: center;
    margin-top: 15px;
    color: rgba(255,255,255,0.4);
    text-decoration: none;
    font-size: 13px;
    transition: 0.3s;
}
.continue-shopping:hover {
    color: #ffc107;
}

/* ===== EMPTY CART - COMPARE পেইজের মতো স্টাইল ===== */
.empty-cart {
    text-align: center;
    padding: 60px 20px;
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    border: 1px solid rgba(255,255,255,0.08);
    max-width: 500px;
    margin: 0 auto;
}
.empty-cart i {
    font-size: 80px;
    color: rgba(255,255,255,0.15);
    margin-bottom: 20px;
    display: block;
}
.empty-cart h3 {
    font-size: 24px;
    color: #ffffff;
    margin-bottom: 10px;
}
.empty-cart p {
    color: rgba(255,255,255,0.5);
    margin-bottom: 30px;
    line-height: 1.6;
}

/* ===== START SHOPPING BUTTON - PERFECT ALIGNMENT ===== */
.shop-now-btn-sm {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    background: linear-gradient(135deg, #00CEE5, #4B20DE);
    color: #ffffff;
    padding: 12px 32px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    font-size: 15px;
    letter-spacing: 0.5px;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    border: 2px solid rgba(255, 255, 255, 0.1);
    cursor: pointer;
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0, 206, 229, 0.3);
    min-width: 180px;
    min-height: 50px;
    animation: pulse-glow 2s ease-in-out infinite;
    vertical-align: middle;
    line-height: 1;
}

/* Icon Styling - PERFECT CENTER */
.shop-now-btn-sm i {
    font-size: 18px;
    transition: all 0.4s ease;
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    vertical-align: middle;
    line-height: 1;
    margin: 0;
    padding: 0;
}

/* Text Styling - PERFECT CENTER */
.shop-now-btn-sm span {
    display: inline-flex;
    align-items: center;
    line-height: 1;
    padding: 0;
    margin: 0;
    white-space: nowrap;
    vertical-align: middle;
}

/* Shine Effect */
.shop-now-btn-sm::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.6s ease;
    pointer-events: none;
}

.shop-now-btn-sm:hover::before {
    left: 100%;
}

/* Hover State */
.shop-now-btn-sm:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 8px 30px rgba(0, 206, 229, 0.5);
    background: linear-gradient(135deg, #4B20DE, #00CEE5);
    border-color: rgba(255, 255, 255, 0.3);
    animation: none;
}

/* Hover Icon Animation */
.shop-now-btn-sm:hover i {
    transform: translateX(-4px) scale(1.1);
    color: #ffc107;
}

/* Active State */
.shop-now-btn-sm:active {
    transform: scale(0.95);
}

/* Ripple Effect */
.shop-now-btn-sm::after {
    content: '';
    position: absolute;
    width: 100%;
    height: 100%;
    top: 0;
    left: 0;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 60%);
    opacity: 0;
    transition: opacity 0.3s ease;
    pointer-events: none;
}

.shop-now-btn-sm:hover::after {
    opacity: 1;
}

/* Pulse Animation */
@keyframes pulse-glow {
    0% {
        box-shadow: 0 4px 15px rgba(0, 206, 229, 0.3);
    }
    50% {
        box-shadow: 0 4px 25px rgba(0, 206, 229, 0.6);
    }
    100% {
        box-shadow: 0 4px 15px rgba(0, 206, 229, 0.3);
    }
}

#cartWrapper:has(.empty-cart) {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 400px;
}

.notification {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: rgba(0,206,229,0.95);
    color: #fff;
    padding: 12px 20px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 10px;
    z-index: 9999;
    transform: translateX(400px);
    transition: transform 0.3s ease;
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    font-size: 14px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.1);
}
.notification.show { transform: translateX(0); }
.notification-success { background: rgba(40,167,69,0.95); }
.notification-warning { background: rgba(255,193,7,0.95); color: #1f0554; }
.notification-info { background: rgba(23,162,184,0.95); }

/* ================================================================ */
/* ===== MOBILE VIEW - সুন্দর লাইন বাই লাইন ===== */
/* ================================================================ */
@media (max-width: 768px) {
    .cart-section { padding: 30px 0; }
    .cart-container { padding: 0 15px; }
    .cart-header-title h1 { font-size: 24px; }
    
    /* হেডার লুকান */
    .cart-header-row { display: none; }
    
    /* প্রতিটি আইটেম কার্ড আকারে */
    .cart-item-row {
        display: block;
        padding: 14px 16px;
        border-radius: 14px;
        margin-bottom: 12px;
        border: 1px solid rgba(255,255,255,0.08);
        background: rgba(255,255,255,0.04);
        backdrop-filter: blur(4px);
    }
    
    .cart-item-serial { 
        display: none; 
    }
    
    /* ===== টপ সেকশন: ইমেজ + নাম + রিমুভ ===== */
    .cart-item-top {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 10px;
        padding-bottom: 10px;
        border-bottom: 1px solid rgba(255,255,255,0.06);
    }
    
    .cart-product-img {
        width: 50px;
        height: 50px;
        margin: 0;
        flex-shrink: 0;
    }
    .cart-product-img img {
        max-width: 42px;
        max-height: 42px;
    }
    
    .cart-product-details {
        flex: 1;
        padding-left: 0;
        min-width: 0;
    }
    .cart-product-name {
        font-size: 13px;
        font-weight: 600;
        color: #ffffff;
        white-space: normal;
        line-height: 1.3;
        overflow: visible;
        text-overflow: clip;
    }
    .cart-product-name .variation-name {
        font-size: 11px;
    }
    .cart-product-meta {
        font-size: 10px;
        color: rgba(255,255,255,0.4);
        margin-top: 2px;
    }
    .cart-product-meta .free-delivery-text {
        color: #20c4c6;
        font-weight: 600;
    }
    
    .cart-item-remove {
        flex-shrink: 0;
        font-size: 16px;
        color: rgba(255,255,255,0.25);
        padding: 6px 8px;
        background: rgba(255,255,255,0.04);
        border-radius: 30px;
        transition: all 0.2s;
    }
    .cart-item-remove:hover {
        color: #ff4444;
        background: rgba(255,68,68,0.1);
        transform: scale(1.05);
    }
    
    /* ===== বটম সেকশন: প্রাইস + কোয়ান্টিটি + টোটাল ===== */
    .cart-item-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        padding-top: 6px;
    }
    
    .cart-item-price {
        font-size: 14px;
        font-weight: 600;
        color: #ffc107;
        text-align: left;
        white-space: nowrap;
        flex: 1;
        min-width: 80px;
    }
    
    .cart-item-quantity {
        text-align: center;
    }
    .quantity-control {
        background: rgba(255,255,255,0.06);
        border-radius: 30px;
        border: 1px solid rgba(255,255,255,0.08);
    }
    .qty-btn-cart {
        width: 30px;
        height: 30px;
        font-size: 15px;
        color: rgba(255,255,255,0.7);
    }
    .qty-btn-cart:hover {
        background: rgba(255,193,7,0.15);
        color: #ffc107;
    }
    .qty-input-cart {
        width: 38px;
        font-size: 14px;
        color: #ffffff;
    }
    
    .cart-item-total {
        font-size: 15px;
        font-weight: 700;
        color: #ffc107;
        text-align: right;
        white-space: nowrap;
        flex: 1;
        min-width: 80px;
    }
    
    /* ===== ফ্রি ডেলিভারি ব্যাজ ===== */
    .free-delivery-badge-cart {
        bottom: -4px;
        right: -4px;
        font-size: 7px;
        padding: 1px 6px;
    }
    
    /* Empty cart */
    .empty-cart { padding: 40px 15px; max-width: 90%; }
    .empty-cart h3 { font-size: 20px; }
    .empty-cart i { font-size: 60px; }
    .shop-now-btn-sm {
        padding: 10px 24px;
        font-size: 14px;
        min-width: 160px;
        min-height: 44px;
        gap: 8px;
    }
    .shop-now-btn-sm i {
        font-size: 16px;
    }
}

/* ===== খুব ছোট স্ক্রিনের জন্য ===== */
@media (max-width: 480px) {
    .cart-item-top { gap: 10px; }
    .cart-product-img { width: 44px; height: 44px; }
    .cart-product-img img { max-width: 36px; max-height: 36px; }
    .cart-product-name { font-size: 12px; }
    .cart-item-price { font-size: 13px; min-width: 65px; }
    .cart-item-total { font-size: 14px; min-width: 65px; }
    .qty-btn-cart { width: 26px; height: 26px; font-size: 13px; }
    .qty-input-cart { width: 32px; font-size: 12px; }
    .cart-item-remove { font-size: 14px; padding: 4px 6px; }
    .cart-item-bottom { gap: 6px; }
    .empty-cart { padding: 30px 15px; }
    .empty-cart h3 { font-size: 18px; }
    .empty-cart i { font-size: 50px; }
    .shop-now-btn-sm {
        padding: 8px 18px;
        font-size: 13px;
        min-width: 140px;
        min-height: 40px;
        gap: 6px;
        border-radius: 40px;
    }
    .shop-now-btn-sm i {
        font-size: 14px;
    }
    .shop-now-btn-sm:hover i {
        transform: translateX(-3px) scale(1.05);
    }
}

/* ================================================================ */
/* ===== ডেস্কটপ রেসপন্সিভ ===== */
/* ================================================================ */
@media (max-width: 1200px) {
    .cart-container { padding: 0 30px; }
    .cart-item-row {
        grid-template-columns: 30px 40px 1fr 100px 90px 80px 30px;
        padding: 8px 12px;
    }
    .cart-header-row {
        grid-template-columns: 30px 40px 1fr 100px 90px 80px 30px;
        padding: 10px 12px;
        font-size: 11px;
    }
}
@media (max-width: 992px) {
    .cart-wrapper { grid-template-columns: 1fr; gap: 25px; }
    .cart-summary-panel { position: static; max-width: 500px; margin: 0 auto; }
}
</style>

<script>
// ইমেজ ম্যাপ - PHP থেকে প্রিলোড করা
const productImageMap = <?php echo json_encode($product_images_map); ?>;
const freeDeliveryProducts = <?php echo json_encode($free_delivery_products); ?>;
const SITE_URL = '<?php echo $base_url; ?>/';

function getProductImage(productId) {
    if(productImageMap[productId]) {
        return SITE_URL + 'uploads/products/' + productImageMap[productId];
    }
    return SITE_URL + 'assets/images/no-image.png';
}

function isProductFreeDelivery(productId) {
    return freeDeliveryProducts[productId] === true;
}

function formatPrice(amount) {
    return 'Tk. ' + parseFloat(amount).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}

function loadCart() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let wrapper = document.getElementById('cartWrapper');
    
    if(cart.length === 0) {
        wrapper.innerHTML = `
            <div style="display: flex; justify-content: center; align-items: center; min-height: 400px; width: 100%;">
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Your cart is empty</h3>
                    <p>Looks like you haven't added any items to your cart yet.</p>
                    <a href="<?php echo $base_url; ?>/" class="shop-now-btn-sm">
                        <i class="fas fa-arrow-left"></i>
                        <span>Start Shopping</span>
                    </a>
                </div>
            </div>
        `;
        return;
    }
    
    let subtotal = 0;
    let hasFreeDeliveryProduct = false;
    let itemsHtml = `
        <div class="cart-items-panel">
            <div class="cart-header-row">
                <div class="cart-header-serial">#</div>
                <div class="cart-header-image">Img</div>
                <div class="cart-header-product">Product</div>
                <div class="cart-header-price">Price</div>
                <div class="cart-header-quantity">Qty</div>
                <div class="cart-header-total">Total</div>
                <div class="cart-header-remove"></div>
            </div>
    `;
    
    for(let i = 0; i < cart.length; i++) {
        let item = cart[i];
        let itemTotal = item.price * item.quantity;
        subtotal += itemTotal;
        
        let isFree = isProductFreeDelivery(parseInt(item.id));
        if(isFree) hasFreeDeliveryProduct = true;
        
        let imgSrc = getProductImage(parseInt(item.id));
        let freeBadge = isFree ? `<span class="free-delivery-badge-cart"><i class="fas fa-truck"></i> Free</span>` : '';
        let variationDisplay = item.selectedColor ? ` <span class="variation-name">(${item.selectedColor})</span>` : '';
        let serial = i + 1;
        
        // ডেস্কটপের জন্য এক লাইন
        let desktopRow = `
            <div class="cart-item-row" data-id="${item.id}">
                <div class="cart-item-serial">${serial}</div>
                <div class="cart-product-img">
                    <img src="${imgSrc}" onerror="this.src='${SITE_URL}assets/images/no-image.png'" alt="${item.name}">
                    ${freeBadge}
                </div>
                <div class="cart-product-details">
                    <div class="cart-product-name">${item.name.substring(0, 40)}${variationDisplay}</div>
                    <div class="cart-product-meta">
                        ${isFree ? '<span class="free-delivery-text"><i class="fas fa-truck"></i> Free</span>' : ''}
                        ${item.additionalPrice && item.additionalPrice > 0 ? '<span style="color:#ffc107;font-size:10px;"> +Tk. ' + parseFloat(item.additionalPrice).toLocaleString() + '</span>' : ''}
                    </div>
                </div>
                <div class="cart-item-price">${formatPrice(item.price)}</div>
                <div class="cart-item-quantity">
                    <div class="quantity-control">
                        <button class="qty-btn-cart" onclick="updateQuantity(${item.id}, -1)">-</button>
                        <input type="text" class="qty-input-cart" value="${item.quantity}" readonly>
                        <button class="qty-btn-cart" onclick="updateQuantity(${item.id}, 1)">+</button>
                    </div>
                </div>
                <div class="cart-item-total">${formatPrice(itemTotal)}</div>
                <div class="cart-item-remove" onclick="removeFromCart(${item.id})">
                    <i class="fas fa-trash-alt"></i>
                </div>
            </div>
        `;
        
        // মোবাইলের জন্য সুন্দর লাইন বাই লাইন
        let mobileRow = `
            <div class="cart-item-row" data-id="${item.id}">
                <div class="cart-item-top">
                    <div class="cart-product-img">
                        <img src="${imgSrc}" onerror="this.src='${SITE_URL}assets/images/no-image.png'" alt="${item.name}">
                        ${freeBadge}
                    </div>
                    <div class="cart-product-details">
                        <div class="cart-product-name">${item.name.substring(0, 35)}${variationDisplay}</div>
                        <div class="cart-product-meta">
                            ${isFree ? '<span class="free-delivery-text"><i class="fas fa-truck"></i> Free Delivery</span>' : ''}
                            ${item.additionalPrice && item.additionalPrice > 0 ? '<span style="color:#ffc107;"> +Tk. ' + parseFloat(item.additionalPrice).toLocaleString() + '</span>' : ''}
                        </div>
                    </div>
                    <div class="cart-item-remove" onclick="removeFromCart(${item.id})">
                        <i class="fas fa-trash-alt"></i>
                    </div>
                </div>
                <div class="cart-item-bottom">
                    <div class="cart-item-price">${formatPrice(item.price)}</div>
                    <div class="cart-item-quantity">
                        <div class="quantity-control">
                            <button class="qty-btn-cart" onclick="updateQuantity(${item.id}, -1)">-</button>
                            <input type="text" class="qty-input-cart" value="${item.quantity}" readonly>
                            <button class="qty-btn-cart" onclick="updateQuantity(${item.id}, 1)">+</button>
                        </div>
                    </div>
                    <div class="cart-item-total">${formatPrice(itemTotal)}</div>
                </div>
            </div>
        `;
        
        // ডেস্কটপ ও মোবাইল উভয়ের জন্য
        itemsHtml += `
            <div class="desktop-row">${desktopRow}</div>
            <div class="mobile-row">${mobileRow}</div>
        `;
    }
    
    itemsHtml += `</div>`;
    
    // ডেস্কটপ/মোবাইল টগল করার জন্য CSS
    let toggleStyle = `
        <style>
            .mobile-row { display: none; }
            @media (max-width: 768px) {
                .desktop-row { display: none; }
                .mobile-row { display: block; }
            }
        </style>
    `;
    
    let shippingDisplay = 'Calculated at checkout';
    let shippingClass = '';
    let noteText = '<i class="fas fa-truck"></i> Delivery charge will be calculated based on your location at checkout';
    let shipping = 0;
    
    if(hasFreeDeliveryProduct) {
        shippingDisplay = 'Free';
        shippingClass = 'free-shipping';
        noteText = '<i class="fas fa-check-circle"></i> Free delivery for selected products!';
    }
    
    let total = subtotal + shipping;
    
    let summaryHtml = `
        <div class="cart-summary-panel">
            <div class="summary-title">Order Summary</div>
            
            <div class="summary-row subtotal">
                <span>Subtotal:</span>
                <span>${formatPrice(subtotal)}</span>
            </div>
            <div class="summary-row shipping ${shippingClass}">
                <span>Delivery Charge:</span>
                <span>${shippingDisplay}</span>
            </div>
            <div class="summary-row total">
                <span>Total:</span>
                <span>${formatPrice(total)}</span>
            </div>
            <div class="shipping-note ${shippingClass ? 'free-shipping-note' : ''}">${noteText}</div>
            ${hasFreeDeliveryProduct ? '<div class="shipping-note free-shipping-note" style="margin-top:5px;"><i class="fas fa-gift"></i> Free delivery for selected products</div>' : ''}
            <button class="checkout-btn" onclick="proceedToCheckout()">
                Proceed to Checkout <i class="fas fa-arrow-right"></i>
            </button>
            <a href="<?php echo $base_url; ?>/" class="continue-shopping">
                <i class="fas fa-arrow-left"></i> Continue Shopping
            </a>
        </div>
    `;
    
    wrapper.innerHTML = toggleStyle + itemsHtml + summaryHtml;
}

function updateQuantity(productId, change) {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let itemIndex = -1;
    for(let i = 0; i < cart.length; i++) {
        if(cart[i].id == productId) {
            itemIndex = i;
            break;
        }
    }
    
    if(itemIndex !== -1) {
        let newQty = parseInt(cart[itemIndex].quantity) + change;
        if(newQty <= 0) {
            cart.splice(itemIndex, 1);
        } else {
            cart[itemIndex].quantity = newQty;
        }
        localStorage.setItem('cart', JSON.stringify(cart));
        loadCart();
        updateCartCount();
        if(typeof updateSidebarCart === 'function') updateSidebarCart();
    }
}

function removeFromCart(productId) {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let newCart = [];
    for(let i = 0; i < cart.length; i++) {
        if(cart[i].id != productId) {
            newCart.push(cart[i]);
        }
    }
    localStorage.setItem('cart', JSON.stringify(newCart));
    loadCart();
    updateCartCount();
    if(typeof updateSidebarCart === 'function') updateSidebarCart();
    showNotification('Product removed from cart!', 'info');
}

function proceedToCheckout() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    if(cart.length === 0) {
        showNotification('Your cart is empty!', 'warning');
        return;
    }
    window.location.href = 'checkout';
}

function updateCartCount() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let total = 0;
    for(let i = 0; i < cart.length; i++) {
        total += parseInt(cart[i].quantity);
    }
    document.querySelectorAll('.cart-count').forEach(el => {
        if(el) {
            el.innerText = total;
            el.style.display = total === 0 ? 'none' : 'flex';
        }
    });
}

function showNotification(message, type) {
    let notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    let icon = type === 'success' ? 'fa-check-circle' : type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';
    notification.innerHTML = `<i class="fas ${icon}"></i><span>${message}</span>`;
    document.body.appendChild(notification);
    setTimeout(() => notification.classList.add('show'), 10);
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

document.addEventListener('DOMContentLoaded', function() {
    loadCart();
    updateCartCount();
});
</script>

<?php include __DIR__ . '/../../includes/sidebar-icons.php'; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>