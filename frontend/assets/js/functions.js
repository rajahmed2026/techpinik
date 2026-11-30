// ========== PRODUCTS DATA (Same as index.php) ==========
const productsData = [
    {id: 1, name: 'Gaming Laptop AMD Ryzen 7', price: 85000, image: 'products (1).jpg'},
    {id: 2, name: 'Wireless Mechanical Keyboard RGB', price: 5500, image: 'products (2).jpg'},
    {id: 3, name: 'Ultra HD Gaming Monitor 27 Inch', price: 28500, image: 'products (3).jpg'},
    {id: 4, name: 'Noise Cancelling Bluetooth Headphone', price: 4200, image: 'products (4).jpg'},
    {id: 5, name: 'High Speed Gaming Mouse 16000 DPI', price: 1850, image: 'products (5).jpg'},
    {id: 6, name: 'Gaming Desktop PC Intel Core i7', price: 95000, image: 'products (6).jpg'},
    {id: 7, name: 'Wireless Bluetooth Earbuds', price: 3200, image: 'products (7).jpg'},
    {id: 8, name: 'Mechanical Gaming Keyboard', price: 4800, image: 'products (8).jpg'},
    {id: 9, name: 'RGB Gaming Mouse Pad', price: 1200, image: 'products (9).jpg'},
    {id: 10, name: 'USB 3.0 64GB Flash Drive', price: 850, image: 'products (10).jpg'},
    {id: 11, name: 'Wireless Gaming Controller', price: 2800, image: 'products (6).jpg'},
    {id: 12, name: 'Laptop Cooling Pad', price: 1500, image: 'products (7).jpg'},
    {id: 13, name: 'HD Webcam with Mic', price: 2200, image: 'products (8).jpg'},
    {id: 14, name: 'Dual Monitor Stand', price: 3500, image: 'products (9).jpg'},
    {id: 15, name: 'Gaming Chair RGB', price: 18500, image: 'products (10).jpg'},
];

function getProductById(id) {
    return productsData.find(p => p.id == parseInt(id));
}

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
    updateAllCountsAndSidebars();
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
    updateAllCountsAndSidebars();
    window.location.href = 'checkout.php';
}

// ========== WISHLIST FUNCTIONS ==========
function addToWishlist(element) {
    event.stopPropagation();
    let card = element.closest('.product-card');
    let productId = card.getAttribute('data-id');
    let productName = card.getAttribute('data-name');
    let productPrice = parseFloat(card.getAttribute('data-price'));
    let productImage = card.getAttribute('data-image');
    
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    let existingItem = wishlist.find(item => item.id == productId);
    
    if(!existingItem) {
        wishlist.push({ id: productId, name: productName, price: productPrice, image: productImage });
        localStorage.setItem('wishlist', JSON.stringify(wishlist));
        showNotification('Product added to wishlist!', 'success');
    } else {
        showNotification('Product already in wishlist!', 'info');
    }
    updateAllCountsAndSidebars();
}

function removeFromWishlist(productId) {
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    wishlist = wishlist.filter(item => item.id != productId);
    localStorage.setItem('wishlist', JSON.stringify(wishlist));
    showNotification('Product removed from wishlist!', 'info');
    updateAllCountsAndSidebars();
    if(window.location.pathname.includes('wishlist.php')) {
        location.reload();
    }
}

// ========== COMPARE FUNCTIONS ==========
function addToCompare(element) {
    event.stopPropagation();
    let card = element.closest('.product-card');
    let productId = card.getAttribute('data-id');
    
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
    updateAllCountsAndSidebars();
}

function removeFromCompare(productId) {
    let compareList = JSON.parse(localStorage.getItem('compareList')) || [];
    compareList = compareList.filter(id => id != productId);
    localStorage.setItem('compareList', JSON.stringify(compareList));
    showNotification('Product removed from compare!', 'info');
    updateAllCountsAndSidebars();
    if(window.location.pathname.includes('compare.php')) {
        location.reload();
    }
}

// ========== UPDATE ALL COUNTS AND SIDEBARS ==========
function updateAllCountsAndSidebars() {
    updateCartCount();
    updateWishlistCount();
    updateCompareCount();
    updateSidebarCart();
    updateSidebarWishlist();
    updateSidebarCompare();
}

function updateCartCount() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let total = cart.reduce((sum, item) => sum + item.quantity, 0);
    document.querySelectorAll('.cart-count, .cart-badge').forEach(badge => {
        if(badge) {
            badge.innerText = total;
            if(total === 0) badge.style.display = 'none';
            else badge.style.display = 'flex';
        }
    });
}

function updateWishlistCount() {
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    let count = wishlist.length;
    document.querySelectorAll('.wishlist-count, .wishlist-badge').forEach(badge => {
        if(badge) {
            badge.innerText = count;
            if(count === 0) badge.style.display = 'none';
            else badge.style.display = 'flex';
        }
    });
}

