<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/pagination.php';
require_once __DIR__ . '/../includes/activity_log.php';

$page_title = 'Quản lý Chuồng nuôi';
$swal_title = ''; $swal_text = ''; $swal_icon = '';

// 1. XỬ LÝ THÊM (Đã đổi SQL sang chữ thường)
if (isset($_POST['btn_add'])) {
    $khuVuc = trim($_POST['khuvuc'] ?? '');
    $sucChua = (int)$_POST['succhua'];
    $trangThai = 'Trống'; 
    if ($sucChua <= 0) { $swal_title = 'Lỗi!'; $swal_text = 'Sức chứa > 0.'; $swal_icon = 'error'; }
    else {
        $stmt = mysqli_prepare($conn, "SELECT machuong FROM chuongnuoi WHERE khuvuc = ?");
        mysqli_stmt_bind_param($stmt, "s", $khuVuc);
        mysqli_stmt_execute($stmt);
        $check_result = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($check_result) > 0) { $swal_title = 'Trùng lặp!'; $swal_text = "Khu vực '$khuVuc' đã tồn tại."; $swal_icon = 'warning'; }
        else {
            $stmt_insert = mysqli_prepare($conn, "INSERT INTO chuongnuoi (khuvuc, succhua, trangthai) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt_insert, "sis", $khuVuc, $sucChua, $trangThai);
            if (mysqli_stmt_execute($stmt_insert)) {
                $swal_title = 'Thông báo'; $swal_text = 'Đã tạo chuồng nuôi thành công.'; $swal_icon = 'success';
            } else { $swal_title = 'Lỗi!'; $swal_text = mysqli_error($conn); $swal_icon = 'error'; }
        }
    }
}

// 2. XỬ LÝ CẬP NHẬT
if (isset($_POST['btn_edit'])) {
    $maChuong = (int)$_POST['machuong'];
    $khuVuc = trim($_POST['khuvuc'] ?? '');
    $sucChua = (int)$_POST['succhua'];
    $trangThai = trim($_POST['trangthai']);
    $can_update = true;

    // Chuồng đang nuôi được khóa hoàn toàn để tránh làm sai dữ liệu của đợt nuôi.
    $stmt_current = mysqli_prepare($conn, "SELECT trangthai FROM chuongnuoi WHERE machuong = ?");
    mysqli_stmt_bind_param($stmt_current, "i", $maChuong);
    mysqli_stmt_execute($stmt_current);
    $current_result = mysqli_stmt_get_result($stmt_current);
    $current_chuong = $current_result ? mysqli_fetch_assoc($current_result) : null;
    $current_status = (string)($current_chuong['trangthai'] ?? '');
    if ($current_status === 'Đang nuôi') {
        $swal_title = 'Chuồng đang được khóa!';
        $swal_text = 'Chuồng đang nuôi không thể chỉnh sửa.';
        $swal_icon = 'warning';
        $can_update = false;
    }

    if ($sucChua <= 0) { $swal_title = 'Lỗi!'; $swal_text = 'Sức chứa > 0.'; $swal_icon = 'error'; $can_update = false; }
    else {
        $stmt = mysqli_prepare($conn, "SELECT machuong FROM chuongnuoi WHERE khuvuc = ? AND machuong != ?");
        mysqli_stmt_bind_param($stmt, "si", $khuVuc, $maChuong);
        mysqli_stmt_execute($stmt);
        $check_result = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($check_result) > 0) { $swal_title = 'Trùng lặp!'; $swal_text = "'$khuVuc' bị trùng."; $swal_icon = 'warning'; $can_update = false; }
    }

    if ($can_update && ($trangThai === 'Trống' || $trangThai === 'Đang sửa chữa')) {
        // Chỉ chặn khi còn một đợt đang nuôi, không chặn dữ liệu lịch sử đã xuất bán.
        $stmt_active_dot = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM dotnuoi WHERE machuong = ? AND trangthai = 'Đang nuôi'");
        mysqli_stmt_bind_param($stmt_active_dot, "i", $maChuong);
        mysqli_stmt_execute($stmt_active_dot);
        $active_result = mysqli_stmt_get_result($stmt_active_dot);
        $active_dot = $active_result ? (int)(mysqli_fetch_assoc($active_result)['total'] ?? 0) : 0;
        if ($active_dot > 0) { $swal_title = 'Lỗi!'; $swal_text = 'Chuồng còn đợt đang nuôi, không thể đổi trạng thái.'; $swal_icon = 'error'; $can_update = false; }
    }

    if ($can_update) {
        $stmt_update = mysqli_prepare($conn, "UPDATE chuongnuoi SET khuvuc = ?, succhua = ?, trangthai = ? WHERE machuong = ?");
        mysqli_stmt_bind_param($stmt_update, "sisi", $khuVuc, $sucChua, $trangThai, $maChuong);
        if (mysqli_stmt_execute($stmt_update)) {
            $swal_title = 'Thông báo'; $swal_text = 'Đã sửa chuồng nuôi thành công.'; $swal_icon = 'success';
        } else { $swal_title = 'Lỗi!'; $swal_text = mysqli_error($conn); $swal_icon = 'error'; }
    }
}

