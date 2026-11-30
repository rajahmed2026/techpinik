<?php
// =============================================
// FRONTEND SLIDER - Container Width with Gaps
// Mobile Responsive — Circular Indicators Centered
// Caption Higher on Mobile
// =============================================

// ===== DATABASE CONNECTION =====
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

$conn = getDB();

// ===== SITE_URL ডিফাইন =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}

// ===== রুট URL =====
$base_url = rtrim(SITE_URL, '/');

// ===== FETCH SLIDERS FROM banners TABLE =====
$slider_banners = [];

$table_check = $conn->query("SHOW TABLES LIKE 'banners'");
if ($table_check && $table_check->num_rows > 0) {
    $col_check = $conn->query("SHOW COLUMNS FROM banners LIKE 'position'");
    if ($col_check && $col_check->num_rows > 0) {
        $banner_query = $conn->query("SELECT * FROM banners WHERE status = 'active' AND position = 'slider' ORDER BY order_position ASC, id ASC");
    } else {
        $banner_query = $conn->query("SELECT * FROM banners WHERE status = 'active' ORDER BY order_position ASC, id ASC");
    }
    
    if ($banner_query && $banner_query->num_rows > 0) {
        while ($row = $banner_query->fetch_assoc()) {
            $slider_banners[] = $row;
        }
    }
}

$has_banners = !empty($slider_banners);

// =============================================
// ===== FUNCTION: ইমেজ URL =====
// =============================================
if (!function_exists('getImageUrl')) {
    function getImageUrl($image_path) {
        global $base_url;
        if (empty($image_path)) {
            return $base_url . '/assets/images/no-image.png';
        }
        if (preg_match('/^https?:\/\//', $image_path)) {
            return $image_path;
        }
        $clean_path = ltrim($image_path, '/');
        return $base_url . '/' . $clean_path;
    }
}

// =============================================
// ===== FUNCTION: BUILD LINK =====
// =============================================
if (!function_exists('buildBannerLink')) {
    function buildBannerLink($button_link) {
        global $base_url;
        if (empty($button_link)) {
            return $base_url . '/shop';
        }
        if (preg_match('/^https?:\/\//', $button_link)) {
            return $button_link;
        }
        if (strpos($button_link, '/') === 0) {
            return $base_url . $button_link;
        }
        return $base_url . '/' . ltrim($button_link, '/');
    }
}
?>

<?php if ($has_banners): ?>
<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<div class="hero-wrapper">
    <div class="hero-container">
        <div class="hero-slider-full">
            <div id="mainSlider" class="carousel slide" data-bs-ride="carousel" data-bs-interval="4000">
                
                <!-- Slider Images -->
                <div class="carousel-inner">
                    <?php foreach ($slider_banners as $index => $banner): 
                        $img_src = getImageUrl($banner['image'] ?? '');
                        $title = htmlspecialchars($banner['title'] ?? '');
                        $subtitle = htmlspecialchars($banner['subtitle'] ?? '');
                        $link = buildBannerLink($banner['button_link'] ?? '');
                        $button_text = htmlspecialchars($banner['button_text'] ?? 'Shop Now');
                    ?>
                    <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                        <img src="<?php echo $img_src; ?>" 
                             class="d-block w-100 slider-img" 
                             alt="<?php echo $title ?: 'Slider Image'; ?>" 
                             onerror="this.src='<?php echo $base_url; ?>/assets/images/no-image.png'">
                        
                        <!-- ক্যাপশন ও বাটন -->
                        <div class="carousel-caption-custom">
                            <?php if ($title): ?>
                                <h2><?php echo $title; ?></h2>
                            <?php endif; ?>
                            <?php if ($subtitle): ?>
                                <p><?php echo $subtitle; ?></p>
                            <?php endif; ?>
                            <a href="<?php echo $link; ?>" class="slider-btn">
                                <span><?php echo $button_text; ?></span>
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Indicators/Dots — মাঝখানে, সার্কেল -->
                <?php if (count($slider_banners) > 1): ?>
                <div class="carousel-indicators">
                    <?php foreach ($slider_banners as $index => $banner): ?>
                    <button type="button" 
                            data-bs-target="#mainSlider" 
                            data-bs-slide-to="<?php echo $index; ?>" 
                            class="<?php echo $index === 0 ? 'active' : ''; ?>" 
                            aria-label="Slide <?php echo $index + 1; ?>"></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <!-- Navigation Arrows -->
                <?php if (count($slider_banners) > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#mainSlider" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#mainSlider" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Font Awesome for Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
/* ================================================================ */
/* ========== HERO SECTION - বডির সাথে সামঞ্জস্যপূর্ণ ========== */
/* ================================================================ */
.hero-wrapper {
    background: #ffffff;
    padding: 20px 0 15px;
    width: 100%;
    margin: 0;
}

.hero-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 30px;
    width: 100%;
}

