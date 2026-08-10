<?php
function wordReceipt(string $fileName, string $title, array $details, array $headers, array $rows): never {
    header('Content-Type: application/msword; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_-]/', '_', $fileName) . '.doc"');
    echo '<!doctype html><html><head><meta charset="utf-8"><style>body{font-family:Arial;color:#111}h1{text-align:center;font-size:20px}table{width:100%;border-collapse:collapse;margin-top:14px}th,td{border:1px solid #222;padding:7px;text-align:left}th{background:#eaf5ed}.right{text-align:right}</style></head><body>';
    echo '<h1>' . htmlspecialchars($title) . '</h1><table>';
    foreach ($details as $label => $value) echo '<tr><td style="width:35%"><b>' . htmlspecialchars($label) . '</b></td><td>' . htmlspecialchars((string)$value) . '</td></tr>';
    echo '</table><table><tr>';
    foreach ($headers as $header) echo '<th>' . htmlspecialchars($header) . '</th>';
    echo '</tr>';
    foreach ($rows as $row) { echo '<tr>'; foreach ($row as $cell) echo '<td>' . htmlspecialchars((string)$cell) . '</td>'; echo '</tr>'; }
    echo '</table><p><i>Phiếu được xuất từ Hệ thống Quản lý Chăn nuôi.</i></p></body></html>';
    exit;
}
