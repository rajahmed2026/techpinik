<?php
// =============================================
// HEADER MIDDLE - Logo, Search, Social Icons
// =============================================

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
$site_url = $protocol . $host . '/';

if (!function_exists('get_site_settings')) {
    $config_path = $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
    $helper_path = $_SERVER['DOCUMENT_ROOT'] . '/config/settings_helper.php';
    if (file_exists($config_path) && !function_exists('getDB')) {
        require_once $config_path;
    }
    if (file_exists($helper_path)) {
        require_once $helper_path;
    }
}

if (!function_exists('get_site_settings')) {
    function get_site_settings() {
        static $settings = null;
        if ($settings !== null) return $settings;
        try {
            if (!function_exists('getDB')) {
                require_once $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
            }
            $conn = getDB();
            $r = $conn->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
            $settings = $r && $r->num_rows > 0 ? $r->fetch_assoc() : [];
        } catch (Exception $e) {
            $settings = [];
        }
        return $settings;
    }
}

$site_settings = get_site_settings();
$site_logo_path = $site_settings['site_logo'] ?? '';
$site_favicon_path = $site_settings['site_favicon'] ?? '';
$settings_updated = $site_settings['updated_at'] ?? time();
$cache_bust = strtotime($settings_updated);

if (!empty($site_logo_path)) {
    $logo_url = (strpos($site_logo_path, 'http') === 0)
        ? $site_logo_path
        : rtrim($site_url, '/') . '/' . ltrim($site_logo_path, '/');
    $logo_url .= '?v=' . $cache_bust;
} else {
    $logo_url = rtrim($site_url, '/') . '/assets/images/logo.png';
}

if (!empty($site_favicon_path)) {
    $favicon_url = (strpos($site_favicon_path, 'http') === 0)
        ? $site_favicon_path
        : rtrim($site_url, '/') . '/' . ltrim($site_favicon_path, '/');
    $favicon_url .= '?v=' . $cache_bust;
} else {
    $favicon_url = rtrim($site_url, '/') . '/favicon.ico';
}

$social_facebook  = $site_settings['facebook_url'] ?? '';
$social_instagram = $site_settings['instagram_url'] ?? '';
$social_youtube   = $site_settings['youtube_url'] ?? '';
$social_linkedin  = $site_settings['linkedin_url'] ?? '';
$social_whatsapp  = $site_settings['whatsapp_number'] ?? '';

$whatsapp_link = 'https://wa.me/';
if (!empty($social_whatsapp)) {
    $whatsapp_digits = preg_replace('/[^0-9]/', '', $social_whatsapp);
    $whatsapp_link = 'https://wa.me/' . $whatsapp_digits;
}

$page_title = $page_title ?? ($site_settings['meta_title'] ?? 'TechPinik - Your Ultimate Tech Destination');
$page_description = $page_description ?? ($site_settings['meta_description'] ?? 'Discover the latest gadgets, electronics, and accessories at TechPinik.');
$og_image = $og_image_url ?? $site_url . 'assets/images/og-image-new.jpg';
$current_url = $canonical_url ?? $site_url . ltrim($_SERVER['REQUEST_URI'], '/');
$current_url = rtrim($current_url, '/') . '/';

$fb_pixel_id = $site_settings['facebook_pixel_id'] ?? (defined('META_PIXEL_ID') ? META_PIXEL_ID : '1309455578057973');
$fb_pageview_event_id = 'pv_' . bin2hex(random_bytes(8));

