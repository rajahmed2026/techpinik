<?php
// includes/visitor-counter.php - ফ্রন্টএন্ড ভিজিটর কাউন্টার (সরল সংস্করণ)

$db_host = "localhost";
$db_user = "youthits_techpinik";
$db_pass = "Rajahmed@2017";
$db_name = "youthits_techpinik";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    return;
}

// Get visitor IP
$visitor_ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$today = date('Y-m-d');
$page_visited = $_SERVER['REQUEST_URI'] ?? '';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

// Check if this IP already visited today
$check_stmt = $conn->prepare("SELECT id FROM visitors WHERE ip_address = ? AND visit_date = ?");
$check_stmt->bind_param("ss", $visitor_ip, $today);
$check_stmt->execute();
$result = $check_stmt->get_result();

if($result->num_rows == 0) {
    // New visitor today - insert record
    $insert_stmt = $conn->prepare("INSERT INTO visitors (ip_address, visit_date, user_agent, page_visited) VALUES (?, ?, ?, ?)");
    $insert_stmt->bind_param("ssss", $visitor_ip, $today, $user_agent, $page_visited);
    $insert_stmt->execute();
    $insert_stmt->close();
}
$check_stmt->close();
$conn->close();
?>