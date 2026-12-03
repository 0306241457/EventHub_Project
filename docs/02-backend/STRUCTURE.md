# Laravel backend dự kiến sau khởi tạo

```text
source/backend/
├── app/
│   ├── Http/Controllers/Api/V1/
│   ├── Http/Requests/
│   ├── Http/Resources/
│   ├── Models/
│   ├── Policies/
│   ├── Services/
│   ├── Jobs/
│   └── Mail/
├── config/
├── database/migrations/
├── database/seeders/
├── routes/api.php
├── tests/Feature/
├── tests/Unit/
└── .env.example
```

Service đề xuất: EventService, RegistrationService, TicketService, CheckInService, SurveyService, StatisticsService. Controller không chứa toàn bộ nghiệp vụ. Policy kiểm tra owner; không lấy user_id từ payload nếu có thể lấy từ phiên đăng nhập. Seed chỉ tạo dữ liệu giả ở local/test.
