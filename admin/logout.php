<?php
// =============================================
// ADMIN LOGOUT - TECH PINIK
// =============================================

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../config/config.php';

// ===== DESTROY SESSION =====
$_SESSION = array();
session_destroy();

// ===== REDIRECT TO LOGIN =====
header('Location: login');
exit;
?>