# F07 — Thống kê

## Phạm vi
Thống kê vé hiệu lực, hủy, check-in, tỷ lệ tham dự, phản hồi.

## Backend / DB
StatisticsService; GET stats; filter event theo policy. Tỷ lệ = checked_in / (confirmed + checked_in) ×100; mẫu số 0 trả 0 hoặc hiển thị chưa có dữ liệu.

## Frontend
Dashboard responsive, Chart.js, bảng số liệu; ghi rõ mẫu số.

## Tiêu chí nghiệm thu
Đối chiếu DB; không tính vé hủy vào mẫu số; không lộ dữ liệu event khác.

## Triển khai
- [ ] Đọc yêu cầu, DB và API contract.
- [ ] Chốt payload, trạng thái và quyền trước khi sửa code.
- [ ] Viết backend và test nghiệp vụ.
- [ ] Tích hợp frontend, loading/error.
- [ ] Chạy test, cập nhật PROGRESS và mở PR.

Trạng thái: Chưa triển khai.
