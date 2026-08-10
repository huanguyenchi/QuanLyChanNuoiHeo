<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/word_receipt.php';

$page_title = 'Phiếu xuất bán heo';
$notice = ['type' => '', 'message' => ''];

function normalizeMoney(string $value): float
{
    $value = str_replace(['.', ',', ' '], '', trim($value));
    return is_numeric($value) ? (float)$value : 0;
}

/* ==================== XUẤT WORD ==================== */
if (isset($_GET['word'])) {
    $id = (int)$_GET['word'];

    $stmt = mysqli_prepare(
        $conn,
        'SELECT p.MAPXB, p.NGAYXUAT, p.TONGTIENXUATBAN,
                n.TENNV, x.MADOT, x.SOLUONGXUATBAN,
                x.TRONGLUONGXUAT, x.DON_GIA_XUAT
         FROM phieuxuatban p
         LEFT JOIN nhanvien n ON n.MANV = p.MANV
         JOIN ctxuatban x ON x.MAPXB = p.MAPXB
         WHERE p.MAPXB = ?'
    );

    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$row) {
        exit('Không tìm thấy phiếu.');
    }

    wordReceipt(
        'phieu_xuat_ban_' . $id,
        'PHIẾU XUẤT BÁN HEO',
        [
            'Mã phiếu' => '#' . $id,
            'Ngày xuất' => $row['NGAYXUAT'],
            'Người lập phiếu' => $row['TENNV'] ?? 'Chưa ghi nhận',
            'Đợt nuôi' => '#' . $row['MADOT'],
            'Tổng tiền' => number_format(
                (float)$row['TONGTIENXUATBAN'],
                0,
                ',',
                '.'
            ) . ' đ'
        ],
        ['Số lượng', 'Trọng lượng', 'Đơn giá/kg', 'Thành tiền'],
        [[
            $row['SOLUONGXUATBAN'] . ' con',
            number_format((float)$row['TRONGLUONGXUAT'], 2, ',', '.') . ' kg',
            number_format((float)$row['DON_GIA_XUAT'], 0, ',', '.') . ' đ',
            number_format((float)$row['TONGTIENXUATBAN'], 0, ',', '.') . ' đ'
        ]]
    );
}

