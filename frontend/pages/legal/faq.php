<?php
// =============================================
// FAQ PAGE - TECH PINIK (Bilingual ENG/BAN)
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
$config_file = __DIR__ . '/../../../config/config.php';
if (file_exists($config_file)) {
    require_once $config_file;
}

// ===== DATABASE CONNECTION =====
if (!function_exists('getDB')) {
    die('getDB() function not found! Please check config.php');
}
$conn = getDB();

// ===== SITE_URL =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$base_url = rtrim(SITE_URL, '/');

// ===== LANGUAGE SELECTION (ডিফল্ট বাংলা) =====
$lang = isset($_GET['lang']) ? $_GET['lang'] : 'bn';
if (!in_array($lang, ['en', 'bn'])) {
    $lang = 'bn';
}

// ===== FETCH FAQS FROM DATABASE =====
$faq_query = "SELECT * FROM faqs WHERE status = 'active' ORDER BY order_position ASC, id ASC";
$faq_result = $conn->query($faq_query);

// ===== GROUP FAQS BY CATEGORY =====
$faqs_by_category = [];
$categories = ['ordering', 'payment', 'shipping', 'returns', 'account'];
$category_labels = [
    'en' => [
        'ordering' => 'Ordering',
        'payment' => 'Payment',
        'shipping' => 'Shipping & Delivery',
        'returns' => 'Returns & Refunds',
        'account' => 'Account'
    ],
    'bn' => [
        'ordering' => 'অর্ডার করা',
        'payment' => 'পেমেন্ট',
        'shipping' => 'ডেলিভারি ও শিপিং',
        'returns' => 'রিটার্ন ও রিফান্ড',
        'account' => 'অ্যাকাউন্ট'
    ]
];

$category_icons = [
    'ordering' => '🛒',
    'payment' => '💳',
    'shipping' => '🚚',
    'returns' => '🔄',
    'account' => '👤'
];

foreach ($categories as $cat) {
    $faqs_by_category[$cat] = [];
}

if ($faq_result && $faq_result->num_rows > 0) {
    while ($row = $faq_result->fetch_assoc()) {
        $cat = $row['category'];
        if (!isset($faqs_by_category[$cat])) {
            $faqs_by_category[$cat] = [];
        }
        $faqs_by_category[$cat][] = $row;
    }
}

// ===== PAGE TITLE =====
$page_title = $lang === 'bn' ? 'সচরাচর জিজ্ঞাসা - টেকপিনিক' : 'FAQ - Frequently Asked Questions - TechPinik';

// =============================================
// ===== INCLUDE HEADER & NAVBAR =====
// =============================================
include __DIR__ . '/../../includes/header-middle.php';
include __DIR__ . '/../../includes/navbar.php';

// =============================================
// ===== TRANSLATIONS =====
// =============================================

$translations = [
    'en' => [
        'page_title' => 'Frequently Asked Questions',
        'page_subtitle' => 'Find answers to commonly asked questions about TechPinik.',
        'last_updated' => 'Last Updated',
        'all_questions' => 'All Questions',
        'still_questions' => 'Still have questions? We\'re here to help!',
        'contact_us' => 'Contact Us',
        'call_us' => 'Call +880 1815 115533',
        'no_faqs' => 'No FAQs found. Please check back later.',
    ],
    'bn' => [
        'page_title' => 'সচরাচর জিজ্ঞাসা',
        'page_subtitle' => 'টেকপিনিক সম্পর্কে সাধারণ প্রশ্নের উত্তর খুঁজুন।',
        'last_updated' => 'সর্বশেষ আপডেট',
        'all_questions' => 'সব প্রশ্ন',
        'still_questions' => 'আরও প্রশ্ন আছে? আমরা সাহায্য করতে প্রস্তুত!',
        'contact_us' => 'যোগাযোগ করুন',
        'call_us' => 'কল করুন +৮৮০ ১৮১৫ ১১৫৫৩৩',
        'no_faqs' => 'কোনো FAQ পাওয়া যায়নি। দয়া করে পরে আবার চেক করুন।',
    ]
];

$t = $translations[$lang];
$cat_labels = $category_labels[$lang];
?>
<style>
/* ============================================================ */
/* ===== FAQ PAGE STYLES ===== */
/* ============================================================ */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #0a0a2a;
    overflow-x: hidden;
    width: 100%;
    min-height: 100vh;
}

