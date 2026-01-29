<?php
/**
 * Golden Slice - Checkout Page
 */
require_once __DIR__ . '/config/config.php';

// Require login
if (!isLoggedIn()) {
    redirect('/mini_golden/login.php');
}

$userId = getCurrentUserId();

// Get cart items
$stmt = $pdo->prepare("
    SELECT c.product_id, c.quantity, p.name, p.price, p.image, p.stock
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

// Redirect if cart is empty
if (empty($cartItems)) {
    redirect('/mini_golden/');
}

// Calculate totals
$subtotal = array_reduce($cartItems, fn($sum, $item) => $sum + ($item['price'] * $item['quantity']), 0);

// Get user addresses
$stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC");
$stmt->execute([$userId]);
$addresses = $stmt->fetchAll();

// Shipping options
$shippingOptions = SHIPPING_OPTIONS;

// Payment methods
$paymentMethods = PAYMENT_METHODS;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ชำระเงิน - Golden Slice</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="assets/images/logo.png" type="image/png">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <a href="/mini_golden/" class="logo">
                <img src="assets/images/logo.png" alt="Golden Slice">
            </a>
            <h2 style="color: var(--color-cream-200); font-size: 1.25rem;">ชำระเงิน</h2>
            <a href="/mini_golden/" class="btn btn-outline" style="color: var(--color-cream-200); border-color: var(--color-cream-400);">
                ← กลับหน้าหลัก
            </a>
        </div>
    </header>

    <main class="checkout-page">
        <div class="container">
            <div class="checkout-grid">
                <!-- Left Column - Forms -->
                <div>
                    <!-- Shipping Address -->
                    <div class="checkout-section">
                        <h3 class="checkout-section-title">📍 ที่อยู่จัดส่ง</h3>
                        
                        <?php if (empty($addresses)): ?>
                            <div class="alert alert-warning">
                                <p>คุณยังไม่มีที่อยู่จัดส่ง กรุณาเพิ่มที่อยู่ก่อน</p>
                                <a href="/mini_golden/profile.php?tab=addresses" class="btn btn-primary btn-sm" style="margin-top: 12px;">เพิ่มที่อยู่</a>
                            </div>
                        <?php else: ?>
                            <div class="address-options">
                                <?php foreach ($addresses as $index => $addr): ?>
                                    <div class="address-card <?= $index === 0 ? 'selected' : '' ?>" 
                                         data-address-id="<?= $addr['id'] ?>"
                                         onclick="selectAddress(this, <?= $addr['id'] ?>)">
                                        <div class="flex items-start gap-3">
                                            <div class="option-radio"></div>
                                            <div>
                                                <strong><?= sanitize($addr['name']) ?></strong>
                                                <?php if ($addr['is_default']): ?>
                                                    <span style="background: var(--color-gold-400); color: var(--color-brown-800); padding: 2px 8px; border-radius: 12px; font-size: 11px; margin-left: 8px;">ค่าเริ่มต้น</span>
                                                <?php endif; ?>
                                                <p style="margin: 6px 0 0; color: var(--text-secondary); font-size: 14px;">
                                                    <?= sanitize($addr['phone']) ?><br>
                                                    <?= sanitize($addr['address']) ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Payment Method -->
                    <div class="checkout-section">
                        <h3 class="checkout-section-title">💳 วิธีชำระเงิน</h3>
                        <div class="payment-options">
                            <div class="option-card payment-option" data-method="transfer" onclick="selectPayment(this, 'transfer')">
                                <div class="option-radio"></div>
                                <div>
                                    <strong>โอนเงินผ่านธนาคาร</strong>
                                    <p style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">โอนเงินเข้าบัญชีธนาคาร แล้วแนบสลิป</p>
                                </div>
                            </div>
                            <div class="option-card payment-option" data-method="promptpay" onclick="selectPayment(this, 'promptpay')">
                                <div class="option-radio"></div>
                                <div>
                                    <strong>พร้อมเพย์</strong>
                                    <p style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">สแกน QR Code เพื่อชำระเงิน</p>
                                </div>
                            </div>
                            <div class="option-card payment-option" data-method="cod" onclick="selectPayment(this, 'cod')">
                                <div class="option-radio"></div>
                                <div>
                                    <strong>เก็บเงินปลายทาง (COD)</strong>
                                    <p style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">ชำระเงินเมื่อได้รับสินค้า</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Shipping Method -->
                    <div class="checkout-section">
                        <h3 class="checkout-section-title">🚚 วิธีจัดส่ง</h3>
                        <div class="shipping-options">
                            <?php foreach ($shippingOptions as $key => $option): ?>
                                <div class="option-card shipping-option" data-method="<?= $key ?>" data-cost="<?= $option['cost'] ?>" onclick="selectShipping(this, '<?= $key ?>', <?= $option['cost'] ?>)">
                                    <div class="option-radio"></div>
                                    <div style="flex: 1;">
                                        <strong><?= $option['name'] ?></strong>
                                    </div>
                                    <div style="font-weight: 600; color: var(--color-gold-600);">
                                        <?= formatPrice($option['cost']) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Right Column - Order Summary -->
                <div>
                    <div class="checkout-section order-summary">
                        <h3 class="checkout-section-title">🛒 สรุปคำสั่งซื้อ</h3>
                        
                        <div class="summary-items">
                            <?php foreach ($cartItems as $item): ?>
                                <div class="summary-item">
                                    <div class="summary-item-image">
                                        <img src="assets/images/products/<?= sanitize($item['image']) ?>" alt="<?= sanitize($item['name']) ?>">
                                    </div>
                                    <div style="flex: 1; min-width: 0;">
                                        <div style="font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <?= sanitize($item['name']) ?>
                                        </div>
                                        <div style="color: var(--text-muted); font-size: 14px;">
                                            x <?= $item['quantity'] ?>
                                        </div>
                                    </div>
                                    <div style="font-weight: 600;">
                                        <?= formatPrice($item['price'] * $item['quantity']) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="summary-totals">
                            <div class="summary-row">
                                <span>ราคาสินค้า</span>
                                <span class="subtotal-amount"><?= formatPrice($subtotal) ?></span>
                            </div>
                            <div class="summary-row">
                                <span>ค่าจัดส่ง</span>
                                <span class="shipping-amount">0.00 ฿</span>
                            </div>
                            <div class="summary-row total">
                                <span>รวมทั้งหมด</span>
                                <span class="total-amount"><?= formatPrice($subtotal) ?></span>
                            </div>
                        </div>
                        
                        <button id="placeOrderBtn" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 24px;" onclick="placeOrder()">
                            ยืนยันคำสั่งซื้อ
                        </button>
                        
                        <p style="text-align: center; margin-top: 16px; font-size: 13px; color: var(--text-muted);">
                            เมื่อกดยืนยัน คุณยอมรับเงื่อนไขการสั่งซื้อของเรา
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        let selectedAddress = <?= !empty($addresses) ? $addresses[0]['id'] : 'null' ?>;
        let selectedPayment = null;
        let selectedShipping = null;
        const subtotal = <?= $subtotal ?>;
        
        function selectAddress(el, id) {
            document.querySelectorAll('.address-card').forEach(c => c.classList.remove('selected'));
            el.classList.add('selected');
            selectedAddress = id;
        }
        
        function selectPayment(el, method) {
            document.querySelectorAll('.payment-option').forEach(c => c.classList.remove('selected'));
            el.classList.add('selected');
            selectedPayment = method;
        }
        
        function selectShipping(el, method, cost) {
            document.querySelectorAll('.shipping-option').forEach(c => c.classList.remove('selected'));
            el.classList.add('selected');
            selectedShipping = method;
            
            document.querySelector('.shipping-amount').textContent = formatPrice(cost);
            document.querySelector('.total-amount').textContent = formatPrice(subtotal + cost);
        }
        
        function formatPrice(price) {
            return new Intl.NumberFormat('th-TH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(price) + ' ฿';
        }
        
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.style.cssText = `
                position: fixed; bottom: 20px; right: 20px; padding: 16px 24px;
                border-radius: 12px; color: white; font-weight: 500; z-index: 9999;
                box-shadow: 0 4px 20px rgba(0,0,0,0.2);
                background: ${type === 'success' ? '#4CAF50' : '#F44336'};
            `;
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }
        
        async function placeOrder() {
            if (!selectedAddress) {
                showToast('กรุณาเลือกที่อยู่จัดส่ง', 'error');
                return;
            }
            if (!selectedPayment) {
                showToast('กรุณาเลือกวิธีชำระเงิน', 'error');
                return;
            }
            if (!selectedShipping) {
                showToast('กรุณาเลือกวิธีจัดส่ง', 'error');
                return;
            }
            
            const btn = document.getElementById('placeOrderBtn');
            btn.disabled = true;
            btn.textContent = 'กำลังดำเนินการ...';
            
            try {
                const response = await fetch('/mini_golden/api/orders.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        address_id: selectedAddress,
                        payment_method: selectedPayment,
                        shipping_method: selectedShipping
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast('สั่งซื้อสำเร็จ!');
                    setTimeout(() => {
                        window.location.href = '/mini_golden/profile.php?tab=orders';
                    }, 1500);
                } else {
                    showToast(data.message || 'เกิดข้อผิดพลาด', 'error');
                    btn.disabled = false;
                    btn.textContent = 'ยืนยันคำสั่งซื้อ';
                }
            } catch (error) {
                showToast('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error');
                btn.disabled = false;
                btn.textContent = 'ยืนยันคำสั่งซื้อ';
            }
        }
    </script>
</body>
</html>
