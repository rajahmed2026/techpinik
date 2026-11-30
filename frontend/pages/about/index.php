<?php
// =============================================
// TECH PINIK - ABOUT PAGE (FULLY RESPONSIVE - SHOP STYLE)
// =============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';

// ===== DATABASE CONNECTION =====
$conn = getDB();

// ===== SITE_URL =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$base_url = rtrim(SITE_URL, '/');

// ===== INCLUDE HEADER & NAVBAR =====
include __DIR__ . '/../../includes/header-middle.php';
include __DIR__ . '/../../includes/navbar.php';

// ===== FETCH ABOUT US CONTENT =====
$about_query = $conn->query("SELECT * FROM about_us WHERE id = 1");
$about = [];
if ($about_query && $about_query->num_rows > 0) {
    $about = $about_query->fetch_assoc();
}

// ===== DEFAULT CONTENT =====
if (empty($about)) {
    $about = [
        'title' => 'About Us',
        'heading' => 'About TechPinik',
        'content' => '<p>TechPinik is a leading IT solution provider in Bangladesh, dedicated to delivering high-quality tech products and exceptional customer service.</p>',
        'mission_text' => 'To provide high-quality tech products at affordable prices while ensuring customer satisfaction.',
        'vision_text' => 'To become the most trusted IT solution provider in Bangladesh.',
        'values_text' => 'Integrity, Quality, Innovation, Customer First',
        'image' => '',
        'video_url' => ''
    ];
}

// ===== DECODE JSON FIELDS =====
$why_choose_us = [];
$stats = [];
$team_members = [];

if (!empty($about['why_choose_us'])) {
    $why_choose_us = json_decode($about['why_choose_us'], true);
}
if (!empty($about['stats'])) {
    $stats = json_decode($about['stats'], true);
}
if (!empty($about['team_members'])) {
    $team_members = json_decode($about['team_members'], true);
}

// ===== DEFAULT VALUES =====
if (!is_array($why_choose_us) || empty($why_choose_us)) {
    $why_choose_us = [
        ['icon' => 'fa-truck-fast', 'title' => 'Fast Delivery', 'description' => 'Free delivery on orders over ৳5000'],
        ['icon' => 'fa-rotate-left', 'title' => 'Easy Returns', 'description' => '7 days return policy'],
        ['icon' => 'fa-lock', 'title' => 'Secure Payment', 'description' => '100% secure payment'],
        ['icon' => 'fa-headset', 'title' => '24/7 Support', 'description' => 'Dedicated customer support']
    ];
}

if (!is_array($stats) || empty($stats)) {
    $stats = [
        ['number' => '5000+', 'label' => 'Happy Customers'],
        ['number' => '1000+', 'label' => 'Products Sold'],
        ['number' => '50+', 'label' => 'Brand Partners'],
        ['number' => '24/7', 'label' => 'Support Available']
    ];
}

if (!is_array($team_members) || empty($team_members)) {
    $team_members = [
        ['name' => 'John Doe', 'position' => 'CEO & Founder', 'bio' => 'Tech enthusiast with 15+ years experience'],
        ['name' => 'Jane Smith', 'position' => 'Operations Manager', 'bio' => 'Expert in supply chain management']
    ];
}

$values_array = !empty($about['values_text']) ? array_map('trim', explode(',', $about['values_text'])) : [];
?>

<!-- ===== META VIEWPORT ===== -->
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">

