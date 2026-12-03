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
- [x] Đọc yêu cầu, DB và API contract.
- [x] Ghi quy ước payload, trạng thái và quyền trước khi sửa code.
- [x] Viết backend và test nghiệp vụ.
- [x] Tích hợp frontend, loading/error.
- [x] Chạy test và cập nhật PROGRESS.
- [ ] Mở PR.

Đã triển khai. Xem [kết quả kiểm thử và các mục UAT còn chờ](../00-project-init/PROGRESS.md).
