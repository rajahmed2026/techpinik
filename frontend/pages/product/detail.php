<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) session_start();

// ============================================
// 1. LOAD CONFIG
// ============================================
$config_file = __DIR__ . '/../../../config/config.php';

if (!file_exists($config_file)) die('Config file not found');
require_once $config_file;


// ============================================
// 2. DATABASE
// ============================================
$conn = getDB();
$site_url = defined('SITE_URL') ? SITE_URL : 'https://techpinik.com/';
$base_url = rtrim($site_url, '/') . '/';

// ============================================
// ✅ HELPER: Bengali-safe slug
// ============================================
if (!function_exists('tpMakeSlug')) {
    function tpMakeSlug($text) {
        $text = trim((string)$text);
        if ($text === '') return '';
        
        if (function_exists('normalizer_normalize')) {
            $text = normalizer_normalize($text, Normalizer::FORM_C);
        }
        
        $text = preg_replace_callback('/[A-Z]/', function($m) {
            return strtolower($m[0]);
        }, $text);
        
        $slug = preg_replace('/[^\p{L}\p{M}\p{N}\s-]+/u', '', $text);
        $slug = preg_replace('/[\s-]+/u', '-', $slug);
        return trim($slug, '-');
    }
}

// ============================================
// 3. ⚡ GET PRODUCT — SLUG (NAME) ONLY
// ============================================
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$id   = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!empty($slug) && strpos($slug, '%') !== false) {
    $slug = rawurldecode($slug);
}

// ⚡ product-{id} ফরম্যাট
if ($id == 0 && !empty($slug) && preg_match('/^product-(\d+)$/i', $slug, $pm)) {
    $id = (int)$pm[1];
}

if (!empty($slug) && preg_match('#^(\d+)(?:/(.*))?$#u', $slug, $m)) {
    if ($id == 0) $id = (int)$m[1];
    $slug = !empty($m[2]) ? trim($m[2]) : '';
}