/* ==================== LƯU PHIẾU ==================== */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['save_xuat'])
) {
    $maDot = (int)($_POST['madot'] ?? 0);
    $maNhanVien = (int)($_POST['manv'] ?? 0);
    $ngayXuat = trim($_POST['ngayxuat'] ?? '');
    $soLuong = (int)($_POST['soluong'] ?? 0);
    $trongLuong = (float)($_POST['trongluong'] ?? 0);
    $donGia = normalizeMoney((string)($_POST['dongia'] ?? ''));
    $phanLoai = 'Heo thịt';

    if (
        $maDot <= 0 || $maNhanVien <= 0 || $ngayXuat === ''
        || $soLuong <= 0 || $trongLuong <= 0 || $donGia <= 0
    ) {
        $notice = [
            'type' => 'danger',
            'message' => 'Nhập đầy đủ người lập, số lượng, trọng lượng và đơn giá.'
        ];
    } else {
        mysqli_begin_transaction($conn);

        try {
            $stmt = mysqli_prepare(
                $conn,
                "SELECT d.MACHUONG, d.SOLUONGHEO, d.TRANGTHAI,
                        h.MAHEO, h.TRONGLUONG
                 FROM dotnuoi d
                 JOIN heo h ON h.MADOT = d.MADOT
                 WHERE d.MADOT = ?
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param($stmt, 'i', $maDot);
            mysqli_stmt_execute($stmt);
            $info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if (!$info || $info['TRANGTHAI'] !== 'Đang nuôi') {
                throw new RuntimeException(
                    'Đợt nuôi không hoạt động hoặc không còn đàn heo.'
                );
            }

            $stmt = mysqli_prepare(
                $conn,
                'SELECT COALESCE(SUM(SOLUONGXUATBAN), 0) AS SL
                 FROM ctxuatban
                 WHERE MADOT = ?'
            );

            mysqli_stmt_bind_param($stmt, 'i', $maDot);
            mysqli_stmt_execute($stmt);

            $daBan = (int)(
                mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['SL'] ?? 0
            );

            $conLai = (int)$info['SOLUONGHEO'] - $daBan;

            if ($soLuong > $conLai) {
                throw new RuntimeException("Chỉ còn {$conLai} con để xuất bán.");
            }

            $trongLuongConLaiTrongHeThong = (float)$info['TRONGLUONG'];

            /*
             * Nếu chỉ bán một phần đàn thì không được xuất vượt quá
             * trọng lượng còn lại đang lưu trong hệ thống.
             *
             * Nếu bán hết toàn bộ số heo còn lại, trọng lượng nhập vào
             * là trọng lượng cân thực tế lúc bán nên được phép khác với
             * trọng lượng ước tính đang lưu.
             */
            if (
                $soLuong < $conLai
                && $trongLuong > $trongLuongConLaiTrongHeThong
            ) {
                throw new RuntimeException(
                    'Chỉ còn '
                    . number_format(
                        $trongLuongConLaiTrongHeThong,
                        2,
                        ',',
                        '.'
                    )
                    . ' kg. Trọng lượng xuất không được vượt số này.'
                );
            }

            $thanhTien = $trongLuong * $donGia;

            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO phieuxuatban
                    (NGAYXUAT, TONGTIENXUATBAN, MANV)
                 VALUES (?, ?, ?)'
            );

            mysqli_stmt_bind_param(
                $stmt,
                'sdi',
                $ngayXuat,
                $thanhTien,
                $maNhanVien
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException(mysqli_stmt_error($stmt));
            }

            $maPhieu = mysqli_insert_id($conn);

            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO ctxuatban
                    (MAPXB, MADOT, PHANLOAIHEO, SOLUONGXUATBAN,
                     TRONGLUONGXUAT, DON_GIA_XUAT, THANHTIENXUAT)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            mysqli_stmt_bind_param(
                $stmt,
                'iisiddd',
                $maPhieu,
                $maDot,
                $phanLoai,
                $soLuong,
                $trongLuong,
                $donGia,
                $thanhTien
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException(mysqli_stmt_error($stmt));
            }

            /*
             * Nếu bán hết số heo còn lại thì tổng trọng lượng đàn còn lại bằng 0.
             * Nếu chỉ bán một phần thì lấy trọng lượng hiện tại trừ trọng lượng xuất.
             */
            if ($soLuong === $conLai) {
                $kgConLai = 0;
                $trangThaiHeo = 'Đã xuất bán';
            } else {
                $kgConLai = (float)$info['TRONGLUONG'] - $trongLuong;
                $trangThaiHeo = 'Đang nuôi';
            }

            $stmt = mysqli_prepare(
                $conn,
                'UPDATE heo
                 SET TRONGLUONG = ?, TRANGTHAI = ?
                 WHERE MAHEO = ?'
            );

            mysqli_stmt_bind_param(
                $stmt,
                'dsi',
                $kgConLai,
                $trangThaiHeo,
                $info['MAHEO']
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException(mysqli_stmt_error($stmt));
            }

            if ($soLuong === $conLai) {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE dotnuoi
                     SET TRANGTHAI = 'Đã xuất bán',
                         NGAYXUATTHUCTE = ?
                     WHERE MADOT = ?"
                );

                mysqli_stmt_bind_param($stmt, 'si', $ngayXuat, $maDot);
                mysqli_stmt_execute($stmt);

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE chuongnuoi
                     SET TRANGTHAI = 'Trống'
                     WHERE MACHUONG = ?"
                );

                mysqli_stmt_bind_param($stmt, 'i', $info['MACHUONG']);
                mysqli_stmt_execute($stmt);
            }

            mysqli_commit($conn);

            $notice = [
                'type' => 'success',
                'message' => 'Đã lưu phiếu xuất bán và cập nhật đàn heo.'
            ];
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $notice = [
                'type' => 'danger',
                'message' => $e->getMessage()
            ];
        }
    }
}

