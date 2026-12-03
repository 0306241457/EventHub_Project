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
- [x] Đọc yêu cầu, DB và API contract.
- [x] Ghi quy ước payload, trạng thái và quyền trước khi sửa code.
- [x] Viết backend và test nghiệp vụ.
- [x] Tích hợp frontend, loading/error.
- [x] Chạy test và cập nhật PROGRESS.
- [ ] Mở PR.

Đã triển khai. Xem [kết quả kiểm thử và các mục UAT còn chờ](../00-project-init/PROGRESS.md).
