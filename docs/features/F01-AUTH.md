# F01 — Xác thực và phân quyền

## Phạm vi
Đăng ký participant; login/logout/me; admin cấp organizer.

## Backend / DB
users; AuthController; auth middleware, policies.

## Frontend
Trang login/register, auth provider, route guards.

## Tiêu chí nghiệm thu
Guest không dùng API riêng; participant không tạo event; organizer không sửa event người khác.

## Triển khai
- [x] Đọc yêu cầu, DB và API contract.
- [x] Ghi quy ước payload, trạng thái và quyền trước khi sửa code.
- [x] Viết backend và test nghiệp vụ.
- [x] Tích hợp frontend, loading/error.
- [x] Chạy test và cập nhật PROGRESS.
- [ ] Mở PR.

Đã triển khai. Xem [kết quả kiểm thử và các mục UAT còn chờ](../00-project-init/PROGRESS.md).
