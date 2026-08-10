<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/word_receipt.php';
require_once __DIR__ . '/../includes/activity_log.php';

$page_title = 'Nhập kho vật tư';
$notice = ['type' => '', 'message' => ''];

if (isset($_GET['word'])) {
    $id = (int)$_GET['word'];
    $stmt = mysqli_prepare($conn, 'SELECT p.MAPN,p.NGAYNHAP,n.TENNV,c.SOLUONGNHAP,c.DONGIANHAP,c.NGAYSX,c.NGAYHSD,v.TENVT,d.TENDVT FROM phieunhapvattu p LEFT JOIN nhanvien n ON n.MANV=p.MANV JOIN ctphieunhapvattu c ON c.MAPN=p.MAPN JOIN vattu v ON v.MAVT=c.MAVT LEFT JOIN donvitinh d ON d.MADVT=v.MADVT WHERE p.MAPN=?');
    mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt); $result = mysqli_stmt_get_result($stmt);
    $details = null; $lines = [];
    while ($row = mysqli_fetch_assoc($result)) { $details = $row; $lines[] = [$row['TENVT'], number_format((float)$row['SOLUONGNHAP'], 2, ',', '.'), $row['TENDVT'] ?? '', number_format((float)$row['DONGIANHAP'], 0, ',', '.') . ' đ', $row['NGAYSX'] ?? '', $row['NGAYHSD'] ?? '']; }
    if (!$details) exit('Không tìm thấy phiếu nhập.');
    wordReceipt('phieu_nhap_' . $id, 'PHIẾU NHẬP KHO VẬT TƯ', ['Mã phiếu' => '#' . $id, 'Ngày lập phiếu' => $details['NGAYNHAP'], 'Người lập' => $details['TENNV'] ?? 'Chưa ghi nhận'], ['Vật tư', 'Số lượng', 'Đơn vị', 'Đơn giá', 'Ngày sản xuất', 'Hạn sử dụng'], $lines);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_nhap'])) {
    $id = (int)($_POST['mapn'] ?? 0); mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, 'SELECT MAVT,SOLUONGNHAP FROM ctphieunhapvattu WHERE MAPN=? FOR UPDATE'); mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt); $items = mysqli_stmt_get_result($stmt);
        if (!mysqli_num_rows($items)) throw new RuntimeException('Không tìm thấy phiếu nhập.');
        while ($item = mysqli_fetch_assoc($items)) { $update = mysqli_prepare($conn, 'UPDATE vattu SET SOLUONGTON=GREATEST(0,SOLUONGTON-?) WHERE MAVT=?'); mysqli_stmt_bind_param($update, 'di', $item['SOLUONGNHAP'], $item['MAVT']); mysqli_stmt_execute($update); }
        $stmt = mysqli_prepare($conn, 'DELETE FROM chitietvattu WHERE maPN=?'); mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt);
        $stmt = mysqli_prepare($conn, 'DELETE FROM phieunhapvattu WHERE MAPN=?'); mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt);
        writeActivityLog($conn, "Xóa phiếu nhập kho #$id"); mysqli_commit($conn);
        $notice = ['type' => 'success', 'message' => 'Đã xóa phiếu nhập và hoàn lại tồn kho.'];
    } catch (Throwable $e) { mysqli_rollback($conn); $notice = ['type' => 'danger', 'message' => $e->getMessage()]; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_nhap'])) {
    $manv = (int)($_POST['manv'] ?? 0); $ngayNhap = $_POST['ngaynhap'] ?? '';
    $mavts = $_POST['mavt'] ?? []; $soLuongs = $_POST['soluong'] ?? []; $donGias = $_POST['dongia'] ?? []; $ngaySXs = $_POST['ngaysx'] ?? []; $ngayHSDs = $_POST['ngayhsd'] ?? [];
    $lines = [];
    foreach ($mavts as $index => $mavt) {
        $mavt = (int)$mavt; $qty = (float)($soLuongs[$index] ?? 0); $price = (float)($donGias[$index] ?? 0); $sx = $ngaySXs[$index] ?: null; $hsd = $ngayHSDs[$index] ?: null;
        if (!$mavt || $qty <= 0 || $price < 0 || ($sx && $hsd && $hsd <= $sx)) { $lines = []; break; }
        $lines[] = compact('mavt', 'qty', 'price', 'sx', 'hsd');
    }
    if (!$manv || !$ngayNhap || empty($lines)) $notice = ['type' => 'danger', 'message' => 'Vui lòng nhập đầy đủ thông tin phiếu và các dòng vật tư hợp lệ.'];
    else {
        mysqli_begin_transaction($conn);
        try {
            $stmt = mysqli_prepare($conn, 'INSERT INTO phieunhapvattu (NGAYNHAP,MANV) VALUES (?,?)'); mysqli_stmt_bind_param($stmt, 'si', $ngayNhap, $manv); mysqli_stmt_execute($stmt); $maPN = mysqli_insert_id($conn);
            $detailStmt = mysqli_prepare($conn, 'INSERT INTO ctphieunhapvattu (MAPN,MAVT,SOLUONGNHAP,DONGIANHAP,NGAYSX,NGAYHSD) VALUES (?,?,?,?,?,?)');
            $lotStmt = mysqli_prepare($conn, 'INSERT INTO chitietvattu (maVT,maPN,soLuongNhap,soLuongTonCTVT,donGiaNhap,ngaySX,ngayHSD) VALUES (?,?,?,?,?,?,?)');
            $stockStmt = mysqli_prepare($conn, 'UPDATE vattu SET SOLUONGTON=SOLUONGTON+?,DONGIABUON=? WHERE MAVT=?');
            foreach ($lines as $line) {
                mysqli_stmt_bind_param($detailStmt, 'iiddss', $maPN, $line['mavt'], $line['qty'], $line['price'], $line['sx'], $line['hsd']); mysqli_stmt_execute($detailStmt);
                mysqli_stmt_bind_param($lotStmt, 'iidddss', $line['mavt'], $maPN, $line['qty'], $line['qty'], $line['price'], $line['sx'], $line['hsd']); mysqli_stmt_execute($lotStmt);
                mysqli_stmt_bind_param($stockStmt, 'ddi', $line['qty'], $line['price'], $line['mavt']); mysqli_stmt_execute($stockStmt);
            }
            writeActivityLog($conn, "Nhập kho phiếu #$maPN với " . count($lines) . ' mặt hàng'); mysqli_commit($conn);
            $notice = ['type' => 'success', 'message' => "Đã lưu phiếu nhập #$maPN với " . count($lines) . ' mặt hàng.'];
        } catch (Throwable $e) { mysqli_rollback($conn); $notice = ['type' => 'danger', 'message' => $e->getMessage()]; }
    }
}

