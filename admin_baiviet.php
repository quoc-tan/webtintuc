<?php
session_start();
require 'connect.php';

// Kiểm tra quyền truy cập: Chỉ Quản trị viên và Biên tập viên mới được vào
if (!isset($_SESSION['MaND']) || ($_SESSION['VaiTro'] != 'QuanTriVien' && $_SESSION['VaiTro'] != 'BienTapVien')) {
    header("Location: login.php");
    exit();
}

$vaiTro = $_SESSION['VaiTro'];
$maNDHienTai = $_SESSION['MaND'];
$thongBao = "";

// Lấy danh sách chuyên mục cho Form thêm bài viết
$stmtCM = $pdo->query("SELECT * FROM ChuyenMuc ORDER BY TenCM ASC");
$danhSachCM = $stmtCM->fetchAll();

// ==================== XỬ LÝ THÊM BÀI VIẾT MỚI (FORM BÊN TRÁI) ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_thembaiviet'])) {
    $tieude = trim($_POST['tieude']);
    $tomtat = trim($_POST['tomtat']);
    $noidung = trim($_POST['noidung']);
    $macm = $_POST['macm'];
    $tenFileAnh = "";

    // Xử lý upload hình ảnh
    if (isset($_FILES['hinhanh']) && $_FILES['hinhanh']['error'] == 0) {
        $thuMucUpload = 'upload/';
        if (!is_dir($thuMucUpload)) {
            mkdir($thuMucUpload, 0777, true);
        }
        $tenFileAnh = time() . '_' . basename($_FILES['hinhanh']['name']);
        move_uploaded_file($_FILES['hinhanh']['tmp_name'], $thuMucUpload . $tenFileAnh);
    }

    if (!empty($tieude) && !empty($noidung) && !empty($macm)) {
        $maBV = 'BV' . time();
        $trangThai = ($vaiTro == 'QuanTriVien') ? 'DaDang' : 'ChoDuyet';
        $ngayTao = date('Y-m-d H:i:s');

        $sqlInsert = "INSERT INTO BaiViet (MaBV, TieuDe, TomTat, NoiDung, HinhAnh, NgayTao, TrangThai, MaCM, MaND) 
                      VALUES (:mabv, :tieude, :tomtat, :noidung, :hinhanh, :ngaytao, :trangthai, :macm, :mand)";
        $stmtInsert = $pdo->prepare($sqlInsert);
        $ketQua = $stmtInsert->execute([
            'mabv' => $maBV,
            'tieude' => $tieude,
            'tomtat' => $tomtat,
            'noidung' => $noidung,
            'hinhanh' => $tenFileAnh,
            'ngaytao' => $ngayTao,
            'trangthai' => $trangThai,
            'macm' => $macm,
            'mand' => $maNDHienTai
        ]);

        if ($ketQua) {
            $thongBao = "<div class='alert alert-success border-0 shadow-sm rounded-3 py-2 small mb-3'>Thêm bài viết mới thành công!</div>";
        } else {
            $thongBao = "<div class='alert alert-danger border-0 shadow-sm rounded-3 py-2 small mb-3'>Đã xảy ra lỗi khi thêm bài viết.</div>";
        }
    } else {
        $thongBao = "<div class='alert alert-warning border-0 shadow-sm rounded-3 py-2 small mb-3'>Vui lòng nhập đủ Chuyên mục, Tiêu đề và Nội dung!</div>";
    }
}

// ==================== XỬ LÝ LỌC / TÌM KIẾM BÀI VIẾT ====================
$tuKhoa = isset($_GET['tukhoa']) ? trim($_GET['tukhoa']) : '';

$sql = "SELECT bv.*, cm.TenCM, nd.HoTen AS TenTacGia 
        FROM BaiViet bv
        LEFT JOIN ChuyenMuc cm ON bv.MaCM = cm.MaCM
        LEFT JOIN NguoiDung nd ON bv.MaND = nd.MaND";

if (!empty($tuKhoa)) {
    $sql .= " WHERE bv.TieuDe LIKE :tukhoa1 OR nd.HoTen LIKE :tukhoa2";
    $sql .= " ORDER BY bv.NgayTao DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'tukhoa1' => '%' . $tuKhoa . '%',
        'tukhoa2' => '%' . $tuKhoa . '%'
    ]);
} else {
    $sql .= " ORDER BY bv.NgayTao DESC";
    $stmt = $pdo->query($sql);
}

