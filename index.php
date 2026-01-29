<?php
/**
 * Golden Slice - Homepage
 */
require_once __DIR__ . '/config/config.php';

// Get all products
$stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
$products = $stmt->fetchAll();

// Get cart count
$cartCount = getCartCount($pdo);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Golden Slice - ร้านเค้กพรีเมียม</title>
    <meta name="description" content="Golden Slice ร้านเค้กพรีเมียม เค้กสดใหม่ทุกวัน รสชาติหอมอร่อย จัดส่งถึงบ้าน">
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
            
            <nav class="nav">
                <ul class="nav-links">
                    <li><a href="/mini_golden/" class="nav-link">หน้าแรก</a></li>
                    <li><a href="#products" class="nav-link">สินค้า</a></li>
                    <li><a href="#about" class="nav-link">เกี่ยวกับเรา</a></li>
                    <li><a href="#contact" class="nav-link">ติดต่อ</a></li>
                </ul>
                
                <div class="nav-actions">
                    <?php if (isLoggedIn()): ?>
                        <a href="/mini_golden/profile.php" class="user-menu">
                            <div class="user-avatar"><?= strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)) ?></div>
                            <span><?= sanitize($_SESSION['user_name'] ?? 'ผู้ใช้') ?></span>
                        </a>
                        <a href="/mini_golden/logout.php" class="btn btn-sm" style="background: rgba(255,255,255,0.15); color: var(--color-cream-200); padding: 8px 12px; border-radius: 8px; font-size: 13px;">ออกจากระบบ</a>
                    <?php else: ?>
                        <a href="/mini_golden/login.php" class="btn btn-outline" style="color: var(--color-cream-200); border-color: var(--color-cream-400);">เข้าสู่ระบบ</a>
                    <?php endif; ?>
                    
                    <button class="cart-btn" aria-label="ตะกร้าสินค้า">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <span class="cart-badge" style="<?= $cartCount > 0 ? '' : 'display:none' ?>"><?= $cartCount ?></span>
                    </button>
                    
                    <button class="mobile-menu-btn" aria-label="เมนู">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <div class="hero-text">
                    <h1>เค้กพรีเมียม<br><span>รสชาติแห่งความสุข</span></h1>
                    <p>ดื่มด่ำกับเค้กคุณภาพเยี่ยม วัตถุดิบคัดสรร สดใหม่ทุกวัน จัดส่งถึงมือคุณด้วยความใส่ใจ</p>
                    <a href="#products" class="btn btn-primary btn-lg">
                        ดูสินค้าทั้งหมด
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                        </svg>
                    </a>
                </div>
                <div class="hero-image">
                    <img src="assets/images/products/chocolate_truffle.jpg" alt="Featured Cake" style="border-radius: 24px; box-shadow: 0 20px 40px rgba(93, 64, 55, 0.3);">
                </div>
            </div>
        </div>
    </section>

    <!-- Products Section -->
    <section class="products-section" id="products">
        <div class="container">
            <div class="section-header">
                <h2>เค้ก<span class="text-gold">สุดพิเศษ</span>ของเรา</h2>
                <p>เลือกชมเค้กหลากหลายรสชาติที่ทำสดใหม่ทุกวัน พร้อมจัดส่งถึงบ้านคุณ</p>
            </div>
            
            <div class="products-grid">
                <?php foreach ($products as $product): 
                    $stockClass = $product['stock'] == 0 ? 'out' : ($product['stock'] <= 5 ? 'low' : '');
                    $stockText = $product['stock'] == 0 ? 'หมด' : 'เหลือ ' . $product['stock'] . ' ชิ้น';
                ?>
                <div class="product-card animate-fade-in">
                    <div class="product-image">
                        <img src="assets/images/products/<?= sanitize($product['image']) ?>" 
                             alt="<?= sanitize($product['name']) ?>"
                             onerror="this.src='assets/images/placeholder.jpg'">
                        <?php if ($product['stock'] == 0): ?>
                            <span class="product-badge out-of-stock">สินค้าหมด</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <h3 class="product-name"><?= sanitize($product['name']) ?></h3>
                        <p class="product-desc"><?= sanitize($product['description']) ?></p>
                        <div class="product-footer">
                            <div>
                                <div class="product-price"><?= formatPrice($product['price']) ?></div>
                                <div class="product-stock <?= $stockClass ?>"><?= $stockText ?></div>
                            </div>
                            <button class="add-to-cart-btn" 
                                    data-product-id="<?= $product['id'] ?>"
                                    <?= $product['stock'] == 0 ? 'disabled' : '' ?>
                                    title="เพิ่มลงตะกร้า">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="section" id="about" style="background: var(--color-cream-300);">
        <div class="container">
            <div class="section-header">
                <h2>เกี่ยวกับ <span class="text-gold">Golden Slice</span></h2>
                <p>เราคือร้านเค้กที่ใส่ใจในทุกรายละเอียด ตั้งแต่การคัดเลือกวัตถุดิบ จนถึงการจัดส่งถึงมือคุณ</p>
            </div>
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; max-width: 900px; margin: 0 auto;">
                <div class="card" style="padding: 2rem; text-align: center;">
                    <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--color-gold-400), var(--color-gold-500)); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2">
                            <path d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                        </svg>
                    </div>
                    <h4 style="margin-bottom: 0.5rem;">ทำด้วยใจ</h4>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">ทุกชิ้นงานถูกทำด้วยความรักและความใส่ใจ</p>
                </div>
                <div class="card" style="padding: 2rem; text-align: center;">
                    <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--color-gold-400), var(--color-gold-500)); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2">
                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h4 style="margin-bottom: 0.5rem;">คุณภาพเยี่ยม</h4>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">วัตถุดิบพรีเมียมคัดสรรจากแหล่งชั้นนำ</p>
                </div>
                <div class="card" style="padding: 2rem; text-align: center;">
                    <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--color-gold-400), var(--color-gold-500)); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2">
                            <path d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                        </svg>
                    </div>
                    <h4 style="margin-bottom: 0.5rem;">จัดส่งปลอดภัย</h4>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">บรรจุภัณฑ์พิเศษ ส่งถึงมือคุณอย่างสมบูรณ์</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer" id="contact">
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                    <div class="logo">
                        <img src="assets/images/logo.png" alt="Golden Slice">
                    </div>
                    <p>ร้านเค้กพรีเมียมที่ใส่ใจทุกรายละเอียด<br>เพื่อมอบความสุขให้กับทุกโอกาสพิเศษของคุณ</p>
                </div>
                <div>
                    <h4 class="footer-title">ลิงก์ด่วน</h4>
                    <div class="footer-links">
                        <a href="#products" class="footer-link">สินค้า</a>
                        <a href="#about" class="footer-link">เกี่ยวกับเรา</a>
                        <a href="/mini_golden/profile.php" class="footer-link">บัญชีของฉัน</a>
                    </div>
                </div>
                <div>
                    <h4 class="footer-title">ช่วยเหลือ</h4>
                    <div class="footer-links">
                        <a href="#" class="footer-link">วิธีสั่งซื้อ</a>
                        <a href="#" class="footer-link">การจัดส่ง</a>
                        <a href="#" class="footer-link">การคืนเงิน</a>
                    </div>
                </div>
                <div>
                    <h4 class="footer-title">ติดต่อเรา</h4>
                    <div class="footer-links">
                        <span class="footer-link">📞 02-xxx-xxxx</span>
                        <span class="footer-link">📧 info@goldenslice.com</span>
                        <span class="footer-link">📍 กรุงเทพมหานคร</span>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 Golden Slice. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Floating Cart Sidebar -->
    <div class="cart-overlay"></div>
    <aside class="cart-sidebar">
        <div class="cart-header">
            <h3>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
                ตะกร้าสินค้า
            </h3>
            <button class="cart-close" aria-label="ปิด">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        
        <div class="cart-items">
            <!-- Cart items will be rendered by JavaScript -->
            <div class="cart-empty">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
                <p>ตะกร้าของคุณว่างเปล่า</p>
            </div>
        </div>
        
        <div class="cart-footer">
            <div class="cart-total">
                <span class="cart-total-label">ยอดรวม</span>
                <span class="cart-total-amount">0.00 ฿</span>
            </div>
            <?php if (isLoggedIn()): ?>
                <a href="/mini_golden/checkout.php" class="btn btn-primary checkout-btn">ดำเนินการชำระเงิน</a>
            <?php else: ?>
                <a href="/mini_golden/login.php" class="btn btn-primary checkout-btn">เข้าสู่ระบบเพื่อสั่งซื้อ</a>
            <?php endif; ?>
        </div>
    </aside>

    <script src="assets/js/main.js"></script>
</body>
</html>
