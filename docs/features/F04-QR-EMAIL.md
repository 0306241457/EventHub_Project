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
- [ ] Đọc yêu cầu, DB và API contract.
- [ ] Chốt payload, trạng thái và quyền trước khi sửa code.
- [ ] Viết backend và test nghiệp vụ.
- [ ] Tích hợp frontend, loading/error.
- [ ] Chạy test, cập nhật PROGRESS và mở PR.

Trạng thái: Chưa triển khai.