/* ==================== HỦY PHIẾU ==================== */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['delete_xuat'])
) {
    $maPhieu = (int)($_POST['mapxb'] ?? 0);

    mysqli_begin_transaction($conn);

    try {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT MADOT, SOLUONGXUATBAN, TRONGLUONGXUAT
             FROM ctxuatban
             WHERE MAPXB = ?
             FOR UPDATE'
        );

        mysqli_stmt_bind_param($stmt, 'i', $maPhieu);
        mysqli_stmt_execute($stmt);
        $chiTiet = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$chiTiet) {
            throw new RuntimeException('Không tìm thấy phiếu bán.');
        }

        $stmt = mysqli_prepare(
            $conn,
            'DELETE FROM phieuxuatban WHERE MAPXB = ?'
        );

        mysqli_stmt_bind_param($stmt, 'i', $maPhieu);
        mysqli_stmt_execute($stmt);

        $trangThai = 'Đang nuôi';

        $stmt = mysqli_prepare(
            $conn,
            'UPDATE heo
             SET TRONGLUONG = TRONGLUONG + ?,
                 TRANGTHAI = ?
             WHERE MADOT = ?'
        );

        mysqli_stmt_bind_param(
            $stmt,
            'dsi',
            $chiTiet['TRONGLUONGXUAT'],
            $trangThai,
            $chiTiet['MADOT']
        );

        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE dotnuoi d
             JOIN chuongnuoi c ON c.MACHUONG = d.MACHUONG
             SET d.TRANGTHAI = 'Đang nuôi',
                 d.NGAYXUATTHUCTE = NULL,
                 c.TRANGTHAI = 'Đang nuôi'
             WHERE d.MADOT = ?"
        );

        mysqli_stmt_bind_param($stmt, 'i', $chiTiet['MADOT']);
        mysqli_stmt_execute($stmt);

        mysqli_commit($conn);

        $notice = [
            'type' => 'success',
            'message' => 'Đã hủy phiếu bán và khôi phục trạng thái đợt nuôi.'
        ];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        $notice = [
            'type' => 'danger',
            'message' => $e->getMessage()
        ];
    }
}

/* ==================== DỮ LIỆU HIỂN THỊ ==================== */
$dots = mysqli_query(
    $conn,
    "SELECT d.MADOT, d.SOLUONGHEO, c.MACHUONG, c.KHUVUC,
            COALESCE(h.TRONGLUONG, 0) AS KG,
            d.SOLUONGHEO - COALESCE(
                (SELECT SUM(x.SOLUONGXUATBAN)
                 FROM ctxuatban x
                 WHERE x.MADOT = d.MADOT),
                0
            ) AS CONLAI
     FROM dotnuoi d
     JOIN chuongnuoi c ON c.MACHUONG = d.MACHUONG
     JOIN heo h ON h.MADOT = d.MADOT
     WHERE d.TRANGTHAI = 'Đang nuôi'
     ORDER BY d.MADOT DESC"
);

$nhanViens = mysqli_query(
    $conn,
    'SELECT MANV, TENNV
     FROM nhanvien
     WHERE TRANGTHAI = 1
     ORDER BY TENNV'
);

$history = mysqli_query(
    $conn,
    'SELECT p.MAPXB, p.NGAYXUAT, p.TONGTIENXUATBAN,
            n.TENNV, x.MADOT, x.SOLUONGXUATBAN,
            x.TRONGLUONGXUAT, x.DON_GIA_XUAT
     FROM phieuxuatban p
     LEFT JOIN nhanvien n ON n.MANV = p.MANV
     JOIN ctxuatban x ON x.MAPXB = p.MAPXB
     ORDER BY p.NGAYXUAT DESC, p.MAPXB DESC'
);

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">
        <i class="fas fa-file-invoice-dollar text-success me-2"></i>
        PHIẾU XUẤT BÁN HEO
    </h4>
