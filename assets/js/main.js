/**
 * Golden Slice - Main JavaScript
 */

// Base URL for API calls
const API_BASE = '/mini_golden/api';

// ========================================
// Utility Functions
// ========================================
const utils = {
    // Format price in Thai Baht
    formatPrice(price) {
        return new Intl.NumberFormat('th-TH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(price) + ' ฿';
    },

    // Show toast notification
    showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type} animate-slide-up`;
        toast.innerHTML = `
            <span>${message}</span>
        `;
        toast.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 16px 24px;
            border-radius: 12px;
            color: white;
            font-weight: 500;
            z-index: 9999;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            background: ${type === 'success' ? '#4CAF50' : type === 'error' ? '#F44336' : '#FF9800'};
        `;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    },

    // Sanitize HTML
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
};

// ========================================
// Cart Management
// ========================================
const cart = {
    isOpen: false,
    items: [],

    async init() {
        this.bindEvents();
        await this.load();
    },

    bindEvents() {
        // Cart toggle button
        const cartBtn = document.querySelector('.cart-btn');
        if (cartBtn) {
            cartBtn.addEventListener('click', () => this.toggle());
        }

        // Cart close button
        const cartClose = document.querySelector('.cart-close');
        if (cartClose) {
            cartClose.addEventListener('click', () => this.close());
        }

        // Cart overlay
        const overlay = document.querySelector('.cart-overlay');
        if (overlay) {
            overlay.addEventListener('click', () => this.close());
        }

        // Add to cart buttons
        document.addEventListener('click', (e) => {
            if (e.target.closest('.add-to-cart-btn')) {
                const btn = e.target.closest('.add-to-cart-btn');
                const productId = btn.dataset.productId;
                if (productId) {
                    this.addItem(productId);
                }
            }
        });
    },

    toggle() {
        this.isOpen ? this.close() : this.open();
    },

    open() {
        this.isOpen = true;
        document.querySelector('.cart-overlay')?.classList.add('active');
        document.querySelector('.cart-sidebar')?.classList.add('active');
        document.body.style.overflow = 'hidden';
    },

    close() {
        this.isOpen = false;
        document.querySelector('.cart-overlay')?.classList.remove('active');
        document.querySelector('.cart-sidebar')?.classList.remove('active');
        document.body.style.overflow = '';
    },

    async load() {
        try {
            const response = await fetch(`${API_BASE}/cart.php`);
            const data = await response.json();
            if (data.success) {
                this.items = data.items || [];
                this.render();
                this.updateBadge();
            }
        } catch (error) {
            console.error('Failed to load cart:', error);
        }
    },

    async addItem(productId, quantity = 1) {
        try {
            const response = await fetch(`${API_BASE}/cart.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId, quantity })
            });
            const data = await response.json();
            
            if (data.success) {
                utils.showToast('เพิ่มสินค้าลงตะกร้าแล้ว');
                await this.load();
                this.open();
            } else {
                utils.showToast(data.message || 'เกิดข้อผิดพลาด', 'error');
            }
        } catch (error) {
            utils.showToast('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error');
        }
    },

    async updateQuantity(productId, quantity) {
        try {
            const response = await fetch(`${API_BASE}/cart.php`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId, quantity })
            });
            const data = await response.json();
            
            if (data.success) {
                await this.load();
            } else {
                utils.showToast(data.message || 'เกิดข้อผิดพลาด', 'error');
            }
        } catch (error) {
            utils.showToast('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error');
        }
    },

    async removeItem(productId) {
        try {
            const response = await fetch(`${API_BASE}/cart.php?product_id=${productId}`, {
                method: 'DELETE'
            });
            const data = await response.json();
            
            if (data.success) {
                utils.showToast('ลบสินค้าออกจากตะกร้าแล้ว');
                await this.load();
            }
        } catch (error) {
            utils.showToast('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error');
        }
    },

    updateBadge() {
        const badge = document.querySelector('.cart-badge');
        if (badge) {
            const count = this.items.reduce((sum, item) => sum + item.quantity, 0);
            badge.textContent = count;
            badge.style.display = count > 0 ? 'flex' : 'none';
        }
    },

    getTotal() {
        return this.items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    },

    render() {
        const container = document.querySelector('.cart-items');
        if (!container) return;

        if (this.items.length === 0) {
            container.innerHTML = `
                <div class="cart-empty">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <p>ตะกร้าของคุณว่างเปล่า</p>
                </div>
            `;
        } else {
            container.innerHTML = this.items.map(item => `
                <div class="cart-item" data-product-id="${item.product_id}">
                    <div class="cart-item-image">
                        <img src="/mini_golden/assets/images/products/${item.image}" alt="${utils.escapeHtml(item.name)}">
                    </div>
                    <div class="cart-item-info">
                        <div class="cart-item-name">${utils.escapeHtml(item.name)}</div>
                        <div class="cart-item-price">${utils.formatPrice(item.price)}</div>
                        <div class="cart-item-controls">
                            <button class="qty-btn" onclick="cart.updateQuantity(${item.product_id}, ${item.quantity - 1})">−</button>
                            <span class="qty-value">${item.quantity}</span>
                            <button class="qty-btn" onclick="cart.updateQuantity(${item.product_id}, ${item.quantity + 1})">+</button>
                            <button class="cart-item-remove" onclick="cart.removeItem(${item.product_id})">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        // Update total
        const totalEl = document.querySelector('.cart-total-amount');
        if (totalEl) {
            totalEl.textContent = utils.formatPrice(this.getTotal());
        }

        // Update checkout button
        const checkoutBtn = document.querySelector('.checkout-btn');
        if (checkoutBtn) {
            checkoutBtn.disabled = this.items.length === 0;
        }
    }
};

// ========================================
// Products
// ========================================
const products = {
    async loadAll() {
        try {
            const response = await fetch(`${API_BASE}/products.php`);
            const data = await response.json();
            if (data.success) {
                this.render(data.products);
            }
        } catch (error) {
            console.error('Failed to load products:', error);
        }
    },

    render(items) {
        const container = document.querySelector('.products-grid');
        if (!container) return;

        container.innerHTML = items.map(product => {
            const stockClass = product.stock === 0 ? 'out' : product.stock <= 5 ? 'low' : '';
            const stockText = product.stock === 0 ? 'หมด' : `เหลือ ${product.stock} ชิ้น`;
            
            return `
                <div class="product-card animate-fade-in">
                    <div class="product-image">
                        <img src="/mini_golden/assets/images/products/${product.image}" alt="${utils.escapeHtml(product.name)}">
                        ${product.stock === 0 ? '<span class="product-badge out-of-stock">สินค้าหมด</span>' : ''}
                    </div>
                    <div class="product-info">
                        <h3 class="product-name">${utils.escapeHtml(product.name)}</h3>
                        <p class="product-desc">${utils.escapeHtml(product.description)}</p>
                        <div class="product-footer">
                            <div>
                                <div class="product-price">${utils.formatPrice(product.price)}</div>
                                <div class="product-stock ${stockClass}">${stockText}</div>
                            </div>
                            <button class="add-to-cart-btn" data-product-id="${product.id}" ${product.stock === 0 ? 'disabled' : ''}>
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }
};

// ========================================
// Auth Forms
// ========================================
const auth = {
    init() {
        // Login form
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                await this.login(new FormData(loginForm));
            });
        }

        // Register form
        const registerForm = document.getElementById('registerForm');
        if (registerForm) {
            registerForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                await this.register(new FormData(registerForm));
            });
        }
    },

    async login(formData) {
        try {
            const response = await fetch(`${API_BASE}/auth.php?action=login`, {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            
            if (data.success) {
                utils.showToast('เข้าสู่ระบบสำเร็จ');
                window.location.href = '/mini_golden/';
            } else {
                utils.showToast(data.message || 'เกิดข้อผิดพลาด', 'error');
            }
        } catch (error) {
            utils.showToast('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error');
        }
    },

    async register(formData) {
        try {
            const response = await fetch(`${API_BASE}/auth.php?action=register`, {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            
            if (data.success) {
                utils.showToast('สมัครสมาชิกสำเร็จ');
                window.location.href = '/mini_golden/login.php';
            } else {
                utils.showToast(data.message || 'เกิดข้อผิดพลาด', 'error');
            }
        } catch (error) {
            utils.showToast('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error');
        }
    },

    async logout() {
        try {
            await fetch(`${API_BASE}/auth.php?action=logout`);
            window.location.href = '/mini_golden/';
        } catch (error) {
            window.location.href = '/mini_golden/';
        }
    }
};

// ========================================
// Checkout
// ========================================
const checkout = {
    selectedAddress: null,
    selectedPayment: null,
    selectedShipping: null,

    init() {
        this.bindEvents();
        this.loadCart();
    },

    bindEvents() {
        // Address selection
        document.querySelectorAll('.address-card').forEach(card => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.address-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
                this.selectedAddress = card.dataset.addressId;
                this.updateSummary();
            });
        });

        // Payment selection
        document.querySelectorAll('.payment-option').forEach(option => {
            option.addEventListener('click', () => {
                document.querySelectorAll('.payment-option').forEach(o => o.classList.remove('selected'));
                option.classList.add('selected');
                this.selectedPayment = option.dataset.method;
                this.updateSummary();
            });
        });

        // Shipping selection
        document.querySelectorAll('.shipping-option').forEach(option => {
            option.addEventListener('click', () => {
                document.querySelectorAll('.shipping-option').forEach(o => o.classList.remove('selected'));
                option.classList.add('selected');
                this.selectedShipping = option.dataset.method;
                this.updateSummary();
            });
        });

        // Place order button
        const placeOrderBtn = document.getElementById('placeOrderBtn');
        if (placeOrderBtn) {
            placeOrderBtn.addEventListener('click', () => this.placeOrder());
        }
    },

    async loadCart() {
        await cart.load();
        this.renderCartSummary();
    },

    renderCartSummary() {
        const container = document.querySelector('.summary-items');
        if (!container) return;

        container.innerHTML = cart.items.map(item => `
            <div class="summary-item">
                <div class="summary-item-image">
                    <img src="/mini_golden/assets/images/products/${item.image}" alt="${utils.escapeHtml(item.name)}">
                </div>
                <div class="summary-item-info">
                    <div class="summary-item-name">${utils.escapeHtml(item.name)}</div>
                    <div class="summary-item-qty">x ${item.quantity}</div>
                </div>
                <div class="summary-item-price">${utils.formatPrice(item.price * item.quantity)}</div>
            </div>
        `).join('');

        this.updateSummary();
    },

    updateSummary() {
        const subtotal = cart.getTotal();
        const shippingCost = this.getShippingCost();
        const total = subtotal + shippingCost;

        document.querySelector('.subtotal-amount').textContent = utils.formatPrice(subtotal);
        document.querySelector('.shipping-amount').textContent = utils.formatPrice(shippingCost);
        document.querySelector('.total-amount').textContent = utils.formatPrice(total);
    },

    getShippingCost() {
        const costs = { standard: 50, express: 100, same_day: 200 };
        return costs[this.selectedShipping] || 0;
    },

    async placeOrder() {
        if (!this.selectedAddress) {
            utils.showToast('กรุณาเลือกที่อยู่จัดส่ง', 'error');
            return;
        }
        if (!this.selectedPayment) {
            utils.showToast('กรุณาเลือกวิธีชำระเงิน', 'error');
            return;
        }
        if (!this.selectedShipping) {
            utils.showToast('กรุณาเลือกวิธีจัดส่ง', 'error');
            return;
        }

        try {
            const response = await fetch(`${API_BASE}/orders.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    address_id: this.selectedAddress,
                    payment_method: this.selectedPayment,
                    shipping_method: this.selectedShipping
                })
            });
            const data = await response.json();
            
            if (data.success) {
                utils.showToast('สั่งซื้อสำเร็จ!');
                window.location.href = '/mini_golden/profile.php?tab=orders';
            } else {
                utils.showToast(data.message || 'เกิดข้อผิดพลาด', 'error');
            }
        } catch (error) {
            utils.showToast('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error');
        }
    }
};

