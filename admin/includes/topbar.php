<?php
// admin/includes/topbar.php

// ===== সেশন শুরু =====
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_id = $_SESSION['admin_id'] ?? 0;

// ===== শুধু রুট কনফিগ লোড করুন =====
$config_loaded = defined('DB_HOST') && defined('SITE_URL') && function_exists('getDB');

if (!$config_loaded) {
    $root_config = dirname(__DIR__, 2) . '/config/config.php';
    
    if (file_exists($root_config)) {
        require_once $root_config;
    } else {
        die('Error: Configuration file not found at: ' . $root_config);
    }
}

// ===== ডাটাবেস কানেকশন =====
if (function_exists('getDB')) {
    $conn = getDB();
} else {
    die('Error: Database connection function not found!');
}

// =============================================
// ===== ভিজিটর কাউন্ট ফাংশন =====
// =============================================
function getFrontendVisitorCount($conn) {
    // টেবিল চেক
    $table_check = $conn->query("SHOW TABLES LIKE 'visitors'");
    if (!$table_check || $table_check->num_rows == 0) {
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
            KEY `visit_date` (`visit_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    
    $today = date('Y-m-d');
    
    // ⚡ আজকের ইউনিক ভিজিটর (প্রতিটি IP একবার)
    $today_stmt = $conn->prepare("SELECT COUNT(DISTINCT ip_address) AS c FROM visitors WHERE visit_date = ? AND (is_admin = 0 OR is_admin IS NULL)");
    if ($today_stmt) {
        $today_stmt->bind_param("s", $today);
        $today_stmt->execute();
        $res = $today_stmt->get_result();
        $today_count = (int)($res->fetch_assoc()['c'] ?? 0);
        $today_stmt->close();
    } else {
        $today_count = 0;
    }
    
    // ⚡ মোট ইউনিক ভিজিটর (সব তারিখ মিলিয়ে)
    $total_res = $conn->query("SELECT COUNT(DISTINCT ip_address) AS c FROM visitors WHERE (is_admin = 0 OR is_admin IS NULL)");
    $total_count = $total_res ? (int)($total_res->fetch_assoc()['c'] ?? 0) : 0;
    
    return [
        'today' => $today_count,
        'total' => $total_count
    ];
}

// ===== ভিজিটর ডাটা নাও =====
$visitor_data = getFrontendVisitorCount($conn);
$today_visitor = $visitor_data['today'] ?? 0;
$total_visitor = $visitor_data['total'] ?? 0;

// ===== সেশন এ সেভ করুন =====
$_SESSION['today_visitor'] = $today_visitor;
$_SESSION['total_visitor'] = $total_visitor;

// ===== ইউজারের ছবি ডাটাবেজ থেকে নেওয়া =====
$admin_avatar = '';
if($admin_id > 0) {
    $avatar_stmt = $conn->prepare("SELECT avatar FROM admins WHERE id = ?");
    if($avatar_stmt) {
        $avatar_stmt->bind_param("i", $admin_id);
        $avatar_stmt->execute();
        $avatar_result = $avatar_stmt->get_result();
        if($avatar_result && $avatar_result->num_rows > 0) {
            $row = $avatar_result->fetch_assoc();
            $admin_avatar = $row['avatar'] ?? '';
        }
        $avatar_stmt->close();
    }
}

// আভাতার ইউআরএল তৈরি
$avatar_url = '';
if(!empty($admin_avatar)) {
    $avatar_path = $_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/' . $admin_avatar;
    if(file_exists($avatar_path)) {
        $avatar_url = SITE_URL . '/uploads/avatars/' . $admin_avatar;
    }
}

$frontend_url = defined('SITE_URL') ? SITE_URL : '/';
?>
<style>
/* ===== TOPBAR ===== */
.tech-topbar {
    position: fixed;
    top: 0;
    left: 260px;
    right: 0;
    height: 64px;
    background: linear-gradient(90deg, #00CEE5 0%, #4B20DE 100%);
    background-attachment: fixed;
    background-size: 200% 200%;
    animation: topbarGradientShift 15s ease infinite;
    z-index: 999;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 25px;
    transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border-bottom: 1px solid rgba(255, 255, 255, 0.15);
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
}

@keyframes topbarGradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

.tech-topbar.collapsed { left: 70px; }

.topbar-left {
    display: flex;
    align-items: center;
    gap: 18px;
}

/* ===== হ্যামবার্গার বাটন ===== */
.topbar-toggle {
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: #fff;
    cursor: pointer;
    padding: 10px 12px;
    border-radius: 10px;
    transition: all 0.3s ease;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.topbar-toggle:hover {
    background: rgba(255, 255, 255, 0.25);
    border-color: rgba(255, 255, 255, 0.3);
    transform: scale(1.05);
}

.topbar-toggle .hamburger-icon {
    width: 22px;
    height: 18px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: all 0.3s ease;
}

.topbar-toggle .hamburger-icon span {
    display: block;
    height: 2.5px;
    width: 100%;
    background: #ffffff;
    border-radius: 3px;
    transition: all 0.3s ease;
}

.topbar-toggle.active .hamburger-icon span:nth-child(1) {
    transform: translateY(7.5px) rotate(45deg);
}
.topbar-toggle.active .hamburger-icon span:nth-child(2) {
    opacity: 0;
    transform: scaleX(0);
}
.topbar-toggle.active .hamburger-icon span:nth-child(3) {
    transform: translateY(-7.5px) rotate(-45deg);
}

.topbar-toggle .tooltip-text {
    position: absolute;
    bottom: -30px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(0, 0, 0, 0.85);
    color: #fff;
    font-size: 10px;
    padding: 4px 12px;
    border-radius: 6px;
    white-space: nowrap;
    opacity: 0;
    visibility: hidden;
    transition: 0.3s;
    font-weight: 500;
    pointer-events: none;
}

.topbar-toggle:hover .tooltip-text {
    opacity: 1;
    visibility: visible;
}

.topbar-title {
    color: rgba(255, 255, 255, 0.85);
    font-size: 14px;
    font-weight: 500;
    letter-spacing: 0.3px;
}

/* ===== STATS ===== */
.topbar-stats {
    display: flex;
    gap: 15px;
    align-items: center;
}

.stat-badge {
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(8px);
    padding: 6px 16px;
    border-radius: 30px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.15);
    transition: all 0.2s ease;
}
.stat-badge:hover {
    background: rgba(255, 255, 255, 0.25);
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}
.stat-badge i { color: #ffd166; font-size: 14px; }
.stat-badge strong { color: #ffd166; margin-left: 3px; font-size: 15px; }

/* ===== VISIT SITE ===== */
.visit-btn {
    background: linear-gradient(135deg, #ffd166, #ff9f4a);
    color: #1a1a2e;
    padding: 8px 22px;
    border-radius: 30px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: 0.3s;
    white-space: nowrap;
    border: none;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
    gap: 8px;
}
.visit-btn:hover { 
    background: linear-gradient(135deg, #ffe08a, #ffb347);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(255, 209, 102, 0.4);
    color: #1a1a2e;
    text-decoration: none;
}

/* ===== PROFILE ===== */
.topbar-right {
    display: flex;
    align-items: center;
    gap: 20px;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
    position: relative;
    padding: 4px 0;
}

.admin-name {
    color: rgba(255, 255, 255, 0.9);
    font-size: 14px;
    font-weight: 500;
}

.admin-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #ffd166, #ff9f4a);
    color: #1a1a2e;
    font-size: 16px;
    font-weight: 700;
    text-decoration: none;
    overflow: hidden;
    flex-shrink: 0;
    border: 2px solid rgba(255, 255, 255, 0.3);
    transition: all 0.3s ease;
}
.admin-avatar img { 
    width: 100%; 
    height: 100%; 
    object-fit: cover; 
}
.admin-profile:hover .admin-avatar {
    border-color: #ffffff;
    transform: scale(1.05);
}

.profile-dropdown {
    display: none;
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(12px);
    border-radius: 16px;
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
    min-width: 200px;
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.3);
    z-index: 1000;
    animation: dropdownFade 0.2s ease;
}

@keyframes dropdownFade {
    from {
        opacity: 0;
        transform: translateY(-10px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.admin-profile:hover .profile-dropdown,
.admin-profile.active .profile-dropdown {
    display: block;
}

.profile-dropdown .dropdown-header {
    padding: 12px 18px 8px;
    border-bottom: 1px solid rgba(0, 0, 0, 0.06);
}

.profile-dropdown .dropdown-header .dropdown-name {
    font-weight: 600;
    color: #1a1a2e;
    font-size: 14px;
}

.profile-dropdown .dropdown-header .dropdown-email {
    color: #6c757d;
    font-size: 12px;
    margin-top: 2px;
}

.profile-dropdown a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 18px;
    color: #1a1a2e;
    text-decoration: none;
    border-bottom: 1px solid rgba(0, 0, 0, 0.04);
    font-size: 13px;
    font-weight: 500;
    transition: 0.2s;
}
.profile-dropdown a:last-child { border-bottom: none; }
.profile-dropdown a i { 
    width: 18px; 
    color: #6c757d;
    font-size: 14px;
    transition: 0.2s;
}
.profile-dropdown a:hover { 
    background: rgba(0, 123, 255, 0.06); 
    color: #0077b6;
}
.profile-dropdown a:hover i { color: #0077b6; }

.profile-dropdown a.logout-link:hover {
    background: rgba(231, 76, 60, 0.08);
    color: #e74c3c;
}
.profile-dropdown a.logout-link:hover i {
    color: #e74c3c;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 992px) {
    .tech-topbar {
        left: 0 !important;
        padding: 0 15px;
        height: 60px;
    }
    .tech-topbar.collapsed { left: 0 !important; }
    
    .topbar-title { display: none; }
    .topbar-stats { gap: 8px; }
    .stat-badge { padding: 4px 12px; font-size: 11px; }
    .stat-badge span { display: none; }
    .stat-badge i { font-size: 12px; }
    .stat-badge strong { font-size: 13px; }
    .visit-btn { padding: 6px 14px; font-size: 12px; }
    .visit-btn span { display: none; }
    .admin-name { display: none; }
    .admin-avatar { width: 32px; height: 32px; font-size: 14px; }
}

@media (max-width: 576px) {
    .tech-topbar { padding: 0 10px; height: 55px; }
    .topbar-stats { gap: 5px; }
    .stat-badge { padding: 3px 8px; font-size: 10px; gap: 4px; }
    .stat-badge i { font-size: 10px; }
    .stat-badge strong { font-size: 12px; }
    .visit-btn { padding: 4px 10px; font-size: 11px; }
    .admin-avatar { width: 28px; height: 28px; font-size: 12px; border-width: 1.5px; }
    .topbar-toggle { width: 36px; height: 36px; padding: 8px 10px; }
    .topbar-toggle .hamburger-icon { width: 18px; height: 15px; }
    .topbar-right { gap: 10px; }
}
</style>

<!-- ===== TOPBAR HTML ===== -->
<header class="tech-topbar" id="techTopbar">
    <div class="topbar-left">
        <button class="topbar-toggle" id="topbarToggleBtn" onclick="toggleSidebar()" aria-label="Toggle Sidebar">
            <div class="hamburger-icon">
                <span></span>
                <span></span>
                <span></span>
            </div>
            <span class="tooltip-text">Toggle Menu</span>
        </button>
        <span class="topbar-title">
            Dashboard
        </span>
    </div>

    <div class="topbar-stats">
        <div class="stat-badge" title="Today's Unique Visitors">
            <i class="fas fa-user"></i>
            <span>Today</span>
            <strong><?php echo (int)$today_visitor; ?></strong>
        </div>
        <div class="stat-badge" title="Total Unique Visitors (All Time)">
            <i class="fas fa-users"></i>
            <span>Total</span>
            <strong><?php echo number_format((int)$total_visitor); ?></strong>
        </div>
    </div>

    <div class="topbar-right">
        <a href="<?php echo $frontend_url; ?>" target="_blank" class="visit-btn" title="Visit Frontend Site">
            <i class="fas fa-globe"></i>
            <span>Visit Site</span>
        </a>

        <div class="admin-profile" id="adminProfile">
            <span class="admin-name"><?php echo htmlspecialchars($admin_name); ?></span>
            <div class="admin-avatar">
                <?php if(!empty($avatar_url)): ?>
                    <img src="<?php echo htmlspecialchars($avatar_url); ?>" alt="Profile" 
                         onerror="this.style.display='none'; this.parentElement.textContent='<?php echo strtoupper(substr(htmlspecialchars($admin_name), 0, 1)); ?>';">
                <?php else: ?>
                    <?php echo strtoupper(substr(htmlspecialchars($admin_name), 0, 1)); ?>
                <?php endif; ?>
            </div>
            <div class="profile-dropdown">
                <div class="dropdown-header">
                    <div class="dropdown-name"><?php echo htmlspecialchars($admin_name); ?></div>
                    <div class="dropdown-email">Administrator</div>
                </div>
                <a href="/admin/profile"><i class="fas fa-user"></i> My Profile</a>
                <a href="/admin/settings"><i class="fas fa-cog"></i> Settings</a>
                <a href="/admin/logout" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>
</header>

<script>
function toggleSidebar() {
    var sidebar = document.getElementById('techSidebar');
    var topbar = document.getElementById('techTopbar');
    var mainContent = document.getElementById('adminMainContent');
    var toggleBtn = document.getElementById('topbarToggleBtn');
    
    if (!sidebar) return;
    
    var isMobile = window.innerWidth <= 992;
    
    if (isMobile) {
        sidebar.classList.toggle('show');
        
        if (toggleBtn) {
            toggleBtn.classList.toggle('active');
            var tooltip = toggleBtn.querySelector('.tooltip-text');
            if (tooltip) {
                tooltip.textContent = sidebar.classList.contains('show') ? 'Close Menu' : 'Toggle Menu';
            }
        }
        
        var overlay = document.getElementById('sidebarOverlay');
        if (overlay) {
            overlay.classList.toggle('active');
        }
        document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
        
    } else {
        sidebar.classList.toggle('collapsed');
        if (topbar) topbar.classList.toggle('collapsed');
        if (mainContent) mainContent.classList.toggle('collapsed');
        
        if (toggleBtn) {
            toggleBtn.classList.toggle('active');
            var tooltip = toggleBtn.querySelector('.tooltip-text');
            if (tooltip) {
                tooltip.textContent = sidebar.classList.contains('collapsed') ? 'Expand Menu' : 'Collapse Menu';
            }
        }
        
        window.dispatchEvent(new CustomEvent('sidebarToggle'));
    }
}

function handleResize() {
    var sidebar = document.getElementById('techSidebar');
    var topbar = document.getElementById('techTopbar');
    var toggleBtn = document.getElementById('topbarToggleBtn');
    
    if (!sidebar) return;
    
    var isMobile = window.innerWidth <= 992;
    
    if (isMobile) {
        if (sidebar.classList.contains('collapsed')) {
            sidebar.classList.remove('collapsed');
        }
        if (topbar) {
            topbar.classList.remove('collapsed');
        }
    } else {
        if (sidebar.classList.contains('show')) {
            sidebar.classList.remove('show');
        }
        var overlay = document.getElementById('sidebarOverlay');
        if (overlay) {
            overlay.classList.remove('active');
        }
        document.body.style.overflow = '';
        
        if (toggleBtn) {
            var tooltip = toggleBtn.querySelector('.tooltip-text');
            if (tooltip) {
                tooltip.textContent = sidebar.classList.contains('collapsed') ? 'Expand Menu' : 'Collapse Menu';
            }
        }
    }
    
    updateTopbarState();
}

function updateTopbarState() {
    var sidebar = document.getElementById('techSidebar');
    var topbar = document.getElementById('techTopbar');
    
    if (sidebar && topbar) {
        var isMobile = window.innerWidth <= 992;
        if (!isMobile && sidebar.classList.contains('collapsed')) {
            topbar.classList.add('collapsed');
        } else if (!isMobile) {
            topbar.classList.remove('collapsed');
        }
    }
}

document.addEventListener('click', function(e) {
    var profile = document.getElementById('adminProfile');
    var dropdown = profile ? profile.querySelector('.profile-dropdown') : null;
    
    if (profile && dropdown && !profile.contains(e.target)) {
        profile.classList.remove('active');
    }
});

document.addEventListener('DOMContentLoaded', function() {
    var profile = document.getElementById('adminProfile');
    if (profile) {
        profile.addEventListener('click', function(e) {
            if (window.innerWidth <= 992) {
                e.preventDefault();
                this.classList.toggle('active');
            }
        });
    }
    
    var toggleBtn = document.getElementById('topbarToggleBtn');
    var sidebar = document.getElementById('techSidebar');
    
    if (toggleBtn && sidebar) {
        var tooltip = toggleBtn.querySelector('.tooltip-text');
        if (tooltip) {
            if (sidebar.classList.contains('collapsed') && window.innerWidth > 992) {
                tooltip.textContent = 'Expand Menu';
            } else if (sidebar.classList.contains('show')) {
                tooltip.textContent = 'Close Menu';
            } else {
                tooltip.textContent = 'Toggle Menu';
            }
        }
    }
    
    updateTopbarState();
    
    var resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(handleResize, 150);
    });
});

window.addEventListener('sidebarToggle', updateTopbarState);
window.addEventListener('sidebarStateChange', updateTopbarState);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(updateTopbarState, 100);
    });
} else {
    setTimeout(updateTopbarState, 100);
}
</script>