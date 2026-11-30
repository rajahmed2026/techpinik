<?php
// =============================================
// GAMING CATEGORY PAGE (AJAX VERSION)
// =============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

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
// ===== GET URL PARAMETERS =====
// =============================================
$active_subcategory = isset($_GET['subcategory']) ? trim((string)$_GET['subcategory']) : '';
$sort_by = isset($_GET['sort']) ? (string)$_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// =============================================
// ===== GET CATEGORY ID =====
// =============================================
$cat_query = $conn->query("SELECT id FROM categories WHERE slug = 'gaming' LIMIT 1");
$cat_row = $cat_query->fetch_assoc();
$category_id = $cat_row ? (int)$cat_row['id'] : 0;

// =============================================
// ===== GET SUBCATEGORIES =====
// =============================================
$target_subcategories = [];
if ($category_id > 0) {
    $subcat_query = $conn->query("SELECT id, name, slug FROM categories WHERE parent_id = $category_id AND status = 'active' ORDER BY order_position ASC, name ASC");
    if ($subcat_query) {
        while ($row = $subcat_query->fetch_assoc()) {
            $target_subcategories[] = $row;
        }
    }
}

// =============================================
// ===== GET CURRENT SUBCATEGORY =====
// =============================================
$selected_subcat_id = 0;
if (!empty($active_subcategory)) {
    foreach ($target_subcategories as $subcat) {
        if ($subcat['slug'] == $active_subcategory) {
            $selected_subcat_id = (int)$subcat['id'];
            break;
        }
    }
}

// =============================================
// ===== ORDER BY =====
// =============================================
$order_by = "p.created_at DESC";
switch($sort_by) {
    case 'price_low': $order_by = "p.price ASC"; break;
    case 'price_high': $order_by = "p.price DESC"; break;
    case 'name_asc': $order_by = "p.name ASC"; break;
    case 'name_desc': $order_by = "p.name DESC"; break;
    case 'oldest': $order_by = "p.created_at ASC"; break;
    default: $order_by = "p.created_at DESC";
}

// =============================================
// ===== BUILD WHERE CONDITIONS =====
// =============================================
$where_conditions = ["p.status = 'active'"];
if ($category_id > 0) {
    $where_conditions[] = "p.category_id = $category_id";
}
if ($selected_subcat_id > 0) {
    $where_conditions[] = "p.subcategory_id = $selected_subcat_id";
}
$where_sql = implode(" AND ", $where_conditions);

// =============================================
// ===== HELPER: IMAGE URL =====
// =============================================
function getImageUrl($image_path) {
    global $base_url;
    if (empty($image_path)) return $base_url . '/assets/images/no-image.png';
    return $base_url . '/' . ltrim($image_path, '/');
}

