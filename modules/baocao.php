<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/activity_log.php';

$page_title = 'Báo cáo tài chính đợt nuôi';
$notice = ['type' => '', 'message' => ''];

/**
 * Chuyển giá có dấu chấm hoặc dấu phẩy thành số.
 * Ví dụ: 1.200.000 thành 1200000.
 */
function normalizeMoney(string $value): float
{
    $value = str_replace(['.', ',', ' '], '', trim($value));

    return is_numeric($value) ? (float)$value : 0;
}

/* =========================================================
 * CẬP NHẬT ĐỢT NUÔI
 * ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_dot'])) {
    $id = (int)($_POST['madot'] ?? 0);
    $ngay = $_POST['ngaybatdau'] ?? '';
    $soLuong = (int)($_POST['soluongheo'] ?? 0);
    $gia = normalizeMoney((string)($_POST['dongiagiong'] ?? ''));

    if (!$id || !$ngay || $soLuong <= 0 || $gia < 0) {
        $notice = [
            'type' => 'danger',
            'message' => 'Dữ liệu cập nhật đợt nuôi không hợp lệ.'
        ];
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE dotnuoi
             SET NGAYBATDAU = ?,
                 SOLUONGHEO = ?,
                 DONGIAGIONG = ?
             WHERE MADOT = ?
               AND TRANGTHAI = 'Đang nuôi'"
        );

        mysqli_stmt_bind_param(
            $stmt,
            'sidi',
            $ngay,
            $soLuong,
            $gia,
            $id
        );

        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) >= 0) {
            writeActivityLog($conn, "Cập nhật đợt nuôi #$id");

            $notice = [
                'type' => 'success',
                'message' => 'Đã cập nhật đợt nuôi.'
            ];
        }
    }
}

/* =========================================================
 * XÓA ĐỢT NUÔI
 * ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_dot'])) {
    $id = (int)($_POST['madot'] ?? 0);

    mysqli_begin_transaction($conn);

    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT MACHUONG, TRANGTHAI
             FROM dotnuoi
             WHERE MADOT = ?
             FOR UPDATE"
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $dot = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$dot) {
            throw new RuntimeException('Không tìm thấy đợt nuôi cần xóa.');
        }

        $stmt = mysqli_prepare(
            $conn,
            'SELECT l.maVT, ct.maCTVatTu, ct.SOLUONGXUAT
             FROM phieusudungvattu p
             JOIN ctphieusudung ct
                ON ct.MAPSD = p.MAPSD
             JOIN chitietvattu l
                ON l.maCTVatTu = ct.maCTVatTu
             WHERE p.MADOT = ?
             FOR UPDATE'
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $used = mysqli_stmt_get_result($stmt);

        while ($item = mysqli_fetch_assoc($used)) {
            $s = mysqli_prepare(
                $conn,
                'UPDATE chitietvattu
                 SET soLuongTonCTVT = soLuongTonCTVT + ?
                 WHERE maCTVatTu = ?'
            );

            mysqli_stmt_bind_param(
                $s,
                'di',
                $item['SOLUONGXUAT'],
                $item['maCTVatTu']
            );

            mysqli_stmt_execute($s);

            $s = mysqli_prepare(
                $conn,
                'UPDATE vattu
                 SET SOLUONGTON = SOLUONGTON + ?
                 WHERE MAVT = ?'
            );

            mysqli_stmt_bind_param(
                $s,
                'di',
                $item['SOLUONGXUAT'],
                $item['maVT']
            );

            mysqli_stmt_execute($s);
        }

        $stmt = mysqli_prepare(
            $conn,
            'DELETE FROM phieusudungvattu WHERE MADOT = ?'
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare(
            $conn,
            'DELETE p
             FROM phieuxuatban p
             INNER JOIN ctxuatban x
                ON x.MAPXB = p.MAPXB
             WHERE x.MADOT = ?'
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare(
            $conn,
            'DELETE FROM chitietdotnuoi WHERE MADOT = ?'
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare(
            $conn,
            'DELETE FROM heo WHERE MADOT = ?'
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare(
            $conn,
            'DELETE FROM dotnuoi WHERE MADOT = ?'
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE chuongnuoi
             SET TRANGTHAI = 'Trống'
             WHERE MACHUONG = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            'i',
            $dot['MACHUONG']
        );

        mysqli_stmt_execute($stmt);

        writeActivityLog(
            $conn,
            "Xóa toàn bộ dữ liệu đợt nuôi #$id"
        );

        mysqli_commit($conn);

        $notice = [
            'type' => 'success',
            'message' => 'Đã xóa toàn bộ dữ liệu đợt nuôi và hoàn lại tồn kho vật tư.'
        ];
    } catch (Throwable $e) {
        mysqli_rollback($conn);

        $notice = [
            'type' => 'danger',
            'message' => $e->getMessage()
        ];
    }
}

/* =========================================================
 * TRUY VẤN BÁO CÁO
 * Có thêm ngày xuất bán gần nhất của từng đợt nuôi.
 * ========================================================= */
