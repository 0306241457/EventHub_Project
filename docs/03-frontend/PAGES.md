# Danh sách màn hình

| Route | Màn hình |
|---|---|
| / | Trang chủ, sự kiện nổi bật |
| /events | Danh sách, tìm kiếm |
| /events/:id | Chi tiết + đăng ký |
| /login, /register | Xác thực |
| /my-tickets | Vé của tôi |
| /my-tickets/:id | QR, trạng thái, hủy, gửi lại email |
| /events/:id/survey | Khảo sát |
| /organizer/events | Quản lý sự kiện |
| /organizer/events/new | Tạo sự kiện |
| /organizer/events/:id/edit | Sửa sự kiện |
| /organizer/events/:id/checkin | Camera QR / nhập mã |
| /organizer/events/:id/dashboard | Thống kê |
| /organizer/events/:id/survey | Quản lý khảo sát |
| /admin/users, /admin/events | Quản trị |

Scanner: yêu cầu camera sau thao tác người dùng; ưu tiên camera sau; cần secure context (HTTPS hoặc localhost); dừng stream khi rời trang; có nhập mã thủ công nếu từ chối quyền. Hiển thị phân biệt thành công, đã check-in, mã lỗi, mất mạng.
