<?php
/**
 * Golden Slice - Admin Dashboard
 */
require_once __DIR__ . '/../config/config.php';

// Require admin login
if (!isAdminLoggedIn()) {
    redirect('/mini_golden/admin/login.php');
}

// Get statistics
$stats = [];

// Total sales
$stmt = $pdo->query("SELECT COALESCE(SUM(grand_total), 0) as total FROM orders WHERE status != 'cancelled'");
$stats['total_sales'] = $stmt->fetch()['total'];

// Total orders
$stmt = $pdo->query("SELECT COUNT(*) as count FROM orders");
$stats['total_orders'] = $stmt->fetch()['count'];

// Total products
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
$stats['total_products'] = $stmt->fetch()['count'];

// Total users
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$stats['total_users'] = $stmt->fetch()['count'];

// Recent orders
$stmt = $pdo->query("
    SELECT o.*, u.name as user_name 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
");
$recentOrders = $stmt->fetchAll();

// Top selling products
$stmt = $pdo->query("
    SELECT p.name, SUM(oi.quantity) as total_sold, SUM(oi.subtotal) as total_revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status != 'cancelled'
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 5
");
$topProducts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Golden Slice</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/images/logo.png" type="image/png">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="admin-logo">
                <img src="../assets/images/logo.png" alt="Golden Slice">
                <h3 style="color: var(--color-gold-400); margin-top: 12px;">Admin Panel</h3>
            </div>
            
            <nav class="admin-nav">
                <a href="/mini_golden/admin/" class="admin-nav-item active">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    แดชบอร์ด
                </a>
                <a href="/mini_golden/admin/products.php" class="admin-nav-item">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                    จัดการสินค้า
                </a>
                <a href="/mini_golden/admin/orders.php" class="admin-nav-item">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                    คำสั่งซื้อ
                </a>
                <a href="/mini_golden/admin/users.php" class="admin-nav-item">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    จัดการผู้ใช้
                </a>
                <div style="margin-top: auto; padding-top: 24px; border-top: 1px solid rgba(255,255,255,0.1);">
                    <a href="/mini_golden/" class="admin-nav-item">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        ดูหน้าเว็บไซต์
                    </a>
                    <a href="/mini_golden/admin/logout.php" class="admin-nav-item" style="color: #EF5350;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        ออกจากระบบ
                    </a>
                </div>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="admin-main">
            <div class="admin-header">
                <h1 class="admin-title">แดชบอร์ด</h1>
                <div style="color: var(--text-secondary);">
                    สวัสดี, <?= sanitize($_SESSION['admin_name']) ?>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon sales">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="stat-value"><?= formatPrice($stats['total_sales']) ?></div>
                    <div class="stat-label">ยอดขายรวม</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon orders">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                    </div>
                    <div class="stat-value"><?= number_format($stats['total_orders']) ?></div>
                    <div class="stat-label">คำสั่งซื้อทั้งหมด</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon products">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <div class="stat-value"><?= number_format($stats['total_products']) ?></div>
                    <div class="stat-label">สินค้าทั้งหมด</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon users">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <div class="stat-value"><?= number_format($stats['total_users']) ?></div>
                    <div class="stat-label">สมาชิกทั้งหมด</div>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 24px;">
                <!-- Recent Orders -->
                <div class="card" style="padding: 24px;">
                    <h3 style="margin-bottom: 20px;">คำสั่งซื้อล่าสุด</h3>
                    <?php if (empty($recentOrders)): ?>
                        <p style="color: var(--text-muted);">ยังไม่มีคำสั่งซื้อ</p>
                    <?php else: ?>
                        <table class="data-table" style="box-shadow: none;">
                            <thead>
                                <tr>
                                    <th>รหัส</th>
                                    <th>ลูกค้า</th>
                                    <th>ยอดรวม</th>
                                    <th>สถานะ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td>#<?= $order['id'] ?></td>
                                        <td><?= sanitize($order['user_name']) ?></td>
                                        <td><?= formatPrice($order['grand_total']) ?></td>
                                        <td><span class="status-badge <?= $order['status'] ?>"><?= getOrderStatusLabel($order['status']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
                
                <!-- Top Products -->
                <div class="card" style="padding: 24px;">
                    <h3 style="margin-bottom: 20px;">สินค้าขายดี</h3>
                    <?php if (empty($topProducts)): ?>
                        <p style="color: var(--text-muted);">ยังไม่มีข้อมูลการขาย</p>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <?php foreach ($topProducts as $index => $product): ?>
                                <div style="display: flex; align-items: center; gap: 12px; padding: 12px; background: var(--color-cream-100); border-radius: 8px;">
                                    <div style="width: 28px; height: 28px; background: var(--color-gold-400); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; color: var(--color-brown-800);">
                                        <?= $index + 1 ?>
                                    </div>
                                    <div style="flex: 1;">
                                        <div style="font-weight: 600;"><?= sanitize($product['name']) ?></div>
                                        <div style="font-size: 13px; color: var(--text-muted);">ขายได้ <?= $product['total_sold'] ?> ชิ้น</div>
                                    </div>
                                    <div style="font-weight: 600; color: var(--color-gold-600);">
                                        <?= formatPrice($product['total_revenue']) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
