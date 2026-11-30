<?php
/**
 * Browser → Conversions API bridge
 * Accepts JSON POST from meta-pixel.js (sendBeacon / fetch)
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'POST required']);
    exit;
}

require_once __DIR__ . '/../config/config.php';

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON']);
    exit;
}

$allowed = [
    'PageView', 'ViewContent', 'AddToCart', 'AddToWishlist',
    'InitiateCheckout', 'AddPaymentInfo', 'Purchase', 'Lead', 'Search', 'Contact',
];

$event_name = trim((string)($data['event_name'] ?? ''));
if ($event_name === '' || !in_array($event_name, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Unsupported event']);
    exit;
}

// Rate-ish guard: skip empty junk
$custom = is_array($data['custom_data'] ?? null) ? $data['custom_data'] : [];
$user_in = is_array($data['user_data'] ?? null) ? $data['user_data'] : [];

$result = meta_capi_track_browser_event([
    'event_name' => $event_name,
    'event_id' => $data['event_id'] ?? null,
    'event_source_url' => $data['event_source_url'] ?? null,
    'custom_data' => $custom,
    'fbp' => $data['fbp'] ?? ($_COOKIE['_fbp'] ?? null),
    'fbc' => $data['fbc'] ?? null,
    'phone' => $user_in['phone'] ?? null,
    'name' => $user_in['name'] ?? null,
]);

echo json_encode([
    'success' => !empty($result['success']),
    'error' => $result['error'] ?? null,
]);