/* ===== ANIMATED BACKGROUND ===== */
body::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(ellipse at 20% 50%, rgba(0, 206, 229, 0.15) 0%, transparent 60%),
        radial-gradient(ellipse at 80% 50%, rgba(75, 32, 222, 0.15) 0%, transparent 60%),
        radial-gradient(ellipse at 50% 80%, rgba(255, 193, 7, 0.08) 0%, transparent 50%);
    z-index: -1;
    pointer-events: none;
}

/* ===== CONTAINER ===== */
.container-main {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
    width: 100%;
}

/* ===== FAQ PAGE ===== */
.faq-page {
    padding: 20px 0 50px;
    width: 100%;
    position: relative;
}

/* ===== LANGUAGE SWITCHER ===== */
.lang-switcher-wrapper {
    display: flex;
    justify-content: center;
    margin-bottom: 20px;
}

.lang-switcher {
    display: inline-flex;
    background: rgba(255, 255, 255, 0.06);
    border-radius: 30px;
    padding: 4px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: 0 2px 20px rgba(0, 0, 0, 0.15);
    position: relative;
    overflow: hidden;
}

.lang-switcher a {
    padding: 8px 24px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    color: rgba(255, 255, 255, 0.5);
    transition: all 0.3s ease;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    position: relative;
    z-index: 2;
    border-radius: 0;
}

.lang-switcher a:first-child {
    border-radius: 30px 0 0 30px;
}

.lang-switcher a:last-child {
    border-radius: 0 30px 30px 0;
}

.lang-switcher a.active {
    background: linear-gradient(135deg, #ffc107, #f0a500);
    color: #1a1a2e;
    box-shadow: 0 2px 15px rgba(255, 193, 7, 0.25);
}

.lang-switcher a:first-child.active {
    border-radius: 30px 0 0 30px;
}

.lang-switcher a:last-child.active {
    border-radius: 0 30px 30px 0;
}

.lang-switcher a:hover:not(.active) {
    color: #fff;
}

/* ===== PAGE BANNER ===== */
.faq-page .page-banner {
    background: linear-gradient(135deg, rgba(0, 206, 229, 0.12) 0%, rgba(75, 32, 222, 0.18) 100%);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    padding: 25px 35px;
    border-radius: 16px;
    margin-bottom: 30px;
    text-align: center;
    color: #fff;
    position: relative;
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.06);
}

.faq-page .page-banner::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 200px;
    height: 200px;
    background: rgba(0, 206, 229, 0.04);
    border-radius: 50%;
}

.faq-page .page-banner::after {
    content: '';
    position: absolute;
    bottom: -40%;
    left: -10%;
    width: 150px;
    height: 150px;
    background: rgba(75, 32, 222, 0.04);
    border-radius: 50%;
}

.faq-page .page-banner h1 {
    font-size: 26px;
    font-weight: 700;
    margin-bottom: 4px;
    position: relative;
    z-index: 1;
    text-shadow: 0 0 30px rgba(0, 206, 229, 0.2);
}

.faq-page .page-banner h1 i {
    color: #ffc107;
    margin-right: 10px;
}

.faq-page .page-banner p {
    font-size: 14px;
    opacity: 0.8;
    position: relative;
    z-index: 1;
    color: rgba(255,255,255,0.7);
    margin-bottom: 6px;
}

.faq-page .page-banner .last-updated {
    display: inline-block;
    padding: 3px 14px;
    background: rgba(255, 255, 255, 0.06);
    border-radius: 20px;
    font-size: 11px;
    backdrop-filter: blur(10px);
    position: relative;
    z-index: 1;
    border: 1px solid rgba(255,255,255,0.04);
    color: rgba(255,255,255,0.6);
}

.faq-page .page-banner .last-updated i {
    margin-right: 5px;
    color: #ffc107;
}

/* ============================================================
   ===== SIMPLE TAB SYSTEM =====
   ============================================================ */

/* ===== TAB WRAPPER ===== */
.faq-tab-wrapper {
    margin-bottom: 30px;
}

/* ===== TAB BUTTONS - Horizontal Scroll ===== */
.faq-tabs {
    display: flex;
    gap: 6px;
    flex-wrap: nowrap;
    overflow-x: auto;
    padding: 4px;
    background: rgba(255, 255, 255, 0.03);
    border-radius: 16px;
    border: 1px solid rgba(255, 255, 255, 0.05);
    scrollbar-width: none;
    -ms-overflow-style: none;
}