$danhSachBaiViet = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Bài Viết - TanTu Studio</title>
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

        /* HEADER TRÊN CÙNG */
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

        .role-tag-editor {
            background-color: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        /* THẺ NỘI DUNG */
        .studio-card {
            background-color: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            padding: 24px 28px;
            box-shadow: 0 2px 10px rgba(24, 24, 27, 0.03);
        }

        .card-heading {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--forest-dark);
            margin: 0 0 18px 0;
            padding-bottom: 12px;
            border-bottom: 1px solid #f3f2ee;
        }

        /* FORM NHẬP LIỆU */
        .studio-label {
            font-size: 0.82rem;
            font-weight: 700;
            color: #374151;
            margin-bottom: 6px;
        }

        .studio-input {
            border: 1px solid #d6d3cd;
            border-radius: 10px;
            padding: 9px 13px;
            font-size: 0.89rem;
            background-color: #faf9f6;
            transition: all 0.2s;
        }

        .studio-input:focus {
            background-color: #ffffff;
            border-color: var(--emerald-accent);
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
        }

        .btn-forest-submit {
            background-color: var(--forest-dark);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.9rem;
            padding: 11px 18px;
            border-radius: 10px;
            border: none;
            transition: background 0.2s;
        }

        .btn-forest-submit:hover {
            background-color: var(--emerald-accent);
            color: #ffffff;
        }

        /* THANH TÌM KIẾM TRONG BẢNG */
        .search-bar-box {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .search-field {
            border: 1px solid #d6d3cd;
            border-radius: 9px;
            padding: 6px 12px;
            font-size: 0.85rem;
            background-color: #faf9f6;
            width: 220px;
        }

        .search-field:focus {
            outline: none;
            background-color: #ffffff;
            border-color: var(--emerald-accent);
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
        }

        .btn-search-forest {
            background-color: var(--forest-dark);
            color: #ffffff;
            font-size: 0.83rem;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 9px;
            border: none;
            transition: background 0.15s;
        }

        .btn-search-forest:hover {
            background-color: var(--emerald-accent);
        }

        .btn-reset-search {
            background-color: #f3f2ee;
            color: #374151;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 6px 11px;
            border-radius: 9px;
            text-decoration: none;
            border: 1px solid #e5e4df;
        }

        .btn-reset-search:hover {
            background-color: #e5e4df;
            color: #111827;
        }

        /* BẢNG DỮ LIỆU */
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
            padding: 12px 12px;
            border-bottom: 2px solid #f3f2ee;
            text-align: left;
            white-space: nowrap;
        }

        .custom-table tbody td {
            padding: 14px 12px;
            border-bottom: 1px solid #f3f2ee;
            font-size: 0.89rem;
            vertical-align: middle;
        }

        .custom-table tbody tr:last-child td {
            border-bottom: none;
        }

        .custom-table tbody tr:hover {
            background-color: #faf9f6;
        }

        .article-title-link {
            color: var(--text-primary);
            font-weight: 700;
            text-decoration: none;
            line-height: 1.4;
            display: block;
            transition: color 0.15s;
        }

        .article-title-link:hover {
            color: var(--emerald-accent);
        }

        .cat-pill {
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--emerald-accent);
            background-color: #f0fdfa;
            border: 1px solid #ccfbf1;
            padding: 3px 9px;
            border-radius: 6px;
            display: inline-block;
            white-space: nowrap;
        }

        .status-ok {
            font-size: 0.76rem;
            font-weight: 700;
            color: #15803d;
            background-color: #dcfce7;
            padding: 4px 9px;
            border-radius: 6px;
            white-space: nowrap;
        }

        .status-wait {
            font-size: 0.76rem;
            font-weight: 700;
            color: #b45309;
            background-color: #fef3c7;
            padding: 4px 9px;
            border-radius: 6px;
            white-space: nowrap;
        }

        /* NÚT THAO TÁC TRONG BẢNG */
        .action-btn {
            font-size: 0.78rem;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 7px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.15s;
            white-space: nowrap;
        }

        .action-approve {
            background-color: #ecfdf5;
            color: #0f766e;
            border: 1px solid #a7f3d0;
        }

        .action-approve:hover {
            background-color: #0f766e;
            border-color: #0f766e;
            color: #ffffff;
        }

        .action-edit {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .action-edit:hover {
            background-color: #f59e0b;
            border-color: #f59e0b;
            color: #ffffff;
        }

        .action-delete {
            background-color: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .action-delete:hover {
            background-color: #dc2626;
            border-color: #dc2626;
            color: #ffffff;
        }

        .no-perm-tag {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
            background-color: #f3f2ee;
            padding: 4px 9px;
            border-radius: 6px;
            white-space: nowrap;
        }
    </style>
</head>
<body>

    <div class="studio-shell">
        <!-- THANH ĐIỀU HƯỚNG BÊN TRÁI (ĐỒNG BỘ ADMIN.PHP - KHÔNG ICON) -->
        <aside class="nav-rail">
            <div>
                <div class="brand-block">
                    <a href="<?= $vaiTro == 'QuanTriVien' ? 'admin.php' : 'admin_baiviet.php' ?>" class="brand-title">TanTu <span>Studio</span></a>
                    <div class="brand-subtitle"><?= $vaiTro == 'QuanTriVien' ? 'Điều hành nội dung' : 'Không gian biên tập' ?></div>
                </div>

                <div class="menu-group-label">Danh mục quản lý</div>
                <ul class="rail-menu">
                    <?php if ($vaiTro == 'QuanTriVien'): ?>
                        <li>
                            <a href="admin.php" class="rail-link">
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
                            <a href="admin_baiviet.php" class="rail-link active">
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
                    <?php else: ?>
                        <li>
                            <a href="admin_baiviet.php" class="rail-link active">
                                <span>Bài viết của tôi</span>
                                <span class="rail-num">01</span>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="rail-footer">
                <a href="index.php" class="btn-rail-site">Mở trang tin tức</a>
                <a href="logout.php" class="btn-rail-exit">Đăng xuất tài khoản</a>
            </div>
        </aside>

        <!-- KHU VỰC NỘI DUNG BÊN PHẢI -->
        <main class="workspace">
            <!-- HEADER TRÊN CÙNG -->
            <header class="workspace-header">
                <div>
                    <h1>Quản lý bài viết</h1>
                    <p>Đăng tải, kiểm duyệt và chỉnh sửa nội dung tin tức trên hệ thống</p>
                </div>
                <div class="user-chip">
                    <span><?= htmlspecialchars($_SESSION['HoTen']) ?></span>
                    <span class="role-tag <?= $vaiTro != 'QuanTriVien' ? 'role-tag-editor' : '' ?>">
                        <?= $vaiTro == 'QuanTriVien' ? 'Admin' : 'Biên tập viên' ?>
                    </span>
                </div>
            </header>

            <div class="row g-4">
                <!-- CỘT TRÁI (4 CỘT): FORM ĐĂNG BÀI VIẾT MỚI -->
                <div class="col-xl-4 col-lg-5">
                    <div class="studio-card">
                        <h2 class="card-heading">Thêm bài viết mới</h2>

                        <?= $thongBao ?>

                        <form action="admin_baiviet.php" method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="studio-label">Chuyên mục <span class="text-danger">*</span></label>
                                <select name="macm" class="form-select studio-input" required>
                                    <option value="">Chọn chuyên mục</option>
                                    <?php foreach ($danhSachCM as $cm): ?>
                                        <option value="<?= htmlspecialchars($cm['MaCM']) ?>">
                                            <?= htmlspecialchars($cm['TenCM']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="studio-label">Tiêu đề bài viết <span class="text-danger">*</span></label>
                                <input type="text" name="tieude" class="form-control studio-input" placeholder="Nhập tiêu đề..." required>
                            </div>

                            <div class="mb-3">
                                <label class="studio-label">Tóm tắt ngắn</label>
                                <textarea name="tomtat" class="form-control studio-input" rows="3" placeholder="Tóm tắt nội dung chính..."></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="studio-label">Nội dung chi tiết <span class="text-danger">*</span></label>
                                <textarea name="noidung" class="form-control studio-input" rows="6" placeholder="Nội dung bài viết..." required></textarea>
                            </div>

                            <div class="mb-4">
                                <label class="studio-label">Hình ảnh minh họa</label>
                                <input type="file" name="hinhanh" class="form-control studio-input" accept="image/*">
                            </div>

                            <button type="submit" name="btn_thembaiviet" class="btn-forest-submit w-100">
                                Thêm bài viết
                            </button>
                        </form>
                    </div>
                </div>

                <!-- CỘT PHẢI (8 CỘT): DANH SÁCH BÀI VIẾT -->
                <div class="col-xl-8 col-lg-7">
                    <div class="studio-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-2 border-bottom" style="border-color: #f3f2ee !important;">
                            <div>
                                <h2 class="card-heading border-0 pb-0 mb-1">Danh sách bài viết</h2>
                                <span class="text-muted" style="font-size: 0.8rem;">Tổng cộng: <strong><?= count($danhSachBaiViet) ?></strong> bài viết</span>
                            </div>

                            <!-- FORM TÌM KIẾM -->
                            <form class="search-bar-box" action="admin_baiviet.php" method="GET">
                                <input class="search-field" type="text" name="tukhoa" value="<?= htmlspecialchars($tuKhoa) ?>" placeholder="Nhập tiêu đề, tác giả..." required>
                                <button class="btn-search-forest text-nowrap" type="submit">Tìm</button>
                                <?php if (!empty($tuKhoa)): ?>
                                    <a href="admin_baiviet.php" class="btn-reset-search text-nowrap">Xóa lọc</a>
                                <?php endif; ?>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="custom-table">
                                <thead>
                                    <tr>
                                        <th style="width: 36%;">Tiêu đề & Ngày tạo</th>
                                        <th>Chuyên mục</th>
                                        <th>Tác giả</th>
                                        <th>Trạng thái</th>
                                        <th class="text-end" style="width: 22%;">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($danhSachBaiViet) > 0): ?>
                                        <?php foreach ($danhSachBaiViet as $bv): ?>
                                            <tr>
                                                <td>
                                                    <a href="chitiet.php?id=<?= $bv['MaBV'] ?>" target="_blank" class="article-title-link">
                                                        <?= htmlspecialchars($bv['TieuDe']) ?>
                                                    </a>
                                                    <div class="text-muted mt-1" style="font-size: 0.78rem;">
                                                        <?= date('d/m/Y H:i', strtotime($bv['NgayTao'])) ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="cat-pill"><?= htmlspecialchars($bv['TenCM'] ?? 'Chưa rõ') ?></span>
                                                </td>
                                                <td class="fw-semibold text-secondary" style="font-size: 0.84rem;">
                                                    <?= htmlspecialchars($bv['TenTacGia'] ?? 'Ẩn danh') ?>
                                                </td>
                                                <td>
                                                    <?php if ($bv['TrangThai'] == 'DaDang'): ?>
                                                        <span class="status-ok">Đã đăng</span>
                                                    <?php else: ?>
                                                        <span class="status-wait">Chờ duyệt</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end">
                                                    <?php if ($vaiTro === 'QuanTriVien' || $bv['MaND'] === $maNDHienTai): ?>
                                                        <div class="d-inline-flex gap-1">
                                                            <?php if ($vaiTro === 'QuanTriVien' && $bv['TrangThai'] === 'ChoDuyet'): ?>
                                                                <a href="admin_duyetbaiviet.php?id=<?= $bv['MaBV'] ?>" 
                                                                   class="action-btn action-approve">Duyệt</a>
                                                            <?php endif; ?>

                                                            <a href="admin_suabaiviet.php?id=<?= $bv['MaBV'] ?>" class="action-btn action-edit">Sửa</a>
                                                            <a href="admin_xoabaiviet.php?id=<?= $bv['MaBV'] ?>" 
                                                               class="action-btn action-delete">Xóa</a>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="no-perm-tag">Không có quyền</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">
                                                <?= !empty($tuKhoa) ? 'Không tìm thấy bài viết nào với từ khóa "' . htmlspecialchars($tuKhoa) . '"' : 'Chưa có bài viết nào.' ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

</body>
</html>