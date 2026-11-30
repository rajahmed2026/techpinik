<?php
// =============================================
// ADMIN LOGIN - TECH PINIK
// =============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== সেশন কনফিগ (সবচেয়ে আগে) =====
if (session_status() === PHP_SESSION_NONE) {
    // কনফিগের মতো একই সেশন নাম ব্যবহার করুন
    session_name('TECHPINIK_SESSION');
    session_start();
}

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../config/config.php';

// ===== GET DATABASE CONNECTION =====
$conn = getDB();

// ===== SITE_URL =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$site_url = SITE_URL;

// ===== LOAD SETTINGS (logo, favicon) =====
if (!function_exists('get_site_settings')) {
    $helper_path = $_SERVER['DOCUMENT_ROOT'] . '/config/settings_helper.php';
    if (file_exists($helper_path)) {
        require_once $helper_path;
    }
}
if (!function_exists('get_site_settings')) {
    function get_site_settings() {
        static $settings = null;
        if ($settings !== null) return $settings;
        try {
            $c = getDB();
            $r = $c->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
            $settings = $r && $r->num_rows > 0 ? $r->fetch_assoc() : [];
        } catch (Exception $e) {
            $settings = [];
        }
        return $settings;
    }
}

$site_settings = get_site_settings();
$cache_bust = isset($site_settings['updated_at']) ? strtotime($site_settings['updated_at']) : time();

// Favicon URL (dynamic from settings)
$site_favicon_path = $site_settings['site_favicon'] ?? '';
if (!empty($site_favicon_path)) {
    $favicon_url = (strpos($site_favicon_path, 'http') === 0)
        ? $site_favicon_path
        : rtrim($site_url, '/') . '/' . ltrim($site_favicon_path, '/');
    $favicon_url .= '?v=' . $cache_bust;
} else {
    $favicon_url = rtrim($site_url, '/') . '/favicon.ico';
}

// Logo URL (dynamic from settings)
$site_logo_path = $site_settings['site_logo'] ?? '';
if (!empty($site_logo_path)) {
    $logo_url = (strpos($site_logo_path, 'http') === 0)
        ? $site_logo_path
        : rtrim($site_url, '/') . '/' . ltrim($site_logo_path, '/');
    $logo_url .= '?v=' . $cache_bust;
} else {
    $logo_url = rtrim($site_url, '/') . '/assets/images/logo.png';
}

// ===== REDIRECT IF ALREADY LOGGED IN =====
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard');
    exit;
}

