<?php
require_once __DIR__ . '/auth.php'; 
require_once __DIR__ . '/config.php';
$page_title = 'Trang chủ';
include __DIR__ . '/includes/header.php'; 
include __DIR__ . '/includes/navbar.php';
?>
<div class="d-flex align-items-center justify-content-center" style="height: 75vh; flex-direction: column; text-align: center;">
    <img src="/quanly_channuoi/assets/images/logo.png" alt="Logo" style="max-width: 200px; margin-bottom: 25px; opacity: 0.8;">
    <h2 class="fw-bold" style="color: #1f2937; font-size: 2.8rem;">
        QUẢN LÝ <span style="color: #27ae60;">CHĂN NUÔI HEO</span>
    </h2>
    <p style="color: #6b7280; font-size: 1.1rem; max-width: 600px; margin-top: 15px; line-height: 1.6;">
        Chào mừng bạn quay trở lại. Hãy sử dụng thanh điều hướng bên trái để thao tác nhập xuất vật tư, vào lứa đàn heo và theo dõi tài chính.
    </p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>