<?php
// frontend/pages/brands/index.php - All brands listing page
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// ============================================
// 1. LOAD CONFIG
// ============================================
$config_file = __DIR__ . '/../../../config/config.php';
if (!file_exists($config_file)) {
    die('Config file not found at: ' . $config_file);
}
require_once $config_file;

// ============================================
// 2. DATABASE CONNECTION
// ============================================
if (!function_exists('getDB')) {
    die('getDB() function not found!');
}
$conn = getDB();

// ============================================
// 3. SITE URL
// ============================================
$site_url = defined('SITE_URL') ? SITE_URL : 'https://v2.techpinik.com/';
$base_url = rtrim($site_url, '/') . '/';

// ============================================
// 4. GET ALL BRANDS
// ============================================
$brands_query = $conn->query("SELECT * FROM brands WHERE status = 'active' ORDER BY order_position ASC, name ASC");

// ============================================
// 5. GET PRODUCT COUNT FOR EACH BRAND
// ============================================
$brands_with_counts = [];
if ($brands_query && $brands_query->num_rows > 0) {
    while ($brand = $brands_query->fetch_assoc()) {
        $count_query = $conn->query("SELECT COUNT(*) as total FROM products WHERE brand_id = {$brand['id']} AND status = 'active'");
        $count_row = $count_query->fetch_assoc();
        $brand['product_count'] = $count_row['total'] ?? 0;
        $brands_with_counts[] = $brand;
    }
}

