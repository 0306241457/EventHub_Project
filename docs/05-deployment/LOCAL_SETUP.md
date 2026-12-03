# Khởi tạo môi trường local

## Yêu cầu
PHP, Composer, Node.js, npm, MySQL, Git tương thích với phiên bản Laravel/React được chọn. Kiểm tra phiên bản và yêu cầu hệ thống trước khi cài.

## Laravel
Từ thư mục gốc EventHub (terminal Bash/Git Bash hoặc PowerShell). `source/backend` chỉ chứa `.gitkeep`; xóa tệp giữ chỗ trước khi scaffold.

```bash
cd source/backend
# Bash/Git Bash: rm -f .gitkeep
# PowerShell: Remove-Item .gitkeep
composer create-project laravel/laravel .
php artisan install:api
```

Tạo database MySQL local (ví dụ `eventhub`), cấu hình `.env`: DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD; MAIL_* theo SMTP thử nghiệm, QUEUE_CONNECTION=database nếu chọn database queue. Kiểm tra migration jobs có sẵn trước khi tạo thêm.

```bash
php artisan key:generate
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Terminal riêng từ backend: `php artisan queue:work`.

## React
Từ thư mục gốc EventHub, terminal khác:
```bash
cd source/frontend
# Bash/Git Bash: rm -f .gitkeep
# PowerShell: Remove-Item .gitkeep
npm create vite@latest . -- --template react
npm install
npm run dev -- --host 127.0.0.1
```

Chọn Tailwind, router, chart, QR scanner theo phiên bản tương thích. Cài từng gói sau khi chốt quyết định. Thiết lập `VITE_API_BASE_URL=http://127.0.0.1:8000/api/v1`, Sanctum stateful domains và CORS credentials cho frontend, không trộn localhost với 127.0.0.1.

Lưu ý: scaffold mới chưa có API nghiệp vụ. Các lệnh trên là hướng dẫn, chưa được chạy trong gói này. Để thử camera qua điện thoại cần HTTPS hợp lệ hoặc môi trường dev có secure context; truy cập IP LAN HTTP thường không đủ.
