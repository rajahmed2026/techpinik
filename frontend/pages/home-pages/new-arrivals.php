<?php
// ============================================================
// NEW ARRIVALS - Reusable Component
// Usage: include from any page
// ============================================================

// ===== ENSURE DEPENDENCIES =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$na_base_url = rtrim(SITE_URL, '/');

// ===== DATABASE CONNECTION =====
if (!isset($conn) || !$conn) {
    if (!function_exists('getDB')) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
        require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
    }
    $conn = getDB();
}

// ============================================================
// FETCH NEW ARRIVALS
// ============================================================
$na_products = [];
if (isset($conn) && $conn) {
    $na_query = "SELECT p.*, 
        (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
        FROM products p 
        WHERE p.status = 'active' AND p.show_in_new_arrivals = 1 
        ORDER BY p.created_at DESC 
        LIMIT 10";
    $na_result = $conn->query($na_query);
    if ($na_result && $na_result->num_rows > 0) {
        while ($row = $na_result->fetch_assoc()) {
            $na_products[] = $row;
        }
    }
}

// Skip if no products
if (empty($na_products)) {
    return;
}

// ===== UNIQUE ID =====
$na_section_id = 'new-arrivals-' . uniqid();
?>

<!-- ============================================================ -->
<!-- ===== NEW ARRIVALS ===== -->
<!-- ============================================================ -->
<div class="na-section" data-na-id="<?php echo $na_section_id; ?>">
    <div class="na-container">
        <div class="na-section-header">
            <h2 class="na-section-title">New Arrivals</h2>
            <a href="<?php echo $na_base_url; ?>/shop" class="na-view-all-btn">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="na-grid">
            <?php foreach ($na_products as $product):
                // Image
                $na_image_url = !empty($product['primary_image'])
                    ? (strpos($product['primary_image'], 'http') === 0
                        ? $product['primary_image']
                        : $na_base_url . '/' . ltrim($product['primary_image'], '/'))
                    : $na_base_url . '/assets/images/no-image.png';

                $na_is_out_of_stock = ($product['stock'] ?? 0) <= 0;
                $na_has_compare = !empty($product['compare_price']) && $product['compare_price'] > $product['price'];
                $na_discount = $na_has_compare
                    ? round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100)
                    : 0;

                $na_product_url = $na_base_url . '/detail?id=' . (int)$product['id'];
                $na_name_esc = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8');
                $na_image_esc = htmlspecialchars($product['primary_image'] ?? '', ENT_QUOTES, 'UTF-8');
            ?>
            <div class="na-card" 
                 data-id="<?php echo (int)$product['id']; ?>"
                 data-name="<?php echo $na_name_esc; ?>"
                 data-price="<?php echo (float)$product['price']; ?>"
                 data-image="<?php echo $na_image_esc; ?>"
                 data-stock="<?php echo (int)($product['stock'] ?? 0); ?>"
                 onclick="window.location.href='<?php echo $na_product_url; ?>'">

                <?php if ($na_discount > 0): ?>
                <span class="na-badge na-badge-offer">-<?php echo (int)$na_discount; ?>%</span>
                <?php endif; ?>
                <span class="na-badge na-badge-new">New</span>

                <?php if ($na_is_out_of_stock): ?>
                <span class="na-badge na-badge-stock">Out of Stock</span>
                <?php endif; ?>

                <div class="na-img">
                    <img src="<?php echo htmlspecialchars($na_image_url, ENT_QUOTES, 'UTF-8'); ?>" 
                         alt="<?php echo $na_name_esc; ?>" 
                         onerror="this.src='<?php echo $na_base_url; ?>/assets/images/no-image.png'">
                </div>

                <div class="na-info">
                    <h3 class="na-name"><?php echo $na_name_esc; ?></h3>
                    <div class="na-price-section">
                        <span class="na-current">৳<?php echo number_format((float)$product['price'], 0); ?></span>
                        <?php if ($na_has_compare): ?>
                        <span class="na-old">৳<?php echo number_format((float)$product['compare_price'], 0); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="na-buttons">
                        <?php if ($na_is_out_of_stock): ?>
                        <button class="na-btn-out" disabled>
                            <i class="fas fa-ban"></i> Out of Stock
                        </button>
                        <?php else: ?>
                        <button class="na-btn-buy" 
                                onclick="event.stopPropagation(); naBuyNow(this)">
                            <i class="fas fa-bolt"></i> Buy Now
                        </button>
                        <button class="na-btn-cart" 
                                onclick="event.stopPropagation(); naAddToCart(this)">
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
/* ============================================================ */
/* ===== NEW ARRIVALS - SECTION ===== */
/* ============================================================ */
.na-section {
    padding: 40px 0;
    background: #ffffff;
    overflow: hidden;
}

