<?php
/**
 * Golden Slice - User Profile Page
 */
require_once __DIR__ . '/config/config.php';

// Require login
if (!isLoggedIn()) {
    redirect('/mini_golden/login.php');
}

$userId = getCurrentUserId();

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Get addresses
$stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$stmt->execute([$userId]);
$addresses = $stmt->fetchAll();

// Get orders
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

// Get order items for each order
foreach ($orders as &$order) {
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->execute([$order['id']]);
    $order['items'] = $stmt->fetchAll();
}

// Get cart count
$cartCount = getCartCount($pdo);

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = sanitize($_POST['name'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        
        if ($name) {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, email = ? WHERE id = ?");
            if ($stmt->execute([$name, $phone, $email, $userId])) {
                $_SESSION['user_name'] = $name;
                $message = 'อัปเดตข้อมูลส่วนตัวสำเร็จ';
                $messageType = 'success';
                // Refresh user data
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
            }
        }
    } elseif ($action === 'add_address') {
        $name = sanitize($_POST['addr_name'] ?? '');
        $phone = sanitize($_POST['addr_phone'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $isDefault = isset($_POST['is_default']) ? 1 : 0;
        
        if ($name && $phone && $address) {
            if ($isDefault) {
                $pdo->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?")->execute([$userId]);
            }
            $stmt = $pdo->prepare("INSERT INTO user_addresses (user_id, name, phone, address, is_default) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$userId, $name, $phone, $address, $isDefault])) {
                $message = 'เพิ่มที่อยู่สำเร็จ';
                $messageType = 'success';
                // Refresh addresses
                $stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC");
                $stmt->execute([$userId]);
                $addresses = $stmt->fetchAll();
            }
        }
    } elseif ($action === 'delete_address') {
        $addressId = intval($_POST['address_id'] ?? 0);
        if ($addressId) {
            $stmt = $pdo->prepare("DELETE FROM user_addresses WHERE id = ? AND user_id = ?");
            if ($stmt->execute([$addressId, $userId])) {
                $message = 'ลบที่อยู่สำเร็จ';
                $messageType = 'success';
                // Refresh addresses
                $stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC");
                $stmt->execute([$userId]);
                $addresses = $stmt->fetchAll();
            }
        }
    }
}

$currentTab = $_GET['tab'] ?? 'profile';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>โปรไฟล์ของฉัน - Golden Slice</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="assets/images/logo.png" type="image/png">
    <style>
        .profile-tab { display: none; }
        .profile-tab.active { display: block; }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <a href="/mini_golden/" class="logo">
                <img src="assets/images/logo.png" alt="Golden Slice">
            </a>
            
            <nav class="nav">
                <ul class="nav-links">
                    <li><a href="/mini_golden/" class="nav-link">หน้าแรก</a></li>
                    <li><a href="/mini_golden/#products" class="nav-link">สินค้า</a></li>
                </ul>
                
                <div class="nav-actions">
                    <a href="/mini_golden/profile.php" class="user-menu">
                        <div class="user-avatar"><?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?></div>
                        <span><?= sanitize($user['name'] ?? 'ผู้ใช้') ?></span>
                    </a>
                    <a href="/mini_golden/logout.php" class="btn btn-sm" style="background: rgba(255,255,255,0.15); color: var(--color-cream-200); padding: 8px 12px; border-radius: 8px; font-size: 13px;">ออกจากระบบ</a>
                    
                    <button class="cart-btn" aria-label="ตะกร้าสินค้า">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <span class="cart-badge" style="<?= $cartCount > 0 ? '' : 'display:none' ?>"><?= $cartCount ?></span>
                    </button>
                </div>
            </nav>
        </div>
    </header>

    <main class="profile-page">
        <div class="container">
            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?>" style="margin-bottom: 20px;">
                    <?= $message ?>
                </div>
            <?php endif; ?>
            
            <div class="profile-grid">
                <!-- Sidebar -->
                <aside class="profile-sidebar">
                    <div class="profile-avatar">
                        <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                    </div>
                    <h3 class="profile-name"><?= sanitize($user['name']) ?></h3>
                    
                    <nav class="profile-menu">
                        <a href="?tab=profile" class="profile-menu-item <?= $currentTab === 'profile' ? 'active' : '' ?>" data-tab="profile">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            ข้อมูลส่วนตัว
                        </a>
                        <a href="?tab=addresses" class="profile-menu-item <?= $currentTab === 'addresses' ? 'active' : '' ?>" data-tab="addresses">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            </svg>
                            ที่อยู่จัดส่ง
                        </a>
                        <a href="?tab=orders" class="profile-menu-item <?= $currentTab === 'orders' ? 'active' : '' ?>" data-tab="orders">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            ประวัติการสั่งซื้อ
                        </a>
                        <a href="/mini_golden/logout.php" class="profile-menu-item" style="color: var(--color-error);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            ออกจากระบบ
                        </a>
                    </nav>
                </aside>
                
                <!-- Main Content -->
                <div class="profile-content">
                    <!-- Profile Tab -->
                    <div id="tab-profile" class="profile-tab <?= $currentTab === 'profile' ? 'active' : '' ?>">
                        <h2 style="margin-bottom: 24px;">ข้อมูลส่วนตัว</h2>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="form-group">
                                <label class="form-label">ชื่อผู้ใช้</label>
                                <input type="text" class="form-input" value="<?= sanitize($user['username']) ?>" disabled>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">ชื่อ-นามสกุล</label>
                                <input type="text" class="form-input" name="name" value="<?= sanitize($user['name']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">เบอร์โทรศัพท์</label>
                                <input type="tel" class="form-input" name="phone" value="<?= sanitize($user['phone'] ?? '') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">อีเมล</label>
                                <input type="email" class="form-input" name="email" value="<?= sanitize($user['email'] ?? '') ?>">
                            </div>
                            
                            <button type="submit" class="btn btn-primary">บันทึกข้อมูล</button>
                        </form>
                    </div>
                    
                    <!-- Addresses Tab -->
                    <div id="tab-addresses" class="profile-tab <?= $currentTab === 'addresses' ? 'active' : '' ?>">
                        <div class="flex justify-between items-center" style="margin-bottom: 24px;">
                            <h2>ที่อยู่จัดส่ง</h2>
                        </div>
                        
                        <!-- Existing Addresses -->
                        <?php if (empty($addresses)): ?>
                            <p style="color: var(--text-muted); margin-bottom: 24px;">ยังไม่มีที่อยู่จัดส่ง</p>
                        <?php else: ?>
                            <div style="display: grid; gap: 16px; margin-bottom: 24px;">
                                <?php foreach ($addresses as $addr): ?>
                                    <div class="address-card" style="cursor: default;">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <strong><?= sanitize($addr['name']) ?></strong>
                                                <?php if ($addr['is_default']): ?>
                                                    <span style="background: var(--color-gold-400); color: var(--color-brown-800); padding: 2px 8px; border-radius: 12px; font-size: 12px; margin-left: 8px;">ค่าเริ่มต้น</span>
                                                <?php endif; ?>
                                                <p style="margin: 8px 0 0; color: var(--text-secondary);">
                                                    <?= sanitize($addr['phone']) ?><br>
                                                    <?= sanitize($addr['address']) ?>
                                                </p>
                                            </div>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="delete_address">
                                                <input type="hidden" name="address_id" value="<?= $addr['id'] ?>">
                                                <button type="submit" class="btn btn-sm" style="color: var(--color-error);" onclick="return confirm('ต้องการลบที่อยู่นี้?')">ลบ</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Add New Address -->
                        <h3 style="margin-bottom: 16px;">เพิ่มที่อยู่ใหม่</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="add_address">
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                <div class="form-group">
                                    <label class="form-label">ชื่อผู้รับ</label>
                                    <input type="text" class="form-input" name="addr_name" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">เบอร์โทร</label>
                                    <input type="tel" class="form-input" name="addr_phone" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">ที่อยู่</label>
                                <textarea class="form-textarea" name="address" rows="3" required></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                    <input type="checkbox" name="is_default" value="1">
                                    ตั้งเป็นที่อยู่เริ่มต้น
                                </label>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">เพิ่มที่อยู่</button>
                        </form>
                    </div>
                    
                    <!-- Orders Tab -->
                    <div id="tab-orders" class="profile-tab <?= $currentTab === 'orders' ? 'active' : '' ?>">
                        <h2 style="margin-bottom: 24px;">ประวัติการสั่งซื้อ</h2>
                        
                        <?php if (empty($orders)): ?>
                            <p style="color: var(--text-muted);">ยังไม่มีประวัติการสั่งซื้อ</p>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 16px;">
                                <?php foreach ($orders as $order): ?>
                                    <div class="card" style="padding: 20px;">
                                        <div class="flex justify-between items-start" style="margin-bottom: 16px;">
                                            <div>
                                                <strong>คำสั่งซื้อ #<?= $order['id'] ?></strong>
                                                <p style="color: var(--text-muted); font-size: 14px;">
                                                    <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>
                                                </p>
                                            </div>
                                            <span class="status-badge <?= $order['status'] ?>">
                                                <?= getOrderStatusLabel($order['status']) ?>
                                            </span>
                                        </div>
                                        
                                        <div style="border-top: 1px solid var(--color-cream-400); padding-top: 16px;">
                                            <?php foreach ($order['items'] as $item): ?>
                                                <div class="flex justify-between" style="margin-bottom: 8px;">
                                                    <span><?= sanitize($item['product_name']) ?> x <?= $item['quantity'] ?></span>
                                                    <span><?= formatPrice($item['subtotal']) ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                            
                                            <div style="border-top: 1px dashed var(--color-cream-400); margin-top: 12px; padding-top: 12px;">
                                                <div class="flex justify-between" style="color: var(--text-muted);">
                                                    <span>ค่าจัดส่ง</span>
                                                    <span><?= formatPrice($order['shipping_cost']) ?></span>
                                                </div>
                                                <div class="flex justify-between" style="font-weight: 700; font-size: 18px; color: var(--color-gold-600); margin-top: 8px;">
                                                    <span>รวมทั้งหมด</span>
                                                    <span><?= formatPrice($order['grand_total']) ?></span>
                                                </div>
                                            </div>
                                            
                                            <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--color-cream-400); font-size: 14px; color: var(--text-secondary);">
                                                <p><strong>ที่อยู่จัดส่ง:</strong> <?= sanitize($order['recipient_name']) ?>, <?= sanitize($order['recipient_phone']) ?></p>
                                                <p><?= sanitize($order['shipping_address']) ?></p>
                                                <p style="margin-top: 8px;"><strong>ชำระเงิน:</strong> <?= getPaymentMethodLabel($order['payment_method']) ?></p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Floating Cart -->
    <div class="cart-overlay"></div>
    <aside class="cart-sidebar">
        <div class="cart-header">
            <h3>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
                ตะกร้าสินค้า
            </h3>
            <button class="cart-close">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="cart-items"></div>
        <div class="cart-footer">
            <div class="cart-total">
                <span class="cart-total-label">ยอดรวม</span>
                <span class="cart-total-amount">0.00 ฿</span>
            </div>
            <a href="/mini_golden/checkout.php" class="btn btn-primary checkout-btn">ดำเนินการชำระเงิน</a>
        </div>
    </aside>

    <script src="assets/js/main.js"></script>
</body>
</html>
