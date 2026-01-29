<?php
/**
 * Golden Slice - Orders API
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
    default:
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

function handleGet() {
    global $pdo;
    
    // Admin can see all orders, user sees own orders
    if (isAdminLoggedIn()) {
        $stmt = $pdo->query("
            SELECT o.*, u.name as user_name, u.username
            FROM orders o
            JOIN users u ON o.user_id = u.id
            ORDER BY o.created_at DESC
        ");
        $orders = $stmt->fetchAll();
    } elseif (isLoggedIn()) {
        $stmt = $pdo->prepare("
            SELECT * FROM orders 
            WHERE user_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([getCurrentUserId()]);
        $orders = $stmt->fetchAll();
    } else {
        jsonResponse(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ'], 401);
        return;
    }
    
    // Get order items for each order
    foreach ($orders as &$order) {
        $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt->execute([$order['id']]);
        $order['items'] = $stmt->fetchAll();
    }
    
    jsonResponse(['success' => true, 'orders' => $orders]);
}

function handlePost() {
    global $pdo;
    
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ'], 401);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $userId = getCurrentUserId();
    $addressId = intval($data['address_id'] ?? 0);
    $paymentMethod = sanitize($data['payment_method'] ?? '');
    $shippingMethod = sanitize($data['shipping_method'] ?? '');
    
    // Validate inputs
    if (!$addressId || !$paymentMethod || !$shippingMethod) {
        jsonResponse(['success' => false, 'message' => 'ข้อมูลไม่ครบถ้วน'], 400);
    }
    
    // Get user's cart
    $stmt = $pdo->prepare("
        SELECT c.product_id, c.quantity, p.name, p.price, p.stock
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$userId]);
    $cartItems = $stmt->fetchAll();
    
    if (empty($cartItems)) {
        jsonResponse(['success' => false, 'message' => 'ตะกร้าว่างเปล่า'], 400);
    }
    
    // Validate stock
    foreach ($cartItems as $item) {
        if ($item['quantity'] > $item['stock']) {
            jsonResponse([
                'success' => false, 
                'message' => "สินค้า {$item['name']} มีไม่เพียงพอ (เหลือ {$item['stock']} ชิ้น)"
            ], 400);
        }
    }
    
    // Get address
    $stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE id = ? AND user_id = ?");
    $stmt->execute([$addressId, $userId]);
    $address = $stmt->fetch();
    
    if (!$address) {
        jsonResponse(['success' => false, 'message' => 'ไม่พบที่อยู่'], 400);
    }
    
    // Calculate totals
    $totalAmount = array_reduce($cartItems, fn($sum, $item) => $sum + ($item['price'] * $item['quantity']), 0);
    $shippingCosts = ['standard' => 50, 'express' => 100, 'same_day' => 200];
    $shippingCost = $shippingCosts[$shippingMethod] ?? 50;
    $grandTotal = $totalAmount + $shippingCost;
    
    try {
        $pdo->beginTransaction();
        
        // Create order
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, total_amount, shipping_cost, grand_total, payment_method, shipping_method, shipping_address, recipient_name, recipient_phone, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([
            $userId, 
            $totalAmount, 
            $shippingCost, 
            $grandTotal, 
            $paymentMethod, 
            $shippingMethod, 
            $address['address'],
            $address['name'],
            $address['phone']
        ]);
        
        $orderId = $pdo->lastInsertId();
        
        // Create order items and deduct stock
        foreach ($cartItems as $item) {
            $subtotal = $item['price'] * $item['quantity'];
            
            $stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, quantity, price, subtotal)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$orderId, $item['product_id'], $item['name'], $item['quantity'], $item['price'], $subtotal]);
            
            // Deduct stock
            $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            $stmt->execute([$item['quantity'], $item['product_id']]);
        }
        
        // Clear cart
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        // Create payment record
        $stmt = $pdo->prepare("
            INSERT INTO payments (order_id, payment_method, amount, status)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$orderId, $paymentMethod, $grandTotal, $paymentMethod === 'cod' ? 'pending' : 'pending']);
        
        $pdo->commit();
        
        jsonResponse([
            'success' => true, 
            'message' => 'สั่งซื้อสำเร็จ',
            'order_id' => $orderId
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()], 500);
    }
}

function handlePut() {
    global $pdo;
    
    // Admin only
    if (!isAdminLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'ไม่มีสิทธิ์'], 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $orderId = intval($data['order_id'] ?? 0);
    $status = sanitize($data['status'] ?? '');
    
    $validStatuses = ['pending', 'confirmed', 'preparing', 'shipping', 'delivered', 'cancelled'];
    
    if (!$orderId || !in_array($status, $validStatuses)) {
        jsonResponse(['success' => false, 'message' => 'ข้อมูลไม่ถูกต้อง'], 400);
    }
    
    // If cancelling, restore stock
    if ($status === 'cancelled') {
        $stmt = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        
        if ($order && $order['status'] !== 'cancelled') {
            // Restore stock
            $stmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $stmt->execute([$orderId]);
            $items = $stmt->fetchAll();
            
            foreach ($items as $item) {
                $stmt = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $item['product_id']]);
            }
        }
    }
    
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    
    if ($stmt->execute([$status, $orderId])) {
        jsonResponse(['success' => true, 'message' => 'อัปเดตสถานะสำเร็จ']);
    } else {
        jsonResponse(['success' => false, 'message' => 'เกิดข้อผิดพลาด'], 500);
    }
}
