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

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$maBV = $_GET['id'];
$maND = $_SESSION['MaND'] ?? null;
$thongBao = "";

$pdo->prepare("UPDATE BaiViet SET LuotXem = LuotXem + 1 WHERE MaBV = :mabv")->execute(['mabv' => $maBV]);

$stmt = $pdo->prepare("SELECT bv.*, cm.TenCM, nd.HoTen AS TacGia 
                       FROM BaiViet bv 
                       LEFT JOIN ChuyenMuc cm ON bv.MaCM = cm.MaCM 
                       LEFT JOIN NguoiDung nd ON bv.MaND = nd.MaND 
                       WHERE bv.MaBV = :mabv");
$stmt->execute(['mabv' => $maBV]);
$baiViet = $stmt->fetch();

if (!$baiViet) {
    die("<div class='container mt-5 alert alert-danger'>Bài viết không tồn tại! <a href='index.php'>Về trang chủ</a></div>");
}

if (isset($_GET['action']) && $maND) {
    if ($_GET['action'] == 'luu') {
        try {
            $stmtLuu = $pdo->prepare("INSERT INTO YeuThich (MaND, MaBV, NgayLuu) VALUES (:mand, :mabv, NOW())");
            $stmtLuu->execute(['mand' => $maND, 'mabv' => $maBV]);
            $thongBao = "<div class='alert alert-success py-2 small'>Đã lưu bài viết vào danh sách yêu thích!</div>";
        } catch (PDOException $e) {
            $thongBao = "<div class='alert alert-info py-2 small'>Bài viết này đã được lưu trước đó.</div>";
        }
    } elseif ($_GET['action'] == 'boluu') {
        $stmtBoLuu = $pdo->prepare("DELETE FROM YeuThich WHERE MaND = :mand AND MaBV = :mabv");
        $stmtBoLuu->execute(['mand' => $maND, 'mabv' => $maBV]);
        $thongBao = "<div class='alert alert-warning py-2 small'>Đã xóa bài viết khỏi danh sách yêu thích!</div>";
    }
}

$daLuu = false;
$soTinYeuThich = 0;
if ($maND) {
    $stmtCheck = $pdo->prepare("SELECT * FROM YeuThich WHERE MaND = :mand AND MaBV = :mabv");
    $stmtCheck->execute(['mand' => $maND, 'mabv' => $maBV]);
    if ($stmtCheck->rowCount() > 0) {
        $daLuu = true;
    }

    $stmtCountFav = $pdo->prepare("SELECT COUNT(*) FROM YeuThich WHERE MaND = :mand");
    $stmtCountFav->execute(['mand' => $maND]);
    $soTinYeuThich = (int)$stmtCountFav->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_binhluan']) && $maND) {
    $noiDung = trim($_POST['noidung']);
    if (!empty($noiDung)) {
        $mabl = 'BL' . time();
        $stmtBL = $pdo->prepare("INSERT INTO BinhLuan (MaBL, MaBV, MaND, NoiDung, NgayTao) VALUES (:mabl, :mabv, :mand, :noidung, NOW())");
        $stmtBL->execute(['mabl' => $mabl, 'mabv' => $maBV, 'mand' => $maND, 'noidung' => $noiDung]);
        header("Location: chitiet.php?id=$maBV");
        exit();
    }
}

$stmtDSBL = $pdo->prepare("SELECT bl.*, nd.HoTen FROM BinhLuan bl JOIN NguoiDung nd ON bl.MaND = nd.MaND WHERE bl.MaBV = :mabv ORDER BY bl.NgayTao DESC");
$stmtDSBL->execute(['mabv' => $maBV]);
$danhSachBL = $stmtDSBL->fetchAll();

$stmtLienQuan = $pdo->prepare("SELECT MaBV, TieuDe, HinhAnh, NgayTao 
                               FROM BaiViet 
                               WHERE TrangThai = 'DaDang' AND MaCM = :macm AND MaBV != :mabv 
                               ORDER BY NgayTao DESC LIMIT 5");
$stmtLienQuan->execute(['macm' => $baiViet['MaCM'], 'mabv' => $maBV]);
$tinCungChuyenMuc = $stmtLienQuan->fetchAll();

$thuTrongTuan = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
$ngayHienTaiText = $thuTrongTuan[date('w')] . ', ' . date('d/m/Y');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($baiViet['TieuDe']) ?> - TanTu Tin Tức</title>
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

        .article-paper {
            background: var(--surface);
            border: 1px solid var(--rule-color);
            border-top: 3px solid var(--rule-dark);
            padding: 32px 38px;
        }
        @media (max-width: 576px) {
            .article-paper {
                padding: 20px 18px;
            }
        }

        .article-topbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 14px;
            margin-bottom: 18px;
            border-bottom: 1px solid var(--rule-color);
            gap: 10px;
        }
        .cat-breadcrumb {
            font-size: 0.78rem;
            font-weight: 800;
            text-transform: uppercase;
            color: var(--crimson);
            text-decoration: none;
            letter-spacing: 0.6px;
        }
        .cat-breadcrumb:hover {
            text-decoration: underline;
            color: var(--crimson-hover);
        }
        .article-date {
            font-size: 0.82rem;
            color: var(--ink-light);
        }

        .article-headline {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1.9rem;
            font-weight: 900;
            line-height: 1.38;
            color: var(--ink-black);
            margin-bottom: 16px;
        }
        @media (max-width: 576px) {
            .article-headline {
                font-size: 1.45rem;
            }
        }

        .article-meta-bar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 22px;
            font-size: 0.86rem;
            color: var(--ink-gray);
        }
        .author-dot {
            display: inline-block;
            width: 4px;
            height: 4px;
            background-color: #9ca3af;
            border-radius: 50%;
            margin: 0 8px;
            vertical-align: middle;
        }

        .btn-save-article {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.8rem;
            font-weight: 700;
            padding: 5px 13px;
            border-radius: 6px;
            text-decoration: none;
            border: 1px solid #d6d3cd;
            background-color: #faf9f6;
            color: var(--ink-black);
            transition: all 0.15s;
        }
        .btn-save-article:hover {
            border-color: var(--crimson);
            color: var(--crimson);
            background-color: #fdf6f6;
        }
        .btn-save-article.saved {
            background-color: var(--crimson);
            border-color: var(--crimson);
            color: #ffffff;
        }
        .btn-save-article.saved:hover {
            background-color: var(--crimson-hover);
            border-color: var(--crimson-hover);
            color: #ffffff;
        }

        .article-sapo {
            font-size: 1.06rem;
            font-weight: 600;
            line-height: 1.65;
            color: var(--ink-black);
            margin-bottom: 22px;
        }

        .article-figure {
            margin: 0 0 24px 0;
            text-align: center;
            background: #f3f2ee;
            border: 1px solid #efede7;
        }
        .article-figure img {
            max-width: 100%;
            max-height: 460px;
            object-fit: cover;
        }

        .article-body {
            font-size: 1.05rem;
            line-height: 1.85;
            color: var(--ink-black);
            word-break: break-word;
        }
        .article-body::first-letter {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 2.8rem;
            font-weight: 700;
            float: left;
            line-height: 0.85;
            padding-right: 10px;
            padding-top: 4px;
            color: var(--crimson);
        }

        .article-end-bar {
            margin-top: 32px;
            padding-top: 16px;
            border-top: 1px solid var(--rule-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .comment-section {
            background: var(--surface);
            border: 1px solid var(--rule-color);
            padding: 26px 32px;
            margin-top: 20px;
        }
        .comment-heading {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1.05rem;
            font-weight: 900;
            text-transform: uppercase;
            color: var(--ink-black);
            border-bottom: 2px solid var(--crimson);
            display: inline-block;
            padding-bottom: 6px;
            margin-bottom: 18px;
        }
        .comment-textarea {
            border-radius: 6px;
            border: 1px solid #d6d3cd;
            font-size: 0.94rem;
            background-color: #faf9f6;
        }
        .comment-textarea:focus {
            background-color: #ffffff;
            border-color: var(--ink-black);
            box-shadow: none;
        }
        .btn-send-comment {
            background-color: var(--crimson);
            color: #ffffff;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 8px 20px;
            border-radius: 6px;
            border: none;
            transition: background 0.15s;
        }
        .btn-send-comment:hover {
            background-color: var(--crimson-hover);
            color: #ffffff;
        }
        .comment-item {
            padding: 14px 0;
            border-bottom: 1px solid var(--rule-color);
        }
        .comment-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .comment-avatar {
            width: 34px;
            height: 34px;
            background-color: #f3f1ea;
            border: 1px solid #d6d3cd;
            color: var(--ink-black);
            font-weight: 800;
            font-size: 0.82rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            flex-shrink: 0;
        }

        .related-box {
            background: var(--surface);
            border: 1px solid var(--rule-color);
            padding: 20px 22px;
        }
        .related-heading {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1.02rem;
            font-weight: 900;
            text-transform: uppercase;
            color: var(--ink-black);
            border-bottom: 2px solid var(--rule-dark);
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .related-item {
            display: flex;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid var(--rule-color);
        }
        .related-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .related-thumb {
            width: 92px;
            height: 62px;
            object-fit: cover;
            flex-shrink: 0;
            background: #f3f2ee;
            border: 1px solid #efede7;
        }
        .related-link {
            font-size: 0.88rem;
            font-weight: 600;
            line-height: 1.4;
            color: var(--ink-black);
            text-decoration: none;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            transition: color 0.15s;
        }
        .related-link:hover {
            color: var(--crimson);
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
                            <a class="nav-link <?= ($baiViet['MaCM'] == $cm['MaCM']) ? 'active' : '' ?>" 
                               href="index.php?macm=<?= $cm['MaCM'] ?>">
                               <?= htmlspecialchars($cm['TenCM']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </nav>
    </header>

    <div class="container my-4">
        <?= $thongBao ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <article class="article-paper">
                    <div class="article-topbar">
                        <a href="index.php?macm=<?= htmlspecialchars($baiViet['MaCM']) ?>" class="cat-breadcrumb">
                            <?= htmlspecialchars($baiViet['TenCM'] ?? 'Tin tức') ?>
                        </a>
                        <span class="article-date">
                            <?= date('d/m/Y - H:i', strtotime($baiViet['NgayTao'])) ?>
                        </span>
                    </div>

                    <h1 class="article-headline"><?= htmlspecialchars($baiViet['TieuDe']) ?></h1>

                    <div class="article-meta-bar">
                        <div>
                            <span>Tác giả: <strong class="text-dark"><?= htmlspecialchars($baiViet['TacGia'] ?? 'Ban Biên Tập') ?></strong></span>
                            <span class="author-dot"></span>
                            <span><?= number_format($baiViet['LuotXem']) ?> lượt đọc</span>
                        </div>

                        <div>
                            <?php if ($maND): ?>
                                <?php if ($daLuu): ?>
                                    <a href="chitiet.php?id=<?= $maBV ?>&action=boluu" class="btn-save-article saved">
                                        Đã lưu bài
                                    </a>
                                <?php else: ?>
                                    <a href="chitiet.php?id=<?= $maBV ?>&action=luu" class="btn-save-article">
                                        Lưu bài viết
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="login.php" class="text-muted text-decoration-none small">Đăng nhập để lưu bài</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($baiViet['TomTat'])): ?>
                        <p class="article-sapo">
                            <?= nl2br(htmlspecialchars($baiViet['TomTat'])) ?>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($baiViet['HinhAnh'])): ?>
                        <?php 
                            $imgSrc = 'upload/' . htmlspecialchars($baiViet['HinhAnh']);
                            if (strpos($baiViet['HinhAnh'], 'upload/') !== false || strpos($baiViet['HinhAnh'], 'uploads/') !== false) {
                                $imgSrc = htmlspecialchars($baiViet['HinhAnh']);
                            }
                        ?>
                        <figure class="article-figure">
                            <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($baiViet['TieuDe']) ?>">
                        </figure>
                    <?php endif; ?>

                    <div class="article-body">
                        <?= nl2br(htmlspecialchars($baiViet['NoiDung'])) ?>
                    </div>

                    <div class="article-end-bar">
                        <a href="index.php?macm=<?= htmlspecialchars($baiViet['MaCM']) ?>" class="text-decoration-none text-secondary small fw-semibold">
                            &larr; Xem thêm tin <?= htmlspecialchars($baiViet['TenCM'] ?? '') ?>
                        </a>
                        <div class="fw-bold text-dark small">
                            Theo <?= htmlspecialchars($baiViet['TacGia'] ?? 'TanTu Tin Tức') ?>
                        </div>
                    </div>
                </article>

                <section class="comment-section">
                    <div class="comment-heading">Ý kiến bạn đọc (<?= count($danhSachBL) ?>)</div>

                    <?php if ($maND): ?>
                        <form action="chitiet.php?id=<?= $maBV ?>" method="POST" class="mb-4">
                            <div class="mb-2">
                                <textarea name="noidung" class="form-control comment-textarea" rows="3" placeholder="Chia sẻ ý kiến của bạn về bài viết này..." required></textarea>
                            </div>
                            <div class="text-end">
                                <button type="submit" name="btn_binhluan" class="btn-send-comment">Gửi bình luận</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="p-3 bg-light border text-center small text-muted mb-3">
                            Bạn cần <a href="login.php" class="fw-bold text-danger text-decoration-none">đăng nhập</a> để tham gia bình luận.
                        </div>
                    <?php endif; ?>

                    <div>
                        <?php foreach ($danhSachBL as $bl): 
                            $chuCaiDauBL = mb_strtoupper(mb_substr(trim($bl['HoTen']), 0, 1, 'UTF-8'), 'UTF-8');
                        ?>
                            <div class="comment-item d-flex gap-3">
                                <div class="comment-avatar"><?= htmlspecialchars($chuCaiDauBL) ?></div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <strong class="text-dark" style="font-size: 0.9rem;"><?= htmlspecialchars($bl['HoTen']) ?></strong>
                                        <small class="text-muted" style="font-size: 0.78rem;"><?= date('d/m/Y H:i', strtotime($bl['NgayTao'])) ?></small>
                                    </div>
                                    <p class="mb-0 text-secondary" style="font-size: 0.92rem; line-height: 1.55;">
                                        <?= nl2br(htmlspecialchars($bl['NoiDung'])) ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php if (empty($danhSachBL)): ?>
                            <p class="text-muted text-center small py-3 mb-0">Chưa có ý kiến nào. Hãy là người đầu tiên bình luận!</p>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <div class="col-lg-4">
                <aside class="related-box">
                    <div class="related-heading">Tin cùng chuyên mục</div>

                    <?php if (!empty($tinCungChuyenMuc)): ?>
                        <?php foreach ($tinCungChuyenMuc as $tin): 
                            $thumb = 'https://via.placeholder.com/160x110/eae8e1/8c8980?text=TanTu';
                            if (!empty($tin['HinhAnh'])) {
                                if (strpos($tin['HinhAnh'], 'upload/') !== false || strpos($tin['HinhAnh'], 'uploads/') !== false) {
                                    $thumb = htmlspecialchars($tin['HinhAnh']);
                                } else {
                                    $thumb = 'upload/' . htmlspecialchars($tin['HinhAnh']);
                                }
                            }
                        ?>
                            <div class="related-item">
                                <a href="chitiet.php?id=<?= $tin['MaBV'] ?>">
                                    <img src="<?= $thumb ?>" class="related-thumb" alt="<?= htmlspecialchars($tin['TieuDe']) ?>">
                                </a>
                                <div>
                                    <a href="chitiet.php?id=<?= $tin['MaBV'] ?>" class="related-link">
                                        <?= htmlspecialchars($tin['TieuDe']) ?>
                                    </a>
                                    <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                        <?= date('d/m/Y', strtotime($tin['NgayTao'])) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted small mb-0">Chưa có bài viết khác trong chuyên mục này.</p>
                    <?php endif; ?>
                </aside>
            </div>
        </div>
    </div>

    <?php if (file_exists('footer.php')) require 'footer.php'; ?>

</body>
</html>