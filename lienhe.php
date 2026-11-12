<?php
session_start();
require 'connect.php';

$sqlCM = "SELECT * FROM ChuyenMuc";
$stmtCM = $pdo->query($sqlCM);
$danhSachCM = $stmtCM->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liên Hệ Quảng Cáo - TanTu Tin Tức</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        html, body { max-width: 100%; overflow-x: hidden; }
        .header-top { background-color: #ffffff; border-bottom: 1px solid #e5e5e5; padding: 10px 0; }
        .search-input-pill { border-radius: 20px 0 0 20px; padding-left: 15px; border-right: none; width: 220px; }
        .search-btn-pill { border-radius: 0 20px 20px 0; padding-right: 15px; }
        .brand-logo { display: inline-flex; flex-direction: column; align-items: flex-start; text-decoration: none !important; line-height: 1; }
        .brand-main { font-family: 'Arial Black', 'Trebuchet MS', sans-serif; font-size: 2.2rem; font-weight: 900; letter-spacing: -1px; }
        .brand-c { display: inline-block; position: relative; color: #d32f2f; font-size: 2.5rem; margin-right: 2px; }
        .brand-c::before { content: ''; position: absolute; top: 50%; left: 50%; transform: translate(-52%, -50%) rotate(-15deg); width: 40px; height: 40px; border: 3px solid #d32f2f; border-radius: 50%; border-right-color: transparent; pointer-events: none; }
        .brand-text-red { color: #d32f2f; }
        .brand-text-dark { color: #333333; }
        .brand-sub { font-size: 0.65rem; color: #666666; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; margin-top: 3px; }
        .header-menu-bar { background-color: #b50a0a; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .category-nav { display: flex; flex-direction: row; justify-content: space-between; align-items: center; margin: 0; padding: 0; list-style: none; width: 100%; }
        .category-nav .nav-link { color: #ffffff !important; font-weight: 700; text-transform: uppercase; font-size: 0.8rem; padding: 10px 8px; white-space: nowrap; }
        .category-nav .nav-link:hover { background-color: #bc0e0e; }
    </style>
</head>
<body class="bg-light">

    <!-- HEADER -->
    <header class="sticky-top">
        <div class="header-top">
            <div class="container d-flex align-items-center justify-content-between">
                <a href="index.php" class="brand-logo">
                    <div class="brand-main">
                        <span class="brand-c">T</span><span class="brand-text-red">an</span><span class="brand-text-dark">Tu</span>
                    </div>
                    <div class="brand-sub">Tin Tức</div>
                </a>
                
                <div class="d-flex align-items-center gap-3">
                    <form class="d-flex" action="timkiem.php" method="GET">
                        <input class="form-control form-control-sm search-input-pill" type="search" name="tukhoa" placeholder="Nhập tin tức cần tìm..." required>
                        <button class="btn btn-outline-success btn-sm search-btn-pill" type="submit">🔍</button>
                    </form>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
                            <span class="fs-5 lh-1">☰</span>
                            <?php if (isset($_SESSION['MaND'])): ?>
                                <small class="fw-bold d-none d-sm-inline"><?= htmlspecialchars($_SESSION['HoTen']) ?></small>
                            <?php endif; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <?php if (isset($_SESSION['MaND'])): ?>
                                <li><a class="dropdown-item" href="baiviet_yeuthich.php">❤️ Bài viết đã lưu</a></li>
                                <li><a class="dropdown-item" href="doimatkhau.php">🔑 Đổi mật khẩu</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="logout.php">🚪 Đăng xuất</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item fw-bold text-success" href="login.php">👤 Đăng nhập</a></li>
                                <li><a class="dropdown-item" href="register.php">📝 Đăng ký</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <nav class="header-menu-bar">
            <div class="container">
                <ul class="category-nav">
                    <li class="nav-item"><a class="nav-link" href="index.php">🏠 Tất cả</a></li>
                    <?php foreach ($danhSachCM as $cm): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="index.php?macm=<?= $cm['MaCM'] ?>"><?= htmlspecialchars($cm['TenCM']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </nav>
    </header>

    <!-- THÔNG TIN LIÊN HỆ GỌN ĐẸP -->
    <div class="container my-5" style="max-width: 750px;">
        <div class="bg-white p-4 p-md-5 rounded shadow-sm border text-center">
            <h4 class="fw-bold text-danger mb-3 border-bottom pb-3">📞 THÔNG TIN LIÊN HỆ QUẢNG CÁO</h4>
            <p class="text-muted mb-4">Quý khách hàng có nhu cầu đăng bài PR, đặt Banner hoặc hợp tác truyền thông xin vui lòng liên hệ qua các kênh sau:</p>
            
            <div class="row g-3 text-start justify-content-center">
                <div class="col-md-10">
                    <div class="p-3 bg-light rounded border mb-2">
                        <strong>✉️ Email tiếp nhận thông tin:</strong> 
                        <a href="mailto:quangcao@tantu.vn" class="text-danger fw-bold text-decoration-none">quangcao@tantu.vn</a>
                    </div>
                    <div class="p-3 bg-light rounded border mb-2">
                        <strong>📞 Hotline hỗ trợ 24/7:</strong> 
                        <span class="text-danger fw-bold">0916894235</span>
                    </div>
                    <div class="p-3 bg-light rounded border">
                        <strong>📍 Văn phòng đại diện:</strong> 
                        <span class="text-dark">256, NGUYỄN VĂN CỪ, CÁI KẾ, CẦN THƠ</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <?php require 'footer.php'; ?>
</body>
</html>