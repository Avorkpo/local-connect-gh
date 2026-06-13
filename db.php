<?php
// config/db.php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'localconnect');

define('PAYSTACK_PUBLIC_KEY', 'pk_test_ec5474368b689a47794e68bab1b31e1a9956c9df');
define('PAYSTACK_SECRET_KEY', 'sk_test_74c015081e3c9ddef676651b1c2ffe47b3a7faf2');
define('PAYSTACK_BASE_URL', 'https://api.paystack.co');

define('SITE_URL', 'http://localhost/localconnect');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50MB

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Session start (if not already started)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper: check advertiser login
function requireAdvertiserLogin() {
    if (!isset($_SESSION['advertiser_id'])) {
        header('Location: ' . SITE_URL . '/advertiser/login.php');
        exit;
    }
}

// Helper: check admin login
function requireAdminLogin() {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ' . SITE_URL . '/admin/login.php');
        exit;
    }
}

// Helper: sanitize input
function clean($conn, $str) {
    return $conn->real_escape_string(htmlspecialchars(strip_tags(trim($str))));
}

// Plan prices
function getPlanPrice($plan) {
    $prices = ['daily' => 10, 'weekly' => 50, 'monthly' => 150];
    return $prices[$plan] ?? 0;
}

// Plan duration in days
function getPlanDays($plan) {
    $days = ['daily' => 1, 'weekly' => 7, 'monthly' => 30];
    return $days[$plan] ?? 0;
}
?>