function updateCompareCount() {
    let compareList = JSON.parse(localStorage.getItem('compareList')) || [];
    let count = compareList.length;
    document.querySelectorAll('.compare-count, .compare-badge').forEach(badge => {
        if(badge) {
            badge.innerText = count;
            if(count === 0) badge.style.display = 'none';
            else badge.style.display = 'flex';
        }
    });
}

// ========== SIDEBAR UPDATE FUNCTIONS ==========
function updateSidebarCart() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let cartSidebar = document.querySelector('#cart-sidebar .sidebar-cart-items');
    let cartTotal = document.querySelector('#cart-sidebar .sidebar-cart-total');
    
    if(cartSidebar) {
        if(cart.length === 0) {
            cartSidebar.innerHTML = '<div class="empty-sidebar-msg"><i class="fas fa-shopping-cart"></i><p>Cart is empty</p></div>';
            if(cartTotal) cartTotal.innerHTML = '৳0.00';
        } else {
            let html = '';
            let subtotal = 0;
            cart.forEach(item => {
                subtotal += item.price * item.quantity;
                html += `
                    <div class="sidebar-cart-item">
                        <img src="/products/images/${item.image}" alt="${item.name}">
                        <div class="sidebar-cart-info">
                            <h4>${item.name.substring(0, 30)}</h4>
                            <p>৳${item.price} x ${item.quantity}</p>
                        </div>
                        <button class="remove-item" onclick="removeFromCart(${item.id})"><i class="fas fa-trash-alt"></i></button>
                    </div>
                `;
            });
            cartSidebar.innerHTML = html;
            if(cartTotal) cartTotal.innerHTML = `৳${subtotal.toFixed(2)}`;
        }
    }
}

function removeFromCart(productId) {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    cart = cart.filter(item => item.id != productId);
    localStorage.setItem('cart', JSON.stringify(cart));
    showNotification('Product removed from cart!', 'info');
    updateAllCountsAndSidebars();
}

function updateSidebarWishlist() {
    let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
    let wishlistSidebar = document.querySelector('#wishlist-sidebar .sidebar-wishlist-items');
    
    if(wishlistSidebar) {
        if(wishlist.length === 0) {
            wishlistSidebar.innerHTML = '<div class="empty-sidebar-msg"><i class="far fa-heart"></i><p>Wishlist is empty</p></div>';
        } else {
            let html = '';
            wishlist.forEach(item => {
                html += `
                    <div class="sidebar-wishlist-item">
                        <img src="/products/images/${item.image}" alt="${item.name}">
                        <div class="sidebar-wishlist-info">
                            <h4>${item.name.substring(0, 30)}</h4>
                            <p>৳${item.price}</p>
                        </div>
                        <button onclick="addToCartFromWishlist(${item.id})"><i class="fas fa-cart-plus"></i></button>
                        <button class="remove-item" onclick="removeFromWishlist(${item.id})"><i class="fas fa-trash-alt"></i></button>
                    </div>
                `;
            });
            wishlistSidebar.innerHTML = html;
        }
    }
}

function addToCartFromWishlist(productId) {
    let product = getProductById(productId);
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    let existingItem = cart.find(item => item.id == productId);
    
    if(existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ id: productId, name: product.name, price: product.price, image: product.image, quantity: 1 });
    }
    
    localStorage.setItem('cart', JSON.stringify(cart));
    showNotification('Product added to cart!', 'success');
    updateAllCountsAndSidebars();
}