</div>

<?php if ($notice['message']): ?>
    <div class="alert alert-<?= htmlspecialchars($notice['type']) ?>">
        <?= htmlspecialchars($notice['message']) ?>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h5 class="fw-bold text-success mb-3">Lập phiếu xuất bán</h5>

        <form method="post" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Chuồng / Đợt nuôi</label>
                <select class="form-select" name="madot" id="madot" required>
                    <option value="">-- Chọn chuồng và đợt nuôi --</option>
                    <?php while ($dot = mysqli_fetch_assoc($dots)): ?>
                        <option
                            value="<?= (int)$dot['MADOT'] ?>"
                            data-conlai="<?= (int)$dot['CONLAI'] ?>"
                            data-kg="<?= htmlspecialchars((string)$dot['KG']) ?>"
                            <?= ((int)($_POST['madot'] ?? 0) === (int)$dot['MADOT'])
                                ? 'selected'
                                : '' ?>
                        >
                            Đợt #<?= (int)$dot['MADOT'] ?>
                            — Chuồng <?= htmlspecialchars((string)$dot['KHUVUC']) ?>
                            — còn <?= (int)$dot['CONLAI'] ?> con
                            — <?= number_format((float)$dot['KG'], 2, ',', '.') ?> kg
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Người lập phiếu</label>
                <select class="form-select" name="manv" required>
                    <option value="">-- Chọn người lập --</option>
                    <?php while ($nv = mysqli_fetch_assoc($nhanViens)): ?>
                        <option
                            value="<?= (int)$nv['MANV'] ?>"
                            <?= ((int)($_POST['manv'] ?? 0) === (int)$nv['MANV'])
                                ? 'selected'
                                : '' ?>
                        >
                            <?= htmlspecialchars((string)$nv['TENNV']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Ngày bán</label>
                <input
                    type="date"
                    class="form-control"
                    name="ngayxuat"
                    value="<?= htmlspecialchars($_POST['ngayxuat'] ?? date('Y-m-d')) ?>"
                    required
                >
            </div>

            <div class="col-md-2">
                <label class="form-label">Số lượng bán</label>
                <input
                    type="number"
                    class="form-control"
                    name="soluong"
                    id="soluong"
                    min="1"
                    placeholder="Ví dụ: 10"
                    value="<?= htmlspecialchars($_POST['soluong'] ?? '') ?>"
                    required
                >
            </div>

            <div class="col-md-2">
                <label class="form-label">Tổng kg xuất</label>
                <input
                    type="number"
                    class="form-control"
                    name="trongluong"
                    id="trongluong"
                    min="0.01"
                    step="0.01"
                    placeholder="Ví dụ: 850"
                    value="<?= htmlspecialchars($_POST['trongluong'] ?? '') ?>"
                    required
                >
                <div class="form-hint" id="weight-hint">
                    Chọn đợt nuôi để xem tổng kg còn lại.
                </div>
            </div>

            <div class="col-md-1">
                <label class="form-label">Đơn giá/kg</label>
                <input
                    type="text"
                    class="form-control"
                    name="dongia"
                    id="dongia"
                    inputmode="numeric"
                    placeholder="65000"
                    value="<?= htmlspecialchars($_POST['dongia'] ?? '') ?>"
                    required
                >
                <div class="form-hint">
                    Nhập 65000, hệ thống sẽ hiện 65.000.
                </div>
            </div>

            <div class="col-12 text-end">
                <button
                    type="submit"
                    class="btn btn-success"
                    name="save_xuat"
                >
                    Xác nhận bán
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
                        <th>Phiếu trong ngày</th>
                        <th>Ngày</th>
                        <th>Người lập</th>
                        <th>Đợt</th>
                        <th class="text-center">Số con</th>
                        <th class="text-end">Tổng kg</th>
                        <th class="text-end">Đơn giá/kg</th>
                        <th class="text-end">Thành tiền</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $currentDate = ''; $dailyNumber = 0; ?>
                    <?php while ($row = mysqli_fetch_assoc($history)): ?>
                        <?php if ($currentDate !== $row['NGAYXUAT']): ?>
                            <?php
                            $currentDate = $row['NGAYXUAT'];
                            $dailyNumber = 0;
                            ?>
                            <tr class="table-success">
                                <td colspan="9" class="fw-bold">
                                    <i class="fas fa-calendar-day me-2"></i>
                                    Ngày <?= date('d/m/Y', strtotime($currentDate)) ?>
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php $dailyNumber++; ?>

                        <tr>
                            <td class="fw-bold">Phiếu <?= $dailyNumber ?></td>
                            <td><?= htmlspecialchars((string)$row['NGAYXUAT']) ?></td>
                            <td>
                                <?= htmlspecialchars(
                                    (string)($row['TENNV'] ?? 'Chưa ghi nhận')
                                ) ?>
                            </td>
                            <td>Đợt #<?= (int)$row['MADOT'] ?></td>
                            <td class="text-center">
                                <?= (int)$row['SOLUONGXUATBAN'] ?>
                            </td>
                            <td class="text-end">
                                <?= number_format(
                                    (float)$row['TRONGLUONGXUAT'],
                                    2,
                                    ',',
                                    '.'
                                ) ?> kg
                            </td>
                            <td class="text-end">
                                <?= number_format(
                                    (float)$row['DON_GIA_XUAT'],
                                    0,
                                    ',',
                                    '.'
                                ) ?> đ
                            </td>
                            <td class="text-end fw-bold text-success">
                                <?= number_format(
                                    (float)$row['TONGTIENXUATBAN'],
                                    0,
                                    ',',
                                    '.'
                                ) ?> đ
                            </td>
                            <td>
                                <a
                                    class="btn btn-sm btn-outline-primary"
                                    href="?word=<?= (int)$row['MAPXB'] ?>"
                                >
                                    Word
                                </a>

                                <form
                                    class="d-inline"
                                    method="post"
                                    onsubmit="return confirm('Hủy phiếu bán này?')"
                                >
                                    <input
                                        type="hidden"
                                        name="mapxb"
                                        value="<?= (int)$row['MAPXB'] ?>"
                                    >
                                    <button
                                        class="btn btn-sm btn-outline-danger"
                                        name="delete_xuat"
                                    >
                                        Hủy
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const priceInput = document.getElementById('dongia');
    const batchSelect = document.getElementById('madot');
    const quantityInput = document.getElementById('soluong');
    const weightInput = document.getElementById('trongluong');
    const weightHint = document.getElementById('weight-hint');

    function updateBatchLimits() {
        if (!batchSelect || !batchSelect.selectedOptions.length) {
            return;
        }

        const option = batchSelect.selectedOptions[0];
        const remainingPigs = Number(option.dataset.conlai || 0);
        const remainingWeight = Number(option.dataset.kg || 0);

        if (quantityInput) {
            quantityInput.max = remainingPigs > 0 ? remainingPigs : '';
        }

        if (weightInput) {
            weightInput.max = remainingWeight > 0 ? remainingWeight : '';
        }

        if (weightHint) {
            if (remainingWeight > 0) {
                weightHint.textContent =
                    'Đàn hiện còn ' +
                    remainingWeight.toLocaleString('vi-VN', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 2
                    }) +
                    ' kg. Tổng kg xuất không được vượt số này.';
            } else {
                weightHint.textContent =
                    'Chọn đợt nuôi để xem tổng kg còn lại.';
            }
        }
    }

    if (batchSelect) {
        batchSelect.addEventListener('change', updateBatchLimits);
        updateBatchLimits();
    }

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