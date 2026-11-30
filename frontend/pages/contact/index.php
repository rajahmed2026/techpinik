<?php
// =============================================
// TECH PINIK - CONTACT PAGE (SHOP STYLE - LIKE ABOUT PAGE)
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

// ===== PAGE META =====
$page_title = 'Contact Us - TechPinik';
$page_description = 'Get in touch with TechPinik. We\'d love to hear from you.';

// ===== INCLUDE HEADER & NAVBAR =====
include __DIR__ . '/../../includes/header-middle.php';
include __DIR__ . '/../../includes/navbar.php';

// ===== CONTACT SETTINGS =====
$address = '1034, East Shewrapara, Begum Rokeya Sarani, Mirpur, Dhaka - 1216, Bangladesh';
$phone = '+8801815115533';
$email = 'info@techpinik.com';
$business_hours = 'Saturday - Thursday: 10:00 AM - 8:00 PM, Friday: Closed';
$facebook_url = '#';
$twitter_url = '#';
$instagram_url = '#';
$linkedin_url = '#';
$youtube_url = '#';
$map_embed_code = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3650.123456789012!2d90.3687!3d23.8245!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3755c0c0c0c0c0c0%3A0x0!2z4Kau4Ka-4Kaw4Ka-4Kau4Ka-!5e0!3m2!1sbn!2sbd!4v1234567890" width="100%" height="350" style="border:0; border-radius: 16px;" allowfullscreen="" loading="lazy"></iframe>';

$settings_query = $conn->query("SELECT * FROM contact_settings WHERE id = 1");
if ($settings_query && $settings_query->num_rows > 0) {
    $contact_settings = $settings_query->fetch_assoc();
    $address = $contact_settings['address'] ?? $address;
    $phone = $contact_settings['phone'] ?? $phone;
    $email = $contact_settings['email'] ?? $email;
    $business_hours = $contact_settings['business_hours'] ?? $business_hours;
    $facebook_url = $contact_settings['facebook_url'] ?? $facebook_url;
    $twitter_url = $contact_settings['twitter_url'] ?? $twitter_url;
    $instagram_url = $contact_settings['instagram_url'] ?? $instagram_url;
    $linkedin_url = $contact_settings['linkedin_url'] ?? $linkedin_url;
    $youtube_url = $contact_settings['youtube_url'] ?? $youtube_url;
    $map_embed_code = $contact_settings['map_embed_code'] ?? $map_embed_code;
}

