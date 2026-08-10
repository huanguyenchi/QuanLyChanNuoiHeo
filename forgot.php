<?php
// File: forgot.php
require_once __DIR__ . '/config.php';
$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $taiKhoan = mysqli_real_escape_string($conn, trim($_POST['taikhoan']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));

    // Kiểm tra xem Tài khoản và Email có khớp trong database không
    $check = mysqli_query($conn, "SELECT manv FROM nhanvien WHERE taikhoan = '$taiKhoan' AND email = '$email'");
    
    if (mysqli_num_rows($check) > 0) {
        // Trùng khớp -> Reset pass về 123456
        mysqli_query($conn, "UPDATE nhanvien SET matkhau = '123456' WHERE taikhoan = '$taiKhoan'");
        $msg = "Thành công! Mật khẩu đã được đưa về mặc định: <b>123456</b>";
        $msgType = "alert-success";
    } else {
        $msg = "Sai thông tin! Tài khoản hoặc Email không đúng.";
        $msgType = "alert-danger";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Khôi phục mật khẩu - Quản lý Chăn nuôi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/quanly_channuoi/assets/css/style.css?v=<?= time() ?>" rel="stylesheet">
</head>
<body class="login-body">
    <div class="card mx-auto login-card">
        <div class="login-card-content text-center">
            
            <div class="mb-4">
                <img src="/quanly_channuoi/assets/images/logo.png" alt="Logo" style="max-height: 60px; filter: brightness(0) invert(1); margin-bottom: 10px;">
                <h4 class="fw-bold" style="color: #03e9f4;">KHÔI PHỤC MẬT KHẨU</h4>
                <p class="small fw-bold mb-0" style="color: #4cd137;">HỆ THỐNG QUẢN LÝ CHĂN NUÔI</p>
            </div>
            
            <?php if($msg): ?>
                <div class="alert <?= $msgType ?> py-2 small fw-bold text-center"><?= $msg ?></div>
            <?php endif; ?>

            <form method="POST" class="text-start">
                <div class="mb-3">
                    <label class="form-label small" style="color: #e2e8f0; font-weight: 600;">Tài khoản đăng nhập</label>
                    <input type="text" name="taikhoan" class="form-control" placeholder="Nhập tài khoản..." required autocomplete="off">
                </div>
                
                <div class="mb-4">
                    <label class="form-label small" style="color: #e2e8f0; font-weight: 600;">Email đã đăng ký</label>
                    <input type="email" name="email" class="form-control" placeholder="Nhập email..." required autocomplete="off">
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold mb-3">XÁC MINH & ĐẶT LẠI</button>
                <div class="text-center">
                    <a href="/quanly_channuoi/login.php" class="text-decoration-none small fw-bold" style="color: #4cd137; transition: 0.3s;">⬅ Quay lại đăng nhập</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>