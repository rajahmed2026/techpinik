<?php
// Make sure config is included
if (!defined('SITE_URL')) {
    require_once __DIR__ . '/../config.php';
}

// Get footer text from database directly (if config not updated)
$footer_text = defined('SITE_FOOTER_TEXT') ? SITE_FOOTER_TEXT : '';
if (empty($footer_text)) {
    // Fallback: get from database
    $db_host = "localhost";
    $db_user = "youthits_techpinik";
    $db_pass = "Rajahmed@2017";
    $db_name = "youthits_techpinik";
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    if (!$conn->connect_error) {
        $result = $conn->query("SELECT site_footer_text FROM settings WHERE id = 1");
        if ($result && $result->num_rows > 0) {
            $footer_text = $result->fetch_assoc()['site_footer_text'];
        }
        $conn->close();
    }
}
?>

<style>
.site-footer {
    background: #1f0554;
    color: #fff;
    padding: 40px 0 20px;
    margin-top: 50px;
}
.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}
.footer-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 30px;
    margin-bottom: 30px;
}
.footer-col h4 {
    color: #ffc107;
    font-size: 18px;
    margin-bottom: 15px;
}
.footer-col p, .footer-col a {
    color: #ccc;
    font-size: 14px;
    line-height: 1.6;
    text-decoration: none;
}
.footer-col a:hover {
    color: #ffc107;
}
.social-links {
    display: flex;
    gap: 15px;
    margin-top: 10px;
}
.social-links a {
    width: 35px;
    height: 35px;
    background: rgba(255,255,255,0.1);
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: 0.3s;
}
.social-links a:hover {
    background: #ffc107;
    transform: translateY(-3px);
}
.social-links a:hover i {
    color: #1f0554;
}
.social-links a i {
    color: #fff;
    font-size: 16px;
}
.footer-bottom {
    text-align: center;
    padding-top: 20px;
    border-top: 1px solid rgba(255,255,255,0.1);
    font-size: 12px;
    color: #999;
}
.copyright-text {
    font-size: 12px;
    color: #999;
}
@media (max-width: 768px) {
    .footer-content {
        grid-template-columns: 1fr;
        text-align: center;
    }
    .social-links {
        justify-content: center;
    }
}
</style>

<footer class="site-footer">
    <div class="footer-container">
        <div class="footer-content">
            <div class="footer-col">
                <h4>About TechPinik</h4>
                <p><?php echo defined('SITE_ADDRESS') ? htmlspecialchars(SITE_ADDRESS) : 'Your trusted IT solution partner in Bangladesh.'; ?></p>
            </div>
            <div class="footer-col">
                <h4>Contact Info</h4>
                <p><i class="fas fa-phone"></i> <?php echo defined('SITE_PHONE') ? htmlspecialchars(SITE_PHONE) : '+880123456789'; ?></p>
                <p><i class="fas fa-envelope"></i> <?php echo defined('SITE_EMAIL') ? htmlspecialchars(SITE_EMAIL) : 'info@techpinik.com'; ?></p>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <p><a href="<?php echo SITE_URL; ?>">Home</a></p>
                <p><a href="<?php echo SITE_URL; ?>shop.php">Shop</a></p>
                <p><a href="<?php echo SITE_URL; ?>about-us.php">About Us</a></p>
                <p><a href="<?php echo SITE_URL; ?>contact.php">Contact</a></p>
            </div>
            <div class="footer-col">
                <h4>Follow Us</h4>
                <div class="social-links">
                    <?php if(defined('FACEBOOK_URL') && FACEBOOK_URL): ?>
                    <a href="<?php echo FACEBOOK_URL; ?>" target="_blank"><i class="fab fa-facebook-f"></i></a>
                    <?php endif; ?>
                    <?php if(defined('INSTAGRAM_URL') && INSTAGRAM_URL): ?>
                    <a href="<?php echo INSTAGRAM_URL; ?>" target="_blank"><i class="fab fa-instagram"></i></a>
                    <?php endif; ?>
                    <?php if(defined('TWITTER_URL') && TWITTER_URL): ?>
                    <a href="<?php echo TWITTER_URL; ?>" target="_blank"><i class="fab fa-twitter"></i></a>
                    <?php endif; ?>
                    <?php if(defined('YOUTUBE_URL') && YOUTUBE_URL): ?>
                    <a href="<?php echo YOUTUBE_URL; ?>" target="_blank"><i class="fab fa-youtube"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="copyright-text">
                <?php echo !empty($footer_text) ? htmlspecialchars($footer_text) : '&copy; ' . date('Y') . ' TechPinik. All rights reserved.'; ?>
            </div>
        </div>
    </div>
</footer>