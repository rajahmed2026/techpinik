<?php
/**
 * Meta Conversions API (CAPI) helper
 * POST https://graph.facebook.com/v26.0/{PIXEL_ID}/events
 */

if (!defined('META_CAPI_LOADED')) {
    define('META_CAPI_LOADED', true);
    define('META_CAPI_API_VERSION', 'v26.0');
}

/**
 * SHA-256 hash for Advanced Matching (lowercase, trimmed).
 */
function meta_capi_hash($value) {
    $value = strtolower(trim((string)$value));
    if ($value === '') {
        return null;
    }
    return hash('sha256', $value);
}

/**
 * Normalize BD phone to digits with country code (880…) then hash.
 */
function meta_capi_hash_phone($phone) {
    $digits = preg_replace('/\D+/', '', (string)$phone);
    if ($digits === '') {
        return null;
    }
    if (strpos($digits, '880') === 0) {
        // already has country code
    } elseif (strpos($digits, '0') === 0) {
        $digits = '88' . $digits;
    } elseif (strlen($digits) === 10) {
        $digits = '880' . $digits;
    }
    return meta_capi_hash($digits);
}

/**
 * Read Pixel ID + access token from settings (with safe defaults).
 */
function meta_capi_credentials($conn = null) {
    static $creds = null;
    if ($creds !== null) {
        return $creds;
    }

    $pixel_id = '1309455578057973';
    $access_token = '';

    try {
        if ($conn === null && function_exists('getDB')) {
            $conn = getDB();
        }
        if ($conn) {
            $q = @$conn->query("SELECT facebook_pixel_id, meta_capi_access_token FROM settings WHERE id = 1 LIMIT 1");
            if (!$q) {
                // Column may not exist yet — fall back to pixel only
                $q = @$conn->query("SELECT facebook_pixel_id FROM settings WHERE id = 1 LIMIT 1");
            }
            if ($q && $row = $q->fetch_assoc()) {
                if (!empty($row['facebook_pixel_id'])) {
                    $pixel_id = trim($row['facebook_pixel_id']);
                }
                if (!empty($row['meta_capi_access_token'])) {
                    $access_token = trim($row['meta_capi_access_token']);
                }
            }
        }
    } catch (Throwable $e) {
        // fail open — do not break checkout
    }

    if ($access_token === '' && defined('META_CAPI_ACCESS_TOKEN')) {
        $access_token = META_CAPI_ACCESS_TOKEN;
    }

    $creds = [
        'pixel_id' => $pixel_id,
        'access_token' => $access_token,
    ];
    return $creds;
}

/**
 * Build fbc from _fbc cookie or fbclid query/cookie.
 */
function meta_capi_get_fbc() {
    if (!empty($_COOKIE['_fbc'])) {
        return $_COOKIE['_fbc'];
    }
    $fbclid = $_COOKIE['fbclid'] ?? ($_GET['fbclid'] ?? '');
    if ($fbclid === '' && !empty($_SESSION['fbclid'])) {
        $fbclid = $_SESSION['fbclid'];
    }
    if ($fbclid !== '') {
        return 'fb.1.' . round(microtime(true) * 1000) . '.' . $fbclid;
    }
    return null;
}

/**
 * Client IP (supports proxies).
 */
