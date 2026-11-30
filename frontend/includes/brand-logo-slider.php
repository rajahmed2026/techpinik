<?php
// =============================================
// BRAND LOGO SLIDER - TECH PINIK (FRONTEND)
// =============================================

// =============================================
// ===== GET DATABASE CONNECTION =====
// =============================================
if (function_exists('getDB')) {
    $conn = getDB();
} else {
    require_once __DIR__ . '/../../config/config.php';
    require_once __DIR__ . '/../../config/database.php';
    if (function_exists('getDB')) {
        $conn = getDB();
    } else {
        $conn = null;
    }
}

// =============================================
// ===== DEFINE BASE URL (AUTO-DETECT) =====
// =============================================
if (!isset($base_url) || empty($base_url)) {
    if (defined('SITE_URL')) {
        $base_url = rtrim(SITE_URL, '/');
    } else {
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
        $base_url = $protocol . ($_SERVER['HTTP_HOST'] ?? 'v2.techpinik.com');
    }
}
// SITE_URL constant নিশ্চিত করুন (trailing slash সহ)
if (!defined('SITE_URL')) {
    define('SITE_URL', $base_url . '/');
}

// =============================================
// ===== HELPER: BRAND LOGO URL =====
// =============================================
if (!function_exists('brandLogoSrc')) {
    function brandLogoSrc($logo, $base) {
        if (empty($logo)) return '';
        // Full URL হলে সোজা return
        if (preg_match('/^https?:\/\//i', $logo)) return $logo;
        // baki sob khetre base + / + logo (leading slash baad)
        return rtrim($base, '/') . '/' . ltrim($logo, '/');
    }
}

// =============================================
// ===== FETCH BRANDS =====
// =============================================
$brands = [];
if ($conn) {
    $brand_query = "SELECT * FROM brands WHERE status = 'active' ORDER BY order_position ASC, name ASC";
    $brand_result = $conn->query($brand_query);
    if ($brand_result && $brand_result->num_rows > 0) {
        while ($row = $brand_result->fetch_assoc()) {
            // প্রতিটি ব্র্যান্ডের জন্য সঠিক logo URL তৈরি করে রাখি
            $row['logo_url'] = brandLogoSrc($row['logo'] ?? '', $base_url);
            $brands[] = $row;
        }
    }
}

// =============================================
// ===== BRAND COLORS =====
// =============================================
$brand_colors = [
    '#ff6b6b', '#4ecdc4', '#45b7d1', '#f9ca24', '#ff7979',
    '#7ed6df', '#e056fd', '#ffbe76', '#6ab04c', '#f0932b',
    '#eb4d4b', '#22a6b3', '#e1b12c', '#c44569', '#218c74',
    '#cd6133', '#b33939', '#227093', '#2c3e50', '#d1ccc0'
];
?>

<?php if (count($brands) > 0): ?>
<style>
.brand-slider-section {
    width: 100%;
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
    padding: 15px 0;
    margin: 10px 0;
    border-top: 1px solid #eef2f6;
    border-bottom: 1px solid #eef2f6;
}

.brand-slider-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
}

.brand-slider-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    flex-wrap: wrap;
    gap: 10px;
}

.brand-slider-title {
    font-size: 16px;
    font-weight: 700;
    color: #1f0554;
    display: flex;
    align-items: center;
    gap: 8px;
}

.brand-slider-title i {
    color: #ffc107;
    font-size: 12px;
}

.brand-view-all {
    background: transparent;
    color: #1f0554;
    border: 1px solid #1f0554;
    padding: 4px 12px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}

.brand-view-all:hover {
    background: #1f0554;
    color: #fff;
    transform: translateY(-2px);
}

.brand-slider-wrapper {
    overflow: hidden;
    position: relative;
    width: 100%;
}

.brand-slider-track {
    display: flex;
    width: max-content;
    animation: brandAutoScroll 30s linear infinite;
}

.brand-slider-track:hover {
    animation-play-state: paused;
}

@keyframes brandAutoScroll {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}

.brand-slider-items {
    display: flex;
    gap: 20px;
    align-items: center;
}

.brand-slider-item {
    flex-shrink: 0;
    width: 100px;
    min-width: 100px;
    min-height: 40px;
    background: #ffffff;
    border-radius: 10px;
    padding: 10px 8px;
    text-align: center;
    text-decoration: none;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid #eef2f6;
    border-top: 3px solid;
    border-top-color: var(--brand-color, #ff6b6b);
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 1px 4px rgba(0,0,0,0.04);
}

.brand-slider-item:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    border-color: #ffc107;
}

