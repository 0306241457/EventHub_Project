# Quy tắc cho AI coding agent

1. Đọc README, PROJECT_REQUIREMENTS, PROJECT_ARCHITECTURE_TEMPLATE, API_CONTRACT, DATABASE_DESIGN và feature đang làm trước khi sửa code.
2. Không tự mở rộng phạm vi. Nếu yêu cầu mâu thuẫn, ghi vấn đề và nêu giả định rõ ràng. Không tự đổi stack, schema, API hoặc trạng thái đã thống nhất.
3. Chỉ sửa file cần thiết; không ghi đè công việc của thành viên khác, không xóa dữ liệu/migration đã dùng chung.
4. Kiểm tra quyền trên backend, validate input, dùng transaction khi đăng ký/check-in. Không log bí mật, QR token hoặc dữ liệu nhạy cảm.
5. Không tạo dữ liệu thật trong repo. Chỉ dùng `.env.example`, không commit `.env`.
6. Khi hoàn tất: chạy test phù hợp, ghi rõ lệnh/kết quả thực tế, cập nhật tài liệu và PROGRESS. Không tuyên bố test pass nếu chưa chạy.
7. Mỗi task: tóm tắt kế hoạch, file dự định sửa, tiêu chí nghiệm thu; sau đó triển khai từng phần. Ưu tiên code dễ đọc.
8. Không tự push, merge, deploy hoặc chạy lệnh phá hủy dữ liệu nếu chưa được người dùng cho phép.
