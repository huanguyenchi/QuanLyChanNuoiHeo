<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/word_receipt.php';
require_once __DIR__ . '/../includes/activity_log.php';

$page_title = 'Xuất dùng vật tư';
$notice = ['type' => '', 'message' => ''];

if (isset($_GET['word'])) {
    $id = (int)$_GET['word'];
    $stmt = mysqli_prepare(
        $conn,
        'SELECT
            p.MAPSD,
            p.NGAYSUDUNG,
            p.MADOT,
            c.KHUVUC,
            ct.SOLUONGXUAT,
            ct.ghiChu,
            l.maCTVatTu,
            l.ngaySX,
            l.ngayHSD,
            l.donGiaNhap,
            v.TENVT,
            d.TENDVT
         FROM phieusudungvattu p
         JOIN ctphieusudung ct
            ON ct.MAPSD = p.MAPSD
         JOIN chitietvattu l
            ON l.maCTVatTu = ct.maCTVatTu
         JOIN vattu v
            ON v.MAVT = l.maVT
         LEFT JOIN donvitinh d
            ON d.MADVT = v.MADVT
         LEFT JOIN dotnuoi dn
            ON dn.MADOT = p.MADOT
         LEFT JOIN chuongnuoi c
            ON c.MACHUONG = dn.MACHUONG
         WHERE p.MAPSD = ?
         ORDER BY l.ngaySX IS NULL, l.ngaySX, l.maCTVatTu'
    );
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $head = null;
    $lines = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $head = $row;

        $soLuong = (float)$row['SOLUONGXUAT'];
        $donGia = (float)$row['donGiaNhap'];
        $thanhTien = $soLuong * $donGia;

        $lines[] = [
            $row['TENVT'],
            'Lô #' . $row['maCTVatTu'],
            !empty($row['ngaySX'])
                ? date('d/m/Y', strtotime($row['ngaySX']))
                : '',
            number_format($donGia, 0, ',', '.') . ' đ',
            number_format($soLuong, 2, ',', '.'),
            number_format($thanhTien, 0, ',', '.') . ' đ',
            $row['TENDVT'] ?? '',
            $row['ghiChu'] ?? ''
        ];
    }

    if (!$head) {
        exit('Không tìm thấy phiếu xuất dùng.');
    }

    wordReceipt(
        'phieu_su_dung_' . $id,
        'PHIẾU XUẤT DÙNG VẬT TƯ',
        [
            'Mã phiếu' => '#' . $id,
            'Ngày sử dụng' => $head['NGAYSUDUNG'],
            'Đợt nuôi' => '#' . $head['MADOT'],
            'Chuồng' => $head['KHUVUC'] ?? '',
            'Phương pháp xuất' => 'FIFO - lô sản xuất trước được dùng trước'
        ],
        [
            'Vật tư',
            'Lô',
            'Ngày sản xuất',
            'Đơn giá lô',
            'Số lượng',
            'Thành tiền',
            'Đơn vị',
            'Ghi chú'
        ],
        $lines
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_psd'])) {
    $id = (int)($_POST['mapsd'] ?? 0); mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, 'SELECT l.maVT,ct.maCTVatTu,ct.SOLUONGXUAT FROM ctphieusudung ct JOIN chitietvattu l ON l.maCTVatTu=ct.maCTVatTu WHERE ct.MAPSD=? FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt); $items = mysqli_stmt_get_result($stmt);
        if (!mysqli_num_rows($items)) throw new RuntimeException('Không tìm thấy phiếu sử dụng.');
        while ($item = mysqli_fetch_assoc($items)) { $s=mysqli_prepare($conn,'UPDATE chitietvattu SET soLuongTonCTVT=soLuongTonCTVT+? WHERE maCTVatTu=?');mysqli_stmt_bind_param($s,'di',$item['SOLUONGXUAT'],$item['maCTVatTu']);mysqli_stmt_execute($s);$s=mysqli_prepare($conn,'UPDATE vattu SET SOLUONGTON=SOLUONGTON+? WHERE MAVT=?');mysqli_stmt_bind_param($s,'di',$item['SOLUONGXUAT'],$item['maVT']);mysqli_stmt_execute($s); }
        $stmt = mysqli_prepare($conn, 'DELETE FROM phieusudungvattu WHERE MAPSD=?'); mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt);
        writeActivityLog($conn, "Xóa phiếu sử dụng vật tư #$id"); mysqli_commit($conn); $notice=['type'=>'success','message'=>'Đã xóa phiếu và hoàn lại tồn kho.'];
    } catch (Throwable $e) { mysqli_rollback($conn); $notice=['type'=>'danger','message'=>$e->getMessage()]; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_psd'])) {
    $maDot = (int)($_POST['madot'] ?? 0); $ngay = $_POST['ngaysudung'] ?? ''; $ghiChu = trim($_POST['ghichu'] ?? '');
    $mavts = $_POST['mavt'] ?? []; $quantities = $_POST['soluongxuat'] ?? []; $lineTotals = [];
    foreach ($mavts as $index => $mavt) { $mavt=(int)$mavt; $qty=(float)($quantities[$index] ?? 0); if (!$mavt || $qty <= 0) { $lineTotals=[]; break; } $lineTotals[$mavt] = ($lineTotals[$mavt] ?? 0) + $qty; }
    $lines = []; foreach ($lineTotals as $mavt => $qty) $lines[] = ['mavt' => $mavt, 'qty' => $qty];
    if (!$maDot || !$ngay || empty($lines)) $notice=['type'=>'danger','message'=>'Vui lòng nhập đầy đủ thông tin phiếu và vật tư xuất dùng.'];
    else {
        mysqli_begin_transaction($conn);
        try {
            $stmt=mysqli_prepare($conn,"SELECT MADOT FROM dotnuoi WHERE MADOT=? AND TRANGTHAI='Đang nuôi' FOR UPDATE");mysqli_stmt_bind_param($stmt,'i',$maDot);mysqli_stmt_execute($stmt);if(!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)))throw new RuntimeException('Đợt nuôi không còn hoạt động.');
            $allocations=[];
            foreach($lines as $line) {
                /*
                 * FIFO: ưu tiên lô có ngày sản xuất cũ hơn.
                 * Nếu cùng ngày sản xuất thì lô có mã nhỏ hơn được dùng trước.
                 * Đơn giá được lấy đúng từ lô vật tư đã xuất.
                 */
                $stmt = mysqli_prepare(
                    $conn,
                    'SELECT
                        maCTVatTu,
                        soLuongTonCTVT,
                        donGiaNhap,
                        ngaySX
                     FROM chitietvattu
                     WHERE maVT = ?
                       AND soLuongTonCTVT > 0
                     ORDER BY
                        ngaySX IS NULL,
                        ngaySX ASC,
                        maCTVatTu ASC
                     FOR UPDATE'
                );
                mysqli_stmt_bind_param($stmt, 'i', $line['mavt']);
                mysqli_stmt_execute($stmt);
                $lots = mysqli_stmt_get_result($stmt);
                $remaining = $line['qty'];

                while ($lot = mysqli_fetch_assoc($lots)) {
                    $take = min(
                        $remaining,
                        (float)$lot['soLuongTonCTVT']
                    );

                    if ($take > 0) {
                        $allocations[] = [
                            $line['mavt'],
                            (int)$lot['maCTVatTu'],
                            $take
                        ];
                    }

                    $remaining -= $take;

                    if ($remaining <= 0) {
                        break;
                    }
                }
                if($remaining>0) throw new RuntimeException('Không đủ tồn kho cho một trong các vật tư đã chọn.');
            }
            $stmt=mysqli_prepare($conn,'INSERT INTO phieusudungvattu (NGAYSUDUNG,MADOT) VALUES (?,?)');mysqli_stmt_bind_param($stmt,'si',$ngay,$maDot);mysqli_stmt_execute($stmt);$maPSD=mysqli_insert_id($conn);
            $detailStmt=mysqli_prepare($conn,'INSERT INTO ctphieusudung (MAPSD,maCTVatTu,SOLUONGXUAT,ghiChu) VALUES (?,?,?,?)');$lotStmt=mysqli_prepare($conn,'UPDATE chitietvattu SET soLuongTonCTVT=soLuongTonCTVT-? WHERE maCTVatTu=?');$stockStmt=mysqli_prepare($conn,'UPDATE vattu SET SOLUONGTON=SOLUONGTON-? WHERE MAVT=?');
            foreach($allocations as [$maVT,$maCT,$qty]) { mysqli_stmt_bind_param($detailStmt,'iids',$maPSD,$maCT,$qty,$ghiChu);mysqli_stmt_execute($detailStmt);mysqli_stmt_bind_param($lotStmt,'di',$qty,$maCT);mysqli_stmt_execute($lotStmt);mysqli_stmt_bind_param($stockStmt,'di',$qty,$maVT);mysqli_stmt_execute($stockStmt); }
            writeActivityLog($conn,"Xuất dùng vật tư phiếu #$maPSD cho đợt #$maDot");mysqli_commit($conn);$notice=['type'=>'success','message'=>"Đã tạo phiếu xuất dùng #$maPSD."];
        } catch(Throwable $e) { mysqli_rollback($conn); $notice=['type'=>'danger','message'=>$e->getMessage()]; }
    }
}

