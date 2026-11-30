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

// ⚡ HELPER: Detail URL (404-মুক্ত, ?id= নেই)
function search_make_ascii_slug($text) {
    $text = trim((string)$text);
    if ($text === '') return '';
    $slug = strtolower($text);
    $slug = preg_replace('/[^a-z0-9\s-]+/', '', $slug);
    $slug = preg_replace('/[\s-]+/', '-', $slug);
    return trim($slug, '-');
}

function search_get_detail_url($id, $name, $base_url) {
    $slug = search_make_ascii_slug($name);
    if (empty($slug) || strlen($slug) < 3) {
        return rtrim($base_url, '/') . '/detail/product-' . (int)$id;
    }
    return rtrim($base_url, '/') . '/detail/' . $slug;
}

// ==================== AJAX SEARCH HANDLER ====================
if(isset($_GET['ajax_search'])) {
    header('Content-Type: application/json');
    $search = trim($_GET['q'] ?? '');
    
    if(empty($search)) {
        echo json_encode(['success' => false, 'data' => [], 'total' => 0]);
        exit;
    }
    
    $search_escaped = $conn->real_escape_string($search);
    
    $sql = "SELECT p.*, 
              (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
              FROM products p 
              WHERE p.status = 'active' 
              AND (p.name LIKE '%$search_escaped%' 
                   OR p.product_code LIKE '%$search_escaped%' 
                   OR p.description LIKE '%$search_escaped%')
              ORDER BY p.id DESC LIMIT 20";
    
    $result = $conn->query($sql);
    $products = [];
    
    if($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $img_url = $base_url . '/assets/images/no-image.png';
            if(!empty($row['primary_image'])) {
                $img_url = $base_url . '/' . ltrim($row['primary_image'], '/');
            }
            
            $detail_url = search_get_detail_url($row['id'], $row['name'], $base_url);
            
            $products[] = [
                'id' => (int)$row['id'],
                'name' => $row['name'],
                'price' => number_format($row['price'], 0),
                'image' => $img_url,
                'url' => $detail_url
            ];
        }
    }
    
    echo json_encode(['success' => true, 'data' => $products, 'total' => count($products)]);
    exit;
}

// ==================== NORMAL SEARCH PAGE ====================
$search_q = isset($_GET['q']) ? trim($_GET['q']) : '';

$search_results = [];
$total_results = 0;
if(!empty($search_q)) {
    $search_escaped = $conn->real_escape_string($search_q);
    
    $sql = "SELECT p.*, 
              (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
              c.name as category_name
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id
              WHERE p.status = 'active' 
              AND (p.name LIKE '%$search_escaped%' 
                   OR p.product_code LIKE '%$search_escaped%' 
                   OR p.description LIKE '%$search_escaped%')
              ORDER BY p.id DESC LIMIT 50";
    
    $result = $conn->query($sql);
    if($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $search_results[] = $row;
        }
        $total_results = count($search_results);
    }
}

// Get product images map for fallback
$img_map = [];
$img_query = $conn->query("SELECT product_id, image_path FROM product_images WHERE is_primary = 1");
if($img_query) {
    while($img = $img_query->fetch_assoc()) {
        $img_map[$img['product_id']] = basename($img['image_path']);
    }
}

// Meta Ads: Search event
if (!empty($search_q)) {
    $meta_search_event = [
        'query' => $search_q,
        'content_ids' => array_map(function ($p) {
            return (string)$p['id'];
        }, $search_results),
    ];
}

// =============================================
// ===== INCLUDE HEADER & NAVBAR =====
// =============================================
include __DIR__ . '/../../includes/header-middle.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<!-- ===== META VIEWPORT ===== -->
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">

