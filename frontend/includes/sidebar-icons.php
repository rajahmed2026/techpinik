<?php
// =============================================
// SIDEBAR CART - নতুন ডিজাইন (Items + Price)
// =============================================
require_once __DIR__ . '/../../config/config.php';

// প্রোডাক্ট ইমেজ ম্যাপ (ডাটাবেস থেকে)
$product_images_map = [];
if (isset($conn) && $conn) {
    $img_query = $conn->query("SELECT product_id, image_path FROM product_images WHERE is_primary = 1");
    if($img_query) {
        while($img = $img_query->fetch_assoc()) {
            $product_images_map[$img['product_id']] = basename($img['image_path']);
        }
    }
}
?>

<!-- ===== FLOATING CART WIDGET ===== -->
<div class="floating-cart-widget" id="floatingCartWidget" onclick="openSlideModal('cart')">
    <div class="fcw-top">
        <i class="fas fa-shopping-bag"></i>
        <span class="fcw-items">
            <span id="fcwItemCount">0</span> Items
        </span>
    </div>
    <div class="fcw-bottom">
        <span class="fcw-price" id="fcwTotalPrice">৳0.00</span>
    </div>
</div>

<!-- ===== SLIDE MODAL - Cart ===== -->
<div class="slide-modal-overlay" id="slideModalOverlay" onclick="closeSlideModal()">
    <div class="slide-modal" id="slideModal" onclick="event.stopPropagation()">
        <div class="slide-modal-header" id="slideModalHeader">
            <h3 id="slideModalTitle"><i class="fas fa-shopping-cart"></i> Your Cart</h3>
            <button class="slide-modal-close" onclick="closeSlideModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="slide-modal-body" id="slideModalBody">
            <div class="slide-loading">
                <i class="fas fa-spinner fa-spin"></i> Loading...
            </div>
        </div>
        <div class="slide-modal-footer" id="slideModalFooter">
            <div class="slide-summary" id="slideSummary">
                <div class="slide-summary-row">
                    <span>Subtotal:</span>
                    <span id="slideSubtotal">Tk. 0</span>
                </div>
                <div class="slide-summary-row">
                    <span>Items:</span>
                    <span id="slideItemCount">0</span>
                </div>
            </div>
            <div class="slide-actions">
                <button class="slide-btn slide-btn-view" id="slideViewBtn" onclick="viewFullPage()">
                    <i class="fas fa-eye"></i> View Full Page
                </button>
                <button class="slide-btn slide-btn-checkout" id="slideCheckoutBtn" onclick="proceedToCheckout()">
                    <i class="fas fa-arrow-right"></i> Checkout
                </button>
            </div>
        </div>
    </div>
</div>

<style>

/* ============================================================ */
/* ===== FLOATING CART WIDGET — ছোট, ডানে মিশে, নীল, লম্বা ===== */
/* ============================================================ */
.floating-cart-widget {
    position: fixed;
    top: 55%;
    right: 0;
    transform: translateY(-50%);
    width: 78px;
    background: #ffffff;
    border-radius: 10px 0 0 10px;
    box-shadow: -3px 4px 15px rgba(0, 0, 0, 0.12);
    cursor: pointer;
    z-index: 900;
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    user-select: none;
    display: flex;
    flex-direction: column;
}

.floating-cart-widget:hover {
    transform: translateY(-50%) translateX(-3px);
    box-shadow: -5px 6px 20px rgba(13, 110, 253, 0.35);
}

.floating-cart-widget:active {
    transform: translateY(-50%) translateX(0);
}

/* উপরের নীল অংশ */
.fcw-top {
    background: #ffb84d;
    color: #ffffff;
    padding: 12px 6px 10px;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 3px;
    transition: background 0.3s ease;
}

.floating-cart-widget:hover .fcw-top {
    background: #0b5ed7;
}

.fcw-top i {
    font-size: 22px;
    margin-bottom: 2px;
    display: block;
    line-height: 1;
}

.fcw-items {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.1px;
    white-space: nowrap;
    line-height: 1.2;
}

/* নিচের সাদা অংশ */
.fcw-bottom {
    background: #ffffff;
    color: #ffb84d;
    padding: 8px 5px 10px;
    text-align: center;
    border-top: 1px solid #f0f0f0;
}

.fcw-price {
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.1px;
    white-space: nowrap;
    line-height: 1.2;
    display: inline-block;
}