if (!empty($slug) && $id == 0) {
    $slug_escaped = $conn->real_escape_string($slug);
    $user_slug_normalized = tpMakeSlug($slug);

    // Method 1: Exact normalized slug
    $q = $conn->query("SELECT id, name FROM products WHERE status = 'active'");
    if ($q) {
        while ($row = $q->fetch_assoc()) {
            $db_slug = tpMakeSlug($row['name']);
            if ($db_slug !== '' && $db_slug === $user_slug_normalized) {
                $id = (int)$row['id'];
                break;
            }
        }
    }

    // Method 2: LIKE match
    if ($id == 0) {
        $name_part = str_replace('-', ' ', $slug_escaped);
        $q = $conn->query("SELECT id FROM products 
            WHERE status = 'active' AND name LIKE '%$name_part%' LIMIT 1");
        if ($q && $q->num_rows > 0) {
            $id = (int)$q->fetch_assoc()['id'];
        }
    }

    // Method 3: প্রথম কয়েক শব্দ
    if ($id == 0) {
        $words = preg_split('/-+/u', $slug);
        if (count($words) >= 2) {
            $short_name = implode('%', array_slice($words, 0, 3));
            $short_escaped = $conn->real_escape_string($short_name);
            $q = $conn->query("SELECT id FROM products 
                WHERE status = 'active' AND name LIKE '%$short_escaped%' LIMIT 1");
            if ($q && $q->num_rows > 0) {
                $id = (int)$q->fetch_assoc()['id'];
            }
        }
    }

    // Method 4: slug column
    if ($id == 0) {
        $col = $conn->query("SHOW COLUMNS FROM products LIKE 'slug'");
        if ($col && $col->num_rows > 0) {
            $q = $conn->query("SELECT id FROM products 
                WHERE slug = '$slug_escaped' AND status = 'active' LIMIT 1");
            if ($q && $q->num_rows > 0) {
                $id = (int)$q->fetch_assoc()['id'];
            }
        }
    }
}

if ($id == 0) {
    header('Location: ' . $base_url . 'shop');
    exit;
}

// ============================================
// 4. GET PRODUCT
// ============================================
$product_query = $conn->query("
    SELECT p.*, c.name as category_name, c.slug as category_slug 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.id = $id AND p.status = 'active'
");
$product = $product_query ? $product_query->fetch_assoc() : null;

if (!$product) {
    header('Location: ' . $base_url . 'shop');
    exit;
}

// Brand
$product['brand_name'] = '';
$product['brand_slug'] = '';
$brand_col_check = $conn->query("SHOW COLUMNS FROM products LIKE 'brand_id'");
if ($brand_col_check && $brand_col_check->num_rows > 0 && !empty($product['brand_id'])) {
    $brand_q = $conn->query("SELECT name, slug FROM brands WHERE id = " . intval($product['brand_id']));
    if ($brand_q && $brand_q->num_rows > 0) {
        $b = $brand_q->fetch_assoc();
        $product['brand_name'] = $b['name'];
        $product['brand_slug'] = $b['slug'];
    }
}

// ============================================
// 5. ⚡ REDIRECT TO CLEAN URL
// ============================================
$clean_slug = tpMakeSlug($product['name']);
if (empty($clean_slug)) {
    $clean_slug = 'product-' . $product['id'];
}

$clean_url = rtrim($base_url, '/') . '/detail/' . $clean_slug;

$should_redirect = false;
$current_uri = $_SERVER['REQUEST_URI'];

if (!empty($_GET['id'])) $should_redirect = true;
if (preg_match('#/detail/\d+#', $current_uri)) $should_redirect = true;
if (strpos($current_uri, '/product/') !== false) $should_redirect = true;

if ($should_redirect) {
    $decoded_uri = rawurldecode($current_uri);
    $uri_slug = '';
    if (preg_match('#/detail/([^/?]+)#', $decoded_uri, $um)) {
        $uri_slug = tpMakeSlug($um[1]);
    }
    if ($uri_slug !== $clean_slug) {
        header("Location: " . $clean_url, true, 301);
        exit;
    }
}

// ============================================
// 6. GET IMAGES
// ============================================
$images = [];
$images_query = $conn->query("SELECT * FROM product_images WHERE product_id = $id ORDER BY is_primary DESC, order_position ASC");
if ($images_query) {
    while ($img = $images_query->fetch_assoc()) $images[] = $img;
}

// ============================================
// 7. GET VARIATIONS
// ============================================
$variations = [];
$variations_query = $conn->query("SELECT * FROM product_variations WHERE product_id = $id AND status = 'active' ORDER BY is_default DESC");
if ($variations_query) {
    while ($var = $variations_query->fetch_assoc()) {
        if (!isset($var['variation_label']) && isset($var['color_name'])) $var['variation_label'] = $var['color_name'];
        if (!isset($var['color_name']) && isset($var['variation_label'])) $var['color_name'] = $var['variation_label'];
        if (!isset($var['variation_type'])) $var['variation_type'] = 'color';
        $variations[] = $var;
    }
}

// ============================================
// 8. SPECIFICATIONS
// ============================================
$all_specs = [];
if (!empty($product['specifications'])) {
    $specs_data = json_decode($product['specifications'], true);
    if (is_array($specs_data)) $all_specs = $specs_data;
}
$key_features = array_slice($all_specs, 0, 5, true);

// ============================================
// 9. STOCK & COUPON
// ============================================
$is_out_of_stock = ($product['stock'] ?? 0) <= 0;

$product_coupon = null;
$coupon_table_check = $conn->query("SHOW TABLES LIKE 'coupons'");
if ($coupon_table_check && $coupon_table_check->num_rows > 0) {
    $cp_check = $conn->query("SELECT * FROM coupons WHERE product_id = $id AND status = 'active' LIMIT 1");
    if ($cp_check && $cp_check->num_rows > 0) $product_coupon = $cp_check->fetch_assoc();
}

// ============================================
// 10. HELPER: Image URL
// ============================================
if (!function_exists('getProductImageUrl')) {
    function getProductImageUrl($image_path, $base_url) {
        if (empty($image_path)) return rtrim($base_url, '/') . '/assets/images/no-image.png';
        $image_path = ltrim($image_path, '/');
        if (strpos($image_path, 'http') === 0) return $image_path;
        if (strpos($image_path, 'uploads/') === 0) return rtrim($base_url, '/') . '/' . $image_path;
        if (strpos($image_path, '/') === false) return rtrim($base_url, '/') . '/uploads/products/' . $image_path;
        return rtrim($base_url, '/') . '/' . $image_path;
    }
}

// ============================================
// 11. OG META
// ============================================
$og_image_raw = '';
if (!empty($images)) {
    foreach ($images as $img) {
        if (!empty($img['is_primary']) && $img['is_primary'] == 1) { $og_image_raw = $img['image_path']; break; }
    }
    if (empty($og_image_raw)) $og_image_raw = $images[0]['image_path'] ?? '';
}
$og_image = getProductImageUrl($og_image_raw, $base_url);

$og_title = htmlspecialchars($product['name']) . ' - TechPinik';
$og_description = !empty($product['description']) 
    ? htmlspecialchars(mb_substr(strip_tags($product['description']), 0, 200, 'UTF-8'))
    : htmlspecialchars($product['name'] . ' - Buy online at TechPinik.');
$og_url = $clean_url;

$page_title = $og_title;
$page_description = $og_description;
$og_image_url = $og_image;
$canonical_url = $clean_url;

// ============================================
// 12. INCLUDE HEADER
// ============================================
include __DIR__ . '/../../includes/header-middle.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $og_title; ?></title>
    <meta name="description" content="<?php echo $og_description; ?>">
    <meta property="og:type" content="product" />
    <meta property="og:title" content="<?php echo $og_title; ?>" />
    <meta property="og:description" content="<?php echo $og_description; ?>" />
    <meta property="og:url" content="<?php echo $og_url; ?>" />
    <meta property="og:image" content="<?php echo $og_image; ?>" />
    <link rel="canonical" href="<?php echo $canonical_url; ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ffb84d;
            --primary-dark: #ff9f4a;
            --primary-darker: #f08a1e;
            --primary-light: #fff5e1;
            --primary-lighter: #fffaf0;
            --text-dark: #1a1a2e;
            --text-light: #6c757d;
            --border-color: #e0e6ed;
            --bg-light: #f8f9fa;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; }
        
        .breadcrumb-section { background: #fff; padding: 15px 0; border-bottom: 1px solid var(--border-color); margin-bottom: 30px; }
        .breadcrumb-container { max-width: 1400px; margin: 0 auto; padding: 0 20px; }
        .breadcrumb { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 13px; }
        .breadcrumb a { color: var(--text-light); text-decoration: none; transition: 0.3s; }
        .breadcrumb a:hover { color: var(--primary-color); }
        .breadcrumb .separator { color: #ccc; }
        .breadcrumb .current { color: var(--primary-color); font-weight: 600; }
        
        .product-detail-container { max-width: 1400px; margin: 30px auto; padding: 0 20px 50px; }
        .product-detail-wrapper { display: grid; grid-template-columns: 400px 1fr; gap: 40px; background: white; border-radius: 20px; padding: 30px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); margin-bottom: 30px; }
        
        .product-gallery { position: sticky; top: 100px; }
        .main-image { width: 100%; height: 400px; display: flex; align-items: center; justify-content: center; background: white; border-radius: 15px; overflow: hidden; cursor: pointer; border: 1px solid var(--border-color); position: relative; }
        .main-image img { max-width: 90%; max-height: 90%; object-fit: contain; }
        .main-image .stock-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(220, 53, 69, 0.08); display: flex; align-items: center; justify-content: center; pointer-events: none; }
        .main-image .stock-overlay .stock-badge-circle { background: rgba(220, 53, 69, 0.92); color: #fff; padding: 12px 28px; border-radius: 50px; font-weight: 700; font-size: 16px; display: flex; align-items: center; gap: 10px; }
        
        .thumbnail-list { display: flex; gap: 10px; margin-top: 15px; flex-wrap: wrap; justify-content: center; }
        .thumbnail { width: 70px; height: 70px; border-radius: 8px; overflow: hidden; cursor: pointer; border: 2px solid transparent; background: var(--bg-light); }
        .thumbnail img { width: 100%; height: 100%; object-fit: cover; }
        .thumbnail:hover, .thumbnail.active { border-color: var(--primary-color); transform: scale(1.05); }
        
        .product-info { padding-right: 20px; }
        .product-title { font-size: 22px; font-weight: 700; color: var(--text-dark); margin-bottom: 15px; line-height: 1.3; }
        
        .price-delivery-wrapper { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 15px; }
        .product-price { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; }
        .current-price { font-size: 28px; font-weight: 700; color: var(--primary-color); }
        .old-price { font-size: 16px; color: #999; text-decoration: line-through; }
        .discount-badge { display: inline-block; background: var(--primary-color); color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .free-delivery-badge-small { display: inline-flex; align-items: center; gap: 5px; background: linear-gradient(135deg, #20c4c6, #0fa8aa); color: #fff; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        
        .stock-status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 14px; border-radius: 30px; font-size: 12px; font-weight: 600; }
        .stock-status-badge.in-stock { background: var(--primary-light); color: var(--primary-darker); }
        .stock-status-badge.out-stock { background: rgba(220, 53, 69, 0.12); color: #dc3545; }
        
        .product-meta-row { display: flex; flex-wrap: wrap; gap: 20px; background: var(--bg-light); padding: 12px 15px; border-radius: 12px; margin-bottom: 20px; }
        .meta-item { display: flex; align-items: center; gap: 6px; font-size: 12px; }
        .meta-item i { width: 18px; color: var(--primary-color); font-size: 13px; }
        .meta-item strong { color: var(--text-dark); font-weight: 600; }
        .meta-item span { color: var(--text-light); }
        .meta-item a { color: var(--primary-color); text-decoration: none; font-weight: 500; }
        .meta-item a:hover { text-decoration: underline; }
        
        .color-options { margin-bottom: 20px; padding: 10px 0; border-radius: 12px; transition: all 0.3s ease; }
        .color-options.highlight {
            background: rgba(255, 184, 77, 0.12);
            padding: 12px;
            border: 2px dashed var(--primary-color);
            box-shadow: 0 0 20px rgba(255, 184, 77, 0.2);
        }
        .color-options h4 { font-size: 14px; font-weight: 600; color: var(--text-dark); margin-bottom: 12px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .color-options h4 i { color: var(--primary-color); }
        .color-options h4 .selected-color-name { color: var(--primary-color); font-weight: 700; font-size: 13px; margin-left: 4px; }
        .color-options h4 .selected-color-name.not-selected { color: #dc3545; font-style: italic; font-weight: 600; }
        .color-selector { display: flex; gap: 12px; flex-wrap: wrap; padding: 8px; border-radius: 10px; transition: 0.3s; }
        .color-selector.warning-shake { animation: shakeWarning 0.6s ease; }
        .color-btn { display: flex; flex-direction: column; align-items: center; gap: 4px; cursor: pointer; padding: 4px; border-radius: 6px; border: none; background: transparent; min-width: 52px; }
        .color-btn:hover { transform: translateY(-2px); }
        .color-square { width: 40px; height: 40px; border-radius: 8px; border: 2px solid #ddd; overflow: hidden; background: #f5f5f5; position: relative; display: flex; align-items: center; justify-content: center; }
        .color-square img { width: 100%; height: 100%; object-fit: cover; }
        .color-btn.active .color-square { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(255,184,77,0.25); }
        .color-checkmark { position: absolute; bottom: -2px; right: -2px; width: 18px; height: 18px; background: var(--primary-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 10px; border: 2px solid #fff; opacity: 0; transform: scale(0.5); transition: all 0.25s ease; z-index: 2; }
        .color-btn.active .color-checkmark { opacity: 1; transform: scale(1); }
        .color-name { font-size: 10px; color: var(--text-light); font-weight: 500; text-align: center; max-width: 48px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .color-btn.active .color-name { color: var(--primary-darker); font-weight: 600; }
        .color-price { font-size: 9px; color: var(--primary-darker); font-weight: 600; background: var(--primary-light); padding: 1px 6px; border-radius: 8px; }
        .color-btn.out-of-stock-var { opacity: 0.5; cursor: not-allowed; }
        .color-btn.out-of-stock-var:hover { transform: none; }
        
        .spec-highlights { background: var(--bg-light); padding: 15px; border-radius: 12px; margin-bottom: 20px; }
        .spec-highlights h4 { font-size: 14px; font-weight: 600; color: var(--primary-darker); margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
        .spec-highlights h4 i { color: var(--primary-color); }
        .spec-highlights ul { list-style: none; }
        .spec-highlights li { padding: 6px 0; border-bottom: 1px dashed var(--border-color); font-size: 12px; color: var(--text-light); display: flex; align-items: baseline; }
        .spec-highlights li i { color: var(--primary-color); width: 16px; font-size: 11px; margin-right: 6px; flex-shrink: 0; }
        .spec-highlights .spec-label { font-weight: 600; color: var(--text-dark); width: 110px; flex-shrink: 0; }
        .spec-highlights .spec-colon { width: 15px; text-align: center; color: #999; flex-shrink: 0; }
        .spec-highlights .spec-value { flex: 1; }
        .view-full-spec { margin-top: 10px; text-align: left; }
        .view-full-spec a { color: var(--primary-darker); text-decoration: none; font-size: 12px; font-weight: 500; display: inline-flex; align-items: center; gap: 5px; }
        .view-full-spec a:hover { text-decoration: underline; }

        .action-buttons-wrapper { display: flex; flex-direction: column; gap: 14px; margin: 18px 0; }
        .action-row-main { display: flex; align-items: stretch; gap: 10px; flex-wrap: wrap; }
        
        .quantity-section { display: flex; align-items: center; background: #f8f9fa; border-radius: 12px; border: 2px solid var(--border-color); overflow: hidden; height: 52px; flex-shrink: 0; transition: 0.3s; }
        .quantity-section:focus-within { border-color: var(--primary-color); box-shadow: 0 0 0 4px rgba(255, 184, 77, 0.15); }
        .quantity-section .qty-btn { width: 42px; height: 48px; background: transparent; border: none; font-size: 16px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.25s; color: var(--text-dark); }
        .quantity-section .qty-btn:hover:not(:disabled) { background: var(--primary-light); color: var(--primary-darker); }
        .quantity-section .qty-btn:disabled { opacity: 0.4; cursor: not-allowed; }
        .quantity-section .qty-input { width: 50px; height: 48px; text-align: center; font-size: 15px; font-weight: 700; border: none; background: transparent; color: var(--primary-darker); -moz-appearance: textfield; }
        .quantity-section .qty-input::-webkit-outer-spin-button, .quantity-section .qty-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .quantity-section .qty-input:focus { outline: none; }
        .quantity-section .qty-input:disabled { opacity: 0.5; }

        .btn-add-cart {
            display: inline-flex; align-items: center; justify-content: center;
            background: #ffffff; color: var(--primary-darker);
            border: 2px solid var(--primary-color);
            padding: 0 16px; height: 52px; border-radius: 12px;
            font-size: 18px; cursor: pointer;
            transition: color 0.35s ease, transform 0.3s ease, box-shadow 0.3s ease, opacity 0.3s;
            white-space: nowrap; flex: 0 0 auto; min-width: 56px;
            position: relative; overflow: hidden; z-index: 1;
        }
        .btn-add-cart::before { content: ''; position: absolute; top: 0; left: 0; width: 0; height: 100%; background: var(--primary-color); transition: width 0.35s ease; z-index: -1; }
        .btn-add-cart:hover:not(:disabled)::before { width: 100%; }
        .btn-add-cart:hover:not(:disabled) { color: #ffffff; transform: translateY(-2px); box-shadow: 0 10px 25px rgba(255, 184, 77, 0.4); }
        .btn-add-cart:active:not(:disabled) { transform: translateY(0); }
        .btn-add-cart:disabled { opacity: 0.55; cursor: not-allowed; background: #f5f5f5; border-color: #ddd; color: #999; }
        .btn-add-cart i { font-size: 18px; transition: transform 0.3s ease; }
        .btn-add-cart:hover:not(:disabled) i { transform: scale(1.1); }

        .btn-buy-now {
            display: inline-flex; align-items: center; justify-content: center; gap: 12px;
            background: linear-gradient(135deg, #ff6b35 0%, #ff8c42 35%, #ffb84d 100%);
            color: #ffffff; border: none; padding: 0 34px; height: 52px;
            border-radius: 12px; font-family: 'Inter', sans-serif;
            font-size: 15px; font-weight: 800; letter-spacing: 1.2px;
            text-transform: uppercase; cursor: pointer;
            transition: all 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            white-space: nowrap; flex: 1; min-width: 160px;
            position: relative; overflow: hidden;
            box-shadow: 0 8px 20px rgba(255, 107, 53, 0.45);
        }
        .btn-buy-now::before { content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: linear-gradient(90deg, transparent 0%, rgba(255, 255, 255, 0.4) 50%, transparent 100%); transition: left 0.6s ease; pointer-events: none; }
        .btn-buy-now:hover:not(:disabled)::before { left: 100%; }
        .btn-buy-now:hover:not(:disabled) { transform: translateY(-3px); background: linear-gradient(135deg, #ff7d4d 0%, #ff9d52 35%, #ffc966 100%); box-shadow: 0 14px 35px rgba(255, 107, 53, 0.65); }
        .btn-buy-now:active:not(:disabled) { transform: translateY(-1px) scale(0.99); }
        .btn-buy-now:disabled { opacity: 0.55; cursor: not-allowed; box-shadow: none; background: linear-gradient(135deg, #a0aec0, #718096); }
        .btn-buy-now i { font-size: 18px; transition: transform 0.3s ease; }
        .btn-buy-now .bounce-icon { display: inline-block; animation: buyNowBounce 1.4s ease-in-out infinite; filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.15)); }
        @keyframes buyNowBounce { 0%, 100% { transform: translateY(0) scale(1); } 50% { transform: translateY(-4px) scale(1.1); } }
        .btn-buy-now:hover:not(:disabled) .bounce-icon { animation-play-state: paused; transform: translateY(-2px) scale(1.15) rotate(-8deg); }
        .btn-buy-now:disabled .bounce-icon { animation: none; }
        .btn-buy-now span { position: relative; display: inline-block; text-shadow: 0 2px 4px rgba(0, 0, 0, 0.15); }

        .btn-out-of-stock-large { background: #f8f9fa; color: #dc3545; border: 2px solid #dc3545; cursor: not-allowed; padding: 12px 28px; border-radius: 12px; font-size: 15px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 52px; width: 100%; text-transform: uppercase; letter-spacing: 0.6px; }

        .share-section { display: flex; align-items: center; gap: 15px; padding-top: 15px; border-top: 1px solid var(--border-color); flex-wrap: wrap; margin-top: 20px; }
        .share-section span { font-weight: 600; color: var(--text-dark); font-size: 12px; }
        .share-icons { display: flex; gap: 8px; }
        .share-icons a { width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; background: var(--bg-light); border-radius: 50%; color: var(--text-dark); transition: 0.3s; text-decoration: none; font-size: 13px; }
        .share-icons a:hover { background: var(--primary-color); color: #ffffff; }
        
        .gallery-section { background: white; border-radius: 20px; padding: 30px; margin-bottom: 30px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .gallery-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .gallery-item { width: 100%; height: 400px; display: flex; align-items: center; justify-content: center; background: #ffffff; border-radius: 15px; overflow: hidden; cursor: pointer; border: 1px solid var(--border-color); position: relative; transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94); }
        .gallery-item img { max-width: 90%; max-height: 90%; object-fit: contain; display: block; transition: transform 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94); }
        .gallery-item:hover { border-color: var(--primary-color); transform: translateY(-5px); box-shadow: 0 12px 30px rgba(255, 184, 77, 0.25); z-index: 2; }
        .gallery-item:hover img { transform: scale(1.05); }
        .gallery-item .gallery-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255, 184, 77, 0.3); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.4s ease; border-radius: 15px; }
        .gallery-item:hover .gallery-overlay { opacity: 1; }
        .gallery-item .gallery-overlay i { color: #fff; font-size: 36px; transform: scale(0.5); transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1); }
        .gallery-item:hover .gallery-overlay i { transform: scale(1); }
        
        .product-tabs { background: white; border-radius: 20px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); overflow: hidden; margin-top: 30px; }
        .tab-headers { display: flex; border-bottom: 1px solid var(--border-color); background: var(--bg-light); flex-wrap: wrap; }
        .tab-btn { padding: 12px 24px; background: none; border: none; font-size: 14px; font-weight: 600; cursor: pointer; color: var(--text-light); position: relative; }
        .tab-btn:hover { color: var(--primary-darker); }
        .tab-btn.active { color: var(--primary-darker); background: white; }
        .tab-btn.active::after { content: ''; position: absolute; bottom: -1px; left: 0; right: 0; height: 2px; background: var(--primary-color); }
        .tab-content { padding: 25px; display: none; animation: fadeIn 0.3s ease; }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        @keyframes shakeWarning {
            0%, 100% { transform: translateX(0); background: transparent; }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-8px); background: rgba(220,53,69,0.08); }
            20%, 40%, 60%, 80% { transform: translateX(8px); background: rgba(220,53,69,0.08); }
        }
        
        .specs-table { width: 100%; border-collapse: collapse; }
        .specs-table tr { border-bottom: 1px solid var(--border-color); }
        .specs-table td { padding: 10px; font-size: 13px; }
        .specs-table td:first-child { font-weight: 600; width: 30%; background: var(--bg-light); }
        
        .description-content { line-height: 1.7; color: var(--text-light); font-size: 14px; }
        .description-content p { margin-bottom: 15px; }
        
        /* ============================================ */
        /* ⚡ RELATED PRODUCTS — 4-COLUMN GRID */
        /* ============================================ */
        .related-products { margin-top: 50px; width: 100%; }
        .related-title {
            font-size: 20px; font-weight: 700; color: var(--primary-darker);
            margin-bottom: 25px; padding-bottom: 10px;
            border-bottom: 3px solid var(--primary-color);
            display: inline-block;
        }
        .related-grid {
            display: grid !important;
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 20px !important;
            width: 100%;
            align-items: stretch;
        }
        .related-card {
            background: white; border-radius: 12px; overflow: hidden;
            cursor: pointer; transition: all 0.3s ease;
            border: 1px solid var(--border-color);
            display: flex; flex-direction: column; width: 100%;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .related-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(255, 184, 77, 0.25);
            border-color: var(--primary-color);
        }
        .related-img {
            width: 100%; height: 160px; display: flex;
            align-items: center; justify-content: center;
            background: white; padding: 15px; overflow: hidden;
        }
        .related-img img {
            max-width: 100%; max-height: 100%; object-fit: contain;
            transition: transform 0.4s ease;
        }
        .related-card:hover .related-img img { transform: scale(1.05); }
        .related-info {
            padding: 12px; text-align: center;
            display: flex; flex-direction: column; gap: 6px; flex: 1;
        }
        .related-info h4 {
            font-size: 13px; font-weight: 600; color: var(--text-dark);
            margin: 0; min-height: 36px;
            display: -webkit-box; -webkit-line-clamp: 2;
            -webkit-box-orient: vertical; overflow: hidden;
            line-height: 1.35;
        }
        .related-price {
            font-size: 15px; font-weight: 700;
            color: var(--primary-darker); margin: 4px 0;
        }
        .related-stock-badge {
            font-size: 10px; font-weight: 600;
            padding: 3px 10px; border-radius: 20px;
            display: inline-block; margin: 0 auto; width: fit-content;
        }
        .related-stock-badge.in-stock { background: var(--primary-light); color: var(--primary-darker); }
        .related-stock-badge.out-stock { background: rgba(220, 53, 69, 0.15); color: #dc3545; }
        
        .image-modal { display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.95); align-items: center; justify-content: center; flex-direction: column; }
        .modal-close { position: absolute; top: 20px; right: 35px; color: #fff; font-size: 40px; cursor: pointer; }
        .modal-content-wrapper { display: flex; flex-direction: column; align-items: center; justify-content: center; max-width: 90%; max-height: 80vh; }
        .modal-main-container { position: relative; display: flex; align-items: center; justify-content: center; }
        .modal-content-box img { max-width: 70vw; max-height: 60vh; object-fit: contain; }
        .modal-nav { background: rgba(255,255,255,0.3); border: none; width: 40px; height: 40px; border-radius: 50%; cursor: pointer; font-size: 18px; color: white; margin: 0 10px; }
        .modal-nav:hover { background: var(--primary-color); color: #ffffff; }
        .modal-thumbnails { display: flex; justify-content: center; gap: 10px; margin-top: 20px; flex-wrap: wrap; }
        .modal-thumbnails img { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; cursor: pointer; border: 2px solid transparent; }
        .modal-thumbnails img:hover { transform: scale(1.05); }
        .modal-thumbnails img.active-thumb { border-color: var(--primary-color); }
        
        .notification { position: fixed; bottom: 30px; right: 30px; padding: 10px 18px; border-radius: 8px; background: var(--primary-color); color: white; z-index: 9999; transform: translateX(400px); transition: 0.3s; font-size: 13px; display: flex; align-items: center; gap: 8px; }
        .notification.show { transform: translateX(0); }
        .notification-success { background: #28a745; }
        .notification-info { background: var(--primary-dark); }
        .notification-warning { background: #ffc107; color: var(--text-dark); }
        
        @media (max-width: 992px) {
            .product-detail-wrapper { grid-template-columns: 1fr; gap: 25px; padding: 20px; }
            .product-gallery { position: relative; top: 0; }
            .main-image { height: 350px; }
            .gallery-grid { grid-template-columns: repeat(2, 1fr); gap: 18px; }
            .gallery-item { height: 350px; }
            .related-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 15px !important; }
            .related-img { height: 140px; }
            .related-info h4 { font-size: 12px; min-height: 32px; }
            .related-price { font-size: 14px; }
        }
        
        @media (max-width: 767px) {
            .product-detail-wrapper { padding: 15px; }
            .main-image { height: 280px; }
            .thumbnail { width: 55px; height: 55px; }
            .product-title { font-size: 18px; }
            .product-info { padding-right: 0; }
            .price-delivery-wrapper { justify-content: center; text-align: center; }
            .product-price { justify-content: center; }
            .action-row-main { flex-direction: row; justify-content: center; gap: 8px; flex-wrap: wrap; }
            .quantity-section { height: 46px; flex: 0 0 auto; }
            .quantity-section .qty-btn { width: 36px; height: 42px; font-size: 14px; }
            .quantity-section .qty-input { width: 42px; height: 42px; font-size: 14px; }
            .btn-add-cart, .btn-buy-now { height: 46px; font-size: 13px; padding: 0 14px; min-width: 0; flex: 1; gap: 6px; }
            .btn-add-cart { flex: 0 0 auto; padding: 0 12px; }
            .btn-add-cart i { font-size: 15px; }
            .btn-buy-now i { font-size: 16px; }
            .tab-btn { padding: 10px 16px; font-size: 12px; }
            .gallery-section { padding: 20px 15px; border-radius: 16px; margin: 0 0 25px 0; }
            .gallery-grid { grid-template-columns: 1fr; gap: 15px; }
            .gallery-item { height: 320px; border-radius: 12px; }
            .related-products { margin-top: 35px; }
            .related-title { font-size: 18px; margin-bottom: 18px; }
            .related-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 10px !important; }
            .related-img { height: 130px; padding: 10px; }
            .related-info { padding: 10px 8px; }
            .related-info h4 { font-size: 11px; min-height: 30px; }
            .related-price { font-size: 13px; }
            .related-stock-badge { font-size: 9px; padding: 2px 8px; }
        }
        
        @media (max-width: 480px) {
            .main-image { height: 220px; }
            .product-title { font-size: 16px; }
            .current-price { font-size: 20px; }
            .old-price { font-size: 12px; }
            .action-row-main { gap: 6px; }
            .quantity-section { height: 42px; flex: 0 0 auto; }
            .quantity-section .qty-btn { width: 32px; height: 38px; }
            .quantity-section .qty-input { width: 38px; height: 38px; }
            .btn-add-cart, .btn-buy-now { height: 42px; font-size: 12px; padding: 0 12px; }
            .btn-add-cart { flex: 0 0 auto; }
            .gallery-item { height: 280px; border-radius: 10px; }
            .related-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 8px !important; }
            .related-img { height: 110px; padding: 8px; }
            .related-info { padding: 8px 6px; }
            .related-info h4 { font-size: 10px; min-height: 28px; }
            .related-price { font-size: 12px; }
        }
    </style>
</head>
<body>

<!-- BREADCRUMB -->
<div class="breadcrumb-section">
    <div class="breadcrumb-container">
        <div class="breadcrumb">
            <a href="<?php echo $base_url; ?>">Home</a>
            <span class="separator">/</span>
            <?php if ($product['category_name']): ?>
            <a href="<?php echo $base_url; ?>shop?category=<?php echo urlencode($product['category_slug']); ?>"><?php echo htmlspecialchars($product['category_name']); ?></a>
            <span class="separator">/</span>
            <?php endif; ?>
            <span class="current"><?php echo htmlspecialchars(substr($product['name'], 0, 50)); ?></span>
        </div>
    </div>
</div>

<!-- PRODUCT DETAIL -->
<div class="product-detail-container">
    <div class="product-detail-wrapper">
        <div class="product-gallery">
            <div class="main-image" onclick="openImageModal(0)">
                <img id="mainImg" src="<?php echo getProductImageUrl($images[0]['image_path'] ?? '', $base_url); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                <?php if ($is_out_of_stock): ?>
                <div class="stock-overlay">
                    <div class="stock-badge-circle"><i class="fas fa-ban"></i> Out of Stock</div>
                </div>
                <?php endif; ?>
            </div>
            <div class="thumbnail-list" id="thumbnailList">
                <?php foreach ($images as $index => $img): ?>
                <div class="thumbnail <?php echo $index == 0 ? 'active' : ''; ?>" onclick="changeMainImage('<?php echo getProductImageUrl($img['image_path'], $base_url); ?>', <?php echo $index; ?>)">
                    <img src="<?php echo getProductImageUrl($img['image_path'], $base_url); ?>" alt="Thumbnail">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="product-info">
            <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
            
            <div class="product-meta-row">
                <div class="meta-item"><i class="fas fa-barcode"></i> <strong>Code:</strong> <span><?php echo !empty($product['product_code']) ? htmlspecialchars($product['product_code']) : '#'.str_pad($product['id'],6,'0',STR_PAD_LEFT); ?></span></div>
                <div class="meta-item"><i class="fas fa-building"></i> <strong>Brand:</strong> <span><?php echo !empty($product['brand_name']) ? '<a href="'.$base_url.'shop?brand='.urlencode($product['brand_name']).'">'.htmlspecialchars($product['brand_name']).'</a>' : 'N/A'; ?></span></div>
                <div class="meta-item">
                    <i class="fas fa-check-circle"></i> <strong>Availability:</strong>
                    <span class="stock-status-badge <?php echo $is_out_of_stock ? 'out-stock' : 'in-stock'; ?>">
                        <i class="fas <?php echo $is_out_of_stock ? 'fa-times-circle' : 'fa-check-circle'; ?>"></i>
                        <?php echo $is_out_of_stock ? 'Out of Stock' : 'In Stock'; ?>
                    </span>
                </div>
            </div>
            
            <div class="price-delivery-wrapper">
                <div class="product-price">
                    <?php if (!empty($variations)): ?>
                        <span style="font-size:12px; color:#888; font-weight:600;">Starting from</span>
                    <?php endif; ?>
                    <span class="current-price" id="currentPrice">Tk. <?php echo number_format($product['price'], 0); ?></span>
                    <?php if (!empty($product['compare_price']) && $product['compare_price'] > $product['price']): ?>
                    <span class="old-price" id="oldPrice">Tk. <?php echo number_format($product['compare_price'], 0); ?></span>
                    <span class="discount-badge" id="discountBadge">-<?php echo round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100); ?>%</span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($product['free_delivery']) && $product['free_delivery'] == 1): ?>
                <span class="free-delivery-badge-small"><i class="fas fa-truck"></i> Free Delivery</span>
                <?php endif; ?>
            </div>
 
            <?php if (!empty($variations)): ?>
            <div class="color-options">
                <h4><i class="fas fa-palette"></i> Color Family: <span class="selected-color-name not-selected" id="selectedColorName">Please select a variation</span></h4>
                <div class="color-selector" id="colorSelector">
                    <?php foreach ($variations as $index => $var): 
                        $var_price = $product['price'] + floatval($var['additional_price']);
                        $var_out_of_stock = ($var['stock'] ?? 0) <= 0;
                        $var_label = $var['color_name'] ?? $var['variation_label'] ?? 'Variation';
                        $var_color_code = $var['color_code'] ?? '#ccc';
                    ?>
                    <div class="color-btn <?php echo $var_out_of_stock ? 'out-of-stock-var' : ''; ?>" data-index="<?php echo $index; ?>" onclick="selectColor(this, <?php echo $index; ?>)">
                        <div class="color-square" style="background-color: <?php echo htmlspecialchars($var_color_code); ?>;">
                            <?php if (!empty($var['color_image'])): ?>
                            <img src="<?php echo getProductImageUrl($var['color_image'], $base_url); ?>" alt="<?php echo htmlspecialchars($var_label); ?>">
                            <?php endif; ?>
                            <span class="color-checkmark"><i class="fas fa-check"></i></span>
                        </div>
                        <span class="color-name"><?php echo htmlspecialchars($var_label); ?></span>
                        <?php if ($var['additional_price'] != 0): ?>
                        <span class="color-price"><?php echo ($var['additional_price'] > 0 ? '+' : '') . 'Tk. ' . number_format($var['additional_price'], 0); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!$is_out_of_stock): ?>
            <div class="action-buttons-wrapper">
                <div class="action-row-main">
                    <div class="quantity-section" id="quantitySection">
                        <button class="qty-btn" onclick="decrementQty()" id="qtyMinusBtn"><i class="fas fa-minus"></i></button>
                        <input type="number" id="quantity" class="qty-input" value="1" min="1" max="<?php echo $product['stock'] ?? 10; ?>" onchange="handleQtyChange()">
                        <button class="qty-btn" onclick="incrementQty()" id="qtyPlusBtn"><i class="fas fa-plus"></i></button>
                    </div>
                    
                    <button class="btn-add-cart" onclick="addToCartFromDetail()" id="addToCartBtn" title="Add to Cart">
                        <i class="fas fa-shopping-cart"></i>
                    </button>
                    
                    <button class="btn-buy-now" onclick="buyNow()" id="buyNowBtn">
                        <i class="fas fa-bolt bounce-icon"></i> <span>Buy Now</span>
                    </button>
                </div>
            </div>
            <?php else: ?>
            <div class="action-buttons-wrapper">
                <button class="btn-out-of-stock-large" disabled><i class="fas fa-ban"></i> Out of Stock</button>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($key_features)): ?>
            <div class="spec-highlights">
                <h4><i class="fas fa-microchip"></i> Key Features</h4>
                <ul>
                    <?php foreach ($key_features as $key => $value): ?>
                    <li><i class="fas fa-check-circle"></i><span class="spec-label"><?php echo htmlspecialchars($key); ?></span><span class="spec-colon">:</span><span class="spec-value"><?php echo htmlspecialchars($value); ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <div class="view-full-spec"><a href="#" onclick="goToSpecificationTab(); return false;"><i class="fas fa-arrow-right"></i> View Full Specification</a></div>
            </div>
            <?php endif; ?>
            
            <div class="share-section">
                <span><i class="fas fa-share-alt"></i> Share:</span>
                <div class="share-icons">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($clean_url); ?>" target="_blank"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode($clean_url); ?>&text=<?php echo urlencode($product['name']); ?>" target="_blank"><i class="fab fa-twitter"></i></a>
                    <a href="https://wa.me/?text=<?php echo urlencode($product['name'] . ' - ' . $clean_url); ?>" target="_blank"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>
        </div>
    </div>
    
    <?php if (!empty($images)): ?>
    <div class="gallery-section">
        <div class="gallery-grid">
            <?php foreach ($images as $index => $img): 
                $img_url = getProductImageUrl($img['image_path'], $base_url);
            ?>
            <div class="gallery-item" onclick="openImageModal(<?php echo $index; ?>)">
                <img src="<?php echo $img_url; ?>" alt="Product Image <?php echo $index+1; ?>">
                <div class="gallery-overlay"><i class="fas fa-expand"></i></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="product-tabs">
        <div class="tab-headers">
            <button class="tab-btn active" data-tab="specification">Specification</button>
            <button class="tab-btn" data-tab="description">Description</button>
        </div>
        
        <div id="tab-specification" class="tab-content active">
            <?php if (!empty($all_specs)): ?>
            <table class="specs-table">
                <?php foreach ($all_specs as $key => $value): ?>
                <tr><td><?php echo htmlspecialchars($key); ?></td><td><?php echo htmlspecialchars($value); ?></td></tr>
                <?php endforeach; ?>
             </table>
            <?php else: ?>
            <div style="text-align:center; padding:40px;"><i class="fas fa-microchip" style="font-size:48px; color:#ccc;"></i><p style="margin-top:15px;">No specifications available.</p></div>
            <?php endif; ?>
        </div>
        
        <div id="tab-description" class="tab-content">
            <div class="description-content"><?php echo !empty($product['description']) ? $product['description'] : '<p>No description available.</p>'; ?></div>
        </div>
    </div>
    
    <?php
    $related_products = [];
    if (!empty($product['category_id'])) {
        $related_query = $conn->query("
            SELECT p.*, (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image 
            FROM products p 
            WHERE p.category_id = {$product['category_id']} AND p.id != $id AND p.status = 'active' LIMIT 4
        ");
        if ($related_query && $related_query->num_rows > 0) {
            while ($row = $related_query->fetch_assoc()) $related_products[] = $row;
        }
    }
    ?>
    
    <?php if (!empty($related_products)): ?>
    <div class="related-products">
        <h2 class="related-title">Related Products</h2>
        <div class="related-grid">
            <?php foreach ($related_products as $rel): 
                $rel_out_of_stock = ($rel['stock'] ?? 0) <= 0;
                $rel_slug = tpMakeSlug($rel['name']);
                if (empty($rel_slug)) $rel_slug = 'product-' . $rel['id'];
                $rel_url = rtrim($base_url, '/') . '/detail/' . $rel_slug;
            ?>
            <div class="related-card" onclick="window.location.href='<?php echo htmlspecialchars($rel_url); ?>'">
                <div class="related-img">
                    <img src="<?php echo getProductImageUrl($rel['primary_image'] ?? '', $base_url); ?>" alt="<?php echo htmlspecialchars($rel['name']); ?>">
                </div>
                <div class="related-info">
                    <h4><?php echo htmlspecialchars(substr($rel['name'], 0, 40)); ?></h4>
                    <div class="related-price">Tk. <?php echo number_format($rel['price'], 0); ?></div>
                    <span class="related-stock-badge <?php echo $rel_out_of_stock ? 'out-stock' : 'in-stock'; ?>">
                        <?php echo $rel_out_of_stock ? 'Out of Stock' : 'In Stock'; ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- IMAGE MODAL -->
<div id="imageModal" class="image-modal">
    <span class="modal-close" onclick="closeModal()">&times;</span>
    <div class="modal-content-wrapper">
        <div class="modal-main-container">
            <button class="modal-nav prev-image" onclick="changeModalImage(-1)"><i class="fas fa-chevron-left"></i></button>
            <div class="modal-content-box"><img id="modalMainImg" src=""></div>
            <button class="modal-nav next-image" onclick="changeModalImage(1)"><i class="fas fa-chevron-right"></i></button>
        </div>
        <div class="modal-thumbnails" id="modalThumbnails"></div>
    </div>
</div>

<script>
const productId = <?php echo $product['id']; ?>;
const productName = <?php echo json_encode($product['name'], JSON_UNESCAPED_UNICODE); ?>;
let productPrice = <?php echo $product['price']; ?>;
const basePrice = <?php echo $product['price']; ?>;
const baseComparePrice = <?php echo !empty($product['compare_price']) ? $product['compare_price'] : 0; ?>;
const baseStock = <?php echo $product['stock'] ?? 0; ?>;
const productImage = <?php echo json_encode(!empty($images[0]['image_path']) ? basename($images[0]['image_path']) : ''); ?>;
const isOutOfStock = <?php echo $is_out_of_stock ? 'true' : 'false'; ?>;
const hasVariations = <?php echo !empty($variations) ? 'true' : 'false'; ?>;

const variations = <?php 
    $vd = [];
    foreach ($variations as $v) {
        $vd[] = [
            'id' => $v['id'],
            'name' => $v['color_name'] ?? $v['variation_label'] ?? 'Variation',
            'price' => $product['price'] + floatval($v['additional_price']),
            'compare_price' => !empty($product['compare_price']) ? $product['compare_price'] + floatval($v['additional_price']) : 0,
            'stock' => intval($v['stock'] ?? 0)
        ];
    }
    echo json_encode($vd, JSON_UNESCAPED_UNICODE);
?>;

let modalImages = <?php 
    $img_arr = [];
    foreach ($images as $img) $img_arr[] = getProductImageUrl($img['image_path'], $base_url);
    echo json_encode($img_arr);
?>;

let currentPrice = basePrice;
let currentStock = baseStock;
let currentVariationId = null;
let selectedVariation = '';
let modalCurrentIndex = 0;

function changeMainImage(src, idx) {
    document.getElementById('mainImg').src = src;
    document.querySelectorAll('.thumbnail').forEach((t, i) => t.classList.toggle('active', i === idx));
}

function openImageModal(index) {
    modalCurrentIndex = index;
    document.getElementById('imageModal').style.display = 'flex';
    document.getElementById('modalMainImg').src = modalImages[index];
    renderModalThumbs();
    document.body.style.overflow = 'hidden';
}

function renderModalThumbs() {
    const wrap = document.getElementById('modalThumbnails');
    wrap.innerHTML = '';
    modalImages.forEach((url, i) => {
        const img = document.createElement('img');
        img.src = url;
        if (i === modalCurrentIndex) img.classList.add('active-thumb');
        img.onclick = () => {
            modalCurrentIndex = i;
            document.getElementById('modalMainImg').src = modalImages[i];
            renderModalThumbs();
        };
        wrap.appendChild(img);
    });
}

function changeModalImage(dir) {
    modalCurrentIndex = (modalCurrentIndex + dir + modalImages.length) % modalImages.length;
    document.getElementById('modalMainImg').src = modalImages[modalCurrentIndex];
    renderModalThumbs();
}

function closeModal() {
    document.getElementById('imageModal').style.display = 'none';
    document.body.style.overflow = '';
}

function selectColor(el, index) {
    const v = variations[index];
    if (!v || v.stock <= 0) { showNotification('This variation is out of stock', 'warning'); return; }
    
    document.querySelectorAll('.color-btn').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
    
    currentVariationId = v.id;
    selectedVariation = v.name;
    currentPrice = v.price;
    currentStock = v.stock;
    productPrice = v.price;
    
    const currentPriceEl = document.getElementById('currentPrice');
    if (currentPriceEl) {
        const wrap = currentPriceEl.parentElement;
        wrap.innerHTML = '<span class="current-price" id="currentPrice">Tk. ' + Math.round(v.price) + '</span>';
        if (v.compare_price > v.price) {
            wrap.innerHTML += ' <span class="old-price" id="oldPrice">Tk. ' + Math.round(v.compare_price) + '</span>';
            const disc = Math.round(((v.compare_price - v.price) / v.compare_price) * 100);
            wrap.innerHTML += ' <span class="discount-badge">-' + disc + '%</span>';
        }
    }
    
    const colorNameEl = document.getElementById('selectedColorName');
    if (colorNameEl) {
        colorNameEl.textContent = v.name;
        colorNameEl.classList.remove('not-selected');
    }
    
    const qty = document.getElementById('quantity');
    if (qty) { qty.max = v.stock; if (parseInt(qty.value) > v.stock) qty.value = v.stock; }
    
    showNotification('Variation selected: ' + v.name, 'success');
    
    const varImg = el.querySelector('.color-square img');
    if (varImg) document.getElementById('mainImg').src = varImg.src;
}

function getQuantity() {
    const q = document.getElementById('quantity');
    return q ? parseInt(q.value) || 1 : 1;
}

function incrementQty() {
    if (hasVariations && !currentVariationId) {
        checkVariation();
        return;
    }
    const q = document.getElementById('quantity');
    if (!q) return;
    const max = currentStock > 0 ? currentStock : baseStock;
    if (parseInt(q.value) < max) q.value = parseInt(q.value) + 1;
    else showNotification('Max available: ' + max, 'warning');
}

function decrementQty() {
    if (hasVariations && !currentVariationId) {
        checkVariation();
        return;
    }
    const q = document.getElementById('quantity');
    if (!q) return;
    if (parseInt(q.value) > 1) q.value = parseInt(q.value) - 1;
}

function handleQtyChange() {
    const q = document.getElementById('quantity');
    if (!q) return;
    let val = parseInt(q.value) || 1;
    const max = currentStock > 0 ? currentStock : baseStock;
    if (val < 1) val = 1;
    if (val > max) val = max;
    q.value = val;
}

// ⚡ Variation চেক — না হলে উপরে scroll + shake + notification
function checkVariation() {
    if (hasVariations && !currentVariationId) {
        showNotification('Please select a variation first', 'warning');
        
        const selector = document.getElementById('colorSelector');
        const colorOptions = document.querySelector('.color-options');
        
        if (colorOptions) {
            colorOptions.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            if (selector) {
                selector.classList.add('warning-shake');
                setTimeout(() => selector.classList.remove('warning-shake'), 800);
            }
            
            colorOptions.classList.add('highlight');
            setTimeout(() => colorOptions.classList.remove('highlight'), 2000);
        }
        
        return false;
    }
    return true;
}

function addToCartFromDetail() {
    if (!checkVariation()) return;
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let key = productId + '_' + (selectedVariation || 'default');
    let existing = cart.find(i => i.key === key);
    const qty = getQuantity();
    
    if (existing) existing.quantity += qty;
    else cart.push({
        key: key, id: productId,
        name: productName + (selectedVariation ? ' (' + selectedVariation + ')' : ''),
        price: currentPrice, image: productImage, quantity: qty,
        variationId: currentVariationId, selectedColor: selectedVariation
    });
    
    localStorage.setItem('cart', JSON.stringify(cart));
    showNotification('Added to cart!', 'success');
    updateCartCount();
}

function buyNow() {
    if (!checkVariation()) return;
    addToCartFromDetail();
    window.location.href = '<?php echo $base_url; ?>checkout';
}

function updateCartCount() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let total = cart.reduce((s, i) => s + i.quantity, 0);
    document.querySelectorAll('.cart-count').forEach(el => {
        if (el) { el.innerText = total; el.style.display = total > 0 ? 'flex' : 'none'; }
    });
}

function showNotification(msg, type) {
    let n = document.createElement('div');
    n.className = 'notification notification-' + type;
    const icon = type === 'success' ? 'check-circle' : (type === 'warning' ? 'exclamation-triangle' : 'info-circle');
    n.innerHTML = '<i class="fas fa-' + icon + '"></i> ' + msg;
    document.body.appendChild(n);
    setTimeout(() => n.classList.add('show'), 10);
    setTimeout(() => { n.classList.remove('show'); setTimeout(() => n.remove(), 300); }, 3000);
}

document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        this.classList.add('active');
        const tabEl = document.getElementById('tab-' + this.dataset.tab);
        if (tabEl) tabEl.classList.add('active');
    });
});

function goToSpecificationTab() {
    const b = document.querySelector('.tab-btn[data-tab="specification"]');
    if (b) { b.click(); b.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
}

document.addEventListener('keydown', function(e) {
    const modal = document.getElementById('imageModal');
    if (modal && modal.style.display === 'flex') {
        if (e.key === 'Escape') closeModal();
        if (e.key === 'ArrowLeft') changeModalImage(-1);
        if (e.key === 'ArrowRight') changeModalImage(1);
    }
});

// ⚡ Quantity field-এ ক্লিক করলে variation-এ scroll
document.addEventListener('DOMContentLoaded', function() {
    const qtyInput = document.getElementById('quantity');
    if (qtyInput) {
        qtyInput.addEventListener('focus', function() {
            if (hasVariations && !currentVariationId) {
                checkVariation();
                this.blur();
            }
        });
    }
});

updateCartCount();
</script>

<?php 
include __DIR__ . '/../../includes/sidebar-icons.php';
include __DIR__ . '/../../includes/footer.php';
?>
</body>
</html>