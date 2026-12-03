# Kiến trúc dự án

## Tổng quan
```mermaid
flowchart LR
  U[Trình duyệt / camera điện thoại] --> FE[React + Vite]
  FE -->|HTTPS JSON /api/v1| API[Laravel API]
  API --> DB[(MySQL)]
  API --> Q[Queue worker]
  Q --> SMTP[SMTP]
```

## Backend
Route → Middleware / FormRequest → Controller → Service → Eloquent Model → MySQL. Policy kiểm tra quyền theo tài nguyên. Service chịu trách nhiệm giao dịch, QR, đăng ký và check-in; controller mỏng. API Resource định dạng dữ liệu. Mailable/job chạy sau commit.

## Frontend
Page → Feature component/hook → API client → Laravel. Backend là nguồn sự thật về quyền, trạng thái và số lượng vé. UI không được tự xác nhận check-in khi API lỗi. Dùng route guard cho trải nghiệm, không thay thế policy backend.

## Các hợp đồng kỹ thuật
- Base URL `/api/v1`, JSON, lỗi validation 422; chưa đăng nhập 401; thiếu quyền 403; không tìm thấy 404; xung đột nghiệp vụ 409.
- Sanctum SPA cookie cùng site là phương án đề xuất; thiết lập CSRF, CORS và credentials đúng môi trường. Không trộn với bearer token nếu chưa có quyết định kiến trúc.
- DB transaction khóa bản ghi sự kiện khi cấp/hủy vé, thống nhất thứ tự khóa event → registration; check-in cũng khóa theo thứ tự đó.
- QR: mã ngẫu nhiên mạnh; không đưa PII vào payload; không ghi token vào log. Nếu cần hiển thị lại, lưu token dạng mã hóa và chỉ mục hash duy nhất.
- API, DB và trạng thái xem trong `docs/01-system-design/`.

## Thay đổi kiến trúc
Ghi quyết định, lý do và ảnh hưởng vào `docs/01-system-design/DECISIONS.md`; đồng bộ API contract trước khi FE/BE thay đổi.
