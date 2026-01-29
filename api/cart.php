<?php
/**
 * Golden Slice - Cart API
 */
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGet();
        break;
    case 'POST':
        handlePost();
        break;
    case 'PUT':
        handlePut();
        break;
    case 'DELETE':
        handleDelete();
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

function handleGet() {
    global $pdo;
    
    if (!isLoggedIn()) {
        jsonResponse(['success' => true, 'items' => [], 'count' => 0]);
        return;
    }
    
    $userId = getCurrentUserId();
    
    $stmt = $pdo->prepare("
        SELECT c.product_id, c.quantity, p.name, p.price, p.image, p.stock
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$userId]);
    $items = $stmt->fetchAll();
    
    $count = array_reduce($items, fn($sum, $item) => $sum + $item['quantity'], 0);
    
    jsonResponse(['success' => true, 'items' => $items, 'count' => $count]);
}

function handlePost() {
    global $pdo;
    
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ'], 401);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $productId = intval($data['product_id'] ?? 0);
    $quantity = intval($data['quantity'] ?? 1);
    $userId = getCurrentUserId();
    
    if (!$productId || $quantity < 1) {
        jsonResponse(['success' => false, 'message' => 'ข้อมูลไม่ถูกต้อง'], 400);
    }
    
    // Check product stock
    $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    
    if (!$product) {
        jsonResponse(['success' => false, 'message' => 'ไม่พบสินค้า'], 404);
    }
    
    // Check existing cart item
    $stmt = $pdo->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    $existing = $stmt->fetch();
    
    $newQuantity = $existing ? $existing['quantity'] + $quantity : $quantity;
    
    if ($newQuantity > $product['stock']) {
        jsonResponse(['success' => false, 'message' => 'สินค้าในสต็อกไม่เพียงพอ'], 400);
    }
    
    if ($existing) {
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$newQuantity, $userId, $productId]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $productId, $quantity]);
    }
    
    jsonResponse(['success' => true, 'message' => 'เพิ่มสินค้าลงตะกร้าแล้ว']);
}

function handlePut() {
    global $pdo;
    
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ'], 401);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $productId = intval($data['product_id'] ?? 0);
    $quantity = intval($data['quantity'] ?? 0);
    $userId = getCurrentUserId();
    
    if (!$productId) {
        jsonResponse(['success' => false, 'message' => 'ข้อมูลไม่ถูกต้อง'], 400);
    }
    
    if ($quantity <= 0) {
        // Remove item
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        jsonResponse(['success' => true, 'message' => 'ลบสินค้าออกจากตะกร้าแล้ว']);
        return;
    }
    
    // Check stock
    $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    
    if ($quantity > $product['stock']) {
        jsonResponse(['success' => false, 'message' => 'สินค้าในสต็อกไม่เพียงพอ'], 400);
    }
    
    $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$quantity, $userId, $productId]);
    
    jsonResponse(['success' => true, 'message' => 'อัปเดตจำนวนสินค้าแล้ว']);
}

function handleDelete() {
    global $pdo;
    
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ'], 401);
    }
    
    $productId = intval($_GET['product_id'] ?? 0);
    $userId = getCurrentUserId();
    
    if ($productId) {
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
    } else {
        // Clear entire cart
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$userId]);
    }
    
    jsonResponse(['success' => true, 'message' => 'ลบสินค้าออกจากตะกร้าแล้ว']);
}
