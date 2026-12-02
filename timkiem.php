<?php
session_start();
require 'connect.php';

// 1. Lấy danh sách chuyên mục và lọc bỏ chuyên mục đang bị ẩn
$sqlCM = "SELECT * FROM ChuyenMuc ORDER BY MaCM ASC";
$stmtCM = $pdo->query($sqlCM);
$danhSachCM = $stmtCM->fetchAll();

if (file_exists('chuyenmuc_an.json')) {
    $dsAn = json_decode(file_get_contents('chuyenmuc_an.json'), true) ?: [];
    $danhSachCM = array_filter($danhSachCM, function($cm) use ($dsAn) {
        return !in_array($cm['MaCM'], $dsAn);
    });
}

// Đếm số lượng tin yêu thích của user hiện tại (nếu đã đăng nhập)
$soTinYeuThich = 0;
if (isset($_SESSION['MaND'])) {
    $stmtCountFav = $pdo->prepare("SELECT COUNT(*) FROM YeuThich WHERE MaND = :mand");
    $stmtCountFav->execute(['mand' => $_SESSION['MaND']]);
    $soTinYeuThich = (int)$stmtCountFav->fetchColumn();
}

// 2. Truy vấn tìm kiếm bài viết
$tuKhoa = isset($_GET['tukhoa']) ? trim($_GET['tukhoa']) : '';
$danhSachBaiViet = [];

if (!empty($tuKhoa)) {
    $sql = "SELECT bv.*, cm.TenCM, nd.HoTen AS TenTacGia
            FROM BaiViet bv 
            LEFT JOIN ChuyenMuc cm ON bv.MaCM = cm.MaCM 
            LEFT JOIN NguoiDung nd ON bv.MaND = nd.MaND
            WHERE bv.TrangThai = 'DaDang' AND (bv.TieuDe LIKE :tukhoa1 OR bv.TomTat LIKE :tukhoa2) 
            ORDER BY bv.NgayTao DESC";
    $stmt = $pdo->prepare($sql);
    $paramSearch = "%$tuKhoa%";
    $stmt->execute([
        'tukhoa1' => $paramSearch,
        'tukhoa2' => $paramSearch
    ]);
    $danhSachBaiViet = $stmt->fetchAll();
}

// 3. Lấy top 5 bài viết đọc nhiều nhất cho cột bên phải
$sqlDocNhieu = "SELECT bv.MaBV, bv.TieuDe, bv.HinhAnh, bv.NgayTao, cm.TenCM 
                FROM BaiViet bv
                LEFT JOIN ChuyenMuc cm ON bv.MaCM = cm.MaCM
                WHERE bv.TrangThai = 'DaDang' 
                ORDER BY bv.LuotXem DESC, bv.NgayTao DESC 
                LIMIT 5";
$dsDocNhieu = $pdo->query($sqlDocNhieu)->fetchAll();

// Hiển thị ngày tháng tiếng Việt chuẩn tòa soạn
$thuTrongTuan = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
$ngayHienTaiText = $thuTrongTuan[date('w')] . ', ' . date('d/m/Y');

