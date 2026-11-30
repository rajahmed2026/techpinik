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

// ===== GET COMPARE IDs FROM URL =====
$compare_ids = isset($_GET['ids']) ? $_GET['ids'] : '';
$compare_id_array = [];

if(!empty($compare_ids)) {
    $compare_id_array = array_map('intval', explode(',', $compare_ids));
    $compare_id_array = array_slice($compare_id_array, 0, 4);
}

// ===== FETCH PRODUCTS FROM DATABASE =====
$products = [];
if(!empty($compare_id_array)) {
    $ids_string = implode(',', $compare_id_array);
    $query = "SELECT p.*, 
              c.name as category_name,
              b.name as brand_name,
              (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              LEFT JOIN brands b ON p.brand_id = b.id 
              WHERE p.id IN ($ids_string) AND p.status = 'active'";
    $result = $conn->query($query);
    
    if($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }
}

// প্রোডাক্টের ইমেজ ম্যাপ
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

<!-- Compare Section -->
<div class="compare-section">
    <div class="compare-container">
        <div class="compare-header-title">
            <h1><i class="fas fa-exchange-alt"></i> Compare Products</h1>
            <p>Compare up to 4 products side by side</p>
        </div>
        
        <div class="compare-wrapper" id="compareWrapper">
            <?php if(empty($products)): ?>
            <div style="display: flex; justify-content: center; align-items: center; min-height: 400px; width: 100%;">
                <div class="empty-compare">
                    <i class="fas fa-exchange-alt"></i>
                    <h3>No products to compare</h3>
                    <p>Add products from the shop to compare them side by side</p>
                    <a href="<?php echo $base_url; ?>/shop" class="shop-now-btn-sm">
                        <i class="fas fa-arrow-left"></i>
                        <span>Start Shopping</span>
                    </a>
                </div>
            </div>
            <?php else: ?>
            
            <div class="compare-table-wrapper">
                <table class="compare-table">
                    <thead>
                        <tr>
                            <th>Features</th>
                            <?php foreach($products as $p): ?>
                            <th class="product-cell">
                                <?php 
                                    $img_src = $base_url . '/assets/images/no-image.png';
                                    if(!empty($p['primary_image'])) {
                                        $img_src = $base_url . '/' . ltrim($p['primary_image'], '/');
                                    } elseif(isset($product_images_map[$p['id']])) {
                                        $img_src = $base_url . '/uploads/products/' . $product_images_map[$p['id']];
                                    }
                                ?>
                                <div class="compare-product-img">
                                    <img src="<?php echo $img_src; ?>" onerror="this.src='<?php echo $base_url; ?>/assets/images/no-image.png'" alt="<?php echo htmlspecialchars($p['name']); ?>">
                                </div>
                                <div class="compare-product-name"><?php echo htmlspecialchars(substr($p['name'], 0, 35)); ?></div>
                                <div class="compare-product-price"><?php echo 'Tk. ' . number_format($p['price'], 0); ?></div>
                                <button class="compare-remove-btn" onclick="removeFromCompare(<?php echo $p['id']; ?>)">
                                    <i class="fas fa-times"></i> Remove
                                </button>
                            </th>
                            <?php endforeach; ?>
                            
                            <?php 
                            $empty_slots = 4 - count($products);
                            for($i = 0; $i < $empty_slots; $i++): 
                            ?>
                            <th class="product-cell empty-slot">
                                <div style="text-align:center;">
                                    <div style="font-size:40px; color:rgba(255,255,255,0.1); margin-bottom:10px;">
                                        <i class="fas fa-plus-circle"></i>
                                    </div>
                                    <button class="compare-add-btn" onclick="window.location.href='<?php echo $base_url; ?>/shop'">
                                        <i class="fas fa-plus"></i> Add Product
                                    </button>
                                </div>
                            </th>
                            <?php endfor; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th>Price</th>
                            <?php foreach($products as $p): ?>
                            <td><strong style="color:#ffc107;">Tk. <?php echo number_format($p['price'], 0); ?></strong></td>
                            <?php endforeach; ?>
                            <?php for($i = 0; $i < $empty_slots; $i++): ?>
                            <td style="color:rgba(255,255,255,0.2);">—</td>
                            <?php endfor; ?>
                        </tr>
                        <tr>
                            <th>Category</th>
                            <?php foreach($products as $p): ?>
                            <td><?php echo htmlspecialchars($p['category_name'] ?? 'N/A'); ?></td>
                            <?php endforeach; ?>
                            <?php for($i = 0; $i < $empty_slots; $i++): ?>
                            <td style="color:rgba(255,255,255,0.2);">—</td>
                            <?php endfor; ?>
                        </tr>
                        <tr>
                            <th>Brand</th>
                            <?php foreach($products as $p): ?>
                            <td><?php echo htmlspecialchars($p['brand_name'] ?? 'N/A'); ?></td>
                            <?php endforeach; ?>
                            <?php for($i = 0; $i < $empty_slots; $i++): ?>
                            <td style="color:rgba(255,255,255,0.2);">—</td>
                            <?php endfor; ?>
                        </tr>
                        <tr>
                            <th>Stock Status</th>
                            <?php foreach($products as $p): ?>
                            <td>
                                <?php if(($p['stock'] ?? 0) > 0): ?>
                                    <span class="compare-feature-yes"><i class="fas fa-check-circle"></i> In Stock</span>
                                <?php else: ?>
                                    <span class="compare-feature-no"><i class="fas fa-times-circle"></i> Out of Stock</span>
                                <?php endif; ?>
                            </td>
                            <?php endforeach; ?>
                            <?php for($i = 0; $i < $empty_slots; $i++): ?>
                            <td style="color:rgba(255,255,255,0.2);">—</td>
                            <?php endfor; ?>
                        </tr>
                        <tr>
                            <th>Free Delivery</th>
                            <?php foreach($products as $p): ?>
                            <td>
                                <?php if(!empty($p['free_delivery']) && $p['free_delivery'] == 1): ?>
                                    <span class="compare-feature-yes"><i class="fas fa-truck"></i> Yes</span>
                                <?php else: ?>
                                    <span class="compare-feature-no"><i class="fas fa-times"></i> No</span>
                                <?php endif; ?>
                            </td>
                            <?php endforeach; ?>
                            <?php for($i = 0; $i < $empty_slots; $i++): ?>
                            <td style="color:rgba(255,255,255,0.2);">—</td>
                            <?php endfor; ?>
                        </tr>
                        <tr>
                            <th>Rating</th>
                            <?php foreach($products as $p): ?>
                            <td>
                                <div class="compare-rating">
                                    <?php 
                                    $rating = isset($p['rating']) ? floatval($p['rating']) : 0;
                                    $full_stars = floor($rating);
                                    $half_star = ($rating - $full_stars) >= 0.5 ? 1 : 0;
                                    for($s = 1; $s <= 5; $s++):
                                        if($s <= $full_stars):
                                    ?>
                                        <i class="fas fa-star" style="color:#ffc107;"></i>
                                    <?php elseif($s == $full_stars + 1 && $half_star): ?>
                                        <i class="fas fa-star-half-alt" style="color:#ffc107;"></i>
                                    <?php else: ?>
                                        <i class="far fa-star" style="color:rgba(255,255,255,0.2);"></i>
                                    <?php endif; ?>
                                    <?php endfor; ?>
                                    <span style="color:rgba(255,255,255,0.5); font-size:12px; margin-left:5px;">(<?php echo number_format($rating, 1); ?>)</span>
                                </div>
                            </td>
                            <?php endforeach; ?>
                            <?php for($i = 0; $i < $empty_slots; $i++): ?>
                            <td style="color:rgba(255,255,255,0.2);">—</td>
                            <?php endfor; ?>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <?php foreach($products as $p): ?>
                            <td style="text-align:left; font-size:12px; line-height:1.6; color:rgba(255,255,255,0.7);">
                                <?php echo htmlspecialchars(substr(strip_tags($p['description'] ?? ''), 0, 100)); ?>
                                <?php if(strlen(strip_tags($p['description'] ?? '')) > 100): ?>...<?php endif; ?>
                            </td>
                            <?php endforeach; ?>
                            <?php for($i = 0; $i < $empty_slots; $i++): ?>
                            <td style="color:rgba(255,255,255,0.2);">—</td>
                            <?php endfor; ?>
                        </tr>
                        <tr>
                            <th>Action</th>
                            <?php foreach($products as $p): ?>
                            <td>
                                <button class="compare-add-to-cart-btn" onclick="addToCart(<?php echo $p['id']; ?>, '<?php echo addslashes($p['name']); ?>', <?php echo $p['price']; ?>)">
                                    <i class="fas fa-shopping-cart"></i> Add to Cart
                                </button>
                            </td>
                            <?php endforeach; ?>
                            <?php for($i = 0; $i < $empty_slots; $i++): ?>
                            <td style="color:rgba(255,255,255,0.2);">—</td>
                            <?php endfor; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <?php endif; ?>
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

.compare-section {
    padding: 40px 0;
    min-height: calc(100vh - 200px);
}
.compare-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
    width: 100%;
}
.compare-header-title {
    margin-bottom: 30px;
}
.compare-header-title h1 {
    font-size: 28px;
    font-weight: 700;
    color: #ffffff;
    margin-bottom: 8px;
}
.compare-header-title h1 i {
    color: #ffc107;
    margin-right: 10px;
}
.compare-header-title p {
    color: rgba(255,255,255,0.5);
    font-size: 14px;
}

