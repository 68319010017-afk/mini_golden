<?php
/**
 * Golden Slice - Products API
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
    
    $id = $_GET['id'] ?? null;
    
    if ($id) {
        // Get single product
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        
        if ($product) {
            jsonResponse(['success' => true, 'product' => $product]);
        } else {
            jsonResponse(['success' => false, 'message' => 'ไม่พบสินค้า'], 404);
        }
    } else {
        // Get all products
        $stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
        $products = $stmt->fetchAll();
        jsonResponse(['success' => true, 'products' => $products]);
    }
}

function handlePost() {
    global $pdo;
    
    // Admin only
    if (!isAdminLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'ไม่มีสิทธิ์'], 403);
    }
    
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $image = sanitize($_POST['image'] ?? 'default.jpg');
    
    if (empty($name) || $price <= 0) {
        jsonResponse(['success' => false, 'message' => 'ข้อมูลไม่ครบถ้วน'], 400);
    }
    
    $stmt = $pdo->prepare("INSERT INTO products (name, description, price, image, stock) VALUES (?, ?, ?, ?, ?)");
    
    if ($stmt->execute([$name, $description, $price, $image, $stock])) {
        jsonResponse([
            'success' => true, 
            'message' => 'เพิ่มสินค้าสำเร็จ',
            'product_id' => $pdo->lastInsertId()
        ]);
    } else {
        jsonResponse(['success' => false, 'message' => 'เกิดข้อผิดพลาด'], 500);
    }
}

function handlePut() {
    global $pdo;
    
    // Admin only
    if (!isAdminLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'ไม่มีสิทธิ์'], 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = $data['id'] ?? 0;
    $name = sanitize($data['name'] ?? '');
    $description = sanitize($data['description'] ?? '');
    $price = floatval($data['price'] ?? 0);
    $stock = intval($data['stock'] ?? 0);
    $image = sanitize($data['image'] ?? '');
    
    if (!$id || empty($name) || $price <= 0) {
        jsonResponse(['success' => false, 'message' => 'ข้อมูลไม่ครบถ้วน'], 400);
    }
    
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
        jsonResponse(['success' => true, 'message' => 'อัปเดตสินค้าสำเร็จ']);
    } else {
        jsonResponse(['success' => false, 'message' => 'เกิดข้อผิดพลาด'], 500);
    }
}

function handleDelete() {
    global $pdo;
    
    // Admin only
    if (!isAdminLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'ไม่มีสิทธิ์'], 403);
    }
    
    $id = $_GET['id'] ?? 0;
    
    if (!$id) {
        jsonResponse(['success' => false, 'message' => 'ไม่ได้ระบุ ID'], 400);
    }
    
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    
    if ($stmt->execute([$id])) {
        jsonResponse(['success' => true, 'message' => 'ลบสินค้าสำเร็จ']);
    } else {
        jsonResponse(['success' => false, 'message' => 'เกิดข้อผิดพลาด'], 500);
    }
}
