# TOXI Sneaker Store & LABTHWEB (InfinityFree Edition)

Bản triển khai trên **InfinityFree** dùng PHP 8.x và MySQL cho cửa hàng TOXI và LABTHWEB.

## Cấu trúc tải lên `htdocs/` trên InfinityFree

Chỉ cần tải các file/thư mục sau vào `htdocs/` của InfinityFree (qua File Manager hoặc FTP như FileZilla):

- `index.html` — Giao diện cửa hàng TOXI + modal LABTHWEB
- `style.css` — CSS giao diện
- `script.js` — Logic cửa hàng (kết nối `api.php`) và mở bài lab PHP trực tiếp
- `api.php` — Toàn bộ REST API (sản phẩm, đăng ký/đăng nhập, giỏ hàng, đặt hàng, wishlist, liên hệ, admin, danh sách lab)
- `api/` (`config.php`, `db.php`, `auth.php`) — Kết nối MySQL và tự động tạo bảng
- `images/` — Hình ảnh sản phẩm sneaker
- `thweb/` — Bộ bài thực hành PHP và MySQL gốc. Giữ các thư mục `lab01`, `lab02`, `lab03`, `lab04`, `lab05`, `lab06`, `lab08`, `lab09`, `lab10` và `database` ngang hàng trong `htdocs/thweb/`.

> **Lưu ý:** Không cần tải `backend/`, `frontend/`, `node_modules/`, `server.js`, `Dockerfile`, `render.yaml` lên InfinityFree.

## Hướng dẫn cài đặt trên InfinityFree

1. Trong **MySQL Databases**, tạo hai database, ví dụ `if0_12345678_toxi` cho cửa hàng và `if0_12345678_bookstore` cho bài lab.
2. Trong **phpMyAdmin**, chọn database dành cho bài lab và import `thweb/database/bookstore.sql` cho Lab 08–10, rồi import `thweb/database/bookstore_vn.sql` cho ví dụ nhà sách ở Lab 01. Hãy sao lưu dữ liệu bài lab trước khi import lại vì các file SQL tạo lại bảng. `bookstore.sql` có lệnh xóa bảng `users`, do đó chỉ import vào database bài lab.
3. Tạo `api/config.local.php` với nội dung sau, thay các giá trị mẫu bằng thông tin trong **MySQL Databases**. File này được Git bỏ qua và cần được tải riêng vào `htdocs/api/`.

   ```php
   <?php
   return [
       'DB_HOST' => 'sql305.infinityfree.com',
       'DB_NAME' => 'if0_12345678_toxi',
       'DB_USER' => 'if0_12345678',
       'DB_PASS' => 'MAT_KHAU_MYSQL',
       'LAB_DB_NAME' => 'if0_12345678_bookstore',
       'APP_SECRET' => 'THAY_BANG_KHOA_NGAU_NHIEN_DAI',
       'DEFAULT_ADMIN_EMAIL' => 'admin@example.com',
       'DEFAULT_ADMIN_PASSWORD' => 'THAY_BANG_MAT_KHAU_RIENG',
   ];
   ```

   Nếu bài lab dùng tài khoản MySQL riêng, điền thêm `LAB_DB_HOST`, `LAB_DB_USER` và `LAB_DB_PASS`. Khi cập nhật cửa hàng đã triển khai, giữ thông tin kết nối database và `APP_SECRET` đang dùng. Mật khẩu trong cấu hình chỉ dùng khi tạo tài khoản admin mới.

4. Tải các tệp và thư mục ở trên vào `htdocs/` qua File Manager hoặc FTP. Mở **LABTHWEB**, chọn một nhóm rồi dùng **Chạy bài** hoặc **Xem mã nguồn**. Danh sách được đọc từ các tệp trong `thweb/` và bài PHP chạy ngay trong cửa sổ LABTHWEB.

Cửa hàng tự tạo bảng khi kết nối MySQL. Danh mục mới bắt đầu trống. Đăng nhập tài khoản quản trị để nhập sản phẩm và tồn kho.

Checkout hỗ trợ thanh toán khi nhận hàng (COD). Tin nhắn liên hệ được lưu vào database.

## Chạy bản Node.js

Sao chép `backend/.env.example` thành `backend/.env`. Điền `MONGODB_URI` của MongoDB và đặt `JWT_SECRET` riêng. Nếu cần khởi tạo tài khoản quản trị, điền cả `ADMIN_EMAIL` và `ADMIN_PASSWORD` trước khi khởi động. Từ thư mục dự án, chạy `npm install` rồi `npm start`.

## Gửi thử email ở Lab 10

Để gửi thư thật, thêm `LAB_SMTP_HOST`, `LAB_SMTP_USER`, `LAB_SMTP_PASS` và `LAB_SMTP_RECIPIENT` vào `api/config.local.php`. Bài lab kết nối qua STARTTLS trên cổng 587 và gửi đến địa chỉ thử nghiệm đã cấu hình. Khi thiếu cấu hình SMTP, trang bài tập sẽ hiển thị thông báo tương ứng.
