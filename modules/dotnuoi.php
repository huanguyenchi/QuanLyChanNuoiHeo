<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';

$page_title = 'Quản lý đợt nuôi & đàn heo';
$notice = ['type' => '', 'message' => ''];

function showNotice(array &$notice, string $type, string $message): void
{
    $notice = ['type' => $type, 'message' => $message];
}

/**
 * Kiểm tra ngày theo định dạng Y-m-d.
 */
function isValidDate(string $date): bool
{
    $dateObject = DateTime::createFromFormat('Y-m-d', $date);

    return $dateObject !== false
        && $dateObject->format('Y-m-d') === $date;
}

/**
 * Tính ngày xuất dự kiến sau 6 tháng kể từ ngày bắt đầu.
 */

/**
 * Chuyển số tiền có dấu chấm phân cách thành số.
 * Ví dụ: 1.200.000 thành 1200000.
 */
function normalizeMoney(string $value): float
{
    $value = trim($value);
    $value = str_replace(['.', ',', ' '], '', $value);

    return is_numeric($value) ? (float)$value : 0;
}

function calculateExpectedExportDate(string $startDate): string
{
    $dateObject = DateTime::createFromFormat('Y-m-d', $startDate);

    if ($dateObject === false) {
        throw new RuntimeException('Ngày bắt đầu đợt nuôi không hợp lệ.');
    }

    $dateObject->modify('+6 months');

    return $dateObject->format('Y-m-d');
}