.faq-tabs::-webkit-scrollbar {
    display: none;
}

.faq-tab-btn {
    flex-shrink: 0;
    padding: 10px 22px;
    border: none;
    border-radius: 12px;
    background: transparent;
    color: rgba(255, 255, 255, 0.5);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    font-family: 'Poppins', sans-serif;
    display: flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
}

.faq-tab-btn .tab-icon {
    font-size: 16px;
}

.faq-tab-btn .tab-label {
    font-size: 13px;
}

.faq-tab-btn .tab-count {
    background: rgba(255, 255, 255, 0.06);
    padding: 0 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.3);
}

.faq-tab-btn:hover {
    background: rgba(255, 255, 255, 0.05);
    color: rgba(255, 255, 255, 0.8);
}

.faq-tab-btn.active {
    background: linear-gradient(135deg, rgba(255, 193, 7, 0.2), rgba(255, 193, 7, 0.05));
    color: #ffc107;
    box-shadow: 0 4px 20px rgba(255, 193, 7, 0.08);
}

.faq-tab-btn.active .tab-count {
    background: rgba(255, 193, 7, 0.15);
    color: #ffc107;
}

/* ===== TAB CONTENT ===== */
.faq-tab-content {
    display: block;
}

.faq-tab-panel {
    display: none;
    animation: fadeIn 0.4s ease;
}

.faq-tab-panel.active {
    display: block;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* ============================================================
   ===== FAQ CATEGORY SECTION (ভিতরের বক্স) =====
   ============================================================ */

.faq-category-section {
    background: rgba(255, 255, 255, 0.04);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 30px 35px;
    border: 1px solid rgba(255, 255, 255, 0.06);
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.08);
}

.faq-category-section .section-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 2px solid rgba(255, 255, 255, 0.05);
}

.faq-category-section .section-header .section-icon {
    font-size: 22px;
}

.faq-category-section .section-header h2 {
    font-size: 18px;
    font-weight: 700;
    color: #ffffff;
    margin: 0;
}

.faq-category-section .section-header .section-badge {
    font-size: 11px;
    background: rgba(255, 255, 255, 0.06);
    padding: 2px 14px;
    border-radius: 20px;
    color: rgba(255, 255, 255, 0.4);
    font-weight: 500;
}

/* ===== FAQ ACCORDION ===== */
.faq-accordion {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.faq-item {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.05);
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.3s ease;
}

.faq-item:hover {
    border-color: rgba(255, 193, 7, 0.12);
    background: rgba(255, 255, 255, 0.03);
}

.faq-item.active {
    border-color: rgba(255, 193, 7, 0.2);
    background: rgba(255, 193, 7, 0.04);
}

.faq-question {
    padding: 14px 18px;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    transition: all 0.3s ease;
    user-select: none;
}

.faq-question:hover {
    background: rgba(255, 255, 255, 0.02);
}

.faq-question .question-text {
    font-size: 14px;
    font-weight: 600;
    color: #ffffff;
    flex: 1;
    line-height: 1.4;
}

.faq-question .question-icon {
    font-size: 14px;
    color: rgba(255, 255, 255, 0.3);
    transition: all 0.3s ease;
    flex-shrink: 0;
    width: 28px;
    height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.03);
}

.faq-item.active .faq-question .question-icon {
    color: #ffc107;
    transform: rotate(180deg);
    background: rgba(255, 193, 7, 0.08);
}