$vatTuResult = mysqli_query($conn, 'SELECT MAVT,TENVT FROM vattu ORDER BY TENVT');
$vatTus = mysqli_fetch_all($vatTuResult, MYSQLI_ASSOC);
$nhanViens = mysqli_query($conn, 'SELECT MANV,TENNV FROM nhanvien WHERE TRANGTHAI=1 ORDER BY TENNV');
$history = mysqli_query($conn, 'SELECT p.MAPN,p.NGAYNHAP,n.TENNV,COUNT(c.STTCTPN) AS SOMATHANG,SUM(c.SOLUONGNHAP*c.DONGIANHAP) AS TONGTIEN FROM phieunhapvattu p LEFT JOIN nhanvien n ON n.MANV=p.MANV JOIN ctphieunhapvattu c ON c.MAPN=p.MAPN GROUP BY p.MAPN,p.NGAYNHAP,n.TENNV ORDER BY p.NGAYNHAP DESC,p.MAPN DESC');
include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/navbar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4"><h4 class="fw-bold mb-0"><i class="fas fa-truck-loading text-success me-2"></i>NHẬP KHO VẬT TƯ</h4></div>
<?php if ($notice['message']): ?><div class="alert alert-<?= htmlspecialchars($notice['type']) ?>"><?= htmlspecialchars($notice['message']) ?></div><?php endif; ?>