$dots=mysqli_query($conn,"SELECT d.MADOT,c.KHUVUC FROM dotnuoi d LEFT JOIN chuongnuoi c ON c.MACHUONG=d.MACHUONG WHERE d.TRANGTHAI='Đang nuôi' ORDER BY d.MADOT DESC");
$vatTus=mysqli_fetch_all(mysqli_query($conn,'SELECT MAVT,TENVT,SOLUONGTON FROM vattu WHERE SOLUONGTON>0 ORDER BY TENVT'),MYSQLI_ASSOC);
$history=mysqli_query($conn,"SELECT p.MAPSD,p.NGAYSUDUNG,p.MADOT,c.KHUVUC,COUNT(ct.STTCTSD) SOMATHANG,SUM(ct.SOLUONGXUAT) TONGSL,MAX(ct.ghiChu) GHICHU FROM phieusudungvattu p JOIN ctphieusudung ct ON ct.MAPSD=p.MAPSD LEFT JOIN dotnuoi dn ON dn.MADOT=p.MADOT LEFT JOIN chuongnuoi c ON c.MACHUONG=dn.MACHUONG GROUP BY p.MAPSD,p.NGAYSUDUNG,p.MADOT,c.KHUVUC ORDER BY p.NGAYSUDUNG DESC,p.MAPSD DESC");
include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/navbar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4"><h4 class="fw-bold mb-0"><i class="fas fa-box-open text-success me-2"></i>XUẤT DÙNG VẬT TƯ</h4></div>
<?php if($notice['message']): ?><div class="alert alert-<?=htmlspecialchars($notice['type'])?>"><?=htmlspecialchars($notice['message'])?></div><?php endif; ?>
<form method="post"><div class="card border-0 shadow-sm mb-3"><div class="card-body"><h5 class="fw-bold text-success mb-3">Thông tin phiếu xuất dùng</h5><div class="row g-3"><div class="col-md-4"><label class="form-label">Đợt nuôi nhận vật tư</label><select class="form-select" name="madot" required><option value="">-- Chọn đợt nuôi --</option><?php while($dot=mysqli_fetch_assoc($dots)):?><option value="<?= (int)$dot['MADOT'] ?>">Đợt #<?= (int)$dot['MADOT'] ?> — <?=htmlspecialchars((string)$dot['KHUVUC'])?></option><?php endwhile;?></select></div><div class="col-md-3"><label class="form-label">Ngày sử dụng</label><input type="date" class="form-control" name="ngaysudung" value="<?=date('Y-m-d')?>" required></div><div class="col-md-5"><label class="form-label">Ghi chú chung</label><input class="form-control" name="ghichu" placeholder="Ví dụ: Cám và thuốc định kỳ buổi sáng"></div></div></div></div>
<div class="card border-0 shadow-sm"><div class="card-body"><div class="d-flex justify-content-between align-items-center mb-2"><h5 class="fw-bold text-success mb-0">Danh sách vật tư xuất dùng</h5><button type="button" id="addUseLine" class="btn btn-outline-primary btn-sm"><i class="fas fa-plus me-1"></i>Thêm vật tư</button></div><div class="alert alert-info py-2 mb-3">
    Hệ thống xuất kho theo FIFO: lô có ngày sản xuất cũ hơn sẽ được sử dụng trước.
    Ví dụ, lô cũ giá 35.000 đ còn tồn sẽ được dùng hết trước khi chuyển sang lô mới giá 50.000 đ.