$report = mysqli_query(
    $conn,
    "SELECT
        d.MADOT,
        d.NGAYBATDAU,
        d.NGAYXUATTHUCTE,
        d.SOLUONGHEO,
        d.DONGIAGIONG,
        d.TRANGTHAI,
        c.KHUVUC,

        COALESCE(h.TENLOAIHEO, 'Chưa xác định') AS TENLOAIHEO,

        /* Giá giống thực tế ưu tiên lấy từ bảng heo. */
        COALESCE(
            NULLIF(h.DON_GIA_HEO, 0),
            NULLIF(d.DONGIAGIONG, 0),
            0
        ) AS DONGIA_GIONG_THUCTE,

        /* Chi phí vật tư tính đúng theo từng lô đã xuất dùng. */
        COALESCE(vt.CHIPHI_VATTU, 0) AS CHIPHI_VATTU,

        COALESCE(xb.DOANHTHU, 0) AS DOANHTHU,
        xb.NGAYXUATBAN

     FROM dotnuoi d

     LEFT JOIN chuongnuoi c
        ON c.MACHUONG = d.MACHUONG

     LEFT JOIN (
        SELECT
            h1.MADOT,
            MIN(lh.TENLOAIHEO) AS TENLOAIHEO,
            MAX(h1.DON_GIA_HEO) AS DON_GIA_HEO
        FROM heo h1
        LEFT JOIN loai_heo lh
            ON lh.MALOAIHEO = h1.MALOAIHEO
        GROUP BY h1.MADOT
     ) h
        ON h.MADOT = d.MADOT

     LEFT JOIN (
        SELECT
            p.MADOT,
            SUM(
                ct.SOLUONGXUAT
                * COALESCE(l.donGiaNhap, 0)
            ) AS CHIPHI_VATTU
        FROM phieusudungvattu p
        JOIN ctphieusudung ct
            ON ct.MAPSD = p.MAPSD
        JOIN chitietvattu l
            ON l.maCTVatTu = ct.maCTVatTu
        GROUP BY p.MADOT
     ) vt
        ON vt.MADOT = d.MADOT

     LEFT JOIN (
        SELECT
            x.MADOT,
            SUM(x.THANHTIENXUAT) AS DOANHTHU,
            MAX(p.NGAYXUAT) AS NGAYXUATBAN
        FROM ctxuatban x
        JOIN phieuxuatban p
            ON p.MAPXB = x.MAPXB
        GROUP BY x.MADOT
     ) xb
        ON xb.MADOT = d.MADOT

     ORDER BY d.MADOT DESC"
);

$reportError = $report ? '' : mysqli_error($conn);

$rows = [];
$tongDoanhThu = 0;
$tongChiPhi = 0;