// ===== HANDLE FORM SUBMISSION =====
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email_input = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone_input = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
    $message_text = isset($_POST['message']) ? trim($_POST['message']) : '';
    
    if (empty($name) || empty($email_input) || empty($message_text)) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email_input, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $conn->query("CREATE TABLE IF NOT EXISTS `contact_messages` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(100) NOT NULL,
            `email` varchar(100) NOT NULL,
            `phone` varchar(50) DEFAULT NULL,
            `subject` varchar(200) DEFAULT NULL,
            `message` text NOT NULL,
            `is_read` tinyint(4) DEFAULT 0,
            `reply` text DEFAULT NULL,
            `replied_at` datetime DEFAULT NULL,
            `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email_input, $phone_input, $subject, $message_text);
        
        if ($stmt->execute()) {
            $success = true;
            $_POST = array();
            $meta_contact_event_id = 'contact_' . bin2hex(random_bytes(6));
            // Meta Conversions API: Contact (browser Pixel uses same event_id below)
            try {
                if (function_exists('meta_capi_track_browser_event')) {
                    meta_capi_track_browser_event([
                        'event_name' => 'Contact',
                        'event_id' => $meta_contact_event_id,
                        'name' => $name,
                        'phone' => $phone_input,
                        'custom_data' => [
                            'content_name' => $subject,
                            'status' => 'submitted',
                        ],
                    ]);
                }
            } catch (Throwable $e) {}
        } else {
            $error = "Database error occurred. Please try again.";
        }
        $stmt->close();
    }
}
?>

<!-- ===== META VIEWPORT ===== -->
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
<?php if (!empty($success)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  try {
    if (window.TechPinikMeta) {
      window.TechPinikMeta.rememberCustomer({
        name: <?php echo json_encode($name ?? ''); ?>,
        phone: <?php echo json_encode($phone_input ?? ''); ?>
      });
    }
  } catch (e) {}
  if (typeof fbq === 'function') {
    fbq('track', 'Contact', { content_name: 'Contact Form', status: 'submitted' }, {
      eventID: <?php echo json_encode($meta_contact_event_id ?? ('contact_' . uniqid())); ?>
    });
  }
});
</script>
<?php endif; ?>

<!-- ============================================= -->
<!-- ===== CONTACT PAGE - SHOP STYLE ===== -->
<!-- ============================================= -->
<div class="contact-page-wrap">
    <div class="contact-container">

        <!-- ===== HERO HEADER ===== -->
        <div class="contact-hero">
            <div class="contact-hero-content">
                <h1>Contact Us</h1>
                <div class="contact-breadcrumb">
                    <a href="<?php echo $base_url; ?>/">Home</a>
                    <span>/</span>
                    <span>Contact Us</span>
                </div>
            </div>
        </div>

        <!-- ===== CONTACT TWO COLUMNS ===== -->
        <div class="contact-two-columns">
            <!-- Left Column: Contact Info -->
            <div class="contact-info-section">
                <div class="contact-info-card">
                    <span class="contact-tag"><i class="fas fa-phone-alt"></i> Contact Information</span>
                    <h2>Get in Touch</h2>
                    <p class="contact-desc">Say something to connect with us! Our team is always ready to help you.</p>
                    
                    <div class="contact-info-list">
                        <div class="contact-info-item">
                            <div class="contact-icon">
                                <i class="fas fa-phone-alt"></i>
                            </div>
                            <div class="contact-details">
                                <span class="contact-label">Phone Number</span>
                                <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', $phone); ?>" class="contact-value"><?php echo htmlspecialchars($phone); ?></a>
                            </div>
                        </div>
                        
                        <div class="contact-info-item">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="contact-details">
                                <span class="contact-label">Email Address</span>
                                <a href="mailto:<?php echo htmlspecialchars($email); ?>" class="contact-value"><?php echo htmlspecialchars($email); ?></a>
                            </div>
                        </div>
                        
                        <div class="contact-info-item">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="contact-details">
                                <span class="contact-label">Office Address</span>
                                <span class="contact-value"><?php echo nl2br(htmlspecialchars($address)); ?></span>
                            </div>
                        </div>
                        
                        <div class="contact-info-item">
                            <div class="contact-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="contact-details">
                                <span class="contact-label">Business Hours</span>
                                <span class="contact-value"><?php echo htmlspecialchars($business_hours); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="social-follow">
                        <h4>Follow Us</h4>
                        <div class="social-icons-list">
                            <?php if ($facebook_url != '#' && !empty($facebook_url)): ?>
                            <a href="<?php echo htmlspecialchars($facebook_url); ?>" target="_blank" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                            <?php endif; ?>
                            <?php if ($twitter_url != '#' && !empty($twitter_url)): ?>
                            <a href="<?php echo htmlspecialchars($twitter_url); ?>" target="_blank" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                            <?php endif; ?>
                            <?php if ($linkedin_url != '#' && !empty($linkedin_url)): ?>
                            <a href="<?php echo htmlspecialchars($linkedin_url); ?>" target="_blank" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                            <?php endif; ?>
                            <?php if ($instagram_url != '#' && !empty($instagram_url)): ?>
                            <a href="<?php echo htmlspecialchars($instagram_url); ?>" target="_blank" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                            <?php endif; ?>
                            <?php if ($youtube_url != '#' && !empty($youtube_url)): ?>
                            <a href="<?php echo htmlspecialchars($youtube_url); ?>" target="_blank" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column: Contact Form -->
            <div class="contact-form-section">
                <div class="contact-form-card">
                    <span class="contact-tag"><i class="fas fa-paper-plane"></i> Send Message</span>
                    <h2>Give Us a Shout</h2>
                    <p class="contact-desc">Any question or remarks? Just write us a message!</p>
                    
                    <?php if ($success): ?>
                    <div class="alert-success">
                        <i class="fas fa-check-circle"></i> 
                        Thank you for your message! We will get back to you soon.
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error)): ?>
                    <div class="alert-error">
                        <i class="fas fa-exclamation-circle"></i> 
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="contact-form">
                        <div class="form-group">
                            <label>Your Name <span class="required">*</span></label>
                            <input type="text" name="name" placeholder="Enter your name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Email Address <span class="required">*</span></label>
                                <input type="email" name="email" placeholder="Enter your email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="tel" name="phone" placeholder="Enter your phone number" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Subject</label>
                            <input type="text" name="subject" placeholder="Enter subject" value="<?php echo isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Message <span class="required">*</span></label>
                            <textarea name="message" rows="5" placeholder="Write your message here..." required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                        </div>
                        
                        <button type="submit" name="send_message" class="submit-btn">
                            Send Message <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ===== GOOGLE MAP SECTION ===== -->
        <div class="contact-map">
            <div class="contact-map-container">
                <h3><i class="fas fa-map-marked-alt"></i> Find Us on Google Map</h3>
                <div class="contact-map-wrapper">
                    <?php echo $map_embed_code; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

<style>
/* ================================================================ */
/* ===== CONTACT PAGE - SHOP STYLE (LIKE ABOUT PAGE) ===== */
/* ================================================================ */

/* ===== RESET & BASE ===== */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.contact-page-wrap {
    background: #f0f2f5 !important;
    padding: 20px 0 40px !important;
    min-height: 500px !important;
    width: 100% !important;
    font-family: 'Poppins', 'Segoe UI', sans-serif !important;
}

.contact-container {
    max-width: 1300px !important;
    margin: 0 auto !important;
    padding: 0 30px !important;
    width: 100% !important;
}

/* ================================================================ */
/* ===== HERO HEADER ===== */
/* ================================================================ */
.contact-hero {
    background: #fff !important;
    border-radius: 16px !important;
    padding: 25px 35px !important;
    margin-bottom: 25px !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06) !important;
    text-align: center !important;
}

.contact-hero-content h1 {
    font-size: 28px !important;
    font-weight: 700 !important;
    color: #1f0554 !important;
    margin-bottom: 4px !important;
}

.contact-hero-content h1:after {
    content: '' !important;
    display: block !important;
    width: 50px !important;
    height: 3px !important;
    background: linear-gradient(90deg, #ffc107, #f0a500) !important;
    margin: 8px auto 0 !important;
    border-radius: 2px !important;
}

.contact-breadcrumb {
    font-size: 13px !important;
    color: #888 !important;
    margin-top: 8px !important;
}

.contact-breadcrumb a {
    color: #1f0554 !important;
    text-decoration: none !important;
    font-weight: 600 !important;
}

.contact-breadcrumb a:hover { color: #e74c3c !important; }
.contact-breadcrumb span { margin: 0 6px !important; color: #ccc !important; }

/* ================================================================ */
/* ===== CONTACT TWO COLUMNS ===== */
/* ================================================================ */
.contact-two-columns {
    display: grid !important;
    grid-template-columns: 1fr 1.2fr !important;
    gap: 30px !important;
    margin: 0 0 25px 0 !important;
}

/* ================================================================ */
/* ===== CONTACT INFO ===== */
/* ================================================================ */
.contact-info-section {
    background: #fff !important;
    border-radius: 16px !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06) !important;
    border: 1px solid rgba(0,0,0,0.04) !important;
    overflow: hidden !important;
}

.contact-info-card {
    padding: 30px !important;
}

.contact-tag {
    display: inline-block !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    color: #e74c3c !important;
    text-transform: uppercase !important;
    letter-spacing: 2px !important;
    margin-bottom: 4px !important;
}

.contact-info-card h2 {
    font-size: 24px !important;
    font-weight: 700 !important;
    color: #1f0554 !important;
}

.contact-info-card h2:after {
    content: '' !important;
    display: block !important;
    width: 50px !important;
    height: 3px !important;
    background: #ffc107 !important;
    margin: 6px 0 0 !important;
    border-radius: 2px !important;
}

.contact-desc {
    color: #666 !important;
    line-height: 1.6 !important;
    font-size: 14px !important;
    margin-top: 8px !important;
    margin-bottom: 18px !important;
}

.contact-info-list {
    margin-bottom: 20px !important;
}

.contact-info-item {
    display: flex !important;
    align-items: flex-start !important;
    gap: 14px !important;
    margin-bottom: 10px !important;
    padding: 12px 16px !important;
    background: #f8f9fc !important;
    border-radius: 12px !important;
    transition: 0.3s !important;
}

.contact-info-item:hover {
    transform: translateX(4px) !important;
    background: #fff3e0 !important;
}

.contact-icon {
    width: 40px !important;
    height: 40px !important;
    background: linear-gradient(135deg, #1f0554, #2d0b6e) !important;
    border-radius: 10px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    flex-shrink: 0 !important;
}

.contact-icon i {
    font-size: 16px !important;
    color: #ffc107 !important;
}

.contact-details {
    flex: 1 !important;
    min-width: 0 !important;
}

.contact-label {
    font-size: 10px !important;
    color: #999 !important;
    text-transform: uppercase !important;
    letter-spacing: 1px !important;
    display: block !important;
    margin-bottom: 2px !important;
}

.contact-value {
    font-size: 14px !important;
    font-weight: 600 !important;
    color: #333 !important;
    text-decoration: none !important;
    display: block !important;
    line-height: 1.4 !important;
    word-break: break-word !important;
}

.contact-value:hover {
    color: #e74c3c !important;
}

/* ===== SOCIAL ===== */
.social-follow {
    margin-top: 16px !important;
    padding-top: 16px !important;
    border-top: 1px solid #eee !important;
}

.social-follow h4 {
    font-size: 14px !important;
    font-weight: 700 !important;
    color: #1f0554 !important;
    margin-bottom: 10px !important;
}

.social-icons-list {
    display: flex !important;
    gap: 8px !important;
    flex-wrap: wrap !important;
}

.social-icons-list a {
    width: 36px !important;
    height: 36px !important;
    background: #f0f0f0 !important;
    border-radius: 50% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    color: #555 !important;
    text-decoration: none !important;
    transition: all 0.3s !important;
    font-size: 15px !important;
}

.social-icons-list a:hover {
    background: #ffc107 !important;
    color: #1f0554 !important;
    transform: translateY(-3px) !important;
}

/* ================================================================ */
/* ===== CONTACT FORM ===== */
/* ================================================================ */
.contact-form-section {
    background: #fff !important;
    border-radius: 16px !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06) !important;
    border: 1px solid rgba(0,0,0,0.04) !important;
    overflow: hidden !important;
}

.contact-form-card {
    padding: 30px !important;
}

.contact-form .form-group {
    margin-bottom: 16px !important;
}

.contact-form .form-group label {
    display: block !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    color: #333 !important;
    margin-bottom: 5px !important;
}

.required {
    color: #dc3545 !important;
}

.contact-form .form-group input,
.contact-form .form-group textarea {
    width: 100% !important;
    padding: 10px 14px !important;
    border: 2px solid #e8e8e8 !important;
    border-radius: 10px !important;
    font-size: 14px !important;
    transition: all 0.3s !important;
    font-family: inherit !important;
    background: #fafafa !important;
    color: #333 !important;
}

.contact-form .form-group input:focus,
.contact-form .form-group textarea:focus {
    outline: none !important;
    border-color: #ffc107 !important;
    box-shadow: 0 0 0 3px rgba(255,193,7,0.1) !important;
    background: #ffffff !important;
}

.contact-form .form-group textarea {
    resize: vertical !important;
    min-height: 110px !important;
}

.form-row-2 {
    display: grid !important;
    grid-template-columns: 1fr 1fr !important;
    gap: 16px !important;
}

/* ===== SUBMIT BUTTON ===== */
.submit-btn {
    background: linear-gradient(135deg, #1f0554, #2d0b6e) !important;
    color: #fff !important;
    border: none !important;
    padding: 12px 28px !important;
    border-radius: 40px !important;
    font-size: 15px !important;
    font-weight: 600 !important;
    cursor: pointer !important;
    transition: all 0.3s !important;
    width: 100% !important;
    margin-top: 4px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 10px !important;
}

.submit-btn i {
    transition: transform 0.3s !important;
}

.submit-btn:hover {
    background: linear-gradient(135deg, #ffc107, #e6a800) !important;
    color: #1f0554 !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 5px 20px rgba(255,193,7,0.3) !important;
}

.submit-btn:hover i {
    transform: translateX(5px) !important;
}

/* ===== ALERTS ===== */
.alert-success {
    background: #d4edda !important;
    color: #155724 !important;
    padding: 10px 14px !important;
    border-radius: 10px !important;
    margin-bottom: 16px !important;
    border: 1px solid #c3e6cb !important;
    font-size: 13px !important;
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
}

.alert-error {
    background: #f8d7da !important;
    color: #721c24 !important;
    padding: 10px 14px !important;
    border-radius: 10px !important;
    margin-bottom: 16px !important;
    border: 1px solid #f5c6cb !important;
    font-size: 13px !important;
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
}

/* ================================================================ */
/* ===== MAP ===== */
/* ================================================================ */
.contact-map {
    margin-bottom: 0 !important;
}

.contact-map-container {
    background: #fff !important;
    border-radius: 16px !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06) !important;
    border: 1px solid rgba(0,0,0,0.04) !important;
    overflow: hidden !important;
    padding: 25px !important;
}

.contact-map-container h3 {
    font-size: 20px !important;
    font-weight: 700 !important;
    color: #1f0554 !important;
    margin-bottom: 16px !important;
    text-align: center !important;
}

.contact-map-container h3 i {
    color: #e74c3c !important;
    margin-right: 8px !important;
}

.contact-map-container h3:after {
    content: '' !important;
    display: block !important;
    width: 50px !important;
    height: 3px !important;
    background: #ffc107 !important;
    margin: 8px auto 0 !important;
    border-radius: 2px !important;
}

.contact-map-wrapper {
    border-radius: 14px !important;
    overflow: hidden !important;
}

.contact-map-wrapper iframe {
    width: 100% !important;
    height: 320px !important;
    border: 0 !important;
    display: block !important;
}

/* ================================================================ */
/* ===== RESPONSIVE - FULLY RESPONSIVE ===== */
/* ================================================================ */

@media (max-width: 1200px) {
    .contact-container { padding: 0 20px !important; }
}

@media (max-width: 992px) {
    .contact-container { padding: 0 15px !important; }
    .contact-two-columns {
        grid-template-columns: 1fr !important;
        gap: 25px !important;
    }
    .form-row-2 {
        grid-template-columns: 1fr !important;
        gap: 0 !important;
    }
    .contact-map-wrapper iframe { height: 280px !important; }
    .contact-hero-content h1 { font-size: 24px !important; }
    .contact-hero { padding: 22px 25px !important; }
    .contact-info-card,
    .contact-form-card { padding: 25px !important; }
}

@media (max-width: 768px) {
    .contact-page-wrap { padding: 15px 0 30px !important; }
    .contact-container { padding: 0 12px !important; }
    .contact-hero { padding: 16px 18px !important; }
    .contact-hero-content h1 { font-size: 20px !important; }
    .contact-info-card,
    .contact-form-card { padding: 18px !important; }
    .contact-info-item { padding: 10px 14px !important; gap: 12px !important; }
    .contact-info-card h2 { font-size: 20px !important; }
    .contact-map-wrapper iframe { height: 220px !important; }
    .contact-map-container h3 { font-size: 18px !important; }
    .contact-map-container { padding: 18px !important; }
    .contact-value { font-size: 13px !important; }
    .submit-btn { padding: 11px 20px !important; font-size: 14px !important; }
    .contact-two-columns { gap: 20px !important; margin: 0 0 20px 0 !important; }
    .contact-desc { font-size: 13px !important; }
    .contact-tag { font-size: 10px !important; }
    .contact-breadcrumb { font-size: 12px !important; }
    .contact-map-container h3:after { width: 40px !important; }
}

@media (max-width: 576px) {
    .contact-container { padding: 0 10px !important; }
    .contact-hero { padding: 14px 14px !important; margin-bottom: 16px !important; }
    .contact-hero-content h1 { font-size: 18px !important; }
    .contact-info-card,
    .contact-form-card { padding: 14px !important; }
    .contact-info-item {
        flex-direction: column !important;
        text-align: center !important;
        align-items: center !important;
        padding: 12px !important;
        gap: 10px !important;
    }
    .contact-icon { margin: 0 auto !important; width: 38px !important; height: 38px !important; }
    .contact-icon i { font-size: 15px !important; }
    .contact-info-card h2 {
        font-size: 18px !important;
        text-align: center !important;
    }
    .contact-info-card h2:after { margin: 6px auto 0 !important; }
    .contact-desc { text-align: center !important; font-size: 13px !important; margin-bottom: 14px !important; }
    .contact-tag { display: block !important; text-align: center !important; font-size: 10px !important; }
    .contact-breadcrumb { font-size: 12px !important; }
    .contact-map-wrapper iframe { height: 180px !important; }
    .contact-map-container { padding: 14px !important; }
    .contact-map-container h3 { font-size: 16px !important; margin-bottom: 12px !important; }
    .contact-map-container h3:after { margin: 6px auto 0 !important; }
    .social-icons-list { justify-content: center !important; }
    .social-follow h4 { text-align: center !important; }
    .submit-btn { font-size: 13px !important; padding: 10px 16px !important; }
    .contact-info-item:hover { transform: none !important; }
    .contact-value { font-size: 13px !important; }
    .contact-label { font-size: 10px !important; }
    .contact-form .form-group input,
    .contact-form .form-group textarea {
        padding: 9px 12px !important;
        font-size: 13px !important;
    }
    .contact-form .form-group label { font-size: 12px !important; }
    .contact-two-columns { gap: 16px !important; margin: 0 0 16px 0 !important; }
    .alert-success,
    .alert-error { padding: 8px 12px !important; font-size: 12px !important; }
}

@media (max-width: 400px) {
    .contact-container { padding: 0 8px !important; }
    .contact-hero { padding: 12px 10px !important; margin-bottom: 12px !important; }
    .contact-hero-content h1 { font-size: 16px !important; }
    .contact-info-card,
    .contact-form-card { padding: 10px !important; }
    .contact-info-card h2 { font-size: 16px !important; }
    .contact-info-item { padding: 10px !important; gap: 8px !important; }
    .contact-icon { width: 34px !important; height: 34px !important; }
    .contact-icon i { font-size: 14px !important; }
    .contact-value { font-size: 12px !important; }
    .submit-btn { font-size: 12px !important; padding: 9px 12px !important; }
    .contact-form .form-group input,
    .contact-form .form-group textarea {
        padding: 8px 10px !important;
        font-size: 12px !important;
    }
    .contact-map-wrapper iframe { height: 150px !important; }
    .contact-map-container { padding: 10px !important; }
    .contact-map-container h3 { font-size: 14px !important; }
    .social-icons-list a { width: 32px !important; height: 32px !important; font-size: 13px !important; }
    .contact-two-columns { gap: 12px !important; margin: 0 0 12px 0 !important; }
    .contact-form .form-group { margin-bottom: 12px !important; }
    .contact-tag { font-size: 9px !important; }
    .contact-desc { font-size: 12px !important; }
    .contact-breadcrumb { font-size: 11px !important; }
    .contact-hero-content h1:after { width: 40px !important; height: 2px !important; }
}
</style>

<script>
// =============================================
// ===== CART, WISHLIST, COMPARE FUNCTIONS =====
// =============================================
function updateCartCount() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let total = cart.reduce((s, i) => s + i.quantity, 0);
    document.querySelectorAll('.cart-count').forEach(b => { 
        if (b) { 
            b.innerText = total; 
            b.style.display = total === 0 ? 'none' : 'flex'; 
        } 
    });
}

function updateWishlistCount() {
    let w = JSON.parse(localStorage.getItem('wishlist')) || [];
    document.querySelectorAll('.wishlist-count').forEach(b => { 
        if (b) { 
            b.innerText = w.length; 
            b.style.display = w.length === 0 ? 'none' : 'flex'; 
        } 
    });
}

function updateCompareCount() {
    let c = JSON.parse(localStorage.getItem('compareList')) || [];
    document.querySelectorAll('.compare-count').forEach(b => { 
        if (b) { 
            b.innerText = c.length; 
            b.style.display = c.length === 0 ? 'none' : 'flex'; 
        } 
    });
}

document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    updateWishlistCount();
    updateCompareCount();
});
</script>