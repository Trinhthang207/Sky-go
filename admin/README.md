# SkyGo — Site quản trị (admin/)

Truy cập: http://localhost/skygo-site/admin/  → đăng nhập `admin@skygo.vn` / `admin123`
Dùng chung `config.php` (PDO, session, CSRF) và CSDL `skygo_db` với site người dùng; không cần sửa SQL.

| Chức năng | Trang |
|---|---|
| Trang chủ quản trị | index.php |
| Loại sản phẩm (điểm đến/sân bay) – xem, tìm, thêm, sửa, xoá | categories.php, category-form.php, category-delete.php |
| Sản phẩm (chuyến bay) – xem, tìm, lọc, thêm, sửa, xoá | products.php, product-form.php, product-delete.php |
| Đơn hàng – xem, tìm, lọc, đổi trạng thái đơn/thanh toán, xoá | orders.php, order-detail.php, order-action.php |
| Người dùng – xem, tìm, thêm, sửa (vai trò, đặt lại mật khẩu), xoá | users.php, user-form.php, user-delete.php |

Nghiệp vụ nằm ở classes/AdminDashboard|AdminCategory|AdminFlight|AdminOrder|AdminUser.php (prepared statement, kiểm tra dữ liệu).
