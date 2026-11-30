<?php
// =============================================
// RESET ADMIN PASSWORD
// =============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$conn = getDB();

// New password
$new_password = 'admin123';
$hashed = password_hash($new_password, PASSWORD_DEFAULT);

// Update admin password
$stmt = $conn->prepare("UPDATE admins SET password = ? WHERE email = 'admin@youthitsolution.com'");
$stmt->bind_param("s", $hashed);

if ($stmt->execute()) {
    echo "✅ Password updated successfully!<br>";
    echo "New hash: " . $hashed . "<br>";
    echo "<a href='login.php'>Go to Login</a>";
} else {
    echo "❌ Update failed: " . $conn->error;
}

$stmt->close();
?>