</div><div class="table-responsive"><table class="table table-hover" id="useLines"><thead><tr><th>Vật tư</th><th style="width:180px">Số lượng xuất</th><th style="width:80px"></th></tr></thead><tbody></tbody></table></div><div class="text-end"><button class="btn btn-success" name="save_psd"><i class="fas fa-check me-1"></i>Xác nhận xuất kho</button></div></div></div></form>
<template id="useLineTemplate"><tr><td><select class="form-select" name="mavt[]" required><option value="">-- Chọn vật tư --</option><?php foreach($vatTus as $vt):?><option value="<?= (int)$vt['MAVT'] ?>"><?=htmlspecialchars((string)$vt['TENVT'])?> (tồn <?=number_format((float)$vt['SOLUONGTON'],2,',','.')?>)</option><?php endforeach;?></select></td><td><input type="number" class="form-control" name="soluongxuat[]" min="0.01" step="0.01" placeholder="Ví dụ: 25" required></td><td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm remove-use-line"><i class="fas fa-trash"></i></button></td></tr></template>
<div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Phiếu trong ngày</th><th>Ngày dùng</th><th>Đợt / Chuồng</th><th class="text-center">Số mặt hàng</th><th class="text-center">Tổng SL</th><th>Ghi chú</th><th></th></tr></thead><tbody><?php $currentDate=''; $dailyNumber=0; while($row=mysqli_fetch_assoc($history)):?><?php if($currentDate!==$row['NGAYSUDUNG']):$currentDate=$row['NGAYSUDUNG'];$dailyNumber=0;?><tr class="table-success"><td colspan="7" class="fw-bold"><i class="fas fa-calendar-day me-2"></i>Ngày <?=date('d/m/Y',strtotime($currentDate))?></td></tr><?php endif;$dailyNumber++;?><tr><td class="fw-bold">Phiếu <?= $dailyNumber ?></td><td><?=htmlspecialchars((string)$row['NGAYSUDUNG'])?></td><td>Đợt #<?= (int)$row['MADOT']?> — <?=htmlspecialchars((string)($row['KHUVUC']??''))?></td><td class="text-center"><?= (int)$row['SOMATHANG']?></td><td class="text-center"><?=number_format((float)$row['TONGSL'],2,',','.')?></td><td><?=htmlspecialchars((string)($row['GHICHU']??''))?></td><td><a class="btn btn-sm btn-outline-primary" href="?word=<?= (int)$row['MAPSD']?>">Word</a> <form class="d-inline" method="post" onsubmit="return confirm('Xóa phiếu và hoàn lại tồn kho?')"><input type="hidden" name="mapsd" value="<?= (int)$row['MAPSD']?>"><button class="btn btn-sm btn-outline-danger" name="delete_psd">Xóa</button></form></td></tr><?php endwhile;?></tbody></table></div></div></div>
<script>document.addEventListener('DOMContentLoaded',function(){const body=document.querySelector('#useLines tbody'),tpl=document.getElementById('useLineTemplate');function add(){body.appendChild(tpl.content.cloneNode(true));}document.getElementById('addUseLine').addEventListener('click',add);body.addEventListener('click',e=>{if(e.target.closest('.remove-use-line')&&body.querySelectorAll('tr').length>1)e.target.closest('tr').remove();});add();});</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>