.hero-slider-full {
    width: 100%;
    overflow: hidden;
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
    position: relative;
}

/* ================================================================ */
/* ========== SLIDER ========== */
/* ================================================================ */
.carousel {
    position: relative;
    width: 100%;
}

.carousel-inner {
    position: relative;
    width: 100%;
    overflow: hidden;
    aspect-ratio: 1400 / 360;
    height: auto;
    background: #f8f9fa;
    border-radius: 12px;
}

.carousel-item {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    transform: translateX(100%);
    transition: transform 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    z-index: 1;
    will-change: transform;
}

.carousel-item.active {
    transform: translateX(0);
    z-index: 10;
}

.carousel-item.carousel-item-next:not(.carousel-item-start) {
    transform: translateX(100%);
}

.carousel-item.carousel-item-prev:not(.carousel-item-end) {
    transform: translateX(-100%);
}

.carousel-item.active.carousel-item-start {
    transform: translateX(-100%);
}

.carousel-item.active.carousel-item-end {
    transform: translateX(100%);
}

.carousel-item-next,
.carousel-item-prev,
.carousel-item.active {
    display: block;
}

.carousel-item img,
.slider-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    display: block;
    border-radius: 12px;
}

/* ===== ক্যাপশন (ডেস্কটপ) ===== */
.carousel-caption-custom {
    position: absolute;
    bottom: 14%;
    left: 50%;
    transform: translateX(-50%);
    z-index: 20;
    text-align: center;
    width: 85%;
    max-width: 700px;
    padding: 0;
}

.carousel-caption-custom h2 {
    font-size: clamp(16px, 2.5vw, 36px);
    font-weight: 800;
    color: #ffffff;
    margin-bottom: 8px;
    text-shadow: 0 4px 20px rgba(0, 0, 0, 0.5);
    letter-spacing: -0.5px;
    line-height: 1.2;
}

.carousel-caption-custom p {
    font-size: clamp(11px, 1.2vw, 16px);
    color: rgba(255, 255, 255, 0.95);
    margin-bottom: 12px;
    text-shadow: 0 2px 12px rgba(0, 0, 0, 0.4);
    font-weight: 400;
    line-height: 1.4;
}

/* ===== স্লাইডার বাটন ===== */
.slider-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: linear-gradient(135deg, #ffc107, #f59e0b);
    color: #1f0554;
    padding: 6px 18px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    font-size: clamp(9px, 0.9vw, 12px);
    transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    box-shadow: 0 4px 20px rgba(255, 193, 7, 0.25);
    border: none;
    cursor: pointer;
    letter-spacing: 0.3px;
    position: relative;
    overflow: hidden;
    white-space: nowrap;
}

.slider-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
}

.slider-btn:hover::before {
    left: 100%;
}

.slider-btn:hover {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    transform: translateY(-2px) scale(1.02);
    color: #1f0554;
    box-shadow: 0 6px 25px rgba(255, 193, 7, 0.35);
    text-decoration: none;
}

.slider-btn:active {
    transform: scale(0.95);
}

.slider-btn i {
    font-size: 0.85em;
    transition: transform 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
}

.slider-btn:hover i {
    transform: translateX(4px);
}

/* ================================================================ */
/* ===== INDICATORS — সার্কেল ডট, মাঝখানে ===== */
/* ================================================================ */
.carousel-indicators {
    position: absolute;
    bottom: 15px;
    left: 0;
    right: 0;
    margin: 0 auto;
    padding: 0;
    z-index: 15;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    width: 100%;
}

