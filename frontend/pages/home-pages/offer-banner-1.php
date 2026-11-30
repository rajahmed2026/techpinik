<?php
// =============================================
// home-pages/offer-banner-1.php
// Offer Banner #1 - Dynamic from DB
// =============================================

if (!isset($base_url)) {
    $base_url = defined('SITE_URL') ? rtrim(SITE_URL, '/') : '';
}

// Ensure DB connection
if (!isset($conn) || !$conn) {
    if (function_exists('getDB')) {
        $conn = getDB();
    }
}

// Fetch active offer-1 banner
$offer1 = null;
if (isset($conn) && $conn) {
    $q = $conn->query("SELECT * FROM banners WHERE position = 'offer-1' AND status = 'active' ORDER BY order_position ASC, id DESC LIMIT 1");
    if ($q && $q->num_rows > 0) {
        $offer1 = $q->fetch_assoc();
    }
}

// If no banner, don't show anything
if (!$offer1) {
    return;
}

$offer1_img = !empty($offer1['image']) 
    ? $base_url . '/' . ltrim($offer1['image'], '/') 
    : '';

$offer1_link = !empty($offer1['button_link']) 
    ? $offer1['button_link'] 
    : '/combo';

// If external link, use as-is. If internal, prefix with base_url
if (strpos($offer1_link, 'http') !== 0 && strpos($offer1_link, '/') === 0) {
    $offer1_link = $base_url . $offer1_link;
}
?>

<!-- ============================================================ -->
<!-- ===== OFFER BANNER 1 STYLES ===== -->
<!-- ============================================================ -->
<style>
    .slim-offer-section {
        padding: 15px 0;
        background: #ffffff;
    }
    .slim-offer-section .container-main {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 30px;
        width: 100%;
    }
    .slim-offer-banner {
        position: relative;
        width: 100%;
        min-height: 160px;
        border-radius: 14px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        background: #f8f9fa;
        cursor: pointer;
        transition: transform 0.25s ease;
    }
    .slim-offer-banner:hover { transform: translateY(-2px); }
    .slim-offer-banner .offer-banner-img {
        position: absolute;
        top: 0; left: 0;
        width: 100%; height: 100%;
        object-fit: cover;
        object-position: center;
        display: block;
        z-index: 1;
    }
    
    @media (max-width: 1200px) {
        .slim-offer-section .container-main { padding: 0 20px; }
        .slim-offer-banner { min-height: 140px; }
    }
    @media (max-width: 992px) {
        .slim-offer-section .container-main { padding: 0 15px; }
        .slim-offer-banner { min-height: 120px; }
    }
    @media (max-width: 768px) {
        .slim-offer-section .container-main { padding: 0 12px; }
        .slim-offer-banner { min-height: 100px; border-radius: 10px; }
    }
    @media (max-width: 576px) {
        .slim-offer-section .container-main { padding: 0 10px; }
        .slim-offer-banner { min-height: 85px; border-radius: 8px; }
    }
    @media (max-width: 400px) {
        .slim-offer-section .container-main { padding: 0 8px; }
        .slim-offer-banner { min-height: 70px; }
    }
</style>

<!-- ============================================================ -->
<!-- ===== OFFER BANNER 1 ===== -->
<!-- ============================================================ -->
<div class="slim-offer-section">
    <div class="container-main">
        <div class="slim-offer-banner" onclick="window.location.href='<?php echo htmlspecialchars($offer1_link); ?>'">
            <?php if ($offer1_img): ?>
            <img src="<?php echo htmlspecialchars($offer1_img); ?>" 
                 alt="<?php echo htmlspecialchars($offer1['title'] ?? 'Offer Banner'); ?>" 
                 class="offer-banner-img" 
                 onerror="this.style.display='none'; this.parentElement.style.background='#6c5ce7';">
            <?php endif; ?>
        </div>
    </div>
</div>