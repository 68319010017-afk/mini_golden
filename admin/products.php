<?php
/**
 * Golden Slice - Admin Products Management
 */
require_once __DIR__ . '/../config/config.php';

if (!isAdminLoggedIn()) {
    redirect('/mini_golden/admin/login.php');
}

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $image = sanitize($_POST['image'] ?? 'default.jpg');
        
        if ($name && $price > 0) {
            $stmt = $pdo->prepare("INSERT INTO products (name, description, price, image, stock) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $description, $price, $image, $stock])) {
                $message = 'เพิ่มสินค้าสำเร็จ';
                $messageType = 'success';
            }
        } else {
            $message = 'กรุณากรอกข้อมูลให้ครบ';
            $messageType = 'error';
        }
    } elseif ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $name = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $image = sanitize($_POST['image'] ?? '');
        
        if ($id && $name && $price > 0) {
            $sql = "UPDATE products SET name = ?, description = ?, price = ?, stock = ?";
            $params = [$name, $description, $price, $stock];
            
            if ($image) {
                $sql .= ", image = ?";
                $params[] = $image;
            }
            $sql .= " WHERE id = ?";
            $params[] = $id;
            
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute($params)) {
                $message = 'อัปเดตสินค้าสำเร็จ';
                $messageType = 'success';
            }
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            if ($stmt->execute([$id])) {
                $message = 'ลบสินค้าสำเร็จ';
                $messageType = 'success';
            }
        }
    }
}

// Get all products
$stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสินค้า - Admin Golden Slice</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/images/logo.png" type="image/png">
    <style>
        .modal-overlay { display: none; }
        .modal-overlay.active { display: flex; }
    </style>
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
                <a href="/mini_golden/admin/" class="admin-nav-item">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                    แดชบอร์ด
                </a>
                <a href="/mini_golden/admin/products.php" class="admin-nav-item active">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                    จัดการสินค้า
                </a>
                <a href="/mini_golden/admin/orders.php" class="admin-nav-item">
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
                <h1 class="admin-title">จัดการสินค้า</h1>
                <button class="btn btn-primary" onclick="openModal('addModal')">+ เพิ่มสินค้า</button>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?>" style="margin-bottom: 20px;">
                    <?= $message ?>
                </div>
            <?php endif; ?>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th>รูป</th>
                        <th>ชื่อสินค้า</th>
                        <th>ราคา</th>
                        <th>สต็อก</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <img src="../assets/images/products/<?= sanitize($product['image']) ?>" 
                                     alt="<?= sanitize($product['name']) ?>"
                                     style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;"
                                     onerror="this.src='../assets/images/placeholder.jpg'">
                            </td>
                            <td>
                                <strong><?= sanitize($product['name']) ?></strong>
                                <p style="font-size: 13px; color: var(--text-muted); margin-top: 4px;"><?= sanitize(substr($product['description'], 0, 60)) ?>...</p>
                            </td>
                            <td style="font-weight: 600; color: var(--color-gold-600);"><?= formatPrice($product['price']) ?></td>
                            <td>
                                <span class="status-badge <?= $product['stock'] == 0 ? 'cancelled' : ($product['stock'] <= 5 ? 'pending' : 'delivered') ?>">
                                    <?= $product['stock'] ?> ชิ้น
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline" onclick="editProduct(<?= htmlspecialchars(json_encode($product)) ?>)">แก้ไข</button>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $product['id'] ?>">
                                    <button type="submit" class="btn btn-sm" style="color: var(--color-error);" onclick="return confirm('ต้องการลบสินค้านี้?')">ลบ</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </main>
    </div>

    <!-- Add Product Modal -->
    <div class="modal-overlay" id="addModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">เพิ่มสินค้าใหม่</h3>
                <button class="cart-close" onclick="closeModal('addModal')">×</button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label class="form-label">ชื่อสินค้า</label>
                        <input type="text" name="name" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">รายละเอียด</label>
                        <textarea name="description" class="form-textarea" rows="3"></textarea>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div class="form-group">
                            <label class="form-label">ราคา (บาท)</label>
                            <input type="number" name="price" class="form-input" step="0.01" min="0" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">จำนวนสต็อก</label>
                            <input type="number" name="stock" class="form-input" min="0" value="0">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">ชื่อไฟล์รูปภาพ</label>
                        <input type="text" name="image" class="form-input" placeholder="example.jpg">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">เพิ่มสินค้า</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">แก้ไขสินค้า</h3>
                <button class="cart-close" onclick="closeModal('editModal')">×</button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="form-group">
                        <label class="form-label">ชื่อสินค้า</label>
                        <input type="text" name="name" id="edit_name" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">รายละเอียด</label>
                        <textarea name="description" id="edit_description" class="form-textarea" rows="3"></textarea>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div class="form-group">
                            <label class="form-label">ราคา (บาท)</label>
                            <input type="number" name="price" id="edit_price" class="form-input" step="0.01" min="0" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">จำนวนสต็อก</label>
                            <input type="number" name="stock" id="edit_stock" class="form-input" min="0">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">ชื่อไฟล์รูปภาพ (เว้นว่างถ้าไม่เปลี่ยน)</label>
                        <input type="text" name="image" id="edit_image" class="form-input" placeholder="example.jpg">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('editModal')">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">บันทึก</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }
        
        function editProduct(product) {
            document.getElementById('edit_id').value = product.id;
            document.getElementById('edit_name').value = product.name;
            document.getElementById('edit_description').value = product.description;
            document.getElementById('edit_price').value = product.price;
            document.getElementById('edit_stock').value = product.stock;
            document.getElementById('edit_image').value = '';
            openModal('editModal');
        }
    </script>
</body>
</html>