/* ===== EMPTY COMPARE ===== */
.empty-compare {
    text-align: center;
    padding: 60px 20px;
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    border: 1px solid rgba(255,255,255,0.08);
    max-width: 500px;
    margin: 0 auto;
}
.empty-compare i {
    font-size: 80px;
    color: rgba(255,255,255,0.15);
    margin-bottom: 20px;
    display: block;
}
.empty-compare h3 {
    font-size: 24px;
    color: #ffffff;
    margin-bottom: 10px;
}
.empty-compare p {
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

/* ===== COMPARE TABLE ===== */
.compare-table-wrapper {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
.compare-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 500px;
    background: rgba(255,255,255,0.03);
    border-radius: 16px;
    overflow: hidden;
    border: 1px solid rgba(255,255,255,0.06);
}

.compare-table th,
.compare-table td {
    padding: 14px 18px;
    text-align: center;
    border-bottom: 1px solid rgba(255,255,255,0.05);
    color: rgba(255,255,255,0.8);
}

.compare-table th {
    background: rgba(255,255,255,0.05);
    font-weight: 600;
    font-size: 13px;
    color: #ffc107;
    text-align: center;
    min-width: 100px;
    width: 20%;
}

.compare-table td {
    width: 20%;
    vertical-align: middle;
}

.compare-table .product-cell {
    min-width: 180px;
    vertical-align: top;
    padding: 20px 15px;
}

.compare-table .empty-slot {
    vertical-align: middle;
    padding: 30px 15px;
}

.compare-product-img {
    width: 120px;
    height: 120px;
    margin: 0 auto 12px;
    background: #ffffff;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 10px;
}
.compare-product-img img {
    max-width: 100px;
    max-height: 100px;
    object-fit: contain;
}

.compare-product-name {
    font-size: 14px;
    font-weight: 600;
    color: #ffffff;
    margin-bottom: 6px;
    line-height: 1.3;
}

.compare-product-price {
    font-size: 18px;
    font-weight: 700;
    color: #ffc107;
    margin-bottom: 10px;
}

.compare-remove-btn {
    background: rgba(255,68,68,0.15);
    color: #ff6b6b;
    border: 1px solid rgba(255,68,68,0.2);
    padding: 6px 16px;
    border-radius: 30px;
    cursor: pointer;
    font-size: 11px;
    font-weight: 600;
    transition: all 0.3s ease;
}
.compare-remove-btn:hover {
    background: rgba(255,68,68,0.25);
    transform: scale(1.05);
}

.compare-add-btn {
    background: rgba(0,206,229,0.15);
    color: #7ec8e0;
    border: 1px solid rgba(0,206,229,0.2);
    padding: 8px 20px;
    border-radius: 30px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
}
.compare-add-btn:hover {
    background: rgba(0,206,229,0.25);
    transform: scale(1.05);
}

.compare-add-to-cart-btn {
    background: linear-gradient(135deg, #00CEE5, #4B20DE);
    color: #fff;
    border: none;
    padding: 8px 18px;
    border-radius: 30px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
}
.compare-add-to-cart-btn:hover {
    transform: scale(1.05);
    box-shadow: 0 5px 15px rgba(0,206,229,0.3);
}

.compare-feature-yes {
    color: #34d399;
    font-weight: 600;
}
.compare-feature-no {
    color: #f87171;
    font-weight: 600;
}

.compare-rating {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 2px;
}
.compare-rating i {
    font-size: 14px;
}

/* ===== NOTIFICATION ===== */
.notification {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: rgba(0,206,229,0.95);
    color: #fff;
    padding: 14px 24px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 12px;
    z-index: 9999;
    transform: translateX(450px);
    transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    font-size: 14px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.1);
    max-width: 350px;
}
.notification.show { transform: translateX(0); }
.notification-success { background: rgba(40,167,69,0.95); }
.notification-warning { background: rgba(255,193,7,0.95); color: #1f0554; }
.notification-info { background: rgba(23,162,184,0.95); }
.notification i {
    font-size: 20px;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 1200px) {
    .compare-table .product-cell {
        min-width: 160px;
    }
}

@media (max-width: 992px) {
    .compare-container { padding: 0 20px; }
    .compare-table th { min-width: 80px; font-size: 11px; width: 20%; }
    .compare-table td { width: 20%; }
    .compare-product-img { width: 100px; height: 100px; }
    .compare-product-img img { max-width: 80px; max-height: 80px; }
    .shop-now-btn-sm {
        padding: 10px 28px;
        font-size: 14px;
        min-width: 160px;
        min-height: 46px;
        gap: 10px;
    }
    .shop-now-btn-sm i {
        font-size: 16px;
    }
}

@media (max-width: 768px) {
    .compare-section { padding: 30px 0; }
    .compare-container { padding: 0 15px; }
    .compare-header-title h1 { font-size: 24px; }
    .compare-table th,
    .compare-table td { padding: 10px 12px; font-size: 12px; }
    .compare-table .product-cell { min-width: 140px; padding: 15px 10px; }
    .compare-product-img { width: 80px; height: 80px; }
    .compare-product-img img { max-width: 60px; max-height: 60px; }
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
    .notification {
        bottom: 20px;
        right: 20px;
        padding: 12px 18px;
        font-size: 13px;
        max-width: 300px;
    }
}

@media (max-width: 480px) {
    .compare-table th { min-width: 60px; font-size: 10px; width: 25%; }
    .compare-table td { width: 25%; }
    .compare-table .product-cell { min-width: 120px; padding: 12px 8px; }
    .compare-product-img { width: 60px; height: 60px; }
    .compare-product-img img { max-width: 45px; max-height: 45px; }
    .compare-product-name { font-size: 12px; }
    .compare-product-price { font-size: 14px; }
    .compare-remove-btn { font-size: 10px; padding: 4px 10px; }
    .compare-add-btn { font-size: 10px; padding: 6px 14px; }
    .compare-add-to-cart-btn { font-size: 10px; padding: 6px 14px; }
    .compare-rating i { font-size: 12px; }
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
    .notification {
        bottom: 15px;
        right: 15px;
        padding: 10px 16px;
        font-size: 12px;
        max-width: 260px;
        border-radius: 10px;
    }
    .notification i {
        font-size: 16px;
    }
}
</style>

<script>
// ===== REMOVE FROM COMPARE =====
function removeFromCompare(productId) {
    let compareList = JSON.parse(localStorage.getItem('compareList')) || [];
    let newList = compareList.filter(id => id != productId);
    localStorage.setItem('compareList', JSON.stringify(newList));
    
    if(newList.length > 0) {
        window.location.href = '<?php echo $base_url; ?>/compare?ids=' + newList.join(',');
    } else {
        window.location.href = '<?php echo $base_url; ?>/compare';
    }
}

// ===== UPDATE COMPARE COUNT =====
function updateCompareCount() {
    let compareList = JSON.parse(localStorage.getItem('compareList')) || [];
    let count = Math.min(compareList.length, 4);
    document.querySelectorAll('.compare-count').forEach(el => {
        if(el) {
            el.innerText = count;
            el.style.display = count === 0 ? 'none' : 'flex';
        }
    });
}

// ===== ADD TO CART =====
function addToCart(productId, productName, price) {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let existing = cart.find(item => item.id == productId);
    
    if(existing) {
        existing.quantity += 1;
    } else {
        cart.push({
            id: productId,
            name: productName,
            price: price,
            quantity: 1
        });
    }
    
    localStorage.setItem('cart', JSON.stringify(cart));
    
    // Notification দেখান
    showNotification(productName + ' added to cart!', 'success');
    
    // Cart count আপডেট করুন
    updateCartCount();
}

// ===== SHOW NOTIFICATION =====
function showNotification(message, type = 'info') {
    // আগের notification সরান
    let oldNotification = document.querySelector('.notification');
    if(oldNotification) {
        oldNotification.remove();
    }
    
    let notification = document.createElement('div');
    notification.className = 'notification notification-' + type;
    
    let icon = '';
    if(type === 'success') icon = 'fa-check-circle';
    else if(type === 'warning') icon = 'fa-exclamation-triangle';
    else icon = 'fa-info-circle';
    
    notification.innerHTML = '<i class="fas ' + icon + '"></i> ' + message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 400);
    }, 3000);
}

// ===== UPDATE CART COUNT =====
function updateCartCount() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let total = cart.reduce((s, i) => s + i.quantity, 0);
    document.querySelectorAll('.cart-count').forEach(b => {
        b.innerText = total;
        b.style.display = total === 0 ? 'none' : 'flex';
    });
}

// ===== DOM READY =====
document.addEventListener('DOMContentLoaded', function() {
    updateCompareCount();
    updateCartCount();
});

// ===== STORAGE EVENT LISTENER =====
window.addEventListener('storage', function(e) {
    if(e.key === 'compareList') {
        updateCompareCount();
    }
    if(e.key === 'cart') {
        updateCartCount();
    }
});
</script>

<?php include __DIR__ . '/../../includes/sidebar-icons.php'; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>