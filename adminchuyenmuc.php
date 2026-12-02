<?php
session_start();
require 'connect.php';

if (!isset($_SESSION['MaND']) || $_SESSION['VaiTro'] != 'QuanTriVien') {
    header("Location: admin.php");
    exit();
}

$thongBao = '';
$fileAn = 'chuyenmuc_an.json';

// Đọc danh sách mã chuyên mục đang bị ẩn từ file JSON (không cần sửa CSDL)
$danhSachAn = [];
if (file_exists($fileAn)) {
    $duLieu = json_decode(file_get_contents($fileAn), true);
    if (is_array($duLieu)) {
        $danhSachAn = $duLieu;
    }
}

// ==================== 1. XỬ LÝ THÊM CHUYÊN MỤC MỚI ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['them_cm'])) {
    $maCM = trim($_POST['macm']);
    $tenCM = trim($_POST['tencm']);
    $moTa = trim($_POST['mota']);

    if (!empty($maCM) && !empty($tenCM)) {
        try {
            $sqlInsert = "INSERT INTO ChuyenMuc (MaCM, TenCM, MoTa) VALUES (:macm, :tencm, :mota)";
            $stmtInsert = $pdo->prepare($sqlInsert);
            $stmtInsert->execute(['macm' => $maCM, 'tencm' => $tenCM, 'mota' => $moTa]);
            $thongBao = "<div class='alert alert-success border-0 shadow-sm rounded-3'>Thêm chuyên mục thành công!</div>";
        } catch (PDOException $e) {
            $thongBao = "<div class='alert alert-danger border-0 shadow-sm rounded-3'>Lỗi: Mã chuyên mục đã tồn tại hoặc lỗi CSDL!</div>";
        }
    } else {
        $thongBao = "<div class='alert alert-warning border-0 shadow-sm rounded-3'>Vui lòng nhập đủ Mã và Tên chuyên mục!</div>";
    }
}

// ==================== 2. XỬ LÝ CẬP NHẬT (SỬA) CHUYÊN MỤC ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['sua_cm'])) {
    $maCM = trim($_POST['macm']);
    $tenCM = trim($_POST['tencm']);
    $moTa = trim($_POST['mota']);

    if (!empty($maCM) && !empty($tenCM)) {
        try {
            $sqlUpdate = "UPDATE ChuyenMuc SET TenCM = :tencm, MoTa = :mota WHERE MaCM = :macm";
            $stmtUpdate = $pdo->prepare($sqlUpdate);
            $stmtUpdate->execute(['tencm' => $tenCM, 'mota' => $moTa, 'macm' => $maCM]);
            header("Location: adminchuyenmuc.php?msg=updated");
            exit();
        } catch (PDOException $e) {
            $thongBao = "<div class='alert alert-danger border-0 shadow-sm rounded-3'>Lỗi khi cập nhật chuyên mục!</div>";
        }
    } else {
        $thongBao = "<div class='alert alert-warning border-0 shadow-sm rounded-3'>Tên chuyên mục không được để trống!</div>";
    }
}

if (isset($_GET['msg']) && $_GET['msg'] == 'updated') {
    $thongBao = "<div class='alert alert-success border-0 shadow-sm rounded-3'>Cập nhật chuyên mục thành công!</div>";
}

// ==================== 3. XỬ LÝ ẨN / HIỆN CHUYÊN MỤC ====================
if (isset($_GET['action']) && $_GET['action'] == 'trangthai' && isset($_GET['id'])) {
    $maCM_TT = $_GET['id'];
    $ttMoi = $_GET['tt'] ?? 'An';

    if ($ttMoi == 'An') {
        if (!in_array($maCM_TT, $danhSachAn)) {
            $danhSachAn[] = $maCM_TT;
        }
    } else {
        $danhSachAn = array_values(array_diff($danhSachAn, [$maCM_TT]));
    }

    file_put_contents($fileAn, json_encode($danhSachAn, JSON_UNESCAPED_UNICODE));
    header("Location: adminchuyenmuc.php");
    exit();
}

// ==================== 4. LẤY THÔNG TIN CHUYÊN MỤC CẦN SỬA ====================
$cmDangSua = null;
if (isset($_GET['action']) && $_GET['action'] == 'sua' && isset($_GET['id'])) {
    $stmtSua = $pdo->prepare("SELECT * FROM ChuyenMuc WHERE MaCM = :macm");
    $stmtSua->execute(['macm' => $_GET['id']]);
    $cmDangSua = $stmtSua->fetch();
}

