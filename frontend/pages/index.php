<?php
// =============================================
// FRONTEND INDEX PAGE - TECH PINIK
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

include __DIR__ . '/../includes/visitor-tracker.php';

$conn = getDB();

if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$base_url = rtrim(SITE_URL, '/');

include __DIR__ . '/../includes/header-middle.php';
include __DIR__ . '/../includes/navbar.php';
include __DIR__ . '/../includes/slider.php';

// Get all products for JS
$all_products = [];
$all_products_query = $conn->query("SELECT p.*, 
    (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image 
    FROM products p WHERE p.status = 'active'");
if ($all_products_query && $all_products_query->num_rows > 0) {
    while ($row = $all_products_query->fetch_assoc()) {
        $all_products[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechPinik - Best Tech Accessories Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', 'Segoe UI', sans-serif; background: #f4f6f9; overflow-x: hidden; width: 100%; min-height: 100vh; color: #333; }
        a { text-decoration: none; color: inherit; }
        ul { list-style: none; padding: 0; margin: 0; }
        .container-main { max-width: 1400px; margin: 0 auto; padding: 0 30px; width: 100%; }
        @media (max-width: 1200px) { .container-main { padding: 0 20px; } }
        @media (max-width: 992px) { .container-main { padding: 0 15px; } }
        @media (max-width: 768px) { .container-main { padding: 0 12px; } }
        @media (max-width: 576px) { .container-main { padding: 0 10px; } }
    </style>
</head>
<body>

<?php include __DIR__ . '/home-pages/category.php'; ?>
<?php include __DIR__ . '/home-pages/exclusive-combo.php'; ?>
<?php include __DIR__ . '/home-pages/top-selling.php'; ?>
<?php include __DIR__ . '/home-pages/offer-banner-1.php'; ?>
<?php include __DIR__ . '/home-pages/airpods.php'; ?>
<?php include __DIR__ . '/home-pages/power-bank.php'; ?>
<?php include __DIR__ . '/home-pages/new-arrivals.php'; ?>
<?php include __DIR__ . '/home-pages/hot-offers.php'; ?>
<?php include __DIR__ . '/home-pages/accessories.php'; ?>
<?php include __DIR__ . '/../includes/brand-logo-slider.php'; ?>
<?php include __DIR__ . '/home-pages/customer-review.php'; ?>
<?php include __DIR__ . '/home-pages/offer-banner-2.php'; ?>
<?php include __DIR__ . '/home-pages/features.php'; ?>

<?php include __DIR__ . '/../includes/sidebar-icons.php'; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
// =============================================
// ⚡ PRODUCT DATA
// =============================================
const dbProductsData = <?php 
    $products_json = [];
    foreach ($all_products as $p) {
        $products_json[] = [
            'id' => $p['id'],
            'name' => $p['name'],
            'price' => floatval($p['price']),
            'image' => $p['primary_image'] ?? ''
        ];
    }
    echo json_encode($products_json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>;

const SITE_BASE = '<?php echo rtrim($base_url, "/"); ?>';

// =============================================
// ⚡ URL BUILDER — বাংলা অপরিবর্তিত
// =============================================
function getProductUrl(id, name) {
    let slug = String(name || '').toLowerCase().trim();
    try {
        slug = slug.replace(/[^\p{L}\p{N}\s-]+/gu, '');
    } catch (e) {
        slug = slug.replace(/[^a-z0-9\s-]/g, '');
    }
    slug = slug.replace(/[\s-]+/g, '-').replace(/^-+|-+$/g, '');
    if (!slug) slug = 'product-' + id;
    // ✅ encodeURIComponent নেই — বাংলা অক্ষর অপরিবর্তিত
    return SITE_BASE + '/detail/' + slug;
}

// =============================================
// ⚡ FIX: শুধু পুরনো ?id=XXX লিংক ধরবে
// ✅ data-no-fix="1" থাকা element সম্পূর্ণ বাদ
// ✅ নতুন /detail/name ফরম্যাটে হাত দেবে না
// ✅ একবার fixed হলে আর touch করবে না
// =============================================
function fixAllProductLinks() {
    let fixedCount = 0;

    // --- <a href="...detail?id=XXX"> ---
    document.querySelectorAll('a[href*="detail?id="]').forEach(function(link) {
        if (link.closest('[data-no-fix="1"]') || link.getAttribute('data-no-fix') === '1') return;
        if (link.getAttribute('data-fixed') === '1') return; // already done

        const href = link.getAttribute('href');
        const match = href.match(/[?&]id=(\d+)/);
        if (!match) return;

        const productId = match[1];
        let productName = link.getAttribute('data-name') || '';
        if (!productName) {
            const card = link.closest('[data-name]') || link.closest('.product-card') 
                      || link.closest('[data-product-name]') || link.closest('[class*="card"]')
                      || link.closest('[class*="item"]');
            if (card) {
                productName = card.getAttribute('data-name') || card.getAttribute('data-product-name') || '';
                if (!productName) {
                    const t = card.querySelector('h3, h4, .product-title, .title, [class*="title"], [class*="name"]');
                    if (t) productName = t.textContent.trim();
                }
            }
        }
        link.setAttribute('href', getProductUrl(productId, productName));
        link.setAttribute('data-fixed', '1');
        fixedCount++;
    });

    // --- onclick="...detail?id=XXX" ---
    document.querySelectorAll('[onclick*="detail?id="]').forEach(function(el) {
        if (el.closest('[data-no-fix="1"]') || el.getAttribute('data-no-fix') === '1') return;
        if (el.getAttribute('data-fixed') === '1') return; // already done

        const oc = el.getAttribute('onclick');
        const match = oc.match(/[?&]id=(\d+)/);
        if (!match) return;

        const productId = match[1];
        let productName = el.getAttribute('data-name') || '';
        if (!productName) {
            const card = el.closest('[data-name]') || el.closest('.product-card') 
                      || el.closest('[data-product-name]') || el.closest('[class*="card"]')
                      || el.closest('[class*="item"]');
            if (card) {
                productName = card.getAttribute('data-name') || card.getAttribute('data-product-name') || '';
                if (!productName) {
                    const t = card.querySelector('h3, h4, .product-title, .title, [class*="title"], [class*="name"]');
                    if (t) productName = t.textContent.trim();
                }
            }
        }
        const newUrl = getProductUrl(productId, productName);
        // ✅ শুধু detail?id=XXX অংশ replace, বাকি অপরিবর্তিত
        const newOnclick = oc.replace(/detail\?id=\d+/g, 'detail/' + newUrl.split('/detail/')[1]);
        el.setAttribute('onclick', newOnclick);
        el.setAttribute('data-fixed', '1');
        fixedCount++;
    });

    if (fixedCount > 0) console.log('✅ Fixed ' + fixedCount + ' product links');
}

// =============================================
// ⚡ RUN ON LOAD (একবার + AJAX-এর জন্য ২ বার)
// =============================================
document.addEventListener('DOMContentLoaded', function() {
    fixAllProductLinks();
    setTimeout(fixAllProductLinks, 800);
});

// =============================================
// ⚡ OBSERVER — data-fixed="1" 덕분ে loop হবে না
// =============================================
const observer = new MutationObserver(function(mutations) {
    let hasNewLinks = false;
    mutations.forEach(function(mutation) {
        mutation.addedNodes.forEach(function(node) {
            if (node.nodeType === 1) {
                if ((node.matches && node.matches('a[href*="detail?id="], [onclick*="detail?id="]')) ||
                    (node.querySelector && node.querySelector('a[href*="detail?id="], [onclick*="detail?id="]'))) {
                    hasNewLinks = true;
                }
            }
        });
    });
    if (hasNewLinks) fixAllProductLinks();
});
observer.observe(document.body, { childList: true, subtree: true });
</script>
</body>
</html>