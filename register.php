<?php
session_start();
require 'connect.php'; 

$thongBao = '';
$loaiThongBao = 'danger';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $hoTen = trim($_POST['hoten']);
    $email = trim($_POST['email']);
    $tenDN = trim($_POST['tendn']);
    $matKhau = trim($_POST['matkhau']); 

    $sqlCheck = "SELECT MaND FROM NguoiDung WHERE TenDN = :tendn OR Email = :email";
    $stmtCheck = $pdo->prepare($sqlCheck);
    $stmtCheck->execute(['tendn' => $tenDN, 'email' => $email]);

    if ($stmtCheck->rowCount() > 0) {
        $thongBao = "Tên đăng nhập hoặc Email đã được sử dụng. Vui lòng chọn tên khác!";
    } else {
        $maND = 'ND' . time(); 
        $vaiTro = 'ThanhVien';
        $ngayTao = date('Y-m-d H:i:s');

        $sqlInsert = "INSERT INTO NguoiDung (MaND, TenDN, MatKhau, Email, HoTen, VaiTro, NgayTao) 
                      VALUES (:mand, :tendn, :matkhau, :email, :hoten, :vaitro, :ngaytao)";
        $stmtInsert = $pdo->prepare($sqlInsert);
        
        $ketQua = $stmtInsert->execute([
            'mand' => $maND,
            'tendn' => $tenDN,
            'matkhau' => $matKhau,
            'email' => $email,
            'hoten' => $hoTen,
            'vaitro' => $vaiTro,
            'ngaytao' => $ngayTao
        ]);

        if ($ketQua) {
            $thongBao = "Đăng ký tài khoản thành công!";
            $loaiThongBao = 'success';
        } else {
            $thongBao = "Đã xảy ra lỗi trong quá trình tạo tài khoản. Vui lòng thử lại.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký thành viên - TanTu Tin Tức</title>
    <!-- Nhúng Bootstrap 5 CSS & JS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- FontAwesome icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        html, body {
            max-width: 100%;
            overflow-x: hidden;
            background-color: #f8f9fa;
        }

        /* HEADER TOP TỐI GIẢN (CHỈ CÓ LOGO) */
        .header-top {
            background-color: #ffffff;
            border-bottom: 1px solid #e5e5e5;
            padding: 12px 0;
        }

        /* LOGO TANTU */
        .brand-logo {
            display: inline-flex;
            flex-direction: column;
            align-items: flex-start;
            text-decoration: none !important;
            line-height: 1;
        }
        .brand-main {
            font-family: 'Arial Black', 'Trebuchet MS', sans-serif;
            font-size: 2.2rem;
            font-weight: 900;
            letter-spacing: -1px;
        }
        .brand-c {
            display: inline-block;
            position: relative;
            color: #d32f2f;
            font-size: 2.5rem;
            margin-right: 2px;
        }
        .brand-c::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-52%, -50%) rotate(-15deg);
            width: 40px;
            height: 40px;
            border: 3px solid #d32f2f;
            border-radius: 50%;
            border-right-color: transparent;
            pointer-events: none;
        }
        .brand-text-red { color: #d32f2f; }
        .brand-text-dark { color: #333333; }
        .brand-sub {
            font-size: 0.65rem;
            color: #666666;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-top: 3px;
        }

        /* GIAO DIỆN TRANG ĐĂNG KÝ CHIA ĐÔI */
        .register-wrapper {
            min-height: 65vh;
        }
        .form-section {
            padding: 30px 40px;
            background: #ffffff;
        }
        .btn-google {
            border: 1px solid #ced4da;
            background: #fff;
            color: #333;
            font-weight: 500;
            border-radius: 8px;
        }
        .btn-google:hover {
            background: #f8f9fa;
        }
        
        /* CỘT PHẢI: HIỂN THỊ ẢNH BANNER */
        .banner-image-section {
            background-color: #ffffff;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .banner-image-section img {
            max-width: 100%;
            max-height: 500px;
            object-fit: contain;
        }
    </style>
</head>
<body>

    <!-- ==================== HEADER (CHỈ GIỮ LOGO) ==================== -->
    <header class="sticky-top mb-4">
        <div class="header-top">
            <div class="container d-flex align-items-center justify-content-start">
                <!-- Logo TanTu Tin Tức -->
                <a href="index.php" class="brand-logo">
                    <div class="brand-main">
                        <span class="brand-c">T</span><span class="brand-text-red">an</span><span class="brand-text-dark">Tu</span>
                    </div>
                    <div class="brand-sub">Tin Tức</div>
                </a>
            </div>
        </div>
    </header>

    <!-- ==================== NỘI DUNG FORM ĐĂNG KÝ ==================== -->
    <div class="container my-5 register-wrapper">
        <div class="row align-items-stretch justify-content-center bg-white shadow-sm rounded-4 border overflow-hidden">
            
            <!-- CỘT TRÁI: FORM ĐĂNG KÝ -->
            <div class="col-md-6 form-section d-flex flex-column justify-content-center">
                <div class="mb-3">
                    <h3 class="fw-bold text-dark">Đăng ký tài khoản</h3>
                </div>

                <!-- Nút đăng ký nhanh bằng Google -->
                <button type="button" class="btn btn-google w-100 py-2 mb-3 d-flex align-items-center justify-content-center gap-2">
                    <i class="fa-brands fa-google text-danger"></i> Đăng ký tài khoản bằng Google
                </button>

                <div class="text-center text-muted my-3 position-relative">
                    <hr>
                    <span class="position-absolute top-50 start-50 translate-middle bg-white px-3 text-muted small">Hoặc đăng ký bằng</span>
                </div>

                <!-- Thông báo trạng thái -->
                <?php if ($thongBao != ''): ?>
                    <div class="alert alert-<?= $loaiThongBao ?> py-2 small">
                        <?= $thongBao ?>
                        <?php if ($loaiThongBao == 'success') echo '<br><a href="login.php" class="btn btn-sm btn-success mt-2 fw-bold">Đến trang Đăng nhập</a>'; ?>
                    </div>
                <?php endif; ?>

                <!-- Form xử lý PHP -->
                <form action="register.php" method="POST">
                    <div class="mb-2">
                        <label class="form-label text-muted small fw-bold">Họ và tên</label>
                        <input type="text" name="hoten" class="form-control" required placeholder="Nhập họ và tên...">
                    </div>
                    <div class="mb-2">
                        <label class="form-label text-muted small fw-bold">Email</label>
                        <input type="email" name="email" class="form-control" required placeholder="Nhập địa chỉ email...">
                    </div>
                    <div class="mb-2">
                        <label class="form-label text-muted small fw-bold">Tên đăng nhập</label>
                        <input type="text" name="tendn" class="form-control" required placeholder="Nhập tên tài khoản...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Mật khẩu</label>
                        <input type="password" name="matkhau" class="form-control" required placeholder="Nhập mật khẩu...">
                    </div>

                    <button type="submit" class="btn text-white w-100 py-2 fw-bold" style="background-color: #d32f2f;">Đăng ký</button>
                </form>

                <div class="text-center mt-3 small">
                    Đã có tài khoản? <a href="login.php" class="text-danger fw-bold text-decoration-none">Đăng nhập tại đây</a>
                </div>
            </div>

            <!-- CỘT PHẢI: HIỂN THỊ ẢNH BANNER -->
            <div class="col-md-6 d-none d-md-block p-0">
                <div class="banner-image-section">
                    <img src="upload/logo1.jpg" alt="Minh họa TanTu Tin Tức" class="img-fluid">
                </div>
            </div>

        </div>
    </div>

    <!-- FOOTER -->
    <?php require 'footer.php'; ?>

</body>
</html>