<!-- ============================================= -->
<!-- ===== ABOUT PAGE - SHOP STYLE ===== -->
<!-- ============================================= -->
<div class="about-page-wrap">
    <div class="about-container">

        <!-- ===== HERO HEADER ===== -->
        <div class="about-hero">
            <div class="about-hero-content">
                <h1>About Us</h1>
                <div class="about-breadcrumb">
                    <a href="<?php echo $base_url; ?>/">Home</a>
                    <span>/</span>
                    <span>About Us</span>
                </div>
            </div>
        </div>

        <!-- ===== STORY ===== -->
        <div class="about-story">
            <div class="about-story-grid">
                <div class="about-story-text">
                    <span class="about-tag">Our Story</span>
                    <h2>Who We Are</h2>
                    <div class="about-story-content">
                        <?php echo $about['content'] ?? '<p>TechPinik is a leading IT solution provider in Bangladesh, dedicated to delivering high-quality tech products and exceptional customer service.</p><p>Our journey began with a simple mission: to make quality technology accessible to everyone.</p>'; ?>
                    </div>
                    <div class="about-features">
                        <span><i class="fas fa-check-circle"></i> 100% Genuine</span>
                        <span><i class="fas fa-check-circle"></i> Best Price</span>
                        <span><i class="fas fa-check-circle"></i> Expert Support</span>
                    </div>
                </div>
                <?php if (!empty($about['image'])): ?>
                <div class="about-story-image">
                    <img src="<?php echo $base_url . '/' . ltrim($about['image'], '/'); ?>" alt="About TechPinik">
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ===== MISSION & VISION ===== -->
        <div class="about-mv">
            <div class="about-mv-grid">
                <div class="about-mv-card mission">
                    <div class="about-mv-icon"><i class="fas fa-bullseye"></i></div>
                    <h3>Our Mission</h3>
                    <p><?php echo htmlspecialchars($about['mission_text'] ?? 'To provide high-quality tech products at affordable prices.'); ?></p>
                </div>
                <div class="about-mv-card vision">
                    <div class="about-mv-icon"><i class="fas fa-eye"></i></div>
                    <h3>Our Vision</h3>
                    <p><?php echo htmlspecialchars($about['vision_text'] ?? 'To become the most trusted IT solution provider in Bangladesh.'); ?></p>
                </div>
            </div>
        </div>

        <!-- ===== VALUES ===== -->
        <?php if (!empty($values_array)): ?>
        <div class="about-values">
            <div class="about-section-header">
                <span class="about-tag">What We Believe</span>
                <h2>Our Core Values</h2>
                <p>The principles that guide everything we do</p>
            </div>
            <div class="about-values-grid">
                <?php foreach ($values_array as $value): ?>
                <div class="about-value-card">
                    <div class="about-value-icon"><i class="fas fa-gem"></i></div>
                    <h4><?php echo htmlspecialchars(trim($value)); ?></h4>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== WHY CHOOSE US ===== -->
        <div class="about-why">
            <div class="about-section-header">
                <span class="about-tag">Why Choose Us</span>
                <h2>What Makes Us Different</h2>
                <p>We go above and beyond to serve you better</p>
            </div>
            <div class="about-why-grid">
                <?php foreach ($why_choose_us as $feature): ?>
                <div class="about-why-card">
                    <div class="about-why-icon"><i class="fas <?php echo $feature['icon'] ?? 'fa-star'; ?>"></i></div>
                    <h3><?php echo htmlspecialchars($feature['title'] ?? ''); ?></h3>
                    <p><?php echo htmlspecialchars($feature['description'] ?? ''); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ===== STATS ===== -->
        <div class="about-stats">
            <div class="about-stats-grid">
                <?php foreach ($stats as $stat): 
                    $number = preg_replace('/[^0-9]/', '', $stat['number'] ?? '0');
                    $symbol = preg_replace('/[0-9]/', '', $stat['number'] ?? '');
                ?>
                <div class="about-stat">
                    <div class="about-stat-number"><span class="counter" data-target="<?php echo $number; ?>">0</span><?php echo htmlspecialchars($symbol); ?></div>
                    <div class="about-stat-label"><?php echo htmlspecialchars($stat['label'] ?? ''); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ===== TEAM ===== -->
        <?php if (!empty($team_members) && is_array($team_members)): ?>
        <div class="about-team">
            <div class="about-section-header">
                <span class="about-tag">Meet The Team</span>
                <h2>Our Leadership</h2>
                <p>The people behind our success</p>
            </div>
            <div class="about-team-grid">
                <?php foreach (array_slice($team_members, 0, 4) as $member): ?>
                <div class="about-team-card">
                    <div class="about-avatar"><i class="fas fa-user-tie"></i></div>
                    <h3><?php echo htmlspecialchars($member['name'] ?? ''); ?></h3>
                    <div class="about-team-pos"><?php echo htmlspecialchars($member['position'] ?? ''); ?></div>
                    <div class="about-team-bio"><?php echo htmlspecialchars($member['bio'] ?? ''); ?></div>
                    <div class="about-team-social">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== VIDEO ===== -->
        <?php if (!empty($about['video_url'])): ?>
        <div class="about-video">
            <iframe src="<?php echo htmlspecialchars($about['video_url']); ?>" frameborder="0" allowfullscreen></iframe>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

<style>
/* ================================================================ */
/* ===== ABOUT PAGE - FULLY RESPONSIVE ===== */
/* ================================================================ */

