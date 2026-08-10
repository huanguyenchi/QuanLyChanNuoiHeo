<?php
function writeActivityLog(mysqli $conn, string $content): void {
    $stmt = mysqli_prepare($conn, 'INSERT INTO nhatkyhethong (NOIDUNG) VALUES (?)');
    if ($stmt) { mysqli_stmt_bind_param($stmt, 's', $content); mysqli_stmt_execute($stmt); }
}
