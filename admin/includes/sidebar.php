<?php
// admin/includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
$current_uri  = $_SERVER['REQUEST_URI'];

// ===== 🔥 SITE_URL + LOGO PATH =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$sidebar_site_url = rtrim(SITE_URL, '/');

// ⚡ Sidebar logo — settings থেকে dynamic, নাহলে default logo.jpg
$sidebar_logo_url = $sidebar_site_url . '/assets/images/logo.jpg';
if (function_exists('get_site_settings')) {
    $ss = get_site_settings();
    if (!empty($ss['site_logo'])) {
        $lp = $ss['site_logo'];
        $sidebar_logo_url = (strpos($lp, 'http') === 0)
            ? $lp
            : $sidebar_site_url . '/' . ltrim($lp, '/');
        if (!empty($ss['updated_at'])) {
            $sidebar_logo_url .= '?v=' . strtotime($ss['updated_at']);
        }
    }
}

/* =========================================================
   ⚡ ACTIVE PAGE CHECK — প্রতিটি পেজের জন্য আলাদা, নির্ভুল
   ========================================================= */

// Helper: URI-তে নির্দিষ্ট path আছে কিনা (query string বাদ দিয়ে)
function sb_uri_has($path) {
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    return strpos($uri, $path) !== false;
}

// Dashboard
$is_dashboard = sb_uri_has('/admin/dashboard') || $current_page == 'dashboard.php';

// Locations
$is_locations_page = sb_uri_has('/admin/locations') || $current_page == 'locations.php';

// Products
$is_add_product  = sb_uri_has('/admin/products/add');
$is_edit_product = (sb_uri_has('/admin/products/add') && isset($_GET['edit_id']));
$is_products     = (sb_uri_has('/admin/products') && !$is_add_product && !$is_edit_product);
$is_category     = sb_uri_has('/admin/category');

// Sales — POS ও Orders আলাদা করে চেক (গুরুত্বপূর্ণ!)
$is_pos_page    = sb_uri_has('/admin/pos');
$is_orders_page = (sb_uri_has('/admin/orders') && !$is_pos_page);

// Customers
$is_customers_page = sb_uri_has('/admin/customers') || $current_page == 'customers.php';

// Frontend Manager
$is_slider_page   = sb_uri_has('/admin/slider') || $current_page == 'slider.php';
$is_brands_page   = sb_uri_has('/admin/brands');
$is_features_page = sb_uri_has('/admin/features') || $current_page == 'features.php';

// Pages
$is_review_page  = sb_uri_has('/admin/review');
$is_about_active = sb_uri_has('/admin/about') || $current_page == 'about.php';
$is_contact_page = sb_uri_has('/admin/contact') || $current_page == 'contact.php';
$is_faq_page     = sb_uri_has('/admin/faq') || $current_page == 'faq.php';

// Settings
$is_settings_page = sb_uri_has('/admin/settings') || $current_page == 'settings.php';
$is_footer_page   = sb_uri_has('/admin/footer') || $current_page == 'footer.php';
$is_payment_page  = sb_uri_has('/admin/payment-settings') || $current_page == 'payment-settings.php';
$is_meta_catalog  = sb_uri_has('/admin/meta-catalog');

// Account
$is_users_page   = sb_uri_has('/admin/all-users') || $current_page == 'all-users.php';
$is_profile_page = sb_uri_has('/admin/profile') || $current_page == 'profile.php';
?>
<style>
/* ======================================== */
/* সাইডবার - নতুন প্রিমিয়াম কালার */
/* ======================================== */
:root {
    --sidebar-width: 260px;
    --sidebar-collapsed-width: 70px;
    --sidebar-gradient-1: #1e1b4b;
    --sidebar-gradient-2: #312e81;
    --sidebar-gradient-3: #4c1d95;
    --sidebar-gradient-4: #6b21a8;
    --sidebar-accent: #ffd166;
    --sidebar-accent-2: #fbbf24;
    --sidebar-accent-3: #a78bfa;
}

