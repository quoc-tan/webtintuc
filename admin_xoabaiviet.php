<?php
session_start();
require 'connect.php';

// Kiểm tra quyền truy cập: Chỉ Quản trị viên và Biên tập viên mới được vào
if (!isset($_SESSION['MaND']) || ($_SESSION['VaiTro'] != 'QuanTriVien' && $_SESSION['VaiTro'] != 'BienTapVien')) {
    header("Location: login.php");
    exit();
}

$vaiTro = $_SESSION['VaiTro'];
$maNDHienTai = $_SESSION['MaND'];
$maBV = $_GET['id'] ?? '';

if (!empty($maBV)) {
    if ($vaiTro === 'QuanTriVien') {
        // Quản trị viên: Có quyền xóa bất kỳ bài viết nào
        $stmt = $pdo->prepare("DELETE FROM BaiViet WHERE MaBV = :mabv");
        $stmt->execute(['mabv' => $maBV]);
    } else {
        // Biên tập viên: Chỉ được xóa bài viết do chính mình tạo ra
        $stmt = $pdo->prepare("DELETE FROM BaiViet WHERE MaBV = :mabv AND MaND = :mand");
        $stmt->execute(['mabv' => $maBV, 'mand' => $maNDHienTai]);
    }
}

// Xóa xong chuyển hướng quay lại trang quản lý bài viết
header("Location: admin_baiviet.php");
exit();
?>