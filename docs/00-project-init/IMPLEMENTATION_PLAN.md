# Kế hoạch triển khai EventHub

## Phân tích và phạm vi

React/Vite phục vụ các trang công khai, khu vực người tham dự và màn hình tác nghiệp. Laravel xử lý phiên Sanctum cùng site, xác thực dữ liệu và chính sách tài nguyên, sau đó gọi service nghiệp vụ. MySQL lưu 8 bảng nghiệp vụ theo ERD. Queue database chạy gửi thư SMTP sau commit. Chuẩn lưu thời gian là UTC, giao diện hiển thị theo Asia/Ho_Chi_Minh.

Thứ tự khóa trong giao dịch là `events` → `registrations`; khóa duy nhất trong cơ sở dữ liệu là lớp bảo vệ bổ sung. Vé hiệu lực gồm `confirmed` và `checked_in`. Tạo lại cùng bản ghi vé sau khi hủy, sinh token mới và lưu ciphertext cùng hash. Check-in ghi nhật ký vào `check_ins` cùng giao dịch. Khảo sát khóa sự kiện và khảo sát khi chỉnh sửa hoặc gửi để bảo vệ cấu trúc câu hỏi và giới hạn một lần trả lời.

Giữ các bảng, trạng thái, vai trò, đường dẫn và HTTP method trong tài liệu thiết kế. Các quy ước payload còn mở được mô tả dưới đây để Laravel và React dùng cùng định dạng. ADR vẫn giữ trạng thái đề xuất của tài liệu gốc.

## Quy ước payload

| Feature | Request và response |
|---|---|
| F01 | Đăng ký nhận `name`, `email`, `password`, `password_confirmation`; đăng nhập nhận `email`, `password`. `/auth/me`, đăng ký và đăng nhập trả `id`, `name`, `email`, `role`. |
| F02 | Tạo/sửa nhận `title`, `description`, `location`, `starts_at`, `ends_at`, `registration_deadline`, `checkin_opens_at`, `capacity`. Dùng thời gian ISO 8601 kèm múi giờ. Resource trả các trường sự kiện, `id`, `organizer_id`, `status`, `available_spots`, `registration_open`. Danh sách dùng `q`, `page`, `per_page` với `meta` phân trang. |
| F03 | Đăng ký và hủy dùng URL hiện có, không cần body. Cấp vé lần đầu trả 201. Kích hoạt lại bản ghi vé đã hủy trả 200. Vé trả `id`, `status`, `registered_at`, `cancelled_at`, thông tin `event` và `checked_in_at`. Danh sách tác nghiệp trả thêm `user` chỉ cho chủ sự kiện/admin. |
| F04 | API vé bổ sung `token` khi vé có trạng thái `confirmed` hoặc `checked_in` và sự kiện chưa bị hủy. API gửi lại trả `queued`. Payload QR chỉ chứa chuỗi token. |
| F05 | Nhận `token` và dùng phản hồi/lỗi trong API contract. Nhập tay gửi cùng payload. |
| F06 | Tạo/sửa nhận `title`, `closes_at` (nullable), `is_published`, `questions` gồm `prompt`, `type`, `required`; thứ tự mảng là `position`. Gửi `answers` gồm `question_id` và `value` (số nguyên hoặc văn bản). Khảo sát trả `has_responded`, `is_open`; kết quả trả tổng phản hồi và thống kê theo câu hỏi. |
| F07 | `stats` trả `confirmed`, `checked_in`, `cancelled`, `active_registrations`, `attendance_rate`, `survey_responses` và thông tin sự kiện. |
| F08 | Cập nhật nhận `role`, trả user. Danh sách dùng `q`, `page`, `per_page`; danh sách sự kiện hỗ trợ `status`. Nhật ký role và hủy sự kiện do admin ghi vào kênh log riêng với ID, hành động, trạng thái trước/sau. |

Sự kiện hủy hiện trạng thái trên vé đã cấp và màn hình quản trị. Chi tiết công khai giữ đúng phạm vi `published/completed`. Scheduler chuyển sự kiện `published` đã kết thúc thành `completed`; các điều kiện thời gian vẫn áp dụng nếu scheduler chưa chạy. `checkin_opens_at` có thể trước giờ bắt đầu và phải trước giờ kết thúc. Khảo sát có thể soạn trước; công bố và trả lời chỉ thực hiện khi sự kiện đã kết thúc. Câu hỏi được giữ nguyên sau phản hồi đầu tiên. Admin có thể tự hạ quyền nếu còn admin khác; giao dịch khóa tập admin để duy trì quyền quản trị.

## Thứ tự triển khai và nghiệm thu

| ID | Backend và MySQL | React | Kiểm thử nghiệm thu |
|---|---|---|---|
| F01 | Scaffold, `User`, migration, AuthController, FormRequest, Sanctum và JSON lỗi | API client, auth provider, route guard, đăng nhập/đăng ký | Đăng ký participant, đăng nhập sai, đăng xuất, guest 401, CSRF cùng site |
| F02 | Migration `events`, EventPolicy, EventService, EventResource và các route sự kiện | Trang chủ, tìm kiếm, chi tiết, danh sách và biểu mẫu ban tổ chức | Draft ẩn, owner/admin, validate giờ/capacity, publish/cancel |
| F03 | Migration `registrations`, RegistrationService và transaction | Đăng ký, danh sách vé, hủy, lỗi hết chỗ | Trùng, hết hạn, vé cuối đồng thời, hủy/đăng ký lại |
| F04 | TicketService, job, mailable, giới hạn gửi lại | Xem/mã QR, trạng thái email | QR opaque, vô hiệu mã cũ, hàng đợi sau commit, lỗi SMTP giữ vé |
| F05 | Migration `check_ins`, CheckInService | Camera sau, nhập tay, kết quả và giải phóng stream | Đúng vé/khung giờ, sai sự kiện, hủy, quét đồng thời, lỗi mạng |
| F06 | Migration cho 4 bảng khảo sát, SurveyService cùng validation | Quản lý khảo sát, gửi phản hồi và xem kết quả | Đã check-in và sau sự kiện, rating 1–5, câu bắt buộc, chống trùng |
| F07 | StatisticsService và Resource trong phạm vi policy | Dashboard Chart.js và danh sách tham dự | Đối chiếu số liệu, mẫu số 0, vé hủy, quyền sở hữu |
| F08 | AdminController, service đổi role, audit | Danh sách user/sự kiện, thao tác xác nhận | Chỉ admin, bảo vệ admin cuối, giữ lịch sử |

Mỗi feature tập trung thay đổi tại `source/backend/app`, `routes`, `database`, `tests/Feature` và `source/frontend/src`. Sau khi chạy kiểm thử liên quan, ghi lệnh, kết quả thực tế và các mục cần UAT vào `PROGRESS.md`. Kiểm thử tranh chấp dùng hai kết nối độc lập với MySQL trên cơ sở dữ liệu test riêng. Mobile camera và SMTP thực được xác nhận riêng nếu môi trường có thiết bị và tài khoản thử nghiệm.
