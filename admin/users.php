<?php
/**
 * Golden Slice - Admin Users Management
 */
require_once __DIR__ . '/../config/config.php';

if (!isAdminLoggedIn()) {
    redirect('/mini_golden/admin/login.php');
}

$message = '';
$messageType = '';

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$id])) {
                $message = 'ลบผู้ใช้สำเร็จ';
                $messageType = 'success';
            }
        }
    }
}

// Get all users with order stats
$stmt = $pdo->query("
    SELECT u.*, 
           COUNT(DISTINCT o.id) as order_count,
           COALESCE(SUM(o.grand_total), 0) as total_spent
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id AND o.status != 'cancelled'
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการผู้ใช้ - Admin Golden Slice</title>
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
                <a href="/mini_golden/admin/orders.php" class="admin-nav-item">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                    คำสั่งซื้อ
                </a>
                <a href="/mini_golden/admin/users.php" class="admin-nav-item active">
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
                <h1 class="admin-title">จัดการผู้ใช้</h1>
                <div style="color: var(--text-muted);">
                    ทั้งหมด <?= count($users) ?> คน
                </div>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?>" style="margin-bottom: 20px;">
                    <?= $message ?>
                </div>
            <?php endif; ?>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ชื่อผู้ใช้</th>
                        <th>ชื่อ</th>
                        <th>ติดต่อ</th>
                        <th>จำนวนออเดอร์</th>
                        <th>ยอดซื้อรวม</th>
                        <th>สมัครเมื่อ</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>#<?= $user['id'] ?></td>
                            <td><strong><?= sanitize($user['username']) ?></strong></td>
                            <td><?= sanitize($user['name']) ?></td>
                            <td>
                                <?php if ($user['phone']): ?>
                                    <span style="font-size: 13px;"><?= sanitize($user['phone']) ?></span><br>
                                <?php endif; ?>
                                <?php if ($user['email']): ?>
                                    <span style="font-size: 13px; color: var(--text-muted);"><?= sanitize($user['email']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= $user['order_count'] ?></td>
                            <td style="font-weight: 600; color: var(--color-gold-600);"><?= formatPrice($user['total_spent']) ?></td>
                            <td style="font-size: 13px;"><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                    <button type="submit" class="btn btn-sm" style="color: var(--color-error);" onclick="return confirm('ต้องการลบผู้ใช้นี้? ข้อมูลคำสั่งซื้อจะถูกลบด้วย')">ลบ</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </main>
    </div>
</body>
</html>
