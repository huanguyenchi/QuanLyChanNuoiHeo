<?php
// File: register.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config.php';

// Đã đăng nhập thì cho vô thẳng trang chủ
if (isset($_SESSION['user_id'])) {
    header("Location: /quanly_channuoi/index.php");
    exit;
}

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenNV = mysqli_real_escape_string($conn, trim($_POST['tennv']));
    $taiKhoan = mysqli_real_escape_string($conn, trim($_POST['taikhoan']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $matKhau = trim($_POST['matkhau']);
    $nhapLaiMatKhau = trim($_POST['nhaplaimatkhau']);

    // 1. Kiểm tra mật khẩu nhập lại có khớp không
    if ($matKhau !== $nhapLaiMatKhau) {
        $msg = "Mật khẩu xác nhận không khớp!";
        $msgType = "alert-danger";
    } else {
        // 2. Kiểm tra xem Tài khoản hoặc Email đã có ai xài chưa
        $checkQuery = mysqli_query($conn, "SELECT * FROM nhanvien WHERE taikhoan = '$taiKhoan' OR email = '$email'");
        
        if (mysqli_num_rows($checkQuery) > 0) {
            $msg = "Tài khoản hoặc Email này đã tồn tại trong hệ thống!";
            $msgType = "alert-danger";
        } else {
            // 3. Tiến hành thêm mới vào database
            // Giả định macv = 2 (tương ứng chức vụ Nhân viên bình thường), trangthai = 1 (hoạt động)
            $insertQuery = "INSERT INTO nhanvien (tennv, taikhoan, matkhau, email, trangthai, macv) 
                            VALUES ('$tenNV', '$taiKhoan', '$matKhau', '$email', 1, 2)";
            
            if (mysqli_query($conn, $insertQuery)) {
                $msg = "Đăng ký thành công! Bạn có thể đăng nhập ngay.";
                $msgType = "alert-success";
            } else {
                $msg = "Có lỗi xảy ra: " . mysqli_error($conn);
                $msgType = "alert-danger";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng ký tài khoản - Quản lý Chăn nuôi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/quanly_channuoi/assets/css/style.css?v=<?= time() ?>" rel="stylesheet">
    <style>
        .password-container { position: relative; }
        .toggle-password {
            position: absolute; top: 50%; right: 15px; transform: translateY(-50%);
            cursor: pointer; width: 22px; height: 22px; opacity: 0.6; transition: 0.2s;
            filter: brightness(0) invert(1);
        }
        .toggle-password:hover { opacity: 1; }
        .password-container .form-control { padding-right: 45px; }
        
        /* Chỉnh form đăng ký rộng hơn một chút cho đẹp vì nó có 2 cột (Tài khoản & Email) */
        .register-card {
            width: 500px !important; 
        }
    </style>
</head>
<body class="login-body">
    <div class="card mx-auto login-card register-card">
        <div class="login-card-content text-center">
            
            <div class="mb-4">
                <img src="/quanly_channuoi/assets/images/logo.png" alt="Logo" style="max-height: 50px; filter: brightness(0) invert(1); margin-bottom: 10px;">
                <h4 class="fw-bold" style="color: #03e9f4;">ĐĂNG KÝ TÀI KHOẢN</h4>
                <p class="small fw-bold mb-0" style="color: #4cd137;">HỆ THỐNG QUẢN LÝ CHĂN NUÔI</p>
            </div>
            
            <?php if($msg): ?>
                <div class="alert <?= $msgType ?> py-2 small fw-bold text-center">
                    <?= $msgType === 'alert-success' ? '✅' : '⚠️' ?> <?= $msg ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="text-start">
                <div class="mb-3">
                    <label class="form-label small" style="color: #e2e8f0; font-weight: 600;">Họ và tên nhân viên</label>
                    <input type="text" name="tennv" class="form-control" placeholder="Nhập họ tên đầy đủ..." required autocomplete="off">
                </div>
                
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label small" style="color: #e2e8f0; font-weight: 600;">Tài khoản</label>
                        <input type="text" name="taikhoan" class="form-control" placeholder="Tên đăng nhập..." required autocomplete="off">
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label small" style="color: #e2e8f0; font-weight: 600;">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="Nhập email..." required autocomplete="off">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small" style="color: #e2e8f0; font-weight: 600;">Mật khẩu</label>
                    <div class="password-container">
                        <input type="password" id="matkhau-input" name="matkhau" class="form-control" placeholder="Nhập mật khẩu..." required>
                        <img src="/quanly_channuoi/assets/images/matkhonghien.png" alt="Toggle Password" class="toggle-password" onclick="togglePass('matkhau-input', this)">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small" style="color: #e2e8f0; font-weight: 600;">Xác nhận mật khẩu</label>
                    <div class="password-container">
                        <input type="password" id="nhaplaimatkhau-input" name="nhaplaimatkhau" class="form-control" placeholder="Nhập lại mật khẩu..." required>
                        <img src="/quanly_channuoi/assets/images/matkhonghien.png" alt="Toggle Password" class="toggle-password" onclick="togglePass('nhaplaimatkhau-input', this)">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold mb-3">TẠO TÀI KHOẢN NGAY</button>
                <div class="text-center">
                    <a href="/quanly_channuoi/login.php" class="text-decoration-none small fw-bold" style="color: #4cd137;">⬅ Đã có tài khoản? Đăng nhập</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Hàm tái sử dụng để ẩn/hiện mật khẩu cho cả 2 ô
        function togglePass(inputId, iconElement) {
            const input = document.getElementById(inputId);
            if (input.type === "password") {
                input.type = "text";
                iconElement.src = "/quanly_channuoi/assets/images/mathien.png";
            } else {
                input.type = "password";
                iconElement.src = "/quanly_channuoi/assets/images/matkhonghien.png";
            }
        }
    </script>
</body>
</html>