/* =========================================================
 * THÊM GIỐNG HEO
 * ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_loaiheo'])) {
    $tenLoai = trim($_POST['tenloaiheo'] ?? '');

    if ($tenLoai === '') {
        showNotice($notice, 'danger', 'Vui lòng nhập tên giống heo.');
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT MALOAIHEO FROM loai_heo WHERE TENLOAIHEO = ?'
        );

        if (!$stmt) {
            showNotice($notice, 'danger', 'Không thể kiểm tra giống heo: ' . mysqli_error($conn));
        } else {
            mysqli_stmt_bind_param($stmt, 's', $tenLoai);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($result && mysqli_num_rows($result) > 0) {
                showNotice($notice, 'warning', 'Giống heo này đã tồn tại.');
            } else {
                mysqli_stmt_close($stmt);

                $stmt = mysqli_prepare(
                    $conn,
                    'INSERT INTO loai_heo (TENLOAIHEO) VALUES (?)'
                );

                if (!$stmt) {
                    showNotice($notice, 'danger', 'Không thể thêm giống heo: ' . mysqli_error($conn));
                } else {
                    mysqli_stmt_bind_param($stmt, 's', $tenLoai);

                    if (mysqli_stmt_execute($stmt)) {
                        showNotice($notice, 'success', 'Đã thêm giống heo mới.');
                    } else {
                        showNotice($notice, 'danger', 'Thêm giống heo thất bại: ' . mysqli_stmt_error($stmt));
                    }
                }
            }

            if ($stmt) {
                mysqli_stmt_close($stmt);
            }
        }
    }
}


/* =========================================================
 * XÓA GIỐNG HEO
 * Chỉ xóa giống chưa từng được sử dụng trong bảng heo.
 * ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_loaiheo'])) {
    $maLoaiHeoXoa = (int)($_POST['maloaiheo_xoa'] ?? 0);

    if ($maLoaiHeoXoa <= 0) {
        showNotice($notice, 'danger', 'Giống heo cần xóa không hợp lệ.');
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT TENLOAIHEO FROM loai_heo WHERE MALOAIHEO = ?'
        );

        if (!$stmt) {
            showNotice($notice, 'danger', 'Không thể kiểm tra giống heo: ' . mysqli_error($conn));
        } else {
            mysqli_stmt_bind_param($stmt, 'i', $maLoaiHeoXoa);
            mysqli_stmt_execute($stmt);
            $loaiCanXoa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$loaiCanXoa) {
                showNotice($notice, 'warning', 'Không tìm thấy giống heo cần xóa.');
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    'SELECT COUNT(*) AS total FROM heo WHERE MALOAIHEO = ?'
                );

                if (!$stmt) {
                    showNotice($notice, 'danger', 'Không thể kiểm tra dữ liệu đàn heo: ' . mysqli_error($conn));
                } else {
                    mysqli_stmt_bind_param($stmt, 'i', $maLoaiHeoXoa);
                    mysqli_stmt_execute($stmt);
                    $soLanSuDung = (int)(
                        mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?? 0
                    );
                    mysqli_stmt_close($stmt);

                    if ($soLanSuDung > 0) {
                        showNotice(
                            $notice,
                            'warning',
                            'Giống heo này đã được sử dụng nên không thể xóa.'
                        );
                    } else {
                        $stmt = mysqli_prepare(
                            $conn,
                            'DELETE FROM loai_heo WHERE MALOAIHEO = ?'
                        );

                        if (!$stmt) {
                            showNotice($notice, 'danger', 'Không thể xóa giống heo: ' . mysqli_error($conn));
                        } else {
                            mysqli_stmt_bind_param($stmt, 'i', $maLoaiHeoXoa);

                            if (mysqli_stmt_execute($stmt)) {
                                showNotice(
                                    $notice,
                                    'success',
                                    'Đã xóa giống heo ' . $loaiCanXoa['TENLOAIHEO'] . '.'
                                );
                            } else {
                                showNotice(
                                    $notice,
                                    'danger',
                                    'Xóa giống heo thất bại: ' . mysqli_stmt_error($stmt)
                                );
                            }

                            mysqli_stmt_close($stmt);
                        }
                    }
                }
            }
        }
    }
}

/* =========================================================
 * TẠO ĐỢT NUÔI MỚI
 * ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_dotnuoi'])) {
    $maLoaiHeo = (int)($_POST['maloaiheo'] ?? 0);
    $maChuong = (int)($_POST['machuong'] ?? 0);
    $ngayBatDau = trim($_POST['ngaybatdau'] ?? '');
    $soLuong = (int)($_POST['soluongheo'] ?? 0);
    $tongTrongLuong = (float)($_POST['tongtrongluong'] ?? 0);
    $donGiaGiong = normalizeMoney((string)($_POST['dongiagiong'] ?? ''));

    if ($maLoaiHeo <= 0) {
        showNotice($notice, 'danger', 'Vui lòng chọn giống heo.');
    } elseif ($maChuong <= 0) {
        showNotice($notice, 'danger', 'Vui lòng chọn chuồng nuôi.');
    } elseif ($ngayBatDau === '' || !isValidDate($ngayBatDau)) {
        showNotice($notice, 'danger', 'Ngày bắt đầu đợt nuôi không hợp lệ.');
    } elseif ($soLuong <= 0) {
        showNotice($notice, 'danger', 'Số lượng heo phải lớn hơn 0.');
    } elseif ($tongTrongLuong <= 0) {
        showNotice($notice, 'danger', 'Tổng trọng lượng đàn phải lớn hơn 0.');
    } elseif ($donGiaGiong <= 0) {
        showNotice($notice, 'danger', 'Đơn giá giống phải lớn hơn 0.');
    } else {
        mysqli_begin_transaction($conn);

        try {
            // Tự động cộng 6 tháng để xác định ngày xuất dự kiến.
            $ngayXuatDuKien = calculateExpectedExportDate($ngayBatDau);

            // Kiểm tra giống heo có tồn tại hay không.
            $stmt = mysqli_prepare(
                $conn,
                'SELECT MALOAIHEO FROM loai_heo WHERE MALOAIHEO = ?'
            );

            if (!$stmt) {
                throw new RuntimeException(mysqli_error($conn));
            }

            mysqli_stmt_bind_param($stmt, 'i', $maLoaiHeo);
            mysqli_stmt_execute($stmt);
            $loaiHeoResult = mysqli_stmt_get_result($stmt);

            if (!$loaiHeoResult || mysqli_num_rows($loaiHeoResult) === 0) {
                throw new RuntimeException('Không tìm thấy giống heo đã chọn.');
            }

            mysqli_stmt_close($stmt);

            // Khóa dòng chuồng để tránh hai người cùng tạo đợt nuôi vào một chuồng.
            $stmt = mysqli_prepare(
                $conn,
                'SELECT SUCCHUA, TRANGTHAI
                 FROM chuongnuoi
                 WHERE MACHUONG = ?
                 FOR UPDATE'
            );

            if (!$stmt) {
                throw new RuntimeException(mysqli_error($conn));
            }

            mysqli_stmt_bind_param($stmt, 'i', $maChuong);
            mysqli_stmt_execute($stmt);
            $chuong = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$chuong) {
                throw new RuntimeException('Không tìm thấy chuồng nuôi.');
            }

            if (trim((string)$chuong['TRANGTHAI']) !== 'Trống') {
                throw new RuntimeException('Chuồng này không ở trạng thái trống.');
            }

            if ($soLuong > (int)$chuong['SUCCHUA']) {
                throw new RuntimeException(
                    'Số lượng heo vượt sức chứa của chuồng. Sức chứa tối đa là '
                    . (int)$chuong['SUCCHUA']
                    . ' con.'
                );
            }

            $trangThai = 'Đang nuôi';

            // Lưu cả NGAYXUATDUKIEN vào bảng dotnuoi.
            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO dotnuoi
                    (
                        NGAYBATDAU,
                        NGAYXUATDUKIEN,
                        SOLUONGHEO,
                        DONGIAGIONG,
                        TRANGTHAI,
                        MACHUONG
                    )
                 VALUES (?, ?, ?, ?, ?, ?)'
            );

            if (!$stmt) {
                throw new RuntimeException(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                'ssidsi',
                $ngayBatDau,
                $ngayXuatDuKien,
                $soLuong,
                $donGiaGiong,
                $trangThai,
                $maChuong
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException(mysqli_stmt_error($stmt));
            }

            $maDot = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            // Tạo dữ liệu đàn heo đại diện cho đợt nuôi.
            $trangThaiHeo = 'Đang nuôi';

            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO heo
                    (
                        MALOAIHEO,
                        MACHUONG,
                        MADOT,
                        NGAYSINH,
                        TRONGLUONG,
                        DON_GIA_HEO,
                        TRANGTHAI
                    )
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            if (!$stmt) {
                throw new RuntimeException(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                'iiisdds',
                $maLoaiHeo,
                $maChuong,
                $maDot,
                $ngayBatDau,
                $tongTrongLuong,
                $donGiaGiong,
                $trangThaiHeo
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_close($stmt);

            // Cập nhật trạng thái chuồng.
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE chuongnuoi
                 SET TRANGTHAI = 'Đang nuôi'
                 WHERE MACHUONG = ?"
            );

            if (!$stmt) {
                throw new RuntimeException(mysqli_error($conn));
            }

            mysqli_stmt_bind_param($stmt, 'i', $maChuong);

            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_close($stmt);

            mysqli_commit($conn);

            $ngayXuatHienThi = date('d/m/Y', strtotime($ngayXuatDuKien));

            showNotice(
                $notice,
                'success',
                "Đã tạo đợt nuôi #{$maDot}. Ngày xuất dự kiến: {$ngayXuatHienThi}."
            );
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            showNotice($notice, 'danger', $e->getMessage());
        }
    }
}

/* =========================================================
 * LẤY DỮ LIỆU HIỂN THỊ
 * ========================================================= */
