<?php
/**
 * Golden Slice - Authentication API
 */
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        handleLogin();
        break;
    case 'register':
        handleRegister();
        break;
    case 'logout':
        handleLogout();
        break;
    case 'update':
        handleUpdate();
        break;
    case 'check':
        handleCheck();
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
}

function handleLogin() {
    global $pdo;
    
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        jsonResponse(['success' => false, 'message' => 'กรุณากรอกข้อมูลให้ครบ'], 400);
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && verifyUserPassword($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['username'] = $user['username'];
        
        jsonResponse([
            'success' => true,
            'message' => 'เข้าสู่ระบบสำเร็จ',
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'username' => $user['username']
            ]
        ]);
    } else {
        jsonResponse(['success' => false, 'message' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'], 401);
    }
}

function handleRegister() {
    global $pdo;
    
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    
    if (empty($username) || empty($password) || empty($name)) {
        jsonResponse(['success' => false, 'message' => 'กรุณากรอกข้อมูลที่จำเป็น'], 400);
    }
    
    if (strlen($password) < 5) {
        jsonResponse(['success' => false, 'message' => 'รหัสผ่านต้องมีอย่างน้อย 5 ตัวอักษร'], 400);
    }
    
    // Check existing username
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'ชื่อผู้ใช้นี้มีอยู่แล้ว'], 400);
    }
    
    $hashedPassword = hashPassword($password);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, name, phone, email) VALUES (?, ?, ?, ?, ?)");
    
    if ($stmt->execute([$username, $hashedPassword, $name, $phone, $email])) {
        jsonResponse(['success' => true, 'message' => 'สมัครสมาชิกสำเร็จ']);
    } else {
        jsonResponse(['success' => false, 'message' => 'เกิดข้อผิดพลาด'], 500);
    }
}

function handleLogout() {
    session_destroy();
    jsonResponse(['success' => true, 'message' => 'ออกจากระบบสำเร็จ']);
}

function handleUpdate() {
    global $pdo;
    
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ'], 401);
    }
    
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    
    if (empty($name)) {
        jsonResponse(['success' => false, 'message' => 'กรุณากรอกชื่อ'], 400);
    }
    
    $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, email = ? WHERE id = ?");
    
    if ($stmt->execute([$name, $phone, $email, getCurrentUserId()])) {
        $_SESSION['user_name'] = $name;
        jsonResponse(['success' => true, 'message' => 'อัปเดตข้อมูลสำเร็จ']);
    } else {
        jsonResponse(['success' => false, 'message' => 'เกิดข้อผิดพลาด'], 500);
    }
}

function handleCheck() {
    if (isLoggedIn()) {
        jsonResponse([
            'success' => true,
            'loggedIn' => true,
            'user' => [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'],
                'username' => $_SESSION['username']
            ]
        ]);
    } else {
        jsonResponse(['success' => true, 'loggedIn' => false]);
    }
}
