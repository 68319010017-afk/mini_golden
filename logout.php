<?php
/**
 * Golden Slice - Logout
 * Simple session clear without loading config
 */

// Start session if not started
session_start();

// Unset all session values
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect immediately using PHP header (no output before this)
header('Location: /mini_golden/');
exit();
