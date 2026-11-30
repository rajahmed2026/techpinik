<?php
// ============================================================
// TOP SELLING PRODUCTS - Reusable Component
// Usage: include from any page
// ============================================================

// ===== ENSURE DEPENDENCIES =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$ts_base_url = rtrim(SITE_URL, '/');

// ===== DATABASE CONNECTION =====
if (!isset($conn) || !$conn) {
    if (!function_exists('getDB')) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
        require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
    }
    $conn = getDB();
}

// ============================================================
// FETCH TOP SELLING PRODUCTS
// ============================================================
$ts_products = [];
if (isset($conn) && $conn) {
    $ts_query = "SELECT p.*, 
        (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
        FROM products p 
        WHERE p.status = 'active' AND p.show_in_hot_offers = 1 
        ORDER BY p.created_at DESC 
        LIMIT 6";
    $ts_result = $conn->query($ts_query);
    if ($ts_result && $ts_result->num_rows > 0) {
        while ($row = $ts_result->fetch_assoc()) {
            $ts_products[] = $row;
        }
    }
}

// Skip if no products
if (empty($ts_products)) {
    return;
}

// ===== UNIQUE ID (for multiple instances) =====
$ts_section_id = 'top-selling-' . uniqid();
?>

<!-- ============================================================ -->
<!-- ===== TOP SELLING PRODUCTS ===== -->
<!-- ============================================================ -->
<div class="ts-section" data-ts-id="<?php echo $ts_section_id; ?>">
    <div class="ts-container">
        <div class="ts-section-header">
            <h2 class="ts-section-title">Top Selling Products</h2>
            <a href="<?php echo $ts_base_url; ?>/shop" class="ts-view-all-btn">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="ts-grid">
            <?php foreach ($ts_products as $product): 
                $ts_image_url = !empty($product['primary_image']) 
                    ? $ts_base_url . '/' . ltrim($product['primary_image'], '/') 
                    : $ts_base_url . '/assets/images/no-image.png';
                $ts_is_out_of_stock = ($product['stock'] ?? 0) <= 0;
                $ts_has_compare = !empty($product['compare_price']) && $product['compare_price'] > $product['price'];
                $ts_discount = $ts_has_compare 
                    ? round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100) 
                    : 0;
                $ts_product_url = $ts_base_url . '/detail?id=' . $product['id'];
                $ts_product_name_esc = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8');
                $ts_image_esc = htmlspecialchars($product['primary_image'] ?? '', ENT_QUOTES, 'UTF-8');
            ?>
            <div class="ts-item" data-id="<?php echo (int)$product['id']; ?>" onclick="window.location.href='<?php echo $ts_product_url; ?>'">
                <span class="ts-badge-top"><i class="fas fa-star"></i> Top Selling</span>

                <div class="ts-img">
                    <img src="<?php echo $ts_image_url; ?>" 
                         alt="<?php echo $ts_product_name_esc; ?>" 
                         onerror="this.src='<?php echo $ts_base_url; ?>/assets/images/no-image.png'">
                </div>

                <div class="ts-info">
                    <h4 class="ts-name"><?php echo $ts_product_name_esc; ?></h4>
                    <div class="ts-price">
                        ৳<?php echo number_format((float)$product['price'], 0); ?>
                        <?php if ($ts_has_compare): ?>
                        <span class="ts-old-price">৳<?php echo number_format((float)$product['compare_price'], 0); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="ts-actions">
                        <?php if ($ts_is_out_of_stock): ?>
                        <button class="ts-buy-btn" disabled>
                            <i class="fas fa-ban"></i> Out of Stock
                        </button>
                        <?php else: ?>


                        <button class="ts-buy-btn" 
                                onclick="event.stopPropagation(); tsBuyNow(<?php echo (int)$product['id']; ?>, '<?php echo $ts_product_name_esc; ?>', <?php echo (float)$product['price']; ?>, '<?php echo $ts_image_esc; ?>')">
                            <i class="fas fa-bolt"></i> Buy Now
                        </button>
                        
                        <button class="ts-cart-btn" 
                                onclick="event.stopPropagation(); tsAddToCart(<?php echo (int)$product['id']; ?>, '<?php echo $ts_product_name_esc; ?>', <?php echo (float)$product['price']; ?>, '<?php echo $ts_image_esc; ?>')">
                            <i class="fas fa-shopping-cart"></i> Add To Cart
                        </button>
                        

                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
/* ============================================================ */
/* ===== TOP SELLING - SECTION ===== */
/* ============================================================ */
.ts-section {
    padding: 40px 0;
    background: #f8f9fa;
    overflow: hidden;
}

.ts-section .ts-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 30px;
    width: 100%;
}

/* ===== SECTION HEADER ===== */
.ts-section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
    padding-bottom: 12px;
    border-bottom: 3px solid #e8ecf1;
    flex-wrap: wrap;
    gap: 10px;
}

