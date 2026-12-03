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
- [ ] Đọc yêu cầu, DB và API contract.
- [ ] Chốt payload, trạng thái và quyền trước khi sửa code.
- [ ] Viết backend và test nghiệp vụ.
- [ ] Tích hợp frontend, loading/error.
- [ ] Chạy test, cập nhật PROGRESS và mở PR.

Trạng thái: Chưa triển khai.
