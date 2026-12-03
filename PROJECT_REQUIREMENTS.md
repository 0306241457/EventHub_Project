# Yêu cầu dự án — EventHub

## 1. Mục tiêu
Quản lý sự kiện miễn phí cho hội thảo/CLB: từ công bố, đăng ký, vé QR, xác nhận email, check-in đến khảo sát và thống kê. Không tích hợp thanh toán trong MVP.

## 2. Vai trò
| Vai trò | Quyền |
|---|---|
| Guest | Xem, tìm kiếm sự kiện công khai; đăng ký tài khoản |
| Participant | Đăng ký/hủy vé của chính mình, xem QR, gửi khảo sát đủ điều kiện |
| Organizer | Quản lý sự kiện của mình, check-in, xem danh sách/thống kê và khảo sát |
| Admin | Quản lý người dùng, tất cả sự kiện, phân quyền theo chính sách |

## 3. Chức năng
- F01: Đăng ký tài khoản, đăng nhập, đăng xuất, phân quyền.
- F02: Tạo/sửa/công bố/hủy sự kiện; danh sách, tìm kiếm và chi tiết công khai.
- F03: Đăng ký vé miễn phí, chống trùng, giới hạn số lượng, hủy trước giờ bắt đầu.
- F04: Phát hành QR ngẫu nhiên duy nhất, gửi email xác nhận, xem lại vé trên website.
- F05: Check-in bằng camera điện thoại; chống quét trùng; nhập mã thủ công khi cần.
- F06: Tạo và gửi khảo sát sau sự kiện; mỗi vé đã check-in chỉ gửi một lần.
- F07: Dashboard, thống kê đăng ký, check-in, tỷ lệ tham dự và phản hồi.
- F08: Quản trị người dùng/sự kiện; cấp quyền organizer bởi admin.

## 4. Quy tắc nghiệp vụ (đề xuất MVP)
- Mỗi tài khoản có tối đa một đăng ký đang hiệu lực cho mỗi sự kiện; đăng ký lại sau hủy sử dụng cùng bản ghi và QR mới.
- Sự kiện có capacity > 0; chỉ nhận đăng ký khi published, trước hạn đăng ký và trước giờ bắt đầu. Số vé confirmed và checked_in không vượt capacity.
- Chỉ organizer sở hữu sự kiện hoặc admin được quét QR; chỉ trong khoảng checkin_opens_at đến ends_at.
- Vé QR không chứa dữ liệu cá nhân; mã ngẫu nhiên không tuần tự; QR cũ vô hiệu sau hủy/đăng ký lại. Không thể dùng QR của sự kiện khác.
- Khảo sát mở sau ends_at, dành cho vé checked_in. Mỗi sự kiện tối đa một khảo sát MVP.
- Hủy sự kiện chặn đăng ký/check-in, hiển thị thông báo cho người tham dự; giữ lịch sử.
- Thời gian lưu UTC, hiển thị Asia/Ho_Chi_Minh. Email gửi sau khi giao dịch DB thành công; lỗi email không làm mất vé.

## 5. Phi chức năng
Responsive mobile; HTTPS ở môi trường thực; validate backend; policy chống truy cập trái phép; rate limit; không commit bí mật; lưu nhật ký check-in; kiểm thử các tình huống tranh chấp vé cuối và quét trùng.

## 6. Ngoài phạm vi MVP
Thanh toán, hoàn tiền, sơ đồ ghế, quét offline, nhiều loại vé, đăng ký nhóm, ứng dụng mobile native.
