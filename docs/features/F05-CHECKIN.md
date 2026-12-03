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
- [ ] Đọc yêu cầu, DB và API contract.
- [ ] Chốt payload, trạng thái và quyền trước khi sửa code.
- [ ] Viết backend và test nghiệp vụ.
- [ ] Tích hợp frontend, loading/error.
- [ ] Chạy test, cập nhật PROGRESS và mở PR.

Trạng thái: Chưa triển khai.
