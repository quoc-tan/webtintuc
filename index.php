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

$sqlSidebar = "SELECT bv.MaBV, bv.TieuDe, bv.NgayTao, bv.HinhAnh, cm.TenCM 
               FROM BaiViet bv 
               LEFT JOIN ChuyenMuc cm ON bv.MaCM = cm.MaCM 
               WHERE bv.TrangThai = 'DaDang' 
               ORDER BY bv.LuotXem DESC, bv.NgayTao DESC LIMIT 5";
$stmtSidebar = $pdo->query($sqlSidebar);
$tinSidebar = $stmtSidebar->fetchAll();

$limit = 8;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$tenChuyenMucDangXem = "Tin mới cập nhật";

if (isset($_GET['macm']) && $_GET['macm'] !== '') {
    $maCM = $_GET['macm'];
    foreach ($danhSachCM as $cmItem) {
        if ($cmItem['MaCM'] == $maCM) {
            $tenChuyenMucDangXem = $cmItem['TenCM'];
            break;
        }
    }
    
    $sqlCount = "SELECT COUNT(*) FROM BaiViet WHERE TrangThai = 'DaDang' AND MaCM = :macm";
    $stmtCount = $pdo->prepare($sqlCount);
    $stmtCount->execute(['macm' => $maCM]);
    $totalRecords = $stmtCount->fetchColumn();
    
    $sql = "SELECT bv.MaBV, bv.TieuDe, bv.TomTat, bv.NgayTao, bv.HinhAnh, bv.MaCM, cm.TenCM 
            FROM BaiViet bv 
            LEFT JOIN ChuyenMuc cm ON bv.MaCM = cm.MaCM 
            WHERE bv.TrangThai = 'DaDang' AND bv.MaCM = :macm 
            ORDER BY bv.NgayTao DESC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':macm', $maCM, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
} else {
    $sqlCount = "SELECT COUNT(*) FROM BaiViet WHERE TrangThai = 'DaDang'";
    $stmtCount = $pdo->query($sqlCount);
    $totalRecords = $stmtCount->fetchColumn();
    
    $sql = "WITH RankedBaiViet AS (
                SELECT bv.MaBV, bv.TieuDe, bv.TomTat, bv.NgayTao, bv.HinhAnh, bv.MaCM, cm.TenCM,
                       ROW_NUMBER() OVER (PARTITION BY bv.MaCM ORDER BY bv.NgayTao DESC) AS rn
                FROM BaiViet bv
                LEFT JOIN ChuyenMuc cm ON bv.MaCM = cm.MaCM
                WHERE bv.TrangThai = 'DaDang'
            )
            SELECT MaBV, TieuDe, TomTat, NgayTao, HinhAnh, MaCM, TenCM
            FROM RankedBaiViet
            ORDER BY rn ASC, NgayTao DESC
            LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
}

$danhSachBaiViet = $stmt->fetchAll();
$totalPages = ceil($totalRecords / $limit);

$thuTrongTuan = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
$ngayHienTaiText = $thuTrongTuan[date('w')] . ', ' . date('d/m/Y');

