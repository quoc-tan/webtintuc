<?php
session_start();
require 'connect.php';

if (!isset($_SESSION['MaND']) || $_SESSION['VaiTro'] != 'QuanTriVien') {
    header("Location: login.php");
    exit();
}

// Đếm số liệu thống kê
$tongChuyenMuc = $pdo->query("SELECT COUNT(*) FROM ChuyenMuc")->fetchColumn();
$tongBaiViet   = $pdo->query("SELECT COUNT(*) FROM BaiViet")->fetchColumn();
$tongNguoiDung = $pdo->query("SELECT COUNT(*) FROM NguoiDung")->fetchColumn();
$tongBinhLuan  = $pdo->query("SELECT COUNT(*) FROM BinhLuan")->fetchColumn();

// Đếm số bài đã đăng để hiển thị tỷ lệ xuất bản
$soBaiDaDang = $pdo->query("SELECT COUNT(*) FROM BaiViet WHERE TrangThai = 'DaDang'")->fetchColumn();
$tyLeDaDang  = ($tongBaiViet > 0) ? round(($soBaiDaDang / $tongBaiViet) * 100) : 0;

// Lấy danh sách bài viết mới nhất để hiển thị ở bảng tổng quan
$sqlBV = "SELECT bv.*, cm.TenCM, nd.HoTen AS TenTacGia 
          FROM BaiViet bv
          LEFT JOIN ChuyenMuc cm ON bv.MaCM = cm.MaCM
          LEFT JOIN NguoiDung nd ON bv.MaND = nd.MaND
          ORDER BY bv.NgayTao DESC LIMIT 10";
