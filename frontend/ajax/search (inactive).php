<?php
// ============================================
// PRODUCT SEARCH - Frontend Search
// Handles both: AJAX search (JSON) and full page (HTML)
// ============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';

// ===== DATABASE =====
$conn = getDB();

// ===== SITE_URL =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$base_url = rtrim(SITE_URL, '/') . '/';

// ===== HELPER: Get product image URL =====
function search_get_image($conn, $product_id, $image_path, $base_url) {
    $default = $base_url . 'assets/images/no-image.png';
    $image_path = $image_path ?? '';
    if (!empty($image_path)) {
        $image_path = ltrim($image_path, '/');
        if (strpos($image_path, 'http') === 0) return $image_path;
        if (strpos($image_path, 'uploads/') === 0) return $base_url . $image_path;
        if (strpos($image_path, '/') === false) return $base_url . 'uploads/products/' . $image_path;
        return $base_url . $image_path;
    }
    // Fallback: fetch primary image from product_images table
    if ($product_id > 0) {
        $r = $conn->query("SELECT image_path FROM product_images WHERE product_id = " . (int)$product_id . " AND is_primary = 1 LIMIT 1");
        if ($r && $r->num_rows > 0) {
            $row = $r->fetch_assoc();
            $path = ltrim($row['image_path'], '/');
            if (strpos($path, 'uploads/') === 0) return $base_url . $path;
            if (strpos($path, '/') === false) return $base_url . 'uploads/products/' . $path;
            return $base_url . $path;
        }
    }
    return $default;
}

// ============================================================
// AJAX MODE — return JSON
// ============================================================
$is_ajax = isset($_GET['ajax_search']) && $_GET['ajax_search'] == '1';

$search_query = trim($_GET['q'] ?? '');

if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    if (strlen($search_query) < 1) {
        echo json_encode(['success' => false, 'data' => [], 'message' => 'Empty query']);
        exit;
    }

    $search_like = '%' . $conn->real_escape_string($search_query) . '%';

    // Search in name and description
    $sql = "SELECT p.id, p.name, p.price, p.compare_price, 
                   (SELECT image_path FROM product_images 
                    WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
            FROM products p
            WHERE p.status = 'active'
              AND (p.name LIKE '$search_like' OR p.description LIKE '$search_like')
            ORDER BY p.id DESC
            LIMIT 10";

    $result = $conn->query($sql);

    $products = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $image_url = search_get_image($conn, $row['id'], $row['primary_image'], $base_url);

            $products[] = [
                'id'       => (int)$row['id'],
                'name'     => $row['name'],
                'price'    => number_format((float)$row['price'], 0),
                'price_raw' => (float)$row['price'],
                'old_price' => !empty($row['compare_price']) ? number_format((float)$row['compare_price'], 0) : '',
                'image'    => $image_url,
                'url'      => rtrim($base_url, '/') . '/detail?id=' . (int)$row['id']
            ];
        }
    }

    echo json_encode([
        'success' => true,
        'data'    => $products,
        'total'   => count($products),
        'query'   => $search_query
    ]);
    exit;
}

// ============================================================
// FULL PAGE MODE — render search results page
// ============================================================

// For full page, we use header.php / navbar.php
include __DIR__ . '/../../includes/header-middle.php';
include __DIR__ . '/../../includes/navbar.php';

$products = [];
$total_results = 0;