// 3. XỬ LÝ XÓA
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id_xoa = (int)$_GET['id'];
    $stmt_status = mysqli_prepare($conn, "SELECT khuvuc, trangthai FROM chuongnuoi WHERE machuong = ?");
    mysqli_stmt_bind_param($stmt_status, "i", $id_xoa);
    mysqli_stmt_execute($stmt_status);
    $status_result = mysqli_stmt_get_result($stmt_status);

    if($status_result && mysqli_num_rows($status_result) > 0) {
        $check_status = array_change_key_case(mysqli_fetch_assoc($status_result), CASE_LOWER);
        $currentStatus = $check_status['trangthai'];
        $tenChuongXoa = $check_status['khuvuc'] ?? ('Chuồng #' . $id_xoa);

        $stmt_active_dot = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM dotnuoi WHERE machuong = ? AND trangthai = 'Đang nuôi'");
        mysqli_stmt_bind_param($stmt_active_dot, "i", $id_xoa);
        mysqli_stmt_execute($stmt_active_dot);
        $active_dot = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_active_dot))['total'] ?? 0);

        if ($currentStatus === 'Đang nuôi' || $active_dot > 0) { $swal_title = 'Lỗi!'; $swal_text = "Chuồng còn đợt đang nuôi nên không thể xóa."; $swal_icon = 'error'; }
        else {
            // Lịch sử đợt nuôi được giữ lại; khóa ngoại sẽ bỏ liên kết chuồng cũ.
            $stmt_delete = mysqli_prepare($conn, "DELETE FROM chuongnuoi WHERE machuong = ?");
            mysqli_stmt_bind_param($stmt_delete, "i", $id_xoa);
            if (mysqli_stmt_execute($stmt_delete)) { writeActivityLog($conn, "Xóa chuồng: $tenChuongXoa"); $swal_title = 'Thông báo'; $swal_text = 'Đã xóa chuồng nuôi thành công.'; $swal_icon = 'success'; }
            else { $swal_title = 'Lỗi!'; $swal_text = mysqli_error($conn); $swal_icon = 'error'; }
        }
    }
}

// Lấy danh sách chuồng bằng Prepared Statement để đảm bảo an toàn và nhất quán
$total_chuong = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM chuongnuoi"))['total'] ?? 0);
$pagination = paginationData($total_chuong);
$chuong_query_stmt = mysqli_prepare(
    $conn,
    "SELECT MACHUONG AS machuong, KHUVUC AS khuvuc, SUCCHUA AS succhua, TRANGTHAI AS trangthai
      FROM chuongnuoi
      ORDER BY MACHUONG DESC LIMIT ? OFFSET ?"
);
$chuong_data = [];
$query_error = '';
if ($chuong_query_stmt) {
    mysqli_stmt_bind_param($chuong_query_stmt, "ii", $pagination['perPage'], $pagination['offset']);
    mysqli_stmt_execute($chuong_query_stmt);
    $chuong_query_result = mysqli_stmt_get_result($chuong_query_stmt);
    if ($chuong_query_result) {
        $chuong_data = mysqli_fetch_all($chuong_query_result, MYSQLI_ASSOC);
    } else { $query_error = "Lỗi khi lấy dữ liệu chuồng: " . mysqli_error($conn); }
} else { $query_error = "Lỗi khi chuẩn bị câu lệnh: " . mysqli_error($conn); }

