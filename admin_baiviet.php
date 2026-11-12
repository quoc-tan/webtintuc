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
            $thongBao = "<div class='alert alert-success py-2 small mb-3'>🎉 Thêm bài viết mới thành công!</div>";
        } else {
            $thongBao = "<div class='alert alert-danger py-2 small mb-3'>Đã xảy ra lỗi khi thêm bài viết.</div>";
        }
    } else {
        $thongBao = "<div class='alert alert-warning py-2 small mb-3'>Vui lòng nhập đủ Chuyên mục, Tiêu đề và Nội dung!</div>";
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
    <title>Quản Lý Bài Viết - Trang Biên Tập</title>
    <!-- Nhúng Bootstrap 5 CSS & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body { background-color: #f4f6f9; }
        .top-bar {
            background-color: #0d6efd;
            color: white;
            padding: 12px 24px;
        }
        .card-form-header {
            background-color: #198754;
            color: white;
            font-weight: bold;
            padding: 10px 15px;
        }
        .search-box input {
            border-radius: 4px 0 0 4px;
        }
        .search-box button {
            border-radius: 0 4px 4px 0;
        }
    </style>
</head>
<body>

    <!-- THANH HEADER TOP -->
    <div class="top-bar d-flex justify-content-between align-items-center shadow-sm">
        <h4 class="mb-0 fw-bold fs-4">Trang Biên Tập</h4>
        
        <div class="d-flex align-items-center gap-3">
            <!-- NÚT XEM TRANG CHỦ (CHUYỂN TRỰC TIẾP TRÊN TAB HIỆN TẠI) -->
            <a href="index.php" class="btn btn-light btn-sm px-3 fw-bold text-primary">
                🏠 Xem Trang Chủ
            </a>

            <span>✍️ Biên tập viên: <strong><?= htmlspecialchars($_SESSION['HoTen']) ?></strong></span>
            <a href="logout.php" class="btn btn-danger btn-sm px-3 fw-bold">Đăng xuất</a>
        </div>
    </div>

    <div class="container-fluid my-4 px-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-primary mb-0">📝 QUẢN LÝ BÀI VIẾT</h3>
            <span class="badge bg-secondary fs-6">Quyền: <?= $vaiTro == 'QuanTriVien' ? 'Quản Trị Viên' : 'Biên Tập Viên' ?></span>
        </div>

        <div class="row gy-4">
            <!-- CỘT TRÁI: FORM ĐĂNG BÀI VIẾT MỚI -->
            <div class="col-lg-4 col-md-5">
                <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
                    <div class="card-form-header">
                        ✍️ THÊM BÀI VIẾT MỚI
                    </div>
                    <div class="card-body p-3">
                        <?= $thongBao ?>

                        <form action="admin_baiviet.php" method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Chuyên mục <span class="text-danger">*</span></label>
                                <select name="macm" class="form-select" required>
                                    <option value="">-- Chọn chuyên mục --</option>
                                    <?php foreach ($danhSachCM as $cm): ?>
                                        <option value="<?= htmlspecialchars($cm['MaCM']) ?>">
                                            <?= htmlspecialchars($cm['TenCM']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Tiêu đề bài viết <span class="text-danger">*</span></label>
                                <input type="text" name="tieude" class="form-control" placeholder="Nhập tiêu đề..." required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Tóm tắt ngắn</label>
                                <textarea name="tomtat" class="form-control" rows="3" placeholder="Tóm tắt nội dung chính..."></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Nội dung chi tiết <span class="text-danger">*</span></label>
                                <textarea name="noidung" class="form-control" rows="6" placeholder="Nội dung bài viết..." required></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Hình ảnh minh họa</label>
                                <input type="file" name="hinhanh" class="form-control" accept="image/*">
                            </div>

                            <button type="submit" name="btn_thembaiviet" class="btn btn-success w-100 fw-bold py-2">
                                ➕ Thêm Bài Viết
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- CỘT PHẢI: BẢNG DANH SÁCH BÀI VIẾT -->
            <div class="col-lg-8 col-md-7">
                <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
                    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-2 px-3">
                        <span class="fw-bold">Danh Sách Bài Viết (Tất cả)</span>
                        
                        <!-- Form tìm kiếm -->
                        <form class="d-flex search-box" action="admin_baiviet.php" method="GET" style="max-width: 320px;">
                            <input class="form-control form-control-sm" type="text" name="tukhoa" value="<?= htmlspecialchars($tuKhoa) ?>" placeholder="Nhập tiêu đề, tác giả..." required>
                            <button class="btn btn-primary btn-sm px-3 text-nowrap" type="submit">🔍 Tìm</button>
                            <?php if(!empty($tuKhoa)): ?>
                                <a href="admin_baiviet.php" class="btn btn-secondary btn-sm ms-1" title="Xóa tìm kiếm">↺</a>
                            <?php endif; ?>
                        </form>
                    </div>
                    
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered mb-0 align-middle">
                                <thead class="table-dark text-center small">
                                    <tr>
                                        <th style="width: 38%;">Tiêu đề & Ngày tạo</th>
                                        <th>Chuyên mục</th>
                                        <th>Tác giả</th>
                                        <th>Trạng thái</th>
                                        <th style="width: 20%;">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($danhSachBaiViet) > 0): ?>
                                        <?php foreach ($danhSachBaiViet as $bv): ?>
                                            <tr>
                                                <td class="p-2">
                                                    <a href="chitiet.php?id=<?= $bv['MaBV'] ?>" class="fw-bold text-decoration-none text-primary">
                                                        <?= htmlspecialchars($bv['TieuDe']) ?>
                                                    </a>
                                                    <div class="text-muted small mt-1">
                                                        🕒 <?= date('Y-m-d H:i:s', strtotime($bv['NgayTao'])) ?>
                                                    </div>
                                                </td>
                                                <td class="text-center p-2">
                                                    <span class="badge bg-info text-dark"><?= htmlspecialchars($bv['TenCM'] ?? 'Chưa rõ') ?></span>
                                                </td>
                                                <td class="text-center p-2 fw-semibold small">
                                                    <?= htmlspecialchars($bv['TenTacGia'] ?? 'Ẩn danh') ?>
                                                </td>
                                                <td class="text-center p-2">
                                                    <?php if ($bv['TrangThai'] == 'DaDang'): ?>
                                                        <span class="badge bg-success">Đã đăng</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark">Chờ duyệt</span>
                                                    <?php endif; ?>
                                                </td>
                                                
                                                <!-- CỘT THAO TÁC -->
                                                <td class="text-center p-2">
                                                    <?php if ($vaiTro === 'QuanTriVien' || $bv['MaND'] === $maNDHienTai): ?>
                                                        <div class="btn-group btn-group-sm" role="group">
                                                            <?php if ($vaiTro === 'QuanTriVien' && $bv['TrangThai'] === 'ChoDuyet'): ?>
                                                                <a href="admin_duyetbaiviet.php?id=<?= $bv['MaBV'] ?>" class="btn btn-success fw-bold">Duyệt</a>
                                                            <?php endif; ?>

                                                            <a href="admin_suabaiviet.php?id=<?= $bv['MaBV'] ?>" class="btn btn-warning fw-bold">Sửa</a>
                                                            <a href="admin_xoabaiviet.php?id=<?= $bv['MaBV'] ?>" onclick="return confirm('Bạn có chắc chắn muốn xóa bài viết này?')" class="btn btn-danger fw-bold">Xóa</a>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="badge bg-light text-muted border">Không có quyền</span>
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
        </div>
    </div>

</body>
</html>