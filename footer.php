
<style>
    /* CSS Chân trang (Footer) */
    .site-footer {
        background-color: #ffffff;
        border-top: 1px solid #e5e5e5;
        padding-top: 40px;
        padding-bottom: 30px;
        color: #444;
        font-size: 0.9rem;
        line-height: 1.6;
    }

    .footer-title {
        font-size: 0.95rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #222;
        margin-bottom: 15px;
        letter-spacing: 0.5px;
    }

    .footer-info-item {
        margin-bottom: 8px;
        display: flex;
        align-items: flex-start;
        gap: 8px;
    }

    .footer-info-item span.icon {
        color: #777;
    }

    /* Khối Vận hành bởi Logo */
    .footer-operated-box {
        display: inline-block;
        margin-bottom: 15px;
    }

    .footer-operated-label {
        font-size: 0.7rem;
        font-weight: 700;
        color: #777;
        letter-spacing: 0.5px;
        margin-bottom: 5px;
        text-transform: uppercase;
    }

    /* Thanh liên kết chân trang */
    .footer-links {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 20px;
        padding-top: 25px;
        margin-top: 25px;
        border-top: 1px solid #f0f0f0;
    }

    .btn-contact-ads {
        border: 1px solid #28a745;
        color: #28a745 !important;
        font-weight: 700;
        padding: 6px 16px;
        border-radius: 4px;
        text-decoration: none;
        text-transform: uppercase;
        font-size: 0.85rem;
        transition: all 0.2s;
    }

    .btn-contact-ads:hover {
        background-color: #28a745;
        color: #fff !important;
    }

    .footer-link-item {
        color: #333;
        font-weight: 700;
        text-decoration: none;
        text-transform: uppercase;
        font-size: 0.85rem;
        transition: color 0.2s;
    }

    .footer-link-item:hover {
        color: #b50a0a;
    }

    /* Nút Cuộn Lên Đầu Trang (Back to top) */
    .back-to-top {
        position: fixed;
        bottom: 25px;
        right: 25px;
        width: 42px;
        height: 42px;
        border-radius: 50%;
        border: 1px solid #ddd;
        background-color: #fff;
        color: #555;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        font-size: 1.2rem;
        transition: all 0.2s;
        z-index: 999;
    }

    .back-to-top:hover {
        background-color: #f8f9fa;
        color: #000;
        border-color: #ccc;
    }
</style>

<footer class="site-footer">
    <div class="container">
        <div class="row gy-4">
         
            <div class="col-lg-6 col-md-6">
                <div class="mb-4">
                    <div class="footer-title">TRỤ SỞ CẦN THƠ</div>
                    <div class="footer-info-item">
                        <span class="icon">📍</span>
                        <span>256, NGUYỄN VĂN CỪ, CÁI KẾ, CẦN THƠ</span>
                    </div>
                    <div class="footer-info-item">
                        <span class="icon">📞</span>
                        <span>Điện thoại: 0916894235 | 0888285929 </span>
                    </div>
                    <div class="footer-info-item">
                        <span class="icon">📠</span>
                        <span>Fax: 0916894235</span>
                    </div>
                </div>

                <div>
                    <div class="footer-title">CHI NHÁNH TỈNH BẠC LIÊU</div>
                    <div class="footer-info-item">
                        <span class="icon">📍</span>
                        <span>LỘ XE, VĨNH LỘC A, HỒNG DÂN, BẠC LIÊU</span>
                    </div>
                    <div class="footer-info-item">
                        <span class="icon">📞</span>
                        <span>Điện thoại:0888285929</span>
                    </div>
                </div>
            </div>

          <div class="col-lg-5 offset-lg-1 col-md-6 ps-lg-5 ms-auto">
                <div class="footer-title">CÔNG TY TNHHHTV TANTU</div>
                
            
                <div class="footer-operated-box">
                    <div class="footer-operated-label">VẬN HÀNH BỞI</div>
                    <a href="index.php" class="brand-logo">
                        <div class="brand-main">
                            <span class="brand-c">T</span><span class="brand-text-red">an</span><span class="brand-text-dark">Tu</span>
                        </div>
                        <div class="brand-sub">Tin Tức</div>
                    </a>
                </div>

                <p class="mb-2">GIẤY PHÉP THIẾT LẬP TANTU TIN TỨC.</p>
                <p class="mb-2">Giấy phép - Sở Thông tin và Truyền thông .</p>
                <p class="mb-2">Giấy xác nhận thông báo cung cấp dịch vụ Mạng xã hội </p>
               
            </div>
        </div>

        <div class="footer-links">
            <a href="lienhe.php" class="btn-contact-ads">LIÊN HỆ QUẢNG CÁO</a>
            <a href="tuyendung.php" class="footer-link-item">TUYỂN DỤNG</a>
        </div>
    </div>
</footer>


<a href="#" class="back-to-top" title="Cuộn lên đầu trang">↑</a>