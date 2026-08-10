<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: /quanly_channuoi/index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $taiKhoan = mysqli_real_escape_string($conn, trim($_POST['taikhoan'] ?? ''));
    $matKhau = trim($_POST['matkhau'] ?? '');

    if (!empty($taiKhoan) && !empty($matKhau)) {
        $query = mysqli_query($conn, "SELECT * FROM nhanvien WHERE taikhoan = '$taiKhoan' AND trangthai = 1 LIMIT 1");
        if (mysqli_num_rows($query) > 0) {
            $user = mysqli_fetch_assoc($query);
            // Chuyển key của mảng user về chữ thường để đồng bộ
            $user = array_change_key_case($user, CASE_LOWER);

            // Kiểm tra mật khẩu (hỗ trợ cả mật khẩu không mã hóa và đã mã hóa)
            if ($matKhau === $user['matkhau'] || password_verify($matKhau, $user['matkhau'])) {
                $_SESSION['user_id'] = $user['manv'];
                $_SESSION['user_name'] = $user['tennv'];
                header("Location: /quanly_channuoi/index.php");
                exit;
            } else { $error = 'Mật khẩu không chính xác!'; }
        } else { $error = 'Tài khoản không tồn tại hoặc đã bị khóa!'; }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập - Quản lý Chăn nuôi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/quanly_channuoi/assets/css/style.css?v=<?= time() ?>" rel="stylesheet">
    <style>
        .password-container { position: relative; }
        .toggle-password { position: absolute; top: 50%; right: 15px; transform: translateY(-50%); cursor: pointer; width: 22px; transition: 0.2s; filter: brightness(0) invert(1); opacity: 0.7;}
        .toggle-password:hover { opacity: 1; }
        .password-container .form-control { padding-right: 45px; }
    </style>
</head>
<body class="login-body">
    <div class="card mx-auto login-card">
        <div class="login-card-content text-center">
            
            <div class="mb-4">
                <img src="/quanly_channuoi/assets/images/logo.png" alt="Logo" style="max-height: 60px; filter: brightness(0) invert(1); margin-bottom: 10px;">
                <h4 class="fw-bold" style="color: #03e9f4;">HỆ THỐNG QUẢN LÝ</h4>
                <p class="small fw-bold mb-0" style="color: #4cd137;">CHĂN NUÔI HEO</p>
            </div>
            
            <?php if($error): ?>
                <div class="alert alert-danger py-2 small fw-bold text-center">⚠️ <?= $error ?></div>
            <?php endif; ?>

            <form method="POST" class="text-start">
                <div class="mb-3">
                    <label class="form-label small" style="color: #d1d5db; font-weight: 600;">Tài khoản đăng nhập</label>
                    <input type="text" name="taikhoan" class="form-control" placeholder="Nhập tài khoản..." required autocomplete="off">
                </div>
                
                <div class="mb-4">
                    <label class="form-label small" style="color: #d1d5db; font-weight: 600;">Mật khẩu</label>
                    <div class="password-container">
                        <input type="password" id="matkhau-input" name="matkhau" class="form-control" placeholder="Nhập mật khẩu..." required>
                        <img src="/quanly_channuoi/assets/images/matkhonghien.png" alt="Toggle Password" class="toggle-password" id="toggle-icon">
                    </div>
                </div>
            
                <button type="submit" class="btn btn-primary w-100 fw-bold mb-3">ĐĂNG NHẬP HỆ THỐNG</button>
                <div class="text-center">
                    <a href="/quanly_channuoi/forgot.php" class="text-decoration-none small fw-bold" style="color: #4cd137;">Quên mật khẩu?</a>
                
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const matkhauInput = document.getElementById("matkhau-input");
            const toggleIcon = document.getElementById("toggle-icon");
            toggleIcon.addEventListener("click", function() {
                if (matkhauInput.type === "password") {
                    matkhauInput.type = "text";
                    toggleIcon.src = "/quanly_channuoi/assets/images/mathien.png";
                } else {
                    matkhauInput.type = "password";
                    toggleIcon.src = "/quanly_channuoi/assets/images/matkhonghien.png";
                }
            });
        });
    </script>
</body>
</html>