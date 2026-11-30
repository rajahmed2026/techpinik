<?php
// =============================================
// NAVBAR - Home + ডাইনামিক ক্যাটাগরি (Shop, About, Contact ডাইনামিক)
// =============================================
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

$conn = getDB();

// ===== ক্যাটাগরি ফেচ করুন (শুধু active) =====
$main_categories = [];
$main_query = $conn->query("SELECT id, name, slug, icon FROM categories WHERE (parent_id = 0 OR parent_id IS NULL) AND status = 'active' AND name NOT IN ('Contact', 'Shop') ORDER BY order_position ASC, name ASC");
if ($main_query) {
    while ($row = $main_query->fetch_assoc()) {
        $main_categories[] = $row;
    }
}

// ===== সাবক্যাটাগরি ফেচ করুন =====
$subcategories_by_parent = [];
$sub_query = $conn->query("
    SELECT c.id, c.name, c.slug, c.parent_id, parent.slug as parent_slug
    FROM categories c 
    LEFT JOIN categories parent ON c.parent_id = parent.id
    WHERE c.parent_id > 0 AND c.status = 'active' 
    ORDER BY c.order_position ASC, c.name ASC
");
if ($sub_query) {
    while ($row = $sub_query->fetch_assoc()) {
        if (!isset($subcategories_by_parent[$row['parent_id']])) {
            $subcategories_by_parent[$row['parent_id']] = [];
        }
        $subcategories_by_parent[$row['parent_id']][] = $row;
    }
}

// ============================================================
// ===== ACTIVE MENU DETECTION =====
// ============================================================
$current_url = $_SERVER['REQUEST_URI'];
$current_path = parse_url($current_url, PHP_URL_PATH);
$current_path = rtrim($current_path, '/');
$script_name = $_SERVER['SCRIPT_NAME'];
$script_name = rtrim($script_name, '/');
$current_page = basename($_SERVER['PHP_SELF']);

// ===== HOME DETECTION =====
$is_home = (
    $current_path == '' || 
    $current_path == '/' || 
    $script_name == '/frontend/pages/index.php' ||
    $current_page == 'index.php' ||
    $current_path == '/frontend/pages'
);

// ===== SHOP DETECTION =====
$is_shop = (
    strpos($current_path, '/shop') !== false ||
    $current_page == 'shop.php' ||
    strpos($script_name, '/shop/index.php') !== false ||
    strpos($script_name, '/shop.php') !== false ||
    (strpos($current_url, 'shop') !== false && strpos($current_url, 'shop') < 5)
);

// ===== CONTACT DETECTION =====
$is_contact = (
    strpos($current_path, '/contact') !== false ||
    strpos($current_path, '/contact-us') !== false ||
    $current_page == 'contact.php' ||
    strpos($script_name, '/contact/index.php') !== false ||
    strpos($script_name, '/contact.php') !== false
);

// ===== CATEGORY PAGE DETECTION =====
$is_category_page = false;
$current_category_slug = '';
foreach ($main_categories as $cat) {
    if (strpos($current_path, '/' . $cat['slug']) !== false || 
        (strpos($current_path, $cat['slug']) !== false && strpos($current_path, $cat['slug']) < 5)) {
        $is_category_page = true;
        $current_category_slug = $cat['slug'];
        break;
    }
}

// ===== Mobile search products =====
$mobile_search_products = [];
$search_query = $conn->query("SELECT id, name, price, 
    (SELECT image_path FROM product_images WHERE product_id = products.id AND is_primary = 1 LIMIT 1) as primary_image 
    FROM products WHERE status = 'active' LIMIT 50");
if ($search_query) {
    while ($row = $search_query->fetch_assoc()) {
        $mobile_search_products[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'price' => $row['price'],
            'image' => !empty($row['primary_image']) ? SITE_URL . ltrim($row['primary_image'], '/') : SITE_URL . 'assets/images/no-image.png'
        ];
    }
}
?>
<style>
/* ============================================================ */
/* ===== MOBILE HEADER - বড় হাইট ও লোগো ===== */
/* ============================================================ */
.mobile-header {
    background: #ffffff;
    padding: 12px 12px;
    border-bottom: 1px solid #e0e0e0;
    position: sticky;
    top: 0;
    z-index: 10000;
    display: none;
    width: 100%;
}
.mobile-header-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    max-width: 1480px;
    margin: 0 auto;
    padding: 0 10px;
    width: 100%;
}
.hamburger-btn {
    background: transparent;
    border: none;
    font-size: 22px;
    color: #1f0554;
    cursor: pointer;
    padding: 6px;
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.mobile-logo { 
    flex: 1; 
    text-align: center; 
}
.mobile-logo img { 
    max-height: 40px; 
    width: auto; 
}
.search-icon-btn {
    background: transparent;
    border: none;
    font-size: 18px;
    color: #1f0554;
    cursor: pointer;
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

/* ===== Mobile Search Panel ===== */
.mobile-search-panel {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    background: #ffffff;
    z-index: 10050;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    transform: translateY(-100%);
    transition: transform 0.3s ease;
    padding: 10px 16px;
    border-bottom: 1px solid #e0e0e0;
}
.mobile-search-panel.open { transform: translateY(0); }
.search-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}
.search-panel-header h5 {
    margin: 0;
    font-size: 14px;
    font-weight: 600;
    color: #1f0554;
}
.close-search {
    background: none;
    border: none;
    font-size: 20px;
    cursor: pointer;
    color: #666;
    padding: 0 5px;
}
.mobile-search-form form {
    display: flex;
    border: 1px solid #ddd;
    border-radius: 50px;
    overflow: hidden;
    background: white;
    width: 100%;
}
.mobile-search-form input {
    flex: 1;
    border: none;
    padding: 8px 14px;
    font-size: 13px;
    outline: none;
    min-width: 0;
}
.mobile-search-form button {
    background: #1f0554;
    border: none;
    padding: 0 16px;
    color: white;
    cursor: pointer;
    flex-shrink: 0;
}
.mobile-search-form button:hover {
    background: #ffc107;
    color: #1f0554;
}
.mobile-live-results {
    margin-top: 10px;
    max-height: 55vh;
    overflow-y: auto;
}

/* ============================================================ */
/* ===== MOBILE DRAWER - Premium UI/UX Design ===== */
/* ============================================================ */
.mobile-drawer-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(12px);
    z-index: 20000;
    visibility: hidden;
    opacity: 0;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.mobile-drawer-overlay.active {
    visibility: visible;
    opacity: 1;
}

.mobile-drawer {
    position: fixed;
    top: 0;
    left: -360px;
    width: 340px;
    max-width: 85vw;
    height: 100%;
    background: linear-gradient(145deg, #0f0f3a 0%, #1a0a4a 45%, #2a105a 100%);
    box-shadow: 5px 0 60px rgba(0, 0, 0, 0.7);
    transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    overflow-y: auto;
    z-index: 20001;
    border-right: 1px solid rgba(255, 255, 255, 0.06);
    border-radius: 0 28px 28px 0;
}

.mobile-drawer-overlay.active .mobile-drawer {
    left: 0;
}

.mobile-drawer::-webkit-scrollbar {
    width: 3px;
}
.mobile-drawer::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.02);
}
.mobile-drawer::-webkit-scrollbar-thumb {
    background: linear-gradient(180deg, #ffc107, #f0a500);
    border-radius: 10px;
}

.mobile-drawer-header {
    padding: 22px 24px 18px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    background: rgba(255, 255, 255, 0.04);
    position: sticky;
    top: 0;
    z-index: 10;
    backdrop-filter: blur(10px);
    border-radius: 0 28px 0 0;
}

.drawer-header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.drawer-logo {
    display: flex;
    align-items: center;
    gap: 12px;
}

.drawer-logo img {
    max-height: 38px;
    width: auto;
}

.drawer-logo-text {
    color: #ffffff;
    font-size: 22px;
    font-weight: 700;
    letter-spacing: 0.5px;
}

.drawer-logo-text span {
    color: #ffc107;
}

.drawer-close-btn {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    border: 1px solid rgba(255, 255, 255, 0.08);
    background: rgba(255, 255, 255, 0.05);
    color: rgba(255, 255, 255, 0.4);
    cursor: pointer;
    font-size: 17px;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.drawer-close-btn:hover {
    background: rgba(255, 68, 68, 0.15);
    color: #ff4444;
    border-color: rgba(255, 68, 68, 0.3);
    transform: rotate(90deg) scale(1.1);
    box-shadow: 0 0 30px rgba(255, 68, 68, 0.1);
}

.drawer-close-btn:active {
    transform: rotate(90deg) scale(0.9);
}

.mobile-drawer-body {
    padding: 14px 18px 24px;
}

.mobile-drawer-link {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 13px 20px;
    color: rgba(255, 255, 255, 0.5);
    text-decoration: none;
    font-size: 15px;
    font-weight: 500;
    border-radius: 14px;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    margin-bottom: 4px;
    position: relative;
    border: 1px solid transparent;
    background: transparent;
}

.mobile-drawer-link i {
    width: 22px;
    font-size: 17px;
    text-align: center;
    flex-shrink: 0;
    transition: all 0.3s ease;
}

.mobile-drawer-link span {
    flex: 1;
}

.mobile-drawer-link.active {
    background: linear-gradient(135deg, rgba(255, 193, 7, 0.15), rgba(255, 193, 7, 0.05));
    color: #ffc107;
    border-color: rgba(255, 193, 7, 0.12);
}

.mobile-drawer-link.active i {
    color: #ffc107;
}

.mobile-drawer-link.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 12px;
    bottom: 12px;
    width: 4px;
    background: linear-gradient(180deg, #ffc107, #f0a500);
    border-radius: 0 4px 4px 0;
}

.mobile-drawer-link:hover {
    background: rgba(255, 255, 255, 0.07);
    color: #ffffff;
    transform: translateX(6px);
    border-color: rgba(255, 255, 255, 0.06);
}

.mobile-drawer-link:hover i {
    color: #ffc107;
}

.mobile-drawer-dropdown {
    margin-bottom: 4px;
}

.mobile-drawer-dropdown .dropdown-arrow-icon {
    margin-left: auto;
    font-size: 13px;
    transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    color: rgba(255, 255, 255, 0.2);
    width: 22px;
    text-align: center;
    flex-shrink: 0;
    cursor: pointer;
}

.mobile-drawer-dropdown.open .dropdown-arrow-icon {
    transform: rotate(180deg);
    color: #ffc107;
}

.mobile-drawer-dropdown.open .mobile-drawer-link {
    background: rgba(255, 193, 7, 0.06);
    border-color: rgba(255, 193, 7, 0.08);
}

.mobile-drawer-submenu {
    display: none;
    padding-left: 16px;
    margin-left: 12px;
    border-left: 2px solid rgba(255, 193, 7, 0.1);
    margin-top: 4px;
    margin-bottom: 6px;
}

.mobile-drawer-dropdown.open .mobile-drawer-submenu {
    display: block;
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.mobile-drawer-link.sub {
    padding: 9px 18px 9px 14px;
    font-size: 13px;
    font-weight: 400;
    color: rgba(255, 255, 255, 0.35);
    margin-bottom: 2px;
    border: none;
    border-radius: 10px;
    background: transparent;
}

.mobile-drawer-link.sub i {
    font-size: 10px;
    width: 16px;
    color: rgba(255, 255, 255, 0.12);
}

.mobile-drawer-link.sub.active {
    color: #ffc107;
    background: rgba(255, 193, 7, 0.05);
}

.mobile-drawer-link.sub.active i {
    color: #ffc107;
}

.mobile-drawer-link.sub:hover {
    color: #ffffff;
    background: rgba(255, 255, 255, 0.04);
    transform: translateX(4px);
}

.mobile-drawer-link.sub:hover i {
    color: #ffc107;
}

.drawer-divider {
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.08), transparent);
    margin: 18px 16px;
}

.drawer-social {
    display: flex;
    justify-content: center;
    gap: 16px;
    padding: 12px 0 4px;
}

.drawer-social-icon {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.06);
    color: rgba(255, 255, 255, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    text-decoration: none;
}

.drawer-social-icon:hover {
    background: rgba(255, 193, 7, 0.12);
    border-color: rgba(255, 193, 7, 0.2);
    color: #ffc107;
    transform: translateY(-4px) scale(1.05);
    box-shadow: 0 6px 25px rgba(255, 193, 7, 0.08);
}

.drawer-footer-text {
    text-align: center;
    padding: 16px 0 4px;
    color: rgba(255, 255, 255, 0.08);
    font-size: 11px;
    letter-spacing: 0.5px;
}

/* ============================================================ */
/* ===== DESKTOP NAVBAR ===== */
/* ============================================================ */
.tech-navbar {
    background: #0a93c7;
    position: sticky;
    top: 0;
    z-index: 999;
    width: 100%;
    margin: 0;
    padding: 0;
    box-shadow: none;
    border: none;
}

.tech-nav-container {
    max-width: 1480px;
    margin: 0 auto;
    padding: 0 30px;
    width: 100%;
}

.tech-nav-menu {
    display: flex;
    justify-content: center;
    align-items: center;
    list-style: none;
    margin: 0;
    padding: 0;
    overflow-x: auto;
    scrollbar-width: none;
    -ms-overflow-style: none;
    gap: 2px;
    width: 100%;
    min-height: 44px;
}
.tech-nav-menu::-webkit-scrollbar { display: none; }

.tech-nav-item {
    position: relative;
    flex: 0 0 auto;
}

.tech-nav-link {
    display: inline-block;
    padding: 8px 18px;
    color: rgba(255, 255, 255, 0.85);
    text-decoration: none;
    font-weight: 600;
    font-size: 12px;
    letter-spacing: 0.3px;
    white-space: nowrap;
    font-family: 'Trebuchet MS', 'Inter', sans-serif;
    position: relative;
    transition: color 0.4s ease;
    padding-bottom: 10px;
}

.tech-nav-link::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    width: 0;
    height: 2px;
    background: #ffffff;
    transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    transform: translateX(-50%);
    border-radius: 0;
}

.tech-nav-link.active::after {
    width: 60%;
    background: #f48722;
}

.tech-nav-link:hover::after {
    width: 70%;
    background: yellow;
}

.tech-nav-link:hover {
    color: yellow !important;
    animation: textGlow 0.6s ease;
}

@keyframes textGlow {
    0% { text-shadow: 0 0 0 rgba(255, 193, 7, 0); }
    50% { text-shadow: 0 0 20px rgba(255, 193, 7, 0.3); }
    100% { text-shadow: 0 0 0 rgba(255, 193, 7, 0); }
}

.tech-nav-link.active {
    color: yellow !important;
}

.tech-nav-link.active::after {
    background: yellow;
}

.dropdown-arrow {
    font-size: 8px;
    margin-left: 3px;
    transition: transform 0.3s ease;
}
.tech-nav-item:hover .dropdown-arrow {
    transform: rotate(180deg);
}

.global-dropdown {
    position: absolute;
    background: #ffffff;
    min-width: 200px;
    padding: 10px 0;
    border-radius: 14px;
    box-shadow: 0 12px 40px rgba(0,0,0,0.2);
    display: none;
    z-index: 1000;
    top: calc(100% + 6px);
    left: 50%;
    transform: translateX(-50%);
    border: 1px solid rgba(0,0,0,0.05);
    animation: dropdownFadeIn 0.3s ease;
}
@keyframes dropdownFadeIn {
    from { opacity: 0; transform: translateX(-50%) translateY(-6px); }
    to { opacity: 1; transform: translateX(-50%) translateY(0); }
}
.global-dropdown::before {
    content: '';
    position: absolute;
    top: -7px;
    left: 50%;
    transform: translateX(-50%);
    border-left: 8px solid transparent;
    border-right: 8px solid transparent;
    border-bottom: 8px solid #ffffff;
}
.global-dropdown a {
    display: block;
    padding: 8px 20px;
    color: #333;
    text-decoration: none;
    font-size: 12px;
    font-weight: 500;
    transition: all 0.3s ease;
    position: relative;
}
.global-dropdown a::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 3px;
    background: linear-gradient(180deg, #00CEE5, #4B20DE);
    border-radius: 0 3px 3px 0;
    opacity: 0;
    transition: opacity 0.3s ease;
}
.global-dropdown a:hover {
    background: #f8f9ff;
    color: #4B20DE;
    padding-left: 26px;
}
.global-dropdown a:hover::before {
    opacity: 1;
}
.tech-nav-item:hover .global-dropdown { display: block; }

@media (max-width: 768px) {
    .desktop-only {
        display: none !important;
    }
    .mobile-header {
        display: block !important;
    }
}

@media (min-width: 769px) {
    .mobile-header, 
    .mobile-search-panel, 
    .mobile-drawer-overlay {
        display: none !important;
    }
}

@media (max-width: 1200px) {
    .tech-nav-container { padding: 0 20px; }
    .tech-nav-link { padding: 7px 14px; font-size: 11px; padding-bottom: 9px; }
    .tech-nav-menu { min-height: 36px; }
}

@media (max-width: 992px) {
    .tech-nav-container { padding: 0 15px; }
    .tech-nav-link { padding: 6px 12px; font-size: 10px; padding-bottom: 8px; }
    .tech-nav-menu { min-height: 34px; gap: 1px; }
}

@media (max-width: 480px) {
    .mobile-drawer {
        width: 290px;
        max-width: 88vw;
        left: -300px;
        border-radius: 0 18px 18px 0;
    }
    .mobile-drawer-header {
        padding: 16px 18px;
        border-radius: 0 18px 0 0;
    }
    .drawer-logo img {
        max-height: 30px;
    }
    .drawer-logo-text {
        font-size: 18px;
    }
    .drawer-close-btn {
        width: 36px;
        height: 36px;
        font-size: 15px;
    }
    .mobile-drawer-body {
        padding: 10px 12px 18px;
    }
    .mobile-drawer-link {
        padding: 11px 16px;
        font-size: 14px;
        gap: 14px;
        border-radius: 12px;
    }
    .mobile-drawer-link i {
        font-size: 15px;
        width: 20px;
    }
    .mobile-drawer-link.sub {
        font-size: 12px;
        padding: 8px 14px 8px 12px;
    }
    .drawer-social-icon {
        width: 38px;
        height: 38px;
        font-size: 15px;
    }
    .drawer-divider {
        margin: 14px 12px;
    }
    .drawer-social {
        gap: 12px;
        padding: 8px 0 2px;
    }
    .mobile-header { 
        padding: 8px 10px; 
    }
    .mobile-logo img { 
        max-height: 32px; 
    }
    .hamburger-btn, .search-icon-btn { 
        width: 36px; 
        height: 36px; 
        font-size: 18px; 
    }
    .mobile-search-panel { padding: 8px 12px; }
    .mobile-search-form input { padding: 6px 12px; font-size: 12px; }
}
</style>

<!-- ============================================================ -->
<!-- ===== MOBILE HEADER ===== -->
<!-- ============================================================ -->
<div class="mobile-header">
    <div class="mobile-header-container">
        <button class="hamburger-btn" id="mobileHamburgerBtn">
            <i class="fas fa-bars"></i>
        </button>
        <div class="mobile-logo">
            <a href="<?php echo SITE_URL; ?>">
                <img src="<?php echo SITE_URL; ?>frontend/assets/images/logo.png" alt="TechPinik" onerror="this.src='<?php echo SITE_URL; ?>assets/images/favicon.png'">
            </a>
        </div>
        <button class="search-icon-btn" id="mobileSearchIcon">
            <i class="fas fa-search"></i>
        </button>
    </div>
</div>

<!-- ===== MOBILE SEARCH PANEL ===== -->
<div class="mobile-search-panel" id="mobileSearchPanel">
    <div class="search-panel-header">
        <h5><i class="fas fa-search"></i> Search Products</h5>
        <button class="close-search" id="closeSearchPanel">&times;</button>
    </div>
    <div class="mobile-search-form">
        <form action="<?php echo SITE_URL; ?>search" method="GET" autocomplete="off">
            <input type="text" name="q" id="mobileLiveSearchInput" placeholder="Search products...">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
    </div>
    <div id="mobileLiveResults" class="mobile-live-results"></div>
</div>

<!-- ============================================================ -->
<!-- ===== MOBILE DRAWER - Premium UI/UX ===== -->
<!-- ============================================================ -->
<div class="mobile-drawer-overlay" id="mobileDrawerOverlay">
    <div class="mobile-drawer" id="mobileDrawer">
        <div class="mobile-drawer-header">
            <div class="drawer-header-content">
                <div class="drawer-logo">
                    <img src="<?php echo SITE_URL; ?>frontend/assets/images/logo.png" alt="TechPinik" onerror="this.src='<?php echo SITE_URL; ?>assets/images/favicon.png'">
                    <span class="drawer-logo-text">Tech<span>Pinik</span></span>
                </div>
                <button class="drawer-close-btn" id="closeMobileDrawer">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <div class="mobile-drawer-body">
            
            <a href="<?php echo SITE_URL; ?>shop" class="mobile-drawer-link <?php echo $is_shop ? 'active' : ''; ?>">
                <i class="fas fa-store"></i>
                <span>Shop</span>
            </a>
            
            <?php foreach ($main_categories as $main_cat): 
                $has_subs = isset($subcategories_by_parent[$main_cat['id']]) && count($subcategories_by_parent[$main_cat['id']]) > 0;
                $is_active = ($current_category_slug == $main_cat['slug']);
            ?>
            <div class="mobile-drawer-dropdown <?php echo $is_active ? 'open' : ''; ?>">
                <?php if ($has_subs): ?>
                    <a href="javascript:void(0);" class="mobile-drawer-link <?php echo $is_active ? 'active' : ''; ?>">
                        <i class="fas fa-folder"></i>
                        <span><?php echo htmlspecialchars($main_cat['name']); ?></span>
                        <i class="fas fa-chevron-down dropdown-arrow-icon"></i>
                    </a>
                    <div class="mobile-drawer-submenu">
                        <?php foreach ($subcategories_by_parent[$main_cat['id']] as $subcat): ?>
                        <a href="/<?php echo $main_cat['slug']; ?>?subcategory=<?php echo $subcat['slug']; ?>" class="mobile-drawer-link sub">
                            <i class="fas fa-angle-right"></i>
                            <span><?php echo htmlspecialchars($subcat['name']); ?></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <a href="/<?php echo $main_cat['slug']; ?>" class="mobile-drawer-link <?php echo $is_active ? 'active' : ''; ?>">
                        <i class="fas fa-folder"></i>
                        <span><?php echo htmlspecialchars($main_cat['name']); ?></span>
                    </a>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            
            <div class="drawer-divider"></div>
            
            <div class="drawer-social">
                <a href="#" target="_blank" class="drawer-social-icon"><i class="fab fa-facebook-f"></i></a>
                <a href="#" target="_blank" class="drawer-social-icon"><i class="fab fa-instagram"></i></a>
                <a href="#" target="_blank" class="drawer-social-icon"><i class="fab fa-youtube"></i></a>
                <a href="#" target="_blank" class="drawer-social-icon"><i class="fab fa-whatsapp"></i></a>
            </div>
            
            <div class="drawer-footer-text">© <?php echo date('Y'); ?> TechPinik</div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- ===== DESKTOP NAVBAR ===== -->
<!-- ============================================================ -->
<div class="tech-navbar desktop-only">
    <div class="tech-nav-container">
        <ul class="tech-nav-menu">
            <li class="tech-nav-item">
                <a href="/shop" class="tech-nav-link <?php echo $is_shop ? 'active' : ''; ?>">SHOP</a>
            </li>
            <?php foreach ($main_categories as $main_cat): 
                $has_subs = isset($subcategories_by_parent[$main_cat['id']]) && count($subcategories_by_parent[$main_cat['id']]) > 0;
                $is_active = ($current_category_slug == $main_cat['slug']);
            ?>
            <li class="tech-nav-item" data-dropdown="dropdown_<?php echo $main_cat['id']; ?>">
                <a href="/<?php echo $main_cat['slug']; ?>" class="tech-nav-link <?php echo $is_active ? 'active' : ''; ?>">
                    <?php echo strtoupper(htmlspecialchars($main_cat['name'])); ?>
                    <?php if ($has_subs): ?><span class="dropdown-arrow">▼</span><?php endif; ?>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<?php foreach ($main_categories as $main_cat): 
    $has_subs = isset($subcategories_by_parent[$main_cat['id']]) && count($subcategories_by_parent[$main_cat['id']]) > 0;
    if (!$has_subs) continue;
    $dropdown_id = 'dropdown_' . $main_cat['id'];
?>
<div id="<?php echo $dropdown_id; ?>" class="global-dropdown">
    <?php foreach ($subcategories_by_parent[$main_cat['id']] as $subcat): ?>
        <a href="/<?php echo $main_cat['slug']; ?>?subcategory=<?php echo $subcat['slug']; ?>">
            <?php echo htmlspecialchars($subcat['name']); ?>
        </a>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // ========================================
    // ===== FORCE MOBILE VIEW =====
    // ========================================
    (function() {
        function checkMobile() {
            var isMobile = window.innerWidth <= 768;
            var desktopEls = document.querySelectorAll('.desktop-only');
            var mobileHeaders = document.querySelectorAll('.mobile-header');
            
            if (isMobile) {
                desktopEls.forEach(function(el) {
                    el.style.display = 'none !important';
                });
                mobileHeaders.forEach(function(el) {
                    el.style.display = 'block !important';
                });
                var headerMiddle = document.querySelector('.header-middle');
                if (headerMiddle) {
                    headerMiddle.style.display = 'none !important';
                }
            } else {
                desktopEls.forEach(function(el) {
                    el.style.display = '';
                });
                mobileHeaders.forEach(function(el) {
                    el.style.display = '';
                });
                var headerMiddle = document.querySelector('.header-middle');
                if (headerMiddle) {
                    headerMiddle.style.display = '';
                }
            }
        }
        
        checkMobile();
        var resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(checkMobile, 100);
        });
    })();

    // ========================================
    // ===== MOBILE DRAWER =====
    // ========================================
    var hamburgerBtn = document.getElementById('mobileHamburgerBtn');
    var drawerOverlay = document.getElementById('mobileDrawerOverlay');
    var closeDrawerBtn = document.getElementById('closeMobileDrawer');

    function openDrawer() {
        if (drawerOverlay) {
            drawerOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeDrawer() {
        if (drawerOverlay) {
            drawerOverlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    if (hamburgerBtn) {
        hamburgerBtn.addEventListener('click', openDrawer);
    }

    if (closeDrawerBtn) {
        closeDrawerBtn.addEventListener('click', closeDrawer);
        
        closeDrawerBtn.addEventListener('mouseenter', function() {
            this.style.transform = 'rotate(90deg) scale(1.1)';
        });
        closeDrawerBtn.addEventListener('mouseleave', function() {
            this.style.transform = 'rotate(0deg) scale(1)';
        });
    }

    if (drawerOverlay) {
        drawerOverlay.addEventListener('click', function(e) {
            if (e.target === drawerOverlay) {
                closeDrawer();
            }
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && drawerOverlay && drawerOverlay.classList.contains('active')) {
            closeDrawer();
        }
    });

    document.querySelectorAll('.mobile-drawer-link:not(.sub)').forEach(function(link) {
        link.addEventListener('click', function(e) {
            if (this.closest('.mobile-drawer-dropdown')) {
                return;
            }
        });
    });

    document.querySelectorAll('.mobile-drawer-link.sub').forEach(function(link) {
        link.addEventListener('click', function(e) {
            // কিছুই করবে না
        });
    });

    document.querySelectorAll('.mobile-drawer-dropdown .dropdown-arrow-icon').forEach(function(arrow) {
        arrow.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var parent = this.closest('.mobile-drawer-dropdown');
            if (parent) {
                parent.classList.toggle('open');
            }
        });
    });

    document.querySelectorAll('.mobile-drawer-dropdown .mobile-drawer-link:not(.sub)').forEach(function(link) {
        link.addEventListener('click', function(e) {
            if (e.target.classList.contains('dropdown-arrow-icon') || e.target.closest('.dropdown-arrow-icon')) {
                return;
            }
            e.preventDefault();
            var parent = this.closest('.mobile-drawer-dropdown');
            if (parent) {
                parent.classList.toggle('open');
            }
        });
    });
    
    // ========================================
    // ===== MOBILE SEARCH PANEL =====
    // ========================================
    var searchIcon = document.getElementById('mobileSearchIcon');
    var searchPanel = document.getElementById('mobileSearchPanel');
    var closeSearch = document.getElementById('closeSearchPanel');
    
    if (searchIcon && searchPanel) {
        searchIcon.addEventListener('click', function() {
            searchPanel.classList.add('open');
            var searchInput = document.getElementById('mobileLiveSearchInput');
            if (searchInput) searchInput.focus();
        });
    }
    if (closeSearch && searchPanel) {
        closeSearch.addEventListener('click', function() {
            searchPanel.classList.remove('open');
        });
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && searchPanel && searchPanel.classList.contains('open')) {
            searchPanel.classList.remove('open');
        }
    });
    
    // ========================================
    // ===== MOBILE LIVE SEARCH ⚡ (FIXED) =====
    // ========================================
    var mobileSearchInput = document.getElementById('mobileLiveSearchInput');
    var mobileResultsDiv = document.getElementById('mobileLiveResults');
    var mobileSearchProducts = <?php echo json_encode($mobile_search_products); ?>;
    
    // ⚡ বাংলা/ইংরেজি নাম থেকে slug
    function makeMobileSlug(text) {
        let slug = String(text || '').trim().toLowerCase();
        try {
            slug = slug.replace(/[^\p{L}\p{M}\p{N}\s-]+/gu, '');
        } catch (e) {
            slug = slug.replace(/[^a-z0-9\s-]/g, '');
        }
        slug = slug.replace(/[\s-]+/g, '-').replace(/^-+|-+$/g, '');
        return slug;
    }

    if (mobileSearchInput && mobileResultsDiv) {
        var mobileDebounceTimer;
        mobileSearchInput.addEventListener('input', function() {
            clearTimeout(mobileDebounceTimer);
            var query = this.value.trim();
            if (query.length < 2) {
                mobileResultsDiv.innerHTML = '';
                return;
            }
            mobileDebounceTimer = setTimeout(function() {
                var filtered = mobileSearchProducts.filter(function(p) {
                    return p.name.toLowerCase().includes(query.toLowerCase());
                });
                if (filtered.length > 0) {
                    var html = '<div style="margin-top: 10px;">';
                    filtered.slice(0, 8).forEach(function(product) {
                        // ⚡ ফিক্স: সরাসরি detail/slug এ যাবে, ?id= নেই
                        var slug = makeMobileSlug(product.name);
                        if (!slug) slug = 'product-' + product.id;
                        var detailLink = '<?php echo SITE_URL; ?>detail/' + slug;

                        // ⚡ Tk. এবং .00 বাদ
                        var priceFormatted = 'Tk. ' + Math.round(parseFloat(product.price) || 0);

                        html += `
                            <a href="${detailLink}" style="display: flex; align-items: center; gap: 10px; padding: 8px 10px; text-decoration: none; border-bottom: 1px solid #eee; background: #fff; border-radius: 8px; margin-bottom: 4px;">
                                <img src="${product.image}" style="width: 40px; height: 40px; object-fit: contain; background: #f5f5f5; border-radius: 6px; padding: 4px; flex-shrink: 0;" onerror="this.src='<?php echo SITE_URL; ?>assets/images/no-image.png'">
                                <div style="flex: 1; min-width: 0;">
                                    <h4 style="font-size: 12px; font-weight: 600; color: #333; margin: 0 0 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${product.name}</h4>
                                    <p style="font-size: 11px; color: #e67e22; font-weight: 700; margin: 0;">${priceFormatted}</p>
                                </div>
                            </a>
                        `;
                    });
                    html += '</div>';
                    mobileResultsDiv.innerHTML = html;
                } else {
                    mobileResultsDiv.innerHTML = `<div style="padding: 15px; text-align: center; color: #888; font-size: 13px;"><i class="fas fa-search"></i> No products found for "${query}"</div>`;
                }
            }, 300);
        });
    }
    
    // ========================================
    // ===== DESKTOP DROPDOWN POSITIONING =====
    // ========================================
    var dropdowns = document.querySelectorAll('.global-dropdown');
    var dropdownMap = {};
    dropdowns.forEach(function(dd) {
        dropdownMap[dd.id] = dd;
    });
    
    document.querySelectorAll('.tech-nav-item[data-dropdown]').forEach(function(item) {
        var dropdownId = item.getAttribute('data-dropdown');
        var dropdown = dropdownMap[dropdownId];
        if (!dropdown) return;
        
        var hideTimeout;
        function showDropdown() {
            clearTimeout(hideTimeout);
            var rect = item.getBoundingClientRect();
            var navbarRect = document.querySelector('.tech-navbar').getBoundingClientRect();
            dropdown.style.position = 'absolute';
            dropdown.style.top = (navbarRect.bottom + window.scrollY + 4) + 'px';
            dropdown.style.left = (rect.left + rect.width / 2) + 'px';
            dropdown.style.transform = 'translateX(-50%)';
            dropdown.style.display = 'block';
        }
        function hideDropdown() {
            hideTimeout = setTimeout(function() {
                dropdown.style.display = 'none';
            }, 150);
        }
        item.addEventListener('mouseenter', showDropdown);
        item.addEventListener('mouseleave', hideDropdown);
        dropdown.addEventListener('mouseenter', function() {
            clearTimeout(hideTimeout);
            this.style.display = 'block';
        });
        dropdown.addEventListener('mouseleave', hideDropdown);
    });
});
</script>