$loaiHeo = mysqli_query(
    $conn,
    'SELECT MALOAIHEO, TENLOAIHEO
     FROM loai_heo
     ORDER BY TENLOAIHEO'
);

$danhSachLoaiHeo = mysqli_query(
    $conn,
    'SELECT MALOAIHEO, TENLOAIHEO
     FROM loai_heo
     ORDER BY TENLOAIHEO'
);

$chuongTrong = mysqli_query(
    $conn,
    "SELECT MACHUONG, KHUVUC, SUCCHUA
     FROM chuongnuoi
     WHERE TRANGTHAI = 'Trống'
     ORDER BY KHUVUC"
);

$dotNuoi = mysqli_query(
    $conn,
    "
    SELECT
        dn.MADOT,
        dn.NGAYBATDAU,
        dn.NGAYXUATDUKIEN,
        dn.NGAYXUATTHUCTE,
        dn.SOLUONGHEO,
        dn.DONGIAGIONG,
        dn.TRANGTHAI,
        cn.KHUVUC,
        lh.TENLOAIHEO,
        COALESCE(SUM(h.TRONGLUONG), 0) AS TONGTRONGLUONG
    FROM dotnuoi dn
    LEFT JOIN chuongnuoi cn
        ON cn.MACHUONG = dn.MACHUONG
    LEFT JOIN heo h
        ON h.MADOT = dn.MADOT
    LEFT JOIN loai_heo lh
        ON lh.MALOAIHEO = h.MALOAIHEO
    GROUP BY
        dn.MADOT,
        dn.NGAYBATDAU,
        dn.NGAYXUATDUKIEN,
        dn.NGAYXUATTHUCTE,
        dn.SOLUONGHEO,
        dn.DONGIAGIONG,
        dn.TRANGTHAI,
        cn.KHUVUC,
        lh.TENLOAIHEO
    ORDER BY dn.MADOT DESC
    "
);

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">
        <img
            src="/quanly_channuoi/assets/images/heo.png"
            alt="Heo"
            width="26"
            height="26"
            class="me-2"
        >
        QUẢN LÝ ĐỢT NUÔI &amp; ĐÀN HEO
    </h4>
