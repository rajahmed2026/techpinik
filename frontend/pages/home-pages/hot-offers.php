<?php
// ============================================================
// HOT OFFERS - Reusable Component
// ============================================================

if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$ho_base_url = rtrim(SITE_URL, '/');

if (!isset($conn) || !$conn) {
    if (!function_exists('getDB')) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
        require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
    }
    $conn = getDB();
}

$ho_products = [];
if (isset($conn) && $conn) {
    $ho_query = "SELECT p.*, 
        (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
        FROM products p 
        WHERE p.status = 'active' AND p.show_in_hot_offers = 1 
        ORDER BY p.created_at DESC 
        LIMIT 10";
    $ho_result = $conn->query($ho_query);
    if ($ho_result && $ho_result->num_rows > 0) {
        while ($row = $ho_result->fetch_assoc()) {
            $ho_products[] = $row;
        }
    }
}

if (empty($ho_products)) {
    return;
}

$ho_section_id = 'hot-offers-' . uniqid();
?>

<div class="hot-offers-section" data-ho-id="<?php echo $ho_section_id; ?>">
    <div class="container-main">
        <div class="section-header">
            <h2 class="section-title"><span class="title-icon"></span> Hot Offers</h2>
            <a href="<?php echo $ho_base_url; ?>/shop" class="view-all-btn">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="products-grid products-grid-5">
            <?php foreach ($ho_products as $product):
                $ho_image_url = !empty($product['primary_image'])
                    ? (strpos($product['primary_image'], 'http') === 0
                        ? $product['primary_image']
                        : $ho_base_url . '/' . ltrim($product['primary_image'], '/'))
                    : $ho_base_url . '/assets/images/no-image.png';

                $ho_is_out_of_stock = ($product['stock'] ?? 0) <= 0;
                $ho_has_compare = !empty($product['compare_price']) && $product['compare_price'] > $product['price'];
                $ho_discount = $ho_has_compare
                    ? round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100)
                    : 0;

                $ho_detail_url = $ho_base_url . '/detail?id=' . (int)$product['id'];
                $ho_name_esc = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8');
                $ho_image_esc = htmlspecialchars($product['primary_image'] ?? '', ENT_QUOTES, 'UTF-8');
            ?>
            <div class="product-card" 
                 onclick="window.location.href='<?php echo $ho_detail_url; ?>'"
                 style="cursor:pointer;"
                 data-id="<?php echo (int)$product['id']; ?>"
                 data-name="<?php echo $ho_name_esc; ?>"
                 data-price="<?php echo (float)$product['price']; ?>"
                 data-image="<?php echo $ho_image_esc; ?>"
                 data-stock="<?php echo (int)($product['stock'] ?? 0); ?>">

                <?php if ($ho_discount > 0): ?>
                <span class="product-badge badge-offer">-<?php echo (int)$ho_discount; ?>%</span>
                <?php endif; ?>

                <?php if ($ho_is_out_of_stock): ?>
                <span class="product-badge badge-stock">Out of Stock</span>
                <?php endif; ?>

                <div class="product-img">
                    <img src="<?php echo htmlspecialchars($ho_image_url, ENT_QUOTES, 'UTF-8'); ?>" 
                         alt="<?php echo $ho_name_esc; ?>" 
                         onerror="this.src='<?php echo $ho_base_url; ?>/assets/images/no-image.png'">
                </div>

                <div class="product-info">
                    <h3 class="product-title"><?php echo $ho_name_esc; ?></h3>
                    <div class="price-section">
                        <span class="current-price">৳<?php echo number_format((float)$product['price'], 0); ?></span>
                        <?php if ($ho_has_compare): ?>
                        <span class="old-price">৳<?php echo number_format((float)$product['compare_price'], 0); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="product-buttons">
                        <?php if ($ho_is_out_of_stock): ?>
                        <button class="btn-out-of-stock" disabled onclick="event.stopPropagation();">
                            <i class="fas fa-ban"></i> Out of Stock
                        </button>
                        <?php else: ?>
                        <button class="buy-now-btn" 
                                onclick="event.stopPropagation(); hoBuyNow(this)">
                            <i class="fas fa-bolt"></i> Buy Now
                        </button>
                        <button class="cart-icon-btn" 
                                onclick="event.stopPropagation(); hoAddToCart(this)">
                            <i class="fas fa-cart-plus"></i>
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
.hot-offers-section {
    width: 100%;
    padding: 40px 0;
    background: #f8f9fa;
    overflow: hidden;
}

.hot-offers-section .container-main {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 30px;
    width: 100%;
}

.hot-offers-section .section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 10px;
    border-bottom: 3px solid #e8ecf1;
    padding-bottom: 12px;
}

