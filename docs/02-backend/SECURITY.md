# Bảo mật backend

- Auth Sanctum, hash mật khẩu bằng Laravel Hash, policy cho từng tài nguyên, chống mass assignment.
- CSRF và CORS theo origin cụ thể; dùng HTTPS; hạn chế đăng nhập, gửi lại email, đăng ký và check-in bằng rate limit.
- QR dùng random đủ mạnh (ví dụ 32 bytes), hash tra cứu, mã hóa nếu cần hiển thị lại; không chứa email/tên/số điện thoại; không log token.
- Cấp và hủy vé bằng transaction; check-in unique registration_id; từ chối token sai sự kiện, vé hủy, event hủy, ngoài giờ.
- Mail queue sau commit; retry có giới hạn; không gửi SMTP secret hoặc dữ liệu cá nhân vào log.
- Giới hạn dữ liệu xuất dashboard cho organizer sở hữu/admin; không public danh sách tham dự.
