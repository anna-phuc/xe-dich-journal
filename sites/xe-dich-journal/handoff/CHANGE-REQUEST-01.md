# CHANGE REQUEST 01 – xe-dich-journal

Nguồn: người dùng (chat, 2026-12-04), kèm 2 ảnh chụp: band Subscribe và hero trang chủ.
Senior dev (orchestrator) viết phiếu này. Builder làm CR-01.1 → CR-01.6 **sau khi** T05–T08 xong, theo thứ tự ghi trong mục "Thứ tự làm".
Quy ước đặt tên giữ nguyên như REVIEW RV-04: hàm mới trong plugin là `xdj_core_*`, trong theme là `xdj_child_*`. Dữ liệu và form nằm trong `xdj-core`; theme chỉ lo hiển thị và gọi hàm plugin bọc trong `function_exists()`.

## Lệch spec có chủ đích (người dùng quyết định)

- Spec Site 3 có tiêu chí "Bình luận hoạt động, có kiểm duyệt và chặn spam". Người dùng yêu cầu **bỏ form bình luận** (CR-01.4).
  Vì vậy tiêu chí này được thay bằng "bình luận tắt hoàn toàn". Task T10 trong PLAN chuyển trạng thái thành "Bỏ – CR-01".
- T11 (form liên hệ + đăng ký nhận tin) được kéo lên làm luôn trong CR-01.1 và CR-01.2, có mở rộng thêm.
- Site 3 là blog, nhưng người dùng muốn có form đăng ký tour/báo giá trên từng điểm đến (CR-01.6).
  Form này chỉ tạo yêu cầu (lead), không thanh toán, không đặt chỗ thật.

## Nền chung cho các form (CR-01.1, CR-01.2, CR-01.6)

- **Lưu dữ liệu:** CPT `xdj_inquiry`, nhãn admin là "Inquiries".
  - Cấu hình: `public=false`, `show_ui=true`, `exclude_from_search=true`, không REST, không sitemap.
  - Không cho tạo tay: `capabilities.create_posts = do_not_allow`, `map_meta_cap=true`.
  - Meta `xdj_inquiry_type` có 3 giá trị `contact | quote | newsletter`, cùng các trường của từng form.
  - Trạng thái lưu là `private`.
- **Màn hình admin:**
  - cột: Type, Name, Email, Destination (với quote), Date;
  - bộ lọc theo Type;
  - meta box chỉ đọc hiển thị đầy đủ các trường đã escape.
- **Xử lý gửi:**
  - gửi qua `admin-post.php`, hook `admin_post_nopriv_*` và `admin_post_*`;
  - kiểm `wp_verify_nonce`;
  - chống spam bằng honeypot (trường ẩn có `aria-hidden` và `tabindex=-1`) cộng bẫy thời gian (gửi nhanh hơn 3 giây thì bị loại);
  - giới hạn tần suất: tối đa 5 lần mỗi 10 phút cho mỗi hash IP, lưu bằng transient; không lưu IP thô.
- **Nhập liệu và phản hồi:**
  - sanitize và validate phía server; lỗi viết bằng tiếng Anh;
  - giữ lại giá trị đã nhập khi có lỗi;
  - sau khi gửi thì redirect PRG (Post/Redirect/Get) về chính trang đó, thêm `#anchor` và query `xdj_status=sent|error`;
  - thông báo nằm trong vùng `role="status"` / `aria-live="polite"`, lỗi gắn vào trường bằng `aria-describedby`.
- **Email:** `wp_mail()` gửi tới `get_option( 'admin_email' )`, cho phép đổi qua filter `xdj_core_form_recipient`.
  - Subject theo mẫu `[Xê Dịch Journal] New contact message from <name>`.
  - Header `Reply-To` là email người gửi, đã qua `sanitize_email`.
  - Ở môi trường local, mail-catcher bắt email này vào `runtime/mail/xe-dich-journal/`; email không rời khỏi máy. Không cấu hình SMTP.
- **Ngôn ngữ và a11y:** mọi chuỗi bọc `__()` với domain `xdj`; label hiện rõ (không chỉ dùng placeholder); trường bắt buộc có `required` và dấu * kèm chữ cho trình đọc màn hình.
- **Bản tĩnh (Vercel):** form không chạy, đúng như spec mục 2. Dải thông báo đã nói điều này, không cần làm gì thêm.

## CR-01.1 – Form liên hệ trên trang Contact

- **Trường:**
  - Name* (2–80 ký tự)
  - Email* (`is_email`)
  - Topic: select gồm General question / Story idea / Partnership / Trip question
  - Message* (20–2000 ký tự)
  - Consent* (checkbox, có link Privacy Policy)
- **Hiển thị:** đặt form trong trang Contact bằng shortcode `[xdj_contact_form]` do plugin đăng ký. Seed cập nhật nội dung trang Contact theo cách idempotent: chỉ chèn shortcode nếu trang chưa có.
- **Xong khi:**
  - Playwright gửi hợp lệ → trang hiện "Thank you" và `wp post list --post_type=xdj_inquiry --post_status=private` tăng thêm 1.
  - `bash qa/scripts/check-mail-log.sh xe-dich-journal` có email mới gửi tới admin email, đúng subject.
  - Gửi thiếu hoặc sai email → lỗi tiếng Anh hiện cạnh trường, không tạo bản ghi.
  - Gửi kèm honeypot → không tạo bản ghi.

