# F04 — Vé QR và email

## Phạm vi
Phát hành token opaque lúc đăng ký; xem vé; gửi email sau commit, gửi lại có rate limit.

## Backend / DB
TicketService, Mailable/job; token hash + encrypted value; QR render trong email hoặc website.

## Frontend
Trang vé, QR, trạng thái gửi lại email.

## Tiêu chí nghiệm thu
QR không chứa PII; QR cũ vô hiệu; lỗi SMTP không mất vé.

## Triển khai
- [x] Đọc yêu cầu, DB và API contract.
- [x] Ghi quy ước payload, trạng thái và quyền trước khi sửa code.
- [x] Viết backend và test nghiệp vụ.
- [x] Tích hợp frontend, loading/error.
- [x] Chạy test và cập nhật PROGRESS.
- [ ] Mở PR.

Đã triển khai. Xem [kết quả kiểm thử và các mục UAT còn chờ](../00-project-init/PROGRESS.md).