function meta_capi_client_ip() {
    $keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (empty($_SERVER[$key])) {
            continue;
        }
        $ip = trim(explode(',', $_SERVER[$key])[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    return null;
}

/**
 * Send one or more events to Meta Conversions API.
 *
 * @param array $events List of event objects
 * @param string|null $test_event_code Optional Events Manager test code
 * @return array{success:bool,response:?array,error:?string}
 */
function meta_capi_send_events(array $events, $test_event_code = null) {
    $creds = meta_capi_credentials();
    if (empty($creds['pixel_id']) || empty($creds['access_token'])) {
        return ['success' => false, 'response' => null, 'error' => 'Missing Pixel ID or access token'];
    }
    if (empty($events)) {
        return ['success' => false, 'response' => null, 'error' => 'No events'];
    }

    $payload = ['data' => array_values($events)];
    if (!empty($test_event_code)) {
        $payload['test_event_code'] = $test_event_code;
    }

    $url = sprintf(
        'https://graph.facebook.com/%s/%s/events?access_token=%s',
        META_CAPI_API_VERSION,
        rawurlencode($creds['pixel_id']),
        rawurlencode($creds['access_token'])
    );

    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
    $response_body = null;
    $http_code = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 4,
            CURLOPT_CONNECTTIMEOUT => 2,
        ]);
        $response_body = curl_exec($ch);
        $http_code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_err = curl_error($ch);
        if ($response_body === false) {
            return ['success' => false, 'response' => null, 'error' => $curl_err ?: 'cURL failed'];
        }
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $json,
                'timeout' => 8,
                'ignore_errors' => true,
            ],
        ]);
        $response_body = @file_get_contents($url, false, $ctx);
        if (function_exists('http_get_last_response_headers')) {
            $headers = http_get_last_response_headers();
            if (!empty($headers[0]) && preg_match('/\s(\d{3})\s/', $headers[0], $m)) {
                $http_code = (int)$m[1];
            }
        } elseif ($response_body !== false) {
            $http_code = 200;
        }
        if ($response_body === false) {
            return ['success' => false, 'response' => null, 'error' => 'HTTP request failed'];
        }
    }

    $decoded = json_decode($response_body, true);
    $ok = $http_code >= 200 && $http_code < 300 && empty($decoded['error']);

    return [
        'success' => $ok,
        'response' => $decoded,
        'error' => $ok ? null : ($decoded['error']['message'] ?? ('HTTP ' . $http_code)),
    ];
}

/**
 * Send Purchase (+ optional Lead) for a placed order.
 *
 * @param array $order Keys: order_number, customer_name, customer_phone, customer_address?, total_amount, currency?, items[], event_source_url?
 * @return array
 */
function meta_capi_track_purchase(array $order) {
    $event_id = $order['event_id'] ?? ('purchase_' . ($order['order_number'] ?? uniqid('', true)));
    $event_time = isset($order['event_time']) ? (int)$order['event_time'] : time();
    $currency = $order['currency'] ?? 'BDT';
    $value = (float)($order['total_amount'] ?? 0);

    $name = trim((string)($order['customer_name'] ?? ''));
    $fn = null;
    $ln = null;
    if ($name !== '') {
        $parts = preg_split('/\s+/u', $name, 2);
        $fn = meta_capi_hash($parts[0] ?? '');
        $ln = meta_capi_hash($parts[1] ?? ($parts[0] ?? ''));
    }

    $user_data = array_filter([
        'ph' => meta_capi_hash_phone($order['customer_phone'] ?? ''),
        'fn' => $fn,
        'ln' => $ln,
        'external_id' => meta_capi_hash($order['order_number'] ?? ($order['customer_phone'] ?? '')),
        'client_ip_address' => meta_capi_client_ip(),
        'client_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        'fbp' => $_COOKIE['_fbp'] ?? null,
        'fbc' => meta_capi_get_fbc(),
        'country' => meta_capi_hash('bd'),
    ], function ($v) {
        return $v !== null && $v !== '';
    });

    $contents = [];
    $content_ids = [];
    $num_items = 0;
    foreach (($order['items'] ?? []) as $item) {
        $id = (string)($item['product_id'] ?? $item['id'] ?? '');
        $qty = (int)($item['quantity'] ?? 1);
        $price = (float)($item['price'] ?? 0);
        if ($id !== '') {
            $content_ids[] = $id;
            $contents[] = [
                'id' => $id,
                'quantity' => $qty,
                'item_price' => $price,
            ];
        }
        $num_items += $qty;
    }

    $custom_data = array_filter([
        'currency' => $currency,
        'value' => $value,
        'content_type' => 'product',
        'content_ids' => $content_ids ?: null,
        'contents' => $contents ?: null,
        'num_items' => $num_items ?: null,
        'order_id' => $order['order_number'] ?? null,
    ], function ($v) {
        return $v !== null && $v !== '' && $v !== [];
    });

    $source_url = $order['event_source_url'] ?? null;
    if (!$source_url) {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? 'techpinik.com';
        $source_url = $protocol . $host . '/checkout';
    }

    $purchase = [
        'event_name' => 'Purchase',
        'event_time' => $event_time,
        'event_id' => $event_id,
        'action_source' => 'website',
        'event_source_url' => $source_url,
        'user_data' => $user_data,
        'custom_data' => $custom_data,
    ];

    // Also send Lead so Meta can optimize lead-style campaigns from website orders
    $lead = [
        'event_name' => 'Lead',
        'event_time' => $event_time,
        'event_id' => 'lead_' . ($order['order_number'] ?? $event_id),
        'action_source' => 'website',
        'event_source_url' => $source_url,
        'user_data' => $user_data,
        'custom_data' => [
            'currency' => $currency,
            'value' => $value,
            'content_name' => 'Order',
            'status' => 'submitted',
        ],
    ];

    $test_code = $order['test_event_code'] ?? null;
    return meta_capi_send_events([$purchase, $lead], $test_code);
}

