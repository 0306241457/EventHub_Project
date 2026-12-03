# Git workflow

`main`: ổn định; `develop`: tích hợp (nếu nhóm cần); nhánh `feature/f01-auth`, `feature/f02-events`, `feature/database`... Mỗi PR nhỏ, ghi mục đích, file/schema/API ảnh hưởng, lệnh test và kết quả. Review ít nhất một người trước merge. DB migration có một người điều phối; migration đã chạy trên môi trường dùng chung phải được sửa bằng migration mới, không sửa lịch sử tùy tiện.
