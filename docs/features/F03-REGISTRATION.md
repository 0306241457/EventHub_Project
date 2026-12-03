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
- [x] Đọc yêu cầu, DB và API contract.
- [x] Ghi quy ước payload, trạng thái và quyền trước khi sửa code.
- [x] Viết backend và test nghiệp vụ.
- [x] Tích hợp frontend, loading/error.
- [x] Chạy test và cập nhật PROGRESS.
- [ ] Mở PR.

Đã triển khai. Xem [kết quả kiểm thử và các mục UAT còn chờ](../00-project-init/PROGRESS.md).
