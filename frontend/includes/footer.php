<?php
// =============================================
// FOOTER INCLUDE - TechPinik (Fully Dynamic)
// =============================================
// $base_url is expected to be defined in the parent page
// If not defined, fallback to SITE_URL
if (!isset($base_url) || empty($base_url)) {
    if (defined('SITE_URL')) {
        $base_url = rtrim(SITE_URL, '/');
    } else {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
        $base_url = $protocol . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
}
?>

<!-- Font Awesome 6 -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

<style>
    /* ----- reset ----- */
    .site-footer *,
    .mobile-bottom-menu *,
    .scroll-to-top,
    .social-float-group * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    /* ----- FOOTER ----- */
    .site-footer {
        margin-top: auto;
        background: #0b0e1a;
        background-image: radial-gradient(circle at 30% 10%, rgba(100, 70, 255, 0.10) 0%, transparent 50%),
                          radial-gradient(circle at 80% 90%, rgba(0, 210, 255, 0.06) 0%, transparent 45%);
        color: #eef2ff;
        padding: 3.2rem 0 1.2rem;
        border-top: 1px solid rgba(255, 255, 255, 0.03);
        position: relative;
        overflow: hidden;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }
    .site-footer::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, rgba(120, 80, 255, 0.03) 0%, transparent 60%);
        pointer-events: none;
    }
    .footer-container {
        max-width: 1300px;
        margin: 0 auto;
        padding: 0 2rem;
        position: relative;
        z-index: 2;
    }

    /* grid */
    .footer-grid {
        display: grid;
        grid-template-columns: 1.6fr 1.1fr 1fr 0.9fr;
        gap: 2.2rem 2rem;
        margin-bottom: 1.8rem;
        align-items: start;
    }

    /* headings */
    .footer-col h4,
    .footer-brand-col .brand-header {
        color: #fff;
        font-size: 0.9rem;
        font-weight: 600;
        letter-spacing: 0.02em;
        margin-bottom: 1.1rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid rgba(255, 215, 0, 0.15);
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    .footer-col h4 .title-text,
    .footer-brand-col .brand-header .title-text {
        background: linear-gradient(135deg, #f6e9a0, #ffb800);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    .footer-col h4 .dropdown-icon,
    .footer-brand-col .brand-header .dropdown-icon {
        display: none;
    }

    /* dropdown content */
    .dropdown-content {
        max-height: 800px;
        overflow: visible;
        padding: 0 0 0.2rem;
        transition: none;
    }
    .dropdown-content.closed {
        max-height: 800px;
        padding: 0 0 0.2rem;
    }

    /* ---- SUPPORT BUTTONS ---- */
    .support-buttons {
        display: flex;
        flex-direction: column;
        gap: 0.7rem;
        margin-top: 0.2rem;
    }
    .support-phone-btn,
    .support-email-btn {
        display: flex;
        align-items: center;
        background: rgba(255, 255, 255, 0.04);
        backdrop-filter: blur(4px);
        border-radius: 60px;
        padding: 0.15rem 0.15rem 0.15rem 0.9rem;
        border: 1px solid rgba(255, 255, 255, 0.05);
        text-decoration: none;
        transition: all 0.2s;
        width: 100%;
        max-width: 260px;
        cursor: pointer;
        min-height: 44px;
    }
    .support-phone-btn:hover,
    .support-email-btn:hover {
        background: rgba(255, 215, 0, 0.07);
        border-color: rgba(255, 215, 0, 0.15);
        transform: translateX(3px);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
    }
    .support-phone-icon,
    .support-email-icon {
        width: 34px;
        height: 34px;
        border-radius: 40px;
        background: rgba(255, 215, 0, 0.10);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .support-phone-icon i,
    .support-email-icon i {
        color: #ffc107;
        font-size: 0.9rem;
    }
    .support-phone-divider,
    .support-email-divider {
        width: 1px;
        height: 24px;
        background: rgba(255, 255, 255, 0.06);
        margin: 0 10px;
        flex-shrink: 0;
    }
    .support-phone-content,
    .support-email-content {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding-right: 4px;
    }
    .support-phone-label,
    .support-email-label {
        font-size: 0.5rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #ffc107;
        opacity: 0.85;
        line-height: 1.2;
    }
    .support-phone-number {
        font-size: 0.85rem;
        font-weight: 600;
        color: #fff;
        line-height: 1.2;
    }
    .support-email-address {
        font-size: 0.7rem;
        font-weight: 500;
        color: #d0d8ee;
        line-height: 1.2;
    }

    /* payment */
    .payment-box {
        margin-top: 0.5rem;
    }
    .payment-title {
        display: flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.6rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #ffc107;
        margin-bottom: 0.3rem;
    }
    .payment-items {
        display: flex;
        align-items: center;
        background: rgba(255, 255, 255, 0.03);
        border-radius: 60px;
        padding: 0.15rem 0.15rem 0.15rem 1rem;
        border: 1px solid rgba(255, 255, 255, 0.04);
        max-width: 260px;
        width: 100%;
        min-height: 40px;
        transition: all 0.2s;
    }
    .payment-items:hover {
        background: rgba(255, 215, 0, 0.04);
        border-color: rgba(255, 215, 0, 0.08);
    }
    .payment-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.1rem 0.4rem;
    }
    .payment-item img {
        height: 18px;
        width: auto;
        object-fit: contain;
        filter: brightness(0.9) saturate(0.7);
    }
    .payment-item span {
        font-size: 0.7rem;
        font-weight: 500;
        color: #c8d0e6;
    }

    /* customer service */
    .customer-service-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .customer-service-list li {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.2rem 0;
    }
    .customer-service-list li .bullet {
        color: #ffc107;
        font-weight: 700;
        font-size: 0.9rem;
        line-height: 1;
        transition: transform 0.2s;
    }
    .customer-service-list li:hover .bullet {
        transform: translateX(3px);
    }
    .customer-service-list li a {
        color: #c8d0e6;
        text-decoration: none;
        font-size: 0.8rem;
        transition: color 0.2s, padding 0.2s;
    }
    .customer-service-list li a:hover {
        color: #ffc107;
        padding-left: 4px;
    }

    /* contact */
    .contact-col p {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        font-size: 0.8rem;
        color: #c8d0e6;
        margin-bottom: 0.3rem;
    }
    .contact-col p i {
        color: #ffc107;
        width: 1.1rem;
        font-size: 0.8rem;
    }
    .social-links-wrapper {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        margin-top: 0.8rem;
        flex-wrap: wrap;
    }
    .social-links-label {
        font-size: 0.7rem;
        color: #ffc107;
        font-weight: 500;
    }
    .social-links {
        display: flex;
        gap: 0.4rem;
    }
    .social-links a {
        width: 32px;
        height: 32px;
        background: rgba(255, 255, 255, 0.04);
        border-radius: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: 0.2s;
        color: #c8d0e6;
        font-size: 0.8rem;
    }
    .social-links a:hover {
        background: #ffc107;
        color: #0b0e1a;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(255, 193, 7, 0.2);
    }

    /* brand column */
    .footer-brand-col {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
        text-align: center;
        padding-left: 1.2rem;
        position: relative;
    }
    .footer-brand-col::before {
        content: '';
        position: absolute;
        left: 0;
        top: 10%;
        height: 80%;
        width: 1px;
        background: linear-gradient(to bottom, transparent, rgba(255, 255, 255, 0.06), transparent);
    }
    .footer-brand-col .brand-header {
        width: 100%;
        border-bottom: none;
        padding-bottom: 0.2rem;
        margin-bottom: 0.6rem;
        justify-content: center;
        gap: 0.6rem;
    }
    .footer-brand-col .brand-header .title-text {
        font-size: 1.1rem;
        font-weight: 700;
        background: linear-gradient(145deg, #ffe17a, #ffb300);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    .footer-brand-col .brand-logo {
        max-width: 100px;
        height: auto;
        margin: 0 auto 0.5rem;
        display: block;
        filter: brightness(1.1) drop-shadow(0 2px 10px rgba(0, 0, 0, 0.3));
    }
    .footer-brand-col .brand-tagline {
        font-size: 0.7rem;
        color: #b0bad3;
        line-height: 1.6;
        max-width: 170px;
        margin: 0 auto;
    }
    .footer-brand-col .brand-tagline strong {
        color: #ffc107;
        font-weight: 600;
    }

    /* footer bottom */
    .footer-bottom-wrapper {
        border-top: 1px solid rgba(255, 255, 255, 0.04);
        padding: 1rem 0 0.2rem;
        margin-top: 0.5rem;
    }
    .footer-bottom-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .footer-bottom-left {
        display: flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.7rem;
        color: rgba(255, 255, 255, 0.35);
        flex-wrap: wrap;
    }
    .footer-bottom-left .developed-by a {
        color: #ffc107;
        text-decoration: none;
        font-weight: 500;
        transition: 0.2s;
    }
    .footer-bottom-left .developed-by a:hover {
        color: #fff;
    }
    .footer-bottom-right {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        flex-wrap: wrap;
    }
    .footer-badge {
        display: flex;
        align-items: center;
        gap: 0.2rem;
        font-size: 0.6rem;
        color: rgba(255, 255, 255, 0.3);
        white-space: nowrap;
        transition: 0.2s;
    }
    .footer-badge i {
        color: #ffc107;
        font-size: 0.6rem;
    }
    .footer-badge:hover {
        color: #fff;
    }
    .footer-badge-divider {
        width: 1px;
        height: 12px;
        background: rgba(255, 255, 255, 0.05);
    }

    /* mobile bottom menu */
    .mobile-bottom-menu {
        display: none;
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: #0d1022;
        backdrop-filter: blur(6px);
        border-top: 1px solid rgba(255, 215, 0, 0.06);
        z-index: 999;
        padding: 0.2rem 0 0.5rem;
        box-shadow: 0 -8px 30px rgba(0, 0, 0, 0.3);
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }
    .mobile-menu-items {
        display: flex;
        justify-content: space-around;
        align-items: center;
    }
    .mobile-menu-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-decoration: none;
        color: #9aa3c0;
        font-size: 0.5rem;
        gap: 0.1rem;
        transition: 0.2s;
        flex: 1;
        text-align: center;
    }
    .mobile-menu-item i {
        font-size: 1.1rem;
    }
    .mobile-menu-item.active {
        color: #ffc107;
    }
    .mobile-menu-item.cart-middle .cart-circle {
        background: linear-gradient(145deg, #ffc107, #e5a100);
        width: 44px;
        height: 44px;
        border-radius: 50%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 18px rgba(255, 193, 7, 0.2);
        margin-top: -10px;
        position: relative;
    }
    .mobile-menu-item.cart-middle .cart-circle i {
        color: #0b0e1a;
        font-size: 1.2rem;
    }
    .cart-circle-badge {
        position: absolute;
        top: -4px;
        right: -4px;
        background: #e74c3c;
        color: #fff;
        font-size: 0.5rem;
        font-weight: 700;
        min-width: 16px;
        height: 16px;
        border-radius: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 3px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
    }

    /* scroll to top */
    .scroll-to-top {
        position: fixed;
        bottom: 90px;
        right: 20px;
        width: 38px;
        height: 38px;
        background: #ffb84d;
        border-radius: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        opacity: 0;
        visibility: hidden;
        transition: 0.3s;
        box-shadow: 0 4px 18px rgba(255, 193, 7, 0.15);
        z-index: 998;
    }
    .scroll-to-top.show {
        opacity: 1;
        visibility: visible;
    }
    .scroll-to-top:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 28px rgba(255, 193, 7, 0.25);
    }
    .scroll-to-top i {
        color: white;
        font-size: 1rem;
    }

    /* social float */
    .social-float-group {
        position: fixed;
        bottom: 140px;
        right: 20px;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 6px;
        z-index: 997;
    }
    .social-toggle-btn {
        width: 38px;
        height: 38px;
        border-radius: 40px;
        background: #ffb84d;
        border: none;
        color: white;
        font-size: 1rem;
        cursor: pointer;
        box-shadow: 0 4px 18px rgba(255, 193, 7, 0.15);
        transition: 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
    }
    .social-toggle-btn .pulse-ring {
        position: absolute;
        inset: -4px;
        border-radius: 50%;
        background: #ffb84d;
        animation: pulse 2.2s infinite;
        z-index: -1;
    }
    @keyframes pulse {
        0% { transform: scale(1); opacity: 0.5; }
        100% { transform: scale(1.5); opacity: 0; }
    }
    .social-toggle-btn .close-icon { display: none; }
    .social-toggle-btn.active .open-icon { display: none; }
    .social-toggle-btn.active .close-icon { display: inline; }

    .social-float-items {
        display: flex;
        flex-direction: column;
        gap: 6px;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-10px) scale(0.9);
        transition: 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
        pointer-events: none;
        position: absolute;
        bottom: 50px;
        right: 0;
    }
    .social-float-items.active {
        opacity: 1;
        visibility: visible;
        transform: translateY(0) scale(1);
        pointer-events: all;
    }
    .social-float-item {
        width: 38px;
        height: 38px;
        border-radius: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        color: #fff;
        font-size: 1rem;
        box-shadow: 0 3px 12px rgba(0, 0, 0, 0.12);
        transition: 0.2s;
        position: relative;
        opacity: 0;
        transform: translateX(20px);
    }
    .social-float-items.active .social-float-item {
        opacity: 1;
        transform: translateX(0);
    }
    .social-float-item.whatsapp { display: none !important; } /* hidden for now */
    .social-float-item.messenger { background: #0084ff; }
    .social-float-item.phone { background: #34B7F1; }
    .social-float-item:hover { transform: scale(1.08); }
    .social-float-item .tooltip {
        position: absolute;
        right: 48px;
        background: rgba(0, 0, 0, 0.8);
        color: #fff;
        font-size: 0.55rem;
        padding: 0.1rem 0.6rem;
        border-radius: 20px;
        white-space: nowrap;
        opacity: 0;
        visibility: hidden;
        transition: 0.2s;
    }
    .social-float-item:hover .tooltip { opacity: 1; visibility: visible; }
    .social-toggle-btn .toggle-tooltip {
        position: absolute;
        right: 48px;
        background: #ffb84d;
        color: #fff;
        font-size: 0.55rem;
        padding: 0.1rem 0.6rem;
        border-radius: 20px;
        white-space: nowrap;
        opacity: 0;
        visibility: hidden;
        transition: 0.2s;
    }
    .social-toggle-btn:hover .toggle-tooltip { opacity: 1; visibility: visible; }

    /* responsive */
    @media (max-width: 768px) {
        .footer-grid {
            grid-template-columns: 1fr;
            gap: 0;
        }
        .footer-col, .footer-brand-col {
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
            padding: 0.1rem 0;
        }
        .footer-col:last-child, .footer-brand-col {
            border-bottom: none;
        }
        .footer-col h4 .dropdown-icon,
        .footer-brand-col .brand-header .dropdown-icon {
            display: inline-flex;
            font-size: 0.7rem;
            color: #ffc107;
            background: rgba(255, 215, 0, 0.06);
            border-radius: 30px;
            width: 24px;
            height: 24px;
            align-items: center;
            justify-content: center;
            transition: transform 0.25s;
            margin-left: auto;
            flex-shrink: 0;
        }
        .footer-col h4 .dropdown-icon.open,
        .footer-brand-col .brand-header .dropdown-icon.open {
            transform: rotate(180deg);
            background: rgba(255, 215, 0, 0.1);
        }
        .footer-col h4, .footer-brand-col .brand-header {
            margin-bottom: 0;
            padding: 0.7rem 0;
            cursor: pointer;
            border-bottom: none;
        }
        .footer-brand-col .brand-header {
            justify-content: space-between;
        }
        .footer-brand-col {
            padding-left: 0;
            align-items: stretch;
        }
        .footer-brand-col::before { display: none; }
        .footer-brand-col .brand-logo { max-width: 70px; margin: 0 auto 0.4rem; }
        .footer-brand-col .brand-tagline { max-width: 100%; }
        .support-phone-btn,
        .support-email-btn,
        .payment-items {
            max-width: 100%;
            justify-content: flex-start;
        }
        .support-phone-btn,
        .support-email-btn {
            min-height: 42px;
            padding: 0.1rem 0.1rem 0.1rem 0.8rem;
        }
        .footer-bottom-inner {
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        .footer-bottom-right {
            justify-content: center;
        }
        .mobile-bottom-menu { display: block; }
        .scroll-to-top { bottom: 80px; right: 14px; width: 34px; height: 34px; }
        .social-float-group { bottom: 125px; right: 14px; }
        .social-toggle-btn, .social-float-item { width: 34px; height: 34px; font-size: 0.9rem; }

        .dropdown-content {
            max-height: 0;
            overflow: hidden;
            padding: 0;
            transition: max-height 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94), padding 0.2s;
        }
        .dropdown-content.open {
            max-height: 600px;
            padding: 0 0 1rem 0;
        }
        .dropdown-content.closed {
            max-height: 0 !important;
            padding: 0 !important;
        }
    }
    @media (max-width: 480px) {
        .footer-container { padding: 0 1rem; }
        .footer-col h4, .footer-brand-col .brand-header { font-size: 0.8rem; }
        .support-phone-number { font-size: 0.75rem; }
        .support-email-address { font-size: 0.65rem; }
        .support-phone-btn, .support-email-btn { min-height: 38px; padding: 0.1rem 0.1rem 0.1rem 0.6rem; }
        .support-phone-icon, .support-email-icon { width: 28px; height: 28px; }
        .support-phone-icon i, .support-email-icon i { font-size: 0.7rem; }
        .payment-items { min-height: 34px; padding: 0.1rem 0.1rem 0.1rem 0.7rem; }
        .payment-item img { height: 14px; }
    }
</style>

<!-- ===== FOOTER ===== -->
<footer class="site-footer" id="mainFooter">
    <div class="footer-container">

        <div class="footer-grid">

            <!-- COLUMN 1: Support -->
            <div class="footer-col support-col">
                <h4 onclick="toggleDropdown(this)">
                    <span class="title-text"><i class="fas fa-headset" style="color:#ffc107;"></i> Support</span>
                    <span class="dropdown-icon open"><i class="fas fa-chevron-down"></i></span>
                </h4>
                <div class="dropdown-content open">
                    <div class="support-buttons">
                        <a href="tel:+8801815115533" class="support-phone-btn">
                            <div class="support-phone-icon"><i class="fas fa-phone-alt"></i></div>
                            <div class="support-phone-divider"></div>
                            <div class="support-phone-content">
                                <div class="support-phone-label">10AM – 9PM (DAILY)</div>
                                <div class="support-phone-number">+880 1815 115533</div>
                            </div>
                        </a>
                        <a href="mailto:info@techpinik.com" class="support-email-btn">
                            <div class="support-email-icon"><i class="fas fa-envelope"></i></div>
                            <div class="support-email-divider"></div>
                            <div class="support-email-content">
                                <div class="support-email-label">EMAIL SUPPORT</div>
                                <div class="support-email-address">info@techpinik.com</div>
                            </div>
                        </a>
                        <div class="payment-box">
                            <div class="payment-title"><i class="fas fa-credit-card"></i> <span>PAY FOR:</span></div>
                            <div class="payment-items">
                                <div class="payment-item">
                                    <span>Cash on Delivery</span>
                                    <img src="<?php echo $base_url; ?>/assets/images/pay-for.jpg" alt="COD" onerror="this.src='<?php echo $base_url; ?>/assets/images/pay-for.jpg'; this.onerror=null;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- COLUMN 2: Customer Service -->
            <div class="footer-col">
                <h4 onclick="toggleDropdown(this)">
                    <span class="title-text"><i class="fas fa-concierge-bell" style="color:#ffc107;"></i> Customer Service</span>
                    <span class="dropdown-icon"><i class="fas fa-chevron-down"></i></span>
                </h4>
                <div class="dropdown-content">
                    <ul class="customer-service-list">
                        <li><span class="bullet">›</span><a href="<?php echo $base_url; ?>/about">About Us</a></li>
                        <li><span class="bullet">›</span><a href="<?php echo $base_url; ?>/privacy-policy">Privacy Policy</a></li>
                        <li><span class="bullet">›</span><a href="<?php echo $base_url; ?>/terms">Stock, Order & Pricing</a></li>
                        <li><span class="bullet">›</span><a href="<?php echo $base_url; ?>/refund-policy">Return and Refund Policy</a></li>
                        <li><span class="bullet">›</span><a href="<?php echo $base_url; ?>/faq">FAQ</a></li>
                        <li><span class="bullet">›</span><a href="<?php echo $base_url; ?>/contact">Contact Us</a></li>
                    </ul>
                </div>
            </div>

            <!-- COLUMN 3: Contact Us -->
            <div class="footer-col contact-col">
                <h4 onclick="toggleDropdown(this)">
                    <span class="title-text"><i class="fas fa-address-card" style="color:#ffc107;"></i> Contact Us</span>
                    <span class="dropdown-icon"><i class="fas fa-chevron-down"></i></span>
                </h4>
                <div class="dropdown-content">
                    <p><i class="fas fa-map-marker-alt"></i> 1034, East Shevrapara, Kafrul, Mirpur, Dhaka-1216</p>
                    <p><i class="fas fa-envelope"></i> info@techpinik.com</p>
                    <p><i class="fas fa-phone-alt"></i> +880 1815 115533</p>
                    <div class="social-links-wrapper">
                        <span class="social-links-label">Follow Us:</span>
                        <div class="social-links">
                            <a href="https://www.facebook.com/techpinik" target="_blank" rel="noopener"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" target="_blank" rel="noopener"><i class="fab fa-instagram"></i></a>
                            <a href="#" target="_blank" rel="noopener"><i class="fab fa-linkedin-in"></i></a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- COLUMN 4: Brand -->
            <div class="footer-brand-col">
                <div class="brand-header" onclick="toggleBrandDropdown(this)">
                    <span class="title-text"><i class="fas fa-bolt" style="color:#ffc107;"></i> TechPinik</span>
                    <span class="dropdown-icon"><i class="fas fa-chevron-down"></i></span>
                </div>
                <div class="dropdown-content">
                    <img src="<?php echo $base_url; ?>/assets/images/Main Logo 2026.jpg" alt="TechPinik" class="brand-logo" onerror="this.style.display='none'">
                    <div class="brand-tagline">
                        <strong>Your trusted online gadget store.</strong><br>
                        We provide premium quality products with the best service.
                    </div>
                </div>
            </div>

        </div>

        <!-- footer bottom -->
        <div class="footer-bottom-wrapper">
            <div class="footer-bottom-inner">
                <div class="footer-bottom-left">
                    <span class="copyright-text">&copy; <?php echo date('Y'); ?> TechPinik. All Rights Reserved.</span>
                    <span class="separator">|</span>
                    <span class="developed-by">Developed by <a href="https://youthitsolution.com" target="_blank" rel="noopener">Youth IT Solution</a></span>
                </div>
                <div class="footer-bottom-right">
                    <span class="footer-badge"><i class="fas fa-check-circle"></i> 100% Original</span>
                    <span class="footer-badge-divider"></span>
                    <span class="footer-badge"><i class="fas fa-medal"></i> Best Quality</span>
                    <span class="footer-badge-divider"></span>
                    <span class="footer-badge"><i class="fas fa-truck"></i> Fast Delivery</span>
                    <span class="footer-badge-divider"></span>
                    <span class="footer-badge"><i class="fas fa-headset"></i> 24/7 Support</span>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- MOBILE BOTTOM MENU -->
<div class="mobile-bottom-menu">
    <div class="mobile-menu-items">
        <a href="<?php echo $base_url; ?>/" class="mobile-menu-item"><i class="fas fa-home"></i><span>Home</span></a>
        <a href="<?php echo $base_url; ?>/shop" class="mobile-menu-item"><i class="fas fa-store"></i><span>Shop</span></a>
        <a href="<?php echo $base_url; ?>/cart" class="mobile-menu-item cart-middle" id="mobileCartMiddleBtn">
            <div class="cart-circle">
                <i class="fas fa-shopping-cart"></i>
                <span class="cart-circle-badge" id="mobileCartMiddleCount" style="display:none;">0</span>
            </div>
            <span class="menu-label">Cart</span>
        </a>
        <a href="<?php echo $base_url; ?>/accessories" class="mobile-menu-item"><i class="fas fa-headset"></i><span>Accessories</span></a>
        <a href="<?php echo $base_url; ?>/track-order" class="mobile-menu-item"><i class="fas fa-truck"></i><span>Track</span></a>
    </div>
</div>

<!-- SCROLL TOP -->
<div class="scroll-to-top" id="scrollToTop"><i class="fas fa-chevron-up"></i></div>

<!-- SOCIAL FLOATING -->
<div class="social-float-group" id="socialFloatGroup">
    <button class="social-toggle-btn" id="socialToggleBtn" aria-label="Chat">
        <span class="pulse-ring"></span>
        <span class="open-icon"><i class="fas fa-comment-dots"></i></span>
        <span class="close-icon"><i class="fas fa-times"></i></span>
        <span class="toggle-tooltip">Chat with us</span>
    </button>
    <div class="social-float-items" id="socialFloatItems">
        <a href="https://m.me/661656337036736" class="social-float-item messenger" target="_blank" rel="noopener"><i class="fab fa-facebook-messenger"></i><span class="tooltip">Messenger</span></a>
        <a href="tel:+8801815115533" class="social-float-item phone"><i class="fas fa-phone-alt"></i><span class="tooltip">Call Us</span></a>
    </div>
</div>

<script>
// =============================================
// FOOTER SCRIPTS - Fully Dynamic
// =============================================
(function() {
    'use strict';

    // ===== MOBILE DROPDOWN TOGGLE (FOOTER COLUMNS) =====
    window.toggleDropdown = function(el) {
        if (window.innerWidth > 768) return;
        const parent = el.closest('.footer-col');
        if (!parent) return;
        const content = parent.querySelector('.dropdown-content');
        const icon = el.querySelector('.dropdown-icon');
        if (!content) return;
        const isOpen = content.classList.contains('open');

        document.querySelectorAll('.footer-col .dropdown-content').forEach(c => {
            c.classList.remove('open');
            c.classList.add('closed');
        });
        document.querySelectorAll('.footer-col .dropdown-icon').forEach(ic => ic.classList.remove('open'));

        const brandContent = document.querySelector('.footer-brand-col .dropdown-content');
        if (brandContent) { brandContent.classList.remove('open'); brandContent.classList.add('closed'); }
        const brandIcon = document.querySelector('.footer-brand-col .brand-header .dropdown-icon');
        if (brandIcon) brandIcon.classList.remove('open');

        if (!isOpen) {
            content.classList.add('open');
            content.classList.remove('closed');
            if (icon) icon.classList.add('open');
        }
    };

    // ===== MOBILE DROPDOWN TOGGLE (BRAND COLUMN) =====
    window.toggleBrandDropdown = function(el) {
        if (window.innerWidth > 768) return;
        const parent = el.closest('.footer-brand-col');
        if (!parent) return;
        const content = parent.querySelector('.dropdown-content');
        const icon = el.querySelector('.dropdown-icon');
        if (!content) return;
        const isOpen = content.classList.contains('open');

        document.querySelectorAll('.footer-col .dropdown-content').forEach(c => {
            c.classList.remove('open');
            c.classList.add('closed');
        });
        document.querySelectorAll('.footer-col .dropdown-icon').forEach(ic => ic.classList.remove('open'));

        document.querySelectorAll('.footer-brand-col .dropdown-content').forEach(c => {
            c.classList.remove('open');
            c.classList.add('closed');
        });
        document.querySelectorAll('.footer-brand-col .brand-header .dropdown-icon').forEach(ic => ic.classList.remove('open'));

        if (!isOpen) {
            content.classList.add('open');
            content.classList.remove('closed');
            if (icon) icon.classList.add('open');
        }
    };

    // ===== INIT MOBILE STATE =====
    function initMobileState() {
        if (window.innerWidth <= 768) {
            const sContent = document.querySelector('.support-col .dropdown-content');
            if (sContent) { sContent.classList.add('open'); sContent.classList.remove('closed'); }
            const sIcon = document.querySelector('.support-col .dropdown-icon');
            if (sIcon) sIcon.classList.add('open');

            document.querySelectorAll('.footer-col:not(.support-col) .dropdown-content').forEach(c => {
                c.classList.remove('open');
                c.classList.add('closed');
            });
            document.querySelectorAll('.footer-col:not(.support-col) .dropdown-icon').forEach(ic => ic.classList.remove('open'));

            const bContent = document.querySelector('.footer-brand-col .dropdown-content');
            if (bContent) { bContent.classList.remove('open'); bContent.classList.add('closed'); }
            const bIcon = document.querySelector('.footer-brand-col .brand-header .dropdown-icon');
            if (bIcon) bIcon.classList.remove('open');
        } else {
            document.querySelectorAll('.dropdown-content').forEach(c => {
                c.classList.add('open');
                c.classList.remove('closed');
            });
        }
    }
    initMobileState();

    // ===== RESIZE HANDLER =====
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            if (window.innerWidth > 768) {
                document.querySelectorAll('.dropdown-content').forEach(c => {
                    c.classList.add('open');
                    c.classList.remove('closed');
                });
                document.querySelectorAll('.dropdown-icon').forEach(ic => ic.classList.remove('open'));
            } else {
                initMobileState();
            }
        }, 200);
    });

    // ===== SCROLL TO TOP =====
    const scrollBtn = document.getElementById('scrollToTop');
    if (scrollBtn) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 300) scrollBtn.classList.add('show');
            else scrollBtn.classList.remove('show');
        });
        scrollBtn.addEventListener('click', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // ===== SOCIAL FLOATING TOGGLE =====
    const socialToggle = document.getElementById('socialToggleBtn');
    const socialItems = document.getElementById('socialFloatItems');
    const socialGroup = document.getElementById('socialFloatGroup');

    if (socialToggle && socialItems) {
        socialToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            socialToggle.classList.toggle('active');
            socialItems.classList.toggle('active');
        });

        document.addEventListener('click', function(e) {
            if (socialGroup && !socialGroup.contains(e.target)) {
                socialToggle.classList.remove('active');
                socialItems.classList.remove('active');
            }
        });
    }

    // ===== ACTIVE MENU BASED ON CURRENT URL =====
    function setActiveMobileMenu() {
        const items = document.querySelectorAll('.mobile-menu-item');
        if (!items.length) return;

        items.forEach(item => item.classList.remove('active'));

        const currentPath = window.location.pathname.replace(/\/$/, '') || '/';
        let matched = false;

        items.forEach(item => {
            const href = item.getAttribute('href');
            if (!href) return;
            try {
                const url = new URL(href, window.location.origin);
                const itemPath = url.pathname.replace(/\/$/, '') || '/';

                // Exact match or starts-with match for sub-pages
                if (itemPath === currentPath) {
                    item.classList.add('active');
                    matched = true;
                } else if (itemPath !== '/' && currentPath.startsWith(itemPath + '/')) {
                    item.classList.add('active');
                    matched = true;
                }
            } catch(e) {}
        });

        // Fallback: activate Home if nothing matched
        if (!matched && currentPath === '/') {
            const home = items[0];
            if (home) home.classList.add('active');
        }
    }

    // ===== UPDATE CART BADGE (listens to localStorage) =====
    function updateMobileCartBadge() {
        try {
            const cart = JSON.parse(localStorage.getItem('cart')) || [];
            const total = cart.reduce((s, i) => s + (i.quantity || 0), 0);
            const badge = document.getElementById('mobileCartMiddleCount');
            if (badge) {
                if (total > 0) {
                    badge.innerText = total;
                    badge.style.display = 'flex';
                } else {
                    badge.style.display = 'none';
                }
            }
        } catch(e) {}
    }

    // Run on load + storage change + interval
    document.addEventListener('DOMContentLoaded', function() {
        setActiveMobileMenu();
        updateMobileCartBadge();
    });
    window.addEventListener('storage', updateMobileCartBadge);
    setInterval(updateMobileCartBadge, 2000);

    // Expose global updateCartCountGlobal for compatibility
    window.updateCartCountGlobal = updateMobileCartBadge;

})();
</script>