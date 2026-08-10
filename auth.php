<?php
// File: auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra xem đã có session ID nhân viên chưa
if (!isset($_SESSION['user_id'])) {
    // Chưa đăng nhập -> Ép quay xe về trang đăng nhập
    header("Location: /quanly_channuoi/login.php");
    exit;
}
?>