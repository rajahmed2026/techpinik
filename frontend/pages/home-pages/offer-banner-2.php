<?php
// =============================================
// home-pages/offer-banner-2.php
// Offer Banner #2 - Dynamic from DB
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

// Fetch active offer-2 banner
$offer2 = null;
if (isset($conn) && $conn) {
    $q = $conn->query("SELECT * FROM banners WHERE position = 'offer-2' AND status = 'active' ORDER BY order_position ASC, id DESC LIMIT 1");
    if ($q && $q->num_rows > 0) {
        $offer2 = $q->fetch_assoc();
    }
}

// If no banner, don't show anything
if (!$offer2) {
    return;
}

$offer2_img = !empty($offer2['image']) 
    ? $base_url . '/' . ltrim($offer2['image'], '/') 
    : '';

$offer2_link = !empty($offer2['button_link']) 
    ? $offer2['button_link'] 
    : '/shop';

if (strpos($offer2_link, 'http') !== 0 && strpos($offer2_link, '/') === 0) {
    $offer2_link = $base_url . $offer2_link;
}
?>

<!-- ============================================================ -->
<!-- ===== OFFER BANNER 2 STYLES ===== -->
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
<!-- ===== OFFER BANNER 2 ===== -->
<!-- ============================================================ -->
<div class="slim-offer-section">
    <div class="container-main">
        <div class="slim-offer-banner" onclick="window.location.href='<?php echo htmlspecialchars($offer2_link); ?>'">
            <?php if ($offer2_img): ?>
            <img src="<?php echo htmlspecialchars($offer2_img); ?>" 
                 alt="<?php echo htmlspecialchars($offer2['title'] ?? 'Offer Banner'); ?>" 
                 class="offer-banner-img" 
                 onerror="this.style.display='none'; this.parentElement.style.background='#0d6efd';">
            <?php endif; ?>
        </div>
    </div>
</div>