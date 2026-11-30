<?php
// =============================================
// TECH PINIK - MASTER CONFIGURATION
// =============================================

// ===== PREVENT MULTIPLE INCLUSION =====
if (!defined('CONFIG_LOADED')) {
    define('CONFIG_LOADED', true);

    // ===== ERROR REPORTING =====
    error_reporting(E_ALL);
    ini_set('display_errors', 1);

    // =============================================
    // ===== SESSION CONFIGURATION =====
    // =============================================
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', 0);
        session_name('TECHPINIK_SESSION');
        session_start();
    }

    // =============================================
    // ===== SITE URL =====
    // =============================================
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');

    // =============================================
    // ===== DATABASE CONFIGURATION =====
    // =============================================
    define('DB_HOST', 'localhost');
    define('DB_USER', 'youthits_v2');
    define('DB_PASS', 'Rajahmed@2017');
    define('DB_NAME', 'youthits_v2');

    // =============================================
    // ===== DATABASE CONNECTION FUNCTION =====
    // =============================================
    function getDB() {
        static $conn = null;
        if ($conn === null) {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            if ($conn->connect_error) {
                die("Database connection failed: " . $conn->connect_error);
            }
            $conn->set_charset("utf8mb4");
        }
        return $conn;
    }

    // =============================================
    // ===== ESCAPE FUNCTION =====
    // =============================================
    function escape($str) {
        $conn = getDB();
        return $conn->real_escape_string($str);
    }
}
?>