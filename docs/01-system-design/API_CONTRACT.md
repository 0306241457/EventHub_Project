# API contract v1 (đề xuất)

Prefix `/api/v1`; Sanctum SPA dùng `/sanctum/csrf-cookie` trước request thay đổi trạng thái khi cần. JSON thành công `{ "data": ... }`; danh sách thêm `meta`; lỗi `{ "message": "...", "code": "...", "errors": {...} }` (errors tùy trường hợp).

| Method | Endpoint | Quyền |
|---|---|---|
| POST | /auth/register | Guest (chỉ participant) |
| POST | /auth/login | Guest |
| POST | /auth/logout | Auth |
| GET | /auth/me | Auth |
| GET | /events | Public |
| GET | /events/{id} | Public (published/completed; organizer/admin xem bản của mình theo policy) |
| GET | /organizer/events | Organizer/Admin |
| POST | /events | Organizer/Admin |
| PATCH | /events/{id} | Organizer sở hữu/Admin |
| POST | /events/{id}/publish | Organizer sở hữu/Admin |
| POST | /events/{id}/cancel | Organizer sở hữu/Admin |
| POST | /events/{id}/registrations | Participant |
| GET | /me/registrations | Participant |
| GET | /me/registrations/{id}/ticket | Chủ vé |
| POST | /me/registrations/{id}/cancel | Chủ vé |
| POST | /me/registrations/{id}/resend-email | Chủ vé, rate limit |
| GET | /events/{id}/registrations | Organizer sở hữu/Admin |
| POST | /events/{id}/check-in | Organizer sở hữu/Admin |
| GET | /events/{id}/stats | Organizer sở hữu/Admin |
| POST | /events/{id}/survey | Organizer sở hữu/Admin |
| PATCH | /events/{id}/survey | Organizer sở hữu/Admin |
| GET | /events/{id}/survey | Participant đủ điều kiện hoặc organizer sở hữu/admin |
| POST | /events/{id}/survey/responses | Participant đã check-in |
| GET | /events/{id}/survey/results | Organizer sở hữu/Admin |
| GET | /admin/users | Admin |
| PATCH | /admin/users/{id}/role | Admin |
| GET | /admin/events | Admin |

## Ví dụ check-in
POST `/events/42/check-in` body `{ "token": "opaque-random-token" }`.
200: `{ "data": { "registration_id": 15, "status": "checked_in", "checked_in_at": "2026-12-01T08:00:00Z" } }`.
409: `ALREADY_CHECKED_IN`, `CHECKIN_CLOSED`, `EVENT_CANCELLED`, `TICKET_CANCELLED`; 404 `INVALID_TICKET` (bao gồm token thuộc sự kiện khác). Không trả token hoặc thông tin thừa trong response/log.

## Quy ước
201 tạo mới; 200 thao tác thành công; 422 validation; 409 xung đột; 401/403 auth; 429 rate limit. Public list chỉ trả dữ liệu công khai, hỗ trợ `q`, `page`, `per_page` có giới hạn. Chốt payload còn lại trước khi triển khai từng feature.
