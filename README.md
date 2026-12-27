# Shop Quần Áo

Website bán quần áo bằng PHP 8.1+ và MySQL. Không cần cài thư viện, không cần build.

**Trang bán hàng:** danh mục, tìm kiếm, chọn màu và size theo tồn kho thật, giỏ hàng, đặt hàng (COD hoặc chuyển khoản), tra cứu đơn.

**Trang quản trị** (`/admin/`): số đơn và doanh thu mỗi ngày, quy trình đơn, sản phẩm (ảnh, size, màu, giá), tồn kho, nhân viên, cài đặt.

## Quy trình đơn hàng

| Bước | Người làm |
|---|---|
| Mới → Đã xác nhận | Bán hàng |
| Đã xác nhận → Đang đóng gói → Đang giao | Kho |
| Đang giao → Hoàn tất hoặc Hoàn hàng | Bán hàng, Kho |
| Huỷ đơn (trước khi giao) | Bán hàng |

Quản trị làm được mọi bước. Kho bị trừ ngay khi khách đặt và được cộng lại khi đơn bị huỷ hoặc hoàn. Hàng trả về mà bị lỗi thì vào Tồn kho, chọn "Xuất bớt".

## 1. Đưa lên GitHub

1. Vào <https://github.com/new>, tạo repository tên `shop-quan-ao`, chọn **Private**, không tích thêm README.
2. Chạy trong thư mục dự án (thay `TEN-GITHUB`):

   ```
   git remote add origin https://github.com/TEN-GITHUB/shop-quan-ao.git
   git push -u origin main
   ```

## 2. Đưa lên Hostinger

Tên menu trong hPanel có thể khác đôi chút tuỳ gói.

1. **PHP:** trong phần cấu hình PHP, chọn PHP 8.2 trở lên; bật extension `gd`, `mbstring`, `pdo_mysql`, `exif`.
2. **Database:** tạo MySQL database mới. Ghi lại tên database, user và mật khẩu.
3. **Git:** mở mục Git của website, kết nối repository, nhánh `main`, thư mục đích là `public_html`.
   - Repo Private: kết nối tài khoản GitHub nếu hPanel có nút này. Nếu không, tạo SSH key trong trang Git, thêm vào GitHub (repo → Settings → Deploy keys), rồi dùng địa chỉ dạng `git@github.com:...`.
   - Lần deploy đầu, `public_html` phải trống. Nếu thư mục đang có website khác, hãy sao lưu trước khi xoá.
4. **SSL:** bật SSL và Force HTTPS.
5. **Cài đặt:** mở `https://ten-mien/install.php` **ngay sau khi deploy**, nhập thông tin database và tạo tài khoản quản trị. Trang này tự khoá sau khi cài xong.
6. **Tự cập nhật:** bật auto deployment. Nếu hPanel đưa ra webhook URL, dán vào GitHub (repo → Settings → Webhooks). Từ đó mỗi lần `git push`, website tự cập nhật.

Sau khi cài, mở `https://ten-mien/config.php` và `https://ten-mien/README.md`: cả hai phải báo 403.

## Sao lưu

GitHub chỉ giữ code. Đơn hàng nằm trong database, ảnh nằm trong `uploads/`, mật khẩu database nằm trong `config.php`. Hãy bật sao lưu trên Hostinger cho cả file và database, và không xoá `uploads/` hoặc `config.php` khi deploy lại.