## CR-01.2 – Band Subscribe: input và nút trên 1 hàng, lưu thật

- **Bố cục:**
  - Input email và nút Subscribe nằm cùng một hàng ở mọi khung hình từ 360 px trở lên.
  - Input `flex: 1`, nút `white-space: nowrap`, cả hai cùng chiều cao (≥ 48 px, cũng là vùng chạm tối thiểu).
  - Label "Email address" vẫn nằm phía trên.
  - Viền focus đặt quanh cả cụm input và nút, hoặc giữ outline riêng nhưng không lệch chiều cao (ảnh chụp hiện tại có viền xanh dày làm lệch).
- **Nội dung:** thay dòng "Demo form: nothing is stored or sent." bằng "We'll only use your email to send the newsletter."
- **Lưu:** tạo `xdj_inquiry` loại newsletter. Email trùng không tạo thêm bản ghi, nhưng vẫn báo "You're on the list".
- **Email báo admin:** có gửi, subject theo mẫu `[Xê Dịch Journal] New subscriber`.
- **Xong khi:**
  - Ở 375/768/1280, `boundingBox().y` của input và button lệch nhau ≤ 2 px.
  - Gửi cùng một email 2 lần → chỉ có 1 bản ghi.

## CR-01.3 – Chuyển động: hover ảnh, animation, nút lên đầu trang, parallax

Mục tiêu: site bớt tĩnh nhưng vẫn nhẹ. Không dùng thư viện. Toàn bộ JS nằm trong một file `xdj-child/assets/js/motion.js` (dưới 3 KB, `defer`), CSS viết trong main.css.

- **Hover ảnh:**
  - Ảnh trong thẻ bài/điểm đến zoom `scale(1.05)` trong khung `overflow:hidden`, thời gian 400 ms ease-out.
  - Thẻ nâng lên 2–4 px kèm shadow; tiêu đề đổi màu nhấn.
  - Hiệu ứng tương tự khi thẻ nhận `:focus-visible`/`:focus-within` (người dùng bàn phím cũng thấy).
- **Hiện dần khi cuộn (scroll reveal):**
  - Phần tử có class `.xdj-reveal` (section head, thẻ, khối region, band Subscribe) hiện dần và dịch lên 16 px, dùng IntersectionObserver; các thẻ hiện so le 60 ms.
  - Chỉ bật khi JS đã thêm class `xdj-js` vào `<html>`; không có JS thì nội dung vẫn hiện đủ.
  - KHÔNG áp dụng cho hero hay phần tử LCP (tránh làm giảm LCP).
- **Nút lên đầu trang:**
  - `<button>` cố định ở góc phải dưới, có `aria-label="Back to top"`, hiện khi đã cuộn quá 600 px.
  - Cuộn mượt về đầu trang; nếu người dùng bật giảm chuyển động thì nhảy thẳng. Sau đó đưa focus về `#main` hoặc link skip.
  - Không che nội dung trên màn hình 375.
- **Parallax:**
  - Lớp nền ảnh (đã làm tối để chữ đạt tương phản AA) đặt sau band Subscribe và đầu trang điểm đến (single-destination hero).
  - Nền dịch bằng `transform: translate3d` theo scroll, dùng `requestAnimationFrame` và listener `passive`, biên độ tối đa khoảng 15%.
  - Không dùng `background-attachment: fixed` (lỗi trên iOS).
- **Giảm chuyển động:** khi `prefers-reduced-motion: reduce` thì tắt hết reveal, parallax và zoom (chỉ đổi màu), và cuộn không mượt.
- **Xong khi:**
  - Lighthouse mobile trang chủ: Performance ≥ 90, CLS ≤ 0,1, A11y = 100.
  - Lighthouse mobile bài `/three-days-in-hanoi/`: không thấp hơn trước CR (82); mục tiêu ≥ 90 thuộc T13.
  - axe: 0 lỗi serious/critical.
  - Playwright với `reducedMotion: 'reduce'`: các phần tử `.xdj-reveal` đều hiển thị (`opacity` = 1).
  - Nút Back to top: `toBeVisible` sau khi cuộn 1200 px; bấm vào thì `scrollY` = 0.

## CR-01.4 – Bỏ form "Leave a comment"

- Tắt hẳn bình luận trên mọi post type:
  - plugin: filter `comments_open` và `pings_open` trả `false`;
  - seed/setup.sh: option `default_comment_status` = `closed`, `default_ping_status` = `closed`;
  - ẩn link "x comments" nếu đang có trong meta bài.
- Không gọi `comments_template()` trên `single.php`.
- Có thể tắt plugin Antispam Bee vì không còn dùng, ghi vào setup.sh. Không xóa plugin.
- **Xong khi:** `curl -s $SITE/three-days-in-hanoi/ | grep -ciE 'leave a (comment|reply)|id="respond"|comment-form'` = 0, và `wp option get default_comment_status` = closed.