// ===== HANDLE LOGIN =====
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($email) && !empty($password)) {
        $email_escaped = $conn->real_escape_string($email);
        $query = "SELECT * FROM admins WHERE email = '$email_escaped' AND status = 'active'";
        $result = $conn->query($query);

        if ($result && $result->num_rows > 0) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_role'] = $admin['role'];

                header('Location: dashboard');
                exit;
            } else {
                $error = "Invalid email or password!";
            }
        } else {
            $error = "Invalid email or password!";
        }
    } else {
        $error = "Please enter email and password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - TechPinik</title>

    <!-- ⚡ Dynamic Favicon (from settings) -->
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($favicon_url); ?>">
    <link rel="shortcut icon" href="<?php echo htmlspecialchars($favicon_url); ?>">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            background: #0a0a1a;
        }
        
        /* ===== ANIMATED BACKGROUND ===== */
        .bg-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
        }
        
        .bg-gradient {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, 
                #0f0c29 0%, 
                #302b63 30%, 
                #24243e 60%,
                #1a1a3e 80%,
                #0f0c29 100%
            );
        }
        
        /* Animated Orbs */
        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.4;
            animation: orbFloat 20s infinite ease-in-out;
        }
        .orb-1 {
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, #ff6b6b, transparent 70%);
            top: -200px;
            left: -200px;
            animation-delay: 0s;
        }
        .orb-2 {
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, #4ecdc4, transparent 70%);
            bottom: -150px;
            right: -150px;
            animation-delay: 5s;
        }
        .orb-3 {
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, #ffd166, transparent 70%);
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            animation-delay: 10s;
            opacity: 0.15;
        }
        
        @keyframes orbFloat {
            0%, 100% { transform: translate(0, 0) scale(1); }
            25% { transform: translate(80px, -60px) scale(1.1); }
            50% { transform: translate(-40px, 80px) scale(0.9); }
            75% { transform: translate(60px, 40px) scale(1.05); }
        }
        
        /* Grid Pattern */
        .grid-pattern {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(255,255,255,0.02) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.02) 1px, transparent 1px);
            background-size: 60px 60px;
            z-index: 1;
        }
        
        /* Floating Particles */
        .particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            overflow: hidden;
        }
        .particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: rgba(255,255,255,0.15);
            border-radius: 50%;
            animation: particleFloat 15s infinite linear;
        }
        .particle:nth-child(1) { left: 10%; animation-delay: 0s; animation-duration: 18s; }
        .particle:nth-child(2) { left: 20%; animation-delay: 2s; animation-duration: 14s; }
        .particle:nth-child(3) { left: 30%; animation-delay: 4s; animation-duration: 20s; }
        .particle:nth-child(4) { left: 40%; animation-delay: 1s; animation-duration: 16s; }
        .particle:nth-child(5) { left: 50%; animation-delay: 3s; animation-duration: 22s; }
        .particle:nth-child(6) { left: 60%; animation-delay: 5s; animation-duration: 17s; }
        .particle:nth-child(7) { left: 70%; animation-delay: 2s; animation-duration: 19s; }
        .particle:nth-child(8) { left: 80%; animation-delay: 4s; animation-duration: 15s; }
        .particle:nth-child(9) { left: 90%; animation-delay: 1s; animation-duration: 21s; }
        .particle:nth-child(10) { left: 95%; animation-delay: 3s; animation-duration: 18s; }
        .particle:nth-child(11) { left: 15%; animation-delay: 6s; animation-duration: 16s; }
        .particle:nth-child(12) { left: 45%; animation-delay: 7s; animation-duration: 20s; }
        
        @keyframes particleFloat {
            0% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100vh) rotate(720deg); opacity: 0; }
        }
        
        /* ===== LOGIN CONTAINER ===== */
        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 15px;
            position: relative;
            z-index: 10;
        }
        
        /* ===== GLASS CARD ===== */
        .login-card {
            background: rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 28px;
            padding: 35px 32px 32px;
            box-shadow: 
                0 25px 60px rgba(0, 0, 0, 0.5),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, #ffd166, #e74c3c, #ffd166, transparent);
            opacity: 0.6;
        }
        
        .login-card:hover {
            transform: translateY(-3px);
            box-shadow: 
                0 30px 80px rgba(0, 0, 0, 0.6),
                inset 0 1px 0 rgba(255, 255, 255, 0.15);
        }
        
        /* Glow effect on card */
        .login-card::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle at center, rgba(255, 215, 0, 0.03), transparent 70%);
            pointer-events: none;
            animation: cardGlow 15s infinite linear;
        }
        
        @keyframes cardGlow {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* ===== LOGO SECTION ===== */
        .logo-section {
            text-align: center;
            margin-bottom: 18px;
            position: relative;
            z-index: 2;
        }
        .logo-img {
            width: 130px;
            height: auto;
            max-height: 65px;
            object-fit: contain;
            margin-bottom: 10px;
            filter: drop-shadow(0 4px 20px rgba(255, 215, 0, 0.15));
            display: inline-block;
            transition: transform 0.3s ease;
        }
        .logo-img:hover {
            transform: scale(1.03);
        }
        .logo-section h2 {
            color: #ffffff;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.5px;
            text-shadow: 0 2px 20px rgba(0,0,0,0.3);
        }
        .logo-section h2 span {
            color: #ffd166;
        }
        .logo-section p {
            color: rgba(255, 255, 255, 0.4);
            font-size: 11px;
            margin-top: 4px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        
        .divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 215, 0, 0.3), rgba(231, 76, 60, 0.3), transparent);
            margin: 18px 0 22px;
            border-radius: 2px;
            position: relative;
            z-index: 2;
        }
        
        /* ===== LOGIN TITLE ===== */
        .login-title {
            text-align: center;
            margin-bottom: 22px;
            position: relative;
            z-index: 2;
        }
        .login-title h3 {
            color: #ffffff;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 4px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .login-title p {
            color: rgba(255, 255, 255, 0.35);
            font-size: 12px;
        }
        
        /* ===== FORM ===== */
        .form-group {
            margin-bottom: 16px;
            position: relative;
            z-index: 2;
        }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.7);
            letter-spacing: 0.3px;
        }
        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-group i {
            position: absolute;
            left: 14px;
            color: rgba(255, 255, 255, 0.25);
            font-size: 14px;
            pointer-events: none;
            transition: 0.3s;
            z-index: 1;
        }
        .form-group input {
            width: 100%;
            padding: 11px 14px 11px 42px;
            border: 1.5px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
            font-size: 13px;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.04);
            color: #ffffff;
            backdrop-filter: blur(4px);
        }
        .form-group input::placeholder {
            color: rgba(255, 255, 255, 0.2);
        }
        .form-group input:focus {
            outline: none;
            border-color: #ffd166;
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 4px rgba(255, 215, 0, 0.05), inset 0 0 20px rgba(255, 215, 0, 0.02);
        }
        .form-group input:focus + i {
            color: #ffd166;
        }
        
        /* ⚡ Chrome autofill fix — yellowish background সরানো */
        .form-group input:-webkit-autofill,
        .form-group input:-webkit-autofill:hover,
        .form-group input:-webkit-autofill:focus,
        .form-group input:-webkit-autofill:active {
            -webkit-text-fill-color: #ffffff !important;
            -webkit-box-shadow: 0 0 0 30px rgba(30, 30, 60, 0.9) inset !important;
            transition: background-color 5000s ease-in-out 0s;
            caret-color: #ffffff;
        }
        
        /* ===== LOGIN BUTTON ===== */
        .btn-login {
            width: 100%;
            background: linear-gradient(135deg, #ffd166, #f0a500);
            color: #1a1a2e;
            border: none;
            padding: 12px;
            border-radius: 14px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            position: relative;
            z-index: 2;
            box-shadow: 0 4px 25px rgba(255, 215, 0, 0.15);
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 35px rgba(255, 215, 0, 0.25);
        }
        .btn-login:active {
            transform: scale(0.97);
        }
        .btn-login i {
            font-size: 15px;
        }
        
        /* ===== LINKS ===== */
        .forgot-links {
            display: flex;
            justify-content: space-between;
            margin-top: 18px;
            flex-wrap: wrap;
            gap: 8px;
            position: relative;
            z-index: 2;
        }
        .forgot-links a {
            color: rgba(255, 255, 255, 0.3);
            text-decoration: none;
            font-size: 11px;
            font-weight: 500;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .forgot-links a:hover {
            color: #ffd166;
            text-decoration: underline;
        }
        
        /* ===== ALERT ===== */
        .alert-error {
            padding: 10px 14px;
            border-radius: 14px;
            margin-bottom: 18px;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(220, 53, 69, 0.12);
            color: #ff6b6b;
            border-left: 3px solid #dc2626;
            backdrop-filter: blur(4px);
            border: 1px solid rgba(220, 53, 69, 0.1);
            position: relative;
            z-index: 2;
        }
        .alert-error i {
            font-size: 14px;
        }
        
        /* ===== FOOTER ===== */
        .footer-text {
            text-align: center;
            margin-top: 22px;
            font-size: 10px;
            color: rgba(255, 255, 255, 0.15);
            border-top: 1px solid rgba(255, 255, 255, 0.04);
            padding-top: 16px;
            position: relative;
            z-index: 2;
        }
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 480px) {
            .login-container { padding: 10px; }
            .login-card { padding: 25px 20px 25px; border-radius: 24px; }
            .logo-img { width: 100px; max-height: 50px; }
            .logo-section h2 { font-size: 18px; }
            .login-title h3 { font-size: 17px; }
            .btn-login { padding: 10px; font-size: 13px; }
            .form-group input { padding: 10px 12px 10px 38px; font-size: 13px; }
            .orb-1 { width: 300px; height: 300px; }
            .orb-2 { width: 250px; height: 250px; }
        }
    </style>
</head>
<body>
    <!-- ===== BACKGROUND ===== -->
    <div class="bg-container">
        <div class="bg-gradient"></div>
        <div class="grid-pattern"></div>
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
        <div class="particles">
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
        </div>
    </div>
    
    <!-- ===== LOGIN CARD ===== -->
    <div class="login-container">
        <div class="login-card">
            <!-- ===== LOGO SECTION (dynamic from settings) ===== -->
            <div class="logo-section">
                <img src="<?php echo htmlspecialchars($logo_url); ?>" 
                     alt="TechPinik" 
                     class="logo-img" 
                     onerror="this.style.display='none'">
                <h2>Tech<span>Pinik</span></h2>
                <p>Admin Control Panel</p>
            </div>
            <div class="divider"></div>
            
            <div class="login-title">
                <h3>Welcome Back!</h3>
                <p>Please login to your account</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Email Address</label>
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="email" 
                               name="email" 
                               id="admin_email"
                               placeholder="Enter your email" 
                               autocomplete="username"
                               autocapitalize="off"
                               autocorrect="off"
                               spellcheck="false"
                               required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" 
                               name="password" 
                               id="admin_password"
                               placeholder="••••••••" 
                               autocomplete="current-password"
                               required>
                    </div>
                </div>
                
                <button type="submit" name="login" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>
            
            <div class="forgot-links">
                <a href="#"><i class="fas fa-key"></i> Forgot Password?</a>
                <a href="<?php echo htmlspecialchars($site_url); ?>"><i class="fas fa-home"></i> Back to Site</a>
            </div>
            
            <div class="footer-text">
                <p>&copy; <?php echo date('Y'); ?> TechPinik. Secure Admin Access</p>
            </div>
        </div>
    </div>
</body>
</html>