<!-- Search Section -->
<div class="search-page-container">
    <div class="search-header">
        <h1><i class="fas fa-search"></i> Search Results</h1>
        
        <?php if(!empty($search_q)): ?>
            <p>Showing results for: <strong>"<?php echo htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8'); ?>"</strong></p>
            <div class="search-count">Found <strong><?php echo $total_results; ?></strong> product<?php echo $total_results > 1 ? 's' : ''; ?></div>
        <?php else: ?>
            <p>Please type something to search for products.</p>
        <?php endif; ?>
    </div>
    
    <div class="search-results-grid" id="searchResultsGrid">
        <?php if(!empty($search_q)): ?>
            <?php if(!empty($search_results)): ?>
                <?php foreach($search_results as $product): 
                    $img_url = $base_url . '/assets/images/no-image.png';
                    if(!empty($product['primary_image'])) {
                        $img_url = $base_url . '/' . ltrim($product['primary_image'], '/');
                    } elseif(!empty($img_map[$product['id']])) {
                        $img_url = $base_url . '/uploads/products/' . $img_map[$product['id']];
                    }
                    $prod_name = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8');
                    $detail_url = search_get_detail_url($product['id'], $product['name'], $base_url);
                ?>
                <div class="result-card">
                    <!-- ⚡ শুধু ইমেজ ও টাইটেলে ক্লিক করলে ডিটেইলে যাবে -->
                    <div class="result-link" onclick="window.location.href='<?php echo htmlspecialchars($detail_url); ?>'">
                        <div class="result-img">
                            <img src="<?php echo $img_url; ?>" alt="<?php echo $prod_name; ?>" onerror="this.src='<?php echo $base_url; ?>/assets/images/no-image.png'">
                        </div>
                        <div class="result-title-area">
                            <div class="result-title"><?php echo $prod_name; ?></div>
                            <div class="result-price">Tk. <?php echo number_format($product['price'], 0); ?></div>
                        </div>
                    </div>
                    
                    <!-- ⚡ বাটনগুলো আলাদা — কার্ডের onclick থেকে মুক্ত -->
                    <div class="result-buttons">
                        <button type="button" 
                                class="buy-btn" 
                                onclick="goToCheckout(event, <?php echo (int)$product['id']; ?>, '<?php echo addslashes($prod_name); ?>', <?php echo (float)$product['price']; ?>, '<?php echo !empty($product['primary_image']) ? basename($product['primary_image']) : ($img_map[$product['id']] ?? ''); ?>')">
                            <i class="fas fa-bolt"></i> Buy Now
                        </button>
                        <button type="button" 
                                class="cart-btn" 
                                onclick="addToCartOnly(event, <?php echo (int)$product['id']; ?>, '<?php echo addslashes($prod_name); ?>', <?php echo (float)$product['price']; ?>, '<?php echo !empty($product['primary_image']) ? basename($product['primary_image']) : ($img_map[$product['id']] ?? ''); ?>')">
                            <i class="fas fa-cart-plus"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h3>No products found</h3>
                    <p>We couldn't find any products matching "<strong><?php echo htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8'); ?></strong>"</p>
                    <p style="margin-top:10px; font-size:12px; color:rgba(255,255,255,0.4);">Try searching with different keywords or browse our categories.</p>
                    <a href="<?php echo $base_url; ?>/" class="shop-now-btn">
                        <i class="fas fa-shopping-bag"></i>
                        <span>Continue Shopping</span>
                    </a>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-results">
                <i class="fas fa-search"></i>
                <h3>Search for products</h3>
                <p>Type something in the search bar above to find products.</p>
                <a href="<?php echo $base_url; ?>/" class="shop-now-btn">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Start Shopping</span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
* { margin: 0; padding: 0; box-sizing: border-box; }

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

.search-page-container {
    max-width: 1400px;
    margin: 30px auto;
    padding: 0 40px 50px;
    min-height: 500px;
}

.search-header {
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid rgba(255, 255, 255, 0.08);
}

.search-header h1 {
    font-size: 28px;
    font-weight: 700;
    color: #ffffff;
    margin-bottom: 10px;
}

.search-header h1 i {
    color: #ffc107;
    margin-right: 10px;
}

.search-header p {
    color: rgba(255, 255, 255, 0.6);
    font-size: 14px;
}

.search-header p strong { color: #ffc107; }

.search-count {
    color: rgba(255, 255, 255, 0.5);
    font-size: 14px;
    margin-top: 5px;
}

.search-count strong { color: #ffc107; }

.search-results-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 20px;
}

.result-card {
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(10px);
    border-radius: 16px;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid rgba(255, 255, 255, 0.06);
    display: flex;
    flex-direction: column;
}

.result-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
    border-color: rgba(255, 193, 7, 0.3);
}