.faq-answer {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.faq-answer-inner {
    padding: 0 18px 18px;
    font-size: 14px;
    line-height: 1.8;
    color: rgba(255, 255, 255, 0.7);
}

/* ===== CONTACT BOX ===== */
.faq-contact-box {
    margin-top: 30px;
    padding: 25px 30px;
    background: rgba(255, 193, 7, 0.05);
    border-radius: 16px;
    border: 1px solid rgba(255, 193, 7, 0.08);
    text-align: center;
    transition: all 0.3s ease;
}

.faq-contact-box:hover {
    background: rgba(255, 193, 7, 0.08);
    border-color: rgba(255, 193, 7, 0.15);
}

.faq-contact-box p {
    color: rgba(255, 255, 255, 0.8);
    font-size: 15px;
    margin-bottom: 5px;
}

.faq-contact-box .contact-links {
    color: rgba(255, 255, 255, 0.6);
    font-size: 13px;
}

.faq-contact-box .contact-links a {
    color: #ffc107;
    font-weight: 600;
    text-decoration: none;
    transition: 0.3s;
}

.faq-contact-box .contact-links a:hover {
    color: #fff;
    text-decoration: underline;
}

/* ===== EMPTY STATE ===== */
.faq-empty-state {
    text-align: center;
    padding: 60px 20px;
    color: rgba(255, 255, 255, 0.4);
}

.faq-empty-state i {
    font-size: 48px;
    display: block;
    margin-bottom: 15px;
    color: rgba(255, 255, 255, 0.06);
}

.faq-empty-state p {
    font-size: 16px;
}

/* ============================================================ */
/* ===== RESPONSIVE ===== */
/* ============================================================ */

@media (max-width: 1200px) {
    .container-main { padding: 0 20px; }
}

@media (max-width: 992px) {
    .container-main { padding: 0 15px !important; }
    .faq-page .page-banner { padding: 20px 25px; }
    .faq-page .page-banner h1 { font-size: 22px; }
    .faq-category-section { padding: 25px 20px; }
    .faq-question { padding: 12px 16px; }
    .faq-question .question-text { font-size: 13px; }
    .faq-answer-inner { padding: 0 16px 16px; font-size: 13px; }
    .faq-tab-btn { padding: 8px 16px; font-size: 12px; }
}

@media (max-width: 768px) {
    .container-main { padding: 0 16px !important; }
    .faq-page { padding: 15px 0 30px; }
    .faq-page .page-banner { 
        padding: 18px 20px;
        border-radius: 12px;
    }
    .faq-page .page-banner h1 { 
        font-size: 20px; 
    }
    .faq-page .page-banner p { 
        font-size: 13px; 
    }
    .faq-page .page-banner .last-updated { 
        font-size: 10px; 
        padding: 2px 12px;
    }
    .faq-category-section { 
        padding: 18px 16px; 
        border-radius: 14px;
    }
    .faq-category-section .section-header h2 { 
        font-size: 16px; 
    }
    .faq-question { padding: 10px 14px; }
    .faq-question .question-text { font-size: 13px; }
    .faq-answer-inner { padding: 0 14px 14px; font-size: 13px; }
    .faq-tab-btn { 
        padding: 6px 14px; 
        font-size: 11px; 
    }
    .faq-tab-btn .tab-label { font-size: 11px; }
    .faq-tab-btn .tab-icon { font-size: 14px; }
    .lang-switcher a { 
        padding: 6px 16px; 
        font-size: 12px; 
    }
    .faq-contact-box { padding: 18px 20px; }
}

@media (max-width: 576px) {
    .container-main { padding: 0 14px !important; }
    .faq-page .page-banner { 
        padding: 14px 16px;
        border-radius: 10px;
    }
    .faq-page .page-banner h1 { 
        font-size: 18px; 
    }
    .faq-page .page-banner p { 
        font-size: 12px; 
    }
    .faq-page .page-banner .last-updated { 
        font-size: 9px; 
        padding: 2px 10px;
    }
    .faq-category-section { 
        padding: 14px 12px; 
        border-radius: 10px;
    }
    .faq-category-section .section-header h2 { 
        font-size: 14px; 
    }
    .faq-category-section .section-header .section-icon {
        font-size: 18px;
    }
    .faq-question { padding: 8px 12px; }
    .faq-question .question-text { font-size: 12px; }
    .faq-answer-inner { padding: 0 12px 12px; font-size: 12px; line-height: 1.7; }
    .faq-tab-btn { 
        padding: 5px 12px; 
        font-size: 10px; 
    }
    .faq-tab-btn .tab-label { font-size: 10px; }
    .faq-tab-btn .tab-icon { font-size: 13px; }
    .faq-tab-btn .tab-count { font-size: 9px; padding: 0 8px; }
    .lang-switcher a { 
        padding: 4px 12px; 
        font-size: 11px; 
    }
    .faq-contact-box { padding: 14px 16px; }
    .faq-contact-box p { font-size: 13px; }
}
</style>

<!-- ============================================================ -->
<!-- ===== MAIN CONTENT ===== -->
<!-- ============================================================ -->

<div class="faq-page">
    <div class="container-main">
        
        <!-- ===== LANGUAGE SWITCHER ===== -->
        <div class="lang-switcher-wrapper">
            <div class="lang-switcher">
                <a href="?lang=bn" class="<?php echo $lang === 'bn' ? 'active' : ''; ?>">বাংলা</a>
                <a href="?lang=en" class="<?php echo $lang === 'en' ? 'active' : ''; ?>">ENG</a>
            </div>
        </div>
        
        <!-- ===== PAGE BANNER ===== -->
        <div class="page-banner">
            <h1><i class="fas fa-question-circle"></i> <?php echo $t['page_title']; ?></h1>
            <p><?php echo $t['page_subtitle']; ?></p>
            <div class="last-updated">
                <i class="fas fa-calendar-alt"></i> <?php echo $t['last_updated']; ?>: <?php echo date('F d, Y'); ?>
            </div>
        </div>
        
        <!-- ===== SIMPLE TAB SYSTEM ===== -->
        <?php
        // Calculate total FAQs
        $total_faqs = 0;
        foreach ($faqs_by_category as $cat) {
            $total_faqs += count($cat);
        }
        ?>
        
        <div class="faq-tab-wrapper">
            <!-- Tab Buttons -->
            <div class="faq-tabs" id="faqTabs">
                <button class="faq-tab-btn active" data-tab="all">
                    <span class="tab-icon">📋</span>
                    <span class="tab-label"><?php echo $t['all_questions']; ?></span>
                    <span class="tab-count"><?php echo $total_faqs; ?></span>
                </button>
                <?php foreach ($categories as $cat): ?>
                    <?php if (isset($faqs_by_category[$cat]) && count($faqs_by_category[$cat]) > 0): ?>
                        <button class="faq-tab-btn" data-tab="<?php echo $cat; ?>">
                            <span class="tab-icon"><?php echo $category_icons[$cat] ?? '📌'; ?></span>
                            <span class="tab-label"><?php echo $cat_labels[$cat] ?? ucfirst($cat); ?></span>
                            <span class="tab-count"><?php echo count($faqs_by_category[$cat]); ?></span>
                        </button>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            
            <!-- Tab Content -->
            <div class="faq-tab-content">
                
                <!-- All Tab Panel -->
                <div class="faq-tab-panel active" id="panel-all">
                    <?php if ($total_faqs > 0): ?>
                        <?php foreach ($categories as $cat): ?>
                            <?php if (!isset($faqs_by_category[$cat]) || count($faqs_by_category[$cat]) === 0) continue; ?>
                            <div class="faq-category-section" data-category="<?php echo $cat; ?>" style="margin-bottom:20px;">
                                <div class="section-header">
                                    <span class="section-icon"><?php echo $category_icons[$cat] ?? '📌'; ?></span>
                                    <h2><?php echo $cat_labels[$cat] ?? ucfirst($cat); ?></h2>
                                    <span class="section-badge"><?php echo count($faqs_by_category[$cat]); ?> questions</span>
                                </div>
                                <div class="faq-accordion">
                                    <?php foreach ($faqs_by_category[$cat] as $faq): ?>
                                        <div class="faq-item">
                                            <div class="faq-question" onclick="toggleFAQ(this)">
                                                <span class="question-text">
                                                    <?php echo $lang === 'bn' ? htmlspecialchars($faq['question_bn']) : htmlspecialchars($faq['question_en']); ?>
                                                </span>
                                                <span class="question-icon"><i class="fas fa-chevron-down"></i></span>
                                            </div>
                                            <div class="faq-answer">
                                                <div class="faq-answer-inner">
                                                    <?php echo nl2br($lang === 'bn' ? $faq['answer_bn'] : $faq['answer_en']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="faq-empty-state">
                            <i class="fas fa-question-circle"></i>
                            <p><?php echo $t['no_faqs']; ?></p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Individual Category Panels -->
                <?php foreach ($categories as $cat): ?>
                    <?php if (isset($faqs_by_category[$cat]) && count($faqs_by_category[$cat]) > 0): ?>
                        <div class="faq-tab-panel" id="panel-<?php echo $cat; ?>">
                            <div class="faq-category-section" data-category="<?php echo $cat; ?>">
                                <div class="section-header">
                                    <span class="section-icon"><?php echo $category_icons[$cat] ?? '📌'; ?></span>
                                    <h2><?php echo $cat_labels[$cat] ?? ucfirst($cat); ?></h2>
                                    <span class="section-badge"><?php echo count($faqs_by_category[$cat]); ?> questions</span>
                                </div>
                                <div class="faq-accordion">
                                    <?php foreach ($faqs_by_category[$cat] as $faq): ?>
                                        <div class="faq-item">
                                            <div class="faq-question" onclick="toggleFAQ(this)">
                                                <span class="question-text">
                                                    <?php echo $lang === 'bn' ? htmlspecialchars($faq['question_bn']) : htmlspecialchars($faq['question_en']); ?>
                                                </span>
                                                <span class="question-icon"><i class="fas fa-chevron-down"></i></span>
                                            </div>
                                            <div class="faq-answer">
                                                <div class="faq-answer-inner">
                                                    <?php echo nl2br($lang === 'bn' ? $faq['answer_bn'] : $faq['answer_en']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
                
            </div>
        </div>
        
        <!-- ===== STILL HAVE QUESTIONS? ===== -->
        <div class="faq-contact-box">
            <p>
                <i class="fas fa-question-circle" style="color: #ffc107;"></i> 
                <?php echo $t['still_questions']; ?>
            </p>
            <div class="contact-links">
                <a href="<?php echo $base_url; ?>/contact"><?php echo $t['contact_us']; ?></a> 
                <?php echo $lang === 'bn' ? 'বা' : 'or'; ?> 
                <a href="tel:+8801815115533"><?php echo $t['call_us']; ?></a>
            </div>
        </div>
        
    </div>
</div>

<!-- ============================================================ -->
<!-- ===== INCLUDE FOOTER ===== -->
<!-- ============================================================ -->

<?php include __DIR__ . '/../../includes/footer.php'; ?>

<script>
// =============================================================
// ===== FAQ ACCORDION TOGGLE =====
// =============================================================

function toggleFAQ(element) {
    const item = element.closest('.faq-item');
    const isActive = item.classList.contains('active');
    
    // Close all FAQ items in the same section
    const parentSection = item.closest('.faq-category-section');
    if (parentSection) {
        parentSection.querySelectorAll('.faq-item').forEach(function(el) {
            if (el !== item) {
                el.classList.remove('active');
                const answer = el.querySelector('.faq-answer');
                if (answer) {
                    answer.style.maxHeight = null;
                }
            }
        });
    }
    
    // Toggle current item
    item.classList.toggle('active');
    const answer = item.querySelector('.faq-answer');
    if (answer) {
        if (item.classList.contains('active')) {
            answer.style.maxHeight = answer.scrollHeight + 'px';
        } else {
            answer.style.maxHeight = null;
        }
    }
}

// =============================================================
// ===== TAB SYSTEM =====
// =============================================================

document.querySelectorAll('.faq-tab-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        // Remove active from all tabs
        document.querySelectorAll('.faq-tab-btn').forEach(function(b) {
            b.classList.remove('active');
        });
        this.classList.add('active');
        
        // Hide all panels
        document.querySelectorAll('.faq-tab-panel').forEach(function(panel) {
            panel.classList.remove('active');
        });
        
        // Show selected panel
        const tabId = this.dataset.tab;
        const targetPanel = document.getElementById('panel-' + tabId);
        if (targetPanel) {
            targetPanel.classList.add('active');
        }
    });
});

// =============================================================
// ===== OPEN FAQ FROM URL HASH =====
// =============================================================

document.addEventListener('DOMContentLoaded', function() {
    const hash = window.location.hash;
    if (hash) {
        const targetId = hash.replace('#', '');
        
        // Check if it's a category
        const validCategories = ['ordering', 'payment', 'shipping', 'returns', 'account'];
        if (validCategories.includes(targetId)) {
            // Find and click the corresponding tab
            const tabBtn = document.querySelector('.faq-tab-btn[data-tab="' + targetId + '"]');
            if (tabBtn) {
                setTimeout(function() {
                    tabBtn.click();
                }, 300);
                
                // Scroll to content
                setTimeout(function() {
                    document.querySelector('.faq-tab-wrapper').scrollIntoView({ behavior: 'smooth' });
                }, 500);
            }
        }
    }
});
</script>