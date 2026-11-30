<?php
// ============================================================
// home-pages/customer-review.php
// Customer Reviews + Prev/Next Arrows
// ============================================================

if (!isset($base_url)) {
    $base_url = defined('SITE_URL') ? rtrim(SITE_URL, '/') : '';
}

if (!isset($conn) || !$conn) {
    if (function_exists('getDB')) $conn = getDB();
}

$cr_reviews = [];
if (isset($conn) && $conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS `customer_reviews` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `image` VARCHAR(255) NOT NULL,
        `customer_name` VARCHAR(100) DEFAULT NULL,
        `customer_photo` VARCHAR(255) DEFAULT NULL,
        `order_position` INT(11) DEFAULT 0,
        `status` VARCHAR(20) DEFAULT 'active',
        `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $q = $conn->query("SELECT id, image, customer_name, customer_photo FROM customer_reviews WHERE status = 'active' ORDER BY order_position ASC, id DESC");
    if ($q && $q->num_rows > 0) {
        while ($row = $q->fetch_assoc()) {
            if (empty($row['image'])) continue;
            $cr_reviews[] = [
                'id' => (int)$row['id'],
                'image' => $base_url . '/' . ltrim($row['image'], '/'),
                'name' => !empty($row['customer_name']) ? $row['customer_name'] : '',
                'photo' => !empty($row['customer_photo']) ? $base_url . '/' . ltrim($row['customer_photo'], '/') : ''
            ];
        }
    }
}

if (empty($cr_reviews)) {
    return;
}

$review_section_id = 'reviews-' . uniqid();
?>

<!-- ============================================================ -->
<!-- ===== CUSTOMER REVIEWS ===== -->
<!-- ============================================================ -->
<div class="cr-reviews-section" data-review-id="<?php echo $review_section_id; ?>">
    <div class="cr-container">
        <div class="cr-section-header">
            <h2 class="cr-section-title">Customer Reviews</h2>
        </div>

        <div class="cr-reviews-wrapper">
            <!-- Prev Arrow -->
            <button type="button" 
                    class="cr-nav-btn cr-nav-prev" 
                    id="<?php echo $review_section_id; ?>-prev"
                    aria-label="Previous"
                    onclick="crSlidePrev('<?php echo $review_section_id; ?>')">
                <i class="fas fa-chevron-left"></i>
            </button>

            <div class="cr-reviews-viewport">
                <div class="cr-reviews-track" id="<?php echo $review_section_id; ?>-track">
                    <?php 
                    for ($loop = 0; $loop < 2; $loop++):
                        foreach ($cr_reviews as $review): 
                            $initial = !empty($review['name']) ? strtoupper(substr($review['name'], 0, 1)) : 'U';
                        ?>
                        <div class="cr-review-card" 
                             data-img="<?php echo htmlspecialchars($review['image']); ?>"
                             data-name="<?php echo !empty($review['name']) ? htmlspecialchars($review['name']) : 'Verified Customer'; ?>"
                             onclick="openCrLightbox(this)">
                            
                            <div class="cr-review-screenshot">
                                <img src="<?php echo htmlspecialchars($review['image']); ?>" 
                                     alt="<?php echo !empty($review['name']) ? htmlspecialchars($review['name']) : 'Customer Review'; ?>"
                                     loading="lazy"
                                     onerror="this.src='<?php echo $base_url; ?>/assets/images/no-image.png'">
                                
                                <div class="cr-review-zoom">
                                    <i class="fas fa-search-plus"></i>
                                </div>
                            </div>

                            <div class="cr-review-stars">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>

                            <div class="cr-review-user">
                                <div class="cr-review-avatar">
                                    <?php if (!empty($review['photo'])): ?>
                                        <img src="<?php echo htmlspecialchars($review['photo']); ?>" 
                                             alt="<?php echo htmlspecialchars($review['name']); ?>"
                                             onerror="this.style.display='none';">
                                    <?php else: ?>
                                        <span><?php echo $initial; ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="cr-review-user-info">
                                    <h5><?php echo !empty($review['name']) ? htmlspecialchars($review['name']) : 'Verified Customer'; ?></h5>
                                </div>
                            </div>
                        </div>
                    <?php 
                        endforeach;
                    endfor; 
                    ?>
                </div>
            </div>

            <!-- Next Arrow -->
            <button type="button" 
                    class="cr-nav-btn cr-nav-next" 
                    id="<?php echo $review_section_id; ?>-next"
                    aria-label="Next"
                    onclick="crSlideNext('<?php echo $review_section_id; ?>')">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>

        <div class="cr-review-dots" id="<?php echo $review_section_id; ?>-dots"></div>
    </div>
</div>

<!-- ============================================================ -->
<!-- ===== LIGHTBOX MODAL ===== -->
<!-- ============================================================ -->
<div class="cr-lightbox" id="<?php echo $review_section_id; ?>-lightbox" onclick="closeCrLightbox(event, '<?php echo $review_section_id; ?>')">
    <div class="cr-lightbox-content" onclick="event.stopPropagation();">
        <button class="cr-lightbox-close" onclick="closeCrLightbox(event, '<?php echo $review_section_id; ?>', true)">
            <i class="fas fa-times"></i>
        </button>
        <div class="cr-lightbox-img-wrap">
            <img src="" alt="Review" id="<?php echo $review_section_id; ?>-lightbox-img">
        </div>
        <div class="cr-lightbox-name">
            <i class="fas fa-user-circle"></i>
            <span id="<?php echo $review_section_id; ?>-lightbox-name"></span>
        </div>
    </div>
</div>

<style>
/* ============================================================ */
/* ===== CUSTOMER REVIEWS ===== */
/* ============================================================ */
.cr-reviews-section {
    padding: 28px 0;
    background: #fdf9f3;
    overflow: hidden;
}

.cr-reviews-section .cr-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 30px;
    width: 100%;
}

.cr-section-header {
    margin-bottom: 18px;
}

.cr-section-title {
    font-size: 18px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0;
    padding-bottom: 8px;
    border-bottom: 2px solid #e8ecf1;
    display: inline-block;
}

/* ===== WRAPPER (holds arrows + viewport) ===== */
.cr-reviews-wrapper {
    position: relative;
    padding: 0 50px;
}

.cr-reviews-viewport {
    overflow: hidden;
    padding: 4px 0;
}

.cr-reviews-track {
    display: flex;
    gap: 20px;
    transition: transform 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    will-change: transform;
    cursor: grab;
}

.cr-reviews-track:active {
    cursor: grabbing;
}

/* ============================================================ */
/* ===== ARROW BUTTONS ===== */
/* ============================================================ */
.cr-nav-btn {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 44px;
    height: 44px;
    background: #ffffff;
    border: 1px solid #e8ecf1;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #1a1a2e;
    font-size: 15px;
    z-index: 10;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    font-family: inherit;
    padding: 0;
}

.cr-nav-btn:hover {
    background: linear-gradient(135deg, #ffb84d, #ff9f4a);
    color: #ffffff;
    border-color: transparent;
    transform: translateY(-50%) scale(1.1);
    box-shadow: 0 8px 25px rgba(255, 184, 77, 0.4);
}

.cr-nav-btn:active {
    transform: translateY(-50%) scale(0.95);
}

.cr-nav-btn i {
    font-size: 16px;
    line-height: 1;
}

.cr-nav-prev { left: 0; }
.cr-nav-next { right: 0; }

.cr-nav-btn:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.cr-nav-btn:disabled:hover {
    background: #ffffff;
    color: #1a1a2e;
    transform: translateY(-50%) scale(1);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
}

/* ===== REVIEW CARD ===== */
.cr-review-card {
    flex: 0 0 calc(20% - 16px);
    min-width: 200px;
    background: #ffffff;
    border-radius: 12px;
    padding: 12px 12px 14px;
    border: 1px solid #ececec;
    box-shadow: 0 1px 6px rgba(0, 0, 0, 0.03);
    transition: all 0.25s ease;
    display: flex;
    flex-direction: column;
    min-height: 360px;
    cursor: pointer;
}

.cr-review-card:hover {
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.07);
    border-color: #dcdcdc;
    transform: translateY(-2px);
}

.cr-review-screenshot {
    position: relative;
    width: 100%;
    height: 260px;
    border-radius: 8px;
    overflow: hidden;
    background: #f5f5f5;
    margin-bottom: 8px;
    border: 1px solid #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.cr-review-screenshot img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top;
    display: block;
    transition: transform 0.4s ease;
}

.cr-review-card:hover .cr-review-screenshot img {
    transform: scale(1.03);
}

.cr-review-zoom {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(0,0,0,0) 50%, rgba(0,0,0,0.6) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s;
}

.cr-review-card:hover .cr-review-zoom {
    opacity: 1;
}

.cr-review-zoom i {
    width: 44px;
    height: 44px;
    background: rgba(255, 255, 255, 0.95);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ff9f4a;
    font-size: 16px;
    transform: scale(0.6);
    transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
    box-shadow: 0 8px 24px rgba(0,0,0,0.2);
}

.cr-review-card:hover .cr-review-zoom i {
    transform: scale(1);
}

.cr-review-stars {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 2px;
    margin-bottom: 6px;
    font-size: 12px;
    line-height: 1;
}

.cr-review-stars i {
    color: #ffc107;
}

/* ===== AVATAR ===== */
.cr-review-user {
    display: flex;
    align-items: center;
    gap: 8px;
    padding-top: 8px;
    border-top: 1px solid #f2f2f2;
    margin-top: auto;
}

.cr-review-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    overflow: hidden;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #ffb84d, #ff9f4a);
    box-shadow: 0 2px 8px rgba(255, 184, 77, 0.3);
}

.cr-review-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
    display: block;
}

.cr-review-avatar span {
    color: #ffffff;
    font-size: 13px;
    font-weight: 800;
    text-transform: uppercase;
    line-height: 1;
}

.cr-review-user-info {
    display: flex;
    flex-direction: column;
    min-width: 0;
    flex: 1;
}

.cr-review-user-info h5 {
    font-size: 12px;
    font-weight: 600;
    color: #1a1a2e;
    margin: 0;
    line-height: 1.3;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* ===== DOTS ===== */
.cr-review-dots {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 6px;
    margin-top: 18px;
}

.cr-review-dots .cr-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #dcdcdc;
    cursor: pointer;
    transition: all 0.3s ease;
    border: none;
    padding: 0;
}

.cr-review-dots .cr-dot:hover {
    background: #b0b0b0;
}

.cr-review-dots .cr-dot.active {
    background: #ff6b35;
    width: 22px;
    border-radius: 5px;
}

/* ============================================================ */
/* ===== LIGHTBOX MODAL ===== */
/* ============================================================ */
.cr-lightbox {
    position: fixed;
    inset: 0;
    background: rgba(10, 10, 20, 0.92);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 999999;
    padding: 20px;
    opacity: 0;
    transition: opacity 0.3s;
}

.cr-lightbox.open {
    display: flex;
    opacity: 1;
}

.cr-lightbox-content {
    position: relative;
    max-width: 420px;
    width: 100%;
    max-height: 92vh;
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 30px 80px rgba(0, 0, 0, 0.6);
    animation: crLightboxIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
}

@keyframes crLightboxIn {
    from { transform: scale(0.85); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

.cr-lightbox-img-wrap {
    max-height: 78vh;
    overflow: auto;
    background: #f5f5f5;
}

.cr-lightbox-img-wrap img {
    width: 100%;
    height: auto;
    display: block;
}

.cr-lightbox-close {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 38px;
    height: 38px;
    background: rgba(255, 255, 255, 0.95);
    border: none;
    border-radius: 50%;
    cursor: pointer;
    color: #1a1a2e;
    font-size: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10;
    transition: 0.3s;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.cr-lightbox-close:hover {
    background: #dc3545;
    color: #fff;
    transform: rotate(90deg);
}

.cr-lightbox-name {
    padding: 12px 20px;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 14px;
    font-weight: 700;
    color: #1a1a2e;
    border-top: 1px solid #f0f0f0;
}

.cr-lightbox-name i {
    color: #ffb84d;
    font-size: 16px;
}

/* ============================================================ */
/* ===== RESPONSIVE ===== */
/* ============================================================ */
@media (max-width: 1200px) {
    .cr-reviews-section .cr-container { padding: 0 20px; }
    .cr-review-card { flex: 0 0 calc(25% - 15px); min-width: 190px; }
    .cr-reviews-wrapper { padding: 0 45px; }
}

@media (max-width: 992px) {
    .cr-reviews-section .cr-container { padding: 0 15px; }
    .cr-review-card { flex: 0 0 calc(33.333% - 13.33px); min-width: 180px; }
    .cr-review-screenshot { height: 230px; }
    .cr-reviews-wrapper { padding: 0 40px; }
    .cr-nav-btn { width: 38px; height: 38px; font-size: 13px; }
    .cr-nav-btn i { font-size: 14px; }
}

@media (max-width: 768px) {
    .cr-reviews-section { padding: 20px 0; }
    .cr-reviews-section .cr-container { padding: 0 12px; }
    .cr-section-title { font-size: 15px; padding-bottom: 6px; }
    .cr-section-header { margin-bottom: 14px; }
    .cr-reviews-track { gap: 12px; }
    .cr-reviews-wrapper { padding: 0 32px; }
    .cr-review-card { 
        flex: 0 0 calc(50% - 6px);
        min-width: 160px;
        padding: 10px 10px 12px;
        min-height: 320px;
        border-radius: 10px;
    }
    .cr-review-screenshot { height: 210px; margin-bottom: 6px; }
    .cr-review-stars { font-size: 11px; margin-bottom: 5px; }
    .cr-review-avatar { width: 28px; height: 28px; }
    .cr-review-avatar span { font-size: 12px; }
    .cr-review-user-info h5 { font-size: 11px; }
    .cr-review-dots { margin-top: 14px; }
    .cr-lightbox-content { max-width: 100%; }
    .cr-nav-btn { width: 34px; height: 34px; }
    .cr-nav-btn i { font-size: 12px; }
}

@media (max-width: 480px) {
    .cr-reviews-section { padding: 16px 0; }
    .cr-reviews-section .cr-container { padding: 0 10px; }
    .cr-reviews-wrapper { padding: 0 26px; }
    .cr-review-card { 
        flex: 0 0 calc(50% - 5px);
        padding: 9px 9px 11px;
        min-height: 300px;
    }
    .cr-review-screenshot { height: 190px; }
    .cr-review-stars { font-size: 10px; }
    .cr-review-avatar { width: 26px; height: 26px; }
    .cr-review-avatar span { font-size: 11px; }
    .cr-review-user-info h5 { font-size: 10px; }
    .cr-lightbox-name { font-size: 13px; }
    .cr-nav-btn { width: 30px; height: 30px; }
    .cr-nav-btn i { font-size: 11px; }
}
</style>

<script>
// ===== LIGHTBOX =====
(function() {
    var sectionId = '<?php echo $review_section_id; ?>';
    
    window.openCrLightbox = function(card) {
        var img = card.getAttribute('data-img');
        var name = card.getAttribute('data-name');
        var lightbox = document.getElementById(sectionId + '-lightbox');
        var lightboxImg = document.getElementById(sectionId + '-lightbox-img');
        var lightboxName = document.getElementById(sectionId + '-lightbox-name');
        
        if (!lightbox || !img) return;
        
        lightboxImg.src = img;
        lightboxName.textContent = name || 'Verified Customer';
        lightbox.classList.add('open');
        document.body.style.overflow = 'hidden';
    };

    window.closeCrLightbox = function(e, sid, force) {
        if (force || (e && e.target.classList.contains('cr-lightbox'))) {
            var lightbox = document.getElementById(sid + '-lightbox');
            if (lightbox) {
                lightbox.classList.remove('open');
                document.body.style.overflow = '';
            }
        }
    };

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            var lightbox = document.getElementById(sectionId + '-lightbox');
            if (lightbox && lightbox.classList.contains('open')) {
                lightbox.classList.remove('open');
                document.body.style.overflow = '';
            }
        }
    });
})();

// ===== SLIDER (with Prev/Next buttons) =====
(function() {
    var sectionId = '<?php echo $review_section_id; ?>';
    var track = document.getElementById(sectionId + '-track');
    var dotsContainer = document.getElementById(sectionId + '-dots');
    if (!track) return;

    var currentIndex = 0, isDragging = false, startX = 0, prevTranslate = 0;
    var autoScrollInterval = null;
    var cardWidth = track.querySelector('.cr-review-card')?.offsetWidth || 200;
    var gap = 20;
    var totalCards = track.querySelectorAll('.cr-review-card').length;
    var halfCards = totalCards / 2;
    var visibleCards = Math.max(1, Math.floor(track.parentElement.offsetWidth / (cardWidth + gap)));
    var totalPages = Math.max(1, Math.ceil(halfCards / visibleCards));
    var maxIndex = Math.max(0, halfCards - visibleCards);

    function buildDots() {
        if (!dotsContainer) return;
        dotsContainer.innerHTML = '';
        for (var i = 0; i < totalPages; i++) {
            var dot = document.createElement('button');
            dot.className = 'cr-dot' + (i === 0 ? ' active' : '');
            dot.setAttribute('aria-label', 'Go to slide ' + (i + 1));
            dot.addEventListener('click', (function(index) {
                return function() {
                    var targetIndex = Math.min(index * visibleCards, maxIndex);
                    setSliderPosition(targetIndex, true);
                    if (autoScrollInterval) { clearInterval(autoScrollInterval); autoScroll(); }
                };
            })(i));
            dotsContainer.appendChild(dot);
        }
    }

    function updateDots() {
        if (!dotsContainer) return;
        var dots = dotsContainer.querySelectorAll('.cr-dot');
        var activeDot = Math.round(currentIndex / visibleCards);
        dots.forEach(function(d, i) {
            d.classList.toggle('active', i === activeDot);
        });
    }

    function setSliderPosition(index, animate) {
        if (animate === undefined) animate = true;
        track.style.transition = animate ? 'transform 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94)' : 'none';
        var translateX = -index * (cardWidth + gap);
        track.style.transform = 'translateX(' + translateX + 'px)';
        currentIndex = index;
        prevTranslate = translateX;
        updateDots();
    }

    function autoScroll() {
        if (autoScrollInterval) clearInterval(autoScrollInterval);
        autoScrollInterval = setInterval(function() {
            if (!isDragging) {
                var nextIndex = currentIndex + 1;
                if (nextIndex > maxIndex) nextIndex = 0;
                setSliderPosition(nextIndex, true);
            }
        }, 4500);
    }

    // ===== PREV / NEXT =====
    window.crSlidePrev = function(sid) {
        if (sid !== sectionId) return;
        var newIndex = Math.max(currentIndex - 1, 0);
        setSliderPosition(newIndex, true);
        if (autoScrollInterval) { clearInterval(autoScrollInterval); autoScroll(); }
    };

    window.crSlideNext = function(sid) {
        if (sid !== sectionId) return;
        var newIndex = Math.min(currentIndex + 1, maxIndex);
        setSliderPosition(newIndex, true);
        if (autoScrollInterval) { clearInterval(autoScrollInterval); autoScroll(); }
    };

    function onDragStart(e) {
        isDragging = true;
        startX = e.type === 'mousedown' ? e.clientX : e.touches[0].clientX;
        track.style.cursor = 'grabbing';
        track.style.transition = 'none';
        if (autoScrollInterval) clearInterval(autoScrollInterval);
    }

    function onDragMove(e) {
        if (!isDragging) return;
        if (e.cancelable) e.preventDefault();
        var currentX = e.type === 'mousemove' ? e.clientX : e.touches[0].clientX;
        track.style.transform = 'translateX(' + (prevTranslate + (currentX - startX)) + 'px)';
    }

    function onDragEnd(e) {
        if (!isDragging) return;
        isDragging = false;
        track.style.cursor = 'grab';
        var currentX = e.type === 'mouseup' ? e.clientX : (e.changedTouches ? e.changedTouches[0].clientX : 0);
        var diff = currentX - startX;
        var newIndex = currentIndex;
        if (diff < -50) newIndex = Math.min(currentIndex + 1, maxIndex);
        else if (diff > 50) newIndex = Math.max(currentIndex - 1, 0);
        setSliderPosition(newIndex, true);
        autoScroll();
    }

    track.addEventListener('mousedown', onDragStart);
    window.addEventListener('mousemove', onDragMove);
    window.addEventListener('mouseup', onDragEnd);
    track.addEventListener('touchstart', onDragStart, { passive: true });
    window.addEventListener('touchmove', onDragMove, { passive: false });
    window.addEventListener('touchend', onDragEnd);

    var resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            cardWidth = track.querySelector('.cr-review-card')?.offsetWidth || 200;
            visibleCards = Math.max(1, Math.floor(track.parentElement.offsetWidth / (cardWidth + gap)));
            totalPages = Math.max(1, Math.ceil(halfCards / visibleCards));
            maxIndex = Math.max(0, halfCards - visibleCards);
            buildDots();
            setSliderPosition(0, false);
        }, 250);
    });

    buildDots();
    setTimeout(function() { setSliderPosition(0, false); autoScroll(); }, 100);
})();
</script>