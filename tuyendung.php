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
    <title>Tuyển Dụng - TanTu Tin Tức</title>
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

    <!-- THÔNG TIN TUYỂN DỤNG GỌN ĐẸP -->
    <div class="container my-5" style="max-width: 750px;">
        <div class="bg-white p-4 p-md-5 rounded shadow-sm border mb-4">
            <h4 class="fw-bold text-danger mb-3 border-bottom pb-2">📢 THÔNG TIN TUYỂN DỤNG</h4>
            <p class="text-muted">Chào mừng bạn đến với trang tuyển dụng của <strong>TanTu Tin Tức</strong>!</p>
            
            <div class="p-3 bg-light rounded border mb-3">
                <h6 class="fw-bold text-dark mb-1">1. Biên Tập Viên Nội Dung (Số lượng: 02)</h6>
                <small class="text-muted d-block mb-2">Viết bài, tổng hợp tin tức các mảng Công nghệ, Đời sống, Thế giới.</small>
                <span class="badge bg-success">Full-time</span>
            </div>

            <div class="p-3 bg-light rounded border mb-4">
                <h6 class="fw-bold text-dark mb-1">2. Nhân Viên Phụ Trách Quảng Cáo (Số lượng: 01)</h6>
                <small class="text-muted d-block mb-2">Tìm kiếm đối tác, tư vấn bài viết PR và banner truyền thông.</small>
                <span class="badge bg-primary">Full-time</span>
            </div>

            <hr>

            <div class="alert alert-info mb-0">
                <h6 class="fw-bold mb-1">📩 Cách thức ứng tuyển:</h6>
                <p class="mb-0 fs-7">Vui lòng gửi CV của bạn về địa chỉ Email: <a href="mailto:tuyendung@tantu.vn" class="fw-bold text-danger">tuyendung@tantu.vn</a><br>(Cú pháp tiêu đề: <em>[Họ tên] - [Vị trí ứng tuyển]</em>)</p>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <?php require 'footer.php'; ?>
</body>
</html>