// Lấy toàn bộ danh sách chuyên mục
$sql = "SELECT * FROM ChuyenMuc ORDER BY MaCM ASC";
$stmt = $pdo->query($sql);
$danhSachCM = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Chuyên Mục - TanTu</title>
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

        .card-heading-edit {
            color: #b45309;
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
            padding: 10px 14px;
            font-size: 0.9rem;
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

        .btn-amber-submit {
            background-color: #f59e0b;
            color: #112a24;
            font-weight: 700;
            font-size: 0.9rem;
            padding: 11px 18px;
            border-radius: 10px;
            border: none;
            transition: background 0.2s;
        }

        .btn-amber-submit:hover {
            background-color: #d97706;
            color: #ffffff;
        }

        .btn-cancel-edit {
            background-color: #f3f2ee;
            color: #374151;
            font-weight: 600;
            font-size: 0.88rem;
            padding: 11px 16px;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }

        .btn-cancel-edit:hover {
            background-color: #e5e4df;
            color: #111827;
        }

        /* BẢNG CHUYÊN MỤC */
        .count-badge {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--emerald-accent);
            background-color: #f0fdfa;
            border: 1px solid #ccfbf1;
            padding: 5px 12px;
            border-radius: 8px;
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
            display: inline-block;
        }

        .status-visible {
            font-size: 0.78rem;
            font-weight: 700;
            color: #15803d;
            background-color: #dcfce7;
            padding: 4px 10px;
            border-radius: 6px;
            white-space: nowrap;
        }

        .status-hidden {
            font-size: 0.78rem;
            font-weight: 700;
            color: #52525b;
            background-color: #f4f4f5;
            border: 1px solid #e4e4e7;
            padding: 4px 10px;
            border-radius: 6px;
            white-space: nowrap;
        }

        /* NÚT THAO TÁC TRONG BẢNG */
        .action-btn {
            font-size: 0.8rem;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 7px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.15s;
        }

        .action-edit {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .action-edit:hover {
            background-color: #f59e0b;
            color: #ffffff;
            border-color: #f59e0b;
        }

        .action-hide {
            background-color: #f4f4f5;
            color: #3f3f46;
            border: 1px solid #e4e4e7;
        }

        .action-hide:hover {
            background-color: #27272a;
            color: #ffffff;
            border-color: #27272a;
        }

        .action-show {
            background-color: #ecfdf5;
            color: #0f766e;
            border: 1px solid #a7f3d0;
        }

        .action-show:hover {
            background-color: #0f766e;
            color: #ffffff;
            border-color: #0f766e;
        }
    </style>
</head>
<body>

    <div class="studio-shell">
        <!-- THANH ĐIỀU HƯỚNG BÊN TRÁI (ĐỒNG BỘ ADMIN.PHP - KHÔNG ICON) -->
        <aside class="nav-rail">
            <div>
                <div class="brand-block">
                    <a href="admin.php" class="brand-title">TanTu <span>Studio</span></a>
                    <div class="brand-subtitle">Điều hành nội dung</div>
                </div>

                <div class="menu-group-label">Danh mục quản lý</div>
                <ul class="rail-menu">
                    <li>
                        <a href="admin.php" class="rail-link">
                            <span>Tổng quan</span>
                            <span class="rail-num">01</span>
                        </a>
                    </li>
                    <li>
                        <a href="adminchuyenmuc.php" class="rail-link active">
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
            <header class="workspace-header">
                <div>
                    <h1>Quản lý chuyên mục</h1>
                    <p>Thêm mới, chỉnh sửa và ẩn/hiện danh mục tin tức trên hệ thống</p>
                </div>
                <div class="user-chip">
                    <span><?= htmlspecialchars($_SESSION['HoTen']) ?></span>
                    <span class="role-tag">Admin</span>
                </div>
            </header>

            <?= $thongBao ?>

            <div class="row g-4">
                <!-- CỘT TRÁI: FORM THÊM HOẶC SỬA CHUYÊN MỤC -->
                <div class="col-lg-4">
                    <div class="studio-card">
                        <?php if ($cmDangSua): ?>
                            <h2 class="card-heading card-heading-edit">Cập nhật chuyên mục</h2>
                            <form action="adminchuyenmuc.php" method="POST">
                                <div class="mb-3">
                                    <label class="studio-label">Mã chuyên mục (Không thể đổi)</label>
                                    <input type="text" name="macm" class="form-control studio-input text-muted" value="<?= htmlspecialchars($cmDangSua['MaCM']) ?>" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="studio-label">Tên chuyên mục</label>
                                    <input type="text" name="tencm" class="form-control studio-input" value="<?= htmlspecialchars($cmDangSua['TenCM']) ?>" required>
                                </div>
                                <div class="mb-4">
                                    <label class="studio-label">Mô tả</label>
                                    <textarea name="mota" class="form-control studio-input" rows="3"><?= htmlspecialchars($cmDangSua['MoTa']) ?></textarea>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="submit" name="sua_cm" class="btn-amber-submit flex-grow-1">
                                        Lưu thay đổi
                                    </button>
                                    <a href="adminchuyenmuc.php" class="btn-cancel-edit">
                                        Hủy
                                    </a>
                                </div>
                            </form>
                        <?php else: ?>
                            <h2 class="card-heading">Thêm chuyên mục mới</h2>
                            <form action="adminchuyenmuc.php" method="POST">
                                <div class="mb-3">
                                    <label class="studio-label">Mã chuyên mục (VD: CM01)</label>
                                    <input type="text" name="macm" class="form-control studio-input" placeholder="Nhập mã..." required>
                                </div>
                                <div class="mb-3">
                                    <label class="studio-label">Tên chuyên mục</label>
                                    <input type="text" name="tencm" class="form-control studio-input" placeholder="Nhập tên chuyên mục..." required>
                                </div>
                                <div class="mb-4">
                                    <label class="studio-label">Mô tả</label>
                                    <textarea name="mota" class="form-control studio-input" rows="3" placeholder="Mô tả ngắn gọn..."></textarea>
                                </div>
                                <button type="submit" name="them_cm" class="btn-forest-submit w-100">
                                    Thêm chuyên mục
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- CỘT PHẢI: DANH SÁCH CHUYÊN MỤC -->
                <div class="col-lg-8">
                    <div class="studio-card">
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom" style="border-color: #f3f2ee !important;">
                            <h2 class="card-heading border-0 pb-0 mb-0">Danh sách chuyên mục</h2>
                            <span class="count-badge">
                                Tổng: <?= count($danhSachCM) ?> chuyên mục
                            </span>
                        </div>

                        <div class="table-responsive">
                            <table class="custom-table">
                                <thead>
                                    <tr>
                                        <th style="width: 13%;">Mã CM</th>
                                        <th style="width: 22%;">Tên chuyên mục</th>
                                        <th style="width: 31%;">Mô tả</th>
                                        <th style="width: 14%;">Trạng thái</th>
                                        <th style="width: 20%;" class="text-end">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($danhSachCM as $cm): 
                                        $dangAn = in_array($cm['MaCM'], $danhSachAn);
                                    ?>
                                        <tr>
                                            <td><span class="id-pill"><?= htmlspecialchars($cm['MaCM']) ?></span></td>
                                            <td class="fw-bold text-dark"><?= htmlspecialchars($cm['TenCM']) ?></td>
                                            <td class="text-secondary" style="font-size: 0.86rem;"><?= htmlspecialchars($cm['MoTa']) ?></td>
                                            <td>
                                                <?php if (!$dangAn): ?>
                                                    <span class="status-visible">Hiển thị</span>
                                                <?php else: ?>
                                                    <span class="status-hidden">Đang ẩn</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-1">
                                                    <a href="adminchuyenmuc.php?action=sua&id=<?= $cm['MaCM'] ?>" 
                                                       class="action-btn action-edit">Sửa</a>

                                                    <?php if (!$dangAn): ?>
                                                        <a href="adminchuyenmuc.php?action=trangthai&id=<?= $cm['MaCM'] ?>&tt=An" 
                                                           class="action-btn action-hide">Ẩn</a>
                                                    <?php else: ?>
                                                        <a href="adminchuyenmuc.php?action=trangthai&id=<?= $cm['MaCM'] ?>&tt=Hien" 
                                                           class="action-btn action-show">Hiện</a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($danhSachCM)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">Chưa có chuyên mục nào.</td>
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