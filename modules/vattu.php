<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/activity_log.php';

$page_title = 'Quản lý vật tư';
$notice = ['type' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['mavt'] ?? 0);
    $ten = trim($_POST['tenvt'] ?? '');
    $loai = trim($_POST['loaivattu'] ?? '');
    $dvt = (int)($_POST['madvt'] ?? 0);
    $gia = (float)($_POST['dongiabuon'] ?? 0);

    if (isset($_POST['save_vattu']) || isset($_POST['update_vattu'])) {
        if ($ten === '' || $dvt <= 0 || $gia < 0) {
            $notice = [
                'type' => 'danger',
                'message' => 'Vui lòng nhập tên, đơn vị tính và đơn giá hợp lệ.'
            ];
        } elseif (isset($_POST['save_vattu'])) {
            $s = mysqli_prepare(
                $conn,
                'INSERT INTO vattu
                    (TENVT, LOAIVATTU, SOLUONGTON, DONGIABUON, MADVT)
                 VALUES (?, ?, 0, ?, ?)'
            );
            mysqli_stmt_bind_param($s, 'ssdi', $ten, $loai, $gia, $dvt);

            if (mysqli_stmt_execute($s)) {
                writeActivityLog($conn, "Thêm vật tư: $ten");
                $notice = [
                    'type' => 'success',
                    'message' => 'Đã thêm vật tư. Hãy nhập kho để có số lượng tồn.'
                ];
            } else {
                $notice = [
                    'type' => 'danger',
                    'message' => 'Thêm vật tư thất bại.'
                ];
            }
        } else {
            $s = mysqli_prepare(
                $conn,
                'UPDATE vattu
                 SET TENVT = ?, LOAIVATTU = ?, DONGIABUON = ?, MADVT = ?
                 WHERE MAVT = ?'
            );
            mysqli_stmt_bind_param($s, 'ssdii', $ten, $loai, $gia, $dvt, $id);

            if (mysqli_stmt_execute($s)) {
                writeActivityLog($conn, "Cập nhật vật tư: $ten");
                $notice = [
                    'type' => 'success',
                    'message' => 'Đã cập nhật vật tư.'
                ];
            } else {
                $notice = [
                    'type' => 'danger',
                    'message' => 'Cập nhật vật tư thất bại.'
                ];
            }
        }
    }

    if (isset($_POST['delete_vattu'])) {
        $s = mysqli_prepare(
            $conn,
            'SELECT COUNT(*) AS total
             FROM chitietvattu
             WHERE maVT = ?'
        );
        mysqli_stmt_bind_param($s, 'i', $id);
        mysqli_stmt_execute($s);

        $count = (int)(
            mysqli_fetch_assoc(mysqli_stmt_get_result($s))['total'] ?? 0
        );

        if ($count > 0) {
            $notice = [
                'type' => 'warning',
                'message' => 'Không thể xóa vật tư đã có lô kho hoặc lịch sử sử dụng.'
            ];
        } else {
            $s = mysqli_prepare(
                $conn,
                'DELETE FROM vattu WHERE MAVT = ?'
            );
            mysqli_stmt_bind_param($s, 'i', $id);

            if (mysqli_stmt_execute($s)) {
                writeActivityLog($conn, "Xóa vật tư mã $id");
                $notice = [
                    'type' => 'success',
                    'message' => 'Đã xóa vật tư.'
                ];
            } else {
                $notice = [
                    'type' => 'danger',
                    'message' => 'Xóa vật tư thất bại.'
                ];
            }
        }
    }
}

$dvts = mysqli_query(
    $conn,
    'SELECT MADVT, TENDVT
     FROM donvitinh
     ORDER BY TENDVT'
);

/* =========================================================
 * TÌM KIẾM VẬT TƯ
 * ========================================================= */
$keyword = trim($_GET['q'] ?? '');

