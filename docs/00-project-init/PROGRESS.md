# Tiến độ EventHub

- [x] F01 Xác thực và phân quyền
- [x] F02 Quản lý sự kiện
- [x] F03 Đăng ký vé miễn phí
- [x] F04 Vé QR và email xác nhận
- [x] F05 Check-in
- [x] F06 Khảo sát sau sự kiện
- [x] F07 Thống kê và danh sách tham dự
- [x] F08 Quản trị
- [ ] UAT và triển khai

## Kết quả kiểm thử

- Backend dùng `php vendor/phpunit/phpunit/phpunit --display-warnings` trên MySQL Community Server 8.4.13, cơ sở dữ liệu `eventhub_testing`. Kết quả 21 test, 274 assertions, tất cả đạt.
- Frontend dùng `npm.cmd test` và `npm.cmd run build`. Kết quả 6 test DOM mô phỏng đạt và build Vite thành công.
- Luồng HTTP tích hợp qua Vite dùng cơ sở dữ liệu minh họa riêng. Đã xác nhận CSRF, phiên cookie, tạo và công bố sự kiện, đăng ký vé, trả QR, đưa email vào queue, check-in, khảo sát, thống kê, đổi quyền và đăng xuất.

## Nhật ký

| Ngày | Người thực hiện | Task | Phần thay đổi | Test thực tế | Hạng mục còn chờ |
|---|---|---|---|---|---|
| 2026-12-03 | Codex | F01 | Sanctum, AuthController, auth provider, route guard | AuthTest, RequireRole.test.jsx và HTTP với cookie/CSRF đạt | |
| 2026-12-03 | Codex | F02 | EventService, EventPolicy, migration, trang công khai và tác nghiệp | EventManagementTest và luồng tạo nháp/công bố qua HTTP đạt | |
| 2026-12-03 | Codex | F03 | RegistrationService, migration, đăng ký và hủy vé | RegistrationTest và MysqlConcurrencyTest đạt. Hai tiến trình tranh vé cuối chỉ một tiến trình thành công | |
| 2026-12-03 | Codex | F04 | TicketService, job, email PNG, trang vé | TicketEmailTest đạt. Xác nhận gửi sau commit, render MIME và giữ vé khi mô phỏng lỗi SMTP | Gửi qua SMTP thật |
| 2026-12-03 | Codex | F05 | CheckInService, check_ins, camera và nhập mã | CheckInTest, MysqlConcurrencyTest và Scanner.test.jsx đạt. Quét trùng chỉ ghi một lượt, có nhập tay khi từ chối camera, mất mạng hiển thị lỗi | Quét bằng camera điện thoại thật qua HTTPS |
| 2026-12-03 | Codex | F06 | SurveyService, bốn bảng khảo sát, gửi và xem phản hồi | SurveyTest và HTTP công bố/gửi/xem kết quả đạt | |
| 2026-12-03 | Codex | F07 | StatisticsService, dashboard Chart.js, danh sách tham dự | StatisticsTest và thống kê qua HTTP đạt | |
| 2026-12-03 | Codex | F08 | AdminService, nhật ký audit, quản trị người dùng/sự kiện | AdminTest và đổi quyền qua HTTP đạt | |
| 2026-12-03 | Codex | Tích hợp | Vite proxy, Laravel API, MySQL và tài liệu local | Frontend và tài nguyên ảnh trả HTTP 200. API danh sách trả `data` và `meta`. | Công cụ điều khiển trình duyệt dừng vì Cốc Cốc chưa được hỗ trợ. Kiểm tra trực quan và UAT còn chờ |

[Xem hướng dẫn chạy và lệnh kiểm thử](../05-deployment/LOCAL_SETUP.md).