/* ============================================================ */
/* ===== NOTIFICATION ===== */
/* ============================================================ */
.notification {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: rgba(0,206,229,0.95);
    color: #fff;
    padding: 12px 20px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 10px;
    z-index: 99999;
    transform: translateX(400px);
    transition: transform 0.3s ease;
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    font-size: 14px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.1);
}
.notification.show { transform: translateX(0); }
.notification-success { background: rgba(40,167,69,0.95); }
.notification-warning { background: rgba(255,193,7,0.95); color: #1f0554; }
.notification-info { background: rgba(23,162,184,0.95); }

/* ============================================================ */
/* ===== SLIDE MODAL ===== */
/* ============================================================ */
.slide-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(8px);
    z-index: 9999;
    opacity: 0;
    visibility: hidden;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}
.slide-modal-overlay.active {
    opacity: 1;
    visibility: visible;
}

.slide-modal {
    position: fixed;
    top: 0;
    right: -380px;
    width: 360px;
    max-width: 88vw;
    height: 100%;
    background: linear-gradient(180deg, #0a0a2a 0%, #1a0a4a 100%);
    box-shadow: -10px 0 40px rgba(0, 0, 0, 0.6);
    z-index: 10000;
    transition: right 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    flex-direction: column;
    border-left: 1px solid rgba(255, 255, 255, 0.08);
}
.slide-modal.active { right: 0; }

/* ===== HEADER ===== */
.slide-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 22px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    background: rgba(255, 255, 255, 0.03);
    flex-shrink: 0;
    min-height: 60px;
}
.slide-modal-header h3 {
    font-size: 18px;
    font-weight: 700;
    color: #ffffff;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}
.slide-modal-header h3 i {
    color: #ffc107;
    font-size: 18px;
}
.slide-modal-close {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    border: 1px solid rgba(255, 255, 255, 0.08);
    background: rgba(255, 255, 255, 0.05);
    color: rgba(255, 255, 255, 0.5);
    cursor: pointer;
    font-size: 15px;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.slide-modal-close:hover {
    background: rgba(255, 68, 68, 0.15);
    color: #ff4444;
    border-color: rgba(255, 68, 68, 0.3);
    transform: rotate(90deg);
}

/* ===== BODY ===== */
.slide-modal-body {
    flex: 1;
    overflow-y: auto;
    padding: 14px 18px;
    overflow-x: hidden;
}
.slide-modal-body::-webkit-scrollbar { width: 3px; }
.slide-modal-body::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.03); }
.slide-modal-body::-webkit-scrollbar-thumb {
    background: rgba(255, 193, 7, 0.2);
    border-radius: 10px;
}
.slide-loading {
    text-align: center;
    padding: 30px 0;
    color: rgba(255, 255, 255, 0.3);
    font-size: 13px;
}
.slide-loading i {
    font-size: 28px;
    display: block;
    margin-bottom: 10px;
}

/* ===== MODAL ITEMS ===== */
.slide-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    margin-bottom: 6px;
    background: rgba(255, 255, 255, 0.04);
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.05);
    transition: all 0.3s ease;
}
.slide-item:hover {
    background: rgba(255, 255, 255, 0.07);
    border-color: rgba(255, 193, 7, 0.15);
}
.slide-item-img {
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    background: #ffffff;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 5px;
}
.slide-item-img img {
    max-width: 34px;
    max-height: 34px;
    object-fit: contain;
}
.slide-item-info { flex: 1; min-width: 0; }
.slide-item-name {
    font-size: 12px;
    font-weight: 600;
    color: #ffffff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.slide-item-meta {
    font-size: 10px;
    color: rgba(255, 255, 255, 0.4);
    margin-top: 1px;
}
.slide-item-price {
    font-size: 13px;
    font-weight: 700;
    color: #ffc107;
    white-space: nowrap;
}
.slide-item-qty {
    font-size: 11px;
    color: rgba(255, 255, 255, 0.4);
    margin-left: 3px;
}
.slide-item-remove {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    border: none;
    background: rgba(255, 68, 68, 0.08);
    color: rgba(255, 255, 255, 0.25);
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 11px;
}
.slide-item-remove:hover {
    background: rgba(255, 68, 68, 0.2);
    color: #ff4444;
    transform: scale(1.1);
}