while ($report && ($row = mysqli_fetch_assoc($report))) {
    $row['CHIPHI_GIONG'] =
        (int)$row['SOLUONGHEO']
        * (float)$row['DONGIA_GIONG_THUCTE'];

    $row['TONG_CHIPHI'] =
        $row['CHIPHI_GIONG']
        + (float)$row['CHIPHI_VATTU'];

    $row['LOINHUAN'] =
        (float)$row['DOANHTHU']
        - $row['TONG_CHIPHI'];

    $tongDoanhThu += (float)$row['DOANHTHU'];
    $tongChiPhi += $row['TONG_CHIPHI'];
    $rows[] = $row;
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">
        <i class="fas fa-chart-line text-primary me-2"></i>
        BÁO CÁO TÀI CHÍNH ĐỢT NUÔI
    </h4>

    <button
        class="btn btn-outline-primary"
        onclick="window.print()"
    >
        <i class="fas fa-print me-1"></i>
        In báo cáo
    </button>
</div>

<?php if ($reportError): ?>
    <div class="alert alert-danger">
        <strong>Lỗi truy vấn báo cáo:</strong>
        <?= htmlspecialchars($reportError) ?>
    </div>
<?php endif; ?>

<?php if ($notice['message']): ?>
    <div class="alert alert-<?= htmlspecialchars($notice['type']) ?>">
        <?= htmlspecialchars($notice['message']) ?>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 bg-primary text-white">
            <div class="card-body">
                <div class="small text-white">
                    TỔNG DOANH THU
                </div>

                <div class="fs-4 fw-bold text-white">
                    <?= number_format(
                        $tongDoanhThu,
                        0,
                        ',',
                        '.'
                    ) ?> đ
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 bg-secondary text-white">
            <div class="card-body">
                <div class="small text-white">
                    TỔNG CHI PHÍ
                </div>

                <div class="fs-4 fw-bold text-white">
                    <?= number_format(
                        $tongChiPhi,
                        0,
                        ',',
                        '.'
                    ) ?> đ
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 <?= $tongDoanhThu - $tongChiPhi >= 0
            ? 'bg-success'
            : 'bg-danger' ?> text-white"
        >
            <div class="card-body">
                <div class="small text-white">
                    LỢI NHUẬN
                </div>

                <div class="fs-4 fw-bold text-white">
                    <?= number_format(
                        $tongDoanhThu - $tongChiPhi,
                        0,
                        ',',
                        '.'
                    ) ?> đ
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Kế hoạch nuôi</th>
                        <th>Ngày bắt đầu</th>
                        <th>Ngày xuất bán</th>
                        <th class="text-center">Số con</th>
                        <th class="text-end">Chi phí giống</th>
                        <th class="text-end">Chi phí vật tư</th>
                        <th class="text-end">Doanh thu</th>
                        <th class="text-end">Lợi nhuận</th>
                        <th>Trạng thái / Thao tác</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($rows): ?>
                        <?php foreach ($rows as $row): ?>
                            <tr class="<?= $row['TRANGTHAI'] === 'Đang nuôi'
                                ? 'table-warning'
                                : '' ?>"
                            >
                                <td>
                                    <div class="fw-bold">
                                        <?= htmlspecialchars(
                                            (string)$row['TENLOAIHEO']
                                        ) ?>
                                    </div>

                                    <small>
                                        <?= htmlspecialchars(
                                            (string)(
                                                $row['KHUVUC']
                                                ?? 'Chưa gán chuồng'
                                            )
                                        ) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= !empty($row['NGAYBATDAU'])
                                        ? date(
                                            'd/m/Y',
                                            strtotime($row['NGAYBATDAU'])
                                        )
                                        : '-' ?>
                                </td>

                                <td>
                                    <?php if (!empty($row['NGAYXUATBAN'])): ?>
                                        <?= date(
                                            'd/m/Y',
                                            strtotime($row['NGAYXUATBAN'])
                                        ) ?>
                                    <?php else: ?>
                                        <span class="text-muted">
                                            Chưa xuất
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-center">
                                    <?= (int)$row['SOLUONGHEO'] ?>
                                </td>

                                <td class="text-end">
                                    <?= number_format(
                                        (float)$row['CHIPHI_GIONG'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?> đ
                                </td>

                                <td class="text-end">
                                    <?= number_format(
                                        (float)$row['CHIPHI_VATTU'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?> đ
                                </td>

                                <td class="text-end text-primary fw-bold">
                                    <?= number_format(
                                        (float)$row['DOANHTHU'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?> đ
                                </td>

                                <td class="text-end fw-bold <?= $row['LOINHUAN'] >= 0
                                    ? 'text-success'
                                    : 'text-danger' ?>"
                                >
                                    <?= number_format(
                                        (float)$row['LOINHUAN'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?> đ
                                </td>

                                <td>
                                    <span class="badge <?= $row['TRANGTHAI'] === 'Đang nuôi'
                                        ? 'bg-success'
                                        : 'bg-secondary' ?>"
                                    >
                                        <?= htmlspecialchars(
                                            (string)$row['TRANGTHAI']
                                        ) ?>
                                    </span>

                                    <div class="mt-2">
                                        <?php if ($row['TRANGTHAI'] === 'Đang nuôi'): ?>
                                            <button
                                                class="btn btn-sm btn-outline-primary"
                                                onclick="editDot(
                                                    <?= (int)$row['MADOT'] ?>,
                                                    '<?= htmlspecialchars(
                                                        (string)$row['NGAYBATDAU'],
                                                        ENT_QUOTES
                                                    ) ?>',
                                                    <?= (int)$row['SOLUONGHEO'] ?>,
                                                    <?= (float)$row['DONGIA_GIONG_THUCTE'] ?>
                                                )"
                                            >
                                                Sửa
                                            </button>
                                        <?php endif; ?>

                                        <form
                                            class="d-inline"
                                            method="post"
                                            onsubmit="return confirm('Xóa toàn bộ dữ liệu đợt nuôi này?')"
                                        >
                                            <input
                                                type="hidden"
                                                name="madot"
                                                value="<?= (int)$row['MADOT'] ?>"
                                            >

                                            <button
                                                class="btn btn-sm btn-outline-danger"
                                                name="delete_dot"
                                            >
                                                Xóa
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td
                                colspan="9"
                                class="text-center text-muted py-4"
                            >
                                Chưa có dữ liệu đợt nuôi.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="editDotModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    Chỉnh sửa đợt nuôi
                </h5>

                <button
                    class="btn-close"
                    type="button"
                    data-bs-dismiss="modal"
                ></button>
            </div>

            <div class="modal-body">
                <input
                    type="hidden"
                    name="madot"
                    id="dot-id"
                >

                <label class="form-label">
                    Ngày bắt đầu
                </label>

                <input
                    class="form-control mb-2"
                    type="date"
                    name="ngaybatdau"
                    id="dot-ngay"
                    required
                >

                <label class="form-label">
                    Số lượng heo
                </label>

                <input
                    class="form-control mb-2"
                    type="number"
                    name="soluongheo"
                    id="dot-sl"
                    min="1"
                    required
                >

                <label class="form-label">
                    Đơn giá giống / con
                </label>

                <input
                    class="form-control"
                    type="text"
                    name="dongiagiong"
                    id="dot-gia"
                    inputmode="numeric"
                    required
                >

                <div class="form-hint">
                    Nhập 1200000, khi bấm ra ngoài sẽ hiện 1.200.000.
                </div>
            </div>

            <div class="modal-footer">
                <button
                    class="btn btn-primary"
                    name="edit_dot"
                >
                    Lưu
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editDot(id, ngay, soLuong, gia) {
    document.getElementById('dot-id').value = id;
    document.getElementById('dot-ngay').value = ngay;
    document.getElementById('dot-sl').value = soLuong;
    document.getElementById('dot-gia').value = Math.round(gia);

    new bootstrap.Modal(
        document.getElementById('editDotModal')
    ).show();
}

document.addEventListener('DOMContentLoaded', function () {
    const priceInput = document.getElementById('dot-gia');

    if (!priceInput) {
        return;
    }

    priceInput.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '');
    });

    priceInput.addEventListener('blur', function () {
        const digits = this.value.replace(/\D/g, '');

        if (digits !== '') {
            this.value = Number(digits).toLocaleString('vi-VN');
        }
    });

    priceInput.addEventListener('focus', function () {
        this.value = this.value.replace(/\D/g, '');
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>