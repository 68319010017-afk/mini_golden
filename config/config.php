<?php
/**
 * Golden Slice - Configuration File
 * Database connection and application settings
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'golden_slice');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Settings
define('SITE_NAME', 'Golden Slice');
define('SITE_URL', 'http://localhost/mini_golden');
define('UPLOAD_PATH', __DIR__ . '/../assets/images/products/');

// Shipping Options
define('SHIPPING_OPTIONS', [
    'standard' => ['name' => 'จัดส่งมาตรฐาน (3-5 วัน)', 'cost' => 50],
    'express' => ['name' => 'จัดส่งด่วน (1-2 วัน)', 'cost' => 100],
    'same_day' => ['name' => 'จัดส่งวันเดียวกัน', 'cost' => 200]
]);

// Payment Methods
define('PAYMENT_METHODS', [
    'transfer' => 'โอนเงินผ่านธนาคาร',
    'promptpay' => 'พร้อมเพย์',
    'cod' => 'เก็บเงินปลายทาง (COD)'
]);

// Database Connection
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Include helpers
require_once __DIR__ . '/helpers.php';