.tech-sidebar {
    position: fixed;
    left: 0;
    top: 0;
    width: var(--sidebar-width);
    height: 100vh;
    background: linear-gradient(160deg,
        #0f0c29 0%,
        #1e1b4b 25%,
        #312e81 55%,
        #4c1d95 80%,
        #6b21a8 100%
    );
    background-size: 200% 200%;
    animation: sidebarGradientShift 20s ease infinite;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 1000;
    overflow-y: auto;
    overflow-x: hidden;
    box-shadow: 4px 0 30px rgba(0, 0, 0, 0.35);
    border-right: 1px solid rgba(167, 139, 250, 0.15);
}

@keyframes sidebarGradientShift {
    0% { background-position: 0% 0%; }
    50% { background-position: 100% 100%; }
    100% { background-position: 0% 0%; }
}

/* Decorative glow orbs */
.tech-sidebar::before {
    content: '';
    position: absolute;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(167, 139, 250, 0.25), transparent 70%);
    top: -100px;
    left: -100px;
    border-radius: 50%;
    pointer-events: none;
    filter: blur(40px);
}

.tech-sidebar::after {
    content: '';
    position: absolute;
    width: 250px;
    height: 250px;
    background: radial-gradient(circle, rgba(255, 209, 102, 0.15), transparent 70%);
    bottom: -80px;
    right: -80px;
    border-radius: 50%;
    pointer-events: none;
    filter: blur(40px);
}

/* ===== COLLAPSED STATE ===== */
.tech-sidebar.collapsed { 
    width: var(--sidebar-collapsed-width); 
}

.tech-sidebar.collapsed .sidebar-logo-text,
.tech-sidebar.collapsed .sidebar-menu-text,
.tech-sidebar.collapsed .sidebar-logo-full { 
    display: none; 
}

/* ===== LOGO - COLLAPSED ===== */
.tech-sidebar.collapsed .sidebar-logo {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 0;
    width: 100%;
}

.tech-sidebar.collapsed .sidebar-logo-img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 2px solid var(--sidebar-accent);
    padding: 2px;
    background: white;
    object-fit: cover;
    transition: all 0.3s ease;
}

.tech-sidebar.collapsed .sidebar-logo-img:hover {
    transform: scale(1.08);
    box-shadow: 0 0 20px rgba(255, 215, 0, 0.4);
}

.tech-sidebar.collapsed .tech-sidebar-header {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 12px 0;
    width: 100%;
}

.tech-sidebar.collapsed .sidebar-close-btn {
    display: none !important;
}

.tech-sidebar.collapsed .sidebar-menu li a { 
    justify-content: center; 
    padding: 12px 0; 
}

.tech-sidebar.collapsed .sidebar-menu li a i { 
    margin-right: 0; 
    font-size: 18px; 
}

.tech-sidebar.collapsed .sidebar-section span { 
    display: none; 
}

.tech-sidebar.collapsed .sidebar-section { 
    justify-content: center; 
    padding: 15px 0 8px 0; 
}

.tech-sidebar.collapsed .sidebar-section i {
    font-size: 14px;
}

.tech-sidebar.collapsed .sidebar-live-site a {
    justify-content: center;
    padding: 10px 0;
}

.tech-sidebar.collapsed .sidebar-live-site a span {
    display: none;
}

.tech-sidebar.collapsed .sidebar-live-site a i {
    font-size: 18px;
}

/* ===== HEADER ===== */
.tech-sidebar-header {
    position: sticky;
    top: 0;
    background: rgba(15, 12, 41, 0.7);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border-bottom: 1px solid rgba(167, 139, 250, 0.2);
    z-index: 20;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 15px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* ===== LOGO - FULL ===== */
.sidebar-logo {
    display: flex;
    align-items: center;
    gap: 12px;
    transition: all 0.3s;
    text-decoration: none;
}

.sidebar-logo:hover {
    opacity: 0.9;
}

.sidebar-logo-img {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--sidebar-accent);
    background: #ffffff;
    padding: 2px;
    flex-shrink: 0;
    transition: all 0.3s ease;
    box-shadow: 0 2px 15px rgba(255, 209, 102, 0.3);
}

.sidebar-logo-img:hover {
    transform: scale(1.05);
    box-shadow: 0 0 25px rgba(255, 215, 0, 0.6);
}

.sidebar-logo-text {
    display: flex;
    flex-direction: column;
    justify-content: center;
    min-width: 0;
}

.sidebar-logo-text h3 {
    font-size: 18px;
    font-weight: 700;
    color: #fff;
    margin: 0;
    line-height: 1.2;
    text-shadow: 0 1px 3px rgba(0,0,0,0.3);
    white-space: nowrap;
}