if (!empty($search_query)) {
    $search_like = '%' . $conn->real_escape_string($search_query) . '%';
    $sql = "SELECT p.id, p.name, p.price, p.compare_price, p.stock,
                   (SELECT image_path FROM product_images 
                    WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
            FROM products p
            WHERE p.status = 'active'
              AND (p.name LIKE '$search_like' OR p.description LIKE '$search_like')
            ORDER BY p.id DESC
            LIMIT 100";

    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }
    $total_results = count($products);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search: <?php echo htmlspecialchars($search_query ?: 'Products'); ?> - TechPinik</title>
    <link rel="icon" type="image/x-icon" href="<?php echo $base_url; ?>favicon.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', 'Segoe UI', sans-serif; background: #f4f6f9; }
        .search-page { max-width: 1400px; margin: 30px auto; padding: 0 30px 60px; }
        .search-header { background: #fff; border-radius: 14px; padding: 22px 28px; margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .search-header h1 { font-size: 22px; color: #1a1a2e; margin-bottom: 6px; }
        .search-header h1 span { color: #0d6efd; }
        .search-header p { color: #6c757d; font-size: 13px; }
        .search-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 18px; }
        .search-card { background: #fff; border-radius: 12px; overflow: hidden; border: 1px solid #e8ecf1; transition: 0.3s; cursor: pointer; box-shadow: 0 2px 8px rgba(0,0,0,0.04); }
        .search-card:hover { transform: translateY(-4px); box-shadow: 0 8px 30px rgba(0,0,0,0.08); border-color: #0d6efd; }
        .search-img { width: 100%; height: 180px; display: flex; align-items: center; justify-content: center; padding: 15px; background: #fff; }
        .search-img img { max-width: 80%; max-height: 85%; object-fit: contain; }
        .search-info { padding: 12px 14px 16px; text-align: center; }
        .search-info h3 { font-size: 13px; font-weight: 600; color: #1a1a2e; margin-bottom: 8px; min-height: 36px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.4; }
        .search-price { display: flex; align-items: center; justify-content: center; gap: 8px; margin-bottom: 10px; }
        .search-price .current { font-size: 16px; font-weight: 700; color: #dc3545; }
        .search-price .old { font-size: 12px; color: #999; text-decoration: line-through; }
        .search-btn { display: inline-flex; align-items: center; gap: 5px; background: #0d6efd; color: #fff; padding: 7px 16px; border-radius: 8px; text-decoration: none; font-size: 12px; font-weight: 600; transition: 0.3s; }
        .search-btn:hover { background: #0b5ed7; transform: translateY(-2px); }
        .no-results { text-align: center; padding: 80px 20px; background: #fff; border-radius: 14px; }
        .no-results i { font-size: 60px; color: #ddd; display: block; margin-bottom: 20px; }
        .no-results h2 { color: #1a1a2e; margin-bottom: 8px; font-size: 20px; }
        .no-results p { color: #6c757d; margin-bottom: 20px; }
        .btn-home { display: inline-block; background: #0d6efd; color: #fff; padding: 10px 26px; border-radius: 30px; text-decoration: none; font-weight: 600; font-size: 13px; }
        .btn-home:hover { background: #0b5ed7; }
        @media (max-width: 1200px) { .search-grid { grid-template-columns: repeat(4, 1fr); } }
        @media (max-width: 992px) { .search-grid { grid-template-columns: repeat(3, 1fr); } .search-page { padding: 0 20px 40px; } }
        @media (max-width: 768px) { .search-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; } .search-header { padding: 16px 18px; } .search-header h1 { font-size: 18px; } .search-page { padding: 0 15px 30px; } }
        @media (max-width: 480px) { .search-grid { gap: 10px; } .search-img { height: 140px; padding: 10px; } .search-info { padding: 10px; } .search-info h3 { font-size: 11px; min-height: 30px; } .search-price .current { font-size: 14px; } }
    </style>
</head>
<body>

<div class="search-page">
    <div class="search-header">
        <?php if (!empty($search_query)): ?>
            <h1>Search results for: <span>"<?php echo htmlspecialchars($search_query); ?>"</span></h1>
            <p><?php echo $total_results; ?> product<?php echo $total_results != 1 ? 's' : ''; ?> found</p>
        <?php else: ?>
            <h1>Search Products</h1>
            <p>Use the search bar above to find products</p>
        <?php endif; ?>
    </div>

    <?php if (count($products) > 0): ?>
    <div class="search-grid">
        <?php foreach ($products as $p): 
            $img_url = search_get_image($conn, $p['id'], $p['primary_image'], $base_url);
            $out_of_stock = ($p['stock'] ?? 0) <= 0;
        ?>
        <div class="search-card" onclick="window.location.href='<?php echo $base_url; ?>detail?id=<?php echo (int)$p['id']; ?>'">
            <div class="search-img">
                <img src="<?php echo htmlspecialchars($img_url); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>" onerror="this.src='<?php echo $base_url; ?>assets/images/no-image.png'">
            </div>
            <div class="search-info">
                <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                <div class="search-price">
                    <span class="current">৳<?php echo number_format((float)$p['price'], 0); ?></span>
                    <?php if (!empty($p['compare_price']) && $p['compare_price'] > $p['price']): ?>
                    <span class="old">৳<?php echo number_format((float)$p['compare_price'], 0); ?></span>
                    <?php endif; ?>
                </div>
                <a href="<?php echo $base_url; ?>detail?id=<?php echo (int)$p['id']; ?>" class="search-btn" onclick="event.stopPropagation();">
                    <i class="fas fa-eye"></i> View
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php elseif (!empty($search_query)): ?>
    <div class="no-results">
        <i class="fas fa-search"></i>
        <h2>No products found</h2>
        <p>We couldn't find any products matching "<?php echo htmlspecialchars($search_query); ?>"</p>
        <a href="<?php echo $base_url; ?>" class="btn-home"><i class="fas fa-home"></i> Back to Home</a>
    </div>
    <?php else: ?>
    <div class="no-results">
        <i class="fas fa-search"></i>
        <h2>Start searching</h2>
        <p>Type something in the search bar above</p>
        <a href="<?php echo $base_url; ?>" class="btn-home"><i class="fas fa-home"></i> Back to Home</a>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/sidebar-icons.php'; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>