<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
$page_title = 'Quản lý Nhân viên';
$swal_title = ''; $swal_text = ''; $swal_icon = '';

if (isset($_POST['btn_add'])) {
    $tenNV = mysqli_real_escape_string($conn, trim($_POST['tennv']));
    $taiKhoan = mysqli_real_escape_string($conn, trim($_POST['taikhoan']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $matKhau = trim($_POST['matkhau']); $maCV = (int)$_POST['macv'];

    $check = mysqli_query($conn, "SELECT manv FROM nhanvien WHERE taikhoan = '$taiKhoan' OR email = '$email'");
    if (mysqli_num_rows($check) > 0) { $swal_title = 'Trùng lặp!'; $swal_text = 'Tài khoản hoặc Email đã tồn tại.'; $swal_icon = 'error'; }
    else {
        if (mysqli_query($conn, "INSERT INTO nhanvien (tennv, taikhoan, matkhau, email, trangthai, macv) VALUES ('$tenNV', '$taiKhoan', '$matKhau', '$email', 1, $maCV)")) {
            $swal_title = 'Thành công!'; $swal_text = 'Cấp tài khoản mới thành công.'; $swal_icon = 'success';
        } else { $swal_title = 'Lỗi!'; $swal_text = mysqli_error($conn); $swal_icon = 'error'; }
    }
}

if (isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $id_toggle = (int)$_GET['id']; $status = (int)$_GET['toggle_status']; $new_status = ($status === 1) ? 0 : 1;
    if ($id_toggle !== $_SESSION['user_id']) {
        mysqli_query($conn, "UPDATE nhanvien SET trangthai = $new_status WHERE manv = $id_toggle");
        header("Location: nhanvien.php"); exit;
    } else { $swal_title = 'Cảnh báo!'; $swal_text = 'Không thể tự khóa mình.'; $swal_icon = 'warning'; }
}

$chucvu_query = mysqli_query($conn, "SELECT macv, tencv FROM chucvu");
$nhanvien_query = mysqli_query($conn, "SELECT n.manv, n.tennv, n.taikhoan, n.email, n.trangthai, c.tencv FROM nhanvien n LEFT JOIN chucvu c ON n.macv = c.macv ORDER BY n.manv DESC");

include __DIR__ . '/../includes/header.php'; 
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0 text-dark"><i class="fas fa-users-cog text-success me-2"></i>DANH SÁCH NHÂN VIÊN & PHÂN QUYỀN</h4>
    <button class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#addNhanVienModal">+ CẤP TÀI KHOẢN MỚI</button>
</div>

<div class="card border-0">
    <div class="card-body p-0">
        <div class="table-responsive m-0">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th class="text-center" width="5%">ID</th>
                        <th width="20%">Họ và Tên</th>
                        <th width="15%">Chức vụ</th>
                        <th width="15%">Tài khoản</th>
                        <th width="20%">Email</th>
                        <th class="text-center" width="10%">Trạng thái</th>
                        <th class="text-center" width="15%">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($nhanvien_query && mysqli_num_rows($nhanvien_query) > 0): ?>
                        <?php while($nv = mysqli_fetch_assoc($nhanvien_query)): ?>
                            <tr>
                                <td class="text-center fw-bold text-secondary">#<?= $nv['manv'] ?></td>
                                <td class="fw-bold text-dark"><?= htmlspecialchars($nv['tennv']) ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($nv['tencv'] ?? 'Chưa xếp') ?></span></td>
                                <td class="fw-semibold text-primary"><?= htmlspecialchars($nv['taikhoan']) ?></td>
                                <td class="text-muted small"><?= htmlspecialchars($nv['email']) ?></td>
                                <td class="text-center">
                                    <?php if($nv['trangthai'] == 1): ?><span class="badge bg-success">Đang HĐ</span>
                                    <?php else: ?><span class="badge bg-danger">Bị Khóa</span><?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if($nv['manv'] != $_SESSION['user_id']): ?>
                                        <?php if($nv['trangthai'] == 1): ?><a href="?toggle_status=1&id=<?= $nv['manv'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Khóa tài khoản?');">Khóa</a>
                                        <?php else: ?><a href="?toggle_status=0&id=<?= $nv['manv'] ?>" class="btn btn-sm btn-outline-success">Mở khóa</a><?php endif; ?>
                                    <?php else: ?><span class="text-muted small italic">Tài khoản của bạn</span><?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addNhanVienModal" tabindex="-1"><div class="modal-dialog"><form method="POST" class="modal-content"><div class="modal-header"><h5 class="modal-title fw-bold text-success"><i class="fas fa-user-plus me-2"></i>CẤP TÀI KHOẢN NHÂN VIÊN</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label fw-semibold text-dark">Họ và Tên</label><input type="text" name="tennv" class="form-control" required></div><div class="row"><div class="col-md-6 mb-3"><label class="form-label fw-semibold text-dark">Tài khoản</label><input type="text" name="taikhoan" class="form-control" required></div><div class="col-md-6 mb-3"><label class="form-label fw-semibold text-dark">Mật khẩu</label><input type="text" name="matkhau" class="form-control" value="123456" required></div></div><div class="mb-3"><label class="form-label fw-semibold text-dark">Email</label><input type="email" name="email" class="form-control" required></div><div class="mb-3"><label class="form-label fw-semibold text-dark">Chức vụ</label><select name="macv" class="form-select" required><option value="">-- Chọn --</option><?php mysqli_data_seek($chucvu_query, 0); while($cv = mysqli_fetch_assoc($chucvu_query)): ?><option value="<?= $cv['macv'] ?>"><?= $cv['tencv'] ?></option><?php endwhile; ?></select></div></div><div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button><button type="submit" name="btn_add" class="btn btn-success">Tạo tài khoản</button></div></form></div></div>

<?php if (!empty($swal_title)): ?><script> document.addEventListener('DOMContentLoaded', function() { Swal.fire({ title: '<?= $swal_title ?>', text: '<?= $swal_text ?>', icon: '<?= $swal_icon ?>' }); }); </script><?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>