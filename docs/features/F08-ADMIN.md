# F08 — Quản trị

## Phạm vi
Admin xem người dùng/sự kiện, cập nhật role, xử lý sự kiện theo policy.

## Backend / DB
Admin controllers; role validation; tránh tự hạ quyền admin cuối cùng; lưu audit theo giải pháp được nhóm chọn.

## Frontend
Danh sách user, bộ lọc event, xác nhận đổi role/hủy.

## Tiêu chí nghiệm thu
Chỉ admin truy cập; không cho đăng ký công khai role admin; không xóa lịch sử.

## Triển khai
- [x] Đọc yêu cầu, DB và API contract.
- [x] Ghi quy ước payload, trạng thái và quyền trước khi sửa code.
- [x] Viết backend và test nghiệp vụ.
- [x] Tích hợp frontend, loading/error.
- [x] Chạy test và cập nhật PROGRESS.
- [ ] Mở PR.

Đã triển khai. Xem [kết quả kiểm thử và các mục UAT còn chờ](../00-project-init/PROGRESS.md).
