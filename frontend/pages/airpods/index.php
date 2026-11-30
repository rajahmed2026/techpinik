<?php
// =============================================
// TECH PINIK - AIRPODS PAGE (AJAX VERSION)
// =============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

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
// ===== GET URL PARAMETERS =====
// =============================================
$active_brand = isset($_GET['brand']) ? trim((string)$_GET['brand']) : '';
$active_category = isset($_GET['category']) ? trim((string)$_GET['category']) : '';
$search_query = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? (string)$_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// =============================================
// ===== AJAX HANDLER =====
// =============================================
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    
    // Re-fetch data for AJAX
    $airpods_category_id = 0;
    $cat_check = $conn->query("SELECT id FROM categories WHERE slug = 'airpods' AND status = 'active' LIMIT 1");
    if ($cat_check && $cat_check->num_rows > 0) {
        $cat_row = $cat_check->fetch_assoc();
        $airpods_category_id = (int)$cat_row['id'];
    }
    
    $where_conditions = ["p.status = 'active'"];
    if ($airpods_category_id > 0) {
        $where_conditions[] = "p.category_id = $airpods_category_id";
    } else {
        $where_conditions[] = "1 = 0";
    }
    
    if (!empty($active_brand)) {
        $brand_check = $conn->query("SELECT id FROM brands WHERE slug = '" . $conn->real_escape_string($active_brand) . "' AND status = 'active' LIMIT 1");
        if ($brand_check && $brand_check->num_rows > 0) {
            $brand_row = $brand_check->fetch_assoc();
            $brand_id = (int)$brand_row['id'];
            $where_conditions[] = "p.brand_id = $brand_id";
        }
    }
    
    if (!empty($search_query)) {
        $search_escaped = $conn->real_escape_string($search_query);
        $where_conditions[] = "(p.name LIKE '%$search_escaped%' OR p.description LIKE '%$search_escaped%')";
    }
    
    $where_sql = implode(" AND ", $where_conditions);
    
    $total_products = 0;
    $count_query = "SELECT COUNT(*) as total FROM products p WHERE $where_sql";
    $count_result = $conn->query($count_query);
    if ($count_result && $count_result->num_rows > 0) {
        $count_row = $count_result->fetch_assoc();
        $total_products = isset($count_row['total']) ? (int)$count_row['total'] : 0;
    }
    $total_pages = ($total_products > 0) ? ceil($total_products / $limit) : 1;
    
    $order_by = "p.created_at DESC";
    switch ($sort_by) {
        case 'price_low': $order_by = "p.price ASC"; break;
        case 'price_high': $order_by = "p.price DESC"; break;
        case 'name_asc': $order_by = "p.name ASC"; break;
        case 'name_desc': $order_by = "p.name DESC"; break;
        case 'oldest': $order_by = "p.created_at ASC"; break;
        default: $order_by = "p.created_at DESC";
    }
    
    $products_query = "SELECT p.*, 
        (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
        c.name as category_name,
        b.name as brand_name
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE $where_sql 
        ORDER BY $order_by 
        LIMIT $offset, $limit";
    
    $products = $conn->query($products_query);
    
    $html = '';
    if ($products && $products->num_rows > 0) {
        ob_start();
        while ($product = $products->fetch_assoc()): 
            $product_id = isset($product['id']) ? (int)$product['id'] : 0;
            $product_name = isset($product['name']) ? (string)$product['name'] : 'Product';
            $product_price = isset($product['price']) ? (float)$product['price'] : 0;
            $compare_price = isset($product['compare_price']) ? (float)$product['compare_price'] : 0;
            $discount = isset($product['discount_percent']) ? (int)$product['discount_percent'] : 0;
            $primary_image = isset($product['primary_image']) ? (string)$product['primary_image'] : '';
            $category_name = isset($product['category_name']) ? (string)$product['category_name'] : 'AirPods';
            $brand_name = isset($product['brand_name']) ? (string)$product['brand_name'] : '';
            $stock = isset($product['stock']) ? (int)$product['stock'] : 0;
            $is_out_of_stock = $stock <= 0;
            $image_url = !empty($primary_image) ? $base_url . '/' . ltrim($primary_image, '/') : $base_url . '/assets/images/no-image.png';
        ?>
        <div class="product-card <?php echo $is_out_of_stock ? 'out-of-stock' : ''; ?>" data-id="<?php echo $product_id; ?>" data-name="<?php echo htmlspecialchars($product_name); ?>" data-price="<?php echo $product_price; ?>" data-image="<?php echo htmlspecialchars($primary_image); ?>" data-stock="<?php echo $stock; ?>">
            <?php if ($discount > 0): ?><div class="product-badge discount-badge">-<?php echo (int)$discount; ?>%</div><?php endif; ?>
            <?php if ($is_out_of_stock): ?><div class="product-badge stock-out-badge">Stock Out</div><?php endif; ?>
            <div class="product-img">
                <img src="<?php echo htmlspecialchars($image_url); ?>" alt="<?php echo htmlspecialchars($product_name); ?>" onerror="this.src='<?php echo $base_url; ?>/assets/images/no-image.png'">
            </div>
            <div class="product-info">
                <div class="product-category-tag">
                    <?php echo !empty($brand_name) ? htmlspecialchars($brand_name) : htmlspecialchars($category_name); ?>
                </div>
                <h3 class="product-title"><?php echo htmlspecialchars($product_name); ?></h3>
                <div class="product-price">
                    <span class="current-price">Tk <?php echo number_format($product_price, 0); ?></span>
                    <?php if ($compare_price > $product_price): ?><span class="old-price">Tk <?php echo number_format($compare_price, 0); ?></span><?php endif; ?>
                </div>
                <div class="product-buttons">
                    <?php if ($is_out_of_stock): ?>
                    <button class="btn-out-of-stock" disabled><i class="fas fa-ban"></i> Out of Stock</button>
                    <?php else: ?>
                    <button class="buy-now-btn" onclick="event.stopPropagation(); buyNow(this)"><i class="fas fa-bolt"></i> Buy Now</button>
                    <button class="add-to-cart-icon" onclick="event.stopPropagation(); addToCart(this)" title="Add to Cart"><i class="fas fa-shopping-cart"></i></button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php 
        endwhile;
        $html = ob_get_clean();
    }
    
    // Pagination HTML
    $pagination_html = '';
    if ($total_pages > 1) {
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
        $pagination_html = ob_get_clean();
    }
    
    echo json_encode([
        'success' => true,
        'html' => $html,
        'pagination' => $pagination_html,
        'total' => $total_products,
        'active_brand' => $active_brand
    ]);
    exit;
}