// ============================================
// 6. INCLUDE HEADER FILES
// ============================================
include __DIR__ . '/../../includes/header-middle.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Trusted Brands - TechPinik</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ===== ROOT VARIABLES ===== */
        :root {
            --primary: #1f0554;
            --primary-light: #2d0b6e;
            --secondary: #ffc107;
            --secondary-dark: #e6a800;
            --accent: #e74c3c;
            --text-dark: #1a1a2e;
            --text-light: #6c757d;
            --white: #ffffff;
            --bg-light: #f8f9fa;
            --shadow: 0 10px 40px rgba(0,0,0,0.08);
            --shadow-hover: 0 20px 60px rgba(0,0,0,0.15);
            --radius: 20px;
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-light);
            color: var(--text-dark);
        }

        /* ===== BREADCRUMB ===== */
        .breadcrumb-section {
            background: var(--white);
            padding: 14px 0;
            border-bottom: 1px solid rgba(0,0,0,0.06);
            margin-bottom: 0;
        }
        .breadcrumb-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .breadcrumb {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            font-size: 13px;
        }
        .breadcrumb a {
            color: var(--text-light);
            text-decoration: none;
            transition: var(--transition);
            font-weight: 500;
        }
        .breadcrumb a:hover {
            color: var(--secondary);
        }
        .breadcrumb .separator {
            color: #ccc;
        }
        .breadcrumb .current {
            color: var(--primary);
            font-weight: 600;
        }

        /* ===== PAGE HEADER ===== */
        .page-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 50%, #3d1a8a 100%);
            padding: 35px 0 30px;
            position: relative;
            overflow: hidden;
        }
        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(255,193,7,0.06), transparent 70%);
            border-radius: 50%;
        }
        .page-header::after {
            content: '';
            position: absolute;
            bottom: -40%;
            left: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(231,76,60,0.04), transparent 70%);
            border-radius: 50%;
        }
        .page-header-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            position: relative;
            z-index: 2;
        }
        .page-header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }
        .page-header-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .page-header-left .header-icon {
            width: 48px;
            height: 48px;
            background: rgba(255,193,7,0.12);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: var(--secondary);
            border: 1px solid rgba(255,193,7,0.2);
            flex-shrink: 0;
        }
        .page-header-left .header-text h1 {
            font-size: 22px;
            font-weight: 700;
            color: var(--white);
            letter-spacing: -0.3px;
            margin-bottom: 2px;
        }
        .page-header-left .header-text h1 span {
            color: var(--secondary);
        }
        .page-header-left .header-text p {
            font-size: 14px;
            color: rgba(255,255,255,0.5);
        }
        .page-header-right {
            display: flex;
            align-items: center;
            gap: 24px;
        }
        .page-header-right .stat-item {
            text-align: center;
        }
        .page-header-right .stat-item .stat-number {
            font-size: 20px;
            font-weight: 700;
            color: var(--secondary);
            display: block;
            line-height: 1.2;
        }
        .page-header-right .stat-item .stat-label {
            font-size: 11px;
            color: rgba(255,255,255,0.4);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .page-header-right .stat-divider {
            width: 1px;
            height: 34px;
            background: rgba(255,255,255,0.08);
        }

        /* ===== BRANDS SECTION ===== */
        .brands-page-section {
            padding: 35px 0 70px;
            background: var(--bg-light);
        }
        .brands-page-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* ===== BRANDS GRID ===== */
        .brands-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 20px;
        }

        /* ===== BRAND CARD ===== */
        .brand-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 25px 15px 20px;
            text-align: center;
            text-decoration: none;
            transition: var(--transition);
            border: 1px solid rgba(0,0,0,0.04);
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .brand-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--secondary), var(--accent), var(--secondary));
            opacity: 0;
            transition: var(--transition);
        }
        .brand-card:hover::before {
            opacity: 1;
        }
        .brand-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: rgba(255,193,7,0.15);
        }

        .brand-card-logo-wrapper {
            width: 90px;
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
            background: var(--bg-light);
            border-radius: 50%;
            padding: 15px;
            transition: var(--transition);
            border: 2px solid transparent;
        }
        .brand-card:hover .brand-card-logo-wrapper {
            border-color: var(--secondary);
            background: var(--white);
        }
        .brand-card-logo {
            max-width: 65px;
            max-height: 65px;
            object-fit: contain;
            transition: var(--transition);
        }
        .brand-card:hover .brand-card-logo {
            transform: scale(1.04);
        }

        .brand-card-placeholder {
            width: 65px;
            height: 65px;
            background: linear-gradient(135deg, #f0f0f0, #e8e8e8);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .brand-card-placeholder i {
            font-size: 28px;
            color: #bbb;
        }

        .brand-card h3 {
            font-size: 14px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 3px;
            transition: var(--transition);
        }
        .brand-card:hover h3 {
            color: var(--primary);
        }

        .brand-product-count {
            font-size: 11px;
            color: var(--text-light);
            margin-bottom: 10px;
        }

        .brand-shop-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 600;
            color: var(--secondary);
            transition: var(--transition);
            padding: 4px 14px;
            border-radius: 30px;
            background: rgba(255,193,7,0.08);
        }
        .brand-card:hover .brand-shop-btn {
            color: var(--accent);
            background: rgba(231,76,60,0.08);
            gap: 8px;
        }

        .no-brands {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-light);
            grid-column: 1 / -1;
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        .no-brands i {
            font-size: 56px;
            color: #ddd;
            margin-bottom: 16px;
            display: block;
        }
        .no-brands p {
            font-size: 15px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1200px) {
            .brands-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }
        @media (max-width: 992px) {
            .brands-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 18px;
            }
            .page-header {
                padding: 28px 0 24px;
            }
            .page-header-left .header-text h1 {
                font-size: 19px;
            }
            .page-header-left .header-icon {
                width: 40px;
                height: 40px;
                font-size: 16px;
            }
            .page-header-right .stat-item .stat-number {
                font-size: 17px;
            }
        }
        @media (max-width: 768px) {
            .brands-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 14px;
            }
            .brand-card {
                padding: 18px 10px 16px;
                border-radius: 16px;
            }
            .brand-card-logo-wrapper {
                width: 75px;
                height: 75px;
                padding: 12px;
                margin-bottom: 10px;
            }
            .brand-card-logo {
                max-width: 50px;
                max-height: 50px;
            }
            .brand-card h3 {
                font-size: 13px;
            }
            .page-header-content {
                flex-direction: column;
                align-items: flex-start;
            }
            .page-header-right {
                width: 100%;
                justify-content: flex-start;
                gap: 16px;
            }
            .page-header-right .stat-divider {
                display: none;
            }
            .page-header-left .header-text h1 {
                font-size: 17px;
            }
            .page-header-left .header-text p {
                font-size: 13px;
            }
            .page-header-left .header-icon {
                width: 36px;
                height: 36px;
                font-size: 14px;
            }
        }
        @media (max-width: 480px) {
            .brands-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            .brand-card {
                padding: 14px 8px 12px;
                border-radius: 12px;
            }
            .brand-card-logo-wrapper {
                width: 60px;
                height: 60px;
                padding: 10px;
                margin-bottom: 8px;
            }
            .brand-card-logo {
                max-width: 40px;
                max-height: 40px;
            }
            .brand-card h3 {
                font-size: 11px;
            }
            .brand-product-count {
                font-size: 10px;
            }
            .brand-shop-btn {
                font-size: 10px;
                padding: 3px 10px;
            }
            .page-header {
                padding: 20px 0 18px;
            }
            .page-header-left .header-text h1 {
                font-size: 15px;
            }
            .page-header-left .header-text p {
                font-size: 12px;
            }
            .page-header-left .header-icon {
                width: 32px;
                height: 32px;
                font-size: 12px;
            }
            .page-header-right .stat-item .stat-number {
                font-size: 14px;
            }
            .page-header-right .stat-item .stat-label {
                font-size: 9px;
            }
        }
    </style>
