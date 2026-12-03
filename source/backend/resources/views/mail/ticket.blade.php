<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><title>Vé tham dự EventHub</title></head>
<body style="font-family:Arial,sans-serif;color:#1e1633">
    <h1>Vé tham dự đã được xác nhận</h1>
    <h2>{{ $title }}</h2>
    <p>{{ $startsAt }} giờ Việt Nam · {{ $location }}</p>
    <p>Đưa mã QR này cho ban tổ chức khi đến sự kiện.</p>
    <img src="{{ $message->embedData($qrImage, 've-eventhub.png', 'image/png') }}" alt="Mã QR vé của bạn" width="270" height="270">
    <p><a href="{{ $ticketUrl }}">Xem vé trên EventHub</a></p>
</body>
</html>