.brand-slider-item:hover .brand-hover-info {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.brand-logo-wrapper {
    width: 60px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.brand-logo-img {
    max-width: 60px;
    max-height: 45px;
    object-fit: contain;
    transition: all 0.3s ease;
    display: block;
}

.brand-slider-item:hover .brand-logo-img {
    transform: scale(1.05);
}

.brand-logo-fallback {
    font-size: 28px;
    color: #ccc;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
}

.brand-hover-info {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(135deg, #1f0554, #2a0a7a);
    color: #fff;
    padding: 6px 5px;
    text-align: center;
    font-size: 10px;
    font-weight: 600;
    transform: translateY(100%);
    transition: all 0.3s ease;
    opacity: 0;
    visibility: hidden;
    border-radius: 0 0 10px 10px;
}

.brand-hover-info span {
    display: block;
    margin-bottom: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    font-size: 9px;
}

.brand-hover-info small {
    font-size: 8px;
    opacity: 0.8;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 1200px) {
    .brand-slider-container { padding: 0 30px; }
    .brand-slider-item { width: 90px; min-width: 90px; padding: 8px 6px; }
    .brand-logo-wrapper { width: 50px; height: 45px; }
    .brand-logo-img { max-width: 50px; max-height: 40px; }
}

@media (max-width: 992px) {
    .brand-slider-container { padding: 0 20px; }
    .brand-slider-item { width: 85px; min-width: 85px; padding: 8px 5px; }
    .brand-logo-wrapper { width: 45px; height: 40px; }
    .brand-logo-img { max-width: 45px; max-height: 35px; }
    .brand-slider-items { gap: 12px; }
}

@media (max-width: 768px) {
    .brand-slider-section { padding: 12px 0; }
    .brand-slider-container { padding: 0 15px; }
    .brand-slider-header { flex-direction: row; justify-content: space-between; align-items: center; gap: 10px; }
    .brand-slider-title { font-size: 13px; gap: 5px; white-space: nowrap; }
    .brand-slider-title i { font-size: 10px; }
    .brand-view-all { padding: 3px 10px; font-size: 10px; white-space: nowrap; }
    .brand-slider-item { width: 75px; min-width: 75px; padding: 6px 4px; border-radius: 8px; border-top-width: 2px; min-height: 60px; }
    .brand-logo-wrapper { width: 40px; height: 35px; }
    .brand-logo-img { max-width: 40px; max-height: 32px; }
    .brand-logo-fallback { font-size: 20px; }
    .brand-slider-items { gap: 10px; }
}

@media (max-width: 576px) {
    .brand-slider-container { padding: 0 12px; }
    .brand-slider-title { font-size: 11px; white-space: nowrap; }
    .brand-slider-title i { font-size: 9px; }
    .brand-view-all { padding: 3px 8px; font-size: 9px; white-space: nowrap; }
    .brand-view-all i { font-size: 8px; }
    .brand-slider-item { width: 65px; min-width: 65px; padding: 5px 3px; border-radius: 6px; border-top-width: 2px; min-height: 50px; }
    .brand-logo-wrapper { width: 35px; height: 30px; }
    .brand-logo-img { max-width: 35px; max-height: 28px; }
    .brand-logo-fallback { font-size: 16px; }
    .brand-slider-items { gap: 8px; }
    .brand-hover-info { padding: 4px 3px; }
    .brand-hover-info span { font-size: 8px; }
    .brand-hover-info small { font-size: 7px; }
}

@media (max-width: 480px) {
    .brand-slider-item { width: 60px; min-width: 60px; }
    .brand-logo-wrapper { width: 32px; height: 28px; }
    .brand-logo-img { max-width: 32px; max-height: 25px; }
    .brand-slider-title { font-size: 10px; }
    .brand-view-all { font-size: 8px; padding: 2px 6px; }
}
</style>

<div class="brand-slider-section">
    <div class="brand-slider-container">
        <div class="brand-slider-header">
            <h3 class="brand-slider-title">
                <i class="fas fa-star-of-life"></i> Our Trusted Brands
                <i class="fas fa-star-of-life"></i>
            </h3>
            <a href="<?php echo htmlspecialchars($base_url); ?>/brands" class="brand-view-all">
                View All Brands <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <div class="brand-slider-wrapper">
            <div class="brand-slider-track" id="brandSliderTrack">
                <!-- First set of brands -->
                <div class="brand-slider-items">
                    <?php 
                    $color_index = 0; 
                    foreach($brands as $brand): 
                        $color = $brand_colors[$color_index % count($brand_colors)];
                    ?>
                        <a href="<?php echo htmlspecialchars($base_url); ?>/shop?brand=<?php echo urlencode($brand['slug']); ?>" 
                           class="brand-slider-item" 
                           style="--brand-color: <?php echo $color; ?>;">
                            <div class="brand-logo-wrapper">
                                <?php if(!empty($brand['logo_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($brand['logo_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($brand['name']); ?>" 
                                         class="brand-logo-img"
                                         loading="lazy"
                                         onerror="this.onerror=null; this.style.display='none'; var fb=this.parentElement.querySelector('.brand-logo-fallback'); if(fb) fb.style.display='flex';">
                                    <div class="brand-logo-fallback" style="display:none;">
                                        <i class="fas fa-building"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="brand-logo-fallback" style="display:flex;">
                                        <i class="fas fa-building"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="brand-hover-info">
                                <span><?php echo htmlspecialchars($brand['name']); ?></span>
                                <small>Shop Now <i class="fas fa-arrow-right"></i></small>
                            </div>
                        </a>
                    <?php $color_index++; endforeach; ?>
                </div>
                <!-- Duplicate for seamless loop -->
                <div class="brand-slider-items">
                    <?php 
                    $color_index = 0; 
                    foreach($brands as $brand): 
                        $color = $brand_colors[$color_index % count($brand_colors)];
                    ?>
                        <a href="<?php echo htmlspecialchars($base_url); ?>/shop?brand=<?php echo urlencode($brand['slug']); ?>" 
                           class="brand-slider-item" 
                           style="--brand-color: <?php echo $color; ?>;">
                            <div class="brand-logo-wrapper">
                                <?php if(!empty($brand['logo_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($brand['logo_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($brand['name']); ?>" 
                                         class="brand-logo-img"
                                         loading="lazy"
                                         onerror="this.onerror=null; this.style.display='none'; var fb=this.parentElement.querySelector('.brand-logo-fallback'); if(fb) fb.style.display='flex';">
                                    <div class="brand-logo-fallback" style="display:none;">
                                        <i class="fas fa-building"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="brand-logo-fallback" style="display:flex;">
                                        <i class="fas fa-building"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="brand-hover-info">
                                <span><?php echo htmlspecialchars($brand['name']); ?></span>
                                <small>Shop Now <i class="fas fa-arrow-right"></i></small>
                            </div>
                        </a>
                    <?php $color_index++; endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>