.na-section .na-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 30px;
    width: 100%;
}

/* ===== SECTION HEADER ===== */
.na-section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
    padding-bottom: 12px;
    border-bottom: 3px solid #e8ecf1;
    flex-wrap: wrap;
    gap: 10px;
}

.na-section-title {
    font-size: 24px;
    font-weight: 700;
    color: #ffb84d;
    margin: 0;
}

.na-view-all-btn {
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

.na-view-all-btn:hover {
    background: #0b5ed7;
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
}

/* ===== GRID ===== */
.na-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 18px;
}

/* ===== CARD ===== */
.na-card {
    background: #ffffff;
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    border: 1px solid #e8ecf1;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    min-height: 290px;
    position: relative;
}

.na-card:hover {
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
    transform: translateY(-4px);
    border-color: #ffb84d;
}

/* ===== BADGES ===== */
.na-badge {
    position: absolute;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 9px;
    font-weight: 700;
    z-index: 2;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.na-badge-offer {
    top: 10px;
    left: 10px;
    background: #dc3545;
    color: #fff;
}

.na-badge-new {
    top: 10px;
    right: 10px;
    background: #ffb84d;
    color: #fff;
}

.na-badge-stock {
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: rgba(220, 53, 69, 0.92);
    color: #fff;
    padding: 5px 14px;
    font-size: 11px;
    border-radius: 20px;
}

/* ===== IMAGE ===== */
.na-img {
    position: relative;
    width: 100%;
    height: 175px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #ffffff;
    overflow: hidden;
    padding: 12px;
}

.na-img img {
    max-width: 80%;
    max-height: 85%;
    object-fit: contain;
    transition: transform 0.4s ease;
}

.na-card:hover .na-img img {
    transform: scale(1.05);
}

/* ===== INFO ===== */
.na-info {
    padding: 12px 14px 14px;
    text-align: center;
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.na-name {
    font-size: 13px;
    font-weight: 600;
    color: #1a1a2e;
    margin: 0 0 8px;
    min-height: 36px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    line-height: 1.4;
}

.na-card:hover .na-name {
    color: #ffb84d;
}

.na-price-section {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 10px;
}

.na-current {
    font-size: 17px;
    font-weight: 700;
    color: #dc3545;
}

.na-old {
    font-size: 12px;
    color: #999;
    text-decoration: line-through;
}

/* ===== BUTTONS ===== */
.na-buttons {
    display: flex;
    gap: 6px;
    margin-top: auto;
    padding-top: 10px;
    border-top: 1px solid #f0f0f0;
}

.na-btn-buy {
    flex: 1;
    background: #ffb84d;
    color: #fff;
    border: none;
    padding: 7px 10px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    font-family: inherit;
}

.na-btn-buy:hover {
    background: #0b5ed7;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
}

.na-btn-buy i { font-size: 10px; }

.na-btn-cart {
    background: #f8f9fa;
    color: #1a1a2e;
    border: 1px solid #e8ecf1;
    width: 34px;
    height: 34px;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 12px;
}

.na-btn-cart:hover {
    background: #ffb84d;
    color: #fff;
    border-color: #ffb84d;
    transform: translateY(-2px);
}

.na-btn-out {
    flex: 1;
    background: #e9ecef;
    color: #6c757d;
    border: none;
    padding: 7px 10px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 600;
    cursor: not-allowed;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    font-family: inherit;
}

/* ============================================================ */
/* ===== RESPONSIVE ===== */
/* ============================================================ */
@media (max-width: 1200px) {
    .na-section .na-container { padding: 0 20px; }
    .na-grid { grid-template-columns: repeat(4, 1fr); gap: 16px; }
    .na-img { height: 155px; }
}

@media (max-width: 992px) {
    .na-section .na-container { padding: 0 15px; }
    .na-grid { grid-template-columns: repeat(3, 1fr); gap: 14px; }
    .na-img { height: 150px; }
    .na-section-title { font-size: 20px; }
    .na-name { font-size: 12px; min-height: 34px; }
    .na-current { font-size: 16px; }
}

@media (max-width: 768px) {
    .na-section { padding: 25px 0; }
    .na-section .na-container { padding: 0 12px; }

    .na-section-header { margin-bottom: 16px; padding-bottom: 10px; }
    .na-section-title { font-size: 18px; }
    .na-view-all-btn { font-size: 11px; padding: 5px 14px; }

    .na-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .na-card {
        min-height: 240px;
        border-radius: 10px;
    }

    .na-img { height: 135px; padding: 10px; }

    .na-name {
        font-size: 11.5px;
        min-height: 32px;
        margin-bottom: 6px;
    }

    .na-current { font-size: 15px; }
    .na-old { font-size: 11px; }
    .na-price-section { gap: 5px; margin-bottom: 8px; }

    .na-btn-buy {
        padding: 6px 8px;
        font-size: 10px;
        gap: 4px;
    }
    .na-btn-buy i { font-size: 9px; }

    .na-btn-cart {
        width: 30px;
        height: 30px;
        font-size: 11px;
    }

    .na-btn-out { font-size: 10px; padding: 6px 8px; }

    .na-badge { font-size: 8px; padding: 2px 7px; }
    .na-badge-offer { top: 6px; left: 6px; }
    .na-badge-new { top: 6px; right: 6px; }
    .na-badge-stock { font-size: 10px; padding: 4px 10px; }
}

@media (max-width: 576px) {
    .na-section .na-container { padding: 0 10px; }
    .na-grid { gap: 8px; }

    .na-card { min-height: 220px; }
    .na-img { height: 120px; padding: 8px; }

    .na-name {
        font-size: 10.5px;
        min-height: 28px;
    }

    .na-current { font-size: 14px; }
    .na-old { font-size: 10px; }

    .na-btn-buy {
        padding: 5px 6px;
        font-size: 9px;
    }
    .na-btn-buy i { font-size: 8px; }

    .na-btn-cart {
        width: 26px;
        height: 26px;
        font-size: 10px;
    }

    .na-btn-out { font-size: 9px; padding: 5px 6px; }
}

@media (max-width: 400px) {
    .na-grid { gap: 6px; }
    .na-card { min-height: 200px; }
    .na-img { height: 105px; padding: 6px; }
    .na-name { font-size: 10px; min-height: 26px; }
    .na-current { font-size: 13px; }
    .na-old { font-size: 9px; }
    .na-btn-buy { padding: 4px 5px; font-size: 8px; }
    .na-btn-cart { width: 24px; height: 24px; font-size: 9px; }
    .na-btn-out { font-size: 8px; padding: 4px 5px; }
}
</style>

<script>
/* ============================================================
   NEW ARRIVALS - Cart / Buy handlers (namespaced)
   ============================================================ */
(function() {
    // ===== Cart helpers =====
    function _naGetCart() {
        try { return JSON.parse(localStorage.getItem('cart')) || []; }
        catch(e) { return []; }
    }
    function _naSaveCart(cart) {
        try { localStorage.setItem('cart', JSON.stringify(cart)); } catch(e) {}
    }
    function _naUpdateCount() {
        var cart = _naGetCart();
        var total = cart.reduce(function(s, i) { return s + (parseInt(i.quantity) || 0); }, 0);
        document.querySelectorAll('.cart-count').forEach(function(b) {
            if (b) {
                b.innerText = total;
                b.style.display = total === 0 ? 'none' : 'flex';
            }
        });
    }
    function _naNotify(msg, type) {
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

    // ===== Card-based add to cart =====
    window.naAddToCart = function(btn) {
        var card = btn.closest('.na-card');
        if (!card) return;
        var id = card.dataset.id;
        var name = card.dataset.name;
        var price = parseFloat(card.dataset.price);
        var image = card.dataset.image;

        var cart = _naGetCart();
        var existing = cart.find(function(item) { return item.id == id; });
        if (existing) {
            existing.quantity = (parseInt(existing.quantity) || 1) + 1;
        } else {
            cart.push({ id: id, name: name, price: price, image: image, quantity: 1 });
        }
        _naSaveCart(cart);
        _naNotify('Product added to cart!', 'success');
        _naUpdateCount();
    };

    // ===== Card-based buy now =====
    window.naBuyNow = function(btn) {
        var card = btn.closest('.na-card');
        if (!card) return;
        var id = card.dataset.id;
        var name = card.dataset.name;
        var price = parseFloat(card.dataset.price);
        var image = card.dataset.image;

        var cart = _naGetCart();
        var existing = cart.find(function(item) { return item.id == id; });
        if (existing) {
            existing.quantity = (parseInt(existing.quantity) || 1) + 1;
        } else {
            cart.push({ id: id, name: name, price: price, image: image, quantity: 1 });
        }
        _naSaveCart(cart);
        _naUpdateCount();
        window.location.href = '<?php echo $na_base_url; ?>/checkout';
    };

    // ===== Init =====
    document.addEventListener('DOMContentLoaded', function() {
        _naUpdateCount();
    });
})();
</script>