<?php
/**
 * Golden Slice - User Registration Page
 */
require_once __DIR__ . '/config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('/mini_golden/');
}

$error = '';
$success = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    
    // Validation
    if (empty($username) || empty($password) || empty($name)) {
        $error = 'กรุณากรอกข้อมูลที่จำเป็นให้ครบ';
    } elseif (strlen($password) < 5) {
        $error = 'รหัสผ่านต้องมีอย่างน้อย 5 ตัวอักษร';
    } elseif ($password !== $confirm_password) {
        $error = 'รหัสผ่านไม่ตรงกัน';
    } else {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = 'ชื่อผู้ใช้นี้มีอยู่แล้ว';
        } else {
            // Create user
            $hashedPassword = hashPassword($password);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, name, phone, email) VALUES (?, ?, ?, ?, ?)");
            
            if ($stmt->execute([$username, $hashedPassword, $name, $phone, $email])) {
                $success = 'สมัครสมาชิกสำเร็จ! คุณสามารถเข้าสู่ระบบได้แล้ว';
            } else {
                $error = 'เกิดข้อผิดพลาด กรุณาลองใหม่';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก - Golden Slice</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="assets/images/logo.png" type="image/png">
</head>
<body>
    <div class="auth-page">
        <div class="auth-card animate-fade-in">
            <div class="auth-header">
                <a href="/mini_golden/" class="logo">
                    <img src="assets/images/logo.png" alt="Golden Slice">
                </a>
                <h1>สมัครสมาชิก</h1>
                <p>สร้างบัญชีเพื่อสั่งซื้อเค้กอร่อยๆ</p>
            </div>
            
            <div class="auth-body">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <?= $error ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <?= $success ?>
                        <a href="/mini_golden/login.php" style="margin-left: 10px; font-weight: 600;">เข้าสู่ระบบ →</a>
                    </div>
                <?php endif; ?>
                
                <form method="POST" id="registerForm">
                    <div class="form-group">
                        <label class="form-label" for="username">ชื่อผู้ใช้ <span style="color: var(--color-error);">*</span></label>
                        <input type="text" 
                               class="form-input" 
                               id="username" 
                               name="username" 
                               placeholder="กรอกชื่อผู้ใช้"
                               value="<?= sanitize($_POST['username'] ?? '') ?>"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="name">ชื่อ-นามสกุล <span style="color: var(--color-error);">*</span></label>
                        <input type="text" 
                               class="form-input" 
                               id="name" 
                               name="name" 
                               placeholder="กรอกชื่อ-นามสกุล"
                               value="<?= sanitize($_POST['name'] ?? '') ?>"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="phone">เบอร์โทรศัพท์</label>
                        <input type="tel" 
                               class="form-input" 
                               id="phone" 
                               name="phone" 
                               placeholder="กรอกเบอร์โทรศัพท์"
                               value="<?= sanitize($_POST['phone'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="email">อีเมล</label>
                        <input type="email" 
                               class="form-input" 
                               id="email" 
                               name="email" 
                               placeholder="กรอกอีเมล"
                               value="<?= sanitize($_POST['email'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="password">รหัสผ่าน <span style="color: var(--color-error);">*</span></label>
                        <input type="password" 
                               class="form-input" 
                               id="password" 
                               name="password" 
                               placeholder="กรอกรหัสผ่าน (อย่างน้อย 5 ตัว)"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="confirm_password">ยืนยันรหัสผ่าน <span style="color: var(--color-error);">*</span></label>
                        <input type="password" 
                               class="form-input" 
                               id="confirm_password" 
                               name="confirm_password" 
                               placeholder="กรอกรหัสผ่านอีกครั้ง"
                               required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                        สมัครสมาชิก
                    </button>
                </form>
            </div>
            
            <div class="auth-footer">
                <p>มีบัญชีแล้ว? <a href="/mini_golden/login.php">เข้าสู่ระบบ</a></p>
            </div>
        </div>
    </div>
    
    <script src="assets/js/main.js"></script>
</body>
</html>
