<?php
session_start();
require 'connect.php';

// Lấy danh sách chuyên mục và lọc bỏ chuyên mục đang bị ẩn
$sqlCM = "SELECT * FROM ChuyenMuc ORDER BY MaCM ASC";
$stmtCM = $pdo->query($sqlCM);
$danhSachCM = $stmtCM->fetchAll();

if (file_exists('chuyenmuc_an.json')) {
    $dsAn = json_decode(file_get_contents('chuyenmuc_an.json'), true) ?: [];
    $danhSachCM = array_filter($danhSachCM, function($cm) use ($dsAn) {
        return !in_array($cm['MaCM'], $dsAn);
    });
}

if (!isset($_SESSION['MaND'])) {
    header("Location: login.php");
    exit();
}

$maND = $_SESSION['MaND'];

$sql = "SELECT bv.*, cm.TenCM, yt.NgayLuu 
        FROM YeuThich yt 
        JOIN BaiViet bv ON yt.MaBV = bv.MaBV 
        LEFT JOIN ChuyenMuc cm ON bv.MaCM = cm.MaCM 
        WHERE yt.MaND = :mand 
        ORDER BY yt.NgayLuu DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute(['mand' => $maND]);
$danhSachYeuThich = $stmt->fetchAll();
$soTinYeuThich = count($danhSachYeuThich);

$thuTrongTuan = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
$ngayHienTaiText = $thuTrongTuan[date('w')] . ', ' . date('d/m/Y');
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tin Yêu Thích - TanTu Tin Tức</title>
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
            background-color: var(--paper-bg);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--ink-black);
        }

        /* HEADER ĐỒNG BỘ INDEX.PHP */
        .header-top {
            background-color: var(--surface);
            border-bottom: 1px solid var(--rule-color);
            padding: 13px 0;
        }

        /* LOGO GỐC */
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
        }
        .search-form-editorial:focus-within {
            border-color: var(--ink-black);
            background-color: #ffffff;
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
            background-color: var(--crimson);
            border: 1px solid var(--crimson);
            color: #ffffff;
            font-size: 0.82rem;
            font-weight: 700;
            padding: 6px 13px;
            border-radius: 6px;
            text-decoration: none;
        }
        .fav-count-dot {
            background-color: #ffffff;
            color: var(--crimson);
            font-size: 0.7rem;
            font-weight: 800;
            padding: 1px 6px;
            border-radius: 4px;
            line-height: 1.3;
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
        .user-dropdown-menu .dropdown-item:hover,
        .user-dropdown-menu .dropdown-item.active {
            background-color: #faf9f6;
            color: var(--crimson);
            border-left-color: var(--crimson);
            padding-left: 19px;
            font-weight: 700;
        }
        .item-index-tag {
            font-size: 0.7rem;
            font-weight: 700;
            color: #a8a29e;
            font-family: Consolas, monospace;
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
            transition: background 0.15s;
        }
        .category-nav .nav-link:hover {
            background-color: var(--crimson-hover);
            color: #ffffff !important;
        }

        /* KHUNG DANH SÁCH TIN YÊU THÍCH */
        .fav-wrapper {
            background: var(--surface);
            border: 1px solid var(--rule-color);
            padding: 28px 32px;
        }
        @media (max-width: 576px) {
            .fav-wrapper {
                padding: 20px 16px;
            }
        }
        .fav-header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 14px;
            margin-bottom: 20px;
            border-bottom: 2px solid var(--rule-dark);
            gap: 10px;
        }
        .fav-title {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1.3rem;
            font-weight: 900;
            text-transform: uppercase;
            color: var(--ink-black);
            margin: 0;
        }
        .fav-count {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--ink-gray);
            background: #faf9f6;
            padding: 4px 12px;
            border: 1px solid var(--rule-color);
        }

        .fav-item {
            display: flex;
            gap: 20px;
            padding: 20px 0;
            border-bottom: 1px solid var(--rule-color);
            align-items: flex-start;
        }
        .fav-item:first-of-type {
            padding-top: 4px;
        }
        .fav-item:last-of-type {
            border-bottom: none;
            padding-bottom: 4px;
        }
        @media (max-width: 640px) {
            .fav-item {
                flex-direction: column;
                gap: 12px;
            }
        }
        .fav-thumb-wrap {
            width: 220px;
            height: 138px;
            flex-shrink: 0;
            overflow: hidden;
            background: #eae8e1;
        }
        @media (max-width: 640px) {
            .fav-thumb-wrap {
                width: 100%;
                height: 190px;
            }
        }
        .fav-thumb {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.25s ease;
        }
        .fav-item:hover .fav-thumb {
            transform: scale(1.03);
        }
        .fav-cat {
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            color: var(--crimson);
            letter-spacing: 0.5px;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 5px;
        }
        .fav-cat:hover {
            text-decoration: underline;
            color: var(--crimson-hover);
        }
        .fav-article-title {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1.12rem;
            font-weight: 700;
            line-height: 1.42;
            color: var(--ink-black);
            text-decoration: none;
            display: block;
            margin-bottom: 7px;
            transition: color 0.15s;
        }
        .fav-article-title:hover {
            color: var(--crimson);
        }
        .fav-summary {
            font-size: 0.9rem;
            line-height: 1.55;
            color: var(--ink-gray);
            margin-bottom: 10px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .fav-footer-meta {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            font-size: 0.78rem;
            color: var(--ink-light);
        }
        .btn-remove-fav {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--ink-gray);
            background: #ffffff;
            border: 1px solid #d6d3cd;
            border-radius: 4px;
            padding: 4px 11px;
            text-decoration: none;
            transition: all 0.15s;
        }
        .btn-remove-fav:hover {
            color: var(--crimson);
            border-color: var(--crimson);
            background: #fef2f2;
        }
    </style>
