// ========== CART FUNCTIONS ==========
function addToCart(element) {
    event.stopPropagation();
    let card = element.closest('.product-card');
    let productId = card.getAttribute('data-id');
    let productName = card.getAttribute('data-name');
    let productPrice = parseFloat(card.getAttribute('data-price'));
    let productImage = card.getAttribute('data-image');
    
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let existingItem = cart.find(item => item.id == productId);
    
    if(existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ id: productId, name: productName, price: productPrice, image: productImage, quantity: 1 });
    }
    
    localStorage.setItem('cart', JSON.stringify(cart));
    showNotification('Product added to cart!', 'success');
    updateCartCount();
    updateSidebarCart();
}

function buyNow(element) {
    event.stopPropagation();
    let card = element.closest('.product-card');
    let productId = card.getAttribute('data-id');
    let productName = card.getAttribute('data-name');
    let productPrice = parseFloat(card.getAttribute('data-price'));
    let productImage = card.getAttribute('data-image');
    
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let existingItem = cart.find(item => item.id == productId);
    
    if(existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ id: productId, name: productName, price: productPrice, image: productImage, quantity: 1 });
    }
    
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartCount();
    updateSidebarCart();
    window.location.href = 'checkout.php';
}

// ========== WISHLIST FUNCTIONS ==========
function addToWishlist(productId) {
    event.stopPropagation();
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    
    // Get product details from card
    let card = event.target.closest('.product-card');
    let productName = card ? card.getAttribute('data-name') : 'Product';
    let productPrice = card ? parseFloat(card.getAttribute('data-price')) : 0;
    let productImage = card ? card.getAttribute('data-image') : 'default.jpg';
    
    let existingItem = wishlist.find(item => item.id == productId);
    
    if(!existingItem) {
        wishlist.push({ id: productId, name: productName, price: productPrice, image: productImage });
        localStorage.setItem('wishlist', JSON.stringify(wishlist));
        showNotification('Product added to wishlist!', 'success');
    } else {
        showNotification('Product already in wishlist!', 'info');
    }
    updateWishlistCount();
    updateSidebarWishlist();
}

function removeFromWishlist(productId) {
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    wishlist = wishlist.filter(item => item.id != productId);
    localStorage.setItem('wishlist', JSON.stringify(wishlist));
    showNotification('Product removed from wishlist!', 'info');
    updateWishlistCount();
    updateSidebarWishlist();
    if(window.location.pathname.includes('wishlist.php')) {
        loadWishlist();
    }
}

// ========== COMPARE FUNCTIONS ==========
function addToCompare(productId) {
    event.stopPropagation();
    let compareList = JSON.parse(localStorage.getItem('compareList')) || [];
    
    if(compareList.includes(productId)) {
        showNotification('Product already in compare list!', 'info');
        return;
    }
    if(compareList.length >= 4) {
        showNotification('You can compare up to 4 products!', 'warning');
        return;
    }
    
    compareList.push(productId);
    localStorage.setItem('compareList', JSON.stringify(compareList));
    showNotification('Product added to compare!', 'success');
    updateCompareCount();
    updateSidebarCompare();
}

function removeFromCompare(productId) {
    let compareList = JSON.parse(localStorage.getItem('compareList')) || [];
    compareList = compareList.filter(id => id != productId);
    localStorage.setItem('compareList', JSON.stringify(compareList));
    showNotification('Product removed from compare!', 'info');
    updateCompareCount();
    updateSidebarCompare();
    if(window.location.pathname.includes('compare.php')) {
        loadCompare();
    }
}

// ========== UPDATE COUNTS ==========
function updateCartCount() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let total = cart.reduce((sum, item) => sum + item.quantity, 0);
    document.querySelectorAll('.cart-count, .cart-badge').forEach(badge => {
        if(badge) badge.innerText = total;
        if(total === 0) badge.style.display = 'none';
        else badge.style.display = 'flex';
    });
}