/* ===== RESET & BASE ===== */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.about-page-wrap {
    background: #f0f2f5 !important;
    padding: 20px 0 40px !important;
    min-height: 500px !important;
    width: 100% !important;
    font-family: 'Poppins', 'Segoe UI', sans-serif !important;
}

.about-container {
    max-width: 1300px !important;
    margin: 0 auto !important;
    padding: 0 30px !important;
    width: 100% !important;
}

/* ================================================================ */
/* ===== HERO HEADER ===== */
/* ================================================================ */
.about-hero {
    background: #fff !important;
    border-radius: 16px !important;
    padding: 25px 35px !important;
    margin-bottom: 25px !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06) !important;
    text-align: center !important;
}
.about-hero-content h1 {
    font-size: 28px !important;
    font-weight: 700 !important;
    color: #1f0554 !important;
    margin-bottom: 4px !important;
}
.about-hero-content h1:after {
    content: '' !important;
    display: block !important;
    width: 50px !important;
    height: 3px !important;
    background: linear-gradient(90deg, #ffc107, #f0a500) !important;
    margin: 8px auto 0 !important;
    border-radius: 2px !important;
}
.about-breadcrumb {
    font-size: 13px !important;
    color: #888 !important;
    margin-top: 8px !important;
}
.about-breadcrumb a {
    color: #1f0554 !important;
    text-decoration: none !important;
    font-weight: 600 !important;
}
.about-breadcrumb a:hover { color: #e74c3c !important; }
.about-breadcrumb span { margin: 0 6px !important; color: #ccc !important; }

/* ================================================================ */
/* ===== STORY ===== */
/* ================================================================ */
.about-story {
    background: #fff !important;
    border-radius: 16px !important;
    padding: 35px 40px !important;
    margin-bottom: 25px !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06) !important;
}
.about-story-grid {
    display: grid !important;
    grid-template-columns: 1fr 0.8fr !important;
    gap: 40px !important;
    align-items: center !important;
}
.about-tag {
    display: inline-block !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    color: #e74c3c !important;
    text-transform: uppercase !important;
    letter-spacing: 2px !important;
    margin-bottom: 4px !important;
}
.about-story-text h2 {
    font-size: 24px !important;
    font-weight: 700 !important;
    color: #1f0554 !important;
}
.about-story-text h2:after {
    content: '' !important;
    display: block !important;
    width: 50px !important;
    height: 3px !important;
    background: #ffc107 !important;
    margin: 6px 0 0 !important;
    border-radius: 2px !important;
}
.about-story-content {
    color: #555 !important;
    line-height: 1.8 !important;
    font-size: 14px !important;
    margin-top: 8px !important;
}
.about-story-content p { margin-bottom: 10px !important; }
.about-features {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 10px !important;
    margin-top: 14px !important;
}
.about-features span {
    display: flex !important;
    align-items: center !important;
    gap: 6px !important;
    font-size: 12px !important;
    color: #333 !important;
    background: #f0f7ff !important;
    padding: 4px 14px !important;
    border-radius: 30px !important;
}
.about-features i { color: #28a745 !important; font-size: 13px !important; }
.about-story-image {
    border-radius: 14px !important;
    overflow: hidden !important;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08) !important;
}
.about-story-image img {
    width: 100% !important;
    height: 230px !important;
    object-fit: cover !important;
    display: block !important;
}

/* ================================================================ */
/* ===== MISSION & VISION ===== */
/* ================================================================ */
.about-mv {
    background: #fff !important;
    border-radius: 16px !important;
    padding: 35px 40px !important;
    margin-bottom: 25px !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06) !important;
}
.about-mv-grid {
    display: grid !important;
    grid-template-columns: 1fr 1fr !important;
    gap: 30px !important;
}
.about-mv-card {
    background: #f8f9fc !important;
    padding: 28px 22px !important;
    border-radius: 14px !important;
    text-align: center !important;
    transition: 0.3s !important;
}
.about-mv-card:hover { transform: translateY(-4px) !important; box-shadow: 0 8px 25px rgba(0,0,0,0.06) !important; }
.about-mv-icon {
    width: 60px !important;
    height: 60px !important;
    border-radius: 50% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    margin: 0 auto 12px !important;
}
.about-mv-icon i { font-size: 26px !important; color: #fff !important; }
.mission .about-mv-icon { background: linear-gradient(135deg, #1f0554, #3a1b8a) !important; }
.vision .about-mv-icon { background: linear-gradient(135deg, #e74c3c, #ff6b6b) !important; }
.about-mv-card h3 { font-size: 19px !important; color: #1f0554 !important; margin-bottom: 8px !important; }
.about-mv-card p { color: #666 !important; line-height: 1.7 !important; font-size: 14px !important; }

/* ================================================================ */
/* ===== VALUES ===== */
/* ================================================================ */
.about-values {
    background: #fff !important;
    border-radius: 16px !important;
    padding: 35px 40px !important;
    margin-bottom: 25px !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06) !important;
}
.about-section-header {
    text-align: center !important;
    margin-bottom: 28px !important;
}
.about-section-header .about-tag {
    display: inline-block !important;
    margin-bottom: 4px !important;
}
.about-section-header h2 {
    font-size: 26px !important;
    font-weight: 700 !important;
    color: #1f0554 !important;
}
.about-section-header h2:after {
    content: '' !important;
    display: block !important;
    width: 50px !important;
    height: 3px !important;
    background: #ffc107 !important;
    margin: 8px auto 0 !important;
    border-radius: 2px !important;
}
.about-section-header p {
    color: #666 !important;
    font-size: 14px !important;
    margin-top: 6px !important;
}
.about-values-grid {
    display: grid !important;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)) !important;
    gap: 18px !important;
}
.about-value-card {
    background: #f8f9fc !important;
    padding: 22px 16px !important;
    text-align: center !important;
    border-radius: 14px !important;
    transition: 0.3s !important;
    border: 1px solid #eee !important;
}
.about-value-card:hover {
    background: linear-gradient(135deg, #1f0554, #2d0b6e) !important;
    transform: translateY(-4px) !important;
    border-color: #1f0554 !important;
}
.about-value-card:hover h4 { color: #fff !important; }
.about-value-card:hover .about-value-icon { background: rgba(255,255,255,0.15) !important; }
.about-value-icon {
    width: 50px !important;
    height: 50px !important;
    background: rgba(231,76,60,0.1) !important;
    border-radius: 50% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    margin: 0 auto 10px !important;
    transition: 0.3s !important;
}
.about-value-icon i { font-size: 22px !important; color: #e74c3c !important; }
.about-value-card h4 { font-size: 15px !important; color: #1f0554 !important; font-weight: 600 !important; transition: 0.3s !important; }

/* ================================================================ */
/* ===== WHY CHOOSE US ===== */
/* ================================================================ */
.about-why {
    background: #fff !important;
    border-radius: 16px !important;
    padding: 35px 40px !important;
    margin-bottom: 25px !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06) !important;
}
.about-why-grid {
    display: grid !important;
    grid-template-columns: repeat(4, 1fr) !important;
    gap: 18px !important;
}
.about-why-card {
    background: #f8f9fc !important;
    padding: 25px 18px !important;
    text-align: center !important;
    border-radius: 14px !important;
    transition: 0.3s !important;
    border: 1px solid #eee !important;
}
.about-why-card:hover {
    transform: translateY(-6px) !important;
    box-shadow: 0 8px 25px rgba(0,0,0,0.06) !important;
    border-color: #ffc107 !important;
}
.about-why-icon {
    width: 56px !important;
    height: 56px !important;
    background: linear-gradient(135deg, #1f0554, #2d0b6e) !important;
    border-radius: 14px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    margin: 0 auto 12px !important;
    transition: 0.3s !important;
}
.about-why-card:hover .about-why-icon { background: linear-gradient(135deg, #ffc107, #f0a500) !important; }
.about-why-icon i { font-size: 24px !important; color: #ffc107 !important; transition: 0.3s !important; }
.about-why-card:hover .about-why-icon i { color: #1f0554 !important; }
.about-why-card h3 { font-size: 15px !important; color: #1f0554 !important; margin-bottom: 4px !important; }
.about-why-card p { font-size: 12px !important; color: #666 !important; line-height: 1.5 !important; }

/* ================================================================ */
/* ===== STATS ===== */
/* ================================================================ */
.about-stats {
    background: linear-gradient(135deg, #1f0554 0%, #2d0b6e 100%) !important;
    border-radius: 16px !important;
    padding: 45px 40px !important;
    margin-bottom: 25px !important;
}
.about-stats-grid {
    display: grid !important;
    grid-template-columns: repeat(4, 1fr) !important;
    gap: 20px !important;
}
.about-stat { text-align: center !important; padding: 8px !important; }
.about-stat-number {
    font-size: 38px !important;
    font-weight: 800 !important;
    color: #ffc107 !important;
    margin-bottom: 4px !important;
}
.about-stat-label {
    font-size: 13px !important;
    color: rgba(255,255,255,0.8) !important;
    text-transform: uppercase !important;
    letter-spacing: 1px !important;
}

/* ================================================================ */
/* ===== TEAM ===== */
/* ================================================================ */
.about-team {
    background: #fff !important;
    border-radius: 16px !important;
    padding: 35px 40px !important;
    margin-bottom: 25px !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06) !important;
}
.about-team-grid {
    display: grid !important;
    grid-template-columns: repeat(4, 1fr) !important;
    gap: 18px !important;
}
.about-team-card {
    background: #f8f9fc !important;
    padding: 22px 16px !important;
    text-align: center !important;
    border-radius: 14px !important;
    transition: 0.3s !important;
    border: 1px solid #eee !important;
}
.about-team-card:hover {
    transform: translateY(-6px) !important;
    box-shadow: 0 8px 25px rgba(0,0,0,0.06) !important;
    border-color: #ffc107 !important;
}
.about-avatar {
    width: 74px !important;
    height: 74px !important;
    background: linear-gradient(135deg, #1f0554, #2d0b6e) !important;
    border-radius: 50% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    margin: 0 auto 12px !important;
}
.about-avatar i { font-size: 34px !important; color: #fff !important; }
.about-team-card h3 { font-size: 16px !important; color: #1f0554 !important; margin-bottom: 2px !important; }
.about-team-pos { color: #e74c3c !important; font-size: 11px !important; font-weight: 600 !important; margin-bottom: 6px !important; }
.about-team-bio { font-size: 12px !important; color: #666 !important; line-height: 1.5 !important; margin-bottom: 10px !important; }
.about-team-social {
    display: flex !important;
    justify-content: center !important;
    gap: 8px !important;
}
.about-team-social a {
    width: 30px !important;
    height: 30px !important;
    background: #e0e0e0 !important;
    border-radius: 50% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    color: #666 !important;
    transition: 0.3s !important;
    text-decoration: none !important;
    font-size: 12px !important;
}
.about-team-social a:hover { background: #e74c3c !important; color: #fff !important; transform: translateY(-3px) !important; }

/* ================================================================ */
/* ===== VIDEO ===== */
/* ================================================================ */
.about-video {
    background: #fff !important;
    border-radius: 16px !important;
    padding: 28px !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06) !important;
}
.about-video iframe {
    width: 100% !important;
    height: 380px !important;
    border: 0 !important;
    display: block !important;
    border-radius: 14px !important;
}

/* ================================================================ */
/* ===== RESPONSIVE - FULLY RESPONSIVE ===== */
/* ================================================================ */

/* ===== 1200px ===== */
@media (max-width: 1200px) {
    .about-container { padding: 0 20px !important; }
    .about-why-grid { grid-template-columns: repeat(2, 1fr) !important; }
    .about-team-grid { grid-template-columns: repeat(2, 1fr) !important; }
}

/* ===== 992px ===== */
@media (max-width: 992px) {
    .about-container { padding: 0 15px !important; }
    .about-story-grid {
        grid-template-columns: 1fr !important;
        gap: 22px !important;
    }
    .about-story-image {
        order: -1 !important;
        max-width: 380px !important;
        margin: 0 auto !important;
    }
    .about-story-image img { height: 200px !important; }
    .about-mv-grid { grid-template-columns: 1fr !important; }
    .about-stats-grid { grid-template-columns: repeat(2, 1fr) !important; }
    .about-why-grid { grid-template-columns: repeat(2, 1fr) !important; }
    .about-team-grid { grid-template-columns: repeat(2, 1fr) !important; }
    .about-hero-content h1 { font-size: 24px !important; }
    .about-section-header h2 { font-size: 22px !important; }
    .about-video iframe { height: 300px !important; }
    .about-story,
    .about-mv,
    .about-values,
    .about-why,
    .about-team {
        padding: 25px 25px !important;
    }
    .about-hero { padding: 22px 25px !important; }
}

/* ===== 768px ===== */
@media (max-width: 768px) {
    .about-page-wrap { padding: 15px 0 30px !important; }
    .about-container { padding: 0 12px !important; }
    .about-hero { padding: 16px 16px !important; }
    .about-hero-content h1 { font-size: 20px !important; }
    .about-section-header h2 { font-size: 18px !important; }
    .about-story,
    .about-mv,
    .about-values,
    .about-why,
    .about-team {
        padding: 16px 14px !important;
    }
    .about-story-content { font-size: 13px !important; }
    .about-features { flex-direction: row !important; flex-wrap: wrap !important; gap: 6px !important; }
    .about-features span { font-size: 11px !important; padding: 3px 12px !important; }
    .about-story-image img { height: 170px !important; }
    .about-stats-grid { grid-template-columns: 1fr 1fr !important; gap: 10px !important; }
    .about-stat-number { font-size: 28px !important; }
    .about-stat-label { font-size: 11px !important; }
    .about-why-grid { grid-template-columns: 1fr 1fr !important; gap: 10px !important; }
    .about-team-grid { grid-template-columns: 1fr 1fr !important; gap: 10px !important; }
    .about-why-card { padding: 16px 12px !important; }
    .about-team-card { padding: 16px 12px !important; }
    .about-mv-card { padding: 18px 14px !important; }
    .about-mv-card h3 { font-size: 17px !important; }
    .about-video iframe { height: 200px !important; }
    .about-value-card { padding: 14px 10px !important; }
    .about-value-card h4 { font-size: 13px !important; }
    .about-section-header p { font-size: 12px !important; }
    .about-breadcrumb { font-size: 11px !important; }
    .about-stats { padding: 28px 18px !important; }
    .about-values-grid { grid-template-columns: 1fr 1fr !important; gap: 10px !important; }
    .about-why-icon { width: 44px !important; height: 44px !important; }
    .about-why-icon i { font-size: 20px !important; }
    .about-avatar { width: 60px !important; height: 60px !important; }
    .about-avatar i { font-size: 26px !important; }
    .about-team-pos { font-size: 10px !important; }
    .about-team-bio { font-size: 11px !important; }
}

/* ===== 576px ===== */
@media (max-width: 576px) {
    .about-container { padding: 0 10px !important; }
    .about-hero { padding: 14px 12px !important; }
    .about-hero-content h1 { font-size: 18px !important; }
    .about-section-header h2 { font-size: 16px !important; }
    .about-story,
    .about-mv,
    .about-values,
    .about-why,
    .about-team {
        padding: 14px 10px !important;
    }
    .about-story-grid { gap: 14px !important; }
    .about-story-image img { height: 150px !important; }
    .about-stats-grid { grid-template-columns: 1fr 1fr !important; gap: 8px !important; }
    .about-stat-number { font-size: 24px !important; }
    .about-stat-label { font-size: 10px !important; }
    .about-why-grid { grid-template-columns: 1fr 1fr !important; }
    .about-team-grid { grid-template-columns: 1fr 1fr !important; }
    .about-values-grid { grid-template-columns: 1fr 1fr !important; }
    .about-mv-grid { grid-template-columns: 1fr !important; gap: 10px !important; }
    .about-mv-card { padding: 14px 10px !important; }
    .about-mv-icon { width: 46px !important; height: 46px !important; }
    .about-mv-icon i { font-size: 20px !important; }
    .about-why-card { padding: 12px 8px !important; }
    .about-why-icon { width: 40px !important; height: 40px !important; }
    .about-why-icon i { font-size: 18px !important; }
    .about-team-card { padding: 12px 8px !important; }
    .about-avatar { width: 54px !important; height: 54px !important; }
    .about-avatar i { font-size: 24px !important; }
    .about-video iframe { height: 160px !important; }
    .about-value-card { padding: 10px 8px !important; }
    .about-value-icon { width: 38px !important; height: 38px !important; }
    .about-value-icon i { font-size: 16px !important; }
    .about-value-card h4 { font-size: 12px !important; }
    .about-story-content { font-size: 12px !important; }
    .about-tag { font-size: 10px !important; }
    .about-section-header p { font-size: 11px !important; }
    .about-stats { padding: 22px 14px !important; }
    .about-breadcrumb { font-size: 10px !important; }
    .about-team-social a { width: 26px !important; height: 26px !important; font-size: 11px !important; }
    .about-video { padding: 16px !important; }
    .about-why-card h3 { font-size: 13px !important; }
    .about-why-card p { font-size: 11px !important; }
}

/* ===== 400px ===== */
@media (max-width: 400px) {
    .about-container { padding: 0 8px !important; }
    .about-hero { padding: 12px 10px !important; }
    .about-hero-content h1 { font-size: 16px !important; }
    .about-section-header h2 { font-size: 14px !important; }
    .about-story,
    .about-mv,
    .about-values,
    .about-why,
    .about-team {
        padding: 10px 8px !important;
    }
    .about-story-image img { height: 130px !important; }
    .about-stat-number { font-size: 20px !important; }
    .about-stats-grid { grid-template-columns: 1fr 1fr !important; gap: 6px !important; }
    .about-stat-label { font-size: 9px !important; }
    .about-video iframe { height: 130px !important; }
    .about-why-grid { grid-template-columns: 1fr 1fr !important; gap: 6px !important; }
    .about-team-grid { grid-template-columns: 1fr 1fr !important; gap: 6px !important; }
    .about-values-grid { grid-template-columns: 1fr 1fr !important; gap: 6px !important; }
    .about-why-card { padding: 10px 6px !important; }
    .about-why-icon { width: 36px !important; height: 36px !important; }
    .about-why-icon i { font-size: 16px !important; }
    .about-team-card { padding: 10px 6px !important; }
    .about-avatar { width: 46px !important; height: 46px !important; }
    .about-avatar i { font-size: 20px !important; }
    .about-value-card { padding: 8px 6px !important; }
    .about-value-icon { width: 32px !important; height: 32px !important; }
    .about-value-icon i { font-size: 14px !important; }
    .about-value-card h4 { font-size: 11px !important; }
    .about-mv-card { padding: 10px 8px !important; }
    .about-mv-icon { width: 40px !important; height: 40px !important; }
    .about-mv-icon i { font-size: 18px !important; }
    .about-mv-card h3 { font-size: 14px !important; }
    .about-mv-card p { font-size: 12px !important; }
    .about-story-content { font-size: 11px !important; }
    .about-features span { font-size: 9px !important; padding: 2px 8px !important; }
    .about-section-header p { font-size: 10px !important; }
    .about-stats { padding: 18px 10px !important; }
    .about-video { padding: 12px !important; }
    .about-why-card h3 { font-size: 12px !important; }
    .about-why-card p { font-size: 10px !important; }
    .about-team-card h3 { font-size: 13px !important; }
    .about-team-pos { font-size: 9px !important; }
    .about-team-bio { font-size: 10px !important; }
    .about-team-social a { width: 24px !important; height: 24px !important; font-size: 10px !important; }
    .about-breadcrumb { font-size: 9px !important; }
    .about-tag { font-size: 9px !important; }
    .about-story-text h2 { font-size: 16px !important; }
}
</style>

<script>
// =============================================
// ===== COUNTER ANIMATION =====
// =============================================
document.addEventListener('DOMContentLoaded', function() {
    var counters = document.querySelectorAll('.counter');
    counters.forEach(function(counter) {
        var target = parseInt(counter.getAttribute('data-target'));
        if (!target || isNaN(target)) return;
        var count = 0;
        var increment = Math.ceil(target / 50);
        var updateCount = function() {
            count += increment;
            if (count < target) {
                counter.innerText = count;
                setTimeout(updateCount, 30);
            } else {
                counter.innerText = target;
            }
        };
        updateCount();
    });
});

// =============================================
// ===== CART FUNCTIONS =====
// =============================================
function updateCartCount() {
    var cart = JSON.parse(localStorage.getItem('cart')) || [];
    var total = 0;
    for (var i = 0; i < cart.length; i++) {
        total += cart[i].quantity || 1;
    }
    document.querySelectorAll('.cart-count').forEach(function(el) {
        if (el) {
            el.innerText = total;
            el.style.display = total === 0 ? 'none' : 'flex';
        }
    });
}

function updateWishlistCount() {
    var wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    document.querySelectorAll('.wishlist-count').forEach(function(el) {
        if (el) {
            el.innerText = wishlist.length;
            el.style.display = wishlist.length === 0 ? 'none' : 'flex';
        }
    });
}

function updateCompareCount() {
    var compare = JSON.parse(localStorage.getItem('compareList')) || [];
    document.querySelectorAll('.compare-count').forEach(function(el) {
        if (el) {
            el.innerText = compare.length;
            el.style.display = compare.length === 0 ? 'none' : 'flex';
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    updateWishlistCount();
    updateCompareCount();
});
</script>