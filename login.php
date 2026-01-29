<?php
/**
 * Golden Slice - User Login Page
 */
require_once __DIR__ . '/config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('/mini_golden/');
}

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && verifyUserPassword($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['username'] = $user['username'];
            redirect('/mini_golden/');
        } else {
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - Golden Slice</title>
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
                <h1>ยินดีต้อนรับกลับมา</h1>
                <p>เข้าสู่ระบบเพื่อสั่งซื้อเค้กอร่อยๆ</p>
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
                
                <form method="POST" id="loginForm">
                    <div class="form-group">
                        <label class="form-label" for="username">ชื่อผู้ใช้</label>
                        <input type="text" 
                               class="form-input" 
                               id="username" 
                               name="username" 
                               placeholder="กรอกชื่อผู้ใช้"
                               value="<?= sanitize($_POST['username'] ?? '') ?>"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="password">รหัสผ่าน</label>
                        <input type="password" 
                               class="form-input" 
                               id="password" 
                               name="password" 
                               placeholder="กรอกรหัสผ่าน"
                               required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                        เข้าสู่ระบบ
                    </button>
                </form>
            </div>
            
            <div class="auth-footer">
                <p>ยังไม่มีบัญชี? <a href="/mini_golden/register.php">สมัครสมาชิก</a></p>
                <p style="margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--color-cream-400);">
                    <a href="/mini_golden/admin/login.php" style="color: var(--text-muted); font-size: 14px;">🔒 เข้าสู่ระบบ Admin</a>
                </p>
            </div>
        </div>
    </div>
    
    <script src="assets/js/main.js"></script>
</body>
</html>
