<?php
// frontend/includes/visitor-tracker.php
// =============================================
// ফ্রন্টএন্ড ভিজিটর ট্র্যাকার
// ✅ একদিনে এক IP = এক ভিজিটর (unique)
// ✅ অ্যাডমিন বাদ
// ✅ সব পেজে কাজ করবে
// ✅ ডাবল লোড প্রোটেকশন
// =============================================

// ⚡ ডাবল লোড প্রোটেকশন
if (defined('VISITOR_TRACKER_RUNNING')) {
    return;
}
define('VISITOR_TRACKER_RUNNING', true);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// অ্যাডমিন হলে ট্র্যাক করব না
if (isset($_SESSION['admin_id']) && $_SESSION['admin_id'] > 0) {
    return;
}

// কনফিগ লোড
$config_file = __DIR__ . '/../../config/config.php';
if (!file_exists($config_file)) {
    return;
}
require_once $config_file;

if (!function_exists('getDB')) {
    return;
}

$conn = getDB();
if (!$conn) {
    return;
}

// ===== টেবিল তৈরি =====
$conn->query("CREATE TABLE IF NOT EXISTS `visitors` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `ip_address` VARCHAR(45) NOT NULL,
    `visit_date` DATE NOT NULL,
    `user_agent` TEXT DEFAULT NULL,
    `page_visited` VARCHAR(500) DEFAULT NULL,
    `visit_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `is_admin` TINYINT(1) DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_ip_date` (`ip_address`, `visit_date`),
    KEY `visit_date` (`visit_date`),
    KEY `is_admin` (`is_admin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// ===== কলাম চেক (পুরনো টেবিলে থাকলে যোগ করি) =====
$check_column = $conn->query("SHOW COLUMNS FROM visitors LIKE 'is_admin'");
if (!$check_column || $check_column->num_rows == 0) {
    $conn->query("ALTER TABLE visitors ADD COLUMN `is_admin` TINYINT(1) DEFAULT 0");
}

// ===== IP বের করা (IPv6 + proxy সাপোর্ট) =====
// ⚡ ফাংশন আগেই ডিক্লেয়ার হয়ে থাকলে আর করব না (রিডিক্লেয়ার এরর এড়াতে)
if (!function_exists('getVisitorIP')) {
    function getVisitorIP() {
        $ip = '';
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($parts[0]);
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
}

$ip = getVisitorIP();
$today = date('Y-m-d');
$user_agent = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500, 'UTF-8');
$page = mb_substr($_SERVER['REQUEST_URI'] ?? '', 0, 500, 'UTF-8');

// ===== INSERT IGNORE ব্যবহার করুন (silent, error-মুক্ত) =====
$stmt = $conn->prepare("INSERT IGNORE INTO visitors (ip_address, visit_date, user_agent, page_visited, is_admin) VALUES (?, ?, ?, ?, 0)");
if ($stmt) {
    $stmt->bind_param("ssss", $ip, $today, $user_agent, $page);
    $stmt->execute();
    $stmt->close();
}