.ts-section-title {
    font-size: 24px;
    font-weight: 700;
    color: #ffb84d;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.ts-view-all-btn {
    background: #ffb84d;
    color: #fff;
    border: none;
    padding: 8px 22px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.ts-view-all-btn:hover {
    background: #0b5ed7;
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
}

/* ===== GRID ===== */
.ts-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

/* ===== ITEM ===== */
.ts-item {
    background: #ffffff;
    border-radius: 12px;
    border: 1px solid #f0f0f0;
    overflow: hidden;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 20px 24px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
    cursor: pointer;
    min-height: 200px;
    position: relative;
}

.ts-item:hover {
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

/* ===== BADGE ===== */
.ts-badge-top {
    position: absolute;
    top: 12px;
    right: 12px;
    background: #ff3f33;
    color: #fff;
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    letter-spacing: 0.3px;
    z-index: 2;
}

.ts-badge-top i {
    font-size: 9px;
}

/* ===== IMAGE ===== */
.ts-img {
    width: 180px;
    height: 180px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    padding: 10px;
    overflow: hidden;
}

.ts-img img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    transition: transform 0.4s ease;
}

.ts-item:hover .ts-img img {
    transform: scale(1.05);
}

/* ===== INFO ===== */
.ts-info {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.ts-name {
    font-size: 15px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    line-height: 1.35;
    padding-right: 90px; /* avoid badge overlap */
}

.ts-price {
    font-size: 17px;
    font-weight: 700;
    color: #ffb84d;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.ts-old-price {
    font-size: 14px;
    color: #999;
    text-decoration: line-through;
    font-weight: 400;
}

/* ===== ACTIONS ===== */
.ts-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 6px;
}

.ts-actions .ts-cart-btn {
    background: #ffffff;
    color: #ffb84d;
    border: 1.5px solid #ffb84d;
    padding: 10px 18px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s ease;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    white-space: nowrap;
    font-family: inherit;
}

.ts-actions .ts-cart-btn:hover {
    background: #0b5ed7;
    color: white;
    transform: translateY(-1px);
}

.ts-actions .ts-cart-btn i { font-size: 13px; }

.ts-actions .ts-buy-btn {
    background: #ffb84d;
    color: white;
    border: 1.5px solid #ffb84d;
    padding: 10px 22px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s ease;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    white-space: nowrap;
    font-family: inherit;
}

.ts-actions .ts-buy-btn:hover:not(:disabled) {
    background: #0b5ed7;
    border-color: #0b5ed7;
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
}

.ts-actions .ts-buy-btn i { font-size: 13px; }

.ts-actions .ts-buy-btn:disabled {
    background: #e9ecef !important;
    color: #6c757d !important;
    border-color: #e9ecef !important;
    cursor: not-allowed !important;
    box-shadow: none !important;
    transform: none !important;
}

/* ============================================================ */
/* ===== RESPONSIVE ===== */
/* ============================================================ */
@media (max-width: 1200px) {
    .ts-section .ts-container { padding: 0 20px; }
    .ts-img { width: 160px; height: 160px; }
    .ts-item { padding: 18px 20px; gap: 16px; min-height: 180px; }
    .ts-name { font-size: 14px; }
    .ts-price { font-size: 16px; }
}

@media (max-width: 992px) {
    .ts-section .ts-container { padding: 0 15px; }
    .ts-grid { grid-template-columns: 1fr; gap: 14px; }
    .ts-img { width: 150px; height: 150px; }
    .ts-item { padding: 16px 18px; gap: 16px; min-height: auto; }
    .ts-actions .ts-cart-btn,
    .ts-actions .ts-buy-btn { padding: 9px 16px; font-size: 12px; }
    .ts-section-title { font-size: 20px; }
}

@media (max-width: 768px) {
    .ts-section { padding: 25px 0; }
    .ts-section .ts-container { padding: 0 12px; }

    .ts-section-header { margin-bottom: 16px; padding-bottom: 10px; }
    .ts-section-title { font-size: 18px; }
    .ts-view-all-btn { font-size: 11px; padding: 5px 14px; }

    /* 2-column mobile view */
    .ts-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .ts-item {
        flex-direction: column;
        text-align: center;
        padding: 12px 8px 14px;
        gap: 8px;
        min-height: auto;
        border-radius: 10px;
    }

    .ts-badge-top {
        font-size: 8px;
        padding: 3px 7px;
        top: 6px;
        right: 6px;
    }
    .ts-badge-top i { font-size: 7px; }

    .ts-img {
        width: 100%;
        height: 110px;
        padding: 6px;
    }

    .ts-info {
        width: 100%;
        text-align: center;
        gap: 5px;
    }

    .ts-name {
        font-size: 12px;
        text-align: center;
        -webkit-line-clamp: 2;
        padding-right: 0;
        margin-bottom: 2px;
        line-height: 1.3;
    }

    .ts-price {
        font-size: 14px;
        justify-content: center;
        gap: 5px;
    }

    .ts-old-price { font-size: 11px; }

    .ts-actions {
        justify-content: center;
        gap: 5px;
        width: 100%;
        flex-wrap: nowrap;
        margin-top: 2px;
    }

    .ts-actions .ts-cart-btn,
    .ts-actions .ts-buy-btn {
        padding: 6px 8px;
        font-size: 10px;
        flex: 1;
        min-width: 0;
        justify-content: center;
        gap: 4px;
    }

    .ts-actions .ts-cart-btn i,
    .ts-actions .ts-buy-btn i { font-size: 9px; }
}

@media (max-width: 576px) {
    .ts-section .ts-container { padding: 0 10px; }
    .ts-grid { gap: 8px; }

    .ts-img { height: 100px; padding: 5px; }
    .ts-name { font-size: 11px; }
    .ts-price { font-size: 13px; }
    .ts-old-price { font-size: 10px; }

    .ts-actions .ts-cart-btn,
    .ts-actions .ts-buy-btn {
        padding: 5px 6px;
        font-size: 9px;
    }
}

@media (max-width: 400px) {
    .ts-grid { gap: 6px; }
    .ts-img { height: 90px; padding: 4px; }
    .ts-name { font-size: 10px; }
    .ts-price { font-size: 12px; }
    .ts-old-price { font-size: 9px; }
    .ts-actions .ts-cart-btn,
    .ts-actions .ts-buy-btn {
        padding: 4px 5px;
        font-size: 8px;
    }
}
</style>

<script>
/* ============================================================
   TOP SELLING - Cart / Buy handlers
   (independent, namespaced so it won't clash with other JS)
   ============================================================ */
(function() {
    // ===== Cart helper (shared with home page) =====
    function _tsGetCart() {
        try { return JSON.parse(localStorage.getItem('cart')) || []; }
        catch(e) { return []; }
    }
    function _tsSaveCart(cart) {
        try { localStorage.setItem('cart', JSON.stringify(cart)); } catch(e) {}
    }
    function _tsUpdateCartCount() {
        var cart = _tsGetCart();
        var total = cart.reduce(function(s, i) { return s + (parseInt(i.quantity) || 0); }, 0);
        document.querySelectorAll('.cart-count').forEach(function(b) {
            if (b) {
                b.innerText = total;
                b.style.display = total === 0 ? 'none' : 'flex';
            }
        });
    }
    function _tsNotify(msg, type) {
        type = type || 'success';
        var n = document.createElement('div');
        n.className = 'notification notification-' + type;
        var icon = type === 'success' ? 'fa-check-circle'
                 : type === 'warning' ? 'fa-exclamation-triangle'
                 : 'fa-info-circle';
        n.innerHTML = '<i class="fas ' + icon + '"></i><span>' + msg + '</span>';
        // inline styles so it works even if .notification CSS not loaded
        n.style.cssText = 'position:fixed;bottom:30px;right:30px;padding:14px 22px;border-radius:12px;' +
            'color:#fff;font-weight:500;font-size:14px;display:flex;align-items:center;gap:10px;' +
            'z-index:99999;box-shadow:0 8px 30px rgba(0,0,0,0.15);transform:translateX(450px);' +
            'transition:transform 0.4s cubic-bezier(0.34,1.56,0.64,1);' +
            (type === 'success' ? 'background:#28a745;' : type === 'warning' ? 'background:#ffc107;color:#1a1a2e;' : 'background:#17a2b8;');
        document.body.appendChild(n);
        setTimeout(function() { n.style.transform = 'translateX(0)'; }, 10);
        setTimeout(function() {
            n.style.transform = 'translateX(450px)';
            setTimeout(function() { n.remove(); }, 400);
        }, 3000);
    }

    // ===== Global functions =====
    window.tsAddToCart = function(id, name, price, image) {
        var cart = _tsGetCart();
        var existing = cart.find(function(item) { return item.id == id; });
        if (existing) {
            existing.quantity = (parseInt(existing.quantity) || 1) + 1;
        } else {
            cart.push({
                id: id,
                name: name,
                price: parseFloat(price),
                image: image,
                quantity: 1
            });
        }
        _tsSaveCart(cart);
        _tsNotify('Product added to cart!', 'success');
        _tsUpdateCartCount();
    };

    window.tsBuyNow = function(id, name, price, image) {
        var cart = _tsGetCart();
        var existing = cart.find(function(item) { return item.id == id; });
        if (existing) {
            existing.quantity = (parseInt(existing.quantity) || 1) + 1;
        } else {
            cart.push({
                id: id,
                name: name,
                price: parseFloat(price),
                image: image,
                quantity: 1
            });
        }
        _tsSaveCart(cart);
        _tsUpdateCartCount();
        window.location.href = '<?php echo $ts_base_url; ?>/checkout';
    };

    // ===== Init cart count on load =====
    document.addEventListener('DOMContentLoaded', function() {
        _tsUpdateCartCount();
    });
})();
</script>