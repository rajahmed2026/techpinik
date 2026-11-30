<?php
// ============================================================
// FEATURES - Reusable Component (Original Design)
// Usage: include from any page
// ============================================================

// ===== ENSURE SITE_URL =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$ft_base_url = rtrim(SITE_URL, '/');

// ===== UNIQUE ID =====
$ft_section_id = 'features-' . uniqid();
?>

<!-- ============================================================ -->
<!-- ===== FEATURES ===== -->
<!-- ============================================================ -->
<div class="features-section" data-ft-id="<?php echo $ft_section_id; ?>">
    <div class="container-main">
        <div class="features-box">
            <div class="feature-item">
                <i class="fas fa-truck-fast feature-icon"></i>
                <div class="feature-text">
                    <div class="feature-title">Fast Delivery</div>
                    <div class="feature-desc">For all orders</div>
                </div>
            </div>
            <div class="feature-divider"></div>
            <div class="feature-item">
                <i class="fas fa-rotate-left feature-icon"></i>
                <div class="feature-text">
                    <div class="feature-title">Return Policy</div>
                    <div class="feature-desc">If goods have problems</div>
                </div>
            </div>
            <div class="feature-divider"></div>
            <div class="feature-item">
                <i class="fas fa-lock feature-icon"></i>
                <div class="feature-text">
                    <div class="feature-title">Secure Payment</div>
                    <div class="feature-desc">100% secure payment</div>
                </div>
            </div>
            <div class="feature-divider"></div>
            <div class="feature-item">
                <i class="fas fa-headset feature-icon"></i>
                <div class="feature-text">
                    <div class="feature-title">24/7 Support</div>
                    <div class="feature-desc">Dedicated support</div>
                </div>
            </div>
            <div class="feature-divider"></div>
            <div class="feature-item">
                <i class="fas fa-gift feature-icon"></i>
                <div class="feature-text">
                    <div class="feature-title">Gift Service</div>
                    <div class="feature-desc">Support gift service</div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* ============================================================ */
/* ===== FEATURES - ORIGINAL DESIGN ===== */
/* ============================================================ */
.features-section {
    width: 100%;
    padding: 30px 0;
    background: #ffffff;
    overflow: hidden;
}

.features-section .container-main {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 30px;
    width: 100%;
}

.features-section .features-box {
    background: #f8f9fa;
    border-radius: 16px;
    border: 1px solid #e8ecf1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 25px;
    flex-wrap: wrap;
}

.features-section .feature-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    flex: 1;
    min-width: 140px;
}

.features-section .feature-icon {
    font-size: 24px;
    color: #0d6efd;
    width: 40px;
    text-align: center;
    flex-shrink: 0;
    transition: transform 0.3s ease;
}

.features-section .feature-item:hover .feature-icon {
    transform: scale(1.15);
}

.features-section .feature-text {
    flex: 1;
    min-width: 0;
}

.features-section .feature-title {
    font-size: 14px;
    font-weight: 700;
    color: #1a1a2e;
    margin-bottom: 2px;
    line-height: 1.3;
}

.features-section .feature-desc {
    font-size: 12px;
    color: #6c757d;
    line-height: 1.3;
}

.features-section .feature-divider {
    width: 1px;
    height: 40px;
    background: #e8ecf1;
    flex-shrink: 0;
}

/* ============================================================ */
/* ===== RESPONSIVE ===== */
/* ============================================================ */
@media (max-width: 1200px) {
    .features-section .container-main { padding: 0 20px; }
    .features-section .feature-icon { font-size: 22px; width: 36px; }
    .features-section .feature-title { font-size: 13px; }
    .features-section .feature-desc { font-size: 11px; }
}

@media (max-width: 992px) {
    .features-section .container-main { padding: 0 15px; }
    .features-section .features-box { padding: 8px 18px; }
    .features-section .feature-item { padding: 8px 8px; gap: 10px; min-width: 120px; }
    .features-section .feature-icon { font-size: 20px; width: 32px; }
    .features-section .feature-title { font-size: 12px; }
    .features-section .feature-desc { font-size: 10px; }
}

@media (max-width: 768px) {
    .features-section { padding: 20px 0; }
    .features-section .container-main { padding: 0 12px; }

    .features-section .features-box {
        flex-direction: column;
        align-items: stretch;
        padding: 15px 20px;
        gap: 5px;
    }

    .features-section .feature-item {
        flex: 1;
        min-width: auto;
        padding: 10px 8px;
        gap: 14px;
    }

    .features-section .feature-divider {
        width: 100%;
        height: 1px;
    }

    .features-section .feature-icon {
        font-size: 22px;
        width: 34px;
    }

    .features-section .feature-title { font-size: 13px; }
    .features-section .feature-desc { font-size: 11px; }
}

@media (max-width: 480px) {
    .features-section { padding: 15px 0; }
    .features-section .container-main { padding: 0 10px; }
    .features-section .features-box { padding: 12px 15px; border-radius: 12px; }

    .features-section .feature-item {
        padding: 8px 6px;
        gap: 12px;
    }

    .features-section .feature-icon {
        font-size: 20px;
        width: 30px;
    }

    .features-section .feature-title { font-size: 12.5px; }
    .features-section .feature-desc { font-size: 10.5px; }
}
</style>