</div>

<?php if ($notice['message']): ?>
    <div
        class="alert alert-<?= htmlspecialchars($notice['type']) ?> alert-dismissible fade show"
        role="alert"
    >
        <?= htmlspecialchars($notice['message']) ?>
        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
            aria-label="Đóng"
        ></button>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-lg-9">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="fw-bold text-success mb-3">Tạo đợt nuôi mới</h5>

                <form method="post" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Giống heo</label>
                        <select name="maloaiheo" class="form-select" required>
                            <option value="">-- Chọn giống heo để nhập --</option>

                            <?php if ($loaiHeo): ?>
                                <?php while ($loai = mysqli_fetch_assoc($loaiHeo)): ?>
                                    <option value="<?= (int)$loai['MALOAIHEO'] ?>">
                                        <?= htmlspecialchars((string)$loai['TENLOAIHEO']) ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>

                        <div class="form-hint">Chọn loại heo của đàn mới.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Chuồng trống</label>
                        <select name="machuong" class="form-select" required>
                            <option value="">-- Chọn ô chuồng để nuôi --</option>

                            <?php if ($chuongTrong): ?>
                                <?php while ($chuong = mysqli_fetch_assoc($chuongTrong)): ?>
                                    <option value="<?= (int)$chuong['MACHUONG'] ?>">
                                        <?= htmlspecialchars((string)$chuong['KHUVUC']) ?>
                                        (<?= (int)$chuong['SUCCHUA'] ?> con)
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>

                        <div class="form-hint">Chỉ hiển thị chuồng đang trống.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Ngày vào chuồng</label>
                        <input
                            type="date"
                            name="ngaybatdau"
                            id="ngaybatdau"
                            class="form-control"
                            value="<?= date('Y-m-d') ?>"
                            required
                        >
                        <div class="form-hint">Ngày bắt đầu của đợt nuôi.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Ngày xuất dự kiến</label>
                        <input
                            type="date"
                            id="ngayxuatdukien"
                            class="form-control"
                            value="<?= date('Y-m-d', strtotime('+6 months')) ?>"
                            readonly
                        >
                        <div class="form-hint">
                            Hệ thống tự động cộng 6 tháng từ ngày vào chuồng.
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Số lượng heo (con)</label>
                        <input
                            type="number"
                            name="soluongheo"
                            class="form-control"
                            min="1"
                            placeholder="Ví dụ: 50"
                            required
                        >
                        <div class="form-hint">
                            Không được vượt sức chứa chuồng.
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Tổng trọng lượng đàn (kg)</label>
                        <input
                            type="number"
                            name="tongtrongluong"
                            class="form-control"
                            min="1"
                            step="0.01"
                            placeholder="Ví dụ: 450"
                            required
                        >
                        <div class="form-hint">
                            Nhập 450 nếu tổng đàn nặng 450 kg. Không nhập 450.000.
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Đơn giá giống / con (đ)</label>
                        <input
                            type="text"
                            name="dongiagiong"
                            id="dongiagiong"
                            class="form-control"
                            inputmode="numeric"
                            placeholder="Ví dụ: 1.200.000"
                            required
                        >
                        <div class="form-hint">
                            Nhập 1200000. Khi bấm ra ngoài, hệ thống sẽ hiện 1.200.000 (1 triệu 2 một con).
                        </div>
                    </div>

                    <div class="col-12 text-end">
                        <button
                            type="submit"
                            name="add_dotnuoi"
                            class="btn btn-success"
                        >
                            <i class="fas fa-plus-circle me-1"></i>
                            Tạo đợt và nạp đàn
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="fw-bold text-primary mb-3">Quản lý giống heo</h5>

                <form method="post" class="mb-4">
                    <label class="form-label">Tên giống mới</label>
                    <input
                        type="text"
                        name="tenloaiheo"
                        class="form-control mb-2"
                        placeholder="Ví dụ: Heo Duroc"
                        required
                    >

                    <button
                        type="submit"
                        name="add_loaiheo"
                        class="btn btn-primary w-100"
                    >
                        Thêm giống heo
                    </button>
                </form>

                <hr>

                <div class="fw-semibold mb-2">Danh sách giống hiện có</div>

                <?php if ($danhSachLoaiHeo && mysqli_num_rows($danhSachLoaiHeo) > 0): ?>
                    <div class="list-group">
                        <?php while ($loaiQuanLy = mysqli_fetch_assoc($danhSachLoaiHeo)): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-2">
                                <span>
                                    <?= htmlspecialchars((string)$loaiQuanLy['TENLOAIHEO']) ?>
                                </span>

                                <form
                                    method="post"
                                    class="ms-2"
                                    onsubmit="return confirm('Bạn có chắc muốn xóa giống heo này không?');"
                                >
                                    <input
                                        type="hidden"
                                        name="maloaiheo_xoa"
                                        value="<?= (int)$loaiQuanLy['MALOAIHEO'] ?>"
                                    >
                                    <button
                                        type="submit"
                                        name="delete_loaiheo"
                                        class="btn btn-sm btn-outline-danger"
                                        title="Xóa giống heo"
                                    >
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-muted small">Chưa có giống heo nào.</div>
                <?php endif; ?>

                <div class="form-hint mt-2">
                    Chỉ xóa được giống chưa từng sử dụng cho đàn heo.
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mã đợt</th>
                        <th>Giống heo</th>
                        <th>Chuồng</th>
                        <th>Ngày bắt đầu</th>
                        <th>Ngày xuất dự kiến</th>
                        <th>Ngày xuất thực tế</th>
                        <th class="text-center">Số lượng</th>
                        <th class="text-center">Tổng kg</th>
                        <th class="text-end">Đơn giá/con</th>
                        <th class="text-end">Tổng tiền giống</th>
                        <th class="text-center">Trạng thái</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($dotNuoi && mysqli_num_rows($dotNuoi) > 0): ?>
                        <?php while ($dot = mysqli_fetch_assoc($dotNuoi)): ?>
                            <tr>
                                <td class="fw-bold">
                                    #<?= (int)$dot['MADOT'] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        (string)($dot['TENLOAIHEO'] ?? 'Chưa có dữ liệu')
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        (string)($dot['KHUVUC'] ?? 'Chưa gán chuồng')
                                    ) ?>
                                </td>

                                <td>
                                    <?= !empty($dot['NGAYBATDAU'])
                                        ? date('d/m/Y', strtotime($dot['NGAYBATDAU']))
                                        : '-' ?>
                                </td>

                                <td class="fw-semibold text-primary">
                                    <?= !empty($dot['NGAYXUATDUKIEN'])
                                        ? date('d/m/Y', strtotime($dot['NGAYXUATDUKIEN']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <?= !empty($dot['NGAYXUATTHUCTE'])
                                        ? date('d/m/Y', strtotime($dot['NGAYXUATTHUCTE']))
                                        : 'Chưa xuất' ?>
                                </td>

                                <td class="text-center">
                                    <?= (int)$dot['SOLUONGHEO'] ?> con
                                </td>

                                <td class="text-center">
                                    <?= number_format(
                                        (float)$dot['TONGTRONGLUONG'],
                                        2,
                                        ',',
                                        '.'
                                    ) ?> kg
                                </td>

                                <td class="text-end">
                                    <?= number_format(
                                        (float)$dot['DONGIAGIONG'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?> đ
                                </td>

                                <td class="text-end fw-bold text-primary">
                                    <?= number_format(
                                        (int)$dot['SOLUONGHEO']
                                        * (float)$dot['DONGIAGIONG'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?> đ
                                </td>

                                <td class="text-center">
                                    <span
                                        class="badge <?= $dot['TRANGTHAI'] === 'Đang nuôi'
                                            ? 'bg-success'
                                            : 'bg-secondary' ?>"
                                    >
                                        <?= htmlspecialchars((string)$dot['TRANGTHAI']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="11" class="text-center text-muted py-4">
                                Chưa có đợt nuôi nào.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const startDateInput = document.getElementById('ngaybatdau');
    const expectedDateInput = document.getElementById('ngayxuatdukien');
    const priceInput = document.getElementById('dongiagiong');

    if (priceInput) {
        /*
         * Khi đang nhập: chỉ giữ chữ số, không tự chèn dấu chấm
         * để tránh con trỏ bị nhảy và phát sinh thêm số.
         */
        priceInput.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '');
        });

        /*
         * Khi rời khỏi ô nhập mới hiển thị dấu chấm phân cách.
         * Ví dụ: 1200000 thành 1.200.000.
         */
        priceInput.addEventListener('blur', function () {
            const digits = this.value.replace(/\D/g, '');

            if (digits !== '') {
                this.value = Number(digits).toLocaleString('vi-VN');
            }
        });

        /*
         * Khi bấm vào để sửa, bỏ dấu chấm để nhập số bình thường.
         */
        priceInput.addEventListener('focus', function () {
            this.value = this.value.replace(/\D/g, '');
        });
    }

    function updateExpectedExportDate() {
        if (!startDateInput || !expectedDateInput || !startDateInput.value) {
            return;
        }

        const parts = startDateInput.value.split('-');

        if (parts.length !== 3) {
            expectedDateInput.value = '';
            return;
        }

        const year = Number(parts[0]);
        const month = Number(parts[1]);
        const day = Number(parts[2]);

        /*
         * Tạo ngày ở giữa tháng cần cộng rồi điều chỉnh ngày cuối tháng.
         * Cách này tránh lỗi JavaScript khi cộng 6 tháng cho các ngày
         * như 31/08 hoặc 31/10.
         */
        const targetMonthIndex = (month - 1) + 6;
        const targetYear = year + Math.floor(targetMonthIndex / 12);
        const targetMonth = targetMonthIndex % 12;

        const lastDayOfTargetMonth = new Date(
            targetYear,
            targetMonth + 1,
            0
        ).getDate();

        const targetDay = Math.min(day, lastDayOfTargetMonth);

        const expectedDate = new Date(
            targetYear,
            targetMonth,
            targetDay
        );

        const formattedYear = expectedDate.getFullYear();
        const formattedMonth = String(
            expectedDate.getMonth() + 1
        ).padStart(2, '0');
        const formattedDay = String(
            expectedDate.getDate()
        ).padStart(2, '0');

        expectedDateInput.value =
            `${formattedYear}-${formattedMonth}-${formattedDay}`;
    }

    if (startDateInput) {
        startDateInput.addEventListener(
            'change',
            updateExpectedExportDate
        );
    }

    updateExpectedExportDate();
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>