## CR-01.5 – Hero trang chủ cân đối

- **Desktop:** ảnh hiện quá nhỏ so với khối chữ (ảnh chụp: ảnh chỉ khoảng 600×380 trong khi khối chữ cao khoảng 620).
  - Lưới hero 2 cột bằng nhau `1fr 1fr` (hoặc ảnh rộng hơn chữ), `align-items: stretch`.
  - Ảnh cao bằng khối chữ: `height:100%`, `min-height` khoảng 480 px ở ≥ 1024, `object-fit: cover`, bo góc theo token.
  - Có thể cho ảnh tràn ra mép phải của wrap.
- **Tablet/mobile:** ảnh nằm trên khối chữ, full width, tỉ lệ 4:3.
- Cập nhật `sizes` và `srcset` cho đúng kích thước mới (≥ 1024: khoảng 50vw). Giữ `fetchpriority="high"` và không lazy-load.
- **Xong khi:**
  - Ở 1280, chiều cao ảnh hero ≥ 90% chiều cao khối chữ, và chiều rộng ảnh ≥ 45% wrap.
  - LCP trang chủ không tệ hơn trước (3,2 s, mobile).
  - Không có CLS (`width`/`height` hoặc `aspect-ratio` đặt sẵn).

## CR-01.6 – Form đăng ký tour / báo giá trên mỗi điểm đến

- **Vị trí:**
  - Trang `single-destination`: section "Plan this trip – request a free quote", `id="quote"`, đặt sau phần nội dung và Trip info, trước bài liên quan.
  - Trang `/destinations/` và `/region/*`: mỗi thẻ điểm đến có thêm nút phụ "Get a quote" trỏ tới `<permalink>#quote`. Link chính của thẻ giữ nguyên; không lồng `<a>` trong `<a>`.
- **Trường:**
  - Name* · Email* · Phone (tùy chọn, 7–20 ký tự gồm số, khoảng trắng, `+`, `-`, `()`)
  - Start date* (`type=date`, `min` = hôm nay; server từ chối ngày trong quá khứ)
  - Trip length* (1–30 ngày) · Adults* (1–12) · Children (0–8)
  - Budget per person: select gồm Under $500 / $500–1,000 / $1,000–2,000 / $2,000+
  - Interests: checkbox gồm Food · Culture & history · Nature & trekking · Beaches · Slow travel
  - Notes (≤ 1500)
  - Consent*
- **Điểm đến:** hidden `destination_id`; server kiểm đây là `destination` đang publish.
- **Ước tính giá (báo giá sơ bộ):**
  - Công thức: `xdj_cost_per_day` × số ngày × (người lớn + 0,5 × trẻ em). Hiện ngay trên form bằng JS trong vùng `aria-live`.
  - Nhãn rõ: "Estimated from $X – a local expert will confirm the final price"; không phải giá cam kết.
  - Server tính lại và lưu vào bản ghi và email. Không có JS thì vẫn gửi được.
- **Lưu và thông báo:**
  - Tạo `xdj_inquiry` loại quote, kèm meta điểm đến và số tham chiếu dạng `XDJ-<năm><ID>`.
  - Email báo admin, subject theo mẫu `[Xê Dịch Journal] Quote request – <Destination> – <ref>`.
  - Trang cảm ơn hiện số tham chiếu.
  - KHÔNG gửi email xác nhận cho khách ở mốc này: tránh lạm dụng form để gửi mail tới địa chỉ bất kỳ.
- **Xong khi:**
  - Mỗi trang điểm đến đang publish đều có `form#xdj-quote-form`.
  - Playwright gửi hợp lệ trên `/destinations/hanoi/` → hiện ref, có bản ghi quote gắn Hanoi, mail-log có email mới.
  - Ngày quá khứ hoặc Adults = 0 → lỗi tiếng Anh, không tạo bản ghi.
  - Trên `/destinations/` có 6 nút "Get a quote".

## Thứ tự làm

CR-01.4 → CR-01.5 → CR-01.2 → nền form + CR-01.1 → CR-01.6 → CR-01.3. Chuyển động làm cuối cùng để đo Lighthouse trên bản đã đủ nội dung.

## Kiểm chung sau CR

- `bash qa/scripts/check-php-log.sh xe-dich-journal` PASS. Nếu dùng `wp eval` thì viết vào file rồi chạy `wp eval-file`, tránh để lại Parse error trong log.
- Playwright spec của site PASS, trừ các mục dự kiến (favicon T14).
- Chụp ảnh 375 và 1280 cho: trang chủ, Contact, 1 điểm đến (có form quote), `/destinations/`.
- `grep -rIl "/User[s]/" sites/xe-dich-journal | grep -v '/\.env$'` không ra kết quả.
- BUILD-LOG.md thêm mục "CR-01": mỗi mục ghi file, cách làm, lệnh kiểm và kết quả.

GATE: PASS