// Hàm tô sáng từ khóa tìm kiếm an toàn (không lỗi XSS)
function highlightKeyword($text, $keyword) {
    $safeText = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    if (empty($keyword)) {
        return $safeText;
    }
    $safeKeyword = preg_quote(htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'), '/');
    return preg_replace('/(' . $safeKeyword . ')/iu', '<mark class="search-highlight">$1</mark>', $safeText);
}

function getThumbUrl($hinhAnh, $fallbackText = 'TanTu') {
    if (!empty($hinhAnh)) {
        if (strpos($hinhAnh, 'upload/') !== false || strpos($hinhAnh, 'uploads/') !== false) {
            return htmlspecialchars($hinhAnh);
        }
        return 'upload/' . htmlspecialchars($hinhAnh);
    }
    return 'https://via.placeholder.com/400x250/eae8e1/8c8980?text=' . urlencode($fallbackText);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tìm kiếm: <?= htmlspecialchars($tuKhoa) ?> - TanTu Tin Tức</title>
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

        /* ==================== HEADER ĐỒNG BỘ INDEX.PHP ==================== */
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
            transition: background 0.15s;
        }
        .category-nav .nav-link:hover {
            background-color: var(--crimson-hover);
            color: #ffffff !important;
        }

        /* ==================== DANH SÁCH KẾT QUẢ TÌM KIẾM ==================== */
        .editorial-section-head {
            border-top: 2px solid var(--rule-dark);
            border-bottom: 1px solid var(--rule-color);
            padding: 10px 0;
            margin-bottom: 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .editorial-section-head h1 {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1.15rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: var(--ink-black);
            margin: 0;
        }
        .result-count-badge {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--ink-gray);
            background: var(--surface);
            padding: 4px 12px;
            border: 1px solid var(--rule-color);
        }

        .stream-container {
            background: var(--surface);
            border: 1px solid var(--rule-color);
            padding: 8px 24px;
        }
        .stream-article {
            padding: 20px 0;
            border-bottom: 1px solid var(--rule-color);
        }
        .stream-article:last-child {
            border-bottom: none;
        }
        .img-frame {
            overflow: hidden;
            background-color: #f3f2ee;
            border: 1px solid #efede7;
        }
        .img-frame img {
            transition: transform 0.35s ease;
        }
        .editorial-hover:hover .img-frame img {
            transform: scale(1.03);
        }
        .stream-thumb {
            width: 100%;
            height: 155px;
            object-fit: cover;
        }
        .kicker-tag {
            font-size: 0.73rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: var(--crimson);
            text-decoration: none;
        }
        .kicker-tag:hover {
            text-decoration: underline;
            color: var(--crimson-hover);
        }
        .stream-title {
            font-family: 'Merriweather', Georgia, serif;
            color: var(--ink-black);
            font-weight: 700;
            text-decoration: none;
            font-size: 1.12rem;
            line-height: 1.42;
            display: block;
            margin: 4px 0 8px 0;
            transition: color 0.15s;
        }
        .stream-title:hover {
            color: var(--crimson);
        }
        .stream-summary {
            color: var(--ink-gray);
            font-size: 0.91rem;
            line-height: 1.58;
            margin-bottom: 8px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .meta-date {
            font-size: 0.78rem;
            color: var(--ink-light);
        }
        .search-highlight {
            background-color: #fef3c7;
            color: #92400e;
            padding: 0 3px;
            border-radius: 2px;
        }

        /* KHUNG KHÔNG TÌM THẤY KẾT QUẢ */
        .empty-search-box {
            background: var(--surface);
            border: 1px solid var(--rule-color);
            padding: 48px 28px;
            text-align: center;
        }
        .empty-search-title {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1.15rem;
            font-weight: 900;
            color: var(--ink-black);
            margin-bottom: 8px;
        }

        /* ==================== CỘT BÊN PHẢI: ĐỌC NHIỀU NHẤT ==================== */
        .sidebar-editorial {
            background: var(--surface);
            border: 1px solid var(--rule-color);
            padding: 20px 22px;
        }
        .sidebar-head {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1.05rem;
            font-weight: 900;
            text-transform: uppercase;
            color: var(--ink-black);
            padding-bottom: 12px;
            border-bottom: 2px solid var(--rule-dark);
            margin-bottom: 6px;
        }
        .sidebar-row {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 14px 0;
            border-bottom: 1px solid var(--rule-color);
        }
        .sidebar-row:last-child {
            border-bottom: none;
            padding-bottom: 2px;
        }
        .sidebar-index {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1.35rem;
            font-weight: 900;
            color: #d6d3cd;
            line-height: 1.1;
            min-width: 24px;
        }
        .sidebar-row:nth-child(2) .sidebar-index { color: var(--crimson); }
        .sidebar-row:nth-child(3) .sidebar-index { color: #b45309; }
        .sidebar-row:nth-child(4) .sidebar-index { color: #57534e; }

        .sidebar-story-link {
            font-size: 0.92rem;
            font-weight: 600;
            color: var(--ink-black);
            text-decoration: none;
            line-height: 1.45;
            display: block;
            margin-bottom: 4px;
            transition: color 0.15s;
        }
        .sidebar-story-link:hover {
            color: var(--crimson);
        }
    </style>
</head>
<body>

    <!-- HEADER ĐỒNG BỘ INDEX.PHP -->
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
                        <input type="search" name="tukhoa" value="<?= htmlspecialchars($tuKhoa) ?>" placeholder="Tìm kiếm bài viết..." required>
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

    <!-- NỘI DUNG TÌM KIẾM -->
    <div class="container mt-4 mb-5">
        <div class="row g-4">
            <!-- CỘT TRÁI: KẾT QUẢ TÌM KIẾM -->
            <div class="col-lg-8">
                <div class="editorial-section-head">
                    <h1>
                        Kết quả tìm kiếm: <span style="color: var(--crimson);">"<?= htmlspecialchars($tuKhoa) ?>"</span>
                    </h1>
                    <span class="result-count-badge">
                        <?= count($danhSachBaiViet) ?> bài viết
                    </span>
                </div>

                <?php if (count($danhSachBaiViet) > 0): ?>
                    <div class="stream-container">
                        <?php foreach ($danhSachBaiViet as $bv): ?>
                            <?php $imgSrc = getThumbUrl($bv['HinhAnh'], 'Tin Tuc'); ?>
                            <article class="stream-article editorial-hover">
                                <div class="row g-3 align-items-center">
                                    <div class="col-sm-4">
                                        <a href="chitiet.php?id=<?= $bv['MaBV'] ?>" class="d-block img-frame">
                                            <img src="<?= $imgSrc ?>" class="stream-thumb" alt="<?= htmlspecialchars($bv['TieuDe']) ?>">
                                        </a>
                                    </div>
                                    <div class="col-sm-8">
                                        <a href="index.php?macm=<?= htmlspecialchars($bv['MaCM'] ?? '') ?>" class="kicker-tag">
                                            <?= htmlspecialchars($bv['TenCM'] ?? 'Tin tức') ?>
                                        </a>
                                        <h3>
                                            <a href="chitiet.php?id=<?= $bv['MaBV'] ?>" class="stream-title">
                                                <?= highlightKeyword($bv['TieuDe'], $tuKhoa) ?>
                                            </a>
                                        </h3>
                                        <p class="stream-summary">
                                            <?= highlightKeyword($bv['TomTat'], $tuKhoa) ?>
                                        </p>
                                        <div class="meta-date">
                                            <?= date('d/m/Y H:i', strtotime($bv['NgayTao'])) ?>
                                            <?php if (!empty($bv['TenTacGia'])): ?>
                                                &nbsp;&bull;&nbsp; Tác giả: <strong class="text-dark fw-semibold"><?= htmlspecialchars($bv['TenTacGia']) ?></strong>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-search-box">
                        <h2 class="empty-search-title">Không tìm thấy bài viết phù hợp</h2>
                        <p class="text-muted mb-4" style="font-size: 0.92rem;">
                            Không có tin tức nào khớp với từ khóa <strong>"<?= htmlspecialchars($tuKhoa) ?>"</strong>. Anh thử tìm bằng từ khóa ngắn gọn hơn nhé.
                        </p>
                        <a href="index.php" class="btn btn-sm px-4 py-2 fw-semibold text-white" style="background-color: var(--crimson); border-radius: 4px;">
                            Quay về Trang chủ
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- CỘT PHẢI: ĐỌC NHIỀU NHẤT -->
            <aside class="col-lg-4">
                <div class="sidebar-editorial">
                    <h2 class="sidebar-head">Đọc nhiều nhất</h2>
                    <?php foreach ($dsDocNhieu as $index => $tin): ?>
                        <div class="sidebar-row">
                            <span class="sidebar-index">0<?= $index + 1 ?></span>
                            <div>
                                <a href="chitiet.php?id=<?= $tin['MaBV'] ?>" class="sidebar-story-link">
                                    <?= htmlspecialchars($tin['TieuDe']) ?>
                                </a>
                                <span class="meta-date">
                                    <?= htmlspecialchars($tin['TenCM'] ?? '') ?> &bull; <?= date('d/m/Y', strtotime($tin['NgayTao'])) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </aside>
        </div>
    </div>

    <!-- FOOTER ĐỒNG BỘ -->
    <?php if (file_exists('footer.php')) require 'footer.php'; ?>

</body>
</html>