// =============================================
// ===== HELPER: GET PRODUCTS HTML =====
// =============================================
function getProductsHtml($conn, $where_sql, $order_by, $offset, $limit) {
    $products_query = "SELECT p.*, 
        (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
        sc.name as subcategory_name,
        sc.slug as subcategory_slug
        FROM products p 
        LEFT JOIN categories sc ON p.subcategory_id = sc.id
        WHERE $where_sql 
        ORDER BY $order_by 
        LIMIT $offset, $limit";
    $products = $conn->query($products_query);
    if (!$products || $products->num_rows == 0) return '';
    
    ob_start();
    while ($product = $products->fetch_assoc()): 
        $product_id = isset($product['id']) ? (int)$product['id'] : 0;
        $product_name = isset($product['name']) ? (string)$product['name'] : 'Product';
        $product_price = isset($product['price']) ? (float)$product['price'] : 0;
        $compare_price = isset($product['compare_price']) ? (float)$product['compare_price'] : 0;
        $discount = isset($product['discount_percent']) ? (int)$product['discount_percent'] : 0;
        $primary_image = isset($product['primary_image']) ? (string)$product['primary_image'] : '';
        $subcategory_name = isset($product['subcategory_name']) ? (string)$product['subcategory_name'] : 'Gaming';
        $stock = isset($product['stock']) ? (int)$product['stock'] : 0;
        $is_out_of_stock = $stock <= 0;
        $image_url = getImageUrl($primary_image);
    ?>
    <div class="product-card <?php echo $is_out_of_stock ? 'out-of-stock' : ''; ?>" data-id="<?php echo $product_id; ?>" data-name="<?php echo htmlspecialchars($product_name); ?>" data-price="<?php echo $product_price; ?>" data-image="<?php echo htmlspecialchars($primary_image); ?>" data-stock="<?php echo $stock; ?>">
        <?php if ($discount > 0): ?><div class="product-badge discount-badge">-<?php echo (int)$discount; ?>%</div><?php endif; ?>
        <?php if ($is_out_of_stock): ?><div class="product-badge stock-out-badge">Stock Out</div><?php endif; ?>
        <div class="product-img">
            <img src="<?php echo htmlspecialchars($image_url); ?>" alt="<?php echo htmlspecialchars($product_name); ?>" onerror="this.src='<?php echo $base_url; ?>/assets/images/no-image.png'">
            <div class="product-actions <?php echo $is_out_of_stock ? 'disabled' : ''; ?>">
                <button class="action-btn" title="Quick View" onclick="event.stopPropagation(); quickView(<?php echo $product_id; ?>)"><i class="fas fa-eye"></i></button>
                <button class="action-btn" title="Add to Wishlist" onclick="event.stopPropagation(); addToWishlist(this)"><i class="far fa-heart"></i></button>
                <button class="action-btn" title="Add to Compare" onclick="event.stopPropagation(); addToCompare(this)"><i class="fas fa-exchange-alt"></i></button>
                <button class="action-btn" title="<?php echo $is_out_of_stock ? 'Out of Stock' : 'Add to Cart'; ?>" onclick="event.stopPropagation(); <?php echo $is_out_of_stock ? 'showNotification(\'Out of Stock!\', \'warning\')' : 'addToCart(this)'; ?>">
                    <i class="fas <?php echo $is_out_of_stock ? 'fa-ban' : 'fa-shopping-cart'; ?>"></i>
                </button>
            </div>
        </div>
        <div class="product-info">
            <div class="product-category-tag"><?php echo htmlspecialchars($subcategory_name); ?></div>
            <h3 class="product-title"><?php echo htmlspecialchars($product_name); ?></h3>
            <div class="product-price">
                <span class="current-price">Tk <?php echo number_format($product_price, 0); ?></span>
                <?php if ($compare_price > $product_price): ?>
                <span class="old-price">Tk <?php echo number_format($compare_price, 0); ?></span>
                <?php endif; ?>
            </div>
            <div class="product-buttons">
                <?php if ($is_out_of_stock): ?>
                <button class="btn-out-of-stock" disabled><i class="fas fa-ban"></i> Out of Stock</button>
                <?php else: ?>
                <button class="buy-now-btn" onclick="event.stopPropagation(); buyNow(this)"><i class="fas fa-bolt"></i> Buy Now</button>
                <button class="add-to-cart-icon" onclick="event.stopPropagation(); addToCart(this)" title="Add to Cart">
                    <i class="fas fa-shopping-cart"></i>
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php 
    endwhile;
    return ob_get_clean();
}

// =============================================
// ===== HELPER: GET PAGINATION HTML =====
// =============================================
function getPaginationHtml($total_pages, $page) {
    if ($total_pages <= 1) return '';
    ob_start();
    ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="javascript:void(0)" onclick="goToPage(<?php echo (int)($page - 1); ?>)" class="page-link prev"><i class="fas fa-chevron-left"></i> Previous</a>
        <?php else: ?>
        <span class="page-link prev disabled"><i class="fas fa-chevron-left"></i> Previous</span>
        <?php endif; ?>
        <div class="page-numbers">
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            if ($start_page > 1) echo '<span class="page-dots">...</span>';
            for ($i = $start_page; $i <= $end_page; $i++):
            ?>
            <a href="javascript:void(0)" onclick="goToPage(<?php echo (int)$i; ?>)" class="page-link number <?php echo $i == $page ? 'active' : ''; ?>"><?php echo (int)$i; ?></a>
            <?php endfor;
            if ($end_page < $total_pages) echo '<span class="page-dots">...</span>';
            ?>
        </div>
        <?php if ($page < $total_pages): ?>
        <a href="javascript:void(0)" onclick="goToPage(<?php echo (int)($page + 1); ?>)" class="page-link next">Next <i class="fas fa-chevron-right"></i></a>
        <?php else: ?>
        <span class="page-link next disabled">Next <i class="fas fa-chevron-right"></i></span>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

// =============================================
// ===== AJAX HANDLER =====
// =============================================
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    
    $count_query = "SELECT COUNT(*) as total FROM products p WHERE $where_sql";
    $count_result = $conn->query($count_query);
    $total_products = $count_result ? (int)$count_result->fetch_assoc()['total'] : 0;
    $total_pages = ($total_products > 0) ? ceil($total_products / $limit) : 1;
    
    $html = getProductsHtml($conn, $where_sql, $order_by, $offset, $limit);
    $pagination_html = getPaginationHtml($total_pages, $page);
    
    echo json_encode([
        'success' => true,
        'html' => $html,
        'pagination' => $pagination_html,
        'total' => $total_products,
        'total_pages' => $total_pages,
        'current_page' => $page
    ]);
    exit;
}

// =============================================
// ===== GET TOTAL COUNT (INITIAL LOAD) =====
// =============================================
$count_query = "SELECT COUNT(*) as total FROM products p WHERE $where_sql";
$count_result = $conn->query($count_query);
$total_products = $count_result ? (int)$count_result->fetch_assoc()['total'] : 0;
$total_pages = ($total_products > 0) ? ceil($total_products / $limit) : 1;

// =============================================
// ===== GET PRODUCTS =====
// =============================================
$products_query = "SELECT p.*, 
    (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
    sc.name as subcategory_name,
    sc.slug as subcategory_slug
    FROM products p 
    LEFT JOIN categories sc ON p.subcategory_id = sc.id
    WHERE $where_sql 
    ORDER BY $order_by 
    LIMIT $offset, $limit";
$products = $conn->query($products_query);

// =============================================
// ===== GET PRODUCT IMAGES =====
// =============================================
$product_images_data = [];
$img_query = $conn->query("SELECT product_id, image_path FROM product_images ORDER BY is_primary DESC");
if ($img_query) {
    while ($img = $img_query->fetch_assoc()) {
        $pid = (int)$img['product_id'];
        if (!isset($product_images_data[$pid])) $product_images_data[$pid] = [];
        $product_images_data[$pid][] = (string)$img['image_path'];
    }
}

// =============================================
// ===== INCLUDE HEADER & NAVBAR =====
// =============================================
include __DIR__ . '/../includes/header-middle.php';
include __DIR__ . '/../includes/navbar.php';
?>

<!-- ===== META VIEWPORT ===== -->
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">

<!-- ============================================= -->
<!-- ===== GAMING PAGE - SHOP STYLE ===== -->
<!-- ============================================= -->
<div class="gaming-page">
    <div class="gaming-container">
        
        <!-- ===== SUBCATEGORY TABS ===== -->
        <?php if (count($target_subcategories) > 0): ?>
        <div class="category-tabs-wrapper">
            <div class="category-tabs-container">
                <div class="category-tabs" id="categoryTabs">
                    <a href="javascript:void(0)" onclick="filterSubcategory('', this)" class="cat-tab <?php echo empty($active_subcategory) ? 'active' : ''; ?>">
                        <i class="fas fa-th-list"></i>
                        <span>All</span>
                        <span class="count">(<?php echo $total_products; ?>)</span>
                    </a>
                    <?php foreach ($target_subcategories as $subcat): 
                        $is_active = ($active_subcategory == $subcat['slug']);
                        $count_query = $conn->query("SELECT COUNT(*) as cnt FROM products WHERE subcategory_id = {$subcat['id']} AND status = 'active'");
                        $count_row = $count_query->fetch_assoc();
                        $subcat_count = $count_row['cnt'] ?? 0;
                    ?>
                    <a href="javascript:void(0)" onclick="filterSubcategory('<?php echo $subcat['slug']; ?>', this)" class="cat-tab <?php echo $is_active ? 'active' : ''; ?>">
                        <i class="fas fa-tag"></i>
                        <span><?php echo htmlspecialchars($subcat['name']); ?></span>
                        <span class="count">(<?php echo $subcat_count; ?>)</span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== FILTER BAR ===== -->
        <div class="filter-bar">
            <div class="filter-left">
                <div class="filter-count">
                    <i class="fas fa-box-open"></i>
                    <span id="productCount"><?php echo (int)$total_products; ?> Products Found</span>
                </div>
            </div>
            <div class="filter-right">
                <div class="sort-by">
                    <label><i class="fas fa-sort-amount-down-alt"></i> Sort by:</label>
                    <select id="sortSelect" onchange="updateSort(this.value)">
                        <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                        <option value="oldest" <?php echo $sort_by == 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                        <option value="price_low" <?php echo $sort_by == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sort_by == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="name_asc" <?php echo $sort_by == 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                        <option value="name_desc" <?php echo $sort_by == 'name_desc' ? 'selected' : ''; ?>>Name: Z to A</option>
                    </select>
                </div>
                <div class="view-toggle">
                    <button class="view-btn active" data-view="grid" onclick="setView('grid')"><i class="fas fa-th"></i></button>
                    <button class="view-btn" data-view="list" onclick="setView('list')"><i class="fas fa-list"></i></button>
                </div>
            </div>
        </div>

        <!-- ===== PRODUCTS ===== -->
        <div class="products-container" id="productsContainer">
            <div class="products-grid" id="productsGrid">
                <?php if ($products && $products->num_rows > 0): ?>
                    <?php while ($product = $products->fetch_assoc()): 
                        $product_id = isset($product['id']) ? (int)$product['id'] : 0;
                        $product_name = isset($product['name']) ? (string)$product['name'] : 'Product';
                        $product_price = isset($product['price']) ? (float)$product['price'] : 0;
                        $compare_price = isset($product['compare_price']) ? (float)$product['compare_price'] : 0;
                        $discount = isset($product['discount_percent']) ? (int)$product['discount_percent'] : 0;
                        $primary_image = isset($product['primary_image']) ? (string)$product['primary_image'] : '';
                        $subcategory_name = isset($product['subcategory_name']) ? (string)$product['subcategory_name'] : 'Gaming';
                        $stock = isset($product['stock']) ? (int)$product['stock'] : 0;
                        $is_out_of_stock = $stock <= 0;
                        $image_url = getImageUrl($primary_image);
                    ?>
                    <div class="product-card <?php echo $is_out_of_stock ? 'out-of-stock' : ''; ?>" data-id="<?php echo $product_id; ?>" data-name="<?php echo htmlspecialchars($product_name); ?>" data-price="<?php echo $product_price; ?>" data-image="<?php echo htmlspecialchars($primary_image); ?>" data-stock="<?php echo $stock; ?>">
                        <?php if ($discount > 0): ?><div class="product-badge discount-badge">-<?php echo (int)$discount; ?>%</div><?php endif; ?>
                        <?php if ($is_out_of_stock): ?><div class="product-badge stock-out-badge">Stock Out</div><?php endif; ?>
                        <div class="product-img">
                            <img src="<?php echo htmlspecialchars($image_url); ?>" alt="<?php echo htmlspecialchars($product_name); ?>" onerror="this.src='<?php echo $base_url; ?>/assets/images/no-image.png'">
                            <div class="product-actions <?php echo $is_out_of_stock ? 'disabled' : ''; ?>">
                                <button class="action-btn" title="Quick View" onclick="event.stopPropagation(); quickView(<?php echo $product_id; ?>)"><i class="fas fa-eye"></i></button>
                                <button class="action-btn" title="Add to Wishlist" onclick="event.stopPropagation(); addToWishlist(this)"><i class="far fa-heart"></i></button>
                                <button class="action-btn" title="Add to Compare" onclick="event.stopPropagation(); addToCompare(this)"><i class="fas fa-exchange-alt"></i></button>
                                <button class="action-btn" title="<?php echo $is_out_of_stock ? 'Out of Stock' : 'Add to Cart'; ?>" onclick="event.stopPropagation(); <?php echo $is_out_of_stock ? 'showNotification(\'Out of Stock!\', \'warning\')' : 'addToCart(this)'; ?>">
                                    <i class="fas <?php echo $is_out_of_stock ? 'fa-ban' : 'fa-shopping-cart'; ?>"></i>
                                </button>
                            </div>
                        </div>
                        <div class="product-info">
                            <div class="product-category-tag"><?php echo htmlspecialchars($subcategory_name); ?></div>
                            <h3 class="product-title"><?php echo htmlspecialchars($product_name); ?></h3>
                            <div class="product-price">
                                <span class="current-price">Tk <?php echo number_format($product_price, 0); ?></span>
                                <?php if ($compare_price > $product_price): ?>
                                <span class="old-price">Tk <?php echo number_format($compare_price, 0); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="product-buttons">
                                <?php if ($is_out_of_stock): ?>
                                <button class="btn-out-of-stock" disabled><i class="fas fa-ban"></i> Out of Stock</button>
                                <?php else: ?>
                                <button class="buy-now-btn" onclick="event.stopPropagation(); buyNow(this)"><i class="fas fa-bolt"></i> Buy Now</button>
                                <button class="add-to-cart-icon" onclick="event.stopPropagation(); addToCart(this)" title="Add to Cart">
                                    <i class="fas fa-shopping-cart"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-products" style="grid-column: 1/-1;">
                        <i class="fas fa-gamepad"></i>
                        <h3>No Gaming Products Found</h3>
                        <p>No products found under this category. Please check back later.</p>
                        <a href="<?php echo $base_url; ?>/shop" class="shop-now-btn">Browse All Products</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- ===== LIST VIEW (HIDDEN INITIALLY) ===== -->
            <div class="products-list" id="productsList" style="display: none;"></div>

            <!-- ===== PAGINATION ===== -->
            <div id="paginationContainer">
                <?php echo getPaginationHtml($total_pages, $page); ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/sidebar-icons.php'; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>

<!-- ============================================= -->
<!-- ===== ALL CSS ===== -->
<!-- ============================================= -->
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; overflow-x: hidden; width: 100%; }

.gaming-container { max-width: 1300px; margin: 0 auto; padding: 0 30px; width: 100%; }
.gaming-page { padding: 30px 0 60px; background: #f0f2f5; min-height: 500px; }

/* Category Tabs */
.category-tabs-wrapper { background: #fff; border-radius: 16px; margin-bottom: 25px; padding: 12px 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); transition: all 0.3s ease; }
.category-tabs { display: flex; gap: 8px; overflow-x: auto; scroll-behavior: smooth; padding: 4px; flex-wrap: wrap; justify-content: center; }
.category-tabs::-webkit-scrollbar { height: 3px; }
.category-tabs::-webkit-scrollbar-thumb { background: #ffc107; border-radius: 3px; }
.cat-tab { display: inline-flex; align-items: center; gap: 6px; padding: 8px 22px; background: #f5f7fa; border-radius: 40px; text-decoration: none; font-size: 13px; font-weight: 600; color: #444; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); white-space: nowrap; border: 1px solid transparent; cursor: pointer; }
.cat-tab .count { font-size: 11px; color: #999; font-weight: 500; }
.cat-tab:hover { background: #1f0554; color: #fff; transform: translateY(-2px); box-shadow: 0 4px 15px rgba(31,5,84,0.15); }
.cat-tab:hover .count { color: rgba(255,255,255,0.7); }
.cat-tab.active { background: #ffc107; color: #1f0554; box-shadow: 0 4px 15px rgba(255,193,7,0.35); border-color: #ffc107; }
.cat-tab.active .count { color: #1f0554; }
.cat-tab.loading { opacity: 0.6; pointer-events: none; }

/* Filter Bar */
.filter-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 25px; padding: 14px 22px; background: #fff; border-radius: 16px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); }
.filter-left .filter-count { display: flex; align-items: center; gap: 10px; font-size: 14px; color: #555; }
.filter-left .filter-count i { color: #ffc107; font-size: 18px; }
.filter-right { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
.sort-by { display: flex; align-items: center; gap: 8px; }
.sort-by label { font-size: 13px; color: #555; }
.sort-by select { padding: 8px 14px; border: 1px solid #e0e0e0; border-radius: 10px; font-size: 13px; background: #fff; cursor: pointer; outline: none; transition: 0.3s; }
.sort-by select:focus { border-color: #ffc107; box-shadow: 0 0 0 3px rgba(255,193,7,0.1); }
.view-toggle { display: flex; gap: 5px; }
.view-btn { width: 36px; height: 36px; border-radius: 10px; border: 1px solid #e0e0e0; background: #fff; cursor: pointer; transition: 0.3s; font-size: 14px; color: #666; }
.view-btn.active { background: #1f0554; border-color: #1f0554; color: #fff; }
.view-btn:hover { border-color: #1f0554; color: #1f0554; }
.view-btn.active:hover { color: #fff; }

/* Products Grid */
.products-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 22px; min-height: 400px; transition: opacity 0.3s ease; }
.products-grid.loading { opacity: 0.5; pointer-events: none; }
.product-card { background: #fff; border-radius: 16px; overflow: hidden; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); box-shadow: 0 4px 15px rgba(0,0,0,0.06); position: relative; cursor: pointer; border: 1px solid rgba(0,0,0,0.04); max-width: 280px; margin: 0 auto; width: 100%; }
.product-card:hover { transform: translateY(-8px); box-shadow: 0 15px 40px rgba(0,0,0,0.12); border-color: #ffc107; }
.product-card.out-of-stock { opacity: 0.75; }
.product-badge { position: absolute; top: 12px; left: 12px; padding: 4px 14px; border-radius: 25px; font-size: 11px; font-weight: 700; z-index: 2; text-transform: uppercase; letter-spacing: 0.5px; }
.discount-badge { background: #e74c3c; color: #fff; animation: pulse-badge 2s ease-in-out infinite; }
@keyframes pulse-badge { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.05); } }
.stock-out-badge { background: #dc3545; color: #fff; animation: pulse-stock 1.5s ease-in-out infinite; }
@keyframes pulse-stock { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.05); } }
.product-img { position: relative; width: 100%; height: 210px; display: flex; align-items: center; justify-content: center; background: #ffffff; overflow: hidden; }
.product-img img { max-width: 85%; max-height: 85%; object-fit: contain; transition: transform 0.4s ease; }
.product-card:hover .product-img img { transform: scale(1.03); }
.product-actions { position: absolute; bottom: 0; left: 0; right: 0; display: flex; justify-content: center; gap: 8px; padding: 12px 10px; background: rgba(255,255,255,0.95); backdrop-filter: blur(8px); transform: translateY(100%); transition: 0.35s cubic-bezier(0.4, 0, 0.2, 1); border-top: 1px solid rgba(0,0,0,0.04); }
.product-actions.disabled { opacity: 0.5; pointer-events: none; }
.product-card:hover .product-actions { transform: translateY(0); }
.action-btn { width: 36px; height: 36px; border-radius: 50%; border: none; background: #1f0554; color: #fff; cursor: pointer; transition: all 0.3s ease; position: relative; font-size: 13px; }
.action-btn:hover { background: #ffc107; color: #1f0554; transform: scale(1.1) translateY(-2px); }
.action-btn::after { content: attr(title); position: absolute; bottom: 100%; left: 50%; transform: translateX(-50%) translateY(-8px); background: #1f0554; color: #fff; font-size: 9px; font-weight: 500; padding: 3px 10px; border-radius: 6px; white-space: nowrap; opacity: 0; visibility: hidden; transition: all 0.3s ease; pointer-events: none; z-index: 100; }
.action-btn:hover::after { opacity: 1; visibility: visible; transform: translateX(-50%) translateY(-5px); }
.product-info { padding: 14px 16px 18px; text-align: center; }
.product-category-tag { font-size: 10px; color: #ffc107; font-weight: 600; text-transform: uppercase; margin-bottom: 6px; letter-spacing: 0.5px; }
.product-title { font-size: 14px; font-weight: 600; color: #222; margin-bottom: 8px; line-height: 1.4; min-height: 38px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.product-price { display: flex; justify-content: center; align-items: baseline; gap: 8px; margin-bottom: 12px; }
.current-price { font-size: 18px; font-weight: 700; color: #e67e22; }
.old-price { font-size: 12px; color: #aaa; text-decoration: line-through; }
.product-buttons { display: flex; gap: 10px; }
.buy-now-btn { flex: 1; padding: 9px 14px; border-radius: 30px; border: none; background: linear-gradient(135deg, #ffc107, #f0a500); color: #1f0554; font-weight: 700; font-size: 12px; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; gap: 5px; }
.buy-now-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(255,193,7,0.3); }
.add-to-cart-icon { width: 38px; height: 38px; border-radius: 50%; border: 2px solid #1f0554; background: transparent; color: #1f0554; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.add-to-cart-icon:hover { background: #1f0554; color: #fff; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(31,5,84,0.2); }
.btn-out-of-stock { flex: 1; padding: 9px 14px; border-radius: 30px; border: none; background: #dc3545; color: #fff; font-weight: 700; font-size: 12px; cursor: not-allowed; opacity: 0.7; display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; }

/* List View */
.products-list { background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.06); }
.product-list-item { display: flex; gap: 24px; padding: 22px 25px; border-bottom: 1px solid #f0f0f0; cursor: pointer; transition: 0.3s; }
.product-list-item.out-of-stock { opacity: 0.7; cursor: default; }
.product-list-item:hover { background: #fef9f0; }
.list-img { width: 130px; height: 130px; display: flex; align-items: center; justify-content: center; background: #ffffff; border-radius: 12px; flex-shrink: 0; position: relative; overflow: hidden; }
.list-img img { max-width: 100%; max-height: 100%; object-fit: contain; }
.list-stock-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(220, 53, 69, 0.12); display: flex; align-items: center; justify-content: center; color: #dc3545; font-weight: 700; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; backdrop-filter: blur(2px); }
.list-category { font-size: 11px; color: #ffc107; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; }
.list-info { flex: 1; display: flex; flex-direction: column; justify-content: center; }
.list-info h4 { font-size: 17px; font-weight: 600; color: #1f0554; margin-bottom: 6px; }
.list-price { font-size: 20px; font-weight: 700; color: #e74c3c; margin-bottom: 8px; }
.list-info p { font-size: 13px; color: #666; margin-bottom: 12px; line-height: 1.6; }
.list-cart-btn { padding: 8px 24px; border-radius: 30px; border: none; background: #1f0554; color: #fff; cursor: pointer; transition: 0.3s; font-weight: 600; font-size: 13px; align-self: flex-start; }
.list-cart-btn:hover { background: #ffc107; color: #1f0554; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(255,193,7,0.2); }
.list-cart-btn.out-of-stock-btn { background: #dc3545; cursor: not-allowed; opacity: 0.6; }
.list-cart-btn.out-of-stock-btn:hover { transform: none; box-shadow: none; }

/* Pagination */
.pagination { display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 35px; flex-wrap: wrap; }
.page-link { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; background: #fff; border-radius: 30px; text-decoration: none; color: #555; font-size: 13px; font-weight: 500; transition: 0.3s; border: 1px solid #e0e0e0; cursor: pointer; }
.page-link:hover { background: #1f0554; border-color: #1f0554; color: #fff; transform: translateY(-2px); }
.page-link.disabled { opacity: 0.4; cursor: not-allowed; }
.page-link.disabled:hover { background: #fff; border-color: #e0e0e0; color: #555; transform: none; }
.page-link.number.active { background: #1f0554; border-color: #1f0554; color: #fff; box-shadow: 0 4px 15px rgba(31,5,84,0.15); }
.page-numbers { display: flex; gap: 5px; align-items: center; }
.page-dots { padding: 0 5px; color: #999; }

/* Empty State */
.empty-products { text-align: center; padding: 80px 20px; background: #fff; border-radius: 16px; grid-column: 1 / -1; box-shadow: 0 4px 15px rgba(0,0,0,0.06); }
.empty-products i { font-size: 56px; color: #ddd; margin-bottom: 15px; }
.empty-products h3 { font-size: 22px; color: #333; margin-bottom: 8px; }
.empty-products p { color: #888; margin-bottom: 18px; }
.shop-now-btn { display: inline-block; padding: 10px 30px; background: linear-gradient(135deg, #ffc107, #f0a500); color: #1f0554; text-decoration: none; border-radius: 50px; font-weight: 600; transition: 0.3s; }

/* Notification */
.notification { position: fixed; bottom: 30px; right: 30px; background: #1f0554; color: #fff; padding: 14px 24px; border-radius: 12px; display: flex; align-items: center; gap: 12px; z-index: 9999; transform: translateX(450px); transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1); font-size: 14px; font-weight: 500; box-shadow: 0 10px 40px rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.1); }
.notification.show { transform: translateX(0); }
.notification-success { background: #28a745; }
.notification-warning { background: #ffc107; color: #1f0554; }
.notification-info { background: #17a2b8; }
.notification i { font-size: 18px; }

/* Responsive */
@media (max-width: 1200px) { .gaming-container { padding: 0 20px; } .products-grid { grid-template-columns: repeat(3, 1fr); gap: 18px; } }
@media (max-width: 992px) { .gaming-container { padding: 0 15px; } .products-grid { grid-template-columns: repeat(2, 1fr); gap: 16px; } .category-tabs { justify-content: flex-start; flex-wrap: nowrap; } .cat-tab { padding: 6px 16px; font-size: 12px; } }
@media (max-width: 768px) {
    .gaming-page { padding: 20px 0 40px; }
    .gaming-container { padding: 0 12px; }
    .products-grid { grid-template-columns: 1fr 1fr; gap: 12px; }
    .product-card { max-width: 100%; }
    .product-img { height: 160px; }
    .filter-bar { flex-direction: column; align-items: stretch; gap: 12px; }
    .filter-right { width: 100%; justify-content: space-between; flex-wrap: wrap; }
    .category-tabs-wrapper { padding: 8px 5px; }
    .cat-tab { padding: 5px 14px; font-size: 11px; }
    .product-title { font-size: 12px; min-height: 32px; }
    .current-price { font-size: 15px; }
    .buy-now-btn { font-size: 10px; padding: 6px 10px; }
    .add-to-cart-icon { width: 34px; height: 34px; font-size: 13px; }
    .product-list-item { flex-direction: column; text-align: center; padding: 16px; gap: 12px; }
    .list-img { width: 100%; max-width: 140px; margin: 0 auto; height: 120px; }
    .list-info h4 { font-size: 15px; }
    .list-price { font-size: 17px; }
    .list-info p { font-size: 12px; }
    .list-cart-btn { align-self: center; }
    .notification { left: 20px; right: 20px; transform: translateY(100px); text-align: center; justify-content: center; }
    .notification.show { transform: translateY(0); }
    .pagination .page-link { padding: 6px 12px; font-size: 12px; }
}
@media (max-width: 480px) {
    .gaming-container { padding: 0 8px; }
    .products-grid { gap: 8px; }
    .product-img { height: 130px; }
    .product-title { font-size: 10px; min-height: 26px; }
    .current-price { font-size: 13px; }
    .old-price { font-size: 9px; }
    .product-info { padding: 8px 8px 12px; }
    .buy-now-btn { font-size: 9px; padding: 4px 8px; }
    .add-to-cart-icon { width: 30px; height: 30px; font-size: 11px; }
    .cat-tab { padding: 4px 10px; font-size: 9px; gap: 4px; }
    .cat-tab .count { font-size: 8px; }
    .filter-bar { padding: 8px 12px; }
    .filter-left .filter-count { font-size: 12px; }
    .sort-by label { font-size: 11px; }
    .sort-by select { padding: 5px 10px; font-size: 11px; }
    .view-btn { width: 30px; height: 30px; font-size: 12px; }
}
</style>

<script>
// ===== STATE =====
let currentSubcategory = '<?php echo $active_subcategory; ?>';
let currentSort = '<?php echo $sort_by; ?>';
let currentPage = <?php echo (int)$page; ?>;
let currentView = 'grid';
const baseUrl = '<?php echo $base_url; ?>';

// ===== AJAX LOAD =====
function loadProducts() {
    const grid = document.getElementById('productsGrid');
    const paginationContainer = document.getElementById('paginationContainer');
    
    if (currentView === 'grid') grid.classList.add('loading');
    
    const url = new URL(window.location.href);
    url.searchParams.set('ajax', '1');
    if (currentSubcategory) url.searchParams.set('subcategory', currentSubcategory); else url.searchParams.delete('subcategory');
    url.searchParams.set('sort', currentSort);
    url.searchParams.set('page', currentPage);
    
    fetch(url.toString())
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                grid.innerHTML = data.html || '<div class="empty-products" style="grid-column:1/-1;"><i class="fas fa-gamepad"></i><h3>No Gaming Products Found</h3><p>No products found under this category.</p></div>';
                document.getElementById('productCount').innerHTML = data.total + ' Products Found';
                paginationContainer.innerHTML = data.pagination;
                
                grid.classList.remove('loading');
                document.querySelectorAll('.cat-tab').forEach(btn => btn.classList.remove('loading'));
                
                const newUrl = new URL(window.location.href);
                if (currentSubcategory) newUrl.searchParams.set('subcategory', currentSubcategory); else newUrl.searchParams.delete('subcategory');
                newUrl.searchParams.set('sort', currentSort);
                if (currentPage > 1) newUrl.searchParams.set('page', currentPage); else newUrl.searchParams.delete('page');
                window.history.pushState({}, '', newUrl.toString());
                
                attachProductClickEvents();
                
                if (currentView === 'list') buildListView();
            }
        })
        .catch(err => {
            console.error(err);
            grid.classList.remove('loading');
            document.querySelectorAll('.cat-tab').forEach(btn => btn.classList.remove('loading'));
        });
}

function filterSubcategory(slug, element) {
    document.querySelectorAll('.cat-tab').forEach(btn => btn.classList.remove('active'));
    element.classList.add('active');
    document.querySelectorAll('.cat-tab').forEach(btn => btn.classList.add('loading'));
    
    currentSubcategory = slug;
    currentPage = 1;
    loadProducts();
}

function updateSort(value) {
    currentSort = value;
    currentPage = 1;
    loadProducts();
}

function goToPage(page) {
    currentPage = page;
    loadProducts();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function attachProductClickEvents() {
    document.querySelectorAll('.product-card').forEach(card => {
        card.addEventListener('click', function(e) {
            if (e.target.closest('.action-btn') || e.target.closest('.buy-now-btn') || e.target.closest('.add-to-cart-icon')) return;
            const isOutOfStock = parseInt(this.dataset.stock) <= 0;
            if (!isOutOfStock) {
                window.location.href = baseUrl + '/detail?id=' + this.dataset.id;
            }
        });
    });
}

function buildListView() {
    const list = document.getElementById('productsList');
    const cards = document.querySelectorAll('.product-card');
    
    if (cards.length === 0) {
        list.innerHTML = '<div class="empty-products"><i class="fas fa-gamepad"></i><h3>No Gaming Products Found</h3></div>';
        return;
    }
    
    let html = '';
    cards.forEach(card => {
        const id = card.dataset.id;
        const name = card.dataset.name;
        const price = parseFloat(card.dataset.price);
        const image = card.dataset.image;
        const stock = parseInt(card.dataset.stock);
        const isOutOfStock = stock <= 0;
        const imageUrl = image ? baseUrl + '/' + image.replace(/^\//, '') : baseUrl + '/assets/images/no-image.png';
        
        html += `
            <div class="product-list-item ${isOutOfStock ? 'out-of-stock' : ''}" data-id="${id}" data-name="${name}" data-price="${price}" data-image="${image}" onclick="${!isOutOfStock ? `window.location.href='${baseUrl}/detail?id=${id}'` : ''}">
                <div class="list-img">
                    <img src="${imageUrl}" alt="${name}">
                    ${isOutOfStock ? '<div class="list-stock-overlay">Out of Stock</div>' : ''}
                </div>
                <div class="list-info">
                    <h4>${name}</h4>
                    <div class="list-price">Tk ${price.toLocaleString()}</div>
                    ${isOutOfStock ? '<button class="list-cart-btn out-of-stock-btn" disabled><i class="fas fa-ban"></i> Out of Stock</button>' : '<button class="list-cart-btn" onclick="event.stopPropagation(); addToCartFromList(this)"><i class="fas fa-cart-plus"></i> Add to Cart</button>'}
                </div>
            </div>
        `;
    });
    list.innerHTML = html;
}

function setView(view) {
    const grid = document.getElementById('productsGrid');
    const list = document.getElementById('productsList');
    const btns = document.querySelectorAll('.view-btn');
    btns.forEach(b => b.classList.remove('active'));
    
    currentView = view;
    
    if (view === 'list') {
        buildListView();
        grid.style.display = 'none';
        list.style.display = 'block';
        document.querySelector('.view-btn[data-view="list"]').classList.add('active');
    } else {
        grid.style.display = 'grid';
        list.style.display = 'none';
        document.querySelector('.view-btn[data-view="grid"]').classList.add('active');
    }
    localStorage.setItem('gaming_view', view);
}

// ===== CART FUNCTIONS =====
function quickView(productId) {
    event.stopPropagation();
    window.location.href = baseUrl + '/detail?id=' + productId;
}

function addToCart(element) {
    event.stopPropagation();
    let card = element.closest('.product-card');
    if (!card) { card = element.closest('.product-list-item'); if (!card) return; }
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let existingItem = cart.find(item => item.id == card.dataset.id);
    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ id: card.dataset.id, name: card.dataset.name, price: parseFloat(card.dataset.price), image: card.dataset.image, quantity: 1 });
    }
    localStorage.setItem('cart', JSON.stringify(cart));
    showNotification('Product added to cart!', 'success');
    updateCartCount();
}

function addToCartFromList(button) {
    event.stopPropagation();
    let item = button.closest('.product-list-item');
    if (!item) return;
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let existingItem = cart.find(i => i.id == item.dataset.id);
    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ id: item.dataset.id, name: item.dataset.name, price: parseFloat(item.dataset.price), image: item.dataset.image, quantity: 1 });
    }
    localStorage.setItem('cart', JSON.stringify(cart));
    showNotification('Product added to cart!', 'success');
    updateCartCount();
}

function buyNow(element) {
    event.stopPropagation();
    let card = element.closest('.product-card');
    if (!card) return;
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let existingItem = cart.find(item => item.id == card.dataset.id);
    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ id: card.dataset.id, name: card.dataset.name, price: parseFloat(card.dataset.price), image: card.dataset.image, quantity: 1 });
    }
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartCount();
    window.location.href = baseUrl + '/checkout';
}

function addToWishlist(element) {
    event.stopPropagation();
    let card = element.closest('.product-card');
    if (!card) return;
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    if (!wishlist.find(item => item.id == card.dataset.id)) {
        wishlist.push({ id: card.dataset.id, name: card.dataset.name, price: parseFloat(card.dataset.price), image: card.dataset.image });
        localStorage.setItem('wishlist', JSON.stringify(wishlist));
        showNotification('Added to wishlist!', 'success');
    } else {
        showNotification('Already in wishlist!', 'info');
    }
    updateWishlistCount();
}

function addToCompare(element) {
    event.stopPropagation();
    let card = element.closest('.product-card');
    if (!card) return;
    let pid = card.dataset.id;
    let compare = JSON.parse(localStorage.getItem('compareList')) || [];
    if (compare.includes(pid)) { showNotification('Already in compare!', 'info'); return; }
    if (compare.length >= 4) { showNotification('Max 4 products!', 'warning'); return; }
    compare.push(pid);
    localStorage.setItem('compareList', JSON.stringify(compare));
    showNotification('Added to compare!', 'success');
    updateCompareCount();
}

function updateCartCount() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let total = cart.reduce((s, i) => s + i.quantity, 0);
    document.querySelectorAll('.cart-count').forEach(b => { if (b) b.innerText = total; });
}

function updateWishlistCount() {
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    document.querySelectorAll('.wishlist-count').forEach(b => { if (b) b.innerText = wishlist.length; });
}

function updateCompareCount() {
    let compare = JSON.parse(localStorage.getItem('compareList')) || [];
    document.querySelectorAll('.compare-count').forEach(b => { if (b) b.innerText = compare.length; });
}

function showNotification(msg, type) {
    let n = document.createElement('div');
    n.className = `notification notification-${type}`;
    let icon = type === 'success' ? 'fa-check-circle' : type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';
    n.innerHTML = `<i class="fas ${icon}"></i><span>${msg}</span>`;
    document.body.appendChild(n);
    setTimeout(() => n.classList.add('show'), 10);
    setTimeout(() => { n.classList.remove('show'); setTimeout(() => n.remove(), 300); }, 3000);
}

// ===== INIT =====
document.addEventListener('DOMContentLoaded', function () {
    attachProductClickEvents();
    updateCartCount();
    updateWishlistCount();
    updateCompareCount();
    
    const savedView = localStorage.getItem('gaming_view');
    if (savedView === 'list') setView('list');
});
</script>