<?php
/**
 * Debug: Check database users
 */
require_once __DIR__ . '/config/config.php';

echo "<h2>Database Check</h2>";

// Check users
echo "<h3>Users in database:</h3>";
$stmt = $pdo->query("SELECT id, username, password, name FROM users");
$users = $stmt->fetchAll();

if (empty($users)) {
    echo "<p style='color:red'>❌ ไม่พบ users ในฐานข้อมูล - กรุณา Import ไฟล์ database/golden_slice.sql ก่อน</p>";
} else {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Username</th><th>Password</th><th>Name</th></tr>";
    foreach ($users as $u) {
        echo "<tr><td>{$u['id']}</td><td>{$u['username']}</td><td>{$u['password']}</td><td>{$u['name']}</td></tr>";
    }
    echo "</table>";
}

// Check admins
echo "<h3>Admins in database:</h3>";
$stmt = $pdo->query("SELECT id, username, password, name FROM admins");
$admins = $stmt->fetchAll();

if (empty($admins)) {
    echo "<p style='color:red'>❌ ไม่พบ admins ในฐานข้อมูล</p>";
} else {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Username</th><th>Password</th><th>Name</th></tr>";
    foreach ($admins as $a) {
        echo "<tr><td>{$a['id']}</td><td>{$a['username']}</td><td>{$a['password']}</td><td>{$a['name']}</td></tr>";
    }
    echo "</table>";
}

// Test password verification
echo "<h3>Password Test:</h3>";
echo "<p>verifyUserPassword('12345', '12345') = " . (verifyUserPassword('12345', '12345') ? 'TRUE ✅' : 'FALSE ❌') . "</p>";

echo "<hr><p><a href='/mini_golden/login.php'>← กลับหน้า Login</a></p>";
