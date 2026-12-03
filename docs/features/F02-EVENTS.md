# F02 — Quản lý sự kiện

## Phạm vi
Tạo draft, sửa, publish, hủy; public list/detail; tìm kiếm.

## Backend / DB
events; EventService; EventPolicy. Validate thời gian, capacity, quyền sở hữu.

## Frontend
Trang list/detail, form tạo/sửa, organizer list.

## Tiêu chí nghiệm thu
Draft không public; chỉ owner/admin sửa; event hủy không nhận đăng ký.

## Triển khai
- [ ] Đọc yêu cầu, DB và API contract.
- [ ] Chốt payload, trạng thái và quyền trước khi sửa code.
- [ ] Viết backend và test nghiệp vụ.
- [ ] Tích hợp frontend, loading/error.
- [ ] Chạy test, cập nhật PROGRESS và mở PR.

Trạng thái: Chưa triển khai.
