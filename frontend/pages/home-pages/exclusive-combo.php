<?php
// ============================================================
// EXCLUSIVE COMBO DEALS - Reusable Component
// ============================================================

if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$ec_base_url = rtrim(SITE_URL, '/');

if (!isset($conn) || !$conn) {
    if (!function_exists('getDB')) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
        require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
    }
    $conn = getDB();
}

// ============================================================
// ✅ BENGALI-SAFE URL HELPER
// ============================================================
if (!function_exists('ecProductUrl')) {
    function ecProductUrl($id, $name, $base_url = '') {
        if (empty($base_url)) $base_url = defined('SITE_URL') ? SITE_URL : '';
        $name = trim((string)$name);
        if ($name === '') return rtrim($base_url, '/') . '/detail?id=' . intval($id);
        
        if (function_exists('normalizer_normalize')) {
            $name = normalizer_normalize($name, Normalizer::FORM_C);
        }
        
        // শুধু A-Z ছোট হাতের
        $slug = preg_replace_callback('/[A-Z]/', function($m) { return strtolower($m[0]); }, $name);
        
        // ✅ \p{M} — বাংলা matra
        $slug = preg_replace('/[^\p{L}\p{M}\p{N}\s-]+/u', '', $slug);
        $slug = preg_replace('/[\s-]+/u', '-', $slug);
        $slug = trim($slug, '-');
        
        if ($slug === '') return rtrim($base_url, '/') . '/detail?id=' . intval($id);
        return rtrim($base_url, '/') . '/detail/' . $slug;
    }
}

