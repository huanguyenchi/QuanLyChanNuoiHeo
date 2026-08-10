<?php $current_page = basename($_SERVER['PHP_SELF']); ?>
<div class="sidebar" id="sidebar">
    <div class="sidebar-logo-container">
        <a href="/quanly_channuoi/index.php" class="sidebar-logo"><img src="/quanly_channuoi/assets/images/logo.png" alt="Logo"></a>
        <button class="hamburger-btn" id="toggle-btn"><span></span><span></span><span></span></button>
    </div>
    <ul class="sidebar-menu">
        <li><a href="/quanly_channuoi/modules/nhanvien.php" class="<?= ($current_page == 'nhanvien.php') ? 'active' : '' ?>"><img src="/quanly_channuoi/assets/images/nhanvien.png" alt="Nhân viên"> <span class="menu-text">Nhân viên</span></a></li>
        <li><a href="/quanly_channuoi/modules/chuongnuoi.php" class="<?= ($current_page == 'chuongnuoi.php') ? 'active' : '' ?>"><img src="/quanly_channuoi/assets/images/quanlychuongdotnuoi.png" alt="Chuồng"> <span class="menu-text">Chuồng nuôi</span></a></li>
        <li><a href="/quanly_channuoi/modules/dotnuoi.php" class="<?= ($current_page == 'dotnuoi.php' || $current_page == 'heo.php') ? 'active' : '' ?>"><img src="/quanly_channuoi/assets/images/quanlyheo.png" alt="Đợt nuôi và đàn heo"> <span class="menu-text">Đợt nuôi &amp; Đàn heo</span></a></li>
        <li><a href="/quanly_channuoi/modules/vattu.php" class="<?= ($current_page == 'vattu.php') ? 'active' : '' ?>"><img src="/quanly_channuoi/assets/images/vattu.png" alt="Vật tư"> <span class="menu-text">Danh mục Vật tư</span></a></li>
        <li><a href="/quanly_channuoi/modules/nhapvattu.php" class="<?= ($current_page == 'nhapvattu.php') ? 'active' : '' ?>"><img src="/quanly_channuoi/assets/images/nhapvattu.png" alt="Nhập kho vật tư"> <span class="menu-text">Nhập kho Vật tư</span></a></li>
        <li><a href="/quanly_channuoi/modules/sudungvattu.php" class="<?= ($current_page == 'sudungvattu.php') ? 'active' : '' ?>"><img src="/quanly_channuoi/assets/images/sudungvattu.png" alt="Sử dụng"> <span class="menu-text">Xuất Cám/Thuốc</span></a></li>
        <li><a href="/quanly_channuoi/modules/xuatban.php" class="<?= ($current_page == 'xuatban.php') ? 'active' : '' ?>"><img src="/quanly_channuoi/assets/images/xuatbanheo.png" alt="Xuất bán"> <span class="menu-text">Xuất Bán Heo</span></a></li>
        <li><a href="/quanly_channuoi/modules/baocao.php" class="<?= ($current_page == 'baocao.php') ? 'active' : '' ?>"><img src="/quanly_channuoi/assets/images/baocaothongke.png" alt="Báo cáo"> <span class="menu-text">Báo cáo / Thống kê</span></a></li>
    </ul>
</div>
<div class="main-wrapper" id="main-wrapper">
    <div class="topbar">
        <div class="fw-bold" style="color: #27ae60; font-size: 1.2rem; letter-spacing: 1px;">HỆ THỐNG QUẢN LÝ CHĂN NUÔI</div>
        <div class="d-flex align-items-center">
            <span style="color: #2c3e50; font-weight: 500;">Xin chào, <span style="color: #27ae60; font-weight: 700;"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?></span></span>
            <a href="/quanly_channuoi/logout.php" class="logout-btn">Đăng xuất</a>
        </div>
    </div>
    <div class="content-area">
