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
- [ ] Đọc yêu cầu, DB và API contract.
- [ ] Chốt payload, trạng thái và quyền trước khi sửa code.
- [ ] Viết backend và test nghiệp vụ.
- [ ] Tích hợp frontend, loading/error.
- [ ] Chạy test, cập nhật PROGRESS và mở PR.

Trạng thái: Chưa triển khai.