</head>
<body>

    <!-- HEADER ĐỒNG BỘ -->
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

                    <a href="baiviet_yeuthich.php" class="btn-fav-pill d-none d-sm-inline-flex">
                        <span>Tin yêu thích</span>
                        <span class="fav-count-dot"><?= $soTinYeuThich ?></span>
                    </a>

                    <?php 
                        $hoTen = trim($_SESSION['HoTen'] ?? 'Bạn');
                        $chuCaiDau = mb_strtoupper(mb_substr($hoTen, 0, 1, 'UTF-8'), 'UTF-8');
                        $vaiTro = $_SESSION['VaiTro'] ?? 'DocGia';
                    ?>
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

                                <a class="dropdown-item active" href="baiviet_yeuthich.php">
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

    <!-- NỘI DUNG TIN YÊU THÍCH -->
    <div class="container my-4" style="max-width: 960px;">
        <div class="fav-wrapper">
            <div class="fav-header">
                <h1 class="fav-title">Tin yêu thích</h1>
                <span class="fav-count"><?= $soTinYeuThich ?> bài viết</span>
            </div>

            <?php if (!empty($danhSachYeuThich)): ?>
                <?php foreach ($danhSachYeuThich as $bv): ?>
                    <?php 
                        $imgSrc = 'https://via.placeholder.com/400x250/eae8e1/8c8980?text=TanTu';
                        if (!empty($bv['HinhAnh'])) {
                            if (strpos($bv['HinhAnh'], 'upload/') !== false || strpos($bv['HinhAnh'], 'uploads/') !== false) {
                                $imgSrc = htmlspecialchars($bv['HinhAnh']);
                            } else {
                                $imgSrc = 'upload/' . htmlspecialchars($bv['HinhAnh']);
                            }
                        }
                    ?>
                    <article class="fav-item">
                        <a href="chitiet.php?id=<?= $bv['MaBV'] ?>" class="fav-thumb-wrap">
                            <img src="<?= $imgSrc ?>" class="fav-thumb" alt="<?= htmlspecialchars($bv['TieuDe']) ?>">
                        </a>
                        <div class="flex-grow-1">
                            <a href="index.php?macm=<?= htmlspecialchars($bv['MaCM']) ?>" class="fav-cat">
                                <?= htmlspecialchars($bv['TenCM'] ?? 'Tin tức') ?>
                            </a>
                            <a href="chitiet.php?id=<?= $bv['MaBV'] ?>" class="fav-article-title">
                                <?= htmlspecialchars($bv['TieuDe']) ?>
                            </a>
                            <p class="fav-summary"><?= htmlspecialchars($bv['TomTat']) ?></p>
                            <div class="fav-footer-meta">
                                <span>Ngày lưu: <?= date('d/m/Y H:i', strtotime($bv['NgayLuu'])) ?></span>
                                <a href="chitiet.php?id=<?= $bv['MaBV'] ?>&action=boluu" class="btn-remove-fav">
                                    Bỏ yêu thích
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <p class="text-muted mb-3">Bạn chưa thêm bài viết nào vào danh sách yêu thích.</p>
                    <a href="index.php" class="btn btn-sm px-4 py-2 fw-semibold text-white" style="background-color: var(--crimson); border-radius: 4px;">
                        Khám phá tin mới trên trang chủ
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (file_exists('footer.php')) require 'footer.php'; ?>

</body>
</html>