.sidebar-logo-text h3 span { 
    color: var(--sidebar-accent); 
}

.sidebar-logo-text p {
    font-size: 9px;
    color: rgba(255, 255, 255, 0.75);
    margin: 0;
    line-height: 1.2;
}

/* ===== ANIMATED CROSS BUTTON ===== */
.sidebar-close-btn {
    display: none;
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(167, 139, 250, 0.2);
    color: #fff;
    cursor: pointer;
    padding: 10px 12px;
    border-radius: 12px;
    transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
    width: 44px;
    height: 44px;
    align-items: center;
    justify-content: center;
    position: relative;
}

.sidebar-close-btn:hover {
    background: rgba(167, 139, 250, 0.25);
    border-color: rgba(255, 209, 102, 0.4);
    transform: scale(1.05);
}

.sidebar-close-btn:active {
    transform: scale(0.92);
}

.sidebar-close-btn .cross-icon {
    width: 22px;
    height: 22px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    transition: transform 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.sidebar-close-btn:hover .cross-icon {
    transform: rotate(180deg);
}

.sidebar-close-btn .cross-icon span {
    display: block;
    position: absolute;
    height: 2.5px;
    width: 100%;
    background: #ffffff;
    border-radius: 3px;
    transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.sidebar-close-btn .cross-icon span:nth-child(1) {
    transform: rotate(45deg);
    background: var(--sidebar-accent);
}

.sidebar-close-btn .cross-icon span:nth-child(2) {
    transform: rotate(-45deg);
    background: var(--sidebar-accent);
}

.sidebar-close-btn:hover .cross-icon span:nth-child(1) {
    transform: rotate(45deg) scale(1.15);
    box-shadow: 0 0 15px rgba(255, 215, 0, 0.5);
}

.sidebar-close-btn:hover .cross-icon span:nth-child(2) {
    transform: rotate(-45deg) scale(1.15);
    box-shadow: 0 0 15px rgba(255, 215, 0, 0.5);
}

.sidebar-close-btn:active .cross-icon span:nth-child(1) {
    transform: rotate(45deg) scale(0.8);
}

.sidebar-close-btn:active .cross-icon span:nth-child(2) {
    transform: rotate(-45deg) scale(0.8);
}

/* ===== SCROLLBAR ===== */
.tech-sidebar::-webkit-scrollbar { width: 5px; }
.tech-sidebar::-webkit-scrollbar-track { background: rgba(255,255,255,0.05); }
.tech-sidebar::-webkit-scrollbar-thumb { 
    background: linear-gradient(180deg, var(--sidebar-accent), var(--sidebar-accent-2));
    border-radius: 10px; 
}

/* ===== MENU ===== */
.sidebar-menu {
    list-style: none;
    padding: 10px 15px 20px 15px;
    margin: 0;
    position: relative;
    z-index: 2;
}

.sidebar-menu li { margin-bottom: 5px; }

.sidebar-menu li a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 14px;
    color: rgba(255, 255, 255, 0.82);
    text-decoration: none;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.sidebar-menu li a::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    height: 100%;
    width: 3px;
    background: linear-gradient(180deg, var(--sidebar-accent), var(--sidebar-accent-2));
    transform: translateX(-5px);
    opacity: 0;
    transition: all 0.3s;
    border-radius: 0 4px 4px 0;
}

.sidebar-menu li a i { 
    width: 22px; 
    font-size: 14px; 
    color: var(--sidebar-accent);
    transition: all 0.3s;
}

.sidebar-menu li a:hover { 
    background: rgba(167, 139, 250, 0.15);
    color: white; 
    transform: translateX(4px);
}

.sidebar-menu li a:hover::before {
    transform: translateX(0);
    opacity: 1;
}

.sidebar-menu li a:hover i {
    color: #fff;
    transform: scale(1.1);
}

/* ===== ACTIVE STATE ===== */
.sidebar-menu li.active a { 
    background: linear-gradient(135deg,
        rgba(255, 209, 102, 0.95),
        rgba(251, 191, 36, 0.95)
    );
    color: #1a1a2e;
    font-weight: 700;
    box-shadow: 
        0 6px 20px rgba(255, 209, 102, 0.35),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

.sidebar-menu li.active a::before {
    transform: translateX(0);
    opacity: 1;
    background: #1a1a2e;
}

.sidebar-menu li.active a i {
    color: #1a1a2e;
    transform: scale(1.1);
}

/* ===== SECTION DIVIDER ===== */
.sidebar-section {
    padding: 15px 16px 8px 16px;
    font-size: 11px;
    text-transform: uppercase;
    color: var(--sidebar-accent);
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
    letter-spacing: 0.8px;
    border-top: 1px solid rgba(167, 139, 250, 0.15);
    margin-top: 8px;
    position: relative;
}

.sidebar-section:first-of-type {
    border-top: none;
    margin-top: 0;
}

.sidebar-section i {
    font-size: 12px;
    color: var(--sidebar-accent-3);
}

/* ===== LIVE SITE ===== */
.sidebar-live-site {
    margin: 8px 15px 20px 15px;
    position: relative;
    z-index: 2;
}

.sidebar-live-site a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 14px;
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.3s;
    border: 1px solid rgba(167, 139, 250, 0.2);
    background: rgba(167, 139, 250, 0.08);
}

.sidebar-live-site a i {
    width: 22px;
    font-size: 14px;
    color: #34d399;
}

.sidebar-live-site a:hover {
    background: rgba(52, 211, 153, 0.15);
    border-color: rgba(52, 211, 153, 0.4);
    color: white;
    transform: translateY(-2px);
}

/* ===== MOBILE - সাইডবার স্লাইড ===== */
@media (max-width: 992px) {
    .tech-sidebar {
        transform: translateX(-100%);
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        width: 280px;
        z-index: 1050;
    }
    .tech-sidebar.show {
        transform: translateX(0);
    }
    
    .sidebar-close-btn {
        display: flex !important;
    }
    
    .tech-sidebar.collapsed {
        width: 280px;
        transform: translateX(-100%);
    }
    .tech-sidebar.collapsed.show {
        transform: translateX(0);
    }
    
    .tech-sidebar.collapsed .sidebar-logo-img {
        width: 42px;
        height: 42px;
    }
    
    .tech-sidebar.collapsed .sidebar-logo-text,
    .tech-sidebar.collapsed .sidebar-menu-text,
    .tech-sidebar.collapsed .sidebar-logo-full {
        display: block;
    }
    .tech-sidebar.collapsed .sidebar-logo {
        justify-content: flex-start;
        padding: 0;
        gap: 12px;
    }
    .tech-sidebar.collapsed .sidebar-menu li a {
        justify-content: flex-start;
        padding: 10px 14px;
    }
    .tech-sidebar.collapsed .sidebar-menu li a i {
        margin-right: 12px;
        font-size: 14px;
    }
    .tech-sidebar.collapsed .sidebar-section span {
        display: inline;
    }
    .tech-sidebar.collapsed .sidebar-section {
        justify-content: flex-start;
        padding: 15px 16px 8px 16px;
    }
    .tech-sidebar.collapsed .tech-sidebar-header {
        justify-content: space-between;
        padding: 14px 15px;
    }
    .tech-sidebar.collapsed .sidebar-close-btn {
        display: flex !important;
    }
    .tech-sidebar.collapsed .sidebar-live-site a {
        justify-content: flex-start;
        padding: 10px 14px;
    }
    .tech-sidebar.collapsed .sidebar-live-site a span {
        display: inline;
    }
}

/* ===== OVERLAY ===== */
.sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(15, 12, 41, 0.7);
    backdrop-filter: blur(4px);
    z-index: 1040;
}
.sidebar-overlay.active {
    display: block;
}

