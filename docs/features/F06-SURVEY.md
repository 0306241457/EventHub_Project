# F06 — Khảo sát sau sự kiện

## Phạm vi
Organizer tạo và công bố khảo sát rating 1–5/text; participant đã check-in gửi sau ends_at.

## Backend / DB
surveys, survey_questions, survey_responses, survey_answers; transaction; kiểm tra question thuộc survey; không sửa câu hỏi đã có phản hồi.

## Frontend
Form quản lý câu hỏi, form phản hồi, kết quả tổng hợp.

## Tiêu chí nghiệm thu
Chặn user chưa check-in/gửi trùng; validate câu bắt buộc và khoảng rating.

## Triển khai
- [x] Đọc yêu cầu, DB và API contract.
- [x] Ghi quy ước payload, trạng thái và quyền trước khi sửa code.
- [x] Viết backend và test nghiệp vụ.
- [x] Tích hợp frontend, loading/error.
- [x] Chạy test và cập nhật PROGRESS.
- [ ] Mở PR.

Đã triển khai. Xem [kết quả kiểm thử và các mục UAT còn chờ](../00-project-init/PROGRESS.md).