// ============================================================
// FETCH COMBO PRODUCTS
// ============================================================
$ec_products = [];
if (isset($conn) && $conn) {
    $ec_combo_cat_id = 0;
    $ec_cat_check = $conn->query("SELECT id FROM categories WHERE slug = 'combo' AND status = 'active' LIMIT 1");
    if ($ec_cat_check && $ec_cat_check->num_rows > 0) {
        $ec_cat_row = $ec_cat_check->fetch_assoc();
        $ec_combo_cat_id = (int)$ec_cat_row['id'];
    }
    if ($ec_combo_cat_id > 0) {
        $ec_query = "SELECT p.id, p.name, p.price, p.compare_price, 
            (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
            FROM products p 
            WHERE p.status = 'active' AND p.category_id = $ec_combo_cat_id 
            ORDER BY p.created_at DESC LIMIT 6";
        $ec_result = $conn->query($ec_query);
        if ($ec_result && $ec_result->num_rows > 0) {
            while ($row = $ec_result->fetch_assoc()) $ec_products[] = $row;
        }
    }
}

if (empty($ec_products)) {
    $ec_products = [
        ['id' => 1, 'name' => 'Shahi Masala & Lychee Honey Sachet Combo', 'price' => 1500, 'compare_price' => 1740, 'primary_image' => null, 'image_fallback' => $ec_base_url . '/assets/images/combo-1.png'],
        ['id' => 2, 'name' => 'Kala Bhuna & Lychee Honey Sachet Combo', 'price' => 1500, 'compare_price' => 1740, 'primary_image' => null, 'image_fallback' => $ec_base_url . '/assets/images/combo-2.png'],
        ['id' => 3, 'name' => 'Mustard Oil & Lychee Honey Sachet Combo', 'price' => 1750, 'compare_price' => 1940, 'primary_image' => null, 'image_fallback' => $ec_base_url . '/assets/images/combo-3.png'],
        ['id' => 4, 'name' => 'Black Cumin Seed Oil & Lychee Honey Sachet', 'price' => 2500, 'compare_price' => 2740, 'primary_image' => null, 'image_fallback' => $ec_base_url . '/assets/images/combo-4.png'],
        ['id' => 5, 'name' => 'Longjing Green Tea & Black Seed Honey Sachet', 'price' => 1600, 'compare_price' => 1760, 'primary_image' => null, 'image_fallback' => $ec_base_url . '/assets/images/combo-5.png'],
    ];
}

$ec_section_id = 'combo-' . uniqid();
?>

<div class="ec-section" data-ec-id="<?php echo $ec_section_id; ?>">
    <div class="ec-container">
        <div class="ec-section-header">
            <h2 class="ec-section-title">Exclusive Combo Deals</h2>
            <a href="<?php echo $ec_base_url; ?>/combo" class="ec-view-all-btn">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="ec-grid">
            <?php foreach ($ec_products as $combo):
                $ec_link = ecProductUrl($combo['id'], $combo['name'] ?? '', $ec_base_url);

                if (!empty($combo['primary_image'])) {
                    $ec_image = (strpos($combo['primary_image'], 'http') === 0)
                        ? $combo['primary_image']
                        : $ec_base_url . '/' . ltrim($combo['primary_image'], '/');
                } elseif (!empty($combo['image_fallback'])) {
                    $ec_image = $combo['image_fallback'];
                } else {
                    $ec_image = $ec_base_url . '/assets/images/no-image.png';
                }

                $ec_discount = 0;
                if (!empty($combo['compare_price']) && $combo['compare_price'] > $combo['price']) {
                    $ec_discount = round((($combo['compare_price'] - $combo['price']) / $combo['compare_price']) * 100);
                }

                $ec_name_esc = htmlspecialchars($combo['name'] ?? 'Product', ENT_QUOTES, 'UTF-8');
                $ec_link_esc = htmlspecialchars($ec_link, ENT_QUOTES, 'UTF-8');
            ?>
            <div class="ec-card" 
                 data-no-fix="1"
                 data-product-id="<?php echo (int)$combo['id']; ?>"
                 data-url="<?php echo $ec_link_esc; ?>">
                <?php if ($ec_discount > 0): ?>
                <div class="ec-badge">Save <?php echo (int)$ec_discount; ?>%</div>
                <?php endif; ?>

                <div class="ec-img">
                    <img src="<?php echo htmlspecialchars($ec_image, ENT_QUOTES, 'UTF-8'); ?>" 
                         alt="<?php echo $ec_name_esc; ?>" 
                         onerror="this.src='<?php echo $ec_base_url; ?>/assets/images/no-image.png'">
                </div>

                <div class="ec-info">
                    <h4 class="ec-name"><?php echo $ec_name_esc; ?></h4>
                    <div class="ec-price">
                        <span class="ec-current">৳<?php echo number_format((float)$combo['price'], 0); ?></span>
                        <?php if (!empty($combo['compare_price']) && $combo['compare_price'] > $combo['price']): ?>
                        <span class="ec-old">৳<?php echo number_format((float)$combo['compare_price'], 0); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
.ec-section { padding: 40px 0; background: #ffffff; overflow: hidden; }
.ec-section .ec-container { max-width: 1400px; margin: 0 auto; padding: 0 30px; width: 100%; }
.ec-section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; padding-bottom: 12px; border-bottom: 3px solid #e8ecf1; flex-wrap: wrap; gap: 10px; }
.ec-section-title { font-size: 24px; font-weight: 700; color: #ffb84d; margin: 0; display: flex; align-items: center; gap: 10px; }
.ec-view-all-btn { background: #ffb84d; color: #fff; border: none; padding: 8px 22px; border-radius: 30px; font-size: 13px; font-weight: 600; text-decoration: none; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; }
.ec-view-all-btn:hover { background: #0b5ed7; color: #fff; transform: translateY(-2px); box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3); }
.ec-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 18px; }
.ec-card { background: #ffffff; border-radius: 14px; overflow: hidden; border: 1px solid #e8ecf1; transition: all 0.3s ease; cursor: pointer; box-shadow: 0 2px 8px rgba(0,0,0,0.04); position: relative; display: flex; flex-direction: column; }
.ec-card:hover { transform: translateY(-6px); box-shadow: 0 12px 40px rgba(13, 110, 253, 0.12); border-color: #ffb84d; }
.ec-badge { position: absolute; top: 10px; right: 10px; background: linear-gradient(135deg, #dc3545, #e74c3c); color: #fff; padding: 4px 12px; border-radius: 20px; font-size: 10px; font-weight: 700; z-index: 2; box-shadow: 0 2px 10px rgba(220, 53, 69, 0.3); letter-spacing: 0.2px; }
.ec-img { width: 100%; height: 170px; display: flex; align-items: center; justify-content: center; padding: 12px; overflow: hidden; }
.ec-img img { max-width: 80%; max-height: 80%; object-fit: contain; transition: transform 0.4s ease; }
.ec-card:hover .ec-img img { transform: scale(1.05); }
.ec-info { padding: 12px 14px 16px; text-align: center; display: flex; flex-direction: column; flex: 1; }
.ec-name { font-size: 12.5px; font-weight: 600; color: #1a1a2e; margin: 0 0 8px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 34px; line-height: 1.3; flex: 1; }
.ec-price { display: flex; align-items: center; justify-content: center; gap: 8px; margin-bottom: 0; flex-wrap: wrap; }
.ec-current { font-size: 16px; font-weight: 700; color: #dc3545; }
.ec-old { font-size: 12px; color: #999; text-decoration: line-through; }
@media (max-width: 1200px) { .ec-section .ec-container { padding: 0 20px; } .ec-grid { grid-template-columns: repeat(4, 1fr); gap: 16px; } .ec-img { height: 155px; } .ec-name { font-size: 12px; } .ec-current { font-size: 15px; } }
@media (max-width: 992px) { .ec-section .ec-container { padding: 0 15px; } .ec-grid { grid-template-columns: repeat(3, 1fr); gap: 14px; } .ec-img { height: 145px; padding: 10px; } .ec-section-title { font-size: 20px; } }
@media (max-width: 768px) { .ec-section { padding: 25px 0; } .ec-section .ec-container { padding: 0 12px; } .ec-section-header { margin-bottom: 16px; padding-bottom: 10px; } .ec-section-title { font-size: 18px; } .ec-view-all-btn { font-size: 11px; padding: 5px 14px; } .ec-grid { grid-template-columns: repeat(3, 1fr); gap: 8px; } .ec-card { border-radius: 10px; } .ec-badge { font-size: 8px; padding: 2px 7px; top: 5px; right: 5px; } .ec-img { height: 85px; padding: 6px; } .ec-info { padding: 8px 6px 10px; } .ec-name { font-size: 10px; min-height: 26px; margin-bottom: 5px; } .ec-current { font-size: 12px; } .ec-old { font-size: 9px; } .ec-price { gap: 5px; } }
@media (max-width: 576px) { .ec-section .ec-container { padding: 0 10px; } .ec-grid { grid-template-columns: repeat(3, 1fr); gap: 6px; } .ec-img { height: 75px; padding: 5px; } .ec-name { font-size: 9px; min-height: 24px; } .ec-current { font-size: 11px; } }
@media (max-width: 400px) { .ec-grid { gap: 5px; } .ec-img { height: 65px; padding: 4px; } .ec-name { font-size: 8px; min-height: 22px; } .ec-current { font-size: 10px; } .ec-badge { font-size: 7px; padding: 2px 6px; } }
</style>

<script>
(function() {
    function attachComboHandlers() {
        document.querySelectorAll('.ec-card[data-url]').forEach(function(card) {
            if (card.dataset.comboBound === '1') return;
            card.dataset.comboBound = '1';
            card.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var url = card.getAttribute('data-url');
                if (url) window.location.href = url;
            });
        });
    }
    document.addEventListener('DOMContentLoaded', attachComboHandlers);
    setTimeout(attachComboHandlers, 300);
    setTimeout(attachComboHandlers, 1000);
})();
</script>