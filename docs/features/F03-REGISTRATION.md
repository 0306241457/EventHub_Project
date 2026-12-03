# F03 — Đăng ký vé miễn phí

## Phạm vi
Đăng ký một vé mỗi user/event; hủy trước giờ bắt đầu; đăng ký lại nếu còn vé.

## Backend / DB
registrations; RegistrationService. Transaction khóa event; unique(event_id,user_id); QR mới khi đăng ký lại.

## Frontend
Nút đăng ký, danh sách vé, xác nhận hủy, thông báo hết vé.

## Tiêu chí nghiệm thu
Chặn trùng, hết hạn, vượt capacity; hai user tranh vé cuối chỉ một thành công.

## Triển khai
- [ ] Đọc yêu cầu, DB và API contract.
- [ ] Chốt payload, trạng thái và quyền trước khi sửa code.
- [ ] Viết backend và test nghiệp vụ.
- [ ] Tích hợp frontend, loading/error.
- [ ] Chạy test, cập nhật PROGRESS và mở PR.

Trạng thái: Chưa triển khai.