/**
 * Track a browser-originated website event via CAPI (for Pixel↔server dedup).
 *
 * @param array $payload
 * @return array
 */
function meta_capi_track_browser_event(array $payload) {
    $event_name = trim((string)($payload['event_name'] ?? ''));
    if ($event_name === '') {
        return ['success' => false, 'response' => null, 'error' => 'Missing event_name'];
    }

    $event_id = $payload['event_id'] ?? (strtolower($event_name) . '_' . bin2hex(random_bytes(8)));
    $event_time = isset($payload['event_time']) ? (int)$payload['event_time'] : time();
    $custom = is_array($payload['custom_data'] ?? null) ? $payload['custom_data'] : [];

    $name = trim((string)($payload['name'] ?? ''));
    $fn = null;
    $ln = null;
    if ($name !== '') {
        $parts = preg_split('/\s+/u', $name, 2);
        $fn = meta_capi_hash($parts[0] ?? '');
        $ln = meta_capi_hash($parts[1] ?? ($parts[0] ?? ''));
    }

    $fbc = $payload['fbc'] ?? null;
    if (empty($fbc)) {
        $fbc = meta_capi_get_fbc();
    }

    $user_data = array_filter([
        'ph' => !empty($payload['phone']) ? meta_capi_hash_phone($payload['phone']) : null,
        'fn' => $fn,
        'ln' => $ln,
        'external_id' => !empty($payload['phone'])
            ? meta_capi_hash($payload['phone'])
            : (!empty($_COOKIE['_fbp']) ? meta_capi_hash($_COOKIE['_fbp']) : null),
        'client_ip_address' => meta_capi_client_ip(),
        'client_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        'fbp' => $payload['fbp'] ?? ($_COOKIE['_fbp'] ?? null),
        'fbc' => $fbc,
        'country' => meta_capi_hash('bd'),
    ], function ($v) {
        return $v !== null && $v !== '';
    });

    // Normalize catalog fields
    if (!empty($custom['content_ids']) && is_array($custom['content_ids'])) {
        $custom['content_ids'] = array_map('strval', $custom['content_ids']);
    }
    if (empty($custom['currency']) && in_array($event_name, ['Purchase', 'AddToCart', 'InitiateCheckout', 'ViewContent', 'AddToWishlist'], true)) {
        $custom['currency'] = 'BDT';
    }
    if (empty($custom['content_type']) && !empty($custom['content_ids'])) {
        $custom['content_type'] = 'product';
    }

    $source_url = $payload['event_source_url'] ?? null;
    if (!$source_url) {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? 'techpinik.com';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $source_url = $protocol . $host . $uri;
    }

    $event = [
        'event_name' => $event_name,
        'event_time' => $event_time,
        'event_id' => $event_id,
        'action_source' => 'website',
        'event_source_url' => $source_url,
        'user_data' => $user_data,
        'custom_data' => $custom,
    ];

    return meta_capi_send_events([$event], $payload['test_event_code'] ?? null);
}

/**
 * Persist fbclid from ad click into cookie + session for later CAPI matching.
 */
function meta_capi_capture_fbclid() {
    if (empty($_GET['fbclid'])) {
        return;
    }
    $fbclid = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_GET['fbclid']);
    if ($fbclid === '') {
        return;
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['fbclid'] = $fbclid;
    }
    $fbc = 'fb.1.' . round(microtime(true) * 1000) . '.' . $fbclid;
    if (!headers_sent()) {
        setcookie('_fbc', $fbc, [
            'expires' => time() + (90 * 86400),
            'path' => '/',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }
    $_COOKIE['_fbc'] = $fbc;
}