include __DIR__ . '/../includes/header.php'; 
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0 text-dark"><i class="fas fa-layer-group text-primary me-2"></i>QUẢN LÝ Ô CHUỒNG TRANG TRẠI</h4>
    <button class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#addChuongModal"><i class="fas fa-plus-circle me-1"></i> THÊM CHUỒNG MỚI</button>
</div>

<?php if (!empty($swal_text)): ?>
    <?php
        $alertClass = 'alert-info';
        if ($swal_icon === 'success') $alertClass = 'alert-success';
        elseif ($swal_icon === 'error') $alertClass = 'alert-danger';
        elseif ($swal_icon === 'warning') $alertClass = 'alert-warning';
    ?>
    <div class="alert <?= $alertClass ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($swal_text) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
    </div>
<?php endif; ?>

<div class="card border-0">
    <div class="card-body p-0">
        <div class="table-responsive m-0">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th width="40%"><i class="fas fa-home me-1"></i>Tên Ô Chuồng</th>
                        <th class="text-center" width="20%"><i class="fas fa-expand-arrows-alt me-1"></i>Sức Chứa</th>
                        <th class="text-center" width="20%"><i class="fas fa-info-circle me-1"></i>Trạng Thái</th>
                        <th class="text-center" width="20%"><i class="fas fa-cogs me-1"></i>Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($chuong_data)): ?>
                        <?php foreach($chuong_data as $row): 
                            // Chuyển key về chữ thường để đảm bảo luôn đúng
                            $row = array_change_key_case($row, CASE_LOWER);
                            $ma_chuong = (string)($row['machuong'] ?? '');
                            $khu_vuc = (string)($row['khuvuc'] ?? '');
                            $suc_chua = (string)($row['succhua'] ?? '');
                            $trang_thai = (string)($row['trangthai'] ?? '');
                        ?>
                            <tr>
                                <td class="chuong-name"><?= htmlspecialchars($khu_vuc !== '' ? $khu_vuc : 'Chưa đặt tên khu vực') ?></td>
                                <td class="text-center fw-bold text-primary"><?= htmlspecialchars($suc_chua) ?></td>
                                <td class="text-center">
                                    <?php if($trang_thai === 'Trống'): ?><span class="badge bg-secondary"><i class="fas fa-door-open me-1"></i>Trống</span>
                                    <?php elseif($trang_thai === 'Đang nuôi'): ?><span class="badge bg-success"><i class="fas fa-piggy-bank me-1"></i>Đang nuôi</span>
                                    <?php elseif($trang_thai === 'Đang sửa chữa'): ?><span class="badge bg-warning text-dark"><i class="fas fa-tools me-1"></i>Đang sửa</span>
                                    <?php else: ?><span class="badge bg-dark"><?= htmlspecialchars($trang_thai) ?></span><?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($trang_thai === 'Đang nuôi'): ?>
                                        <button class="btn btn-sm btn-outline-secondary me-1" type="button" disabled title="Chuồng đang nuôi nên không thể chỉnh sửa"><i class="fas fa-lock"></i> Đã khóa</button>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editChuongModal" data-id="<?= $ma_chuong ?>" data-name="<?= htmlspecialchars($khu_vuc) ?>" data-capacity="<?= $suc_chua ?>" data-status="<?= htmlspecialchars($trang_thai) ?>"><i class="fas fa-edit"></i> Sửa</button>
                                    <?php endif; ?>
                                    <a href="#" data-delete-url="?delete=1&id=<?= $ma_chuong ?>" class="btn btn-sm btn-outline-danger btn-delete"><i class="fas fa-trash-alt"></i> Xóa</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php elseif ($query_error): ?>
                        <tr><td colspan="4" class="text-center py-5 text-danger fw-bold"><i class="fas fa-exclamation-triangle fa-3x mb-3 d-block"></i><?= htmlspecialchars($query_error) ?></td></tr>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center py-5 text-muted"><i class="fas fa-box-open fa-3x mb-3 d-block opacity-50"></i>Chưa có dữ liệu.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php paginationLinks($pagination); ?>

