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

<!-- Wishlist Section -->
<div class="wishlist-section">
    <div class="wishlist-container">
        <div class="wishlist-header-title">
            <h1><i class="fas fa-heart"></i> My Wishlist</h1>
            <p>Products you've saved for later</p>
        </div>
        
        <div class="wishlist-wrapper" id="wishlistWrapper">
            <div class="wishlist-loading">
                <i class="fas fa-spinner fa-spin"></i> Loading wishlist...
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

.wishlist-section {
    padding: 40px 0;
    min-height: calc(100vh - 200px);
}
.wishlist-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
    width: 100%;
}
.wishlist-header-title {
    margin-bottom: 30px;
}
.wishlist-header-title h1 {
    font-size: 28px;
    font-weight: 700;
    color: #ffffff;
    margin-bottom: 8px;
}
.wishlist-header-title h1 i {
    color: #ff6b6b;
    margin-right: 10px;
}
.wishlist-header-title p {
    color: rgba(255,255,255,0.5);
    font-size: 14px;
}
.wishlist-loading {
    text-align: center;
    padding: 60px;
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(10px);
    border-radius: 16px;
    color: rgba(255,255,255,0.5);
    border: 1px solid rgba(255,255,255,0.08);
}
.wishlist-loading i {
    font-size: 40px;
    margin-bottom: 15px;
    display: block;
}

/* ===== WISHLIST GRID ===== */
.wishlist-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.wishlist-card {
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(10px);
    border-radius: 16px;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid rgba(255,255,255,0.08);
    display: flex;
    flex-direction: column;
}
.wishlist-card:hover {
    transform: translateY(-6px);
    border-color: rgba(255,107,107,0.3);
    box-shadow: 0 12px 40px rgba(0,0,0,0.2);
}

.wishlist-img {
    position: relative;
    height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #ffffff;
    padding: 15px;
    border-bottom: 1px solid rgba(255,255,255,0.06);
}
.wishlist-img img {
    max-width: 80%;
    max-height: 80%;
    object-fit: contain;
}

.wishlist-remove {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(8px);
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: rgba(255,255,255,0.4);
    transition: all 0.3s ease;
    border: 1px solid rgba(255,255,255,0.08);
}
.wishlist-remove:hover {
    background: rgba(255,68,68,0.2);
    color: #ff4444;
    border-color: #ff4444;
    transform: scale(1.1);
}

