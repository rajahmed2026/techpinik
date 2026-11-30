<?php
// ============================================================
// SHOP BY CATEGORY - Reusable Component (Original Design)
// Usage: include from any page
// ============================================================

// ===== ENSURE DEPENDENCIES =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$cat_base_url = rtrim(SITE_URL, '/');

// ===== DATABASE CONNECTION =====
if (!isset($conn) || !$conn) {
    if (!function_exists('getDB')) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
        require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
    }
    $conn = getDB();
}

// ============================================================
// FETCH FEATURED CATEGORIES
// ============================================================
$cat_items = [];
if (isset($conn) && $conn) {
    $cat_query = $conn->query("
        SELECT * 
        FROM featured_categories 
        WHERE status = 'active' 
        ORDER BY order_position ASC, id ASC 
        LIMIT 12
    ");
    if ($cat_query && $cat_query->num_rows > 0) {
        while ($row = $cat_query->fetch_assoc()) {
            $cat_items[] = $row;
        }
    }
}

// ===== UNIQUE ID =====
$cat_section_id = 'category-' . uniqid();
?>

<!-- ============================================================ -->
<!-- ===== SHOP BY CATEGORY ===== -->
<!-- ============================================================ -->
<div class="featured-category-section" data-cat-id="<?php echo $cat_section_id; ?>">
    <div class="container-main">
        <div class="section-header">
            <h2 class="section-title">Shop by Category</h2>
        </div>

        <div class="category-scroll-wrapper">
            <button class="scroll-arrow scroll-left" data-cat-scroll-left="<?php echo $cat_section_id; ?>">
                <i class="fas fa-chevron-left"></i>
            </button>

            <div class="category-grid-wrapper" id="<?php echo $cat_section_id; ?>-wrapper">
                <div class="category-grid" id="<?php echo $cat_section_id; ?>-grid">
                    <?php if (count($cat_items) > 0): ?>
                        <?php foreach ($cat_items as $cat):
                            // Build link URL
                            $cat_link = !empty($cat['custom_link'])
                                ? $cat['custom_link']
                                : $cat_base_url . '/shop?category=' . ($cat['slug'] ?? '');

                            // If relative link, prefix with base_url
                            if (strpos($cat_link, 'http') !== 0 && strpos($cat_link, '//') !== 0) {
                                $cat_link = $cat_base_url . '/' . ltrim($cat_link, '/');
                            }

                            // Image URL
                            $cat_image = !empty($cat['image'])
                                ? (strpos($cat['image'], 'http') === 0
                                    ? $cat['image']
                                    : $cat_base_url . '/' . ltrim($cat['image'], '/'))
                                : '';
                            $cat_name_esc = htmlspecialchars($cat['name'] ?? '', ENT_QUOTES, 'UTF-8');
                        ?>
                        <a href="<?php echo htmlspecialchars($cat_link, ENT_QUOTES, 'UTF-8'); ?>" class="category-item">
                            <?php if (!empty($cat_image)): ?>
                                <img src="<?php echo htmlspecialchars($cat_image, ENT_QUOTES, 'UTF-8'); ?>" 
                                     alt="<?php echo $cat_name_esc; ?>" 
                                     class="category-icon-img"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                <i class="fas fa-folder-open category-icon" style="display:none;"></i>
                            <?php else: ?>
                                <i class="fas fa-folder-open category-icon"></i>
                            <?php endif; ?>
                            <span><?php echo $cat_name_esc; ?></span>
                        </a>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <!-- ⚡ Fallback: Default categories if none in DB -->
                        <?php 
                        $default_cats = [
                            ['name' => 'Laptop',    'link' => 'shop?category=laptop',      'icon' => 'fa-laptop'],
                            ['name' => 'Desktop',   'link' => 'shop?category=desktop-pc',  'icon' => 'fa-desktop'],
                            ['name' => 'Mobile',    'link' => 'shop?category=mobile',      'icon' => 'fa-mobile-alt'],
                            ['name' => 'Headphone', 'link' => 'shop?category=headphone',   'icon' => 'fa-headphones'],
                            ['name' => 'Keyboard',  'link' => 'shop?category=keyboard',    'icon' => 'fa-keyboard'],
                            ['name' => 'Mouse',     'link' => 'shop?category=mouse',       'icon' => 'fa-mouse'],
                        ];
                        foreach ($default_cats as $cat): ?>
                        <a href="<?php echo $cat_base_url . '/' . $cat['link']; ?>" class="category-item">
                            <i class="fas <?php echo $cat['icon']; ?> category-icon"></i>
                            <span><?php echo htmlspecialchars($cat['name']); ?></span>
                        </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <button class="scroll-arrow scroll-right" data-cat-scroll-right="<?php echo $cat_section_id; ?>">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>
</div>

<style>
/* ============================================================ */
/* ===== SHOP BY CATEGORY - ORIGINAL DESIGN ===== */
/* ============================================================ */
.featured-category-section {
    width: 100%;
    padding: 30px 0;
    background: #f8f9fa;
    border-top: 1px solid #e8ecf1;
    border-bottom: 1px solid #e8ecf1;
    overflow: hidden;
}

.featured-category-section .container-main {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 30px;
    width: 100%;
}

/* ===== SECTION HEADER ===== */
.featured-category-section .section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
    padding-bottom: 12px;
    border-bottom: 3px solid #e8ecf1;
    flex-wrap: wrap;
    gap: 10px;
}