function getThumbUrl($hinhAnh, $fallbackText = 'TanTu') {
    if (!empty($hinhAnh)) {
        if (strpos($hinhAnh, 'upload/') !== false || strpos($hinhAnh, 'uploads/') !== false) {
            return htmlspecialchars($hinhAnh);
        }
        return 'upload/' . htmlspecialchars($hinhAnh);
    }
    return 'https://via.placeholder.com/800x480/eae8e1/8c8980?text=' . urlencode($fallbackText);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TanTu Tin Tức - Trang Chủ</title>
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

        .breaking-strip {
            background: var(--surface);
            border-top: 2px solid var(--ink-black);
            border-bottom: 1px solid var(--rule-color);
            border-left: 1px solid var(--rule-color);
            border-right: 1px solid var(--rule-color);
            padding: 10px 16px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .breaking-label {
            color: var(--crimson);
            font-size: 0.74rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding-right: 14px;
            border-right: 1px solid var(--rule-color);
            white-space: nowrap;
        }
        .breaking-link {
            color: var(--ink-black);
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.15s;
        }
        .breaking-link:hover {
            color: var(--crimson);
        }

        .frontpage-hero {
            background: var(--surface);
            border: 1px solid var(--rule-color);
            padding: 24px;
            margin-bottom: 32px;
        }
        .img-frame {
            overflow: hidden;
            background-color: #f3f2ee;
            border: 1px solid #efede7;
            position: relative;
        }
        .img-frame img {
            transition: transform 0.35s ease;
        }
        .editorial-hover:hover .img-frame img {
            transform: scale(1.03);
        }

        .hero-lead-img {
            width: 100%;
            height: 335px;
            object-fit: cover;
        }
        @media (max-width: 768px) {
            .hero-lead-img { height: 230px; }
        }

        .hero-carousel .carousel-control-prev,
        .hero-carousel .carousel-control-next {
            width: 36px;
            height: 36px;
            top: calc(335px / 2 - 18px);
            background-color: rgba(20, 20, 20, 0.72);
            opacity: 0;
            transition: opacity 0.2s ease, background-color 0.2s ease;
        }
        @media (max-width: 768px) {
            .hero-carousel .carousel-control-prev,
            .hero-carousel .carousel-control-next {
                top: calc(230px / 2 - 18px);
            }
        }
        .hero-carousel:hover .carousel-control-prev,
        .hero-carousel:hover .carousel-control-next {
            opacity: 1;
        }
        .hero-carousel .carousel-control-prev { left: 10px; }
        .hero-carousel .carousel-control-next { right: 10px; }
        .hero-carousel .carousel-control-prev:hover,
        .hero-carousel .carousel-control-next:hover {
            background-color: var(--crimson);
        }
        .hero-carousel .carousel-control-prev-icon,
        .hero-carousel .carousel-control-next-icon {
            width: 16px;
            height: 16px;
        }

        .hero-slide-counter {
            font-size: 0.72rem;
            font-weight: 800;
            font-family: Consolas, monospace;
            color: var(--ink-gray);
            background-color: #faf9f6;
            border: 1px solid var(--rule-color);
            padding: 2px 8px;
            border-radius: 3px;
        }
        .hero-slide-dots {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-left: auto;
        }
        .hero-dot-btn {
            width: 18px;
            height: 4px;
            padding: 0;
            border: none;
            background-color: #d6d3cd;
            cursor: pointer;
            transition: background-color 0.2s ease, width 0.2s ease;
        }
        .hero-dot-btn.active {
            width: 26px;
            background-color: var(--crimson);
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
        .hero-lead-title {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1.62rem;
            font-weight: 900;
            color: var(--ink-black);
            line-height: 1.38;
            text-decoration: none;
            display: block;
            margin: 8px 0 12px 0;
            transition: color 0.15s;
        }
        .hero-lead-title:hover {
            color: var(--crimson);
        }
        .hero-lead-deck {
            font-size: 0.95rem;
            line-height: 1.65;
            color: var(--ink-gray);
            margin-bottom: 0;
        }

        .hero-side-col {
            border-left: 1px solid var(--rule-color);
            padding-left: 24px;
        }
        @media (max-width: 991px) {
            .hero-side-col {
                border-left: none;
                border-top: 1px solid var(--rule-color);
                padding-left: 12px;
                padding-top: 20px;
                margin-top: 20px;
            }
        }
        .sub-story {
            padding-bottom: 18px;
            margin-bottom: 18px;
            border-bottom: 1px solid var(--rule-color);
        }
        .sub-story:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .sub-story-img {
            width: 100%;
            height: 145px;
            object-fit: cover;
        }
        .sub-story-title {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1.02rem;
            font-weight: 700;
            color: var(--ink-black);
            line-height: 1.42;
            text-decoration: none;
            display: block;
            margin-top: 8px;
            margin-bottom: 4px;
            transition: color 0.15s;
        }
        .sub-story-title:hover {
            color: var(--crimson);
        }

        .editorial-section-head {
            border-top: 2px solid var(--rule-dark);
            border-bottom: 1px solid var(--rule-color);
            padding: 10px 0;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .editorial-section-head h2 {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1.15rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: var(--ink-black);
            margin: 0;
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
        .stream-thumb {
            width: 100%;
            height: 165px;
            object-fit: cover;
        }
        .stream-title {
            font-family: 'Merriweather', Georgia, serif;
            color: var(--ink-black);
            font-weight: 700;
            text-decoration: none;
            font-size: 1.15rem;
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
            font-size: 0.92rem;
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

        .custom-pagination {
            display: flex;
            justify-content: flex-end;
            gap: 6px;
            margin-top: 24px;
        }
        .custom-pagination a, .custom-pagination span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 38px;
            height: 38px;
            padding: 0 10px;
            background: var(--surface);
            border: 1px solid #d6d3cd;
            border-radius: 4px;
            text-decoration: none;
            color: var(--ink-black);
            font-weight: 600;
            font-size: 0.88rem;
            transition: all 0.15s;
        }
        .custom-pagination a:hover {
            border-color: var(--ink-black);
            color: var(--crimson);
        }
        .custom-pagination a.active {
            background-color: var(--crimson); 
            color: #ffffff;
            border-color: var(--crimson);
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
                        <a class="nav-link <?= !isset($_GET['macm']) ? 'active' : '' ?>" href="index.php">Trang chủ</a>
                    </li>
                    <?php foreach ($danhSachCM as $cm): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= (isset($_GET['macm']) && $_GET['macm'] == $cm['MaCM']) ? 'active' : '' ?>" 
                               href="index.php?macm=<?= $cm['MaCM'] ?>">
                               <?= htmlspecialchars($cm['TenCM']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </nav>
    </header>

    <div class="container mt-4 mb-5">
        <?php if (count($danhSachBaiViet) > 0): ?>

            <div class="breaking-strip">
                <span class="breaking-label">Tiêu điểm</span>
                <a href="chitiet.php?id=<?= $danhSachBaiViet[0]['MaBV'] ?>" class="breaking-link text-truncate">
                    <?= htmlspecialchars($danhSachBaiViet[0]['TieuDe']) ?>
                </a>
            </div>

            <?php 
            $startIndex = 0;

            if ($page == 1): 
                $tinSlider = array_slice($danhSachBaiViet, 0, 3);
                $soSlide = count($tinSlider);

                $sideStart = $soSlide;
                $sideEnd = min(count($danhSachBaiViet) - 1, $sideStart + 1);
                $startIndex = $sideEnd + 1;
            ?>
                <section class="frontpage-hero">
                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div id="heroLeadCarousel" class="carousel slide hero-carousel" data-bs-ride="carousel" data-bs-interval="4500" data-bs-pause="hover">
                                <div class="carousel-inner">
                                    <?php foreach ($tinSlider as $sIdx => $baiSlide): 
                                        $imgSlide = getThumbUrl($baiSlide['HinhAnh'], 'Tin Noi Bat');
                                    ?>
                                        <div class="carousel-item <?= ($sIdx === 0) ? 'active' : '' ?>">
                                            <article class="editorial-hover">
                                                <a href="chitiet.php?id=<?= $baiSlide['MaBV'] ?>" class="d-block img-frame mb-3">
                                                    <img src="<?= $imgSlide ?>" class="hero-lead-img" alt="<?= htmlspecialchars($baiSlide['TieuDe']) ?>">
                                                </a>
                                                <div class="d-flex align-items-center gap-2 mb-1">
                                                    <a href="index.php?macm=<?= htmlspecialchars($baiSlide['MaCM'] ?? '') ?>" class="kicker-tag">
                                                        <?= htmlspecialchars($baiSlide['TenCM'] ?? 'Tin nổi bật') ?>
                                                    </a>
                                                    <span class="text-muted">&bull;</span>
                                                    <span class="meta-date"><?= date('d/m/Y', strtotime($baiSlide['NgayTao'])) ?></span>

                                                    <?php if ($soSlide > 1): ?>
                                                        <span class="hero-slide-counter ms-2">0<?= $sIdx + 1 ?> / 0<?= $soSlide ?></span>
                                                        <div class="hero-slide-dots">
                                                            <?php for ($d = 0; $d < $soSlide; $d++): ?>
                                                                <button type="button"
                                                                        class="hero-dot-btn <?= ($d === $sIdx) ? 'active' : '' ?>"
                                                                        data-bs-target="#heroLeadCarousel"
                                                                        data-bs-slide-to="<?= $d ?>"
                                                                        aria-label="Tin nổi bật <?= $d + 1 ?>"></button>
                                                            <?php endfor; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <h2>
                                                    <a href="chitiet.php?id=<?= $baiSlide['MaBV'] ?>" class="hero-lead-title">
                                                        <?= htmlspecialchars($baiSlide['TieuDe']) ?>
                                                    </a>
                                                </h2>
                                                <p class="hero-lead-deck">
                                                    <?= htmlspecialchars($baiSlide['TomTat']) ?>
                                                </p>
                                            </article>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <?php if ($soSlide > 1): ?>
                                    <button class="carousel-control-prev" type="button" data-bs-target="#heroLeadCarousel" data-bs-slide="prev" aria-label="Tin trước">
                                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                    </button>
                                    <button class="carousel-control-next" type="button" data-bs-target="#heroLeadCarousel" data-bs-slide="next" aria-label="Tin tiếp theo">
                                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-lg-4 hero-side-col d-flex flex-column justify-content-between">
                            <?php 
                            for ($h = $sideStart; $h <= $sideEnd; $h++): 
                                if (isset($danhSachBaiViet[$h])):
                                    $baiPhu = $danhSachBaiViet[$h];
                                    $imgPhu = getThumbUrl($baiPhu['HinhAnh'], 'Tin Tuc');
                            ?>
                                <article class="sub-story editorial-hover">
                                    <a href="chitiet.php?id=<?= $baiPhu['MaBV'] ?>" class="d-block img-frame">
                                        <img src="<?= $imgPhu ?>" class="sub-story-img" alt="<?= htmlspecialchars($baiPhu['TieuDe']) ?>">
                                    </a>
                                    <div class="mt-2">
                                        <a href="index.php?macm=<?= htmlspecialchars($baiPhu['MaCM'] ?? '') ?>" class="kicker-tag" style="font-size: 0.68rem;">
                                            <?= htmlspecialchars($baiPhu['TenCM'] ?? 'Tin tức') ?>
                                        </a>
                                    </div>
                                    <h3>
                                        <a href="chitiet.php?id=<?= $baiPhu['MaBV'] ?>" class="sub-story-title">
                                            <?= htmlspecialchars($baiPhu['TieuDe']) ?>
                                        </a>
                                    </h3>
                                    <span class="meta-date"><?= date('d/m/Y', strtotime($baiPhu['NgayTao'])) ?></span>
                                </article>
                            <?php 
                                endif;
                            endfor; 
                            ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="editorial-section-head">
                        <h2><?= htmlspecialchars($tenChuyenMucDangXem) ?></h2>
                        <span class="meta-date">Trang <?= $page ?> / <?= max(1, $totalPages) ?></span>
                    </div>

                    <?php if ($startIndex < count($danhSachBaiViet)): ?>
                        <div class="stream-container">
                            <?php 
                            $total = count($danhSachBaiViet);
                            for ($i = $startIndex; $i < $total; $i++): 
                                $baiViet = $danhSachBaiViet[$i];
                                $imgSrc = getThumbUrl($baiViet['HinhAnh'], 'Tin Tuc');
                            ?>
                                <article class="stream-article editorial-hover">
                                    <div class="row align-items-center g-3">
                                        <div class="col-md-4 col-sm-12">
                                            <a href="chitiet.php?id=<?= $baiViet['MaBV'] ?>" class="d-block img-frame">
                                                <img src="<?= $imgSrc ?>" class="stream-thumb" alt="<?= htmlspecialchars($baiViet['TieuDe']) ?>">
                                            </a>
                                        </div>
                                        <div class="col-md-8 col-sm-12">
                                            <a href="index.php?macm=<?= htmlspecialchars($baiViet['MaCM'] ?? '') ?>" class="kicker-tag">
                                                <?= htmlspecialchars($baiViet['TenCM'] ?? 'Tin tức') ?>
                                            </a>
                                            <h3>
                                                <a href="chitiet.php?id=<?= $baiViet['MaBV'] ?>" class="stream-title">
                                                    <?= htmlspecialchars($baiViet['TieuDe']) ?>
                                                </a>
                                            </h3>
                                            <p class="stream-summary">
                                                <?= htmlspecialchars($baiViet['TomTat']) ?>
                                            </p>
                                            <span class="meta-date"><?= date('d/m/Y', strtotime($baiViet['NgayTao'])) ?></span>
                                        </div>
                                    </div>
                                </article>
                            <?php endfor; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($totalPages > 1): ?>
                        <nav class="custom-pagination" aria-label="Phân trang bài viết">
                            <?php 
                            $urlQuery = isset($_GET['macm']) ? "&macm=" . urlencode($_GET['macm']) : "";
                            $maxVisible = 10;
                            $startPage = max(1, $page - floor($maxVisible / 2));
                            $endPage = $startPage + $maxVisible - 1;
                            
                            if ($endPage > $totalPages) {
                                $endPage = $totalPages;
                                $startPage = max(1, $endPage - $maxVisible + 1);
                            }
                            ?>

                            <?php if ($page > 1): ?>
                                <a href="?page=<?= ($page - 1) ?><?= $urlQuery ?>">Trước</a>
                            <?php endif; ?>

                            <?php if ($startPage > 1): ?>
                                <a href="?page=1<?= $urlQuery ?>">1</a>
                                <?php if ($startPage > 2): ?>
                                    <span style="border: none; background: transparent; padding: 0 4px;">...</span>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                <a href="?page=<?= $i ?><?= $urlQuery ?>" class="<?= ($i == $page) ? 'active' : '' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($endPage < $totalPages): ?>
                                <?php if ($endPage < $totalPages - 1): ?>
                                    <span style="border: none; background: transparent; padding: 0 4px;">...</span>
                                <?php endif; ?>
                                <a href="?page=<?= $totalPages ?><?= $urlQuery ?>"><?= $totalPages ?></a>
                            <?php endif; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?= ($page + 1) ?><?= $urlQuery ?>">Sau</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </div>

                <aside class="col-lg-4">
                    <div class="sidebar-editorial">
                        <h3 class="sidebar-head">Tin tiêu biểu</h3>
                        <?php foreach ($tinSidebar as $idx => $topBv): ?>
                            <div class="sidebar-row">
                                <span class="sidebar-index">0<?= $idx + 1 ?></span>
                                <div>
                                    <a href="chitiet.php?id=<?= $topBv['MaBV'] ?>" class="sidebar-story-link">
                                        <?= htmlspecialchars($topBv['TieuDe']) ?>
                                    </a>
                                    <span class="meta-date">
                                        <?= htmlspecialchars($topBv['TenCM'] ?? '') ?> &bull; <?= date('d/m/Y', strtotime($topBv['NgayTao'])) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </aside>
            </div>

        <?php else: ?>
            <div class="bg-white border p-5 text-center text-muted">Hiện chưa có bài viết nào trong mục này.</div>
        <?php endif; ?>
    </div>

    <?php require 'footer.php'; ?>
</body>
</html>