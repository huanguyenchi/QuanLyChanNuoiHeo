<?php
require_once __DIR__ . '/../auth.php'; require_once __DIR__ . '/../config.php';
$page_title='Nhật ký hệ thống';
$logs=mysqli_query($conn,'SELECT MANHATKY,NOIDUNG,NGAYTAO FROM nhatkyhethong ORDER BY MANHATKY DESC LIMIT 100');
include __DIR__.'/../includes/header.php';include __DIR__.'/../includes/navbar.php';?>
<div class="d-flex justify-content-between align-items-center mb-4"><h4 class="fw-bold mb-0"><i class="fas fa-clipboard-list text-primary me-2"></i>NHẬT KÝ HỆ THỐNG</h4></div>
<div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Thời gian</th><th>Nội dung thao tác</th></tr></thead><tbody><?php if($logs&&mysqli_num_rows($logs)):while($log=mysqli_fetch_assoc($logs)):?><tr><td><?=htmlspecialchars((string)$log['NGAYTAO'])?></td><td><?=htmlspecialchars((string)$log['NOIDUNG'])?></td></tr><?php endwhile;else:?><tr><td colspan="2" class="text-center text-muted py-4">Chưa có thao tác nào được ghi nhận.</td></tr><?php endif;?></tbody></table></div></div></div><?php include __DIR__.'/../includes/footer.php';?>
