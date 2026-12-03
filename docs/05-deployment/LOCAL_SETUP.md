# Chạy EventHub cục bộ

## Môi trường

Dự án đã được kiểm tra với PHP 8.5, Composer 2, Node.js 26 và MySQL Community Server 8.4. Dùng PHP và Node tương thích với các tệp khóa phụ thuộc. Bật các extension Laravel yêu cầu cùng `pdo_mysql` và `gd`. Tạo cơ sở dữ liệu MySQL `eventhub` và cấp quyền cho tài khoản DB local.

## Backend Laravel

Mở PowerShell từ thư mục gốc EventHub và chạy các lệnh sau.

```powershell
Set-Location source/backend
composer install
if (-not (Test-Path -LiteralPath .env)) {
    Copy-Item -LiteralPath .env.example -Destination .env
    php artisan key:generate
}
```

Chỉ sao chép `.env.example` khi thiết lập lần đầu. Trong `.env`, đặt `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` và `DB_PASSWORD` theo MySQL local. Giữ `QUEUE_CONNECTION=database`. Đặt `MAIL_*` theo SMTP thử nghiệm, ví dụ dịch vụ hứng mail cục bộ trên cổng 1025.

```powershell
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Từ `source/backend`, chạy `php artisan queue:work` trong một terminal riêng để gửi email và `php artisan schedule:work` trong terminal khác để chuyển sự kiện đã kết thúc sang `completed`.

Nếu cần dữ liệu minh họa, chạy `php artisan db:seed --class=DemoSeeder` với `APP_ENV=local`. Seed tạo sự kiện và ba tài khoản giả `participant@example.test`, `organizer@example.test` và `admin@example.test`, cùng mật khẩu thử nghiệm `eventhub-demo`. Để cấp quyền admin đầu tiên trên cơ sở dữ liệu mới, đăng ký tài khoản trước rồi dùng `php artisan eventhub:bootstrap-admin email-cua-ban`. Sau khi có admin, đổi quyền tại màn hình quản trị.

## Frontend React

Mở một terminal khác từ thư mục gốc EventHub.

```powershell
Set-Location source/frontend
npm.cmd ci
npm.cmd run dev
```

Mở `http://127.0.0.1:5173`. Vite chuyển tiếp `/api` và `/sanctum` tới Laravel ở cổng 8000. Nếu đổi cổng hoặc tên miền, cập nhật `EVENTHUB_API_TARGET` ở frontend và `FRONTEND_URL`, `SANCTUM_STATEFUL_DOMAINS` ở backend. Dùng cùng tên máy chủ cho SPA và phiên đăng nhập.

Camera yêu cầu HTTPS hoặc localhost và người dùng chủ động mở quyền camera. Khi thử trên điện thoại qua mạng LAN, phục vụ SPA và API qua HTTPS hợp lệ cùng site. Màn hình check-in có trường nhập mã nếu camera không sẵn sàng.

## Kiểm thử cục bộ

Tạo một cơ sở dữ liệu MySQL dành riêng cho test tên `eventhub_testing` và cấp quyền migration cho tài khoản test. Cấu hình test luôn dùng cơ sở dữ liệu này, bao gồm các phép thử tranh chấp có hai tiến trình PHP.

```powershell
Set-Location source/backend
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3306'
$env:DB_USERNAME = 'ten-tai-khoan-test'
php vendor/phpunit/phpunit/phpunit
```

Cung cấp `DB_PASSWORD` qua môi trường cục bộ nếu tài khoản test yêu cầu mật khẩu. Tại `source/frontend`, chạy `npm.cmd test` để kiểm thử giao diện với DOM mô phỏng và `npm.cmd run build` để tạo bản build frontend.
