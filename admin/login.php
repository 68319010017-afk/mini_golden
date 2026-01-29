<?php
/**
 * Golden Slice - Admin Login Page
 */
require_once __DIR__ . '/../config/config.php';

// Redirect if already logged in as admin
if (isAdminLoggedIn()) {
    redirect('/mini_golden/admin/');
}

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        
        // Check password (support both plain and hashed)
        $passwordMatch = ($admin && verifyUserPassword($password, $admin['password']));
        
        if ($admin && $passwordMatch) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_username'] = $admin['username'];
            redirect('/mini_golden/admin/');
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
    <title>เข้าสู่ระบบ Admin - Golden Slice</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/images/logo.png" type="image/png">
</head>
<body>
    <div class="auth-page" style="background: linear-gradient(135deg, var(--color-brown-700) 0%, var(--color-brown-900) 100%);">
        <div class="auth-card animate-fade-in">
            <div class="auth-header" style="background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);">
                <a href="/mini_golden/" class="logo">
                    <img src="../assets/images/logo.png" alt="Golden Slice">
                </a>
                <h1>Admin Portal</h1>
                <p>ระบบจัดการร้านค้า Golden Slice</p>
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
                
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label" for="username">ชื่อผู้ใช้ Admin</label>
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
                        เข้าสู่ระบบ Admin
                    </button>
                </form>
            </div>
            
            <div class="auth-footer">
                <p><a href="/mini_golden/">← กลับหน้าเว็บไซต์</a></p>
            </div>
        </div>
    </div>
</body>
</html>
