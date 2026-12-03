# Thiết kế cơ sở dữ liệu (MySQL)

## 8 bảng nghiệp vụ dự kiến
| Bảng | Cột chính | Ràng buộc |
|---|---|---|
| users | id, name, email, password, role | email unique; role participant/organizer/admin |
| events | id, organizer_id, title, description, location, starts_at, ends_at, registration_deadline, checkin_opens_at, capacity, status | organizer FK users; capacity > 0 |
| registrations | id, event_id, user_id, status, qr_token_encrypted, qr_token_hash, registered_at, cancelled_at | unique(event_id,user_id); qr_token_hash unique nullable |
| check_ins | id, registration_id, checked_in_by, checked_in_at | registration_id unique; FK users |
| surveys | id, event_id, title, closes_at, is_published | event_id unique |
| survey_questions | id, survey_id, prompt, type, position, required | FK surveys; type rating/text |
| survey_responses | id, survey_id, registration_id, submitted_at | unique(survey_id,registration_id) |
| survey_answers | id, response_id, question_id, rating_value, text_value | unique(response_id,question_id); rating 1–5 |

Laravel có thể tạo thêm bảng hệ thống (jobs, cache, sessions...) tùy driver. Không tính vào 8 bảng nghiệp vụ.

## ERD
```mermaid
erDiagram
  USERS ||--o{ EVENTS : organizes
  USERS ||--o{ REGISTRATIONS : registers
  EVENTS ||--o{ REGISTRATIONS : contains
  REGISTRATIONS ||--o| CHECK_INS : validates
  USERS ||--o{ CHECK_INS : scans
  EVENTS ||--o| SURVEYS : has
  SURVEYS ||--o{ SURVEY_QUESTIONS : contains
  SURVEYS ||--o{ SURVEY_RESPONSES : receives
  REGISTRATIONS ||--o{ SURVEY_RESPONSES : submits
  SURVEY_RESPONSES ||--o{ SURVEY_ANSWERS : contains
  SURVEY_QUESTIONS ||--o{ SURVEY_ANSWERS : answers
```

## Trạng thái
- events: draft → published → completed; draft/published → cancelled. Sau ends_at, không nhận đăng ký/check-in dù chưa chuyển completed.
- registrations: confirmed → checked_in hoặc cancelled; cancelled → confirmed (cấp QR mới, nếu đủ điều kiện).

## Chỉ mục và toàn vẹn
Index events(status, starts_at), registrations(event_id,status), check_ins(checked_in_at). FK ngăn xóa lịch sử; ưu tiên trạng thái hủy. Validate thời gian, capacity, type và sự phù hợp giữa survey/registration/question ở backend. Không giảm capacity dưới số vé đang hiệu lực. Dùng transaction và row lock event trước registration để chống cấp vượt capacity, quét trùng hoặc hủy đồng thời. Khi hủy vé xóa QR hash/ciphertext. Khi hủy sự kiện giữ lịch sử, chặn mọi check-in/đăng ký mới.