$sql = "
    SELECT
        v.MAVT,
        v.TENVT,
        v.LOAIVATTU,
        v.DONGIABUON,
        v.MADVT,
        d.TENDVT,
        COALESCE(SUM(l.soLuongTonCTVT), 0) AS TONLO
    FROM vattu v
    LEFT JOIN donvitinh d
        ON d.MADVT = v.MADVT
    LEFT JOIN chitietvattu l
        ON l.maVT = v.MAVT
";

if ($keyword !== '') {
    $sql .= "
        WHERE (
            v.TENVT LIKE ?
            OR v.LOAIVATTU LIKE ?
            OR d.TENDVT LIKE ?
        )
    ";

    $sql .= "
        GROUP BY
            v.MAVT,
            v.TENVT,
            v.LOAIVATTU,
            v.DONGIABUON,
            v.MADVT,
            d.TENDVT
        ORDER BY v.MAVT DESC
    ";

    $like = '%' . $keyword . '%';
    $s = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($s, 'sss', $like, $like, $like);
    mysqli_stmt_execute($s);
    $rows = mysqli_stmt_get_result($s);
} else {
    $sql .= "
        GROUP BY
            v.MAVT,
            v.TENVT,
            v.LOAIVATTU,
            v.DONGIABUON,
            v.MADVT,
            d.TENDVT
        ORDER BY v.MAVT DESC
    ";

    $rows = mysqli_query($conn, $sql);
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">
        <i class="fas fa-boxes-stacked text-success me-2"></i>
        DANH MỤC VẬT TƯ
    </h4>

    <form method="get" action="" class="d-flex gap-2">
        <input
            type="text"
            class="form-control"
            name="q"
            value="<?= htmlspecialchars($keyword) ?>"
            placeholder="Tìm tên, loại hoặc đơn vị"
        >

        <button type="submit" class="btn btn-outline-primary">
            <i class="fas fa-search me-1"></i>Tìm
        </button>

        <?php if ($keyword !== ''): ?>
            <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>"
               class="btn btn-outline-secondary">
                Xóa tìm
            </a>
        <?php endif; ?>
    </form>
</div>

<?php if ($notice['message']): ?>
    <div class="alert alert-<?= htmlspecialchars($notice['type']) ?>">
        <?= htmlspecialchars($notice['message']) ?>
    </div>
<?php endif; ?>

<?php if ($keyword !== ''): ?>
    <div class="alert alert-info py-2">
        Kết quả tìm kiếm cho:
        <strong><?= htmlspecialchars($keyword) ?></strong>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h5 class="fw-bold text-success mb-3">Khai báo vật tư mới</h5>

        <form method="post" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Tên vật tư</label>
                <input
                    class="form-control"
                    name="tenvt"
                    placeholder="Ví dụ: Cám tăng trọng"
                    required
                >
            </div>

            <div class="col-md-2">
                <label class="form-label">Loại vật tư</label>
                <input
                    class="form-control"
                    name="loaivattu"
                    placeholder="Cám, thuốc..."
                >
            </div>

            <div class="col-md-2">
                <label class="form-label">Đơn vị</label>
                <select class="form-select" name="madvt" required>
                    <option value="">-- Chọn --</option>

                    <?php mysqli_data_seek($dvts, 0); ?>
                    <?php while ($d = mysqli_fetch_assoc($dvts)): ?>
                        <option value="<?= (int)$d['MADVT'] ?>">
                            <?= htmlspecialchars((string)$d['TENDVT']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Đơn giá</label>
                <input
                    type="number"
                    class="form-control"
                    name="dongiabuon"
                    min="0"
                    step="1000"
                    placeholder="Ví dụ: 350000"
                    required
                >
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button
                    type="submit"
                    class="btn btn-success w-100"
                    name="save_vattu"
                >
                    Thêm vật tư
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Tên vật tư</th>
                        <th>Loại</th>
                        <th class="text-center">Tồn kho</th>
                        <th class="text-end">Đơn giá</th>
                        <th>Đơn vị</th>
                        <th class="text-center">Thao tác</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($rows && mysqli_num_rows($rows) > 0): ?>
                        <?php while ($r = mysqli_fetch_assoc($rows)): ?>
                            <tr>
                                <td>VT-<?= (int)$r['MAVT'] ?></td>

                                <td class="fw-bold">
                                    <?= htmlspecialchars((string)$r['TENVT']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars((string)$r['LOAIVATTU']) ?>
                                </td>

                                <td class="text-center <?= (float)$r['TONLO'] < 5
                                    ? 'text-danger fw-bold'
                                    : '' ?>">
                                    <?= number_format(
                                        (float)$r['TONLO'],
                                        2,
                                        ',',
                                        '.'
                                    ) ?>
                                </td>

                                <td class="text-end">
                                    <?= number_format(
                                        (float)$r['DONGIABUON'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?> đ
                                </td>

                                <td>
                                    <?= htmlspecialchars((string)$r['TENDVT']) ?>
                                </td>

                                <td class="text-center">
                                    <button
                                        class="btn btn-sm btn-outline-primary"
                                        type="button"
                                        onclick='editVatTu(<?= json_encode(
                                            [
                                                'id' => (int)$r['MAVT'],
                                                'ten' => $r['TENVT'],
                                                'loai' => $r['LOAIVATTU'],
                                                'dvt' => (int)$r['MADVT'],
                                                'gia' => (float)$r['DONGIABUON']
                                            ],
                                            JSON_HEX_APOS | JSON_HEX_QUOT
                                        ) ?>)'
                                    >
                                        <i class="fas fa-edit"></i> Sửa
                                    </button>

                                    <form
                                        class="d-inline"
                                        method="post"
                                        onsubmit="return confirm('Xóa vật tư này?')"
                                    >
                                        <input
                                            type="hidden"
                                            name="mavt"
                                            value="<?= (int)$r['MAVT'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                            name="delete_vattu"
                                        >
                                            <i class="fas fa-trash"></i> Xóa
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Không tìm thấy vật tư phù hợp.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="editVatTuModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Chỉnh sửa vật tư</h5>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                ></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="mavt" id="edit-vt-id">

                <div class="mb-3">
                    <label class="form-label">Tên vật tư</label>
                    <input
                        class="form-control"
                        name="tenvt"
                        id="edit-vt-ten"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">Loại vật tư</label>
                    <input
                        class="form-control"
                        name="loaivattu"
                        id="edit-vt-loai"
                        placeholder="Ví dụ: Cám, thuốc..."
                    >
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Đơn vị tính</label>
                        <select
                            class="form-select"
                            name="madvt"
                            id="edit-vt-dvt"
                            required
                        >
                            <?php mysqli_data_seek($dvts, 0); ?>
                            <?php while ($d = mysqli_fetch_assoc($dvts)): ?>
                                <option value="<?= (int)$d['MADVT'] ?>">
                                    <?= htmlspecialchars((string)$d['TENDVT']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Đơn giá</label>
                        <input
                            class="form-control"
                            type="number"
                            name="dongiabuon"
                            id="edit-vt-gia"
                            min="0"
                            step="1000"
                            required
                        >
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button
                    type="button"
                    class="btn btn-outline-secondary"
                    data-bs-dismiss="modal"
                >
                    Hủy
                </button>

                <button
                    type="submit"
                    class="btn btn-primary"
                    name="update_vattu"
                >
                    Lưu thay đổi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editVatTu(v) {
    document.getElementById('edit-vt-id').value = v.id;
    document.getElementById('edit-vt-ten').value = v.ten || '';
    document.getElementById('edit-vt-loai').value = v.loai || '';
    document.getElementById('edit-vt-dvt').value = v.dvt;
    document.getElementById('edit-vt-gia').value = v.gia;

    new bootstrap.Modal(
        document.getElementById('editVatTuModal')
    ).show();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>