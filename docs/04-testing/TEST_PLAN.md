# Kế hoạch kiểm thử

| ID | Tình huống | Kết quả mong đợi |
|---|---|---|
| T01 | Guest đăng nhập sai | Lỗi, không lộ dữ liệu |
| T02 | Participant tạo event / organizer sửa event người khác | 403 |
| T03 | Đăng ký event published còn vé | confirmed + QR duy nhất |
| T04 | Đăng ký trùng / hết hạn | Từ chối 409 |
| T05 | Hai user tranh vé cuối | Chỉ một thành công |
| T06 | Hủy rồi đăng ký lại | QR cũ vô hiệu, QR mới hợp lệ |
| T07 | SMTP lỗi | Vé vẫn tồn tại, job có thể retry |
| T08 | Quét đúng QR trong giờ | Một check_in được ghi |
| T09 | Quét trùng đồng thời | Chỉ một check_in, lần còn lại 409 |
| T10 | QR event khác / event hủy / ngoài giờ | Không check-in |
| T11 | Camera bị từ chối / mất mạng | Có fallback, không báo thành công giả |
| T12 | Chưa check-in gửi khảo sát / gửi trùng | Từ chối |
| T13 | Dashboard đối chiếu DB | Số liệu và mẫu số chính xác |
| T14 | Sự kiện bị hủy | Chặn đăng ký và check-in |

Chạy Laravel feature/unit tests với DB test riêng; test concurrency trên MySQL, không chỉ SQLite. FE kiểm thử loading/error/route guard. UAT bằng điện thoại thật với HTTPS. Ghi kết quả thực tế, không đánh dấu pass trước khi chạy.