</head>
<body>

<!-- ===== PAGE HEADER ===== -->
<section class="page-header">
    <div class="page-header-container">
        <div class="page-header-content">
            <div class="page-header-left">
                <div class="header-icon">
                    <i class="fas fa-building"></i>
                </div>
                <div class="header-text">
                    <h1>Our Trusted <span>Brands</span></h1>
                    <p>Discover premium products from our trusted brand partners</p>
                </div>
            </div>
            <?php if(!empty($brands_with_counts)): 
                $total_products = 0;
                foreach($brands_with_counts as $b) {
                    $total_products += $b['product_count'];
                }
            ?>
            <div class="page-header-right">
                <div class="stat-item">
                    <span class="stat-number"><?php echo count($brands_with_counts); ?></span>
                    <span class="stat-label">Brands</span>
                </div>
                <div class="stat-divider"></div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $total_products; ?></span>
                    <span class="stat-label">Products</span>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ===== BRANDS LIST ===== -->
<section class="brands-page-section">
    <div class="brands-page-container">

        <!-- ===== BRANDS GRID ===== -->
        <div class="brands-grid">
            <?php if(!empty($brands_with_counts)): ?>
                <?php foreach($brands_with_counts as $brand): ?>
                    <a href="<?php echo $base_url; ?>shop?brand=<?php echo $brand['slug']; ?>" class="brand-card">
                        <div class="brand-card-logo-wrapper">
                            <?php if(!empty($brand['logo'])): ?>
                                <img src="<?php echo $base_url . ltrim($brand['logo'], '/'); ?>" alt="<?php echo htmlspecialchars($brand['name']); ?>" class="brand-card-logo" onerror="this.style.display='none'; this.parentElement.querySelector('.brand-card-placeholder').style.display='flex';">
                                <div class="brand-card-placeholder" style="display:none;">
                                    <i class="fas fa-building"></i>
                                </div>
                            <?php else: ?>
                                <div class="brand-card-placeholder">
                                    <i class="fas fa-building"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <h3><?php echo htmlspecialchars($brand['name']); ?></h3>
                        <span class="brand-product-count"><?php echo $brand['product_count']; ?> Products</span>
                        <span class="brand-shop-btn">Shop Now <i class="fas fa-arrow-right"></i></span>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-brands">
                    <i class="fas fa-building"></i>
                    <p>No brands found. Please check back later.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php
// ============================================
// 7. INCLUDE SIDEBAR & FOOTER
// ============================================
include __DIR__ . '/../../includes/sidebar-icons.php';
include __DIR__ . '/../../includes/footer.php';
?>
</body>
</html>