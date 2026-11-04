<?php
require 'connect.php';


$mand = 'ADMIN' . time();
$username = 'admin'; 
$password = '123456';
$matKhauMaHoa = password_hash($password, PASSWORD_DEFAULT); 
$email = 'admin@tintuc.com';
$hoten = 'Giám Đốc Tân';
$vaitro = 'QuanTriVien';

try {
    
    $sql = "INSERT INTO NguoiDung (MaND, TenDN, MatKhau, Email, HoTen, VaiTro) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$mand, $username, $matKhauMaHoa, $email, $hoten, $vaitro]);

    echo "<h2 style='color: green;'>Tạo tài khoản Admin thành công!</h2>";
    echo "<p>Tên đăng nhập của anh là: <strong>admin</strong></p>";
    echo "<p>Mật khẩu của anh là: <strong>123456</strong></p>";
    echo "<a href='login.php' style='font-size: 20px; font-weight: bold;'>Bấm vào đây để đi tới trang Đăng nhập</a>";

} catch (PDOException $e) {
    echo "<h2 style='color: red;'>Lỗi: Tài khoản admin này đã được tạo rồi hoặc có lỗi Database!</h2>";
}
?>