.featured-category-section .section-title {
    font-size: 24px;
    font-weight: 700;
    color: #ffb84d;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

/* ===== SCROLL WRAPPER ===== */
.category-scroll-wrapper {
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;
}

.category-grid-wrapper {
    flex: 1;
    overflow-x: auto;
    overflow-y: hidden;
    scroll-behavior: smooth;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
}
.category-grid-wrapper::-webkit-scrollbar { display: none; }

.category-grid {
    display: flex;
    gap: 16px;
    flex-wrap: nowrap;
    width: max-content;
}

/* ===== CATEGORY ITEM ===== */
.category-item {
    background: #ffffff;
    border: 1px solid #e8ecf1;
    border-radius: 12px;
    padding: 16px 20px;
    text-align: center;
    transition: all 0.3s ease;
    text-decoration: none;
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 110px;
    min-height: 90px;
    flex-shrink: 0;
    justify-content: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.02);
}

.category-item:hover {
    transform: translateY(-4px);
    border-color: #ffb84d;
    box-shadow: 0 8px 25px rgba(13, 110, 253, 0.1);
    background: #f8f9ff;
}

.category-icon {
    font-size: 28px;
    color: #ffb84d;
    margin-bottom: 8px;
    display: block;
}

.category-icon-img {
    width: 44px;
    height: 44px;
    object-fit: contain;
    margin-bottom: 8px;
}

.category-item span {
    font-size: 13px;
    font-weight: 600;
    color: #ffb84d;
    line-height: 1.3;
}

/* ===== SCROLL ARROWS ===== */
.scroll-arrow {
    background: #ffffff;
    border: 1px solid #e8ecf1;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    color: #ffb84d;
    font-size: 16px;
    flex-shrink: 0;
    z-index: 10;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.scroll-arrow:hover {
    background: #ffb84d;
    color: #fff;
    border-color: #ffb84d;
    transform: scale(1.05);
}

/* ============================================================ */
/* ===== RESPONSIVE ===== */
/* ============================================================ */
@media (max-width: 1200px) {
    .featured-category-section .container-main { padding: 0 20px; }
    .category-item { min-width: 100px; padding: 14px 16px; }
}

@media (max-width: 992px) {
    .featured-category-section .container-main { padding: 0 15px; }
    .featured-category-section .section-title { font-size: 20px; }
    .category-item { min-width: 95px; padding: 14px 15px; }
    .category-icon { font-size: 24px; }
    .category-icon-img { width: 38px; height: 38px; }
    .category-item span { font-size: 12px; }
}

@media (max-width: 768px) {
    .featured-category-section { padding: 20px 0; }
    .featured-category-section .container-main { padding: 0 12px; }
    .featured-category-section .section-header { margin-bottom: 16px; padding-bottom: 10px; }
    .featured-category-section .section-title { font-size: 18px; }

    .category-scroll-wrapper { gap: 8px; }
    .category-grid { gap: 10px; }

    .category-item {
        min-width: 80px;
        min-height: 75px;
        padding: 12px 14px;
        border-radius: 10px;
    }

    .category-icon { font-size: 22px; margin-bottom: 6px; }
    .category-icon-img { width: 32px; height: 32px; margin-bottom: 6px; }
    .category-item span { font-size: 11px; }

    .scroll-arrow {
        display: flex;
        width: 32px;
        height: 32px;
        font-size: 14px;
    }
}

@media (max-width: 576px) {
    .featured-category-section .container-main { padding: 0 10px; }
    .featured-category-section .section-title { font-size: 16px; }
    .category-grid { gap: 8px; }

    .category-item {
        min-width: 70px;
        min-height: 65px;
        padding: 10px 8px;
        border-radius: 8px;
    }

    .category-icon { font-size: 18px; margin-bottom: 5px; }
    .category-icon-img { width: 28px; height: 28px; margin-bottom: 5px; }
    .category-item span { font-size: 10px; }

    .scroll-arrow {
        width: 28px;
        height: 28px;
        font-size: 12px;
    }
}

@media (max-width: 400px) {
    .featured-category-section .container-main { padding: 0 8px; }
    .featured-category-section .section-title { font-size: 14px; }
    .category-grid { gap: 6px; }

    .category-item {
        min-width: 60px;
        min-height: 55px;
        padding: 8px 6px;
    }

    .category-icon { font-size: 16px; }
    .category-icon-img { width: 24px; height: 24px; }
    .category-item span { font-size: 9px; }

    .scroll-arrow {
        width: 24px;
        height: 24px;
        font-size: 10px;
    }
}
</style>

<script>
/* ============================================================
   SHOP BY CATEGORY - Scroll handlers (namespaced)
   ============================================================ */
(function() {
    var sectionId = '<?php echo $cat_section_id; ?>';
    var wrapper = document.getElementById(sectionId + '-wrapper');
    var leftBtn = document.querySelector('[data-cat-scroll-left="' + sectionId + '"]');
    var rightBtn = document.querySelector('[data-cat-scroll-right="' + sectionId + '"]');

    if (!wrapper) return;

    var scrollAmount = 200;

    if (rightBtn) {
        rightBtn.addEventListener('click', function() {
            wrapper.scrollBy({ left: scrollAmount, behavior: 'smooth' });
        });
    }

    if (leftBtn) {
        leftBtn.addEventListener('click', function() {
            wrapper.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
        });
    }
})();
</script>