function updateSidebarCompare() {
    let compareList = JSON.parse(localStorage.getItem('compareList')) || [];
    let compareSidebar = document.querySelector('#compare-sidebar .sidebar-compare-items');
    
    if(compareSidebar) {
        if(compareList.length === 0) {
            compareSidebar.innerHTML = '<div class="empty-sidebar-msg"><i class="fas fa-exchange-alt"></i><p>Compare list is empty</p></div>';
        } else {
            let html = '';
            compareList.forEach(id => {
                let product = getProductById(id);
                if(product) {
                    html += `
                        <div class="sidebar-compare-item">
                            <img src="/products/images/${product.image}" alt="${product.name}">
                            <div class="sidebar-compare-info">
                                <h4>${product.name.substring(0, 30)}</h4>
                                <p>৳${product.price}</p>
                            </div>
                            <button class="remove-item" onclick="removeFromCompare(${id})"><i class="fas fa-trash-alt"></i></button>
                        </div>
                    `;
                }
            });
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

// ========== SIDEBAR TOGGLE ==========
function toggleSidebar(sidebarId) {
    // Close all sidebars first
    document.querySelectorAll('.sidebar-panel').forEach(panel => {
        panel.classList.remove('open');
    });
    // Open selected sidebar
    let sidebar = document.getElementById(sidebarId);
    if(sidebar) {
        sidebar.classList.add('open');
        // Update content when opening
        if(sidebarId === 'cart-sidebar') updateSidebarCart();
        if(sidebarId === 'wishlist-sidebar') updateSidebarWishlist();
        if(sidebarId === 'compare-sidebar') updateSidebarCompare();
    }
}

function closeSidebar() {
    document.querySelectorAll('.sidebar-panel').forEach(panel => {
        panel.classList.remove('open');
    });
}

// Close sidebar when clicking outside
document.addEventListener('click', function(e) {
    if(!e.target.closest('.sidebar-panel') && !e.target.closest('.sidebar-icon')) {
        closeSidebar();
    }
});

// ========== INITIALIZE ==========
document.addEventListener('DOMContentLoaded', function() {
    updateAllCountsAndSidebars();
});
</script>

<style>
/* Sidebar Icons Styles */
.sidebar-icons {
    position: fixed;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    z-index: 1000;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.sidebar-icon {
    width: 50px;
    height: 50px;
    background: #1f0554;
    color: #ffc107;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px 0 0 8px;
    cursor: pointer;
    position: relative;
    transition: all 0.3s ease;
}
.sidebar-icon:hover {
    background: #ffc107;
    color: #1f0554;
    width: 55px;
}
.count-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #ff4444;
    color: #fff;
    font-size: 10px;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

/* Sidebar Panel Styles */
.sidebar-panel {
    position: fixed;
    top: 0;
    right: -400px;
    width: 350px;
    height: 100vh;
    background: #fff;
    box-shadow: -2px 0 10px rgba(0,0,0,0.1);
    z-index: 1001;
    transition: right 0.3s ease;
    display: flex;
    flex-direction: column;
}
.sidebar-panel.open {
    right: 0;
}
.sidebar-header {
    padding: 20px;
    background: #1f0554;
    color: #fff;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.sidebar-header i {
    cursor: pointer;
    font-size: 20px;
}
.sidebar-body {
    flex: 1;
    overflow-y: auto;
    padding: 15px;
}
.sidebar-footer {
    padding: 15px;
    border-top: 1px solid #eee;
}
.sidebar-total {
    font-size: 16px;
    font-weight: bold;
    margin-bottom: 10px;
}
.sidebar-btn {
    display: block;
    width: 100%;
    padding: 10px;
    text-align: center;
    background: #ffc107;
    color: #1f0554;
    text-decoration: none;
    border-radius: 6px;
    margin-bottom: 8px;
    font-weight: 600;
}
.sidebar-btn.checkout {
    background: #28a745;
    color: #fff;
}
.empty-sidebar-msg {
    text-align: center;
    padding: 30px;
    color: #888;
}
.empty-sidebar-msg i {
    font-size: 40px;
    margin-bottom: 10px;
}

/* Sidebar Items */
.sidebar-cart-item, .sidebar-wishlist-item, .sidebar-compare-item {
    display: flex;
    gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid #eee;
    align-items: center;
}
.sidebar-cart-item img, .sidebar-wishlist-item img, .sidebar-compare-item img {
    width: 50px;
    height: 50px;
    object-fit: contain;
    background: #f5f5f5;
    border-radius: 8px;
    padding: 5px;
}
.sidebar-cart-info, .sidebar-wishlist-info, .sidebar-compare-info {
    flex: 1;
}
.sidebar-cart-info h4, .sidebar-wishlist-info h4, .sidebar-compare-info h4 {
    font-size: 12px;
    margin-bottom: 5px;
    color: #333;
}
.sidebar-cart-info p, .sidebar-wishlist-info p, .sidebar-compare-info p {
    font-size: 11px;
    color: #e67e22;
    font-weight: bold;
}
.sidebar-wishlist-item button, .sidebar-compare-item button {
    background: #ffc107;
    border: none;
    width: 30px;
    height: 30px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s ease;
}
.sidebar-wishlist-item button:hover, .sidebar-compare-item button:hover {
    background: #e6a800;
    transform: scale(1.05);
}
.remove-item {
    background: #ff4444 !important;
    color: #fff;
}
.remove-item:hover {
    background: #cc0000 !important;
}

/* Notification */
.notification {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: #1f0554;
    color: #fff;
    padding: 12px 20px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 10px;
    z-index: 9999;
    transform: translateX(400px);
    transition: transform 0.3s ease;
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    font-size: 14px;
}
.notification.show {
    transform: translateX(0);
}
.notification-success {
    background: #28a745;
}
.notification-warning {
    background: #ffc107;
    color: #1f0554;
}
.notification-info {
    background: #17a2b8;
}
</style>