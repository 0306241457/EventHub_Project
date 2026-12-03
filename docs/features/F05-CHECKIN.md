# F05 — Check-in bằng camera

## Phạm vi
Organizer chọn event, quét hoặc nhập mã; xác thực online; lưu một lần check-in.

## Backend / DB
CheckInService; check_ins; lock event rồi registration; unique registration_id; policy.

## Frontend
Scanner camera sau trên mobile HTTPS, fallback nhập tay; dừng stream khi rời trang.

## Tiêu chí nghiệm thu
QR đúng event/giờ mới thành công; quét đồng thời chỉ một bản ghi; offline không báo thành công.

## Triển khai
- [x] Đọc yêu cầu, DB và API contract.
- [x] Ghi quy ước payload, trạng thái và quyền trước khi sửa code.
- [x] Viết backend và test nghiệp vụ.
- [x] Tích hợp frontend, loading/error.
- [x] Chạy test và cập nhật PROGRESS.
- [ ] Mở PR.

Đã triển khai. Xem [kết quả kiểm thử và các mục UAT còn chờ](../00-project-init/PROGRESS.md).
