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
- [ ] Đọc yêu cầu, DB và API contract.
- [ ] Chốt payload, trạng thái và quyền trước khi sửa code.
- [ ] Viết backend và test nghiệp vụ.
- [ ] Tích hợp frontend, loading/error.
- [ ] Chạy test, cập nhật PROGRESS và mở PR.

Trạng thái: Chưa triển khai.
