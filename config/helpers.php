<?php
/**
 * Golden Slice - Helper Functions
 */

/**
 * Sanitize input
 */
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if admin is logged in
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current admin ID
 */
function getCurrentAdminId() {
    return $_SESSION['admin_id'] ?? null;
}

/**
 * Redirect to URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Return JSON response
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

/**
 * Format price in Thai Baht
 */
function formatPrice($price) {
    return number_format($price, 2) . ' ฿';
}

/**
 * Get cart item count for current user
 */
function getCartCount($pdo) {
    if (!isLoggedIn()) return 0;
    
    $stmt = $pdo->prepare("SELECT SUM(quantity) as count FROM cart WHERE user_id = ?");
    $stmt->execute([getCurrentUserId()]);
    $result = $stmt->fetch();
    return $result['count'] ?? 0;
}

/**
 * Verify password (for both plain text demo and hashed)
 */
function verifyUserPassword($inputPassword, $storedPassword) {
    // First try plain text comparison for demo/testing
    if ($inputPassword === $storedPassword) {
        return true;
    }
    // Then try bcrypt hash verification
    if (strlen($storedPassword) >= 60 && strpos($storedPassword, '$2y$') === 0) {
        return password_verify($inputPassword, $storedPassword);
    }
    return false;
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Generate order number
 */
function generateOrderNumber() {
    return 'GS' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * Get order status label in Thai
 */
function getOrderStatusLabel($status) {
    $labels = [
        'pending' => 'รอยืนยัน',
        'confirmed' => 'ยืนยันแล้ว',
        'preparing' => 'กำลังเตรียม',
        'shipping' => 'กำลังจัดส่ง',
        'delivered' => 'จัดส่งแล้ว',
        'cancelled' => 'ยกเลิก'
    ];
    return $labels[$status] ?? $status;
}

/**
 * Get payment method label in Thai
 */
function getPaymentMethodLabel($method) {
    $methods = PAYMENT_METHODS;
    return $methods[$method] ?? $method;
}
