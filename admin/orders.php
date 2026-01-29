<?php
/**
 * Golden Slice - Admin Orders Management
 */
require_once __DIR__ . '/../config/config.php';

if (!isAdminLoggedIn()) {
    redirect('/mini_golden/admin/login.php');
}

$message = '';
$messageType = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = intval($_POST['order_id'] ?? 0);
    $status = sanitize($_POST['status'] ?? '');
    
    $validStatuses = ['pending', 'confirmed', 'preparing', 'shipping', 'delivered', 'cancelled'];
    
    if ($orderId && in_array($status, $validStatuses)) {
        // If cancelling, restore stock
        if ($status === 'cancelled') {
            $stmt = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            
            if ($order && $order['status'] !== 'cancelled') {
                $stmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
                $stmt->execute([$orderId]);
                $items = $stmt->fetchAll();
                
                foreach ($items as $item) {
                    $stmt = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                    $stmt->execute([$item['quantity'], $item['product_id']]);
                }
            }
        }
        
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        if ($stmt->execute([$status, $orderId])) {
            $message = 'อัปเดตสถานะสำเร็จ';
            $messageType = 'success';
        }
    }
}

// Get all orders
$stmt = $pdo->query("
    SELECT o.*, u.name as user_name, u.username
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll();

// Get order items for each order
foreach ($orders as &$order) {
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->execute([$order['id']]);
    $order['items'] = $stmt->fetchAll();
}

$statuses = [
    'pending' => 'รอยืนยัน',
    'confirmed' => 'ยืนยันแล้ว',
    'preparing' => 'กำลังเตรียม',
    'shipping' => 'กำลังจัดส่ง',
    'delivered' => 'จัดส่งแล้ว',
    'cancelled' => 'ยกเลิก'
];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>คำสั่งซื้อ - Admin Golden Slice</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/images/logo.png" type="image/png">
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <div class="admin-logo">
                <img src="../assets/images/logo.png" alt="Golden Slice">
                <h3 style="color: var(--color-gold-400); margin-top: 12px;">Admin Panel</h3>
            </div>
            
            <nav class="admin-nav">
                <a href="/mini_golden/admin/" class="admin-nav-item">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                    แดชบอร์ด
                </a>
                <a href="/mini_golden/admin/products.php" class="admin-nav-item">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                    จัดการสินค้า
                </a>
                <a href="/mini_golden/admin/orders.php" class="admin-nav-item active">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                    คำสั่งซื้อ
                </a>
                <a href="/mini_golden/admin/users.php" class="admin-nav-item">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                    จัดการผู้ใช้
                </a>
                <div style="margin-top: auto; padding-top: 24px; border-top: 1px solid rgba(255,255,255,0.1);">
                    <a href="/mini_golden/" class="admin-nav-item">ดูหน้าเว็บไซต์</a>
                    <a href="/mini_golden/admin/logout.php" class="admin-nav-item" style="color: #EF5350;">ออกจากระบบ</a>
                </div>
            </nav>
        </aside>
        
        <main class="admin-main">
            <div class="admin-header">
                <h1 class="admin-title">คำสั่งซื้อทั้งหมด</h1>
                <div style="color: var(--text-muted);">
                    ทั้งหมด <?= count($orders) ?> รายการ
                </div>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?>" style="margin-bottom: 20px;">
                    <?= $message ?>
                </div>
            <?php endif; ?>
            
            <?php if (empty($orders)): ?>
                <div class="card" style="padding: 40px; text-align: center;">
                    <p style="color: var(--text-muted);">ยังไม่มีคำสั่งซื้อ</p>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <?php foreach ($orders as $order): ?>
                        <div class="card" style="padding: 20px;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 16px;">
                                <div>
                                    <h3 style="margin-bottom: 4px;">คำสั่งซื้อ #<?= $order['id'] ?></h3>
                                    <p style="color: var(--text-muted); font-size: 14px;">
                                        <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?> | 
                                        ลูกค้า: <?= sanitize($order['user_name']) ?>
                                    </p>
                                </div>
                                <form method="POST" style="display: flex; gap: 8px; align-items: center;">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <select name="status" class="form-input" style="width: auto; padding: 8px 12px;">
                                        <?php foreach ($statuses as $key => $label): ?>
                                            <option value="<?= $key ?>" <?= $order['status'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm">บันทึก</button>
                                </form>
                            </div>
                            
                            <div style="background: var(--color-cream-100); padding: 16px; border-radius: 8px; margin-bottom: 16px;">
                                <h4 style="margin-bottom: 12px;">รายการสินค้า</h4>
                                <?php foreach ($order['items'] as $item): ?>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                        <span><?= sanitize($item['product_name']) ?> x <?= $item['quantity'] ?></span>
                                        <span><?= formatPrice($item['subtotal']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                                <div style="border-top: 1px dashed var(--color-cream-400); margin-top: 12px; padding-top: 12px;">
                                    <div style="display: flex; justify-content: space-between; color: var(--text-muted);">
                                        <span>ค่าจัดส่ง</span>
                                        <span><?= formatPrice($order['shipping_cost']) ?></span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; font-weight: 700; font-size: 18px; color: var(--color-gold-600); margin-top: 8px;">
                                        <span>รวมทั้งหมด</span>
                                        <span><?= formatPrice($order['grand_total']) ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; font-size: 14px;">
                                <div>
                                    <strong>ที่อยู่จัดส่ง:</strong><br>
                                    <?= sanitize($order['recipient_name']) ?>, <?= sanitize($order['recipient_phone']) ?><br>
                                    <?= sanitize($order['shipping_address']) ?>
                                </div>
                                <div>
                                    <strong>การชำระเงิน:</strong> <?= getPaymentMethodLabel($order['payment_method']) ?><br>
                                    <strong>การจัดส่ง:</strong> <?= sanitize($order['shipping_method']) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
