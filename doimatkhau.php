<?php
session_start();
require 'connect.php';

if (!isset($_SESSION['MaND'])) {
    header("Location: login.php");
    exit();
}

$thongBao = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_doimk'])) {
    $matKhauCu = trim($_POST['matkhau_cu']);
    $matKhauMoi = trim($_POST['matkhau_moi']);
    $xacNhanMK = trim($_POST['xacnhan_mk']);
    $maND = $_SESSION['MaND'];

    if (empty($matKhauCu) || empty($matKhauMoi) || empty($xacNhanMK)) {
        $thongBao = "<div class='alert alert-warning py-2 small'>Vui lòng điền đầy đủ các trường thông tin!</div>";
    } elseif ($matKhauCu === $matKhauMoi) {
        $thongBao = "<div class='alert alert-danger py-2 small'>Mật khẩu mới không được trùng với mật khẩu hiện tại!</div>";
    } elseif ($matKhauMoi !== $xacNhanMK) {
        $thongBao = "<div class='alert alert-danger py-2 small'>Mật khẩu mới và xác nhận mật khẩu không trùng khớp!</div>";
    } else {
        $stmt = $pdo->prepare("SELECT MatKhau FROM NguoiDung WHERE MaND = :mand");
        $stmt->execute(['mand' => $maND]);
        $user = $stmt->fetch();

        if ($user && $matKhauCu === $user['MatKhau']) {
            $stmtUp = $pdo->prepare("UPDATE NguoiDung SET MatKhau = :matkhaumoi WHERE MaND = :mand");
            $stmtUp->execute(['matkhaumoi' => $matKhauMoi, 'mand' => $maND]);
            $thongBao = "<div class='alert alert-success py-2 small'>🎉 Đổi mật khẩu thành công! Mật khẩu mới đã được cập nhật.</div>";
        } else {
            $thongBao = "<div class='alert alert-danger py-2 small'>Mật khẩu hiện tại nhập không chính xác!</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đổi Mật Khẩu - TanTu Tin Tức</title>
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

        .change-pass-wrapper {
            min-height: 65vh;
        }
        .bg-danger-custom {
            background-color: #d32f2f !important;
        }
        .btn-danger-custom {
            background-color: #d32f2f !important;
            color: #ffffff !important;
            border: none;
            transition: background 0.2s;
        }
        .btn-danger-custom:hover {
            background-color: #b71c1c !important;
        }
    </style>
</head>
<body>

    <!-- ==================== HEADER (CHỈ GIỮ LOGO TỐI GIẢN) ==================== -->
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

    <!-- ==================== FORM ĐỔI MẬT KHẨU ==================== -->
    <div class="container my-5 change-pass-wrapper d-flex align-items-center justify-content-center">
        <div class="card shadow-sm border-0 rounded-4 overflow-hidden w-100" style="max-width: 480px;">
            <div class="card-header bg-danger-custom text-white fw-bold text-center py-3">
                <h5 class="mb-0 fs-5">🔑 ĐỔI MẬT KHẨU TÀI KHOẢN</h5>
            </div>
            <div class="card-body p-4 bg-white">
                <?= $thongBao ?>

                <form action="doimatkhau.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                        <input type="password" name="matkhau_cu" class="form-control" placeholder="Nhập mật khẩu cũ..." required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Mật khẩu mới <span class="text-danger">*</span></label>
                        <input type="password" name="matkhau_moi" class="form-control" placeholder="Nhập mật khẩu mới..." required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                        <input type="password" name="xacnhan_mk" class="form-control" placeholder="Nhập lại mật khẩu mới..." required>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" name="btn_doimk" class="btn btn-danger-custom fw-bold py-2">Cập Nhật Mật Khẩu</button>
                        <a href="index.php" class="btn btn-outline-secondary py-2">Hủy bỏ</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <?php require 'footer.php'; ?>

</body>
</html>