@media (max-width: 992px) {
    .sidebar-overlay.active {
        display: block;
    }
}
</style>

<!-- ===== OVERLAY ===== -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ===== SIDEBAR ===== -->
<div class="tech-sidebar" id="techSidebar">
    <div class="tech-sidebar-header">
        <a href="/admin/dashboard" class="sidebar-logo">
            <img src="<?php echo htmlspecialchars($sidebar_logo_url); ?>" 
                 alt="Logo" 
                 class="sidebar-logo-img" 
                 onerror="this.onerror=null; this.src='<?php echo $sidebar_site_url; ?>/assets/images/logo.jpg';">
            <div class="sidebar-logo-text sidebar-logo-full">
                <h3>Tech<span>Pinik</span></h3>
                <p>Admin Panel</p>
            </div>
        </a>
        
        <button class="sidebar-close-btn" id="sidebarCloseBtn" onclick="closeSidebar()">
            <div class="cross-icon">
                <span></span>
                <span></span>
            </div>
        </button>
    </div>
    
    <ul class="sidebar-menu">
        <!-- ===== DASHBOARD ===== -->
        <li class="<?php echo $is_dashboard ? 'active' : ''; ?>">
            <a href="/admin/dashboard"><i class="fas fa-tachometer-alt"></i> <span class="sidebar-menu-text">DASHBOARD</span></a>
        </li>
        
        <!-- ===== LOCATIONS ===== -->
        <li class="sidebar-section"><i class="fas fa-location-dot"></i> <span class="sidebar-menu-text">LOCATIONS</span></li>
        <li class="<?php echo $is_locations_page ? 'active' : ''; ?>">
            <a href="/admin/locations"><i class="fas fa-map-marker-alt"></i> <span class="sidebar-menu-text">District / Thana</span></a>
        </li>

        <!-- ===== PRODUCTS ===== -->
        <li class="sidebar-section"><i class="fas fa-box"></i> <span class="sidebar-menu-text">PRODUCTS</span></li>
        
        <li class="<?php echo $is_products ? 'active' : ''; ?>">
            <a href="/admin/products"><i class="fas fa-list"></i> <span class="sidebar-menu-text">All Products</span></a>
        </li>
        
        <li class="<?php echo ($is_add_product || $is_edit_product) ? 'active' : ''; ?>">
            <a href="/admin/products/add"><i class="fas fa-plus-circle"></i> <span class="sidebar-menu-text">Add Products</span></a>
        </li>
        
        <li class="<?php echo $is_category ? 'active' : ''; ?>">
            <a href="/admin/category"><i class="fas fa-tags"></i> <span class="sidebar-menu-text">Categories</span></a>
        </li>
        
        <!-- ===== SALES ===== -->
        <li class="sidebar-section"><i class="fas fa-shopping-cart"></i> <span class="sidebar-menu-text">SALES</span></li>
        
        <!-- ✅ POS — শুধু POS পেজে active -->
        <li class="<?php echo $is_pos_page ? 'active' : ''; ?>">
            <a href="/admin/pos"><i class="fas fa-cash-register"></i> <span class="sidebar-menu-text">POS</span></a>
        </li>        
        
        <!-- ✅ All Orders — শুধু Orders পেজে active (POS বাদ দিয়ে) -->
        <li class="<?php echo $is_orders_page ? 'active' : ''; ?>">
            <a href="/admin/orders"><i class="fas fa-shopping-bag"></i> <span class="sidebar-menu-text">All Orders</span></a>
        </li>
        
        <!-- ✅ Customers -->
        <li class="<?php echo $is_customers_page ? 'active' : ''; ?>">
            <a href="/admin/customers"><i class="fas fa-users"></i> <span class="sidebar-menu-text">Customers</span></a>
        </li>
        
        <!-- ===== FRONTEND MANAGER ===== -->
        <li class="sidebar-section"><i class="fas fa-globe"></i> <span class="sidebar-menu-text">FRONTEND MANAGER</span></li>
        
        <li class="<?php echo $is_slider_page ? 'active' : ''; ?>">
            <a href="/admin/slider"><i class="fas fa-images"></i> <span class="sidebar-menu-text">Banner Slider</span></a>
        </li>
        
        <li class="<?php echo $is_brands_page ? 'active' : ''; ?>">
            <a href="/admin/brands"><i class="fab fa-buromobelexperte"></i> <span class="sidebar-menu-text">Brand Logos</span></a>
        </li>
        
        <li class="<?php echo $is_features_page ? 'active' : ''; ?>">
            <a href="/admin/features"><i class="fas fa-star"></i> <span class="sidebar-menu-text">Featured Category</span></a>
        </li>

        <!-- ===== PAGES ===== -->
        <li class="sidebar-section"><i class="fas fa-file-alt"></i> <span class="sidebar-menu-text">PAGES</span></li>
        
        <li class="<?php echo $is_review_page ? 'active' : ''; ?>">
            <a href="/admin/review"><i class="fas fa-star"></i> <span class="sidebar-menu-text">Customer Reviews</span></a>
        </li>        
        
        <li class="<?php echo $is_about_active ? 'active' : ''; ?>">
            <a href="/admin/about"><i class="fas fa-info-circle"></i> <span class="sidebar-menu-text">About Us</span></a>
        </li>
        
        <li class="<?php echo $is_contact_page ? 'active' : ''; ?>">
            <a href="/admin/contact"><i class="fas fa-envelope"></i> <span class="sidebar-menu-text">Contact Page</span></a>
        </li>
        
        <li class="<?php echo $is_faq_page ? 'active' : ''; ?>">
            <a href="/admin/faq"><i class="fas fa-question-circle"></i> <span class="sidebar-menu-text">FAQ</span></a>
        </li>
        
        <!-- ===== SETTINGS ===== -->
        <li class="sidebar-section"><i class="fas fa-cog"></i> <span class="sidebar-menu-text">SETTINGS</span></li>
        
        <li class="<?php echo $is_meta_catalog ? 'active' : ''; ?>">
            <a href="/admin/meta-catalog"><i class="fab fa-meta"></i> <span class="sidebar-menu-text">Meta Catalog Sync</span></a>
        </li>
        <li class="<?php echo $is_settings_page ? 'active' : ''; ?>">
            <a href="/admin/settings"><i class="fas fa-sliders-h"></i> <span class="sidebar-menu-text">General Settings</span></a>
        </li>
        
        <li class="<?php echo $is_footer_page ? 'active' : ''; ?>">
            <a href="/admin/footer"><i class="fas fa-copyright"></i> <span class="sidebar-menu-text">Footer Setting</span></a>
        </li>       
        
        <li class="<?php echo $is_payment_page ? 'active' : ''; ?>">
            <a href="/admin/payment-settings"><i class="fas fa-credit-card"></i> <span class="sidebar-menu-text">Payment Settings</span></a>
        </li>
        
        <!-- ===== ACCOUNT ===== -->
        <li class="sidebar-section"><i class="fas fa-user"></i> <span class="sidebar-menu-text">ACCOUNT</span></li>
        
        <li class="<?php echo $is_users_page ? 'active' : ''; ?>">
            <a href="/admin/all-users"><i class="fas fa-user-circle"></i> <span class="sidebar-menu-text">Users</span></a>
        </li>       
        
        <li class="<?php echo $is_profile_page ? 'active' : ''; ?>">
            <a href="/admin/profile"><i class="fas fa-id-badge"></i> <span class="sidebar-menu-text">My Profile</span></a>
        </li>
        
        <li>
            <a href="/admin/logout"><i class="fas fa-sign-out-alt"></i> <span class="sidebar-menu-text">Logout</span></a>
        </li>
    </ul>
    
    <!-- ===== LIVE SITE ===== -->
    <div class="sidebar-live-site">
        <a href="<?php echo $sidebar_site_url; ?>" target="_blank">
            <i class="fas fa-globe"></i> <span>View Website</span>
        </a>
    </div>
</div>

<script>
(function() {
    var sidebar = document.getElementById('techSidebar');
    var overlay = document.getElementById('sidebarOverlay');
    var closeBtn = document.getElementById('sidebarCloseBtn');
    var topbarToggle = document.querySelector('.topbar-toggle');
    
    window.closeSidebar = function() {
        sidebar.classList.remove('show');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
        if (topbarToggle) {
            topbarToggle.classList.remove('active');
            var tooltip = topbarToggle.querySelector('.tooltip-text');
            if (tooltip) tooltip.textContent = 'Toggle Menu';
        }
    };
    
    if (closeBtn) {
        closeBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            closeSidebar();
        });
    }
    
    if (overlay) {
        overlay.addEventListener('click', function() {
            closeSidebar();
        });
    }
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('show')) {
            closeSidebar();
        }
    });
    
    window.addEventListener('resize', function() {
        if (window.innerWidth > 992 && sidebar) {
            sidebar.classList.remove('show');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
            if (topbarToggle) {
                topbarToggle.classList.remove('active');
                var tooltip = topbarToggle.querySelector('.tooltip-text');
                if (tooltip) tooltip.textContent = 'Toggle Menu';
            }
        }
    });
})();
</script>