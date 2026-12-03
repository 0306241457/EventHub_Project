# Checklist triển khai

- [ ] Chọn hosting Laravel + MySQL, frontend cùng site (ưu tiên reverse proxy `/api` và `/sanctum`), HTTPS.
- [ ] Cấu hình biến môi trường thật ngoài repo, APP_DEBUG=false, APP_KEY ổn định, CORS/CSRF/Sanctum đúng domain.
- [ ] Backup DB trước migration; chạy migration có phê duyệt; không dùng migrate:fresh trên production.
- [ ] Build frontend `npm run build`; cấu hình SPA fallback và API routing.
- [ ] Queue worker có supervisor/restart; cấu hình SMTP và thử email thật có kiểm soát.
- [ ] Chạy smoke test login, đăng ký, QR email, camera mobile, khảo sát, dashboard.
- [ ] Theo dõi lỗi và backup; tránh log PII/token; có phương án rollback.
