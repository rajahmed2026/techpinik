<?php
// =============================================
// TECH PINIK - MASTER CONFIGURATION
// =============================================

if (!defined('CONFIG_LOADED')) {
    define('CONFIG_LOADED', true);

    error_reporting(E_ALL);
    ini_set('display_errors', 1);

    // ===== SESSION =====
    if (!headers_sent() && session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', 0);
        ini_set('session.gc_maxlifetime', 86400);
        session_name('TECHPINIK_SESSION');
        session_start();
    }

    // ===== SITE URL =====
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');

    // ===== DATABASE =====
    define('DB_HOST', 'localhost');
    define('DB_USER', 'youthits_techpinik');
    define('DB_PASS', 'Rajahmed@2017');
    define('DB_NAME', 'youthits_techpinik');

    // ===== META CONVERSIONS API =====
    // Prefer Admin → Settings → Meta CAPI Access Token. This is the fallback.
    if (!defined('META_CAPI_ACCESS_TOKEN')) {
        define('META_CAPI_ACCESS_TOKEN', 'EAARzqKrzd9sBS5soVWyhhGgyFJF7xdo0lL2Mc4iHE3bdR60PTOI2MnO6tekGIgUQ56SGmBJgNpNM2BxajZCzYzaZBEJ6jYsBRo7lFudlZBHBZAmRy0FEirHdZBVxRbHHQjZBpvgBD0xQ6lGgrtIb618r5WhRrnw2inhI1fv2RWqd3bEmyaY3y578WPd6EhLgZDZD');
    }
    if (!defined('META_PIXEL_ID')) {
        define('META_PIXEL_ID', '1309455578057973');
    }

    $meta_capi_file = __DIR__ . '/meta-capi.php';
    if (file_exists($meta_capi_file)) {
        require_once $meta_capi_file;
        if (function_exists('meta_capi_capture_fbclid')) {
            meta_capi_capture_fbclid();
        }
    }

    $meta_catalog_file = __DIR__ . '/meta-catalog.php';
    if (file_exists($meta_catalog_file)) {
        require_once $meta_catalog_file;
    }

    // ===== CONNECTION =====
    function getDB() {
        static $conn = null;
        if ($conn === null) {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            if ($conn->connect_error) die("DB connection failed: " . $conn->connect_error);
            $conn->set_charset("utf8mb4");
        }
        return $conn;
    }

    // ===== ESCAPE =====
    function escape($str) {
        $conn = getDB();
        return $conn->real_escape_string($str);
    }

    // =============================================
    // ✅ BENGALI-SAFE SLUG BUILDER
    // =============================================
    if (!function_exists('makeSafeSlug')) {
        function makeSafeSlug($text) {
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

    // =============================================
    // ✅ PRODUCT URL (Name Only, NO ID)
    // =============================================
    if (!function_exists('productUrl')) {
        function productUrl($id, $name, $base_url = '') {
            if (empty($base_url)) {
                $base_url = defined('SITE_URL') ? SITE_URL : '';
            }
            $slug = makeSafeSlug($name);
            if ($slug === '') {
                $slug = 'product-' . intval($id);
            }
            return rtrim($base_url, '/') . '/detail/' . $slug;
        }
    }

    if (!function_exists('productUrlSafe')) {
        function productUrlSafe($id, $name, $base_url = '') {
            return productUrl($id, $name, $base_url);
        }
    }
}

// =============================================
// ✅ VISITOR TRACKER — Auto Load
// শুধু ফ্রন্টএন্ড পেজে, অ্যাডমিন নয়, AJAX নয়
// =============================================
if (!defined('VISITOR_TRACKER_LOADED')) {
    
    // 1. অ্যাডমিন প্যানেল হলে ট্র্যাক করব না
    $is_admin_page = isset($_SESSION['admin_id']) && $_SESSION['admin_id'] > 0;
    
    // 2. AJAX রিকোয়েস্ট হলে ট্র্যাক করব না (ডাবল কাউন্ট এড়াতে)
    $is_ajax = (
        (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_GET['ajax_search']))
        || (isset($_GET['ajax_latest_orders']))
        || (isset($_GET['ajax_stats']))
        || (isset($_GET['export']))
    );
    
    // 3. asset / API পেজ বাদ (যদি $_SERVER['REQUEST_URI']-তে থাকে)
    $current_uri = $_SERVER['REQUEST_URI'] ?? '';
    $is_asset = preg_match('#\.(css|js|png|jpg|jpeg|gif|svg|ico|woff|woff2|ttf|map)$#i', $current_uri);
    
    if (!$is_admin_page && !$is_ajax && !$is_asset) {
        define('VISITOR_TRACKER_LOADED', true);
        
        $tracker_file = __DIR__ . '/../frontend/includes/visitor-tracker.php';
        
        if (file_exists($tracker_file)) {
            include_once $tracker_file;
        }
    }
}
?>