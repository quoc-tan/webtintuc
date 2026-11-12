<?php
session_start();
require 'connect.php';

// Chỉ Quản trị viên mới có quyền duyệt bài
if (!isset($_SESSION['MaND']) || $_SESSION['VaiTro'] !== 'QuanTriVien') {
    header("Location: admin_baiviet.php");
    exit();
}

$maBV = $_GET['id'] ?? '';

if (!empty($maBV)) {
    // Cập nhật trạng thái bài viết thành DaDang
    $stmt = $pdo->prepare("UPDATE BaiViet SET TrangThai = 'DaDang' WHERE MaBV = :mabv");
    $stmt->execute(['mabv' => $maBV]);
}

header("Location: admin_baiviet.php");
exit();
?>