/* ⚡ ক্লিকেবল অংশ (ইমেজ + টাইটেল + প্রাইস) */
.result-link {
    cursor: pointer;
    display: block;
}

.result-img {
    width: 100%;
    height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #ffffff;
    padding: 15px;
}

.result-img img {
    max-width: 80%;
    max-height: 150px;
    object-fit: contain;
}

.result-title-area {
    padding: 15px 15px 8px;
    text-align: center;
}

.result-title {
    font-size: 14px;
    font-weight: 600;
    color: #ffffff;
    margin-bottom: 8px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 40px;
    line-height: 1.4;
}

.result-price {
    font-size: 18px;
    font-weight: 700;
    color: #ffc107;
}

/* ⚡ বাটনগুলো (কার্ডের onclick থেকে সম্পূর্ণ আলাদা) */
.result-buttons {
    display: flex;
    gap: 10px;
    padding: 0 15px 15px;
    margin-top: auto;
}

.result-buttons .buy-btn {
    flex: 1;
    background: linear-gradient(135deg, #ffc107, #f0a500);
    color: #1f0554;
    border: none;
    padding: 9px 12px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 700;
    text-align: center;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    transition: all 0.3s ease;
    position: relative;
    z-index: 5;
    font-family: inherit;
}

.result-buttons .buy-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(255, 193, 7, 0.4);
}

.result-buttons .buy-btn i { font-size: 11px; }

.result-buttons .cart-btn {
    background: rgba(255, 255, 255, 0.08);
    color: #fff;
    border: 1px solid rgba(255, 255, 255, 0.1);
    padding: 9px 14px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.3s ease;
    position: relative;
    z-index: 5;
    flex-shrink: 0;
    font-family: inherit;
}

.result-buttons .cart-btn:hover {
    background: rgba(255, 193, 7, 0.2);
    color: #ffc107;
    border-color: #ffc107;
    transform: translateY(-2px);
}

.no-results {
    text-align: center;
    padding: 80px 20px;
    grid-column: 1 / -1;
}

.no-results i {
    font-size: 80px;
    color: rgba(255, 255, 255, 0.08);
    margin-bottom: 20px;
    display: block;
}

.no-results h3 {
    font-size: 28px;
    color: #ffffff;
    margin-bottom: 10px;
}

.no-results p {
    color: rgba(255, 255, 255, 0.5);
    font-size: 14px;
    max-width: 500px;
    margin: 0 auto;
}

.no-results p strong { color: #ffc107; }

.shop-now-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-top: 25px;
    background: linear-gradient(135deg, #00CEE5, #4B20DE);
    color: #ffffff;
    padding: 12px 32px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    font-size: 15px;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    border: 2px solid rgba(255, 255, 255, 0.1);
    cursor: pointer;
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0, 206, 229, 0.3);
    min-width: 180px;
    min-height: 50px;
    animation: pulse-glow 2s ease-in-out infinite;
}

.shop-now-btn i { font-size: 18px; }
.shop-now-btn span { white-space: nowrap; }

.shop-now-btn:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 8px 30px rgba(0, 206, 229, 0.5);
    background: linear-gradient(135deg, #4B20DE, #00CEE5);
    border-color: rgba(255, 255, 255, 0.3);
    animation: none;
}

@keyframes pulse-glow {
    0% { box-shadow: 0 4px 15px rgba(0, 206, 229, 0.3); }
    50% { box-shadow: 0 4px 25px rgba(0, 206, 229, 0.6); }
    100% { box-shadow: 0 4px 15px rgba(0, 206, 229, 0.3); }
}

