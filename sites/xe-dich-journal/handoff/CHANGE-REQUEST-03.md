# CHANGE-REQUEST-03 – xe-dich-journal: bẫy thời gian trên trang cache + luật deny file nhạy cảm

Nguồn: orchestrator, 2026-12-05. Áp bài học QC-LK-005 (`plan/builder-lessons.md`, mục Bảo mật) đã sửa ở lans-kitchen, an-khang-dental và moc-roastery.
Lý do: CR-02 bật WP Super Cache. Từ đó timestamp của bẫy thời gian được in sẵn trong HTML bị "đóng băng" theo bản cache, nên bẫy thời gian của 3 form không còn tác dụng.

Phạm vi code: chỉ trong `xdj-core` (và `xdj-child` nếu form in ở theme). Không thêm plugin.

## CR-03.1 – Token thời gian lấy qua endpoint không cache (3 form: liên hệ, nhận tin ở footer, báo giá ở trang điểm đến)
- HTML chỉ in trường rỗng, kèm thuộc tính chứa URL endpoint.
- JS nhỏ (`defer`, không thư viện) gọi REST GET `xdj/v1/form-token`:
  - trả `Cache-Control: no-store`, có `DONOTCACHEPAGE`;
  - token có chữ ký HMAC (`wp_salt`), hết hạn sau khoảng 2 giờ.
- Server kiểm chữ ký và kiểm ≥ 3 s.
- Không có token (tắt JS): vẫn nhận form nếu honeypot rỗng và chưa vượt rate limit, rồi ghi cờ `no_js` vào bản ghi inquiry.
- Giữ RV-201/202 (kiểm kiểu trước khi sanitize; chỉ lưu transient/rate limit sau khi nonce, honeypot và time-trap đã qua).
- Bản tĩnh: khi `wpp_is_static_export()` thì KHÔNG in URL endpoint, để trang tĩnh không gọi REST và không có lỗi console 404 (cách làm của `akd-core/includes/forms.php` và `lk-core/includes/forms.php`).
- Xong khi:
  - Playwright trên trang ĐÃ cache (kiểm có file cache của WP Super Cache hoặc header/HTML comment của WPSC): gửi ngay lập tức → bị chặn kèm thông báo; chờ 3,5 s rồi gửi → được nhận và có mã tham chiếu (form báo giá). Tối đa 3 lượt gửi hợp lệ cho cả CR này; ghi ID bản ghi thử.
  - Tắt JS: gửi form liên hệ được nhận, bản ghi có `no_js`.
  - `curl -sI .../wp-json/xdj/v1/form-token` có `Cache-Control: no-store`; gọi 2 lần trả 2 token khác nhau.
  - `curl -s -H 'X-Static-Export: 1' <trang có form>` không chứa URL `form-token`.

## CR-03.2 – Ghi luật deny vào RELEASE.md
- Thêm vào `RELEASE.md` của site (phần việc người dùng làm trên hosting):
  - chặn dotfile (`.ht.sqlite`, `.env`), `*.log`, `*.sql`, `*.zip`, `wp-config.php`, `readme.html`, `license.txt`, `xmlrpc.php` (ví dụ cho Apache `.htaccess` và Nginx);
  - tắt `WP_DEBUG_LOG` trên production.
- Local đã có `scripts/router.php` trả 403; không sửa router.

## Sau khi Builder xong
QC nhanh (chỉ phần CR-03 và hồi quy 3 form, Lighthouse Home mobile không tụt) → orchestrator xuất tĩnh lại → backup mới.

GATE: PASS