$danhSachBV = $pdo->query($sqlBV)->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Trị Tòa Soạn - TanTu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-canvas: #f3f2ee;
            --surface: #ffffff;
            --forest-dark: #112a24;
            --forest-mid: #1a3c34;
            --emerald-accent: #0f766e;
            --amber-accent: #d97706;
            --text-primary: #18181b;
            --text-muted: #6b7280;
            --border-subtle: #e5e4df;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-canvas);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--text-primary);
            margin: 0;
            padding: 18px;
        }

        /* KHUNG TỔNG THỂ CÓ SIDEBAR NỔI */
        .studio-shell {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 240px 1fr;
            gap: 20px;
            min-height: calc(100vh - 36px);
        }

        @media (max-width: 992px) {
            .studio-shell {
                grid-template-columns: 1fr;
            }
        }

        /* SIDEBAR NỔI TÔNG XANH RỪNG SÂU (KHÔNG ICON) */
        .nav-rail {
            background: linear-gradient(180deg, var(--forest-dark) 0%, var(--forest-mid) 100%);
            border-radius: 16px;
            padding: 28px 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 12px 30px rgba(17, 42, 36, 0.16);
            color: #ffffff;
        }

        .brand-block {
            padding: 0 10px 24px 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 22px;
        }

        .brand-title {
            font-size: 1.4rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #ffffff;
            text-decoration: none;
            display: block;
        }

        .brand-title span {
            color: #fbbf24;
        }

        .brand-subtitle {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 1.4px;
            color: #9ca3af;
            margin-top: 4px;
        }

        .menu-group-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #6ee7b7;
            opacity: 0.7;
            padding: 0 12px;
            margin-bottom: 8px;
        }

        .rail-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .rail-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 11px 14px;
            border-radius: 10px;
            color: #d1d5db;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .rail-link:hover {
            background-color: rgba(255, 255, 255, 0.08);
            color: #ffffff;
        }

        .rail-link.active {
            background-color: #fbbf24;
            color: #112a24;
            font-weight: 700;
            box-shadow: 0 4px 14px rgba(251, 191, 36, 0.28);
        }

        .rail-num {
            font-size: 0.72rem;
            opacity: 0.7;
            font-weight: 700;
        }

        .rail-footer {
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .btn-rail-site {
            display: block;
            text-align: center;
            padding: 9px 12px;
            border-radius: 8px;
            background-color: rgba(255, 255, 255, 0.09);
            color: #f9fafb;
            text-decoration: none;
            font-size: 0.84rem;
            font-weight: 600;
            transition: background 0.2s;
        }

        .btn-rail-site:hover {
            background-color: rgba(255, 255, 255, 0.18);
            color: #ffffff;
        }

        .btn-rail-exit {
            display: block;
            text-align: center;
            padding: 8px 12px;
            border-radius: 8px;
            color: #fca5a5;
            text-decoration: none;
            font-size: 0.83rem;
            font-weight: 600;
            transition: all 0.2s;
        }

        .btn-rail-exit:hover {
            color: #ffffff;
            background-color: rgba(220, 38, 38, 0.25);
        }

        /* KHU VỰC LÀM VIỆC CHÍNH */
        .workspace {
            display: flex;
            flex-direction: column;
            gap: 20px;
            min-width: 0;
        }

        /* THANH CHÀO TRÊN CÙNG */
        .workspace-header {
            background-color: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            padding: 20px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            box-shadow: 0 2px 10px rgba(24, 24, 27, 0.03);
        }

        .workspace-header h1 {
            font-size: 1.38rem;
            font-weight: 800;
            margin: 0;
            color: var(--forest-dark);
        }

        .workspace-header p {
            margin: 3px 0 0 0;
            font-size: 0.88rem;
            color: var(--text-muted);
        }

        .user-chip {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background-color: #faf9f6;
            border: 1px solid var(--border-subtle);
            padding: 7px 16px;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--forest-dark);
        }

        .role-tag {
            background-color: #ecfdf5;
            color: var(--emerald-accent);
            border: 1px solid #a7f3d0;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 5px;
            text-transform: uppercase;
        }

        /* KHỐI BENTO THỐNG KÊ BẤT ĐỐI XỨNG */
        .bento-stats {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 20px;
        }

        @media (max-width: 860px) {
            .bento-stats {
                grid-template-columns: 1fr;
            }
        }

        /* Thẻ nổi bật bên trái: Kho bài viết */
        .featured-metric-card {
            background: linear-gradient(135deg, #ffffff 0%, #f7faf9 100%);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            padding: 26px 30px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 4px 16px rgba(17, 42, 36, 0.04);
            position: relative;
            overflow: hidden;
        }

        .featured-metric-card::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 150px;
            height: 150px;
            background: radial-gradient(circle, rgba(15, 118, 110, 0.09) 0%, transparent 70%);
            pointer-events: none;
        }

        .featured-eyebrow {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--emerald-accent);
            margin-bottom: 8px;
        }

        .featured-big-num {
            font-size: 3rem;
            font-weight: 800;
            line-height: 1;
            color: var(--forest-dark);
            letter-spacing: -1px;
        }

        .progress-track {
            height: 7px;
            background-color: #e5e7eb;
            border-radius: 99px;
            overflow: hidden;
            margin: 16px 0 8px 0;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--forest-dark), var(--emerald-accent));
            border-radius: 99px;
        }

        /* 3 thẻ bên phải xếp tầng */
        .stacked-metrics {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .mini-stat-row {
            background-color: var(--surface);
            border: 1px solid var(--border-subtle);
            border-left: 4px solid var(--emerald-accent);
            border-radius: 12px;
            padding: 15px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .mini-stat-row:nth-child(2) {
            border-left-color: var(--amber-accent);
        }

        .mini-stat-row:nth-child(3) {
            border-left-color: #4f46e5;
        }

        .mini-stat-row:hover {
            transform: translateX(4px);
            box-shadow: 0 6px 16px rgba(17, 42, 36, 0.06);
        }

        .mini-stat-name {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .mini-stat-desc {
            font-size: 0.78rem;
            color: var(--text-muted);
        }

        .mini-stat-count {
            font-size: 1.55rem;
            font-weight: 800;
            color: var(--forest-dark);
        }

        /* BẢNG BÀI VIẾT MỚI NHẤT */
        .table-card {
            background-color: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            padding: 24px 28px;
            box-shadow: 0 2px 10px rgba(24, 24, 27, 0.03);
        }

        .table-card-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .table-card-head h2 {
            font-size: 1.08rem;
            font-weight: 800;
            margin: 0;
            color: var(--forest-dark);
        }

        .btn-dark-action {
            background-color: var(--forest-dark);
            color: #ffffff;
            font-size: 0.83rem;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            transition: background 0.2s;
        }

        .btn-dark-action:hover {
            background-color: var(--emerald-accent);
            color: #ffffff;
        }

        .custom-table {
            width: 100%;
            border-collapse: collapse;
        }

        .custom-table thead th {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--text-muted);
            padding: 12px 14px;
            border-bottom: 2px solid #f3f2ee;
            text-align: left;
            white-space: nowrap;
        }

        .custom-table tbody td {
            padding: 14px 14px;
            border-bottom: 1px solid #f3f2ee;
            font-size: 0.9rem;
            vertical-align: middle;
        }

        .custom-table tbody tr:last-child td {
            border-bottom: none;
        }

        .custom-table tbody tr:hover {
            background-color: #faf9f6;
        }

        .id-pill {
            font-family: Consolas, monospace;
            font-size: 0.8rem;
            font-weight: 700;
            color: #374151;
            background-color: #f3f2ee;
            padding: 4px 8px;
            border-radius: 6px;
        }

        .post-title-link {
            color: var(--text-primary);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.15s;
        }

        .post-title-link:hover {
            color: var(--emerald-accent);
        }

        .cat-pill {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--emerald-accent);
            background-color: #f0fdfa;
            border: 1px solid #ccfbf1;
            padding: 3px 10px;
            border-radius: 6px;
            white-space: nowrap;
        }

        .status-ok {
            font-size: 0.78rem;
            font-weight: 700;
            color: #15803d;
            background-color: #dcfce7;
            padding: 4px 10px;
            border-radius: 6px;
            white-space: nowrap;
        }

        .status-wait {
            font-size: 0.78rem;
            font-weight: 700;
            color: #b45309;
            background-color: #fef3c7;
            padding: 4px 10px;
            border-radius: 6px;
            white-space: nowrap;
        }
    </style>
</head>
<body>

    <div class="studio-shell">
        <!-- THANH ĐIỀU HƯỚNG BÊN TRÁI (XANH RỪNG SÂU - KHÔNG ICON) -->
        <aside class="nav-rail">
            <div>
                <div class="brand-block">
                    <a href="admin.php" class="brand-title">TanTu <span>Studio</span></a>
                    <div class="brand-subtitle">Điều hành nội dung</div>
                </div>

                <div class="menu-group-label">Danh mục quản lý</div>
                <ul class="rail-menu">
                    <li>
                        <a href="admin.php" class="rail-link active">
                            <span>Tổng quan</span>
                            <span class="rail-num">01</span>
                        </a>
                    </li>
                    <li>
                        <a href="adminchuyenmuc.php" class="rail-link">
                            <span>Chuyên mục</span>
                            <span class="rail-num">02</span>
                        </a>
                    </li>
                    <li>
                        <a href="admin_baiviet.php" class="rail-link">
                            <span>Bài viết</span>
                            <span class="rail-num">03</span>
                        </a>
                    </li>
                    <li>
                        <a href="admin_taikhoan.php" class="rail-link">
                            <span>Người dùng</span>
                            <span class="rail-num">04</span>
                        </a>
                    </li>
                    <li>
                        <a href="admin_binhluan.php" class="rail-link">
                            <span>Bình luận</span>
                            <span class="rail-num">05</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="rail-footer">
                <a href="index.php" class="btn-rail-site">Mở trang tin tức</a>
                <a href="logout.php" class="btn-rail-exit">Đăng xuất tài khoản</a>
            </div>
        </aside>

        <!-- NỘI DUNG LÀM VIỆC BÊN PHẢI -->
        <main class="workspace">
            <!-- HEADER CHÀO MỪNG -->
            <header class="workspace-header">
                <div>
                    <h1>Bảng điều khiển tòa soạn</h1>
                    <p>Chào mừng sếp Tân trở lại làm việc!</p>
                </div>
                <div class="user-chip">
                    <span><?= htmlspecialchars($_SESSION['HoTen']) ?></span>
                    <span class="role-tag">Admin</span>
                </div>
            </header>

            <!-- KHỐI THỐNG KÊ BENTO BẤT ĐỐI XỨNG -->
            <section class="bento-stats">
                <!-- Thẻ lớn bên trái: Kho bài viết & Tỷ lệ xuất bản -->
                <div class="featured-metric-card">
                    <div>
                        <div class="featured-eyebrow">Kho lưu trữ bài viết</div>
                        <div class="d-flex align-items-baseline justify-content-between mt-2">
                            <div class="featured-big-num"><?= $tongBaiViet ?> <span style="font-size: 1rem; font-weight: 600; color: #6b7280;">bài viết</span></div>
                            <a href="admin_baiviet.php" class="text-decoration-none fw-bold" style="font-size: 0.85rem; color: var(--emerald-accent);">Mở danh sách &rarr;</a>
                        </div>
                    </div>

                    <div>
                        <div class="progress-track">
                            <div class="progress-fill" style="width: <?= $tyLeDaDang ?>%;"></div>
                        </div>
                        <div class="d-flex justify-content-between" style="font-size: 0.8rem; color: var(--text-muted);">
                            <span>Đã xuất bản: <strong class="text-dark"><?= $soBaiDaDang ?></strong> bài</span>
                            <span>Tỷ lệ hiển thị: <strong class="text-dark"><?= $tyLeDaDang ?>%</strong></span>
                        </div>
                    </div>
                </div>

                <!-- 3 thẻ xếp tầng bên phải -->
                <div class="stacked-metrics">
                    <a href="adminchuyenmuc.php" class="mini-stat-row">
                        <div>
                            <div class="mini-stat-name">Chuyên mục tin</div>
                            <div class="mini-stat-desc">Phân loại nội dung trang chủ</div>
                        </div>
                        <div class="mini-stat-count"><?= $tongChuyenMuc ?></div>
                    </a>

                    <a href="admin_taikhoan.php" class="mini-stat-row">
                        <div>
                            <div class="mini-stat-name">Tài khoản thành viên</div>
                            <div class="mini-stat-desc">Quản trị, biên tập & độc giả</div>
                        </div>
                        <div class="mini-stat-count"><?= $tongNguoiDung ?></div>
                    </a>

                    <a href="admin_binhluan.php" class="mini-stat-row">
                        <div>
                            <div class="mini-stat-name">Phản hồi độc giả</div>
                            <div class="mini-stat-desc">Tổng lượt bình luận dưới bài</div>
                        </div>
                        <div class="mini-stat-count"><?= $tongBinhLuan ?></div>
                    </a>
                </div>
            </section>

            <!-- BẢNG BÀI VIẾT MỚI NHẤT -->
            <section class="table-card">
                <div class="table-card-head">
                    <h2>Bài viết mới đăng gần đây</h2>
                    <a href="admin_baiviet.php" class="btn-dark-action">Quản lý tất cả bài viết</a>
                </div>

                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Mã BV</th>
                                <th>Tiêu đề</th>
                                <th>Chuyên mục</th>
                                <th>Tác giả</th>
                                <th>Trạng thái</th>
                                <th>Ngày tạo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($danhSachBV as $bv): ?>
                                <tr>
                                    <td><span class="id-pill"><?= htmlspecialchars($bv['MaBV']) ?></span></td>
                                    <td>
                                        <a href="chitiet.php?id=<?= $bv['MaBV'] ?>" target="_blank" class="post-title-link">
                                            <?= htmlspecialchars($bv['TieuDe']) ?>
                                        </a>
                                    </td>
                                    <td><span class="cat-pill"><?= htmlspecialchars($bv['TenCM'] ?? 'Chưa rõ') ?></span></td>
                                    <td class="text-secondary fw-semibold" style="font-size: 0.85rem;">
                                        <?= htmlspecialchars($bv['TenTacGia'] ?? 'Ẩn danh') ?>
                                    </td>
                                    <td>
                                        <?php if ($bv['TrangThai'] == 'DaDang'): ?>
                                            <span class="status-ok">Đã đăng</span>
                                        <?php else: ?>
                                            <span class="status-wait">Chờ duyệt</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted" style="font-size: 0.83rem; white-space: nowrap;">
                                        <?= date('d/m/Y H:i', strtotime($bv['NgayTao'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

</body>
</html>