<div class="modal fade" id="addChuongModal" tabindex="-1"><div class="modal-dialog"><form method="POST" class="modal-content"><div class="modal-header"><h5 class="modal-title fw-bold text-success"><i class="fas fa-plus-circle me-2"></i>KHỞI TẠO Ô CHUỒNG</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label fw-semibold text-dark">Khu vực / Ô chuồng</label><input type="text" name="khuvuc" class="form-control" placeholder="Ví dụ: Khu A - Ô số 01" required></div><div class="mb-3"><label class="form-label fw-semibold text-dark">Sức chứa tối đa (Con)</label><input type="number" name="succhua" class="form-control" min="1" value="50" required></div><div class="mb-3"><label class="form-label fw-semibold text-dark">Trạng thái ban đầu</label><input type="text" class="form-control fw-bold text-success" value="Trống (Mặc định)" disabled></div></div><div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><i class="fas fa-times me-1"></i>Hủy</button><button type="submit" name="btn_add" class="btn btn-success"><i class="fas fa-save me-1"></i>Khởi tạo</button></div></form></div></div>

<div class="modal fade" id="editChuongModal" tabindex="-1"><div class="modal-dialog"><form method="POST" class="modal-content"><div class="modal-header"><h5 class="modal-title fw-bold text-primary"><i class="fas fa-edit me-2"></i>CẬP NHẬT CHUỒNG</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="machuong" id="edit-id"><div class="mb-3"><label class="form-label fw-semibold text-dark">Khu vực / Ô chuồng</label><input type="text" name="khuvuc" id="edit-name" class="form-control" required></div><div class="mb-3"><label class="form-label fw-semibold text-dark">Sức chứa tối đa (Con)</label><input type="number" name="succhua" id="edit-capacity" class="form-control" min="1" required></div><div class="mb-3"><label class="form-label fw-semibold text-dark">Trạng thái chuồng</label><select name="trangthai" id="edit-status" class="form-select" required><option value="Trống">Trống</option><option value="Đang nuôi">Đang nuôi</option><option value="Đang sửa chữa">Đang sửa chữa</option></select></div></div><div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><i class="fas fa-times me-1"></i>Hủy</button><button type="submit" name="btn_edit" class="btn btn-primary"><i class="fas fa-check me-1"></i>Lưu thay đổi</button></div></form></div></div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const editModal = document.getElementById('editChuongModal');
    if (editModal) { editModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget; 
        document.getElementById('edit-id').value = button.dataset.id;
        document.getElementById('edit-name').value = button.dataset.name;
        document.getElementById('edit-capacity').value = button.dataset.capacity;
        document.getElementById('edit-status').value = button.dataset.status;
    });}
    
    const deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(button => { button.addEventListener('click', function(e) { e.preventDefault(); const deleteUrl = this.dataset.deleteUrl; 
        Swal.fire({
            title: 'Bạn chắc chắn muốn xóa?', text: "Hành động này sẽ xóa vĩnh viễn và không thể hoàn tác!", icon: 'warning',
            showCancelButton: true, confirmButtonColor: '#e74c3c', cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-trash-alt me-1"></i> Xóa ngay!', cancelButtonText: 'Hủy'
        }).then((result) => { if (result.isConfirmed) { window.location.href = deleteUrl; } })
    });});
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>