if(!isset($GLOBALS['fb_pixel_loaded']) && !empty($fb_pixel_id)) {
    $GLOBALS['fb_pixel_loaded'] = true;
    $meta_js_base = rtrim($site_url, '/');
    ?>
    <!-- Meta Pixel Code -->
    <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    (function(){
      var am = { country: 'bd' };
      try {
        var saved = JSON.parse(localStorage.getItem('tp_customer') || '{}');
        if (saved.phone) {
          var ph = String(saved.phone).replace(/\D+/g, '');
          if (ph.indexOf('880') === 0) am.ph = ph;
          else if (ph.charAt(0) === '0') am.ph = '88' + ph;
          else if (ph.length === 10) am.ph = '880' + ph;
          else am.ph = ph;
        }
        if (saved.name) {
          var parts = String(saved.name).trim().toLowerCase().split(/\s+/);
          if (parts[0]) am.fn = parts[0];
          if (parts.length > 1) am.ln = parts.slice(1).join(' ');
          else if (parts[0]) am.ln = parts[0];
        }
        if (am.ph) am.external_id = am.ph;
      } catch (e) {}
      fbq('init', '<?php echo htmlspecialchars($fb_pixel_id, ENT_QUOTES); ?>', am);
      fbq('track', 'PageView', {}, { eventID: '<?php echo $fb_pageview_event_id; ?>' });
    })();
    window.TECHPINIK_META = Object.assign({
      currency: 'BDT',
      pixelId: '<?php echo htmlspecialchars($fb_pixel_id, ENT_QUOTES); ?>',
      capiUrl: '<?php echo htmlspecialchars($meta_js_base, ENT_QUOTES); ?>/api/meta-capi-event.php',
      pageViewEventId: '<?php echo $fb_pageview_event_id; ?>'
    }, <?php
      $__meta_boot = [];
      if (!empty($meta_view_content) && is_array($meta_view_content)) {
          $__meta_boot['viewContent'] = $meta_view_content;
      }
      if (!empty($meta_search_event) && is_array($meta_search_event)) {
          $__meta_boot['search'] = $meta_search_event;
      }
      echo json_encode($__meta_boot, JSON_UNESCAPED_UNICODE);
    ?>);
    </script>
    <noscript><img height="1" width="1" style="display:none"
    src="https://www.facebook.com/tr?id=<?php echo htmlspecialchars($fb_pixel_id); ?>&ev=PageView&noscript=1"
    /></noscript>
    <script src="<?php echo htmlspecialchars($meta_js_base); ?>/assets/js/meta-pixel.js?v=3" defer></script>
    <!-- End Meta Pixel Code -->
    <?php
}
if (empty($GLOBALS['tiktok_pixel_loaded'])) {
    $GLOBALS['tiktok_pixel_loaded'] = true;
    ?>
    <!-- TikTok Pixel Code Start -->
    <script>
    !function (w, d, t) {
      w.TiktokAnalyticsObject = t;
      var ttq = w[t] = w[t] || [];
      ttq.methods = ["page", "track", "identify", "instances", "debug", "on", "off", "once", "ready", "alias", "group", "enableCookie", "disableCookie", "holdConsent", "revokeConsent", "grantConsent"];
      ttq.setAndDefer = function (t, e) {
        t[e] = function () {
          t.push([e].concat(Array.prototype.slice.call(arguments, 0)));
        };
      };
      for (var i = 0; i < ttq.methods.length; i++) {
        ttq.setAndDefer(ttq, ttq.methods[i]);
      }
      ttq.instance = function (t) {
        for (var e = ttq._i[t] || [], n = 0; n < ttq.methods.length; n++) {
          ttq.setAndDefer(e, ttq.methods[n]);
        }
        return e;
      };
      ttq.load = function (e, n) {
        var r = "https://analytics.tiktok.com/i18n/pixel/events.js";
        ttq._i = ttq._i || {};
        ttq._i[e] = [];
        ttq._i[e]._u = r;
        ttq._t = ttq._t || {};
        ttq._t[e] = +new Date;
        ttq._o = ttq._o || {};
        ttq._o[e] = n || {};
        n = document.createElement("script");
        n.type = "text/javascript";
        n.async = !0;
        n.src = r + "?sdkid=" + e + "&lib=" + t;
        e = document.getElementsByTagName("script")[0];
        e.parentNode.insertBefore(n, e);
      };
      ttq.load('DBKF93JC77U24SKT8A2G');
      ttq.page();
    }(window, document, 'ttq');
    </script>
    <!-- TikTok Pixel Code End -->
    <?php
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<!-- Google Tag Manager -->
<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-WB7CB3MQ"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag("js", new Date());
</script>
<!-- End Google Tag Manager -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">

    <title><?php echo htmlspecialchars($page_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">

    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($favicon_url); ?>">
    <link rel="shortcut icon" href="<?php echo htmlspecialchars($favicon_url); ?>">

    <meta property="og:title" content="<?php echo htmlspecialchars($page_title); ?>" />
    <meta property="og:description" content="<?php echo htmlspecialchars($page_description); ?>" />
    <meta property="og:type" content="website" />
    <meta property="og:url" content="<?php echo $current_url; ?>" />
    <meta property="og:image" content="<?php echo $og_image; ?>" />
    <meta property="og:image:secure_url" content="<?php echo $og_image; ?>" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="630" />
    <meta property="og:site_name" content="<?php echo htmlspecialchars($site_settings['site_name'] ?? 'TechPinik'); ?>" />
    <meta property="og:locale" content="en_US" />

    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="<?php echo htmlspecialchars($page_title); ?>" />
    <meta name="twitter:description" content="<?php echo htmlspecialchars($page_description); ?>" />
    <meta name="twitter:image" content="<?php echo $og_image; ?>" />

    <link rel="canonical" href="<?php echo $current_url; ?>" />
    <meta name="robots" content="index, follow" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        .header-middle,
        .header-middle * {
            font-family: 'Trebuchet MS', 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .header-middle {
            background: #ffffff;
            padding: 15px 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-bottom: 1px solid #e0e0e0;
            font-family: 'Trebuchet MS', 'Inter', sans-serif;
        }
        .header-middle-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 160px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 30px;
        }
        .logo {
            flex-shrink: 0;
        }
        .logo img {
            max-height: 50px;
            width: auto;
            max-width: 200px;
            object-fit: contain;
            display: block;
        }
        .search-area {
            flex: 1;
            max-width: 500px;
            position: relative;
        }
        .search-area form {
            display: flex;
            border: 1px solid #ffb84d;
            border-radius: 50px;
            overflow: hidden;
            background: #fff;
            transition: all 0.3s ease;
        }
        .search-area form:focus-within {
            border-color: #ffc107;
            box-shadow: 0 0 0 3px rgba(255,193,7,0.1);
        }
        .search-area input {
            flex: 1;
            padding: 12px 18px;
            border: none;
            outline: none;
            font-size: 14px;
            background: transparent;
            font-family: 'Trebuchet MS', 'Inter', sans-serif;
            font-weight: 500;
            color: #333;
            letter-spacing: 0.2px;
        }
        .search-area input::placeholder {
            color: #999;
            font-weight: 400;
            font-family: 'Trebuchet MS', 'Inter', sans-serif;
        }
        .search-area button {
            background: #ffb84d;
            border: none;
            padding: 0 25px;
            color: #fff;
            cursor: pointer;
            transition: all 0.3s ease;
            flex-shrink: 0;
            font-family: 'Trebuchet MS', 'Inter', sans-serif;
            font-size: 14px;
        }
        .search-area button:hover {
            background: #ffc107;
            color: #1f0554;
        }
        .live-search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            margin-top: 8px;
            z-index: 1000;
            display: none;
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid #e0e0e0;
            font-family: 'Trebuchet MS', 'Inter', sans-serif;
        }
        .live-search-results.show { display: block; }
        .live-search-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 15px;
            text-decoration: none;
            border-bottom: 1px solid #eee;
            transition: background 0.2s;
            font-family: 'Trebuchet MS', 'Inter', sans-serif;
        }
        .live-search-item:last-child { border-bottom: none; }
        .live-search-item:hover { background: #f8f9fa; }
        .live-search-item img {
            width: 40px;
            height: 40px;
            object-fit: contain;
            background: #f5f5f5;
            border-radius: 8px;
            padding: 4px;
            flex-shrink: 0;
        }
        .live-search-info { flex: 1; min-width: 0; }
        .live-search-info h4 {
            font-size: 13px;
            font-weight: 600;
            color: #333;
            margin-bottom: 2px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-family: 'Trebuchet MS', 'Inter', sans-serif;
        }
        .live-search-info p {
            font-size: 12px;
            color: #e67e22;
            font-weight: 700;
            font-family: 'Trebuchet MS', 'Inter', sans-serif;
        }
        .no-results {
            padding: 20px;
            text-align: center;
            color: #888;
            font-size: 13px;
            font-family: 'Trebuchet MS', 'Inter', sans-serif;
        }
        .track-order-btn {
            display: flex;
            align-items: center;
            gap: 6px;
            background: #ffb84d;
            color: #fff;
            padding: 8px 18px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
            transition: all 0.3s ease;
            flex-shrink: 0;
            font-family: 'Trebuchet MS', 'Inter', sans-serif;
            letter-spacing: 0.3px;
        }
        .track-order-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,206,229,0.3);
            color: #fff;
        }
        .social-icons {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .social-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #ffb84d;
            color: white;
            font-size: 16px;
            transition: all 0.3s ease;
            text-decoration: none;
            font-family: 'Font Awesome 6 Brands', 'Font Awesome 6 Free', 'Font Awesome 5 Brands', 'Font Awesome 5 Free', sans-serif;
        }
        .social-icon:hover {
            transform: translateY(-3px);
            color: #fff;
        }
        .social-icon.facebook:hover { background: #1877f2; }
        .social-icon.instagram:hover { background: linear-gradient(45deg, #f09433, #d62976, #962fbf); }
        .social-icon.youtube:hover { background: #ff0000; }
        .social-icon.whatsapp:hover { background: #25d366; }
        .social-icon.linkedin:hover { background: #0077b5; }

        @media (max-width: 1200px) {
            .header-middle-container { padding: 0 40px; gap: 20px; }
            .logo img { max-height: 45px; max-width: 160px; }
            .search-area { max-width: 400px; }
        }
        @media (max-width: 992px) {
            .header-middle-container { padding: 0 30px; gap: 15px; }
            .logo img { max-height: 40px; max-width: 140px; }
            .search-area { max-width: 320px; }
            .search-area input { padding: 10px 14px; font-size: 13px; }
            .search-area button { padding: 0 18px; font-size: 14px; }
            .track-order-btn { padding: 7px 14px; font-size: 12px; }
            .social-icon { width: 34px; height: 34px; font-size: 14px; }
        }
        @media (max-width: 768px) {
            .header-middle { display: none !important; }
        }
        @media (min-width: 769px) {
            .header-middle { display: block !important; }
        }
    </style>
</head>
<body>
<div class="header-middle">
    <div class="header-middle-container">
        <div class="logo">
            <a href="<?php echo $site_url; ?>">
                <img src="<?php echo htmlspecialchars($logo_url); ?>"
                     alt="<?php echo htmlspecialchars($site_settings['site_name'] ?? 'TechPinik'); ?>"
                     onerror="this.onerror=null; this.src='<?php echo rtrim($site_url, '/'); ?>/assets/images/logo.png'">
            </a>
        </div>

        <div class="search-area">
            <form action="<?php echo $site_url; ?>search" method="GET" autocomplete="off" id="liveSearchForm">
                <input type="text" name="q" id="liveSearchInput" placeholder="Search products...">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
            <div id="liveSearchResults" class="live-search-results"></div>
        </div>

        <a href="<?php echo $site_url; ?>track-order" class="track-order-btn desktop-only">
            <i class="fas fa-truck"></i>
            <span>TRACK</span>
        </a>

        <div class="social-icons">
            <?php if(!empty($social_facebook)): ?>
            <a href="<?php echo htmlspecialchars($social_facebook); ?>" target="_blank" class="social-icon facebook" title="Facebook">
                <i class="fab fa-facebook-f"></i>
            </a>
            <?php endif; ?>

            <?php if(!empty($social_instagram)): ?>
            <a href="<?php echo htmlspecialchars($social_instagram); ?>" target="_blank" class="social-icon instagram" title="Instagram">
                <i class="fab fa-instagram"></i>
            </a>
            <?php endif; ?>

            <?php if(!empty($social_youtube)): ?>
            <a href="<?php echo htmlspecialchars($social_youtube); ?>" target="_blank" class="social-icon youtube" title="YouTube">
                <i class="fab fa-youtube"></i>
            </a>
            <?php endif; ?>

            <?php if(!empty($social_whatsapp)): ?>
            <a href="<?php echo htmlspecialchars($whatsapp_link); ?>" target="_blank" class="social-icon whatsapp" title="WhatsApp">
                <i class="fab fa-whatsapp"></i>
            </a>
            <?php endif; ?>

            <?php if(!empty($social_linkedin)): ?>
            <a href="<?php echo htmlspecialchars($social_linkedin); ?>" target="_blank" class="social-icon linkedin" title="LinkedIn">
                <i class="fab fa-linkedin-in"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('liveSearchInput');
    const resultsDiv = document.getElementById('liveSearchResults');
    const searchForm = document.getElementById('liveSearchForm');
    let debounceTimer;

    if (searchInput && resultsDiv) {

        function escapeHtml(str) {
            if (!str) return '';
            var div = document.createElement('div');
            div.textContent = String(str);
            return div.innerHTML;
        }

        // ⚡ slug helper (ইংরেজি হলে slug, বাংলা হলে product-{id})
        function makeSafeDetailUrl(id, name, siteUrl) {
            var slug = String(name || '').toLowerCase();
            slug = slug.replace(/[^a-z0-9\s-]+/g, '');
            slug = slug.replace(/[\s-]+/g, '-').replace(/^-+|-+$/g, '');
            
            // যদি slug খালি হয় (বাংলা নাম), তবে product-{id}
            if (!slug || slug.length < 3) {
                return siteUrl + '/detail/product-' + id;
            }
            return siteUrl + '/detail/' + slug;
        }

        function performSearch(query) {
            query = String(query || '').trim();
            if (query.length < 2) {
                resultsDiv.classList.remove('show');
                resultsDiv.innerHTML = '';
                return;
            }

            const siteUrl = window.location.origin;
            const searchUrl = siteUrl + '/search?ajax_search=1&q=' + encodeURIComponent(query) + '&_t=' + Date.now();

            fetch(searchUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store'
            })
            .then(function(response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then(function(data) {
                let items = [];
                if (data && data.success && Array.isArray(data.data)) {
                    items = data.data;
                } else if (Array.isArray(data)) {
                    items = data.map(function(p) {
                        return {
                            id:    p.id,
                            name:  p.name || '',
                            price: p.price || '0',
                            image: p.image || '/assets/images/no-image.png',
                            url:   '/detail/product-' + (p.id || 0)
                        };
                    });
                }

                if (items.length > 0) {
                    let html = '';
                    items.forEach(function(product) {
                        var name = String(product.name || '');
                        var safeName = name.length > 40 ? name.substring(0, 40) + '...' : name;
                        var imgUrl = product.image || (siteUrl + '/assets/images/no-image.png');
                        
                        // ⚡ 404-মুক্ত লিংক
                        var linkUrl = product.url || makeSafeDetailUrl(product.id, product.name, siteUrl);

                        var priceTxt = product.price || '0';
                        html += '<a href="' + linkUrl + '" class="live-search-item">' +
                            '<img src="' + imgUrl + '" onerror="this.onerror=null; this.src=\'' + siteUrl + '/assets/images/no-image.png\'" alt="">' +
                            '<div class="live-search-info">' +
                                '<h4>' + escapeHtml(safeName) + '</h4>' +
                                '<p>Tk. ' + escapeHtml(priceTxt) + '</p>' +
                            '</div>' +
                        '</a>';
                    });
                    resultsDiv.innerHTML = html;
                    resultsDiv.classList.add('show');
                } else {
                    resultsDiv.innerHTML = '<div class="no-results"><i class="fas fa-search"></i> No products found for "' + escapeHtml(query) + '"</div>';
                    resultsDiv.classList.add('show');
                }
            })
            .catch(function(error) {
                console.error('Search error:', error);
                resultsDiv.innerHTML = '<div class="no-results"><i class="fas fa-exclamation-triangle"></i> Error searching. Please try again.</div>';
                resultsDiv.classList.add('show');
            });
        }

        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            var query = this.value;
            if (query.trim().length < 2) {
                resultsDiv.classList.remove('show');
                resultsDiv.innerHTML = '';
                return;
            }
            debounceTimer = setTimeout(function() { performSearch(query); }, 350);
        });

        searchInput.addEventListener('focus', function() {
            if (this.value.trim().length >= 2) performSearch(this.value);
        });

        document.addEventListener('click', function(e) {
            var searchArea = document.querySelector('.search-area');
            if (searchArea && !searchArea.contains(e.target)) {
                resultsDiv.classList.remove('show');
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                resultsDiv.classList.remove('show');
                if (searchInput) searchInput.blur();
            }
        });

        if (searchForm) {
            searchForm.addEventListener('submit', function(e) {
                var q = searchInput.value.trim();
                if (q.length === 0) {
                    e.preventDefault();
                    searchInput.focus();
                    return false;
                }
            });
        }
    }
});
</script>
</body>
</html>