<?php
// brands.php - All brands listing page
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$db_host = "localhost";
$db_user = "youthits_techpinik";
$db_pass = "Rajahmed@2017";
$db_name = "youthits_techpinik";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

define('SITE_URL', 'https://techpinik.com/');

// Get all brands
$brands_query = $conn->query("SELECT * FROM brands WHERE status = 'active' ORDER BY order_position ASC, name ASC");

include 'includes/header.php';
include 'includes/header-middle.php';
include 'includes/navbar.php';
?>

<div class="brands-page-section">
    <div class="brands-page-container">
        <div class="brands-page-header">
            <h1><i class="fas fa-building"></i> Our Trusted Brands</h1>
            <p>Discover products from our premium brand partners</p>
        </div>
        
        <div class="brands-grid">
            <?php if($brands_query && $brands_query->num_rows > 0): ?>
                <?php while($brand = $brands_query->fetch_assoc()): ?>
                    <a href="<?php echo SITE_URL; ?>shop.php?brand=<?php echo $brand['slug']; ?>" class="brand-card">
                        <?php if(!empty($brand['logo'])): ?>
                            <img src="<?php echo SITE_URL . $brand['logo']; ?>" alt="<?php echo htmlspecialchars($brand['name']); ?>" class="brand-card-logo">
                        <?php else: ?>
                            <div class="brand-card-placeholder">
                                <i class="fas fa-building"></i>
                            </div>
                        <?php endif; ?>
                        <h3><?php echo htmlspecialchars($brand['name']); ?></h3>
                        <span class="brand-shop-btn">Shop Now <i class="fas fa-arrow-right"></i></span>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-brands">
                    <i class="fas fa-building"></i>
                    <p>No brands found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.brands-page-section {
    padding: 60px 0;
    background: #f8f9fa;
    min-height: calc(100vh - 200px);
}
.brands-page-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 20px;
}
.brands-page-header {
    text-align: center;
    margin-bottom: 40px;
}
.brands-page-header h1 {
    font-size: 32px;
    color: #1f0554;
    margin-bottom: 10px;
}
.brands-page-header h1 i {
    color: #e74c3c;
}
.brands-page-header p {
    color: #666;
    font-size: 16px;
}
.brands-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 25px;
}
.brand-card {
    background: #fff;
    border-radius: 16px;
    padding: 25px 15px;
    text-align: center;
    text-decoration: none;
    transition: all 0.3s ease;
    border: 1px solid #eef2f6;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}
.brand-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 35px rgba(0,0,0,0.1);
    border-color: #ffc107;
}
.brand-card-logo {
    max-width: 100px;
    max-height: 80px;
    object-fit: contain;
    margin-bottom: 15px;
}
.brand-card-placeholder {
    width: 80px;
    height: 80px;
    background: #f5f5f5;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
}
.brand-card-placeholder i {
    font-size: 40px;
    color: #ccc;
}
.brand-card h3 {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    margin-bottom: 10px;
}
.brand-shop-btn {
    display: inline-block;
    font-size: 13px;
    font-weight: 600;
    color: #ffc107;
    transition: 0.3s;
}
.brand-card:hover .brand-shop-btn {
    color: #e74c3c;
    gap: 5px;
}
.no-brands {
    text-align: center;
    padding: 60px;
    color: #999;
}
.no-brands i {
    font-size: 48px;
    margin-bottom: 15px;
}
@media (max-width: 1200px) {
    .brands-grid { grid-template-columns: repeat(4, 1fr); }
}
@media (max-width: 768px) {
    .brands-grid { grid-template-columns: repeat(3, 1fr); gap: 15px; }
    .brand-card { padding: 15px 10px; }
    .brand-card-logo { max-width: 70px; }
}
@media (max-width: 480px) {
    .brands-grid { grid-template-columns: repeat(2, 1fr); }
}
</style>

<?php include 'includes/sidebar-icons.php'; ?>
<?php include 'includes/footer.php'; ?>