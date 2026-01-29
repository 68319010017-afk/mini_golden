<?php
/**
 * Golden Slice - Admin Logout
 */
require_once __DIR__ . '/../config/config.php';

unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);
unset($_SESSION['admin_username']);

redirect('/mini_golden/admin/login.php');
