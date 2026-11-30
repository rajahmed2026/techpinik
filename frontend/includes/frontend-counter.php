<?php
// includes/frontend-counter.php - শুধুমাত্র ফ্রন্টএন্ড ভিজিটর কাউন্ট করার জন্য

// ডাটাবেস কানেকশন
$db_host = "localhost";
$db_user = "youthits_techpinik";
$db_pass = "Rajahmed@2017";
$db_name = "youthits_techpinik";

$visitor_conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if (!$visitor_conn->connect_error) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $today = date('Y-m-d');
    $page = $_SERVER['REQUEST_URI'] ?? '';
    
    // চেক করুন এটি এডমিন প্যানেল কিনা
    $is_admin = (strpos($page, '/admin/') !== false) ? 1 : 0;
    
    // শুধুমাত্র ফ্রন্টএন্ড ভিজিটর কাউন্ট করব (is_admin = 0)
    if($is_admin == 0) {
        $visitor_conn->query("INSERT IGNORE INTO visitors (ip_address, visit_date, page_visited, is_admin) VALUES ('$ip', '$today', '$page', 0)");
    }
    $visitor_conn->close();
}
?>