// =============================================
// ===== GET AIRPODS CATEGORY ID =====
// =============================================
$airpods_category_id = 0;
$cat_check = $conn->query("SELECT id FROM categories WHERE slug = 'airpods' AND status = 'active' LIMIT 1");
if ($cat_check && $cat_check->num_rows > 0) {
    $cat_row = $cat_check->fetch_assoc();
    $airpods_category_id = (int)$cat_row['id'];
}

// =============================================
// ===== GET ALL BRANDS FOR FILTER =====
// =============================================
$brand_filters = [];
if ($airpods_category_id > 0) {
    $brand_query = $conn->query("
        SELECT DISTINCT b.id, b.name, b.slug 
        FROM brands b
        INNER JOIN products p ON p.brand_id = b.id
        WHERE p.category_id = $airpods_category_id AND p.status = 'active' AND b.status = 'active'
        ORDER BY b.name ASC
    ");
    if ($brand_query && $brand_query->num_rows > 0) {
        while ($row = $brand_query->fetch_assoc()) {
            $brand_filters[] = [
                'id' => (int)$row['id'],
                'name' => (string)$row['name'],
                'slug' => (string)$row['slug']
            ];
        }
    }
}

// =============================================
// ===== GET ALL MAIN CATEGORIES =====
// =============================================
$main_categories = [];
$cat_query = $conn->query("SELECT id, name, slug FROM categories WHERE (parent_id = 0 OR parent_id IS NULL) AND status = 'active' AND name NOT IN ('About', 'Contact', 'Shop') ORDER BY order_position ASC, name ASC");
if ($cat_query && $cat_query->num_rows > 0) {
    while ($row = $cat_query->fetch_assoc()) {
        $main_categories[] = [
            'id' => (int)$row['id'],
            'name' => (string)$row['name'],
            'slug' => (string)$row['slug']
        ];
    }
}

// =============================================
// ===== BUILD WHERE CONDITIONS (INITIAL LOAD) =====
// =============================================
$where_conditions = ["p.status = 'active'"];
if ($airpods_category_id > 0) {
    $where_conditions[] = "p.category_id = $airpods_category_id";
} else {
    $where_conditions[] = "1 = 0";
}

if (!empty($active_brand)) {
    $brand_check = $conn->query("SELECT id FROM brands WHERE slug = '" . $conn->real_escape_string($active_brand) . "' AND status = 'active' LIMIT 1");
    if ($brand_check && $brand_check->num_rows > 0) {
        $brand_row = $brand_check->fetch_assoc();
        $brand_id = (int)$brand_row['id'];
        $where_conditions[] = "p.brand_id = $brand_id";
    }
}

if (!empty($search_query)) {
    $search_escaped = $conn->real_escape_string($search_query);
    $where_conditions[] = "(p.name LIKE '%$search_escaped%' OR p.description LIKE '%$search_escaped%')";
}

$where_sql = implode(" AND ", $where_conditions);

// =============================================
// ===== GET TOTAL COUNT =====
// =============================================
$total_products = 0;
$count_query = "SELECT COUNT(*) as total FROM products p WHERE $where_sql";
$count_result = $conn->query($count_query);
if ($count_result && $count_result->num_rows > 0) {
    $count_row = $count_result->fetch_assoc();
    $total_products = isset($count_row['total']) ? (int)$count_row['total'] : 0;
}
$total_pages = ($total_products > 0) ? ceil($total_products / $limit) : 1;

// =============================================
// ===== ORDER BY =====
// =============================================
$order_by = "p.created_at DESC";
switch ($sort_by) {
    case 'price_low': $order_by = "p.price ASC"; break;
    case 'price_high': $order_by = "p.price DESC"; break;
    case 'name_asc': $order_by = "p.name ASC"; break;
    case 'name_desc': $order_by = "p.name DESC"; break;
    case 'oldest': $order_by = "p.created_at ASC"; break;
    default: $order_by = "p.created_at DESC";
}

// =============================================
// ===== GET PRODUCTS =====
// =============================================
$products_query = "SELECT p.*, 
    (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
    c.name as category_name,
    c.slug as category_slug,
    b.name as brand_name
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE $where_sql 
    ORDER BY $order_by 
    LIMIT $offset, $limit";

$products = $conn->query($products_query);

// =============================================
// ===== GET PRODUCT IMAGES FOR GALLERY =====
// =============================================
$product_images_data = [];
$img_query = $conn->query("SELECT product_id, image_path FROM product_images ORDER BY is_primary DESC");
if ($img_query && $img_query->num_rows > 0) {
    while ($img = $img_query->fetch_assoc()) {
        $pid = (int)$img['product_id'];
        if (!isset($product_images_data[$pid])) {
            $product_images_data[$pid] = [];
        }
        $product_images_data[$pid][] = (string)$img['image_path'];
    }
}

// =============================================
// ===== GET PAGE TITLE =====
// =============================================
$page_title = 'AirPods';
if (!empty($search_query)) {
    $page_title = 'Search AirPods: ' . htmlspecialchars((string)$search_query);
}

// =============================================
// ===== INCLUDE HEADER & NAVBAR =====
// =============================================
include __DIR__ . '/../../includes/header-middle.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">

<div class="shop-page airpods-page">
    <div class="shop-container">
        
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
        
        <!-- ===== BRAND FILTER TABS ===== -->
        <?php if (count($brand_filters) > 0): ?>
        <div class="brand-filter-wrapper">
            <div class="brand-filter-container">
                <div class="brand-filters" id="brandFilters">
                    <a href="javascript:void(0)" onclick="filterBrand('', this)" class="brand-filter-btn <?php echo empty($active_brand) ? 'active' : ''; ?>">
                        <i class="fas fa-th-list"></i>
                        <span>All</span>
                    </a>
                    <?php foreach ($brand_filters as $brand): 
                        $is_active = ($active_brand == $brand['slug']);
                    ?>
                    <a href="javascript:void(0)" onclick="filterBrand('<?php echo $brand['slug']; ?>', this)" class="brand-filter-btn <?php echo $is_active ? 'active' : ''; ?>">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars((string)$brand['name']); ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== PRODUCTS CONTAINER ===== -->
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
                        $category_name = isset($product['category_name']) ? (string)$product['category_name'] : 'AirPods';
                        $brand_name = isset($product['brand_name']) ? (string)$product['brand_name'] : '';
                        $stock = isset($product['stock']) ? (int)$product['stock'] : 0;
                        $is_out_of_stock = $stock <= 0;
                        $image_url = !empty($primary_image) ? $base_url . '/' . ltrim($primary_image, '/') : $base_url . '/assets/images/no-image.png';
                    ?>
                    <div class="product-card <?php echo $is_out_of_stock ? 'out-of-stock' : ''; ?>" data-id="<?php echo $product_id; ?>" data-name="<?php echo htmlspecialchars($product_name); ?>" data-price="<?php echo $product_price; ?>" data-image="<?php echo htmlspecialchars($primary_image); ?>" data-stock="<?php echo $stock; ?>">
                        <?php if ($discount > 0): ?><div class="product-badge discount-badge">-<?php echo (int)$discount; ?>%</div><?php endif; ?>
                        <?php if ($is_out_of_stock): ?><div class="product-badge stock-out-badge">Stock Out</div><?php endif; ?>
                        <div class="product-img">
                            <img src="<?php echo htmlspecialchars($image_url); ?>" alt="<?php echo htmlspecialchars($product_name); ?>" onerror="this.src='<?php echo $base_url; ?>/assets/images/no-image.png'">
                        </div>
                        <div class="product-info">
                            <div class="product-category-tag">
                                <?php echo !empty($brand_name) ? htmlspecialchars($brand_name) : htmlspecialchars($category_name); ?>
                            </div>
                            <h3 class="product-title"><?php echo htmlspecialchars($product_name); ?></h3>
                            <div class="product-price">
                                <span class="current-price">Tk <?php echo number_format($product_price, 0); ?></span>
                                <?php if ($compare_price > $product_price): ?><span class="old-price">Tk <?php echo number_format($compare_price, 0); ?></span><?php endif; ?>
                            </div>
                            <div class="product-buttons">
                                <?php if ($is_out_of_stock): ?>
                                <button class="btn-out-of-stock" disabled><i class="fas fa-ban"></i> Out of Stock</button>
                                <?php else: ?>
                                <button class="buy-now-btn" onclick="event.stopPropagation(); buyNow(this)"><i class="fas fa-bolt"></i> Buy Now</button>
                                <button class="add-to-cart-icon" onclick="event.stopPropagation(); addToCart(this)" title="Add to Cart"><i class="fas fa-shopping-cart"></i></button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-products" style="grid-column: 1/-1;">
                        <i class="fas fa-headphones"></i>
                        <h3>No AirPods Found</h3>
                        <p>No AirPods products found matching your criteria. Please try again.</p>
                        <a href="<?php echo $base_url; ?>/airpods" class="shop-now-btn">Browse All AirPods</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- ===== LIST VIEW (HIDDEN INITIALLY) ===== -->
            <div class="products-list" id="productsList" style="display: none;"></div>

            <!-- ===== PAGINATION ===== -->
            <div id="paginationContainer">
                <?php if ($total_pages > 1): ?>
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
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/sidebar-icons.php'; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

<!-- ============================================= -->
<!-- ===== CSS ===== -->
<!-- ============================================= -->
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; overflow-x: hidden; width: 100%; }

.shop-container { max-width: 1300px; margin: 0 auto; padding: 0 30px; width: 100%; }
.shop-page { padding: 30px 0 60px; background: #f0f2f5; min-height: 500px; }

/* Brand Filter */
.brand-filter-wrapper { margin-bottom: 16px; padding: 12px 20px; transition: opacity 0.3s ease; }
.brand-filter-container { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
.brand-filters { display: flex; gap: 8px; flex-wrap: wrap; flex: 1; }
.brand-filter-btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 18px; background: #f5f7fa; border-radius: 30px; text-decoration: none; font-size: 13px; font-weight: 500; color: #555; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); border: 1px solid transparent; cursor: pointer; }
.brand-filter-btn:hover { background: #1f0554; color: #fff; transform: translateY(-2px); box-shadow: 0 4px 15px rgba(31,5,84,0.15); }
.brand-filter-btn.active { background: #ffc107; color: #1f0554; border-color: #ffc107; box-shadow: 0 4px 15px rgba(255,193,7,0.3); }
.brand-filter-btn.loading { opacity: 0.6; pointer-events: none; }

/* Filter Bar */
.filter-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 25px; padding: 14px 22px; background: #fff; border-radius: 16px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); }
.filter-left .filter-count { display: flex; align-items: center; gap: 10px; font-size: 14px; color: #555; }
.filter-left .filter-count i { color: #ffc107; font-size: 18px; }
.filter-right { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
.sort-by { display: flex; align-items: center; gap: 8px; }
.sort-by select { padding: 8px 14px; border: 1px solid #e0e0e0; border-radius: 10px; font-size: 13px; background: #fff; cursor: pointer; outline: none; transition: 0.3s; }
.view-toggle { display: flex; gap: 5px; }
.view-btn { width: 36px; height: 36px; border-radius: 10px; border: 1px solid #e0e0e0; background: #fff; cursor: pointer; transition: 0.3s; font-size: 14px; color: #666; }
.view-btn.active { background: #1f0554; border-color: #1f0554; color: #fff; }

/* Products Grid */
.products-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 22px; min-height: 400px; transition: opacity 0.3s ease; }
.products-grid.loading { opacity: 0.5; pointer-events: none; }
.product-card { background: #fff; border-radius: 16px; overflow: hidden; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); box-shadow: 0 4px 15px rgba(0,0,0,0.06); position: relative; cursor: pointer; border: 1px solid rgba(0,0,0,0.04); max-width: 280px; margin: 0 auto; width: 100%; }
.product-card:hover { transform: translateY(-8px); box-shadow: 0 15px 40px rgba(0,0,0,0.12); border-color: #ffc107; }
.product-card.out-of-stock { opacity: 0.75; }
.product-badge { position: absolute; top: 12px; left: 12px; padding: 4px 14px; border-radius: 25px; font-size: 11px; font-weight: 700; z-index: 2; text-transform: uppercase; letter-spacing: 0.5px; }
.discount-badge { background: #e74c3c; color: #fff; }
.stock-out-badge { background: #dc3545; color: #fff; }
.product-img { position: relative; width: 100%; height: 210px; display: flex; align-items: center; justify-content: center; background: #ffffff; overflow: hidden; }
.product-img img { max-width: 85%; max-height: 85%; object-fit: contain; transition: transform 0.4s ease; }
.product-card:hover .product-img img { transform: scale(1.03); }
.product-info { padding: 14px 16px 18px; text-align: center; }
.product-category-tag { font-size: 10px; color: #ffc107; font-weight: 600; text-transform: uppercase; margin-bottom: 6px; letter-spacing: 0.5px; }
.product-title { font-size: 14px; font-weight: 600; color: #222; margin-bottom: 8px; line-height: 1.4; min-height: 38px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.product-price { display: flex; justify-content: center; align-items: baseline; gap: 8px; margin-bottom: 12px; }
.current-price { font-size: 18px; font-weight: 700; color: #e67e22; }
.old-price { font-size: 12px; color: #aaa; text-decoration: line-through; }
.product-buttons { display: flex; gap: 10px; }
.buy-now-btn { flex: 1; padding: 9px 14px; border-radius: 8px; border: none; background: linear-gradient(135deg, #ffc107, #f0a500); color: #1f0554; font-weight: 700; font-size: 12px; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; gap: 5px; }
.buy-now-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(255,193,7,0.3); }
.add-to-cart-icon { width: 38px; height: 38px; border-radius: 8px; border: 2px solid #1f0554; background: transparent; color: #1f0554; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.add-to-cart-icon:hover { background: #1f0554; color: #fff; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(31,5,84,0.2); }
.btn-out-of-stock { flex: 1; padding: 9px 14px; border-radius: 30px; border: none; background: #dc3545; color: #fff; font-weight: 700; font-size: 12px; cursor: not-allowed; opacity: 0.7; display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; }

/* List View */
.products-list { background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.06); }
.product-list-item { display: flex; gap: 24px; padding: 22px 25px; border-bottom: 1px solid #f0f0f0; cursor: pointer; transition: 0.3s; }
.product-list-item:hover { background: #fef9f0; }
.list-img { width: 130px; height: 130px; display: flex; align-items: center; justify-content: center; background: #ffffff; border-radius: 12px; flex-shrink: 0; position: relative; overflow: hidden; }
.list-img img { max-width: 100%; max-height: 100%; object-fit: contain; }
.list-stock-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(220, 53, 69, 0.12); display: flex; align-items: center; justify-content: center; color: #dc3545; font-weight: 700; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; backdrop-filter: blur(2px); }
.list-info { flex: 1; display: flex; flex-direction: column; justify-content: center; }
.list-info h4 { font-size: 17px; font-weight: 600; color: #1f0554; margin-bottom: 6px; }
.list-price { font-size: 20px; font-weight: 700; color: #e74c3c; margin-bottom: 8px; }
.list-info p { font-size: 13px; color: #666; margin-bottom: 12px; line-height: 1.6; }
.list-cart-btn { padding: 8px 24px; border-radius: 30px; border: none; background: #1f0554; color: #fff; cursor: pointer; transition: 0.3s; font-weight: 600; font-size: 13px; align-self: flex-start; }
.list-cart-btn:hover { background: #ffc107; color: #1f0554; }

/* Pagination */
.pagination { display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 35px; flex-wrap: wrap; }
.page-link { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; background: #fff; border-radius: 30px; text-decoration: none; color: #555; font-size: 13px; font-weight: 500; transition: 0.3s; border: 1px solid #e0e0e0; cursor: pointer; }
.page-link:hover { background: #1f0554; border-color: #1f0554; color: #fff; }
.page-link.number.active { background: #1f0554; border-color: #1f0554; color: #fff; }
.page-link.disabled { opacity: 0.4; cursor: not-allowed; }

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

/* Responsive */
@media (max-width: 1200px) { .products-grid { grid-template-columns: repeat(3, 1fr); gap: 18px; } }
@media (max-width: 992px) { .products-grid { grid-template-columns: repeat(2, 1fr); gap: 16px; } }
@media (max-width: 768px) {
    .shop-container { padding: 0 12px; }
    .products-grid { grid-template-columns: 1fr 1fr; gap: 12px; }
    .product-img { height: 160px; }
    .filter-bar { flex-direction: column; align-items: stretch; gap: 12px; }
    .filter-right { width: 100%; justify-content: space-between; flex-wrap: wrap; }
    .brand-filter-container { flex-direction: column; align-items: flex-start; gap: 10px; }
    .brand-filters { width: 100%; }
    .product-list-item { flex-direction: column; text-align: center; padding: 16px; gap: 12px; }
    .list-img { width: 100%; max-width: 140px; margin: 0 auto; height: 120px; }
    .list-cart-btn { align-self: center; }
}
@media (max-width: 480px) {
    .products-grid { gap: 8px; }
    .product-img { height: 130px; }
    .product-title { font-size: 10px; min-height: 26px; }
    .current-price { font-size: 13px; }
    .old-price { font-size: 9px; }
    .product-info { padding: 8px 8px 12px; }
    .buy-now-btn { font-size: 9px; padding: 4px 8px; }
    .add-to-cart-icon { width: 30px; height: 30px; font-size: 11px; }
    .brand-filter-btn { padding: 3px 10px; font-size: 10px; }
    .filter-bar { padding: 8px 12px; }
    .sort-by select { padding: 5px 10px; font-size: 11px; }
    .view-btn { width: 30px; height: 30px; font-size: 12px; }
}
</style>

<script>
let currentBrand = '<?php echo $active_brand; ?>';
let currentSort = '<?php echo $sort_by; ?>';
let currentPage = <?php echo $page; ?>;
let currentView = 'grid';

// ===== AJAX FILTER =====
function filterBrand(slug, element) {
    document.querySelectorAll('.brand-filter-btn').forEach(btn => btn.classList.remove('active'));
    element.classList.add('active');
    
    document.querySelectorAll('.brand-filter-btn').forEach(btn => btn.classList.add('loading'));
    document.getElementById('productsGrid').classList.add('loading');
    
    currentBrand = slug;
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
}

function loadProducts() {
    const grid = document.getElementById('productsGrid');
    const list = document.getElementById('productsList');
    const paginationContainer = document.getElementById('paginationContainer');
    
    grid.classList.add('loading');
    
    const url = new URL(window.location.href);
    url.searchParams.set('ajax', '1');
    url.searchParams.set('brand', currentBrand);
    url.searchParams.set('sort', currentSort);
    url.searchParams.set('page', currentPage);
    
    fetch(url.toString())
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Update grid
                grid.innerHTML = data.html;
                
                // Update product count
                document.getElementById('productCount').innerHTML = data.total + ' Products Found';
                
                // Update pagination
                paginationContainer.innerHTML = data.pagination;
                
                // Update URL without reload
                const newUrl = new URL(window.location.href);
                if (currentBrand) {
                    newUrl.searchParams.set('brand', currentBrand);
                } else {
                    newUrl.searchParams.delete('brand');
                }
                newUrl.searchParams.set('sort', currentSort);
                if (currentPage > 1) {
                    newUrl.searchParams.set('page', currentPage);
                } else {
                    newUrl.searchParams.delete('page');
                }
                window.history.pushState({}, '', newUrl.toString());
                
                // Reattach click events
                attachProductClickEvents();
                
                // Remove loading
                grid.classList.remove('loading');
                document.querySelectorAll('.brand-filter-btn').forEach(btn => btn.classList.remove('loading'));
                
                // If list view is active, rebuild it
                if (currentView === 'list') {
                    buildListView();
                }
            }
        })
        .catch(err => {
            console.error(err);
            grid.classList.remove('loading');
            document.querySelectorAll('.brand-filter-btn').forEach(btn => btn.classList.remove('loading'));
        });
}

function attachProductClickEvents() {
    document.querySelectorAll('.product-card').forEach(card => {
        card.addEventListener('click', function(e) {
            if(e.target.closest('.buy-now-btn') || e.target.closest('.add-to-cart-icon')) return;
            const isOutOfStock = parseInt(this.dataset.stock) <= 0;
            if(!isOutOfStock) {
                window.location.href = '<?php echo $base_url; ?>/detail?id=' + this.dataset.id;
            }
        });
    });
}

function buildListView() {
    const list = document.getElementById('productsList');
    const cards = document.querySelectorAll('.product-card');
    
    if (cards.length === 0) {
        list.innerHTML = '<div class="empty-products"><i class="fas fa-headphones"></i><h3>No AirPods Found</h3></div>';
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
        const imageUrl = image ? '<?php echo $base_url; ?>/' + image.replace(/^\//, '') : '<?php echo $base_url; ?>/assets/images/no-image.png';
        
        html += `
            <div class="product-list-item ${isOutOfStock ? 'out-of-stock' : ''}" data-id="${id}" data-name="${name}" data-price="${price}" data-image="${image}" onclick="${!isOutOfStock ? `window.location.href='<?php echo $base_url; ?>/detail?id=${id}'` : ''}">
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
    localStorage.setItem('shop_view', view);
}

// ===== CART FUNCTIONS =====
function addToCart(element) {
    event.stopPropagation();
    let card = element.closest('.product-card');
    if (!card) return;
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let existingItem = cart.find(item => item.id == card.dataset.id);
    if(existingItem) {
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
    if(existingItem) {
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
    if(existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ id: card.dataset.id, name: card.dataset.name, price: parseFloat(card.dataset.price), image: card.dataset.image, quantity: 1 });
    }
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartCount();
    window.location.href = '<?php echo $base_url; ?>/checkout';
}

function updateCartCount() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let total = cart.reduce((s,i)=>s+i.quantity,0);
    document.querySelectorAll('.cart-count').forEach(b => { if(b) b.innerText = total; });
}

function showNotification(msg, type) {
    let n = document.getElementById('notification');
    if (!n) return;
    let icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle';
    n.querySelector('i').className = 'fas ' + icon;
    n.querySelector('#notificationMessage').innerText = msg;
    n.className = 'notification notification-' + type + ' show';
    setTimeout(()=>{ n.classList.remove('show'); },3000);
}

// ===== INITIAL LOAD =====
document.addEventListener('DOMContentLoaded', function() {
    attachProductClickEvents();
    updateCartCount();
    
    const savedView = localStorage.getItem('shop_view');
    if (savedView === 'list') {
        setView('list');
    }
});
</script>