// ========================================
// Profile
// ========================================
const profile = {
    init() {
        this.bindEvents();
    },

    bindEvents() {
        // Tab switching
        document.querySelectorAll('.profile-menu-item').forEach(item => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                const tab = item.dataset.tab;
                this.switchTab(tab);
            });
        });

        // Profile form
        const profileForm = document.getElementById('profileForm');
        if (profileForm) {
            profileForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                await this.updateProfile(new FormData(profileForm));
            });
        }

        // Add address form
        const addressForm = document.getElementById('addressForm');
        if (addressForm) {
            addressForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                await this.addAddress(new FormData(addressForm));
            });
        }
    },

    switchTab(tab) {
        document.querySelectorAll('.profile-menu-item').forEach(i => i.classList.remove('active'));
        document.querySelector(`.profile-menu-item[data-tab="${tab}"]`)?.classList.add('active');

        document.querySelectorAll('.profile-tab').forEach(t => t.classList.remove('active'));
        document.getElementById(`tab-${tab}`)?.classList.add('active');
    },

    async updateProfile(formData) {
        try {
            const response = await fetch(`${API_BASE}/auth.php?action=update`, {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            
            if (data.success) {
                utils.showToast('อัปเดตข้อมูลสำเร็จ');
            } else {
                utils.showToast(data.message || 'เกิดข้อผิดพลาด', 'error');
            }
        } catch (error) {
            utils.showToast('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error');
        }
    },

    async addAddress(formData) {
        try {
            const response = await fetch(`${API_BASE}/addresses.php`, {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            
            if (data.success) {
                utils.showToast('เพิ่มที่อยู่สำเร็จ');
                location.reload();
            } else {
                utils.showToast(data.message || 'เกิดข้อผิดพลาด', 'error');
            }
        } catch (error) {
            utils.showToast('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error');
        }
    },

    async deleteAddress(addressId) {
        if (!confirm('ต้องการลบที่อยู่นี้?')) return;
        
        try {
            const response = await fetch(`${API_BASE}/addresses.php?id=${addressId}`, {
                method: 'DELETE'
            });
            const data = await response.json();
            
            if (data.success) {
                utils.showToast('ลบที่อยู่สำเร็จ');
                location.reload();
            }
        } catch (error) {
            utils.showToast('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error');
        }
    }
};

// ========================================
// Mobile Menu
// ========================================
const mobileMenu = {
    init() {
        const btn = document.querySelector('.mobile-menu-btn');
        const nav = document.querySelector('.nav-links');
        
        if (btn && nav) {
            btn.addEventListener('click', () => {
                nav.classList.toggle('active');
            });
        }
    }
};

// ========================================
// Initialize
// ========================================
document.addEventListener('DOMContentLoaded', () => {
    cart.init();
    auth.init();
    profile.init();
    mobileMenu.init();

    // Load products if on homepage
    if (document.querySelector('.products-grid')) {
        products.loadAll();
    }

    // Initialize checkout if on checkout page
    if (document.querySelector('.checkout-page')) {
        checkout.init();
    }
});
