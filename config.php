<?php
// File: config.php
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', ''); // Mặc định XAMPP không có mật khẩu
define('DB_NAME', 'quanly_channuoi'); // Tên database 17 bảng của cậu

$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if (!$conn) {
    die("LỖI KẾT NỐI HỆ THỐNG: Không thể kết nối cơ sở dữ liệu. " . mysqli_connect_error());
}

// Set charset để hiển thị tiếng Việt có dấu chuẩn 100%
mysqli_set_charset($conn, "utf8mb4");
?>