<form method="post" id="importForm">
    <div class="card border-0 shadow-sm mb-3"><div class="card-body"><h5 class="fw-bold text-success mb-3">Thông tin phiếu nhập</h5><div class="row g-3"><div class="col-md-4"><label class="form-label">Người lập phiếu</label><select class="form-select" name="manv" required><option value="">-- Chọn người lập --</option><?php while ($nv = mysqli_fetch_assoc($nhanViens)): ?><option value="<?= (int)$nv['MANV'] ?>"><?= htmlspecialchars((string)$nv['TENNV']) ?></option><?php endwhile; ?></select></div><div class="col-md-4"><label class="form-label">Ngày lập phiếu / Ngày nhập</label><input type="date" class="form-control" name="ngaynhap" value="<?= date('Y-m-d') ?>" required></div><div class="col-md-4"><div class="form-hint pt-4">Một phiếu có thể nhập nhiều loại vật tư và mỗi loại được lưu thành một lô kho riêng.</div></div></div></div></div>
    <div class="card border-0 shadow-sm"><div class="card-body"><div class="d-flex justify-content-between align-items-center mb-3"><h5 class="fw-bold text-success mb-0">Danh sách vật tư nhập</h5><button type="button" id="addLine" class="btn btn-outline-primary btn-sm"><i class="fas fa-plus me-1"></i>Thêm vật tư</button></div><div class="table-responsive"><table class="table table-hover align-middle" id="importLines"><thead><tr><th>Vật tư</th><th style="width:140px">Số lượng</th><th style="width:160px">Đơn giá nhập</th><th style="width:165px">Ngày sản xuất</th><th style="width:165px">Hạn sử dụng</th><th style="width:70px"></th></tr></thead><tbody></tbody></table></div><div class="text-end"><button class="btn btn-success" name="save_nhap"><i class="fas fa-save me-1"></i>Lưu phiếu nhập kho</button></div></div></div>
</form>
<template id="importLineTemplate"><tr><td><select class="form-select" name="mavt[]" required><option value="">-- Chọn vật tư --</option><?php foreach ($vatTus as $vt): ?><option value="<?= (int)$vt['MAVT'] ?>"><?= htmlspecialchars((string)$vt['TENVT']) ?></option><?php endforeach; ?></select></td><td><input type="number" class="form-control" name="soluong[]" min="0.01" step="0.01" placeholder="Ví dụ: 50" required></td><td><input type="number" class="form-control" name="dongia[]" min="0" step="1000" placeholder="Ví dụ: 350000" required></td><td><input type="date" class="form-control" name="ngaysx[]"></td><td><input type="date" class="form-control" name="ngayhsd[]"></td><td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm remove-line"><i class="fas fa-trash"></i></button></td></tr></template>

<div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Phiếu trong ngày</th><th>Ngày lập</th><th>Người lập</th><th class="text-center">Số mặt hàng</th><th class="text-end">Tổng tiền</th><th></th></tr></thead><tbody><?php $currentDate = ''; $dailyNumber = 0; while ($row = mysqli_fetch_assoc($history)): ?><?php if ($currentDate !== $row['NGAYNHAP']): $currentDate = $row['NGAYNHAP']; $dailyNumber = 0; ?><tr class="table-success"><td colspan="6" class="fw-bold"><i class="fas fa-calendar-day me-2"></i>Ngày <?= date('d/m/Y', strtotime($currentDate)) ?></td></tr><?php endif; $dailyNumber++; ?><tr><td class="fw-bold">Phiếu <?= $dailyNumber ?></td><td><?= htmlspecialchars((string)$row['NGAYNHAP']) ?></td><td><?= htmlspecialchars((string)($row['TENNV'] ?? '')) ?></td><td class="text-center"><?= (int)$row['SOMATHANG'] ?></td><td class="text-end fw-bold"><?= number_format((float)$row['TONGTIEN'], 0, ',', '.') ?> đ</td><td><a class="btn btn-sm btn-outline-primary" href="?word=<?= (int)$row['MAPN'] ?>">Word</a> <form class="d-inline" method="post" onsubmit="return confirm('Xóa phiếu nhập và hoàn lại tồn kho?')"><input type="hidden" name="mapn" value="<?= (int)$row['MAPN'] ?>"><button class="btn btn-sm btn-outline-danger" name="delete_nhap">Xóa</button></form></td></tr><?php endwhile; ?></tbody></table></div></div></div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const body = document.querySelector('#importLines tbody'); const template = document.getElementById('importLineTemplate');
    function addLine() { body.appendChild(template.content.cloneNode(true)); }
    document.getElementById('addLine').addEventListener('click', addLine);
    body.addEventListener('click', function (event) { if (event.target.closest('.remove-line')) { const rows = body.querySelectorAll('tr'); if (rows.length > 1) event.target.closest('tr').remove(); } });
    body.addEventListener('change', function (event) {
        if (!event.target.matches('input[name="ngaysx[]"]')) return;
        const row = event.target.closest('tr'); const expiry = row.querySelector('input[name="ngayhsd[]"]');
        expiry.min = event.target.value;
        if (expiry.value && expiry.value <= event.target.value) { expiry.value = ''; }
    });
    addLine();
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
