# Luồng nghiệp vụ

```mermaid
sequenceDiagram
  actor P as Người tham dự
  participant FE as React
  participant API as Laravel
  participant DB as MySQL
  participant M as Mail worker
  P->>FE: Đăng ký sự kiện
  FE->>API: POST registration
  API->>DB: Lock event, kiểm tra capacity, tạo vé QR
  DB-->>API: Commit
  API-->>FE: Vé confirmed
  API->>M: Dispatch sau commit
  M-->>P: Email xác nhận + QR
```

```mermaid
sequenceDiagram
  actor O as Organizer
  participant FE as Mobile scanner
  participant API as Laravel
  participant DB as MySQL
  O->>FE: Quét QR
  FE->>API: POST check-in(token)
  API->>DB: Lock event và registration, validate, insert check_in
  DB-->>API: Commit
  API-->>FE: 200 hoặc lỗi nghiệp vụ
  FE-->>O: Hiển thị kết quả thực tế
```

Khảo sát: event kết thúc → organizer công bố khảo sát → participant có vé checked_in gửi câu trả lời → DB chống gửi trùng → dashboard tổng hợp.