function updateWishlistCount() {
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    let count = wishlist.length;
    document.querySelectorAll('.wishlist-count, .wishlist-badge').forEach(badge => {
        if(badge) badge.innerText = count;
        if(count === 0) badge.style.display = 'none';
        else badge.style.display = 'flex';
    });
}

function updateCompareCount() {
    let compareList = JSON.parse(localStorage.getItem('compareList')) || [];
    let count = compareList.length;
    document.querySelectorAll('.compare-count, .compare-badge').forEach(badge => {
        if(badge) badge.innerText = count;
        if(count === 0) badge.style.display = 'none';
        else badge.style.display = 'flex';
    });
}

// ========== SIDEBAR UPDATE FUNCTIONS ==========
function updateSidebarCart() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let cartSidebar = document.querySelector('.sidebar-cart-items');
    let cartTotal = document.querySelector('.sidebar-cart-total');
    
    if(cartSidebar) {
        if(cart.length === 0) {
            cartSidebar.innerHTML = '<div class="empty-sidebar-msg"><i class="fas fa-shopping-cart"></i><p>Cart is empty</p></div>';
        } else {
            let html = '';
            let subtotal = 0;
            cart.slice(0, 3).forEach(item => {
                subtotal += item.price * item.quantity;
                html += `
                    <div class="sidebar-cart-item">
                        <img src="/products/images/${item.image}" alt="">
                        <div class="sidebar-cart-info">
                            <h4>${item.name.substring(0, 25)}</h4>
                            <p>৳${item.price} x ${item.quantity}</p>
                        </div>
                    </div>
                `;
            });
            if(cart.length > 3) {
                html += `<div class="sidebar-cart-more">+${cart.length - 3} more items</div>`;
            }
            cartSidebar.innerHTML = html;
            if(cartTotal) cartTotal.innerHTML = `৳${subtotal.toFixed(2)}`;
        }
    }
}

function updateSidebarWishlist() {
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    let wishlistSidebar = document.querySelector('.sidebar-wishlist-items');
    
    if(wishlistSidebar) {
        if(wishlist.length === 0) {
            wishlistSidebar.innerHTML = '<div class="empty-sidebar-msg"><i class="far fa-heart"></i><p>Wishlist is empty</p></div>';
        } else {
            let html = '';
            wishlist.slice(0, 3).forEach(item => {
                html += `
                    <div class="sidebar-wishlist-item">
                        <img src="/products/images/${item.image}" alt="">
                        <div class="sidebar-wishlist-info">
                            <h4>${item.name.substring(0, 25)}</h4>
                            <p>৳${item.price}</p>
                        </div>
                        <button onclick="addToCartFromSidebar(${item.id})"><i class="fas fa-cart-plus"></i></button>
                    </div>
                `;
            });
            if(wishlist.length > 3) {
                html += `<div class="sidebar-wishlist-more">+${wishlist.length - 3} more items</div>`;
            }
            wishlistSidebar.innerHTML = html;
        }
    }
}

function updateSidebarCompare() {
    let compareList = JSON.parse(localStorage.getItem('compareList')) || [];
    let compareSidebar = document.querySelector('.sidebar-compare-items');
    
    if(compareSidebar) {
        if(compareList.length === 0) {
            compareSidebar.innerHTML = '<div class="empty-sidebar-msg"><i class="fas fa-exchange-alt"></i><p>Compare list is empty</p></div>';
        } else {
            let html = '';
            compareList.slice(0, 3).forEach(id => {
                html += `<div class="sidebar-compare-item">Product ID: ${id}</div>`;
            });
            if(compareList.length > 3) {
                html += `<div class="sidebar-compare-more">+${compareList.length - 3} more</div>`;
            }
            compareSidebar.innerHTML = html;
        }
    }
}

// ========== NOTIFICATION ==========
function showNotification(message, type) {
    let notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle'}"></i><span>${message}</span>`;
    document.body.appendChild(notification);
    setTimeout(() => notification.classList.add('show'), 10);
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// ========== INITIALIZE ==========
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    updateWishlistCount();
    updateCompareCount();
    updateSidebarCart();
    updateSidebarWishlist();
    updateSidebarCompare();
});