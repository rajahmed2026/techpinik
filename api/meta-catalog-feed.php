<?php
/**
 * Meta Product Catalog Feed
 * Schedule this URL in Commerce Manager (hourly recommended).
 *
 * Examples:
 *   /api/meta-catalog-feed.php?token=YOUR_TOKEN
 *   /api/meta-catalog-feed.php?token=YOUR_TOKEN&format=json
 *   /api/meta-catalog-feed.php?token=YOUR_TOKEN&include_oos=1
 *   /api/meta-catalog-feed.php?token=YOUR_TOKEN&refresh=1
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/meta-catalog.php';

$conn = getDB();
$expected = meta_catalog_ensure_token($conn);
$provided = trim((string)($_GET['token'] ?? ($_SERVER['HTTP_X_CATALOG_TOKEN'] ?? '')));

if ($expected === '' || !hash_equals($expected, $provided)) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Unauthorized — invalid or missing feed token']);
    exit;
}

$format = strtolower(trim((string)($_GET['format'] ?? 'csv')));
$include_oos = isset($_GET['include_oos']) && $_GET['include_oos'] !== '0';
$refresh = isset($_GET['refresh']);
$cache_ttl = 900; // 15 minutes
$cache_dir = dirname(__DIR__) . '/data/feeds';
$cache_file = $cache_dir . '/meta-catalog.' . ($include_oos ? 'all' : 'instock') . '.' . $format;

if (!is_dir($cache_dir)) {
    @mkdir($cache_dir, 0755, true);
}

$use_cache = !$refresh && is_file($cache_file) && (time() - filemtime($cache_file) < $cache_ttl);

if ($use_cache) {
    $body = file_get_contents($cache_file);
    $stats_meta = @json_decode((string)@file_get_contents($cache_file . '.meta.json'), true) ?: [];
} else {
    $built = meta_catalog_build_rows($conn, ['include_out_of_stock' => $include_oos]);
    $rows = $built['rows'];
    $stats_meta = $built['stats'];
    $stats_meta['generated_at'] = gmdate('c');
    $stats_meta['product_count'] = count($rows);

    if ($format === 'json') {
        $body = json_encode([
            'success' => true,
            'count' => count($rows),
            'stats' => $stats_meta,
            'products' => $rows,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        $body = meta_catalog_to_csv($rows);
        $format = 'csv';
    }

    @file_put_contents($cache_file, $body);
    @file_put_contents($cache_file . '.meta.json', json_encode($stats_meta));
}

// Optional health endpoint
if (isset($_GET['health'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => true,
        'cached' => $use_cache,
        'stats' => $stats_meta,
        'format' => $format,
    ]);
    exit;
}

header('X-Catalog-Count: ' . (int)($stats_meta['product_count'] ?? $stats_meta['in_feed'] ?? 0));
header('X-Catalog-Generated: ' . ($stats_meta['generated_at'] ?? gmdate('c')));
header('Cache-Control: public, max-age=300');

if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
} else {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: inline; filename="techpinik-meta-catalog.csv"');
}

echo $body;
exit;