.carousel-indicators button,
.carousel-indicators [data-bs-target] {
    width: 14px !important;
    height: 14px !important;
    min-width: 14px !important;
    max-width: 14px !important;
    min-height: 14px !important;
    max-height: 14px !important;
    border-radius: 50% !important;
    -webkit-border-radius: 50% !important;
    -moz-border-radius: 50% !important;
    background-color: #ffffff !important;
    background-clip: padding-box;
    border: none !important;
    outline: none !important;
    transition: background-color 0.3s ease;
    cursor: pointer;
    padding: 0 !important;
    margin: 0 !important;
    box-shadow: none !important;
    opacity: 1 !important;
    box-sizing: border-box !important;
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    text-indent: 0;
    flex-shrink: 0;
}

.carousel-indicators button.active,
.carousel-indicators button[aria-current="true"],
.carousel-indicators .active {
    background-color: #e67e22 !important;
    border-radius: 50% !important;
    -webkit-border-radius: 50% !important;
    box-shadow: none !important;
    border: none !important;
}

.carousel-indicators button:hover {
    background-color: #f5a623 !important;
    transform: none !important;
}

/* ===== অ্যারো ===== */
.carousel-control-prev,
.carousel-control-next {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 40px;
    height: 40px;
    background: rgba(255, 255, 255, 0.18);
    backdrop-filter: blur(8px);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 15;
    border: 1px solid rgba(255, 255, 255, 0.15);
    transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    opacity: 0.7;
}

.carousel-control-prev:hover,
.carousel-control-next:hover {
    background: rgba(255, 255, 255, 0.35);
    opacity: 1;
    transform: translateY(-50%) scale(1.08);
    backdrop-filter: blur(12px);
}

.carousel-control-prev { left: 15px; }
.carousel-control-next { right: 15px; }

.carousel-control-prev-icon,
.carousel-control-next-icon {
    filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.25));
}

/* ================================================================ */
/* ===== RESPONSIVE ===== */
/* ================================================================ */

/* Tablet (1200px) */
@media (max-width: 1200px) {
    .hero-container { padding: 0 20px; }
}

/* Tablet (992px) */
@media (max-width: 992px) {
    .hero-container { padding: 0 15px; }
    .hero-slider-full { border-radius: 10px; }
    .carousel-inner { 
        border-radius: 10px; 
        aspect-ratio: 1400 / 380; 
    }
    .carousel-item img, .slider-img { border-radius: 10px; }
    
    .carousel-caption-custom {
        bottom: 18%;
        width: 88%;
    }
    .carousel-caption-custom h2 {
        font-size: clamp(15px, 3vw, 26px);
    }
    .carousel-caption-custom p {
        font-size: clamp(10px, 1.8vw, 14px);
    }
    
    .carousel-indicators {
        bottom: 12px;
        gap: 9px;
    }
}

/* Mobile Landscape / Small Tablet (768px) */
@media (max-width: 768px) {
    .hero-wrapper { padding: 15px 0 10px; }
    .hero-container { padding: 0 12px; }
    .hero-slider-full { border-radius: 10px; }
    .carousel-inner { 
        border-radius: 10px; 
        aspect-ratio: 1400 / 420; 
    }
    .carousel-item img, .slider-img { border-radius: 10px; }
    
    /* ⭐ Shop Now বাটন উপরে তোলা */
    .carousel-caption-custom {
        bottom: 26%;
        width: 90%;
    }
    
    .carousel-caption-custom h2 {
        font-size: clamp(14px, 4vw, 20px);
        margin-bottom: 4px;
    }
    
    .carousel-caption-custom p {
        font-size: clamp(10px, 2.2vw, 12px);
        margin-bottom: 8px;
    }
    
    .slider-btn {
        padding: 5px 14px;
        font-size: clamp(9px, 1.8vw, 11px);
        gap: 5px;
    }
    
    .carousel-indicators {
        bottom: 10px;
        gap: 8px;
    }
    .carousel-indicators button,
    .carousel-indicators [data-bs-target] {
        width: 10px !important;
        height: 10px !important;
        min-width: 10px !important;
        max-width: 10px !important;
        min-height: 10px !important;
        max-height: 10px !important;
    }
    
    .carousel-control-prev,
    .carousel-control-next { 
        width: 32px; 
        height: 32px; 
    }
    .carousel-control-prev { left: 10px; }
    .carousel-control-next { right: 10px; }
}