.hot-offers-section .section-title {
    font-size: 24px;
    font-weight: 700;
    color: #ffb84d;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.hot-offers-section .section-title .title-icon {
    color: #ffb84d;
}

.hot-offers-section .view-all-btn {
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

.hot-offers-section .view-all-btn:hover {
    background: #0b5ed7;
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
}

.hot-offers-section .products-grid {
    display: grid;
    gap: 20px;
}

.hot-offers-section .products-grid-5 {
    grid-template-columns: repeat(5, 1fr);
}

.hot-offers-section .product-card {
    background: #ffffff;
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    border: 1px solid #e8ecf1;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    min-height: 300px;
    position: relative;
}

.hot-offers-section .product-card:hover {
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
    transform: translateY(-4px);
    border-color: #ffb84d;
}

.hot-offers-section .product-img {
    position: relative;
    width: 100%;
    height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #ffffff;
    overflow: hidden;
    padding: 15px;
}

.hot-offers-section .product-img img {
    max-width: 80%;
    max-height: 85%;
    object-fit: contain;
    transition: transform 0.4s ease;
}

.hot-offers-section .product-card:hover .product-img img {
    transform: scale(1.05);
}

.hot-offers-section .product-badge {
    position: absolute;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    z-index: 2;
    text-transform: uppercase;
}

.hot-offers-section .badge-offer {
    top: 12px;
    left: 12px;
    background: #dc3545;
    color: #fff;
}

.hot-offers-section .badge-stock {
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: rgba(220, 53, 69, 0.9);
    color: #fff;
    padding: 6px 16px;
    font-size: 12px;
}

.hot-offers-section .product-info {
    padding: 14px 16px 16px;
    text-align: center;
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.hot-offers-section .product-title {
    font-size: 14px;
    font-weight: 600;
    color: #1a1a2e;
    margin-bottom: 8px;
    min-height: 40px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    line-height: 1.4;
}

.hot-offers-section .product-card:hover .product-title {
    color: #ffb84d;
}

.hot-offers-section .price-section {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 12px;
}

.hot-offers-section .current-price {
    font-size: 18px;
    font-weight: 700;
    color: #dc3545;
}

.hot-offers-section .old-price {
    font-size: 13px;
    color: #999;
    text-decoration: line-through;
}

.hot-offers-section .product-buttons {
    display: flex;
    gap: 8px;
    margin-top: auto;
    padding-top: 10px;
    border-top: 1px solid #f0f0f0;
}

.hot-offers-section .buy-now-btn {
    flex: 1;
    background: #ffb84d;
    color: #fff;
    border: none;
    padding: 8px 12px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    font-family: inherit;
}

.hot-offers-section .buy-now-btn:hover {
    background: #0b5ed7;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
}

.hot-offers-section .buy-now-btn i { font-size: 11px; }

.hot-offers-section .cart-icon-btn {
    background: #f8f9fa;
    color: #1a1a2e;
    border: 1px solid #e8ecf1;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 13px;
}

.hot-offers-section .cart-icon-btn:hover {
    background: #ffb84d;
    color: #fff;
    border-color: #ffb84d;
    transform: translateY(-2px);
}

.hot-offers-section .btn-out-of-stock {
    flex: 1;
    background: #e9ecef;
    color: #6c757d;
    border: none;
    padding: 8px 12px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    cursor: not-allowed;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    font-family: inherit;
}

@media (max-width: 1200px) {
    .hot-offers-section .container-main { padding: 0 20px; }
    .hot-offers-section .products-grid-5 { grid-template-columns: repeat(4, 1fr); }
}

@media (max-width: 992px) {
    .hot-offers-section .container-main { padding: 0 15px; }
    .hot-offers-section .products-grid-5 { grid-template-columns: repeat(3, 1fr); }
    .hot-offers-section .product-img { height: 180px; }
    .hot-offers-section .section-title { font-size: 20px; }
}

@media (max-width: 768px) {
    .hot-offers-section { padding: 25px 0; }
    .hot-offers-section .container-main { padding: 0 12px; }
    .hot-offers-section .products-grid-5 { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .hot-offers-section .product-card { min-height: 260px; border-radius: 10px; }
    .hot-offers-section .product-img { height: 160px; padding: 10px; }
    .hot-offers-section .product-title { font-size: 12px; min-height: 36px; }
    .hot-offers-section .current-price { font-size: 16px; }
    .hot-offers-section .old-price { font-size: 12px; }
    .hot-offers-section .product-info { padding: 10px 12px 14px; }
    .hot-offers-section .buy-now-btn { font-size: 10px; padding: 6px 10px; }
    .hot-offers-section .cart-icon-btn { width: 32px; height: 32px; font-size: 12px; }
    .hot-offers-section .section-title { font-size: 18px; }
    .hot-offers-section .view-all-btn { font-size: 11px; padding: 5px 16px; }
}

@media (max-width: 576px) {
    .hot-offers-section .container-main { padding: 0 10px; }
    .hot-offers-section .products-grid-5 { gap: 10px; }
    .hot-offers-section .product-card { min-height: 240px; border-radius: 8px; }
    .hot-offers-section .product-img { height: 140px; padding: 8px; }
    .hot-offers-section .product-title { font-size: 11px; min-height: 32px; }
    .hot-offers-section .current-price { font-size: 14px; }
    .hot-offers-section .old-price { font-size: 10px; }
    .hot-offers-section .product-info { padding: 8px 8px 12px; }
    .hot-offers-section .buy-now-btn { font-size: 9px; padding: 5px 8px; }
    .hot-offers-section .cart-icon-btn { width: 28px; height: 28px; font-size: 10px; }
    .hot-offers-section .btn-out-of-stock { font-size: 9px; padding: 5px 8px; }
    .hot-offers-section .section-title { font-size: 16px; }
    .hot-offers-section .view-all-btn { font-size: 10px; padding: 4px 12px; }
    .hot-offers-section .product-badge { font-size: 8px; padding: 2px 10px; }
}

@media (max-width: 400px) {
    .hot-offers-section .products-grid-5 { gap: 8px; }
    .hot-offers-section .product-card { min-height: 210px; }
    .hot-offers-section .product-img { height: 120px; padding: 6px; }
    .hot-offers-section .product-title { font-size: 10px; min-height: 28px; }
    .hot-offers-section .current-price { font-size: 13px; }
    .hot-offers-section .old-price { font-size: 9px; }
    .hot-offers-section .product-info { padding: 6px 6px 10px; }
    .hot-offers-section .buy-now-btn { font-size: 8px; padding: 4px 6px; }
    .hot-offers-section .cart-icon-btn { width: 24px; height: 24px; font-size: 9px; }
    .hot-offers-section .btn-out-of-stock { font-size: 8px; padding: 4px 6px; }
    .hot-offers-section .section-title { font-size: 14px; }
    .hot-offers-section .view-all-btn { font-size: 9px; padding: 3px 10px; }
}
</style>

<script>
(function() {
    function _hoGetCart() {
        try { return JSON.parse(localStorage.getItem('cart')) || []; }
        catch(e) { return []; }
    }
    function _hoSaveCart(cart) {
        try { localStorage.setItem('cart', JSON.stringify(cart)); } catch(e) {}
    }
    function _hoUpdateCount() {
        var cart = _hoGetCart();
        var total = cart.reduce(function(s, i) { return s + (parseInt(i.quantity) || 0); }, 0);
        document.querySelectorAll('.cart-count').forEach(function(b) {
            if (b) {
                b.innerText = total;
                b.style.display = total === 0 ? 'none' : 'flex';
            }
        });
    }
    function _hoNotify(msg, type) {
        type = type || 'success';
        var n = document.createElement('div');
        n.className = 'notification notification-' + type;
        var icon = type === 'success' ? 'fa-check-circle'
                 : type === 'warning' ? 'fa-exclamation-triangle'
                 : 'fa-info-circle';
        n.innerHTML = '<i class="fas ' + icon + '"></i><span>' + msg + '</span>';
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

    window.hoAddToCart = function(btn) {
        var card = btn.closest('.product-card');
        if (!card) return;
        var id = card.dataset.id;
        var name = card.dataset.name;
        var price = parseFloat(card.dataset.price);
        var image = card.dataset.image;

        var cart = _hoGetCart();
        var existing = cart.find(function(item) { return item.id == id; });
        if (existing) {
            existing.quantity = (parseInt(existing.quantity) || 1) + 1;
        } else {
            cart.push({ id: id, name: name, price: price, image: image, quantity: 1 });
        }
        _hoSaveCart(cart);
        _hoNotify('Product added to cart!', 'success');
        _hoUpdateCount();
    };

    window.hoBuyNow = function(btn) {
        var card = btn.closest('.product-card');
        if (!card) return;
        var id = card.dataset.id;
        var name = card.dataset.name;
        var price = parseFloat(card.dataset.price);
        var image = card.dataset.image;

        var cart = _hoGetCart();
        var existing = cart.find(function(item) { return item.id == id; });
        if (existing) {
            existing.quantity = (parseInt(existing.quantity) || 1) + 1;
        } else {
            cart.push({ id: id, name: name, price: price, image: image, quantity: 1 });
        }
        _hoSaveCart(cart);
        _hoUpdateCount();
        window.location.href = '<?php echo $ho_base_url; ?>/checkout';
    };

    document.addEventListener('DOMContentLoaded', function() {
        _hoUpdateCount();
    });
})();
</script>