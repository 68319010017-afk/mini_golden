<?php
/**
 * Golden Slice - Addresses API
 */
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ'], 401);
}

$method = $_SERVER['REQUEST_METHOD'];
$userId = getCurrentUserId();

switch ($method) {
    case 'GET':
        handleGet($userId);
        break;
    case 'POST':
        handlePost($userId);
        break;
    case 'PUT':
        handlePut($userId);
        break;
    case 'DELETE':
        handleDelete($userId);
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

function handleGet($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
    $stmt->execute([$userId]);
    $addresses = $stmt->fetchAll();
    
    jsonResponse(['success' => true, 'addresses' => $addresses]);
}

function handlePost($userId) {
    global $pdo;
    
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $isDefault = isset($_POST['is_default']) ? 1 : 0;
    
    if (empty($name) || empty($phone) || empty($address)) {
        jsonResponse(['success' => false, 'message' => 'กรุณากรอกข้อมูลให้ครบ'], 400);
    }
    
    // If setting as default, unset all other defaults
    if ($isDefault) {
        $stmt = $pdo->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?");
        $stmt->execute([$userId]);
    }
    
    $stmt = $pdo->prepare("INSERT INTO user_addresses (user_id, name, phone, address, is_default) VALUES (?, ?, ?, ?, ?)");
    
    if ($stmt->execute([$userId, $name, $phone, $address, $isDefault])) {
        jsonResponse([
            'success' => true, 
            'message' => 'เพิ่มที่อยู่สำเร็จ',
            'address_id' => $pdo->lastInsertId()
        ]);
    } else {
        jsonResponse(['success' => false, 'message' => 'เกิดข้อผิดพลาด'], 500);
    }
}

function handlePut($userId) {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = intval($data['id'] ?? 0);
    $name = sanitize($data['name'] ?? '');
    $phone = sanitize($data['phone'] ?? '');
    $address = sanitize($data['address'] ?? '');
    $isDefault = isset($data['is_default']) ? 1 : 0;
    
    if (!$id || empty($name) || empty($phone) || empty($address)) {
        jsonResponse(['success' => false, 'message' => 'กรุณากรอกข้อมูลให้ครบ'], 400);
    }
    
    // Verify ownership
    $stmt = $pdo->prepare("SELECT id FROM user_addresses WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $userId]);
    if (!$stmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'ไม่พบที่อยู่'], 404);
    }
    
    // If setting as default, unset all other defaults
    if ($isDefault) {
        $stmt = $pdo->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?");
        $stmt->execute([$userId]);
    }
    
    $stmt = $pdo->prepare("UPDATE user_addresses SET name = ?, phone = ?, address = ?, is_default = ? WHERE id = ? AND user_id = ?");
    
    if ($stmt->execute([$name, $phone, $address, $isDefault, $id, $userId])) {
        jsonResponse(['success' => true, 'message' => 'อัปเดตที่อยู่สำเร็จ']);
    } else {
        jsonResponse(['success' => false, 'message' => 'เกิดข้อผิดพลาด'], 500);
    }
}

function handleDelete($userId) {
    global $pdo;
    
    $id = intval($_GET['id'] ?? 0);
    
    if (!$id) {
        jsonResponse(['success' => false, 'message' => 'ไม่ได้ระบุ ID'], 400);
    }
    
    $stmt = $pdo->prepare("DELETE FROM user_addresses WHERE id = ? AND user_id = ?");
    
    if ($stmt->execute([$id, $userId])) {
        jsonResponse(['success' => true, 'message' => 'ลบที่อยู่สำเร็จ']);
    } else {
        jsonResponse(['success' => false, 'message' => 'เกิดข้อผิดพลาด'], 500);
    }
}