.notification {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: rgba(0, 206, 229, 0.95);
    color: #fff;
    padding: 12px 20px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 10px;
    z-index: 99999;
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

@media (max-width: 1200px) {
    .search-results-grid { grid-template-columns: repeat(4, 1fr); }
}

@media (max-width: 992px) {
    .search-page-container { padding: 30px 20px; }
    .search-results-grid { grid-template-columns: repeat(3, 1fr); gap: 15px; }
    .search-header h1 { font-size: 24px; }
}

@media (max-width: 768px) {
    .search-page-container { padding: 20px 15px; margin: 15px auto; }
    .search-results-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
    .search-header h1 { font-size: 22px; }
    .search-header p { font-size: 13px; }
    .result-img { height: 160px; }
    .result-img img { max-height: 120px; }
    .result-title { font-size: 13px; min-height: 34px; }
    .result-price { font-size: 16px; }
    .no-results h3 { font-size: 22px; }
    .no-results i { font-size: 60px; }
}

@media (max-width: 480px) {
    .search-results-grid { grid-template-columns: 1fr; }
    .result-img { height: 200px; }
    .result-img img { max-height: 150px; }
    .search-header h1 { font-size: 18px; }
    .result-title { font-size: 14px; }
    .result-price { font-size: 18px; }
    .result-buttons .buy-btn { font-size: 12px; padding: 8px 10px; }
    .result-buttons .cart-btn { font-size: 12px; padding: 8px 12px; }
    .notification {
        bottom: 16px;
        right: 16px;
        padding: 10px 16px;
        font-size: 12px;
        max-width: 280px;
    }
}
</style>

<script>
// ⚡ Buy Now — সরাসরি চেকআউটে যাবে
function goToCheckout(event, productId, productName, productPrice, productImage) {
    // ক্লিক ইভেন্ট পুরোপুরি থামাও
    event.preventDefault();
    event.stopPropagation();
    event.stopImmediatePropagation();
    
    // কার্টে যোগ করি
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let existingItem = cart.find(item => item.id == productId);
    
    if(existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ 
            id: productId, 
            name: productName, 
            price: parseFloat(productPrice), 
            image: productImage || '', 
            quantity: 1 
        });
    }
    
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartCount();
    updateSidebarCart();
    
    // Checkout পেজে নিয়ে যাও
    setTimeout(function() {
        window.location.href = '<?php echo $base_url; ?>/checkout';
    }, 50);
    
    return false;
}

// ⚡ Add to Cart — শুধু কার্টে যোগ, ডিটেইলে যাবে না
function addToCartOnly(event, productId, productName, productPrice, productImage) {
    event.preventDefault();
    event.stopPropagation();
    event.stopImmediatePropagation();
    
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let existingItem = cart.find(item => item.id == productId);
    
    if(existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ 
            id: productId, 
            name: productName, 
            price: parseFloat(productPrice), 
            image: productImage || '', 
            quantity: 1 
        });
    }
    
    localStorage.setItem('cart', JSON.stringify(cart));
    showNotification(productName + ' added to cart!', 'success');
    updateCartCount();
    updateSidebarCart();
    
    return false;
}

// ===== SHOW NOTIFICATION =====
function showNotification(msg, type) {
    let old = document.querySelector('.notification');
    if(old) old.remove();
    
    let n = document.createElement('div');
    n.className = 'notification notification-' + type;
    let icon = type === 'success' ? 'fa-check-circle' : type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';
    n.innerHTML = '<i class="fas ' + icon + '"></i><span>' + msg + '</span>';
    document.body.appendChild(n);
    
    setTimeout(function() { n.classList.add('show'); }, 50);
    setTimeout(function() {
        n.classList.remove('show');
        setTimeout(function() { n.remove(); }, 300);
    }, 3000);
}

// ===== UPDATE CART COUNT =====
function updateCartCount() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let total = cart.reduce(function(s, i) { return s + i.quantity; }, 0);
    document.querySelectorAll('.cart-count').forEach(function(el) {
        if(el) {
            el.innerText = total;
            if(total === 0) {
                el.style.display = 'none';
            } else {
                el.style.display = 'flex';
                el.classList.add('show');
            }
        }
    });
}

// ===== UPDATE SIDEBAR CART =====
function updateSidebarCart() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let total = cart.reduce(function(s, i) { return s + i.quantity; }, 0);
    document.querySelectorAll('.cart-count, .sidebar-cart-count').forEach(function(el) {
        if(el) {
            el.innerText = total;
            if(total === 0) {
                el.style.display = 'none';
            } else {
                el.style.display = 'flex';
                el.classList.add('show');
            }
        }
    });
}

// ===== DOM READY =====
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    updateSidebarCart();
    
    window.addEventListener('storage', function(e) {
        if(e.key === 'cart') {
            updateCartCount();
            updateSidebarCart();
        }
    });
});
</script>

<?php include __DIR__ . '/../../includes/sidebar-icons.php'; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>