/* ===== EMPTY STATE ===== */
.slide-empty {
    text-align: center;
    padding: 35px 15px;
    color: rgba(255, 255, 255, 0.3);
}
.slide-empty i {
    font-size: 50px;
    display: block;
    margin-bottom: 14px;
    color: rgba(255, 255, 255, 0.06);
}
.slide-empty h4 {
    font-size: 16px;
    color: rgba(255, 255, 255, 0.5);
    margin-bottom: 4px;
}
.slide-empty p { font-size: 12px; }

/* ===== FOOTER ===== */
.slide-modal-footer {
    padding: 14px 22px 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.06);
    background: rgba(255, 255, 255, 0.02);
    flex-shrink: 0;
}
.slide-summary { margin-bottom: 14px; }
.slide-summary-row {
    display: flex;
    justify-content: space-between;
    padding: 4px 0;
    font-size: 13px;
    color: rgba(255, 255, 255, 0.5);
}
.slide-summary-row:last-child {
    border-top: 1px solid rgba(255, 255, 255, 0.06);
    padding-top: 8px;
    margin-top: 2px;
    font-weight: 700;
    color: #ffc107;
    font-size: 15px;
}
.slide-actions { display: flex; gap: 8px; }
.slide-btn {
    flex: 1;
    padding: 10px 14px;
    border: none;
    border-radius: 25px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
.slide-btn-view {
    background: rgba(255, 255, 255, 0.06);
    color: rgba(255, 255, 255, 0.6);
    border: 1px solid rgba(255, 255, 255, 0.06);
}
.slide-btn-view:hover {
    background: rgba(255, 255, 255, 0.12);
    color: #ffffff;
}
.slide-btn-checkout {
    background: linear-gradient(135deg, #ffc107, #f0a500);
    color: #1f0554;
}
.slide-btn-checkout:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(255, 193, 7, 0.25);
}

/* ============================================================ */
/* ===== মোবাইল ভিউতে উইজেট হাইড ===== */
/* ============================================================ */
@media (max-width: 768px) {
    .floating-cart-widget {
        display: none !important;
    }
}

/* ============================================================ */
/* ===== SLIDE MODAL - মোবাইল ===== */
/* ============================================================ */
@media (max-width: 768px) {
    .slide-modal {
        width: 85%;
        max-width: 85%;
        right: -85%;
        border-radius: 0;
        border-top-left-radius: 20px;
        border-bottom-left-radius: 20px;
    }
    .slide-modal.active { right: 0; }
    .slide-modal-header {
        padding: 16px 18px;
        min-height: 60px;
        padding-top: 50px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        background: rgba(10, 10, 42, 0.95);
        backdrop-filter: blur(10px);
        position: sticky;
        top: 0;
        z-index: 10;
        border-top-left-radius: 20px;
    }
    .slide-modal-header h3 { font-size: 17px; }
    .slide-modal-close {
        width: 36px;
        height: 36px;
        font-size: 16px;
        background: rgba(255, 255, 255, 0.06);
        border-color: rgba(255, 255, 255, 0.1);
    }
    .slide-modal-body {
        padding: 12px 14px;
        padding-bottom: 10px;
        flex: 1;
        overflow-y: auto;
    }
    .slide-item { padding: 10px 12px; gap: 12px; border-radius: 10px; }
    .slide-item-img { width: 46px; height: 46px; padding: 6px; }
    .slide-item-img img { max-width: 34px; max-height: 34px; }
    .slide-item-name { font-size: 13px; }
    .slide-item-price { font-size: 14px; }
    .slide-modal-footer {
        padding: 14px 18px 20px;
        background: rgba(10, 10, 42, 0.95);
        backdrop-filter: blur(10px);
        border-top: 1px solid rgba(255, 255, 255, 0.06);
        border-bottom-left-radius: 20px;
    }
    .slide-summary-row { font-size: 13px; }
    .slide-actions { flex-direction: column; gap: 8px; }
    .slide-btn { padding: 10px 14px; font-size: 13px; border-radius: 25px; }
    .notification {
        bottom: 16px;
        right: 16px;
        padding: 10px 16px;
        font-size: 12px;
        max-width: 280px;
    }
}

/* ===== VERY SMALL SCREENS (≤400px) ===== */
@media (max-width: 400px) {
    .slide-modal {
        width: 88%;
        max-width: 88%;
        right: -88%;
    }
    .slide-modal-header {
        padding: 14px 14px;
        padding-top: 45px;
        min-height: 55px;
    }
    .slide-modal-header h3 { font-size: 15px; }
    .slide-modal-close { width: 32px; height: 32px; font-size: 14px; }
    .slide-modal-body { padding: 10px 12px; }
    .slide-item { padding: 8px 10px; gap: 10px; }
    .slide-item-img { width: 40px; height: 40px; padding: 4px; }
    .slide-item-img img { max-width: 30px; max-height: 30px; }
    .slide-item-name { font-size: 12px; }
    .slide-item-price { font-size: 13px; }
    .slide-modal-footer { padding: 12px 14px 16px; }
    .slide-summary-row { font-size: 12px; }
    .slide-btn { padding: 8px 12px; font-size: 12px; }
    .notification {
        bottom: 12px;
        right: 12px;
        padding: 8px 14px;
        font-size: 11px;
        max-width: 220px;
    }
}

/* ===== LANDSCAPE MODE FIX ===== */
@media (max-height: 500px) and (orientation: landscape) {
    .slide-modal { width: 65%; max-width: 65%; right: -65%; }
    .slide-modal.active { right: 0; }
    .slide-modal-header {
        padding: 10px 16px;
        padding-top: 10px;
        min-height: 44px;
    }
    .slide-modal-header h3 { font-size: 15px; }
    .slide-modal-close { width: 30px; height: 30px; font-size: 13px; }
    .slide-modal-body { padding: 8px 14px; max-height: calc(100vh - 140px); }
    .slide-item { padding: 6px 10px; margin-bottom: 4px; }
    .slide-item-img { width: 34px; height: 34px; }
    .slide-item-img img { max-width: 26px; max-height: 26px; }
    .slide-item-name { font-size: 11px; }
    .slide-item-price { font-size: 12px; }
    .slide-modal-footer { padding: 8px 16px 12px; }
    .slide-summary-row { font-size: 11px; padding: 2px 0; }
    .slide-btn { padding: 6px 10px; font-size: 11px; }
}
</style>

<script>
// =============================================
// SLIDE MODAL FUNCTIONS - Cart
// =============================================

const modalProductImages = <?php echo json_encode($product_images_map ?? []); ?>;
const modalSiteUrl = '<?php echo SITE_URL; ?>';

function getModalProductImage(productId) {
    if(modalProductImages[productId]) {
        return modalSiteUrl + 'uploads/products/' + modalProductImages[productId];
    }
    return modalSiteUrl + 'assets/images/no-image.png';
}

function formatModalPrice(amount) {
    return 'Tk. ' + parseFloat(amount).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}

function formatModalPriceBn(amount) {
    return '৳' + parseFloat(amount).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// ===== UPDATE FLOATING CART WIDGET =====
function updateFloatingCartWidget() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let totalItems = cart.reduce((s, i) => s + i.quantity, 0);
    let totalPrice = cart.reduce((s, i) => s + (i.price * i.quantity), 0);

    const countEl = document.getElementById('fcwItemCount');
    const priceEl = document.getElementById('fcwTotalPrice');

    if (countEl) countEl.innerText = totalItems;
    if (priceEl) priceEl.innerText = formatModalPriceBn(totalPrice);
}

// ===== OPEN SLIDE MODAL =====
function openSlideModal(type) {
    let overlay = document.getElementById('slideModalOverlay');
    let modal = document.getElementById('slideModal');
    let title = document.getElementById('slideModalTitle');
    let body = document.getElementById('slideModalBody');
    let footer = document.getElementById('slideModalFooter');
    let viewBtn = document.getElementById('slideViewBtn');
    let checkoutBtn = document.getElementById('slideCheckoutBtn');

    title.innerHTML = `<i class="fas fa-shopping-cart" style="color:#ffc107;"></i> Your Cart`;

    viewBtn.onclick = function() {
        window.location.href = modalSiteUrl + 'cart';
    };

    checkoutBtn.onclick = function() {
        let cart = JSON.parse(localStorage.getItem('cart')) || [];
        if(cart.length === 0) {
            showToast('Your cart is empty!', 'warning');
            return;
        }
        window.location.href = modalSiteUrl + 'checkout';
    };

    loadCartModal(body, footer);

    overlay.classList.add('active');
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

// ===== CLOSE SLIDE MODAL =====
function closeSlideModal() {
    let overlay = document.getElementById('slideModalOverlay');
    let modal = document.getElementById('slideModal');
    overlay.classList.remove('active');
    modal.classList.remove('active');
    document.body.style.overflow = '';
}

// ===== LOAD CART MODAL =====
function loadCartModal(body, footer) {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let checkoutBtn = document.getElementById('slideCheckoutBtn');

    if(cart.length === 0) {
        body.innerHTML = `
            <div class="slide-empty">
                <i class="fas fa-shopping-cart"></i>
                <h4>Your cart is empty</h4>
                <p>Start adding products to your cart</p>
            </div>
        `;
        footer.querySelector('.slide-summary').innerHTML = `
            <div class="slide-summary-row">
                <span>Subtotal:</span>
                <span>Tk. 0</span>
            </div>
            <div class="slide-summary-row">
                <span>Items:</span>
                <span>0</span>
            </div>
        `;
        checkoutBtn.style.display = 'none';
        return;
    }

    checkoutBtn.style.display = 'flex';
    checkoutBtn.innerHTML = '<i class="fas fa-arrow-right"></i> Checkout';

    let subtotal = 0;
    let totalQty = 0;
    let html = '';

    for(let i = 0; i < cart.length; i++) {
        let item = cart[i];
        let itemTotal = item.price * item.quantity;
        subtotal += itemTotal;
        totalQty += item.quantity;
        let imgSrc = getModalProductImage(parseInt(item.id));

        html += `
            <div class="slide-item" data-id="${item.id}">
                <div class="slide-item-img">
                    <img src="${imgSrc}" onerror="this.src='${modalSiteUrl}assets/images/no-image.png'" alt="${item.name}">
                </div>
                <div class="slide-item-info">
                    <div class="slide-item-name">${item.name.substring(0, 28)}</div>
                    <div class="slide-item-meta">${formatModalPrice(item.price)} <span class="slide-item-qty">× ${item.quantity}</span></div>
                </div>
                <div class="slide-item-price">${formatModalPrice(itemTotal)}</div>
                <button class="slide-item-remove" onclick="removeFromCartModal(${item.id})">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
    }

    body.innerHTML = html;

    footer.querySelector('.slide-summary').innerHTML = `
        <div class="slide-summary-row">
            <span>Subtotal:</span>
            <span>${formatModalPrice(subtotal)}</span>
        </div>
        <div class="slide-summary-row">
            <span>Items:</span>
            <span>${totalQty}</span>
        </div>
    `;
}

// ===== REMOVE FROM CART =====
function removeFromCartModal(productId) {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let newCart = cart.filter(item => item.id != productId);
    localStorage.setItem('cart', JSON.stringify(newCart));
    showToast('Product removed from cart!', 'info');
    openSlideModal('cart');
    updateCartCount();
    updateFloatingCartWidget();
}

// ===== VIEW FULL PAGE =====
function viewFullPage() {
    window.location.href = modalSiteUrl + 'cart';
}

// ===== PROCEED TO CHECKOUT =====
function proceedToCheckout() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    if(cart.length === 0) {
        showToast('Your cart is empty!', 'warning');
        return;
    }
    window.location.href = modalSiteUrl + 'checkout';
}

// ===== UPDATE CART COUNT (badge + widget) =====
function updateCartCount() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let total = cart.reduce((s, i) => s + i.quantity, 0);
    document.querySelectorAll('.cart-count').forEach(b => {
        b.innerText = total;
        b.style.display = total === 0 ? 'none' : 'flex';
        if(total > 0) b.classList.add('show');
    });
    updateFloatingCartWidget();
}

// ===== SHOW TOAST NOTIFICATION =====
function showToast(message, type = 'info') {
    let old = document.querySelector('.notification');
    if(old) old.remove();

    let toast = document.createElement('div');
    toast.className = `notification notification-${type}`;
    let icon = type === 'success' ? 'fa-check-circle' : type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';
    toast.innerHTML = `<i class="fas ${icon}"></i><span>${message}</span>`;
    document.body.appendChild(toast);
    setTimeout(() => toast.classList.add('show'), 10);
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// ===== KEYBOARD SHORTCUT =====
document.addEventListener('keydown', function(e) {
    if(e.key === 'Escape') {
        closeSlideModal();
    }
});

// ===== DOM READY =====
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    updateFloatingCartWidget();
    window.addEventListener('storage', function() {
        updateCartCount();
        updateFloatingCartWidget();
    });

    let overlay = document.getElementById('slideModalOverlay');
    if(overlay) {
        overlay.addEventListener('click', function(e) {
            if(e.target === this) {
                closeSlideModal();
            }
        });
    }
});

// ===== PERIODIC REFRESH (same-tab updates) =====
setInterval(function() {
    updateFloatingCartWidget();
}, 1000);
</script>