.wishlist-info {
    padding: 15px;
    text-align: center;
    flex: 1;
    display: flex;
    flex-direction: column;
}
.wishlist-title {
    font-size: 14px;
    font-weight: 600;
    color: #ffffff;
    margin-bottom: 8px;
    min-height: 40px;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.wishlist-price {
    font-size: 18px;
    font-weight: 700;
    color: #ffc107;
    margin-bottom: 12px;
}
.wishlist-buttons {
    display: flex;
    gap: 10px;
    margin-top: auto;
}
.add-to-cart-wishlist {
    flex: 1;
    background: linear-gradient(135deg, #ffc107, #f0a500);
    color: #1f0554;
    border: none;
    padding: 10px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
.add-to-cart-wishlist:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(255,193,7,0.3);
}
.remove-from-wishlist-btn {
    background: rgba(255,68,68,0.15);
    color: #ff6b6b;
    border: 1px solid rgba(255,68,68,0.2);
    padding: 8px 14px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
.remove-from-wishlist-btn:hover {
    background: rgba(255,68,68,0.25);
    transform: scale(1.05);
}

/* ===== EMPTY WISHLIST - COMPARE পেইজের মতো স্টাইল ===== */
.empty-wishlist {
    text-align: center;
    padding: 60px 20px;
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    border: 1px solid rgba(255,255,255,0.08);
    max-width: 500px;
    margin: 0 auto;
}
.empty-wishlist i {
    font-size: 80px;
    color: rgba(255,255,255,0.15);
    margin-bottom: 20px;
    display: block;
}
.empty-wishlist h3 {
    font-size: 24px;
    color: #ffffff;
    margin-bottom: 10px;
}
.empty-wishlist p {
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

#wishlistWrapper:has(.empty-wishlist) {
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

/* ===== RESPONSIVE ===== */
@media (max-width: 1200px) {
    .wishlist-grid { grid-template-columns: repeat(3, 1fr); gap: 18px; }
    .wishlist-container { padding: 0 30px; }
}
@media (max-width: 992px) {
    .wishlist-grid { grid-template-columns: repeat(2, 1fr); gap: 15px; }
    .wishlist-container { padding: 0 20px; }
}
@media (max-width: 768px) {
    .wishlist-section { padding: 30px 0; }
    .wishlist-container { padding: 0 15px; }
    .wishlist-header-title h1 { font-size: 24px; }
    .wishlist-img { height: 170px; }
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
@media (max-width: 480px) {
    .wishlist-grid { grid-template-columns: 1fr; gap: 12px; }
    .wishlist-img { height: 200px; }
    .empty-wishlist { padding: 30px 15px; }
    .empty-wishlist i { font-size: 60px; }
    .empty-wishlist h3 { font-size: 20px; }
    .wishlist-buttons { flex-direction: column; }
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
</style>

<script>
const productImageMap = <?php echo json_encode($product_images_map); ?>;
const SITE_URL = '<?php echo $base_url; ?>/';

function getProductImage(productId) {
    if(productImageMap[productId]) {
        return SITE_URL + 'uploads/products/' + productImageMap[productId];
    }
    return SITE_URL + 'assets/images/no-image.png';
}

function formatPrice(amount) {
    return 'Tk. ' + parseFloat(amount).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}

function loadWishlist() {
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    let wrapper = document.getElementById('wishlistWrapper');
    
    if(!wishlist || wishlist.length === 0) {
        wrapper.innerHTML = `
            <div style="display: flex; justify-content: center; align-items: center; min-height: 400px; width: 100%;">
                <div class="empty-wishlist">
                    <i class="far fa-heart"></i>
                    <h3>Your wishlist is empty</h3>
                    <p>Start adding your favorite products to wishlist</p>
                    <a href="<?php echo $base_url; ?>/" class="shop-now-btn-sm">
                        <i class="fas fa-arrow-left"></i>
                        <span>Start Shopping</span>
                    </a>
                </div>
            </div>
        `;
        updateWishlistCount();
        return;
    }
    
    let html = `<div class="wishlist-grid">`;
    
    for(let i = 0; i < wishlist.length; i++) {
        let item = wishlist[i];
        let imgSrc = getProductImage(parseInt(item.id));
        
        html += `
            <div class="wishlist-card" data-id="${item.id}">
                <div class="wishlist-img">
                    <img src="${imgSrc}" onerror="this.src='${SITE_URL}assets/images/no-image.png'" alt="${item.name}">
                </div>
                <div class="wishlist-info">
                    <h3 class="wishlist-title">${item.name.substring(0, 45)}</h3>
                    <div class="wishlist-price">${formatPrice(item.price)}</div>
                    <div class="wishlist-buttons">
                        <button class="add-to-cart-wishlist" onclick="addToCartFromWishlistPage(${item.id})">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <button class="remove-from-wishlist-btn" onclick="removeFromWishlistPage(${item.id})">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    }
    
    html += `</div>`;
    wrapper.innerHTML = html;
    updateWishlistCount();
}

function addToCartFromWishlistPage(productId) {
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    let item = wishlist.find(i => i.id == productId);
    if(!item) return;
    
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let existingItem = cart.find(i => i.id == productId);
    
    if(existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ 
            id: productId, 
            name: item.name, 
            price: item.price, 
            image: item.image || '', 
            quantity: 1 
        });
    }
    
    localStorage.setItem('cart', JSON.stringify(cart));
    showNotification('Product added to cart!', 'success');
    updateCartCount();
    loadWishlist();
}

function removeFromWishlistPage(productId) {
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    let newWishlist = wishlist.filter(item => item.id != productId);
    localStorage.setItem('wishlist', JSON.stringify(newWishlist));
    showNotification('Product removed from wishlist!', 'info');
    loadWishlist();
    updateWishlistCount();
}

function updateWishlistCount() {
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    let count = wishlist.length;
    document.querySelectorAll('.wishlist-count').forEach(el => {
        if(el) {
            el.innerText = count;
            el.style.display = count === 0 ? 'none' : 'flex';
        }
    });
}

function updateCartCount() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let total = cart.reduce((sum, i) => sum + i.quantity, 0);
    document.querySelectorAll('.cart-count').forEach(el => {
        if(el) {
            el.innerText = total;
            el.style.display = total === 0 ? 'none' : 'flex';
        }
    });
}

function showNotification(message, type) {
    let n = document.createElement('div');
    n.className = `notification notification-${type}`;
    let icon = type === 'success' ? 'fa-check-circle' : type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';
    n.innerHTML = `<i class="fas ${icon}"></i><span>${message}</span>`;
    document.body.appendChild(n);
    setTimeout(() => n.classList.add('show'), 10);
    setTimeout(() => {
        n.classList.remove('show');
        setTimeout(() => n.remove(), 300);
    }, 3000);
}

document.addEventListener('DOMContentLoaded', function() {
    loadWishlist();
    updateCartCount();
    updateWishlistCount();
});
</script>

<?php include __DIR__ . '/../../includes/sidebar-icons.php'; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>