<?php
session_start();
require 'connect.php';

if (!isset($_SESSION['MaND']) || $_SESSION['VaiTro'] != 'QuanTriVien') {
    header("Location: admin.php");
    exit();
}

$thongBao = '';

// ==================== 1. XỬ LÝ CẬP NHẬT VAI TRÒ TÀI KHOẢN ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['capnhat_vaitro'])) {
    $maND_Sua = $_POST['mand'];
    $vaiTroMoi = $_POST['vaitro'];

    try {
        $sqlUp = "UPDATE NguoiDung SET VaiTro = :vaitro WHERE MaND = :mand";
        $stmtUp = $pdo->prepare($sqlUp);
        $stmtUp->execute(['vaitro' => $vaiTroMoi, 'mand' => $maND_Sua]);
        $thongBao = "<div class='alert alert-success border-0 shadow-sm rounded-3'>Cập nhật quyền cho tài khoản thành công!</div>";
    } catch (PDOException $e) {
        $thongBao = "<div class='alert alert-danger border-0 shadow-sm rounded-3'>Lỗi cập nhật: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// ==================== 2. XỬ LÝ XÓA TÀI KHOẢN ====================
if (isset($_GET['action']) && $_GET['action'] == 'xoa' && isset($_GET['id'])) {
    $maND_Xoa = $_GET['id'];
    
    if ($maND_Xoa == $_SESSION['MaND']) {
        $thongBao = "<div class='alert alert-danger border-0 shadow-sm rounded-3'>Anh không thể tự xóa tài khoản của chính mình đang đăng nhập!</div>";
    } else {
        try {
            $sqlDel = "DELETE FROM NguoiDung WHERE MaND = :mand";
            $stmtDel = $pdo->prepare($sqlDel);
            $stmtDel->execute(['mand' => $maND_Xoa]);
            header("Location: admin_taikhoan.php");
            exit();
        } catch (PDOException $e) {
            $thongBao = "<div class='alert alert-danger border-0 shadow-sm rounded-3'>Không thể xóa tài khoản này vì vướng dữ liệu liên quan (bài viết/bình luận)!</div>";
        }
    }
}

// ==================== 3. LẤY DANH SÁCH NGƯỜI DÙNG ====================
$sql = "SELECT * FROM NguoiDung ORDER BY NgayTao DESC";
$stmt = $pdo->query($sql);
$danhSachND = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Người Dùng - TanTu Studio</title>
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
            font-size: 1.08rem;
            font-weight: 800;
            color: var(--forest-dark);
            margin: 0;
        }

        .count-badge {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--emerald-accent);
            background-color: #f0fdfa;
            border: 1px solid #ccfbf1;
            padding: 5px 12px;
            border-radius: 8px;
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

        .username-text {
            font-weight: 700;
            color: var(--forest-dark);
        }

        /* NHÃN VAI TRÒ */
        .role-badge-admin {
            font-size: 0.76rem;
            font-weight: 700;
            color: #b91c1c;
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            padding: 4px 10px;
            border-radius: 6px;
            white-space: nowrap;
        }

        .role-badge-editor {
            font-size: 0.76rem;
            font-weight: 700;
            color: #0f766e;
            background-color: #f0fdfa;
            border: 1px solid #99f6e4;
            padding: 4px 10px;
            border-radius: 6px;
            white-space: nowrap;
        }

        .role-badge-member {
            font-size: 0.76rem;
            font-weight: 700;
            color: #52525b;
            background-color: #f4f4f5;
            border: 1px solid #e4e4e7;
            padding: 4px 10px;
            border-radius: 6px;
            white-space: nowrap;
        }

        /* Ô CHỌN & NÚT LƯU VAI TRÒ */
        .role-select {
            border: 1px solid #d6d3cd;
            border-radius: 8px;
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--text-primary);
            background-color: #faf9f6;
            padding: 5px 10px;
            width: 150px;
        }

        .role-select:focus {
            background-color: #ffffff;
            border-color: var(--emerald-accent);
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
        }

        .btn-save-role {
            background-color: var(--forest-dark);
            color: #ffffff;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 8px;
            border: none;
            transition: background 0.15s;
        }

        .btn-save-role:hover {
            background-color: var(--emerald-accent);
            color: #ffffff;
        }

        .btn-delete-user {
            font-size: 0.8rem;
            font-weight: 600;
            color: #b91c1c;
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            padding: 5px 12px;
            border-radius: 7px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.15s;
        }

        .btn-delete-user:hover {
            background-color: #dc2626;
            border-color: #dc2626;
            color: #ffffff;
        }

        .self-session-tag {
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--text-muted);
            background-color: #f3f2ee;
            padding: 4px 10px;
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
                        <a href="admin_taikhoan.php" class="rail-link active">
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

        <!-- KHU VỰC NỘI DUNG BÊN PHẢI -->
        <main class="workspace">
            <!-- HEADER TRÊN CÙNG -->
            <header class="workspace-header">
                <div>
                    <h1>Quản lý tài khoản người dùng</h1>
                    <p>Phân quyền biên tập viên, quản trị viên và quản lý thành viên hệ thống</p>
                </div>
                <div class="user-chip">
                    <span><?= htmlspecialchars($_SESSION['HoTen']) ?></span>
                    <span class="role-tag">Admin</span>
                </div>
            </header>

            <?= $thongBao ?>

            <!-- BẢNG DANH SÁCH TÀI KHOẢN -->
            <section class="studio-card">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom" style="border-color: #f3f2ee !important;">
                    <h2 class="card-heading">Danh sách tài khoản</h2>
                    <span class="count-badge">
                        Tổng: <?= count($danhSachND) ?> tài khoản
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Mã ND</th>
                                <th>Tên đăng nhập</th>
                                <th>Họ và tên</th>
                                <th>Email</th>
                                <th>Vai trò hiện tại</th>
                                <th>Đổi vai trò</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($danhSachND as $nd): ?>
                                <tr>
                                    <td><span class="id-pill"><?= htmlspecialchars($nd['MaND']) ?></span></td>
                                    <td class="username-text"><?= htmlspecialchars($nd['TenDN']) ?></td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($nd['HoTen']) ?></td>
                                    <td class="text-secondary" style="font-size: 0.86rem;"><?= htmlspecialchars($nd['Email']) ?></td>
                                    <td>
                                        <?php if ($nd['VaiTro'] == 'QuanTriVien'): ?>
                                            <span class="role-badge-admin">Quản Trị Viên</span>
                                        <?php elseif ($nd['VaiTro'] == 'BienTapVien'): ?>
                                            <span class="role-badge-editor">Biên Tập Viên</span>
                                        <?php else: ?>
                                            <span class="role-badge-member">Thành Viên</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form action="admin_taikhoan.php" method="POST" class="d-inline-flex align-items-center gap-2">
                                            <input type="hidden" name="mand" value="<?= htmlspecialchars($nd['MaND']) ?>">
                                            <select name="vaitro" class="form-select form-select-sm role-select">
                                                <option value="ThanhVien" <?= $nd['VaiTro'] == 'ThanhVien' ? 'selected' : '' ?>>Thành Viên</option>
                                                <option value="BienTapVien" <?= $nd['VaiTro'] == 'BienTapVien' ? 'selected' : '' ?>>Biên Tập Viên</option>
                                                <option value="QuanTriVien" <?= $nd['VaiTro'] == 'QuanTriVien' ? 'selected' : '' ?>>Quản Trị Viên</option>
                                            </select>
                                            <button type="submit" name="capnhat_vaitro" class="btn-save-role text-nowrap">Lưu</button>
                                        </form>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($nd['MaND'] != $_SESSION['MaND']): ?>
                                            <a href="admin_taikhoan.php?action=xoa&id=<?= htmlspecialchars($nd['MaND']) ?>" 
                                               class="btn-delete-user">
                                               Xóa
                                            </a>
                                        <?php else: ?>
                                            <span class="self-session-tag">Đang đăng nhập</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($danhSachND)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Chưa có tài khoản nào.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

</body>
</html>