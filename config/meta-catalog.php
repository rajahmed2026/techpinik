<?php
/**
 * Meta Commerce Catalog feed builder
 * IDs match Pixel / CAPI content_ids (product id as string).
 */

if (!defined('META_CATALOG_LOADED')) {
    define('META_CATALOG_LOADED', true);
}

function meta_catalog_site_base() {
    if (defined('SITE_URL') && SITE_URL) {
        $base = rtrim(SITE_URL, '/');
        // Prefer https for Meta crawlers
        if (strpos($base, 'http://') === 0) {
            $base = 'https://' . substr($base, 7);
        }
        return $base;
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'techpinik.com';
    return 'https://' . $host;
}

function meta_catalog_absolute_url($path) {
    if (empty($path)) {
        return '';
    }
    $path = trim((string)$path);
    if (preg_match('#^https?://#i', $path)) {
        if (stripos($path, 'http://') === 0) {
            return 'https://' . substr($path, 7);
        }
        return $path;
    }
    return meta_catalog_site_base() . '/' . ltrim($path, '/');
}

function meta_catalog_clean_text($text, $max = 5000) {
    $text = html_entity_decode(strip_tags((string)$text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text);
    $text = trim($text);
    if ($text === '') {
        return '';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $max, 'UTF-8');
    }
    return substr($text, 0, $max);
}

function meta_catalog_google_category($category_name) {
    $name = strtolower((string)$category_name);
    $map = [
        'airpod' => 'Electronics > Audio > Audio Components > Headphones',
        'earbud' => 'Electronics > Audio > Audio Components > Headphones',
        'headphone' => 'Electronics > Audio > Audio Components > Headphones',
        'neckband' => 'Electronics > Audio > Audio Components > Headphones',
        'speaker' => 'Electronics > Audio > Audio Players & Recorders > Speakers',
        'power bank' => 'Electronics > Electronics Accessories > Power > Power Banks',
        'powerbank' => 'Electronics > Electronics Accessories > Power > Power Banks',
        'watch' => 'Electronics > Communications > Telephony > Mobile Phones > Smart Watches',
        'gaming' => 'Electronics > Video Game Consoles > Video Game Accessories',
        'cover' => 'Electronics > Communications > Telephony > Mobile Phone Accessories > Mobile Phone Cases',
        'accessor' => 'Electronics > Electronics Accessories',
        'fan' => 'Home & Garden > Household Appliances > Climate Control Appliances > Fans',
        'decor' => 'Home & Garden > Decor',
        'combo' => 'Electronics',
    ];
    foreach ($map as $needle => $gpc) {
        if (strpos($name, $needle) !== false) {
            return $gpc;
        }
    }
    return 'Electronics';
}

function meta_catalog_feed_token($conn = null) {
    static $token = null;
    if ($token !== null) {
        return $token;
    }
    $token = '';
    try {
        if ($conn === null && function_exists('getDB')) {
            $conn = getDB();
        }
        if ($conn) {
            $q = @$conn->query("SELECT meta_catalog_feed_token FROM settings WHERE id = 1 LIMIT 1");
            if ($q && ($row = $q->fetch_assoc()) && !empty($row['meta_catalog_feed_token'])) {
                $token = trim($row['meta_catalog_feed_token']);
            }
        }
    } catch (Throwable $e) {}
    if ($token === '' && defined('META_CATALOG_FEED_TOKEN')) {
        $token = META_CATALOG_FEED_TOKEN;
    }
    return $token;
}

/**
 * Ensure settings column + token exist. Returns token string.
 */
function meta_catalog_ensure_token($conn) {
    $check = @$conn->query("SHOW COLUMNS FROM settings LIKE 'meta_catalog_feed_token'");
    if ($check && $check->num_rows == 0) {
        @$conn->query("ALTER TABLE settings ADD COLUMN meta_catalog_feed_token VARCHAR(64) DEFAULT NULL");
    }
    $token = meta_catalog_feed_token($conn);
    if ($token === '') {
        $token = bin2hex(random_bytes(16));
        @$conn->query("UPDATE settings SET meta_catalog_feed_token = '" . $conn->real_escape_string($token) . "' WHERE id = 1");
    }
    return $token;
}

/**
 * Fetch catalog-ready product rows.
 *
 * @return array{rows: array, stats: array}
 */
function meta_catalog_build_rows($conn, array $options = []) {
    $include_oos = !empty($options['include_out_of_stock']);
    $base = meta_catalog_site_base();

    $sql = "SELECT p.*,
            c.name AS category_name,
            sc.name AS subcategory_name,
            b.name AS brand_name,
            (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS primary_image
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN categories sc ON p.subcategory_id = sc.id
            LEFT JOIN brands b ON p.brand_id = b.id
            WHERE p.status = 'active'
            ORDER BY p.id ASC";

    $result = $conn->query($sql);
    $rows = [];
    $stats = [
        'total_active' => 0,
        'in_feed' => 0,
        'skipped_no_image' => 0,
        'out_of_stock' => 0,
        'in_stock' => 0,
    ];

    if (!$result) {
        return ['rows' => [], 'stats' => $stats];
    }

    while ($p = $result->fetch_assoc()) {
        $stats['total_active']++;
        $stock = (int)($p['stock'] ?? 0);
        $availability = $stock > 0 ? 'in stock' : 'out of stock';
        if ($availability === 'out of stock') {
            $stats['out_of_stock']++;
            if (!$include_oos) {
                continue;
            }
        } else {
            $stats['in_stock']++;
        }

        $image = $p['primary_image'] ?? '';
        if (empty($image)) {
            // try variation image
            $vid = (int)$p['id'];
            $vq = $conn->query("SELECT color_image FROM product_variations WHERE product_id = {$vid} AND color_image IS NOT NULL AND color_image != '' LIMIT 1");
            if ($vq && ($vr = $vq->fetch_assoc()) && !empty($vr['color_image'])) {
                $image = $vr['color_image'];
            }
        }
        $image_link = meta_catalog_absolute_url($image);
        if ($image_link === '') {
            $stats['skipped_no_image']++;
            continue; // Meta rejects items without images — skip to protect EMQ / spend
        }

        // Extra images (up to 10), comma-separated
        $extra = [];
        $iq = $conn->query("SELECT image_path FROM product_images WHERE product_id = " . (int)$p['id'] . " ORDER BY is_primary DESC, id ASC LIMIT 11");
        if ($iq) {
            while ($im = $iq->fetch_assoc()) {
                $u = meta_catalog_absolute_url($im['image_path'] ?? '');
                if ($u && $u !== $image_link) {
                    $extra[] = $u;
                }
            }
        }
        $extra = array_slice($extra, 0, 10);

        $title = meta_catalog_clean_text($p['name'] ?? '', 150);
        if ($title === '') {
            continue;
        }
        $description = meta_catalog_clean_text($p['description'] ?? '', 5000);
        if ($description === '') {
            $description = $title . ' available at TechPinik. Cash on delivery across Bangladesh.';
        }

        $price = (float)($p['price'] ?? 0);
        if ($price <= 0) {
            continue;
        }
        $compare = (float)($p['compare_price'] ?? 0);
        $price_str = number_format($price, 2, '.', '') . ' BDT';
        $sale_price = '';
        if ($compare > $price) {
            // Meta: price = original, sale_price = discounted
            $price_str = number_format($compare, 2, '.', '') . ' BDT';
            $sale_price = number_format($price, 2, '.', '') . ' BDT';
        }

        $id = (string)(int)$p['id']; // MUST match Pixel content_ids
        $brand = meta_catalog_clean_text($p['brand_name'] ?? 'TechPinik', 100);
        if ($brand === '') {
            $brand = 'TechPinik';
        }

        $category = $p['category_name'] ?? 'Electronics';
        $product_type = trim(($p['category_name'] ?? 'Electronics') . (!empty($p['subcategory_name']) ? ' > ' . $p['subcategory_name'] : ''));

        $segment = 'regular';
        if (!empty($p['show_in_hot_offers'])) {
            $segment = 'hot_offers';
        } elseif (!empty($p['show_in_new_arrivals'])) {
            $segment = 'new_arrivals';
        } elseif (!empty($p['show_in_accessories'])) {
            $segment = 'accessories';
        }

        $link = function_exists('productUrl')
            ? productUrl($p['id'], $p['name'], $base . '/')
            : ($base . '/detail/product-' . $p['id']);
        // force https
        if (strpos($link, 'http://') === 0) {
            $link = 'https://' . substr($link, 7);
        }

        $rows[] = [
            'id' => $id,
            'title' => $title,
            'description' => $description,
            'availability' => $availability,
            'condition' => 'new',
            'price' => $price_str,
            'sale_price' => $sale_price,
            'link' => $link,
            'image_link' => $image_link,
            'additional_image_link' => implode(',', $extra),
            'brand' => $brand,
            'gtin' => '',
            'mpn' => meta_catalog_clean_text($p['product_code'] ?? '', 70),
            'product_type' => meta_catalog_clean_text($product_type, 750),
            'google_product_category' => meta_catalog_google_category($category),
            'item_group_id' => $id,
            'quantity_to_sell_on_facebook' => max(0, $stock),
            'custom_label_0' => meta_catalog_clean_text($category, 100),
            'custom_label_1' => $segment,
            'custom_label_2' => !empty($p['free_delivery']) ? 'free_delivery' : 'standard_delivery',
            'custom_label_3' => $availability === 'in stock' ? 'available' : 'oos',
            'custom_label_4' => $price >= 5000 ? 'premium' : ($price >= 1500 ? 'mid' : 'budget'),
        ];
        $stats['in_feed']++;
    }

    return ['rows' => $rows, 'stats' => $stats];
}

function meta_catalog_csv_headers() {
    return [
        'id', 'title', 'description', 'availability', 'condition', 'price', 'sale_price',
        'link', 'image_link', 'additional_image_link', 'brand', 'gtin', 'mpn',
        'product_type', 'google_product_category', 'item_group_id',
        'quantity_to_sell_on_facebook',
        'custom_label_0', 'custom_label_1', 'custom_label_2', 'custom_label_3', 'custom_label_4',
    ];
}

/**
 * Bust cached catalog CSV/JSON after product changes.
 */
function meta_catalog_bust_cache() {
    $dir = dirname(__DIR__) . '/data/feeds';
    if (!is_dir($dir)) {
        return;
    }
    foreach (glob($dir . '/meta-catalog.*') as $f) {
        @unlink($f);
    }
}

function meta_catalog_to_csv(array $rows) {
    $fh = fopen('php://temp', 'r+');
    fputcsv($fh, meta_catalog_csv_headers());
    $headers = meta_catalog_csv_headers();
    foreach ($rows as $row) {
        $line = [];
        foreach ($headers as $h) {
            $line[] = $row[$h] ?? '';
        }
        fputcsv($fh, $line);
    }
    rewind($fh);
    $csv = stream_get_contents($fh);
    fclose($fh);
    return $csv;
}
