# React frontend dự kiến sau khởi tạo

```text
source/frontend/src/
├── app/            # Router, providers
├── api/            # HTTP client + endpoint wrappers
├── components/     # UI dùng chung
├── layouts/
├── pages/
├── features/
│   ├── auth/
│   ├── events/
│   ├── registration/
│   ├── tickets/
│   ├── checkin/
│   ├── surveys/
│   ├── dashboard/
│   └── admin/
├── hooks/
├── utils/
└── assets/
```

Mobile-first, loading/error/empty state. Tắt nút khi đang gửi request; backend vẫn phải chống trùng. API client dùng credentials theo cấu hình Sanctum; không lưu mật khẩu hoặc token QR trong log.