/* Small Mobile (576px) */
@media (max-width: 576px) {
    .hero-wrapper { padding: 12px 0 8px; }
    .hero-container { padding: 0 10px; }
    .hero-slider-full { border-radius: 8px; }
    .carousel-inner { 
        border-radius: 8px; 
        aspect-ratio: 1400 / 450; 
    }
    .carousel-item img, .slider-img { border-radius: 8px; }
    
    /* ⭐ Shop Now বাটন আরও উপরে */
    .carousel-caption-custom {
        bottom: 30%;
        width: 92%;
    }
    
    .carousel-caption-custom h2 {
        font-size: clamp(12px, 4.5vw, 16px);
        margin-bottom: 3px;
        text-shadow: 0 2px 12px rgba(0, 0, 0, 0.7);
    }
    
    .carousel-caption-custom p {
        font-size: clamp(9px, 2.5vw, 11px);
        margin-bottom: 5px;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.6);
    }
    
    .slider-btn {
        padding: 4px 12px;
        font-size: clamp(8px, 2vw, 10px);
        gap: 4px;
    }
    
    .slider-btn i {
        font-size: 8px;
    }
    
    .carousel-indicators {
        bottom: 8px;
        gap: 7px;
    }
    .carousel-indicators button,
    .carousel-indicators [data-bs-target] {
        width: 9px !important;
        height: 9px !important;
        min-width: 9px !important;
        max-width: 9px !important;
        min-height: 9px !important;
        max-height: 9px !important;
    }
    
    .carousel-control-prev,
    .carousel-control-next { 
        width: 28px; 
        height: 28px; 
    }
    .carousel-control-prev { left: 8px; }
    .carousel-control-next { right: 8px; }
}

/* Tiny Mobile (400px) */
@media (max-width: 400px) {
    .hero-container { padding: 0 8px; }
    .hero-slider-full { border-radius: 6px; }
    .carousel-inner { 
        border-radius: 6px; 
        aspect-ratio: 1400 / 480; 
    }
    .carousel-item img, .slider-img { border-radius: 6px; }
    
    /* ⭐ Shop Now বাটন আরও উপরে */
    .carousel-caption-custom {
        bottom: 18%;
    }
    
    .carousel-caption-custom h2 {
        font-size: 13px;
        margin-bottom: 2px;
    }
    
    .carousel-caption-custom p {
        font-size: 9px;
        margin-bottom: 4px;
    }
    
    .slider-btn {
        padding: 3px 10px;
        font-size: 8px;
    }
    
    .carousel-indicators {
        bottom: 6px;
        gap: 6px;
    }
    .carousel-indicators button,
    .carousel-indicators [data-bs-target] {
        width: 8px !important;
        height: 8px !important;
        min-width: 8px !important;
        max-width: 8px !important;
        min-height: 8px !important;
        max-height: 8px !important;
    }
    
    .carousel-control-prev,
    .carousel-control-next { 
        width: 24px; 
        height: 24px; 
    }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const carousel = document.getElementById('mainSlider');
    if (!carousel) return;
    
    carousel.addEventListener('slide.bs.carousel', function(e) {
        const items = carousel.querySelectorAll('.carousel-item');
        items.forEach(item => {
            if (!item.classList.contains('active')) {
                item.style.transform = 'translateX(100%)';
            }
        });
    });
    
    carousel.addEventListener('slid.bs.carousel', function() {
        const items = carousel.querySelectorAll('.carousel-item');
        const active = carousel.querySelector('.carousel-item.active');
        items.forEach(item => {
            if (item === active) {
                item.style.transform = 'translateX(0)';
            } else {
                item.style.transform = 'translateX(100%)';
            }
        });
    });
});
</script>

<?php else: ?>
<div style="display:none;"></div>
<?php endif; ?>