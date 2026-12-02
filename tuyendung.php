<?php
session_start();
require 'connect.php';

$sqlCM = "SELECT * FROM ChuyenMuc ORDER BY MaCM ASC";
$stmtCM = $pdo->query($sqlCM);
$danhSachCM = $stmtCM->fetchAll();

if (file_exists('chuyenmuc_an.json')) {
    $dsAn = json_decode(file_get_contents('chuyenmuc_an.json'), true) ?: [];
    $danhSachCM = array_filter($danhSachCM, function($cm) use ($dsAn) {
        return !in_array($cm['MaCM'], $dsAn);
    });
}

$soTinYeuThich = 0;
if (isset($_SESSION['MaND'])) {
    $stmtCountFav = $pdo->prepare("SELECT COUNT(*) FROM YeuThich WHERE MaND = :mand");
    $stmtCountFav->execute(['mand' => $_SESSION['MaND']]);
    $soTinYeuThich = (int)$stmtCountFav->fetchColumn();
}

$thuTrongTuan = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
$ngayHienTaiText = $thuTrongTuan[date('w')] . ', ' . date('d/m/Y');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tuyển Dụng - TanTu Tin Tức</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Merriweather:ital,wght@0,700;0,900;1,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        :root {
            --crimson: #a80d0d;
            --crimson-hover: #820808;
            --paper-bg: #f8f7f3;
            --surface: #ffffff;
            --ink-black: #141414;
            --ink-gray: #4b5563;
            --ink-light: #78716c;
            --rule-color: #e6e4dd;
            --rule-dark: #1c1917;
        }

        html, body {
            max-width: 100%;
            overflow-x: hidden;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--paper-bg);
            color: var(--ink-black);
        }

        .header-top {
            background-color: var(--surface);
            border-bottom: 1px solid var(--rule-color);
            padding: 13px 0;
        }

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

        .dateline-chip {
            font-size: 0.78rem;
            color: var(--ink-light);
            font-weight: 500;
            padding-left: 16px;
            margin-left: 16px;
            border-left: 1px solid var(--rule-color);
        }

        .search-form-editorial {
            display: flex;
            align-items: center;
            border: 1px solid #d6d3cd;
            background-color: #faf9f6;
            border-radius: 6px;
            overflow: hidden;
            transition: all 0.2s ease;
        }
        .search-form-editorial:focus-within {
            border-color: var(--ink-black);
            background-color: #ffffff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        .search-form-editorial input {
            border: none;
            background: transparent;
            padding: 7px 13px;
            font-size: 0.84rem;
            width: 215px;
            color: var(--ink-black);
            outline: none;
        }
        .search-form-editorial button {
            border: none;
            border-left: 1px solid #e5e4df;
            background: transparent;
            padding: 7px 14px;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--ink-black);
            transition: all 0.15s;
        }
        .search-form-editorial button:hover {
            background-color: var(--crimson);
            color: #ffffff;
        }

        .btn-fav-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background-color: #fdf6f6;
            border: 1px solid #f2d7d7;
            color: var(--crimson);
            font-size: 0.82rem;
            font-weight: 700;
            padding: 6px 13px;
            border-radius: 6px;
            text-decoration: none;
            transition: all 0.18s ease;
        }
        .btn-fav-pill:hover {
            background-color: var(--crimson);
            border-color: var(--crimson);
            color: #ffffff;
        }
        .fav-count-dot {
            background-color: var(--crimson);
            color: #ffffff;
            font-size: 0.7rem;
            font-weight: 800;
            padding: 1px 6px;
            border-radius: 4px;
            line-height: 1.3;
            transition: all 0.18s ease;
        }
        .btn-fav-pill:hover .fav-count-dot {
            background-color: #ffffff;
            color: var(--crimson);
        }

        .nav-utility-link {
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--ink-gray);
            text-decoration: none;
            padding: 6px 10px;
            transition: color 0.15s;
        }
        .nav-utility-link:hover {
            color: var(--crimson);
        }
        .btn-editorial-solid {
            background-color: var(--ink-black);
            color: #ffffff !important;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 7px 16px;
            border-radius: 6px;
            text-decoration: none;
            transition: background 0.15s;
        }
        .btn-editorial-solid:hover {
            background-color: var(--crimson);
        }

        .user-profile-btn {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            background: #ffffff;
            border: 1px solid #d6d3cd;
            border-radius: 6px;
            padding: 5px 12px 5px 6px;
            color: var(--ink-black);
            font-size: 0.84rem;
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            transition: all 0.15s;
        }
        .user-profile-btn:hover, .user-profile-btn:focus {
            background-color: #faf9f6;
            border-color: var(--ink-black);
            box-shadow: none;
        }
        .user-avatar-square {
            width: 25px;
            height: 25px;
            border-radius: 4px;
            background: linear-gradient(135deg, #b91c1c 0%, #7f1d1d 100%);
            color: #ffffff;
            font-size: 0.78rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            letter-spacing: 0.5px;
        }

        .user-dropdown-menu {
            min-width: 255px;
            border: 1px solid #d6d3cd;
            border-radius: 8px;
            padding: 0;
            overflow: hidden;
            box-shadow: 0 14px 34px rgba(20, 20, 20, 0.12);
            margin-top: 10px !important;
            background-color: #ffffff;
        }
        .dropdown-member-card {
            background: linear-gradient(180deg, #faf9f5 0%, #f3f1ea 100%);
            padding: 14px 16px;
            border-bottom: 1px solid var(--rule-color);
        }
        .member-role-pill {
            display: inline-block;
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            padding: 2px 7px;
            border-radius: 3px;
            margin-top: 5px;
        }
        .role-admin {
            background-color: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        .role-editor {
            background-color: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .role-reader {
            background-color: #ffffff;
            color: #57534e;
            border: 1px solid #d6d3cd;
        }
        .dropdown-menu-list {
            padding: 6px 0;
        }
        .user-dropdown-menu .dropdown-item {
            font-size: 0.85rem;
            font-weight: 500;
            padding: 9px 16px;
            color: var(--ink-black);
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-left: 3px solid transparent;
            transition: all 0.15s ease;
        }
        .user-dropdown-menu .dropdown-item:hover {
            background-color: #faf9f6;
            color: var(--crimson);
            border-left-color: var(--crimson);
            padding-left: 19px;
        }
        .item-index-tag {
            font-size: 0.7rem;
            font-weight: 700;
            color: #a8a29e;
            font-family: Consolas, monospace;
        }
        .user-dropdown-menu .dropdown-item:hover .item-index-tag {
            color: var(--crimson);
        }

        .header-menu-bar {
            background-color: var(--crimson);
            border-bottom: 2px solid var(--crimson-hover);
        }
        .category-nav {
            display: flex;
            flex-direction: row;
            align-items: center;
            margin: 0;
            padding: 0;
            list-style: none;
            width: 100%;
            overflow-x: auto;
        }
        .category-nav::-webkit-scrollbar { display: none; }
        .category-nav .nav-item {
            position: relative;
        }
        .category-nav .nav-item:not(:last-child)::after {
            content: '';
            position: absolute;
            right: 0;
            top: 28%;
            height: 44%;
            width: 1px;
            background-color: rgba(255, 255, 255, 0.16);
        }
        .category-nav .nav-link {
            color: rgba(255, 255, 255, 0.92) !important;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.77rem;
            letter-spacing: 0.5px;
            padding: 11px 14px;
            white-space: nowrap;
            transition: background 0.15s, color 0.15s;
        }
        .category-nav .nav-link:hover, .category-nav .nav-link.active {
            background-color: var(--crimson-hover);
            color: #ffffff !important;
        }

        .recruit-editorial-card {
            background: var(--surface);
            border: 1px solid var(--rule-color);
            border-top: 3px solid var(--rule-dark);
            padding: 36px 40px;
        }
        @media (max-width: 576px) {
            .recruit-editorial-card {
                padding: 24px 20px;
            }
        }
        .recruit-kicker {
            font-size: 0.74rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--crimson);
            margin-bottom: 8px;
        }
        .recruit-heading {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1.55rem;
            font-weight: 900;
            text-transform: uppercase;
            color: var(--ink-black);
            padding-bottom: 16px;
            margin-bottom: 18px;
            border-bottom: 1px solid var(--rule-color);
        }
        .recruit-intro {
            font-size: 0.95rem;
            line-height: 1.65;
            color: var(--ink-gray);
            margin-bottom: 26px;
        }
        .job-row {
            padding: 18px 20px;
            background-color: #faf9f6;
            border: 1px solid var(--rule-color);
            border-left: 3px solid var(--crimson);
            margin-bottom: 14px;
        }
        .job-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--ink-black);
            margin-bottom: 6px;
        }
        .job-desc {
            font-size: 0.9rem;
            color: var(--ink-gray);
            margin-bottom: 10px;
        }
        .job-tag {
            display: inline-block;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 3px 9px;
            border-radius: 3px;
            background-color: #ffffff;
            color: var(--ink-black);
            border: 1px solid #d6d3cd;
        }
        .apply-box {
            margin-top: 24px;
            padding: 18px 20px;
            background-color: #fdf6f6;
            border: 1px solid #f2d7d7;
            font-size: 0.92rem;
            line-height: 1.6;
            color: var(--ink-black);
        }
        .apply-box a {
            color: var(--crimson);
            font-weight: 700;
            text-decoration: none;
        }
        .apply-box a:hover {
            text-decoration: underline;
            color: var(--crimson-hover);
        }
    </style>
</head>
<body>

    <header class="sticky-top">
        <div class="header-top">
            <div class="container d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center">
                    <a href="index.php" class="brand-logo">
                        <div class="brand-main">
                            <span class="brand-c">T</span><span class="brand-text-red">an</span><span class="brand-text-dark">Tu</span>
                        </div>
                        <div class="brand-sub">Tin Tức</div>
                    </a>
                    <span class="dateline-chip d-none d-xl-inline-block">
                        <?= $ngayHienTaiText ?>
                    </span>
                </div>
                
                <div class="d-flex align-items-center gap-2 gap-md-3">
                    <form class="search-form-editorial d-none d-md-flex" action="timkiem.php" method="GET">
                        <input type="search" name="tukhoa" placeholder="Tìm kiếm bài viết..." required>
                        <button type="submit">Tìm</button>
                    </form>

                    <?php if (isset($_SESSION['MaND'])): 
                        $hoTen = trim($_SESSION['HoTen'] ?? 'Bạn');
                        $chuCaiDau = mb_strtoupper(mb_substr($hoTen, 0, 1, 'UTF-8'), 'UTF-8');
                        $vaiTro = $_SESSION['VaiTro'] ?? 'DocGia';
                    ?>
                        <a href="baiviet_yeuthich.php" class="btn-fav-pill d-none d-sm-inline-flex">
                            <span>Tin yêu thích</span>
                            <span class="fav-count-dot"><?= $soTinYeuThich ?></span>
                        </a>

                        <div class="dropdown">
                            <button class="btn user-profile-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="user-avatar-square"><?= htmlspecialchars($chuCaiDau) ?></span>
                                <span class="d-none d-sm-inline" style="max-width: 135px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <?= htmlspecialchars($hoTen) ?>
                                </span>
                            </button>
                            
                            <div class="dropdown-menu dropdown-menu-end user-dropdown-menu">
                                <div class="dropdown-member-card">
                                    <div class="fw-bold text-dark" style="font-size: 0.92rem; line-height: 1.3;">
                                        <?= htmlspecialchars($hoTen) ?>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between mt-1">
                                        <?php if ($vaiTro == 'QuanTriVien'): ?>
                                            <span class="member-role-pill role-admin">Quản trị viên</span>
                                        <?php elseif ($vaiTro == 'BienTapVien'): ?>
                                            <span class="member-role-pill role-editor">Biên tập viên</span>
                                        <?php else: ?>
                                            <span class="member-role-pill role-reader">Độc giả thành viên</span>
                                        <?php endif; ?>
                                        <span class="text-muted" style="font-size: 0.7rem; font-family: Consolas, monospace;">
                                            <?= htmlspecialchars($_SESSION['MaND']) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="dropdown-menu-list">
                                    <?php if ($vaiTro == 'QuanTriVien'): ?>
                                        <a class="dropdown-item fw-bold text-danger" href="admin.php">
                                            <span>Trang quản trị tòa soạn</span>
                                            <span class="item-index-tag">ADMIN</span>
                                        </a>
                                        <hr class="dropdown-divider my-1">
                                    <?php elseif ($vaiTro == 'BienTapVien'): ?>
                                        <a class="dropdown-item fw-bold text-primary" href="admin_baiviet.php">
                                            <span>Không gian biên tập</span>
                                            <span class="item-index-tag">EDIT</span>
                                        </a>
                                        <hr class="dropdown-divider my-1">
                                    <?php endif; ?>

                                    <a class="dropdown-item" href="baiviet_yeuthich.php">
                                        <span>Tin yêu thích (<?= $soTinYeuThich ?>)</span>
                                        <span class="item-index-tag">01</span>
                                    </a>
                                    <a class="dropdown-item" href="doimatkhau.php">
                                        <span>Đổi mật khẩu</span>
                                        <span class="item-index-tag">02</span>
                                    </a>
                                    <hr class="dropdown-divider my-1">
                                    <a class="dropdown-item text-danger fw-semibold" href="logout.php">
                                        <span>Đăng xuất tài khoản</span>
                                        <span class="item-index-tag">03</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                    <?php else: ?>
                        <a href="login.php" class="nav-utility-link">Đăng nhập</a>
                        <a href="register.php" class="btn-editorial-solid">Đăng ký</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <nav class="header-menu-bar">
            <div class="container">
                <ul class="category-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Trang chủ</a>
                    </li>
                    <?php foreach ($danhSachCM as $cm): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="index.php?macm=<?= $cm['MaCM'] ?>">
                                <?= htmlspecialchars($cm['TenCM']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </nav>
    </header>

    <div class="container my-5" style="max-width: 760px;">
        <div class="recruit-editorial-card">
            <div class="recruit-kicker">Cơ hội nghề nghiệp</div>
            <h1 class="recruit-heading">Thông tin tuyển dụng</h1>
            <p class="recruit-intro">
                Chào mừng bạn đến với trang tuyển dụng của <strong>TanTu Tin Tức</strong>. Chúng tôi đang tìm kiếm các ứng viên đồng hành ở những vị trí sau:
            </p>
            
            <div class="job-row">
                <div class="job-title">1. Biên Tập Viên Nội Dung (Số lượng: 02)</div>
                <div class="job-desc">Viết bài, tổng hợp tin tức các mảng Công nghệ, Đời sống, Thế giới.</div>
                <span class="job-tag">Full-time</span>
            </div>

            <div class="job-row">
                <div class="job-title">2. Nhân Viên Phụ Trách Quảng Cáo (Số lượng: 01)</div>
                <div class="job-desc">Tìm kiếm đối tác, tư vấn bài viết PR và banner truyền thông.</div>
                <span class="job-tag">Full-time</span>
            </div>

            <div class="apply-box">
                <div class="fw-bold text-uppercase mb-1" style="font-size: 0.8rem; letter-spacing: 0.5px; color: var(--crimson);">Cách thức ứng tuyển</div>
                <div>
                    Vui lòng gửi CV của bạn về địa chỉ Email: <a href="mailto:tuyendung@tantu.vn">tuyendung@tantu.vn</a><br>
                    <span class="text-muted" style="font-size: 0.84rem;">Cú pháp tiêu đề: <em>[Họ tên] - [Vị trí ứng tuyển]</em></span>
                </div>
            </div>
        </div>
    </div>

    <?php if (file_exists('footer.php')) require 'footer.php'; ?>
</body>
</html>