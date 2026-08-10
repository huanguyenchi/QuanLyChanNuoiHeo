<?php
// File: logout.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Xóa toàn bộ dữ liệu phiên làm việc
session_unset();
session_destroy();

// Điều hướng về trang đăng nhập
header("Location: /quanly_channuoi/login.php");
exit;
?>